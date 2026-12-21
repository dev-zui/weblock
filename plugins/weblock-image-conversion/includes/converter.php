<?php
/**
 * Converter: format support detection, image conversion engine,
 * upload-time auto conversion, bulk / single conversion handlers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MIME type for a target format.
 *
 * @param string $format webp|avif.
 * @return string
 */
function weblock_image_conversion_mime( $format ) {
	return 'avif' === $format ? 'image/avif' : 'image/webp';
}

/**
 * File extension for a target format.
 *
 * @param string $format webp|avif.
 * @return string
 */
function weblock_image_conversion_ext( $format ) {
	return 'avif' === $format ? 'avif' : 'webp';
}

/**
 * Whether the server can write the given format (Imagick or GD).
 *
 * @param string $format webp|avif.
 * @return bool
 */
function weblock_image_conversion_format_supported( $format ) {
	static $cache = array();
	if ( isset( $cache[ $format ] ) ) {
		return $cache[ $format ];
	}
	$supported = false;
	if ( class_exists( 'Imagick' ) ) {
		try {
			$formats   = array_map( 'strtoupper', Imagick::queryFormats() );
			$supported = in_array( strtoupper( $format ), $formats, true );
		} catch ( Exception $e ) {
			$supported = false;
		}
	}
	if ( ! $supported ) {
		if ( 'webp' === $format ) {
			$supported = function_exists( 'imagewebp' )
				&& ( ! function_exists( 'imagetypes' ) || ( imagetypes() & IMG_WEBP ) );
		} else {
			$supported = function_exists( 'imageavif' )
				&& ( ! defined( 'IMG_AVIF' ) || ! function_exists( 'imagetypes' ) || ( imagetypes() & IMG_AVIF ) );
		}
	}
	$cache[ $format ] = $supported;
	return $supported;
}

/**
 * Support map for both formats.
 *
 * @return array{webp:bool,avif:bool}
 */
function weblock_image_conversion_support() {
	return array(
		'webp' => weblock_image_conversion_format_supported( 'webp' ),
		'avif' => weblock_image_conversion_format_supported( 'avif' ),
	);
}

/**
 * Target formats from settings, filtered to supported ones.
 *
 * @param array|null $settings Settings array (defaults to saved settings).
 * @return string[] List of 'webp' / 'avif'.
 */
function weblock_image_conversion_target_formats( $settings = null ) {
	if ( null === $settings ) {
		$settings = weblock_image_conversion_settings();
	}
	$wanted = array();
	if ( 'webp' === $settings['format'] || 'both' === $settings['format'] ) {
		$wanted[] = 'webp';
	}
	if ( 'avif' === $settings['format'] || 'both' === $settings['format'] ) {
		$wanted[] = 'avif';
	}
	return array_values(
		array_filter(
			$wanted,
			function ( $format ) {
				return weblock_image_conversion_format_supported( $format );
			}
		)
	);
}

/**
 * Source MIME types allowed by settings.
 *
 * @param array|null $settings Settings array.
 * @return string[]
 */
function weblock_image_conversion_source_mimes( $settings = null ) {
	if ( null === $settings ) {
		$settings = weblock_image_conversion_settings();
	}
	$map   = array(
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
		'gif'  => 'image/gif',
	);
	$mimes = array();
	foreach ( $map as $key => $mime ) {
		if ( ! empty( $settings[ 'source_' . $key ] ) ) {
			$mimes[] = $mime;
		}
	}
	return $mimes;
}

/**
 * Whether a GIF file is animated (more than one frame).
 *
 * @param string $path File path.
 * @return bool
 */
function weblock_image_conversion_is_animated_gif( $path ) {
	if ( class_exists( 'Imagick' ) ) {
		try {
			$imagick = new Imagick();
			$imagick->pingImage( $path );
			$frames = $imagick->getNumberImages();
			$imagick->clear();
			return $frames > 1;
		} catch ( Exception $e ) {
			// Fall through to the byte scan below.
		}
	}
	$contents = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $contents ) {
		return false;
	}
	// Graphic Control Extension blocks appear once per frame.
	return substr_count( $contents, "\x21\xF9" ) > 1;
}

