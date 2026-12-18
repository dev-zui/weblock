<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<?php Seseragi::get_part( 'top-area/top-area' ); ?>
<div class="l-container">
<div class="l-layout<?php echo Seseragi::is_show_sidebar() ? ' l-layout--sidebar' : ''; ?>">
<main class="l-main" id="seseragi-main">
<?php /** Action: seseragi_start_404_main */ do_action( 'seseragi_start_404_main' ); ?>
<div class="p-404">
<p class="p-404__code">404</p>
<h1 class="p-404__title"><?php
/** Filter: seseragi_404_title */
echo esc_html( apply_filters( 'seseragi_404_title', __( 'ページが見つかりません', 'seseragi' ) ) );
?></h1>
<p><?php
/** Filter: seseragi_404_content */
echo esc_html( apply_filters( 'seseragi_404_content', __( 'お探しのページは移動または削除された可能性があります。', 'seseragi' ) ) );
?></p>
<?php get_search_form(); ?>
<p><a class="c-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'トップページへ戻る', 'seseragi' ); ?></a></p>
</div>
<?php /** Action: seseragi_end_404_main */ do_action( 'seseragi_end_404_main' ); ?>
<?php if ( Seseragi::is_show_breadcrumbs() && 'bottom' === Seseragi::get_setting( 'breadcrumbs_pos' ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
</main>
<?php if ( Seseragi::is_show_sidebar() ) { Seseragi::get_part( 'sidebar/sidebar' ); } ?>
</div>
</div>
<?php get_footer(); ?>
