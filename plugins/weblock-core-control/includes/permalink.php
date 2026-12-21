<?php
/**
 * Permalink freedom: per-post-type URL structures, taxonomy URL bases,
 * main-category canonicalisation and 301 redirects from old URLs.
 *
 * Nothing happens until a structure / base is explicitly configured.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Effective custom base for a taxonomy.
 *
 * @param string     $taxonomy Taxonomy name.
 * @param array|null $settings Settings (defaults to saved).
 * @return string|null Base path ('' = no base), or null when not customised.
 */
function weblock_core_control_taxonomy_base( $taxonomy, $settings = null ) {
	$s = null === $settings ? weblock_core_control_settings() : $settings;
	if ( isset( $s['taxonomy_base'][ $taxonomy ]['set'] ) && ! empty( $s['taxonomy_base'][ $taxonomy ]['set'] ) ) {
		return (string) $s['taxonomy_base'][ $taxonomy ]['base'];
	}
	if ( 'category' === $taxonomy && ! empty( $s['remove_category_base'] ) ) {
		return '';
	}
	return null;
}

/**
 * Configured structure for a post type.
 *
 * @param string     $post_type Post type name.
 * @param array|null $settings  Settings (defaults to saved).
 * @return array{structure:string,taxonomy:string}|null
 */
function weblock_core_control_structure( $post_type, $settings = null ) {
	$s = null === $settings ? weblock_core_control_settings() : $settings;
	if ( empty( $s['permalink'][ $post_type ]['structure'] ) ) {
		return null;
	}
	return $s['permalink'][ $post_type ];
}

/**
 * Main term of a post in a taxonomy (chosen in the editor, else first assigned).
 *
 * @param WP_Post $post     Post object.
 * @param string  $taxonomy Taxonomy name.
 * @return WP_Term|null
 */
function weblock_core_control_main_term( $post, $taxonomy ) {
	if ( ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
		return null;
	}
	$terms = get_the_terms( $post, $taxonomy );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	$main_id = (int) get_post_meta( $post->ID, '_wbcc_main_term_id', true );
	if ( $main_id ) {
		foreach ( $terms as $term ) {
			if ( $term->term_id === $main_id ) {
				return $term;
			}
		}
	}
	return $terms[0];
}

/**
 * Build the URL path for a post from a structure.
 *
 * @param WP_Post $post      Post object.
 * @param string  $structure Normalised structure.
 * @param string  $taxonomy  Taxonomy for %category%.
 * @return string Path without leading slash, with trailing slash.
 */
function weblock_core_control_build_post_path( $post, $structure, $taxonomy ) {
	$term = weblock_core_control_main_term( $post, $taxonomy );
	$map  = array(
		'%postname%' => $post->post_name,
		'%post_id%'  => (string) $post->ID,
		'%category%' => $term ? $term->slug : 'uncategorized',
		'%year%'     => get_post_time( 'Y', false, $post ),
		'%monthnum%' => get_post_time( 'm', false, $post ),
		'%day%'      => get_post_time( 'd', false, $post ),
	);
	return trim( strtr( $structure, $map ), '/' ) . '/';
}

/**
 * Build the URL path for a term when its taxonomy base is customised.
 *
 * @param WP_Term    $term     Term object.
 * @param array|null $settings Settings (defaults to saved).
 * @return string|null Path, or null when not customised.
 */
function weblock_core_control_build_term_path( $term, $settings = null ) {
	$base = weblock_core_control_taxonomy_base( $term->taxonomy, $settings );
	if ( null === $base ) {
		return null;
	}
	$slugs = array( $term->slug );
	if ( is_taxonomy_hierarchical( $term->taxonomy ) ) {
		$ancestors = get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' );
		foreach ( $ancestors as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $term->taxonomy );
			if ( $ancestor && ! is_wp_error( $ancestor ) ) {
				array_unshift( $slugs, $ancestor->slug );
			}
		}
	}
	$path = ( '' === $base ? '' : $base . '/' ) . implode( '/', $slugs );
	return trim( $path, '/' ) . '/';
}

/**
 * Convert a structure into a rewrite regex + query string.
 *
 * @param string $post_type Post type name.
 * @param string $structure Normalised structure.
 * @return array{0:string,1:string} [ regex, query ]
 */
