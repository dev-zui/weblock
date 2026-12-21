<?php
/**
 * Safe deletion of pre-conversion original files.
 *
 * When "keep original" is on, the original file (and its old intermediate
 * sizes) stays on the server after conversion. This screen lists those
 * leftovers and deletes them only when it is provably safe:
 *  - the converted file exists,
 *  - no old URL remains in any post content or postmeta (custom fields),
 *  - no other attachment points at the original file,
 *  - the file is inside the uploads directory and is not the current file.
 * Anything that fails a check is listed with the reason and cannot be
 * deleted from here. Every deletion is written to a log.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Max entries kept in the deletion log. */
define( 'WEBLOCK_IMAGE_CONVERSION_DELETE_LOG_MAX', 200 );
/** Converted attachments scanned per settings-screen load / AJAX batch. */
define( 'WEBLOCK_IMAGE_CONVERSION_CLEANUP_SCAN_LIMIT', 500 );

/**
 * Original files recorded (or inferred for pre-0.0.2 conversions) for an
 * attachment, as paths relative to the uploads basedir.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $converted     _wbic_converted meta.
 * @return array{files:string[],inferred:bool}
 */
function weblock_image_conversion_original_files( $attachment_id, $converted ) {
	if ( ! empty( $converted['original_files'] ) && is_array( $converted['original_files'] ) ) {
		return array(
			'files'    => array_values( $converted['original_files'] ),
			'inferred' => false,
		);
	}
	// Conversions made by 0.0.1 did not record the originals. Infer them
	// from the current file name: same directory and stem, old extension.
	$uploads = wp_upload_dir();
	$current = get_post_meta( $attachment_id, '_wp_attached_file', true );
	if ( ! $current ) {
		return array(
			'files'    => array(),
			'inferred' => true,
		);
	}
	$exts = array(
		'image/jpeg' => array( 'jpg', 'jpeg' ),
		'image/png'  => array( 'png' ),
		'image/gif'  => array( 'gif' ),
	);
	$from = isset( $converted['from_mime'] ) ? $converted['from_mime'] : '';
	if ( ! isset( $exts[ $from ] ) ) {
		return array(
			'files'    => array(),
			'inferred' => true,
		);
	}
	$dir   = dirname( $current );
	$dir   = ( '.' === $dir ) ? '' : $dir . '/';
	$stem  = pathinfo( $current, PATHINFO_FILENAME );
	$files = array();
	foreach ( $exts[ $from ] as $ext ) {
		$candidate = $dir . $stem . '.' . $ext;
		if ( file_exists( $uploads['basedir'] . '/' . $candidate ) ) {
			$files[] = $candidate;
		}
		// Old intermediate sizes: stem-300x200.ext, stem-scaled.ext.
		$pattern = $uploads['basedir'] . '/' . $dir . $stem . '-*.' . $ext;
		foreach ( (array) glob( $pattern ) as $path ) {
			$name = basename( $path );
			if ( preg_match( '/^' . preg_quote( $stem, '/' ) . '-(?:\d+x\d+|scaled)\.' . preg_quote( $ext, '/' ) . '$/u', $name ) ) {
				$files[] = $dir . $name;
			}
		}
	}
	return array(
		'files'    => array_values( array_unique( $files ) ),
		'inferred' => true,
	);
}

/**
 * URL pairs for an already-converted attachment (for residual checks and
 * rewriting leftovers). Uses the recorded map when available; otherwise
 * rebuilds pairs from the inferred original files.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $converted     _wbic_converted meta.
 * @param array $originals     Result of weblock_image_conversion_original_files().
 * @return array[]
 */
