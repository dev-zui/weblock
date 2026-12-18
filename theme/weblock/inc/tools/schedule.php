<?php
/**
 * Schedule adjustment app (/schedule/).
 *
 * Anyone can create a schedule (date range + time range + slot length)
 * and gets a random-token URL. Anyone with the URL can anonymously
 * select desired slots with a nickname + password, and later edit
 * their answer after entering that password (pencil icon).
 * No member registration required.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wb_schedule_create_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();

	dbDelta( "CREATE TABLE {$wpdb->prefix}wb_schedules (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		token VARCHAR(32) NOT NULL,
		title VARCHAR(191) NOT NULL,
		memo TEXT NULL,
		start_date DATE NOT NULL,
		end_date DATE NOT NULL,
		start_time VARCHAR(5) NOT NULL,
		end_time VARCHAR(5) NOT NULL,
		slot_minutes INT NOT NULL DEFAULT 30,
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		UNIQUE KEY token (token)
	) {$charset};" );

	dbDelta( "CREATE TABLE {$wpdb->prefix}wb_schedule_answers (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		schedule_id BIGINT UNSIGNED NOT NULL,
		nickname VARCHAR(50) NOT NULL,
		password_hash VARCHAR(255) NOT NULL,
		slots LONGTEXT NOT NULL,
		created_at DATETIME NOT NULL,
		updated_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		KEY schedule_id (schedule_id)
	) {$charset};" );
}

/* Routing: /schedule/ and /schedule/?id=TOKEN */
add_action( 'init', function () {
	add_rewrite_rule( '^tool/schedule/?$', 'index.php?wb_schedule_page=1', 'top' );
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'wb_schedule_page';
	return $vars;
} );

add_filter( 'document_title_parts', function ( $parts ) {
	if ( get_query_var( 'wb_schedule_page' ) ) {
		$schedule = wb_schedule_current();
		$parts['title'] = $schedule ? $schedule->title . ' | スケジュール調整' : 'スケジュール調整';
	}
	return $parts;
} );

add_filter( 'template_include', function ( $template ) {
	if ( get_query_var( 'wb_schedule_page' ) ) {
		$file = get_template_directory() . '/tool-templates/schedule.php';
		if ( file_exists( $file ) ) {
			return $file;
		}
	}
	return $template;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( get_query_var( 'wb_schedule_page' ) ) {
		if ( wb_turnstile_enabled() ) {
			wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true );
		}
		wp_enqueue_script( 'wb-schedule', get_template_directory_uri() . '/assets/js/schedule.js', array(), WEBLOCK_VERSION, true );
		wp_localize_script( 'wb-schedule', 'WB_SCHEDULE', array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wb_schedule' ),
		) );
	}
} );

function wb_schedule_current() {
	static $schedule = false;
	if ( false !== $schedule ) {
		return $schedule;
	}
	$schedule = null;
	$token = isset( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $token ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}wb_schedules WHERE token = %s",
			$token
		) );
		if ( $row ) {
			$schedule = $row;
		}
	}
	return $schedule;
}

/** Dates (Y-m-d) and slot start times (H:i) for a schedule. */
function wb_schedule_grid( $schedule ) {
	$dates = array();
	$day = strtotime( $schedule->start_date );
	$last = strtotime( $schedule->end_date );
	while ( $day <= $last ) {
		$dates[] = gmdate( 'Y-m-d', $day );
		$day += DAY_IN_SECONDS;
	}
	$times = array();
	list( $sh, $sm ) = array_map( 'intval', explode( ':', $schedule->start_time ) );
	list( $eh, $em ) = array_map( 'intval', explode( ':', $schedule->end_time ) );
	$start = $sh * 60 + $sm;
	$end = $eh * 60 + $em;
	for ( $t = $start; $t + (int) $schedule->slot_minutes <= $end; $t += (int) $schedule->slot_minutes ) {
		$times[] = sprintf( '%02d:%02d', intdiv( $t, 60 ), $t % 60 );
	}
	return array( $dates, $times );
}

/** Links stay valid for 30 days after creation. */
function wb_schedule_expires_at( $schedule ) {
	return strtotime( $schedule->created_at . ' UTC' ) + 30 * DAY_IN_SECONDS;
}

function wb_schedule_is_expired( $schedule ) {
	return time() > wb_schedule_expires_at( $schedule );
}

function wb_schedule_answers( $schedule_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare(
		"SELECT id, nickname, slots, created_at, updated_at FROM {$wpdb->prefix}wb_schedule_answers WHERE schedule_id = %d ORDER BY created_at ASC",
		$schedule_id
	) );
}

function wb_schedule_check_nonce() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wb_schedule' ) ) {
		wp_send_json_error( array( 'message' => 'セッションが切れました。ページを再読み込みしてください。' ), 403 );
	}
}

