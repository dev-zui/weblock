<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( 'none' !== Seseragi::get_setting( 'page_title_pos' ) ) : ?>
<h1 class="p-page__title p-page__title--<?php echo esc_attr( Seseragi::get_setting( 'page_title_align' ) ); ?>"><?php the_title(); ?></h1>
<?php endif; ?>