function weblock_core_control_structure_rule( $post_type, $structure ) {
	$patterns = array(
		'%postname%' => array( '([^/]+)', 'name' ),
		'%post_id%'  => array( '([0-9]+)', 'p' ),
		'%category%' => array( '([^/]+)', 'wbcc_cat' ),
		'%year%'     => array( '([0-9]{4})', 'wbcc_year' ),
		'%monthnum%' => array( '([0-9]{1,2})', 'wbcc_monthnum' ),
		'%day%'      => array( '([0-9]{1,2})', 'wbcc_day' ),
	);
	$regex_parts = array();
	$query_parts = array( 'post_type=' . $post_type, 'wbcc_post_type=' . $post_type );
	$index       = 1;
	foreach ( explode( '/', $structure ) as $segment ) {
		if ( isset( $patterns[ $segment ] ) ) {
			$regex_parts[] = $patterns[ $segment ][0];
			$query_parts[] = $patterns[ $segment ][1] . '=$matches[' . $index . ']';
			$index++;
		} else {
			$regex_parts[] = preg_quote( $segment, '#' );
		}
	}
	return array( '^' . implode( '/', $regex_parts ) . '/?$', 'index.php?' . implode( '&', $query_parts ) );
}

/**
 * Register rewrite rules for configured structures and taxonomy bases.
 *
 * IMPORTANT: add_rewrite_rule( ..., 'top' ) does NOT prepend. WordPress
 * appends to extra_rules_top in registration order
 * (array_merge( $this->extra_rules_top, array( $regex => $query ) )),
 * so rules are matched in the order they are registered here.
 *
 * The taxonomy base rule is greedy (^news/(.+?)/?$ also matches the post
 * URL news/update/kisaragi-beta/), so it must be registered AFTER the
 * post rules. The taxonomy feed / pagination rules have specific
 * suffixes and must come BEFORE the post rules, otherwise e.g.
 * news/update/page/2/ would match the post rule as
 * category=update, postname=page, page=2.
 *
 * Order: taxonomy feed/page -> post (paged, then single) -> taxonomy base.
 */
function weblock_core_control_register_rewrite_rules() {
	$s = weblock_core_control_settings();

	$taxonomy_bases = array();
	foreach ( array_keys( weblock_core_control_taxonomies() ) as $taxonomy ) {
		$base = weblock_core_control_taxonomy_base( $taxonomy, $s );
		if ( null === $base ) {
			continue;
		}
		$taxonomy_bases[ $taxonomy ] = $base;
		$prefix = '' === $base ? '' : preg_quote( $base, '#' ) . '/';
		add_rewrite_rule(
			'^' . $prefix . '(.+?)/feed/(feed|rdf|rss|rss2|atom)/?$',
			'index.php?wbcc_taxonomy=' . $taxonomy . '&wbcc_term_path=$matches[1]&feed=$matches[2]',
			'top'
		);
		add_rewrite_rule(
			'^' . $prefix . '(.+?)/feed/?$',
			'index.php?wbcc_taxonomy=' . $taxonomy . '&wbcc_term_path=$matches[1]&feed=feed',
			'top'
		);
		add_rewrite_rule(
			'^' . $prefix . '(.+?)/page/([0-9]+)/?$',
			'index.php?wbcc_taxonomy=' . $taxonomy . '&wbcc_term_path=$matches[1]&paged=$matches[2]',
			'top'
		);
	}

	foreach ( $s['permalink'] as $post_type => $row ) {
		if ( empty( $row['structure'] ) || ! post_type_exists( $post_type ) ) {
			continue;
		}
		list( $regex, $query ) = weblock_core_control_structure_rule( $post_type, $row['structure'] );
		// Single-post pagination (<!--nextpage-->): structure/2/
		$paged_regex = str_replace( '/?$', '/([0-9]+)/?$', $regex );
		$matches     = substr_count( $regex, '(' );
		add_rewrite_rule( $paged_regex, $query . '&page=$matches[' . ( $matches + 1 ) . ']', 'top' );
		add_rewrite_rule( $regex, $query, 'top' );
	}

	// Greedy taxonomy base rule last, so it cannot swallow post URLs
	// that share the same prefix (e.g. base "news" + structure
	// "news/%category%/%postname%/").
	foreach ( $taxonomy_bases as $taxonomy => $base ) {
		$prefix = '' === $base ? '' : preg_quote( $base, '#' ) . '/';
		add_rewrite_rule(
			'^' . $prefix . '(.+?)/?$',
			'index.php?wbcc_taxonomy=' . $taxonomy . '&wbcc_term_path=$matches[1]',
			'top'
		);
	}
}
add_action( 'init', 'weblock_core_control_register_rewrite_rules', 20 );