function wb_schedule_rate_limit( $key, $max ) {
	$transient = 'wb_sched_' . md5( $key . '|' . ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$count = (int) get_transient( $transient );
	if ( $count >= $max ) {
		wp_send_json_error( array( 'message' => '短時間に操作が集中しています。少しおいてから再度お試しください。' ), 429 );
	}
	set_transient( $transient, $count + 1, HOUR_IN_SECONDS );
}

/* Create a schedule */
function wb_ajax_schedule_create() {
	wb_schedule_check_nonce();
	if ( ! wb_turnstile_verify() ) {
		wp_send_json_error( array( 'message' => '認証に失敗しました。もう一度お試しください。' ), 403 );
	}
	wb_schedule_rate_limit( 'create', 20 );
	global $wpdb;

	$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$memo = isset( $_POST['memo'] ) ? sanitize_textarea_field( wp_unslash( $_POST['memo'] ) ) : '';
	$start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : '';
	$end_date = isset( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : '';
	$start_time = isset( $_POST['start_time'] ) ? sanitize_text_field( wp_unslash( $_POST['start_time'] ) ) : '';
	$end_time = isset( $_POST['end_time'] ) ? sanitize_text_field( wp_unslash( $_POST['end_time'] ) ) : '';
	$slot = isset( $_POST['slot_minutes'] ) ? absint( $_POST['slot_minutes'] ) : 30;

	if ( '' === $title ) {
		wp_send_json_error( array( 'message' => 'タイトルを入力してください。' ) );
	}
	$sd = strtotime( $start_date );
	$ed = strtotime( $end_date );
	if ( ! $sd || ! $ed || $ed < $sd ) {
		wp_send_json_error( array( 'message' => '開始日と終了日を正しく設定してください。' ) );
	}
	if ( ( $ed - $sd ) / DAY_IN_SECONDS > 62 ) {
		wp_send_json_error( array( 'message' => '期間は62日以内で設定してください。' ) );
	}
	if ( ! preg_match( '/^\d{2}:\d{2}$/', $start_time ) || ! preg_match( '/^\d{2}:\d{2}$/', $end_time ) || $end_time <= $start_time ) {
		wp_send_json_error( array( 'message' => '開始時刻と終了時刻を正しく設定してください。' ) );
	}
	if ( ! in_array( $slot, array( 15, 30, 60 ), true ) ) {
		wp_send_json_error( array( 'message' => '1コマの時間を正しく設定してください。' ) );
	}

	$token = wp_generate_password( 12, false );
	$wpdb->insert( $wpdb->prefix . 'wb_schedules', array(
		'token' => $token,
		'title' => $title,
		'memo' => $memo,
		'start_date' => gmdate( 'Y-m-d', $sd ),
		'end_date' => gmdate( 'Y-m-d', $ed ),
		'start_time' => $start_time,
		'end_time' => $end_time,
		'slot_minutes' => $slot,
		'created_at' => wb_now_utc(),
	), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ) );

	wp_send_json_success( array(
		'url' => home_url( '/tool/schedule/?id=' . $token ),
	) );
}
add_action( 'wp_ajax_wb_schedule_create', 'wb_ajax_schedule_create' );
add_action( 'wp_ajax_nopriv_wb_schedule_create', 'wb_ajax_schedule_create' );

/** Validate submitted slot keys against the schedule grid. */
function wb_schedule_valid_slots( $schedule, $slots ) {
	list( $dates, $times ) = wb_schedule_grid( $schedule );
	$valid = array();
	foreach ( (array) $slots as $slot ) {
		$slot = sanitize_text_field( $slot );
		$parts = explode( ' ', $slot );
		if ( 2 === count( $parts ) && in_array( $parts[0], $dates, true ) && in_array( $parts[1], $times, true ) ) {
			$valid[ $slot ] = true;
		}
	}
	return array_keys( $valid );
}

function wb_schedule_get_by_token() {
	global $wpdb;
	$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$schedule = $token ? $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}wb_schedules WHERE token = %s",
		$token
	) ) : null;
	if ( ! $schedule ) {
		wp_send_json_error( array( 'message' => 'スケジュールが見つかりません。' ), 404 );
	}
	if ( wb_schedule_is_expired( $schedule ) ) {
		wp_send_json_error( array( 'message' => 'このスケジュールのリンクは有効期限（作成から30日間）が切れています。' ), 410 );
	}
	return $schedule;
}