/**
 * Target dimensions after applying max width / height (never upscales).
 *
 * @param int $width      Original width.
 * @param int $height     Original height.
 * @param int $max_width  Max width (0 = unlimited).
 * @param int $max_height Max height (0 = unlimited).
 * @return array{0:int,1:int}
 */
function weblock_image_conversion_target_size( $width, $height, $max_width, $max_height ) {
	$scale = 1.0;
	if ( $max_width > 0 && $width > $max_width ) {
		$scale = min( $scale, $max_width / $width );
	}
	if ( $max_height > 0 && $height > $max_height ) {
		$scale = min( $scale, $max_height / $height );
	}
	if ( $scale >= 1.0 ) {
		return array( $width, $height );
	}
	return array(
		max( 1, (int) round( $width * $scale ) ),
		max( 1, (int) round( $height * $scale ) ),
	);
}

/**
 * Convert one image file to WebP / AVIF (Imagick first, GD fallback).
 *
 * @param string $source     Source file path.
 * @param string $dest       Destination file path.
 * @param string $format     webp|avif.
 * @param int    $quality    1-100.
 * @param int    $max_width  Max width (0 = unlimited).
 * @param int    $max_height Max height (0 = unlimited).
 * @return true|WP_Error
 */
function weblock_image_conversion_convert_file( $source, $dest, $format, $quality, $max_width, $max_height ) {
	if ( ! file_exists( $source ) ) {
		return new WP_Error( 'wbic_no_source', __( '元の画像ファイルが見つかりません。', 'weblock-image-conversion' ) );
	}
	if ( ! weblock_image_conversion_format_supported( $format ) ) {
		return new WP_Error(
			'wbic_unsupported',
			sprintf(
				/* translators: %s: format name (WebP / AVIF). */
				__( 'このサーバーは%sに対応していません。', 'weblock-image-conversion' ),
				'webp' === $format ? 'WebP' : 'AVIF'
			)
		);
	}
	$quality = max( 1, min( 100, (int) $quality ) );

	$result = null;
	if ( class_exists( 'Imagick' ) ) {
		$result = weblock_image_conversion_convert_imagick( $source, $dest, $format, $quality, $max_width, $max_height );
	}
	if ( is_wp_error( $result ) || null === $result ) {
		$gd = weblock_image_conversion_convert_gd( $source, $dest, $format, $quality, $max_width, $max_height );
		if ( ! is_wp_error( $gd ) ) {
			$result = $gd;
		} elseif ( null === $result ) {
			$result = $gd;
		}
	}
	if ( is_wp_error( $result ) ) {
		if ( file_exists( $dest ) ) {
			wp_delete_file( $dest );
		}
		return $result;
	}
	if ( ! file_exists( $dest ) || 0 === filesize( $dest ) ) {
		if ( file_exists( $dest ) ) {
			wp_delete_file( $dest );
		}
		return new WP_Error( 'wbic_empty', __( '変換後のファイルを作成できませんでした。', 'weblock-image-conversion' ) );
	}
	return true;
}

/**
 * Imagick conversion. Keeps transparency for PNG sources.
 *
 * @return true|WP_Error
 */
function weblock_image_conversion_convert_imagick( $source, $dest, $format, $quality, $max_width, $max_height ) {
	try {
		$imagick = new Imagick( $source );
		if ( $imagick->getNumberImages() > 1 ) {
			$imagick = $imagick->coalesceImages();
			$imagick->setIteratorIndex( 0 );
			$first   = $imagick->getImage();
			$imagick->clear();
			$imagick = $first;
		}
		if ( method_exists( $imagick, 'autoOrient' ) ) {
			$imagick->autoOrient();
		}
		list( $width, $height ) = weblock_image_conversion_target_size(
			$imagick->getImageWidth(),
			$imagick->getImageHeight(),
			$max_width,
			$max_height
		);
		if ( $width !== $imagick->getImageWidth() || $height !== $imagick->getImageHeight() ) {
			$imagick->resizeImage( $width, $height, Imagick::FILTER_LANCZOS, 1 );
		}
		$imagick->setImageBackgroundColor( new ImagickPixel( 'transparent' ) );
		$imagick->setImageFormat( $format );
		$imagick->setImageCompressionQuality( $quality );
		$imagick->stripImage();
		$ok = $imagick->writeImage( $dest );
		$imagick->clear();
		if ( ! $ok ) {
			return new WP_Error( 'wbic_imagick_write', __( 'Imagickで画像を書き出せませんでした。', 'weblock-image-conversion' ) );
		}
		return true;
	} catch ( Exception $e ) {
		return new WP_Error( 'wbic_imagick', $e->getMessage() );
	}
}

