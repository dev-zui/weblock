<?php
/**
 * Forum index (/forum/).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<div class="wbf-wrap">
	<header class="wbf-head">
		<h1><?php esc_html_e( 'フォーラム', 'weblock-forum' ); ?></h1>
		<p><?php esc_html_e( '不具合の報告、使い方の質問、要望を受け付けています。', 'weblock-forum' ); ?></p>
		<?php if ( is_user_logged_in() ) : ?>
			<p><a class="wbf-btn" href="<?php echo esc_url( weblock_forum_url( 'my/' ) ); ?>"><?php esc_html_e( '自分の投稿', 'weblock-forum' ); ?></a></p>
		<?php endif; ?>
	</header>
	<?php weblock_forum_message(); ?>
	<?php echo weblock_forum_render_forum_list(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php get_footer(); ?>
