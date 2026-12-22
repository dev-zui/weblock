<?php
/**
 * Local JSON sync (ACF Local JSON equivalent) for field groups.
 *
 * When the active theme contains a "weblock-cf-json" folder, field
 * groups are written there as JSON on save, and on admin load any
 * JSON file newer than the stored group is imported back. When the
 * folder does not exist or is not writable the feature quietly
 * disables itself (writes are skipped); the tools page only shows
 * the current status.
 *
 * The folder can be relocated with the 'weblock_cf_json_dir'
 * filter (return an absolute path).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Local JSON directory (in the active theme by default).
 *
 * @return string Absolute path, or '' when unavailable.
 */
function weblock_cf_local_json_dir() {
	$dir = '';
	if ( function_exists( 'get_stylesheet_directory' ) ) {
		$dir = get_stylesheet_directory() . '/weblock-cf-json';
	}
	/**
	 * Filter the Local JSON directory.
	 *
	 * @param string $dir Absolute path.
	 */
	$dir = apply_filters( 'weblock_cf_json_dir', $dir );
	return is_string( $dir ) ? rtrim( $dir, '/\\' ) : '';
}

/**
 * Local JSON status for display on the tools page.
 *
 * @return array { dir, exists, writable, count }
 */
function weblock_cf_local_json_status() {
	$dir      = weblock_cf_local_json_dir();
	$exists   = '' !== $dir && is_dir( $dir );
	$writable = $exists && is_writable( $dir );
	$count    = 0;
	if ( $exists ) {
		$files = glob( $dir . '/*.json' );
		$count = is_array( $files ) ? count( $files ) : 0;
	}
	return array(
		'dir'      => $dir,
		'exists'   => $exists,
		'writable' => $writable,
		'count'    => $count,
	);
}

/**
 * JSON filename for a group (its stored key).
 *
 * @param array $group Field group.
 * @return string
 */
function weblock_cf_local_json_filename( $group ) {
	$key = isset( $group['key'] ) && '' !== $group['key'] ? (string) $group['key'] : 'group_' . ( isset( $group['ID'] ) ? $group['ID'] : 'unknown' );
	return sanitize_file_name( $key ) . '.json';
}

/**
 * Write one group to the Local JSON folder. Silently does nothing
 * when the folder is missing / not writable, and never writes
 * while a sync import is running (that would make the file look
 * newer than the database forever).
 *
 * @param int $group_id Group ID.
 */
function weblock_cf_local_json_write_group( $group_id ) {
	if ( ! empty( $GLOBALS['wbcf_local_json_syncing'] ) ) {
		return;
	}
	$status = weblock_cf_local_json_status();
	if ( ! $status['writable'] ) {
		return;
	}
	$group = weblock_cf_get_group( $group_id );
	if ( ! $group || ! function_exists( 'weblock_cf_group_export_array' ) ) {
		return;
	}
	$item             = weblock_cf_group_export_array( $group );
	$item['modified'] = time();
	$path             = $status['dir'] . '/' . weblock_cf_local_json_filename( $group );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	file_put_contents( $path, wp_json_encode( $item, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
}
add_action( 'weblock_cf_group_saved', 'weblock_cf_local_json_write_group' );

/**
 * Remove a group's JSON file when the group is deleted.
 *
 * @param int $post_id Post ID being deleted.
 */
function weblock_cf_local_json_delete_group_file( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'wb_field_group' !== $post->post_type ) {
		return;
	}
	$status = weblock_cf_local_json_status();
	if ( ! $status['exists'] ) {
		return;
	}
	$key  = get_post_meta( $post_id, '_wbcf_key', true );
	$path = $status['dir'] . '/' . sanitize_file_name( (string) $key ) . '.json';
	if ( $key && file_exists( $path ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		unlink( $path );
	}
}
add_action( 'before_delete_post', 'weblock_cf_local_json_delete_group_file' );

/**
 * Import JSON files that are newer than the stored group (or whose
 * group does not exist yet). Runs on admin_init; a missing folder
 * makes this a no-op.
 */
function weblock_cf_local_json_sync() {
	$status = weblock_cf_local_json_status();
	if ( ! $status['exists'] ) {
		return;
	}
	$files = glob( $status['dir'] . '/*.json' );
	if ( ! is_array( $files ) ) {
		return;
	}
	$GLOBALS['wbcf_local_json_syncing'] = true;
	foreach ( $files as $file ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $file );
		$data     = json_decode( (string) $contents, true );
		if ( ! is_array( $data ) ) {
			continue;
		}
		// A file holds one group object; tolerate a one-item list.
		$items = weblock_cf_normalize_import_data( $data );
		foreach ( $items as $item ) {
			if ( 'group' !== weblock_cf_classify_import_item( $item ) ) {
				continue;
			}
			$key      = isset( $item['key'] ) ? (string) $item['key'] : '';
			$existing = $key ? weblock_cf_find_group_by_key( $key ) : null;
			if ( $existing ) {
				$post = get_post( $existing['ID'] );
				$db_time = $post ? strtotime( (string) $post->post_modified ) : 0;
				// The "modified" stamp inside the file wins when
				// present (it survives file copies); otherwise fall
				// back to the file's mtime.
				$file_time = isset( $item['modified'] ) && is_numeric( $item['modified'] ) ? (int) $item['modified'] : (int) filemtime( $file );
				if ( $file_time <= $db_time ) {
					continue;
				}
				weblock_cf_import_acf_group_array( $item, $existing['ID'] );
			} else {
				weblock_cf_import_acf_group_array( $item );
			}
		}
	}
	$GLOBALS['wbcf_local_json_syncing'] = false;
}
add_action( 'admin_init', 'weblock_cf_local_json_sync' );
