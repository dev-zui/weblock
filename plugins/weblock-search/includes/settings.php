<?php
/**
 * Plugin settings + realtime count AJAX.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function weblock_search_realtime_enabled() {
	return (bool) get_option( 'weblock_search_realtime_count', 1 );
}

add_action( 'admin_menu', function () {
	add_options_page( 'WeBlock Search', 'WeBlock Search', 'manage_options', 'weblock-search', 'weblock_search_settings_page' );
} );
add_action( 'admin_init', function () {
	register_setting( 'weblock_search', 'weblock_search_realtime_count', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean', 'default' => true ) );
} );
function weblock_search_settings_page() {
	?>
	<div class="wrap">
		<h1>WeBlock Search</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'weblock_search' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">リアルタイム件数表示</th>
					<td>
						<label><input type="checkbox" name="weblock_search_realtime_count" value="1" <?php checked( weblock_search_realtime_enabled() ); ?>> 条件を変更するたびに、検索ボタンへ該当件数を表示する（例: 検索する（10））</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function weblock_search_count_query( $atts, $params ) {
	$args = array( 'post_type' => $atts['post_type'], 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' );
	if ( $params['q'] ) { $args['s'] = $params['q']; }
	if ( $atts['taxonomy'] && $params['tax'] ) {
		$args['tax_query'] = array( array( 'taxonomy' => $atts['taxonomy'], 'field' => 'slug', 'terms' => $params['tax'] ) ); // phpcs:ignore
	}
	if ( $atts['meta_key'] && $params['meta'] ) {
		$args['meta_query'] = array( array( 'key' => $atts['meta_key'], 'value' => $params['meta'], 'compare' => 'IN' ) ); // phpcs:ignore
	}
	if ( $params['from'] || $params['to'] ) {
		$range = array( 'inclusive' => true );
		if ( $params['from'] ) { $range['after'] = $params['from']; }
		if ( $params['to'] ) { $range['before'] = $params['to'] . ' 23:59:59'; }
		$args['date_query'] = array( $range );
	}
	$query = new WP_Query( $args );
	return (int) $query->found_posts;
}

function weblock_search_ajax_count() {
	if ( ! weblock_search_realtime_enabled() ) { wp_send_json_error( array(), 403 ); }
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- public count only.
	$atts = weblock_search_atts( array(
		'post_type' => isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : 'post',
		'taxonomy'  => isset( $_POST['taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy'] ) ) : '',
		'meta_key'  => isset( $_POST['meta_key'] ) ? sanitize_text_field( wp_unslash( $_POST['meta_key'] ) ) : '',
	) );
	$date = static function ( $v ) { return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : ''; };
	$params = array(
		'q'    => isset( $_POST['wb_q'] ) ? sanitize_text_field( wp_unslash( $_POST['wb_q'] ) ) : '',
		'tax'  => isset( $_POST['wb_tax'] ) ? array_values( array_filter( array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['wb_tax'] ) ) ) ) : array(),
		'meta' => isset( $_POST['wb_meta'] ) ? array_values( array_filter( array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['wb_meta'] ) ) ) ) : array(),
		'from' => $date( isset( $_POST['wb_from'] ) ? sanitize_text_field( wp_unslash( $_POST['wb_from'] ) ) : '' ),
		'to'   => $date( isset( $_POST['wb_to'] ) ? sanitize_text_field( wp_unslash( $_POST['wb_to'] ) ) : '' ),
	);
	// phpcs:enable
	wp_send_json_success( array( 'count' => weblock_search_count_query( $atts, $params ) ) );
}
add_action( 'wp_ajax_weblock_search_count', 'weblock_search_ajax_count' );
add_action( 'wp_ajax_nopriv_weblock_search_count', 'weblock_search_ajax_count' );
