<?php
/**
 * Collision checks between term slugs and post / page slugs that would
 * occupy the same URL hierarchy.
 *
 * Checked in three directions:
 *  1. Saving the permalink settings (blocks the save with alerts).
 *  2. Publishing a post / page whose slug collides (draft is allowed).
 *  3. Creating / editing a term whose slug collides.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL "slots" a term slug occupies under a given config: parent paths
 * where the slug appears (taxonomy base and/or %category% position).
 *
 * @param string $taxonomy Taxonomy name.
 * @param array  $settings Settings config to evaluate.
 * @return string[] Parent paths ('' = site root).
 */
function weblock_core_control_term_slot_parents( $taxonomy, $settings ) {
	$parents = array();
	$base    = weblock_core_control_taxonomy_base( $taxonomy, $settings );
	if ( null !== $base ) {
		$parents[] = $base;
	}
	foreach ( $settings['permalink'] as $row ) {
		if ( empty( $row['structure'] ) || ( $row['taxonomy'] ?? '' ) !== $taxonomy ) {
			continue;
		}
		$segments = explode( '/', $row['structure'] );
		$pos      = array_search( '%category%', $segments, true );
		if ( false === $pos ) {
			continue;
		}
		$prefix = array_slice( $segments, 0, $pos );
		$static = true;
		foreach ( $prefix as $segment ) {
			if ( preg_match( '/^%[a-z_]+%$/', $segment ) ) {
				$static = false;
				break;
			}
		}
		if ( $static ) {
			$parents[] = implode( '/', $prefix );
		}
	}
	return array_values( array_unique( $parents ) );
}

/**
 * Static parent path in front of %postname% for a post type, or null when
 * the slug position is not under a purely static prefix.
 *
 * @param string     $post_type Post type name.
 * @param array|null $settings  Settings (defaults to saved).
 * @return string|null
 */
function weblock_core_control_post_slot_parent( $post_type, $settings = null ) {
	$s   = null === $settings ? weblock_core_control_settings() : $settings;
	$row = weblock_core_control_structure( $post_type, $s );
	if ( $row ) {
		$structure = $row['structure'];
	} elseif ( 'post' === $post_type ) {
		$structure = trim( (string) get_option( 'permalink_structure' ), '/' );
		if ( '' === $structure ) {
			return null; // Plain permalinks: no slug URLs.
		}
	} else {
		$type_obj = get_post_type_object( $post_type );
		if ( ! $type_obj || empty( $type_obj->rewrite ) ) {
			return null;
		}
		$slug      = is_array( $type_obj->rewrite ) && ! empty( $type_obj->rewrite['slug'] ) ? $type_obj->rewrite['slug'] : $post_type;
		$structure = trim( $slug, '/' ) . '/%postname%';
	}
	$segments = explode( '/', $structure );
	$pos      = array_search( '%postname%', $segments, true );
	if ( false === $pos ) {
		return null;
	}
	$prefix = array_slice( $segments, 0, $pos );
	foreach ( $prefix as $segment ) {
		if ( preg_match( '/^%[a-z_]+%$/', $segment ) ) {
			return null;
		}
	}
	return implode( '/', $prefix );
}

/**
 * Full paths that are already taken by archives / static structure prefixes.
 *
 * @param array $settings Settings config to evaluate.
 * @return array<string,string> path => description
 */
function weblock_core_control_reserved_paths( $settings ) {
	$reserved = array();
	foreach ( weblock_core_control_post_types() as $post_type => $type_obj ) {
		if ( ! empty( $type_obj->has_archive ) ) {
			$archive_slug = is_string( $type_obj->has_archive )
				? $type_obj->has_archive
				: ( is_array( $type_obj->rewrite ) && ! empty( $type_obj->rewrite['slug'] ) ? $type_obj->rewrite['slug'] : $post_type );
			$reserved[ trim( $archive_slug, '/' ) ] = sprintf(
				/* translators: %s: post type label. */
				__( '%sのアーカイブページ', 'weblock-core-control' ),
				$type_obj->labels->singular_name
			);
		}
	}
	foreach ( $settings['permalink'] as $post_type => $row ) {
		if ( empty( $row['structure'] ) ) {
			continue;
		}
		$prefix = array();
		foreach ( explode( '/', $row['structure'] ) as $segment ) {
			if ( preg_match( '/^%[a-z_]+%$/', $segment ) ) {
				break;
			}
			$prefix[] = $segment;
		}
		if ( $prefix ) {
			$type_obj = get_post_type_object( $post_type );
			$reserved[ implode( '/', $prefix ) ] = sprintf(
				/* translators: %s: post type label. */
				__( '%sのURL構造の先頭部分', 'weblock-core-control' ),
				$type_obj ? $type_obj->labels->singular_name : $post_type
			);
		}
	}
	return $reserved;
}

