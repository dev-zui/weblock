<?php
/**
 * CSS animation gallery template.
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="よく使う洗練されたCSSアニメーションを一覧表示。検索・プレビューして、ソースコードをそのままコピペで使えます。無料・登録不要。">
<?php wp_head(); ?>
</head>
<body class="wb-tool-page wb-tool-page--cssanim">
<?php wp_body_open(); ?>

<header class="wb-tool-header">
	<div class="wb-tool-header__inner">
		<a class="wb-tool-header__brand" href="<?php echo esc_url( home_url( '/tool/css-animations/' ) ); ?>">
			<span class="wb-tool-header__icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
			</span>
			<span class="wb-tool-header__name">CSSアニメーション集</span>
		</a>
		<a class="wb-tool-header__new" href="<?php echo esc_url( home_url( '/' ) ); ?>">他のWebアプリ・ゲーム</a>
	</div>
</header>

<main class="wb-tool-main wb-cssanim">
	<h1 class="wb-page__title">CSSアニメーション集</h1>
	<p class="wb-schedule__lead">よく使う洗練されたCSSアニメーションを一覧表示。気に入ったものをクリックするとソースコードが表示され、そのままコピペで使えます。会員登録不要・完全無料。</p>

	<div class="wb-cssanim__controls">
		<input type="search" id="wb-cssanim-search" class="wb-cssanim__search" placeholder="アニメーションを検索（例：フェード、ボタン、ローダー）" aria-label="アニメーションを検索">
		<div class="wb-cssanim__chips" id="wb-cssanim-chips"></div>
	</div>

	<p class="wb-cssanim__count" id="wb-cssanim-count"></p>
	<div class="wb-cssanim__grid" id="wb-cssanim-grid"></div>
	<p class="wb-cssanim__empty" id="wb-cssanim-empty" hidden>該当するアニメーションがありません。</p>
</main>

<div class="wb-cssanim-modal" id="wb-cssanim-modal" hidden role="dialog" aria-modal="true" aria-labelledby="wb-cssanim-modal-title">
	<div class="wb-cssanim-modal__backdrop" data-close></div>
	<div class="wb-cssanim-modal__panel">
		<div class="wb-cssanim-modal__head">
			<h2 id="wb-cssanim-modal-title"></h2>
			<button type="button" class="wb-cssanim-modal__close" data-close aria-label="閉じる">×</button>
		</div>
		<div class="wb-cssanim-modal__stage" id="wb-cssanim-modal-stage"></div>
		<p class="wb-cssanim-modal__label">HTML</p>
		<pre class="wb-cssanim-modal__code"><code id="wb-cssanim-modal-html"></code></pre>
		<p class="wb-cssanim-modal__label">CSS</p>
		<pre class="wb-cssanim-modal__code"><code id="wb-cssanim-modal-css"></code></pre>
		<div id="wb-cssanim-modal-js-wrap" hidden>
			<p class="wb-cssanim-modal__label">JavaScript <span class="wb-cssanim__jsbadge">JS必須</span></p>
			<pre class="wb-cssanim-modal__code"><code id="wb-cssanim-modal-js"></code></pre>
		</div>
		<div class="wb-cssanim-modal__actions">
			<button type="button" class="wb-cssanim-modal__copy" id="wb-cssanim-copy-html">HTMLをコピー</button>
			<button type="button" class="wb-cssanim-modal__copy wb-cssanim-modal__copy--main" id="wb-cssanim-copy-css">CSSをコピー</button>
			<button type="button" class="wb-cssanim-modal__copy" id="wb-cssanim-copy-js">JSをコピー</button>
			<button type="button" class="wb-cssanim-modal__copy" id="wb-cssanim-copy-both">全部コピー</button>
		</div>
	</div>
</div>

<footer class="wb-tool-footer">
	<div class="wb-tool-footer__inner">
		<span class="wb-tool-footer__label">開発・運営</span>
		<a class="wb-tool-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="WeBlock">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/weblock-logo.png' ); ?>" alt="WeBlock" onerror="this.style.display='none';">
		</a>
		<p class="wb-tool-footer__copy">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> WeBlock. All rights reserved.</p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
