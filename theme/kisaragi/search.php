<?php
/**
 * KISARAGI search results.
 *
 * @package KISARAGI
 */

get_header();
?>
<?php
/**
 * メインコンテンツの直前に出力する。
 */
do_action( 'kisaragi_before_main' );
?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-container">
		<?php kisaragi_breadcrumb(); ?>
		<div class="<?php echo esc_attr( kisaragi_layout_class() ); ?>">
			<div class="ksg-content">
								<?php
				/**
				 * 検索結果見出しの直前に出力する。
				 *
				 * @param string $query 検索キーワード。
				 */
				do_action( 'kisaragi_before_search_head', get_search_query() );
				?>
<div class="ksg-page-head">
					<h1 class="ksg-page-head__title">
						<?php
						/* translators: %s: search query */
						$ksg_search_title = sprintf( __( '「%s」の検索結果', 'kisaragi' ), get_search_query() );
/**
 * 検索結果ページの見出し文言を変更する。
 *
 * @param string $ksg_search_title 文言。
 * @param string $query            検索キーワード。
 */
echo esc_html( apply_filters( 'kisaragi_search_title', $ksg_search_title, get_search_query() ) );
						?>
					</h1>
				</div>
								<?php
				/**
				 * 検索結果見出しの直後、検索結果一覧の前に出力する。
				 *
				 * @param string $query 検索キーワード。
				 */
				do_action( 'kisaragi_after_search_head', get_search_query() );
				?>
<?php kisaragi_widget_area( 'ksg-search-top' ); ?>
				<?php get_template_part( 'template-parts/post-loop' ); ?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
<?php
/**
 * メインコンテンツの直後に出力する。
 */
do_action( 'kisaragi_after_main' );
?>
</main>
<?php
get_footer();
