<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="l-header__logo">
<a class="l-header__logoLink" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
<?php
/** Filter: seseragi_logo_type (image|text) */
if ( 'text' === apply_filters( 'seseragi_logo_type', get_theme_mod( 'custom_logo' ) ? 'image' : 'text' ) ) {
	Seseragi::get_part( 'header/logo-text' );
} else {
	Seseragi::get_part( 'header/logo-image' );
}
?>
</a>
<?php /** Action: seseragi_after_logo */ do_action( 'seseragi_after_logo' ); ?>
</div>
