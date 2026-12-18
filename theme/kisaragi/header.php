<?php
/**
 * KISARAGI header.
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
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#ksg-main"><?php esc_html_e( 'コンテンツへスキップ', 'kisaragi' ); ?></a>

<?php
$ksg_corp_phone   = trim( (string) kisaragi_mod( 'corp_phone' ) );
$ksg_corp_has_bar = kisaragi_mod( 'corp_topbar_show' ) && ( kisaragi_mod( 'corp_catchphrase' ) || $ksg_corp_phone || kisaragi_mod( 'corp_hours' ) || ( kisaragi_mod( 'corp_contact_text' ) && kisaragi_mod( 'corp_contact_url' ) ) );
if ( $ksg_corp_has_bar ) :
	?>
	<div class="ksg-corp-bar">
		<div class="ksg-container ksg-corp-bar__inner">
			<?php if ( kisaragi_mod( 'corp_catchphrase' ) ) : ?>
				<p class="ksg-corp-bar__catch"><?php echo esc_html( kisaragi_mod( 'corp_catchphrase' ) ); ?></p>
			<?php endif; ?>
			<div class="ksg-corp-bar__info">
				<?php if ( kisaragi_mod( 'corp_hours' ) ) : ?>
					<span class="ksg-corp-bar__hours"><?php echo esc_html( kisaragi_mod( 'corp_hours' ) ); ?></span>
				<?php endif; ?>
				<?php if ( $ksg_corp_phone ) : ?>
					<a class="ksg-corp-bar__phone" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $ksg_corp_phone ) ); ?>"><?php echo esc_html( $ksg_corp_phone ); ?></a>
				<?php endif; ?>
				<?php if ( kisaragi_mod( 'corp_contact_text' ) && kisaragi_mod( 'corp_contact_url' ) ) : ?>
					<a class="ksg-corp-bar__contact" href="<?php echo esc_url( kisaragi_mod( 'corp_contact_url' ) ); ?>"><?php echo esc_html( kisaragi_mod( 'corp_contact_text' ) ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php if ( kisaragi_mod( 'topbar_show' ) && ( kisaragi_mod( 'topbar_text' ) || has_nav_menu( 'topbar' ) ) ) : ?>
	<div class="ksg-topbar">
		<div class="ksg-container ksg-topbar__inner">
			<?php if ( kisaragi_mod( 'topbar_text' ) ) : ?>
				<span><?php echo esc_html( kisaragi_mod( 'topbar_text' ) ); ?>
				<?php if ( kisaragi_mod( 'topbar_link_text' ) && kisaragi_mod( 'topbar_link_url' ) ) : ?>
					<a href="<?php echo esc_url( kisaragi_mod( 'topbar_link_url' ) ); ?>"><?php echo esc_html( kisaragi_mod( 'topbar_link_text' ) ); ?></a>
				<?php endif; ?>
				</span>
			<?php endif; ?>
			<?php
			if ( has_nav_menu( 'topbar' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'topbar',
					'container'      => false,
					'menu_class'     => 'ksg-topbar__menu',
					'depth'          => 1,
				) );
			}
			?>
		</div>
	</div>
<?php endif; ?>

<header class="ksg-header ksg-header--<?php echo esc_attr( kisaragi_mod( 'header_layout' ) ); ?><?php echo kisaragi_mod( 'header_sticky' ) ? ' is-sticky' : ''; ?>" id="ksg-header">
	<div class="ksg-container ksg-header__inner">
		<div class="ksg-header__brand">
			<?php if ( has_custom_logo() ) : ?>
				<span class="ksg-logo"><?php the_custom_logo(); ?></span>
			<?php else : ?>
				<a class="ksg-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
			<?php endif; ?>
			<?php if ( get_bloginfo( 'description' ) && 'center' === kisaragi_mod( 'header_layout' ) ) : ?>
				<p class="ksg-tagline"><?php bloginfo( 'description' ); ?></p>
			<?php endif; ?>
		</div>

		<nav class="ksg-nav" aria-label="<?php esc_attr_e( 'ヘッダーメニュー', 'kisaragi' ); ?>">
			<?php
			if ( has_nav_menu( 'header' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'header',
					'container'      => false,
					'menu_class'     => 'ksg-nav__list',
					'depth'          => 2,
				) );
			}
			?>
		</nav>

		<div class="ksg-header__actions">
			<?php
			if ( kisaragi_mod( 'header_sns' ) ) {
				kisaragi_sns_links();
			}
			?>
			<?php if ( kisaragi_mod( 'header_cta_text' ) ) : ?>
				<a class="ksg-btn ksg-header__cta" href="<?php echo esc_url( kisaragi_mod( 'header_cta_url' ) ? kisaragi_mod( 'header_cta_url' ) : '#' ); ?>"><?php echo esc_html( kisaragi_mod( 'header_cta_text' ) ); ?></a>
			<?php endif; ?>
			<?php if ( kisaragi_mod( 'header_search' ) ) : ?>
				<button type="button" class="ksg-icon-btn" data-ksg-search-open aria-label="<?php esc_attr_e( '検索を開く', 'kisaragi' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
				</button>
			<?php endif; ?>
			<button type="button" class="ksg-icon-btn ksg-hamburger" data-ksg-drawer-open aria-label="<?php esc_attr_e( 'メニューを開く', 'kisaragi' ); ?>" aria-expanded="false">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
			</button>
		</div>
	</div>
</header>

<div class="ksg-search-overlay" data-ksg-search-overlay hidden>
	<div class="ksg-search-overlay__box">
		<?php get_search_form(); ?>
	</div>
</div>

<div class="ksg-drawer-overlay" data-ksg-drawer-overlay></div>
<aside class="ksg-drawer" data-ksg-drawer aria-label="<?php esc_attr_e( 'モバイルメニュー', 'kisaragi' ); ?>">
	<div class="ksg-drawer__head">
		<span class="ksg-logo"><?php bloginfo( 'name' ); ?></span>
		<button type="button" class="ksg-icon-btn" data-ksg-drawer-close aria-label="<?php esc_attr_e( 'メニューを閉じる', 'kisaragi' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
		</button>
	</div>
	<?php
	$drawer_location = has_nav_menu( 'drawer' ) ? 'drawer' : 'header';
	if ( has_nav_menu( $drawer_location ) ) {
		wp_nav_menu( array(
			'theme_location' => $drawer_location,
			'container'      => false,
			'menu_class'     => 'ksg-drawer__list',
			'depth'          => 2,
		) );
	}
	?>
	<?php get_search_form(); ?>
	<?php if ( kisaragi_has_sns_links() ) : ?>
		<div style="margin-top:22px"><?php kisaragi_sns_links(); ?></div>
	<?php endif; ?>
	<?php if ( is_active_sidebar( 'ksg-drawer' ) ) : ?>
		<div style="margin-top:28px"><?php dynamic_sidebar( 'ksg-drawer' ); ?></div>
	<?php endif; ?>
</aside>

<?php
kisaragi_output_slot( 'part_header_under', 'ad_header_under' );
$show_header_under = is_active_sidebar( 'ksg-header-under' )
	&& ( 'all' === kisaragi_mod( 'header_under_widget_scope' ) || is_front_page() );
if ( $show_header_under ) :
	?>
	<div class="ksg-container" style="padding-top:28px"><?php dynamic_sidebar( 'ksg-header-under' ); ?></div>
<?php endif; ?>
