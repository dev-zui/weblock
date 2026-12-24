<?php
/**
 * Plugin Name:       WeBlock Cookie Consent
 * Description:       電気通信事業法の外部送信規律・GDPR/ePrivacy・CCPA/CPRA（GPC対応）に配慮したCookie同意バナー。同意前スクリプト遮断、カテゴリ別同意、同意ログ、Google Consent Mode対応。完全無料。
 * Version:           0.1.1
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * Plugin URI:        https://weblock.works/products/cookie-consent/
 * Update URI:        https://weblock.works
 * License:           GPL-2.0-or-later
 * Text Domain:       weblock-cookie-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'WEBLOCK_COOKIE_CONSENT_VERSION', '0.1.1' );
define( 'WEBLOCK_COOKIE_CONSENT_URL', plugin_dir_url( __FILE__ ) );
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_consent_update_checker_init( 'cookie-consent', __FILE__, WEBLOCK_COOKIE_CONSENT_VERSION, 'WeBlock Cookie Consent' );

function wbconsent_settings_get() {
	return wp_parse_args( (array) get_option( 'wbcookie_settings', array() ), array(
		'enabled'       => 1,
		'mode'          => 'optin', // optin (GDPR) / optout (CCPA)
		'position'      => 'bottom',
		'title'         => 'Cookieの利用について',
		'message'       => '当サイトでは、利便性の向上やアクセス解析、広告配信のためにCookieを使用します。カテゴリごとに同意を選択できます。詳しくはプライバシーポリシーをご覧ください。',
		'privacy_url'   => '/privacy/',
		'accept_label'  => 'すべて同意する',
		'reject_label'  => 'すべて拒否する',
		'settings_label'=> '設定する',
		'save_label'    => '選択を保存する',
		'do_not_sell_label' => '個人情報の販売・共有を拒否する',
		'expiry_days'   => 180,
		'gpc'           => 1,
		'consent_mode'  => 1,
		'log_enabled'   => 1,
		'accent'        => '#c80100',
		'show_revoke'   => 1,
	) );
}

function wbconsent_categories() {
	return array(
		'necessary'  => array( 'label' => '必須Cookie', 'desc' => 'サイトの基本機能に必要なCookieです。無効にできません。', 'locked' => true ),
		'functional' => array( 'label' => '機能Cookie', 'desc' => '言語設定や表示のカスタマイズなど、利便性のためのCookieです。', 'locked' => false ),
		'analytics'  => array( 'label' => '解析Cookie', 'desc' => 'アクセス解析（Google Analytics等）のためのCookieです。', 'locked' => false ),
		'marketing'  => array( 'label' => '広告Cookie', 'desc' => '広告配信・リターゲティングのためのCookieです。', 'locked' => false ),
	);
}

/* Consent log table */
function wbconsent_create_table() {
	global $wpdb;
	$table = $wpdb->prefix . 'wbcookie_log';
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		consent_id varchar(64) NOT NULL DEFAULT '',
		choices text,
		mode varchar(16) NOT NULL DEFAULT '',
		gpc tinyint(1) NOT NULL DEFAULT 0,
		ip_hash varchar(64) NOT NULL DEFAULT '',
		user_agent varchar(255) NOT NULL DEFAULT '',
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY created_at (created_at)
	) " . $wpdb->get_charset_collate() . ';' );
}
register_activation_hook( __FILE__, 'wbconsent_create_table' );
add_action( 'admin_init', function () {
	if ( get_option( 'wbcookie_db_version' ) !== WEBLOCK_COOKIE_CONSENT_VERSION ) {
		wbconsent_create_table();
		update_option( 'wbcookie_db_version', WEBLOCK_COOKIE_CONSENT_VERSION );
	}
} );

