/**
 * SESERAGI front-end JS (vanilla, no jQuery).
 * Every feature can be disabled via the seseragi_js_features filter,
 * and the whole file via the customizer / seseragi_js_enabled filter.
 */
(function () {
	'use strict';
	var config = window.seseragiConfig || {};
	var features = config.features || {};

	if (config.drawerSide === 'left') {
		document.body.classList.add('drawer-left');
	}

	function trapFocus(panel) {
		var focusable = panel.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])');
		if (focusable.length) {
			focusable[0].focus();
		}
	}

	/* Drawer */
	if (features.drawer !== false) {
		var drawer = document.getElementById('seseragi-drawer');
		var openBtn = document.querySelector('.js-drawer-open');
		if (drawer && openBtn) {
			var openDrawer = function () {
				drawer.classList.add('is-open');
				drawer.setAttribute('aria-hidden', 'false');
				openBtn.setAttribute('aria-expanded', 'true');
				document.body.classList.add('is-drawer-open');
				trapFocus(drawer);
			};
			var closeDrawer = function () {
				drawer.classList.remove('is-open');
				drawer.setAttribute('aria-hidden', 'true');
				openBtn.setAttribute('aria-expanded', 'false');
				document.body.classList.remove('is-drawer-open');
				openBtn.focus();
			};
			openBtn.addEventListener('click', openDrawer);
			drawer.querySelectorAll('.js-drawer-close').forEach(function (el) {
				el.addEventListener('click', closeDrawer);
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
					closeDrawer();
				}
			});
		}
	}

	/* Search modal */
	if (features.search !== false) {
		var modal = document.getElementById('seseragi-search');
		var searchBtn = document.querySelector('.js-search-open');
		if (modal && searchBtn) {
			var openSearch = function () {
				modal.classList.add('is-open');
				modal.setAttribute('aria-hidden', 'false');
				document.body.classList.add('is-search-open');
				var input = modal.querySelector('input[type="search"]');
				if (input) {
					input.focus();
				}
			};
			var closeSearch = function () {
				modal.classList.remove('is-open');
				modal.setAttribute('aria-hidden', 'true');
				document.body.classList.remove('is-search-open');
				searchBtn.focus();
			};
			searchBtn.addEventListener('click', openSearch);
			modal.querySelectorAll('.js-search-close').forEach(function (el) {
				el.addEventListener('click', closeSearch);
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && modal.classList.contains('is-open')) {
					closeSearch();
				}
			});
		}
	}

	/* Submenu: touch support for header nav */
	if (features.submenu !== false) {
		document.querySelectorAll('.p-gnav__list .menu-item-has-children > a').forEach(function (link) {
			link.addEventListener('click', function (e) {
				var item = link.parentElement;
				if (window.innerWidth < 1000 && !item.classList.contains('is-open')) {
					e.preventDefault();
					item.classList.add('is-open');
				}
			});
		});
	}

	/* Page top */
	if (features.pagetop !== false) {
		var pagetop = document.querySelector('.js-pagetop');
		if (pagetop) {
			window.addEventListener('scroll', function () {
				pagetop.classList.toggle('is-visible', window.scrollY > 400);
			}, { passive: true });
			pagetop.addEventListener('click', function () {
				window.scrollTo({ top: 0, behavior: 'smooth' });
			});
		}
	}

	/* Copy share link */
	if (features.copyLink !== false && navigator.clipboard) {
		document.querySelectorAll('.p-share__link--copy').forEach(function (link) {
			link.addEventListener('click', function (e) {
				e.preventDefault();
				navigator.clipboard.writeText(link.href).then(function () {
					var original = link.textContent;
					link.textContent = 'コピーしました';
					setTimeout(function () {
						link.textContent = original;
					}, 2000);
				});
			});
		});
	}

	/* Sticky header state */
	if (config.sticky) {
		window.addEventListener('scroll', function () {
			document.body.classList.toggle('is-scrolled', window.scrollY > 10);
		}, { passive: true });
	}
})();
