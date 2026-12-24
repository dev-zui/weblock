<?php
/**
 * Plugin Name:       WeBlock Mail SMTP
 * Description:       WordPressのメールをSMTP・SendGrid・Brevo・Mailgun・Postmark・Resendで確実に配信。送信者設定、テストメール、メールログ・再送、失敗通知まで完全無料。
 * Version:           0.0.5
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * Plugin URI:        https://weblock.works/products/smtp-mail/
 * Update URI:        https://weblock.works
 * License:           GPL-2.0-or-later
 * Text Domain:       weblock-smtp-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_SMTP_VERSION', '0.0.5' );
define( 'WEBLOCK_SMTP_URL', plugin_dir_url( __FILE__ ) );

require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_smtp_update_checker_init( 'smtp-mail', __FILE__, WEBLOCK_SMTP_VERSION, 'WeBlock Mail SMTP' );

function wbsmtp_settings() {
	$defaults = array(
		'mailer'        => 'smtp',
		'from_email'    => '',
		'from_name'     => '',
		'force_from'    => 1,
		'host'          => '',
		'port'          => 587,
		'encryption'    => 'tls',
		'auth'          => 1,
		'username'      => '',
		'password'      => '',
		'api_key'       => '',
		'domain'        => '',
		'log_enabled'   => 1,
		'log_body'      => 1,
		'log_days'      => 30,
		'notify_fail'   => '',
	);
	return wp_parse_args( (array) get_option( 'weblock_smtp_settings', array() ), $defaults );
}

function wbsmtp_mailers() {
	return array(
		'smtp'     => 'その他のSMTP（汎用）',
		'gmail'    => 'Gmail / Google Workspace（SMTP）',
		'outlook'  => 'Outlook / Microsoft 365（SMTP）',
		'sendgrid' => 'SendGrid（API）',
		'brevo'    => 'Brevo（API）',
		'mailgun'  => 'Mailgun（API）',
		'postmark' => 'Postmark（API）',
		'resend'   => 'Resend（API）',
		'php'      => 'PHPメール（デフォルト）',
	);
}

function wbsmtp_presets() {
	return array(
		'gmail'   => array( 'host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls' ),
		'outlook' => array( 'host' => 'smtp.office365.com', 'port' => 587, 'encryption' => 'tls' ),
	);
}

/* ---------- Log table ---------- */
function wbsmtp_create_table() {
	global $wpdb;
	$table   = $wpdb->prefix . 'wbsmtp_log';
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		to_email varchar(255) NOT NULL DEFAULT '',
		subject varchar(255) NOT NULL DEFAULT '',
		body longtext,
		headers text,
		mailer varchar(32) NOT NULL DEFAULT '',
		status varchar(16) NOT NULL DEFAULT 'sent',
		error text,
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY status (status),
		KEY created_at (created_at)
	) {$charset};";
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}
register_activation_hook( __FILE__, 'wbsmtp_create_table' );
add_action( 'admin_init', function () {
	if ( get_option( 'wbsmtp_db_version' ) !== WEBLOCK_SMTP_VERSION ) {
		wbsmtp_create_table();
		update_option( 'wbsmtp_db_version', WEBLOCK_SMTP_VERSION );
	}
} );

function wbsmtp_log( $to, $subject, $body, $headers, $status, $error = '' ) {
	$s = wbsmtp_settings();
	if ( empty( $s['log_enabled'] ) ) {
		return;
	}
	global $wpdb;
	$wpdb->insert( $wpdb->prefix . 'wbsmtp_log', array( // phpcs:ignore
		'to_email'   => is_array( $to ) ? implode( ', ', $to ) : (string) $to,
		'subject'    => (string) $subject,
		'body'       => empty( $s['log_body'] ) ? '' : (string) $body,
		'headers'    => is_array( $headers ) ? implode( "\n", $headers ) : (string) $headers,
		'mailer'     => $s['mailer'],
		'status'     => $status,
		'error'      => (string) $error,
		'created_at' => current_time( 'mysql' ),
	) );
}

