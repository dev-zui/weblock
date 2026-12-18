<?php
/**
 * 復元／インポートエンジン（段階実行）。
 *
 * 復元前バックアップ → zip展開 → DB復元 → ファイル展開 → URL置換
 * の順に少しずつ進める。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 復元ジョブを開始する。
 *
 * @param string $source_path バックアップzipのパス。
 * @param bool   $is_import   アップロードされたファイルか。
 * @return array|WP_Error
 */
function weblock_backup_migration_restore_start( $source_path, $is_import = false ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'no_zip', __( 'サーバーに ZipArchive 拡張が無いため、復元できません。', 'weblock-backup-migration' ) );
	}
	$manifest = weblock_backup_migration_read_manifest( $source_path );
	// 旧名（WeBlock Manager & Backup）時代に作成したバックアップも受け付ける。
	if ( ! $manifest || ! in_array( $manifest['format'] ?? '', array( 'weblock-backup-migration', 'weblock-manager-backup' ), true ) ) {
		return new WP_Error( 'bad_format', __( 'このファイルは WeBlock Backup & Migration のバックアップ形式ではありません。', 'weblock-backup-migration' ) );
	}
	weblock_backup_migration_ensure_backup_dir();
	$job_id = wp_generate_password( 12, false );
	if ( ! weblock_backup_migration_job_lock( $job_id ) ) {
		return new WP_Error( 'locked', __( '別のバックアップ／復元が実行中です。完了してから再度お試しください。', 'weblock-backup-migration' ) );
	}
	$tmp_dir = weblock_backup_migration_backup_dir() . '.tmp-restore-' . $job_id;
	wp_mkdir_p( $tmp_dir . '/extract' );

	// 復元前バックアップの保持数整理で元ファイルが消えないよう作業用にコピーする。
	$local_source = $tmp_dir . '/source.zip';
	if ( ! @copy( $source_path, $local_source ) ) { // phpcs:ignore
		weblock_backup_migration_job_delete( $job_id );
		weblock_backup_migration_rmdir_recursive( $tmp_dir );
		return new WP_Error( 'copy', __( 'バックアップファイルを作業用にコピーできませんでした。ディスク容量を確認してください。', 'weblock-backup-migration' ) );
	}

	$state = array(
		'kind'            => 'restore',
		'job_id'          => $job_id,
		'phase'           => 'prebackup',
		'tmp_dir'         => $tmp_dir,
		'source_path'     => $local_source,
		'original_path'   => $source_path,
		'is_import'       => (bool) $is_import,
		'manifest'        => $manifest,
		'current_siteurl' => get_option( 'siteurl' ),
		'current_home'    => get_option( 'home' ),
		'prebackup'       => null,
		'prebackup_file'  => '',
		'extract_index'   => 0,
		'extract_total'   => 0,
		'sql_offset'      => 0,
		'sql_buffer'      => '',
		'sql_statements'  => 0,
		'files_queue'     => array( '' ),
		'files_copied'    => 0,
		'url_tables'      => null,
		'url_index'       => 0,
		'url_offset'      => 0,
		'url_columns'     => array(),
		'url_pks'         => array(),
		'errors'          => array(),
		'started'         => time(),
	);
	weblock_backup_migration_job_save( $job_id, $state );
	return $state;
}

/**
 * zip エントリ名が安全か検証する（パストラバーサル対策）。
 *
 * @param string $name エントリ名。
 * @return bool
 */
function weblock_backup_migration_is_safe_zip_entry( $name ) {
	$name = str_replace( '\\', '/', (string) $name );
	if ( '' === $name || '/' === $name[0] || preg_match( '#\A[a-zA-Z]:/#', $name ) ) {
		return false;
	}
	foreach ( explode( '/', $name ) as $part ) {
		if ( '..' === $part ) {
			return false;
		}
	}
	return 'manifest.json' === $name
		|| 'database.sql' === $name
		|| 0 === strpos( $name, 'wp-content/' );
}

/**
 * zip展開を少し進める。
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻。
 * @return true|WP_Error
 */