/**
 * Force rewrite-rule regeneration once after a plugin update.
 *
 * Replacing the plugin files does not fire the activation hook, and the
 * cached rewrite_rules option keeps the old rule order (0.0.1 registered
 * the greedy taxonomy rule before the post rules, 404ing post URLs).
 * Deleting the option makes WordPress regenerate the rules, in the new
 * order, on this same request's parse_request.
 */
function weblock_core_control_maybe_flush_on_version_change() {
	if ( get_option( 'weblock_core_control_version' ) === WEBLOCK_CORE_CONTROL_VERSION ) {
		return;
	}
	delete_option( 'rewrite_rules' );
	update_option( 'weblock_core_control_version', WEBLOCK_CORE_CONTROL_VERSION );
}
add_action( 'init', 'weblock_core_control_maybe_flush_on_version_change', 5 );

function weblock_core_control_query_vars( $vars ) {
	$vars[] = 'wbcc_taxonomy';
	$vars[] = 'wbcc_term_path';
	$vars[] = 'wbcc_post_type';
	$vars[] = 'wbcc_cat';
	$vars[] = 'wbcc_year';
	$vars[] = 'wbcc_monthnum';
	$vars[] = 'wbcc_day';
	return $vars;
}
add_filter( 'query_vars', 'weblock_core_control_query_vars' );

/**
 * Resolve our custom query vars into real WP queries, with fallbacks so an
 * empty taxonomy base (or a %postname%-only structure) does not swallow
 * pages / term archives that share the same URL shape.
 *
 * @param array $query_vars Parsed query vars.
 * @return array
 */
