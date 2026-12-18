<?php
/**
 * CSS animation gallery tool (/css-animations/).
 */

add_action( 'init', function () {
	add_rewrite_rule( '^tool/css-animations/?$', 'index.php?wb_cssanim=1', 'top' );
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'wb_cssanim';
	return $vars;
} );

add_filter( 'document_title_parts', function ( $parts ) {
	if ( get_query_var( 'wb_cssanim' ) ) {
		$parts['title'] = 'CSSアニメーション集';
	}
	return $parts;
} );

add_filter( 'template_include', function ( $template ) {
	if ( get_query_var( 'wb_cssanim' ) ) {
		$file = get_template_directory() . '/tool-templates/css-animations.php';
		if ( file_exists( $file ) ) {
			return $file;
		}
	}
	return $template;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( get_query_var( 'wb_cssanim' ) ) {
		wp_enqueue_script(
			'wb-css-animations',
			get_template_directory_uri() . '/assets/js/css-animations.js',
			array(),
			WEBLOCK_VERSION,
			true
		);
		wp_localize_script( 'wb-css-animations', 'WB_CSSANIM', array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wb_cssanim_copy' ),
		) );
	}
} );

/* Copy acknowledgement (guest use). */
add_action( 'wp_ajax_wb_cssanim_copy', 'wb_ajax_cssanim_copy' );
add_action( 'wp_ajax_nopriv_wb_cssanim_copy', 'wb_ajax_cssanim_copy' );
function wb_ajax_cssanim_copy() {
	check_ajax_referer( 'wb_cssanim_copy', 'nonce' );
	wp_send_json_success();
}