function weblock_backup_migration_restore_step_extract( &$state, $deadline ) {
	$zip = new ZipArchive();
	if ( true !== $zip->open( $state['source_path'] ) ) {
		return new WP_Error( 'zip_open', __( 'バックアップzipを開けませんでした。ファイルが壊れている可能性があります。', 'weblock-backup-migration' ) );
	}
	$state['extract_total'] = $zip->numFiles;
	$dest_base              = $state['tmp_dir'] . '/extract/';

	while ( $state['extract_index'] < $zip->numFiles && microtime( true ) < $deadline ) {
		$name = $zip->getNameIndex( $state['extract_index'] );
		$state['extract_index']++;
		if ( false === $name || '/' === substr( $name, -1 ) ) {
			continue;
		}
		if ( ! weblock_backup_migration_is_safe_zip_entry( $name ) ) {
			$state['errors'][] = sprintf(
				/* translators: %s: file name */
				__( '安全でないパスをスキップしました: %s', 'weblock-backup-migration' ),
				$name
			);
			continue;
		}
		$dest = $dest_base . $name;
		wp_mkdir_p( dirname( $dest ) );
		$in = $zip->getStream( $name );
		if ( ! $in ) {
			continue;
		}
		$out = fopen( $dest, 'wb' ); // phpcs:ignore
		if ( $out ) {
			stream_copy_to_stream( $in, $out );
			fclose( $out ); // phpcs:ignore
		}
		fclose( $in ); // phpcs:ignore
	}
	$zip->close();

	if ( $state['extract_index'] >= $state['extract_total'] ) {
		$state['phase'] = ! empty( $state['manifest']['include_db'] ) ? 'db' : 'files';
	}
	return true;
}

/**
 * SQLバッファから完了した文を1つ取り出す。
 *
 * @param string $buffer バッファ（参照渡し）。
 * @param bool   $eof    ファイル終端か。
 * @return string|null 文。未完了なら null。
 */
function weblock_backup_migration_sql_next_statement( &$buffer, $eof ) {
	$len       = strlen( $buffer );
	$in_single = false;
	$in_double = false;
	$in_back   = false;
	for ( $i = 0; $i < $len; $i++ ) {
		$c = $buffer[ $i ];
		if ( $in_single ) {
			if ( '\\' === $c ) {
				$i++;
			} elseif ( "'" === $c ) {
				if ( $i + 1 < $len && "'" === $buffer[ $i + 1 ] ) {
					$i++;
				} else {
					$in_single = false;
				}
			}
			continue;
		}
		if ( $in_double ) {
			if ( '\\' === $c ) {
				$i++;
			} elseif ( '"' === $c ) {
				$in_double = false;
			}
			continue;
		}
		if ( $in_back ) {
			if ( '`' === $c ) {
				$in_back = false;
			}
			continue;
		}
		if ( "'" === $c ) {
			$in_single = true;
		} elseif ( '"' === $c ) {
			$in_double = true;
		} elseif ( '`' === $c ) {
			$in_back = true;
		} elseif ( ';' === $c ) {
			$statement = substr( $buffer, 0, $i + 1 );
			$buffer    = substr( $buffer, $i + 1 );
			return $statement;
		}
	}
	if ( $eof && '' !== trim( $buffer ) ) {
		$statement = $buffer;
		$buffer    = '';
		return $statement;
	}
	return null;
}

/**
 * DB復元を少し進める。
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻。
 * @return true|WP_Error
 */
