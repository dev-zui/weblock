<?php
/**
 * Form handlers: registration, login, profile, avatar, email verification.
 * All forms POST back to the current page with a nonce and a wbm_action.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirect back to the current page with a status code for the shortcode
 * to turn into a Japanese message.
 */
function weblock_membership_redirect( $url, $args = array() ) {
	wp_safe_redirect( add_query_arg( $args, $url ) );
	exit;
}

function weblock_membership_current_url() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$path = strtok( $path, '?' );
	return home_url( $path ? $path : '/' );
}

function weblock_membership_handle_forms() {
	// Logged-in members opening the login / register page go to mypage.
	// (Done here, before any output, rather than inside the shortcode.)
	if ( is_user_logged_in() && is_page() ) {
		$post = get_post();
		if ( $post && ( has_shortcode( $post->post_content, 'weblock_login' )
			|| has_shortcode( $post->post_content, 'weblock_register' ) ) ) {
			weblock_membership_redirect( weblock_membership_page_url( 'mypage' ) );
		}
	}

	// Email verification link.
	if ( isset( $_GET['wbm_verify'], $_GET['uid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		weblock_membership_verify_email();
	}

	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['wbm_action'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['wbm_action'] ) );
	$nonce  = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wbm_' . $action ) ) {
		weblock_membership_redirect( weblock_membership_current_url(), array( 'wbm_error' => 'nonce' ) );
	}

	switch ( $action ) {
		case 'register':
			weblock_membership_handle_register();
			break;
		case 'login':
			weblock_membership_handle_login();
			break;
		case 'profile':
			weblock_membership_handle_profile();
			break;
		case 'password_reset_request':
			weblock_membership_handle_password_reset_request();
			break;
		case 'password_reset_confirm':
			weblock_membership_handle_password_reset_confirm();
			break;
		case 'avatar':
			weblock_membership_handle_avatar();
			break;
	}
}
add_action( 'template_redirect', 'weblock_membership_handle_forms' );

/* -------------------------------------------------------------------------
 * Registration
 * ---------------------------------------------------------------------- */
function weblock_membership_handle_register() {
	$back = weblock_membership_current_url();

	if ( ! weblock_membership_setting( 'registration_open' ) ) {
		weblock_membership_redirect( $back, array( 'wbm_error' => 'closed' ) );
	}

	$username = isset( $_POST['wbm_username'] ) ? sanitize_user( wp_unslash( $_POST['wbm_username'] ) ) : '';
	$email    = isset( $_POST['wbm_email'] ) ? sanitize_email( wp_unslash( $_POST['wbm_email'] ) ) : '';
	$password = isset( $_POST['wbm_password'] ) ? (string) wp_unslash( $_POST['wbm_password'] ) : '';

	$error = '';
	if ( '' === $username || '' === $email || '' === $password ) {
		$error = 'empty';
	} elseif ( ! validate_username( $username ) || username_exists( $username ) ) {
		$error = 'username';
	} elseif ( ! is_email( $email ) || email_exists( $email ) ) {
		$error = 'email';
	} elseif ( strlen( $password ) < 8 ) {
		$error = 'password';
	}
	if ( $error ) {
		weblock_membership_redirect( $back, array( 'wbm_error' => $error ) );
	}

	$role = weblock_membership_setting( 'default_role' );
	if ( 'administrator' === $role || ! get_role( $role ) ) {
		$role = 'subscriber';
	}

	$user_id = wp_insert_user( array(
		'user_login'   => $username,
		'user_email'   => $email,
		'user_pass'    => $password,
		'display_name' => $username,
		'role'         => $role,
	) );
	if ( is_wp_error( $user_id ) ) {
		weblock_membership_redirect( $back, array( 'wbm_error' => 'username' ) );
	}

	if ( weblock_membership_setting( 'email_verification' ) ) {
		$token = wp_generate_password( 32, false );
		update_user_meta( $user_id, '_wbm_pending', 1 );
		update_user_meta( $user_id, '_wbm_verify_hash', hash( 'sha256', $token ) );
		$link = add_query_arg(
			array( 'wbm_verify' => $token, 'uid' => $user_id ),
			home_url( '/' )
		);
		wp_mail(
			$email,
			sprintf(
				/* translators: %s: site name */
				__( '[%s] 会員登録の確認', 'weblock-membership' ),
				get_bloginfo( 'name' )
			),
			sprintf(
				/* translators: 1: username, 2: verification link */
				__( "%1\$s さん\n\n会員登録ありがとうございます。次のリンクをクリックして登録を完了してください。\n\n%2\$s\n\n心当たりがない場合は、このメールを破棄してください。", 'weblock-membership' ),
				$username,
				$link
			)
		);
		weblock_membership_redirect(
			weblock_membership_page_url( 'login' ),
			array( 'wbm_notice' => 'verify_sent' )
		);
	}

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id );
	weblock_membership_redirect( weblock_membership_page_url( 'mypage' ), array( 'wbm_notice' => 'registered' ) );
}

