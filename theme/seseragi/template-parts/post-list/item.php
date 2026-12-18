<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<article <?php post_class( 'p-postList__item' ); ?>>
<?php Seseragi::get_part( 'post-list/item-thumb' ); ?>
<div class="p-postList__body">
<?php Seseragi::get_part( 'post-list/item-meta' ); ?>
<h2 class="p-postList__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
<?php if ( Seseragi::get_setting( 'show_list_excerpt' ) && 'simple' !== seseragi_list_layout() ) : ?>
<p class="p-postList__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
<?php endif; ?>
</div>
</article>