/**
 * GD conversion. Keeps transparency for PNG / GIF sources.
 *
 * @return true|WP_Error
 */
function weblock_image_conversion_convert_gd( $source, $dest, $format, $quality, $max_width, $max_height ) {
	if ( 'webp' === $format && ! function_exists( 'imagewebp' ) ) {
		return new WP_Error( 'wbic_gd_webp', __( 'このサーバーはWebPに対応していません。', 'weblock-image-conversion' ) );
	}
	if ( 'avif' === $format && ! function_exists( 'imageavif' ) ) {
		return new WP_Error( 'wbic_gd_avif', __( 'このサーバーはAVIFに対応していません。', 'weblock-image-conversion' ) );
	}
	$info = wp_getimagesize( $source );
	if ( ! $info ) {
		return new WP_Error( 'wbic_gd_info', __( '画像情報を読み取れませんでした。', 'weblock-image-conversion' ) );
	}
	switch ( $info[2] ) {
		case IMAGETYPE_JPEG:
			$image = imagecreatefromjpeg( $source );
			break;
		case IMAGETYPE_PNG:
			$image = imagecreatefrompng( $source );
			break;
		case IMAGETYPE_GIF:
			$image = imagecreatefromgif( $source );
			break;
		case IMAGETYPE_WEBP:
			$image = function_exists( 'imagecreatefromwebp' ) ? imagecreatefromwebp( $source ) : false;
			break;
		default:
			$image = false;
			if ( defined( 'IMAGETYPE_AVIF' ) && IMAGETYPE_AVIF === $info[2] && function_exists( 'imagecreatefromavif' ) ) {
				$image = imagecreatefromavif( $source );
			}
			break;
	}
	if ( ! $image ) {
		return new WP_Error( 'wbic_gd_read', __( 'GDで画像を読み込めませんでした。', 'weblock-image-conversion' ) );
	}

	// EXIF orientation for JPEGs (Imagick path uses autoOrient()).
	if ( IMAGETYPE_JPEG === $info[2] && function_exists( 'exif_read_data' ) ) {
		$exif = @exif_read_data( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! empty( $exif['Orientation'] ) ) {
			$angle = array(
				3 => 180,
				6 => -90,
				8 => 90,
			);
			if ( isset( $angle[ $exif['Orientation'] ] ) ) {
				$rotated = imagerotate( $image, $angle[ $exif['Orientation'] ], 0 );
				if ( $rotated ) {
					imagedestroy( $image );
					$image = $rotated;
				}
			}
		}
	}

	$src_w = imagesx( $image );
	$src_h = imagesy( $image );
	list( $dst_w, $dst_h ) = weblock_image_conversion_target_size( $src_w, $src_h, $max_width, $max_height );

	if ( $dst_w !== $src_w || $dst_h !== $src_h ) {
		$resized = imagecreatetruecolor( $dst_w, $dst_h );
		imagealphablending( $resized, false );
		imagesavealpha( $resized, true );
		$transparent = imagecolorallocatealpha( $resized, 0, 0, 0, 127 );
		imagefilledrectangle( $resized, 0, 0, $dst_w, $dst_h, $transparent );
		imagecopyresampled( $resized, $image, 0, 0, 0, 0, $dst_w, $dst_h, $src_w, $src_h );
		imagedestroy( $image );
		$image = $resized;
	} else {
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
	}

	$ok = 'webp' === $format ? imagewebp( $image, $dest, $quality ) : imageavif( $image, $dest, $quality );
	imagedestroy( $image );
	if ( ! $ok ) {
		return new WP_Error( 'wbic_gd_write', __( 'GDで画像を書き出せませんでした。', 'weblock-image-conversion' ) );
	}
	return true;
}

