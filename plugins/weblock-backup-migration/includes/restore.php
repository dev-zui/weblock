<?php
/**
 * 復元／インポートエンジン（段階実行）。
 *
 * 復元前バックアップ → zip展開 → ファイル展開 → DB復元 → URL置換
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
 * @param bool   $keep_users           このサイトの全ユーザーを復元後も保持するか。
 * @param bool   $keep_users_overwrite 同名・同メールの移行元ユーザーを上書きするか
 *                                     （false なら重なったこのサイトのユーザーは保存しない）。
 * @return array|WP_Error ジョブ状態。job_token は継続実行用の秘密トークン。
 */
function weblock_backup_migration_restore_start( $source_path, $is_import = false, $target_url = '', $keep_users = true, $keep_users_overwrite = true ) {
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

	// このサイトの全ユーザーを控える。DBを上書きするとユーザーは移行元の
	// ものに置き換わるため、保持が有効なら復元後に全アカウントを復活させ、
	// 移行元のユーザーは追加される形にする（同名・同メールは設定により
	// 上書きするか、保存せず移行元のままにする）。
	$keep_users_snapshot = $keep_users ? weblock_backup_migration_snapshot_all_users() : null;
	if ( $keep_users && ! $keep_users_snapshot ) {
		// 保持できないまま復元を始めると、このサイトのユーザーが消えて
		// ログインできなくなる。静かに進めず、開始前にエラーで止める。
		return new WP_Error( 'keep_users_snapshot', __( 'このサイトのユーザーを控えられなかったため、復元を開始できませんでした。再ログインしてからもう一度お試しください。', 'weblock-backup-migration' ) );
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
		'keep_users'      => $keep_users_snapshot,
		'keep_users_requested' => (bool) $keep_users,
		'keep_users_overwrite' => (bool) $keep_users_overwrite,
		'kept_users'      => null,
		'kept_user_ids'   => array(),
		'placeholder_repairs' => 0,
		'theme_warning'   => '',
		'db_table'        => '',
		'errors'          => array(),
		'started'         => time(),
	);
	weblock_backup_migration_job_save( $job_id, $state );
	$state['job_token'] = $job_token;
	return $state;
}

/**
 * このサイトの全ユーザーを控える（復元後の復活に使う）。
 *
 * 管理者だけでなく全アカウント（users 行＋usermeta）を控える。DBを
 * 上書きするとユーザーは移行元のものに置き換わるため、保持が有効な
 * 場合は復元後にこれらを復活させ、移行元のユーザーは追加される形に
 * する。処理順は現在ユーザー → 管理者 → その他（ID順）で、ログイン
 * できなくなる事態を最優先で防ぐ。
 *
 * @return array|null user / meta（現在ユーザー）、users（全員）、
 *                    admins（管理者のログイン名一覧）、prefix。
 */
function weblock_backup_migration_snapshot_all_users() {
	global $wpdb;
	$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
	if ( $user_id <= 0 ) {
		return null;
	}
	$user_rows = $wpdb->get_results( "SELECT * FROM {$wpdb->users} ORDER BY ID ASC", ARRAY_A ); // phpcs:ignore
	if ( ! is_array( $user_rows ) || ! $user_rows ) {
		return null;
	}
	$meta_rows    = $wpdb->get_results( "SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta} ORDER BY user_id ASC, umeta_id ASC", ARRAY_A ); // phpcs:ignore
	$meta_by_user = array();
	foreach ( (array) $meta_rows as $row ) {
		if ( ! isset( $row['user_id'], $row['meta_key'] ) ) {
			continue;
		}
		$meta_by_user[ (int) $row['user_id'] ][] = array(
			'meta_key'   => (string) $row['meta_key'],
			'meta_value' => $row['meta_value'] ?? '',
		);
	}

	$entries = array();
	$current = null;
	foreach ( $user_rows as $user ) {
		if ( ! is_array( $user ) || empty( $user['user_login'] ) || empty( $user['ID'] ) ) {
			continue;
		}
		$uid     = (int) $user['ID'];
		$meta    = $meta_by_user[ $uid ] ?? array();
		$is_admin = false;
		foreach ( $meta as $row ) {
			if ( $wpdb->prefix . 'capabilities' === $row['meta_key'] ) {
				$caps = @unserialize( (string) $row['meta_value'] ); // phpcs:ignore
				if ( is_array( $caps ) && ! empty( $caps['administrator'] ) ) {
					$is_admin = true;
				}
			}
		}
		$entry = array(
			'user'       => $user,
			'meta'       => $meta,
			'is_admin'   => $is_admin,
			'is_current' => $uid === $user_id,
		);
		$entries[] = $entry;
		if ( $uid === $user_id ) {
			$current = $entry;
		}
	}
	if ( ! $current || ! $entries ) {
		return null;
	}
	// 現在ユーザー → 管理者 → その他（ID順）の順に並べ替える。
	usort(
		$entries,
		static function ( $a, $b ) {
			$rank = static function ( $e ) {
				return ! empty( $e['is_current'] ) ? 0 : ( ! empty( $e['is_admin'] ) ? 1 : 2 );
			};
			$diff = $rank( $a ) <=> $rank( $b );
			return 0 !== $diff ? $diff : ( (int) $a['user']['ID'] <=> (int) $b['user']['ID'] );
		}
	);
	$admin_logins = array();
	foreach ( $entries as $entry ) {
		if ( ! empty( $entry['is_admin'] ) ) {
			$admin_logins[] = (string) $entry['user']['user_login'];
		}
	}
	return array(
		'user'   => $current['user'],
		'meta'   => $current['meta'],
		'prefix' => $wpdb->prefix,
		'users'  => $entries,
		'admins' => $admin_logins,
	);
}

/**
 * 旧名（互換用）。現在は全ユーザーを控える。
 *
 * @return array|null snapshot_all_users() と同じ。
 */
function weblock_backup_migration_snapshot_current_admin() {
	return weblock_backup_migration_snapshot_all_users();
}