function weblock_image_conversion_stored_url_pairs( $attachment_id, $converted, $originals ) {
	if ( ! empty( $converted['url_map'] ) && is_array( $converted['url_map'] ) ) {
		return $converted['url_map'];
	}
	$uploads = wp_upload_dir();
	$current = get_post_meta( $attachment_id, '_wp_attached_file', true );
	if ( ! $current || ! $originals['files'] ) {
		return array();
	}
	$new_meta = wp_get_attachment_metadata( $attachment_id );
	$new_dir  = dirname( $current );
	$new_dir  = ( '.' === $new_dir ) ? '' : $new_dir . '/';
	// New size files by dimensions, to map old sizes precisely.
	$new_by_dims = array();
	if ( is_array( $new_meta ) && ! empty( $new_meta['sizes'] ) ) {
		foreach ( $new_meta['sizes'] as $size ) {
			if ( ! empty( $size['file'] ) && ! empty( $size['width'] ) && ! empty( $size['height'] ) ) {
				$new_by_dims[ $size['width'] . 'x' . $size['height'] ] = $new_dir . $size['file'];
			}
		}
	}
	$pairs = array();
	foreach ( $originals['files'] as $old_rel ) {
		$name    = basename( $old_rel );
		$new_rel = $current;
		$generic = true;
		if ( preg_match( '/-(\d+x\d+)\.[^.]+$/', $name, $m ) ) {
			$generic = false;
			if ( isset( $new_by_dims[ $m[1] ] ) ) {
				$new_rel = $new_by_dims[ $m[1] ];
			}
		}
		$old_paths = array( weblock_image_conversion_url_path( $old_rel, $uploads ) );
		$alias     = '/wp-content/uploads/' . ltrim( $old_rel, '/' );
		if ( $alias !== $old_paths[0] ) {
			$old_paths[] = $alias;
		}
		foreach ( $old_paths as $old_path ) {
			$pairs[] = array(
				'old_path' => $old_path,
				'new_path' => weblock_image_conversion_url_path( $new_rel, $uploads ),
				'old_url'  => $uploads['baseurl'] . '/' . ltrim( $old_rel, '/' ),
				'new_url'  => $uploads['baseurl'] . '/' . ltrim( $new_rel, '/' ),
				'generic'  => $generic,
			);
		}
	}
	usort(
		$pairs,
		function ( $a, $b ) {
			return strlen( $b['old_path'] ) - strlen( $a['old_path'] );
		}
	);
	return $pairs;
}

/**
 * Safety check for deleting one attachment's original files.
 *
 * @param int $attachment_id Attachment ID.
 * @return array|null Null when there is nothing to clean up. Otherwise
 *                    array{deletable,reasons,files,bytes,pairs,residual,residual_meta,inferred}
 *                    where files is a list of array{relative,path,bytes}.
 */
