<?php
/** Good / bad reactions on topics and replies (guests allowed). */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_forum_reaction_counts( $type, $id ) {
	if ( 'reply' === $type ) {
		return array(
			'good' => (int) get_comment_meta( $id, '_wbf_good', true ),
			'bad'  => (int) get_comment_meta( $id, '_wbf_bad', true ),
		);
	}
	return array(
		'good' => (int) get_post_meta( $id, '_wbf_good', true ),
		'bad'  => (int) get_post_meta( $id, '_wbf_bad', true ),
	);
}

function weblock_forum_reaction_buttons( $type, $id ) {
	$counts = weblock_forum_reaction_counts( $type, $id );
	$thumb  = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/></svg>';
	?>
	<div class="wbf-reactions" data-wbf-reactions data-type="<?php echo esc_attr( $type ); ?>" data-id="<?php echo esc_attr( $id ); ?>">
		<button type="button" class="wbf-reaction wbf-reaction--good" data-reaction="good" aria-label="<?php esc_attr_e( 'グッド', 'weblock-forum' ); ?>">
			<?php echo $thumb; // phpcs:ignore ?><span data-count="good"><?php echo esc_html( number_format_i18n( $counts['good'] ) ); ?></span>
		</button>
		<button type="button" class="wbf-reaction wbf-reaction--bad" data-reaction="bad" aria-label="<?php esc_attr_e( 'バッド', 'weblock-forum' ); ?>">
			<span class="wbf-reaction__flip"><?php echo $thumb; // phpcs:ignore ?></span><span data-count="bad"><?php echo esc_html( number_format_i18n( $counts['bad'] ) ); ?></span>
		</button>
	</div>
	<?php
}

function weblock_forum_reaction_ajax() {
	check_ajax_referer( 'wbf_reaction' );
	$type     = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
	$id       = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$reaction = isset( $_POST['reaction'] ) ? sanitize_key( wp_unslash( $_POST['reaction'] ) ) : '';
	if ( ! in_array( $type, array( 'topic', 'reply' ), true ) || ! $id || ! in_array( $reaction, array( 'good', 'bad' ), true ) ) {
		wp_send_json_error( null, 400 );
	}
	if ( 'topic' === $type ) {
		$post = get_post( $id );
		if ( ! $post || 'wb_topic' !== $post->post_type ) {
			wp_send_json_error( null, 404 );
		}
	} elseif ( ! get_comment( $id ) ) {
		wp_send_json_error( null, 404 );
	}

	// One reaction per visitor per item (cookie), switchable / removable.
	$key     = 'wbf_react_' . $type . '_' . $id;
	$current = isset( $_COOKIE[ $key ] ) ? sanitize_key( wp_unslash( $_COOKIE[ $key ] ) ) : '';
	$counts  = weblock_forum_reaction_counts( $type, $id );
	if ( $current === $reaction ) {
		$counts[ $reaction ] = max( 0, $counts[ $reaction ] - 1 );
		$next = '';
	} else {
		if ( in_array( $current, array( 'good', 'bad' ), true ) ) {
			$counts[ $current ] = max( 0, $counts[ $current ] - 1 );
		}
		$counts[ $reaction ]++;
		$next = $reaction;
	}
	if ( 'reply' === $type ) {
		update_comment_meta( $id, '_wbf_good', $counts['good'] );
		update_comment_meta( $id, '_wbf_bad', $counts['bad'] );
	} else {
		update_post_meta( $id, '_wbf_good', $counts['good'] );
		update_post_meta( $id, '_wbf_bad', $counts['bad'] );
	}
	setcookie( $key, $next, time() + YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	wp_send_json_success( array( 'good' => $counts['good'], 'bad' => $counts['bad'], 'mine' => $next ) );
}
add_action( 'wp_ajax_wbf_reaction', 'weblock_forum_reaction_ajax' );
add_action( 'wp_ajax_nopriv_wbf_reaction', 'weblock_forum_reaction_ajax' );

function weblock_forum_reaction_assets() {
	wp_localize_script( 'weblock-forum', 'wbfReaction', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'wbf_reaction' ),
	) );
}
add_action( 'wp_enqueue_scripts', 'weblock_forum_reaction_assets', 20 );
