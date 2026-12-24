<?php
/**
 * Admin: settings screen, dark stylesheet enqueue, admin-bar toggle.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_dark_admin_admin_menu() {
	add_menu_page(
		__( 'WeBlock Dark Admin', 'weblock-dark-admin' ),
		__( 'ダーク管理画面', 'weblock-dark-admin' ),
		'manage_options',
		'weblock-dark-admin',
		'weblock_dark_admin_settings_screen',
		'dashicons-admin-appearance',
		59
	);
}
add_action( 'admin_menu', 'weblock_dark_admin_admin_menu' );

function weblock_dark_admin_register_settings() {
	register_setting(
		'wbda_settings_group',
		'wbda_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'weblock_dark_admin_sanitize_settings',
		)
	);
}
add_action( 'admin_init', 'weblock_dark_admin_register_settings' );

/**
 * Whether the dark theme machinery runs at all (master switch).
 */
function weblock_dark_admin_is_enabled() {
	$settings = weblock_dark_admin_settings();
	return ! empty( $settings['enabled'] );
}

/**
 * Enqueue the dark stylesheet + toggle script on every admin screen.
 * The CSS only takes effect while <body> carries the wbda-dark class,
 * so the toggle can flip the theme without a reload.
 */
function weblock_dark_admin_assets() {
	if ( ! weblock_dark_admin_is_enabled() ) {
		return;
	}
	wp_enqueue_style(
		'weblock-dark-admin',
		WEBLOCK_DARK_ADMIN_URL . 'assets/css/dark.css',
		array(),
		WEBLOCK_DARK_ADMIN_VERSION
	);
	wp_enqueue_script(
		'weblock-dark-admin-toggle',
		WEBLOCK_DARK_ADMIN_URL . 'assets/js/toggle.js',
		array(),
		WEBLOCK_DARK_ADMIN_VERSION,
		true
	);
	wp_localize_script(
		'weblock-dark-admin-toggle',
		'wbdaData',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wbda_theme' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_dark_admin_assets', 100 );

/**
 * Settings screen assets (shared WeBlock Admin UI).
 *
 * @param string $hook Current admin page hook.
 */
function weblock_dark_admin_settings_assets( $hook ) {
	if ( 'toplevel_page_weblock-dark-admin' !== $hook ) {
		return;
	}
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_DARK_ADMIN_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_DARK_ADMIN_VERSION
	);
	wp_enqueue_style(
		'weblock-dark-admin-settings',
		WEBLOCK_DARK_ADMIN_URL . 'assets/css/admin.css',
		array( 'weblock-admin-ui' ),
		WEBLOCK_DARK_ADMIN_VERSION
	);
	// The settings screen is an admin screen too: keep the toggle available.
	weblock_dark_admin_assets();
}
add_action( 'admin_enqueue_scripts', 'weblock_dark_admin_settings_assets' );

/**
 * Hide the submenu entries (single top-level menu; navigation lives in
 * the brand header) — via CSS, never remove_submenu_page().
 */
function weblock_dark_admin_hide_submenu_css() {
	echo '<style>#toplevel_page_weblock-dark-admin .wp-submenu{display:none!important}</style>' . "\n";
}
add_action( 'admin_head', 'weblock_dark_admin_hide_submenu_css' );

/**
 * Add the wbda-dark body class when the current user's theme is dark.
 *
 * @param string $classes Existing body classes.
 * @return string
 */
function weblock_dark_admin_body_class( $classes ) {
	if ( ! weblock_dark_admin_is_enabled() ) {
		return $classes;
	}
	$settings = weblock_dark_admin_settings();
	if ( ! empty( $settings['editor_chrome'] ) ) {
		$classes .= ' wbda-editor-chrome';
	}
	$palette = isset( $settings['palette'] ) ? $settings['palette'] : 'navy';
	if ( in_array( $palette, array( 'dim', 'black' ), true ) ) {
		$classes .= ' wbda-pal-' . $palette;
	}
	if ( 'dark' === weblock_dark_admin_user_theme() ) {
		$classes .= ' wbda-dark';
	}
	return $classes;
}
add_filter( 'admin_body_class', 'weblock_dark_admin_body_class' );

/**
 * Moon / sun SVG icons for the toggle.
 *
 * @param string $which 'moon' or 'sun'.
 * @return string
 */
function weblock_dark_admin_icon( $which ) {
	if ( 'sun' === $which ) {
		return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>';
	}
	return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
}

/**
 * Admin-bar toggle node.
 *
 * @param WP_Admin_Bar $bar Admin bar instance.
 */
function weblock_dark_admin_admin_bar( $bar ) {
	if ( ! weblock_dark_admin_is_enabled() || ! is_admin() ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'wbda-toggle',
			'title' => '<span class="wbda-icon wbda-icon--moon">' . weblock_dark_admin_icon( 'moon' ) . '</span>'
				. '<span class="wbda-icon wbda-icon--sun">' . weblock_dark_admin_icon( 'sun' ) . '</span>'
				. '<span class="screen-reader-text">' . esc_html__( 'ダークテーマを切り替え', 'weblock-dark-admin' ) . '</span>',
			'href'  => '#',
			'meta'  => array( 'title' => __( 'ダークテーマを切り替え', 'weblock-dark-admin' ) ),
		)
	);
}
add_action( 'admin_bar_menu', 'weblock_dark_admin_admin_bar', 90 );