function weblock_core_control_request( $query_vars ) {
	if ( ! empty( $query_vars['wbcc_taxonomy'] ) && isset( $query_vars['wbcc_term_path'] ) ) {
		$taxonomy  = sanitize_key( $query_vars['wbcc_taxonomy'] );
		$path      = trim( (string) $query_vars['wbcc_term_path'], '/' );
		$segments  = explode( '/', $path );
		$slug      = end( $segments );
		$term      = get_term_by( 'slug', $slug, $taxonomy );
		$extra     = array();
		foreach ( array( 'paged', 'feed' ) as $key ) {
			if ( isset( $query_vars[ $key ] ) ) {
				$extra[ $key ] = $query_vars[ $key ];
			}
		}
		if ( $term ) {
			return array_merge(
				array(
					$taxonomy      => $slug,
					'wbcc_taxonomy' => $taxonomy,
				),
				$extra
			);
		}
		// Not a term: it may be a post URL sharing the taxonomy base
		// prefix (defence in depth if rule order ever changes again).
		$base      = weblock_core_control_taxonomy_base( $taxonomy );
		$full_path = ( null !== $base && '' !== $base ) ? $base . '/' . $path : $path;
		$s         = weblock_core_control_settings();
		foreach ( $s['permalink'] as $post_type => $row ) {
			if ( empty( $row['structure'] ) ) {
				continue;
			}
			$captured = weblock_core_control_match_structure( $full_path, $row['structure'] );
			if ( ! $captured || empty( $captured['%postname%'] ) ) {
				continue;
			}
			$found = get_posts(
				array(
					'post_type'      => $post_type,
					'name'           => $captured['%postname%'],
					'post_status'    => array( 'publish', 'private' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( $found ) {
				return array_merge(
					array(
						'post_type'      => $post_type,
						'wbcc_post_type' => $post_type,
						'name'           => $captured['%postname%'],
						'wbcc_cat'       => $captured['%category%'] ?? '',
					),
					$extra
				);
			}
		}
		// Fall back to a page with this path.
		return array_merge( array( 'pagename' => $path ), $extra );
	}

	if ( ! empty( $query_vars['wbcc_post_type'] ) && ! empty( $query_vars['name'] ) ) {
		$post_type = sanitize_key( $query_vars['wbcc_post_type'] );
		$slug      = $query_vars['name'];
		$found     = get_posts(
			array(
				'post_type'      => $post_type,
				'name'           => $slug,
				'post_status'    => array( 'publish', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! $found ) {
			// Maybe a term archive (empty taxonomy base, or a hierarchical
			// term path sharing the post structure prefix, e.g.
			// news/parent/child/ with no post named "child") or a page.
			$row = weblock_core_control_structure( $post_type );
			if ( $row && ! empty( $row['taxonomy'] ) && get_term_by( 'slug', $slug, $row['taxonomy'] ) ) {
				return array(
					$row['taxonomy'] => $slug,
					'wbcc_taxonomy'  => $row['taxonomy'],
				);
			}
			foreach ( array_keys( weblock_core_control_taxonomies() ) as $taxonomy ) {
				if ( '' === weblock_core_control_taxonomy_base( $taxonomy ) && get_term_by( 'slug', $slug, $taxonomy ) ) {
					return array(
						$taxonomy       => $slug,
						'wbcc_taxonomy' => $taxonomy,
					);
				}
			}
			if ( get_page_by_path( $slug ) ) {
				return array( 'pagename' => $slug );
			}
		}
	}

	return $query_vars;
}
add_filter( 'request', 'weblock_core_control_request' );

/**
 * Generate post URLs from the configured structure.
 *
 * @param string  $link      Original link.
 * @param WP_Post $post      Post object.
 * @return string
 */
function weblock_core_control_post_type_link( $link, $post ) {
	$row = weblock_core_control_structure( $post->post_type );
	if ( ! $row ) {
		return $link;
	}
	if ( ! in_array( $post->post_status, array( 'publish', 'private' ), true ) ) {
		return $link; // Keep preview / draft links stock.
	}
	return home_url( '/' . weblock_core_control_build_post_path( $post, $row['structure'], $row['taxonomy'] ?? '' ) );
}
add_filter( 'post_type_link', 'weblock_core_control_post_type_link', 10, 2 );

/**
 * Generate term URLs from the configured base.
 *
 * @param string  $link Term link.
 * @param WP_Term $term Term object.
 * @return string
 */
function weblock_core_control_term_link( $link, $term ) {
	$path = weblock_core_control_build_term_path( $term );
	if ( null === $path ) {
		return $link;
	}
	return home_url( '/' . $path );
}
add_filter( 'term_link', 'weblock_core_control_term_link', 10, 2 );

/**
 * Canonical tag always points at the main-category URL.
 *
 * @param string  $url  Canonical URL.
 * @param WP_Post $post Post object.
 * @return string
 */
function weblock_core_control_canonical_url( $url, $post ) {
	if ( $post && weblock_core_control_structure( $post->post_type ) ) {
		return get_permalink( $post );
	}
	return $url;
}
add_filter( 'get_canonical_url', 'weblock_core_control_canonical_url', 10, 2 );

/**
 * Match a request path against a structure, returning captured tags.
 *
 * @param string $path      Path without leading/trailing slash.
 * @param string $structure Normalised structure.
 * @return array|null Tag => value, or null when no match.
 */
function weblock_core_control_match_structure( $path, $structure ) {
	$path_segments      = explode( '/', trim( $path, '/' ) );
	$structure_segments = explode( '/', $structure );
	if ( count( $path_segments ) !== count( $structure_segments ) ) {
		return null;
	}
	$captured = array();
	foreach ( $structure_segments as $i => $segment ) {
		if ( preg_match( '/^%[a-z_]+%$/', $segment ) ) {
			$captured[ $segment ] = urldecode( $path_segments[ $i ] );
		} elseif ( $segment !== $path_segments[ $i ] ) {
			return null;
		}
	}
	return $captured;
}

/**
 * 301 redirects: non-canonical category/date URLs, previous permalink
 * configs, and recorded old paths (slug / category changes).
 */
function weblock_core_control_redirects() {
	if ( is_admin() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
		return;
	}
	if ( isset( $_GET['preview'] ) || isset( $_GET['preview_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( is_feed() || get_query_var( 'amp' ) ) {
		return;
	}
	$s           = weblock_core_control_settings();
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only parsed below.
	$req_path    = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );
	$home_path   = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $home_path && 0 === strpos( $req_path, $home_path . '/' ) ) {
		$req_path = substr( $req_path, strlen( $home_path ) + 1 );
	} elseif ( $req_path === $home_path ) {
		$req_path = '';
	}
	$query_string = (string) wp_parse_url( $request_uri, PHP_URL_QUERY );
	if ( '' !== $query_string ) {
		// Drop plain-permalink / internal params so redirects land clean.
		parse_str( $query_string, $query_args );
		foreach ( array( 'p', 'post_type', 'name', 'pagename', 'wbcc_taxonomy', 'wbcc_term_path', 'wbcc_post_type', 'wbcc_cat' ) as $drop ) {
			unset( $query_args[ $drop ] );
		}
		$query_string = http_build_query( $query_args );
	}

	$redirect = function ( $url ) use ( $query_string ) {
		if ( '' !== $query_string ) {
			$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . $query_string;
		}
		wp_safe_redirect( $url, 301 );
		exit;
	};

	// Singular post reached via a non-canonical path (other category, wrong date, old structure…).
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post && weblock_core_control_structure( $post->post_type, $s ) ) {
			$canonical_path = trim( (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ), '/' );
			if ( '' !== $home_path && 0 === strpos( $canonical_path, $home_path . '/' ) ) {
				$canonical_path = substr( $canonical_path, strlen( $home_path ) + 1 );
			}
			$page = (int) get_query_var( 'page' );
			$expected = $canonical_path . ( $page > 1 ? '/' . $page : '' );
			if ( urldecode( $req_path ) !== urldecode( $expected ) ) {
				$target = get_permalink( $post ) . ( $page > 1 ? $page . '/' : '' );
				$redirect( $target );
			}
			return;
		}
	}

	// Term archive reached via a non-canonical path.
	if ( ( is_category() || is_tag() || is_tax() ) && ! is_404() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && null !== weblock_core_control_taxonomy_base( $term->taxonomy, $s ) ) {
			$disabled = ( 'category' === $term->taxonomy && ! empty( $s['disable_category_archive'] ) )
				|| ( 'post_tag' === $term->taxonomy && ! empty( $s['disable_tag_archive'] ) );
			if ( ! $disabled ) {
				$canonical_path = trim( (string) wp_parse_url( get_term_link( $term ), PHP_URL_PATH ), '/' );
				if ( '' !== $home_path && 0 === strpos( $canonical_path, $home_path . '/' ) ) {
					$canonical_path = substr( $canonical_path, strlen( $home_path ) + 1 );
				}
				$paged    = (int) get_query_var( 'paged' );
				$expected = $canonical_path . ( $paged > 1 ? '/page/' . $paged : '' );
				if ( urldecode( $req_path ) !== urldecode( $expected ) ) {
					$target = get_term_link( $term ) . ( $paged > 1 ? 'page/' . $paged . '/' : '' );
					$redirect( $target );
				}
				return;
			}
		}
	}

	if ( ! is_404() || '' === $req_path ) {
		return;
	}

	// Recorded old paths (slug / main-category changes).
	$old_paths = get_option( 'weblock_core_control_old_paths', array() );
	if ( is_array( $old_paths ) && isset( $old_paths[ $req_path ] ) ) {
		$entry = $old_paths[ $req_path ];
		if ( 'post' === ( $entry['type'] ?? '' ) ) {
			$post = get_post( (int) $entry['id'] );
			if ( $post && 'publish' === $post->post_status ) {
				$redirect( get_permalink( $post ) );
			}
		} elseif ( 'term' === ( $entry['type'] ?? '' ) ) {
			$term = get_term( (int) $entry['id'] );
			if ( $term && ! is_wp_error( $term ) ) {
				$redirect( get_term_link( $term ) );
			}
		}
	}

	// Previous permalink configurations.
	$history = get_option( 'weblock_core_control_permalink_history', array() );
	if ( ! is_array( $history ) ) {
		$history = array();
	}
	// Also treat the stock defaults as "previous" when a custom config is active,
	// so /category/x/ and /news-cat/x/ style URLs redirect after switching.
	$history[] = array(
		'permalink'            => array(),
		'taxonomy_base'        => array(),
		'remove_category_base' => 0,
	);

	foreach ( $history as $old_config ) {
		$old_settings = array_merge( weblock_core_control_default_settings(), is_array( $old_config ) ? $old_config : array() );

		foreach ( $old_settings['permalink'] as $post_type => $row ) {
			if ( empty( $row['structure'] ) ) {
				continue;
			}
			$captured = weblock_core_control_match_structure( $req_path, $row['structure'] );
			if ( ! $captured ) {
				continue;
			}
			$post = null;
			if ( ! empty( $captured['%post_id%'] ) ) {
				$post = get_post( (int) $captured['%post_id%'] );
			} elseif ( ! empty( $captured['%postname%'] ) ) {
				$found = get_posts(
					array(
						'post_type'      => $post_type,
						'name'           => $captured['%postname%'],
						'post_status'    => 'publish',
						'posts_per_page' => 1,
					)
				);
				$post = $found ? $found[0] : null;
			}
			if ( $post && 'publish' === $post->post_status ) {
				$redirect( get_permalink( $post ) );
			}
		}

		foreach ( array_keys( weblock_core_control_taxonomies() ) as $taxonomy ) {
			$current_base = weblock_core_control_taxonomy_base( $taxonomy, $s );
			if ( null === $current_base ) {
				continue; // Only redirect when this taxonomy is customised now.
			}
			$old_base = weblock_core_control_taxonomy_base( $taxonomy, $old_settings );
			if ( null === $old_base ) {
				$tax_obj  = get_taxonomy( $taxonomy );
				$old_base = is_array( $tax_obj->rewrite ) && ! empty( $tax_obj->rewrite['slug'] ) ? $tax_obj->rewrite['slug'] : $taxonomy;
			}
			if ( $old_base === $current_base || '' === $old_base ) {
				continue;
			}
			if ( 0 === strpos( $req_path, $old_base . '/' ) ) {
				$rest     = substr( $req_path, strlen( $old_base ) + 1 );
				$segments = explode( '/', $rest );
				$slug     = end( $segments );
				$term     = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term ) {
					$target = get_term_link( $term );
					// Preserve pagination.
					if ( preg_match( '#/page/([0-9]+)$#', $rest, $m ) ) {
						$target .= 'page/' . $m[1] . '/';
					}
					$redirect( $target );
				}
			}
		}
	}
}
add_action( 'template_redirect', 'weblock_core_control_redirects', 10 );

/**
 * Remember the old URL path when a post slug / terms change.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object after update.
 * @param WP_Post $before  Post object before update.
 */
function weblock_core_control_record_old_post_path( $post_id, $post, $before ) {
	if ( ! weblock_core_control_structure( $post->post_type ) ) {
		return;
	}
	if ( 'publish' !== $before->post_status ) {
		return;
	}
	$row       = weblock_core_control_structure( $post->post_type );
	$old_path  = trim( weblock_core_control_build_post_path( $before, $row['structure'], $row['taxonomy'] ?? '' ), '/' );
	$new_path  = trim( (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ), '/' );
	$home_path = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $home_path && 0 === strpos( $new_path, $home_path . '/' ) ) {
		$new_path = substr( $new_path, strlen( $home_path ) + 1 );
	}
	if ( $old_path && $old_path !== $new_path ) {
		weblock_core_control_store_old_path( $old_path, 'post', $post_id );
	}
}
add_action( 'post_updated', 'weblock_core_control_record_old_post_path', 10, 3 );

