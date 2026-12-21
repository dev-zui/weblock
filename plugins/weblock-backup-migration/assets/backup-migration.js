(function () {
	'use strict';

	var cfg = window.weblockBackupMigration || {};
	var currentJob = null;
	var currentJobToken = '';
	var pendingRestoreFile = null;
	var pendingCurrentUrl = '';

	function $(id) { return document.getElementById(id); }

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', cfg.nonce || '');
		Object.keys(data || {}).forEach(function (key) { body.append(key, data[key]); });
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (res) { return res.json(); })
			.then(function (json) {
				if (!json || !json.success) {
					var msg = (json && json.data && json.data.message) || cfg.i18n.error;
					throw new Error(msg);
				}
				return json.data;
			});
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
				if (!window.confirm(cfg.i18n.confirmDelete)) { return; }
				btn.disabled = true;
				post('weblock_backup_migration_delete_backup', { file: btn.dataset.file }).then(function () {
					return refreshBackupList();
				}).catch(function (err) {
					btn.disabled = false;
					window.alert(err.message);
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
					window.alert(err.message);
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
				showResult('<h2 class="wb-ui-card__title">' + escapeHtml(cfg.i18n.error) + '</h2><p>' + escapeHtml(err.message) + '</p>');
			});
		}
		step();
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
				showResult('<h2 class="wb-ui-card__title">' + escapeHtml(cfg.i18n.error) + '</h2><p>' + escapeHtml(err.message) + '</p>');
			});
		});
	}

	var forceReleaseBtn = $('wbm-force-release');
	if (forceReleaseBtn) {
		forceReleaseBtn.addEventListener('click', function () {
			if (!window.confirm(cfg.i18n.confirmForceRelease)) { return; }
			forceReleaseBtn.disabled = true;
			post('weblock_backup_migration_job_force_release', {}).then(function () {
				var running = $('wbm-running-job');
				if (running) { running.remove(); }
				return refreshBackupList();
			}).catch(function (err) {
				forceReleaseBtn.disabled = false;
				window.alert(err.message);
			});
		});
	}

	var cancelBtn = $('wbm-cancel');
	if (cancelBtn) {
		cancelBtn.addEventListener('click', function () {
			if (!currentJob || !window.confirm(cfg.i18n.confirmCancel)) { return; }
			var jobId = currentJob;
			var jobToken = currentJobToken;
			currentJob = null;
			currentJobToken = '';
			post('weblock_backup_migration_job_cancel', { job_id: jobId, job_token: jobToken }).then(function () {
				showResult('<h2 class="wb-ui-card__title">中止しました。</h2>');
			}).catch(function (err) {
				showResult('<h2 class="wb-ui-card__title">' + escapeHtml(cfg.i18n.error) + '</h2><p>' + escapeHtml(err.message) + '</p>');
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
			['ファイル', manifest.include_files ? manifest.file_count + ' 件' : '含まれていません']
		];
		$('wbm-confirm-manifest').innerHTML = rows.map(function (r) {
			return '<div><dt>' + escapeHtml(r[0]) + '</dt><dd>' + escapeHtml(r[1]) + '</dd></div>';
		}).join('');
		$('wbm-confirm-check').checked = false;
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
			var body = new FormData();
			body.append('action', 'weblock_backup_migration_upload_import');
			body.append('nonce', cfg.nonce || '');
			body.append('backup_file', fileInput.files[0]);
			showProgress(cfg.i18n.uploading);
			fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (res) { return res.json(); })
				.then(function (json) {
					$('wbm-progress').hidden = true;
					if (!json || !json.success) {
						throw new Error((json && json.data && json.data.message) || cfg.i18n.error);
					}
					showConfirm(json.data.file, json.data.manifest);
				})
				.catch(function (err) {
					showResult('<h2 class="wb-ui-card__title">' + escapeHtml(cfg.i18n.error) + '</h2><p>' + escapeHtml(err.message) + '</p>');
				});
		});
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
				window.alert('移行先URLが正しくありません。https://example.com の形式で入力してください。');
				return;
			}
			$('wbm-confirm').hidden = true;
			post('weblock_backup_migration_start_restore', { file: pendingRestoreFile, target_url: targetUrl }).then(function (data) {
				runJob(data.job_id, '復元しています', function (result) {
					var html = '<h2 class="wb-ui-card__title">復元が完了しました。</h2>';
					if (result.target_home) {
						html += '<p>移行先URL: ' + escapeHtml(result.target_home) + '</p>';
					}
					if (typeof result.url_replacements !== 'undefined') {
						html += '<p>URL置換: ' + escapeHtml(result.url_replacements) + ' 件</p>';
					}
					if (result.prebackup_file) {
						html += '<p>復元前のバックアップ: ' + escapeHtml(result.prebackup_file) + '</p>';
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
				showResult('<h2 class="wb-ui-card__title">' + escapeHtml(cfg.i18n.error) + '</h2><p>' + escapeHtml(err.message) + '</p>');
			});
		});
	}
})();
