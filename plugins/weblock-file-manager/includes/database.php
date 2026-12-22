<?php
/**
 * WeBlock File Manager — database operations (AJAX).
 *
 * Browsing and row editing are available to manage_options users.
 * Row deletion requires the allow_delete setting and SQL execution
 * requires the allow_sql setting; both default to OFF.
 *
 * Table names are validated against the live table list before use and
 * column names against the table definition, so identifiers are never
 * taken raw from the request.
 *
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List of tables in the current database.
 *
 * @return string[]
 */
function weblock_file_manager_db_tables() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$tables = $wpdb->get_col( 'SHOW TABLES' );
	return is_array( $tables ) ? $tables : array();
}

/**
 * Validate a requested table name against the live table list.
 *
 * @param string $table Requested table.
 * @return string|false The exact table name, or false.
 */
function weblock_file_manager_db_valid_table( $table ) {
	if ( ! is_string( $table ) || '' === $table ) {
		return false;
	}
	foreach ( weblock_file_manager_db_tables() as $known ) {
		if ( $known === $table ) {
			return $known;
		}
	}
	return false;
}

/**
 * Column definitions for a table.
 *
 * @param string $table Validated table name.
 * @return array<int, array{Field:string,Type:string,Null:string,Key:string,Default:mixed,Extra:string}>
 */
function weblock_file_manager_db_columns( $table ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$cols = $wpdb->get_results( 'DESCRIBE `' . str_replace( '`', '``', $table ) . '`', ARRAY_A );
	return is_array( $cols ) ? $cols : array();
}

/**
 * Primary key column names for a table.
 *
 * @param array $columns Result of weblock_file_manager_db_columns().
 * @return string[]
 */
function weblock_file_manager_db_primary_key( $columns ) {
	$pk = array();
	foreach ( $columns as $col ) {
		if ( isset( $col['Key'] ) && 'PRI' === $col['Key'] ) {
			$pk[] = $col['Field'];
		}
	}
	return $pk;
}

/**
 * Build a WHERE clause matching a row by its primary key values.
 *
 * @param string[] $pk      Primary key columns.
 * @param array    $values  Values keyed by column name.
 * @return string|false SQL fragment (without WHERE) or false.
 */
function weblock_file_manager_db_pk_where( $pk, $values ) {
	global $wpdb;
	$parts = array();
	foreach ( $pk as $col ) {
		if ( ! array_key_exists( $col, $values ) ) {
			return false;
		}
		$parts[] = $wpdb->prepare( '`' . str_replace( '`', '``', $col ) . '` = %s', (string) $values[ $col ] ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
	return empty( $parts ) ? false : implode( ' AND ', $parts );
}

/**
 * Table list with row counts and sizes.
 */
function weblock_file_manager_ajax_db_tables() {
	weblock_file_manager_ajax_guard();
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );
	$out  = array();
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$size = (int) ( isset( $row['Data_length'] ) ? $row['Data_length'] : 0 ) + (int) ( isset( $row['Index_length'] ) ? $row['Index_length'] : 0 );
		$out[] = array(
			'name'      => $row['Name'],
			'rows'      => isset( $row['Rows'] ) ? (int) $row['Rows'] : 0,
			'size'      => $size,
			'sizeLabel' => weblock_file_manager_format_size( $size ),
			'engine'    => isset( $row['Engine'] ) ? (string) $row['Engine'] : '',
		);
	}
	wp_send_json_success( array( 'tables' => $out ) );
}
add_action( 'wp_ajax_wbfm_db_tables', 'weblock_file_manager_ajax_db_tables' );

/**
 * Browse rows of one table: pagination + keyword search across
 * text-like columns.
 */
