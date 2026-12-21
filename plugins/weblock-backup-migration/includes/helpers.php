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
 * バックアップ保存先の候補ディレクトリ（末尾スラッシュ付き、新規保存先が先頭）。
 *
 * wp_upload_dir() の basedir は upload_path 設定やフィルター、マルチサイトの
 * ブログ切り替えなどで変わり得る。解決先が変わっただけで既存バックアップが
 * 一覧から消えて見えないよう、標準の wp-content/uploads 配下も常に探索する。
 *
 * @return string[]
 */
function weblock_backup_migration_backup_dirs() {
	$dirs = array(
		weblock_backup_migration_backup_dir(),
		trailingslashit( WP_CONTENT_DIR ) . 'uploads/weblock-backups/',
	);
	$unique = array();
	foreach ( $dirs as $dir ) {
		$key = rtrim( str_replace( '\\', '/', $dir ), '/' );
		if ( ! isset( $unique[ $key ] ) ) {
			$unique[ $key ] = $dir;
		}
	}
	return array_values( $unique );
}

/**
 * ファイル名からバックアップの実パスを探す（候補ディレクトリを順に確認）。
 *
 * @param string $file ファイル名。
 * @return string|null 見つからなければ null。
 */
function weblock_backup_migration_find_backup_file( $file ) {
	if ( ! weblock_backup_migration_is_backup_filename( $file ) ) {
		return null;
	}
	foreach ( weblock_backup_migration_backup_dirs() as $dir ) {
		$path = $dir . $file;
		if ( is_file( $path ) ) {
			return $path;
		}
	}
	return null;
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
	$list = array();
	$seen = array();
	foreach ( weblock_backup_migration_backup_dirs() as $dir ) {
		if ( ! is_dir( $dir ) ) {
			continue;
		}
		// glob はパスに [ ] 等を含むと失敗するため scandir で列挙する。
		$entries = scandir( $dir );
		if ( false === $entries ) {
			continue;
		}
		foreach ( $entries as $entry ) {
			if ( ! preg_match( '/\Aweblock-backup-[A-Za-z0-9._-]+\.zip\z/', $entry ) ) {
				continue;
			}
			$path = $dir . $entry;
			if ( ! is_file( $path ) ) {
				continue;
			}
			$real = realpath( $path );
			$key  = $real ? $real : $path;
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			// manifest が読めない旧バックアップも除外せず一覧に出す。
			$list[] = array(
				'file'     => $entry,
				'path'     => $path,
				'size'     => (int) filesize( $path ),
				'mtime'    => (int) filemtime( $path ),
				'manifest' => weblock_backup_migration_read_manifest( $path ),
			);
		}
	}
	if ( ! $list ) {
		return array();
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
	// 最新の1件は保持数がどう設定されていても絶対に消さない。
	$targets = array_slice( $list, max( 1, $retention ) );
	foreach ( $targets as $old ) {
		if ( @unlink( $old['path'] ) ) { // phpcs:ignore
			// 後から追跡できるよう削除ログを残す（直近20件）。
			$log   = get_option( 'weblock_backup_migration_retention_log', array() );
			$log   = is_array( $log ) ? $log : array();
			$log[] = array(
				'file'      => $old['file'],
				'path'      => $old['path'],
				'retention' => $retention,
				'deleted_at' => gmdate( 'c' ),
			);
			update_option( 'weblock_backup_migration_retention_log', array_slice( $log, -20 ), false );
		}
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
 * ジョブ状態・ロックのファイル保存先（末尾スラッシュ付き）。
 *
 * 復元ではDB（options/transient）が上書きされるため、ジョブ状態を
 * transient だけに置くと、DB復元の途中で状態が消えて継続できなくなる。
 * WP_CONTENT_DIR 基準の固定パスにファイルでも保存し、DBに依存させない。
 * （upload_path 設定の変化にも影響されない。）
 *
 * @return string
 */
function weblock_backup_migration_job_state_dir() {
	return trailingslashit( WP_CONTENT_DIR ) . 'uploads/weblock-backups/.jobs/';
}

/**
 * ジョブ状態保存先を用意する（直接アクセス遮断付き）。
 *
 * @return bool
 */
function weblock_backup_migration_ensure_job_state_dir() {
	$dir = weblock_backup_migration_job_state_dir();
	if ( ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	if ( ! file_exists( $dir . 'index.html' ) ) {
		file_put_contents( $dir . 'index.html', '' ); // phpcs:ignore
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
 * ジョブ状態ファイルのパス。
 *
 * @param string $job_id ジョブID。
 * @return string
 */
function weblock_backup_migration_job_state_file( $job_id ) {
	return weblock_backup_migration_job_state_dir() . 'job-' . weblock_backup_migration_job_id_normalize( $job_id ) . '.dat';
}

/**
 * ロックファイルのパス。
 *
 * @return string
 */
function weblock_backup_migration_job_lock_file() {
	return weblock_backup_migration_job_state_dir() . 'lock.dat';
}

/**
 * 値をファイルへ保存する（一時ファイル経由で原子的に置き換える）。
 *
 * @param string $path  パス。
 * @param mixed  $value 値。
 * @return bool
 */
function weblock_backup_migration_write_state_file( $path, $value ) {
	if ( ! weblock_backup_migration_ensure_job_state_dir() ) {
		return false;
	}
	$tmp = $path . '.tmp-' . wp_generate_password( 6, false );
	if ( false === file_put_contents( $tmp, serialize( $value ) ) ) { // phpcs:ignore
		return false;
	}
	if ( ! @rename( $tmp, $path ) ) { // phpcs:ignore
		@unlink( $tmp ); // phpcs:ignore
		return false;
	}
	return true;
}

/**
 * 状態ファイルを読む。
 *
 * @param string $path パス。
 * @return mixed|null 読めなければ null。
 */
function weblock_backup_migration_read_state_file( $path ) {
	if ( ! is_file( $path ) ) {
		return null;
	}
	$raw = @file_get_contents( $path ); // phpcs:ignore
	if ( false === $raw || '' === $raw ) {
		return null;
	}
	$value = @unserialize( $raw, array( 'allowed_classes' => false ) ); // phpcs:ignore
	return false === $value ? null : $value;
}

/**
 * ロックの生値を読む（ファイル優先、無ければ option）。
 *
 * @return mixed
 */
function weblock_backup_migration_job_lock_raw() {
	$from_file = weblock_backup_migration_read_state_file( weblock_backup_migration_job_lock_file() );
	if ( is_array( $from_file ) && ! empty( $from_file['job'] ) ) {
		return $from_file;
	}
	return get_option( 'weblock_backup_migration_job_lock' );
}

/**
 * ロックをファイルと option の両方へ書く。
 *
 * @param array $lock ロック情報。
 */
function weblock_backup_migration_job_lock_write( $lock ) {
	weblock_backup_migration_write_state_file( weblock_backup_migration_job_lock_file(), $lock );
	update_option( 'weblock_backup_migration_job_lock', $lock, false );
}

/**
 * ロックをファイルと option の両方から消す。
 */
function weblock_backup_migration_job_lock_clear() {
	$file = weblock_backup_migration_job_lock_file();
	if ( is_file( $file ) ) {
		@unlink( $file ); // phpcs:ignore
	}
	delete_option( 'weblock_backup_migration_job_lock' );
}

/**
 * エラーをログファイルへ残す（原因調査用。秘密情報は書かない）。
 *
 * @param string $context 段階・処理名。
 * @param string $message エラー内容。
 */
function weblock_backup_migration_log_error( $context, $message ) {
	if ( ! weblock_backup_migration_ensure_job_state_dir() ) {
		return;
	}
	$line = gmdate( 'Y-m-d H:i:s' ) . ' UTC [' . $context . '] ' . $message . "\n";
	@file_put_contents( weblock_backup_migration_job_state_dir() . 'error.log', $line, FILE_APPEND ); // phpcs:ignore
}

/**
 * php.ini のサイズ表記（512M 等）をバイト数にする。
 *
 * @param string $value ini 値。
 * @return int バイト数。無制限は PHP_INT_MAX。
 */
function weblock_backup_migration_ini_bytes( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value || '-1' === $value || '0' === $value ) {
		return PHP_INT_MAX;
	}
	$unit   = strtolower( substr( $value, -1 ) );
	$number = (float) $value;
	$mult   = array(
		'g' => 1024 * 1024 * 1024,
		'm' => 1024 * 1024,
		'k' => 1024,
	);
	return (int) ( $number * ( $mult[ $unit ] ?? 1 ) );
}

/**
 * 実際にアップロードできる上限（バイト）。
 *
 * wp_max_upload_size() はフィルターで大きく見せかけられるが、
 * PHP の upload_max_filesize / post_max_size を超えると $_POST 自体が
 * 空になり、原因不明のエラーになる。実効上限はその最小値。
 *
 * @return int
 */
function weblock_backup_migration_effective_upload_limit() {
	$limit = (int) wp_max_upload_size();
	foreach ( array( 'upload_max_filesize', 'post_max_size' ) as $key ) {
		$ini = weblock_backup_migration_ini_bytes( ini_get( $key ) );
		if ( $ini > 0 && $ini < $limit ) {
			$limit = $ini;
		}
	}
	return $limit;
}

/**
 * ジョブの段階を日本語ラベルにする（エラー表示用）。
 *
 * @param string $kind  backup|restore。
 * @param string $phase 段階。
 * @return string
 */
function weblock_backup_migration_phase_label( $kind, $phase ) {
	$labels = array(
		'prebackup' => __( '復元前のバックアップ作成', 'weblock-backup-migration' ),
		'extract'   => __( 'バックアップzipの展開', 'weblock-backup-migration' ),
		'files'     => __( 'ファイル（wp-content）の展開', 'weblock-backup-migration' ),
		'db'        => 'restore' === $kind
			? __( 'データベースの復元', 'weblock-backup-migration' )
			: __( 'データベースの書き出し', 'weblock-backup-migration' ),
		'scan'      => __( 'ファイル一覧の作成', 'weblock-backup-migration' ),
		'zip'       => __( 'zipへの格納', 'weblock-backup-migration' ),
		'url'       => __( 'URLの置換', 'weblock-backup-migration' ),
		'finalize'  => __( '仕上げ', 'weblock-backup-migration' ),
	);
	return $labels[ $phase ] ?? (string) $phase;
}

/**
 * ロックだけを解放する（ジョブ状態は残す）。
 *
 * 復元が途中でエラーになった場合、状態を消すと再開できなくなるため、
 * ロックのみ解放して中断ジョブとして残す。ファイル基準なので
 * DB上書き後でも確実に解放できる。
 *
 * @param string $job_id ジョブID。
 */
function weblock_backup_migration_job_lock_release_only( $job_id ) {
	$job_id = weblock_backup_migration_job_id_normalize( $job_id );
	$lock   = weblock_backup_migration_job_lock_normalize( weblock_backup_migration_job_lock_raw() );
	if ( $lock && $lock['job'] === $job_id ) {
		weblock_backup_migration_job_lock_clear();
	}
}

/**
 * ジョブをエラー中断として記録し、ロックを解放する（再開可能にする）。
 *
 * @param array  $state   ジョブ状態。
 * @param string $message エラー内容。
 * @return array 更新後の状態。
 */
function weblock_backup_migration_job_mark_error( $state, $message ) {
	if ( ! is_array( $state ) || empty( $state['job_id'] ) ) {
		return $state;
	}
	if ( 'error' !== ( $state['phase'] ?? '' ) ) {
		$state['phase_before_error'] = $state['phase'] ?? '';
	}
	// DB上書きが始まった後のエラー・強制終了・期限切れでは、再開されなくても
	// このサイトのユーザーがログインできるよう、この時点で保持ユーザーを復活させる。
	if ( 'restore' === ( $state['kind'] ?? '' )
		&& in_array( $state['phase_before_error'] ?? '', array( 'db', 'url', 'finalize' ), true )
		&& ( ! empty( $state['keep_users'] ) || ! empty( $state['keep_admin'] ) )
		&& function_exists( 'weblock_backup_migration_restore_apply_kept_users' ) ) {
		try {
			weblock_backup_migration_restore_apply_kept_users( $state );
		} catch ( Throwable $e ) { // phpcs:ignore
			weblock_backup_migration_log_error( 'restore:keep_users', $e->getMessage() );
		}
	}
	$state['phase']         = 'error';
	$state['error_message'] = (string) $message;
	$state['error_at']      = time();
	// 状態ファイルへ直接書く（job_save の touch でロックが復活しないように）。
	weblock_backup_migration_write_state_file( weblock_backup_migration_job_state_file( $state['job_id'] ), $state );
	set_transient( 'weblock_backup_migration_job_' . weblock_backup_migration_job_id_normalize( $state['job_id'] ), $state, 6 * HOUR_IN_SECONDS );
	if ( ! empty( $state['prebackup']['job_id'] ) ) {
		$inner_file = weblock_backup_migration_job_state_file( $state['prebackup']['job_id'] );
		if ( is_file( $inner_file ) ) {
			@unlink( $inner_file ); // phpcs:ignore
		}
		delete_transient( 'weblock_backup_migration_job_' . weblock_backup_migration_job_id_normalize( $state['prebackup']['job_id'] ) );
	}
	weblock_backup_migration_job_lock_release_only( $state['job_id'] );
	weblock_backup_migration_log_error(
		( $state['kind'] ?? 'job' ) . ':' . ( $state['phase_before_error'] ?? '' ),
		(string) $message
	);
	return $state;
}

/**
 * 中断したジョブ（エラー停止・期限切れ）を探す。再開／破棄の案内用。
 *
 * @return array|null 最新の中断ジョブ状態。無ければ null。
 */
function weblock_backup_migration_job_find_interrupted() {
	$dir = weblock_backup_migration_job_state_dir();
	if ( ! is_dir( $dir ) ) {
		return null;
	}
	$lock  = weblock_backup_migration_job_lock_normalize( weblock_backup_migration_job_lock_raw() );
	$found = null;
	foreach ( (array) scandir( $dir ) as $entry ) {
		if ( ! preg_match( '/\Ajob-[a-z0-9_-]+\.dat\z/', $entry ) ) {
			continue;
		}
		$state = weblock_backup_migration_read_state_file( $dir . $entry );
		if ( ! is_array( $state ) || empty( $state['job_id'] ) ) {
			continue;
		}
		// 実行中（ロック保持中）のジョブは中断ではない。
		if ( $lock && $lock['job'] === weblock_backup_migration_job_id_normalize( $state['job_id'] )
			&& time() < $lock['expires'] && 'error' !== ( $state['phase'] ?? '' ) ) {
			continue;
		}
		if ( 'done' === ( $state['phase'] ?? '' ) ) {
			continue;
		}
		// 復元前バックアップの内側ジョブは外側の復元ジョブが管理する。
		if ( 'pre-restore' === ( $state['origin'] ?? '' ) ) {
			continue;
		}
		if ( null === $found || (int) ( $state['started'] ?? 0 ) > (int) ( $found['started'] ?? 0 ) ) {
			$found = $state;
		}
	}
	return $found;
}

/**
 * ジョブロックの有効期限（秒）。最終進捗からこの時間が過ぎたら自動解放する。
 *
 * @return int
 */
function weblock_backup_migration_job_lock_ttl() {
	return 30 * MINUTE_IN_SECONDS;
}

/**
 * ジョブIDを正規化する。
 *
 * ジョブIDは AJAX 経由で sanitize_key() を通って戻ってくるため、大文字を
 * 含むIDだと保存時（大文字混じり）と完了時（小文字化済み）で文字列比較が
 * 一致せず、ロック解放・期限延長が空振りしてロックだけが残り続ける。
 * 保存・比較・transient名のすべてでこの正規形に統一する。
 *
 * @param string $job_id ジョブID。
 * @return string 正規化したジョブID。
 */
function weblock_backup_migration_job_id_normalize( $job_id ) {
	return sanitize_key( (string) $job_id );
}

/**
 * ロック情報を正規化する（旧形式 job/time のみにも対応）。
 *
 * @param mixed $lock 保存値。
 * @return array|null job/kind/started/updated/expires を持つ配列。無ければ null。
 */
function weblock_backup_migration_job_lock_normalize( $lock ) {
	if ( ! is_array( $lock ) || empty( $lock['job'] ) ) {
		return null;
	}
	$updated = (int) ( $lock['updated'] ?? $lock['time'] ?? 0 );
	$started = (int) ( $lock['started'] ?? $updated );
	if ( $updated <= 0 ) {
		$updated = $started;
	}
	return array(
		'job'     => weblock_backup_migration_job_id_normalize( $lock['job'] ),
		'kind'    => (string) ( $lock['kind'] ?? '' ),
		'started' => $started,
		'updated' => $updated,
		// time は旧形式との互換用（最終進捗時刻）。
		'time'    => $updated,
		'expires' => $updated > 0 ? $updated + weblock_backup_migration_job_lock_ttl() : 0,
	);
}

/**
 * ジョブ状態に紐づく作業フォルダを片付ける。
 *
 * @param array|null $state ジョブ状態。
 */
function weblock_backup_migration_job_cleanup_state( $state ) {
	if ( ! is_array( $state ) ) {
		return;
	}
	if ( ! empty( $state['prebackup']['tmp_dir'] ) ) {
		weblock_backup_migration_rmdir_recursive( $state['prebackup']['tmp_dir'] );
	}
	if ( ! empty( $state['tmp_dir'] ) ) {
		weblock_backup_migration_rmdir_recursive( $state['tmp_dir'] );
	}
}

/**
 * 現在のジョブロック情報を返す。期限切れなら自動解放して null を返す。
 *
 * @param bool $auto_release 期限切れを自動解放するか。
 * @return array|null
 */
function weblock_backup_migration_job_lock_info( $auto_release = true ) {
	$raw  = weblock_backup_migration_job_lock_raw();
	$lock = weblock_backup_migration_job_lock_normalize( $raw );
	if ( ! $lock ) {
		return null;
	}
	if ( $auto_release ) {
		$state   = weblock_backup_migration_job_get( $lock['job'] );
		$expired = ( $lock['expires'] <= 0 || time() >= $lock['expires'] );
		// 完了済みジョブのロックは即掃除する（完了処理で解放し損ねた場合の保険）。
		$done = is_array( $state ) && 'done' === ( $state['phase'] ?? '' );
		// 旧バージョンの大文字混じりIDのロックで、ジョブ状態が既に無いものは
		// 完了・エラー時に解放し損ねた残留ロックなので掃除する。
		// （新規IDは小文字のみで発行し、開始直後で状態未保存の間も消さない。）
		$legacy_stuck = ! is_array( $state )
			&& is_array( $raw )
			&& isset( $raw['job'] )
			&& (string) $raw['job'] !== weblock_backup_migration_job_id_normalize( $raw['job'] );
		if ( $expired || $done || $legacy_stuck ) {
			if ( $done || $legacy_stuck || ! is_array( $state ) ) {
				weblock_backup_migration_job_cleanup_state( $state );
				weblock_backup_migration_job_delete( $lock['job'] );
			} elseif ( 'restore' === ( $state['kind'] ?? '' ) ) {
				// 期限切れで止まった復元は消さず、中断として残して再開できるようにする。
				weblock_backup_migration_job_mark_error(
					$state,
					__( '処理が途中で止まりました（ブラウザを閉じた、または通信が切れた可能性があります）。', 'weblock-backup-migration' )
				);
			} else {
				weblock_backup_migration_job_cleanup_state( $state );
				weblock_backup_migration_job_delete( $lock['job'] );
			}
			return null;
		}
	}
	return $lock;
}

/**
 * ジョブ状態を保存する（transient、6時間）。保存のたびにロック期限を延長する。
 *
 * @param string $job_id ジョブID。
 * @param array  $state  状態。
 */
function weblock_backup_migration_job_save( $job_id, $state ) {
	$job_id = weblock_backup_migration_job_id_normalize( $job_id );
	if ( is_array( $state ) && isset( $state['job_id'] ) ) {
		$state['job_id'] = $job_id;
	}
	// DB復元で transient が消えても継続できるよう、ファイルにも保存する。
	weblock_backup_migration_write_state_file( weblock_backup_migration_job_state_file( $job_id ), $state );
	set_transient( 'weblock_backup_migration_job_' . $job_id, $state, 6 * HOUR_IN_SECONDS );
	weblock_backup_migration_job_touch( $job_id );
}

/**
 * ジョブ状態を取得する。
 *
 * @param string $job_id ジョブID。
 * @return array|null
 */
function weblock_backup_migration_job_get( $job_id ) {
	$state = weblock_backup_migration_read_state_file( weblock_backup_migration_job_state_file( $job_id ) );
	if ( is_array( $state ) ) {
		return $state;
	}
	$state = get_transient( 'weblock_backup_migration_job_' . weblock_backup_migration_job_id_normalize( $job_id ) );
	return is_array( $state ) ? $state : null;
}

/**
 * ロックの最終進捗時刻を更新し、有効期限を延長する。
 *
 * @param string $job_id ジョブID。
 */
function weblock_backup_migration_job_touch( $job_id ) {
	$job_id = weblock_backup_migration_job_id_normalize( $job_id );
	$lock = weblock_backup_migration_job_lock_normalize( weblock_backup_migration_job_lock_raw() );
	if ( ! $lock || $lock['job'] !== $job_id ) {
		return;
	}
	$lock['updated'] = time();
	$lock['time']    = $lock['updated'];
	$lock['expires'] = $lock['updated'] + weblock_backup_migration_job_lock_ttl();
	weblock_backup_migration_job_lock_write( $lock );
}

/**
 * ジョブを終了し、ロックを解放する。
 *
 * @param string $job_id ジョブID。
 */
function weblock_backup_migration_job_delete( $job_id ) {
	$job_id = weblock_backup_migration_job_id_normalize( $job_id );
	$file   = weblock_backup_migration_job_state_file( $job_id );
	if ( is_file( $file ) ) {
		@unlink( $file ); // phpcs:ignore
	}
	delete_transient( 'weblock_backup_migration_job_' . $job_id );
	$lock = weblock_backup_migration_job_lock_normalize( weblock_backup_migration_job_lock_raw() );
	if ( $lock && $lock['job'] === $job_id ) {
		weblock_backup_migration_job_lock_clear();
	}
}

/**
 * 実行中ジョブを強制終了し、ロックを解放する。
 *
 * @return array|null 解放したロック情報。無ければ null。
 */
function weblock_backup_migration_job_force_release() {
	$lock = weblock_backup_migration_job_lock_normalize( weblock_backup_migration_job_lock_raw() );
	if ( ! $lock ) {
		return null;
	}
	$state = weblock_backup_migration_job_get( $lock['job'] );
	if ( is_array( $state ) && 'restore' === ( $state['kind'] ?? '' ) && 'done' !== ( $state['phase'] ?? '' ) ) {
		// 復元の強制終了は中断として残し、続きから再開できるようにする。
		weblock_backup_migration_job_mark_error(
			$state,
			__( '実行中ジョブが強制終了されました。', 'weblock-backup-migration' )
		);
	} else {
		weblock_backup_migration_job_cleanup_state( $state );
		weblock_backup_migration_job_delete( $lock['job'] );
	}
	return $lock;
}

/**
 * 致命的エラーで処理が落ちてもロックが残らないよう、シャットダウン時に解放する。
 *
 * @param string $job_id ジョブID。
 */
function weblock_backup_migration_job_register_shutdown_release( $job_id ) {
	register_shutdown_function(
		static function () use ( $job_id ) {
			$error = error_get_last();
			if ( ! $error || ! in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ), true ) ) {
				return;
			}
			$state = weblock_backup_migration_job_get( $job_id );
			if ( is_array( $state ) && 'done' !== ( $state['phase'] ?? '' ) ) {
				weblock_backup_migration_job_mark_error(
					$state,
					sprintf(
						/* translators: %s: PHP error message */
						__( 'サーバー側で致命的なエラーが発生しました: %s', 'weblock-backup-migration' ),
						$error['message'] ?? ''
					)
				);
			} else {
				weblock_backup_migration_job_delete( $job_id );
			}
		}
	);
}

/**
 * ロック中エラーの文言（開始・最終進捗・自動解放時刻付き）。
 *
 * @return string
 */
function weblock_backup_migration_job_locked_message() {
	$lock = weblock_backup_migration_job_lock_info();
	if ( ! $lock ) {
		return __( '別のバックアップ／復元が実行中です。完了してから再度お試しください。', 'weblock-backup-migration' );
	}
	return sprintf(
		/* translators: 1: start datetime, 2: last progress datetime, 3: auto-release datetime */
		__( '別のバックアップ／復元が実行中です（開始: %1$s / 最終進捗: %2$s）。進捗が止まっている場合は、%3$s に自動解放されます。管理画面の「実行中ジョブを強制終了」から今すぐ解除することもできます。', 'weblock-backup-migration' ),
		wp_date( 'Y-m-d H:i', $lock['started'] ),
		wp_date( 'Y-m-d H:i', $lock['updated'] ),
		wp_date( 'Y-m-d H:i', $lock['expires'] )
	);
}

/**
 * ジョブロックを取得する。同時実行を防ぐ。期限切れロックは自動解放する。
 *
 * @param string $job_id ジョブID。
 * @param string $kind   backup|restore。
 * @return bool 取得できたら true。
 */
function weblock_backup_migration_job_lock( $job_id, $kind = '' ) {
	$job_id = weblock_backup_migration_job_id_normalize( $job_id );
	if ( weblock_backup_migration_job_lock_info() ) {
		return false;
	}
	$now = time();
	weblock_backup_migration_job_lock_write(
		array(
			'job'     => $job_id,
			'kind'    => $kind,
			'started' => $now,
			'updated' => $now,
			'time'    => $now,
			'expires' => $now + weblock_backup_migration_job_lock_ttl(),
		)
	);
	return true;
}

/**
 * ディレクトリを再帰削除する（作業用フォルダ専用）。
 *
 * @param string $dir パス。
 */
function weblock_backup_migration_rmdir_recursive( $dir, $is_child = false ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	// 作業用フォルダ（.tmp-）以外は再帰削除しない。バックアップ保存先自体を
	// 誤って渡されても既存バックアップを消さないためのガード。
	$base = basename( rtrim( str_replace( '\\', '/', (string) $dir ), '/' ) );
	if ( ! $is_child && 0 !== strpos( $base, '.tmp-' ) ) {
		return;
	}
	$items = scandir( $dir );
	foreach ( $items as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}
		$path = $dir . '/' . $item;
		if ( is_dir( $path ) && ! is_link( $path ) ) {
			weblock_backup_migration_rmdir_recursive( $path, true );
		} else {
			@unlink( $path ); // phpcs:ignore
		}
	}
	@rmdir( $dir ); // phpcs:ignore
}

/**
 * URLを比較・置換用の基準形（末尾スラッシュなし）に正規化する。
 *
 * @param string $url URL。
 * @return string 正規化したURL。不正な場合は空文字。
 */
function weblock_backup_migration_normalize_url_base( $url ) {
	$url   = trim( (string) $url );
	$parts = parse_url( $url );
	if ( ! $parts || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return '';
	}
	$scheme = strtolower( $parts['scheme'] );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] );
	$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
	$path = isset( $parts['path'] ) ? rtrim( $parts['path'], '/' ) : '';
	return $scheme . '://' . $host . $port . $path;
}

