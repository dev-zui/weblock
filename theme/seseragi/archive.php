<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<?php Seseragi::get_part( 'top-area/top-area' ); ?>
<div class="l-container">
<div class="l-layout<?php echo Seseragi::is_show_sidebar() ? ' l-layout--sidebar' : ''; ?>">
<main class="l-main" id="seseragi-main">
<?php /** Action: seseragi_start_archive_main */ do_action( 'seseragi_start_archive_main' ); ?>
<?php Seseragi::get_part( 'archive/archive' ); ?>
<?php /** Action: seseragi_end_archive_main */ do_action( 'seseragi_end_archive_main' ); ?>
<?php if ( Seseragi::is_show_breadcrumbs() && 'bottom' === Seseragi::get_setting( 'breadcrumbs_pos' ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
</main>
<?php if ( Seseragi::is_show_sidebar() ) { Seseragi::get_part( 'sidebar/sidebar' ); } ?>
</div>
</div>
<?php get_footer(); ?>