/**
 * users テーブルの実在カラム一覧を返す。
 *
 * スナップショットに移行先だけのカラムが含まれていると、そのまま
 * update / insert すると未知カラムでSQLエラーになり、ユーザー行だけ
 * 復活しないまま静かに失敗する。実在カラムへ絞ってから書き込む。
 *
 * @return string[]
 */
function weblock_backup_migration_users_table_columns() {
	global $wpdb;
	$known = array( 'ID', 'user_login', 'user_pass', 'user_nicename', 'user_email', 'user_url', 'user_registered', 'user_activation_key', 'user_status', 'display_name', 'spam', 'deleted' );
	$cols  = $wpdb->get_results( "SHOW COLUMNS FROM `{$wpdb->users}`" ); // phpcs:ignore
	if ( ! $cols ) {
		return $known;
	}
	$names = array();
	foreach ( (array) $cols as $col ) {
		if ( ! empty( $col->Field ) ) {
			$names[] = $col->Field;
		}
	}
	return $names ? $names : $known;
}

/**
 * 控えたユーザー1名を復元後のDBへ復活させる。
 *
 * 同じログイン名、または同じメールアドレスの移行元ユーザーがいる場合:
 * - 上書き有効: その行をこのサイトのユーザーの情報（パスワード・メール・
 *   権限・セッション含む）で上書きする。ユーザーIDは移行元行のIDのまま
 *   なので、移行元の投稿等の author 参照はそのままこのユーザーに付く。
 * - 上書き無効: このユーザーは保存せず、移行元ユーザーをそのまま残す
 *   （action = skipped_conflict）。
 * どちらも無ければ新規作成する。その際、控えた側のユーザーIDは再利用
 * せず新しいIDを採番する。IDが同じでも別人の移行元ユーザー（や、その
 * IDで書かれた投稿・コメント）を引き継いでしまわないためで、ID衝突は
 * これで回避する（このサイト側の投稿はDB上書きで消えているため、旧IDを
 * 保つ必要もない）。
 *
 * 書き込み失敗は握りつぶさず error で返し、最後にDBを読み直して
 * ログイン名・メール・パスワード・権限を検証する。管理者でないユーザー
 * を管理者に昇格させることはしない（権限は控えたとおりに復活させる）。
 *
 * @param array  $entry           user / meta を持つスナップショット1名分。
 * @param string $snapshot_prefix スナップショット取得時のテーブル接頭辞。
 * @param array  $options         overwrite（同名・同メールを上書きするか）、
 *                                protected_logins（メール重複整理で触らない
 *                                ログイン名一覧）、already_ids（このジョブで
 *                                復活済みのユーザーID一覧）、url_pairs
 *                                （このサイトのURL→移行先URLの置換ペア）。
 * @return array login / id / action、失敗時は error を含む。
 */
