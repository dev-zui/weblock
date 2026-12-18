<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="p-entry__meta p-meta">
<?php if ( Seseragi::get_setting( 'show_entry_cat' ) ) { echo seseragi_term_links( 'category' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php if ( Seseragi::get_setting( 'show_entry_date' ) ) { echo seseragi_post_date( (bool) Seseragi::get_setting( 'show_entry_modified' ) ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php if ( Seseragi::get_setting( 'show_entry_author' ) ) : ?>
<span class="p-meta__author"><?php Seseragi::the_svg( 'user' ); ?><a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php the_author(); ?></a></span>
<?php endif; ?>
</div>