function weblock_file_manager_ajax_db_rows() {
	weblock_file_manager_ajax_guard();
	global $wpdb;
	$table = weblock_file_manager_db_valid_table( weblock_file_manager_post_string( 'table' ) );
	if ( false === $table ) {
		wp_send_json_error( array( 'message' => 'テーブルが見つかりません。' ), 400 );
	}
	$columns = weblock_file_manager_db_columns( $table );
	if ( empty( $columns ) ) {
		wp_send_json_error( array( 'message' => 'テーブルの情報を取得できませんでした。' ), 400 );
	}
	$fields  = array_column( $columns, 'Field' );
	$pk      = weblock_file_manager_db_primary_key( $columns );
	$search  = weblock_file_manager_post_string( 'search' );
	$page    = max( 1, (int) weblock_file_manager_post_string( 'page', '1' ) );
	$per     = 50;
	$offset  = ( $page - 1 ) * $per;
	$tname   = '`' . str_replace( '`', '``', $table ) . '`';
	$where   = '';
	if ( '' !== $search ) {
		$likes = array();
		foreach ( $columns as $col ) {
			if ( preg_match( '/(char|text|enum|set)/i', (string) $col['Type'] ) ) {
				$likes[] = $wpdb->prepare( '`' . str_replace( '`', '``', $col['Field'] ) . '` LIKE %s', '%' . $wpdb->esc_like( $search ) . '%' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}
		}
		if ( ! empty( $likes ) ) {
			$where = ' WHERE (' . implode( ' OR ', $likes ) . ')';
		}
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $tname$where" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $tname$where LIMIT %d OFFSET %d", $per, $offset ), ARRAY_A );
	$out  = array();
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$cells = array();
		foreach ( $fields as $field ) {
			$value   = $row[ $field ];
			$cells[] = array(
				'field' => $field,
				'value' => null === $value ? null : (string) $value,
			);
		}
		$pk_values = array();
		foreach ( $pk as $col ) {
			$pk_values[ $col ] = null === $row[ $col ] ? null : (string) $row[ $col ];
		}
		$out[] = array(
			'cells' => $cells,
			'pk'    => $pk_values,
		);
	}
	wp_send_json_success(
		array(
			'table'   => $table,
			'fields'  => $fields,
			'pk'      => $pk,
			'rows'    => $out,
			'total'   => $total,
			'page'    => $page,
			'perPage' => $per,
			'pages'   => max( 1, (int) ceil( $total / $per ) ),
		)
	);
}
add_action( 'wp_ajax_wbfm_db_rows', 'weblock_file_manager_ajax_db_rows' );

/**
 * Update one row, identified by its primary key.
 */