function weblock_backup_migration_restore_one_kept_user( $entry, $snapshot_prefix = '', $options = array() ) {
	global $wpdb;
	$overwrite        = ! isset( $options['overwrite'] ) || (bool) $options['overwrite'];
	$protected_logins = array_map( 'strval', (array) ( $options['protected_logins'] ?? array() ) );
	$already_ids      = array_map( 'intval', (array) ( $options['already_ids'] ?? array() ) );
	$url_pairs        = (array) ( $options['url_pairs'] ?? array() );

	$user  = is_array( $entry['user'] ?? null ) ? $entry['user'] : array();
	$login = (string) ( $user['user_login'] ?? '' );
	if ( '' === $login ) {
		return array( 'login' => '', 'id' => 0, 'action' => 'failed', 'error' => 'snapshot has no user_login' );
	}
	// 既に壊れた % 表記がスナップショットに混ざっていても戻してから書く。
	// このサイトのURLは移行先URLへ寄せる（user_url 等）。
	foreach ( $user as $key => $value ) {
		if ( is_string( $value ) ) {
			$value = weblock_backup_migration_repair_placeholder_value( $value );
			if ( $url_pairs ) {
				$count = 0;
				$seen  = array();
				$value = weblock_backup_migration_replace_url_pairs_value( $value, $url_pairs, $count, 0, $seen );
			}
			$user[ $key ] = $value;
		}
	}
	$columns = weblock_backup_migration_users_table_columns();
	$data    = array_intersect_key( $user, array_flip( $columns ) );
	unset( $data['ID'] );

	// 控えた権限（capabilities）を先に読み取る。管理者判定と検証に使う。
	$snapshot_caps = null;
	foreach ( (array) ( $entry['meta'] ?? array() ) as $row ) {
		if ( is_array( $row ) && isset( $row['meta_key'] )
			&& ( $snapshot_prefix . 'capabilities' === (string) $row['meta_key']
				|| preg_match( '/capabilities\z/', (string) $row['meta_key'] ) ) ) {
			$caps = @unserialize( (string) ( $row['meta_value'] ?? '' ) ); // phpcs:ignore
			if ( is_array( $caps ) ) {
				$snapshot_caps = $caps;
			}
		}
	}
	$is_admin = ! empty( $entry['is_admin'] )
		|| ( is_array( $snapshot_caps ) && ! empty( $snapshot_caps['administrator'] ) );

	$existing_id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_login = %s LIMIT 1", $login ) ); // phpcs:ignore
	if ( ! $existing_id && ! empty( $data['user_email'] ) ) {
		// 同じメールアドレスの別ユーザーがいる場合は、その行が競合相手。
		$existing_id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_email = %s LIMIT 1", $data['user_email'] ) ); // phpcs:ignore
	}
	$existing_id = $existing_id ? (int) $existing_id : 0;

	if ( $existing_id && in_array( $existing_id, $already_ids, true ) ) {
		// このジョブで復活済み（仕上げ時の再適用等）。ログイン情報と権限が
		// 控えたとおりなら書き直さない（その間に作られたセッション等を消さない）。
		$check = $wpdb->get_row( $wpdb->prepare( "SELECT user_login, user_email, user_pass FROM {$wpdb->users} WHERE ID = %d", $existing_id ), ARRAY_A ); // phpcs:ignore
		if ( is_array( $check )
			&& (string) $check['user_login'] === $login
			&& (string) $check['user_email'] === (string) ( $data['user_email'] ?? '' )
			&& (string) $check['user_pass'] === (string) ( $data['user_pass'] ?? '' )
			&& weblock_backup_migration_kept_user_caps_match( $existing_id, $snapshot_caps, $is_admin ) ) {
			return array( 'login' => $login, 'id' => $existing_id, 'action' => 'already' );
		}
	}

	if ( $existing_id && ! $overwrite ) {
		// 重なったこのサイトのユーザーは保存せず、移行元のままにする。
		return array( 'login' => $login, 'id' => $existing_id, 'action' => 'skipped_conflict' );
	}

	$minimal = array_intersect_key(
		$data,
		array_flip( array( 'user_login', 'user_pass', 'user_nicename', 'user_email', 'user_url', 'user_registered', 'user_activation_key', 'user_status', 'display_name' ) )
	);

	if ( $existing_id ) {
		$user_id = $existing_id;
		$result  = $wpdb->update( $wpdb->users, $data, array( 'ID' => $user_id ) ); // phpcs:ignore
		if ( false === $result ) {
			$result = $wpdb->update( $wpdb->users, $minimal, array( 'ID' => $user_id ) ); // phpcs:ignore
		}
		if ( false === $result ) {
			return array( 'login' => $login, 'id' => $user_id, 'action' => 'failed', 'error' => 'user update failed: ' . $wpdb->last_error );
		}
		$action = 'updated';
	} else {
		// 控えたIDは再利用せず新規採番する（ID衝突・他人の投稿の引き継ぎ防止）。
		$result  = $wpdb->insert( $wpdb->users, $data ); // phpcs:ignore
		if ( false === $result ) {
			$result = $wpdb->insert( $wpdb->users, $minimal ); // phpcs:ignore
		}
		$user_id = (int) $wpdb->insert_id;
		if ( false === $result || $user_id <= 0 ) {
			return array( 'login' => $login, 'id' => 0, 'action' => 'failed', 'error' => 'user insert failed: ' . $wpdb->last_error );
		}
		$action = 'created';
	}

	// 同じメールアドレスを持つ別ユーザーが残っていると、メールアドレスでの
	// ログインがそちらに当たってしまうため、別ユーザーのメールを変更する。
	// ただしこのサイトの保持対象ユーザーは触らない（各自の復活で揃う）。
	if ( ! empty( $data['user_email'] ) ) {
		$dupes = $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare( "SELECT ID, user_login FROM {$wpdb->users} WHERE user_email = %s AND ID <> %d", $data['user_email'], $user_id ),
			ARRAY_A
		);
		foreach ( (array) $dupes as $dupe ) {
			if ( in_array( (string) $dupe['user_login'], $protected_logins, true ) ) {
				continue;
			}
			$wpdb->update( // phpcs:ignore
				$wpdb->users,
				array( 'user_email' => $dupe['user_login'] . '+weblock-migrated-' . (int) $dupe['ID'] . '@invalid.local' ),
				array( 'ID' => (int) $dupe['ID'] )
			);
		}
	}

	// usermeta をこのサイトのユーザーのものへ置き換える（セッション含む）。
	// 接頭辞付きキー（capabilities / user_level 等）は現在の接頭辞へ寄せる。
	$wpdb->delete( $wpdb->usermeta, array( 'user_id' => $user_id ) ); // phpcs:ignore
	$meta_by_key = array();
	foreach ( (array) ( $entry['meta'] ?? array() ) as $row ) {
		if ( ! is_array( $row ) || ! isset( $row['meta_key'] ) ) {
			continue;
		}
		$key = (string) $row['meta_key'];
		if ( '' !== $snapshot_prefix && $snapshot_prefix !== $wpdb->prefix && 0 === strpos( $key, $snapshot_prefix ) ) {
			$key = $wpdb->prefix . substr( $key, strlen( $snapshot_prefix ) );
		} elseif ( preg_match( '/capabilities\z/', $key ) ) {
			$key = $wpdb->prefix . 'capabilities';
		} elseif ( preg_match( '/user_level\z/', $key ) ) {
			$key = $wpdb->prefix . 'user_level';
		}
		$value = $row['meta_value'] ?? '';
		if ( is_string( $value ) ) {
			$value = weblock_backup_migration_repair_placeholder_value( $value );
			if ( $url_pairs ) {
				$count = 0;
				$seen  = array();
				$value = weblock_backup_migration_replace_url_pairs_value( $value, $url_pairs, $count, 0, $seen );
			}
		}
		$meta_by_key[ $key ] = $value;
	}
	if ( $is_admin ) {
		// 管理者だったユーザーは管理者権限を保証する（控えた時点で欠けていても付ける）。
		$caps_key = $wpdb->prefix . 'capabilities';
		$caps     = isset( $meta_by_key[ $caps_key ] ) ? @unserialize( (string) $meta_by_key[ $caps_key ] ) : null; // phpcs:ignore
		if ( ! is_array( $caps ) ) {
			$caps = array();
		}
		$caps['administrator']     = true;
		$meta_by_key[ $caps_key ]  = serialize( $caps ); // phpcs:ignore
		$meta_by_key[ $wpdb->prefix . 'user_level' ] = '10';
		if ( ! is_array( $snapshot_caps ) ) {
			$snapshot_caps = array( 'administrator' => true );
		}
	}

	$meta_failures = 0;
	foreach ( $meta_by_key as $key => $value ) {
		$inserted = $wpdb->insert( // phpcs:ignore
			$wpdb->usermeta,
			array(
				'user_id'    => $user_id,
				'meta_key'   => $key,
				'meta_value' => $value,
			)
		);
		if ( false === $inserted ) {
			$meta_failures++;
		}
	}

	// DBを読み直して検証する（書けたつもりで終わらない）。
	wp_cache_flush();
	$check = $wpdb->get_row( $wpdb->prepare( "SELECT user_login, user_email, user_pass FROM {$wpdb->users} WHERE ID = %d", $user_id ), ARRAY_A ); // phpcs:ignore
	$verified = is_array( $check )
		&& (string) $check['user_login'] === $login
		&& (string) $check['user_email'] === (string) ( $data['user_email'] ?? '' )
		&& (string) $check['user_pass'] === (string) ( $data['user_pass'] ?? '' )
		&& weblock_backup_migration_kept_user_caps_match( $user_id, $snapshot_caps, $is_admin );
	if ( ! $verified ) {
		return array(
			'login'  => $login,
			'id'     => $user_id,
			'action' => 'failed',
			'error'  => 'kept user verification failed (meta failures: ' . $meta_failures . ')',
		);
	}
	return array(
		'login'  => $login,
		'id'     => $user_id,
		'action' => $action,
	);
}

