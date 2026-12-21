<?php
/**
 * WeBlock 自前自動更新チェッカー（共通ファイル）
 *
 * 各プラグイン／テーマにこのファイルを同梱し、初期化関数を呼ぶだけで
 * weblock.works の更新サーバー（REST API）から自動更新を受け取れます。
 *
 * プラグイン側の準備:
 *   1. プラグインヘッダーに「Update URI: https://weblock.works」を追加
 *      （WP 5.8+ の update_plugins_weblock.works フィルター方式に必要）。
 *   2. このファイルを require し、初期化する:
 *        require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
 *        weblock_backup_migration_update_checker_init( 'toc', __FILE__, WEBLOCK_TOC_VERSION, 'WeBlock TOC' );
 *      ※ $plugin_file はプラグイン本体ファイルのフルパス（__FILE__）。
 *
 * テーマ側の準備:
 *        require_once get_template_directory() . '/inc/weblock-update-checker.php';
 *        weblock_backup_migration_theme_update_checker_init( 'kisaragi-theme', 'kisaragi', KISARAGI_VERSION );
 *      ※ $theme_slug はテーマフォルダ名（get_stylesheet() の値）。
 *
 * 更新情報は12時間 transient キャッシュ。サーバーに接続できない場合は
 * 「更新なし」として扱い、エラーは表示しません。
 *
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WEBLOCK_UPDATE_API_BASE' ) ) {
	define( 'WEBLOCK_UPDATE_API_BASE', 'https://weblock.works/wp-json/weblock-updates/v1/' );
}

/**
 * 更新サーバーからプロダクト情報を取得（12時間キャッシュ）。
 *
 * @param string $slug プロダクトslug。
 * @return array|null 取得失敗時は null。
 */
if ( ! function_exists( 'weblock_backup_migration_update_fetch' ) ) {
function weblock_backup_migration_update_fetch( $slug ) {
	$slug      = sanitize_key( $slug );
	$transient = 'weblock_backup_migration_update_' . $slug;
	// 管理画面の「もう一度確認する」（force-check）ではキャッシュを使わない。
	$force     = isset( $_GET['force-check'] ) && is_admin(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cached    = $force ? false : get_transient( $transient );
	if ( false !== $cached ) {
		return is_array( $cached ) && ! empty( $cached['version'] ) ? $cached : null;
	}

	$response = wp_remote_get(
		WEBLOCK_UPDATE_API_BASE . $slug,
		array(
			'timeout' => 5,
			'headers' => array( 'Accept' => 'application/json' ),
		)
	);

	$data = null;
	if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
		$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_array( $decoded ) && ! empty( $decoded['version'] ) && ! empty( $decoded['download_url'] ) ) {
			$data = $decoded;
		}
	}

	// 失敗時も空配列でキャッシュし、毎回リクエストしない。
	set_transient( $transient, $data ? $data : array(), 6 * HOUR_IN_SECONDS );
	return $data;
}
}


if ( ! function_exists( 'weblock_backup_migration_update_icons' ) ) {
function weblock_backup_migration_update_icons( $slug ) {
	$url = 'https://weblock.works/wp-content/themes/weblock/assets/img/products/' . sanitize_key( $slug ) . '.png';
	return array( '1x' => $url, '2x' => $url, 'default' => $url );
}
}

/**
 * プラグイン用: 自動更新チェックを初期化。
 *
 * @param string $slug        更新サーバーのプロダクトslug（例: 'toc'）。
 * @param string $plugin_file プラグイン本体ファイルのフルパス（__FILE__）。
 * @param string $version     現在のバージョン。
 * @param string $name        表示名（例: 'WeBlock TOC'）。
 */
