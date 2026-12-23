<?php
/**
 * Template Name: LP（ヘッダー・フッターなし）
 * Template Post Type: page, post
 *
 * ヘッダー・フッター・サイドバーなしの全幅LP用テンプレート。
 * 通常テンプレートでLPを作る場合は、投稿単位設定の
 * 「ヘッダー／フッター非表示」でも同じ見た目にできる。
 * デザインプリセットが「ランディングページ」のときは、
 * 浮いたピル型ヘッダー（プリセットのヘッダー）だけを表示する。
 *
 * @package KISARAGI
 */
$ksg_lp_show_header = ( 'landing' === kisaragi_mod( 'design_preset' ) );
if ( $ksg_lp_show_header ) {
	add_filter(
		'kisaragi_body_classes',
		function ( $classes ) {
			$classes[] = 'ksg-lp';
			return $classes;
		}
	);
	get_header();
} else {
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'ksg-lp' ); ?>>
<?php wp_body_open(); ?>
	<?php
}
?>
<?php
/**
 * メインコンテンツの直前に出力する。
 */
do_action( 'kisaragi_before_main' );
?>
<main id="ksg-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
				<?php
		/**
		 * 本文の直前に出力する。
		 *
		 * @param int $post_id 投稿ID。
		 */
		do_action( 'kisaragi_before_content', get_the_ID() );
		?>
<div class="ksg-entry__content ksg-front-content">
			<?php the_content(); ?>
		</div>
		<?php
	endwhile;
	?>
<?php
/**
 * メインコンテンツの直後に出力する。
 */
do_action( 'kisaragi_after_main' );
?>
</main>
<?php kisaragi_render_mobile_fixed(); ?>
<?php wp_footer(); ?>
</body>
</html>