function weblock_image_conversion_cleanup_check( $attachment_id ) {
	$converted = get_post_meta( $attachment_id, '_wbic_converted', true );
	if ( ! is_array( $converted ) ) {
		return null;
	}
	$uploads   = wp_upload_dir();
	$originals = weblock_image_conversion_original_files( $attachment_id, $converted );
	$current   = get_post_meta( $attachment_id, '_wp_attached_file', true );
	$meta      = wp_get_attachment_metadata( $attachment_id );

	// Files that must never be deleted: current file and its sizes.
	$protected = array();
	if ( $current ) {
		$protected[] = $current;
		$dir         = dirname( $current );
		$dir         = ( '.' === $dir ) ? '' : $dir . '/';
		if ( is_array( $meta ) && ! empty( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$protected[] = $dir . $size['file'];
				}
			}
		}
		if ( is_array( $meta ) && ! empty( $meta['original_image'] ) ) {
			$protected[] = $dir . $meta['original_image'];
		}
	}

	$files = array();
	$bytes = 0;
	foreach ( $originals['files'] as $relative ) {
		if ( in_array( $relative, $protected, true ) ) {
			continue;
		}
		$path = $uploads['basedir'] . '/' . $relative;
		if ( file_exists( $path ) ) {
			$size    = (int) filesize( $path );
			$files[] = array(
				'relative' => $relative,
				'path'     => $path,
				'bytes'    => $size,
			);
			$bytes  += $size;
		}
	}
	if ( ! $files ) {
		return null; // Originals already gone: nothing to list.
	}

	$reasons = array();
	// 1. Converted file must exist.
	if ( ! $current || ! file_exists( $uploads['basedir'] . '/' . $current ) ) {
		$reasons[] = __( '変換後ファイルが見つかりません。', 'weblock-image-conversion' );
	}
	// 2. Files must live inside the uploads directory.
	$basedir = realpath( $uploads['basedir'] );
	foreach ( $files as $file ) {
		$real = realpath( $file['path'] );
		if ( ! $basedir || ! $real || 0 !== strpos( $real, $basedir . DIRECTORY_SEPARATOR ) ) {
			$reasons[] = __( 'アップロードフォルダ外のファイルが含まれています。', 'weblock-image-conversion' );
			break;
		}
	}
	// 3. No other attachment may point at an original file.
	global $wpdb;
	foreach ( $files as $file ) {
		$other = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta}
				WHERE meta_key = '_wp_attached_file' AND meta_value = %s AND post_id != %d LIMIT 1",
				$file['relative'],
				$attachment_id
			)
		);
		if ( $other ) {
			$reasons[] = sprintf(
				/* translators: %d: attachment ID. */
				__( '別の添付画像（#%d）がこのファイルを使用しています。', 'weblock-image-conversion' ),
				(int) $other
			);
			break;
		}
	}
	// 4. No old URL may remain in post content.
	$pairs    = weblock_image_conversion_stored_url_pairs( $attachment_id, $converted, $originals );
	$residual = weblock_image_conversion_count_residual_urls( $pairs );
	if ( $residual['posts'] > 0 ) {
		$reasons[] = sprintf(
			/* translators: 1: number of posts, 2: post IDs. */
			__( '本文に旧URLが残っています（%1$d投稿: %2$s）。先に旧URLを書き換えてください。', 'weblock-image-conversion' ),
			(int) $residual['posts'],
			implode( ', ', array_map( 'intval', array_slice( $residual['post_ids'], 0, 10 ) ) )
		);
	}
	// 5. No old URL may remain in postmeta (custom fields).
	$residual_meta = weblock_image_conversion_count_residual_meta_urls( $pairs );
	if ( $residual_meta['metas'] > 0 ) {
		$reasons[] = sprintf(
			/* translators: 1: number of fields, 2: meta keys. */
			__( 'カスタムフィールドに旧URLが残っています（%1$dフィールド: %2$s）。先に旧URLを書き換えてください。', 'weblock-image-conversion' ),
			(int) $residual_meta['metas'],
			implode( ', ', array_slice( $residual_meta['meta_keys'], 0, 10 ) )
		);
	}

	return array(
		'deletable' => empty( $reasons ),
		'reasons'   => $reasons,
		'files'     => $files,
		'bytes'     => $bytes,
		'pairs'     => $pairs,
		'residual'  => $residual,
		'residual_meta' => $residual_meta,
		'inferred'  => $originals['inferred'],
	);
}

/**
 * Scan converted attachments for leftover original files.
 *
 * @return array{items:array,truncated:bool} Items keyed by attachment ID.
 */
function weblock_image_conversion_cleanup_scan() {
	$query = new WP_Query(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => WEBLOCK_IMAGE_CONVERSION_CLEANUP_SCAN_LIMIT,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => false,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_wbic_converted',
					'compare' => 'EXISTS',
				),
			),
		)
	);
	$items = array();
	foreach ( $query->posts as $attachment_id ) {
		$check = weblock_image_conversion_cleanup_check( $attachment_id );
		if ( null !== $check ) {
			$items[ $attachment_id ] = $check;
		}
	}
	return array(
		'items'     => $items,
		'truncated' => (int) $query->found_posts > WEBLOCK_IMAGE_CONVERSION_CLEANUP_SCAN_LIMIT,
	);
}

/**
 * Append an entry to the deletion log (capped).
 *
 * @param array $entry Log entry.
 */
function weblock_image_conversion_delete_log_add( $entry ) {
	$log   = get_option( 'weblock_image_conversion_delete_log', array() );
	$log   = is_array( $log ) ? $log : array();
	$log[] = $entry;
	if ( count( $log ) > WEBLOCK_IMAGE_CONVERSION_DELETE_LOG_MAX ) {
		$log = array_slice( $log, -WEBLOCK_IMAGE_CONVERSION_DELETE_LOG_MAX );
	}
	update_option( 'weblock_image_conversion_delete_log', $log, false );
}

/**
 * Delete one attachment's original files after re-running every safety
 * check. Writes a deletion-log entry either way.
 *
 * @param int $attachment_id Attachment ID.
 * @return array{deleted:int,bytes:int,message:string}
 */