/* AJAX: record consent */
add_action( 'wp_ajax_wbcookie_consent', 'wbconsent_record' );
add_action( 'wp_ajax_nopriv_wbcookie_consent', 'wbconsent_record' );
function wbconsent_record() {
	check_ajax_referer( 'wbcookie', 'nonce' );
	$s = wbconsent_settings_get();
	if ( ! empty( $s['log_enabled'] ) ) {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'wbcookie_log', array( // phpcs:ignore
			'consent_id' => sanitize_text_field( wp_unslash( $_POST['consent_id'] ?? '' ) ), // phpcs:ignore
			'choices'    => sanitize_text_field( wp_unslash( $_POST['choices'] ?? '' ) ), // phpcs:ignore
			'mode'       => sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) ), // phpcs:ignore
			'gpc'        => empty( $_POST['gpc'] ) ? 0 : 1, // phpcs:ignore
			'ip_hash'    => hash( 'sha256', sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) . wp_salt() ), // phpcs:ignore
			'user_agent' => mb_substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 255 ), // phpcs:ignore
			'created_at' => current_time( 'mysql' ),
		) );
	}
	wp_send_json_success();
}

/* Front-end banner */
add_action( 'wp_footer', function () {
	$s = wbconsent_settings_get();
	if ( empty( $s['enabled'] ) || is_admin() ) {
		return;
	}
	$gpc = ! empty( $s['gpc'] ) && isset( $_SERVER['HTTP_SEC_GPC'] ) && '1' === $_SERVER['HTTP_SEC_GPC']; // phpcs:ignore
	$config = array(
		'mode'        => $s['mode'],
		'expiryDays'  => (int) $s['expiry_days'],
		'gpc'         => $gpc,
		'consentMode' => ! empty( $s['consent_mode'] ),
		'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
		'nonce'       => wp_create_nonce( 'wbcookie' ),
	);
	?>
	<div id="wbcookie-banner" class="wbcookie wbcookie--<?php echo esc_attr( $s['position'] ); ?>" hidden role="dialog" aria-label="<?php echo esc_attr( $s['title'] ); ?>" style="--wbcookie-accent:<?php echo esc_attr( $s['accent'] ); ?>">
		<div class="wbconsent__inner">
			<p class="wbconsent__title"><?php echo esc_html( $s['title'] ); ?></p>
			<p class="wbconsent__message"><?php echo esc_html( $s['message'] ); ?>
				<?php if ( $s['privacy_url'] ) : ?><a href="<?php echo esc_url( $s['privacy_url'] ); ?>">プライバシーポリシー</a><?php endif; ?>
			</p>
			<div class="wbconsent__cats" id="wbcookie-cats" hidden>
				<?php foreach ( wbconsent_categories() as $key => $cat ) : ?>
					<label class="wbconsent__cat">
						<span><strong><?php echo esc_html( $cat['label'] ); ?></strong><br><small><?php echo esc_html( $cat['desc'] ); ?></small></span>
						<input type="checkbox" data-wbcookie-cat="<?php echo esc_attr( $key ); ?>" <?php checked( $cat['locked'] ); ?> <?php disabled( $cat['locked'] ); ?>>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="wbconsent__actions">
				<button type="button" class="wbconsent__btn wbconsent__btn--primary" id="wbcookie-accept"><?php echo esc_html( $s['accept_label'] ); ?></button>
				<button type="button" class="wbconsent__btn" id="wbcookie-reject"><?php echo esc_html( 'optout' === $s['mode'] ? $s['do_not_sell_label'] : $s['reject_label'] ); ?></button>
				<button type="button" class="wbconsent__btn wbconsent__btn--ghost" id="wbcookie-settings"><?php echo esc_html( $s['settings_label'] ); ?></button>
				<button type="button" class="wbconsent__btn wbconsent__btn--primary" id="wbcookie-save" hidden><?php echo esc_html( $s['save_label'] ); ?></button>
			</div>
		</div>
	</div>
	<?php if ( ! empty( $s['show_revoke'] ) ) : ?>
		<button type="button" id="wbcookie-revoke" class="wbcookie-revoke" hidden>Cookie設定</button>
	<?php endif; ?>
	<style>
	.wbcookie{position:fixed;left:0;right:0;z-index:99999;background:#fff;color:#16181d;box-shadow:0 -8px 32px rgba(0,0,0,.18);font-size:14px;line-height:1.6}
	.wbcookie[hidden],.wbconsent__cats[hidden],.wbconsent__btn[hidden]{display:none !important}
	.wbcookie--bottom{bottom:0}.wbcookie--top{top:0;box-shadow:0 8px 32px rgba(0,0,0,.18)}
	.wbcookie--bottom-left{left:16px;right:auto;bottom:16px;max-width:420px;border-radius:16px}
	.wbcookie--bottom-right{right:16px;left:auto;bottom:16px;max-width:420px;border-radius:16px}
	.wbconsent__inner{max-width:1100px;margin:auto;padding:16px 20px}
	.wbconsent__title{font-weight:800;margin:0 0 4px;font-size:15px}
	.wbconsent__message{margin:0 0 12px;font-size:14px}
	.wbconsent__message a{color:var(--wbcookie-accent)}
	.wbconsent__cats{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 12px}
	.wbconsent__cat{display:flex;justify-content:space-between;gap:12px;align-items:center;border:1px solid #e3e7ee;border-radius:10px;padding:10px 14px;cursor:pointer;font-size:14px}
	.wbconsent__cat strong{font-size:14px}
	.wbconsent__cat span{display:block;color:#5b6472;font-size:12.5px;line-height:1.5}
	.wbconsent__cat input{width:20px;height:20px;flex:0 0 auto;accent-color:var(--wbcookie-accent)}
	.wbconsent__actions{display:flex;flex-wrap:wrap;gap:8px}
	.wbconsent__btn{font-size:16px;font-weight:700;border-radius:999px;padding:9px 20px;border:1px solid #16181d;background:#fff;color:#16181d;cursor:pointer;line-height:1.4}
	.wbconsent__btn--primary{background:var(--wbcookie-accent);border-color:var(--wbcookie-accent);color:#fff}
	.wbconsent__btn--ghost{border-color:#c9d1dc}
	.wbcookie-revoke{position:fixed;left:16px;bottom:16px;z-index:99998;font-size:13px;font-weight:700;border-radius:999px;padding:7px 14px;border:1px solid #c9d1dc;background:#fff;cursor:pointer;box-shadow:0 4px 16px rgba(0,0,0,.12)}
	@media (max-width:640px){.wbconsent__cats{grid-template-columns:1fr}.wbconsent__inner{padding:14px 16px}.wbconsent__btn{flex:1 1 auto;padding:9px 12px}}
	</style>
	<script>
	(function(){
		var cfg = <?php echo wp_json_encode( $config ); ?>;
		var KEY = 'wbcookie_consent';
		function read(){ try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch(e){ return null; } }
		function expired(c){ return !c || (Date.now() - c.ts) > cfg.expiryDays * 86400000; }
		function applyConsent(c){
			// Unblock scripts: <script type="text/plain" data-wbcookie="analytics" data-src="...">
			document.querySelectorAll('script[type="text/plain"][data-wbcookie]').forEach(function(el){
				var cat = el.getAttribute('data-wbcookie');
				if (c.choices[cat]) {
					var s = document.createElement('script');
					if (el.getAttribute('data-src')) { s.src = el.getAttribute('data-src'); }
					s.textContent = el.textContent;
					el.parentNode.replaceChild(s, el);
				}
			});
			if (cfg.consentMode) {
				window.dataLayer = window.dataLayer || [];
				function gtag(){ dataLayer.push(arguments); }
				gtag('consent', 'update', {
					ad_storage: c.choices.marketing ? 'granted' : 'denied',
					ad_user_data: c.choices.marketing ? 'granted' : 'denied',
					ad_personalization: c.choices.marketing ? 'granted' : 'denied',
					analytics_storage: c.choices.analytics ? 'granted' : 'denied',
					functionality_storage: c.choices.functional ? 'granted' : 'denied',
					personalization_storage: c.choices.functional ? 'granted' : 'denied',
					security_storage: 'granted'
				});
			}
			document.dispatchEvent(new CustomEvent('wbcookie:consent', { detail: c }));
		}
		function save(choices, mode){
			var c = { id: (read() && read().id) || (Date.now().toString(36) + Math.random().toString(36).slice(2,10)), choices: choices, ts: Date.now() };
			localStorage.setItem(KEY, JSON.stringify(c));
			document.cookie = KEY + '=' + encodeURIComponent(JSON.stringify(choices)) + ';path=/;max-age=' + (cfg.expiryDays*86400) + ';SameSite=Lax';
			applyConsent(c);
			hide();
			var body = new URLSearchParams({ action:'wbcookie_consent', nonce:cfg.nonce, consent_id:c.id, choices:JSON.stringify(choices), mode:mode, gpc: cfg.gpc ? 1 : 0 });
			fetch(cfg.ajaxUrl, { method:'POST', body: body, credentials:'same-origin' }).catch(function(){});
		}
		var banner = document.getElementById('wbcookie-banner');
		var revoke = document.getElementById('wbcookie-revoke');
		function show(){ var c = read(); if (c && c.choices) { document.querySelectorAll('[data-wbcookie-cat]').forEach(function(el){ el.checked = !!c.choices[el.getAttribute('data-wbcookie-cat')]; }); } banner.hidden = false; if (revoke) revoke.hidden = true; }
		function hide(){ banner.hidden = true; if (revoke) revoke.hidden = false; }
		var existing = read();
		if (cfg.gpc && cfg.mode === 'optout') {
			// Global Privacy Control: treat as opt-out of sale/sharing.
			if (!existing || expired(existing)) {
				save({ necessary:true, functional:true, analytics:true, marketing:false }, 'gpc');
			} else { applyConsent(existing); hide(); }
		} else if (existing && !expired(existing)) {
			applyConsent(existing); hide();
		} else if (cfg.mode === 'optout') {
			applyConsent({ choices:{ necessary:true, functional:true, analytics:true, marketing:true } });
			show();
		} else {
			show();
		}
		document.getElementById('wbcookie-accept').addEventListener('click', function(){
			save({ necessary:true, functional:true, analytics:true, marketing:true }, 'accept_all');
		});
		document.getElementById('wbcookie-reject').addEventListener('click', function(){
			save({ necessary:true, functional:false, analytics:false, marketing:false }, cfg.mode === 'optout' ? 'do_not_sell' : 'reject_all');
		});
		document.getElementById('wbcookie-settings').addEventListener('click', function(){
			document.getElementById('wbcookie-cats').hidden = false;
			document.getElementById('wbcookie-save').hidden = false;
			this.hidden = true;
		});
		document.getElementById('wbcookie-save').addEventListener('click', function(){
			var choices = { necessary:true };
			document.querySelectorAll('[data-wbcookie-cat]').forEach(function(el){
				choices[el.getAttribute('data-wbcookie-cat')] = el.checked;
			});
			save(choices, 'custom');
		});
		if (revoke) revoke.addEventListener('click', show);
		window.wbcookieOpen = show;
	})();
	</script>
	<?php
} );

/* Google Consent Mode default (denied until consent in opt-in mode) */
add_action( 'wp_head', function () {
	$s = wbconsent_settings_get();
	if ( empty( $s['enabled'] ) || empty( $s['consent_mode'] ) || 'optin' !== $s['mode'] ) {
		return;
	}
	?>
	<script>
	window.dataLayer = window.dataLayer || [];
	function gtag(){ dataLayer.push(arguments); }
	gtag('consent', 'default', {
		ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
		analytics_storage: 'denied', functionality_storage: 'denied',
		personalization_storage: 'denied', security_storage: 'granted', wait_for_update: 500
	});
	</script>
	<?php
}, 1 );

/* Shortcode: reopen settings */
add_shortcode( 'wbcookie_settings', function () {
	return '<button type="button" class="wbconsent__btn" onclick="window.wbcookieOpen && window.wbcookieOpen()">Cookie設定を変更する</button>';
} );

/* Admin */
add_action( 'admin_menu', function () {
	add_menu_page( 'WeBlock Cookie Consent', 'Cookie設定', 'manage_options', 'wbcookie', 'wbconsent_admin_page', 'dashicons-privacy', 59 );
	add_submenu_page( 'wbcookie', '設定', '設定', 'manage_options', 'wbcookie', 'wbconsent_admin_page' );
	add_submenu_page( 'wbcookie', '同意ログ', '同意ログ', 'manage_options', 'wbcookie-log', 'wbconsent_log_page_view' );
} );
add_action( 'admin_init', function () {
	register_setting( 'wbcookie', 'wbcookie_settings', function ( $in ) {
		$old = wbconsent_settings_get();
		return array(
			'enabled'       => empty( $in['enabled'] ) ? 0 : 1,
			'mode'          => in_array( $in['mode'] ?? '', array( 'optin', 'optout' ), true ) ? $in['mode'] : 'optin',
			'position'      => in_array( $in['position'] ?? '', array( 'bottom', 'top', 'bottom-left', 'bottom-right' ), true ) ? $in['position'] : 'bottom',
			'title'         => sanitize_text_field( $in['title'] ?? $old['title'] ),
			'message'       => sanitize_textarea_field( $in['message'] ?? $old['message'] ),
			'privacy_url'   => sanitize_text_field( $in['privacy_url'] ?? '' ),
			'accept_label'  => sanitize_text_field( $in['accept_label'] ?? $old['accept_label'] ),
			'reject_label'  => sanitize_text_field( $in['reject_label'] ?? $old['reject_label'] ),
			'settings_label'=> sanitize_text_field( $in['settings_label'] ?? $old['settings_label'] ),
			'save_label'    => sanitize_text_field( $in['save_label'] ?? $old['save_label'] ),
			'do_not_sell_label' => sanitize_text_field( $in['do_not_sell_label'] ?? $old['do_not_sell_label'] ),
			'expiry_days'   => max( 1, (int) ( $in['expiry_days'] ?? 180 ) ),
			'gpc'           => empty( $in['gpc'] ) ? 0 : 1,
			'consent_mode'  => empty( $in['consent_mode'] ) ? 0 : 1,
			'log_enabled'   => empty( $in['log_enabled'] ) ? 0 : 1,
			'accent'        => sanitize_hex_color( $in['accent'] ?? '' ) ?: $old['accent'],
			'show_revoke'   => empty( $in['show_revoke'] ) ? 0 : 1,
		);
	} );
} );

/**
 * Admin assets (shared WeBlock admin UI + plugin tweaks).
 *
 * @param string $hook Current admin page hook.
 */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'wbcookie' ) ) {
		return;
	}
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_COOKIE_CONSENT_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_COOKIE_CONSENT_VERSION
	);
	wp_enqueue_style(
		'weblock-cookie-consent-admin',
		WEBLOCK_COOKIE_CONSENT_URL . 'assets/admin.css',
		array( 'weblock-admin-ui' ),
		WEBLOCK_COOKIE_CONSENT_VERSION
	);
} );

/**
 * Shared admin header: brand bar with navigation + page title.
 *
 * @param string $active      Active nav key: settings|log.
 * @param string $title       Page title.
 * @param string $description Optional description under the title.
 */
function wbconsent_admin_header( $active, $title, $description = '' ) {
	$nav = array(
		'settings' => array( '設定', 'wbcookie' ),
		'log'      => array( '同意ログ', 'wbcookie-log' ),
	);
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_COOKIE_CONSENT_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_COOKIE_CONSENT_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Cookie Consent</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_COOKIE_CONSENT_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="WeBlock Cookie Consent">
				<?php foreach ( $nav as $key => $item ) : ?>
					<a class="wb-ui-nav__link<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $item[1] ) ); ?>"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a>
				<?php endforeach; ?>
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

function wbconsent_admin_page() {
	$s = wbconsent_settings_get();
	?>
	<div class="wrap wbcookie-admin wb-ui">
		<?php
		wbconsent_admin_header(
			'settings',
			'設定',
			'日本の電気通信事業法（外部送信規律）、EU GDPR/ePrivacy、アメリカ CCPA/CPRA（GPC対応）に配慮した同意バナーの設定です。'
		);
		settings_errors();
		?>
		<div class="wb-ui-card">
			<p style="margin:0">解析・広告スクリプトは <code>&lt;script type="text/plain" data-wbcookie="analytics" data-src="..."&gt;&lt;/script&gt;</code> の形式で書くと、同意するまで実行されません（ゼロクッキーロード）。同意設定の再表示ボタンはショートコード <code>[wbcookie_settings]</code> でも設置できます。</p>
		</div>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbcookie' ); ?>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">基本設定</h2>
				</div>
				<table class="form-table">
					<tr><th>有効化</th><td><label class="wb-ui-toggle"><input type="checkbox" name="wbcookie_settings[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <span>同意バナーを表示する</span></label></td></tr>
					<tr><th>同意モード</th><td>
						<select name="wbcookie_settings[mode]">
							<option value="optin" <?php selected( $s['mode'], 'optin' ); ?>>オプトイン（GDPR/ePrivacy・日本向け：同意するまで遮断）</option>
							<option value="optout" <?php selected( $s['mode'], 'optout' ); ?>>オプトアウト（CCPA/CPRA向け：拒否ボタン表示）</option>
						</select>
					</td></tr>
					<tr><th>表示位置</th><td>
						<select name="wbcookie_settings[position]">
							<option value="bottom" <?php selected( $s['position'], 'bottom' ); ?>>下部バー</option>
							<option value="top" <?php selected( $s['position'], 'top' ); ?>>上部バー</option>
							<option value="bottom-left" <?php selected( $s['position'], 'bottom-left' ); ?>>左下ボックス</option>
							<option value="bottom-right" <?php selected( $s['position'], 'bottom-right' ); ?>>右下ボックス</option>
						</select>
					</td></tr>
				</table>
			</div>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">表示文言</h2>
				</div>
				<table class="form-table">
					<tr><th>タイトル</th><td><input type="text" class="regular-text" name="wbcookie_settings[title]" value="<?php echo esc_attr( $s['title'] ); ?>"></td></tr>
					<tr><th>説明文</th><td><textarea class="large-text" rows="3" name="wbcookie_settings[message]"><?php echo esc_textarea( $s['message'] ); ?></textarea></td></tr>
					<tr><th>プライバシーポリシーURL</th><td><input type="text" class="regular-text" name="wbcookie_settings[privacy_url]" value="<?php echo esc_attr( $s['privacy_url'] ); ?>"></td></tr>
					<tr><th>ボタン文言</th><td>
						<div class="wbcookie-label-rows">
							<label class="wbcookie-label-row"><span>同意</span><input type="text" name="wbcookie_settings[accept_label]" value="<?php echo esc_attr( $s['accept_label'] ); ?>"></label>
							<label class="wbcookie-label-row"><span>拒否</span><input type="text" name="wbcookie_settings[reject_label]" value="<?php echo esc_attr( $s['reject_label'] ); ?>"></label>
							<label class="wbcookie-label-row"><span>設定</span><input type="text" name="wbcookie_settings[settings_label]" value="<?php echo esc_attr( $s['settings_label'] ); ?>"></label>
							<label class="wbcookie-label-row"><span>保存</span><input type="text" name="wbcookie_settings[save_label]" value="<?php echo esc_attr( $s['save_label'] ); ?>"></label>
							<label class="wbcookie-label-row"><span>販売拒否（CCPA）</span><input type="text" class="regular-text" name="wbcookie_settings[do_not_sell_label]" value="<?php echo esc_attr( $s['do_not_sell_label'] ); ?>"></label>
						</div>
					</td></tr>
				</table>
			</div>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">法規制対応・その他</h2>
				</div>
				<table class="form-table">
					<tr><th>同意の有効日数</th><td><input type="number" name="wbcookie_settings[expiry_days]" value="<?php echo esc_attr( $s['expiry_days'] ); ?>" min="1"> 日</td></tr>
					<tr><th>法規制対応</th><td>
						<div class="wbcookie-toggles">
							<label class="wb-ui-toggle"><input type="checkbox" name="wbcookie_settings[gpc]" value="1" <?php checked( $s['gpc'] ); ?>> <span>GPC（Global Privacy Control）信号を尊重する（オプトアウトモード）</span></label>
							<label class="wb-ui-toggle"><input type="checkbox" name="wbcookie_settings[consent_mode]" value="1" <?php checked( $s['consent_mode'] ); ?>> <span>Google Consent Mode v2 と連携する</span></label>
							<label class="wb-ui-toggle"><input type="checkbox" name="wbcookie_settings[log_enabled]" value="1" <?php checked( $s['log_enabled'] ); ?>> <span>同意ログを記録する</span></label>
							<label class="wb-ui-toggle"><input type="checkbox" name="wbcookie_settings[show_revoke]" value="1" <?php checked( $s['show_revoke'] ); ?>> <span>「Cookie設定」ボタンを常時表示する（同意の撤回）</span></label>
						</div>
					</td></tr>
					<tr><th>アクセントカラー</th><td><input type="color" name="wbcookie_settings[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"></td></tr>
				</table>
			</div>
			<div class="wb-ui-footer-actions"><?php submit_button(); ?></div>
		</form>
	</div>
	<?php
}

function wbconsent_log_page_view() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}wbcookie_log ORDER BY id DESC LIMIT 100" ); // phpcs:ignore
	?>
	<div class="wrap wbcookie-admin wb-ui">
		<?php
		wbconsent_admin_header(
			'log',
			'同意ログ',
			'記録された同意の最新100件を表示しています。'
		);
		?>
		<div class="wb-ui-card">
			<table class="widefat striped wbcookie-log-table">
				<thead><tr><th>日時</th><th>同意ID</th><th>選択</th><th>モード</th><th>GPC</th></tr></thead>
				<tbody>
				<?php foreach ( (array) $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row->created_at ); ?></td>
						<td><?php echo esc_html( $row->consent_id ); ?></td>
						<td><?php echo esc_html( $row->choices ); ?></td>
						<td><?php echo esc_html( $row->mode ); ?></td>
						<td><?php echo $row->gpc ? '<span class="wb-ui-badge wb-ui-badge--accent">あり</span>' : ''; ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $rows ) : ?><tr><td colspan="5" class="wb-ui-empty">ログはまだありません。</td></tr><?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}

