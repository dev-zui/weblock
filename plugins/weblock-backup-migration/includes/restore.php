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
 * @param string $target_url  移行先URL（空欄なら現在のサイトURL）。
 * @return array|WP_Error ジョブ状態。job_token は継続実行用の秘密トークン。
 */
function weblock_backup_migration_restore_start( $source_path, $is_import = false, $target_url = '' ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'no_zip', __( 'サーバーに ZipArchive 拡張が無いため、復元できません。', 'weblock-backup-migration' ) );
	}
	$manifest = weblock_backup_migration_read_manifest( $source_path );
	// 旧名（WeBlock Manager & Backup）時代に作成したバックアップも受け付ける。
	if ( ! $manifest || ! in_array( $manifest['format'] ?? '', array( 'weblock-backup-migration', 'weblock-manager-backup' ), true ) ) {
		return new WP_Error( 'bad_format', __( 'このファイルは WeBlock Backup & Migration のバックアップ形式ではありません。', 'weblock-backup-migration' ) );
	}
	// 移行先URLを確定する。未指定なら現在のサイトURL（このサイトへ復元）。
	$current_home    = weblock_backup_migration_normalize_url_base( get_option( 'home' ) );
	$current_siteurl = weblock_backup_migration_normalize_url_base( get_option( 'siteurl' ) );
	$target_home     = '' !== trim( (string) $target_url )
		? weblock_backup_migration_normalize_url_base( $target_url )
		: $current_home;
	if ( '' === $target_home ) {
		return new WP_Error( 'bad_target_url', __( '移行先URLが正しくありません。https://example.com の形式で入力してください。', 'weblock-backup-migration' ) );
	}
	$old_home    = weblock_backup_migration_normalize_url_base( $manifest['home'] ?? $manifest['home_url'] ?? $manifest['site_url'] ?? '' );
	$old_siteurl = weblock_backup_migration_normalize_url_base( $manifest['siteurl'] ?? '' );
	if ( '' === $old_siteurl ) {
		$old_siteurl = $old_home;
	}
	if ( $target_home === $current_home && '' !== $current_siteurl ) {
		// このサイトへの復元: サブディレクトリ構成など現在の siteurl を維持する。
		$target_siteurl = $current_siteurl;
	} elseif ( '' !== $old_home && 0 === strpos( $old_siteurl, $old_home ) ) {
		// 別ドメイン移行: 元サイトの home と siteurl の差（/wp 等）を引き継ぐ。
		$target_siteurl = $target_home . substr( $old_siteurl, strlen( $old_home ) );
	} else {
		$target_siteurl = $target_home;
	}

	weblock_backup_migration_ensure_backup_dir();
	// 小文字のみのIDにする（sanitize_key で小文字化されて戻るため）。
	$job_id = sanitize_key( wp_generate_password( 16, false ) );
	if ( ! weblock_backup_migration_job_lock( $job_id, 'restore' ) ) {
		return new WP_Error( 'locked', weblock_backup_migration_job_locked_message() );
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

	// DB復元でユーザーが入れ替わりログインが切れても継続できるよう、
	// ジョブ継続用の秘密トークンを発行する（状態にはハッシュのみ保存）。
	$job_token = wp_generate_password( 32, false );

	$state = array(
		'kind'            => 'restore',
		'job_id'          => $job_id,
		'job_token_hash'  => hash( 'sha256', $job_token ),
		'phase'           => 'prebackup',
		'tmp_dir'         => $tmp_dir,
		'source_path'     => $local_source,
		'original_path'   => $source_path,
		'is_import'       => (bool) $is_import,
		'manifest'        => $manifest,
		'current_siteurl' => $current_siteurl,
		'current_home'    => $current_home,
		'old_siteurl'     => $old_siteurl,
		'old_home'        => $old_home,
		'target_siteurl'  => $target_siteurl,
		'target_home'     => $target_home,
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
		'url_replacements' => 0,
		'url_rows'        => 0,
		'errors'          => array(),
		'started'         => time(),
	);
	weblock_backup_migration_job_save( $job_id, $state );
	$state['job_token'] = $job_token;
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
 * オプションをキャッシュを介さずDBへ直接書き込む。
 *
 * DB復元直後はオブジェクトキャッシュに復元前の値が残っており、
 * update_option() が「同じ値」と判断して書き込まないことがあるため、
 * siteurl/home など重要な値はこの方法で確実に上書きする。
 *
 * @param string $name  オプション名。
 * @param mixed  $value 値。
 */
function weblock_backup_migration_direct_set_option( $name, $value ) {
	global $wpdb;
	$serialized = is_array( $value ) || is_object( $value ) ? serialize( $value ) : (string) $value; // phpcs:ignore
	$exists     = $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $name ) ); // phpcs:ignore
	if ( $exists ) {
		$wpdb->update( $wpdb->options, array( 'option_value' => $serialized ), array( 'option_name' => $name ) ); // phpcs:ignore
	} else {
		$wpdb->insert( // phpcs:ignore
			$wpdb->options,
			array(
				'option_name'  => $name,
				'option_value' => $serialized,
				'autoload'     => 'yes',
			)
		);
	}
}

