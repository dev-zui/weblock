<?php
/**
 * Plugin Name:       WeBlock Block Library
 * Plugin URI:        https://weblock.works/
 * Description:       テーマに依存しない設計。料金表・口コミ・比較表・ランキング・FAQ・CTA・ボタン・アイコンボックス・ロゴスライダーのオリジナルブロックを、インストールだけで追加できます。文字はブロック上で直接編集でき、色や文字サイズは右側パネルで設定できます。
 * Update URI:        https://weblock.works
 * Version:           0.1.1
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-block-library
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Block Library is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by the
 * Free Software Foundation, either version 2 of the License, or (at your
 * option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU
 * General Public License for more details.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_BLOCK_LIBRARY_VERSION', '0.1.1' );
define( 'WEBLOCK_BLOCK_LIBRARY_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_BLOCK_LIBRARY_URL', plugin_dir_url( __FILE__ ) );

/*
 * WeBlock common admin UI assets (assets/css/admin-ui.css,
 * assets/weblock-logo.png, assets/weblock-mark.png) are bundled for
 * consistency with the other WeBlock plugins. This plugin has no
 * settings screen, so they are intentionally not enqueued anywhere;
 * hook them up (wb-ui classes + black brand bar) if a screen is added.
 */

/**
 * Register the shared editor script and the front-end / editor styles.
 *
 * No build step and no jQuery: the editor script uses only the packages
 * WordPress itself ships (wp-blocks, wp-element, wp-block-editor,
 * wp-components, wp-i18n), so the plugin works with any theme.
 */
function weblock_block_library_register_assets() {
	wp_register_script(
		'weblock-block-library-editor',
		WEBLOCK_BLOCK_LIBRARY_URL . 'assets/js/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		WEBLOCK_BLOCK_LIBRARY_VERSION,
		true
	);

	wp_register_style(
		'weblock-block-library',
		WEBLOCK_BLOCK_LIBRARY_URL . 'assets/css/blocks.css',
		array(),
		WEBLOCK_BLOCK_LIBRARY_VERSION
	);

	/* Front-end helper for the logo slider only (clones the logo
	 * set so the infinite loop never runs dry). Loaded via the
	 * block's view_script, so pages without the block get no JS. */
	wp_register_script(
		'weblock-block-library-logo-slider',
		WEBLOCK_BLOCK_LIBRARY_URL . 'assets/js/logo-slider.js',
		array(),
		WEBLOCK_BLOCK_LIBRARY_VERSION,
		true
	);

	wp_register_style(
		'weblock-block-library-editor',
		WEBLOCK_BLOCK_LIBRARY_URL . 'assets/css/editor.css',
		array( 'weblock-block-library' ),
		WEBLOCK_BLOCK_LIBRARY_VERSION
	);

	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'weblock-block-library-editor', 'weblock-block-library' );
	}
}
add_action( 'init', 'weblock_block_library_register_assets' );

/**
 * Internal block names stay ephemeral-blocks/* so content saved by
 * earlier versions (as "Ephemeral Blocks") keeps working.
 *
 * Register every block. All blocks are static (their HTML is saved into
 * post content), so the text stays in the page even if the plugin is
 * later deactivated; only the styling would be lost.
 */
function weblock_block_library_register_blocks() {
	$blocks = array(
		'pricing',
		'testimonials',
		'comparison',
		'ranking',
		'faq',
		'cta',
		'button',
		'icon-box',
		'logo-slider',
	);

	foreach ( $blocks as $block ) {
		$args = array(
			'editor_script' => 'weblock-block-library-editor',
			'editor_style'  => 'weblock-block-library-editor',
			'style'         => 'weblock-block-library',
		);
		if ( 'logo-slider' === $block ) {
			$args['view_script'] = 'weblock-block-library-logo-slider';
		}
		register_block_type( 'ephemeral-blocks/' . $block, $args );
	}
}
add_action( 'init', 'weblock_block_library_register_blocks' );

/**
 * Add a dedicated block category so the blocks are easy to find in
 * the inserter, whatever theme is active.
 *
 * @param array $categories Existing block categories.
 * @return array
 */
function weblock_block_library_block_category( $categories ) {
	return array_merge(
		$categories,
		array(
			array(
				'slug'  => 'ephemeral-blocks',
				'title' => __( 'WeBlock Block Library', 'weblock-block-library' ),
				'icon'  => 'layout',
			),
		)
	);
}
add_filter( 'block_categories_all', 'weblock_block_library_block_category' );


/**
 * Successor migration: this plugin replaces the old "ephemeral-blocks"
 * folder plugin. On activation, deactivate the old plugin if it is
 * active. Blocks live in post content (block names are unchanged), so
 * no content migration is needed; this plugin has no settings options.
 */
function weblock_block_library_activate() {
	if ( is_plugin_active( 'ephemeral-blocks/ephemeral-blocks.php' ) ) {
		deactivate_plugins( 'ephemeral-blocks/ephemeral-blocks.php' );
	}
}
register_activation_hook( __FILE__, 'weblock_block_library_activate' );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'block-library', __FILE__, WEBLOCK_BLOCK_LIBRARY_VERSION, 'WeBlock Block Library' );