/**
 * Successor migration: this plugin replaces the old
 * "weblock-cookie-setting" folder plugin. Settings and consent logs
 * are inherited as-is because the option names (wbcookie_settings,
 * wbcookie_db_version) and the log table name ({prefix}wbcookie_log)
 * are unchanged. On activation, create the log table (no-op if it
 * already exists) and deactivate the old plugin if it is active.
 */
function wbconsent_activate() {
	wbconsent_create_table();
	if ( is_plugin_active( 'weblock-cookie-setting/weblock-cookie-setting.php' ) ) {
		deactivate_plugins( 'weblock-cookie-setting/weblock-cookie-setting.php' );
	}
	update_option( 'wbcookie_successor_version', WEBLOCK_COOKIE_CONSENT_VERSION );
}
register_activation_hook( __FILE__, 'wbconsent_activate' );

/**
 * Unified admin menu: keep only the top-level sidebar entry visible.
 * The submenus are hidden with CSS (NOT remove_submenu_page, which can
 * unregister pages and make them inaccessible); page navigation
 * happens through the header tabs.
 */
function wbconsent_admin_menu_css() {
	echo '<style>#toplevel_page_wbcookie .wp-submenu { display: none !important; }</style>';
}
add_action( 'admin_head', 'wbconsent_admin_menu_css' );
