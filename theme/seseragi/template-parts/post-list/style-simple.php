<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="p-postList p-postList--simple"<?php echo 'card' === 'simple' ? ' style="--ssr-list-columns:' . esc_attr( Seseragi::get_setting( 'list_columns' ) ) . '"' : ''; ?>>
<?php while ( have_posts() ) : the_post(); ?>
<?php Seseragi::get_part( 'post-list/item' ); ?>
<?php endwhile; ?>
</div>