function weblock_file_manager_ajax_db_update_row() {
	weblock_file_manager_ajax_guard();
	global $wpdb;
	$table = weblock_file_manager_db_valid_table( weblock_file_manager_post_string( 'table' ) );
	if ( false === $table ) {
		wp_send_json_error( array( 'message' => 'テーブルが見つかりません。' ), 400 );
	}
	$columns = weblock_file_manager_db_columns( $table );
	$pk      = weblock_file_manager_db_primary_key( $columns );
	if ( empty( $pk ) ) {
		wp_send_json_error( array( 'message' => '主キーがないテーブルでは行を編集できません。' ), 400 );
	}
	$pk_input = isset( $_POST['pk'] ) && is_array( $_POST['pk'] ) ? wp_unslash( $_POST['pk'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in guard.
	$where    = weblock_file_manager_db_pk_where( $pk, $pk_input );
	if ( false === $where ) {
		wp_send_json_error( array( 'message' => '行を特定できませんでした。' ), 400 );
	}
	$values_input = isset( $_POST['values'] ) && is_array( $_POST['values'] ) ? wp_unslash( $_POST['values'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$known_fields = array_column( $columns, 'Field' );
	$data         = array();
	foreach ( $values_input as $field => $value ) {
		if ( in_array( $field, $known_fields, true ) && is_string( $value ) ) {
			$data[ $field ] = $value;
		}
	}
	if ( empty( $data ) ) {
		wp_send_json_error( array( 'message' => '変更する値がありません。' ), 400 );
	}
	$tname = '`' . str_replace( '`', '``', $table ) . '`';
	$sets  = array();
	foreach ( $data as $field => $value ) {
		$sets[] = $wpdb->prepare( '`' . str_replace( '`', '``', $field ) . '` = %s', $value ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$result = $wpdb->query( "UPDATE $tname SET " . implode( ', ', $sets ) . " WHERE $where" );
	if ( false === $result ) {
		wp_send_json_error( array( 'message' => '更新に失敗しました: ' . $wpdb->last_error ), 400 );
	}
	wp_send_json_success( array( 'message' => '行を更新しました。' ) );
}
add_action( 'wp_ajax_wbfm_db_update_row', 'weblock_file_manager_ajax_db_update_row' );

/**
 * Delete one row, identified by its primary key.
 * Requires the allow_delete setting.
 */
function weblock_file_manager_ajax_db_delete_row() {
	weblock_file_manager_ajax_guard();
	$settings = weblock_file_manager_settings();
	if ( ! $settings['allow_delete'] ) {
		wp_send_json_error( array( 'message' => '削除は設定で無効化されています。設定タブで「削除操作を有効化」をオンにしてください。' ), 403 );
	}
	global $wpdb;
	$table = weblock_file_manager_db_valid_table( weblock_file_manager_post_string( 'table' ) );
	if ( false === $table ) {
		wp_send_json_error( array( 'message' => 'テーブルが見つかりません。' ), 400 );
	}
	$columns = weblock_file_manager_db_columns( $table );
	$pk      = weblock_file_manager_db_primary_key( $columns );
	if ( empty( $pk ) ) {
		wp_send_json_error( array( 'message' => '主キーがないテーブルでは行を削除できません。' ), 400 );
	}
	$pk_input = isset( $_POST['pk'] ) && is_array( $_POST['pk'] ) ? wp_unslash( $_POST['pk'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in guard.
	$where    = weblock_file_manager_db_pk_where( $pk, $pk_input );
	if ( false === $where ) {
		wp_send_json_error( array( 'message' => '行を特定できませんでした。' ), 400 );
	}
	$tname = '`' . str_replace( '`', '``', $table ) . '`';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$result = $wpdb->query( "DELETE FROM $tname WHERE $where" );
	if ( false === $result ) {
		wp_send_json_error( array( 'message' => '削除に失敗しました: ' . $wpdb->last_error ), 400 );
	}
	wp_send_json_success( array( 'message' => '行を削除しました。' ) );
}
add_action( 'wp_ajax_wbfm_db_delete_row', 'weblock_file_manager_ajax_db_delete_row' );

/**
 * Run one SQL statement. Requires the allow_sql setting.
 *
 * SELECT-like statements return up to 200 rows; anything else returns
 * the affected row count. Multiple statements are not supported by
 * $wpdb and will surface as an error.
 */
function weblock_file_manager_ajax_db_sql() {
	weblock_file_manager_ajax_guard();
	$settings = weblock_file_manager_settings();
	if ( ! $settings['allow_sql'] ) {
		wp_send_json_error( array( 'message' => 'SQL実行は設定で無効化されています。設定タブで「SQL実行を有効化」をオンにしてください。' ), 403 );
	}
	global $wpdb;
	$sql = trim( weblock_file_manager_post_string( 'sql' ) );
	if ( '' === $sql ) {
		wp_send_json_error( array( 'message' => 'SQLを入力してください。' ), 400 );
	}
	$is_select = (bool) preg_match( '/^(SELECT|SHOW|DESCRIBE|DESC|EXPLAIN)\b/i', $sql );
	if ( $is_select ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( null === $rows && '' !== $wpdb->last_error ) {
			wp_send_json_error( array( 'message' => 'エラー: ' . $wpdb->last_error ), 400 );
		}
		$rows    = is_array( $rows ) ? $rows : array();
		$limited = count( $rows ) > 200;
		wp_send_json_success(
			array(
				'type'    => 'rows',
				'fields'  => empty( $rows ) ? array() : array_keys( $rows[0] ),
				'rows'    => array_slice( $rows, 0, 200 ),
				'count'   => count( $rows ),
				'limited' => $limited,
			)
		);
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	$result = $wpdb->query( $sql );
	if ( false === $result ) {
		wp_send_json_error( array( 'message' => 'エラー: ' . $wpdb->last_error ), 400 );
	}
	wp_send_json_success(
		array(
			'type'    => 'affected',
			'count'   => (int) $result,
			'message' => $result . ' 件の行に影響しました。',
		)
	);
}
add_action( 'wp_ajax_wbfm_db_sql', 'weblock_file_manager_ajax_db_sql' );