/* ---------- From ---------- */
add_filter( 'wp_mail_from', function ( $email ) {
	$s = wbsmtp_settings();
	if ( $s['from_email'] && ( ! empty( $s['force_from'] ) || ! $email || false !== strpos( $email, 'wordpress@' ) ) ) {
		return $s['from_email'];
	}
	return $email;
} );
add_filter( 'wp_mail_from_name', function ( $name ) {
	$s = wbsmtp_settings();
	if ( $s['from_name'] && ( ! empty( $s['force_from'] ) || 'WordPress' === $name ) ) {
		return $s['from_name'];
	}
	return $name;
} );

/* ---------- SMTP via PHPMailer ---------- */
add_action( 'phpmailer_init', function ( $phpmailer ) {
	$s = wbsmtp_settings();
	if ( ! in_array( $s['mailer'], array( 'smtp', 'gmail', 'outlook' ), true ) ) {
		return;
	}
	$preset = wbsmtp_presets()[ $s['mailer'] ] ?? array();
	$host   = $s['host'] ? $s['host'] : ( $preset['host'] ?? '' );
	if ( ! $host ) {
		return;
	}
	$phpmailer->isSMTP(); // phpcs:ignore
	$phpmailer->Host       = $host; // phpcs:ignore
	$phpmailer->Port       = (int) ( $s['port'] ? $s['port'] : ( $preset['port'] ?? 587 ) ); // phpcs:ignore
	$phpmailer->SMTPSecure = 'none' === $s['encryption'] ? '' : $s['encryption']; // phpcs:ignore
	$phpmailer->SMTPAuth   = ! empty( $s['auth'] ); // phpcs:ignore
	if ( $phpmailer->SMTPAuth ) { // phpcs:ignore
		$phpmailer->Username = $s['username']; // phpcs:ignore
		$phpmailer->Password = $s['password']; // phpcs:ignore
	}
} );

/* ---------- API mailers via pre_wp_mail ---------- */
add_filter( 'pre_wp_mail', function ( $pre, $atts ) {
	$s = wbsmtp_settings();
	if ( ! in_array( $s['mailer'], array( 'sendgrid', 'brevo', 'mailgun', 'postmark', 'resend' ), true ) || ! $s['api_key'] ) {
		return $pre;
	}
	$to      = is_array( $atts['to'] ) ? $atts['to'] : array( $atts['to'] );
	$subject = $atts['subject'];
	$body    = $atts['message'];
	$headers = $atts['headers'] ?? array();
	$is_html = false;
	foreach ( (array) $headers as $h ) {
		if ( false !== stripos( (string) $h, 'text/html' ) ) {
			$is_html = true;
		}
	}
	$from_email = $s['from_email'] ? $s['from_email'] : get_option( 'admin_email' );
	$from_name  = $s['from_name'] ? $s['from_name'] : get_bloginfo( 'name' );
	$result     = wbsmtp_api_send( $s, $to, $subject, $body, $is_html, $from_email, $from_name );
	if ( true === $result ) {
		wbsmtp_log( $to, $subject, $body, $headers, 'sent' );
		return true;
	}
	wbsmtp_log( $to, $subject, $body, $headers, 'failed', (string) $result );
	wbsmtp_notify_fail( $to, $subject, (string) $result );
	return false;
}, 10, 2 );

