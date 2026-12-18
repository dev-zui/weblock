<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="wb-header" id="wb-header">
	<div class="wb-container wb-header__inner">
		<a class="wb-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="WeBlock トップへ">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'custom-logo', 'alt' => 'WeBlock' ) ); ?>
			<?php else : ?>
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/weblock-logo.png' ); ?>" alt="WeBlock" width="1801" height="326">
			<?php endif; ?>
		</a>
		<button class="wb-nav-toggle" id="wb-nav-toggle" aria-expanded="false" aria-controls="wb-nav" aria-label="メニューを開く">
			<span></span><span></span><span></span>
		</button>
		<nav class="wb-nav" id="wb-nav" aria-label="メインメニュー">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'wb-nav__list', 'depth' => 1 ) );
			} else {
				?>
				<ul class="wb-nav__list">
					<li><a href="<?php echo esc_url( home_url( '/products/' ) ); ?>">プロダクト</a></li>
					<li><a href="<?php echo esc_url( home_url( '/column/' ) ); ?>">コラム</a></li>
					<li><a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">フォーラム</a></li>
					<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">開発者</a></li>
				</ul>
				<?php
			}
			?>
			<div class="wb-nav__actions">
				<?php if ( is_user_logged_in() ) : ?>
					<a class="wb-btn wb-btn--primary wb-nav__cta" href="<?php echo esc_url( home_url( '/mypage/' ) ); ?>">マイページ</a>
				<?php else : ?>
					<a class="wb-btn wb-btn--ghost wb-nav__cta" href="<?php echo esc_url( home_url( '/login/' ) ); ?>">ログイン</a>
					<a class="wb-btn wb-btn--primary wb-nav__cta" href="<?php echo esc_url( home_url( '/register/' ) ); ?>">会員登録</a>
				<?php endif; ?>
			</div>
		</nav>
	</div>
	<div class="wb-nav-overlay" id="wb-nav-overlay" aria-hidden="true"></div>
</header>
<main class="wb-main">
