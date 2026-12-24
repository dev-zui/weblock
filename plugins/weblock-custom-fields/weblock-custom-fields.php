<?php
/**
 * Plugin Name:       WeBlock Custom Fields
 * Plugin URI:        https://weblock.works/
 * Description:       カスタムフィールドを簡単に作れるプラグイン。リピーター・フレキシブルコンテンツ・ギャラリー・設定ページ・クローン・関係フィールドまで全て無料。よく使われる取得関数と互換性があり、他のカスタムフィールドプラグインからの移行にも対応。
 * Update URI:        https://weblock.works
 * Version:           0.0.16
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-custom-fields
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Custom Fields is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_CF_VERSION', '0.0.16' );
define( 'WEBLOCK_CF_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_CF_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_CF_DIR . 'includes/core.php';
require_once WEBLOCK_CF_DIR . 'includes/settings.php';
require_once WEBLOCK_CF_DIR . 'includes/render.php';
require_once WEBLOCK_CF_DIR . 'includes/admin.php';
require_once WEBLOCK_CF_DIR . 'includes/import.php';
require_once WEBLOCK_CF_DIR . 'includes/api.php';
require_once WEBLOCK_CF_DIR . 'includes/post-types.php';
require_once WEBLOCK_CF_DIR . 'includes/icon-picker.php';
require_once WEBLOCK_CF_DIR . 'includes/local-json.php';
require_once WEBLOCK_CF_DIR . 'includes/blocks.php';

/**
 * Admin assets (builder, metabox, options pages).
 *
 * @param string $hook Current admin page hook.
 */
function weblock_cf_admin_assets( $hook ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$is_ours = false !== strpos( (string) $hook, 'weblock-cf' )
		|| false !== strpos( (string) $hook, 'wbcf-' )
		|| in_array( $hook, array( 'post.php', 'post-new.php' ), true );
	if ( ! $is_ours ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'dashicons' );
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_CF_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_CF_VERSION
	);
	wp_enqueue_style(
		'weblock-custom-fields',
		WEBLOCK_CF_URL . 'assets/css/custom-fields.css',
		array( 'weblock-admin-ui' ),
		WEBLOCK_CF_VERSION
	);
	wp_enqueue_script(
		'weblock-custom-fields',
		WEBLOCK_CF_URL . 'assets/js/custom-fields.js',
		array( 'jquery', 'wp-color-picker' ),
		WEBLOCK_CF_VERSION,
		true
	);
	wp_enqueue_script(
		'weblock-custom-fields-icon-picker',
		WEBLOCK_CF_URL . 'assets/js/icon-picker.js',
		array(),
		WEBLOCK_CF_VERSION,
		true
	);
	wp_localize_script(
		'weblock-custom-fields',
		'wbcfL10n',
		array(
			'addRow'       => __( '行を追加', 'weblock-custom-fields' ),
			'removeRow'    => __( '削除', 'weblock-custom-fields' ),
			'selectImage'  => __( '画像を選択', 'weblock-custom-fields' ),
			'selectFile'   => __( 'ファイルを選択', 'weblock-custom-fields' ),
			'selectImages' => __( '画像を選択（複数可）', 'weblock-custom-fields' ),
			'confirmDel'   => __( '削除しますか？', 'weblock-custom-fields' ),
		)
	);
	unset( $screen );
}
add_action( 'admin_enqueue_scripts', 'weblock_cf_admin_assets' );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'custom-fields', __FILE__, '0.0.16', 'WeBlock Custom Fields' );
