<?php
/**
 * WeBlock File Manager — file operations (AJAX + download).
 *
 * Every handler requires manage_options and a valid nonce.
 * Write operations refuse wp-config.php and this plugin's own folder.
 * Deletion additionally requires the allow_delete setting.
 *
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Send a JSON error for a bad path and die.
 *
 * @param string $message Error message.
 */
function weblock_file_manager_path_error( $message = 'パスが正しくありません。' ) {
	wp_send_json_error( array( 'message' => $message ), 400 );
}

/**
 * List one directory.
 */
function weblock_file_manager_ajax_list_dir() {
	weblock_file_manager_ajax_guard();
	$rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $rel ) {
		weblock_file_manager_path_error();
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs || ! is_dir( $abs ) ) {
		weblock_file_manager_path_error( 'フォルダが見つかりません。' );
	}
	$entries = array();
	$handle  = opendir( $abs );
	if ( false === $handle ) {
		weblock_file_manager_path_error( 'フォルダを開けませんでした。' );
	}
	while ( false !== ( $name = readdir( $handle ) ) ) {
		if ( '.' === $name || '..' === $name ) {
			continue;
		}
		$full  = $abs . '/' . $name;
		$isdir = is_dir( $full );
		$erel  = '' === $rel ? $name : $rel . '/' . $name;
		$entries[] = array(
			'name'      => $name,
			'path'      => $erel,
			'type'      => $isdir ? 'dir' : 'file',
			'perms'     => weblock_file_manager_perms_string( $full ),
			'typeLabel' => weblock_file_manager_type_label( $name, $isdir ),
			'size'      => $isdir ? 0 : (int) filesize( $full ),
			'sizeLabel' => $isdir ? '—' : weblock_file_manager_format_size( filesize( $full ) ),
			'modified'  => date_i18n( 'Y-m-d H:i', filemtime( $full ) ),
			'writable'  => is_writable( $full ),
			'text'      => ! $isdir && weblock_file_manager_is_text_file( $name ),
			'locked'    => ! weblock_file_manager_write_allowed( $erel ),
		);
	}
	closedir( $handle );
	usort(
		$entries,
		static function ( $a, $b ) {
			if ( $a['type'] !== $b['type'] ) {
				return 'dir' === $a['type'] ? -1 : 1;
			}
			return strcasecmp( $a['name'], $b['name'] );
		}
	);
	wp_send_json_success(
		array(
			'path'    => $rel,
			'entries' => $entries,
		)
	);
}
add_action( 'wp_ajax_wbfm_list_dir', 'weblock_file_manager_ajax_list_dir' );

/**
 * Read a text file for the editor / viewer.
 */
function weblock_file_manager_ajax_read_file() {
	weblock_file_manager_ajax_guard();
	$rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $rel ) {
		weblock_file_manager_path_error();
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs || ! is_file( $abs ) ) {
		weblock_file_manager_path_error( 'ファイルが見つかりません。' );
	}
	if ( ! weblock_file_manager_is_text_file( basename( $abs ) ) ) {
		weblock_file_manager_path_error( 'テキストファイルではないため表示できません。ダウンロードをご利用ください。' );
	}
	if ( filesize( $abs ) > 2 * 1024 * 1024 ) {
		weblock_file_manager_path_error( 'ファイルが大きすぎるため表示できません（上限2MB）。ダウンロードをご利用ください。' );
	}
	$content = file_get_contents( $abs ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $content ) {
		weblock_file_manager_path_error( 'ファイルを読み込めませんでした。' );
	}
	if ( ! mb_check_encoding( $content, 'UTF-8' ) ) {
		weblock_file_manager_path_error( 'UTF-8ではないため表示できません。ダウンロードをご利用ください。' );
	}
	wp_send_json_success(
		array(
			'path'     => $rel,
			'name'     => basename( $abs ),
			'content'  => $content,
			'editable' => weblock_file_manager_write_allowed( $rel ) && is_writable( $abs ),
			'locked'   => ! weblock_file_manager_write_allowed( $rel ),
		)
	);
}
add_action( 'wp_ajax_wbfm_read_file', 'weblock_file_manager_ajax_read_file' );

