<?php
/**
 * Anonymous poll / survey app (/poll/).
 * Anyone creates a poll and shares the URL; anyone votes anonymously.
 * One vote per visitor (IP+UA hash), changeable until the deadline.
 * Links expire 30 days after creation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wb_poll_create_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE {$wpdb->prefix}wb_polls (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		token VARCHAR(32) NOT NULL,
		title VARCHAR(191) NOT NULL,
		description TEXT NULL,
		multiple TINYINT NOT NULL DEFAULT 0,
		show_results VARCHAR(10) NOT NULL DEFAULT 'after',
		deadline DATETIME NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		UNIQUE KEY token (token)
	) {$charset};" );
	dbDelta( "CREATE TABLE {$wpdb->prefix}wb_poll_options (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		poll_id BIGINT UNSIGNED NOT NULL,
		label VARCHAR(191) NOT NULL,
		sort_order INT NOT NULL DEFAULT 0,
		PRIMARY KEY (id),
		KEY poll_id (poll_id)
	) {$charset};" );
	dbDelta( "CREATE TABLE {$wpdb->prefix}wb_poll_votes (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		poll_id BIGINT UNSIGNED NOT NULL,
		option_id BIGINT UNSIGNED NOT NULL,
		voter_key VARCHAR(64) NOT NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		UNIQUE KEY poll_voter_option (poll_id, voter_key, option_id)
	) {$charset};" );
}

add_action( 'init', function () {
	add_rewrite_rule( '^tool/poll/?$', 'index.php?wb_poll_page=1', 'top' );
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'wb_poll_page';
	return $vars;
} );

add_filter( 'document_title_parts', function ( $parts ) {
	if ( get_query_var( 'wb_poll_page' ) ) {
		$poll = wb_poll_current();
		$parts['title'] = $poll ? $poll->title . ' | 匿名投票' : '匿名投票・アンケート';
	}
	return $parts;
} );

add_filter( 'template_include', function ( $template ) {
	if ( get_query_var( 'wb_poll_page' ) ) {
		$file = get_template_directory() . '/tool-templates/poll.php';
		if ( file_exists( $file ) ) {
			return $file;
		}
	}
	return $template;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( get_query_var( 'wb_poll_page' ) ) {
		if ( wb_turnstile_enabled() ) {
			wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true );
		}
		wp_enqueue_script( 'wb-poll', get_template_directory_uri() . '/assets/js/poll.js', array(), WEBLOCK_VERSION, true );
		wp_localize_script( 'wb-poll', 'WB_POLL', array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wb_poll' ),
		) );
	}
} );

function wb_poll_current() {
	static $poll = false;
	if ( false !== $poll ) {
		return $poll;
	}
	$poll = null;
	$token = isset( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $token ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}wb_polls WHERE token = %s",
			$token
		) );
		if ( $row ) {
			$poll = $row;
		}
	}
	return $poll;
}

function wb_poll_expired( $poll ) {
	return strtotime( $poll->created_at . ' UTC' ) + 30 * DAY_IN_SECONDS < time();
}

function wb_poll_closed( $poll ) {
	if ( wb_poll_expired( $poll ) ) {
		return true;
	}
	return $poll->deadline && strtotime( $poll->deadline . ' UTC' ) < time();
}

/** Options with vote counts, total voters, and current visitor's choices. */
function wb_poll_results( $poll ) {
	global $wpdb;
	$options = $wpdb->get_results( $wpdb->prepare(
		"SELECT o.id, o.label, COUNT(v.id) AS votes
		 FROM {$wpdb->prefix}wb_poll_options o
		 LEFT JOIN {$wpdb->prefix}wb_poll_votes v ON v.option_id = o.id
		 WHERE o.poll_id = %d
		 GROUP BY o.id ORDER BY o.sort_order, o.id",
		$poll->id
	) );
	$voters = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(DISTINCT voter_key) FROM {$wpdb->prefix}wb_poll_votes WHERE poll_id = %d",
		$poll->id
	) );
	$mine = $wpdb->get_col( $wpdb->prepare(
		"SELECT option_id FROM {$wpdb->prefix}wb_poll_votes WHERE poll_id = %d AND voter_key = %s",
		$poll->id,
		wb_voter_key()
	) );
	return array(
		'options' => $options,
		'voters' => $voters,
		'mine' => array_map( 'intval', $mine ),
	);
}

function wb_poll_verify_request() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wb_poll' ) ) {
		wp_send_json_error( array( 'message' => 'セッションが切れました。ページを再読み込みしてください。' ), 403 );
	}
	if ( ! wb_turnstile_verify() ) {
		wp_send_json_error( array( 'message' => '認証に失敗しました。もう一度お試しください。' ), 403 );
	}
}

