/* WeBlock Custom Fields: Dashicons picker */
(function () {
	'use strict';

	var modal = null;
	var activeField = null;

	function isImageValue(value) {
		return value.indexOf('http://') === 0 || value.indexOf('https://') === 0 ||
			value.indexOf('data:') === 0 || value.indexOf('/') === 0;
	}

	function updatePreview(field) {
		var input = field.querySelector('input[type="text"]');
		var preview = field.querySelector('.wbcf-icon-field__preview');
		if (!input || !preview) { return; }
		var value = input.value.replace(/^\s+|\s+$/g, '');
		preview.innerHTML = '';
		if (value && isImageValue(value)) {
			var img = document.createElement('img');
			img.src = value;
			img.alt = '';
			preview.appendChild(img);
		} else {
			var span = document.createElement('span');
			span.className = 'dashicons ' + (value || 'dashicons-admin-generic');
			preview.appendChild(span);
		}
	}

	function openModal(field) {
		if (!modal) { return; }
		activeField = field;
		modal.hidden = false;
		var search = modal.querySelector('.wbcf-icon-modal__search');
		if (search) {
			search.value = '';
			filterIcons('');
			search.focus();
		}
	}

	function closeModal() {
		if (!modal) { return; }
		modal.hidden = true;
		activeField = null;
	}

	function filterIcons(query) {
		if (!modal) { return; }
		query = (query || '').toLowerCase();
		var items = modal.querySelectorAll('.wbcf-icon-modal__item');
		for (var i = 0; i < items.length; i++) {
			var name = items[i].getAttribute('data-icon') || '';
			items[i].style.display = (!query || name.toLowerCase().indexOf(query) !== -1) ? '' : 'none';
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		modal = document.querySelector('.wbcf-icon-modal');
		if (!modal) { return; }

		document.addEventListener('click', function (event) {
			var pick = event.target.closest('.wbcf-icon-field__pick');
			if (pick) {
				openModal(pick.closest('.wbcf-icon-field'));
				return;
			}
			var item = event.target.closest('.wbcf-icon-modal__item');
			if (item && activeField) {
				var input = activeField.querySelector('input[type="text"]');
				if (input) {
					input.value = item.getAttribute('data-icon');
					updatePreview(activeField);
				}
				closeModal();
				return;
			}
			if (event.target.closest('.wbcf-icon-modal__close') || event.target.classList.contains('wbcf-icon-modal__overlay')) {
				closeModal();
			}
		});

		modal.querySelector('.wbcf-icon-modal__search').addEventListener('input', function (event) {
			filterIcons(event.target.value);
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && modal && !modal.hidden) { closeModal(); }
		});

		var fields = document.querySelectorAll('.wbcf-icon-field');
		for (var i = 0; i < fields.length; i++) {
			(function (field) {
				var input = field.querySelector('input[type="text"]');
				if (input) {
					input.addEventListener('input', function () { updatePreview(field); });
				}
			})(fields[i]);
		}
	});
})();
