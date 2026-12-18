/**
 * SESERAGI admin settings: pill tabs, colour picker, range sync,
 * media image picker. Loaded only on the SESERAGI settings page.
 */
(function ($) {
	'use strict';

	// --- Pill tabs: switch panels without losing unsaved edits. ---
	var $links = $('.ssr-settings [data-ssr-tab]');
	var $panels = $('.ssr-settings [data-ssr-panel]');
	var $tabInput = $('.ssr-settings input[name="seseragi_tab"]');

	function activateTab(slug, pushHash) {
		var found = false;
		$panels.each(function () {
			var match = $(this).attr('data-ssr-panel') === slug;
			$(this).prop('hidden', !match);
			if (match) {
				found = true;
			}
		});
		if (!found) {
			return;
		}
		$links.each(function () {
			var match = $(this).attr('data-ssr-tab') === slug;
			$(this).toggleClass('is-active', match).attr('aria-selected', match ? 'true' : 'false');
		});
		$tabInput.val(slug);
		if (pushHash && window.history && window.history.replaceState) {
			window.history.replaceState(null, '', '#tab-' + slug);
		}
	}

	if ($links.length && $panels.length) {
		var initial = $tabInput.val() || 'global';
		var hash = window.location.hash.replace('#tab-', '');
		if (hash && $panels.filter('[data-ssr-panel="' + hash + '"]').length) {
			initial = hash;
		}
		activateTab(initial, false);
		$links.on('click', function (event) {
			event.preventDefault();
			activateTab($(this).attr('data-ssr-tab'), true);
		});
	}

	// --- Toggle label follows the switch state. ---
	$('.ssr-settings .wb-ui-toggle input[type="checkbox"]').on('change', function () {
		var $label = $(this).siblings('span');
		if ($label.length) {
			$label.text(this.checked ? '有効' : '無効');
		}
	});

	// --- Colour picker. ---
	if ($.fn.wpColorPicker) {
		$('.ssr-settings .seseragi-color-field').wpColorPicker();
	}

	// --- Range slider <-> number input sync. ---
	$('.ssr-settings .ssr-range').each(function () {
		var $slider = $(this).find('.ssr-range__slider');
		var $number = $(this).find('.ssr-range__number');
		$slider.on('input', function () {
			$number.val($slider.val());
		});
		$number.on('input', function () {
			$slider.val($number.val());
		});
	});

	// --- Image field: media library picker + preview + clear. ---
	$('.ssr-settings .ssr-image-field').each(function () {
		var $field = $(this);
		var $url = $field.find('.ssr-image-field__url');
		var $preview = $field.find('.ssr-image-field__preview');
		var frame = null;

		function refreshPreview() {
			var url = $.trim($url.val());
			if (url) {
				$preview.attr('src', url).prop('hidden', false);
			} else {
				$preview.removeAttr('src').prop('hidden', true);
			}
		}

		$field.find('.ssr-image-field__select').on('click', function (event) {
			event.preventDefault();
			if (!window.wp || !wp.media) {
				return;
			}
			if (!frame) {
				frame = wp.media({
					title: (window.seseragiAdmin && seseragiAdmin.mediaTitle) || '画像を選択',
					button: { text: (window.seseragiAdmin && seseragiAdmin.mediaButton) || 'この画像を使う' },
					library: { type: 'image' },
					multiple: false
				});
				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					$url.val(attachment.url).trigger('change');
					refreshPreview();
				});
			}
			frame.open();
		});
		$field.find('.ssr-image-field__clear').on('click', function (event) {
			event.preventDefault();
			$url.val('').trigger('change');
			refreshPreview();
		});
		$url.on('change', refreshPreview);
	});
})(jQuery);