/**
 * Save the current user's theme choice (AJAX).
 */
function weblock_dark_admin_ajax_save_theme() {
	check_ajax_referer( 'wbda_theme', 'nonce' );
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => 'ログインが必要です。' ), 403 );
	}
	$theme = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
	if ( 'dark' !== $theme && 'light' !== $theme ) {
		wp_send_json_error( array( 'message' => 'テーマが不正です。' ), 400 );
	}
	update_user_meta( get_current_user_id(), 'wbda_theme', $theme );
	wp_send_json_success( array( 'theme' => $theme ) );
}
add_action( 'wp_ajax_wbda_save_theme', 'weblock_dark_admin_ajax_save_theme' );

/**
 * Shared admin header: brand bar + page title.
 *
 * @param string $title       Page title.
 * @param string $description Optional description under the title.
 */
function weblock_dark_admin_admin_header( $title, $description = '' ) {
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_DARK_ADMIN_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_DARK_ADMIN_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Dark Admin</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_DARK_ADMIN_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'WeBlock Dark Admin', 'weblock-dark-admin' ); ?>">
				<a class="wb-ui-nav__link is-active" href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-dark-admin' ) ); ?>" aria-current="page"><?php esc_html_e( '設定', 'weblock-dark-admin' ); ?></a>
			</nav>
		</div>
		<div class="wb-ui-header__row">
			<div class="wb-ui-header__main">
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( $description ) : ?>
					<p class="wb-ui-header__desc"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

function weblock_dark_admin_settings_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = weblock_dark_admin_settings();
	?>
	<div class="wrap wbda-settings wb-ui">
		<?php
		weblock_dark_admin_admin_header(
			__( 'WeBlock Dark Admin 設定', 'weblock-dark-admin' ),
			__( '管理画面をダークテーマにします。各ユーザーは管理バー右上のアイコンから、いつでもライト／ダークを切り替えられます。', 'weblock-dark-admin' )
		);
		settings_errors();
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbda_settings_group' ); ?>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '基本設定', 'weblock-dark-admin' ); ?></h2>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( 'ダークテーマ', 'weblock-dark-admin' ); ?></th>
						<td>
							<label class="wb-ui-toggle">
								<input type="checkbox" name="wbda_settings[enabled]" value="1" <?php checked( $s['enabled'] ); ?>>
								<span><?php esc_html_e( '管理画面のダークテーマを有効にする', 'weblock-dark-admin' ); ?></span>
							</label>
							<p class="description"><?php esc_html_e( 'オフにすると、すべてのユーザーで通常の管理画面に戻ります（各ユーザーの選択は保持されます）。', 'weblock-dark-admin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( '初期テーマ', 'weblock-dark-admin' ); ?></th>
						<td>
							<div class="wb-ui-chips">
								<label class="wb-ui-chip">
									<input type="radio" name="wbda_settings[default_theme]" value="dark" <?php checked( $s['default_theme'], 'dark' ); ?>>
									<?php esc_html_e( 'ダーク', 'weblock-dark-admin' ); ?>
								</label>
								<label class="wb-ui-chip">
									<input type="radio" name="wbda_settings[default_theme]" value="light" <?php checked( $s['default_theme'], 'light' ); ?>>
									<?php esc_html_e( 'ライト', 'weblock-dark-admin' ); ?>
								</label>
							</div>
							<p class="description"><?php esc_html_e( 'まだ切り替えをしていないユーザーに適用されるテーマです。切り替え済みのユーザーには、その人の選択が優先されます。', 'weblock-dark-admin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'ダークの配色', 'weblock-dark-admin' ); ?></th>
						<td>
							<div class="wb-ui-chips">
								<label class="wb-ui-chip">
									<input type="radio" name="wbda_settings[palette]" value="navy" <?php checked( $s['palette'], 'navy' ); ?>>
									<?php esc_html_e( '暗い青', 'weblock-dark-admin' ); ?>
								</label>
								<label class="wb-ui-chip">
									<input type="radio" name="wbda_settings[palette]" value="dim" <?php checked( $s['palette'], 'dim' ); ?>>
									<?php esc_html_e( '明るい青', 'weblock-dark-admin' ); ?>
								</label>
								<label class="wb-ui-chip">
									<input type="radio" name="wbda_settings[palette]" value="black" <?php checked( $s['palette'], 'black' ); ?>>
									<?php esc_html_e( '真っ黒', 'weblock-dark-admin' ); ?>
								</label>
							</div>
							<p class="description"><?php esc_html_e( 'ダークテーマの色味です。「明るい青」は昔のTwitterのダークテーマのような明るめの青系、「真っ黒」は背景が純黒になります。', 'weblock-dark-admin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'ブロックエディタ', 'weblock-dark-admin' ); ?></th>
						<td>
							<label class="wb-ui-toggle">
								<input type="checkbox" name="wbda_settings[editor_chrome]" value="1" <?php checked( $s['editor_chrome'] ); ?>>
								<span><?php esc_html_e( 'ブロックエディタのヘッダーとサイドバーにもダークテーマを適用する', 'weblock-dark-admin' ); ?></span>
							</label>
							<p class="description"><?php esc_html_e( '記事の編集キャンバス（本文エリア）は対象外です。', 'weblock-dark-admin' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-footer-actions">
				<?php submit_button(); ?>
			</div>
		</form>
	</div>
	<?php
}
