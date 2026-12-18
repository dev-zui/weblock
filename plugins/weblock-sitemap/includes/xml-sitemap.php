<?php
/**
 * XML sitemap: /sitemap.xml is a sitemap index owned by this plugin.
 * Child files: /sitemap-main.xml (home + archives),
 * /sitemap-{type}.xml and /sitemap-{type}-{n}.xml when split.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_sitemap_add_rewrite_rules() {
	// 'top' priority: this plugin owns /sitemap.xml while XML is enabled.
	add_rewrite_rule( '^sitemap\.xml$', 'index.php?wbsm_index=1', 'top' );
	add_rewrite_rule( '^sitemap-([a-z0-9_-]+)-([0-9]+)\.xml$', 'index.php?wbsm_type=$matches[1]&wbsm_page=$matches[2]', 'top' );
	add_rewrite_rule( '^sitemap-([a-z0-9_-]+)\.xml$', 'index.php?wbsm_type=$matches[1]', 'top' );
}
add_action( 'init', 'weblock_sitemap_add_rewrite_rules' );

function weblock_sitemap_query_vars( $vars ) {
	$vars[] = 'wbsm_index';
	$vars[] = 'wbsm_type';
	$vars[] = 'wbsm_page';
	return $vars;
}
add_filter( 'query_vars', 'weblock_sitemap_query_vars' );

/**
 * Disable the WP core sitemap (/wp-sitemap.xml) when configured.
 */
function weblock_sitemap_disable_core( $enabled ) {
	return weblock_sitemap_setting( 'disable_core' ) ? false : $enabled;
}
add_filter( 'wp_sitemaps_enabled', 'weblock_sitemap_disable_core' );

/**
 * Published, indexable post IDs for a type (excluded + noindex removed).
 *
 * @return int[]
 */
function weblock_sitemap_post_ids( $type ) {
	$args = array(
		'post_type'      => $type,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'modified',
		'order'          => 'DESC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
		// Respect noindex set by WeBlock SEO (_wbcs_noindex).
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'relation' => 'OR',
			array( 'key' => '_wbcs_noindex', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_wbcs_noindex', 'value' => '1', 'compare' => '!=' ),
		),
	);
	$exclude = weblock_sitemap_excluded_ids();
	if ( $exclude ) {
		$args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
	}
	return array_map( 'intval', get_posts( $args ) );
}

/**
 * Number of child files for a type.
 */
function weblock_sitemap_file_count( $type, $total = null ) {
	if ( null === $total ) {
		$total = count( weblock_sitemap_post_ids( $type ) );
	}
	$per = max( 1, (int) weblock_sitemap_setting( 'per_file' ) );
	return max( 1, (int) ceil( $total / $per ) );
}

function weblock_sitemap_child_url( $type, $page = 1 ) {
	$name = $page > 1 ? "sitemap-{$type}-{$page}.xml" : "sitemap-{$type}.xml";
	return home_url( '/' . $name );
}

function weblock_sitemap_xml_header() {
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
}

function weblock_sitemap_404() {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
}

function weblock_sitemap_output() {
	$is_index = (bool) get_query_var( 'wbsm_index' );
	$type     = sanitize_key( (string) get_query_var( 'wbsm_type' ) );
	if ( ! $is_index && '' === $type ) {
		return;
	}
	if ( ! weblock_sitemap_setting( 'xml_enabled' ) ) {
		weblock_sitemap_404();
		return;
	}

	$types = (array) weblock_sitemap_setting( 'post_types' );

	if ( $is_index ) {
		weblock_sitemap_xml_header();
		echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		if ( weblock_sitemap_setting( 'include_home' ) || weblock_sitemap_setting( 'include_archives' ) ) {
			echo '<sitemap><loc>' . esc_url( weblock_sitemap_child_url( 'main' ) ) . '</loc></sitemap>' . "\n";
		}
		foreach ( $types as $t ) {
			$ids   = weblock_sitemap_post_ids( $t );
			$files = weblock_sitemap_file_count( $t, count( $ids ) );
			for ( $i = 1; $i <= $files; $i++ ) {
				$lastmod = '';
				$per     = max( 1, (int) weblock_sitemap_setting( 'per_file' ) );
				$chunk   = array_slice( $ids, ( $i - 1 ) * $per, $per );
				if ( $chunk ) {
					$lastmod = '<lastmod>' . esc_html( get_post_modified_time( 'c', true, $chunk[0] ) ) . '</lastmod>';
				}
				echo '<sitemap><loc>' . esc_url( weblock_sitemap_child_url( $t, $i ) ) . '</loc>' . $lastmod . '</sitemap>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $lastmod escaped above.
			}
		}
		echo '</sitemapindex>';
		exit;
	}

	// Child file.
	weblock_sitemap_xml_header();
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

	if ( 'main' === $type ) {
		if ( weblock_sitemap_setting( 'include_home' ) ) {
			echo '<url><loc>' . esc_url( home_url( '/' ) ) . '</loc>'
				. '<changefreq>daily</changefreq><priority>1.0</priority></url>' . "\n";
		}
		if ( weblock_sitemap_setting( 'include_archives' ) ) {
			foreach ( $types as $t ) {
				$archive = get_post_type_archive_link( $t );
				if ( $archive && $archive !== home_url( '/' ) ) {
					echo '<url><loc>' . esc_url( $archive ) . '</loc>'
						. '<changefreq>weekly</changefreq><priority>0.9</priority></url>' . "\n";
				}
			}
		}
		echo '</urlset>';
		exit;
	}

	if ( ! in_array( $type, $types, true ) || ! post_type_exists( $type ) ) {
		// Unknown/disabled type: empty urlset rather than leaking content.
		echo '</urlset>';
		exit;
	}

	$page = max( 1, absint( get_query_var( 'wbsm_page' ) ) );
	$per  = max( 1, (int) weblock_sitemap_setting( 'per_file' ) );
	$ids  = array_slice( weblock_sitemap_post_ids( $type ), ( $page - 1 ) * $per, $per );

	foreach ( $ids as $post_id ) {
		$url = get_permalink( $post_id );
		if ( ! $url || $url === home_url( '/' ) ) {
			continue;
		}
		echo '<url><loc>' . esc_url( $url ) . '</loc>'
			. '<lastmod>' . esc_html( get_post_modified_time( 'c', true, $post_id ) ) . '</lastmod>'
			. '<changefreq>' . esc_html( weblock_sitemap_type_changefreq( $type ) ) . '</changefreq>'
			. '<priority>' . esc_html( number_format( weblock_sitemap_type_priority( $type ), 1 ) ) . '</priority></url>' . "\n";
	}
	echo '</urlset>';
	exit;
}
add_action( 'template_redirect', 'weblock_sitemap_output', 1 );

/**
 * Add the Sitemap line to the virtual robots.txt.
 */
function weblock_sitemap_robots_txt( $output ) {
	if ( weblock_sitemap_setting( 'xml_enabled' ) && weblock_sitemap_setting( 'robots_sitemap' ) ) {
		$output .= "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
	}
	return $output;
}
add_filter( 'robots_txt', 'weblock_sitemap_robots_txt' );
