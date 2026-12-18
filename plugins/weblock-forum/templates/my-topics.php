<?php
/**
 * My topics (/forum/my/).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! is_user_logged_in() ) {
	wp_safe_redirect( weblock_forum_login_url( weblock_forum_url( 'my/' ) ) );
	exit;
}
get_header();
$wbf_paged = max( 1, (int) get_query_var( 'wbf_paged' ) );
$wbf_query = new WP_Query( weblock_forum_topic_query_args( array(
	'paged'  => $wbf_paged,
	'author' => get_current_user_id(),
) ) );
?>
<div class="wbf-wrap">
	<p class="wbf-breadcrumb"><a href="<?php echo esc_url( weblock_forum_url() ); ?>"><?php esc_html_e( 'フォーラム', 'weblock-forum' ); ?></a> ／ <?php esc_html_e( '自分の投稿', 'weblock-forum' ); ?></p>
	<header class="wbf-head">
		<h1><?php esc_html_e( '自分の投稿', 'weblock-forum' ); ?></h1>
		<p><?php esc_html_e( 'あなたが作成したトピックの一覧です（最終更新順）。', 'weblock-forum' ); ?></p>
	</header>
	<?php weblock_forum_message(); ?>
	<?php weblock_forum_render_topic_list( $wbf_query, true ); ?>
	<?php weblock_forum_pagination( $wbf_query, weblock_forum_url( 'my/' ) ); ?>
</div>
<?php get_footer(); ?>
