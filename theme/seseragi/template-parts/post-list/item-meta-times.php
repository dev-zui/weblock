<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( Seseragi::get_setting( 'show_list_date' ) ) { echo seseragi_post_date( (bool) Seseragi::get_setting( 'show_list_modified' ) ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
