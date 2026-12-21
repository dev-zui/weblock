<?php
/**
 * Plugin Name:       WeBlock Backup & Migration
 * Plugin URI:        https://weblock.works/products/backup-migration/
 * Description:       WordPressサイトのバックアップ作成・復元・移行を、ドラッグ不要の簡単操作で行えるプラグインです。データベースとwp-contentを1つのzipにまとめ、自動バックアップのスケジュールにも対応します。
 * Version:           0.0.10
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-backup-migration
 * Update URI:        https://weblock.works
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_BACKUP_MIGRATION_VERSION', '0.0.10' );
define( 'WEBLOCK_BACKUP_MIGRATION_FILE', __FILE__ );
define( 'WEBLOCK_BACKUP_MIGRATION_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_BACKUP_MIGRATION_URL', plugin_dir_url( __FILE__ ) );
define( 'WEBLOCK_BACKUP_MIGRATION_SLUG', 'weblock-backup-migration' );

require_once WEBLOCK_BACKUP_MIGRATION_DIR . 'includes/helpers.php';
require_once WEBLOCK_BACKUP_MIGRATION_DIR . 'includes/backup.php';
require_once WEBLOCK_BACKUP_MIGRATION_DIR . 'includes/restore.php';
require_once WEBLOCK_BACKUP_MIGRATION_DIR . 'includes/admin.php';
require_once WEBLOCK_BACKUP_MIGRATION_DIR . 'includes/weblock-update-checker.php';
weblock_backup_migration_update_checker_init( 'backup-migration', __FILE__, WEBLOCK_BACKUP_MIGRATION_VERSION, 'WeBlock Backup & Migration' );

/**
 * 有効化時: バックアップ保存先を用意し、スケジュールを登録する。
 */
function weblock_backup_migration_activate() {
	weblock_backup_migration_ensure_backup_dir();
	weblock_backup_migration_reschedule();
}
register_activation_hook( __FILE__, 'weblock_backup_migration_activate' );

/**
 * 無効化時: 自動バックアップのスケジュールだけ解除する（バックアップ自体は残す）。
 */
function weblock_backup_migration_deactivate() {
	wp_clear_scheduled_hook( 'weblock_backup_migration_scheduled_backup' );
}
register_deactivation_hook( __FILE__, 'weblock_backup_migration_deactivate' );

/**
 * 毎週・毎月のカスタムスケジュールを追加する。
 *
 * @param array $schedules 既存スケジュール。
 * @return array
 */
function weblock_backup_migration_cron_schedules( $schedules ) {
	if ( ! isset( $schedules['weblock_backup_migration_weekly'] ) ) {
		$schedules['weblock_backup_migration_weekly'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => __( '毎週（WeBlock Backup & Migration）', 'weblock-backup-migration' ),
		);
	}
	if ( ! isset( $schedules['weblock_backup_migration_monthly'] ) ) {
		$schedules['weblock_backup_migration_monthly'] = array(
			'interval' => 30 * DAY_IN_SECONDS,
			'display'  => __( '毎月（WeBlock Backup & Migration）', 'weblock-backup-migration' ),
		);
	}
	return $schedules;
}
add_filter( 'cron_schedules', 'weblock_backup_migration_cron_schedules' );

/**
 * 設定に合わせて自動バックアップを登録し直す。
 */
function weblock_backup_migration_reschedule() {
	wp_clear_scheduled_hook( 'weblock_backup_migration_scheduled_backup' );
	$settings = weblock_backup_migration_settings();
	$map      = array(
		'daily'   => 'daily',
		'weekly'  => 'weblock_backup_migration_weekly',
		'monthly' => 'weblock_backup_migration_monthly',
	);
	if ( isset( $map[ $settings['schedule'] ] ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, $map[ $settings['schedule'] ], 'weblock_backup_migration_scheduled_backup' );
	}
}

/**
 * WP-Cron: 自動バックアップを実行する。
 */
function weblock_backup_migration_run_scheduled_backup() {
	weblock_backup_migration_run_backup_to_completion( 'scheduled' );
}
add_action( 'weblock_backup_migration_scheduled_backup', 'weblock_backup_migration_run_scheduled_backup' );