function weblock_membership_verify_email() {
	$token   = sanitize_text_field( wp_unslash( $_GET['wbm_verify'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$user_id = absint( $_GET['uid'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$hash    = (string) get_user_meta( $user_id, '_wbm_verify_hash', true );

	if ( $hash && hash_equals( $hash, hash( 'sha256', $token ) ) ) {
		delete_user_meta( $user_id, '_wbm_pending' );
		delete_user_meta( $user_id, '_wbm_verify_hash' );
		weblock_membership_redirect(
			weblock_membership_page_url( 'login' ),
			array( 'wbm_notice' => 'verified' )
		);
	}
	weblock_membership_redirect(
		weblock_membership_page_url( 'login' ),
		array( 'wbm_error' => 'verify_failed' )
	);
}

/* -------------------------------------------------------------------------
 * Login
 * ---------------------------------------------------------------------- */
function weblock_membership_handle_login() {
	$back = weblock_membership_current_url();

	$login_id = isset( $_POST['wbm_login_id'] ) ? sanitize_text_field( wp_unslash( $_POST['wbm_login_id'] ) ) : '';
	$password = isset( $_POST['wbm_login_pass'] ) ? (string) wp_unslash( $_POST['wbm_login_pass'] ) : '';

	$user = wp_authenticate( $login_id, $password );
	if ( is_wp_error( $user ) ) {
		$code = 'wbm_pending' === $user->get_error_code() ? 'pending' : 'login_failed';
		weblock_membership_redirect( $back, array( 'wbm_error' => $code ) );
	}
	if ( function_exists( 'wbm_2fa_required' ) && wbm_2fa_required( $user->ID ) ) {
		weblock_membership_redirect( wbm_start_2fa_challenge( $user, ! empty( $_POST['wbm_remember'] ) ) ); // phpcs:ignore
	}
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, ! empty( $_POST['wbm_remember'] ) ); // phpcs:ignore
	do_action( 'wp_login', $user->user_login, $user );

	$target = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : ''; // phpcs:ignore
	if ( '' === $target ) {
		$target = (string) weblock_membership_setting( 'login_redirect' );
	}
	if ( '' === $target ) {
		$target = '/mypage/';
	}
	if ( 0 !== strpos( $target, 'http' ) ) {
		$target = home_url( $target );
	}
	// wp_safe_redirect only allows same-host targets; fall back to mypage.
	if ( ! wp_validate_redirect( $target, false ) ) {
		$target = weblock_membership_page_url( 'mypage' );
	}
	weblock_membership_redirect( $target );
}

/** Block email-unverified members at authentication time (covers wp-login too). */
function weblock_membership_block_pending( $user ) {
	if ( $user instanceof WP_User && get_user_meta( $user->ID, '_wbm_pending', true ) ) {
		return new WP_Error(
			'wbm_pending',
			__( 'メール認証が完了していません。認証メールのリンクをクリックしてください。', 'weblock-membership' )
		);
	}
	return $user;
}
add_filter( 'wp_authenticate_user', 'weblock_membership_block_pending' );

/* -------------------------------------------------------------------------
 * Profile & avatar (mypage)
 * ---------------------------------------------------------------------- */
function weblock_membership_handle_profile() {
	$back = weblock_membership_current_url();
	if ( ! is_user_logged_in() ) {
		weblock_membership_redirect( weblock_membership_page_url( 'login' ) );
	}
	$user = wp_get_current_user();

	$display_name = isset( $_POST['wbm_display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wbm_display_name'] ) ) : '';
	$email        = isset( $_POST['wbm_email'] ) ? sanitize_email( wp_unslash( $_POST['wbm_email'] ) ) : '';
	$current_pass = isset( $_POST['wbm_current_pass'] ) ? (string) wp_unslash( $_POST['wbm_current_pass'] ) : '';
	$new_pass     = isset( $_POST['wbm_new_pass'] ) ? (string) wp_unslash( $_POST['wbm_new_pass'] ) : '';
	$new_pass2    = isset( $_POST['wbm_new_pass2'] ) ? (string) wp_unslash( $_POST['wbm_new_pass2'] ) : '';

	$needs_password = ( $email && $email !== $user->user_email ) || '' !== $new_pass;
	if ( $needs_password && ! wp_check_password( $current_pass, $user->user_pass, $user->ID ) ) {
		weblock_membership_redirect( $back, array( 'wbm_error' => 'current_password' ) );
	}
	if ( $email && $email !== $user->user_email ) {
		if ( ! is_email( $email ) || email_exists( $email ) ) {
			weblock_membership_redirect( $back, array( 'wbm_error' => 'email' ) );
		}
	}
	if ( '' !== $new_pass ) {
		if ( strlen( $new_pass ) < 8 ) {
			weblock_membership_redirect( $back, array( 'wbm_error' => 'password' ) );
		}
		if ( $new_pass !== $new_pass2 ) {
			weblock_membership_redirect( $back, array( 'wbm_error' => 'password_mismatch' ) );
		}
	}

	$update = array( 'ID' => $user->ID );
	if ( '' !== $display_name ) {
		$update['display_name'] = $display_name;
	}
	if ( $email ) {
		$update['user_email'] = $email;
	}
	if ( '' !== $new_pass ) {
		$update['user_pass'] = $new_pass;
	}
	$result = wp_update_user( $update );
	if ( is_wp_error( $result ) ) {
		weblock_membership_redirect( $back, array( 'wbm_error' => 'update_failed' ) );
	}
	if ( '' !== $new_pass ) {
		// Keep the member logged in after a password change.
		wp_set_auth_cookie( $user->ID );
	}
	weblock_membership_redirect( $back, array( 'wbm_notice' => 'profile_saved' ) );
}

function weblock_membership_handle_avatar() {
	$back = weblock_membership_current_url();
	if ( ! is_user_logged_in() ) {
		weblock_membership_redirect( weblock_membership_page_url( 'login' ) );
	}
	if ( empty( $_FILES['wbm_avatar']['name'] ) ) {
		weblock_membership_redirect( $back, array( 'wbm_error' => 'avatar_empty' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$max_bytes = 2 * MB_IN_BYTES;
	if ( isset( $_FILES['wbm_avatar']['size'] ) && $_FILES['wbm_avatar']['size'] > $max_bytes ) {
		weblock_membership_redirect( $back, array( 'wbm_error' => 'avatar_size' ) );
	}

	$attachment_id = media_handle_upload( 'wbm_avatar', 0 );
	if ( is_wp_error( $attachment_id ) || ! wp_attachment_is_image( $attachment_id ) ) {
		if ( ! is_wp_error( $attachment_id ) ) {
			wp_delete_attachment( $attachment_id, true );
		}
		weblock_membership_redirect( $back, array( 'wbm_error' => 'avatar_type' ) );
	}

	$user_id = get_current_user_id();
	$old_id  = (int) get_user_meta( $user_id, '_wbm_avatar_id', true );
	update_user_meta( $user_id, '_wbm_avatar_id', $attachment_id );
	if ( $old_id && $old_id !== $attachment_id ) {
		wp_delete_attachment( $old_id, true );
	}
	weblock_membership_redirect( $back, array( 'wbm_notice' => 'avatar_saved' ) );
}

/** Use the uploaded avatar wherever WordPress shows one. */
function weblock_membership_avatar_data( $args, $id_or_email ) {
	$user = null;
	if ( is_numeric( $id_or_email ) ) {
		$user = get_user_by( 'id', (int) $id_or_email );
	} elseif ( $id_or_email instanceof WP_User ) {
		$user = $id_or_email;
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
	} elseif ( $id_or_email instanceof WP_Comment && $id_or_email->user_id ) {
		$user = get_user_by( 'id', $id_or_email->user_id );
	}
	if ( $user ) {
		$avatar_id = (int) get_user_meta( $user->ID, '_wbm_avatar_id', true );
		if ( $avatar_id ) {
			$url = wp_get_attachment_image_url( $avatar_id, 'thumbnail' );
			if ( $url ) {
				$args['url'] = $url;
			}
		}
	}
	return $args;
}
add_filter( 'pre_get_avatar_data', 'weblock_membership_avatar_data', 10, 2 );
