<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( Seseragi::get_setting( 'show_entry_tag' ) && has_tag() ) : ?>
<div class="p-entry__terms"><?php Seseragi::the_svg( 'tag' ); ?><?php echo seseragi_term_links( 'post_tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
<?php endif; ?>
