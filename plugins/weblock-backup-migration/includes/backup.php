<?php
/**
 * バックアップ作成エンジン（段階実行）。
 *
 * ブラウザからの AJAX ステップ、または WP-Cron からの連続実行で
 * DBダンプ → ファイル一覧 → zip追加 を少しずつ進める。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * バックアップジョブを開始する。
 *
 * @param string $origin manual|scheduled|pre-restore
 * @return array|WP_Error ジョブ状態。
 */
function weblock_backup_migration_backup_start( $origin = 'manual', $skip_lock = false, $overrides = array() ) {
	global $wpdb, $wp_version;

	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'no_zip', __( 'サーバーに ZipArchive 拡張が無いため、バックアップを作成できません。', 'weblock-backup-migration' ) );
	}
	if ( ! weblock_backup_migration_ensure_backup_dir() ) {
		return new WP_Error( 'no_dir', __( 'バックアップ保存先を作成できませんでした。uploads の書き込み権限を確認してください。', 'weblock-backup-migration' ) );
	}

	// 小文字のみのIDにする（sanitize_key で小文字化されて戻るため）。
	$job_id = sanitize_key( wp_generate_password( 16, false ) );
	if ( ! $skip_lock && ! weblock_backup_migration_job_lock( $job_id, 'backup' ) ) {
		return new WP_Error( 'locked', weblock_backup_migration_job_locked_message() );
	}

	$settings = array_merge( weblock_backup_migration_settings(), $overrides );
	$tmp_dir  = weblock_backup_migration_backup_dir() . '.tmp-' . $job_id;
	wp_mkdir_p( $tmp_dir );

	$tables = array();
	if ( ! empty( $settings['include_db'] ) ) {
		$rows = $wpdb->get_results( 'SHOW FULL TABLES', ARRAY_N ); // phpcs:ignore WordPress.DB
		foreach ( (array) $rows as $row ) {
			$name = $row[0];
			$type = isset( $row[1] ) ? $row[1] : 'BASE TABLE';
			if ( weblock_backup_migration_is_excluded_table( $name ) ) {
				continue;
			}
			$tables[] = array(
				'name' => $name,
				'type' => $type,
			);
		}
	}

	// ビューは参照先テーブルより後に作る必要があるため最後に回す。
	usort(
		$tables,
		static function ( $a, $b ) {
			return ( 'VIEW' === $a['type'] ? 1 : 0 ) <=> ( 'VIEW' === $b['type'] ? 1 : 0 );
		}
	);

	$sql_path = $tmp_dir . '/database.sql';
	$header   = "-- WeBlock Backup & Migration\n"
		. '-- Created: ' . gmdate( 'Y-m-d H:i:s' ) . " UTC\n"
		. '-- Site: ' . home_url( '/' ) . "\n"
		. "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";
	file_put_contents( $sql_path, $header ); // phpcs:ignore

	$state = array(
		'kind'         => 'backup',
		'job_id'       => $job_id,
		'origin'       => $origin,
		'phase'        => ! empty( $settings['include_db'] ) ? 'db' : 'scan',
		'tmp_dir'      => $tmp_dir,
		'sql_path'     => $sql_path,
		'tables'       => $tables,
		'table_index'  => 0,
		'row_offset'   => 0,
		'table_open'   => false,
		'columns'      => array(),
		'primary_keys' => array(),
		'scan_queue'   => ! empty( $settings['include_files'] ) ? array( '' ) : array(),
		'files_list'   => $tmp_dir . '/files.jsonl',
		'file_count'   => 0,
		'total_bytes'  => 0,
		'zip_index'    => 0,
		'zip_offset'   => 0,
		'zip_tmp'      => $tmp_dir . '/backup.zip',
		'manifest'     => array(
			'format'       => 'weblock-backup-migration',
			'format_ver'   => 1,
			'plugin_ver'   => WEBLOCK_BACKUP_MIGRATION_VERSION,
			'type'         => $origin,
			'created_at'   => gmdate( 'c' ),
			'site_url'     => home_url( '/' ),
			'home_url'     => home_url( '/' ),
			'home'         => get_option( 'home' ),
			'siteurl'      => get_option( 'siteurl' ),
			'wp_version'   => $wp_version,
			'php_version'  => PHP_VERSION,
			'db_prefix'    => $wpdb->prefix,
			'tables'       => wp_list_pluck( $tables, 'name' ),
			'template'     => get_option( 'template' ),
			'stylesheet'   => get_option( 'stylesheet' ),
			'include_db'   => (bool) $settings['include_db'],
			'include_files' => (bool) $settings['include_files'],
			'exclude_media' => (bool) $settings['exclude_media'],
		),
		'started'      => time(),
	);
	if ( empty( $settings['include_files'] ) ) {
		$state['phase'] = ! empty( $settings['include_db'] ) ? 'db' : 'zip';
	}
	file_put_contents( $state['files_list'], '' ); // phpcs:ignore
	weblock_backup_migration_job_save( $job_id, $state );
	return $state;
}

