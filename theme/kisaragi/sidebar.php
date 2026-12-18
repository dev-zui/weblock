<?php
/**
 * KISARAGI sidebar.
 *
 * @package KISARAGI
 */

if ( ! kisaragi_has_sidebar() ) {
	return;
}
/** サイドバーの直前に出力する。 */
do_action( 'kisaragi_before_sidebar' );
?>
<aside class="ksg-sidebar" aria-label="<?php esc_attr_e( 'サイドバー', 'kisaragi' ); ?>">
	<?php
	/**
	 * サイドバー内側の先頭に出力する。
	 */
	do_action( 'kisaragi_sidebar_start' );
	?>
	<?php
	$ad = kisaragi_mod( 'ad_sidebar' );
	if ( trim( (string) $ad ) !== '' ) {
		echo '<div class="ksg-ad">' . $ad . '</div>'; // phpcs:ignore -- admin-entered ad code.
	}
	/**
	 * サイドバーウィジェットの直前に出力する。
	 */
	do_action( 'kisaragi_before_sidebar_widgets' );
	dynamic_sidebar( 'ksg-sidebar' );
	/**
	 * サイドバーウィジェットの直後、追従エリアの前に出力する。
	 */
	do_action( 'kisaragi_after_sidebar_widgets' );
	if ( is_active_sidebar( 'ksg-sidebar-sticky' ) ) {
		/**
		 * サイドバー追従エリアの直前に出力する。
		 */
		do_action( 'kisaragi_before_sidebar_sticky' );
		echo '<div class="ksg-sidebar__sticky">';
		dynamic_sidebar( 'ksg-sidebar-sticky' );
		echo '</div>';
		/**
		 * サイドバー追従エリアの直後に出力する。
		 */
		do_action( 'kisaragi_after_sidebar_sticky' );
	}
	/**
	 * サイドバー内側の末尾に出力する。
	 */
	do_action( 'kisaragi_sidebar_end' );
	?>
</aside>
<?php
/**
 * サイドバーの直後に出力する。
 */
do_action( 'kisaragi_after_sidebar' );
?>
