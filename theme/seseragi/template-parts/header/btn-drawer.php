<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( Seseragi::get_setting( 'show_drawer_btn' ) ) : ?>
<button type="button" class="l-header__btn c-iconBtn js-drawer-open" aria-label="<?php esc_attr_e( 'メニューを開く', 'seseragi' ); ?>" aria-expanded="false" aria-controls="seseragi-drawer">
<?php Seseragi::the_svg( 'menu' ); ?>
</button>
<?php endif; ?>