function weblock_image_conversion_delete_originals( $attachment_id ) {
	$check = weblock_image_conversion_cleanup_check( $attachment_id );
	if ( null === $check ) {
		return array(
			'deleted' => 0,
			'bytes'   => 0,
			'message' => sprintf(
				/* translators: %d: attachment ID. */
				__( '#%d: 削除対象の元ファイルはありませんでした。', 'weblock-image-conversion' ),
				$attachment_id
			),
		);
	}
	if ( ! $check['deletable'] ) {
		$message = sprintf(
			/* translators: 1: attachment ID, 2: reasons. */
			__( '#%1$d: 安全条件を満たさないため削除しませんでした（%2$s）', 'weblock-image-conversion' ),
			$attachment_id,
			implode( ' / ', $check['reasons'] )
		);
		weblock_image_conversion_delete_log_add(
			array(
				'time'          => time(),
				'user_id'       => get_current_user_id(),
				'attachment_id' => $attachment_id,
				'files'         => array(),
				'bytes'         => 0,
				'result'        => 'blocked',
				'reason'        => implode( ' / ', $check['reasons'] ),
			)
		);
		return array(
			'deleted' => 0,
			'bytes'   => 0,
			'message' => $message,
		);
	}

	$deleted_files = array();
	$bytes         = 0;
	foreach ( $check['files'] as $file ) {
		if ( wp_delete_file( $file['path'] ) && ! file_exists( $file['path'] ) ) {
			$deleted_files[] = $file['relative'];
			$bytes          += $file['bytes'];
		}
	}
	$converted = get_post_meta( $attachment_id, '_wbic_converted', true );
	if ( is_array( $converted ) ) {
		$converted['original_deleted']       = time();
		$converted['original_deleted_files'] = $deleted_files;
		update_post_meta( $attachment_id, '_wbic_converted', $converted );
	}
	weblock_image_conversion_delete_log_add(
		array(
			'time'          => time(),
			'user_id'       => get_current_user_id(),
			'attachment_id' => $attachment_id,
			'files'         => $deleted_files,
			'bytes'         => $bytes,
			'result'        => 'deleted',
			'reason'        => '',
		)
	);
	return array(
		'deleted' => count( $deleted_files ),
		'bytes'   => $bytes,
		'message' => sprintf(
			/* translators: 1: attachment ID, 2: file count, 3: size. */
			__( '#%1$d: 元ファイル%2$d件（%3$s）を削除しました。', 'weblock-image-conversion' ),
			$attachment_id,
			count( $deleted_files ),
			size_format( $bytes )
		),
	);
}

/**
 * AJAX: delete originals for one attachment (id given) or a batch of
 * deletable ones. The settings JS loops until nothing deletable remains.
 */
function weblock_image_conversion_ajax_delete_originals() {
	check_ajax_referer( 'wbic_cleanup', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( '権限がありません。', 'weblock-image-conversion' ) ), 403 );
	}
	$id       = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$messages = array();
	$deleted  = 0;
	$bytes    = 0;
	if ( $id ) {
		$result     = weblock_image_conversion_delete_originals( $id );
		$messages[] = $result['message'];
		$deleted    = $result['deleted'];
		$bytes      = $result['bytes'];
		$remaining  = 0;
	} else {
		$scan      = weblock_image_conversion_cleanup_scan();
		$batch     = 0;
		$remaining = 0;
		foreach ( $scan['items'] as $attachment_id => $check ) {
			if ( ! $check['deletable'] ) {
				continue;
			}
			if ( $batch >= 20 ) {
				$remaining++;
				continue;
			}
			$batch++;
			$result     = weblock_image_conversion_delete_originals( $attachment_id );
			$messages[] = $result['message'];
			$deleted   += $result['deleted'];
			$bytes     += $result['bytes'];
		}
		if ( $scan['truncated'] && 0 === $remaining ) {
			$remaining = 1; // More converted images beyond the scan limit.
		}
	}
	wp_send_json_success(
		array(
			'deleted'   => $deleted,
			'bytes'     => $bytes,
			'remaining' => $remaining,
			'messages'  => $messages,
			'done'      => 0 === $remaining,
		)
	);
}
add_action( 'wp_ajax_wbic_delete_originals', 'weblock_image_conversion_ajax_delete_originals' );

