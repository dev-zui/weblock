<?php
/**
 * Content URL rewriting: after an existing attachment is converted, old
 * image URLs hard-coded in post_content are replaced with the new URLs.
 * Covers full URLs (http/https, with or without www, protocol-relative),
 * relative paths, JSON-escaped URLs (https:\/\/...), percent-encoded
 * file names and intermediate (thumbnail) sizes. Every changed post gets
 * a backup of its previous content in post meta so it can be restored
 * from the settings screen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Max URL-rewrite backups kept per post. */
define( 'WEBLOCK_IMAGE_CONVERSION_BACKUP_MAX_PER_POST', 10 );
/** URL-rewrite backups older than this many days are pruned. */
define( 'WEBLOCK_IMAGE_CONVERSION_BACKUP_MAX_AGE_DAYS', 90 );

/**
 * Hosts that count as "this site" for full-URL matching (www stripped).
 *
 * @return string[]
 */
function weblock_image_conversion_site_hosts() {
	$hosts   = array();
	$uploads = wp_upload_dir();
	foreach ( array( home_url(), site_url(), $uploads['baseurl'] ) as $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( $host ) {
			$host = strtolower( $host );
			if ( 0 === strpos( $host, 'www.' ) ) {
				$host = substr( $host, 4 );
			}
			$hosts[] = $host;
		}
	}
	return array_values( array_unique( $hosts ) );
}

/**
 * URL path for a file relative to the uploads directory.
 *
 * @param string $relative Path relative to uploads basedir.
 * @param array  $uploads  wp_upload_dir() result.
 * @return string Path starting with '/'.
 */
function weblock_image_conversion_url_path( $relative, $uploads ) {
	$prefix = rtrim( (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ), '/' );
	return $prefix . '/' . ltrim( $relative, '/' );
}

/**
 * Build old-path => new-path pairs for a converted attachment.
 *
 * Includes the full size, every intermediate size (matched by size name
 * against the regenerated metadata; unmatched sizes fall back to the new
 * full size), the pre-scaled original image when present, and the
 * conventional /wp-content/uploads/... path as an alias when the uploads
 * base URL uses a different path.
 *
 * @param string     $old_relative Old file path relative to uploads basedir.
 * @param array|null $old_meta     Attachment metadata before conversion.
 * @param string     $new_relative New file path relative to uploads basedir.
 * @param array|null $new_meta     Attachment metadata after conversion.
 * @param array      $uploads      wp_upload_dir() result.
 * @return array[] List of array{old_path,new_path,old_url,new_url,generic}
 */
function weblock_image_conversion_build_url_pairs( $old_relative, $old_meta, $new_relative, $new_meta, $uploads ) {
	$old_dir = dirname( $old_relative );
	$old_dir = ( '.' === $old_dir ) ? '' : $old_dir . '/';
	$new_dir = dirname( $new_relative );
	$new_dir = ( '.' === $new_dir ) ? '' : $new_dir . '/';

	$files = array(); // old relative => new relative.
	if ( is_array( $old_meta ) && ! empty( $old_meta['sizes'] ) && is_array( $old_meta['sizes'] ) ) {
		foreach ( $old_meta['sizes'] as $size_name => $size ) {
			if ( empty( $size['file'] ) ) {
				continue;
			}
			if ( ! empty( $new_meta['sizes'][ $size_name ]['file'] ) ) {
				$files[ $old_dir . $size['file'] ] = $new_dir . $new_meta['sizes'][ $size_name ]['file'];
			} else {
				// No corresponding new size: point at the new full size.
				$files[ $old_dir . $size['file'] ] = $new_relative;
			}
		}
	}
	if ( is_array( $old_meta ) && ! empty( $old_meta['original_image'] ) ) {
		$files[ $old_dir . $old_meta['original_image'] ] = ! empty( $new_meta['original_image'] )
			? $new_dir . $new_meta['original_image']
			: $new_relative;
	}
	$files[ $old_relative ] = $new_relative;

	$pairs = array();
	$seen  = array();
	foreach ( $files as $old_rel => $new_rel ) {
		if ( $old_rel === $new_rel ) {
			continue;
		}
		$old_paths = array( weblock_image_conversion_url_path( $old_rel, $uploads ) );
		$alias     = '/wp-content/uploads/' . ltrim( $old_rel, '/' );
		if ( $alias !== $old_paths[0] ) {
			$old_paths[] = $alias;
		}
		foreach ( $old_paths as $old_path ) {
			if ( isset( $seen[ $old_path ] ) ) {
				continue;
			}
			$seen[ $old_path ] = true;
			$pairs[]           = array(
				'old_path' => $old_path,
				'new_path' => weblock_image_conversion_url_path( $new_rel, $uploads ),
				'old_url'  => $uploads['baseurl'] . '/' . ltrim( $old_rel, '/' ),
				'new_url'  => $uploads['baseurl'] . '/' . ltrim( $new_rel, '/' ),
				// The full-size pair also catches derivative file names
				// (foo-300x200.jpg, foo-scaled.jpg) that have no exact pair.
				'generic'  => ( $old_rel === $old_relative ),
			);
		}
	}

	// Longest old paths first so exact size pairs win over generic ones.
	usort(
		$pairs,
		function ( $a, $b ) {
			return strlen( $b['old_path'] ) - strlen( $a['old_path'] );
		}
	);
	return $pairs;
}