/**
 * URL置換ペア（表記ゆれ込み）を組み立てる。
 *
 * http/https・www有無・プロトコル相対・エスケープ形式（https:\/\/）の
 * 各表記を、移行先URLの表記へ寄せる。長い旧URLから先に置換できるよう
 * 旧URLの長い順に並べる。
 *
 * @param array $map 旧URL => 新URL の対応表。
 * @return array[] 各要素: from, to, pattern（境界チェック付き正規表現）, needle（ホスト名）
 */
function weblock_backup_migration_build_url_pairs( $map ) {
	$pairs = array();
	$seen  = array();
	foreach ( (array) $map as $old => $new ) {
		$old = weblock_backup_migration_normalize_url_base( $old );
		$new = weblock_backup_migration_normalize_url_base( $new );
		if ( '' === $old || '' === $new || $old === $new ) {
			continue;
		}
		$old_parts = parse_url( $old );
		$new_parts = parse_url( $new );
		$old_path  = $old_parts['path'] ?? '';
		$old_port  = isset( $old_parts['port'] ) ? ':' . (int) $old_parts['port'] : '';

		$hosts = array( $old_parts['host'] );
		if ( 0 === strpos( $old_parts['host'], 'www.' ) ) {
			$hosts[] = substr( $old_parts['host'], 4 );
		} else {
			$hosts[] = 'www.' . $old_parts['host'];
		}

		// [旧表記の接頭辞, 新表記の接頭辞, 旧パス, 新パス] の組み合わせ。
		$variants = array();
		foreach ( array( 'http', 'https' ) as $scheme ) {
			foreach ( $hosts as $host ) {
				$variants[] = array( $scheme . '://' . $host . $old_port, $new, $old_path, '' );
			}
		}
		$new_authority = '//' . $new_parts['host'] . ( isset( $new_parts['port'] ) ? ':' . (int) $new_parts['port'] : '' ) . ( $new_parts['path'] ?? '' );
		foreach ( $hosts as $host ) {
			$variants[] = array( '//' . $host . $old_port, $new_authority, $old_path, '' );
		}

		foreach ( $variants as $variant ) {
			list( $from_prefix, $to, $from_path ) = $variant;
			$from = $from_prefix . $from_path;
			// 通常表記とエスケープ表記（JSON等）の両方を用意する。
			foreach ( array( false, true ) as $escaped ) {
				$f = $escaped ? str_replace( '/', '\\/', $from ) : $from;
				$t = $escaped ? str_replace( '/', '\\/', $to ) : $to;
				if ( isset( $seen[ $f ] ) ) {
					continue;
				}
				$seen[ $f ] = true;
				// スキームとホストは大文字小文字を区別せず、パスは区別する。
				$prefix = $escaped ? str_replace( '/', '\\/', $from_prefix ) : $from_prefix;
				$path   = $escaped ? str_replace( '/', '\\/', $from_path ) : $from_path;
				// 直後が別ホスト・別パスの続き（. - _ 英数字 @ : % 等）なら置換しない。
				$pattern = '/' . preg_quote( $prefix, '/' ) . '(?-i:' . preg_quote( $path, '/' ) . ')(?![A-Za-z0-9._~%:@-])/i';
				$pairs[] = array(
					'from'    => $f,
					'to'      => $t,
					'pattern' => $pattern,
					// www有無どちらの表記でも事前判定に引っかかるよう、wwwなしを針にする。
					'needle'  => 0 === strpos( $old_parts['host'], 'www.' ) ? substr( $old_parts['host'], 4 ) : $old_parts['host'],
				);
			}
		}
	}
	usort(
		$pairs,
		static function ( $a, $b ) {
			return strlen( $b['from'] ) <=> strlen( $a['from'] );
		}
	);
	return $pairs;
}

