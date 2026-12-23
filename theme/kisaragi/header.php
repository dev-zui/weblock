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
/**
 * トップバー（コーポレートバー含む）の直前に出力する。
 */
do_action( 'kisaragi_before_topbar' );
?>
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
					<a<?php echo kisaragi_mod( 'topbar_link_button' ) ? ' class="ksg-topbar__btn"' : ''; ?> href="<?php echo esc_url( kisaragi_mod( 'topbar_link_url' ) ); ?>"><?php echo esc_html( kisaragi_mod( 'topbar_link_text' ) ); ?></a>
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

<?php
/**
 * トップバー（コーポレートバー含む）の直後、ヘッダーの直前に出力する。
 */
do_action( 'kisaragi_after_topbar' );
?>
<?php
/**
 * ヘッダーの直前に出力する。
 */
do_action( 'kisaragi_before_header' );
?>
<header class="ksg-header ksg-header--<?php echo esc_attr( kisaragi_mod( 'header_layout' ) ); ?> ksg-header--nav-<?php echo esc_attr( kisaragi_mod( 'nav_align' ) ); ?><?php echo kisaragi_mod( 'header_sticky' ) ? ' is-sticky' : ''; ?><?php echo kisaragi_mod( 'header_hamburger_pc' ) ? ' is-hamburger-pc' : ''; ?>" id="ksg-header">
	<div class="ksg-container ksg-header__inner">
		<?php
		/**
		 * ヘッダー内側の先頭（ロゴの前）に出力する。
		 */
		do_action( 'kisaragi_header_inner_start' );
		?>
		<div class="ksg-header__brand">
			<?php
			ob_start();
			if ( has_custom_logo() ) :
				?><span class="ksg-logo"><?php the_custom_logo(); ?></span><?php
			else :
				?><a class="ksg-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a><?php
			endif;
			$ksg_logo_html = ob_get_clean();
			/**
			 * ヘッダーロゴのHTMLを変更する。
			 *
			 * @param string $ksg_logo_html ロゴHTML。
			 */
			echo apply_filters( 'kisaragi_logo_html', $ksg_logo_html ); // phpcs:ignore -- the_custom_logo output.
			?>
			<?php if ( get_bloginfo( 'description' ) && 'center' === kisaragi_mod( 'header_layout' ) ) : ?>
				<p class="ksg-tagline"><?php bloginfo( 'description' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		/**
		 * ロゴ（サイト名）の直後、ヘッダーナビの前に出力する。
		 */
		do_action( 'kisaragi_after_logo' );
		?>
		<?php
		/**
		 * ヘッダーナビの直前に出力する。
		 */
		do_action( 'kisaragi_before_header_nav' );
		?>

		<nav class="ksg-nav ksg-nav--align-<?php echo esc_attr( kisaragi_mod( 'nav_align' ) ); ?>" aria-label="<?php esc_attr_e( 'ヘッダーメニュー', 'kisaragi' ); ?>">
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
		<?php
		/**
		 * ヘッダーナビの直後に出力する。
		 */
		do_action( 'kisaragi_after_header_nav' );
		?>
		<?php
		/**
		 * ヘッダー右側アクション（SNS・CTA・検索・ハンバーガー）の直前に出力する。
		 */
		do_action( 'kisaragi_before_header_actions' );
		?>

		<div class="ksg-header__actions">
			<?php
			if ( kisaragi_mod( 'header_sns' ) ) {
				kisaragi_sns_links();
			}
			?>
			<?php
			$ksg_header_cta = array(
				'text' => kisaragi_mod( 'header_cta_text' ),
				'url'  => kisaragi_mod( 'header_cta_url' ) ? kisaragi_mod( 'header_cta_url' ) : '#',
			);
			/**
			 * ヘッダーCTAボタンの文言・URLを変更する。textを空にすると非表示。
			 *
			 * @param array $ksg_header_cta array( 'text' => 文言, 'url' => URL )。
			 */
			$ksg_header_cta = apply_filters( 'kisaragi_header_cta', $ksg_header_cta );
			/**
			 * ヘッダーCTAボタンの直前に出力する。
			 */
			do_action( 'kisaragi_before_header_cta' );
			$ksg_header_phone = kisaragi_mod( 'header_phone' );
			if ( $ksg_header_phone ) :
				$ksg_header_phone_note = kisaragi_mod( 'header_phone_note' );
				?>
				<a class="ksg-header__phone" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $ksg_header_phone ) ); ?>">
					<span class="ksg-header__phone-num"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24c1.12.37 2.33.57 3.57.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.4 21 3 13.6 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.2Z"/></svg><?php echo esc_html( $ksg_header_phone ); ?></span>
					<?php if ( $ksg_header_phone_note ) : ?>
						<span class="ksg-header__phone-note"><?php echo esc_html( $ksg_header_phone_note ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>
			<?php if ( $ksg_header_cta['text'] ) :
				?>
				<a class="ksg-btn ksg-header__cta" href="<?php echo esc_url( $ksg_header_cta['url'] ); ?>"<?php echo kisaragi_mod( 'header_cta_new_tab' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo kisaragi_btn_icon_html( (string) kisaragi_mod( 'header_cta_icon_left' ), 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- アイコンSVG（安全化済み） ?><?php echo esc_html( $ksg_header_cta['text'] ); ?><?php echo kisaragi_btn_icon_html( (string) kisaragi_mod( 'header_cta_icon_right' ), 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- アイコンSVG（安全化済み） ?></a>
			<?php endif; ?>
			<?php
			/**
			 * ヘッダーCTAボタンの直後に出力する。
			 */
			do_action( 'kisaragi_after_header_cta' );
			?>
			<?php if ( kisaragi_mod( 'header_search' ) ) : ?>
				<button type="button" class="ksg-icon-btn" data-ksg-search-open aria-label="<?php esc_attr_e( '検索を開く', 'kisaragi' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
				</button>
			<?php endif; ?>
			<button type="button" class="ksg-icon-btn ksg-hamburger" data-ksg-drawer-open aria-label="<?php esc_attr_e( 'メニューを開く', 'kisaragi' ); ?>" aria-expanded="false">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
			</button>
		</div>
		<?php
		/**
		 * ヘッダー右側アクションの直後に出力する。
		 */
		do_action( 'kisaragi_after_header_actions' );
		?>
		<?php
		/**
		 * ヘッダー内側の末尾に出力する。
		 */
		do_action( 'kisaragi_header_inner_end' );
		?>
	</div>
</header>
<?php
/**
 * ヘッダーの直後に出力する。
 */
do_action( 'kisaragi_after_header' );
?>


<?php
/**
 * 検索オーバーレイの直前に出力する。
 */
do_action( 'kisaragi_before_search_overlay' );
?>
<div class="ksg-search-overlay" data-ksg-search-overlay hidden>
	<div class="ksg-search-overlay__box">
		<?php
		kisaragi_search_form_context( 'header' );
		get_search_form();
		kisaragi_search_form_context( '' );
		?>
	</div>
</div>

<?php
/**
 * 検索オーバーレイの直後に出力する。
 */
do_action( 'kisaragi_after_search_overlay' );
?>
<?php
/**
 * ドロワーメニューの直前に出力する。
 */
do_action( 'kisaragi_before_drawer' );
?>
<div class="ksg-drawer-overlay" data-ksg-drawer-overlay></div>
<aside class="ksg-drawer<?php echo 'left' === kisaragi_mod( 'drawer_direction' ) ? ' ksg-drawer--left' : ''; ?>" data-ksg-drawer aria-label="<?php esc_attr_e( 'モバイルメニュー', 'kisaragi' ); ?>">
	<?php
	/**
	 * ドロワーメニュー内側の先頭に出力する。
	 */
	do_action( 'kisaragi_drawer_start' );
	?>
	<div class="ksg-drawer__head">
		<?php
		/**
		 * ドロワー上部のロゴ／サイト名を表示するかどうかを変更する。
		 *
		 * @param bool $show 表示する場合は true。
		 */
		if ( apply_filters( 'kisaragi_drawer_title_show', (bool) kisaragi_mod( 'drawer_title_show' ) ) ) :
			if ( has_custom_logo() ) :
				?><span class="ksg-logo ksg-drawer__logo"><?php the_custom_logo(); ?></span><?php
			else :
				?><span class="ksg-logo ksg-drawer__title"><?php bloginfo( 'name' ); ?></span><?php
			endif;
		endif;
		?>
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
	<?php
	/**
	 * ドロワー内検索フォームを表示するかどうかを変更する。
	 *
	 * @param bool $show 表示する場合は true。
	 */
	if ( apply_filters( 'kisaragi_drawer_search_show', (bool) kisaragi_mod( 'drawer_search_show' ) ) ) :
		/**
		 * ドロワー内検索フォームの直前に出力する。
		 */
		do_action( 'kisaragi_before_drawer_search' );
		kisaragi_search_form_context( 'drawer' );
		get_search_form();
		kisaragi_search_form_context( '' );
	endif;
	?>
	<?php
	/**
	 * ドロワーメニュー（検索・SNS・ウィジェット含む）の後半、SNSの直前に出力する。
	 */
	do_action( 'kisaragi_after_drawer_menu' );
	?>
	<?php if ( kisaragi_has_sns_links() ) : ?>
		<div style="margin-top:22px"><?php kisaragi_sns_links(); ?></div>
	<?php endif; ?>
	<?php if ( is_active_sidebar( 'ksg-drawer' ) ) : ?>
		<div style="margin-top:28px"><?php dynamic_sidebar( 'ksg-drawer' ); ?></div>
	<?php endif; ?>
	<?php
	/**
	 * ドロワーメニュー内側の末尾に出力する。
	 */
	do_action( 'kisaragi_drawer_end' );
	?>
</aside>
<?php
/**
 * ドロワーメニューの直後に出力する。
 */
do_action( 'kisaragi_after_drawer' );
?>

<?php
kisaragi_output_slot( 'part_header_under', 'ad_header_under' );
$show_header_under = is_active_sidebar( 'ksg-header-under' )
	&& ( 'all' === kisaragi_mod( 'header_under_widget_scope' ) || is_front_page() );
if ( $show_header_under ) :
	?>
	<div class="ksg-container" style="padding-top:28px"><?php dynamic_sidebar( 'ksg-header-under' ); ?></div>
<?php endif; ?>
