<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="l-drawer" id="seseragi-drawer" aria-hidden="true">
<div class="l-drawer__overlay js-drawer-close"></div>
<div class="l-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'メニュー', 'seseragi' ); ?>">
<button type="button" class="l-drawer__close c-iconBtn js-drawer-close" aria-label="<?php esc_attr_e( 'メニューを閉じる', 'seseragi' ); ?>"><?php Seseragi::the_svg( 'close' ); ?></button>
<?php /** Action: seseragi_start_drawer_body */ do_action( 'seseragi_start_drawer_body' ); ?>
<?php
if ( has_nav_menu( 'drawer_menu' ) ) {
	wp_nav_menu( array( 'theme_location' => 'drawer_menu', 'container' => 'nav', 'container_class' => 'p-drawerNav', 'menu_class' => 'p-drawerNav__list', 'depth' => 3, 'fallback_cb' => false ) );
} elseif ( has_nav_menu( 'header_menu' ) ) {
	wp_nav_menu( array( 'theme_location' => 'header_menu', 'container' => 'nav', 'container_class' => 'p-drawerNav', 'menu_class' => 'p-drawerNav__list', 'depth' => 3, 'fallback_cb' => false ) );
}
?>
<?php /** Action: seseragi_after_drawer_nav */ do_action( 'seseragi_after_drawer_nav' ); ?>
<?php if ( is_active_sidebar( 'drawer-bottom' ) ) : ?>
<div class="l-drawer__widgets"><?php dynamic_sidebar( 'drawer-bottom' ); ?></div>
<?php endif; ?>
<?php /** Action: seseragi_end_drawer_body */ do_action( 'seseragi_end_drawer_body' ); ?>
</div>
</div>
