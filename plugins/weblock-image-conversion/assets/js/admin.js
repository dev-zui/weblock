(function () {
	'use strict';

	if (typeof wbicAdmin === 'undefined') {
		return;
	}

	function post(action, params) {
		var body = new URLSearchParams();
		body.set('action', action);
		Object.keys(params || {}).forEach(function (key) {
			body.set(key, params[key]);
		});
		return fetch(wbicAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		}).then(function (res) { return res.json(); });
	}

	/* Bulk conversion */
	var button = document.getElementById('wbic-bulk-start');
	if (button) {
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
			post('wbic_bulk_convert', { nonce: wbicAdmin.nonce })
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
	}

	/* Delete pre-conversion original files */
	var cleanupStatus = document.getElementById('wbic-cleanup-status');
	var cleanupLog = document.getElementById('wbic-cleanup-log');

	function cleanupAddLog(text) {
		if (!cleanupLog) {
			return;
		}
		var li = document.createElement('li');
		li.textContent = text;
		cleanupLog.appendChild(li);
	}

	function reloadSoon() {
		if (cleanupStatus) {
			cleanupStatus.textContent = wbicAdmin.i18n.deleteDone;
		}
		setTimeout(function () { window.location.reload(); }, 1200);
	}

	var deleteAll = document.getElementById('wbic-delete-originals');
	if (deleteAll) {
		deleteAll.addEventListener('click', function () {
			if (!window.confirm(wbicAdmin.i18n.confirmDeleteOriginals)) {
				return;
			}
			deleteAll.disabled = true;
			if (cleanupStatus) {
				cleanupStatus.textContent = wbicAdmin.i18n.deleting;
			}
			(function step() {
				post('wbic_delete_originals', { nonce: wbicAdmin.cleanupNonce })
					.then(function (json) {
						if (!json.success) {
							if (cleanupStatus) {
								cleanupStatus.textContent = (json.data && json.data.message) || wbicAdmin.i18n.error;
							}
							deleteAll.disabled = false;
							return;
						}
						(json.data.messages || []).forEach(cleanupAddLog);
						if (json.data.done || !json.data.deleted) {
							reloadSoon();
						} else {
							step();
						}
					})
					.catch(function () {
						if (cleanupStatus) {
							cleanupStatus.textContent = wbicAdmin.i18n.error;
						}
						deleteAll.disabled = false;
					});
			})();
		});
	}

	document.querySelectorAll('.wbic-delete-one').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (!window.confirm(wbicAdmin.i18n.confirmDeleteOne)) {
				return;
			}
			btn.disabled = true;
			post('wbic_delete_originals', { nonce: wbicAdmin.cleanupNonce, id: btn.getAttribute('data-id') })
				.then(function (json) {
					if (json.success) {
						(json.data.messages || []).forEach(cleanupAddLog);
						reloadSoon();
					} else {
						cleanupAddLog((json.data && json.data.message) || wbicAdmin.i18n.error);
						btn.disabled = false;
					}
				})
				.catch(function () {
					cleanupAddLog(wbicAdmin.i18n.error);
					btn.disabled = false;
				});
		});
	});

	document.querySelectorAll('.wbic-rewrite-now').forEach(function (btn) {
		btn.addEventListener('click', function () {
			btn.disabled = true;
			post('wbic_rewrite_now', { nonce: wbicAdmin.cleanupNonce, id: btn.getAttribute('data-id') })
				.then(function (json) {
					if (json.success) {
						cleanupAddLog(json.data.message);
						reloadSoon();
					} else {
						cleanupAddLog((json.data && json.data.message) || wbicAdmin.i18n.error);
						btn.disabled = false;
					}
				})
				.catch(function () {
					cleanupAddLog(wbicAdmin.i18n.error);
					btn.disabled = false;
				});
		});
	});
})();