/**
 * Remember the old URL path when a term slug changes.
 *
 * @param int    $term_id  Term ID.
 * @param int    $tt_id    Term taxonomy ID.
 * @param string $taxonomy Taxonomy name.
 */
function weblock_core_control_record_old_term_path( $term_id, $tt_id, $taxonomy ) {
	static $before = array();
	if ( 'edit_terms' === current_action() ) {
		$term = get_term( $term_id, $taxonomy );
		if ( $term && ! is_wp_error( $term ) ) {
			$path = weblock_core_control_build_term_path( $term );
			if ( null !== $path ) {
				$before[ $term_id ] = trim( $path, '/' );
			}
		}
		return;
	}
	if ( isset( $before[ $term_id ] ) ) {
		$term = get_term( $term_id, $taxonomy );
		if ( $term && ! is_wp_error( $term ) ) {
			$new_path = trim( (string) wp_parse_url( get_term_link( $term ), PHP_URL_PATH ), '/' );
			$home_path = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
			if ( '' !== $home_path && 0 === strpos( $new_path, $home_path . '/' ) ) {
				$new_path = substr( $new_path, strlen( $home_path ) + 1 );
			}
			if ( $before[ $term_id ] !== $new_path ) {
				weblock_core_control_store_old_path( $before[ $term_id ], 'term', $term_id );
			}
		}
		unset( $before[ $term_id ] );
	}
}
add_action( 'edit_terms', 'weblock_core_control_record_old_term_path', 10, 3 );
add_action( 'edited_term', 'weblock_core_control_record_old_term_path', 10, 3 );

