<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( Seseragi::get_setting( 'show_search_btn' ) ) : ?>
<button type="button" class="l-header__btn c-iconBtn js-search-open" aria-label="<?php esc_attr_e( '検索を開く', 'seseragi' ); ?>" aria-haspopup="dialog">
<?php Seseragi::the_svg( 'search' ); ?>
</button>
<?php endif; ?>
