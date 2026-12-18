<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( apply_filters( 'seseragi_show_prev_next', (bool) Seseragi::get_setting( 'show_prev_next' ) ) ) : ?>
<nav class="p-prevNext" aria-label="<?php esc_attr_e( '前後の記事', 'seseragi' ); ?>">
<?php $prev = get_previous_post(); $next = get_next_post(); ?>
<?php if ( $prev ) : ?>
<a class="p-prevNext__link p-prevNext__link--prev" href="<?php echo esc_url( get_permalink( $prev ) ); ?>"><span class="p-prevNext__label"><?php Seseragi::the_svg( 'arrow-l' ); ?><?php esc_html_e( '前の記事', 'seseragi' ); ?></span><span class="p-prevNext__title"><?php echo esc_html( get_the_title( $prev ) ); ?></span></a>
<?php endif; ?>
<?php if ( $next ) : ?>
<a class="p-prevNext__link p-prevNext__link--next" href="<?php echo esc_url( get_permalink( $next ) ); ?>"><span class="p-prevNext__label"><?php esc_html_e( '次の記事', 'seseragi' ); ?><?php Seseragi::the_svg( 'arrow-r' ); ?></span><span class="p-prevNext__title"><?php echo esc_html( get_the_title( $next ) ); ?></span></a>
<?php endif; ?>
</nav>
<?php endif; ?>
