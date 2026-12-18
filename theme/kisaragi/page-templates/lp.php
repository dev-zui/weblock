<?php
/**
 * Template Name: LP（ヘッダー・フッターなし）
 * Template Post Type: page, post
 *
 * ヘッダー・フッター・サイドバーなしの全幅LP用テンプレート。
 * 通常テンプレートでLPを作る場合は、投稿単位設定の
 * 「ヘッダー／フッター非表示」でも同じ見た目にできる。
 *
 * @package KISARAGI
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'ksg-lp' ); ?>>
<?php wp_body_open(); ?>
<main id="ksg-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<div class="ksg-entry__content ksg-front-content">
			<?php the_content(); ?>
		</div>
		<?php
	endwhile;
	?>
</main>
<?php kisaragi_render_mobile_fixed(); ?>
<?php wp_footer(); ?>
</body>
</html>
