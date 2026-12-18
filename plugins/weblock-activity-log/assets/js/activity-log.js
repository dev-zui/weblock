/**
 * WeBlock Activity Log — admin screen behaviour.
 * Detail row toggle and manual-cleanup confirmation only.
 */
(function () {
	'use strict';

	// Expandable detail rows in the log list.
	document.querySelectorAll('.wbal-detail-toggle').forEach(function (button) {
		button.addEventListener('click', function () {
			var target = document.getElementById(button.getAttribute('data-target'));
			if (!target) {
				return;
			}
			var willOpen = target.hidden;
			target.hidden = !willOpen;
			button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
		});
	});

	// Confirm before manually deleting old logs.
	var cleanupForm = document.querySelector('.wbal-cleanup-form');
	if (cleanupForm) {
		cleanupForm.addEventListener('submit', function (event) {
			if (!window.confirm('保持期間を過ぎたログを削除します。よろしいですか？')) {
				event.preventDefault();
			}
		});
	}
})();