/**
 * SQL 値としてフォーマットする。
 *
 * @param mixed  $value 値。
 * @param string $type  カラム型。
 * @return string
 */
function weblock_backup_migration_sql_value( $value, $type ) {
	global $wpdb;
	if ( null === $value ) {
		return 'NULL';
	}
	$type = strtolower( (string) $type );
	if ( preg_match( '/blob|binary/', $type ) || false !== strpos( (string) $value, "\0" ) ) {
		return '' === $value ? "''" : '0x' . bin2hex( $value );
	}
	if ( preg_match( '/^(tinyint|smallint|mediumint|int|bigint|decimal|numeric|float|double|real|bit)/', $type )
		&& is_numeric( $value ) ) {
		return (string) $value;
	}
	// _real_escape() は % をプレースホルダエスケープ文字列（{sha256}）に
	// 置換する。これは同一リクエスト内で $wpdb->query() を通す前提の仕組みで、
	// ダンプファイルに書くと別リクエストの復元では元に戻せず、CSSの 100% 等が
	// すべて {ハッシュ} に壊れる。ファイルへ書く前に必ず戻す。
	$escaped = $wpdb->_real_escape( (string) $value ); // phpcs:ignore
	if ( method_exists( $wpdb, 'remove_placeholder_escape' ) ) {
		$escaped = $wpdb->remove_placeholder_escape( $escaped );
	}
	return "'" . $escaped . "'";
}

/**
 * DBダンプを少し進める。
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻（microtime）。
 */
function weblock_backup_migration_backup_step_db( &$state, $deadline ) {
	global $wpdb;

	while ( microtime( true ) < $deadline ) {
		if ( $state['table_index'] >= count( $state['tables'] ) ) {
			file_put_contents( $state['sql_path'], "SET FOREIGN_KEY_CHECKS=1;\n", FILE_APPEND ); // phpcs:ignore
			$state['phase'] = ! empty( $state['manifest']['include_files'] ) ? 'scan' : 'zip';
			return;
		}
		$table = $state['tables'][ $state['table_index'] ];
		$name  = $table['name'];

		if ( ! $state['table_open'] ) {
			$out = "\n-- Table: `{$name}`\n";
			if ( 'VIEW' === $table['type'] ) {
				$create = $wpdb->get_row( "SHOW CREATE VIEW `{$name}`", ARRAY_N ); // phpcs:ignore
				$out   .= "DROP VIEW IF EXISTS `{$name}`;\n";
				if ( $create && isset( $create[1] ) ) {
					$out .= $create[1] . ";\n";
				}
				file_put_contents( $state['sql_path'], $out, FILE_APPEND ); // phpcs:ignore
				$state['table_index']++;
				continue;
			}
			$create = $wpdb->get_row( "SHOW CREATE TABLE `{$name}`", ARRAY_N ); // phpcs:ignore
			$out   .= "DROP TABLE IF EXISTS `{$name}`;\n";
			if ( $create && isset( $create[1] ) ) {
				$out .= $create[1] . ";\n";
			}
			file_put_contents( $state['sql_path'], $out, FILE_APPEND ); // phpcs:ignore

			$columns               = $wpdb->get_results( "SHOW COLUMNS FROM `{$name}`" ); // phpcs:ignore
			$state['columns']      = array();
			$state['primary_keys'] = array();
			foreach ( (array) $columns as $col ) {
				$state['columns'][] = array(
					'name' => $col->Field,
					'type' => $col->Type,
				);
				if ( 'PRI' === $col->Key ) {
					$state['primary_keys'][] = $col->Field;
				}
			}
			$state['row_offset'] = 0;
			$state['table_open'] = true;
			continue;
		}

		$order = '';
		if ( $state['primary_keys'] ) {
			$order = ' ORDER BY ' . implode(
				', ',
				array_map(
					static function ( $c ) {
						return '`' . $c . '`';
					},
					$state['primary_keys']
				)
			);
		}
		$limit = 200;
		$rows  = $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare( "SELECT * FROM `{$name}`{$order} LIMIT %d OFFSET %d", $limit, $state['row_offset'] ), // phpcs:ignore
			ARRAY_A
		);
		if ( ! $rows ) {
			$state['table_index']++;
			$state['table_open'] = false;
			continue;
		}

		$col_names = wp_list_pluck( $state['columns'], 'name' );
		$prefix    = 'INSERT INTO `' . $name . '` (`' . implode( '`, `', $col_names ) . '`) VALUES ';
		$buffer    = '';
		foreach ( $rows as $row ) {
			$values = array();
			foreach ( $state['columns'] as $col ) {
				$values[] = weblock_backup_migration_sql_value( $row[ $col['name'] ] ?? null, $col['type'] );
			}
			$tuple = '(' . implode( ',', $values ) . ')';
			if ( '' !== $buffer && strlen( $buffer ) + strlen( $tuple ) > 262144 ) {
				file_put_contents( $state['sql_path'], $prefix . $buffer . ";\n", FILE_APPEND ); // phpcs:ignore
				$buffer = '';
			}
			$buffer .= ( '' === $buffer ? '' : ',' ) . $tuple;
		}
		if ( '' !== $buffer ) {
			file_put_contents( $state['sql_path'], $prefix . $buffer . ";\n", FILE_APPEND ); // phpcs:ignore
		}
		$state['row_offset'] += count( $rows );
		if ( count( $rows ) < $limit ) {
			$state['table_index']++;
			$state['table_open'] = false;
		}
	}
}