function wbsmtp_api_send( $s, $to, $subject, $body, $is_html, $from_email, $from_name ) {
	$key = $s['api_key'];
	switch ( $s['mailer'] ) {
		case 'sendgrid':
			$personalizations = array( array( 'to' => array_map( function ( $e ) { return array( 'email' => $e ); }, $to ) ) );
			$payload = array(
				'personalizations' => $personalizations,
				'from'             => array( 'email' => $from_email, 'name' => $from_name ),
				'subject'          => $subject,
				'content'          => array( array( 'type' => $is_html ? 'text/html' : 'text/plain', 'value' => $body ) ),
			);
			$res = wp_remote_post( 'https://api.sendgrid.com/v3/mail/send', array(
				'headers' => array( 'Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $payload ),
				'timeout' => 20,
			) );
			break;
		case 'brevo':
			$payload = array(
				'sender'  => array( 'email' => $from_email, 'name' => $from_name ),
				'to'      => array_map( function ( $e ) { return array( 'email' => $e ); }, $to ),
				'subject' => $subject,
			);
			$payload[ $is_html ? 'htmlContent' : 'textContent' ] = $body;
			$res = wp_remote_post( 'https://api.brevo.com/v3/smtp/email', array(
				'headers' => array( 'api-key' => $key, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $payload ),
				'timeout' => 20,
			) );
			break;
		case 'mailgun':
			if ( ! $s['domain'] ) {
				return 'Mailgunのドメインが未設定です';
			}
			$payload = array(
				'from'    => $from_name . ' <' . $from_email . '>',
				'to'      => implode( ',', $to ),
				'subject' => $subject,
			);
			$payload[ $is_html ? 'html' : 'text' ] = $body;
			$res = wp_remote_post( 'https://api.mailgun.net/v3/' . rawurlencode( $s['domain'] ) . '/messages', array(
				'headers' => array( 'Authorization' => 'Basic ' . base64_encode( 'api:' . $key ) ), // phpcs:ignore
				'body'    => $payload,
				'timeout' => 20,
			) );
			break;
		case 'postmark':
			$payload = array(
				'From'    => $from_name . ' <' . $from_email . '>',
				'To'      => implode( ',', $to ),
				'Subject' => $subject,
			);
			$payload[ $is_html ? 'HtmlBody' : 'TextBody' ] = $body;
			$res = wp_remote_post( 'https://api.postmarkapp.com/email', array(
				'headers' => array( 'X-Postmark-Server-Token' => $key, 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
				'body'    => wp_json_encode( $payload ),
				'timeout' => 20,
			) );
			break;
		case 'resend':
			$payload = array(
				'from'    => $from_name . ' <' . $from_email . '>',
				'to'      => $to,
				'subject' => $subject,
			);
			$payload[ $is_html ? 'html' : 'text' ] = $body;
			$res = wp_remote_post( 'https://api.resend.com/emails', array(
				'headers' => array( 'Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $payload ),
				'timeout' => 20,
			) );
			break;
		default:
			return '未対応のメーラーです';
	}
	if ( is_wp_error( $res ) ) {
		return $res->get_error_message();
	}
	$code = wp_remote_retrieve_response_code( $res );
	if ( $code >= 200 && $code < 300 ) {
		return true;
	}
	return 'HTTP ' . $code . ': ' . wp_remote_retrieve_body( $res );
}

/* ---------- Log SMTP/PHP mails + failures ---------- */
add_action( 'wp_mail_succeeded', function ( $data ) {
	$s = wbsmtp_settings();
	if ( in_array( $s['mailer'], array( 'sendgrid', 'brevo', 'mailgun', 'postmark', 'resend' ), true ) ) {
		return; // already logged
	}
	wbsmtp_log( $data['to'] ?? '', $data['subject'] ?? '', $data['message'] ?? '', $data['headers'] ?? array(), 'sent' );
} );
add_action( 'wp_mail_failed', function ( $error ) {
	$data = $error->get_error_data();
	wbsmtp_log( $data['to'] ?? '', $data['subject'] ?? '', $data['message'] ?? '', $data['headers'] ?? array(), 'failed', $error->get_error_message() );
	wbsmtp_notify_fail( $data['to'] ?? '', $data['subject'] ?? '', $error->get_error_message() );
} );

function wbsmtp_notify_fail( $to, $subject, $error ) {
	$s = wbsmtp_settings();
	if ( ! $s['notify_fail'] || ! is_email( $s['notify_fail'] ) ) {
		return;
	}
	// Send directly via PHP mail to avoid recursion through wp_mail filters.
	@wp_mail( $s['notify_fail'], '[WeBlock Mail SMTP] メール送信に失敗しました', "宛先: " . ( is_array( $to ) ? implode( ', ', $to ) : $to ) . "\n件名: {$subject}\nエラー: {$error}\nサイト: " . home_url() ); // phpcs:ignore
}

/* ---------- Log cleanup ---------- */
add_action( 'wbsmtp_cleanup', function () {
	$s    = wbsmtp_settings();
	$days = max( 1, (int) $s['log_days'] );
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wbsmtp_log WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)", $days ) ); // phpcs:ignore
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'wbsmtp_cleanup' ) ) {
		wp_schedule_event( time(), 'daily', 'wbsmtp_cleanup' );
	}
} );

