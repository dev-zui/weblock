(function () {
	'use strict';

	function previewStructure(input) {
		var cell = input.closest('td');
		if (!cell) return;
		var out = cell.querySelector('.wbcc-preview');
		if (!out) return;
		var value = input.value.trim().replace(/^\/+|\/+$/g, '');
		if (!value) {
			out.textContent = '';
			return;
		}
		var sample = {};
		try {
			sample = JSON.parse(input.getAttribute('data-sample') || '{}');
		} catch (e) {
			sample = {};
		}
		var homePath = input.getAttribute('data-home-path') || '/';
		var path = value
			.replace(/%postname%/g, sample.postname || 'sample-post')
			.replace(/%post_id%/g, sample.post_id || '123')
			.replace(/%category%/g, sample.category || 'update')
			.replace(/%year%/g, sample.year || '2026')
			.replace(/%monthnum%/g, sample.monthnum || '01')
			.replace(/%day%/g, sample.day || '01');
		out.textContent = '例: ' + homePath.replace(/\/?$/, '/') + path + '/';
	}

	function previewTaxonomy(baseInput) {
		var cell = baseInput.closest('td');
		if (!cell) return;
		var out = cell.querySelector('.wbcc-tax-preview');
		var toggle = cell.querySelector('.wbcc-tax-set');
		if (!out) return;
		if (!toggle || !toggle.checked) {
			out.textContent = '';
			return;
		}
		var base = baseInput.value.trim().replace(/^\/+|\/+$/g, '');
		var slug = baseInput.getAttribute('data-sample-slug') || 'update';
		var homePath = baseInput.getAttribute('data-home-path') || '/';
		out.textContent = '例: ' + homePath.replace(/\/?$/, '/') + (base ? base + '/' : '') + slug + '/';
	}

	document.querySelectorAll('.wbcc-structure').forEach(function (input) {
		previewStructure(input);
		input.addEventListener('input', function () {
			previewStructure(input);
		});
	});

	document.querySelectorAll('.wbcc-tax-base').forEach(function (input) {
		previewTaxonomy(input);
		input.addEventListener('input', function () {
			previewTaxonomy(input);
		});
		var cell = input.closest('td');
		var toggle = cell ? cell.querySelector('.wbcc-tax-set') : null;
		if (toggle) {
			toggle.addEventListener('change', function () {
				previewTaxonomy(input);
			});
		}
	});
})();
