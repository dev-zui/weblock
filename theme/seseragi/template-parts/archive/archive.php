<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php /** Action: seseragi_before_archive_post_list */ do_action( 'seseragi_before_archive_post_list' ); ?>
<?php Seseragi::get_part( 'post-list/main-query' ); ?>
<?php /** Action: seseragi_after_archive_post_list */ do_action( 'seseragi_after_archive_post_list' ); ?>
