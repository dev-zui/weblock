<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
/** Filter: seseragi_show_top_area */
if ( ! apply_filters( 'seseragi_show_top_area', true ) ) { return; }
if ( is_singular() && ( ! is_page() || is_front_page() ) ) { // Pages print breadcrumbs in page/head; static front page has no page/head.
	Seseragi::get_part( 'top-area/singular' );
} elseif ( is_category() || is_tag() || is_tax() ) {
	Seseragi::get_part( 'top-area/term' );
} elseif ( is_archive() || is_search() || is_404() ) {
	Seseragi::get_part( 'top-area/other' );
}
?>
