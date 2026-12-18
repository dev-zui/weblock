<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( apply_filters( 'seseragi_show_share', (bool) Seseragi::get_setting( 'show_share' ) ) ) : ?>
<div class="p-share">
<span class="p-share__label"><?php esc_html_e( 'シェア', 'seseragi' ); ?></span>
<?php echo seseragi_share_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php endif; ?>