/**
 * Percent-encode each segment of a URL path (for Japanese file names etc.).
 *
 * @param string $path URL path.
 * @return string
 */
function weblock_image_conversion_encode_path( $path ) {
	return implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
}

/**
 * Replace old image URLs in a content string.
 *
 * Matched forms (the written form is preserved: a relative path stays
 * relative, scheme/www are kept as written, escaped slashes stay escaped):
 *  - https://example.com/wp-content/uploads/2026/12/foo.jpg
 *  - http://www.example.com/... and //example.com/...
 *  - /wp-content/uploads/2026/12/foo.jpg (relative)
 *  - https:\/\/example.com\/wp-content\/uploads\/... (JSON escaped)
 *  - percent-encoded file names
 *  - derivative names foo-300x200.jpg / foo-scaled.jpg (generic pairs)
 * Query strings are preserved. URLs on other hosts are not touched.
 *
 * @param string   $content Content to rewrite.
 * @param array[]  $pairs   Pairs from weblock_image_conversion_build_url_pairs().
 * @param string[] $hosts   Site hosts (www stripped, lowercase).
 * @param int      $count   Receives the number of replacements.
 * @return string Rewritten content.
 */
function weblock_image_conversion_replace_urls( $content, $pairs, $hosts, &$count = 0 ) {
	$count = 0;
	if ( '' === $content || ! $pairs ) {
		return $content;
	}
	$host_alt = '';
	if ( $hosts ) {
		$host_alt = '(?:www\.)?(?:' . implode( '|', array_map( 'preg_quote', $hosts, array_fill( 0, count( $hosts ), '#' ) ) ) . ')';
	}

	foreach ( $pairs as $pair ) {
		$old_path = $pair['old_path'];
		$new_path = $pair['new_path'];
		if ( $old_path === $new_path ) {
			continue;
		}
		// Path alternatives: raw and percent-encoded (when different).
		$path_forms = array( $old_path );
		$encoded    = weblock_image_conversion_encode_path( $old_path );
		if ( $encoded !== $old_path ) {
			$path_forms[] = $encoded;
		}

		foreach ( $path_forms as $form ) {
			$quoted = preg_quote( $form, '#' );
			// Generic pairs also match derivative suffixes before the extension.
			$generic = '';
			if ( ! empty( $pair['generic'] ) ) {
				$dot = strrpos( $quoted, preg_quote( '.', '#' ) );
				if ( false !== $dot ) {
					$generic = substr( $quoted, 0, $dot )
						. '(?:-scaled|-\d+x\d+)'
						. substr( $quoted, $dot );
				}
			}
			$path_alt = $generic ? '(?:' . $quoted . '|' . $generic . ')' : $quoted;
			// Not followed by more file-name characters (foo.jpg.bak, foo.jpg2).
			$boundary = '(?![A-Za-z0-9._~%-])';
			// Not preceded by host / path characters (other hosts, longer paths).
			$before = '(?<![A-Za-z0-9._~%/-])';

			$patterns = array();
			if ( $host_alt ) {
				// Full and protocol-relative URLs.
				$patterns[] = array(
					'#' . $before . '((?:https?:)?//' . $host_alt . ')' . $path_alt . $boundary . '#i',
					'plain',
				);
				// JSON-escaped URLs: https:\/\/example.com\/wp-content\/...
				$escaped_path = str_replace( '/', '\\\\/', $path_alt );
				$patterns[]   = array(
					'#' . $before . '((?:https?:)?\\\\/\\\\/' . $host_alt . ')' . $escaped_path . $boundary . '#i',
					'escaped',
				);
			}
			// Relative path.
			$patterns[] = array( '#' . $before . '()' . $path_alt . $boundary . '#', 'plain' );

			foreach ( $patterns as $pattern ) {
				list( $regex, $mode ) = $pattern;
				$content = preg_replace_callback(
					$regex,
					function ( $m ) use ( $new_path, $mode, &$count ) {
						$count++;
						if ( 'escaped' === $mode ) {
							return $m[1] . str_replace( '/', '\\/', $new_path );
						}
						return $m[1] . $new_path;
					},
					$content
				);
			}
		}
	}
	return $content;
}