/**
 * Unique destination path next to the source file.
 *
 * @param string $source Source path.
 * @param string $format webp|avif.
 * @return string
 */
function weblock_image_conversion_dest_path( $source, $format ) {
	$dir      = dirname( $source );
	$base     = pathinfo( $source, PATHINFO_FILENAME );
	$filename = wp_unique_filename( $dir, $base . '.' . weblock_image_conversion_ext( $format ) );
	return $dir . '/' . $filename;
}

/**
 * Convert an attachment in place: the attachment keeps its ID and points
 * to the converted file afterwards. With format "both" the attachment
 * points to AVIF (or WebP when AVIF is unsupported) and the other variant
 * is generated alongside it.
 *
 * @param int         $attachment_id Attachment ID.
 * @param string|null $format        webp|avif|both|null (null = settings).
 * @return array|WP_Error Result info: id, url, mime, width, height, variants.
 */
function weblock_image_conversion_convert_attachment( $attachment_id, $format = null ) {
	$settings = weblock_image_conversion_settings();
	if ( null === $format ) {
		$formats = weblock_image_conversion_target_formats( $settings );
	} else {
		$formats = array();
		foreach ( array( 'webp', 'avif' ) as $candidate ) {
			if ( ( $candidate === $format || 'both' === $format ) && weblock_image_conversion_format_supported( $candidate ) ) {
				$formats[] = $candidate;
			}
		}
	}
	if ( ! $formats ) {
		return new WP_Error( 'wbic_no_format', __( '変換先フォーマットが未設定か、このサーバーで対応していません。', 'weblock-image-conversion' ) );
	}

	$source = get_attached_file( $attachment_id );
	$mime   = get_post_mime_type( $attachment_id );
	if ( ! $source || ! file_exists( $source ) ) {
		return new WP_Error( 'wbic_no_file', __( '添付ファイルが見つかりません。', 'weblock-image-conversion' ) );
	}
	if ( 'image/gif' === $mime && weblock_image_conversion_is_animated_gif( $source ) ) {
		return new WP_Error( 'wbic_animated', __( 'アニメーションGIFは変換対象外です。', 'weblock-image-conversion' ) );
	}

	// Primary format becomes the attachment itself; prefer AVIF when both.
	$primary = in_array( 'avif', $formats, true ) ? 'avif' : 'webp';
	if ( weblock_image_conversion_mime( $primary ) === $mime && 1 === count( $formats ) ) {
		$info = wp_getimagesize( $source );
		$needs_resize = $info && ( ( $settings['max_width'] > 0 && $info[0] > $settings['max_width'] )
			|| ( $settings['max_height'] > 0 && $info[1] > $settings['max_height'] ) );
		if ( ! $needs_resize ) {
			return new WP_Error( 'wbic_already', __( 'すでに変換済みのフォーマットです。', 'weblock-image-conversion' ) );
		}
	}

	$old_meta     = wp_get_attachment_metadata( $attachment_id );
	$uploads_pre  = wp_upload_dir();
	$old_relative = ltrim( str_replace( $uploads_pre['basedir'], '', $source ), '/' );
	$variants     = array();
	$dest     = null;
	foreach ( $formats as $target ) {
		$path   = weblock_image_conversion_dest_path( $source, $target );
		$result = weblock_image_conversion_convert_file(
			$source,
			$path,
			$target,
			$settings['quality'],
			$settings['max_width'],
			$settings['max_height']
		);
		if ( is_wp_error( $result ) ) {
			foreach ( $variants as $variant_path ) {
				wp_delete_file( $variant_path );
			}
			return $result;
		}
		$variants[ $target ] = $path;
		if ( $target === $primary ) {
			$dest = $path;
		}
	}

	$uploads  = wp_upload_dir();
	$relative = ltrim( str_replace( $uploads['basedir'], '', $dest ), '/' );
	update_attached_file( $attachment_id, $relative );
	wp_update_post(
		array(
			'ID'             => $attachment_id,
			'post_mime_type' => weblock_image_conversion_mime( $primary ),
			'guid'           => $uploads['baseurl'] . '/' . $relative,
		)
	);

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$meta = wp_generate_attachment_metadata( $attachment_id, $dest );
	if ( is_array( $meta ) && $meta ) {
		wp_update_attachment_metadata( $attachment_id, $meta );
	}

	// Old/new URL correspondence (full size + intermediate sizes), used to
	// rewrite hard-coded URLs in post content and recorded in the history.
	$url_pairs = weblock_image_conversion_build_url_pairs(
		$old_relative,
		is_array( $old_meta ) ? $old_meta : null,
		$relative,
		is_array( $meta ) ? $meta : null,
		$uploads
	);
	$batch     = 'wbic-' . $attachment_id . '-' . time();
	$rewrites  = array(
		'posts'        => 0,
		'replacements' => 0,
		'post_ids'     => array(),
	);
	if ( ! empty( $settings['rewrite_content_urls'] ) ) {
		$rewrites = weblock_image_conversion_rewrite_content_urls( $url_pairs, $attachment_id, $batch );
	}
	$meta_rewrites = array(
		'metas'        => 0,
		'replacements' => 0,
		'post_ids'     => array(),
		'meta_ids'     => array(),
	);
	if ( ! empty( $settings['rewrite_meta_urls'] ) ) {
		$meta_rewrites = weblock_image_conversion_rewrite_meta_urls( $url_pairs, $attachment_id, $batch );
	}

	// Original files (full size + old intermediate sizes), for the safe
	// deletion screen when they are kept on the server.
	$original_files = array( $old_relative );
	$old_dir        = dirname( $old_relative );
	$old_dir        = ( '.' === $old_dir ) ? '' : $old_dir . '/';
	if ( is_array( $old_meta ) && ! empty( $old_meta['sizes'] ) ) {
		foreach ( $old_meta['sizes'] as $size ) {
			if ( ! empty( $size['file'] ) ) {
				$original_files[] = $old_dir . $size['file'];
			}
		}
	}
	if ( is_array( $old_meta ) && ! empty( $old_meta['original_image'] ) ) {
		$original_files[] = $old_dir . $old_meta['original_image'];
	}
	$original_files = array_values( array_unique( $original_files ) );

	if ( empty( $settings['keep_original'] ) ) {
		// Remove the original file and its old intermediate sizes.
		$dir = dirname( $source );
		if ( is_array( $old_meta ) && ! empty( $old_meta['sizes'] ) ) {
			foreach ( $old_meta['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$old_size = $dir . '/' . $size['file'];
					if ( file_exists( $old_size ) && $old_size !== $dest ) {
						wp_delete_file( $old_size );
					}
				}
			}
		}
		if ( file_exists( $source ) && $source !== $dest ) {
			wp_delete_file( $source );
		}
	}

	$variant_urls = array();
	foreach ( $variants as $target => $path ) {
		$variant_urls[ $target ] = $uploads['baseurl'] . '/' . ltrim( str_replace( $uploads['basedir'], '', $path ), '/' );
	}
	update_post_meta(
		$attachment_id,
		'_wbic_converted',
		array(
			'from_mime'      => $mime,
			'to'             => $primary,
			'variants'       => $variant_urls,
			'time'           => time(),
			'batch'          => $batch,
			'url_map'        => $url_pairs,
			'url_rewrites'   => $rewrites,
			'meta_rewrites'  => $meta_rewrites,
			'original_files' => $original_files,
			'keep_original'  => ! empty( $settings['keep_original'] ) ? 1 : 0,
		)
	);

	$size = wp_getimagesize( $dest );
	return array(
		'id'           => $attachment_id,
		'url'          => wp_get_attachment_url( $attachment_id ),
		'mime'         => weblock_image_conversion_mime( $primary ),
		'width'        => $size ? $size[0] : 0,
		'height'       => $size ? $size[1] : 0,
		'variants'     => $variant_urls,
		'url_rewrites' => $rewrites,
		'meta_rewrites' => $meta_rewrites,
	);
}