/**
 * Store an old-path => object mapping for 301 redirects (capped).
 *
 * @param string $path Old path without leading/trailing slash.
 * @param string $type 'post' or 'term'.
 * @param int    $id   Object ID.
 */
function weblock_core_control_store_old_path( $path, $type, $id ) {
	$old_paths = get_option( 'weblock_core_control_old_paths', array() );
	if ( ! is_array( $old_paths ) ) {
		$old_paths = array();
	}
	$old_paths[ $path ] = array(
		'type' => $type,
		'id'   => $id,
	);
	if ( count( $old_paths ) > 500 ) {
		$old_paths = array_slice( $old_paths, -500, null, true );
	}
	update_option( 'weblock_core_control_old_paths', $old_paths );
}

/**
 * Main-category meta box for post types whose structure uses %category%.
 */
function weblock_core_control_main_term_meta_box() {
	$s = weblock_core_control_settings();
	foreach ( $s['permalink'] as $post_type => $row ) {
		if ( empty( $row['structure'] ) || false === strpos( $row['structure'], '%category%' ) || empty( $row['taxonomy'] ) ) {
			continue;
		}
		add_meta_box(
			'wbcc-main-term',
			__( 'メインカテゴリー（URL用）', 'weblock-core-control' ),
			'weblock_core_control_main_term_meta_box_html',
			$post_type,
			'side',
			'default',
			array( 'taxonomy' => $row['taxonomy'] )
		);
	}
}
add_action( 'add_meta_boxes', 'weblock_core_control_main_term_meta_box' );

