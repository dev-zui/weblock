<?php
/**
 * Redirect manager and 404 monitor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_seo_redirects() {
	$redirects = get_option( 'wbcs_redirects', array() );
	return is_array( $redirects ) ? $redirects : array();
}

/**
 * Normalise a path for comparison (leading slash, no trailing slash except root).
 */
function weblock_seo_normalise_path( $path ) {
	$path = '/' . ltrim( (string) $path, '/' );
	if ( '/' !== $path ) {
		$path = rtrim( $path, '/' );
	}
	return $path;
}

function weblock_seo_handle_redirect() {
	if ( is_admin() ) {
		return;
	}
	$request = isset( $_SERVER['REQUEST_URI'] )
		? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	$request = weblock_seo_normalise_path( urldecode( (string) $request ) );
	foreach ( weblock_seo_redirects() as $redirect ) {
		if ( weblock_seo_normalise_path( $redirect['from'] ) === $request ) {
			$code = 302 === (int) $redirect['code'] ? 302 : 301;
			wp_safe_redirect( $redirect['to'], $code );
			exit;
		}
	}
}
add_action( 'template_redirect', 'weblock_seo_handle_redirect', 1 );

/**
 * Record 404 hits (path, count, last seen). Capped at 500 entries.
 */
function weblock_seo_record_404() {
	if ( ! is_404() || ! weblock_seo_setting( 'monitor_404' ) ) {
		return;
	}
	$request = isset( $_SERVER['REQUEST_URI'] )
		? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	$path = weblock_seo_normalise_path( urldecode( (string) $request ) );
	if ( preg_match( '/\.(ico|png|jpe?g|gif|svg|css|js|map|txt|xml)$/i', $path ) ) {
		return;
	}
	$log = get_option( 'wbcs_404_log', array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	if ( isset( $log[ $path ] ) ) {
		$log[ $path ]['count']++;
		$log[ $path ]['last'] = current_time( 'mysql' );
	} else {
		$log[ $path ] = array(
			'count' => 1,
			'last'  => current_time( 'mysql' ),
		);
	}
	if ( count( $log ) > 500 ) {
		uasort(
			$log,
			function ( $a, $b ) {
				return $b['count'] - $a['count'];
			}
		);
		$log = array_slice( $log, 0, 500, true );
	}
	update_option( 'wbcs_404_log', $log, false );
}
add_action( 'template_redirect', 'weblock_seo_record_404', 99 );