/**
 * Upload-time auto conversion (wp_handle_upload / wp_handle_sideload).
 * Converts the uploaded file before the attachment is created, so core
 * generates thumbnails from the converted file. On failure the original
 * upload is returned untouched.
 *
 * @param array $upload Upload array (file, url, type).
 * @return array
 */
function weblock_image_conversion_handle_upload( $upload ) {
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) || empty( $upload['type'] ) ) {
		return $upload;
	}
	$settings = weblock_image_conversion_settings();
	if ( empty( $settings['auto_convert'] ) ) {
		return $upload;
	}
	if ( ! in_array( $upload['type'], weblock_image_conversion_source_mimes( $settings ), true ) ) {
		return $upload;
	}
	$formats = weblock_image_conversion_target_formats( $settings );
	if ( ! $formats ) {
		return $upload;
	}
	$source = $upload['file'];
	if ( 'image/gif' === $upload['type'] && weblock_image_conversion_is_animated_gif( $source ) ) {
		return $upload;
	}

	$primary  = in_array( 'avif', $formats, true ) ? 'avif' : 'webp';
	$variants = array();
	$dest     = null;
	foreach ( $formats as $target ) {
		$path   = weblock_image_conversion_dest_path( $source, $target );
		$result = weblock_image_conversion_convert_file(
			$source,
			$path,
			$target,
			$settings['quality'],
			$settings['max_width'],
			$settings['max_height']
		);
		if ( is_wp_error( $result ) ) {
			foreach ( $variants as $variant_path ) {
				wp_delete_file( $variant_path );
			}
			return $upload;
		}
		$variants[ $target ] = $path;
		if ( $target === $primary ) {
			$dest = $path;
		}
	}

	if ( empty( $settings['keep_original'] ) && file_exists( $source ) && $source !== $dest ) {
		wp_delete_file( $source );
	}
	$upload['file'] = $dest;
	$upload['url']  = dirname( $upload['url'] ) . '/' . basename( $dest );
	$upload['type'] = weblock_image_conversion_mime( $primary );
	return $upload;
}
add_filter( 'wp_handle_upload', 'weblock_image_conversion_handle_upload' );
add_filter( 'wp_handle_sideload', 'weblock_image_conversion_handle_upload' );

