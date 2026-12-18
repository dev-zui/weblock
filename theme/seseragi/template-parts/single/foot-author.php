<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( apply_filters( 'seseragi_show_author_box', (bool) Seseragi::get_setting( 'show_author_box' ) ) ) { Seseragi::get_part( 'other/author-box' ); } ?>
