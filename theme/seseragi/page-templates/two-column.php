<?php
/**
 * Template Name: 2カラム
 * Template Post Type: page
 *
 * @package SESERAGI
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

Seseragi::overwrite_setting( 'show_sidebar_page', 1 );
get_header();
?>
<div class="l-container">
<div class="l-layout l-layout--sidebar l-layout--two-column">
<main class="l-main" id="seseragi-main">
<?php while ( have_posts() ) : the_post(); ?>
<?php Seseragi::get_part( 'page/page' ); ?>
<?php endwhile; ?>
<?php if ( Seseragi::is_show_breadcrumbs() && 'bottom' === Seseragi::get_setting( 'breadcrumbs_pos' ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
</main>
<?php if ( Seseragi::is_show_sidebar() ) { Seseragi::get_part( 'sidebar/sidebar' ); } ?>
</div>
</div>
<?php get_footer(); ?>
