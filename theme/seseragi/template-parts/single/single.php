<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<article <?php post_class( 'p-entry' ); ?>>
<?php /** Action: seseragi_start_entry_main */ do_action( 'seseragi_start_entry_main' ); ?>
<?php Seseragi::get_part( 'single/head' ); ?>
<?php /** Action: seseragi_before_entry_content */ do_action( 'seseragi_before_entry_content' ); ?>
<div class="<?php echo esc_attr( apply_filters( 'seseragi_entry_content_class', 'p-entry__content' ) ); ?>"><?php the_content(); ?></div>
<?php wp_link_pages( array( 'before' => '<nav class="p-pageLinks">', 'after' => '</nav>' ) ); ?>
<?php /** Action: seseragi_after_entry_content */ do_action( 'seseragi_after_entry_content' ); ?>
<?php Seseragi::get_part( 'single/foot' ); ?>
<?php /** Action: seseragi_end_entry_main */ do_action( 'seseragi_end_entry_main' ); ?>
</article>
