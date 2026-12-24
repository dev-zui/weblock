/*
 * WeBlock Dark Admin — admin-bar theme toggle.
 * Flips the wbda-dark class on <body> instantly and saves the choice
 * to the current user's meta via AJAX.
 */
(function () {
	'use strict';

	var data = window.wbdaData || {};

	document.addEventListener('DOMContentLoaded', function () {
		var node = document.getElementById('wp-admin-bar-wbda-toggle');
		if (!node) { return; }
		var link = node.querySelector('a');
		if (!link) { return; }
		link.addEventListener('click', function (event) {
			event.preventDefault();
			var dark = !document.body.classList.contains('wbda-dark');
			document.body.classList.toggle('wbda-dark', dark);
			var fd = new FormData();
			fd.append('action', 'wbda_save_theme');
			fd.append('nonce', data.nonce);
			fd.append('theme', dark ? 'dark' : 'light');
			fetch(data.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.catch(function () {});
		});
	});
})();