/**
 * Save an edited text file.
 */
function weblock_file_manager_ajax_save_file() {
	weblock_file_manager_ajax_guard();
	$rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $rel ) {
		weblock_file_manager_path_error();
	}
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'このファイルは保護されているため編集できません。' );
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs || ! is_file( $abs ) ) {
		weblock_file_manager_path_error( 'ファイルが見つかりません。' );
	}
	$content = weblock_file_manager_post_string( 'content' );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	if ( false === file_put_contents( $abs, $content ) ) {
		weblock_file_manager_path_error( '保存できませんでした。' );
	}
	wp_send_json_success( array( 'message' => '保存しました。' ) );
}
add_action( 'wp_ajax_wbfm_save_file', 'weblock_file_manager_ajax_save_file' );

/**
 * Create a new empty file.
 */
function weblock_file_manager_ajax_create_file() {
	weblock_file_manager_ajax_guard();
	$dir_rel  = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	$name     = weblock_file_manager_post_string( 'name' );
	$filename = basename( str_replace( '\\', '/', $name ) );
	if ( false === $dir_rel || '' === $filename || '.' === $filename || '..' === $filename ) {
		weblock_file_manager_path_error( 'ファイル名が正しくありません。' );
	}
	$rel = '' === $dir_rel ? $filename : $dir_rel . '/' . $filename;
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'この場所には作成できません。' );
	}
	$abs = weblock_file_manager_resolve( $rel, false );
	if ( false === $abs || file_exists( $abs ) ) {
		weblock_file_manager_path_error( '同じ名前のファイルが既にあります。' );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	if ( false === file_put_contents( $abs, '' ) ) {
		weblock_file_manager_path_error( '作成できませんでした。' );
	}
	wp_send_json_success( array( 'message' => 'ファイルを作成しました。', 'path' => $rel ) );
}
add_action( 'wp_ajax_wbfm_create_file', 'weblock_file_manager_ajax_create_file' );

/**
 * Create a new folder.
 */
function weblock_file_manager_ajax_create_dir() {
	weblock_file_manager_ajax_guard();
	$dir_rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	$name    = weblock_file_manager_post_string( 'name' );
	$dirname = basename( str_replace( '\\', '/', $name ) );
	if ( false === $dir_rel || '' === $dirname || '.' === $dirname || '..' === $dirname ) {
		weblock_file_manager_path_error( 'フォルダ名が正しくありません。' );
	}
	$rel = '' === $dir_rel ? $dirname : $dir_rel . '/' . $dirname;
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'この場所には作成できません。' );
	}
	$abs = weblock_file_manager_resolve( $rel, false );
	if ( false === $abs || file_exists( $abs ) ) {
		weblock_file_manager_path_error( '同じ名前のフォルダが既にあります。' );
	}
	if ( ! wp_mkdir_p( $abs ) ) {
		weblock_file_manager_path_error( '作成できませんでした。' );
	}
	wp_send_json_success( array( 'message' => 'フォルダを作成しました。', 'path' => $rel ) );
}
add_action( 'wp_ajax_wbfm_create_dir', 'weblock_file_manager_ajax_create_dir' );

/**
 * Rename a file or folder (same directory only).
 */
