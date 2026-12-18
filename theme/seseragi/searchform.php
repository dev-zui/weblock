<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<form class="c-searchForm" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
<label class="screen-reader-text" for="seseragi-search-field"><?php esc_html_e( '検索', 'seseragi' ); ?></label>
<input type="search" id="seseragi-search-field" class="c-searchForm__input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'キーワードを入力', 'seseragi' ); ?>">
<button type="submit" class="c-searchForm__btn" aria-label="<?php esc_attr_e( '検索', 'seseragi' ); ?>"><?php Seseragi::the_svg( 'search' ); ?></button>
</form>