/**
 * Attachment IDs that are candidates for bulk conversion.
 *
 * @param int $limit Max IDs to return (-1 = count only via found_posts).
 * @return WP_Query
 */
function weblock_image_conversion_bulk_query( $limit = 5 ) {
	$settings = weblock_image_conversion_settings();
	$mimes    = weblock_image_conversion_source_mimes( $settings );
	if ( ! $mimes ) {
		$mimes = array( 'image/jpeg', 'image/png', 'image/gif' );
	}
	return new WP_Query(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => $mimes,
			'posts_per_page' => $limit,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => false,
			'wbic_bulk'      => true,
		)
	);
}

/**
 * AJAX: convert a small batch of existing images. The settings page JS
 * calls this repeatedly until "remaining" reaches 0.
 */
function weblock_image_conversion_ajax_bulk() {
	check_ajax_referer( 'wbic_bulk', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( '権限がありません。', 'weblock-image-conversion' ) ), 403 );
	}
	$settings = weblock_image_conversion_settings();
	if ( ! weblock_image_conversion_target_formats( $settings ) ) {
		wp_send_json_error( array( 'message' => __( '変換先フォーマットが未設定か、このサーバーで対応していません。設定を確認してください。', 'weblock-image-conversion' ) ) );
	}

	$query     = weblock_image_conversion_bulk_query( 5 );
	$total     = (int) $query->found_posts;
	$processed = 0;
	$skipped   = 0;
	$messages  = array();
	foreach ( $query->posts as $attachment_id ) {
		$title  = get_the_title( $attachment_id );
		$result = weblock_image_conversion_convert_attachment( $attachment_id );
		if ( is_wp_error( $result ) ) {
			$skipped++;
			$messages[] = sprintf( '#%d %s: %s', $attachment_id, $title, $result->get_error_message() );
			// Mark unconvertible items so the loop can finish: record the
			// failure and exclude them via post meta on the next query.
			update_post_meta( $attachment_id, '_wbic_skip', $result->get_error_code() );
		} else {
			$processed++;
			$message = sprintf(
				/* translators: 1: attachment ID, 2: title, 3: format. */
				__( '#%1$d %2$s を%3$sに変換しました。', 'weblock-image-conversion' ),
				$attachment_id,
				$title,
				strtoupper( pathinfo( $result['url'], PATHINFO_EXTENSION ) )
			);
			if ( ! empty( $result['url_rewrites']['replacements'] ) ) {
				$message .= sprintf(
					/* translators: 1: replacements, 2: posts. */
					__( ' 本文URLを%1$d件（%2$d投稿）書き換えました。', 'weblock-image-conversion' ),
					(int) $result['url_rewrites']['replacements'],
					(int) $result['url_rewrites']['posts']
				);
			}
			if ( ! empty( $result['meta_rewrites']['replacements'] ) ) {
				$message .= sprintf(
					/* translators: 1: replacements, 2: meta fields. */
					__( ' カスタムフィールドURLを%1$d件（%2$dフィールド）書き換えました。', 'weblock-image-conversion' ),
					(int) $result['meta_rewrites']['replacements'],
					(int) $result['meta_rewrites']['metas']
				);
			}
			$messages[] = $message;
		}
	}
	$remaining = max( 0, $total - $processed - $skipped );
	wp_send_json_success(
		array(
			'processed' => $processed,
			'skipped'   => $skipped,
			'remaining' => $remaining,
			'messages'  => $messages,
			'done'      => 0 === $remaining,
		)
	);
}
add_action( 'wp_ajax_wbic_bulk_convert', 'weblock_image_conversion_ajax_bulk' );

