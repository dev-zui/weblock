<?php
/**
 * Template Name: 1カラム（スリム幅）
 * Template Post Type: page
 *
 * @package SESERAGI
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
Seseragi::overwrite_setting( 'show_sidebar_page', 0 );
get_header();
?>
<div class="l-container l-container--slim">
<div class="l-layout l-layout--one-column-slim">
<main class="l-main" id="seseragi-main">
<?php while ( have_posts() ) : the_post(); ?>
<?php Seseragi::get_part( 'page/page' ); ?>
<?php endwhile; ?>
<?php if ( Seseragi::is_show_breadcrumbs() && 'bottom' === Seseragi::get_setting( 'breadcrumbs_pos' ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
</main>

</div>
</div>
<?php get_footer(); ?>
