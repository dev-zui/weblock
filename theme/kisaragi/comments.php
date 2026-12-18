<?php
/**
 * KISARAGI comments.
 *
 * @package KISARAGI
 */

if ( post_password_required() ) {
	return;
}
if ( kisaragi_setting( 'stop_comments' ) ) {
	return;
}
?>
<section class="ksg-comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="ksg-section-head__title" style="margin-bottom:10px">
			<?php
			/* translators: %s: number of comments */
			echo esc_html( sprintf( __( 'コメント（%s件）', 'kisaragi' ), number_format_i18n( get_comments_number() ) ) );
			?>
		</h2>
		<ol class="ksg-comment-list">
			<?php
			wp_list_comments( array(
				'style'       => 'ol',
				'short_ping'  => true,
				'avatar_size' => 48,
			) );
			?>
		</ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php if ( comments_open() ) : ?>
		<?php comment_form(); ?>
	<?php endif; ?>
</section>