/**
 * Exclude previously skipped attachments from the bulk query.
 *
 * @param WP_Query $query Query object.
 */
function weblock_image_conversion_bulk_exclude_skipped( $query ) {
	if ( is_admin() && $query->get( 'post_type' ) === 'attachment' && $query->get( 'wbic_bulk' ) ) {
		$query->set(
			'meta_query',
			array(
				array(
					'key'     => '_wbic_skip',
					'compare' => 'NOT EXISTS',
				),
			)
		);
	}
}
add_action( 'pre_get_posts', 'weblock_image_conversion_bulk_exclude_skipped' );

/**
 * Media list row actions: convert a single image to WebP / AVIF.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Attachment post.
 * @return array
 */
function weblock_image_conversion_row_actions( $actions, $post ) {
	if ( 'attachment' !== $post->post_type || ! wp_attachment_is_image( $post->ID ) ) {
		return $actions;
	}
	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return $actions;
	}
	$support = weblock_image_conversion_support();
	foreach ( array( 'webp' => 'WebP', 'avif' => 'AVIF' ) as $format => $label ) {
		if ( weblock_image_conversion_mime( $format ) === $post->post_mime_type ) {
			continue;
		}
		if ( $support[ $format ] ) {
			$url = wp_nonce_url(
				admin_url( 'admin-post.php?action=wbic_convert&id=' . $post->ID . '&format=' . $format ),
				'wbic_convert_' . $post->ID
			);
			$actions[ 'wbic_' . $format ] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $url ),
				/* translators: %s: format name (WebP / AVIF). */
				esc_html( sprintf( __( '%sに変換', 'weblock-image-conversion' ), $label ) )
			);
		} else {
			$actions[ 'wbic_' . $format ] = sprintf(
				'<span style="color:#a7aaad;">%s</span>',
				/* translators: %s: format name (WebP / AVIF). */
				esc_html( sprintf( __( '%s非対応', 'weblock-image-conversion' ), $label ) )
			);
		}
	}
	return $actions;
}
add_filter( 'media_row_actions', 'weblock_image_conversion_row_actions', 10, 2 );

/**
 * Attachment edit screen: conversion links in the fields area.
 *
 * @param array   $fields Attachment fields.
 * @param WP_Post $post   Attachment post.
 * @return array
 */
