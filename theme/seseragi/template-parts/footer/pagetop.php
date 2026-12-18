<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( apply_filters( 'seseragi_show_pagetop', (bool) Seseragi::get_setting( 'show_pagetop' ) ) ) : ?>
<button type="button" class="c-pagetop js-pagetop" aria-label="<?php esc_attr_e( 'ページトップへ戻る', 'seseragi' ); ?>"><?php Seseragi::the_svg( 'arrow-u' ); ?></button>
<?php endif; ?>