if ( ! function_exists( 'weblock_backup_migration_update_checker_init' ) ) {
function weblock_backup_migration_update_checker_init( $slug, $plugin_file, $version, $name ) {
	$basename = plugin_basename( $plugin_file );

	// WP 5.8+ 方式: Update URI のホスト名に対応するフィルター。
	add_filter(
		'update_plugins_weblock.works',
		function ( $update, $plugin_data, $plugin_file_arg ) use ( $slug, $basename, $version, $name ) {
			if ( $plugin_file_arg !== $basename ) {
				return $update;
			}
			$remote = weblock_backup_migration_update_fetch( $slug );
			if ( ! $remote || version_compare( $remote['version'], $version, '<=' ) ) {
				return $update;
			}
			return array(
				'id'           => 'weblock.works/' . $slug,
				'slug'         => $slug,
				'plugin'       => $basename,
				'version'      => $remote['version'],
				'url'          => $remote['homepage'] ?? 'https://weblock.works/',
				'package'      => $remote['download_url'],
				'requires'     => $remote['requires'] ?? '',
				'tested'       => $remote['tested'] ?? '',
				'requires_php' => $remote['requires_php'] ?? '',
				'icons'        => weblock_backup_migration_update_icons( $slug ),
			);
		},
		10,
		3
	);

	// 「詳細を表示」モーダル。
	add_filter(
		'plugins_api',
		function ( $result, $action, $args ) use ( $slug, $version, $name ) {
			if ( 'plugin_information' !== $action || ! isset( $args->slug ) || $args->slug !== $slug ) {
				return $result;
			}
			$remote = weblock_backup_migration_update_fetch( $slug );
			if ( ! $remote ) {
				return $result;
			}
			$info                = new stdClass();
			$info->name          = $remote['name'] ?? $name;
			$info->slug          = $slug;
			$info->version       = $remote['version'];
			$info->author        = '<a href="https://weblock.works/">WeBlock</a>';
			$info->homepage      = $remote['homepage'] ?? 'https://weblock.works/';
			$info->requires      = $remote['requires'] ?? '';
			$info->tested        = $remote['tested'] ?? '';
			$info->requires_php  = $remote['requires_php'] ?? '';
			$info->download_link = $remote['download_url'];
			$info->icons         = weblock_backup_migration_update_icons( $slug );
			$info->sections      = array(
				'changelog' => ! empty( $remote['changelog'] )
					? wp_kses_post( $remote['changelog'] )
					: '<p>変更履歴はありません。</p>',
			);
			return $info;
		},
		10,
		3
	);
}
}

/**
 * テーマ用: 自動更新チェックを初期化。
 *
 * @param string $slug       更新サーバーのプロダクトslug（例: 'kisaragi-theme'）。
 * @param string $theme_slug テーマフォルダ名（get_stylesheet() の値）。
 * @param string $version    現在のバージョン。
 */
if ( ! function_exists( 'weblock_backup_migration_theme_update_checker_init' ) ) {
function weblock_backup_migration_theme_update_checker_init( $slug, $theme_slug, $version ) {
	add_filter(
		'pre_set_site_transient_update_themes',
		function ( $transient ) use ( $slug, $theme_slug, $version ) {
			if ( ! is_object( $transient ) ) {
				return $transient;
			}
			$remote = weblock_backup_migration_update_fetch( $slug );
			if ( ! $remote ) {
				return $transient;
			}
			if ( version_compare( $remote['version'], $version, '<=' ) ) {
				// 最新版でも no_update に入れておくと、テーマ一覧に
				// 「自動更新を有効化」リンクが表示される（WP公式方式）。
				if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
					$transient->no_update = array();
				}
				$transient->no_update[ $theme_slug ] = array(
					'theme'       => $theme_slug,
					'new_version' => $version,
					'url'         => $remote['homepage'] ?? 'https://weblock.works/',
					'package'     => '',
				);
				return $transient;
			}
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}
			$transient->response[ $theme_slug ] = array(
				'theme'       => $theme_slug,
				'new_version' => $remote['version'],
				'url'         => $remote['homepage'] ?? 'https://weblock.works/',
				'package'     => $remote['download_url'],
			);
			return $transient;
		}
	);
}
}
