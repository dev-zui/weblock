<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<span class="l-header__logoText"><?php bloginfo( 'name' ); ?></span>
<?php if ( Seseragi::get_setting( 'show_tagline' ) && get_bloginfo( 'description' ) ) : ?>
<span class="l-header__tagline"><?php bloginfo( 'description' ); ?></span>
<?php endif; ?>
