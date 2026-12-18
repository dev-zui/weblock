(function () {
	'use strict';
	document.addEventListener('submit', function (event) {
		var form = event.target;
		var message = form.getAttribute && form.getAttribute('data-wbf-confirm');
		if (message && !window.confirm(message)) {
			event.preventDefault();
		}
	});
})();

(function () {
	'use strict';
	function markMine(box) {
		var key = 'wbf_react_' + box.dataset.type + '_' + box.dataset.id;
		var mine = (document.cookie.match(new RegExp('(?:^|; )' + key + '=([^;]*)')) || [])[1] || '';
		box.querySelectorAll('[data-reaction]').forEach(function (btn) {
			btn.classList.toggle('is-mine', btn.dataset.reaction === mine);
		});
	}
	document.querySelectorAll('[data-wbf-reactions]').forEach(function (box) {
		markMine(box);
		box.addEventListener('click', function (event) {
			var btn = event.target.closest('[data-reaction]');
			if (!btn || btn.disabled || typeof wbfReaction === 'undefined') { return; }
			btn.disabled = true;
			var body = new URLSearchParams({
				action: 'wbf_reaction', _ajax_nonce: wbfReaction.nonce,
				type: box.dataset.type, id: box.dataset.id, reaction: btn.dataset.reaction
			});
			fetch(wbfReaction.ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success) {
						box.querySelector('[data-count="good"]').textContent = res.data.good;
						box.querySelector('[data-count="bad"]').textContent = res.data.bad;
						box.querySelectorAll('[data-reaction]').forEach(function (b) {
							b.classList.toggle('is-mine', b.dataset.reaction === res.data.mine);
						});
					}
				})
				.finally(function () { btn.disabled = false; });
		});
	});
})();