function wb_ajax_poll_create() {
	wb_poll_verify_request();
	wb_schedule_rate_limit( 'poll_create', 20 );
	$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
	$multiple = ! empty( $_POST['multiple'] ) ? 1 : 0;
	$show_results = isset( $_POST['show_results'] ) && 'always' === $_POST['show_results'] ? 'always' : 'after';
	$deadline_raw = isset( $_POST['deadline'] ) ? sanitize_text_field( wp_unslash( $_POST['deadline'] ) ) : '';
	$options_raw = isset( $_POST['options'] ) && is_array( $_POST['options'] )
		? array_map( 'sanitize_text_field', wp_unslash( $_POST['options'] ) ) : array();
	$options = array_values( array_filter( array_map( 'trim', $options_raw ), function ( $o ) { return '' !== $o; } ) );

	if ( '' === $title ) {
		wp_send_json_error( array( 'message' => 'タイトルを入力してください。' ), 400 );
	}
	if ( count( $options ) < 2 ) {
		wp_send_json_error( array( 'message' => '選択肢を2つ以上入力してください。' ), 400 );
	}
	if ( count( $options ) > 20 ) {
		wp_send_json_error( array( 'message' => '選択肢は20個までです。' ), 400 );
	}
	$deadline = null;
	if ( '' !== $deadline_raw ) {
		$ts = strtotime( $deadline_raw . ' Asia/Tokyo' );
		if ( ! $ts || $ts < time() ) {
			wp_send_json_error( array( 'message' => '締切は未来の日時を指定してください。' ), 400 );
		}
		$deadline = gmdate( 'Y-m-d H:i:s', $ts );
	}

	global $wpdb;
	$token = wp_generate_password( 12, false );
	$wpdb->insert( $wpdb->prefix . 'wb_polls', array(
		'token' => $token,
		'title' => $title,
		'description' => $description,
		'multiple' => $multiple,
		'show_results' => $show_results,
		'deadline' => $deadline,
		'created_at' => wb_now_utc(),
	), array( '%s', '%s', '%s', '%d', '%s', '%s', '%s' ) );
	$poll_id = $wpdb->insert_id;
	foreach ( $options as $i => $label ) {
		$wpdb->insert( $wpdb->prefix . 'wb_poll_options', array(
			'poll_id' => $poll_id,
			'label' => $label,
			'sort_order' => $i,
		), array( '%d', '%s', '%d' ) );
	}
	wp_send_json_success( array( 'url' => home_url( '/tool/poll/?id=' . $token ) ) );
}
add_action( 'wp_ajax_wb_poll_create', 'wb_ajax_poll_create' );
add_action( 'wp_ajax_nopriv_wb_poll_create', 'wb_ajax_poll_create' );

function wb_ajax_poll_vote() {
	wb_poll_verify_request();
	wb_schedule_rate_limit( 'poll_vote', 60 );
	$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$option_ids = isset( $_POST['option_ids'] ) && is_array( $_POST['option_ids'] )
		? array_map( 'absint', wp_unslash( $_POST['option_ids'] ) ) : array();
	global $wpdb;
	$poll = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}wb_polls WHERE token = %s",
		$token
	) );
	if ( ! $poll ) {
		wp_send_json_error( array( 'message' => '投票が見つかりません。' ), 404 );
	}
	if ( wb_poll_closed( $poll ) ) {
		wp_send_json_error( array( 'message' => 'この投票は締め切られました。' ), 400 );
	}
	if ( ! $option_ids ) {
		wp_send_json_error( array( 'message' => '選択肢を選んでください。' ), 400 );
	}
	if ( ! $poll->multiple && count( $option_ids ) > 1 ) {
		wp_send_json_error( array( 'message' => '選択できるのは1つだけです。' ), 400 );
	}
	$valid = $wpdb->get_col( $wpdb->prepare(
		"SELECT id FROM {$wpdb->prefix}wb_poll_options WHERE poll_id = %d",
		$poll->id
	) );
	$option_ids = array_values( array_intersect( $option_ids, array_map( 'intval', $valid ) ) );
	if ( ! $option_ids ) {
		wp_send_json_error( array( 'message' => '不正な選択肢です。' ), 400 );
	}
	$voter = wb_voter_key();
	$is_new_voter = ! $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->prefix}wb_poll_votes WHERE poll_id = %d AND voter_key = %s",
		$poll->id,
		$voter
	) );
	$wpdb->delete( $wpdb->prefix . 'wb_poll_votes', array(
		'poll_id' => $poll->id,
		'voter_key' => $voter,
	), array( '%d', '%s' ) );
	foreach ( $option_ids as $option_id ) {
		$wpdb->insert( $wpdb->prefix . 'wb_poll_votes', array(
			'poll_id' => $poll->id,
			'option_id' => $option_id,
			'voter_key' => $voter,
			'created_at' => wb_now_utc(),
		), array( '%d', '%d', '%s', '%s' ) );
	}
	if ( $is_new_voter ) {
	}
	$results = wb_poll_results( $poll );
	wp_send_json_success( array(
		'voters' => $results['voters'],
		'options' => array_map( function ( $o ) {
			return array( 'id' => (int) $o->id, 'votes' => (int) $o->votes );
		}, $results['options'] ),
		'mine' => $results['mine'],
	) );
}
add_action( 'wp_ajax_wb_poll_vote', 'wb_ajax_poll_vote' );
add_action( 'wp_ajax_nopriv_wb_poll_vote', 'wb_ajax_poll_vote' );
