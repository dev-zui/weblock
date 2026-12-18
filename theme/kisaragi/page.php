<?php
/**
 * KISARAGI page.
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
			/**
			 * 記事・固定ページ全体（article要素）の直前に出力する。
			 */
			do_action( 'kisaragi_before_entry' );
			?>

		<div class="<?php echo esc_attr( kisaragi_layout_class() ); ?>">
			<div class="ksg-content">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'ksg-entry' ); ?>>
						<?php
						/**
						 * 固定ページ内側の先頭に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_entry_start', get_the_ID() );
						?>

						<?php
						$page_id           = get_the_ID();
						$thumb_above_title = kisaragi_post_thumb_above_title( $page_id );
						if ( $thumb_above_title && kisaragi_has_entry_thumb( $page_id ) && ! kisaragi_post_thumb_hidden( $page_id ) ) :
							?>
							<?php echo kisaragi_entry_thumb_html( $page_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>
												<?php
						/**
						 * 固定ページタイトルの直前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_page_title', $page_id );
						?>
<?php if ( ! kisaragi_post_title_hidden( $page_id ) ) : ?>
							<h1 class="ksg-entry__title"><?php the_title(); ?></h1>
						<?php endif; ?>
												<?php
						/**
						 * 固定ページタイトルの直後に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_page_title', $page_id );
						?>
<?php if ( ! $thumb_above_title && kisaragi_has_entry_thumb( $page_id ) && ! kisaragi_post_thumb_hidden( $page_id ) ) : ?>
							<?php echo kisaragi_entry_thumb_html( $page_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>
						<?php if ( ! kisaragi_setting( 'stop_pr' ) && kisaragi_post_show_override( $page_id, '_ksg_pr_mode', 'pr_show', '_ksg_show_pr' ) ) : ?>
							<span class="ksg-pr"><?php echo esc_html( kisaragi_post_pr_text( $page_id ) ); ?></span>
						<?php endif; ?>
												<?php
						/**
						 * 固定ページ本文の直前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_content', $page_id );
						?>
<div class="ksg-entry__content">
							<?php the_content(); ?>
						</div>
												<?php
						/**
						 * 固定ページ本文の直後、ページ下部エリアの前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_content', $page_id );
						?>
<?php kisaragi_widget_area( 'ksg-page-under' ); ?>
						<?php
						/** コメントエリアの直前に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_before_comments', $page_id );
if ( post_type_supports( get_post_type(), 'comments' ) && ( comments_open() || get_comments_number() ) ) {
							comments_template();
						}
						/** コメントエリアの直後に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_comments', $page_id );
						?>
						<?php
						/**
						 * 記事・固定ページ内側の末尾に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_entry_end', $page_id );
						?>
					</article>
					<?php
					/**
					 * 記事・固定ページ全体（article要素）の直後に出力する。
					 *
					 * @param int $post_id 投稿ID。
					 */
					do_action( 'kisaragi_after_entry', $page_id );
					?>

					<?php
				endwhile;
				?>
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
