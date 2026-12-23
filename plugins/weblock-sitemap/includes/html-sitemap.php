<?php
/**
 * HTML sitemap: [weblock_sitemap] shortcode + dynamic block.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_sitemap_enqueue_html_assets() {
	wp_enqueue_style( 'weblock-sitemap' );
	// Validate on read as well: the option may have been written outside
	// the settings sanitizer, and the value lands inside a <style> block.
	$accent = sanitize_hex_color( (string) weblock_sitemap_setting( 'accent' ) );
	if ( ! $accent ) {
		$accent = '#c80100';
	}
	wp_add_inline_style( 'weblock-sitemap', '.wbsm{--wbsm-accent:' . $accent . ';}' );
}

/**
 * Render the HTML sitemap.
 *
 * @param array $atts groupby: type|category, types: comma list (optional).
 */
function weblock_sitemap_render_html( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'groupby' => weblock_sitemap_setting( 'html_groupby' ),
			'types'   => '',
		),
		(array) $atts,
		'weblock_sitemap'
	);
	$groupby = in_array( $atts['groupby'], array( 'type', 'category' ), true ) ? $atts['groupby'] : 'type';

	$types = (array) weblock_sitemap_setting( 'post_types' );
	if ( '' !== trim( (string) $atts['types'] ) ) {
		$wanted = array_map( 'sanitize_key', explode( ',', (string) $atts['types'] ) );
		$types  = array_values( array_intersect( $types, $wanted ) );
	}

	weblock_sitemap_enqueue_html_assets();
	$show_date = (bool) weblock_sitemap_setting( 'html_show_date' );
	$limit     = (int) weblock_sitemap_setting( 'html_limit' );

	ob_start();
	echo '<div class="wbsm">';

	if ( 'category' === $groupby ) {
		$categories = get_categories( array( 'hide_empty' => true ) );
		foreach ( $categories as $cat ) {
			$posts = weblock_sitemap_html_posts( array( 'post' ), $limit, $cat->term_id );
			if ( ! $posts ) {
				continue;
			}
			echo '<section class="wbsm__group"><h2 class="wbsm__title">'
				. '<a href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a></h2>';
			weblock_sitemap_html_list( $posts, $show_date );
			echo '</section>';
		}
		// Non-post types still listed by type below categories.
		$others = array_diff( $types, array( 'post' ) );
		foreach ( $others as $type ) {
			weblock_sitemap_html_type_group( $type, $limit, $show_date );
		}
	} else {
		foreach ( $types as $type ) {
			weblock_sitemap_html_type_group( $type, $limit, $show_date );
		}
	}

	echo '</div>';
	return (string) ob_get_clean();
}

function weblock_sitemap_html_posts( $types, $limit, $category_id = 0 ) {
	$args = array(
		'post_type'      => $types,
		'post_status'    => 'publish',
		'posts_per_page' => $limit > 0 ? $limit : -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'relation' => 'OR',
			array( 'key' => '_wbcs_noindex', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_wbcs_noindex', 'value' => '1', 'compare' => '!=' ),
		),
	);
	if ( $category_id ) {
		$args['cat'] = (int) $category_id;
	}
	$exclude = weblock_sitemap_excluded_ids();
	if ( $exclude ) {
		$args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
	}
	return get_posts( $args );
}

function weblock_sitemap_html_type_group( $type, $limit, $show_date ) {
	$obj = get_post_type_object( $type );
	if ( ! $obj ) {
		return;
	}
	$posts = weblock_sitemap_html_posts( array( $type ), $limit );
	if ( ! $posts ) {
		return;
	}
	$archive = get_post_type_archive_link( $type );
	echo '<section class="wbsm__group"><h2 class="wbsm__title">';
	if ( $archive ) {
		echo '<a href="' . esc_url( $archive ) . '">' . esc_html( $obj->labels->name ) . '</a>';
	} else {
		echo esc_html( $obj->labels->name );
	}
	echo '</h2>';
	weblock_sitemap_html_list( $posts, $show_date );
	echo '</section>';
}

function weblock_sitemap_html_list( $posts, $show_date ) {
	echo '<ul class="wbsm__list">';
	foreach ( $posts as $post ) {
		echo '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>';
		if ( $show_date ) {
			echo ' <time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">'
				. esc_html( get_the_date( '', $post ) ) . '</time>';
		}
		echo '</li>';
	}
	echo '</ul>';
}

add_shortcode( 'weblock_sitemap', 'weblock_sitemap_render_html' );

/**
 * Dynamic block render callback.
 */
function weblock_sitemap_render_block( $attributes ) {
	$atts = array();
	// An empty groupby means "follow the global setting": omit the key so
	// the shortcode_atts default (the saved setting) applies. Passing ''
	// through would silently force the 'type' fallback instead.
	if ( ! empty( $attributes['groupby'] ) ) {
		$atts['groupby'] = $attributes['groupby'];
	}
	return weblock_sitemap_render_html( $atts );
}
