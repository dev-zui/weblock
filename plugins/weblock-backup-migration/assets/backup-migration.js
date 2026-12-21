(function () {
	'use strict';

	var cfg = window.weblockBackupMigration || {};
	var currentJob = null;
	var currentJobToken = '';
	var pendingRestoreFile = null;
	var pendingCurrentUrl = '';

	function $(id) { return document.getElementById(id); }

	// ページ内モーダル（window.confirm / window.alert の置き換え）。
	// ブラウザ設定や自動操作環境でネイティブダイアログが即キャンセル・
	// ブロックされると操作が実行できないため、共通UIのモーダルを使う。
	// confirmDialog は Promise<boolean>、noticeDialog は Promise<void> を返す。
	// 同時に複数呼ばれた場合はキューで順番に表示する。
	var modalEl = null;
	var modalQueue = [];
	var modalOpen = false;

	function buildModal() {
		var overlay = document.createElement('div');
		overlay.className = 'wb-ui wbm-modal-overlay';
		overlay.hidden = true;
		overlay.innerHTML = '<div class="wbm-modal" role="dialog" aria-modal="true"'
			+ ' aria-labelledby="wbm-modal-title" aria-describedby="wbm-modal-message">'
			+ '<h2 class="wb-ui-card__title wbm-modal__title" id="wbm-modal-title"></h2>'
			+ '<p class="wbm-modal__message" id="wbm-modal-message"></p>'
			+ '<div class="wb-ui-actions wbm-modal__actions">'
			+ '<button type="button" class="wb-ui-btn wb-ui-btn--ghost" id="wbm-modal-cancel">キャンセル</button>'
			+ '<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbm-modal-ok">実行する</button>'
			+ '</div></div>';
		document.body.appendChild(overlay);
		return overlay;
	}

	function openModal(options) {
		return new Promise(function (resolve) {
			modalQueue.push({ options: options, resolve: resolve });
			runModalQueue();
		});
	}

	function runModalQueue() {
		if (modalOpen || !modalQueue.length) { return; }
		modalOpen = true;
		var item = modalQueue.shift();
		var options = item.options;
		if (!modalEl) { modalEl = buildModal(); }
		var titleEl = modalEl.querySelector('#wbm-modal-title');
		var messageEl = modalEl.querySelector('#wbm-modal-message');
		var okBtn = modalEl.querySelector('#wbm-modal-ok');
		var cancelBtn = modalEl.querySelector('#wbm-modal-cancel');
		var previouslyFocused = document.activeElement;
		titleEl.textContent = options.title || '確認';
		messageEl.textContent = options.message || '';
		okBtn.textContent = options.okLabel || '実行する';
		cancelBtn.hidden = !options.cancelLabel;
		if (options.cancelLabel) { cancelBtn.textContent = options.cancelLabel; }
		modalEl.hidden = false;
		document.body.classList.add('wbm-modal-open');

		function close(result) {
			modalEl.hidden = true;
			document.body.classList.remove('wbm-modal-open');
			okBtn.removeEventListener('click', onOk);
			cancelBtn.removeEventListener('click', onCancel);
			modalEl.removeEventListener('click', onOverlayClick);
			document.removeEventListener('keydown', onKeydown, true);
			if (previouslyFocused && previouslyFocused.focus) { previouslyFocused.focus(); }
			modalOpen = false;
			item.resolve(result);
			runModalQueue();
		}
		function onOk() { close(true); }
		function onCancel() { close(false); }
		function onOverlayClick(e) { if (e.target === modalEl) { close(false); } }
		function onKeydown(e) {
			if (e.key === 'Escape') {
				e.preventDefault();
				close(false);
			} else if (e.key === 'Tab') {
				// フォーカスをモーダル内のボタンに閉じ込める。
				var focusable = options.cancelLabel ? [cancelBtn, okBtn] : [okBtn];
				var idx = focusable.indexOf(document.activeElement);
				e.preventDefault();
				if (e.shiftKey) {
					focusable[(idx <= 0 ? focusable.length : idx) - 1].focus();
				} else {
					focusable[(idx + 1) % focusable.length].focus();
				}
			}
		}
		okBtn.addEventListener('click', onOk);
		cancelBtn.addEventListener('click', onCancel);
		modalEl.addEventListener('click', onOverlayClick);
		document.addEventListener('keydown', onKeydown, true);
		// 破壊的操作の誤実行を防ぐため、初期フォーカスはキャンセル側。
		(options.cancelLabel ? cancelBtn : okBtn).focus();
	}

	function confirmDialog(message, okLabel) {
		return openModal({
			title: '確認',
			message: message,
			okLabel: okLabel || '実行する',
			cancelLabel: 'キャンセル'
		});
	}

	function noticeDialog(message) {
		return openModal({
			title: 'お知らせ',
			message: message,
			okLabel: 'OK',
			cancelLabel: null
		}).then(function () { return undefined; });
	}

	function parseResponse(res) {
		return res.text().then(function (text) {
			var json = null;
			try { json = JSON.parse(text); } catch (e) { /* 非JSON応答 */ }
			if (json && json.success) { return json.data; }
			var err;
			if (json && json.data && json.data.message) {
				err = new Error(json.data.message);
				err.data = json.data;
			} else if (json === -1 || json === 0 || !json) {
				// nonce失敗（-1）・アクション未登録（0）・PHP致命的エラー（HTML）等。
				// 汎用文言だけにせず、HTTPステータスと応答の断片を示す。
				var snippet = String(text || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200);
				err = new Error('サーバーから正常な応答がありませんでした（HTTP ' + res.status + '）。'
					+ 'ログインセッションが切れたか、プラグインが読み込まれていない可能性があります。'
					+ 'ページを再読み込みして、再ログイン後に「中断した復元」から続きを再開してください。'
					+ (snippet && snippet !== '-1' && snippet !== '0' ? ' 応答: ' + snippet : ''));
				err.data = { http_status: res.status };
			} else {
				err = new Error(cfg.i18n.error + '（HTTP ' + res.status + '）');
				err.data = { http_status: res.status };
			}
			throw err;
		});
	}

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', cfg.nonce || '');
		Object.keys(data || {}).forEach(function (key) { body.append(key, data[key]); });
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(parseResponse)
			.catch(function (err) {
				if (err && err.data) { throw err; }
				throw new Error('通信に失敗しました。ネットワーク接続を確認してください。（' + (err && err.message ? err.message : err) + '）');
			});
	}

	// エラー表示: 何が起きたか・止まった段階・次に何をすべきかを示す。
	function errorHtml(err) {
		var data = (err && err.data) || {};
		var html = '<h2 class="wb-ui-card__title">' + escapeHtml(cfg.i18n.error) + '</h2>';
		if (data.phase_label) {
			html += '<p>止まった段階: ' + escapeHtml(data.phase_label) + '</p>';
		}
		html += '<p>' + escapeHtml(err && err.message ? err.message : cfg.i18n.error) + '</p>';
		html += '<p>次にできること:</p><ul>'
			+ '<li>「続きから再開する」で、止まったところから処理を続けられます（ロックは解放済みです）。</li>'
			+ '<li>再ログインが必要な場合は、ログイン後にこの画面の「中断した復元」から再開してください。</li>'
			+ (data.prebackup_file
				? '<li>巻き戻す場合は、バックアップ一覧から復元前バックアップ「' + escapeHtml(data.prebackup_file) + '」を復元してください。</li>'
				: '<li>巻き戻す場合は、バックアップ一覧の「復元前」バックアップを復元してください。</li>')
			+ '</ul>';
		html += '<div class="wb-ui-actions">'
			+ (data.resumable && data.job_id
				? '<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbm-error-resume" data-job-id="' + escapeHtml(data.job_id) + '">続きから再開する</button>'
				: '')
			+ '<button type="button" class="wb-ui-btn" onclick="location.reload()">再読み込み</button>'
			+ '</div>';
		return html;
	}

	function showError(err) {
		showResult(errorHtml(err));
		var resumeBtn = $('wbm-error-resume');
		if (resumeBtn) {
			resumeBtn.addEventListener('click', function () { resumeJob(resumeBtn.dataset.jobId); });
		}
	}

	function resumeJob(jobId) {
		post('weblock_backup_migration_job_resume', { job_id: jobId }).then(function (data) {
			var interrupted = $('wbm-interrupted-job');
			if (interrupted) { interrupted.remove(); }
			var title = data.kind === 'restore' ? '復元しています' : 'バックアップを作成しています';
			runJob(data.job_id, title, function (result) {
				if (data.kind === 'restore') {
					showRestoreDone(result);
				} else {
					showResult('<h2 class="wb-ui-card__title">バックアップが完了しました。</h2>');
					refreshBackupList().catch(function () {});
				}
			}, data.job_token);
		}).catch(showError);
	}

	function showProgress(title) {
		$('wbm-result').hidden = true;
		$('wbm-progress').hidden = false;
		$('wbm-progress-title').textContent = title;
		setProgress(0, '');
		$('wbm-progress').scrollIntoView({ behavior: 'smooth', block: 'center' });
	}

	function setProgress(percent, label) {
		percent = Math.max(0, Math.min(100, percent || 0));
		$('wbm-progress-fill').style.width = percent + '%';
		$('wbm-progress-percent').textContent = percent;
		$('wbm-progress-label').textContent = label || '';
		$('wbm-progress-bar-wrap').setAttribute('aria-valuenow', percent);
	}

	function showResult(html) {
		$('wbm-progress').hidden = true;
		var box = $('wbm-result');
		box.innerHTML = html;
		box.hidden = false;
		box.scrollIntoView({ behavior: 'smooth', block: 'center' });
	}

	function escapeHtml(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function formatBytes(bytes) {
		bytes = Number(bytes) || 0;
		if (bytes < 1024) { return bytes + ' B'; }
		var units = ['KB', 'MB', 'GB', 'TB'];
		var value = bytes;
		for (var i = 0; i < units.length; i++) {
			value /= 1024;
			if (value < 1024 || i === units.length - 1) {
				return (Math.round(value * 10) / 10) + ' ' + units[i];
			}
		}
		return bytes + ' B';
	}

	// 一覧内の削除・復元ボタンにイベントを付ける（その場更新後も再バインド）。
	function bindBackupListActions() {
		document.querySelectorAll('.wbm-delete-btn').forEach(function (btn) {
			if (btn.dataset.wbmBound) { return; }
			btn.dataset.wbmBound = '1';
			btn.addEventListener('click', function () {
				btn.disabled = true;
				confirmDialog(cfg.i18n.confirmDelete, '削除する').then(function (ok) {
					if (!ok) { btn.disabled = false; return; }
					post('weblock_backup_migration_delete_backup', { file: btn.dataset.file }).then(function () {
						return refreshBackupList();
					}).catch(function (err) {
						btn.disabled = false;
						noticeDialog(err.message);
					});
				});
			});
		});
		document.querySelectorAll('.wbm-restore-btn').forEach(function (btn) {
			if (btn.dataset.wbmBound) { return; }
			btn.dataset.wbmBound = '1';
			btn.addEventListener('click', function () {
				btn.disabled = true;
				post('weblock_backup_migration_restore_info', { file: btn.dataset.file }).then(function (data) {
					btn.disabled = false;
					showConfirm(data.file, data.manifest);
				}).catch(function (err) {
					btn.disabled = false;
					noticeDialog(err.message);
				});
			});
		});
	}

	// 再読み込みなしでバックアップ一覧を更新する。
	function refreshBackupList() {
		var container = $('wbm-backup-list');
		if (!container) { return Promise.resolve(); }
		return post('weblock_backup_migration_list_backups', {}).then(function (data) {
			if (data && typeof data.html === 'string') {
				container.innerHTML = data.html;
				bindBackupListActions();
			}
			var running = $('wbm-running-job');
			if (running) { running.remove(); }
		});
	}

	function runJob(jobId, title, onDone, jobToken) {
		currentJob = jobId;
		currentJobToken = jobToken || '';
		showProgress(title);
		function step() {
			post('weblock_backup_migration_job_step', { job_id: jobId, job_token: currentJobToken }).then(function (data) {
				setProgress(data.progress, data.label);
				if (data.done) {
					currentJob = null;
					currentJobToken = '';
					onDone(data.result || {});
				} else {
					step();
				}
			}).catch(function (err) {
				currentJob = null;
				currentJobToken = '';
				if (createBtn) { createBtn.disabled = false; }
				showError(err);
			});
		}
		step();
	}

	function keptUsersHtml(result) {
		var kept = result.kept_users || result.kept_admin;
		if (!kept || !kept.counts) { return ''; }
		var c = kept.counts;
		var html = '<p>このサイトのユーザー ' + escapeHtml(c.kept) + ' 人を保持しました'
			+ '（上書き ' + escapeHtml(c.overwritten) + ' 人・追加 ' + escapeHtml(c.added) + ' 人';
		if (c.skipped) { html += '・重なったため保存しなかった ' + escapeHtml(c.skipped) + ' 人'; }
		if (c.failed) { html += '・保持に失敗 ' + escapeHtml(c.failed) + ' 人'; }
		html += '）。保持したユーザーは同じユーザー名・パスワードでログインできます。</p>';
		return html;
	}

	function showRestoreDone(result) {
		var html = '<h2 class="wb-ui-card__title">復元が完了しました。</h2>';
		if (result.target_home) { html += '<p>移行先URL: ' + escapeHtml(result.target_home) + '</p>'; }
		if (typeof result.url_replacements !== 'undefined') { html += '<p>URL置換: ' + escapeHtml(result.url_replacements) + ' 件</p>'; }
		if (result.prebackup_file) { html += '<p>復元前のバックアップ: ' + escapeHtml(result.prebackup_file) + '</p>'; }
		html += keptUsersHtml(result);
		if (result.theme_warning) { html += '<p>' + escapeHtml(result.theme_warning) + '</p>'; }
		if (result.errors && result.errors.length) {
			html += '<p>注意:</p><ul>' + result.errors.map(function (e) { return '<li>' + escapeHtml(e) + '</li>'; }).join('') + '</ul>';
		}
		html += '<p>サイトの表示を確認してください。再ログインが必要になる場合があります。</p>';
		html += '<div class="wb-ui-actions"><button type="button" class="wb-ui-btn wb-ui-btn--primary" onclick="location.reload()">再読み込み</button></div>';
		showResult(html);
	}

	var createBtn = $('wbm-create-backup');
	if (createBtn) {
		createBtn.addEventListener('click', function () {
			createBtn.disabled = true;
			post('weblock_backup_migration_start_backup', {}).then(function (data) {
				runJob(data.job_id, 'バックアップを作成しています', function (result) {
					createBtn.disabled = false;
					var html = '<h2 class="wb-ui-card__title">バックアップが完了しました。</h2>';
					if (result.file) {
						html += '<p>' + escapeHtml(result.file) + (result.size ? '（' + escapeHtml(formatBytes(result.size)) + '）' : '') + '</p>';
					}
					html += '<p>' + escapeHtml(cfg.i18n.listUpdated) + '</p>';
					showResult(html);
					refreshBackupList().catch(function () { /* 一覧更新失敗時は完了表示を維持 */ });
				});
			}).catch(function (err) {
				createBtn.disabled = false;
				showError(err);
			});
		});
	}

	var forceReleaseBtn = $('wbm-force-release');
	if (forceReleaseBtn) {
		forceReleaseBtn.addEventListener('click', function () {
			forceReleaseBtn.disabled = true;
			confirmDialog(cfg.i18n.confirmForceRelease, '強制終了する').then(function (ok) {
				if (!ok) { forceReleaseBtn.disabled = false; return; }
				post('weblock_backup_migration_job_force_release', {}).then(function () {
					var running = $('wbm-running-job');
					if (running) { running.remove(); }
					return refreshBackupList();
				}).catch(function (err) {
					forceReleaseBtn.disabled = false;
					noticeDialog(err.message);
				});
			});
		});
	}

	var cancelBtn = $('wbm-cancel');
	if (cancelBtn) {
		cancelBtn.addEventListener('click', function () {
			if (!currentJob) { return; }
			cancelBtn.disabled = true;
			confirmDialog(cfg.i18n.confirmCancel, '中止する').then(function (ok) {
				cancelBtn.disabled = false;
				// モーダル表示中にジョブが完了していたら何もしない。
				if (!ok || !currentJob) { return; }
				var jobId = currentJob;
				var jobToken = currentJobToken;
				currentJob = null;
				currentJobToken = '';
				post('weblock_backup_migration_job_cancel', { job_id: jobId, job_token: jobToken }).then(function () {
					showResult('<h2 class="wb-ui-card__title">中止しました。</h2>');
				}).catch(function (err) {
					showError(err);
				});
			});
		});
	}

	function validTargetUrl(value) {
		try {
			var u = new URL(value);
			return (u.protocol === 'http:' || u.protocol === 'https:') && !!u.hostname;
		} catch (e) {
			return false;
		}
	}

	function refreshKeepUsersState() {
		var keepUsers = $('wbm-keep-users');
		var enabled = !keepUsers || keepUsers.checked;
		var radios = document.querySelectorAll('input[name="wbm-keep-users-conflict"]');
		for (var i = 0; i < radios.length; i++) { radios[i].disabled = !enabled; }
		var conflict = $('wbm-keep-users-conflict');
		if (conflict) { conflict.classList.toggle('is-disabled', !enabled); }
	}

	function refreshConfirmState() {
		var input = $('wbm-target-url');
		var check = $('wbm-confirm-check');
		var note = $('wbm-target-note');
		if (!input || !check) { return; }
		var value = input.value.trim().replace(/\/+$/, '');
		var current = (pendingCurrentUrl || '').replace(/\/+$/, '');
		if (note) { note.hidden = !(value && current && value !== current); }
		$('wbm-confirm-restore').disabled = !(check.checked && validTargetUrl(value));
	}

	function showConfirm(file, manifest) {
		pendingRestoreFile = file;
		pendingCurrentUrl = manifest.current_home_url || '';
		var rows = [
			['元のサイトURL', manifest.site_url],
			['作成日時', manifest.created_at],
			['WordPress', manifest.wp_version],
			['PHP', manifest.php_version],
			['データベース', manifest.include_db ? manifest.tables + ' テーブル' : '含まれていません'],
			['ファイル', manifest.include_files ? manifest.file_count + ' 件' : '含まれていません'],
			['テーマ', manifest.theme ? manifest.theme + (manifest.parent_theme && manifest.parent_theme !== manifest.theme ? '（親テーマ: ' + manifest.parent_theme + '）' : '') : '-']
		];
		$('wbm-confirm-manifest').innerHTML = rows.map(function (r) {
			return '<div><dt>' + escapeHtml(r[0]) + '</dt><dd>' + escapeHtml(r[1]) + '</dd></div>';
		}).join('');
		$('wbm-confirm-check').checked = false;
		var keepUsers = $('wbm-keep-users');
		if (keepUsers) {
			keepUsers.checked = true;
			var overwriteRadio = document.querySelector('input[name="wbm-keep-users-conflict"][value="overwrite"]');
			if (overwriteRadio) { overwriteRadio.checked = true; }
			refreshKeepUsersState();
		}
		var targetInput = $('wbm-target-url');
		if (targetInput) { targetInput.value = pendingCurrentUrl; }
		refreshConfirmState();
		$('wbm-confirm').hidden = false;
		$('wbm-confirm').scrollIntoView({ behavior: 'smooth', block: 'center' });
	}

	bindBackupListActions();

	var uploadForm = $('wbm-upload-form');
	if (uploadForm) {
		uploadForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var fileInput = $('wbm-upload-file');
			if (!fileInput.files.length) { return; }
			if (cfg.maxUploadBytes && fileInput.files[0].size > cfg.maxUploadBytes) {
				showError(new Error('ファイルが大きすぎてアップロードできません（' + formatBytes(fileInput.files[0].size)
					+ ' / 上限 ' + formatBytes(cfg.maxUploadBytes) + '）。'
					+ '大きなバックアップはFTP等で uploads/weblock-backups/ に置き、バックアップタブの一覧から復元してください。'));
				return;
			}
			var body = new FormData();
			body.append('action', 'weblock_backup_migration_upload_import');
			body.append('nonce', cfg.nonce || '');
			body.append('backup_file', fileInput.files[0]);
			showProgress(cfg.i18n.uploading);
			fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
				.then(parseResponse)
				.then(function (data) {
					$('wbm-progress').hidden = true;
					showConfirm(data.file, data.manifest);
				})
				.catch(function (err) {
					$('wbm-progress').hidden = true;
					showError(err);
				});
		});
	}

	var keepUsersCheck = $('wbm-keep-users');
	if (keepUsersCheck) {
		keepUsersCheck.addEventListener('change', refreshKeepUsersState);
		refreshKeepUsersState();
	}
	var confirmCheck = $('wbm-confirm-check');
	if (confirmCheck) {
		confirmCheck.addEventListener('change', refreshConfirmState);
	}
	var targetUrlInput = $('wbm-target-url');
	if (targetUrlInput) {
		targetUrlInput.addEventListener('input', refreshConfirmState);
	}
	var confirmClose = $('wbm-confirm-close');
	if (confirmClose) {
		confirmClose.addEventListener('click', function () {
			$('wbm-confirm').hidden = true;
			pendingRestoreFile = null;
		});
	}
	var confirmRestore = $('wbm-confirm-restore');
	if (confirmRestore) {
		confirmRestore.addEventListener('click', function () {
			if (!pendingRestoreFile) { return; }
			var targetUrl = ($('wbm-target-url') ? $('wbm-target-url').value.trim() : '');
			if (!validTargetUrl(targetUrl)) {
				noticeDialog('移行先URLが正しくありません。https://example.com の形式で入力してください。');
				return;
			}
			$('wbm-confirm').hidden = true;
			var keepUsers = $('wbm-keep-users');
			var keepSourceRadio = document.querySelector('input[name="wbm-keep-users-conflict"][value="keep_source"]');
			post('weblock_backup_migration_start_restore', {
				file: pendingRestoreFile,
				target_url: targetUrl,
				keep_users: keepUsers && !keepUsers.checked ? '0' : '1',
				keep_users_overwrite: keepSourceRadio && keepSourceRadio.checked ? '0' : '1'
			}).then(function (data) {
				runJob(data.job_id, '復元しています', function (result) {
					var html = '<h2 class="wb-ui-card__title">復元が完了しました。</h2>';
					if (result.target_home) {
						html += '<p>移行先URL: ' + escapeHtml(result.target_home) + '</p>';
					}
					if (typeof result.url_replacements !== 'undefined') {
						html += '<p>URL置換: ' + escapeHtml(result.url_replacements) + ' 件</p>';
					}
					if (result.placeholder_repairs) { html += '<p>壊れた % 表記を ' + escapeHtml(result.placeholder_repairs) + ' 件修復しました。</p>'; }
					if (result.prebackup_file) {
						html += '<p>復元前のバックアップ: ' + escapeHtml(result.prebackup_file) + '</p>';
					}
					html += keptUsersHtml(result);
					if (result.theme_warning) {
						html += '<p>' + escapeHtml(result.theme_warning) + '</p>';
					}
					if (result.errors && result.errors.length) {
						html += '<p>注意:</p><ul>' + result.errors.map(function (e) { return '<li>' + escapeHtml(e) + '</li>'; }).join('') + '</ul>';
					}
					html += '<p>サイトの表示を確認してください。再ログインが必要になる場合があります。</p>';
					if (result.target_home && result.target_home.replace(/\/+$/, '') !== pendingCurrentUrl.replace(/\/+$/, '')) {
						html += '<div class="wb-ui-actions"><a class="wb-ui-btn wb-ui-btn--primary" href="' + escapeHtml(result.target_siteurl || result.target_home) + '/wp-admin/">移行先サイトの管理画面を開く</a></div>';
					} else {
						html += '<div class="wb-ui-actions"><button type="button" class="wb-ui-btn wb-ui-btn--primary" onclick="location.reload()">再読み込み</button></div>';
					}
					showResult(html);
				}, data.job_token);
			}).catch(function (err) {
				showError(err);
			});
		});
	}
	var resumeBtn = $('wbm-resume-job');
	if (resumeBtn) {
		resumeBtn.addEventListener('click', function () {
			resumeBtn.disabled = true;
			resumeJob(resumeBtn.dataset.jobId);
		});
	}
	var discardBtn = $('wbm-discard-job');
	if (discardBtn) {
		discardBtn.addEventListener('click', function () {
			discardBtn.disabled = true;
			confirmDialog('中断したジョブを破棄しますか？続きから再開できなくなります。', '破棄する').then(function (ok) {
				if (!ok) { discardBtn.disabled = false; return; }
				post('weblock_backup_migration_job_discard', { job_id: discardBtn.dataset.jobId }).then(function () {
					var interrupted = $('wbm-interrupted-job');
					if (interrupted) { interrupted.remove(); }
					showResult('<h2 class="wb-ui-card__title">中断ジョブを破棄しました。</h2>');
				}).catch(function (err) {
					discardBtn.disabled = false;
					showError(err);
				});
			});
		});
	}

	var repairBtn = $('wbm-repair-placeholder');
	if (repairBtn) {
		repairBtn.addEventListener('click', function () {
			repairBtn.disabled = true;
			confirmDialog('データベース全体を走査して、壊れた % 表記（{ハッシュ文字列}）を % に戻します。実行前にバックアップを作成しましたか？', '修復する').then(function (ok) {
				if (!ok) { repairBtn.disabled = false; return; }
				var resultBox = $('wbm-repair-placeholder-result');
				if (resultBox) { resultBox.hidden = false; resultBox.textContent = '修復しています…'; }
				post('weblock_backup_migration_repair_placeholder', {}).then(function (data) {
					repairBtn.disabled = false;
					if (resultBox) {
						resultBox.textContent = data.replacements > 0
							? '修復が完了しました。' + data.rows + ' 行・' + data.replacements + ' 件の % 表記を元に戻しました。'
							: '壊れた % 表記は見つかりませんでした。';
					}
				}).catch(function (err) {
					repairBtn.disabled = false;
					if (resultBox) { resultBox.textContent = err.message; }
				});
			});
		});
	}
})();