/**
 * 文字列が旧URLのホスト名を含むか（置換対象の事前判定）。
 *
 * @param string $value 値。
 * @param array  $pairs 置換ペア。
 * @return bool
 */
function weblock_backup_migration_value_contains_old_host( $value, $pairs ) {
	foreach ( $pairs as $pair ) {
		if ( false !== stripos( $value, $pair['needle'] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * プレーンな文字列内のURLを置換ペアで置き換える。
 *
 * @param string   $value 文字列。
 * @param array    $pairs 置換ペア。
 * @param int|null $count 置換件数（参照渡し、加算される）。
 * @return string
 */
function weblock_backup_migration_replace_url_in_string( $value, $pairs, &$count = null ) {
	foreach ( $pairs as $pair ) {
		$replaced = 0;
		$value    = preg_replace_callback(
			$pair['pattern'],
			static function () use ( $pair ) {
				return $pair['to'];
			},
			$value,
			-1,
			$replaced
		);
		if ( null !== $count ) {
			$count += $replaced;
		}
	}
	return $value;
}

/**
 * 文字列がシリアライズ形式に見えるか判定する。
 *
 * @param string $value 文字列。
 * @return bool
 */
function weblock_backup_migration_looks_serialized( $value ) {
	$value = trim( $value );
	if ( 'N;' === $value ) {
		return true;
	}
	if ( strlen( $value ) < 4 || ':' !== $value[1] ) {
		return false;
	}
	$token = $value[0];
	if ( 's' === $token ) {
		return (bool) preg_match( '/\As:[0-9]+:".*";\z/s', $value );
	}
	if ( in_array( $token, array( 'a', 'O', 'E' ), true ) ) {
		return (bool) preg_match( '/\A' . $token . ':[0-9]+:.*[;}]\z/s', $value );
	}
	if ( in_array( $token, array( 'b', 'i', 'd' ), true ) ) {
		return (bool) preg_match( '/\A' . $token . ':[0-9.E+-]+;\z/', $value );
	}
	return false;
}

/**
 * シリアライズを壊さずに値内の URL を置換する（ペア指定版）。
 *
 * シリアライズされた配列・オブジェクト（private/protectedプロパティ含む）・
 * 二重シリアライズまで再帰処理する。壊れたシリアライズデータは変更しない。
 *
 * @param mixed    $data  値。
 * @param array    $pairs 置換ペア。
 * @param int|null $count 置換件数（参照渡し、加算される）。
 * @param int      $depth 再帰の深さ。
 * @param array    $seen  処理済みオブジェクトID。
 * @return mixed
 */
function weblock_backup_migration_replace_url_pairs_value( $data, $pairs, &$count = null, $depth = 0, &$seen = array() ) {
	if ( ! $pairs || $depth > 64 ) {
		return $data;
	}
	if ( is_string( $data ) ) {
		if ( ! weblock_backup_migration_value_contains_old_host( $data, $pairs ) ) {
			return $data;
		}
		if ( weblock_backup_migration_looks_serialized( $data ) ) {
			$unserialized = @unserialize( trim( $data ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.PHP.DiscouragedPHPFunctions
			if ( false === $unserialized && 'b:0;' !== trim( $data ) ) {
				// 壊れたシリアライズは文字列長を壊す恐れがあるため触らない。
				return $data;
			}
			return serialize( weblock_backup_migration_replace_url_pairs_value( $unserialized, $pairs, $count, $depth + 1, $seen ) ); // phpcs:ignore
		}
		return weblock_backup_migration_replace_url_in_string( $data, $pairs, $count );
	}
	if ( is_array( $data ) ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			$new_key         = is_string( $key ) ? weblock_backup_migration_replace_url_in_string( $key, $pairs, $count ) : $key;
			$out[ $new_key ] = weblock_backup_migration_replace_url_pairs_value( $value, $pairs, $count, $depth + 1, $seen );
		}
		return $out;
	}
	if ( is_object( $data ) ) {
		if ( $data instanceof UnitEnum ) {
			return $data;
		}
		$id = spl_object_id( $data );
		if ( isset( $seen[ $id ] ) ) {
			return $data;
		}
		$seen[ $id ] = true;
		if ( $data instanceof __PHP_Incomplete_Class ) {
			// 未定義クラスのオブジェクトはプロパティを直接書き換えられないため、
			// シリアライズ表現を組み立て直して置換する（クラス名は保持）。
			$props      = (array) $data;
			$class_name = $props['__PHP_Incomplete_Class_Name'] ?? '__PHP_Incomplete_Class';
			unset( $props['__PHP_Incomplete_Class_Name'] );
			$body = '';
			foreach ( $props as $key => $value ) {
				$body .= serialize( (string) $key ); // phpcs:ignore
				$body .= serialize( weblock_backup_migration_replace_url_pairs_value( $value, $pairs, $count, $depth + 1, $seen ) ); // phpcs:ignore
			}
			$rebuilt = @unserialize( 'O:' . strlen( $class_name ) . ':"' . $class_name . '":' . count( $props ) . ':{' . $body . '}' ); // phpcs:ignore
			return false === $rebuilt ? $data : $rebuilt;
		}
		if ( $data instanceof ArrayObject || $data instanceof ArrayIterator ) {
			$data->exchangeArray( weblock_backup_migration_replace_url_pairs_value( $data->getArrayCopy(), $pairs, $count, $depth + 1, $seen ) );
		}
		$reflection = new ReflectionObject( $data );
		foreach ( $reflection->getProperties() as $prop ) {
			if ( $prop->isStatic() ) {
				continue;
			}
			$prop->setAccessible( true );
			if ( method_exists( $prop, 'isInitialized' ) && ! $prop->isInitialized( $data ) ) {
				continue;
			}
			$value = $prop->getValue( $data );
			$new   = weblock_backup_migration_replace_url_pairs_value( $value, $pairs, $count, $depth + 1, $seen );
			if ( $new !== $value && ! ( method_exists( $prop, 'isReadOnly' ) && $prop->isReadOnly() ) ) {
				$prop->setValue( $data, $new );
			}
		}
		// __PHP_Incomplete_Class など Reflection で拾えない公開プロパティ。
		foreach ( get_object_vars( $data ) as $key => $value ) {
			if ( ! $reflection->hasProperty( $key ) ) {
				$data->$key = weblock_backup_migration_replace_url_pairs_value( $value, $pairs, $count, $depth + 1, $seen );
			}
		}
		return $data;
	}
	return $data;
}

/**
 * シリアライズを壊さずに文字列内の URL を置換する。
 *
 * @param mixed    $data  値。
 * @param string   $from  旧URL。
 * @param string   $to    新URL。
 * @param int|null $count 置換件数（参照渡し、加算される）。
 * @return mixed
 */
function weblock_backup_migration_replace_url_value( $data, $from, $to, &$count = null ) {
	$pairs = weblock_backup_migration_build_url_pairs( array( $from => $to ) );
	$seen  = array();
	return weblock_backup_migration_replace_url_pairs_value( $data, $pairs, $count, 0, $seen );
}

/**
 * 壊れたプレースホルダエスケープ（{sha256}）のパターン。
 *
 * 旧バージョンはバックアップ作成時に $wpdb->_real_escape() を使っており、
 * % がすべて {64桁ハッシュ} に置換されたままダンプに書かれていた。
 * 復元しても戻らないため、既存データの修復にこのパターンを使う。
 *
 * @return string 正規表現。
 */
function weblock_backup_migration_placeholder_pattern() {
	return '/\{[0-9a-f]{64}\}/';
}

/**
 * 文字列内の壊れたプレースホルダエスケープを % に戻す。
 *
 * @param string   $value 文字列。
 * @param int|null $count 置換件数（参照渡し、加算される）。
 * @return string
 */
function weblock_backup_migration_repair_placeholder_in_string( $value, &$count = null ) {
	$replaced = 0;
	$value    = preg_replace( weblock_backup_migration_placeholder_pattern(), '%', (string) $value, -1, $replaced );
	if ( null !== $count ) {
		$count += $replaced;
	}
	return (string) $value;
}

/**
 * シリアライズを壊さずに値内の壊れたプレースホルダエスケープを % に戻す。
 *
 * @param mixed    $data  値。
 * @param int|null $count 置換件数（参照渡し、加算される）。
 * @param int      $depth 再帰の深さ。
 * @param array    $seen  処理済みオブジェクトID。
 * @return mixed
 */
function weblock_backup_migration_repair_placeholder_value( $data, &$count = null, $depth = 0, &$seen = array() ) {
	if ( $depth > 64 ) {
		return $data;
	}
	if ( is_string( $data ) ) {
		if ( ! preg_match( weblock_backup_migration_placeholder_pattern(), $data ) ) {
			return $data;
		}
		if ( weblock_backup_migration_looks_serialized( $data ) ) {
			$unserialized = @unserialize( trim( $data ) ); // phpcs:ignore
			if ( false === $unserialized && 'b:0;' !== trim( $data ) ) {
				// 壊れたシリアライズは、パターンを戻すと元の文字列長に
				// 戻る場合がある（ダンプ時に % が66文字化したため）。
				// 戻した結果が正しく読める場合だけ採用する。
				$repaired_count = 0;
				$repaired       = weblock_backup_migration_repair_placeholder_in_string( $data, $repaired_count );
				$check          = @unserialize( trim( $repaired ) ); // phpcs:ignore
				if ( false === $check && 'b:0;' !== trim( $repaired ) ) {
					return $data;
				}
				if ( null !== $count ) {
					$count += $repaired_count;
				}
				return $repaired;
			}
			return serialize( weblock_backup_migration_repair_placeholder_value( $unserialized, $count, $depth + 1, $seen ) ); // phpcs:ignore
		}
		return weblock_backup_migration_repair_placeholder_in_string( $data, $count );
	}
	if ( is_array( $data ) ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			$new_key         = is_string( $key ) ? weblock_backup_migration_repair_placeholder_in_string( $key, $count ) : $key;
			$out[ $new_key ] = weblock_backup_migration_repair_placeholder_value( $value, $count, $depth + 1, $seen );
		}
		return $out;
	}
	if ( is_object( $data ) ) {
		if ( $data instanceof UnitEnum ) {
			return $data;
		}
		$id = spl_object_id( $data );
		if ( isset( $seen[ $id ] ) ) {
			return $data;
		}
		$seen[ $id ] = true;
		if ( $data instanceof __PHP_Incomplete_Class ) {
			$props      = (array) $data;
			$class_name = $props['__PHP_Incomplete_Class_Name'] ?? '__PHP_Incomplete_Class';
			unset( $props['__PHP_Incomplete_Class_Name'] );
			$body = '';
			foreach ( $props as $key => $value ) {
				$body .= serialize( (string) $key ); // phpcs:ignore
				$body .= serialize( weblock_backup_migration_repair_placeholder_value( $value, $count, $depth + 1, $seen ) ); // phpcs:ignore
			}
			$rebuilt = @unserialize( 'O:' . strlen( $class_name ) . ':"' . $class_name . '":' . count( $props ) . ':{' . $body . '}' ); // phpcs:ignore
			return false === $rebuilt ? $data : $rebuilt;
		}
		if ( $data instanceof ArrayObject || $data instanceof ArrayIterator ) {
			$data->exchangeArray( weblock_backup_migration_repair_placeholder_value( $data->getArrayCopy(), $count, $depth + 1, $seen ) );
		}
		$reflection = new ReflectionObject( $data );
		foreach ( $reflection->getProperties() as $prop ) {
			if ( $prop->isStatic() ) {
				continue;
			}
			$prop->setAccessible( true );
			if ( method_exists( $prop, 'isInitialized' ) && ! $prop->isInitialized( $data ) ) {
				continue;
			}
			$value = $prop->getValue( $data );
			$new   = weblock_backup_migration_repair_placeholder_value( $value, $count, $depth + 1, $seen );
			if ( $new !== $value && ! ( method_exists( $prop, 'isReadOnly' ) && $prop->isReadOnly() ) ) {
				$prop->setValue( $data, $new );
			}
		}
		foreach ( get_object_vars( $data ) as $key => $value ) {
			if ( ! $reflection->hasProperty( $key ) ) {
				$data->$key = weblock_backup_migration_repair_placeholder_value( $value, $count, $depth + 1, $seen );
			}
		}
		return $data;
	}
	return $data;
}

/**
 * DB内の壊れたプレースホルダエスケープ（{sha256}）を % に一括修復する。
 *
 * 対象は現在のテーブル接頭辞のベーステーブル、テキスト系カラム。
 * 主キーとキー系カラム（option_name / meta_key）は触らない。
 * シリアライズデータは文字列長を壊さずに処理する。
 *
 * @param string[]|null $tables 対象テーブル名。null なら接頭辞配下すべて。
 * @return array{rows:int,replacements:int,tables:int}
 */
function weblock_backup_migration_repair_placeholder_escapes( $tables = null ) {
	global $wpdb;
	$result = array(
		'rows'         => 0,
		'replacements' => 0,
		'tables'       => 0,
	);
	$existing = array();
	foreach ( (array) $wpdb->get_results( "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'", ARRAY_N ) as $row ) { // phpcs:ignore
		$existing[ $row[0] ] = true;
	}
	if ( null === $tables ) {
		$tables = array();
		foreach ( array_keys( $existing ) as $name ) {
			if ( 0 === strpos( $name, $wpdb->prefix ) ) {
				$tables[] = $name;
			}
		}
	}
	foreach ( (array) $tables as $table ) {
		if ( ! isset( $existing[ $table ] ) ) {
			continue;
		}
		$columns = $wpdb->get_results( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore
		$pks     = array();
		$texts   = array();
		foreach ( (array) $columns as $col ) {
			if ( 'PRI' === $col->Key ) {
				$pks[] = $col->Field;
			}
		}
		foreach ( (array) $columns as $col ) {
			if ( in_array( $col->Field, $pks, true ) || in_array( $col->Field, array( 'option_name', 'meta_key' ), true ) ) {
				continue;
			}
			if ( preg_match( '/char|text|json|enum|set/i', $col->Type ) ) {
				$texts[] = $col->Field;
			}
		}
		if ( ! $texts ) {
			continue;
		}
		$result['tables']++;
		$select_cols = array_values( array_unique( array_merge( $pks, $texts ) ) );
		$order_cols  = $pks ? $pks : $select_cols;
		$offset      = 0;
		$limit       = 200;
		while ( true ) {
			$rows = $wpdb->get_results( // phpcs:ignore
				$wpdb->prepare(
					'SELECT `' . implode( '`, `', $select_cols ) . "` FROM `{$table}` ORDER BY `" . implode( '`, `', $order_cols ) . "` LIMIT %d OFFSET %d", // phpcs:ignore
					$limit,
					$offset
				),
				ARRAY_A
			);
			if ( ! $rows ) {
				break;
			}
			foreach ( $rows as $row ) {
				$updates = array();
				$count   = 0;
				foreach ( $texts as $col ) {
					$value = $row[ $col ] ?? null;
					if ( is_string( $value ) && preg_match( weblock_backup_migration_placeholder_pattern(), $value ) ) {
						$seen      = array();
						$new_value = weblock_backup_migration_repair_placeholder_value( $value, $count, 0, $seen );
						if ( $new_value !== $value ) {
							$updates[ $col ] = $new_value;
						}
					}
				}
				if ( $updates ) {
					$where_cols = $pks ? $pks : $select_cols;
					$where      = array();
					foreach ( $where_cols as $col ) {
						$where[ $col ] = $row[ $col ];
					}
					if ( false !== $wpdb->update( $table, $updates, $where ) ) { // phpcs:ignore
						$result['replacements'] += $count;
						$result['rows']++;
					}
				}
			}
			$offset += count( $rows );
			if ( count( $rows ) < $limit ) {
				break;
			}
		}
	}
	if ( $result['replacements'] > 0 ) {
		wp_cache_flush();
	}
	return $result;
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
