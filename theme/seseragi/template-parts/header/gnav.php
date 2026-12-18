<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( has_nav_menu( 'header_menu' ) ) : ?>
<nav class="l-header__nav p-gnav" aria-label="<?php esc_attr_e( 'グローバルナビゲーション', 'seseragi' ); ?>">
<?php
wp_nav_menu( array(
	'theme_location' => 'header_menu',
	'container'      => false,
	'menu_class'     => 'p-gnav__list',
	'depth'          => 3,
	'fallback_cb'    => false,
) );
?>
</nav>
<?php endif; ?>
