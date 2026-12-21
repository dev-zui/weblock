<?php
/**
 * Plugin Name:       WeBlock Image Conversion
 * Plugin URI:        https://weblock.works/
 * Description:       アップロードした画像をWebP / AVIFに自動変換してサイトを高速化。既存画像の一括変換と、ブロックエディタの画像ブロックからの変換にも対応した完全無料の画像変換プラグイン。
 * Update URI:        https://weblock.works
 * Version:           0.0.2
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-image-conversion
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Image Conversion is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_IMAGE_CONVERSION_VERSION', '0.0.2' );
define( 'WEBLOCK_IMAGE_CONVERSION_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_IMAGE_CONVERSION_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_IMAGE_CONVERSION_DIR . 'includes/settings.php';
require_once WEBLOCK_IMAGE_CONVERSION_DIR . 'includes/url-rewrite.php';
require_once WEBLOCK_IMAGE_CONVERSION_DIR . 'includes/converter.php';
require_once WEBLOCK_IMAGE_CONVERSION_DIR . 'includes/original-cleanup.php';
require_once WEBLOCK_IMAGE_CONVERSION_DIR . 'includes/editor.php';

/**
 * Activation: default options.
 */
function weblock_image_conversion_activate() {
	if ( false === get_option( 'weblock_image_conversion_settings' ) ) {
		add_option( 'weblock_image_conversion_settings', weblock_image_conversion_default_settings() );
	}
}
register_activation_hook( __FILE__, 'weblock_image_conversion_activate' );

require_once WEBLOCK_IMAGE_CONVERSION_DIR . 'includes/weblock-update-checker.php';
weblock_image_conversion_update_checker_init( 'image-conversion', __FILE__, WEBLOCK_IMAGE_CONVERSION_VERSION, 'WeBlock Image Conversion' );