function weblock_backup_migration_restore_step_db( &$state, $deadline ) {
	global $wpdb;

	$sql_path = $state['tmp_dir'] . '/extract/database.sql';
	if ( ! file_exists( $sql_path ) ) {
		return new WP_Error( 'no_sql', __( 'バックアップ内に database.sql が見つかりません。', 'weblock-backup-migration' ) );
	}
	$handle = fopen( $sql_path, 'rb' ); // phpcs:ignore
	fseek( $handle, $state['sql_offset'] );

	$old_prefix = (string) ( $state['manifest']['db_prefix'] ?? '' );
	$new_prefix = $wpdb->prefix;

	while ( microtime( true ) < $deadline ) {
		$statement = weblock_backup_migration_sql_next_statement( $state['sql_buffer'], feof( $handle ) );
		if ( null === $statement ) {
			if ( feof( $handle ) ) {
				break;
			}
			$chunk = fread( $handle, 65536 ); // phpcs:ignore
			if ( false === $chunk || '' === $chunk ) {
				break;
			}
			$state['sql_buffer'] .= $chunk;
			continue;
		}
		$trimmed = trim( preg_replace( '/\A(--[^\n]*\n)+/', '', trim( $statement ) ) );
		if ( '' === $trimmed ) {
			continue;
		}
		if ( '' !== $old_prefix && $old_prefix !== $new_prefix ) {
			$trimmed = str_replace( '`' . $old_prefix, '`' . $new_prefix, $trimmed );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- 自プラグイン生成のダンプを実行する。
		$result = $wpdb->query( $trimmed );
		if ( false === $result ) {
			fclose( $handle ); // phpcs:ignore
			return new WP_Error(
				'sql_error',
				sprintf(
					/* translators: %s: database error */
					__( 'データベース復元中にエラーが発生しました: %s', 'weblock-backup-migration' ),
					$wpdb->last_error
				)
			);
		}
		$state['sql_statements']++;
	}
	$state['sql_offset'] = ftell( $handle ); // 未完了の文は sql_buffer に保持しているため読み位置はそのまま。
	$done                = feof( $handle ) && '' === trim( $state['sql_buffer'] );
	fclose( $handle ); // phpcs:ignore

	if ( $done ) {
		weblock_backup_migration_restore_fix_after_db( $state );
		$state['phase'] = ! empty( $state['manifest']['include_files'] ) ? 'files' : 'url';
	}
	return true;
}

/**
 * DB復元直後の整合性修正（URL・接頭辞キー・このプラグインの有効化維持）。
 *
 * @param array $state 状態。
 */
function weblock_backup_migration_restore_fix_after_db( $state ) {
	global $wpdb;

	// 現在のサイトURLを維持する（移行先URLで管理画面を継続できるように）。
	update_option( 'siteurl', $state['current_siteurl'] );
	update_option( 'home', $state['current_home'] );

	$old_prefix = (string) ( $state['manifest']['db_prefix'] ?? '' );
	if ( '' !== $old_prefix && $old_prefix !== $wpdb->prefix ) {
		$wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_name = CONCAT(%s, SUBSTRING(option_name, %d)) WHERE option_name LIKE %s",
				$wpdb->prefix,
				strlen( $old_prefix ) + 1,
				$wpdb->esc_like( $old_prefix ) . '%'
			)
		);
		$wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				"UPDATE {$wpdb->usermeta} SET meta_key = CONCAT(%s, SUBSTRING(meta_key, %d)) WHERE meta_key LIKE %s",
				$wpdb->prefix,
				strlen( $old_prefix ) + 1,
				$wpdb->esc_like( $old_prefix ) . '%'
			)
		);
	}

	$active = get_option( 'active_plugins', array() );
	$self   = plugin_basename( WEBLOCK_BACKUP_MIGRATION_FILE );
	if ( is_array( $active ) && ! in_array( $self, $active, true ) ) {
		$active[] = $self;
		update_option( 'active_plugins', $active );
	}
	wp_cache_flush();
}

/**
 * ファイル展開（wp-content へコピー）を少し進める。
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻。
 */
