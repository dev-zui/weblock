<?php
/**
 * Settings: defaults, accessor and sanitization.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_toc_default_settings() {
	return array(
		'auto_insert'      => 1,
		'post_types'       => array( 'post', 'page' ),
		'heading_levels'   => array( 2, 3, 4 ),
		'min_headings'     => 3,
		'exclude_texts'    => '',
		'title'            => __( '目次', 'weblock-toc' ),
		'numbering'        => 'hierarchical', // hierarchical | simple | none
		'toggle'           => 1,
		'initial_state'    => 'open', // open | closed
		'show_border'      => 1,
		'bg_color'         => '#fafafa',
		'accent'           => '#c80100',
		'radius'           => 12,
		'font_size'        => 15,
		'indent'           => 18,
		'scroll_highlight' => 1,
		'smooth_scroll'    => 1,
		'header_offset'    => 80,
	);
}

function weblock_toc_settings() {
	$saved = (array) get_option( 'wbtoc_settings', array() );
	return array_merge( weblock_toc_default_settings(), $saved );
}

function weblock_toc_setting( $key ) {
	$settings = weblock_toc_settings();
	return $settings[ $key ] ?? null;
}

/**
 * Public post types that can carry a table of contents.
 *
 * @return WP_Post_Type[]
 */
function weblock_toc_available_post_types() {
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );
	return $types;
}

function weblock_toc_sanitize_settings( $input ) {
	$input    = (array) $input;
	$defaults = weblock_toc_default_settings();
	$out      = array();

	foreach ( array( 'auto_insert', 'toggle', 'show_border', 'scroll_highlight', 'smooth_scroll' ) as $key ) {
		$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}

	$available        = array_keys( weblock_toc_available_post_types() );
	$out['post_types'] = array_values(
		array_intersect(
			array_map( 'sanitize_key', (array) ( $input['post_types'] ?? array() ) ),
			$available
		)
	);

	$levels = array_map( 'intval', (array) ( $input['heading_levels'] ?? array() ) );
	$levels = array_values( array_intersect( $levels, array( 2, 3, 4, 5, 6 ) ) );
	sort( $levels );
	$out['heading_levels'] = $levels ? $levels : $defaults['heading_levels'];

	$out['min_headings'] = max( 1, min( 20, (int) ( $input['min_headings'] ?? $defaults['min_headings'] ) ) );

	$exclude = isset( $input['exclude_texts'] ) ? sanitize_textarea_field( wp_unslash( $input['exclude_texts'] ) ) : '';
	$out['exclude_texts'] = $exclude;

	$title        = isset( $input['title'] ) ? sanitize_text_field( wp_unslash( $input['title'] ) ) : '';
	$out['title'] = '' !== $title ? $title : $defaults['title'];

	$numbering        = sanitize_key( $input['numbering'] ?? 'hierarchical' );
	$out['numbering'] = in_array( $numbering, array( 'hierarchical', 'simple', 'none' ), true ) ? $numbering : 'hierarchical';

	$initial              = sanitize_key( $input['initial_state'] ?? 'open' );
	$out['initial_state'] = in_array( $initial, array( 'open', 'closed' ), true ) ? $initial : 'open';

	foreach ( array( 'bg_color', 'accent' ) as $key ) {
		$color       = isset( $input[ $key ] ) ? sanitize_hex_color( wp_unslash( $input[ $key ] ) ) : null;
		$out[ $key ] = $color ? $color : $defaults[ $key ];
	}

	$out['radius']        = max( 0, min( 40, (int) ( $input['radius'] ?? $defaults['radius'] ) ) );
	$out['font_size']     = max( 11, min( 24, (int) ( $input['font_size'] ?? $defaults['font_size'] ) ) );
	$out['indent']        = max( 0, min( 48, (int) ( $input['indent'] ?? $defaults['indent'] ) ) );
	$out['header_offset'] = max( 0, min( 400, (int) ( $input['header_offset'] ?? $defaults['header_offset'] ) ) );

	return $out;
}
