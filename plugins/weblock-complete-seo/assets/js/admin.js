(function () {
	'use strict';

	// Character counters + search preview (meta box).
	var limits = { 'wbcs-title': 32, 'wbcs-description': 120 };
	Object.keys(limits).forEach(function (id) {
		var input = document.getElementById(id);
		var counter = document.querySelector('[data-wbcs-count="' + id + '"]');
		if (!input || !counter) { return; }
		function update() {
			var len = input.value.length;
			counter.textContent = len + ' / ' + limits[id] + '文字';
			counter.classList.toggle('is-over', len > limits[id]);
		}
		input.addEventListener('input', update);
		update();
	});

	var titleInput = document.getElementById('wbcs-title');
	var descInput = document.getElementById('wbcs-description');
	var previewTitle = document.querySelector('[data-wbcs-preview-title]');
	var previewDesc = document.querySelector('[data-wbcs-preview-desc]');
	if (titleInput && previewTitle) {
		titleInput.addEventListener('input', function () {
			previewTitle.textContent = titleInput.value || titleInput.placeholder;
		});
	}
	if (descInput && previewDesc) {
		descInput.addEventListener('input', function () {
			previewDesc.textContent = descInput.value;
		});
	}

	// Media picker buttons.
	document.querySelectorAll('[data-wbcs-media]').forEach(function (button) {
		button.addEventListener('click', function () {
			var target = document.getElementById(button.getAttribute('data-wbcs-media'));
			if (!target || typeof wp === 'undefined' || !wp.media) { return; }
			var frame = wp.media({
				title: '画像を選択',
				button: { text: 'この画像を使う' },
				multiple: false
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				target.value = attachment.url;
			});
			frame.open();
		});
	});
})();
