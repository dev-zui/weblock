(function () {
	'use strict';

	function post(action, params) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', WB_SCHEDULE.nonce);
		Object.keys(params).forEach(function (key) {
			body.append(key, params[key]);
		});
		return fetch(WB_SCHEDULE.ajaxurl, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (res) { return res.json(); });
	}

	function showError(el, message) {
		if (!el) return;
		el.textContent = message;
		el.hidden = false;
	}

	/* Copy buttons */
	document.querySelectorAll('[data-copy-target], #sc-copy').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var targetId = btn.getAttribute('data-copy-target') || 'sc-created-url';
			var input = document.getElementById(targetId);
			if (!input) return;
			input.select();
			var done = function () {
				var original = btn.textContent;
				btn.textContent = 'コピーしました';
				setTimeout(function () { btn.textContent = original; }, 2000);
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(input.value).then(done, function () {
					document.execCommand('copy');
					done();
				});
			} else {
				document.execCommand('copy');
				done();
			}
		});
	});

	/* Create form */
	var createForm = document.getElementById('wb-schedule-create');
	if (createForm) {
		var today = new Date();
		var iso = function (d) {
			return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
		};
		var startDate = document.getElementById('sc-start-date');
		var endDate = document.getElementById('sc-end-date');
		startDate.value = iso(today);
		endDate.value = iso(new Date(today.getTime() + 6 * 86400000));
		startDate.addEventListener('change', function () {
			if (endDate.value < startDate.value) endDate.value = startDate.value;
		});

		createForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var errorEl = document.getElementById('sc-create-error');
			var submit = document.getElementById('sc-create-submit');
			errorEl.hidden = true;
			submit.disabled = true;
			submit.textContent = '作成中…';
			var createToken = createForm.querySelector('[name="cf-turnstile-response"]');
			post('wb_schedule_create', {
				'cf-turnstile-response': createToken ? createToken.value : '',
				title: document.getElementById('sc-title').value,
				memo: document.getElementById('sc-memo').value,
				start_date: startDate.value,
				end_date: endDate.value,
				start_time: document.getElementById('sc-start-time').value,
				end_time: document.getElementById('sc-end-time').value,
				slot_minutes: (document.querySelector('input[name="slot_minutes"]:checked') || {}).value || '30'
			}).then(function (res) {
				if (res.success) {
					createForm.hidden = true;
					var created = document.getElementById('sc-created');
					created.hidden = false;
					document.getElementById('sc-created-url').value = res.data.url;
					document.getElementById('sc-created-open').href = res.data.url;
					window.scrollTo({ top: 0, behavior: 'smooth' });
				} else {
					showError(errorEl, (res.data && res.data.message) || '作成に失敗しました。');
					submit.disabled = false;
					submit.textContent = 'スケジュールを作成する';
				}
			}).catch(function () {
				showError(errorEl, '通信エラーが発生しました。もう一度お試しください。');
				submit.disabled = false;
				submit.textContent = 'スケジュールを作成する';
			});
		});
	}

	/* Answer page */
	var data = window.WB_SCHEDULE_DATA;
	if (!data) return;

	var selected = new Set();
	var editing = null; // { id, password }
	var cells = document.querySelectorAll('.wb-schedule__cell');
	var countEl = document.getElementById('sc-selected-count');
	var maxCount = 0;
	Object.keys(data.counts || {}).forEach(function (key) {
		if (data.counts[key] > maxCount) maxCount = data.counts[key];
	});

	function paintCell(cell) {
		var count = parseInt(cell.getAttribute('data-count'), 10) || 0;
		var isSelected = selected.has(cell.getAttribute('data-slot'));
		cell.classList.toggle('is-selected', isSelected);
		cell.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
		if (!isSelected && count > 0 && maxCount > 0) {
			cell.style.background = 'rgba(47, 111, 237, ' + (0.12 + 0.5 * (count / maxCount)).toFixed(2) + ')';
		} else {
			cell.style.background = '';
		}
	}

	function paintAll() {
		cells.forEach(paintCell);
		countEl.textContent = '選択中：' + selected.size + 'コマ';
	}

	cells.forEach(function (cell) {
		cell.addEventListener('click', function () {
			var key = cell.getAttribute('data-slot');
			if (selected.has(key)) {
				selected.delete(key);
			} else {
				selected.add(key);
			}
			paintCell(cell);
			countEl.textContent = '選択中：' + selected.size + 'コマ';
		});
	});
	paintAll();

	var answerForm = document.getElementById('wb-schedule-answer');
	var answerError = document.getElementById('sc-answer-error');
	var answerSubmit = document.getElementById('sc-answer-submit');

	answerForm.addEventListener('submit', function (e) {
		e.preventDefault();
		answerError.hidden = true;
		if (selected.size === 0) {
			showError(answerError, '希望日時を1つ以上選択してください。');
			window.scrollTo({ top: 0, behavior: 'smooth' });
			return;
		}
		answerSubmit.disabled = true;
		var nickname = document.getElementById('sc-nickname').value;
		var params = {
			token: data.token,
			nickname: nickname,
			slots: JSON.stringify(Array.from(selected))
		};
		var answerToken = answerForm.querySelector('[name="cf-turnstile-response"]');
		params['cf-turnstile-response'] = answerToken ? answerToken.value : '';
		var action;
		if (editing) {
			action = 'wb_schedule_update';
			params.answer_id = editing.id;
			params.password = editing.password;
		} else {
			action = 'wb_schedule_answer';
			params.password = document.getElementById('sc-password').value;
		}
		post(action, params).then(function (res) {
			if (res.success) {
				window.location.reload();
			} else {
				showError(answerError, (res.data && res.data.message) || '登録に失敗しました。');
				answerSubmit.disabled = false;
			}
		}).catch(function () {
			showError(answerError, '通信エラーが発生しました。もう一度お試しください。');
			answerSubmit.disabled = false;
		});
	});

	/* Edit flow: pencil -> password -> load selections */
	var authForm = document.getElementById('sc-edit-auth');
	var authError = document.getElementById('sc-edit-error');
	var pendingAnswerId = null;

	document.querySelectorAll('[data-edit-answer]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			pendingAnswerId = btn.getAttribute('data-edit-answer');
			authForm.hidden = false;
			authError.hidden = true;
			document.getElementById('sc-edit-password').value = '';
			authForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
			document.getElementById('sc-edit-password').focus();
		});
	});

	if (authForm) {
		document.getElementById('sc-edit-auth-cancel').addEventListener('click', function () {
			authForm.hidden = true;
			pendingAnswerId = null;
		});

		authForm.addEventListener('submit', function (e) {
			e.preventDefault();
			authError.hidden = true;
			var password = document.getElementById('sc-edit-password').value;
			post('wb_schedule_edit_auth', {
				token: data.token,
				answer_id: pendingAnswerId,
				password: password
			}).then(function (res) {
				if (!res.success) {
					showError(authError, (res.data && res.data.message) || 'パスワードが正しくありません。');
					return;
				}
				editing = { id: pendingAnswerId, password: password };
				authForm.hidden = true;
				selected = new Set(res.data.slots || []);
				paintAll();
				document.getElementById('sc-nickname').value = res.data.nickname;
				document.getElementById('sc-password-wrap').hidden = true;
				document.getElementById('sc-password').required = false;
				document.getElementById('sc-answer-heading').textContent = '回答を編集';
				document.getElementById('sc-answer-hint').textContent = '希望日時を変更して「変更を保存する」を押してください。';
				answerSubmit.textContent = '変更を保存する';
				document.getElementById('sc-edit-actions').hidden = false;
				document.getElementById('sc-grid').scrollIntoView({ behavior: 'smooth', block: 'start' });
			}).catch(function () {
				showError(authError, '通信エラーが発生しました。もう一度お試しください。');
			});
		});
	}

	document.getElementById('sc-edit-cancel').addEventListener('click', function () {
		window.location.reload();
	});

	var deleteBtn = document.getElementById('sc-edit-delete');
	deleteBtn.addEventListener('click', function () {
		if (!editing) return;
		if (!deleteBtn.dataset.armed) {
			deleteBtn.dataset.armed = '1';
			deleteBtn.textContent = '本当に削除する（もう一度押す）';
			setTimeout(function () {
				delete deleteBtn.dataset.armed;
				deleteBtn.textContent = '回答を削除する';
			}, 4000);
			return;
		}
		post('wb_schedule_delete', {
			token: data.token,
			answer_id: editing.id,
			password: editing.password
		}).then(function (res) {
			if (res.success) {
				window.location.reload();
			} else {
				showError(answerError, (res.data && res.data.message) || '削除に失敗しました。');
			}
		});
	});
})();