/**
 * Post IDs whose content may contain any of the given file names.
 *
 * @param string[] $needles File names (raw and percent-encoded) to search.
 * @return int[]
 */
function weblock_image_conversion_find_posts_with_urls( $needles ) {
	global $wpdb;
	$needles = array_values( array_unique( array_filter( $needles ) ) );
	if ( ! $needles ) {
		return array();
	}
	$types = get_post_types( array( 'show_ui' => true ), 'names' );
	unset( $types['attachment'], $types['revision'], $types['nav_menu_item'] );
	if ( ! $types ) {
		$types = array( 'post', 'page' );
	}
	$statuses = array_diff( get_post_stati(), array( 'trash', 'auto-draft', 'inherit' ) );

	$like_clauses = array();
	$args         = array();
	foreach ( $needles as $needle ) {
		$like_clauses[] = 'post_content LIKE %s';
		$args[]         = '%' . $wpdb->esc_like( $needle ) . '%';
	}
	$type_placeholders   = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$status_placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
	$sql                 = "SELECT ID FROM {$wpdb->posts}
		WHERE post_type IN ({$type_placeholders})
		AND post_status IN ({$status_placeholders})
		AND (" . implode( ' OR ', $like_clauses ) . ')';
	$args                = array_merge( array_values( $types ), array_values( $statuses ), $args );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders built above.
	$ids = $wpdb->get_col( $wpdb->prepare( $sql, $args ) );
	return array_map( 'intval', $ids );
}

/**
 * Search needles (file names) for a set of URL pairs.
 *
 * @param array[] $pairs URL pairs.
 * @return string[]
 */
function weblock_image_conversion_pair_needles( $pairs ) {
	$needles = array();
	foreach ( $pairs as $pair ) {
		$name      = basename( $pair['old_path'] );
		$needles[] = $name;
		$needles[] = rawurlencode( $name );
		if ( ! empty( $pair['generic'] ) ) {
			// Derivative names (foo-300x200.jpg) share the stem.
			$stem      = pathinfo( $name, PATHINFO_FILENAME );
			$needles[] = $stem . '-';
			$needles[] = rawurlencode( $stem ) . '-';
		}
	}
	return array_values( array_unique( $needles ) );
}

/**
 * Rewrite old URLs in all post contents. Changed posts are backed up to
 * post meta (_wbic_url_backup_{timestamp}_{attachment_id}) first.
 *
 * @param array[] $pairs         URL pairs.
 * @param int     $attachment_id Converted attachment ID (for backup meta).
 * @param string  $batch         Batch identifier shared by one conversion.
 * @return array{posts:int,replacements:int,post_ids:int[]}
 */
function weblock_image_conversion_rewrite_content_urls( $pairs, $attachment_id, $batch ) {
	$result = array(
		'posts'        => 0,
		'replacements' => 0,
		'post_ids'     => array(),
	);
	if ( ! $pairs ) {
		return $result;
	}
	$hosts   = weblock_image_conversion_site_hosts();
	$post_ids = weblock_image_conversion_find_posts_with_urls( weblock_image_conversion_pair_needles( $pairs ) );

	foreach ( $post_ids as $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || '' === $post->post_content ) {
			continue;
		}
		$count   = 0;
		$updated = weblock_image_conversion_replace_urls( $post->post_content, $pairs, $hosts, $count );
		if ( ! $count || $updated === $post->post_content ) {
			continue;
		}
		$backup_key = '_wbic_url_backup_' . time() . '_' . (int) $attachment_id;
		add_post_meta(
			$post_id,
			$backup_key,
			array(
				'time'          => time(),
				'batch'         => $batch,
				'attachment_id' => (int) $attachment_id,
				'replacements'  => $count,
				'content'       => $post->post_content,
			)
		);
		weblock_image_conversion_prune_post_backups( $post_id );
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => $updated,
				)
			)
		);
		$result['posts']++;
		$result['replacements'] += $count;
		$result['post_ids'][]    = $post_id;
	}
	weblock_image_conversion_prune_old_backups();
	return $result;
}

