<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="p-noPosts">
<p><?php
/** Filter: seseragi_no_posts_text */
echo esc_html( apply_filters( 'seseragi_no_posts_text', __( '投稿が見つかりませんでした。', 'seseragi' ) ) );
?></p>
<?php get_search_form(); ?>
</div>
