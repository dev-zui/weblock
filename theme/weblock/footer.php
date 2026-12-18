</main>
<?php if ( ! is_front_page() ) : ?>
<?php
$wb_crumbs = array( array( home_url( '/' ), 'TOP' ) );
if ( is_singular( 'wb_plugin' ) ) {
	$wb_crumbs[] = array( home_url( '/products/' ), 'プロダクト' );
	$wb_cat = get_post_meta( get_the_ID(), '_wb_category', true );
	$wb_anchors = array( 'プラグイン' => '#plugins', 'テーマ' => '#themes', 'HTMLテンプレート' => '#templates', 'Webアプリ' => '#tools' );
	$wb_cat_labels = array( 'プラグイン' => 'WordPressプラグイン', 'テーマ' => 'WordPressテーマ' );
	if ( $wb_cat && isset( $wb_anchors[ $wb_cat ] ) ) {
		$wb_crumbs[] = array( home_url( '/products/' . $wb_anchors[ $wb_cat ] ), $wb_cat_labels[ $wb_cat ] ?? $wb_cat );
	}
	$wb_crumbs[] = array( '', get_the_title() );
} elseif ( is_singular( 'wb_news' ) ) {
	$wb_crumbs[] = array( home_url( '/news/' ), 'お知らせ' );
	$wb_crumbs[] = array( '', get_the_title() );
} elseif ( is_singular( 'post' ) ) {
	$wb_crumbs[] = array( home_url( '/column/' ), 'コラム' );
	$wb_cats = get_the_category();
	if ( $wb_cats ) { $wb_crumbs[] = array( get_category_link( $wb_cats[0] ), $wb_cats[0]->name ); }
	$wb_crumbs[] = array( '', get_the_title() );
} elseif ( is_post_type_archive( 'wb_plugin' ) ) {
	$wb_crumbs[] = array( '', 'プロダクト' );
} elseif ( is_post_type_archive( 'wb_news' ) ) {
	$wb_crumbs[] = array( '', 'お知らせ' );
} elseif ( is_category() ) {
	$wb_crumbs[] = array( home_url( '/column/' ), 'コラム' );
	$wb_crumbs[] = array( '', single_cat_title( '', false ) );
} elseif ( is_page() ) {
	$wb_ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
	foreach ( $wb_ancestors as $wb_ancestor ) {
		$wb_crumbs[] = array( get_permalink( $wb_ancestor ), get_the_title( $wb_ancestor ) );
	}
	$wb_crumbs[] = array( '', get_the_title() );
} elseif ( is_404() ) {
	$wb_crumbs[] = array( '', 'ページが見つかりません' );
} elseif ( is_search() ) {
	$wb_crumbs[] = array( '', '検索結果' );
} elseif ( is_archive() ) {
	$wb_crumbs[] = array( '', get_the_archive_title() );
} elseif ( is_singular() ) {
	$wb_crumbs[] = array( '', get_the_title() );
}
?>
<nav class="wb-crumb" aria-label="パンくずリスト">
	<div class="wb-container">
		<ol>
			<?php foreach ( $wb_crumbs as $wb_i => $wb_crumb ) : ?>
			<li><?php if ( $wb_crumb[0] && $wb_i < count( $wb_crumbs ) - 1 ) : ?><a href="<?php echo esc_url( $wb_crumb[0] ); ?>"><?php if ( 0 === $wb_i ) : ?><svg class="wb-crumb__home" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 8h-3v9h-4v-6H10v6H6v-9H3l9-8z"/></svg><?php endif; ?><?php echo esc_html( $wb_crumb[1] ); ?></a><?php else : ?><span aria-current="page"><?php echo esc_html( $wb_crumb[1] ); ?></span><?php endif; ?></li>
			<?php endforeach; ?>
		</ol>
	</div>
</nav>
<?php endif; ?>
<footer class="wb-footer">
	<div class="wb-container">
		<div class="wb-footer__top">
			<div class="wb-footer__brand">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/weblock-logo-white.png' ); ?>" alt="WeBlock" width="1801" height="326">
				<p>WordPressのプラグインとテーマのプロダクトを届けるブランドです。</p>
			</div>
			<nav class="wb-footer__nav" aria-label="フッターメニュー">
				<div>
					<h3>プロダクト</h3>
					<ul>
						<li><a href="<?php echo esc_url( home_url( '/products/' ) ); ?>">プロダクト一覧</a></li>
						<li><a href="<?php echo esc_url( home_url( '/products/#plugins' ) ); ?>">WordPressプラグイン</a></li>
						<li><a href="<?php echo esc_url( home_url( '/products/#themes' ) ); ?>">WordPressテーマ</a></li>
					<li><a href="<?php echo esc_url( home_url( '/products/#templates' ) ); ?>">HTMLテンプレート</a></li>
					<li><a href="<?php echo esc_url( home_url( '/products/#tools' ) ); ?>">Webアプリ</a></li>
					</ul>
				</div>
				<div>
					<h3>コンテンツ</h3>
					<ul>
						<li><a href="<?php echo esc_url( home_url( '/news/' ) ); ?>">お知らせ</a></li>
						<li><a href="<?php echo esc_url( home_url( '/column/' ) ); ?>">コラム</a></li>
						<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">開発者について</a></li>
					</ul>
				</div>
				<div>
					<h3>サポート</h3>
					<ul>
						<li><a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">フォーラム</a></li>
						<li><a href="<?php echo esc_url( home_url( '/faq/' ) ); ?>">よくある質問</a></li>
						<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">お問い合わせ</a></li>
					</ul>
				</div>
				<div>
					<h3>規約</h3>
					<ul>
						<li><a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>">プライバシーポリシー</a></li>
					</ul>
				</div>
			</nav>
		</div>
		<p class="wb-footer__copy">&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> WeBlock. WordPressはWordPress Foundationの商標です。本サイトはWordPress公式とは関係ありません。</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