/**
 * Count posts that still contain old URLs for the pairs (dry run).
 *
 * @param array[] $pairs URL pairs.
 * @return array{posts:int,replacements:int,post_ids:int[]}
 */
function weblock_image_conversion_count_residual_urls( $pairs ) {
	$result = array(
		'posts'        => 0,
		'replacements' => 0,
		'post_ids'     => array(),
	);
	if ( ! $pairs ) {
		return $result;
	}
	$hosts    = weblock_image_conversion_site_hosts();
	$post_ids = weblock_image_conversion_find_posts_with_urls( weblock_image_conversion_pair_needles( $pairs ) );
	foreach ( $post_ids as $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || '' === $post->post_content ) {
			continue;
		}
		$count = 0;
		weblock_image_conversion_replace_urls( $post->post_content, $pairs, $hosts, $count );
		if ( $count ) {
			$result['posts']++;
			$result['replacements'] += $count;
			$result['post_ids'][]    = $post_id;
		}
	}
	return $result;
}

/**
 * Keep only the newest backups for one post.
 *
 * @param int $post_id Post ID.
 */
function weblock_image_conversion_prune_post_backups( $post_id ) {
	global $wpdb;
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT meta_id, meta_key FROM {$wpdb->postmeta}
			WHERE post_id = %d AND meta_key LIKE %s ORDER BY meta_id DESC",
			$post_id,
			$wpdb->esc_like( '_wbic_url_backup_' ) . '%'
		)
	);
	foreach ( array_slice( $rows, WEBLOCK_IMAGE_CONVERSION_BACKUP_MAX_PER_POST ) as $row ) {
		delete_metadata_by_mid( 'post', $row->meta_id );
	}
}

/**
 * Delete backups older than the retention period (at most hourly).
 */
function weblock_image_conversion_prune_old_backups() {
	if ( get_transient( 'wbic_backup_pruned' ) ) {
		return;
	}
	set_transient( 'wbic_backup_pruned', 1, HOUR_IN_SECONDS );
	global $wpdb;
	$cutoff = time() - WEBLOCK_IMAGE_CONVERSION_BACKUP_MAX_AGE_DAYS * DAY_IN_SECONDS;
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT meta_id, meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
			$wpdb->esc_like( '_wbic_url_backup_' ) . '%'
		)
	);
	foreach ( $rows as $row ) {
		if ( preg_match( '/^_wbic_url_backup_(\d+)_/', $row->meta_key, $m ) && (int) $m[1] < $cutoff ) {
			delete_metadata_by_mid( 'post', $row->meta_id );
		}
	}
}

