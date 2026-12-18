<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
if ( ! apply_filters( 'seseragi_show_related', (bool) Seseragi::get_setting( 'show_related' ) ) ) { return; }
$related = seseragi_related_posts();
if ( ! $related->have_posts() ) { return; }
?>
<section class="p-related">
<h2 class="p-related__title"><?php
/** Filter: seseragi_related_title */
echo esc_html( apply_filters( 'seseragi_related_title', __( '関連記事', 'seseragi' ) ) );
?></h2>
<div class="p-postList p-postList--card">
<?php while ( $related->have_posts() ) : $related->the_post(); ?>
<?php Seseragi::get_part( 'post-list/item' ); ?>
<?php endwhile; wp_reset_postdata(); ?>
</div>
</section>
