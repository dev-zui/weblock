<?php
/**
 * Plugin Name:       WeBlock Block Library
 * Plugin URI:        https://weblock.works/
 * Description:       テーマに依存しない設計。料金表・口コミ・比較表・ランキング・FAQ・CTA・ボタン・アイコンボックス・ロゴスライダーのオリジナルブロックを、インストールだけで追加できます。文字はブロック上で直接編集でき、色や文字サイズは右側パネルで設定できます。
 * Update URI:        https://weblock.works
 * Version:           0.0.15
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ephemeral-blocks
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

define( 'EPHEMERAL_BLOCKS_VERSION', '0.0.15' );
define( 'EPHEMERAL_BLOCKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'EPHEMERAL_BLOCKS_URL', plugin_dir_url( __FILE__ ) );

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
function ephemeral_blocks_register_assets() {
	wp_register_script(
		'ephemeral-blocks-editor',
		EPHEMERAL_BLOCKS_URL . 'assets/js/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		EPHEMERAL_BLOCKS_VERSION,
		true
	);

	wp_register_style(
		'ephemeral-blocks',
		EPHEMERAL_BLOCKS_URL . 'assets/css/blocks.css',
		array(),
		EPHEMERAL_BLOCKS_VERSION
	);

	/* Front-end helper for the logo slider only (clones the logo
	 * set so the infinite loop never runs dry). Loaded via the
	 * block's view_script, so pages without the block get no JS. */
	wp_register_script(
		'ephemeral-blocks-logo-slider',
		EPHEMERAL_BLOCKS_URL . 'assets/js/logo-slider.js',
		array(),
		EPHEMERAL_BLOCKS_VERSION,
		true
	);

	wp_register_style(
		'ephemeral-blocks-editor',
		EPHEMERAL_BLOCKS_URL . 'assets/css/editor.css',
		array( 'ephemeral-blocks' ),
		EPHEMERAL_BLOCKS_VERSION
	);

	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'ephemeral-blocks-editor', 'ephemeral-blocks' );
	}
}
add_action( 'init', 'ephemeral_blocks_register_assets' );

/**
 * Internal block names stay ephemeral-blocks/* so content saved by
 * earlier versions (as "Ephemeral Blocks") keeps working.
 *
 * Register every block. All blocks are static (their HTML is saved into
 * post content), so the text stays in the page even if the plugin is
 * later deactivated; only the styling would be lost.
 */
function ephemeral_blocks_register_blocks() {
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
			'editor_script' => 'ephemeral-blocks-editor',
			'editor_style'  => 'ephemeral-blocks-editor',
			'style'         => 'ephemeral-blocks',
		);
		if ( 'logo-slider' === $block ) {
			$args['view_script'] = 'ephemeral-blocks-logo-slider';
		}
		register_block_type( 'ephemeral-blocks/' . $block, $args );
	}
}
add_action( 'init', 'ephemeral_blocks_register_blocks' );

/**
 * Add a dedicated block category so the blocks are easy to find in
 * the inserter, whatever theme is active.
 *
 * @param array $categories Existing block categories.
 * @return array
 */
function ephemeral_blocks_block_category( $categories ) {
	return array_merge(
		$categories,
		array(
			array(
				'slug'  => 'ephemeral-blocks',
				'title' => __( 'WeBlock Block Library', 'ephemeral-blocks' ),
				'icon'  => 'layout',
			),
		)
	);
}
add_filter( 'block_categories_all', 'ephemeral_blocks_block_category' );


/**
 * Successor migration notice.
 *
 * This plugin was superseded by the new "weblock-block-library" folder
 * plugin (v0.1.0+). Show admins where to get the successor, and
 * deactivate this old plugin automatically once the successor is
 * active. Block names and saved content are identical, so nothing is
 * lost by switching.
 */
function ephemeral_blocks_successor_is_active() {
	$active = (array) get_option( 'active_plugins', array() );
	return in_array( 'weblock-block-library/weblock-block-library.php', $active, true );
}

function ephemeral_blocks_successor_notice() {
	if ( ! current_user_can( 'activate_plugins' ) || ephemeral_blocks_successor_is_active() ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'WeBlock Block Library は新しいプラグイン（フォルダ名: weblock-block-library）へ移行しました。ブロック名・保存形式は同一で、既存コンテンツはそのまま引き継がれます。製品ページから後継プラグインをダウンロードして有効化してください。有効化すると、この旧プラグインは自動的に無効化されます。', 'ephemeral-blocks' );
	echo ' <a href="https://weblock.works/products/block-library/" target="_blank" rel="noopener">' . esc_html__( '製品ページを開く', 'ephemeral-blocks' ) . '</a>';
	echo '</p></div>';
}
add_action( 'admin_notices', 'ephemeral_blocks_successor_notice' );

function ephemeral_blocks_successor_deactivate() {
	if ( ephemeral_blocks_successor_is_active() ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
	}
}
add_action( 'admin_init', 'ephemeral_blocks_successor_deactivate' );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'block-library', __FILE__, EPHEMERAL_BLOCKS_VERSION, 'WeBlock Block Library' );
