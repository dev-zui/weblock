<?php
/**
 * Plugin Name:       WeBlock File Manager
 * Plugin URI:        https://weblock.works/products/file-manager/
 * Description:       WordPressのファイルとデータベースを管理画面から操作できるファイルマネージャーです。ファイルの閲覧・編集・アップロード・zip圧縮/解凍と、データベースのテーブル閲覧・編集・SQL実行に対応します。危険な操作は初期状態で無効化され、設定で明示的に有効化したときだけ使えます。
 * Version:           0.0.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-file-manager
 * Update URI:        https://weblock.works
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_FILE_MANAGER_VERSION', '0.0.2' );
define( 'WEBLOCK_FILE_MANAGER_FILE', __FILE__ );
define( 'WEBLOCK_FILE_MANAGER_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_FILE_MANAGER_URL', plugin_dir_url( __FILE__ ) );
define( 'WEBLOCK_FILE_MANAGER_SLUG', 'weblock-file-manager' );

require_once WEBLOCK_FILE_MANAGER_DIR . 'includes/helpers.php';
require_once WEBLOCK_FILE_MANAGER_DIR . 'includes/files.php';
require_once WEBLOCK_FILE_MANAGER_DIR . 'includes/database.php';
require_once WEBLOCK_FILE_MANAGER_DIR . 'includes/admin.php';
require_once WEBLOCK_FILE_MANAGER_DIR . 'includes/weblock-update-checker.php';
weblock_file_manager_update_checker_init( 'file-manager', __FILE__, WEBLOCK_FILE_MANAGER_VERSION, 'WeBlock File Manager' );