/**
 * 復活したユーザーの権限が控えたとおりか確認する。
 *
 * @param int        $user_id       ユーザーID。
 * @param array|null $snapshot_caps 控えた capabilities。無ければ権限は問わない。
 * @param bool       $is_admin      管理者だったか。
 * @return bool
 */
function weblock_backup_migration_kept_user_caps_match( $user_id, $snapshot_caps, $is_admin ) {
	global $wpdb;
	if ( ! is_array( $snapshot_caps ) && ! $is_admin ) {
		return true;
	}
	$raw  = $wpdb->get_var( // phpcs:ignore
		$wpdb->prepare( "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s LIMIT 1", $user_id, $wpdb->prefix . 'capabilities' )
	);
	$caps = @unserialize( (string) $raw ); // phpcs:ignore
	if ( ! is_array( $caps ) ) {
		return false;
	}
	if ( $is_admin && empty( $caps['administrator'] ) ) {
		return false;
	}
	foreach ( (array) $snapshot_caps as $role => $granted ) {
		if ( $granted && empty( $caps[ $role ] ) ) {
			return false;
		}
	}
	return true;
}

/**
 * 旧名（互換用）。管理者として復活させる。
 *
 * @param array  $entry           スナップショット1名分。
 * @param string $snapshot_prefix 接頭辞。
 * @return array restore_one_kept_user() と同じ。
 */
function weblock_backup_migration_restore_one_kept_admin( $entry, $snapshot_prefix = '' ) {
	$entry['is_admin'] = true;
	return weblock_backup_migration_restore_one_kept_user( $entry, $snapshot_prefix );
}

/**
 * 控えた全ユーザーを復元後のDBへ復活させる。
 *
 * 移行先に無い移行元ユーザーはそのまま残る（追加される形）。同名・
 * 同メールの扱いは $options['overwrite'] で切り替える。
 *
 * @param array|null $snapshot snapshot_all_users() の戻り値
 *                             （旧形式 admins 配列も受け付ける）。
 * @param array      $options  overwrite / already_ids / url_pairs。
 * @return array|null login / id / action / users / admins / counts /
 *                    applied_ids / errors。対象が無ければ null。
 */
function weblock_backup_migration_restore_kept_users( $snapshot, $options = array() ) {
	if ( ! is_array( $snapshot ) || empty( $snapshot['user']['user_login'] ) ) {
		return null;
	}
	if ( ! empty( $snapshot['users'] ) && is_array( $snapshot['users'] ) ) {
		$list = $snapshot['users'];
	} elseif ( ! empty( $snapshot['admins'] ) && is_array( $snapshot['admins'] )
		&& is_array( $snapshot['admins'][0] ?? null ) ) {
		// 旧形式（管理者のみ・各要素が user/meta）。
		$list = array();
		foreach ( $snapshot['admins'] as $entry ) {
			$entry['is_admin'] = true;
			$list[]            = $entry;
		}
	} else {
		$list = array( array( 'user' => $snapshot['user'], 'meta' => $snapshot['meta'] ?? array(), 'is_admin' => true ) );
	}
	$prefix           = (string) ( $snapshot['prefix'] ?? '' );
	$protected_logins = array();
	foreach ( $list as $entry ) {
		if ( ! empty( $entry['user']['user_login'] ) ) {
			$protected_logins[] = (string) $entry['user']['user_login'];
		}
	}
	$options['protected_logins'] = $protected_logins;

	$results     = array();
	$errors      = array();
	$counts      = array(
		'kept'        => 0,
		'overwritten' => 0,
		'added'       => 0,
		'already'     => 0,
		'skipped'     => 0,
		'failed'      => 0,
	);
	$applied_ids = array();
	foreach ( $list as $entry ) {
		$result = weblock_backup_migration_restore_one_kept_user( $entry, $prefix, $options );
		if ( ! empty( $result['error'] ) ) {
			$counts['failed']++;
			$errors[] = $result['login'] . ': ' . $result['error'];
			continue;
		}
		$results[] = $result;
		switch ( $result['action'] ) {
			case 'updated':
				$counts['overwritten']++;
				$counts['kept']++;
				$applied_ids[] = (int) $result['id'];
				break;
			case 'created':
				$counts['added']++;
				$counts['kept']++;
				$applied_ids[] = (int) $result['id'];
				break;
			case 'already':
				$counts['already']++;
				$counts['kept']++;
				$applied_ids[] = (int) $result['id'];
				break;
			case 'skipped_conflict':
				$counts['skipped']++;
				break;
		}
	}
	wp_cache_flush();
	$primary = null;
	foreach ( $results as $result ) {
		if ( $result['login'] === (string) $snapshot['user']['user_login'] ) {
			$primary = $result;
			break;
		}
	}
	if ( ! $primary ) {
		$primary = $results[0] ?? array(
			'login'  => '',
			'id'     => 0,
			'action' => 'failed',
		);
	}
	$kept_logins  = array();
	$admin_logins = array();
	$admin_set    = array();
	foreach ( $list as $entry ) {
		if ( ! empty( $entry['is_admin'] ) && ! empty( $entry['user']['user_login'] ) ) {
			$admin_set[ (string) $entry['user']['user_login'] ] = true;
		}
	}
	foreach ( $results as $result ) {
		if ( 'skipped_conflict' === $result['action'] ) {
			continue;
		}
		$kept_logins[] = $result['login'];
		if ( isset( $admin_set[ $result['login'] ] ) ) {
			$admin_logins[] = $result['login'];
		}
	}
	$primary['users']       = $kept_logins;
	$primary['admins']      = $admin_logins;
	$primary['counts']      = $counts;
	$primary['applied_ids'] = array_values( array_unique( $applied_ids ) );
	$primary['errors']      = $errors;
	return $primary;
}

