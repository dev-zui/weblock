<?php
/**
 * Plugin Name:       WeBlock Site Search
 * Plugin URI:        https://weblock.works/
 * Description:       キーワード・タクソノミー・カスタムフィールド・期間で絞り込める検索フォームをブロック／ショートコードで設置できます。
 * Update URI:        https://weblock.works
 * Version:           0.0.4
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-search
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Site Search is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_SEARCH_VERSION', '0.0.4' );
define( 'WEBLOCK_SEARCH_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_SEARCH_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_SEARCH_DIR . 'includes/search.php';
require_once WEBLOCK_SEARCH_DIR . 'includes/settings.php';

/**
 * Register front-end assets. Enqueued only when a search form renders.
 */
function weblock_search_register_assets() {
	wp_register_style(
		'weblock-search',
		WEBLOCK_SEARCH_URL . 'assets/css/search.css',
		array(),
		WEBLOCK_SEARCH_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'weblock_search_register_assets' );

/**
 * Register the dynamic block.
 */
function weblock_search_register_block() {
	wp_register_script(
		'weblock-search-block',
		WEBLOCK_SEARCH_URL . 'assets/js/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		WEBLOCK_SEARCH_VERSION,
		true
	);
	register_block_type_from_metadata(
		WEBLOCK_SEARCH_DIR,
		array( 'render_callback' => 'weblock_search_render' )
	);
}
add_action( 'init', 'weblock_search_register_block' );

/**
 * Shortcode: [weblock_search post_type="wb_plugin" meta_key="_wb_category"]
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function weblock_search_shortcode( $atts ) {
	return weblock_search_render( is_array( $atts ) ? $atts : array() );
}
add_shortcode( 'weblock_search', 'weblock_search_shortcode' );

/* Self-hosted auto updates from weblock.works. */
require_once WEBLOCK_SEARCH_DIR . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'search', __FILE__, WEBLOCK_SEARCH_VERSION, 'WeBlock Site Search' );
