<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<footer class="<?php echo esc_attr( apply_filters( 'seseragi_footer_class', 'l-footer' . ( Seseragi::get_setting( 'footer_border' ) ? ' l-footer--border' : '' ) ) ); ?>">
<div class="l-container l-footer__inner">
<?php /** Action: seseragi_start_footer_inner */ do_action( 'seseragi_start_footer_inner' ); ?>
<?php if ( Seseragi::get_setting( 'show_footer_logo' ) ) : ?>
<div class="l-footer__logo"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php
/** Filter: seseragi_footer_logo_url */
$footer_logo = apply_filters( 'seseragi_footer_logo_url', (string) Seseragi::get_setting( 'footer_logo' ) );
if ( $footer_logo ) {
	echo '<img src="' . esc_url( $footer_logo ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
} else {
	echo '<span class="l-footer__logoText">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
}
?></a></div>
<?php endif; ?>
<?php Seseragi::get_part( 'footer/widgets' ); ?>
<?php /** Action: seseragi_start_footer_foot_content */ do_action( 'seseragi_start_footer_foot_content' ); ?>
<?php Seseragi::get_part( 'footer/nav' ); ?>
<?php /** Action: seseragi_before_copyright */ do_action( 'seseragi_before_copyright' ); ?>
<?php Seseragi::get_part( 'footer/copyright' ); ?>
<?php /** Action: seseragi_after_copyright */ do_action( 'seseragi_after_copyright' ); ?>
<?php /** Action: seseragi_end_footer_inner */ do_action( 'seseragi_end_footer_inner' ); ?>
</div>
</footer>
<?php Seseragi::get_part( 'footer/pagetop' ); ?>
