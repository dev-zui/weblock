<?php
/**
 * Mypage field settings, two-factor (email code) and newsletter preference.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wbm_mypage_field_defs() {
	return array(
		'profile_header' => 'プロフィールヘッダー（アイコン・名前・メール）',
		'forum'          => 'フォーラムメニュー',
		'avatar'         => 'アイコン変更',
		'display_name'   => '表示名',
		'email'          => 'メールアドレス',
		'password'       => 'パスワード',
		'registered'     => '登録日',
		'two_factor'     => '2段階認証のオン/オフ',
		'newsletter'     => 'メルマガのオン/オフ',
		'logout'         => 'ログアウトボタン',
	);
}

function wbm_mypage_fields() {
	$defs  = wbm_mypage_field_defs();
	$saved = weblock_membership_setting( 'mypage_fields' );
	$out   = array();
	if ( is_array( $saved ) ) {
		foreach ( $saved as $key => $conf ) {
			if ( isset( $defs[ $key ] ) ) {
				$out[ $key ] = array(
					'show'  => empty( $conf['show'] ) ? 0 : 1,
					'order' => isset( $conf['order'] ) ? (int) $conf['order'] : 99,
				);
			}
		}
	}
	$i = 1;
	foreach ( $defs as $key => $label ) {
		if ( ! isset( $out[ $key ] ) ) {
			$out[ $key ] = array( 'show' => 1, 'order' => $i );
		}
		$i++;
	}
	// Legacy toggles.
	if ( ! weblock_membership_setting( 'show_2fa' ) && ! weblock_membership_setting( 'force_2fa' ) ) {
		$out['two_factor']['show'] = 0;
	}
	if ( ! weblock_membership_setting( 'show_newsletter' ) ) {
		$out['newsletter']['show'] = 0;
	}
	uasort( $out, function ( $a, $b ) {
		return $a['order'] <=> $b['order'];
	} );
	return $out;
}

function wbm_2fa_required( $user_id ) {
	return (bool) weblock_membership_setting( 'force_2fa' )
		|| (bool) get_user_meta( $user_id, '_wbm_2fa_enabled', true );
}

/* Toggle handlers (2FA / newsletter) via wbm_action. */
add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['wbm_action'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['wbm_action'] ) );
	if ( ! in_array( $action, array( 'two_factor', 'newsletter', 'login_2fa' ), true ) ) {
		return;
	}
	$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wbm_' . $action ) ) {
		weblock_membership_redirect( weblock_membership_current_url(), array( 'wbm_error' => 'nonce' ) );
	}
	if ( 'login_2fa' === $action ) {
		wbm_handle_login_2fa();
		return;
	}
	if ( ! is_user_logged_in() ) {
		weblock_membership_redirect( weblock_membership_page_url( 'login' ) );
	}
	$user_id = get_current_user_id();
	if ( 'two_factor' === $action ) {
		if ( weblock_membership_setting( 'force_2fa' ) ) {
			update_user_meta( $user_id, '_wbm_2fa_enabled', 1 );
		} else {
			update_user_meta( $user_id, '_wbm_2fa_enabled', empty( $_POST['wbm_2fa_enabled'] ) ? 0 : 1 ); // phpcs:ignore
		}
		weblock_membership_redirect( weblock_membership_current_url(), array( 'wbm_notice' => 'profile_saved' ) );
	}
	if ( 'newsletter' === $action ) {
		update_user_meta( $user_id, '_wbm_newsletter', empty( $_POST['wbm_newsletter'] ) ? 0 : 1 ); // phpcs:ignore
		weblock_membership_redirect( weblock_membership_current_url(), array( 'wbm_notice' => 'profile_saved' ) );
	}
}, 5 );

/* Start 2FA challenge after password check. Returns redirect URL. */
function wbm_start_2fa_challenge( $user, $remember ) {
	$code  = (string) wp_rand( 100000, 999999 );
	$token = wp_generate_password( 32, false );
	set_transient( 'wbm_2fa_' . hash( 'sha256', $token ), array(
		'user_id'  => $user->ID,
		'code'     => hash( 'sha256', $code ),
		'remember' => $remember ? 1 : 0,
		'attempts' => 0,
	), 10 * MINUTE_IN_SECONDS );
	wp_mail(
		$user->user_email,
		sprintf( '[%s] ログイン確認コード', get_bloginfo( 'name' ) ),
		"ログイン確認コードは {$code} です。\n10分以内に入力してください。心当たりがない場合は、このメールを破棄してください。"
	);
	return add_query_arg( 'wbm_2fa', $token, weblock_membership_page_url( 'login' ) );
}

function wbm_handle_login_2fa() {
	$token = isset( $_POST['wbm_2fa_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wbm_2fa_token'] ) ) : '';
	$code  = isset( $_POST['wbm_2fa_code'] ) ? sanitize_text_field( wp_unslash( $_POST['wbm_2fa_code'] ) ) : '';
	$key   = 'wbm_2fa_' . hash( 'sha256', $token );
	$data  = get_transient( $key );
	if ( ! $data ) {
		weblock_membership_redirect( weblock_membership_page_url( 'login' ), array( 'wbm_error' => 'login_failed' ) );
	}
	$data['attempts'] = ( $data['attempts'] ?? 0 ) + 1;
	if ( $data['attempts'] > 5 ) {
		delete_transient( $key );
		weblock_membership_redirect( weblock_membership_page_url( 'login' ), array( 'wbm_error' => 'login_failed' ) );
	}
	set_transient( $key, $data, 10 * MINUTE_IN_SECONDS );
	if ( ! hash_equals( $data['code'], hash( 'sha256', $code ) ) ) {
		weblock_membership_redirect(
			add_query_arg( 'wbm_2fa', $token, weblock_membership_page_url( 'login' ) ),
			array( 'wbm_error' => 'login_failed' )
		);
	}
	delete_transient( $key );
	$user = get_user_by( 'id', $data['user_id'] );
	if ( ! $user ) {
		weblock_membership_redirect( weblock_membership_page_url( 'login' ), array( 'wbm_error' => 'login_failed' ) );
	}
	if ( weblock_membership_setting( 'force_2fa' ) ) {
		update_user_meta( $user->ID, '_wbm_2fa_enabled', 1 );
	}
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, ! empty( $data['remember'] ) );
	do_action( 'wp_login', $user->user_login, $user );
	$target = (string) weblock_membership_setting( 'login_redirect' );
	if ( '' === $target ) {
		$target = '/mypage/';
	}
	if ( 0 !== strpos( $target, 'http' ) ) {
		$target = home_url( $target );
	}
	if ( ! wp_validate_redirect( $target, false ) ) {
		$target = weblock_membership_page_url( 'mypage' );
	}
	weblock_membership_redirect( $target );
}
