<?php
/**
 * Settings: defaults, accessor and sanitization.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_sitemap_default_settings() {
	return array(
		// XML.
		'xml_enabled'      => 1,
		'post_types'       => array( 'post', 'page' ),
		'exclude_ids'      => '',
		'per_file'         => 1000,
		'include_home'     => 1,
		'include_archives' => 1,
		'changefreq'       => array(), // type => value; defaults applied on read.
		'priority'         => array(), // type => value; defaults applied on read.
		// HTML.
		'html_groupby'     => 'type', // type | category
		'html_show_date'   => 0,
		'html_limit'       => 0, // 0 = unlimited.
		'accent'           => '#c80100',
		// Advanced.
		'robots_sitemap'   => 1,
		'disable_core'     => 1,
	);
}

function weblock_sitemap_settings() {
	$saved = (array) get_option( 'wbsm_settings', array() );
	return array_merge( weblock_sitemap_default_settings(), $saved );
}

function weblock_sitemap_setting( $key ) {
	$settings = weblock_sitemap_settings();
	return $settings[ $key ] ?? null;
}

/**
 * Public post types available for the sitemap.
 *
 * @return WP_Post_Type[]
 */
function weblock_sitemap_available_post_types() {
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );
	return $types;
}

function weblock_sitemap_changefreq_options() {
	return array( 'always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never' );
}

function weblock_sitemap_type_changefreq( $type ) {
	$map = (array) weblock_sitemap_setting( 'changefreq' );
	if ( isset( $map[ $type ] ) && in_array( $map[ $type ], weblock_sitemap_changefreq_options(), true ) ) {
		return $map[ $type ];
	}
	return 'page' === $type ? 'monthly' : 'weekly';
}

function weblock_sitemap_type_priority( $type ) {
	$map = (array) weblock_sitemap_setting( 'priority' );
	if ( isset( $map[ $type ] ) && is_numeric( $map[ $type ] ) ) {
		return max( 0, min( 1, (float) $map[ $type ] ) );
	}
	return 'page' === $type ? 0.8 : 0.6;
}

/**
 * Excluded post IDs as an int array.
 */
function weblock_sitemap_excluded_ids() {
	$raw = (string) weblock_sitemap_setting( 'exclude_ids' );
	return array_values( array_filter( array_map( 'intval', explode( ',', $raw ) ) ) );
}

function weblock_sitemap_sanitize_settings( $input ) {
	$input    = (array) $input;
	$defaults = weblock_sitemap_default_settings();
	$out      = array();

	foreach ( array( 'xml_enabled', 'include_home', 'include_archives', 'html_show_date', 'robots_sitemap', 'disable_core' ) as $key ) {
		$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}

	$available         = array_keys( weblock_sitemap_available_post_types() );
	$out['post_types'] = array_values(
		array_unique(
			array_intersect(
				array_map( 'sanitize_key', (array) ( $input['post_types'] ?? array() ) ),
				$available
			)
		)
	);

	$ids               = array_filter( array_map( 'intval', explode( ',', (string) ( $input['exclude_ids'] ?? '' ) ) ) );
	$out['exclude_ids'] = implode( ',', $ids );

	$out['per_file'] = max( 10, min( 50000, absint( $input['per_file'] ?? $defaults['per_file'] ) ) );

	$out['changefreq'] = array();
	foreach ( (array) ( $input['changefreq'] ?? array() ) as $type => $value ) {
		$type = sanitize_key( $type );
		if ( in_array( $type, $available, true ) && in_array( $value, weblock_sitemap_changefreq_options(), true ) ) {
			$out['changefreq'][ $type ] = $value;
		}
	}

	$out['priority'] = array();
	foreach ( (array) ( $input['priority'] ?? array() ) as $type => $value ) {
		$type = sanitize_key( $type );
		if ( in_array( $type, $available, true ) && is_numeric( $value ) ) {
			$out['priority'][ $type ] = max( 0, min( 1, (float) $value ) );
		}
	}

	$out['html_groupby'] = in_array( $input['html_groupby'] ?? '', array( 'type', 'category' ), true )
		? $input['html_groupby'] : 'type';
	$out['html_limit']   = max( 0, min( 10000, absint( $input['html_limit'] ?? 0 ) ) );

	$accent        = sanitize_hex_color( (string) ( $input['accent'] ?? '' ) );
	$out['accent'] = $accent ? $accent : $defaults['accent'];

	// Flush rewrite rules after saving so /sitemap.xml ownership updates.
	add_action( 'shutdown', 'flush_rewrite_rules' );

	return $out;
}
