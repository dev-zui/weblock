(function () {
	'use strict';

	function post(action, params) {
		var body = new URLSearchParams();
		body.set('action', action);
		body.set('nonce', WB_POLL.nonce);
		Object.keys(params).forEach(function (key) {
			var value = params[key];
			if (Array.isArray(value)) {
				value.forEach(function (v) { body.append(key + '[]', v); });
			} else {
				body.set(key, value);
			}
		});
		return fetch(WB_POLL.ajaxurl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
			credentials: 'same-origin'
		}).then(function (r) { return r.json(); });
	}

	function turnstileToken(form) {
		var field = form.querySelector('[name="cf-turnstile-response"]');
		return field ? field.value : '';
	}

	function showError(el, message) {
		if (!el) return;
		el.textContent = message;
		el.hidden = false;
	}

	/* Create form: add option rows */
	var addBtn = document.getElementById('wb-poll-add-option');
	if (addBtn) {
		addBtn.addEventListener('click', function () {
			var wrap = document.getElementById('wb-poll-options');
			var count = wrap.querySelectorAll('.wb-poll__option-row').length;
			if (count >= 20) return;
			var row = document.createElement('div');
			row.className = 'wb-poll__option-row';
			var input = document.createElement('input');
			input.className = 'wb-auth__input';
			input.type = 'text';
			input.name = 'options[]';
			input.maxLength = 191;
			input.placeholder = '選択肢' + (count + 1) + '（任意）';
			row.appendChild(input);
			wrap.appendChild(row);
			input.focus();
		});
	}

	var createForm = document.getElementById('wb-poll-create');
	if (createForm) {
		createForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var errorEl = document.getElementById('wb-poll-create-error');
			errorEl.hidden = true;
			var options = Array.prototype.map.call(
				createForm.querySelectorAll('[name="options[]"]'),
				function (input) { return input.value.trim(); }
			).filter(Boolean);
			post('wb_poll_create', {
				title: createForm.title.value.trim(),
				description: createForm.description.value.trim(),
				options: options,
				multiple: createForm.multiple.checked ? '1' : '',
				show_results: createForm.show_results.value,
				deadline: createForm.deadline.value,
				'cf-turnstile-response': turnstileToken(createForm)
			}).then(function (res) {
				if (res.success) {
					window.location.href = res.data.url;
				} else {
					showError(errorEl, res.data.message);
					if (window.turnstile) window.turnstile.reset();
				}
			}).catch(function () {
				showError(errorEl, '通信エラーが発生しました。もう一度お試しください。');
			});
		});
	}

	/* Vote form */
	var voteForm = document.getElementById('wb-poll-vote');
	if (voteForm) {
		voteForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var errorEl = document.getElementById('wb-poll-vote-error');
			if (errorEl) errorEl.hidden = true;
			var selected = Array.prototype.map.call(
				voteForm.querySelectorAll('[name="option_ids[]"]:checked'),
				function (input) { return input.value; }
			);
			if (!selected.length) {
				showError(errorEl, '選択肢を選んでください。');
				return;
			}
			post('wb_poll_vote', {
				token: voteForm.getAttribute('data-token'),
				option_ids: selected,
				'cf-turnstile-response': turnstileToken(voteForm)
			}).then(function (res) {
				if (!res.success) {
					showError(errorEl, res.data.message);
					if (window.turnstile) window.turnstile.reset();
					return;
				}
				var voters = res.data.voters;
				var votersEl = document.querySelector('[data-poll-voters]');
				if (votersEl) votersEl.textContent = voters;
				res.data.options.forEach(function (opt) {
					var row = voteForm.querySelector('[data-option-id="' + opt.id + '"]');
					if (!row) return;
					var percent = voters > 0 ? Math.round(opt.votes / voters * 100) : 0;
					row.querySelector('[data-poll-bar]').style.width = percent + '%';
					row.querySelector('[data-poll-votes]').textContent = opt.votes;
					row.querySelector('[data-poll-percent]').textContent = percent;
					row.querySelector('[data-poll-result]').hidden = false;
					row.classList.toggle('is-mine', res.data.mine.indexOf(opt.id) !== -1);
				});
				var done = document.getElementById('wb-poll-vote-done');
				if (done) done.hidden = false;
				var submit = voteForm.querySelector('[type="submit"]');
				if (submit) submit.textContent = '投票を変更する';
				if (window.turnstile) window.turnstile.reset();
			}).catch(function () {
				showError(errorEl, '通信エラーが発生しました。もう一度お試しください。');
			});
		});
	}

	var copyBtn = document.getElementById('wb-poll-copy');
	if (copyBtn) {
		copyBtn.addEventListener('click', function () {
			var input = document.getElementById('wb-poll-url');
			input.select();
			var done = function () {
				copyBtn.textContent = 'コピーしました';
				setTimeout(function () { copyBtn.textContent = 'コピー'; }, 2000);
			};
			if (navigator.clipboard) {
				navigator.clipboard.writeText(input.value).then(done, done);
			} else {
				document.execCommand('copy');
				done();
			}
		});
	}
})();
