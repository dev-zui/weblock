<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( Seseragi::get_setting( 'show_list_thumb' ) && 'text' !== seseragi_list_layout() ) : ?>
<a class="p-postList__thumb p-postList__thumb--<?php echo esc_attr( Seseragi::get_setting( 'thumb_ratio' ) ); ?>" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
<?php echo seseragi_thumbnail( 'seseragi-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</a>
<?php endif; ?>
