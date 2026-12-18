<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="l-searchModal" id="seseragi-search" aria-hidden="true">
<div class="l-searchModal__overlay js-search-close"></div>
<div class="l-searchModal__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'サイト内検索', 'seseragi' ); ?>">
<button type="button" class="l-searchModal__close c-iconBtn js-search-close" aria-label="<?php esc_attr_e( '検索を閉じる', 'seseragi' ); ?>"><?php Seseragi::the_svg( 'close' ); ?></button>
<?php get_search_form(); ?>
<?php /** Action: seseragi_after_search_form */ do_action( 'seseragi_after_search_form' ); ?>
</div>
</div>