/* Submit an answer */
function wb_ajax_schedule_answer() {
	wb_schedule_check_nonce();
	if ( ! wb_turnstile_verify() ) {
		wp_send_json_error( array( 'message' => '認証に失敗しました。もう一度お試しください。' ), 403 );
	}
	wb_schedule_rate_limit( 'answer', 30 );
	global $wpdb;
	$schedule = wb_schedule_get_by_token();

	$nickname = isset( $_POST['nickname'] ) ? sanitize_text_field( wp_unslash( $_POST['nickname'] ) ) : '';
	$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
	$slots = isset( $_POST['slots'] ) ? json_decode( wp_unslash( $_POST['slots'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( '' === $nickname ) {
		wp_send_json_error( array( 'message' => 'ニックネームを入力してください。' ) );
	}
	if ( strlen( $password ) < 4 ) {
		wp_send_json_error( array( 'message' => 'パスワードは4文字以上で設定してください（編集時に使います）。' ) );
	}
	$slots = wb_schedule_valid_slots( $schedule, $slots );
	if ( ! $slots ) {
		wp_send_json_error( array( 'message' => '希望日時を1つ以上選択してください。' ) );
	}

	$now = wb_now_utc();
	$wpdb->insert( $wpdb->prefix . 'wb_schedule_answers', array(
		'schedule_id' => $schedule->id,
		'nickname' => $nickname,
		'password_hash' => password_hash( $password, PASSWORD_DEFAULT ),
		'slots' => wp_json_encode( $slots ),
		'created_at' => $now,
		'updated_at' => $now,
	), array( '%d', '%s', '%s', '%s', '%s', '%s' ) );

	wp_send_json_success( array( 'message' => '登録が完了しました。' ) );
}
add_action( 'wp_ajax_wb_schedule_answer', 'wb_ajax_schedule_answer' );
add_action( 'wp_ajax_nopriv_wb_schedule_answer', 'wb_ajax_schedule_answer' );

/** Load an answer after password check (for editing). */
function wb_schedule_authorized_answer() {
	global $wpdb;
	$schedule = wb_schedule_get_by_token();
	$answer_id = isset( $_POST['answer_id'] ) ? absint( $_POST['answer_id'] ) : 0;
	$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
	$answer = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}wb_schedule_answers WHERE id = %d AND schedule_id = %d",
		$answer_id,
		$schedule->id
	) );
	if ( ! $answer || ! password_verify( $password, $answer->password_hash ) ) {
		wp_send_json_error( array( 'message' => 'パスワードが正しくありません。' ), 403 );
	}
	return array( $schedule, $answer );
}

function wb_ajax_schedule_edit_auth() {
	wb_schedule_check_nonce();
	wb_schedule_rate_limit( 'edit_auth', 30 );
	list( $schedule, $answer ) = wb_schedule_authorized_answer();
	wp_send_json_success( array(
		'nickname' => $answer->nickname,
		'slots' => json_decode( $answer->slots, true ),
	) );
}
add_action( 'wp_ajax_wb_schedule_edit_auth', 'wb_ajax_schedule_edit_auth' );
add_action( 'wp_ajax_nopriv_wb_schedule_edit_auth', 'wb_ajax_schedule_edit_auth' );

function wb_ajax_schedule_update() {
	wb_schedule_check_nonce();
	global $wpdb;
	list( $schedule, $answer ) = wb_schedule_authorized_answer();

	$nickname = isset( $_POST['nickname'] ) ? sanitize_text_field( wp_unslash( $_POST['nickname'] ) ) : '';
	$slots = isset( $_POST['slots'] ) ? json_decode( wp_unslash( $_POST['slots'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( '' === $nickname ) {
		wp_send_json_error( array( 'message' => 'ニックネームを入力してください。' ) );
	}
	$slots = wb_schedule_valid_slots( $schedule, $slots );
	if ( ! $slots ) {
		wp_send_json_error( array( 'message' => '希望日時を1つ以上選択してください。' ) );
	}
	$wpdb->update( $wpdb->prefix . 'wb_schedule_answers', array(
		'nickname' => $nickname,
		'slots' => wp_json_encode( $slots ),
		'updated_at' => wb_now_utc(),
	), array( 'id' => $answer->id ), array( '%s', '%s', '%s' ), array( '%d' ) );

	wp_send_json_success( array( 'message' => '変更を保存しました。' ) );
}
add_action( 'wp_ajax_wb_schedule_update', 'wb_ajax_schedule_update' );
add_action( 'wp_ajax_nopriv_wb_schedule_update', 'wb_ajax_schedule_update' );

function wb_ajax_schedule_delete() {
	wb_schedule_check_nonce();
	global $wpdb;
	list( $schedule, $answer ) = wb_schedule_authorized_answer();
	$wpdb->delete( $wpdb->prefix . 'wb_schedule_answers', array( 'id' => $answer->id ), array( '%d' ) );
	wp_send_json_success( array( 'message' => '回答を削除しました。' ) );
}
add_action( 'wp_ajax_wb_schedule_delete', 'wb_ajax_schedule_delete' );
add_action( 'wp_ajax_nopriv_wb_schedule_delete', 'wb_ajax_schedule_delete' );