/* ---------- Admin ---------- */
add_action( 'admin_menu', function () {
	add_menu_page( 'WeBlock Mail SMTP', 'WeBlock Mail SMTP', 'manage_options', 'weblock-smtp', 'wbsmtp_admin_page', 'dashicons-email-alt', 58 );
	add_submenu_page( 'weblock-smtp', '設定', '設定', 'manage_options', 'weblock-smtp', 'wbsmtp_admin_page' );
	add_submenu_page( 'weblock-smtp', 'メールログ', 'メールログ', 'manage_options', 'weblock-smtp-log', 'wbsmtp_log_page' );
} );

/**
 * Admin assets: shared WeBlock admin UI + plugin tweaks.
 * Only on this plugin's screens (settings / mail log).
 *
 * @param string $hook Current admin page hook.
 */
function wbsmtp_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'weblock-smtp' ) ) {
		return;
	}
	wp_enqueue_style(
		'weblock-smtp-mail-admin-ui',
		WEBLOCK_SMTP_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_SMTP_VERSION
	);
	wp_enqueue_style(
		'weblock-smtp-mail-admin',
		WEBLOCK_SMTP_URL . 'assets/admin.css',
		array( 'weblock-smtp-mail-admin-ui' ),
		WEBLOCK_SMTP_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'wbsmtp_admin_assets' );

/**
 * Shared admin header: brand bar with navigation + page title.
 * Same structure/classes as WeBlock Custom Fields'
 * weblock_cf_admin_header(), using the copied admin-ui.css.
 *
 * @param string $active      Active nav key: settings|log.
 * @param string $title       Page title.
 * @param string $description Optional description under the title.
 */
