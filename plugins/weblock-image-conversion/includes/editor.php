<?php
/**
 * Block editor integration: convert buttons on the core/image block
 * and the REST endpoint that performs the conversion.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_image_conversion_register_rest() {
	register_rest_route(
		'weblock-image-conversion/v1',
		'/convert',
		array(
			'methods'             => 'POST',
			'callback'            => 'weblock_image_conversion_rest_convert',
			'permission_callback' => function () {
				return current_user_can( 'upload_files' );
			},
			'args'                => array(
				'id'     => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'format' => array(
					'required'          => true,
					'type'              => 'string',
					'enum'              => array( 'webp', 'avif' ),
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'weblock_image_conversion_register_rest' );

/**
 * REST callback: convert one attachment and return its new URL.
 * wp-api-fetch sends the REST nonce (X-WP-Nonce) automatically.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function weblock_image_conversion_rest_convert( $request ) {
	$id     = absint( $request->get_param( 'id' ) );
	$format = sanitize_key( $request->get_param( 'format' ) );
	if ( ! $id || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) {
		return new WP_Error( 'wbic_bad_id', __( '画像が見つかりません。', 'weblock-image-conversion' ), array( 'status' => 404 ) );
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return new WP_Error( 'wbic_forbidden', __( 'この画像を変換する権限がありません。', 'weblock-image-conversion' ), array( 'status' => 403 ) );
	}
	$result = weblock_image_conversion_convert_attachment( $id, $format );
	if ( is_wp_error( $result ) ) {
		return new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => 400 ) );
	}
	return rest_ensure_response( $result );
}

function weblock_image_conversion_editor_assets() {
	wp_enqueue_script(
		'weblock-image-conversion-editor',
		WEBLOCK_IMAGE_CONVERSION_URL . 'assets/js/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n', 'wp-hooks', 'wp-compose' ),
		WEBLOCK_IMAGE_CONVERSION_VERSION,
		true
	);
	wp_localize_script(
		'weblock-image-conversion-editor',
		'wbicEditor',
		array(
			'support' => weblock_image_conversion_support(),
			'i18n'    => array(
				'panel'       => __( '画像変換（WeBlock）', 'weblock-image-conversion' ),
				'toWebp'      => __( 'WebPに変換', 'weblock-image-conversion' ),
				'toAvif'      => __( 'AVIFに変換', 'weblock-image-conversion' ),
				'webpNo'      => __( 'このサーバーはWebP非対応', 'weblock-image-conversion' ),
				'avifNo'      => __( 'このサーバーはAVIF非対応', 'weblock-image-conversion' ),
				'converting'  => __( '変換中…', 'weblock-image-conversion' ),
				'help'        => __( '変換すると、この画像自体が変換後のファイルに差し替わります。', 'weblock-image-conversion' ),
				'noId'        => __( 'メディアライブラリの画像でのみ変換できます。', 'weblock-image-conversion' ),
				/* translators: %s: format name (WebP / AVIF). */
				'done'        => __( '%sに変換しました。', 'weblock-image-conversion' ),
				'failed'      => __( '変換に失敗しました。', 'weblock-image-conversion' ),
			),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'weblock_image_conversion_editor_assets' );
