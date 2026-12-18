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
<?php
/**
 * メインコンテンツの直前に出力する。
 */
do_action( 'kisaragi_before_main' );
?>
<main id="ksg-main" class="ksg-main ksg-main--front">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
				<?php
		/**
		 * 本文の直前に出力する。
		 *
		 * @param int $post_id 投稿ID。
		 */
		do_action( 'kisaragi_before_content', get_the_ID() );
		?>
<div class="ksg-entry__content ksg-front-content">
			<?php the_content(); ?>
		</div>
		<?php
	endwhile;
	?>
<?php
/**
 * メインコンテンツの直後に出力する。
 */
do_action( 'kisaragi_after_main' );
?>
</main>
<?php
get_footer();