/**
 * Recent URL-rewrite backups across all posts (newest first).
 *
 * @param int $limit Max rows.
 * @return array[] Rows with meta_id, post_id, backup array.
 */
function weblock_image_conversion_recent_backups( $limit = 50 ) {
	global $wpdb;
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta}
			WHERE meta_key LIKE %s ORDER BY meta_id DESC LIMIT %d",
			$wpdb->esc_like( '_wbic_url_backup_' ) . '%',
			$limit
		)
	);
	$backups = array();
	foreach ( $rows as $row ) {
		$value = maybe_unserialize( $row->meta_value );
		if ( is_array( $value ) && isset( $value['content'] ) ) {
			$backups[] = array(
				'meta_id' => (int) $row->meta_id,
				'post_id' => (int) $row->post_id,
				'backup'  => $value,
			);
		}
	}
	return $backups;
}

/**
 * Restore one post from a backup row. The backup is deleted afterwards.
 *
 * @param int $post_id Post ID.
 * @param int $meta_id Backup meta ID.
 * @return bool
 */
function weblock_image_conversion_restore_backup( $post_id, $meta_id ) {
	$meta = get_metadata_by_mid( 'post', $meta_id );
	if ( ! $meta || (int) $meta->post_id !== (int) $post_id
		|| 0 !== strpos( $meta->meta_key, '_wbic_url_backup_' ) ) {
		return false;
	}
	$value = maybe_unserialize( $meta->meta_value );
	if ( ! is_array( $value ) || ! isset( $value['content'] ) || ! get_post( $post_id ) ) {
		return false;
	}
	wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => $value['content'],
			)
		)
	);
	delete_metadata_by_mid( 'post', $meta_id );
	return true;
}

/**
 * admin-post: restore one backup, or every backup of one batch.
 */
function weblock_image_conversion_admin_post_restore() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-image-conversion' ) );
	}
	$redirect = admin_url( 'admin.php?page=weblock-image-conversion' );
	if ( isset( $_POST['wbic_batch'] ) ) {
		check_admin_referer( 'wbic_restore_batch' );
		$batch    = sanitize_text_field( wp_unslash( $_POST['wbic_batch'] ) );
		$restored = 0;
		foreach ( weblock_image_conversion_recent_backups( 1000 ) as $row ) {
			if ( isset( $row['backup']['batch'] ) && $batch === $row['backup']['batch'] ) {
				if ( weblock_image_conversion_restore_backup( $row['post_id'], $row['meta_id'] ) ) {
					$restored++;
				}
			}
		}
		$redirect = add_query_arg( 'wbic_restored', $restored, $redirect );
	} else {
		check_admin_referer( 'wbic_restore_backup' );
		$post_id = isset( $_POST['wbic_post_id'] ) ? absint( $_POST['wbic_post_id'] ) : 0;
		$meta_id = isset( $_POST['wbic_meta_id'] ) ? absint( $_POST['wbic_meta_id'] ) : 0;
		$ok      = $post_id && $meta_id && weblock_image_conversion_restore_backup( $post_id, $meta_id );
		$redirect = add_query_arg( 'wbic_restored', $ok ? 1 : 0, $redirect );
	}
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_wbic_restore_backup', 'weblock_image_conversion_admin_post_restore' );

/**
 * Settings screen section: URL-rewrite backups with restore buttons.
 */
