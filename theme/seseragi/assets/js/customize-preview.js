/**
 * SESERAGI customizer live preview.
 * postMessage settings update the --ssr-* CSS variables immediately,
 * mirroring seseragi_css_vars() in inc/setup.php.
 */
(function () {
	'use strict';

	var root = document.documentElement;
	var config = window.seseragiPreview || {};
	var linkFollows = !!config.linkFollows;
	var defaultLink = (config.defaultLink || '').toLowerCase();

	function setVar(name, value) {
		root.style.setProperty(name, value);
	}

	function hexToRgba(hex, alpha) {
		var m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
		if (!m) {
			return null;
		}
		var n = parseInt(m[1], 16);
		return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + alpha + ')';
	}

	// Core-block global styles (theme.json) are printed with static colours,
	// so mirror the main/link colour onto buttons and links explicitly.
	var override = document.createElement('style');
	override.id = 'seseragi-preview-overrides';
	document.head.appendChild(override);

	function refreshOverrides() {
		var main = getComputedStyle(root).getPropertyValue('--ssr-color-main').trim();
		var link = getComputedStyle(root).getPropertyValue('--ssr-color-link').trim();
		override.textContent =
			'.wp-block-button__link{background-color:' + main + ';border-color:' + main + '}' +
			'.is-style-outline .wp-block-button__link{background-color:transparent;color:' + main + '}' +
			'a:where(:not(.wp-element-button)){color:' + link + '}';
	}

	// setting key -> [css variable, unit]
	var map = {
		color_sub: ['--ssr-color-sub', ''],
		color_text: ['--ssr-color-text', ''],
		color_bg: ['--ssr-color-bg', ''],
		color_gray: ['--ssr-color-gray', ''],
		container_width: ['--ssr-container-width', 'px'],
		slim_width: ['--ssr-slim-width', 'px'],
		sidebar_width: ['--ssr-sidebar-width', 'px'],
		font_size: ['--ssr-font-size', 'px'],
		line_height: ['--ssr-line-height', ''],
		header_bg: ['--ssr-header-bg', ''],
		header_text: ['--ssr-header-text', ''],
		header_bar_bg: ['--ssr-header-bar-bg', ''],
		header_bar_text: ['--ssr-header-bar-text', ''],
		footer_bg: ['--ssr-footer-bg', ''],
		footer_text: ['--ssr-footer-text', ''],
		logo_width_pc: ['--ssr-logo-width-pc', 'px'],
		logo_width_sp: ['--ssr-logo-width-sp', 'px']
	};

	Object.keys(map).forEach(function (key) {
		wp.customize('seseragi_settings[' + key + ']', function (value) {
			value.bind(function (newValue) {
				setVar(map[key][0], newValue + map[key][1]);
			});
		});
	});

	wp.customize('seseragi_settings[color_main]', function (value) {
		value.bind(function (newValue) {
			setVar('--ssr-color-main', newValue);
			var ring = hexToRgba(newValue, 0.25);
			if (ring) {
				setVar('--ssr-focus-ring', '0 0 0 3px ' + ring);
			}
			// Untouched link colour follows the main colour (Seseragi::get_link_color).
			if (linkFollows) {
				setVar('--ssr-color-link', newValue);
			}
			refreshOverrides();
		});
	});

	wp.customize('seseragi_settings[color_link]', function (value) {
		value.bind(function (newValue) {
			linkFollows = !newValue || newValue.toLowerCase() === defaultLink;
			if (linkFollows) {
				var main = getComputedStyle(root).getPropertyValue('--ssr-color-main').trim();
				setVar('--ssr-color-link', main);
			} else {
				setVar('--ssr-color-link', newValue);
			}
			refreshOverrides();
		});
	});
})();
