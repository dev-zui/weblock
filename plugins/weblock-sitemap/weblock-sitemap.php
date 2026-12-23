<?php
/**
 * Plugin Name:       WeBlock XML Sitemap
 * Plugin URI:        https://weblock.works/
 * Description:       XMLサイトマップ（インデックス＋投稿タイプ別分割）とHTMLサイトマップ（ショートコード・ブロック）を生成。除外・noindex対応、robots.txt連携付き。完全無料。
 * Update URI:        https://weblock.works
 * Version:           1.0.0
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-sitemap
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock XML Sitemap is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_SITEMAP_VERSION', '1.0.0' );
define( 'WEBLOCK_SITEMAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_SITEMAP_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_SITEMAP_DIR . 'includes/settings.php';
require_once WEBLOCK_SITEMAP_DIR . 'includes/xml-sitemap.php';
require_once WEBLOCK_SITEMAP_DIR . 'includes/html-sitemap.php';
require_once WEBLOCK_SITEMAP_DIR . 'includes/admin.php';

/**
 * Register front-end assets. Enqueued only when an HTML sitemap renders.
 */
function weblock_sitemap_register_assets() {
	wp_register_style(
		'weblock-sitemap',
		WEBLOCK_SITEMAP_URL . 'assets/css/sitemap.css',
		array(),
		WEBLOCK_SITEMAP_VERSION
	);
	wp_register_script(
		'weblock-sitemap-block',
		WEBLOCK_SITEMAP_URL . 'assets/js/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
		WEBLOCK_SITEMAP_VERSION,
		true
	);
}
add_action( 'init', 'weblock_sitemap_register_assets' );

/**
 * Register the dynamic HTML sitemap block.
 */
function weblock_sitemap_register_block() {
	register_block_type(
		WEBLOCK_SITEMAP_DIR . 'block.json',
		array( 'render_callback' => 'weblock_sitemap_render_block' )
	);
}
add_action( 'init', 'weblock_sitemap_register_block' );

function weblock_sitemap_activate() {
	if ( false === get_option( 'wbsm_settings' ) ) {
		add_option( 'wbsm_settings', weblock_sitemap_default_settings() );
	}
	weblock_sitemap_add_rewrite_rules();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'weblock_sitemap_activate' );

function weblock_sitemap_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'weblock_sitemap_deactivate' );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'sitemap', __FILE__, WEBLOCK_SITEMAP_VERSION, 'WeBlock XML Sitemap' );
