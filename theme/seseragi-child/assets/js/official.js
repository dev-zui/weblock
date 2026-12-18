/**
 * SESERAGI公式サイト用: スクロールでふわっと表示する控えめなアニメーション。
 * JSが無効でもコンテンツはそのまま表示されます（クラス付与はJS側だけ）。
 */
(function () {
	'use strict';
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		return;
	}
	if (!('IntersectionObserver' in window)) {
		return;
	}
	var targets = document.querySelectorAll(
		'body.home .p-pattern-heading, body.home .p-pattern-card, ' +
		'body.home .p-pattern-stats > .wp-block-column, body.home .p-pattern-faq details'
	);
	if (!targets.length) {
		return;
	}
	var observer = new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			if (entry.isIntersecting) {
				entry.target.classList.add('is-inview');
				observer.unobserve(entry.target);
			}
		});
	}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

	targets.forEach(function (el, i) {
		el.classList.add('ssr-reveal');
		/* 同じ並びのカードが少しずつずれて出るように */
		el.style.transitionDelay = ((i % 3) * 70) + 'ms';
		observer.observe(el);
	});
})();
