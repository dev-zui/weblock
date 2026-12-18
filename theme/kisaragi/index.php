<?php
/**
 * KISARAGI index (blog home / fallback).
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
				<?php if ( is_home() && ! is_front_page() ) : ?>
					<div class="ksg-page-head">
						<h1 class="ksg-page-head__title"><?php single_post_title(); ?></h1>
					</div>
				<?php endif; ?>
				<?php if ( is_home() ) { kisaragi_widget_area( 'ksg-blog-top' ); } ?>
				<?php get_template_part( 'template-parts/post-loop' ); ?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
