<?php
/**
 * Plugin Name:       WeBlock Cookie Setting
 * Description:       電気通信事業法の外部送信規律・GDPR/ePrivacy・CCPA/CPRA（GPC対応）に配慮したCookie同意バナー。同意前スクリプト遮断、カテゴリ別同意、同意ログ、Google Consent Mode対応。完全無料。
 * Version:           1.0.1
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * Plugin URI:        https://weblock.works/products/cookie-setting/
 * Update URI:        https://weblock.works
 * License:           GPL-2.0-or-later
 * Text Domain:       weblock-cookie-setting
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'WEBLOCK_COOKIE_VERSION', '1.0.1' );
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_cookie_update_checker_init( 'cookie-setting', __FILE__, WEBLOCK_COOKIE_VERSION, 'WeBlock Cookie Setting' );

function wbcookie_settings() {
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

function wbcookie_categories() {
	return array(
		'necessary'  => array( 'label' => '必須Cookie', 'desc' => 'サイトの基本機能に必要なCookieです。無効にできません。', 'locked' => true ),
		'functional' => array( 'label' => '機能Cookie', 'desc' => '言語設定や表示のカスタマイズなど、利便性のためのCookieです。', 'locked' => false ),
		'analytics'  => array( 'label' => '解析Cookie', 'desc' => 'アクセス解析（Google Analytics等）のためのCookieです。', 'locked' => false ),
		'marketing'  => array( 'label' => '広告Cookie', 'desc' => '広告配信・リターゲティングのためのCookieです。', 'locked' => false ),
	);
}

/* Consent log table */
function wbcookie_create_table() {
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
register_activation_hook( __FILE__, 'wbcookie_create_table' );
add_action( 'admin_init', function () {
	if ( get_option( 'wbcookie_db_version' ) !== WEBLOCK_COOKIE_VERSION ) {
		wbcookie_create_table();
		update_option( 'wbcookie_db_version', WEBLOCK_COOKIE_VERSION );
	}
} );

/* AJAX: record consent */
add_action( 'wp_ajax_wbcookie_consent', 'wbcookie_record' );
add_action( 'wp_ajax_nopriv_wbcookie_consent', 'wbcookie_record' );
function wbcookie_record() {
	check_ajax_referer( 'wbcookie', 'nonce' );
	$s = wbcookie_settings();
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
	$s = wbcookie_settings();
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
		<div class="wbcookie__inner">
			<p class="wbcookie__title"><?php echo esc_html( $s['title'] ); ?></p>
			<p class="wbcookie__message"><?php echo esc_html( $s['message'] ); ?>
				<?php if ( $s['privacy_url'] ) : ?><a href="<?php echo esc_url( $s['privacy_url'] ); ?>">プライバシーポリシー</a><?php endif; ?>
			</p>
			<div class="wbcookie__cats" id="wbcookie-cats" hidden>
				<?php foreach ( wbcookie_categories() as $key => $cat ) : ?>
					<label class="wbcookie__cat">
						<span><strong><?php echo esc_html( $cat['label'] ); ?></strong><br><small><?php echo esc_html( $cat['desc'] ); ?></small></span>
						<input type="checkbox" data-wbcookie-cat="<?php echo esc_attr( $key ); ?>" <?php checked( $cat['locked'] ); ?> <?php disabled( $cat['locked'] ); ?>>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="wbcookie__actions">
				<button type="button" class="wbcookie__btn wbcookie__btn--primary" id="wbcookie-accept"><?php echo esc_html( $s['accept_label'] ); ?></button>
				<button type="button" class="wbcookie__btn" id="wbcookie-reject"><?php echo esc_html( 'optout' === $s['mode'] ? $s['do_not_sell_label'] : $s['reject_label'] ); ?></button>
				<button type="button" class="wbcookie__btn wbcookie__btn--ghost" id="wbcookie-settings"><?php echo esc_html( $s['settings_label'] ); ?></button>
				<button type="button" class="wbcookie__btn wbcookie__btn--primary" id="wbcookie-save" hidden><?php echo esc_html( $s['save_label'] ); ?></button>
			</div>
		</div>
	</div>
	<?php if ( ! empty( $s['show_revoke'] ) ) : ?>
		<button type="button" id="wbcookie-revoke" class="wbcookie-revoke" hidden>Cookie設定</button>
	<?php endif; ?>
	<style>
	.wbcookie{position:fixed;left:0;right:0;z-index:99999;background:#fff;color:#16181d;box-shadow:0 -8px 32px rgba(0,0,0,.18);font-size:15px;line-height:1.7}
	.wbcookie--bottom{bottom:0}.wbcookie--top{top:0;box-shadow:0 8px 32px rgba(0,0,0,.18)}
	.wbcookie--bottom-left{left:16px;right:auto;bottom:16px;max-width:420px;border-radius:16px}
	.wbcookie--bottom-right{right:16px;left:auto;bottom:16px;max-width:420px;border-radius:16px}
	.wbcookie__inner{max-width:1100px;margin:auto;padding:20px 24px}
	.wbcookie__title{font-weight:800;margin:0 0 6px;font-size:17px}
	.wbcookie__message{margin:0 0 14px}
	.wbcookie__cats{display:grid;gap:8px;margin:0 0 14px}
	.wbcookie__cat{display:flex;justify-content:space-between;gap:16px;align-items:center;border:1px solid #e3e7ee;border-radius:12px;padding:12px 16px;cursor:pointer}
	.wbcookie__cat input{width:22px;height:22px;accent-color:var(--wbcookie-accent)}
	.wbcookie__actions{display:flex;flex-wrap:wrap;gap:10px}
	.wbcookie__btn{font-size:16px;font-weight:700;border-radius:999px;padding:10px 22px;border:1px solid #16181d;background:#fff;color:#16181d;cursor:pointer}
	.wbcookie__btn--primary{background:var(--wbcookie-accent);border-color:var(--wbcookie-accent);color:#fff}
	.wbcookie__btn--ghost{border-color:#c9d1dc}
	.wbcookie-revoke{position:fixed;left:16px;bottom:16px;z-index:99998;font-size:14px;font-weight:700;border-radius:999px;padding:8px 16px;border:1px solid #c9d1dc;background:#fff;cursor:pointer;box-shadow:0 4px 16px rgba(0,0,0,.12)}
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
	$s = wbcookie_settings();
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
	return '<button type="button" class="wbcookie__btn" onclick="window.wbcookieOpen && window.wbcookieOpen()">Cookie設定を変更する</button>';
} );

/* Admin */
add_action( 'admin_menu', function () {
	add_menu_page( 'WeBlock Cookie Setting', 'Cookie設定', 'manage_options', 'wbcookie', 'wbcookie_admin_page', 'dashicons-privacy', 59 );
	add_submenu_page( 'wbcookie', '設定', '設定', 'manage_options', 'wbcookie', 'wbcookie_admin_page' );
	add_submenu_page( 'wbcookie', '同意ログ', '同意ログ', 'manage_options', 'wbcookie-log', 'wbcookie_log_page' );
} );
add_action( 'admin_init', function () {
	register_setting( 'wbcookie', 'wbcookie_settings', function ( $in ) {
		$old = wbcookie_settings();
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

function wbcookie_admin_page() {
	$s = wbcookie_settings();
	?>
	<div class="wrap">
		<h1>WeBlock Cookie Setting</h1>
		<p>日本の電気通信事業法（外部送信規律）、EU GDPR/ePrivacy、アメリカ CCPA/CPRA（GPC対応）に配慮した同意バナーです。解析・広告スクリプトは <code>&lt;script type="text/plain" data-wbcookie="analytics" data-src="..."&gt;&lt;/script&gt;</code> の形式で書くと、同意するまで実行されません（ゼロクッキーロード）。</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbcookie' ); ?>
			<table class="form-table">
				<tr><th>有効化</th><td><label><input type="checkbox" name="wbcookie_settings[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> 同意バナーを表示する</label></td></tr>
				<tr><th>同意モード</th><td>
					<select name="wbcookie_settings[mode]" style="font-size:16px">
						<option value="optin" <?php selected( $s['mode'], 'optin' ); ?>>オプトイン（GDPR/ePrivacy・日本向け：同意するまで遮断）</option>
						<option value="optout" <?php selected( $s['mode'], 'optout' ); ?>>オプトアウト（CCPA/CPRA向け：拒否ボタン表示）</option>
					</select>
				</td></tr>
				<tr><th>表示位置</th><td>
					<select name="wbcookie_settings[position]" style="font-size:16px">
						<option value="bottom" <?php selected( $s['position'], 'bottom' ); ?>>下部バー</option>
						<option value="top" <?php selected( $s['position'], 'top' ); ?>>上部バー</option>
						<option value="bottom-left" <?php selected( $s['position'], 'bottom-left' ); ?>>左下ボックス</option>
						<option value="bottom-right" <?php selected( $s['position'], 'bottom-right' ); ?>>右下ボックス</option>
					</select>
				</td></tr>
				<tr><th>タイトル</th><td><input type="text" class="regular-text" style="font-size:16px" name="wbcookie_settings[title]" value="<?php echo esc_attr( $s['title'] ); ?>"></td></tr>
				<tr><th>説明文</th><td><textarea class="large-text" rows="3" style="font-size:16px" name="wbcookie_settings[message]"><?php echo esc_textarea( $s['message'] ); ?></textarea></td></tr>
				<tr><th>プライバシーポリシーURL</th><td><input type="text" class="regular-text" style="font-size:16px" name="wbcookie_settings[privacy_url]" value="<?php echo esc_attr( $s['privacy_url'] ); ?>"></td></tr>
				<tr><th>ボタン文言</th><td>
					同意 <input type="text" style="font-size:16px" name="wbcookie_settings[accept_label]" value="<?php echo esc_attr( $s['accept_label'] ); ?>"><br>
					拒否 <input type="text" style="font-size:16px" name="wbcookie_settings[reject_label]" value="<?php echo esc_attr( $s['reject_label'] ); ?>"><br>
					設定 <input type="text" style="font-size:16px" name="wbcookie_settings[settings_label]" value="<?php echo esc_attr( $s['settings_label'] ); ?>"><br>
					保存 <input type="text" style="font-size:16px" name="wbcookie_settings[save_label]" value="<?php echo esc_attr( $s['save_label'] ); ?>"><br>
					販売拒否（CCPA） <input type="text" class="regular-text" style="font-size:16px" name="wbcookie_settings[do_not_sell_label]" value="<?php echo esc_attr( $s['do_not_sell_label'] ); ?>">
				</td></tr>
				<tr><th>同意の有効日数</th><td><input type="number" style="font-size:16px" name="wbcookie_settings[expiry_days]" value="<?php echo esc_attr( $s['expiry_days'] ); ?>" min="1"> 日</td></tr>
				<tr><th>法規制対応</th><td>
					<label><input type="checkbox" name="wbcookie_settings[gpc]" value="1" <?php checked( $s['gpc'] ); ?>> GPC（Global Privacy Control）信号を尊重する（オプトアウトモード）</label><br>
					<label><input type="checkbox" name="wbcookie_settings[consent_mode]" value="1" <?php checked( $s['consent_mode'] ); ?>> Google Consent Mode v2 と連携する</label><br>
					<label><input type="checkbox" name="wbcookie_settings[log_enabled]" value="1" <?php checked( $s['log_enabled'] ); ?>> 同意ログを記録する</label><br>
					<label><input type="checkbox" name="wbcookie_settings[show_revoke]" value="1" <?php checked( $s['show_revoke'] ); ?>> 「Cookie設定」ボタンを常時表示する（同意の撤回）</label>
				</td></tr>
				<tr><th>アクセントカラー</th><td><input type="color" name="wbcookie_settings[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<p>同意設定の再表示ボタンはショートコード <code>[wbcookie_settings]</code> でも設置できます。</p>
	</div>
	<?php
}

function wbcookie_log_page() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}wbcookie_log ORDER BY id DESC LIMIT 100" ); // phpcs:ignore
	?>
	<div class="wrap">
		<h1>同意ログ</h1>
		<table class="widefat striped">
			<thead><tr><th>日時</th><th>同意ID</th><th>選択</th><th>モード</th><th>GPC</th></tr></thead>
			<tbody>
			<?php foreach ( (array) $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row->created_at ); ?></td>
					<td><?php echo esc_html( $row->consent_id ); ?></td>
					<td><?php echo esc_html( $row->choices ); ?></td>
					<td><?php echo esc_html( $row->mode ); ?></td>
					<td><?php echo $row->gpc ? 'あり' : ''; ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $rows ) : ?><tr><td colspan="5">ログはまだありません。</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