function weblock_file_manager_ajax_rename() {
	weblock_file_manager_ajax_guard();
	$rel  = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	$name = weblock_file_manager_post_string( 'name' );
	$new  = basename( str_replace( '\\', '/', $name ) );
	if ( false === $rel || '' === $rel || '' === $new || '.' === $new || '..' === $new ) {
		weblock_file_manager_path_error( '名前が正しくありません。' );
	}
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'この項目は保護されているため名前を変更できません。' );
	}
	$parent   = dirname( $rel );
	$new_rel  = '.' === $parent ? $new : $parent . '/' . $new;
	if ( ! weblock_file_manager_write_allowed( $new_rel ) ) {
		weblock_file_manager_path_error( 'その名前には変更できません。' );
	}
	$abs     = weblock_file_manager_resolve( $rel, true );
	$new_abs = weblock_file_manager_resolve( $new_rel, false );
	if ( false === $abs || false === $new_abs || file_exists( $new_abs ) ) {
		weblock_file_manager_path_error( '対象が見つからないか、同じ名前が既にあります。' );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
	if ( ! rename( $abs, $new_abs ) ) {
		weblock_file_manager_path_error( '名前を変更できませんでした。' );
	}
	wp_send_json_success( array( 'message' => '名前を変更しました。', 'path' => $new_rel ) );
}
add_action( 'wp_ajax_wbfm_rename', 'weblock_file_manager_ajax_rename' );

/**
 * Recursively copy a file or directory tree.
 *
 * Symlinks are skipped entirely: following one for its content could
 * pull a file from outside the managed root into the site, and a
 * symlinked directory is never descended into.
 *
 * @param string $src  Absolute source path.
 * @param string $dest Absolute destination path (must not exist).
 * @return bool
 */
function weblock_file_manager_copy_tree( $src, $dest ) {
	if ( is_link( $src ) ) {
		return true;
	}
	if ( is_dir( $src ) ) {
		if ( ! wp_mkdir_p( $dest ) ) {
			return false;
		}
		$items = scandir( $src );
		if ( false === $items ) {
			return false;
		}
		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			if ( ! weblock_file_manager_copy_tree( $src . '/' . $item, $dest . '/' . $item ) ) {
				return false;
			}
		}
		return true;
	}
	return copy( $src, $dest ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
}

/**
 * Copy a file or folder within the same directory, under a new name
 * supplied by the client (same collision rule as rename: an existing
 * name is an error).
 */
function weblock_file_manager_ajax_copy() {
	weblock_file_manager_ajax_guard();
	$rel  = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	$name = weblock_file_manager_post_string( 'name' );
	$new  = basename( str_replace( '\\', '/', $name ) );
	if ( false === $rel || '' === $rel || '' === $new || '.' === $new || '..' === $new ) {
		weblock_file_manager_path_error( '名前が正しくありません。' );
	}
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'この項目は保護されているためコピーできません。' );
	}
	$parent  = dirname( $rel );
	$new_rel = '.' === $parent ? $new : $parent . '/' . $new;
	if ( ! weblock_file_manager_write_allowed( $new_rel ) ) {
		weblock_file_manager_path_error( 'その名前ではコピーできません。' );
	}
	$abs     = weblock_file_manager_resolve( $rel, true );
	$new_abs = weblock_file_manager_resolve( $new_rel, false );
	if ( false === $abs || false === $new_abs || file_exists( $new_abs ) ) {
		weblock_file_manager_path_error( '対象が見つからないか、同じ名前が既にあります。' );
	}
	if ( ! weblock_file_manager_copy_tree( $abs, $new_abs ) ) {
		weblock_file_manager_path_error( 'コピーできませんでした。' );
	}
	wp_send_json_success( array( 'message' => 'コピーしました。', 'path' => $new_rel ) );
}
add_action( 'wp_ajax_wbfm_copy', 'weblock_file_manager_ajax_copy' );

/**
 * Change permissions (chmod) of a file or folder.
 *
 * Only 3-4 digit octal modes are accepted; protected paths are refused
 * through the same write_allowed() guard as every other write.
 */
