<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<header class="p-page__head">
<?php // Pages print breadcrumbs here (top) or in the template (bottom): exactly once. ?>
<?php if ( Seseragi::is_show_breadcrumbs() && 'top' === Seseragi::get_setting( 'breadcrumbs_pos' ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
<?php if ( 'top' === Seseragi::get_setting( 'page_title_pos' ) ) { Seseragi::get_part( 'page/title' ); } ?>
<?php if ( Seseragi::get_setting( 'show_page_thumb' ) && has_post_thumbnail() ) : ?>
<figure class="p-page__thumb"><?php the_post_thumbnail( 'large' ); ?></figure>
<?php endif; ?>
</header>
