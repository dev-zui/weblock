<?php
/**
 * KISARAGI sidebar.
 *
 * @package KISARAGI
 */

if ( ! kisaragi_has_sidebar() ) {
	return;
}
?>
<aside class="ksg-sidebar" aria-label="<?php esc_attr_e( 'サイドバー', 'kisaragi' ); ?>">
	<?php
	$ad = kisaragi_mod( 'ad_sidebar' );
	if ( trim( (string) $ad ) !== '' ) {
		echo '<div class="ksg-ad">' . $ad . '</div>'; // phpcs:ignore -- admin-entered ad code.
	}
	dynamic_sidebar( 'ksg-sidebar' );
	if ( is_active_sidebar( 'ksg-sidebar-sticky' ) ) {
		echo '<div class="ksg-sidebar__sticky">';
		dynamic_sidebar( 'ksg-sidebar-sticky' );
		echo '</div>';
	}
	?>
</aside>