function weblock_backup_migration_restore_step_files( &$state, $deadline ) {
	$src_base  = $state['tmp_dir'] . '/extract/wp-content/';
	$dest_base = trailingslashit( WP_CONTENT_DIR );
	$copied    = 0;

	if ( ! is_dir( $src_base ) ) {
		$state['files_queue'] = array();
		$state['phase']       = 'url';
		return;
	}

	while ( $state['files_queue'] && microtime( true ) < $deadline && $copied < 300 ) {
		$relative_dir = array_shift( $state['files_queue'] );
		$entries      = @scandir( $src_base . $relative_dir ); // phpcs:ignore
		if ( false === $entries ) {
			continue;
		}
		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$relative = ( '' === $relative_dir ? $entry : $relative_dir . '/' . $entry );
			// 自プラグインとバックアップ保存先・キャッシュは上書きしない。
			if ( preg_match( '#\A(plugins/weblock-backup-migration|uploads/weblock-backups|cache|upgrade)(/|\z)#', $relative ) ) {
				continue;
			}
			$src = $src_base . $relative;
			if ( is_dir( $src ) && ! is_link( $src ) ) {
				$state['files_queue'][] = $relative;
			} elseif ( is_file( $src ) ) {
				$dest = $dest_base . $relative;
				wp_mkdir_p( dirname( $dest ) );
				if ( @copy( $src, $dest ) ) { // phpcs:ignore
					$state['files_copied']++;
					$copied++;
				} else {
					$state['errors'][] = sprintf(
						/* translators: %s: file path */
						__( 'コピーできませんでした: %s', 'weblock-backup-migration' ),
						$relative
					);
				}
			}
		}
	}

	if ( ! $state['files_queue'] ) {
		$state['phase'] = 'url';
	}
}

/**
 * URL置換（旧URL→現URL、シリアライズ対応）を少し進める。
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻。
 */
function weblock_backup_migration_restore_step_url( &$state, $deadline ) {
	global $wpdb;

	$old_url = rtrim( (string) ( $state['manifest']['home_url'] ?? $state['manifest']['site_url'] ?? '' ), '/' );
	$new_url = rtrim( (string) $state['current_home'], '/' );
	if ( '' === $old_url || $old_url === $new_url || empty( $state['manifest']['include_db'] ) ) {
		$state['phase'] = 'finalize';
		return;
	}

	if ( null === $state['url_tables'] ) {
		$state['url_tables'] = $wpdb->get_col( 'SHOW TABLES' ); // phpcs:ignore
		$state['url_index']  = 0;
		$state['url_offset'] = 0;
	}

	while ( $state['url_index'] < count( $state['url_tables'] ) && microtime( true ) < $deadline ) {
		$table = $state['url_tables'][ $state['url_index'] ];

		if ( 0 === $state['url_offset'] && ! $state['url_columns'] ) {
			$columns            = $wpdb->get_results( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore
			$state['url_columns'] = array();
			$state['url_pks']     = array();
			foreach ( (array) $columns as $col ) {
				if ( preg_match( '/char|text|enum|set/i', $col->Type ) ) {
					$state['url_columns'][] = $col->Field;
				}
				if ( 'PRI' === $col->Key ) {
					$state['url_pks'][] = $col->Field;
				}
			}
			if ( ! $state['url_columns'] || ! $state['url_pks'] ) {
				$state['url_index']++;
				$state['url_columns'] = array();
				continue;
			}
		}

		$select_cols = array_values( array_unique( array_merge( $state['url_pks'], $state['url_columns'] ) ) );
		$limit       = 200;
		$rows        = $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare(
				'SELECT `' . implode( '`, `', $select_cols ) . "` FROM `{$table}` ORDER BY `" . implode( '`, `', $state['url_pks'] ) . "` LIMIT %d OFFSET %d", // phpcs:ignore
				$limit,
				$state['url_offset']
			),
			ARRAY_A
		);
		if ( ! $rows ) {
			$state['url_index']++;
			$state['url_offset']  = 0;
			$state['url_columns'] = array();
			continue;
		}
		foreach ( $rows as $row ) {
			$updates = array();
			foreach ( $state['url_columns'] as $col ) {
				$value = $row[ $col ] ?? null;
				if ( is_string( $value ) && false !== strpos( $value, $old_url ) ) {
					$updates[ $col ] = weblock_backup_migration_replace_url_value( $value, $old_url, $new_url );
				}
			}
			if ( $updates ) {
				$where = array();
				foreach ( $state['url_pks'] as $pk ) {
					$where[ $pk ] = $row[ $pk ];
				}
				$wpdb->update( $table, $updates, $where ); // phpcs:ignore
			}
		}
		$state['url_offset'] += count( $rows );
		if ( count( $rows ) < $limit ) {
			$state['url_index']++;
			$state['url_offset']  = 0;
			$state['url_columns'] = array();
		}
	}

	if ( $state['url_index'] >= count( $state['url_tables'] ) ) {
		$state['phase'] = 'finalize';
	}
}

