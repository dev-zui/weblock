<?php
/**
 * Plugin Name:       WeBlock Table of Contents
 * Plugin URI:        https://weblock.works/
 * Description:       投稿・固定ページの見出しから目次を自動生成。自動挿入・ショートコード・ブロック対応、開閉トグルやスクロール追従ハイライト付き。
 * Update URI:        https://weblock.works
 * Version:           1.0.0-dev03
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

define( 'WEBLOCK_TOC_VERSION', '1.0.0-dev03' );
define( 'WEBLOCK_TOC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_TOC_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_TOC_DIR . 'includes/settings.php';
require_once WEBLOCK_TOC_DIR . 'includes/toc.php';
require_once WEBLOCK_TOC_DIR . 'includes/admin.php';

/**
 * Register front-end assets. They are only enqueued when a table of
 * contents is actually rendered on the page. Registration runs on init
 * so the block editor can use the same handles.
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
	wp_register_style(
		'weblock-toc-editor',
		WEBLOCK_TOC_URL . 'assets/css/toc-editor.css',
		array( 'weblock-toc' ),
		WEBLOCK_TOC_VERSION
	);
}
add_action( 'init', 'weblock_toc_register_assets' );

/**
 * Design settings as CSS variables (shared by front end and editor).
 */
function weblock_toc_design_css() {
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
	if ( is_admin_bar_showing() ) {
		// Native anchor jumps must also clear the WP admin bar.
		$css .= '.wbtoc-heading{scroll-margin-top:calc(var(--wbtoc-offset) + 32px)}'
			. '@media (max-width:782px){.wbtoc-heading{scroll-margin-top:calc(var(--wbtoc-offset) + 46px)}}';
	}
	return $css;
}

/**
 * Enqueue assets + design settings as CSS variables (once per request).
 */
function weblock_toc_enqueue_assets() {
	if ( wp_style_is( 'weblock-toc', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_style( 'weblock-toc' );
	wp_enqueue_script( 'weblock-toc' );

	wp_add_inline_style( 'weblock-toc', weblock_toc_design_css() );
}

/**
 * Block editor: load the same TOC design so the block preview matches
 * the front end, with the current design settings applied.
 */
function weblock_toc_editor_assets() {
	wp_enqueue_style( 'weblock-toc' );
	wp_add_inline_style( 'weblock-toc', weblock_toc_design_css() );
	wp_enqueue_style( 'weblock-toc-editor' );
}
add_action( 'enqueue_block_editor_assets', 'weblock_toc_editor_assets' );

/**
 * The block editor canvas is an iframe: styles enqueued for the admin
 * page do not reach it. Pass the design variables through the editor
 * settings so the iframe preview uses the configured colours.
 *
 * @param array $settings Block editor settings.
 * @return array
 */
function weblock_toc_editor_iframe_styles( $settings ) {
	if ( ! isset( $settings['styles'] ) || ! is_array( $settings['styles'] ) ) {
		$settings['styles'] = array();
	}
	$settings['styles'][] = array( 'css' => weblock_toc_design_css() );
	return $settings;
}
add_filter( 'block_editor_settings_all', 'weblock_toc_editor_iframe_styles' );

/**
 * Gutenberg block (dynamic / server-side rendering).
 */
function weblock_toc_register_block() {
	wp_register_script(
		'weblock-toc-block',
		WEBLOCK_TOC_URL . 'assets/js/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
		WEBLOCK_TOC_VERSION,
		true
	);
	register_block_type_from_metadata(
		WEBLOCK_TOC_DIR,
		array(
			'render_callback' => 'weblock_toc_render_block',
			'style'           => 'weblock-toc',
			'editor_style'    => 'weblock-toc-editor',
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
weblock_update_checker_init( 'toc', __FILE__, '1.0.0-dev03', 'WeBlock Table of Contents' );
