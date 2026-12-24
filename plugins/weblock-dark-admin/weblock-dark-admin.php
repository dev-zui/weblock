<?php
/**
 * Plugin Name:       WeBlock Dark Admin
 * Plugin URI:        https://weblock.works/
 * Description:       WordPressの管理画面をダークテーマにする完全無料プラグイン。管理バーのアイコンからユーザーごとにライト／ダークを切り替えできます。
 * Update URI:        https://weblock.works
 * Version:           0.0.6
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-dark-admin
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Dark Admin is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_DARK_ADMIN_VERSION', '0.0.6') );
define( 'WEBLOCK_DARK_ADMIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_DARK_ADMIN_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_DARK_ADMIN_DIR . 'includes/settings.php';
require_once WEBLOCK_DARK_ADMIN_DIR . 'includes/admin.php';

require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'dark-admin', __FILE__, WEBLOCK_DARK_ADMIN_VERSION, 'WeBlock Dark Admin' );

/**
 * Activation: default options.
 */
function weblock_dark_admin_activate() {
	if ( false === get_option( 'wbda_settings', false ) ) {
		add_option( 'wbda_settings', weblock_dark_admin_default_settings() );
	}
}
register_activation_hook( __FILE__, 'weblock_dark_admin_activate' );
