<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( Seseragi::get_setting( 'show_list_cat' ) ) { echo seseragi_term_links( 'category' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
