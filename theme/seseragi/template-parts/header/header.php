<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php Seseragi::get_part( 'header/header-bar' ); ?>
<header class="<?php echo esc_attr( apply_filters( 'seseragi_header_class', 'l-header' . ( Seseragi::get_setting( 'header_border' ) ? ' l-header--border' : '' ) ) ); ?>">
<div class="l-container l-header__inner">
<?php /** Action: seseragi_header_left_content */ do_action( 'seseragi_header_left_content' ); ?>
<?php Seseragi::get_part( 'header/logo' ); ?>
<?php Seseragi::get_part( 'header/gnav' ); ?>
<div class="l-header__actions">
<?php /** Action: seseragi_header_right_content */ do_action( 'seseragi_header_right_content' ); ?>
<?php Seseragi::get_part( 'header/btn-search' ); ?>
<?php Seseragi::get_part( 'header/btn-drawer' ); ?>
</div>
</div>
</header>
<?php Seseragi::get_part( 'header/drawer' ); ?>
<?php Seseragi::get_part( 'header/search-modal' ); ?>
