<?php
/**
 * Plugin Name:       WeBlock Activity Log
 * Plugin URI:        https://weblock.works/
 * Description:       どのユーザーが、いつ、どの環境で、どのデバイスで、何を変えたかを記録する変更履歴・監査ログプラグイン。ログイン、投稿、メディア、コメント、ユーザー、プラグイン・テーマ、設定、メニューなどの変更を専用テーブルに残し、管理画面で検索・CSV出力できます。
 * Update URI:        https://weblock.works
 * Version:           0.0.3
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-activity-log
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Activity Log is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_ACTIVITY_LOG_VERSION', '0.0.3' );
define( 'WEBLOCK_ACTIVITY_LOG_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_ACTIVITY_LOG_URL', plugin_dir_url( __FILE__ ) );
define( 'WEBLOCK_ACTIVITY_LOG_FILE', __FILE__ );

require_once WEBLOCK_ACTIVITY_LOG_DIR . 'includes/logger.php';
require_once WEBLOCK_ACTIVITY_LOG_DIR . 'includes/hooks.php';
require_once WEBLOCK_ACTIVITY_LOG_DIR . 'includes/admin.php';

/**
 * 有効化: テーブル作成、初期設定、自動削除Cronの登録。
 */
function weblock_activity_log_activate() {
	WeBlock_Activity_Log::install();
	WeBlock_Activity_Log::schedule_cleanup();
}
register_activation_hook( __FILE__, 'weblock_activity_log_activate' );

/**
 * 無効化: 自動削除Cronだけ止める。ログテーブルと設定は保持する
 * （監査ログのため、再有効化で履歴を引き継げるようにする）。
 */
function weblock_activity_log_deactivate() {
	WeBlock_Activity_Log::unschedule_cleanup();
}
register_deactivation_hook( __FILE__, 'weblock_activity_log_deactivate' );

/**
 * 初期化: 記録フック、管理画面、Cron、テーブル更新チェック。
 */
function weblock_activity_log_init() {
	WeBlock_Activity_Log_Hooks::register();
	WeBlock_Activity_Log_Admin::register();

	add_action( WeBlock_Activity_Log::CRON_HOOK, array( 'WeBlock_Activity_Log', 'cleanup' ) );

	// 有効化を経ずにファイルだけ差し替えられた場合などに備え、
	// 管理画面アクセス時にテーブル／Cronの不足を補う。
	add_action( 'admin_init', array( 'WeBlock_Activity_Log', 'maybe_install' ) );
}
add_action( 'plugins_loaded', 'weblock_activity_log_init' );

/* WeBlock self-hosted updates */
require_once WEBLOCK_ACTIVITY_LOG_DIR . 'includes/weblock-update-checker.php';
weblock_activity_log_update_checker_init( 'activity-log', __FILE__, WEBLOCK_ACTIVITY_LOG_VERSION, 'WeBlock Activity Log' );
