<?php
/**
 * Template Name: ブロック全幅
 * Template Post Type: page, post
 *
 * サイドバーなし・タイトルなし・全幅セクション対応。
 * トップページ／LP／コーポレートサイト用。
 *
 * @package KISARAGI
 */

get_header();
?>
<main id="ksg-main" class="ksg-main ksg-main--front">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<div class="ksg-entry__content ksg-front-content">
			<?php the_content(); ?>
		</div>
		<?php
	endwhile;
	?>
</main>
<?php
get_footer();
