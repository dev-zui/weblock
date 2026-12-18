<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( apply_filters( 'seseragi_show_entry_thumb', (bool) Seseragi::get_setting( 'show_entry_thumb' ) ) && has_post_thumbnail() ) : ?>
<figure class="p-entry__thumb"><?php the_post_thumbnail( 'large' ); ?></figure>
<?php endif; ?>
