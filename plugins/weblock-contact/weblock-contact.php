<?php
/**
 * Plugin Name:       WeBlock Contact
 * Plugin URI:        https://weblock.works/
 * Description:       確認画面・自動返信・送信履歴・Turnstile / reCAPTCHA対応のお問い合わせフォームをショートコードで追加できる、完全無料のフォームプラグイン。
 * Update URI:        https://weblock.works
 * Version:           0.0.10
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-contact
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Contact is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_CONTACT_VERSION', '0.0.10' );
define( 'WEBLOCK_CONTACT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_CONTACT_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_CONTACT_DIR . 'includes/core.php';
require_once WEBLOCK_CONTACT_DIR . 'includes/admin.php';
require_once WEBLOCK_CONTACT_DIR . 'includes/entries.php';
require_once WEBLOCK_CONTACT_DIR . 'includes/frontend.php';

/**
 * Activation: default options + a sample contact form (only if none exists).
 */
function weblock_contact_activate() {
	if ( false === get_option( 'weblock_contact_settings' ) ) {
		add_option( 'weblock_contact_settings', weblock_contact_default_settings() );
	}
	weblock_contact_register_types();
	$existing = get_posts(
		array(
			'post_type'      => 'wbc_form',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( ! $existing ) {
		$form_id = wp_insert_post(
			array(
				'post_type'   => 'wbc_form',
				'post_status' => 'publish',
				'post_title'  => __( 'お問い合わせ', 'weblock-contact' ),
			)
		);
		if ( $form_id && ! is_wp_error( $form_id ) ) {
			update_post_meta( $form_id, '_wbc_fields', weblock_contact_default_fields() );
			update_post_meta( $form_id, '_wbc_form_settings', weblock_contact_default_form_settings() );
		}
	}
}
register_activation_hook( __FILE__, 'weblock_contact_activate' );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'contact', __FILE__, '0.0.10', 'WeBlock Contact' );
