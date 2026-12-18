<?php
/**
 * Template Name: フルワイド
 * Template Post Type: page, post
 *
 * サイドバーなし・タイトルあり・コンテンツ幅いっぱい。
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
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'ksg-entry' ); ?>>
				<?php $thumb_above_title = kisaragi_post_thumb_above_title( get_the_ID() ); ?>
				<?php if ( $thumb_above_title && kisaragi_has_entry_thumb( get_the_ID() ) && ! kisaragi_post_thumb_hidden( get_the_ID() ) ) : ?>
					<?php echo kisaragi_entry_thumb_html( get_the_ID() ); // phpcs:ignore -- helper escapes attributes. ?>
				<?php endif; ?>
				<?php if ( ! kisaragi_post_title_hidden( get_the_ID() ) ) : ?>
					<h1 class="ksg-entry__title"><?php the_title(); ?></h1>
				<?php endif; ?>
				<?php if ( ! $thumb_above_title && kisaragi_has_entry_thumb( get_the_ID() ) && ! kisaragi_post_thumb_hidden( get_the_ID() ) ) : ?>
					<?php echo kisaragi_entry_thumb_html( get_the_ID() ); // phpcs:ignore -- helper escapes attributes. ?>
				<?php endif; ?>
								<?php
				/**
				 * 本文の直前に出力する。
				 *
				 * @param int $post_id 投稿ID。
				 */
				do_action( 'kisaragi_before_content', get_the_ID() );
				?>
<div class="ksg-entry__content">
					<?php the_content(); ?>
				</div>
			</article>
			<?php
		endwhile;
		?>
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
