<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<article <?php post_class( 'p-page' ); ?>>
<?php /** Action: seseragi_start_page_main */ do_action( 'seseragi_start_page_main' ); ?>
<?php Seseragi::get_part( 'page/head' ); ?>
<?php if ( 'inner' === Seseragi::get_setting( 'page_title_pos' ) ) { Seseragi::get_part( 'page/title' ); } ?>
<?php /** Action: seseragi_before_page_content */ do_action( 'seseragi_before_page_content' ); ?>
<div class="p-entry__content"><?php the_content(); ?></div>
<?php wp_link_pages( array( 'before' => '<nav class="p-pageLinks">', 'after' => '</nav>' ) ); ?>
<?php /** Action: seseragi_after_page_content */ do_action( 'seseragi_after_page_content' ); ?>
<?php /** Action: seseragi_end_page_main */ do_action( 'seseragi_end_page_main' ); ?>
</article>
