<?php
/**
 * Plugin Name:       WeBlock Membership
 * Plugin URI:        https://weblock.works/
 * Description:       会員登録・ログイン・マイページ・会員限定コンテンツをショートコードで追加できる、シンプルな会員機能プラグイン。
 * Update URI:        https://weblock.works
 * Version:           0.0.3
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-membership
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Membership is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_MEMBERSHIP_VERSION', '0.0.3' );
define( 'WEBLOCK_MEMBERSHIP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_MEMBERSHIP_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_MEMBERSHIP_DIR . 'includes/settings.php';
require_once WEBLOCK_MEMBERSHIP_DIR . 'includes/mypage-settings.php';
require_once WEBLOCK_MEMBERSHIP_DIR . 'includes/handlers.php';
require_once WEBLOCK_MEMBERSHIP_DIR . 'includes/shortcodes.php';
require_once WEBLOCK_MEMBERSHIP_DIR . 'includes/password-reset.php';
require_once WEBLOCK_MEMBERSHIP_DIR . 'includes/access.php';
require_once WEBLOCK_MEMBERSHIP_DIR . 'includes/official-badge.php';

/**
 * Front-end assets. The accent colour is exposed as a CSS variable so any
 * theme can restyle the plugin without editing its stylesheet.
 */
function weblock_membership_assets() {
	wp_enqueue_style(
		'weblock-membership',
		WEBLOCK_MEMBERSHIP_URL . 'assets/css/membership.css',
		array(),
		WEBLOCK_MEMBERSHIP_VERSION
	);
	$accent = weblock_membership_setting( 'accent' );
	if ( $accent ) {
		wp_add_inline_style( 'weblock-membership', ':root{--wbm-accent:' . esc_attr( $accent ) . ';}' );
	}
	wp_enqueue_script(
		'weblock-membership',
		WEBLOCK_MEMBERSHIP_URL . 'assets/js/membership.js',
		array(),
		WEBLOCK_MEMBERSHIP_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'weblock_membership_assets' );

/**
 * Admin assets: shared WeBlock Admin UI + Membership additions.
 * Only on this plugin's settings screen (and the user edit screens,
 * where the official-badge toggle lives).
 *
 * @param string $hook Current admin page hook.
 */
function weblock_membership_admin_assets( $hook ) {
	$is_ours = false !== strpos( (string) $hook, 'weblock-membership' )
		|| in_array( $hook, array( 'profile.php', 'user-edit.php' ), true );
	if ( ! $is_ours ) {
		return;
	}
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_MEMBERSHIP_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_MEMBERSHIP_VERSION
	);
	wp_enqueue_style(
		'weblock-membership-admin',
		WEBLOCK_MEMBERSHIP_URL . 'assets/css/membership-admin.css',
		array( 'weblock-admin-ui' ),
		WEBLOCK_MEMBERSHIP_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_membership_admin_assets' );

/**
 * Activation: default options + login / register / mypage pages.
 * Existing pages are never overwritten.
 */
function weblock_membership_activate() {
	if ( false === get_option( 'wbm_settings' ) ) {
		add_option( 'wbm_settings', weblock_membership_default_settings() );
	}

	$pages = array(
		'login'    => array( __( 'ログイン', 'weblock-membership' ), '[weblock_login]' ),
		'register' => array( __( '会員登録', 'weblock-membership' ), '[weblock_register]' ),
		'mypage'   => array( __( 'マイページ', 'weblock-membership' ), '[weblock_mypage]' ),
	);
	$page_ids = (array) get_option( 'wbm_page_ids', array() );
	foreach ( $pages as $slug => $page ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page[0],
			'post_name'    => $slug,
			'post_content' => $page[1],
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			$page_ids[ $slug ] = $id;
		}
	}
	update_option( 'wbm_page_ids', $page_ids );
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'weblock_membership_activate' );

function weblock_membership_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'weblock_membership_deactivate' );

/**
 * URL of a plugin page (login / register / mypage), falling back to the slug.
 */
function weblock_membership_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return get_permalink( $page );
	}
	return home_url( '/' . $slug . '/' );
}

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'membership', __FILE__, '0.0.3', 'WeBlock Membership' );
