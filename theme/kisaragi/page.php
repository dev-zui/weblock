<?php
/**
 * KISARAGI page.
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
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'ksg-entry' ); ?>>
						<?php
						$page_id           = get_the_ID();
						$thumb_above_title = kisaragi_post_thumb_above_title( $page_id );
						if ( $thumb_above_title && kisaragi_has_entry_thumb( $page_id ) && ! kisaragi_post_thumb_hidden( $page_id ) ) :
							?>
							<?php echo kisaragi_entry_thumb_html( $page_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>
						<?php if ( ! kisaragi_post_title_hidden( $page_id ) ) : ?>
							<h1 class="ksg-entry__title"><?php the_title(); ?></h1>
						<?php endif; ?>
						<?php if ( ! $thumb_above_title && kisaragi_has_entry_thumb( $page_id ) && ! kisaragi_post_thumb_hidden( $page_id ) ) : ?>
							<?php echo kisaragi_entry_thumb_html( $page_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>
						<?php if ( ! kisaragi_setting( 'stop_pr' ) && kisaragi_post_show_override( $page_id, '_ksg_pr_mode', 'pr_show', '_ksg_show_pr' ) ) : ?>
							<span class="ksg-pr"><?php echo esc_html( kisaragi_post_pr_text( $page_id ) ); ?></span>
						<?php endif; ?>
						<div class="ksg-entry__content">
							<?php the_content(); ?>
						</div>
						<?php kisaragi_widget_area( 'ksg-page-under' ); ?>
						<?php
						if ( post_type_supports( get_post_type(), 'comments' ) && ( comments_open() || get_comments_number() ) ) {
							comments_template();
						}
						?>
					</article>
					<?php
				endwhile;
				?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
