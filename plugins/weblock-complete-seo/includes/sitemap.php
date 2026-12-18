<?php
/**
 * XML sitemap at /sitemap.xml and robots.txt integration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_seo_sitemap_rewrite() {
	add_rewrite_rule( '^sitemap\.xml$', 'index.php?wbcs_sitemap=1', 'top' );
}
add_action( 'init', 'weblock_seo_sitemap_rewrite' );

function weblock_seo_sitemap_query_var( $vars ) {
	$vars[] = 'wbcs_sitemap';
	return $vars;
}
add_filter( 'query_vars', 'weblock_seo_sitemap_query_var' );

/**
 * Disable core sitemaps when ours is enabled (avoid /wp-sitemap.xml duplication).
 */
function weblock_seo_disable_core_sitemap( $enabled ) {
	return weblock_seo_setting( 'sitemap_enabled' ) ? false : $enabled;
}
add_filter( 'wp_sitemaps_enabled', 'weblock_seo_disable_core_sitemap' );

function weblock_seo_sitemap_output() {
	if ( ! get_query_var( 'wbcs_sitemap' ) ) {
		return;
	}
	if ( ! weblock_seo_setting( 'sitemap_enabled' ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		return;
	}
	$types   = (array) weblock_seo_setting( 'sitemap_types' );
	$exclude = array_filter( array_map( 'intval', explode( ',', (string) weblock_seo_setting( 'sitemap_exclude' ) ) ) );

	header( 'Content-Type: application/xml; charset=UTF-8' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

	// Front page.
	echo '<url><loc>' . esc_url( home_url( '/' ) ) . '</loc><changefreq>daily</changefreq><priority>1.0</priority></url>' . "\n";

	foreach ( $types as $type ) {
		// Post type archive URL (e.g. /products/, /news/).
		$archive = get_post_type_archive_link( $type );
		if ( $archive && $archive !== home_url( '/' ) ) {
			echo '<url><loc>' . esc_url( $archive ) . '</loc>'
				. '<changefreq>weekly</changefreq><priority>0.9</priority></url>' . "\n";
		}
		$posts = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'publish',
				'posts_per_page' => 1000,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		foreach ( $posts as $post_id ) {
			if ( in_array( $post_id, $exclude, true ) ) {
				continue;
			}
			if ( '1' === get_post_meta( $post_id, '_wbcs_noindex', true ) ) {
				continue;
			}
			$url = get_permalink( $post_id );
			if ( ! $url || $url === home_url( '/' ) ) {
				continue;
			}
			$modified = get_post_modified_time( 'c', true, $post_id );
			echo '<url><loc>' . esc_url( $url ) . '</loc>'
				. '<lastmod>' . esc_html( $modified ) . '</lastmod>'
				. '<changefreq>weekly</changefreq>'
				. '<priority>' . ( 'page' === $type ? '0.8' : '0.6' ) . '</priority></url>' . "\n";
		}
	}
	echo '</urlset>';
	exit;
}
add_action( 'template_redirect', 'weblock_seo_sitemap_output', 1 );

/**
 * Add Sitemap line to virtual robots.txt.
 */
function weblock_seo_robots_txt( $output ) {
	if ( weblock_seo_setting( 'sitemap_enabled' ) && weblock_seo_setting( 'robots_sitemap' ) ) {
		$output .= "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
	}
	return $output;
}
add_filter( 'robots_txt', 'weblock_seo_robots_txt' );
