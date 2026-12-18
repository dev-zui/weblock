<?php
/**
 * WeBlock Activity Log — ロガー本体。
 *
 * テーブル作成、設定、デバイス判定、環境情報、ログ書き込み、
 * 保持期間による自動削除を担当する。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WeBlock_Activity_Log {

	const DB_VERSION   = '1';
	const OPTION       = 'weblock_activity_log_settings';
	const DB_OPTION    = 'weblock_activity_log_db_version';
	const CRON_HOOK    = 'weblock_activity_log_cleanup';

	/** @var array 同一リクエスト内の重複抑制用。 */
	private static $seen = array();

	/** @var bool 書き込み中の再入防止。 */
	private static $recording = false;

	/**
	 * ログテーブル名。
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wb_edit_log';
	}

	/**
	 * 記録カテゴリ（種別ごとのON/OFF単位）。
	 *
	 * @return array<string,string> キー => 表示名。
	 */
	public static function categories() {
		return array(
			'auth'         => __( '認証（ログイン・ログアウト・失敗）', 'weblock-activity-log' ),
			'post'         => __( '投稿・固定ページ・カスタム投稿', 'weblock-activity-log' ),
			'media'        => __( 'メディア', 'weblock-activity-log' ),
			'comment'      => __( 'コメント', 'weblock-activity-log' ),
			'user'         => __( 'ユーザー', 'weblock-activity-log' ),
			'plugin_theme' => __( 'プラグイン・テーマ・WordPress本体', 'weblock-activity-log' ),
			'settings'     => __( '設定変更', 'weblock-activity-log' ),
			'menu'         => __( 'メニュー・ウィジェット・カスタマイザー', 'weblock-activity-log' ),
		);
	}

	/**
	 * 操作種別ラベル（カテゴリ別）。
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function action_labels() {
		return array(
			'auth'         => array(
				'login'        => __( 'ログイン', 'weblock-activity-log' ),
				'logout'       => __( 'ログアウト', 'weblock-activity-log' ),
				'login_failed' => __( 'ログイン失敗', 'weblock-activity-log' ),
			),
			'post'         => array(
				'post_created'        => __( '投稿を作成', 'weblock-activity-log' ),
				'post_updated'        => __( '投稿を更新', 'weblock-activity-log' ),
				'post_status_changed' => __( '公開状態を変更', 'weblock-activity-log' ),
				'post_trashed'        => __( '投稿をゴミ箱へ', 'weblock-activity-log' ),
				'post_restored'       => __( '投稿を復元', 'weblock-activity-log' ),
				'post_deleted'        => __( '投稿を削除', 'weblock-activity-log' ),
			),
			'media'        => array(
				'media_uploaded' => __( 'メディアをアップロード', 'weblock-activity-log' ),
				'media_updated'  => __( 'メディアを更新', 'weblock-activity-log' ),
				'media_deleted'  => __( 'メディアを削除', 'weblock-activity-log' ),
			),
			'comment'      => array(
				'comment_created'        => __( 'コメント投稿', 'weblock-activity-log' ),
				'comment_approved'       => __( 'コメント承認', 'weblock-activity-log' ),
				'comment_status_changed' => __( 'コメント状態変更', 'weblock-activity-log' ),
				'comment_trashed'        => __( 'コメントをゴミ箱へ', 'weblock-activity-log' ),
				'comment_spam'           => __( 'コメントをスパムへ', 'weblock-activity-log' ),
				'comment_updated'        => __( 'コメントを編集', 'weblock-activity-log' ),
				'comment_deleted'        => __( 'コメントを削除', 'weblock-activity-log' ),
			),
			'user'         => array(
				'user_created'      => __( 'ユーザーを作成', 'weblock-activity-log' ),
				'user_updated'      => __( 'ユーザーを更新', 'weblock-activity-log' ),
				'user_deleted'      => __( 'ユーザーを削除', 'weblock-activity-log' ),
				'user_role_changed' => __( 'ユーザーロール変更', 'weblock-activity-log' ),
			),
			'plugin_theme' => array(
				'plugin_activated'   => __( 'プラグイン有効化', 'weblock-activity-log' ),
				'plugin_deactivated' => __( 'プラグイン無効化', 'weblock-activity-log' ),
				'plugin_installed'   => __( 'プラグインをインストール', 'weblock-activity-log' ),
				'plugin_updated'     => __( 'プラグインを更新', 'weblock-activity-log' ),
				'plugin_deleted'     => __( 'プラグインを削除', 'weblock-activity-log' ),
				'theme_switched'     => __( 'テーマ切替', 'weblock-activity-log' ),
				'theme_installed'    => __( 'テーマをインストール', 'weblock-activity-log' ),
				'theme_updated'      => __( 'テーマを更新', 'weblock-activity-log' ),
				'theme_deleted'      => __( 'テーマを削除', 'weblock-activity-log' ),
				'core_updated'       => __( 'WordPress本体を更新', 'weblock-activity-log' ),
			),
			'settings'     => array(
				'settings_changed' => __( '設定を変更', 'weblock-activity-log' ),
			),
			'menu'         => array(
				'menu_created'      => __( 'メニューを作成', 'weblock-activity-log' ),
				'menu_updated'      => __( 'メニューを更新', 'weblock-activity-log' ),
				'menu_deleted'      => __( 'メニューを削除', 'weblock-activity-log' ),
				'widget_changed'    => __( 'ウィジェットを変更', 'weblock-activity-log' ),
				'customizer_saved'  => __( 'カスタマイザーを保存', 'weblock-activity-log' ),
			),
		);
	}

	/**
	 * 操作種別の表示名。
	 *
	 * @param string $action 操作キー。
	 * @return string
	 */
	public static function action_label( $action ) {
		foreach ( self::action_labels() as $actions ) {
			if ( isset( $actions[ $action ] ) ) {
				return $actions[ $action ];
			}
		}
		return $action;
	}

	/**
	 * 初期設定。
	 *
	 * @return array
	 */
	public static function default_settings() {
		$categories = array();
		foreach ( array_keys( self::categories() ) as $key ) {
			$categories[ $key ] = 1;
		}
		return array(
			'retention_days' => 365,
			'ip_mask'        => 0,
			'categories'     => $categories,
		);
	}

	/**
	 * 現在の設定（初期値とマージ済み）。
	 *
	 * @return array
	 */
	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$settings               = array_merge( self::default_settings(), $saved );
		$settings['categories'] = array_merge(
			self::default_settings()['categories'],
			isset( $saved['categories'] ) && is_array( $saved['categories'] ) ? $saved['categories'] : array()
		);
		$settings['retention_days'] = (int) $settings['retention_days'];
		$settings['ip_mask']        = ! empty( $settings['ip_mask'] ) ? 1 : 0;
		return $settings;
	}

	/**
	 * カテゴリが記録ONかどうか。
	 *
	 * @param string $category カテゴリキー。
	 * @return bool
	 */
	public static function category_enabled( $category ) {
		$settings = self::settings();
		return ! empty( $settings['categories'][ $category ] );
	}

	/**
	 * テーブル作成・初期設定保存。
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		// dbDelta の書式ルール: PRIMARY KEY の前にスペース2つ、KEY は1行に1つ。
		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_login varchar(60) NOT NULL DEFAULT '',
			user_role varchar(64) NOT NULL DEFAULT '',
			action varchar(64) NOT NULL DEFAULT '',
			object_type varchar(64) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			object_title varchar(255) NOT NULL DEFAULT '',
			details longtext NULL,
			ip varchar(45) NOT NULL DEFAULT '',
			user_agent varchar(512) NOT NULL DEFAULT '',
			device varchar(32) NOT NULL DEFAULT '',
			os varchar(64) NOT NULL DEFAULT '',
			browser varchar(64) NOT NULL DEFAULT '',
			environment longtext NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY user_id (user_id),
			KEY action (action),
			KEY object_lookup (object_type, object_id)
		) {$collate};";

		dbDelta( $sql );

		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::default_settings() );
		}
		update_option( self::DB_OPTION, self::DB_VERSION );
	}

	/**
	 * テーブル未作成・バージョン不一致なら補完する（admin_init）。
	 */
	public static function maybe_install() {
		if ( get_option( self::DB_OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
		self::schedule_cleanup();
	}

	/**
	 * 自動削除Cronを日次で登録（未登録の場合のみ）。
	 */
	public static function schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * 自動削除Cronを解除。
	 */
	public static function unschedule_cleanup() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * 保持期間を過ぎたログを削除する（Cron／手動実行）。
	 *
	 * @return int 削除件数。無制限設定の場合は 0。
	 */
	public static function cleanup() {
		global $wpdb;

		$settings = self::settings();
		$days     = (int) $settings['retention_days'];
		if ( $days <= 0 ) {
			return 0;
		}

		// created_at はサイトのローカル時刻で保存しているため、境界もローカル時刻で作る。
		$threshold = date_i18n( 'Y-m-d H:i:s', current_time( 'timestamp' ) - $days * DAY_IN_SECONDS );
		$table     = self::table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- テーブル名は prefix 由来で固定。
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $threshold ) );
		return false === $deleted ? 0 : (int) $deleted;
	}

	/**
	 * クライアントIP。転送ヘッダーは偽装可能なため REMOTE_ADDR のみ使う。
	 *
	 * @return string
	 */
	public static function client_ip() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- filter_var で検証する。
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
		$ip = is_string( $ip ) ? trim( $ip ) : '';
		return false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * IPの末尾マスク（表示・CSV出力時用。保存値はそのまま）。
	 *
	 * @param string $ip IPアドレス。
	 * @return string
	 */
	public static function mask_ip( $ip ) {
		$ip = (string) $ip;
		if ( '' === $ip ) {
			return '';
		}
		if ( false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts    = explode( '.', $ip );
			$parts[3] = 'xxx';
			return implode( '.', $parts );
		}
		if ( false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$parts = explode( ':', $ip );
			$count = count( $parts );
			for ( $i = max( 0, $count - 2 ); $i < $count; $i++ ) {
				if ( '' !== $parts[ $i ] ) {
					$parts[ $i ] = 'xxxx';
				}
			}
			return implode( ':', $parts );
		}
		return $ip;
	}

	/**
	 * 設定に応じて表示用IPを返す。
	 *
	 * @param string $ip IPアドレス。
	 * @return string
	 */
	public static function display_ip( $ip ) {
		$settings = self::settings();
		return $settings['ip_mask'] ? self::mask_ip( $ip ) : (string) $ip;
	}

	/**
	 * User-Agent からデバイス／OS／ブラウザを簡易判定する（外部ライブラリなし）。
	 *
	 * @param string $ua User-Agent。
	 * @return array{device:string,os:string,browser:string}
	 */
	public static function parse_user_agent( $ua ) {
		$ua = (string) $ua;
		if ( '' === $ua ) {
			// CronやCLI経由の操作など。
			return array(
				'device'  => __( '不明', 'weblock-activity-log' ),
				'os'      => __( '不明', 'weblock-activity-log' ),
				'browser' => __( '不明', 'weblock-activity-log' ),
			);
		}

		// デバイス: タブレットを先に判定する（iPadはMobile表記を含む場合がある）。
		if ( preg_match( '/iPad|Tablet|PlayBook|Silk|Kindle/i', $ua )
			|| ( preg_match( '/Android/i', $ua ) && ! preg_match( '/Mobile/i', $ua ) ) ) {
			$device = __( 'タブレット', 'weblock-activity-log' );
		} elseif ( preg_match( '/iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry|Opera Mini|IEMobile|webOS/i', $ua ) ) {
			$device = __( 'スマートフォン', 'weblock-activity-log' );
		} elseif ( preg_match( '/Windows|Macintosh|Mac OS X|Linux|X11|CrOS/i', $ua ) ) {
			$device = 'PC';
		} else {
			$device = __( '不明', 'weblock-activity-log' );
		}

		// OS: iOS/Androidを先に（iPhoneのUAにはMac OS Xが含まれるため）。
		if ( preg_match( '/iPhone|iPad|iPod/i', $ua ) ) {
			$os = 'iOS';
		} elseif ( preg_match( '/Android/i', $ua ) ) {
			$os = 'Android';
		} elseif ( preg_match( '/Windows/i', $ua ) ) {
			$os = 'Windows';
		} elseif ( preg_match( '/CrOS/i', $ua ) ) {
			$os = 'ChromeOS';
		} elseif ( preg_match( '/Macintosh|Mac OS X/i', $ua ) ) {
			$os = 'macOS';
		} elseif ( preg_match( '/Linux/i', $ua ) ) {
			$os = 'Linux';
		} else {
			$os = __( '不明', 'weblock-activity-log' );
		}

		// ブラウザ: Edge/Opera/SamsungはChrome表記を含むため先に判定する。
		if ( preg_match( '/EdgA?\/|Edge\//i', $ua ) ) {
			$browser = 'Edge';
		} elseif ( preg_match( '/OPR\/|Opera/i', $ua ) ) {
			$browser = 'Opera';
		} elseif ( preg_match( '/SamsungBrowser/i', $ua ) ) {
			$browser = 'Samsung Internet';
		} elseif ( preg_match( '/Firefox\/|FxiOS/i', $ua ) ) {
			$browser = 'Firefox';
		} elseif ( preg_match( '/CriOS|Chrome\/|Chromium/i', $ua ) ) {
			$browser = 'Chrome';
		} elseif ( preg_match( '/Safari\//i', $ua ) ) {
			$browser = 'Safari';
		} elseif ( preg_match( '/MSIE|Trident/i', $ua ) ) {
			$browser = 'Internet Explorer';
		} else {
			$browser = __( '不明', 'weblock-activity-log' );
		}

		return array(
			'device'  => $device,
			'os'      => $os,
			'browser' => $browser,
		);
	}

	/**
	 * 環境情報（各ログの environment 列にJSONで保存し、画面ヘッダーにも表示）。
	 *
	 * @return array
	 */
	public static function environment() {
		global $wp_version;
		$env = array(
			'site_url'         => site_url(),
			'home_url'         => home_url(),
			'wp_version'       => isset( $wp_version ) ? $wp_version : '',
			'php_version'      => PHP_VERSION,
			'environment_type' => function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production',
			'is_multisite'     => is_multisite(),
		);
		if ( is_multisite() ) {
			$env['blog_id'] = get_current_blog_id();
		}
		return $env;
	}

	/**
	 * details のサニタイズ。機密キーは除去し、長さを制限する。
	 *
	 * @param mixed $value 値。
	 * @param int   $depth 再帰の深さ。
	 * @return mixed
	 */
	public static function sanitize_details( $value, $depth = 0 ) {
		if ( $depth > 3 ) {
			return '…';
		}
		if ( is_array( $value ) ) {
			$out   = array();
			$count = 0;
			foreach ( $value as $key => $item ) {
				if ( $count >= 50 ) {
					$out['…'] = __( '（以降省略）', 'weblock-activity-log' );
					break;
				}
				$key_str = (string) $key;
				// パスワード・トークン類はキー名で弾く（値の中身は見ない）。
				if ( preg_match( '/pass|token|secret|api[_-]?key|auth[_-]?key|cookie|nonce|private/i', $key_str ) ) {
					continue;
				}
				$out[ $key_str ] = self::sanitize_details( $item, $depth + 1 );
				$count++;
			}
			return $out;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) {
			return $value;
		}
		if ( is_object( $value ) ) {
			return get_class( $value );
		}
		$str = (string) $value;
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $str ) > 500 ) {
			$str = mb_substr( $str, 0, 500 ) . '…';
		} elseif ( strlen( $str ) > 500 ) {
			$str = substr( $str, 0, 500 ) . '…';
		}
		return $str;
	}

	/**
	 * ログを1件記録する。
	 *
	 * @param string     $category     カテゴリキー（categories() のキー）。
	 * @param string     $action       操作キー。
	 * @param string     $object_type  対象種別（post type、plugin、user など）。
	 * @param int        $object_id    対象ID（なければ0）。
	 * @param string     $object_title 対象タイトル／名前。
	 * @param array      $details      詳細（機密は入れないこと。念のためキーで除去もする）。
	 * @param array|null $user_override 操作ユーザーの上書き（id/login/role）。
	 *                                  ログアウト・削除済みユーザー・ログイン失敗などで使う。
	 * @return bool 記録したら true。
	 */
	public static function record( $category, $action, $object_type = '', $object_id = 0, $object_title = '', $details = array(), $user_override = null ) {
		global $wpdb;

		if ( self::$recording ) {
			return false;
		}
		if ( ! self::category_enabled( $category ) ) {
			return false;
		}

		$details = is_array( $details ) ? self::sanitize_details( $details ) : array();

		// 同一リクエスト内の完全な重複（同じ操作・対象・詳細）は1件だけ残す。
		$dedupe_key = $action . '|' . $object_type . '|' . (int) $object_id . '|' . md5( (string) wp_json_encode( $details ) );
		if ( isset( self::$seen[ $dedupe_key ] ) ) {
			return false;
		}
		self::$seen[ $dedupe_key ] = true;

		if ( is_array( $user_override ) ) {
			$user_id    = isset( $user_override['id'] ) ? (int) $user_override['id'] : 0;
			$user_login = isset( $user_override['login'] ) ? (string) $user_override['login'] : '';
			$user_role  = isset( $user_override['role'] ) ? (string) $user_override['role'] : '';
		} else {
			$user       = wp_get_current_user();
			$user_id    = $user && $user->exists() ? (int) $user->ID : 0;
			$user_login = $user && $user->exists() ? (string) $user->user_login : '';
			$user_role  = $user && $user->exists() && ! empty( $user->roles ) ? (string) reset( $user->roles ) : '';
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 下で切り詰めて保存する。
		$ua_raw = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
		$ua     = is_string( $ua_raw ) ? substr( sanitize_text_field( $ua_raw ), 0, 512 ) : '';
		$parsed = self::parse_user_agent( $ua );

		$title = (string) $object_title;
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $title ) > 255 ) {
			$title = mb_substr( $title, 0, 255 );
		} elseif ( strlen( $title ) > 255 ) {
			$title = substr( $title, 0, 255 );
		}

		self::$recording = true;
		$result          = $wpdb->insert(
			self::table(),
			array(
				'user_id'      => $user_id,
				'user_login'   => substr( $user_login, 0, 60 ),
				'user_role'    => substr( $user_role, 0, 64 ),
				'action'       => substr( (string) $action, 0, 64 ),
				'object_type'  => substr( (string) $object_type, 0, 64 ),
				'object_id'    => (int) $object_id,
				'object_title' => $title,
				'details'      => wp_json_encode( $details, JSON_UNESCAPED_UNICODE ),
				'ip'           => self::client_ip(),
				'user_agent'   => $ua,
				'device'       => $parsed['device'],
				'os'           => $parsed['os'],
				'browser'      => $parsed['browser'],
				'environment'  => wp_json_encode( self::environment(), JSON_UNESCAPED_UNICODE ),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		self::$recording = false;

		return false !== $result;
	}
}