function weblock_file_manager_ajax_chmod() {
	weblock_file_manager_ajax_guard();
	$rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $rel || '' === $rel ) {
		weblock_file_manager_path_error();
	}
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'この項目は保護されているためパーミッションを変更できません。' );
	}
	$mode = weblock_file_manager_post_string( 'mode' );
	if ( ! preg_match( '/^[0-7]{3,4}$/', $mode ) ) {
		weblock_file_manager_path_error( 'パーミッションは8進数の3〜4桁で入力してください（例: 644、755）。' );
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs ) {
		weblock_file_manager_path_error( '対象が見つかりません。' );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
	if ( ! @chmod( $abs, octdec( $mode ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		weblock_file_manager_path_error( 'パーミッションを変更できませんでした。' );
	}
	clearstatcache( true, $abs );
	wp_send_json_success(
		array(
			'message' => 'パーミッションを変更しました。',
			'perms'   => weblock_file_manager_perms_string( $abs ),
		)
	);
}
add_action( 'wp_ajax_wbfm_chmod', 'weblock_file_manager_ajax_chmod' );

/**
 * Recursively delete a directory tree.
 *
 * @param string $dir Absolute path.
 * @return bool
 */
function weblock_file_manager_delete_tree( $dir ) {
	$items = scandir( $dir );
	if ( false === $items ) {
		return false;
	}
	foreach ( $items as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}
		$path = $dir . '/' . $item;
		if ( is_dir( $path ) && ! is_link( $path ) ) {
			if ( ! weblock_file_manager_delete_tree( $path ) ) {
				return false;
			}
		} elseif ( ! unlink( $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			return false;
		}
	}
	return rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rmdir_rmdir
}

/**
 * Delete a file or folder. Requires the allow_delete setting.
 */
function weblock_file_manager_ajax_delete() {
	weblock_file_manager_ajax_guard();
	$settings = weblock_file_manager_settings();
	if ( ! $settings['allow_delete'] ) {
		wp_send_json_error( array( 'message' => '削除は設定で無効化されています。設定タブで「削除操作を有効化」をオンにしてください。' ), 403 );
	}
	$rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $rel || '' === $rel ) {
		weblock_file_manager_path_error();
	}
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'この項目は保護されているため削除できません。' );
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs ) {
		weblock_file_manager_path_error( '対象が見つかりません。' );
	}
	$ok = is_dir( $abs ) && ! is_link( $abs )
		? weblock_file_manager_delete_tree( $abs )
		: unlink( $abs ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
	if ( ! $ok ) {
		weblock_file_manager_path_error( '削除できませんでした。' );
	}
	wp_send_json_success( array( 'message' => '削除しました。' ) );
}
add_action( 'wp_ajax_wbfm_delete', 'weblock_file_manager_ajax_delete' );

/**
 * Handle an uploaded file into the current directory.
 */
