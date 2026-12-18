<?php
/**
 * 共通ヘルパー: 設定・保存先・セキュリティ・URL置換など。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * プラグイン設定を取得する。
 *
 * @return array
 */
function weblock_backup_migration_settings() {
	$defaults = array(
		'schedule'       => 'none', // none|daily|weekly|monthly
		'retention'      => 5,      // 保持するバックアップ数（0=無制限）
		'exclude_media'  => 0,      // uploads を除外
		'include_db'     => 1,
		'include_files'  => 1,
		'exclude_dirs'   => '',     // wp-content からの相対パス、1行1件
		'exclude_tables' => '',     // テーブル名、1行1件（末尾 * で前方一致）
	);
	$saved    = get_option( 'weblock_backup_migration_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( $defaults, $saved );
}

/**
 * バックアップ保存先ディレクトリ（末尾スラッシュ付き）。
 *
 * @return string
 */
function weblock_backup_migration_backup_dir() {
	$uploads = wp_upload_dir( null, false );
	$base    = ! empty( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR . '/uploads';
	return trailingslashit( $base ) . 'weblock-backups/';
}

/**
 * 保存先を作成し、直接アクセス遮断ファイルを用意する。
 *
 * @return bool
 */
function weblock_backup_migration_ensure_backup_dir() {
	$dir = weblock_backup_migration_backup_dir();
	if ( ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	if ( ! file_exists( $dir . 'index.html' ) ) {
		file_put_contents( $dir . 'index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( ! file_exists( $dir . '.htaccess' ) ) {
		file_put_contents( $dir . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n" ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . 'web.config' ) ) {
		file_put_contents( $dir . 'web.config', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n" ); // phpcs:ignore
	}
	return true;
}

/**
 * AJAX 共通チェック（管理者権限＋nonce）。失敗時は JSON エラーで終了。
 */
function weblock_backup_migration_ajax_guard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( '権限がありません。', 'weblock-backup-migration' ) ), 403 );
	}
	check_ajax_referer( 'weblock_backup_migration', 'nonce' );
}

/**
 * バックアップファイル名として安全か検証する。
 *
 * @param string $name ファイル名。
 * @return bool
 */
function weblock_backup_migration_is_backup_filename( $name ) {
	return (bool) preg_match( '/\Aweblock-(backup|import)-[A-Za-z0-9._-]+\.zip\z/', (string) $name )
		&& false === strpos( $name, '..' );
}

/**
 * バックアップ一覧を取得する（新しい順）。
 *
 * @return array[] 各要素: file, path, size, mtime, manifest(array|null)
 */
function weblock_backup_migration_list_backups() {
	weblock_backup_migration_ensure_backup_dir();
	$dir   = weblock_backup_migration_backup_dir();
	$files = glob( $dir . 'weblock-backup-*.zip' );
	if ( ! $files ) {
		return array();
	}
	$list = array();
	foreach ( $files as $path ) {
		$list[] = array(
			'file'     => basename( $path ),
			'path'     => $path,
			'size'     => (int) filesize( $path ),
			'mtime'    => (int) filemtime( $path ),
			'manifest' => weblock_backup_migration_read_manifest( $path ),
		);
	}
	usort(
		$list,
		static function ( $a, $b ) {
			return $b['mtime'] <=> $a['mtime'];
		}
	);
	return $list;
}

/**
 * zip 内の manifest.json を読む。
 *
 * @param string $zip_path zip のパス。
 * @return array|null
 */
function weblock_backup_migration_read_manifest( $zip_path ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return null;
	}
	$zip = new ZipArchive();
	if ( true !== $zip->open( $zip_path ) ) {
		return null;
	}
	$json = $zip->getFromName( 'manifest.json' );
	$zip->close();
	if ( false === $json ) {
		return null;
	}
	$data = json_decode( $json, true );
	return is_array( $data ) ? $data : null;
}

/**
 * 保持数を超えた古いバックアップを削除する。
 * 復元前バックアップ（type=pre-restore）も通常分として数える。
 */
function weblock_backup_migration_apply_retention() {
	$settings  = weblock_backup_migration_settings();
	$retention = (int) $settings['retention'];
	if ( $retention <= 0 ) {
		return;
	}
	$list = weblock_backup_migration_list_backups();
	foreach ( array_slice( $list, $retention ) as $old ) {
		@unlink( $old['path'] ); // phpcs:ignore
	}
}

/**
 * 除外ディレクトリ設定を相対パスの配列にする。
 *
 * @return string[] 例: array('uploads/cache', 'plugins/foo')
 */
function weblock_backup_migration_excluded_dirs() {
	$settings = weblock_backup_migration_settings();
	$dirs     = array( 'weblock-backups', 'uploads/weblock-backups', 'cache', 'upgrade' );
	if ( ! empty( $settings['exclude_media'] ) ) {
		$dirs[] = 'uploads';
	}
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $settings['exclude_dirs'] ) as $line ) {
		$line = trim( str_replace( '\\', '/', $line ), '/' );
		if ( '' !== $line ) {
			$dirs[] = $line;
		}
	}
	return array_values( array_unique( $dirs ) );
}

