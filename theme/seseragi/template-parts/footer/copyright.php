<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
$copyright = (string) Seseragi::get_setting( 'copyright' );
if ( '' === $copyright ) {
	$copyright = '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' );
}
/** Filter: seseragi_copyright */
$copyright = apply_filters( 'seseragi_copyright', $copyright );
?>
<p class="l-footer__copyright"><?php echo esc_html( $copyright ); ?></p>
