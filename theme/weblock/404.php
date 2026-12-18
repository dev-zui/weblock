<?php get_header(); ?>
<section class="wb-section wb-404">
	<div class="wb-container wb-container--narrow">
		<p class="wb-404__code">404</p>
		<h1>ページが見つかりません</h1>
		<p>URLが変更されたか、削除された可能性があります。</p>
		<p><a class="wb-btn wb-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">トップへ戻る</a>
		<a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/products/' ) ); ?>">プロダクト一覧</a></p>
	</div>
</section>
<?php get_footer(); ?>
