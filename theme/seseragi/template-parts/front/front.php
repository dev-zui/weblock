<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
// "Latest posts" front page: is_home() and is_front_page() are both true.
// Only a static front page (is_front_page() && ! is_home()) shows page content.
if ( is_home() ) {
	Seseragi::get_part( 'post-list/main-query' );
} elseif ( have_posts() ) {
	while ( have_posts() ) : the_post();
		?>
		<div class="p-entry__content"><?php the_content(); ?></div>
		<?php
	endwhile;
	/** Filter: seseragi_front_show_latest_posts */
	if ( apply_filters( 'seseragi_front_show_latest_posts', false ) ) {
		$latest = new WP_Query( array( 'posts_per_page' => 6, 'ignore_sticky_posts' => true ) );
		if ( $latest->have_posts() ) {
			echo '<section class="p-frontLatest"><h2 class="p-frontLatest__title">' . esc_html__( '新着記事', 'seseragi' ) . '</h2><div class="p-postList p-postList--card">';
			while ( $latest->have_posts() ) { $latest->the_post(); Seseragi::get_part( 'post-list/item' ); }
			echo '</div></section>';
			wp_reset_postdata();
		}
	}
}
?>
