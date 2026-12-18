<?php
/**
 * Topic detail (/forum/topic/{topic-slug}/).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wbf_topic = weblock_forum_get_topic_by_slug( get_query_var( 'wbf_topic' ) );
if ( $wbf_topic ) {
	update_post_meta(
		$wbf_topic->ID,
		'_wbf_views',
		(int) get_post_meta( $wbf_topic->ID, '_wbf_views', true ) + 1
	);
}
get_header();
?>
<div class="wbf-wrap">
	<?php if ( ! $wbf_topic ) : ?>
		<header class="wbf-head">
			<h1><?php esc_html_e( 'トピックが見つかりません', 'weblock-forum' ); ?></h1>
			<p><a href="<?php echo esc_url( weblock_forum_url() ); ?>"><?php esc_html_e( 'フォーラム一覧へ戻る', 'weblock-forum' ); ?></a></p>
		</header>
	<?php else : ?>
		<?php
		$wbf_forum_id = (int) get_post_meta( $wbf_topic->ID, '_wbf_forum_id', true );
		$wbf_forum    = $wbf_forum_id ? get_post( $wbf_forum_id ) : null;
		$wbf_closed   = (bool) get_post_meta( $wbf_topic->ID, '_wbf_closed', true );
		$wbf_solved   = (bool) get_post_meta( $wbf_topic->ID, '_wbf_solved', true );
		$wbf_sticky   = (bool) get_post_meta( $wbf_topic->ID, '_wbf_sticky', true );
		$wbf_replies  = get_comments( array(
			'post_id' => $wbf_topic->ID,
			'status'  => 'approve',
			'order'   => 'ASC',
		) );
		?>
		<p class="wbf-breadcrumb">
			<a href="<?php echo esc_url( weblock_forum_url() ); ?>"><?php esc_html_e( 'フォーラム', 'weblock-forum' ); ?></a>
			<?php if ( $wbf_forum ) : ?>
				／ <a href="<?php echo esc_url( weblock_forum_forum_url( $wbf_forum ) ); ?>"><?php echo esc_html( $wbf_forum->post_title ); ?></a>
			<?php endif; ?>
			／ <?php echo esc_html( $wbf_topic->post_title ); ?>
		</p>

		<?php weblock_forum_message(); ?>

		<article class="wbf-post">
			<header class="wbf-post__head">
				<?php echo get_avatar( $wbf_topic->post_author, 48 ); ?>
				<div>
					<h1 class="wbf-post__title">
						<?php echo weblock_forum_badges( $wbf_topic ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo esc_html( $wbf_topic->post_title ); ?>
					</h1>
					<p class="wbf-meta">
						<?php echo esc_html( weblock_forum_author_name( $wbf_topic ) ); ?><?php if ( function_exists( 'weblock_membership_official_badge' ) ) { echo weblock_membership_official_badge( $wbf_topic->post_author ); } ?> ／
						<?php echo esc_html( weblock_forum_time( $wbf_topic->post_date ) ); ?> ／
						<?php
						printf(
							/* translators: %s: view count */
							esc_html__( '閲覧 %s', 'weblock-forum' ),
							esc_html( number_format_i18n( (int) get_post_meta( $wbf_topic->ID, '_wbf_views', true ) ) )
						);
						?>
					</p>
				</div>
			</header>
			<?php weblock_forum_render_topic_field_values( $wbf_topic->ID ); ?>
			<div class="wbf-post__body">
				<?php echo weblock_forum_format_body( $wbf_topic->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php weblock_forum_reaction_buttons( 'topic', $wbf_topic->ID ); ?>

			<?php if ( weblock_forum_can_manage_topic( $wbf_topic ) || weblock_forum_is_admin() ) : ?>
				<div class="wbf-actions">
					<?php if ( weblock_forum_can_manage_topic( $wbf_topic ) ) : ?>
						<form method="post">
							<?php wp_nonce_field( 'wbf_toggle_solved' ); ?>
							<input type="hidden" name="wbf_action" value="toggle_solved">
							<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
							<button type="submit" class="wbf-btn wbf-btn--small">
								<?php echo $wbf_solved ? esc_html__( '解決済みを取り消す', 'weblock-forum' ) : esc_html__( '解決済みにする', 'weblock-forum' ); ?>
							</button>
						</form>
						<details class="wbf-edit">
							<summary class="wbf-btn wbf-btn--small"><?php esc_html_e( '編集', 'weblock-forum' ); ?></summary>
							<form method="post" class="wbf-edit__form">
								<?php wp_nonce_field( 'wbf_edit_topic' ); ?>
								<input type="hidden" name="wbf_action" value="edit_topic">
								<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
								<label class="wbf-field">
									<span><?php esc_html_e( 'タイトル', 'weblock-forum' ); ?></span>
									<input type="text" name="wbf_title" required maxlength="120" value="<?php echo esc_attr( $wbf_topic->post_title ); ?>">
								</label>
								<label class="wbf-field">
									<span><?php esc_html_e( '本文', 'weblock-forum' ); ?></span>
									<textarea name="wbf_body" rows="7" required><?php echo esc_textarea( $wbf_topic->post_content ); ?></textarea>
								</label>
								<button type="submit" class="wbf-btn wbf-btn--primary"><?php esc_html_e( '保存する', 'weblock-forum' ); ?></button>
							</form>
						</details>
						<form method="post" data-wbf-confirm="<?php esc_attr_e( 'このトピックを削除しますか？', 'weblock-forum' ); ?>">
							<?php wp_nonce_field( 'wbf_delete_topic' ); ?>
							<input type="hidden" name="wbf_action" value="delete_topic">
							<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
							<button type="submit" class="wbf-btn wbf-btn--small wbf-btn--danger"><?php esc_html_e( '削除', 'weblock-forum' ); ?></button>
						</form>
					<?php endif; ?>
					<?php if ( weblock_forum_is_admin() ) : ?>
						<form method="post">
							<?php wp_nonce_field( 'wbf_toggle_sticky' ); ?>
							<input type="hidden" name="wbf_action" value="toggle_sticky">
							<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
							<button type="submit" class="wbf-btn wbf-btn--small">
								<?php echo $wbf_sticky ? esc_html__( '固定を解除', 'weblock-forum' ) : esc_html__( '固定する', 'weblock-forum' ); ?>
							</button>
						</form>
						<form method="post">
							<?php wp_nonce_field( 'wbf_toggle_closed' ); ?>
							<input type="hidden" name="wbf_action" value="toggle_closed">
							<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
							<button type="submit" class="wbf-btn wbf-btn--small">
								<?php echo $wbf_closed ? esc_html__( 'クローズを解除', 'weblock-forum' ) : esc_html__( 'クローズする', 'weblock-forum' ); ?>
							</button>
						</form>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</article>

		<section class="wbf-replies">
			<h2>
				<?php
				printf(
					/* translators: %s: reply count */
					esc_html__( '返信 %s件', 'weblock-forum' ),
					esc_html( number_format_i18n( count( $wbf_replies ) ) )
				);
				?>
			</h2>
			<?php if ( ! $wbf_replies ) : ?>
				<p class="wbf-empty"><?php esc_html_e( 'まだ返信がありません。', 'weblock-forum' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $wbf_replies as $wbf_reply ) : ?>
				<?php
				$wbf_can_manage_reply = weblock_forum_is_admin()
					|| ( is_user_logged_in() && (int) $wbf_reply->user_id === get_current_user_id() );
				?>
				<article class="wbf-post wbf-post--reply" id="wbf-reply-<?php echo esc_attr( $wbf_reply->comment_ID ); ?>">
					<header class="wbf-post__head">
						<?php echo get_avatar( $wbf_reply->user_id ? $wbf_reply->user_id : $wbf_reply->comment_author_email, 40 ); ?>
						<div>
							<p class="wbf-post__author"><?php echo esc_html( $wbf_reply->comment_author ); ?><?php if ( $wbf_reply->user_id && function_exists( 'weblock_membership_official_badge' ) ) { echo weblock_membership_official_badge( $wbf_reply->user_id ); } ?></p>
							<p class="wbf-meta"><?php echo esc_html( weblock_forum_time( $wbf_reply->comment_date ) ); ?></p>
						</div>
					</header>
					<div class="wbf-post__body">
						<?php echo weblock_forum_format_body( $wbf_reply->comment_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<?php weblock_forum_reaction_buttons( 'reply', $wbf_reply->comment_ID ); ?>
					<?php if ( $wbf_can_manage_reply ) : ?>
						<div class="wbf-actions">
							<details class="wbf-edit">
								<summary class="wbf-btn wbf-btn--small"><?php esc_html_e( '編集', 'weblock-forum' ); ?></summary>
								<form method="post" class="wbf-edit__form">
									<?php wp_nonce_field( 'wbf_edit_reply' ); ?>
									<input type="hidden" name="wbf_action" value="edit_reply">
									<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
									<input type="hidden" name="wbf_comment_id" value="<?php echo esc_attr( $wbf_reply->comment_ID ); ?>">
									<label class="wbf-field">
										<span><?php esc_html_e( '本文', 'weblock-forum' ); ?></span>
										<textarea name="wbf_body" rows="5" required><?php echo esc_textarea( $wbf_reply->comment_content ); ?></textarea>
									</label>
									<button type="submit" class="wbf-btn wbf-btn--primary"><?php esc_html_e( '保存する', 'weblock-forum' ); ?></button>
								</form>
							</details>
							<form method="post" data-wbf-confirm="<?php esc_attr_e( 'この返信を削除しますか？', 'weblock-forum' ); ?>">
								<?php wp_nonce_field( 'wbf_delete_reply' ); ?>
								<input type="hidden" name="wbf_action" value="delete_reply">
								<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
								<input type="hidden" name="wbf_comment_id" value="<?php echo esc_attr( $wbf_reply->comment_ID ); ?>">
								<button type="submit" class="wbf-btn wbf-btn--small wbf-btn--danger"><?php esc_html_e( '削除', 'weblock-forum' ); ?></button>
							</form>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</section>

		<section class="wbf-form-box">
			<h2><?php esc_html_e( '返信する', 'weblock-forum' ); ?></h2>
			<?php if ( $wbf_closed && ! weblock_forum_is_admin() ) : ?>
				<p class="wbf-empty"><?php esc_html_e( 'このトピックはクローズされています。', 'weblock-forum' ); ?></p>
			<?php elseif ( weblock_forum_can_post() ) : ?>
				<form method="post" action="<?php echo esc_url( weblock_forum_topic_url( $wbf_topic ) ); ?>">
					<?php wp_nonce_field( 'wbf_reply' ); ?>
					<input type="hidden" name="wbf_action" value="reply">
					<input type="hidden" name="wbf_topic_id" value="<?php echo esc_attr( $wbf_topic->ID ); ?>">
					<?php weblock_forum_guest_name_field(); ?>
					<label class="wbf-field">
						<span><?php esc_html_e( '本文', 'weblock-forum' ); ?></span>
						<textarea name="wbf_body" rows="6" required></textarea>
					</label>
					<button type="submit" class="wbf-btn wbf-btn--primary"><?php esc_html_e( '返信を投稿する', 'weblock-forum' ); ?></button>
				</form>
			<?php else : ?>
				<?php weblock_forum_login_prompt( weblock_forum_topic_url( $wbf_topic ) ); ?>
			<?php endif; ?>
		</section>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
