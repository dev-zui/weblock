<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( Seseragi::is_show_sidebar() ) {
	Seseragi::get_part( 'sidebar/sidebar' );
}