/**
 * DB復元直後の整合性修正（URL・接頭辞キー・このプラグインの有効化維持）。
 *
 * @param array $state 状態。
 */
function weblock_backup_migration_restore_fix_after_db( $state ) {
	global $wpdb;

	// 復元前のキャッシュを捨てる（update_option の同値判定による書き込み漏れ防止）。
	wp_cache_flush();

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

	// 移行先URLを確実に書き込む（バックアップ元のドメインに引きずられない）。
	$target_siteurl = $state['target_siteurl'] ?? $state['current_siteurl'] ?? '';
	$target_home    = $state['target_home'] ?? $state['current_home'] ?? '';
	if ( '' !== $target_siteurl ) {
		weblock_backup_migration_direct_set_option( 'siteurl', $target_siteurl );
	}
	if ( '' !== $target_home ) {
		weblock_backup_migration_direct_set_option( 'home', $target_home );
	}

	// 元サイトの transient は持ち込まない（ジョブ状態はこの後あらためて保存される）。
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%' OR option_name LIKE '\\_site\\_transient\\_%'" ); // phpcs:ignore

	// ジョブロックも移行先DBに引き継ぐ（元サイトの古いロックで止まらないように）。
	weblock_backup_migration_direct_set_option(
		'weblock_backup_migration_job_lock',
		array(
			'job'     => weblock_backup_migration_job_id_normalize( $state['job_id'] ),
			'kind'    => 'restore',
			'started' => (int) ( $state['started'] ?? time() ),
			'updated' => time(),
			'time'    => time(),
			'expires' => time() + weblock_backup_migration_job_lock_ttl(),
		)
	);

	// このプラグインの有効化を維持する（値はDBから直接読む）。
	$active_raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'active_plugins' LIMIT 1" ) ); // phpcs:ignore
	$active     = $active_raw ? @unserialize( $active_raw ) : array(); // phpcs:ignore
	if ( ! is_array( $active ) ) {
		$active = array();
	}
	$self = plugin_basename( WEBLOCK_BACKUP_MIGRATION_FILE );
	if ( ! in_array( $self, $active, true ) ) {
		$active[] = $self;
		weblock_backup_migration_direct_set_option( 'active_plugins', $active );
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
 * URL置換（バックアップ元URL→移行先URL、シリアライズ対応）を少し進める。
 *
 * 除外するもの:
 * - guid カラム（投稿の恒久識別子。変えるとRSS等で別記事扱いになるため）
 * - 主キーカラム（行の特定に使うため）
 * - option_name / meta_key 等のキー系カラム（設定の参照キーのため）
 * - バイナリ系カラム（char/text/json/enum/set 以外）
 * - バックアップに含まれていないテーブル（移行先に元からあるテーブルは触らない）
 *
 * @param array $state 状態（参照渡し）。
 * @param float $deadline 終了時刻。
 */
function weblock_backup_migration_restore_step_url( &$state, $deadline ) {
	global $wpdb;

	$old_home    = $state['old_home'] ?? weblock_backup_migration_normalize_url_base( $state['manifest']['home'] ?? $state['manifest']['home_url'] ?? $state['manifest']['site_url'] ?? '' );
	$old_siteurl = $state['old_siteurl'] ?? weblock_backup_migration_normalize_url_base( $state['manifest']['siteurl'] ?? '' );
	$target_home    = $state['target_home'] ?? $state['current_home'] ?? '';
	$target_siteurl = $state['target_siteurl'] ?? $state['current_siteurl'] ?? '';
	$pairs = weblock_backup_migration_build_url_pairs(
		array(
			$old_home    => $target_home,
			$old_siteurl => $target_siteurl,
		)
	);
	if ( ! $pairs || empty( $state['manifest']['include_db'] ) ) {
		$state['phase'] = 'finalize';
		return;
	}
	if ( ! isset( $state['url_replacements'] ) ) {
		$state['url_replacements'] = 0;
		$state['url_rows']         = 0;
	}

	if ( null === $state['url_tables'] ) {
		// 実在するベーステーブルのうち、バックアップに含まれていたものだけを対象にする。
		$existing = array();
		foreach ( (array) $wpdb->get_results( "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'", ARRAY_N ) as $row ) { // phpcs:ignore
			$existing[ $row[0] ] = true;
		}
		$old_prefix = (string) ( $state['manifest']['db_prefix'] ?? '' );
		$tables     = array();
		foreach ( (array) ( $state['manifest']['tables'] ?? array() ) as $name ) {
			if ( '' !== $old_prefix && $old_prefix !== $wpdb->prefix && 0 === strpos( $name, $old_prefix ) ) {
				$name = $wpdb->prefix . substr( $name, strlen( $old_prefix ) );
			}
			if ( isset( $existing[ $name ] ) ) {
				$tables[] = $name;
			}
		}
		if ( ! $tables ) {
			foreach ( array_keys( $existing ) as $name ) {
				if ( 0 === strpos( $name, $wpdb->prefix ) ) {
					$tables[] = $name;
				}
			}
		}
		$state['url_tables']  = array_values( array_unique( $tables ) );
		$state['url_index']   = 0;
		$state['url_offset']  = 0;
		$state['url_columns'] = array();
		$state['url_pks']     = array();
	}

	while ( $state['url_index'] < count( $state['url_tables'] ) && microtime( true ) < $deadline ) {
		$table = $state['url_tables'][ $state['url_index'] ];

		if ( 0 === $state['url_offset'] && ! $state['url_columns'] ) {
			$columns              = $wpdb->get_results( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore
			$state['url_columns'] = array();
			$state['url_pks']     = array();
			foreach ( (array) $columns as $col ) {
				if ( 'PRI' === $col->Key ) {
					$state['url_pks'][] = $col->Field;
				}
			}
			foreach ( (array) $columns as $col ) {
				if ( in_array( $col->Field, array( 'guid', 'option_name', 'meta_key' ), true ) ) {
					continue;
				}
				if ( in_array( $col->Field, $state['url_pks'], true ) ) {
					continue;
				}
				if ( preg_match( '/char|text|json|enum|set/i', $col->Type ) ) {
					$state['url_columns'][] = $col->Field;
				}
			}
			if ( ! $state['url_columns'] ) {
				$state['url_index']++;
				$state['url_columns'] = array();
				$state['url_pks']     = array();
				continue;
			}
		}

		$select_cols = array_values( array_unique( array_merge( $state['url_pks'], $state['url_columns'] ) ) );
		$order_cols  = $state['url_pks'] ? $state['url_pks'] : $select_cols;
		$limit       = 200;
		$rows        = $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare(
				'SELECT `' . implode( '`, `', $select_cols ) . "` FROM `{$table}` ORDER BY `" . implode( '`, `', $order_cols ) . "` LIMIT %d OFFSET %d", // phpcs:ignore
				$limit,
				$state['url_offset']
			),
			ARRAY_A
		);
		if ( ! $rows ) {
			$state['url_index']++;
			$state['url_offset']  = 0;
			$state['url_columns'] = array();
			$state['url_pks']     = array();
			continue;
		}
		foreach ( $rows as $row ) {
			$updates = array();
			$count   = 0;
			foreach ( $state['url_columns'] as $col ) {
				$value = $row[ $col ] ?? null;
				if ( is_string( $value ) && weblock_backup_migration_value_contains_old_host( $value, $pairs ) ) {
					$seen          = array();
					$new_value     = weblock_backup_migration_replace_url_pairs_value( $value, $pairs, $count, 0, $seen );
					if ( $new_value !== $value ) {
						$updates[ $col ] = $new_value;
					}
				}
			}
			if ( $updates ) {
				$where_cols = $state['url_pks'] ? $state['url_pks'] : $select_cols;
				$where      = array();
				foreach ( $where_cols as $col ) {
					$where[ $col ] = $row[ $col ];
				}
				if ( false !== $wpdb->update( $table, $updates, $where ) ) { // phpcs:ignore
					$state['url_replacements'] += $count;
					$state['url_rows']++;
				}
			}
		}
		$state['url_offset'] += count( $rows );
		if ( count( $rows ) < $limit ) {
			$state['url_index']++;
			$state['url_offset']  = 0;
			$state['url_columns'] = array();
			$state['url_pks']     = array();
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
			// URL置換の結果にかかわらず、移行先URLを最終確定する。
			if ( ! empty( $state['manifest']['include_db'] ) ) {
				if ( ! empty( $state['target_siteurl'] ) ) {
					weblock_backup_migration_direct_set_option( 'siteurl', $state['target_siteurl'] );
				}
				if ( ! empty( $state['target_home'] ) ) {
					weblock_backup_migration_direct_set_option( 'home', $state['target_home'] );
				}
			}
			wp_cache_flush();
			flush_rewrite_rules( false );
			wp_cache_flush();
			weblock_backup_migration_rmdir_recursive( $state['tmp_dir'] );
			if ( ! empty( $state['is_import'] ) && file_exists( $state['original_path'] ) ) {
				@unlink( $state['original_path'] ); // phpcs:ignore
			}
			$state['phase']  = 'done';
			$state['result'] = array(
				'prebackup_file'   => $state['prebackup_file'],
				'files_copied'     => $state['files_copied'],
				'target_home'      => $state['target_home'] ?? '',
				'target_siteurl'   => $state['target_siteurl'] ?? '',
				'url_replacements' => (int) ( $state['url_replacements'] ?? 0 ),
				'url_rows'         => (int) ( $state['url_rows'] ?? 0 ),
				'errors'           => array_slice( $state['errors'], 0, 20 ),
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
				'label'    => sprintf(
					/* translators: %s: replacement count */
					__( 'URLを移行先に置換しています（%s 件）', 'weblock-backup-migration' ),
					number_format_i18n( (int) ( $state['url_replacements'] ?? 0 ) )
				),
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