/**
 * 旧名（互換用）。
 *
 * @param array|null $snapshot スナップショット。
 * @return array|null restore_kept_users() と同じ。
 */
function weblock_backup_migration_restore_kept_admin( $snapshot ) {
	return weblock_backup_migration_restore_kept_users( $snapshot );
}

/**
 * 保持ユーザーを復活させ、失敗を状態のエラーとログに残す。
 *
 * DB復元直後・仕上げ・エラー中断時のすべてから呼ぶ（冪等）。
 *
 * @param array $state ジョブ状態（参照渡し）。
 * @return array|null 復活結果。
 */
function weblock_backup_migration_restore_apply_kept_users( &$state ) {
	$snapshot = $state['keep_users'] ?? $state['keep_admin'] ?? null;
	if ( empty( $snapshot ) ) {
		return null;
	}
	$options = array(
		'overwrite'   => ! isset( $state['keep_users_overwrite'] ) || (bool) $state['keep_users_overwrite'],
		'already_ids' => (array) ( $state['kept_user_ids'] ?? array() ),
		// このサイトのURLで書かれた user_url 等は移行先URLへ寄せる。
		'url_pairs'   => weblock_backup_migration_build_url_pairs(
			array(
				(string) ( $state['current_home'] ?? '' )    => (string) ( $state['target_home'] ?? '' ),
				(string) ( $state['current_siteurl'] ?? '' ) => (string) ( $state['target_siteurl'] ?? '' ),
			)
		),
	);
	$result                = weblock_backup_migration_restore_kept_users( $snapshot, $options );
	$state['kept_users']   = $result;
	$state['kept_admin']   = $result;
	$state['kept_user_ids'] = array_values(
		array_unique(
			array_merge(
				(array) ( $state['kept_user_ids'] ?? array() ),
				(array) ( $result['applied_ids'] ?? array() )
			)
		)
	);
	$errors = array();
	if ( null === $result ) {
		$errors[] = __( 'このサイトのユーザーを保持できませんでした（スナップショットがありません）。', 'weblock-backup-migration' );
	} elseif ( ! empty( $result['errors'] ) ) {
		foreach ( $result['errors'] as $error ) {
			$errors[] = sprintf(
				/* translators: %s: error detail */
				__( 'このサイトのユーザーの保持に失敗しました: %s', 'weblock-backup-migration' ),
				$error
			);
		}
	}
	foreach ( $errors as $error ) {
		if ( ! in_array( $error, (array) ( $state['errors'] ?? array() ), true ) ) {
			$state['errors'][] = $error;
		}
		weblock_backup_migration_log_error( 'restore:keep_users', $error );
	}
	return $result;
}

/**
 * 旧名（互換用）。
 *
 * @param array $state ジョブ状態（参照渡し）。
 * @return array|null 復活結果。
 */
function weblock_backup_migration_restore_apply_kept_admin( &$state ) {
	return weblock_backup_migration_restore_apply_kept_users( $state );
}

/**
 * SQLのVALUES句からタプルを解析する（復元前バックアップからの管理者抽出用）。
 *
 * @param string $values VALUES 以降の文字列。
 * @return array[] タプルごとの値配列。
 */
