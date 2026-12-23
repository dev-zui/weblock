<?php
/**
 * WeBlock File Manager — shared helpers.
 *
 * Path resolution / protection rules live here so both the file and
 * database layers (and the test harness) share exactly one definition.
 *
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin settings with safe defaults.
 *
 * Dangerous operations are OFF until the administrator explicitly
 * enables them on the settings tab:
 *  - allow_delete: file deletion and database row deletion.
 *  - allow_sql:    arbitrary SQL execution.
 *
 * @return array{allow_delete: bool, allow_sql: bool}
 */
function weblock_file_manager_settings() {
	$raw = get_option( 'weblock_file_manager_settings', array() );
	if ( ! is_array( $raw ) ) {
		$raw = array();
	}
	return array(
		'allow_delete' => ! empty( $raw['allow_delete'] ),
		'allow_sql'    => ! empty( $raw['allow_sql'] ),
	);
}

/**
 * Absolute path of the managed root (the WordPress install root).
 *
 * @return string Path without trailing slash.
 */
function weblock_file_manager_root() {
	return rtrim( wp_normalize_path( ABSPATH ), '/' );
}

/**
 * Normalise a user-supplied relative path.
 *
 * Backslashes become slashes, "." and empty segments are dropped and
 * ".." segments are rejected outright (return value false) instead of
 * being silently resolved, so traversal attempts fail loudly.
 *
 * @param string $rel Relative path from the client.
 * @return string|false Normalised relative path ('' = root) or false.
 */
function weblock_file_manager_normalize_rel( $rel ) {
	if ( ! is_string( $rel ) ) {
		return false;
	}
	$rel   = str_replace( '\\', '/', $rel );
	$parts = array();
	foreach ( explode( '/', $rel ) as $part ) {
		if ( '' === $part || '.' === $part ) {
			continue;
		}
		if ( '..' === $part || false !== strpos( $part, "\0" ) ) {
			return false;
		}
		$parts[] = $part;
	}
	return implode( '/', $parts );
}

/**
 * Resolve a relative path to an absolute path inside the managed root.
 *
 * Existing paths are checked with realpath() so symlinks cannot escape
 * the root. Non-existing paths (new file / folder) are resolved through
 * their nearest existing parent.
 *
 * @param string $rel    Relative path.
 * @param bool   $exists Whether the target must already exist.
 * @return string|false Absolute path, or false when outside the root.
 */
function weblock_file_manager_resolve( $rel, $exists = true ) {
	$rel = weblock_file_manager_normalize_rel( $rel );
	if ( false === $rel ) {
		return false;
	}
	$root = weblock_file_manager_root();
	if ( '' === $rel ) {
		return $root;
	}
	$abs = $root . '/' . $rel;
	if ( file_exists( $abs ) ) {
		$real = realpath( $abs );
		if ( false === $real ) {
			return false;
		}
		$real = wp_normalize_path( $real );
		if ( $real !== $root && 0 !== strpos( $real, $root . '/' ) ) {
			return false;
		}
		return $real;
	}
	if ( $exists ) {
		return false;
	}
	// New path: resolve the longest existing prefix (with symlink
	// checks) and append the not-yet-existing remainder to it.
	$segments = explode( '/', $rel );
	$depth    = 0;
	$probe    = $root;
	while ( $depth < count( $segments ) && file_exists( $probe . '/' . $segments[ $depth ] ) ) {
		$probe .= '/' . $segments[ $depth ];
		$depth++;
	}
	$base = weblock_file_manager_resolve( implode( '/', array_slice( $segments, 0, $depth ) ), true );
	if ( false === $base ) {
		return false;
	}
	$rest = array_slice( $segments, $depth );
	return empty( $rest ) ? $base : $base . '/' . implode( '/', $rest );
}

/**
 * Relative path (from the managed root) for an absolute path.
 *
 * @param string $abs Absolute path.
 * @return string
 */
function weblock_file_manager_rel_of( $abs ) {
	$root = weblock_file_manager_root();
	$abs  = wp_normalize_path( $abs );
	if ( $abs === $root ) {
		return '';
	}
	return substr( $abs, strlen( $root ) + 1 );
}

/**
 * Whether a relative path points at wp-config.php.
 *
 * wp-config.php sits in the install root (or one level above, which is
 * outside the managed root and unreachable anyway).
 *
 * @param string $rel Normalised relative path.
 * @return bool
 */
function weblock_file_manager_is_wp_config( $rel ) {
	return 'wp-config.php' === $rel;
}

/**
 * Whether a relative path is inside this plugin's own folder.
 *
 * @param string $rel Normalised relative path.
 * @return bool
 */
function weblock_file_manager_is_own_dir( $rel ) {
	$own = weblock_file_manager_rel_of( rtrim( WEBLOCK_FILE_MANAGER_DIR, '/' ) );
	return $rel === $own || 0 === strpos( $rel, $own . '/' );
}

/**
 * Whether a write operation (edit / create / upload / rename /
 * delete / extract) may target this relative path.
 *
 * wp-config.php and this plugin's own folder are fully write-locked.
 *
 * @param string $rel Normalised relative path.
 * @return bool
 */