/**
 * ファイル一覧作成を少し進める。
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻。
 */
function weblock_backup_migration_backup_step_scan( &$state, $deadline ) {
	$content_dir = trailingslashit( WP_CONTENT_DIR );
	$handle      = fopen( $state['files_list'], 'ab' ); // phpcs:ignore
	$processed   = 0;

	while ( $state['scan_queue'] && microtime( true ) < $deadline && $processed < 4000 ) {
		$relative_dir = array_shift( $state['scan_queue'] );
		$abs_dir      = $content_dir . $relative_dir;
		$entries      = @scandir( $abs_dir ); // phpcs:ignore
		if ( false === $entries ) {
			continue;
		}
		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$processed++;
			$relative = ( '' === $relative_dir ? $entry : $relative_dir . '/' . $entry );
			if ( weblock_backup_migration_is_excluded_path( $relative ) ) {
				continue;
			}
			$abs = $content_dir . $relative;
			if ( is_link( $abs ) ) {
				continue;
			}
			if ( is_dir( $abs ) ) {
				$state['scan_queue'][] = $relative;
			} elseif ( is_file( $abs ) && is_readable( $abs ) ) {
				$size = (int) filesize( $abs );
				fwrite( $handle, wp_json_encode( array( 'r' => $relative, 's' => $size ) ) . "\n" ); // phpcs:ignore
				$state['file_count']++;
				$state['total_bytes'] += $size;
			}
		}
	}
	fclose( $handle ); // phpcs:ignore

	if ( ! $state['scan_queue'] ) {
		$state['phase'] = 'zip';
	}
}

/**
 * zip 追加を少し進める。
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻。
 * @return true|WP_Error
 */
