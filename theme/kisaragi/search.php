<?php
/**
 * KISARAGI search results.
 *
 * @package KISARAGI
 */

get_header();
?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-container">
		<?php kisaragi_breadcrumb(); ?>
		<div class="<?php echo esc_attr( kisaragi_layout_class() ); ?>">
			<div class="ksg-content">
				<div class="ksg-page-head">
					<h1 class="ksg-page-head__title">
						<?php
						/* translators: %s: search query */
						echo esc_html( sprintf( __( '「%s」の検索結果', 'kisaragi' ), get_search_query() ) );
						?>
					</h1>
				</div>
				<?php kisaragi_widget_area( 'ksg-search-top' ); ?>
				<?php get_template_part( 'template-parts/post-loop' ); ?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