/**
 * wp-content からの相対パスが除外対象か。
 *
 * @param string $relative 例: uploads/2026/01/photo.jpg
 * @return bool
 */
function weblock_backup_migration_is_excluded_path( $relative ) {
	$relative = ltrim( str_replace( '\\', '/', $relative ), '/' );
	foreach ( weblock_backup_migration_excluded_dirs() as $dir ) {
		if ( $relative === $dir || 0 === strpos( $relative, $dir . '/' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * テーブルが除外設定に一致するか。
 *
 * @param string $table テーブル名。
 * @return bool
 */
function weblock_backup_migration_is_excluded_table( $table ) {
	$settings = weblock_backup_migration_settings();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $settings['exclude_tables'] ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( '*' === substr( $line, -1 ) ) {
			if ( 0 === strpos( $table, substr( $line, 0, -1 ) ) ) {
				return true;
			}
		} elseif ( $table === $line ) {
			return true;
		}
	}
	return false;
}

/**
 * ジョブ状態を保存する（transient、6時間）。
 *
 * @param string $job_id ジョブID。
 * @param array  $state  状態。
 */
function weblock_backup_migration_job_save( $job_id, $state ) {
	set_transient( 'weblock_backup_migration_job_' . $job_id, $state, 6 * HOUR_IN_SECONDS );
}

/**
 * ジョブ状態を取得する。
 *
 * @param string $job_id ジョブID。
 * @return array|null
 */
function weblock_backup_migration_job_get( $job_id ) {
	$state = get_transient( 'weblock_backup_migration_job_' . sanitize_key( $job_id ) );
	return is_array( $state ) ? $state : null;
}

/**
 * ジョブを終了し、ロックを解放する。
 *
 * @param string $job_id ジョブID。
 */
function weblock_backup_migration_job_delete( $job_id ) {
	delete_transient( 'weblock_backup_migration_job_' . sanitize_key( $job_id ) );
	$lock = get_option( 'weblock_backup_migration_job_lock' );
	if ( is_array( $lock ) && ( $lock['job'] ?? '' ) === $job_id ) {
		delete_option( 'weblock_backup_migration_job_lock' );
	}
}

/**
 * ジョブロックを取得する。同時実行を防ぐ。
 *
 * @param string $job_id ジョブID。
 * @return bool 取得できたら true。
 */
function weblock_backup_migration_job_lock( $job_id ) {
	$lock = get_option( 'weblock_backup_migration_job_lock' );
	if ( is_array( $lock ) && ! empty( $lock['time'] ) && time() - (int) $lock['time'] < 30 * MINUTE_IN_SECONDS ) {
		return false;
	}
	update_option(
		'weblock_backup_migration_job_lock',
		array(
			'job'  => $job_id,
			'time' => time(),
		),
		false
	);
	return true;
}

/**
 * ディレクトリを再帰削除する（作業用フォルダ専用）。
 *
 * @param string $dir パス。
 */
function weblock_backup_migration_rmdir_recursive( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$items = scandir( $dir );
	foreach ( $items as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}
		$path = $dir . '/' . $item;
		if ( is_dir( $path ) && ! is_link( $path ) ) {
			weblock_backup_migration_rmdir_recursive( $path );
		} else {
			@unlink( $path ); // phpcs:ignore
		}
	}
	@rmdir( $dir ); // phpcs:ignore
}

/**
 * シリアライズを壊さずに文字列内の URL を置換する。
 *
 * @param mixed  $data 値。
 * @param string $from 旧URL。
 * @param string $to   新URL。
 * @return mixed
 */
function weblock_backup_migration_replace_url_value( $data, $from, $to ) {
	if ( is_string( $data ) ) {
		$unserialized = @unserialize( trim( $data ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.PHP.DiscouragedPHPFunctions
		if ( false !== $unserialized || 'b:0;' === trim( $data ) ) {
			return serialize( weblock_backup_migration_replace_url_value( $unserialized, $from, $to ) ); // phpcs:ignore
		}
		return str_replace( $from, $to, $data );
	}
	if ( is_array( $data ) ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			$new_key         = is_string( $key ) ? str_replace( $from, $to, $key ) : $key;
			$out[ $new_key ] = weblock_backup_migration_replace_url_value( $value, $from, $to );
		}
		return $out;
	}
	if ( is_object( $data ) ) {
		foreach ( get_object_vars( $data ) as $key => $value ) {
			$data->$key = weblock_backup_migration_replace_url_value( $value, $from, $to );
		}
		return $data;
	}
	return $data;
}

/**
 * バイト数を読みやすくする。
 *
 * @param int $bytes バイト数。
 * @return string
 */
function weblock_backup_migration_format_bytes( $bytes ) {
	return size_format( max( 0, (int) $bytes ), 1 );
}
