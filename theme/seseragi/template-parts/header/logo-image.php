<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
$logo_id = get_theme_mod( 'custom_logo' );
if ( $logo_id ) {
	echo wp_get_attachment_image( $logo_id, 'full', false, array( 'class' => 'l-header__logoImg', 'alt' => get_bloginfo( 'name' ) ) );
} else {
	echo '<span class="l-header__logoText">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
}
?>