function weblock_file_manager_write_allowed( $rel ) {
	if ( weblock_file_manager_is_wp_config( $rel ) ) {
		return false;
	}
	if ( weblock_file_manager_is_own_dir( $rel ) ) {
		return false;
	}
	return true;
}

/**
 * Permission bits of a path as an octal string ("755", "644", ...).
 *
 * @param string $abs Absolute path.
 * @return string Octal string, or '' when it cannot be read.
 */
function weblock_file_manager_perms_string( $abs ) {
	$perms = @fileperms( $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	if ( false === $perms ) {
		return '';
	}
	$octal = sprintf( '%o', $perms & 07777 );
	return strlen( $octal ) < 3 ? str_pad( $octal, 3, '0', STR_PAD_LEFT ) : $octal;
}

/**
 * Short Japanese type label for a directory entry, FTP-client style
 * ("フォルダ", "PHPファイル", "ZIPアーカイブ", ...).
 *
 * @param string $name   Entry base name.
 * @param bool   $is_dir Whether the entry is a directory.
 * @return string
 */
function weblock_file_manager_type_label( $name, $is_dir ) {
	if ( $is_dir ) {
		return 'フォルダ';
	}
	if ( '.htaccess' === $name ) {
		return '設定ファイル';
	}
	$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$map  = array(
		'php'  => 'PHPファイル',
		'js'   => 'JavaScriptファイル',
		'css'  => 'CSSファイル',
		'scss' => 'SCSSファイル',
		'less' => 'LESSファイル',
		'html' => 'HTMLファイル',
		'htm'  => 'HTMLファイル',
		'txt'  => 'テキストファイル',
		'md'   => 'Markdownファイル',
		'json' => 'JSONファイル',
		'xml'  => 'XMLファイル',
		'yml'  => 'YAMLファイル',
		'yaml' => 'YAMLファイル',
		'ini'  => 'INIファイル',
		'csv'  => 'CSVファイル',
		'sql'  => 'SQLファイル',
		'svg'  => 'SVG画像',
		'po'   => 'POファイル',
		'pot'  => 'POTファイル',
		'log'  => 'ログファイル',
		'conf' => '設定ファイル',
		'zip'  => 'ZIPアーカイブ',
		'gz'   => 'GZアーカイブ',
		'tar'  => 'TARアーカイブ',
		'jpg'  => 'JPEG画像',
		'jpeg' => 'JPEG画像',
		'png'  => 'PNG画像',
		'gif'  => 'GIF画像',
		'webp' => 'WebP画像',
		'ico'  => 'アイコン画像',
		'pdf'  => 'PDFファイル',
		'mp4'  => 'MP4動画',
		'mp3'  => 'MP3音声',
		'woff' => 'フォントファイル',
		'woff2' => 'フォントファイル',
		'ttf'  => 'フォントファイル',
	);
	if ( isset( $map[ $ext ] ) ) {
		return $map[ $ext ];
	}
	if ( '' === $ext ) {
		return 'ファイル';
	}
	return strtoupper( $ext ) . 'ファイル';
}

/**
 * Human readable file size.
 *
 * @param int $bytes Byte count.
 * @return string
 */
function weblock_file_manager_format_size( $bytes ) {
	$bytes = (int) $bytes;
	if ( $bytes < 1024 ) {
		return $bytes . ' B';
	}
	$units = array( 'KB', 'MB', 'GB', 'TB' );
	$value = $bytes;
	$unit  = '';
	foreach ( $units as $unit ) {
		$value /= 1024;
		if ( $value < 1024 ) {
			break;
		}
	}
	return sprintf( '%.1f %s', $value, $unit );
}

/**
 * Extensions treated as text (viewable / editable in the browser).
 *
 * @return string[]
 */
function weblock_file_manager_text_extensions() {
	return array(
		'php', 'js', 'css', 'scss', 'less', 'html', 'htm', 'txt', 'md',
		'json', 'xml', 'yml', 'yaml', 'ini', 'htaccess', 'csv', 'sql',
		'svg', 'po', 'pot', 'log', 'conf',
	);
}

/**
 * Whether a file name looks like an editable text file.
 *
 * @param string $name File base name.
 * @return bool
 */
function weblock_file_manager_is_text_file( $name ) {
	if ( '.htaccess' === $name || 'wp-config.php' === $name ) {
		return true;
	}
	$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	return in_array( $ext, weblock_file_manager_text_extensions(), true );
}

/**
 * Shared AJAX guard: capability + nonce. Sends a JSON error and dies
 * when the check fails.
 */
function weblock_file_manager_ajax_guard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => '権限がありません。' ), 403 );
	}
	check_ajax_referer( 'weblock_file_manager', 'nonce' );
}

/**
 * Read a POST string parameter.
 *
 * @param string $key     Parameter name.
 * @param string $default Default value.
 * @return string
 */
function weblock_file_manager_post_string( $key, $default = '' ) {
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in ajax guard.
		return $default;
	}
	return wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
}