function weblock_image_conversion_attachment_fields( $fields, $post ) {
	if ( ! wp_attachment_is_image( $post->ID ) || ! current_user_can( 'edit_post', $post->ID ) ) {
		return $fields;
	}
	$support = weblock_image_conversion_support();
	$links   = array();
	foreach ( array( 'webp' => 'WebP', 'avif' => 'AVIF' ) as $format => $label ) {
		if ( weblock_image_conversion_mime( $format ) === $post->post_mime_type ) {
			continue;
		}
		if ( $support[ $format ] ) {
			$url     = wp_nonce_url(
				admin_url( 'admin-post.php?action=wbic_convert&id=' . $post->ID . '&format=' . $format ),
				'wbic_convert_' . $post->ID
			);
			$links[] = sprintf(
				'<a class="button" href="%s">%s</a>',
				esc_url( $url ),
				/* translators: %s: format name (WebP / AVIF). */
				esc_html( sprintf( __( '%sに変換', 'weblock-image-conversion' ), $label ) )
			);
		} else {
			$links[] = sprintf(
				'<button class="button" disabled>%s</button>',
				/* translators: %s: format name (WebP / AVIF). */
				esc_html( sprintf( __( 'このサーバーは%s非対応', 'weblock-image-conversion' ), $label ) )
			);
		}
	}
	if ( $links ) {
		$fields['wbic_convert'] = array(
			'label' => __( '画像変換', 'weblock-image-conversion' ),
			'input' => 'html',
			'html'  => implode( ' ', $links ),
			'helps' => __( '変換すると、この添付画像自体が変換後のファイルに差し替わります。', 'weblock-image-conversion' ),
		);
	}
	return $fields;
}
add_filter( 'attachment_fields_to_edit', 'weblock_image_conversion_attachment_fields', 10, 2 );

/**
 * admin-post handler for single conversion from the media library.
 */
function weblock_image_conversion_admin_post_convert() {
	$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$format = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : '';
	check_admin_referer( 'wbic_convert_' . $id );
	if ( ! $id || ! in_array( $format, array( 'webp', 'avif' ), true ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-image-conversion' ) );
	}
	$result   = weblock_image_conversion_convert_attachment( $id, $format );
	$redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'upload.php' );
	if ( is_wp_error( $result ) ) {
		$redirect = add_query_arg( 'wbic_error', rawurlencode( $result->get_error_message() ), $redirect );
	} else {
		$redirect = add_query_arg( 'wbic_converted', $format, $redirect );
		if ( ! empty( $result['url_rewrites']['replacements'] ) ) {
			$redirect = add_query_arg( 'wbic_rewritten', (int) $result['url_rewrites']['replacements'], $redirect );
		}
		if ( ! empty( $result['meta_rewrites']['replacements'] ) ) {
			$redirect = add_query_arg( 'wbic_meta_rewritten', (int) $result['meta_rewrites']['replacements'], $redirect );
		}
	}
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_wbic_convert', 'weblock_image_conversion_admin_post_convert' );

/**
 * Admin notices after a single conversion.
 */
function weblock_image_conversion_admin_notices() {
	if ( isset( $_GET['wbic_converted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$format = sanitize_key( wp_unslash( $_GET['wbic_converted'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$text = sprintf(
			/* translators: %s: format name (WebP / AVIF). */
			__( '画像を%sに変換しました。', 'weblock-image-conversion' ),
			strtoupper( $format )
		);
		if ( isset( $_GET['wbic_rewritten'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$text .= sprintf(
				/* translators: %d: number of rewritten URLs. */
				__( ' 本文内の旧URLを%d件書き換えました。', 'weblock-image-conversion' ),
				absint( $_GET['wbic_rewritten'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			);
		}
		if ( isset( $_GET['wbic_meta_rewritten'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$text .= sprintf(
				/* translators: %d: number of rewritten URLs. */
				__( ' カスタムフィールド内の旧URLを%d件書き換えました。', 'weblock-image-conversion' ),
				absint( $_GET['wbic_meta_rewritten'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			);
		}
		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html( $text )
		);
	}
	if ( isset( $_GET['wbic_restored'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$restored = absint( $_GET['wbic_restored'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			$restored ? 'success' : 'error',
			esc_html(
				$restored
					? sprintf(
						/* translators: %d: number of restored items. */
						__( '%d件を書き換え前に戻しました。', 'weblock-image-conversion' ),
						$restored
					)
					: __( 'バックアップを復元できませんでした。', 'weblock-image-conversion' )
			)
		);
	}
	if ( isset( $_GET['wbic_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html( sanitize_text_field( wp_unslash( $_GET['wbic_error'] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
	}
}
add_action( 'admin_notices', 'weblock_image_conversion_admin_notices' );
