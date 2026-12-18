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
<?php
/**
 * コメント一覧セクションの直前に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_before_comment_list', get_the_ID() );
?>
<section class="ksg-comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="ksg-section-head__title" style="margin-bottom:10px">
			<?php
			/* translators: %s: number of comments */
			$ksg_comments_title = sprintf( __( 'コメント（%s件）', 'kisaragi' ), number_format_i18n( get_comments_number() ) );
/**
 * コメント一覧の見出し文言を変更する。
 *
 * @param string $ksg_comments_title 文言。
 * @param int    $post_id            投稿ID。
 */
echo esc_html( apply_filters( 'kisaragi_comments_title', $ksg_comments_title, get_the_ID() ) );
			?>
		</h2>
		<ol class="ksg-comment-list">
			<?php
			$ksg_list_args = array(
				'style'       => 'ol',
				'short_ping'  => true,
				'avatar_size' => 48,
			);
			/**
			 * コメント一覧（wp_list_comments）の引数を変更する。
			 *
			 * @param array $ksg_list_args 引数。
			 * @param int   $post_id       投稿ID。
			 */
			wp_list_comments( apply_filters( 'kisaragi_comment_list_args', $ksg_list_args, get_the_ID() ) );
			?>
		</ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php
	/**
	 * コメント一覧の直後、コメントフォームの前に出力する。
	 *
	 * @param int $post_id 投稿ID。
	 */
	do_action( 'kisaragi_after_comment_list', get_the_ID() );
	?>
	<?php if ( comments_open() ) : ?>
		<?php
		/**
		 * コメントフォームの直前に出力する。
		 *
		 * @param int $post_id 投稿ID。
		 */
		do_action( 'kisaragi_before_comment_form', get_the_ID() );
		?>
		<?php comment_form(); ?>
		<?php
		/**
		 * コメントフォームの直後に出力する。
		 *
		 * @param int $post_id 投稿ID。
		 */
		do_action( 'kisaragi_after_comment_form', get_the_ID() );
		?>

	<?php endif; ?>
</section>
