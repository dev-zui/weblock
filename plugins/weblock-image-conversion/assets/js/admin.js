(function () {
	'use strict';

	var button = document.getElementById('wbic-bulk-start');
	if (!button || typeof wbicAdmin === 'undefined') {
		return;
	}
	var status = document.getElementById('wbic-bulk-status');
	var log = document.getElementById('wbic-bulk-log');
	var progress = document.querySelector('.wbic-progress');
	var bar = document.getElementById('wbic-bulk-bar');
	var initialRemaining = null;
	var doneCount = 0;

	function addLog(text) {
		var li = document.createElement('li');
		li.textContent = text;
		log.appendChild(li);
	}

	function step() {
		var body = new URLSearchParams();
		body.set('action', 'wbic_bulk_convert');
		body.set('nonce', wbicAdmin.nonce);
		fetch(wbicAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		})
			.then(function (res) { return res.json(); })
			.then(function (json) {
				if (!json.success) {
					status.textContent = (json.data && json.data.message) || wbicAdmin.i18n.error;
					button.disabled = false;
					return;
				}
				var data = json.data;
				(data.messages || []).forEach(addLog);
				doneCount += data.processed + data.skipped;
				if (initialRemaining === null) {
					initialRemaining = doneCount + data.remaining;
				}
				if (progress && bar && initialRemaining > 0) {
					progress.hidden = false;
					bar.style.width = Math.min(100, Math.round((doneCount / initialRemaining) * 100)) + '%';
				}
				if (data.done) {
					status.textContent = wbicAdmin.i18n.done;
					button.disabled = true;
					if (bar) {
						bar.style.width = '100%';
					}
				} else {
					status.textContent = wbicAdmin.i18n.remaining.replace('%d', data.remaining);
					step();
				}
			})
			.catch(function () {
				status.textContent = wbicAdmin.i18n.error;
				button.disabled = false;
			});
	}

	button.addEventListener('click', function () {
		button.disabled = true;
		status.textContent = wbicAdmin.i18n.running;
		log.innerHTML = '';
		initialRemaining = null;
		doneCount = 0;
		step();
	});
})();
