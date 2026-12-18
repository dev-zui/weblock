(function () {
	'use strict';

	var toggle = document.getElementById('wb-nav-toggle');
	var nav = document.getElementById('wb-nav');
	var overlay = document.getElementById('wb-nav-overlay');
	if (toggle && nav) {
		var setNav = function (open) {
			nav.classList.toggle('is-open', open);
			if (overlay) {
				overlay.classList.toggle('is-open', open);
			}
			document.body.classList.toggle('wb-nav-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			toggle.setAttribute('aria-label', open ? 'メニューを閉じる' : 'メニューを開く');
		};
		toggle.addEventListener('click', function () {
			setNav(!nav.classList.contains('is-open'));
		});
		nav.addEventListener('click', function (event) {
			if (event.target.closest('a')) {
				setNav(false);
			}
		});
		if (overlay) {
			overlay.addEventListener('click', function () {
				setNav(false);
			});
		}
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && nav.classList.contains('is-open')) {
				setNav(false);
				toggle.focus();
			}
		});
	}

	var header = document.getElementById('wb-header');
	if (header) {
		var onScroll = function () {
			header.classList.toggle('is-scrolled', window.scrollY > 8);
		};
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}
})();

/* GA4 events via GTM dataLayer */
(function () {
	'use strict';
	window.dataLayer = window.dataLayer || [];
	function push(event, params) {
		var data = { event: event };
		if (params) {
			Object.keys(params).forEach(function (k) { data[k] = params[k]; });
		}
		window.dataLayer.push(data);
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a');
		if (!a || !a.href) { return; }
		var url = a.href;
		var text = (a.textContent || '').trim().slice(0, 80);
		if (/\.zip($|\?)/.test(url) || text.indexOf('ダウンロード') !== -1) {
			push('download_click', { link_url: url, link_text: text });
		} else if (url.indexOf('/products/') !== -1 && url !== window.location.href) {
			push('product_click', { link_url: url, link_text: text });
		} else if (url.indexOf('/register/') !== -1) {
			push('register_click', { link_text: text });
		} else if (url.indexOf('/forum/') !== -1) {
			push('forum_click', { link_url: url, link_text: text });
		}
	});
	document.addEventListener('submit', function (e) {
		var form = e.target;
		var action = form.getAttribute('action') || window.location.pathname;
		if (form.querySelector('[name="wbm_username"], [name="wb_username"]') || action.indexOf('/register') !== -1) {
			push('sign_up', { method: 'email' });
		} else if (action.indexOf('/login') !== -1) {
			push('login', { method: 'email' });
		} else if (form.querySelector('[name="wbf_action"][value="new_topic"]')) {
			push('forum_topic_post');
		} else if (form.querySelector('[name="wbf_action"][value="reply"], [name="comment"]') && window.location.pathname.indexOf('/forum/') !== -1) {
			push('forum_reply_post');
		} else if (action.indexOf('/contact') !== -1) {
			push('contact_submit');
		}
	});
})();

/* Centre short (non-sentence) Rich Table body cells on this site. */
document.querySelectorAll('.wbrt-wrap td').forEach(function (td) {
	var text = td.textContent.trim();
	if (text.length <= 24 && !/[。！？]/.test(text)) { td.classList.add('wb-cell-center'); }
});