/**
 * All published-ish post/page slug slots: "parent|slug" => description.
 *
 * @param array $settings Settings config to evaluate.
 * @return array<string,string>
 */
function weblock_core_control_post_slug_slots( $settings ) {
	$slots = array();

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'private', 'future' ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		)
	);
	foreach ( $pages as $page ) {
		$uri    = get_page_uri( $page );
		$parent = trim( dirname( $uri ), '.' );
		$parent = '/' === $parent ? '' : trim( $parent, '/' );
		$slots[ $parent . '|' . $page->post_name ] = sprintf(
			/* translators: 1: page title, 2: URL path. */
			__( '固定ページ「%1$s」（/%2$s/）', 'weblock-core-control' ),
			$page->post_title,
			$uri
		);
	}

	foreach ( array_keys( weblock_core_control_post_types() ) as $post_type ) {
		$parent = weblock_core_control_post_slot_parent( $post_type, $settings );
		if ( null === $parent ) {
			continue;
		}
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'private', 'future' ),
				'posts_per_page' => -1,
				'no_found_rows'  => true,
			)
		);
		$type_obj = get_post_type_object( $post_type );
		foreach ( $posts as $post ) {
			$slots[ $parent . '|' . $post->post_name ] = sprintf(
				/* translators: 1: post type label, 2: post title, 3: URL path. */
				__( '%1$s「%2$s」（/%3$s/）', 'weblock-core-control' ),
				$type_obj ? $type_obj->labels->singular_name : $post_type,
				$post->post_title,
				( '' === $parent ? '' : $parent . '/' ) . $post->post_name
			);
		}
	}

	return $slots;
}

/**
 * Check a whole settings config for slug collisions.
 *
 * @param array $settings Proposed settings.
 * @return string[] Error messages naming both sides of each collision.
 */
