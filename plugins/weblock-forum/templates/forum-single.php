<?php
/**
 * Topic list for one forum (/forum/{forum-slug}/).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wbf_forum = weblock_forum_get_forum_by_slug( get_query_var( 'wbf_forum' ) );
get_header();
?>
<div class="wbf-wrap">
	<?php if ( ! $wbf_forum ) : ?>
		<header class="wbf-head">
			<h1><?php esc_html_e( 'フォーラムが見つかりません', 'weblock-forum' ); ?></h1>
			<p><a href="<?php echo esc_url( weblock_forum_url() ); ?>"><?php esc_html_e( 'フォーラム一覧へ戻る', 'weblock-forum' ); ?></a></p>
		</header>
	<?php else : ?>
		<?php
		$wbf_q     = sanitize_text_field( (string) get_query_var( 'wbf_q' ) );
		$wbf_paged = max( 1, (int) get_query_var( 'wbf_paged' ) );
		$wbf_args  = weblock_forum_topic_query_args( array(
			'paged'      => $wbf_paged,
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation'        => 'AND',
				array(
					'key'   => '_wbf_forum_id',
					'value' => $wbf_forum->ID,
				),
				'sticky_clause'   => array(
					'key'     => '_wbf_sticky',
					'type'    => 'NUMERIC',
					'compare' => 'EXISTS',
				),
				'activity_clause' => array(
					'key'     => '_wbf_last_activity',
					'type'    => 'DATETIME',
					'compare' => 'EXISTS',
				),
			),
		) );
		if ( '' !== $wbf_q ) {
			$wbf_args['s'] = $wbf_q;
		}
		$wbf_query = new WP_Query( $wbf_args );
		?>
		<p class="wbf-breadcrumb"><a href="<?php echo esc_url( weblock_forum_url() ); ?>"><?php esc_html_e( 'フォーラム', 'weblock-forum' ); ?></a> ／ <?php echo esc_html( $wbf_forum->post_title ); ?></p>
		<header class="wbf-head">
			<h1><?php echo esc_html( $wbf_forum->post_title ); ?></h1>
			<?php if ( $wbf_forum->post_content ) : ?>
				<p><?php echo esc_html( wp_strip_all_tags( $wbf_forum->post_content ) ); ?></p>
			<?php endif; ?>
		</header>
		<?php weblock_forum_message(); ?>

		<form class="wbf-search" method="get" action="<?php echo esc_url( weblock_forum_forum_url( $wbf_forum ) ); ?>">
			<input type="search" name="wbf_q" value="<?php echo esc_attr( $wbf_q ); ?>"
				placeholder="<?php esc_attr_e( 'キーワードで検索', 'weblock-forum' ); ?>">
			<button type="submit" class="wbf-btn wbf-search__btn" aria-label="<?php esc_attr_e( '検索', 'weblock-forum' ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.8-3.8"/></svg></button>
			<?php if ( '' !== $wbf_q ) : ?>
				<a class="wbf-btn" href="<?php echo esc_url( weblock_forum_forum_url( $wbf_forum ) ); ?>"><?php esc_html_e( 'クリア', 'weblock-forum' ); ?></a>
			<?php endif; ?>
		</form>

		<?php weblock_forum_render_topic_list( $wbf_query ); ?>
		<?php weblock_forum_pagination( $wbf_query, add_query_arg( 'wbf_q', $wbf_q, weblock_forum_forum_url( $wbf_forum ) ) ); ?>

		<section class="wbf-form-box">
			<h2><?php esc_html_e( '新しいトピックを作成', 'weblock-forum' ); ?></h2>
			<?php if ( weblock_forum_can_post() ) : ?>
				<form method="post" action="<?php echo esc_url( weblock_forum_forum_url( $wbf_forum ) ); ?>">
					<?php wp_nonce_field( 'wbf_new_topic' ); ?>
					<input type="hidden" name="wbf_action" value="new_topic">
					<input type="hidden" name="wbf_forum_id" value="<?php echo esc_attr( $wbf_forum->ID ); ?>">
					<?php weblock_forum_guest_name_field(); ?>
					<label class="wbf-field">
						<span><?php esc_html_e( 'タイトル', 'weblock-forum' ); ?></span>
						<input type="text" name="wbf_title" required maxlength="120">
					</label>
					<?php weblock_forum_render_topic_fields(); ?>
					<label class="wbf-field">
						<span><?php esc_html_e( '本文', 'weblock-forum' ); ?></span>
						<textarea name="wbf_body" rows="7" required></textarea>
					</label>
					<button type="submit" class="wbf-btn wbf-btn--primary"><?php esc_html_e( '投稿する', 'weblock-forum' ); ?></button>
				</form>
			<?php else : ?>
				<?php weblock_forum_login_prompt( weblock_forum_forum_url( $wbf_forum ) ); ?>
			<?php endif; ?>
		</section>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
