<?php
/**
 * Access control: keep subscribers out of wp-admin, hide the admin bar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_membership_is_restricted_user() {
	if ( ! weblock_membership_setting( 'restrict_admin' ) || ! is_user_logged_in() ) {
		return false;
	}
	$user = wp_get_current_user();
	return in_array( 'subscriber', (array) $user->roles, true )
		&& ! current_user_can( 'edit_posts' );
}

function weblock_membership_admin_redirect() {
	if ( wp_doing_ajax() || ! is_admin() ) {
		return;
	}
	if ( weblock_membership_is_restricted_user() ) {
		wp_safe_redirect( weblock_membership_page_url( 'mypage' ) );
		exit;
	}
}
add_action( 'admin_init', 'weblock_membership_admin_redirect' );

function weblock_membership_hide_admin_bar( $show ) {
	if ( weblock_membership_is_restricted_user() ) {
		return false;
	}
	return $show;
}
add_filter( 'show_admin_bar', 'weblock_membership_hide_admin_bar' );
