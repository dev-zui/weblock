<?php
/**
 * REST API: GET /wp-json/weblock-updates/v1/{slug}
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_us_register_routes() {
	register_rest_route(
		'weblock-updates/v1',
		'/(?P<slug>[a-z0-9-]+)',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'weblock_us_rest_get',
			'permission_callback' => '__return_true',
			'args'                => array(
				'slug' => array(
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'weblock_us_register_routes' );

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function weblock_us_rest_get( $request ) {
	$slug     = sanitize_key( $request->get_param( 'slug' ) );
	$products = weblock_us_products();
	$entry    = weblock_us_get( $slug );

	if ( ! isset( $products[ $slug ] ) || ! $entry || empty( $entry['version'] ) || empty( $entry['download_url'] ) ) {
		return new WP_Error(
			'weblock_us_not_found',
			'プロダクトが登録されていません。',
			array( 'status' => 404 )
		);
	}

	return rest_ensure_response(
		array(
			'slug'         => $slug,
			'name'         => $products[ $slug ],
			'version'      => $entry['version'],
			'download_url' => set_url_scheme( $entry['download_url'], 'https' ),
			'requires'     => $entry['requires'] ?? '',
			'tested'       => $entry['tested'] ?? '',
			'requires_php' => $entry['requires_php'] ?? '',
			'changelog'    => $entry['changelog'] ?? '',
			'homepage'     => 'kisaragi-theme' === $slug
				? home_url( '/products/#themes' )
				: home_url( '/products/' . $slug . '/' ),
		)
	);
}