function weblock_image_conversion_render_backups_section() {
	$backups = weblock_image_conversion_recent_backups( 50 );
	?>
	<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( '本文URL書き換えのバックアップ', 'weblock-image-conversion' ); ?></h2>
			<p class="wb-ui-card__desc">
				<?php
				printf(
					/* translators: 1: max backups per post, 2: retention days. */
					esc_html__( '画像変換で本文内の旧URLを書き換えた投稿は、変更前の本文をここに保存しています。「元に戻す」で投稿単位（または同じ変換で書き換えた全投稿）を復元できます。バックアップは1投稿あたり最大%1$d件、%2$d日間保存されます。復元すると、その後の本文編集も上書きされるのでご注意ください。', 'weblock-image-conversion' ),
					(int) WEBLOCK_IMAGE_CONVERSION_BACKUP_MAX_PER_POST,
					(int) WEBLOCK_IMAGE_CONVERSION_BACKUP_MAX_AGE_DAYS
				);
				?>
			</p>
		</div>
		<?php if ( ! $backups ) : ?>
			<p class="wb-ui-desc-text"><?php esc_html_e( 'バックアップはまだありません。', 'weblock-image-conversion' ); ?></p>
		<?php else : ?>
			<table class="wb-ui-table">
				<thead>
					<tr>
						<th><?php esc_html_e( '書き換え日時', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '投稿', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '画像ID', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '置換数', 'weblock-image-conversion' ); ?></th>
						<th><?php esc_html_e( '操作', 'weblock-image-conversion' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$batch_counts = array();
					foreach ( $backups as $row ) {
						$batch = isset( $row['backup']['batch'] ) ? $row['backup']['batch'] : '';
						if ( '' !== $batch ) {
							$batch_counts[ $batch ] = isset( $batch_counts[ $batch ] ) ? $batch_counts[ $batch ] + 1 : 1;
						}
					}
					$batch_shown = array();
					foreach ( $backups as $row ) :
						$backup = $row['backup'];
						$batch  = isset( $backup['batch'] ) ? $backup['batch'] : '';
						?>
						<tr>
							<td><?php echo esc_html( wp_date( 'Y-m-d H:i', isset( $backup['time'] ) ? (int) $backup['time'] : time() ) ); ?></td>
							<td>
								<?php
								$title = get_the_title( $row['post_id'] );
								printf(
									'<a href="%s">%s</a> (#%d)',
									esc_url( get_edit_post_link( $row['post_id'] ) ),
									esc_html( $title ? $title : __( '（タイトルなし）', 'weblock-image-conversion' ) ),
									(int) $row['post_id']
								);
								?>
							</td>
							<td><?php echo isset( $backup['attachment_id'] ) ? (int) $backup['attachment_id'] : '-'; ?></td>
							<td><?php echo isset( $backup['replacements'] ) ? (int) $backup['replacements'] : '-'; ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wb-ui-inline-form" onsubmit="return confirm('<?php echo esc_js( __( 'この投稿の本文を書き換え前に戻します。よろしいですか？', 'weblock-image-conversion' ) ); ?>');">
									<input type="hidden" name="action" value="wbic_restore_backup">
									<input type="hidden" name="wbic_post_id" value="<?php echo (int) $row['post_id']; ?>">
									<input type="hidden" name="wbic_meta_id" value="<?php echo (int) $row['meta_id']; ?>">
									<?php wp_nonce_field( 'wbic_restore_backup' ); ?>
									<button type="submit" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm"><?php esc_html_e( 'この投稿を元に戻す', 'weblock-image-conversion' ); ?></button>
								</form>
								<?php if ( '' !== $batch && $batch_counts[ $batch ] > 1 && empty( $batch_shown[ $batch ] ) ) : ?>
									<?php $batch_shown[ $batch ] = true; ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wb-ui-inline-form" onsubmit="return confirm('<?php echo esc_js( __( '同じ変換で書き換えた全投稿を元に戻します。よろしいですか？', 'weblock-image-conversion' ) ); ?>');">
										<input type="hidden" name="action" value="wbic_restore_backup">
										<input type="hidden" name="wbic_batch" value="<?php echo esc_attr( $batch ); ?>">
										<?php wp_nonce_field( 'wbic_restore_batch' ); ?>
										<button type="submit" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm">
											<?php
											printf(
												/* translators: %d: number of posts. */
												esc_html__( '同じ変換の%d投稿すべて戻す', 'weblock-image-conversion' ),
												(int) $batch_counts[ $batch ]
											);
											?>
										</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