function weblock_core_control_collision_check_config( $settings ) {
	$errors   = array();
	$reserved = weblock_core_control_reserved_paths( $settings );
	$slots    = null; // Lazily built.
	$term_slots = array(); // "parent|slug" => description, for term-vs-term.

	foreach ( array_keys( weblock_core_control_taxonomies() ) as $taxonomy ) {
		$parents = weblock_core_control_term_slot_parents( $taxonomy, $settings );
		if ( ! $parents ) {
			continue;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		if ( ! $terms || is_wp_error( $terms ) ) {
			continue;
		}
		$tax_obj = get_taxonomy( $taxonomy );
		foreach ( $terms as $term ) {
			foreach ( $parents as $parent ) {
				$full_path = ( '' === $parent ? '' : $parent . '/' ) . $term->slug;
				$term_desc = sprintf(
					/* translators: 1: taxonomy label, 2: term name, 3: URL path. */
					__( '%1$s「%2$s」（/%3$s/）', 'weblock-core-control' ),
					$tax_obj ? $tax_obj->labels->singular_name : $taxonomy,
					$term->name,
					$full_path
				);
				if ( isset( $reserved[ $full_path ] ) ) {
					$errors[] = sprintf(
						/* translators: 1: term description, 2: reserved description. */
						__( '衝突: %1$s が %2$s と同じURLになります。', 'weblock-core-control' ),
						$term_desc,
						$reserved[ $full_path ]
					);
				}
				if ( null === $slots ) {
					$slots = weblock_core_control_post_slug_slots( $settings );
				}
				$key = $parent . '|' . $term->slug;
				if ( isset( $slots[ $key ] ) ) {
					$errors[] = sprintf(
						/* translators: 1: term description, 2: post/page description. */
						__( '衝突: %1$s が %2$s と同じ階層で同じスラッグです。どちらかのスラッグを変更してください。', 'weblock-core-control' ),
						$term_desc,
						$slots[ $key ]
					);
				}
				if ( isset( $term_slots[ $key ] ) ) {
					$errors[] = sprintf(
						/* translators: 1: term description, 2: other term description. */
						__( '衝突: %1$s が %2$s と同じURLになります。', 'weblock-core-control' ),
						$term_desc,
						$term_slots[ $key ]
					);
				} else {
					$term_slots[ $key ] = $term_desc;
				}
			}
		}
	}

	return array_values( array_unique( $errors ) );
}

/**
 * Would publishing this post/page slug collide with a term slug?
 *
 * @param string $post_type Post type name.
 * @param string $slug      Candidate slug.
 * @param int    $parent_id Parent page ID (pages only).
 * @return string|null Error message, or null when fine.
 */
function weblock_core_control_post_slug_collision( $post_type, $slug, $parent_id = 0 ) {
	if ( '' === $slug ) {
		return null;
	}
	$s = weblock_core_control_settings();

	if ( 'page' === $post_type ) {
		$parent = '';
		if ( $parent_id ) {
			$parent_page = get_post( $parent_id );
			if ( $parent_page ) {
				$parent = get_page_uri( $parent_page );
			}
		}
	} else {
		$parent = weblock_core_control_post_slot_parent( $post_type, $s );
		if ( null === $parent ) {
			return null;
		}
	}

	$full_path = ( '' === $parent ? '' : $parent . '/' ) . $slug;
	$reserved  = weblock_core_control_reserved_paths( $s );
	if ( isset( $reserved[ $full_path ] ) ) {
		return sprintf(
			/* translators: 1: URL path, 2: reserved description. */
			__( 'スラッグが衝突しています: /%1$s/ は %2$s のURLです。スラッグを変更してください。', 'weblock-core-control' ),
			$full_path,
			$reserved[ $full_path ]
		);
	}

	foreach ( array_keys( weblock_core_control_taxonomies() ) as $taxonomy ) {
		$parents = weblock_core_control_term_slot_parents( $taxonomy, $s );
		if ( ! in_array( $parent, $parents, true ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( $term ) {
			$tax_obj = get_taxonomy( $taxonomy );
			return sprintf(
				/* translators: 1: slug, 2: taxonomy label, 3: term name. */
				__( 'スラッグ「%1$s」が%2$s「%3$s」と同じ階層で衝突しています。スラッグを変更してください（下書き保存はできます）。', 'weblock-core-control' ),
				$slug,
				$tax_obj ? $tax_obj->labels->singular_name : $taxonomy,
				$term->name
			);
		}
	}
	return null;
}

/**
 * Would this term slug collide with a post/page slug or reserved path?
 *
 * @param string $taxonomy Taxonomy name.
 * @param string $slug     Candidate slug.
 * @return string|null Error message, or null when fine.
 */
function weblock_core_control_term_slug_collision( $taxonomy, $slug ) {
	if ( '' === $slug ) {
		return null;
	}
	$s       = weblock_core_control_settings();
	$parents = weblock_core_control_term_slot_parents( $taxonomy, $s );
	if ( ! $parents ) {
		return null; // Taxonomy not involved in custom URLs.
	}
	$reserved = weblock_core_control_reserved_paths( $s );
	$slots    = null;
	foreach ( $parents as $parent ) {
		$full_path = ( '' === $parent ? '' : $parent . '/' ) . $slug;
		if ( isset( $reserved[ $full_path ] ) ) {
			return sprintf(
				/* translators: 1: URL path, 2: reserved description. */
				__( 'スラッグが衝突しています: /%1$s/ は %2$s のURLです。スラッグを変更してください。', 'weblock-core-control' ),
				$full_path,
				$reserved[ $full_path ]
			);
		}
		if ( null === $slots ) {
			$slots = weblock_core_control_post_slug_slots( $s );
		}
		$key = $parent . '|' . $slug;
		if ( isset( $slots[ $key ] ) ) {
			return sprintf(
				/* translators: 1: slug, 2: post/page description. */
				__( 'スラッグ「%1$s」が %2$s と同じ階層で衝突しています。スラッグを変更してください。', 'weblock-core-control' ),
				$slug,
				$slots[ $key ]
			);
		}
	}
	return null;
}

/**
 * Block publishing via REST (block editor) on collision.
 */
function weblock_core_control_register_rest_collision_checks() {
	$types = array_merge( array_keys( weblock_core_control_post_types() ), array( 'page' ) );
	foreach ( $types as $post_type ) {
		add_filter(
			'rest_pre_insert_' . $post_type,
			function ( $prepared_post, $request ) use ( $post_type ) {
				if ( is_wp_error( $prepared_post ) ) {
					return $prepared_post;
				}
				$status = $prepared_post->post_status ?? '';
				if ( ! in_array( $status, array( 'publish', 'private', 'future' ), true ) ) {
					return $prepared_post;
				}
				$slug = $prepared_post->post_name ?? '';
				if ( '' === $slug && ! empty( $prepared_post->ID ) ) {
					$slug = get_post_field( 'post_name', $prepared_post->ID );
				}
				if ( '' === $slug && ! empty( $prepared_post->post_title ) ) {
					$slug = sanitize_title( $prepared_post->post_title );
				}
				$parent_id = isset( $prepared_post->post_parent ) ? (int) $prepared_post->post_parent : 0;
				$error     = weblock_core_control_post_slug_collision( $post_type, (string) $slug, $parent_id );
				if ( $error ) {
					return new WP_Error( 'wbcc_slug_collision', $error, array( 'status' => 400 ) );
				}
				return $prepared_post;
			},
			10,
			2
		);
	}

	foreach ( array_keys( weblock_core_control_taxonomies() ) as $taxonomy ) {
		add_filter(
			'rest_pre_insert_' . $taxonomy,
			function ( $prepared_term, $request ) use ( $taxonomy ) {
				if ( is_wp_error( $prepared_term ) ) {
					return $prepared_term;
				}
				$slug = '';
				if ( is_object( $prepared_term ) && ! empty( $prepared_term->slug ) ) {
					$slug = $prepared_term->slug;
				} elseif ( is_array( $prepared_term ) && ! empty( $prepared_term['slug'] ) ) {
					$slug = $prepared_term['slug'];
				}
				$error = weblock_core_control_term_slug_collision( $taxonomy, (string) $slug );
				if ( $error ) {
					return new WP_Error( 'wbcc_slug_collision', $error, array( 'status' => 400 ) );
				}
				return $prepared_term;
			},
			10,
			2
		);
	}
}
add_action( 'rest_api_init', 'weblock_core_control_register_rest_collision_checks' );

/**
 * Block publishing via classic save: revert to draft + admin notice.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function weblock_core_control_block_publish_on_collision( $post_id, $post ) {
	static $reverting = false;
	if ( $reverting || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_status, array( 'publish', 'private', 'future' ), true ) ) {
		return;
	}
	$types = array_merge( array_keys( weblock_core_control_post_types() ), array( 'page' ) );
	if ( ! in_array( $post->post_type, $types, true ) ) {
		return;
	}
	$error = weblock_core_control_post_slug_collision( $post->post_type, $post->post_name, (int) $post->post_parent );
	if ( ! $error ) {
		return;
	}
	$reverting = true;
	wp_update_post(
		array(
			'ID'          => $post_id,
			'post_status' => 'draft',
		)
	);
	$reverting = false;
	set_transient(
		'wbcc_notice_' . get_current_user_id(),
		$error . ' ' . __( '公開できなかったため下書きに戻しました。', 'weblock-core-control' ),
		120
	);
}
add_action( 'save_post', 'weblock_core_control_block_publish_on_collision', 20, 2 );

/**
 * Block term creation on collision (classic admin + programmatic).
 *
 * @param string|WP_Error $term     Term name or error.
 * @param string          $taxonomy Taxonomy name.
 * @return string|WP_Error
 */
function weblock_core_control_block_term_insert( $term, $taxonomy ) {
	if ( is_wp_error( $term ) ) {
		return $term;
	}
	$slug = '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only slug candidate; WP verifies the nonce for the actual insert.
	if ( isset( $_REQUEST['slug'] ) && is_string( $_REQUEST['slug'] ) && '' !== $_REQUEST['slug'] ) {
		$slug = sanitize_title( wp_unslash( $_REQUEST['slug'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	} else {
		$slug = sanitize_title( $term );
	}
	$error = weblock_core_control_term_slug_collision( $taxonomy, $slug );
	if ( $error ) {
		return new WP_Error( 'wbcc_slug_collision', $error );
	}
	return $term;
}
add_filter( 'pre_insert_term', 'weblock_core_control_block_term_insert', 10, 2 );

/**
 * Block term slug edits on collision: keep the old slug + admin notice.
 *
 * @param array  $data     Term data to update.
 * @param int    $term_id  Term ID.
 * @param string $taxonomy Taxonomy name.
 * @return array
 */
function weblock_core_control_block_term_update( $data, $term_id, $taxonomy ) {
	if ( empty( $data['slug'] ) ) {
		return $data;
	}
	$old = get_term( $term_id, $taxonomy );
	if ( ! $old || is_wp_error( $old ) || $old->slug === $data['slug'] ) {
		return $data;
	}
	$error = weblock_core_control_term_slug_collision( $taxonomy, $data['slug'] );
	if ( $error ) {
		$data['slug'] = $old->slug;
		set_transient(
			'wbcc_notice_' . get_current_user_id(),
			$error . ' ' . __( 'スラッグは変更前のままです。', 'weblock-core-control' ),
			120
		);
	}
	return $data;
}
add_filter( 'wp_update_term_data', 'weblock_core_control_block_term_update', 10, 3 );

/**
 * Show queued collision notices.
 */
function weblock_core_control_admin_notices() {
	$notice = get_transient( 'wbcc_notice_' . get_current_user_id() );
	if ( $notice ) {
		delete_transient( 'wbcc_notice_' . get_current_user_id() );
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'weblock_core_control_admin_notices' );
