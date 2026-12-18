<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( has_nav_menu( 'footer_menu' ) ) : ?>
<nav class="l-footer__nav" aria-label="<?php esc_attr_e( 'フッターナビゲーション', 'seseragi' ); ?>">
<?php wp_nav_menu( array( 'theme_location' => 'footer_menu', 'container' => false, 'menu_class' => 'p-footerNav__list', 'depth' => 1, 'fallback_cb' => false ) ); ?>
</nav>
<?php endif; ?>