/**
 * Meta box HTML.
 *
 * @param WP_Post $post Post object.
 * @param array   $box  Meta box args.
 */
function weblock_core_control_main_term_meta_box_html( $post, $box ) {
	$taxonomy = $box['args']['taxonomy'];
	$terms    = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);
	$current  = (int) get_post_meta( $post->ID, '_wbcc_main_term_id', true );
	wp_nonce_field( 'wbcc_main_term', 'wbcc_main_term_nonce' );
	?>
	<p>
		<select name="wbcc_main_term_id" style="width:100%;font-size:16px;">
			<option value="0"><?php esc_html_e( '自動（最初に付けたカテゴリー）', 'weblock-core-control' ); ?></option>
			<?php if ( $terms && ! is_wp_error( $terms ) ) : ?>
				<?php foreach ( $terms as $term ) : ?>
					<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $current, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
				<?php endforeach; ?>
			<?php endif; ?>
		</select>
	</p>
	<p class="description"><?php esc_html_e( 'URLの %category% に使うカテゴリーです。記事に付けたカテゴリーの中から選んでください。他のカテゴリー経由のURLはこのURLへ301リダイレクトされます。', 'weblock-core-control' ); ?></p>
	<?php
}

/**
 * Save the main term choice.
 *
 * @param int $post_id Post ID.
 */
function weblock_core_control_save_main_term( $post_id ) {
	if ( ! isset( $_POST['wbcc_main_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbcc_main_term_nonce'] ) ), 'wbcc_main_term' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$term_id = isset( $_POST['wbcc_main_term_id'] ) ? absint( $_POST['wbcc_main_term_id'] ) : 0;
	if ( $term_id ) {
		update_post_meta( $post_id, '_wbcc_main_term_id', $term_id );
	} else {
		delete_post_meta( $post_id, '_wbcc_main_term_id' );
	}
}
add_action( 'save_post', 'weblock_core_control_save_main_term' );
