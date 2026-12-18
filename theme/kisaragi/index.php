<?php
/**
 * KISARAGI index (blog home / fallback).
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
				<?php if ( is_home() && ! is_front_page() ) : ?>
					<div class="ksg-page-head">
						<h1 class="ksg-page-head__title"><?php
/**
 * ブログトップ（投稿ページ）の見出し文言を変更する。
 *
 * @param string $title 文言。
 */
echo esc_html( apply_filters( 'kisaragi_blog_top_title', single_post_title( '', false ) ) );
?></h1>
					</div>
				<?php endif; ?>
				<?php if ( is_home() ) { kisaragi_widget_area( 'ksg-blog-top' ); } ?>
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