function wbsmtp_admin_header( $active, $title, $description = '' ) {
	$nav = array(
		'settings' => array( '設定', 'weblock-smtp' ),
		'log'      => array( 'メールログ', 'weblock-smtp-log' ),
	);
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_SMTP_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_SMTP_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Mail SMTP</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_SMTP_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="WeBlock Mail SMTP">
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

add_action( 'admin_init', function () {
	register_setting( 'wbsmtp', 'weblock_smtp_settings', function ( $input ) {
		$old = wbsmtp_settings();
		$out = $old;
		$out['mailer']      = isset( $input['mailer'] ) && array_key_exists( $input['mailer'], wbsmtp_mailers() ) ? $input['mailer'] : 'smtp';
		$out['from_email']  = isset( $input['from_email'] ) ? sanitize_email( $input['from_email'] ) : '';
		$out['from_name']   = isset( $input['from_name'] ) ? sanitize_text_field( $input['from_name'] ) : '';
		$out['force_from']  = empty( $input['force_from'] ) ? 0 : 1;
		$out['host']        = isset( $input['host'] ) ? sanitize_text_field( $input['host'] ) : '';
		$out['port']        = isset( $input['port'] ) ? (int) $input['port'] : 587;
		$out['encryption']  = in_array( $input['encryption'] ?? '', array( 'tls', 'ssl', 'none' ), true ) ? $input['encryption'] : 'tls';
		$out['auth']        = empty( $input['auth'] ) ? 0 : 1;
		$out['username']    = isset( $input['username'] ) ? sanitize_text_field( $input['username'] ) : '';
		$out['domain']      = isset( $input['domain'] ) ? sanitize_text_field( $input['domain'] ) : '';
		$out['log_enabled'] = empty( $input['log_enabled'] ) ? 0 : 1;
		$out['log_body']    = empty( $input['log_body'] ) ? 0 : 1;
		$out['log_days']    = isset( $input['log_days'] ) ? max( 1, (int) $input['log_days'] ) : 30;
		$out['notify_fail'] = isset( $input['notify_fail'] ) ? sanitize_email( $input['notify_fail'] ) : '';
		if ( ! empty( $input['password'] ) ) {
			$out['password'] = $input['password']; // phpcs:ignore
		}
		if ( ! empty( $input['api_key'] ) ) {
			$out['api_key'] = sanitize_text_field( $input['api_key'] );
		}
		return $out;
	} );
} );

function wbsmtp_admin_page() {
	$s = wbsmtp_settings();
	?>
	<div class="wrap wb-ui wbsmtp-admin">
		<?php wbsmtp_admin_header( 'settings', '設定', 'WordPressのメール送信方法（SMTP / API）と送信元を設定します。' ); ?>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbsmtp' ); ?>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">基本設定</h2>
					<p class="wb-ui-card__desc">使用するメーラーと、送信元として表示するアドレス・名前を指定します。</p>
				</div>
			<table class="form-table">
				<tr><th>メーラー</th><td>
					<select name="weblock_smtp_settings[mailer]">
					<?php foreach ( wbsmtp_mailers() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['mailer'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
					</select>
				</td></tr>
				<tr><th>送信元メールアドレス</th><td><input type="email" class="regular-text" name="weblock_smtp_settings[from_email]" value="<?php echo esc_attr( $s['from_email'] ); ?>"></td></tr>
				<tr><th>送信者名</th><td><input type="text" class="regular-text" name="weblock_smtp_settings[from_name]" value="<?php echo esc_attr( $s['from_name'] ); ?>"></td></tr>
				<tr><th>送信元を強制</th><td><label class="wb-ui-toggle"><input type="checkbox" name="weblock_smtp_settings[force_from]" value="1" <?php checked( $s['force_from'] ); ?>> <span>他のプラグインが指定した送信元も上書きする</span></label></td></tr>
			</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">SMTP設定（汎用 / Gmail / Outlook）</h2>
					<p class="wb-ui-card__desc">メーラーに「その他のSMTP」「Gmail」「Outlook」を選んだ場合に使われます。Gmail / Outlookはホストを空欄にできます（プリセットが使われます）。</p>
				</div>
			<table class="form-table">
				<tr><th>SMTPホスト</th><td><input type="text" class="regular-text" name="weblock_smtp_settings[host]" value="<?php echo esc_attr( $s['host'] ); ?>" placeholder="Gmail/Outlookは空欄でOK"></td></tr>
				<tr><th>ポート</th><td><input type="number" name="weblock_smtp_settings[port]" value="<?php echo esc_attr( $s['port'] ); ?>"></td></tr>
				<tr><th>暗号化</th><td>
					<select name="weblock_smtp_settings[encryption]">
						<option value="tls" <?php selected( $s['encryption'], 'tls' ); ?>>TLS（STARTTLS）</option>
						<option value="ssl" <?php selected( $s['encryption'], 'ssl' ); ?>>SSL</option>
						<option value="none" <?php selected( $s['encryption'], 'none' ); ?>>なし</option>
					</select>
				</td></tr>
				<tr><th>SMTP認証</th><td><label class="wb-ui-toggle"><input type="checkbox" name="weblock_smtp_settings[auth]" value="1" <?php checked( $s['auth'] ); ?>> <span>認証を使う</span></label></td></tr>
				<tr><th>ユーザー名</th><td><input type="text" class="regular-text" name="weblock_smtp_settings[username]" value="<?php echo esc_attr( $s['username'] ); ?>"></td></tr>
				<tr><th>パスワード</th><td><input type="password" class="regular-text" name="weblock_smtp_settings[password]" value="" placeholder="<?php echo $s['password'] ? '設定済み（変更する場合のみ入力）' : ''; ?>" autocomplete="new-password"><?php if ( $s['password'] ) : ?><p class="wb-ui-desc-text">設定済みです。空欄のまま保存すると現在のパスワードを維持します。</p><?php endif; ?></td></tr>
			</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">API設定（SendGrid / Brevo / Mailgun / Postmark / Resend）</h2>
					<p class="wb-ui-card__desc">API系メーラーを選んだ場合に使われます。Mailgunは送信ドメインも必要です。</p>
				</div>
			<table class="form-table">
				<tr><th>APIキー</th><td><input type="password" class="regular-text" name="weblock_smtp_settings[api_key]" value="" placeholder="<?php echo $s['api_key'] ? '設定済み（変更する場合のみ入力）' : ''; ?>" autocomplete="new-password"><?php if ( $s['api_key'] ) : ?><p class="wb-ui-desc-text">設定済みです。空欄のまま保存すると現在のAPIキーを維持します。</p><?php endif; ?></td></tr>
				<tr><th>Mailgunドメイン</th><td><input type="text" class="regular-text" name="weblock_smtp_settings[domain]" value="<?php echo esc_attr( $s['domain'] ); ?>" placeholder="mg.example.com"></td></tr>
			</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">ログ・通知</h2>
					<p class="wb-ui-card__desc">送信結果の記録と、送信に失敗したときの通知先を設定します。</p>
				</div>
			<table class="form-table">
				<tr><th>メールログ</th><td>
					<div class="wbsmtp-toggle-row"><label class="wb-ui-toggle"><input type="checkbox" name="weblock_smtp_settings[log_enabled]" value="1" <?php checked( $s['log_enabled'] ); ?>> <span>送信メールを記録する</span></label></div>
					<div class="wbsmtp-toggle-row"><label class="wb-ui-toggle"><input type="checkbox" name="weblock_smtp_settings[log_body]" value="1" <?php checked( $s['log_body'] ); ?>> <span>本文も保存する（再送に必要）</span></label></div>
				</td></tr>
				<tr><th>ログ保持日数</th><td><input type="number" name="weblock_smtp_settings[log_days]" value="<?php echo esc_attr( $s['log_days'] ); ?>" min="1"> 日</td></tr>
				<tr><th>失敗通知先</th><td><input type="email" class="regular-text" name="weblock_smtp_settings[notify_fail]" value="<?php echo esc_attr( $s['notify_fail'] ); ?>" placeholder="空欄で通知なし"></td></tr>
			</table>
			</div>
			<div class="wb-ui-footer-actions">
				<?php submit_button(); ?>
			</div>
		</form>

		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title">テストメール</h2>
				<p class="wb-ui-card__desc">現在の設定でテストメールを1通送信し、配信できるか確認します。</p>
			</div>
			<form method="post" class="wb-ui-inline-form wbsmtp-test-form">
			<?php wp_nonce_field( 'wbsmtp_test' ); ?>
			<input type="email" required name="wbsmtp_test_to" placeholder="送信先メールアドレス" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
			<?php submit_button( 'テストメールを送信', 'secondary', 'wbsmtp_test', false ); ?>
			</form>
		</div>
	</div>
	<?php
}

add_action( 'admin_init', function () {
	if ( isset( $_POST['wbsmtp_test'] ) && current_user_can( 'manage_options' ) && check_admin_referer( 'wbsmtp_test' ) ) {
		$to = sanitize_email( wp_unslash( $_POST['wbsmtp_test_to'] ?? '' ) ); // phpcs:ignore
		$ok = wp_mail( $to, '[WeBlock Mail SMTP] テストメール', "これはWeBlock Mail SMTPのテストメールです。\nメーラー: " . wbsmtp_settings()['mailer'] . "\nサイト: " . home_url() );
		add_action( 'admin_notices', function () use ( $ok, $to ) {
			echo '<div class="notice notice-' . ( $ok ? 'success' : 'error' ) . '"><p>' . esc_html( $ok ? "テストメールを {$to} に送信しました。" : 'テストメールの送信に失敗しました。メールログを確認してください。' ) . '</p></div>';
		} );
	}
	if ( isset( $_GET['wbsmtp_resend'], $_GET['_wpnonce'] ) && current_user_can( 'manage_options' ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbsmtp_resend' ) ) { // phpcs:ignore
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wbsmtp_log WHERE id = %d", (int) $_GET['wbsmtp_resend'] ) ); // phpcs:ignore
		if ( $row ) {
			wp_mail( $row->to_email, $row->subject, $row->body );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-smtp-log&resent=1' ) );
		exit;
	}
} );

function wbsmtp_log_page() {
	global $wpdb;
	$table  = $wpdb->prefix . 'wbsmtp_log';
	$status = sanitize_key( $_GET['status'] ?? '' ); // phpcs:ignore
	$where  = in_array( $status, array( 'sent', 'failed' ), true ) ? $wpdb->prepare( 'WHERE status = %s', $status ) : ''; // phpcs:ignore
	$rows   = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT 100" ); // phpcs:ignore
	$sent   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status='sent' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)" ); // phpcs:ignore
	$failed = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status='failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)" ); // phpcs:ignore
	?>
	<div class="wrap wb-ui wbsmtp-admin">
		<?php wbsmtp_admin_header( 'log', 'メールログ', '直近7日：送信成功 ' . $sent . '件 ／ 失敗 ' . $failed . '件（最新100件を表示）' ); ?>
		<?php if ( isset( $_GET['resent'] ) ) : ?><div class="notice notice-success"><p>再送しました。</p></div><?php endif; // phpcs:ignore ?>
		<nav class="wb-ui-tabs" aria-label="状態で絞り込み">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-smtp-log' ) ); ?>"<?php echo '' === $status ? ' class="is-active" aria-current="page"' : ''; ?>>すべて</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-smtp-log&status=sent' ) ); ?>"<?php echo 'sent' === $status ? ' class="is-active" aria-current="page"' : ''; ?>>成功</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-smtp-log&status=failed' ) ); ?>"<?php echo 'failed' === $status ? ' class="is-active" aria-current="page"' : ''; ?>>失敗</a>
		</nav>
		<div class="wb-ui-card">
		<table class="wb-ui-table">
			<thead><tr><th>日時</th><th>宛先</th><th>件名</th><th>メーラー</th><th>状態</th><th>エラー</th><th>操作</th></tr></thead>
			<tbody>
			<?php foreach ( (array) $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row->created_at ); ?></td>
					<td><?php echo esc_html( $row->to_email ); ?></td>
					<td><?php echo esc_html( $row->subject ); ?></td>
					<td><?php echo esc_html( $row->mailer ); ?></td>
					<td><?php echo 'sent' === $row->status ? '<span class="wb-ui-badge wb-ui-badge--on">成功</span>' : '<span class="wb-ui-badge wb-ui-badge--accent">失敗</span>'; ?></td>
					<td><?php echo esc_html( mb_strimwidth( (string) $row->error, 0, 80, '…' ) ); ?></td>
					<td><?php if ( $row->body ) : ?><span class="wb-ui-actions"><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=weblock-smtp-log&wbsmtp_resend=' . $row->id ), 'wbsmtp_resend' ) ); ?>">再送</a></span><?php endif; ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $rows ) : ?><tr><td colspan="7" class="wb-ui-empty">ログはまだありません。</td></tr><?php endif; ?>
			</tbody>
		</table>
		</div>
	</div>
	<?php
}

/* Dashboard widget */
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'wbsmtp_widget', 'WeBlock Mail SMTP', function () {
		global $wpdb;
		$table  = $wpdb->prefix . 'wbsmtp_log';
		$sent   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status='sent' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)" ); // phpcs:ignore
		$failed = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status='failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)" ); // phpcs:ignore
		echo '<p>メーラー：' . esc_html( wbsmtp_mailers()[ wbsmtp_settings()['mailer'] ] ?? '' ) . '</p>';
		echo '<p>直近7日：送信成功 ' . esc_html( $sent ) . '件 ／ 失敗 ' . esc_html( $failed ) . '件</p>';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=weblock-smtp-log' ) ) . '">メールログを見る</a></p>';
	} );
} );

/**
 * Unified admin menu: keep only the top-level sidebar entry visible.
 * The submenus are hidden with CSS (NOT remove_submenu_page, which can
 * unregister pages and make them inaccessible); page navigation
 * happens through the header tabs.
 */
function wbsmtp_admin_menu_css() {
	echo '<style>#toplevel_page_weblock-smtp .wp-submenu { display: none !important; }</style>';
}
add_action( 'admin_head', 'wbsmtp_admin_menu_css' );