/**
 * AJAX: rewrite leftover old URLs in post content and postmeta for one converted
 * attachment (e.g. converted while rewriting was off), so its originals
 * become deletable.
 */
function weblock_image_conversion_ajax_rewrite_now() {
	check_ajax_referer( 'wbic_cleanup', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( '権限がありません。', 'weblock-image-conversion' ) ), 403 );
	}
	$id        = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$converted = $id ? get_post_meta( $id, '_wbic_converted', true ) : null;
	if ( ! $id || ! is_array( $converted ) ) {
		wp_send_json_error( array( 'message' => __( '変換済み画像が見つかりません。', 'weblock-image-conversion' ) ) );
	}
	$originals = weblock_image_conversion_original_files( $id, $converted );
	$pairs     = weblock_image_conversion_stored_url_pairs( $id, $converted, $originals );
	$batch       = 'wbic-' . $id . '-' . time();
	$result      = weblock_image_conversion_rewrite_content_urls( $pairs, $id, $batch );
	$meta_result = weblock_image_conversion_rewrite_meta_urls( $pairs, $id, $batch );
	$converted['url_map']       = $pairs;
	$converted['url_rewrites']  = $result;
	$converted['meta_rewrites'] = $meta_result;
	update_post_meta( $id, '_wbic_converted', $converted );
	wp_send_json_success(
		array(
			'message' => sprintf(
				/* translators: 1: attachment ID, 2: content replacements, 3: posts, 4: meta replacements, 5: fields. */
				__( '#%1$d: 本文URLを%2$d件（%3$d投稿）、カスタムフィールドURLを%4$d件（%5$dフィールド）書き換えました。', 'weblock-image-conversion' ),
				$id,
				(int) $result['replacements'],
				(int) $result['posts'],
				(int) $meta_result['replacements'],
				(int) $meta_result['metas']
			),
		)
	);
}
add_action( 'wp_ajax_wbic_rewrite_now', 'weblock_image_conversion_ajax_rewrite_now' );

/**
 * Settings screen section: delete pre-conversion original files.
 */
