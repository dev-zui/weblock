<?php
/**
 * KISARAGI 404.
 *
 * @package KISARAGI
 */

get_header();

// カスタマイザーで404用固定ページが指定されていれば、その本文を全幅で表示する。
// ステータスはWordPress標準の404のまま（200にしない）。
$ksg_notfound_page = function_exists( 'kisaragi_designated_page' ) ? kisaragi_designated_page( 'notfound_page' ) : null;
if ( $ksg_notfound_page ) :
	?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-notfound-page ksg-entry__content">
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content フィルタ適用済みの本文。
		echo apply_filters( 'the_content', $ksg_notfound_page->post_content );
		?>
	</div>
</main>
	<?php
	get_footer();
	return;
endif;
?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-container ksg-container--narrow">
		<?php kisaragi_breadcrumb(); ?>
		<div class="ksg-404">
			<p class="ksg-404__num">404</p>
			<h1><?php esc_html_e( 'ページが見つかりませんでした', 'kisaragi' ); ?></h1>
			<p><?php esc_html_e( 'お探しのページは移動または削除された可能性があります。キーワードで検索してみてください。', 'kisaragi' ); ?></p>
			<div style="max-width:480px;margin:28px auto"><?php get_search_form(); ?></div>
			<a class="ksg-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'トップページへ戻る', 'kisaragi' ); ?></a>
		</div>
		<?php kisaragi_widget_area( 'ksg-notfound' ); ?>
		<?php
		$popular = kisaragi_popular_query( 3 );
		if ( $popular->have_posts() ) :
			?>
			<div class="ksg-section-head">
				<h2 class="ksg-section-head__title"><?php esc_html_e( '人気記事', 'kisaragi' ); ?></h2>
			</div>
			<div class="ksg-posts ksg-posts--card ksg-posts--cols-3">
				<?php
				while ( $popular->have_posts() ) :
					$popular->the_post();
					get_template_part( 'template-parts/post-card' );
				endwhile;
				?>
			</div>
			<?php
			wp_reset_postdata();
		endif;
		?>
	</div>
</main>
<?php
get_footer();