function weblock_backup_migration_parse_sql_tuples( $values ) {
	$tuples = array();
	$len    = strlen( $values );
	$i      = 0;
	while ( $i < $len ) {
		while ( $i < $len && false === strpos( '(', $values[ $i ] ) ) {
			if ( ';' === $values[ $i ] ) {
				return $tuples;
			}
			$i++;
		}
		if ( $i >= $len ) {
			break;
		}
		$i++; // '(' を読み飛ばす。
		$row = array();
		while ( $i < $len ) {
			while ( $i < $len && ctype_space( $values[ $i ] ) ) {
				$i++;
			}
			if ( $i < $len && "'" === $values[ $i ] ) {
				$i++;
				$str = '';
				while ( $i < $len ) {
					$c = $values[ $i ];
					if ( '\\' === $c && $i + 1 < $len ) {
						$next = $values[ $i + 1 ];
						$map  = array( 'n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", 'Z' => "\x1a", 'b' => "\x08" );
						$str .= $map[ $next ] ?? $next;
						$i   += 2;
					} elseif ( "'" === $c ) {
						if ( $i + 1 < $len && "'" === $values[ $i + 1 ] ) {
							$str .= "'";
							$i   += 2;
						} else {
							$i++;
							break;
						}
					} else {
						$str .= $c;
						$i++;
					}
				}
				$row[] = $str;
			} elseif ( preg_match( '/\G0x([0-9a-fA-F]+)/', $values, $m, 0, $i ) ) {
				$row[] = hex2bin( $m[1] );
				$i    += strlen( $m[0] );
			} elseif ( preg_match( '/\GNULL\b/i', $values, $m, 0, $i ) ) {
				$row[] = null;
				$i    += strlen( $m[0] );
			} elseif ( preg_match( '/\G-?[0-9]+(?:\.[0-9]+)?(?:[eE][+-]?[0-9]+)?/', $values, $m, 0, $i ) ) {
				$row[] = $m[0];
				$i    += strlen( $m[0] );
			} else {
				// 解析できない値はタプルごと諦める。
				$row = null;
				break;
			}
			while ( $i < $len && ctype_space( $values[ $i ] ) ) {
				$i++;
			}
			if ( $i < $len && ',' === $values[ $i ] ) {
				$i++;
				continue;
			}
			if ( $i < $len && ')' === $values[ $i ] ) {
				$i++;
			}
			break;
		}
		if ( is_array( $row ) && $row ) {
			$tuples[] = $row;
		}
	}
	return $tuples;
}

/**
 * バックアップzip（復元前バックアップ等）から全ユーザーを取り出す。
 *
 * 旧バージョンで開始した復元ジョブを再開する場合、状態にユーザー
 * スナップショットが無い。復元前バックアップにはこのサイトの全
 * ユーザーが残っているため、そこから復活対象を取り出す。
 *
 * @param string $zip_path バックアップzipのパス。
 * @return array|null snapshot_all_users() と同じ形式。取れなければ null。
 */
function weblock_backup_migration_snapshot_users_from_backup( $zip_path ) {
	if ( ! class_exists( 'ZipArchive' ) || ! is_file( $zip_path ) ) {
		return null;
	}
	$manifest = weblock_backup_migration_read_manifest( $zip_path );
	$prefix   = (string) ( $manifest['db_prefix'] ?? '' );
	$zip      = new ZipArchive();
	if ( true !== $zip->open( $zip_path ) ) {
		return null;
	}
	$stream = $zip->getStream( 'database.sql' );
	if ( ! $stream ) {
		$zip->close();
		return null;
	}

	$meta_by_user = array();
	$admin_ids    = array();
	$user_rows    = array();
	$buffer       = '';
	$row_count    = 0;
	$truncated    = false;
	while ( true ) {
		$statement = weblock_backup_migration_sql_next_statement( $buffer, feof( $stream ) );
		if ( null === $statement ) {
			if ( feof( $stream ) ) {
				break;
			}
			$chunk = fread( $stream, 65536 ); // phpcs:ignore
			if ( false === $chunk || '' === $chunk ) {
				break;
			}
			$buffer .= $chunk;
			continue;
		}
		$trimmed = trim( preg_replace( '/\A(--[^\n]*\n)+/', '', trim( $statement ) ) );
		if ( ! preg_match( '/\A\s*INSERT INTO `([^`]+)` \(([^)]*)\) VALUES\s*(.+)\z/s', $trimmed, $m ) ) {
			continue;
		}
		$table = $m[1];
		$is_usermeta = ( '' !== $prefix && $table === $prefix . 'usermeta' ) || ( '' === $prefix && preg_match( '/usermeta\z/', $table ) );
		$is_users    = ( '' !== $prefix && $table === $prefix . 'users' ) || ( '' === $prefix && preg_match( '/(^|_)users\z/', $table ) );
		if ( ! $is_usermeta && ! $is_users ) {
			continue;
		}
		if ( '' === $prefix ) {
			$prefix = preg_replace( '/(usermeta|users)\z/', '', $table );
		}
		$cols = array_map(
			static function ( $c ) {
				return trim( $c, " \t\n\r`" );
			},
			explode( ',', $m[2] )
		);
		foreach ( weblock_backup_migration_parse_sql_tuples( $m[3] ) as $tuple ) {
			if ( ++$row_count > 200000 ) {
				// 一部だけ取り出して「全員保持」と誤認させない。
				$truncated = true;
				break 2;
			}
			$row = array();
			foreach ( $cols as $index => $col ) {
				$row[ $col ] = $tuple[ $index ] ?? null;
			}
			if ( $is_usermeta && isset( $row['user_id'], $row['meta_key'] ) ) {
				$uid = (int) $row['user_id'];
				$meta_by_user[ $uid ][] = array(
					'meta_key'   => (string) $row['meta_key'],
					'meta_value' => $row['meta_value'] ?? '',
				);
				if ( $prefix . 'capabilities' === (string) $row['meta_key'] ) {
					$caps = @unserialize( (string) ( $row['meta_value'] ?? '' ) ); // phpcs:ignore
					if ( is_array( $caps ) && ! empty( $caps['administrator'] ) ) {
						$admin_ids[ $uid ] = true;
					}
				}
			} elseif ( $is_users && isset( $row['ID'] ) ) {
				$user_rows[ (int) $row['ID'] ] = $row;
			}
		}
	}
	fclose( $stream ); // phpcs:ignore
	$zip->close();

	if ( $truncated || ! $user_rows ) {
		return null;
	}
	ksort( $user_rows );
	$entries      = array();
	$admin_logins = array();
	foreach ( $user_rows as $uid => $user ) {
		if ( empty( $user['user_login'] ) ) {
			continue;
		}
		$is_admin  = isset( $admin_ids[ $uid ] );
		$entries[] = array(
			'user'       => $user,
			'meta'       => $meta_by_user[ $uid ] ?? array(),
			'is_admin'   => $is_admin,
			'is_current' => false,
		);
		if ( $is_admin ) {
			$admin_logins[] = (string) $user['user_login'];
		}
	}
	if ( ! $entries ) {
		return null;
	}
	// 管理者を先に復活させる（ログイン確保を優先）。代表は先頭の管理者。
	usort(
		$entries,
		static function ( $a, $b ) {
			$diff = ( ! empty( $b['is_admin'] ) ? 1 : 0 ) <=> ( ! empty( $a['is_admin'] ) ? 1 : 0 );
			return 0 !== $diff ? $diff : ( (int) $a['user']['ID'] <=> (int) $b['user']['ID'] );
		}
	);
	$entries[0]['is_current'] = true;
	return array(
		'user'   => $entries[0]['user'],
		'meta'   => $entries[0]['meta'],
		'prefix' => $prefix,
		'users'  => $entries,
		'admins' => $admin_logins,
	);
}

/**
 * 旧名（互換用）。現在は全ユーザーを取り出す。
 *
 * @param string $zip_path バックアップzipのパス。
 * @return array|null snapshot_users_from_backup() と同じ。
 */
function weblock_backup_migration_snapshot_admins_from_backup( $zip_path ) {
	return weblock_backup_migration_snapshot_users_from_backup( $zip_path );
}

/**
 * テーマフォルダが有効か（style.css があり、子テーマなら親も存在するか）。
 *
 * @param string $slug テーマフォルダ名。
 * @return bool
 */
function weblock_backup_migration_theme_dir_is_valid( $slug ) {
	$slug = trim( (string) $slug, '/' );
	if ( '' === $slug || false !== strpos( $slug, '..' ) ) {
		return false;
	}
	$style = trailingslashit( WP_CONTENT_DIR ) . 'themes/' . $slug . '/style.css';
	if ( ! is_file( $style ) ) {
		return false;
	}
	$head = (string) @file_get_contents( $style, false, null, 0, 8192 ); // phpcs:ignore
	if ( preg_match( '/^[ \t\/*#@]*Template\s*:\s*(\S+)/mi', $head, $m ) ) {
		$parent = trim( $m[1], '/' );
		if ( '' !== $parent && $parent !== $slug ) {
			return is_file( trailingslashit( WP_CONTENT_DIR ) . 'themes/' . $parent . '/style.css' );
		}
	}
	return true;
}

/**
 * 復元後のテーマ整合を確認し、壊れていれば利用可能なテーマへ切り替える。
 *
 * テーマが入っていない／子テーマの親が無い状態で放置するとサイトが
 * 表示できなくなるため、存在する有効なテーマへフォールバックし、
 * その旨を警告として返す。
 *
 * @return string 警告文。問題なければ空文字。
 */
function weblock_backup_migration_restore_fix_theme() {
	global $wpdb;
	$read_option = static function ( $name ) use ( $wpdb ) {
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $name ) ); // phpcs:ignore
	};
	$stylesheet = $read_option( 'stylesheet' );
	$template   = $read_option( 'template' );
	if ( '' !== $stylesheet && weblock_backup_migration_theme_dir_is_valid( $stylesheet )
		&& ( '' === $template || weblock_backup_migration_theme_dir_is_valid( $template ) ) ) {
		return '';
	}

	// 利用可能なテーマを探す（子テーマでないものを優先）。
	$themes_dir = trailingslashit( WP_CONTENT_DIR ) . 'themes/';
	$candidates = array();
	$entries    = is_dir( $themes_dir ) ? scandir( $themes_dir ) : array();
	foreach ( (array) $entries as $entry ) {
		if ( '.' === $entry || '..' === $entry || ! is_dir( $themes_dir . $entry ) ) {
			continue;
		}
		if ( weblock_backup_migration_theme_dir_is_valid( $entry ) ) {
			$head         = (string) @file_get_contents( $themes_dir . $entry . '/style.css', false, null, 0, 8192 ); // phpcs:ignore
			$is_child     = (bool) preg_match( '/^[ \t\/*#@]*Template\s*:/mi', $head );
			$candidates[] = array(
				'slug'  => $entry,
				'child' => $is_child,
			);
		}
	}
	usort(
		$candidates,
		static function ( $a, $b ) {
			return ( $a['child'] ? 1 : 0 ) <=> ( $b['child'] ? 1 : 0 );
		}
	);
	if ( ! $candidates ) {
		return sprintf(
			/* translators: %s: theme slug */
			__( 'テーマ「%s」が見つかりませんでした。テーマファイルを手動で配置してください。', 'weblock-backup-migration' ),
			$stylesheet ?: $template
		);
	}
	$fallback = $candidates[0]['slug'];
	weblock_backup_migration_direct_set_option( 'stylesheet', $fallback );
	weblock_backup_migration_direct_set_option( 'template', $fallback );
	wp_cache_flush();
	return sprintf(
		/* translators: 1: missing theme slug, 2: fallback theme slug */
		__( 'テーマ「%1$s」が見つからない（または子テーマの親テーマが無い）ため、テーマを「%2$s」に切り替えました。元のテーマファイルを配置し直してから、テーマを選び直してください。', 'weblock-backup-migration' ),
		$stylesheet ?: $template,
		$fallback
	);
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
		if ( is_string( $name ) ) {
			$name = str_replace( '\\', '/', $name );
		}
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
			$state['errors'][] = sprintf(
				/* translators: %s: file name */
				__( 'zip内のファイルを読み取れませんでした: %s', 'weblock-backup-migration' ),
				$name
			);
			continue;
		}
		$out = fopen( $dest, 'wb' ); // phpcs:ignore
		if ( ! $out ) {
			$state['errors'][] = sprintf(
				/* translators: %s: file name */
				__( '展開先ファイルを作成できませんでした（書き込み権限・ディスク容量を確認してください）: %s', 'weblock-backup-migration' ),
				$name
			);
			fclose( $in ); // phpcs:ignore
			continue;
		}
		$copied_bytes = stream_copy_to_stream( $in, $out );
		fclose( $out ); // phpcs:ignore
		fclose( $in ); // phpcs:ignore
		$stat = $zip->statIndex( $state['extract_index'] - 1 );
		if ( is_array( $stat ) && isset( $stat['size'] ) && (int) $stat['size'] !== (int) $copied_bytes ) {
			$state['errors'][] = sprintf(
				/* translators: %s: file name */
				__( '展開したファイルのサイズが一致しません（ディスク容量不足の可能性があります）: %s', 'weblock-backup-migration' ),
				$name
			);
		}
	}
	$zip->close();

	if ( $state['extract_index'] >= $state['extract_total'] ) {
		// ファイルを先に展開する。DBを先に上書きすると、テーマ／プラグイン
		// ファイルが無い状態で次のリクエストが起動し、途中で止まった際に
		// テーマが壊れた中途半端なサイトが残るため。
		if ( ! empty( $state['manifest']['include_files'] ) ) {
			$state['phase'] = 'files';
		} elseif ( ! empty( $state['manifest']['include_db'] ) ) {
			$state['phase'] = 'db';
		} else {
			$state['phase'] = 'url';
		}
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
		if ( preg_match( '/-- Table: `([^`]+)`/', $statement, $table_match ) ) {
			$state['db_table'] = $table_match[1];
		}
		$trimmed = trim( preg_replace( '/\A(--[^\n]*\n)+/', '', trim( $statement ) ) );
		if ( '' === $trimmed ) {
			continue;
		}
		if ( '' !== $old_prefix && $old_prefix !== $new_prefix ) {
			$trimmed = str_replace( '`' . $old_prefix, '`' . $new_prefix, $trimmed );
		}
		// 旧バージョンのバックアップでは % が {sha256} に壊れてダンプされて
		// いる。実行前に % へ戻すと、シリアライズデータの文字列長も元の
		// 正しい値に戻る。
		$repaired = 0;
		$trimmed  = weblock_backup_migration_repair_placeholder_in_string( $trimmed, $repaired );
		if ( $repaired > 0 ) {
			$state['placeholder_repairs'] = (int) ( $state['placeholder_repairs'] ?? 0 ) + $repaired;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- 自プラグイン生成のダンプを実行する。
		$result = $wpdb->query( $trimmed );
		if ( false === $result ) {
			fclose( $handle ); // phpcs:ignore
			return new WP_Error(
				'sql_error',
				sprintf(
					/* translators: 1: table name, 2: statement count, 3: database error */
					__( 'データベース復元中にエラーが発生しました（テーブル: %1$s / %2$s 件目）: %3$s', 'weblock-backup-migration' ),
					$state['db_table'] ?: '-',
					number_format_i18n( $state['sql_statements'] + 1 ),
					$wpdb->last_error
				)
			);
		}
		$state['sql_statements']++;
	}
	$state['sql_offset'] = ftell( $handle ); // 未完了の文は sql_buffer に保持しているため読み位置はそのまま。
	$done                = feof( $handle ) && '' === trim( $state['sql_buffer'] );
	fclose( $handle ); // phpcs:ignore

	// DB復元の途中でも、移行先URLとこのプラグインの有効化を毎回固定し直す。
	// options が移行元の内容に置き換わった直後のリクエストで、ドメインが
	// 変わったりプラグインが読み込まれなくなったりして継続不能になるのを防ぐ。
	weblock_backup_migration_restore_keepalive( $state );

	if ( $done ) {
		weblock_backup_migration_restore_fix_after_db( $state );
		$state['phase'] = 'url';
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
 * DB復元の途中でも継続できるよう、移行先URLと自プラグイン有効化を固定する。
 *
 * options テーブルがまだ無い（DROP直後）場合は何もしない。
 *
 * @param array $state 状態。
 */
function weblock_backup_migration_restore_keepalive( $state ) {
	global $wpdb;
	$has_options = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->options ) ); // phpcs:ignore
	if ( ! $has_options ) {
		return;
	}
	if ( ! empty( $state['target_siteurl'] ) ) {
		weblock_backup_migration_direct_set_option( 'siteurl', $state['target_siteurl'] );
	}
	if ( ! empty( $state['target_home'] ) ) {
		weblock_backup_migration_direct_set_option( 'home', $state['target_home'] );
	}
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
}