function weblock_image_conversion_render_cleanup_section() {
	$scan        = weblock_image_conversion_cleanup_scan();
	$items       = $scan['items'];
	$deletable   = array_filter(
		$items,
		function ( $check ) {
			return $check['deletable'];
		}
	);
	$total_bytes = 0;
	foreach ( $deletable as $check ) {
		$total_bytes += $check['bytes'];
	}
	$log = get_option( 'weblock_image_conversion_delete_log', array() );
	$log = is_array( $log ) ? array_reverse( $log ) : array();
	?>
	<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( '変換前の画像を削除', 'weblock-image-conversion' ); ?></h2>
			<p class="wb-ui-card__desc"><?php esc_html_e( '変換後もサーバーに残っている元ファイル（旧サムネイル含む）を、安全確認をしてから削除します。変換後ファイルが存在し、本文内・カスタムフィールド（postmeta）内に旧URLが残っていない画像だけが削除対象です。条件を満たさないものは理由を表示して削除しません。ユーザー・タームのメタやオプション（テーマ設定など）、外部サイトから旧URLを参照している場合は、その参照が切れるのでご注意ください。', 'weblock-image-conversion' ); ?></p>
		</div>
		<p>
			<?php
			printf(
				/* translators: 1: deletable count, 2: total size, 3: blocked count. */
				esc_html__( '削除可能な元ファイル: %1$d 件の画像（合計 %2$s）／ 安全条件を満たさない画像: %3$d 件', 'weblock-image-conversion' ),
				count( $deletable ),
				esc_html( size_format( $total_bytes ) ),
				count( $items ) - count( $deletable )
			);
			if ( $scan['truncated'] ) {
				echo ' ' . esc_html__( '（変換済み画像が多いため、先頭の一部のみ表示しています。削除を進めると続きが表示されます）', 'weblock-image-conversion' );
			}
			?>
		</p>
		<p>
			<button type="button" class="wb-ui-btn wb-ui-btn--danger" id="wbic-delete-originals" <?php disabled( ! $deletable ); ?>>
				<?php esc_html_e( '削除可能な元ファイルを一括削除', 'weblock-image-conversion' ); ?>
			</button>
			<span id="wbic-cleanup-status" aria-live="polite"></span>
		</p>
		<ul class="wbic-bulk-log" id="wbic-cleanup-log"></ul>
		<?php if ( $items ) : ?>
			<table class="wb-ui-table">
				<thead>
					<tr>
						<th><?php esc_html_e( '画像', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '元ファイル', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '容量', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '状態', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '操作', 'weblock-image-conversion' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_slice( $items, 0, 100, true ) as $attachment_id => $check ) : ?>
						<tr>
							<td>
								<?php
								$title = get_the_title( $attachment_id );
								printf(
									'<a href="%s">%s</a> (#%d)',
									esc_url( get_edit_post_link( $attachment_id ) ),
									esc_html( $title ? $title : __( '（タイトルなし）', 'weblock-image-conversion' ) ),
									(int) $attachment_id
								);
								?>
							</td>
							<td>
								<?php
								printf(
									/* translators: %d: file count. */
									esc_html__( '%d 件', 'weblock-image-conversion' ),
									count( $check['files'] )
								);
								if ( $check['inferred'] ) {
									echo '<br><span class="wb-ui-desc-text">' . esc_html__( '（旧バージョンの変換のため推定）', 'weblock-image-conversion' ) . '</span>';
								}
								?>
							</td>
							<td><?php echo esc_html( size_format( $check['bytes'] ) ); ?></td>
							<td>
								<?php if ( $check['deletable'] ) : ?>
									<span class="wb-ui-badge wb-ui-badge--on"><?php esc_html_e( '削除可能', 'weblock-image-conversion' ); ?></span>
								<?php else : ?>
									<?php echo esc_html( implode( ' / ', $check['reasons'] ) ); ?>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $check['deletable'] ) : ?>
									<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm wbic-delete-one" data-id="<?php echo (int) $attachment_id; ?>"><?php esc_html_e( '削除', 'weblock-image-conversion' ); ?></button>
								<?php elseif ( $check['residual']['posts'] > 0 || $check['residual_meta']['metas'] > 0 ) : ?>
									<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm wbic-rewrite-now" data-id="<?php echo (int) $attachment_id; ?>"><?php esc_html_e( '本文URLを書き換える', 'weblock-image-conversion' ); ?></button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( count( $items ) > 100 ) : ?>
				<p class="wb-ui-desc-text">
					<?php
					printf(
						/* translators: %d: total items. */
						esc_html__( '全 %d 件中、先頭100件を表示しています。一括削除は表示外の分も処理します。', 'weblock-image-conversion' ),
						count( $items )
					);
					?>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="wb-ui-desc-text"><?php esc_html_e( '残っている元ファイルはありません。', 'weblock-image-conversion' ); ?></p>
		<?php endif; ?>

		<?php if ( $log ) : ?>
			<h3 class="wb-ui-section-title"><?php esc_html_e( '削除ログ', 'weblock-image-conversion' ); ?></h3>
			<ul class="wbic-bulk-log">
				<?php foreach ( array_slice( $log, 0, 20 ) as $entry ) : ?>
					<li>
						<?php
						echo esc_html( wp_date( 'Y-m-d H:i', isset( $entry['time'] ) ? (int) $entry['time'] : time() ) );
						echo ' ';
						if ( isset( $entry['result'] ) && 'deleted' === $entry['result'] ) {
							printf(
								/* translators: 1: attachment ID, 2: file count, 3: size. */
								esc_html__( '#%1$d の元ファイル%2$d件（%3$s）を削除', 'weblock-image-conversion' ),
								(int) $entry['attachment_id'],
								isset( $entry['files'] ) ? count( $entry['files'] ) : 0,
								esc_html( size_format( isset( $entry['bytes'] ) ? (int) $entry['bytes'] : 0 ) )
							);
						} else {
							printf(
								/* translators: 1: attachment ID, 2: reason. */
								esc_html__( '#%1$d は削除しませんでした（%2$s）', 'weblock-image-conversion' ),
								(int) $entry['attachment_id'],
								esc_html( isset( $entry['reason'] ) ? $entry['reason'] : '' )
							);
						}
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
}