/**
 * 復元を1ステップ進める。
 *
 * @param array $state 状態。
 * @return array|WP_Error
 */
function weblock_backup_migration_restore_step( $state ) {
	$deadline = microtime( true ) + 8;

	switch ( $state['phase'] ) {
		case 'prebackup':
			if ( null === $state['prebackup'] ) {
				$pre = weblock_backup_migration_backup_start(
					'pre-restore',
					true,
					array(
						'include_db'    => 1,
						'include_files' => 1,
						'exclude_media' => 0,
					)
				);
				if ( is_wp_error( $pre ) ) {
					return $pre;
				}
				$state['prebackup'] = $pre;
			}
			$pre = weblock_backup_migration_backup_step( $state['prebackup'] );
			if ( is_wp_error( $pre ) ) {
				return $pre;
			}
			$state['prebackup'] = $pre;
			if ( 'done' === $pre['phase'] ) {
				$state['prebackup_file'] = $pre['result']['file'] ?? '';
				$state['prebackup']      = null;
				$state['phase']          = 'extract';
			}
			break;
		case 'extract':
			$result = weblock_backup_migration_restore_step_extract( $state, $deadline );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			break;
		case 'db':
			$result = weblock_backup_migration_restore_step_db( $state, $deadline );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			break;
		case 'files':
			weblock_backup_migration_restore_step_files( $state, $deadline );
			break;
		case 'url':
			weblock_backup_migration_restore_step_url( $state, $deadline );
			break;
		case 'finalize':
			flush_rewrite_rules( false );
			wp_cache_flush();
			weblock_backup_migration_rmdir_recursive( $state['tmp_dir'] );
			if ( ! empty( $state['is_import'] ) && file_exists( $state['original_path'] ) ) {
				@unlink( $state['original_path'] ); // phpcs:ignore
			}
			$state['phase']  = 'done';
			$state['result'] = array(
				'prebackup_file' => $state['prebackup_file'],
				'files_copied'   => $state['files_copied'],
				'errors'         => array_slice( $state['errors'], 0, 20 ),
			);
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
function weblock_backup_migration_restore_progress( $state ) {
	switch ( $state['phase'] ) {
		case 'prebackup':
			$label = __( '復元前のバックアップを作成しています…', 'weblock-backup-migration' );
			$p     = 5;
			if ( is_array( $state['prebackup'] ) ) {
				$inner = weblock_backup_migration_backup_progress( $state['prebackup'] );
				$p     = (int) ( 25 * $inner['progress'] / 100 );
				$label = __( '復元前のバックアップを作成しています: ', 'weblock-backup-migration' ) . $inner['label'];
			}
			return array(
				'progress' => $p,
				'label'    => $label,
			);
		case 'extract':
			$total = max( 1, (int) $state['extract_total'] );
			return array(
				'progress' => 25 + (int) ( 15 * $state['extract_index'] / $total ),
				'label'    => __( 'バックアップを展開しています…', 'weblock-backup-migration' ),
			);
		case 'db':
			return array(
				'progress' => 50,
				'label'    => sprintf(
					/* translators: %s: statement count */
					__( 'データベースを復元しています（%s 件実行）', 'weblock-backup-migration' ),
					number_format_i18n( $state['sql_statements'] )
				),
			);
		case 'files':
			return array(
				'progress' => 75,
				'label'    => sprintf(
					/* translators: %s: file count */
					__( 'ファイルを展開しています（%s 件）', 'weblock-backup-migration' ),
					number_format_i18n( $state['files_copied'] )
				),
			);
		case 'url':
			return array(
				'progress' => 90,
				'label'    => __( 'URLを置換しています…', 'weblock-backup-migration' ),
			);
		case 'done':
			return array(
				'progress' => 100,
				'label'    => __( '復元が完了しました。', 'weblock-backup-migration' ),
			);
		default:
			return array(
				'progress' => 98,
				'label'    => __( '仕上げをしています…', 'weblock-backup-migration' ),
			);
	}
}