/**
 * DB復元直後の整合性修正（URL・接頭辞キー・このプラグインの有効化維持）。
 *
 * @param array $state 状態。
 */
function weblock_backup_migration_restore_fix_after_db( &$state ) {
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

	// このサイトの全ユーザーを復活させる（保持が有効な場合。失敗はエラーに残す）。
	weblock_backup_migration_restore_apply_kept_users( $state );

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
		$state['errors'][]    = __( 'バックアップ内に wp-content が見つかりませんでした。ファイルは復元されていません。', 'weblock-backup-migration' );
		$state['files_queue'] = array();
		$state['phase']       = ! empty( $state['manifest']['include_db'] ) ? 'db' : 'url';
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
			// 自プラグインのフォルダ名はインストール方法で変わり得るため動的に判定する。
			$self_dir = 'plugins/' . dirname( plugin_basename( WEBLOCK_BACKUP_MIGRATION_FILE ) );
			if ( $relative === $self_dir || 0 === strpos( $relative, $self_dir . '/' )
				|| preg_match( '#\A(plugins/weblock-backup-migration|uploads/weblock-backups|cache|upgrade)(/|\z)#', $relative ) ) {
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
		$state['phase'] = ! empty( $state['manifest']['include_db'] ) ? 'db' : 'url';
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
				// 内側ジョブの状態を残すと「中断したバックアップ」と誤表示されるため消す。
				weblock_backup_migration_job_delete( $pre['job_id'] );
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
			// テーマ整合を確認し、壊れていれば利用可能なテーマへ切り替える。
			if ( ! empty( $state['manifest']['include_db'] ) ) {
				$state['theme_warning'] = weblock_backup_migration_restore_fix_theme();
				if ( '' !== $state['theme_warning'] ) {
					$state['errors'][] = $state['theme_warning'];
				}
				// 壊れた % 表記（{sha256}）が残っていれば一括修復する。
				// （旧バックアップはDB実行時に戻しているが、URL置換等で
				// 触った行や取りこぼしへの保険。）
				$repair = weblock_backup_migration_repair_placeholder_escapes();
				if ( $repair['replacements'] > 0 ) {
					$state['placeholder_repairs'] = (int) ( $state['placeholder_repairs'] ?? 0 ) + $repair['replacements'];
				}
				// URL置換・修復の後もユーザー保持を無条件で最終確定する
				// （途中で何があっても、完了時点で保持が効いている状態にする）。
				weblock_backup_migration_restore_apply_kept_users( $state );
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
				'kept_users'       => $state['kept_users'] ?? null,
				'kept_admin'       => $state['kept_users'] ?? null,
				'placeholder_repairs' => (int) ( $state['placeholder_repairs'] ?? 0 ),
				'theme_warning'    => $state['theme_warning'] ?? '',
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
				'progress' => 25 + (int) ( 10 * $state['extract_index'] / $total ),
				'label'    => __( 'バックアップを展開しています…', 'weblock-backup-migration' ),
			);
		case 'db':
			return array(
				'progress' => 70,
				'label'    => sprintf(
					/* translators: %s: statement count */
					__( 'データベースを復元しています（%s 件実行）', 'weblock-backup-migration' ),
					number_format_i18n( $state['sql_statements'] )
				),
			);
		case 'files':
			return array(
				'progress' => 50,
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