function weblock_backup_migration_backup_step_zip( &$state, $deadline ) {
	$zip = new ZipArchive();
	$flags = file_exists( $state['zip_tmp'] ) ? 0 : ZipArchive::CREATE;
	if ( true !== $zip->open( $state['zip_tmp'], $flags ) ) {
		return new WP_Error( 'zip_open', __( 'zipファイルを作成できませんでした。', 'weblock-backup-migration' ) );
	}

	if ( 0 === $state['zip_index'] && 0 === $state['zip_offset'] ) {
		$state['manifest']['file_count']  = $state['file_count'];
		$state['manifest']['total_bytes'] = $state['total_bytes'];
		$zip->addFromString( 'manifest.json', wp_json_encode( $state['manifest'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		if ( ! empty( $state['manifest']['include_db'] ) ) {
			$zip->addFile( $state['sql_path'], 'database.sql' );
		}
	}

	$content_dir = trailingslashit( WP_CONTENT_DIR );
	$handle      = fopen( $state['files_list'], 'rb' ); // phpcs:ignore
	fseek( $handle, $state['zip_offset'] );
	$added_bytes = 0;
	$added       = 0;
	$store_ext   = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'zip', 'gz', 'mp4', 'mp3', 'pdf', 'woff', 'woff2' );

	while ( microtime( true ) < $deadline && $added < 300 && $added_bytes < 32 * MB_IN_BYTES ) {
		$line = fgets( $handle );
		if ( false === $line ) {
			break;
		}
		$state['zip_offset'] = ftell( $handle );
		$item                = json_decode( trim( $line ), true );
		if ( ! is_array( $item ) || empty( $item['r'] ) ) {
			continue;
		}
		$abs = $content_dir . $item['r'];
		if ( is_file( $abs ) && is_readable( $abs ) ) {
			$entry = 'wp-content/' . $item['r'];
			$zip->addFile( $abs, $entry );
			$ext = strtolower( pathinfo( $item['r'], PATHINFO_EXTENSION ) );
			if ( in_array( $ext, $store_ext, true ) && method_exists( $zip, 'setCompressionName' ) ) {
				$zip->setCompressionName( $entry, ZipArchive::CM_STORE );
			}
			$added_bytes += (int) $item['s'];
		}
		$state['zip_index']++;
		$added++;
	}
	$eof = feof( $handle );
	fclose( $handle ); // phpcs:ignore
	$zip->close();

	if ( $eof || $state['zip_index'] >= $state['file_count'] ) {
		$state['phase'] = 'finalize';
	}
	return true;
}

/**
 * バックアップを1ステップ進める。
 *
 * @param array $state 状態。
 * @return array|WP_Error 更新後の状態。完了時は phase=done、result を含む。
 */
function weblock_backup_migration_backup_step( $state ) {
	$deadline = microtime( true ) + 8;

	switch ( $state['phase'] ) {
		case 'db':
			weblock_backup_migration_backup_step_db( $state, $deadline );
			break;
		case 'scan':
			weblock_backup_migration_backup_step_scan( $state, $deadline );
			break;
		case 'zip':
			$result = weblock_backup_migration_backup_step_zip( $state, $deadline );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			break;
		case 'finalize':
			$filename = 'weblock-backup-' . gmdate( 'Ymd-His' ) . '-' . wp_generate_password( 10, false ) . '.zip';
			$dest     = weblock_backup_migration_backup_dir() . $filename;
			if ( ! @rename( $state['zip_tmp'], $dest ) ) { // phpcs:ignore
				return new WP_Error( 'rename', __( 'バックアップファイルの保存に失敗しました。', 'weblock-backup-migration' ) );
			}
			weblock_backup_migration_rmdir_recursive( $state['tmp_dir'] );
			$state['phase']  = 'done';
			$state['result'] = array(
				'file' => $filename,
				'size' => (int) filesize( $dest ),
			);
			weblock_backup_migration_apply_retention();
			break;
	}
	return $state;
}

/**
 * 進捗率とラベルを返す。
 *
 * @param array $state 状態。
 * @return array{progress:int,label:string}
 */
function weblock_backup_migration_backup_progress( $state ) {
	switch ( $state['phase'] ) {
		case 'db':
			$total = max( 1, count( $state['tables'] ) );
			return array(
				'progress' => (int) ( 40 * $state['table_index'] / $total ),
				'label'    => sprintf(
					/* translators: 1: current table number, 2: total tables */
					__( 'データベースを書き出しています（%1$d / %2$d テーブル）', 'weblock-backup-migration' ),
					min( $state['table_index'] + 1, $total ),
					$total
				),
			);
		case 'scan':
			return array(
				'progress' => 45,
				'label'    => sprintf(
					/* translators: %s: file count */
					__( 'ファイルを数えています（%s 件）', 'weblock-backup-migration' ),
					number_format_i18n( $state['file_count'] )
				),
			);
		case 'zip':
			$total = max( 1, $state['file_count'] );
			return array(
				'progress' => 50 + (int) ( 49 * $state['zip_index'] / $total ),
				'label'    => sprintf(
					/* translators: 1: current file number, 2: total files */
					__( 'zipにまとめています（%1$d / %2$d ファイル）', 'weblock-backup-migration' ),
					$state['zip_index'],
					$state['file_count']
				),
			);
		case 'done':
			return array(
				'progress' => 100,
				'label'    => __( 'バックアップが完了しました。', 'weblock-backup-migration' ),
			);
		default:
			return array(
				'progress' => 99,
				'label'    => __( '仕上げをしています…', 'weblock-backup-migration' ),
			);
	}
}

/**
 * 最後まで連続実行する（WP-Cron 用）。
 *
 * @param string $origin manual|scheduled|pre-restore
 * @return array|WP_Error result。
 */
function weblock_backup_migration_run_backup_to_completion( $origin = 'scheduled' ) {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 0 ); // phpcs:ignore
	}
	$state = weblock_backup_migration_backup_start( $origin );
	if ( is_wp_error( $state ) ) {
		return $state;
	}
	weblock_backup_migration_job_register_shutdown_release( $state['job_id'] );
	try {
		$guard = 0;
		while ( 'done' !== $state['phase'] && $guard++ < 100000 ) {
			$state = weblock_backup_migration_backup_step( $state );
			if ( is_wp_error( $state ) ) {
				return $state;
			}
		}
		return $state['result'] ?? new WP_Error( 'incomplete', __( 'バックアップが完了しませんでした。', 'weblock-backup-migration' ) );
	} catch ( Throwable $e ) {
		return new WP_Error( 'exception', $e->getMessage() );
	} finally {
		// 完了・エラー・例外の全経路でロックを解放する。
		weblock_backup_migration_job_delete( $state['job_id'] );
	}
}