function weblock_file_manager_ajax_upload() {
	weblock_file_manager_ajax_guard();
	$dir_rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $dir_rel ) {
		weblock_file_manager_path_error();
	}
	if ( ! isset( $_FILES['file'] ) || ! is_array( $_FILES['file'] ) || UPLOAD_ERR_OK !== (int) $_FILES['file']['error'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in guard.
		weblock_file_manager_path_error( 'アップロードに失敗しました。' );
	}
	$name = basename( str_replace( '\\', '/', sanitize_file_name( wp_unslash( $_FILES['file']['name'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( '' === $name ) {
		weblock_file_manager_path_error( 'ファイル名が正しくありません。' );
	}
	$rel = '' === $dir_rel ? $name : $dir_rel . '/' . $name;
	if ( ! weblock_file_manager_write_allowed( $rel ) ) {
		weblock_file_manager_path_error( 'この場所にはアップロードできません。' );
	}
	$dir_abs = weblock_file_manager_resolve( $dir_rel, true );
	$dest    = weblock_file_manager_resolve( $rel, false );
	if ( false === $dir_abs || false === $dest || ! is_dir( $dir_abs ) ) {
		weblock_file_manager_path_error( 'アップロード先が見つかりません。' );
	}
	if ( file_exists( $dest ) ) {
		$overwrite = '1' === weblock_file_manager_post_string( 'overwrite' );
		if ( ! $overwrite ) {
			// Let the UI ask the user whether to overwrite.
			wp_send_json_error( array( 'message' => '同じ名前のファイルが既にあります。', 'code' => 'exists', 'name' => $name ) );
		}
		if ( is_dir( $dest ) ) {
			weblock_file_manager_path_error( '同じ名前のフォルダがあるため上書きできません。' );
		}
	}
	if ( ! move_uploaded_file( wp_unslash( $_FILES['file']['tmp_name'] ), $dest ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		weblock_file_manager_path_error( 'アップロードに失敗しました。' );
	}
	wp_send_json_success( array( 'message' => 'アップロードしました。', 'path' => $rel ) );
}
add_action( 'wp_ajax_wbfm_upload', 'weblock_file_manager_ajax_upload' );

/**
 * Create a zip archive of one file / folder next to it.
 */
function weblock_file_manager_ajax_zip_create() {
	weblock_file_manager_ajax_guard();
	if ( ! class_exists( 'ZipArchive' ) ) {
		weblock_file_manager_path_error( 'このサーバーではZipArchiveが使えません。' );
	}
	$rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $rel || '' === $rel ) {
		weblock_file_manager_path_error();
	}
	if ( weblock_file_manager_is_wp_config( $rel ) ) {
		// An archive of wp-config.php would leave a readable copy of the
		// database credentials at a predictable web-accessible URL.
		weblock_file_manager_path_error( 'wp-config.php はzip化できません。' );
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs ) {
		weblock_file_manager_path_error( '対象が見つかりません。' );
	}
	$parent_rel = dirname( $rel );
	$zip_name   = basename( $rel ) . '.zip';
	$zip_rel    = '.' === $parent_rel ? $zip_name : $parent_rel . '/' . $zip_name;
	if ( ! weblock_file_manager_write_allowed( $zip_rel ) ) {
		weblock_file_manager_path_error( 'この場所にはzipを作成できません。' );
	}
	$zip_abs = weblock_file_manager_resolve( $zip_rel, false );
	if ( false === $zip_abs || file_exists( $zip_abs ) ) {
		weblock_file_manager_path_error( '同じ名前のzipが既にあります。' );
	}
	$zip = new ZipArchive();
	if ( true !== $zip->open( $zip_abs, ZipArchive::CREATE ) ) {
		weblock_file_manager_path_error( 'zipを作成できませんでした。' );
	}
	if ( is_dir( $abs ) ) {
		$base   = basename( $abs );
		$prefix = strlen( dirname( $abs ) ) + 1;
		$iter   = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $abs, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::SELF_FIRST
		);
		foreach ( $iter as $item ) {
			if ( $item->isLink() ) {
				// Never archive through a symlink: its target may live
				// outside the managed root.
				continue;
			}
			if ( ! $item->isDir() && weblock_file_manager_is_wp_config( weblock_file_manager_rel_of( $item->getPathname() ) ) ) {
				continue;
			}
			$local = substr( $item->getPathname(), $prefix );
			if ( $item->isDir() ) {
				$zip->addEmptyDir( $local );
			} else {
				$zip->addFile( $item->getPathname(), $local );
			}
		}
		unset( $base );
	} else {
		$zip->addFile( $abs, basename( $abs ) );
	}
	$zip->close();
	wp_send_json_success( array( 'message' => 'zipを作成しました。', 'path' => $zip_rel ) );
}
add_action( 'wp_ajax_wbfm_zip_create', 'weblock_file_manager_ajax_zip_create' );

/**
 * Extract a zip archive into a sibling folder named after the archive.
 */
function weblock_file_manager_ajax_zip_extract() {
	weblock_file_manager_ajax_guard();
	if ( ! class_exists( 'ZipArchive' ) ) {
		weblock_file_manager_path_error( 'このサーバーではZipArchiveが使えません。' );
	}
	$rel = weblock_file_manager_normalize_rel( weblock_file_manager_post_string( 'path' ) );
	if ( false === $rel || 'zip' !== strtolower( pathinfo( $rel, PATHINFO_EXTENSION ) ) ) {
		weblock_file_manager_path_error( 'zipファイルを選択してください。' );
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs || ! is_file( $abs ) ) {
		weblock_file_manager_path_error( 'ファイルが見つかりません。' );
	}
	$parent_rel = dirname( $rel );
	$folder     = pathinfo( $rel, PATHINFO_FILENAME );
	$dest_rel   = '.' === $parent_rel ? $folder : $parent_rel . '/' . $folder;
	if ( ! weblock_file_manager_write_allowed( $dest_rel ) ) {
		weblock_file_manager_path_error( 'この場所には解凍できません。' );
	}
	$dest_abs = weblock_file_manager_resolve( $dest_rel, false );
	if ( false === $dest_abs || file_exists( $dest_abs ) ) {
		weblock_file_manager_path_error( '解凍先フォルダが既にあります。' );
	}
	$zip = new ZipArchive();
	if ( true !== $zip->open( $abs ) ) {
		weblock_file_manager_path_error( 'zipを開けませんでした。' );
	}
	// Refuse entries that would escape the destination (zip slip) and
	// Unix symlink entries: whether extractTo() restores symlinks
	// depends on the server's libzip build, and a restored symlink
	// would let later entries write through it, outside the folder.
	for ( $i = 0; $i < $zip->numFiles; $i++ ) {
		$entry = $zip->getNameIndex( $i );
		if ( false === weblock_file_manager_normalize_rel( $entry ) && '' !== rtrim( $entry, '/' ) ) {
			$zip->close();
			weblock_file_manager_path_error( '危険なパスを含むzipのため解凍を中止しました。' );
		}
		$entry_opsys = 0;
		$entry_attr  = 0;
		if ( $zip->getExternalAttributesIndex( $i, $entry_opsys, $entry_attr )
			&& ( defined( 'ZipArchive::OPSYS_UNIX' ) ? ZipArchive::OPSYS_UNIX : 3 ) === $entry_opsys
			&& 0120000 === ( ( $entry_attr >> 16 ) & 0170000 ) ) {
			$zip->close();
			weblock_file_manager_path_error( 'シンボリックリンクを含むzipのため解凍を中止しました。' );
		}
	}
	if ( ! wp_mkdir_p( $dest_abs ) || ! $zip->extractTo( $dest_abs ) ) {
		$zip->close();
		weblock_file_manager_path_error( '解凍できませんでした。' );
	}
	$zip->close();
	wp_send_json_success( array( 'message' => '解凍しました。', 'path' => $dest_rel ) );
}
add_action( 'wp_ajax_wbfm_zip_extract', 'weblock_file_manager_ajax_zip_extract' );

/**
 * Download a file (admin-post, nonce in the URL).
 */
function weblock_file_manager_download() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '権限がありません。' );
	}
	check_admin_referer( 'weblock_file_manager_download' );
	$rel = isset( $_GET['path'] ) ? weblock_file_manager_normalize_rel( wp_unslash( $_GET['path'] ) ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified by check_admin_referer.
	if ( false === $rel ) {
		wp_die( 'パスが正しくありません。' );
	}
	$abs = weblock_file_manager_resolve( $rel, true );
	if ( false === $abs || ! is_file( $abs ) ) {
		wp_die( 'ファイルが見つかりません。' );
	}
	nocache_headers();
	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename="' . rawurlencode( basename( $abs ) ) . '"' );
	header( 'Content-Length: ' . filesize( $abs ) );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	readfile( $abs );
	exit;
}
add_action( 'admin_post_wbfm_download', 'weblock_file_manager_download' );
