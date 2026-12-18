<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
if ( have_posts() ) {
	$layout = seseragi_list_layout();
	if ( ! in_array( $layout, array( 'card', 'list', 'simple', 'text' ), true ) ) { $layout = 'card'; }
	Seseragi::get_part( 'post-list/style-' . $layout );
	Seseragi::get_part( 'other/pagination' );
} else {
	Seseragi::get_part( 'other/no-posts' );
}
?>
