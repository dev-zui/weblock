<?php
/**
 * Plugin Name:       WeBlock Table of Contents
 * Plugin URI:        https://weblock.works/
 * Description:       投稿・固定ページの見出しから目次を自動生成。自動挿入・ショートコード・ブロック対応、開閉トグルやスクロール追従ハイライト付き。
 * Update URI:        https://weblock.works
 * Version:           0.0.4
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-toc
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Table of Contents is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_TOC_VERSION', '0.0.4' );
define( 'WEBLOCK_TOC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_TOC_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_TOC_DIR . 'includes/settings.php';
require_once WEBLOCK_TOC_DIR . 'includes/toc.php';
require_once WEBLOCK_TOC_DIR . 'includes/admin.php';

/**
 * Register front-end assets. They are only enqueued when a table of
 * contents is actually rendered on the page.
 */
function weblock_toc_register_assets() {
	wp_register_style(
		'weblock-toc',
		WEBLOCK_TOC_URL . 'assets/css/toc.css',
		array(),
		WEBLOCK_TOC_VERSION
	);
	wp_register_script(
		'weblock-toc',
		WEBLOCK_TOC_URL . 'assets/js/toc.js',
		array(),
		WEBLOCK_TOC_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'weblock_toc_register_assets' );

/**
 * Enqueue assets + design settings as CSS variables (once per request).
 */
function weblock_toc_enqueue_assets() {
	if ( wp_style_is( 'weblock-toc', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_style( 'weblock-toc' );
	wp_enqueue_script( 'weblock-toc' );

	$s   = weblock_toc_settings();
	$css = ':root{--wbtoc-offset:' . (int) $s['header_offset'] . 'px;}'
		. '.wbtoc{'
		. '--wbtoc-accent:' . esc_attr( $s['accent'] ) . ';'
		. '--wbtoc-bg:' . esc_attr( $s['bg_color'] ) . ';'
		. '--wbtoc-radius:' . (int) $s['radius'] . 'px;'
		. '--wbtoc-font-size:' . (int) $s['font_size'] . 'px;'
		. '--wbtoc-indent:' . (int) $s['indent'] . 'px;'
		. '--wbtoc-offset:' . (int) $s['header_offset'] . 'px;'
		. '}';
	wp_add_inline_style( 'weblock-toc', $css );
}

/**
 * Gutenberg block (dynamic / server-side rendering).
 */
function weblock_toc_register_block() {
	wp_register_script(
		'weblock-toc-block',
		WEBLOCK_TOC_URL . 'assets/js/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-i18n' ),
		WEBLOCK_TOC_VERSION,
		true
	);
	register_block_type_from_metadata(
		WEBLOCK_TOC_DIR,
		array(
			'render_callback' => 'weblock_toc_render_block',
		)
	);
}
add_action( 'init', 'weblock_toc_register_block' );

/**
 * Activation: store default settings.
 */
function weblock_toc_activate() {
	if ( false === get_option( 'wbtoc_settings' ) ) {
		add_option( 'wbtoc_settings', weblock_toc_default_settings() );
	}
}
register_activation_hook( __FILE__, 'weblock_toc_activate' );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'toc', __FILE__, '0.0.4', 'WeBlock Table of Contents' );
