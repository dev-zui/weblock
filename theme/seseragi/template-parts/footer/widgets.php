<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
$columns = (int) Seseragi::get_setting( 'footer_columns' );
$active  = array();
for ( $i = 1; $i <= $columns; $i++ ) {
	if ( is_active_sidebar( 'footer-' . $i ) ) { $active[] = $i; }
}
if ( $active ) : ?>
<div class="l-footer__widgets l-footer__widgets--<?php echo esc_attr( count( $active ) ); ?>">
<?php foreach ( $active as $i ) : ?>
<div class="l-footer__widget"><?php dynamic_sidebar( 'footer-' . $i ); ?></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
