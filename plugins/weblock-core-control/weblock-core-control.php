<?php
/**
 * Plugin Name:       WeBlock Core Control
 * Plugin URI:        https://weblock.works/
 * Description:       WordPressコア機能の停止（絵文字・oEmbed・不要タグ・アーカイブ無効化など）と、投稿タイプごとのパーマリンク自由化（衝突チェック・旧URLリダイレクト付き）ができる完全無料プラグイン。初期状態では何も変更しません。
 * Update URI:        https://weblock.works
 * Version:           0.0.1
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-core-control
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Core Control is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_CORE_CONTROL_VERSION', '0.0.1' );
define( 'WEBLOCK_CORE_CONTROL_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_CORE_CONTROL_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_CORE_CONTROL_DIR . 'includes/settings.php';

/*
 * Constants that must be defined before WordPress defines its defaults
 * (wp_functionality_constants runs after active plugins are loaded).
 * Only defined when the user explicitly set a value; wp-config.php wins.
 */
$wbcc_settings = weblock_core_control_settings();
if ( '' !== $wbcc_settings['revisions_limit'] && ! defined( 'WP_POST_REVISIONS' ) ) {
	$wbcc_revisions = (int) $wbcc_settings['revisions_limit'];
	if ( 0 === $wbcc_revisions ) {
		define( 'WP_POST_REVISIONS', false );
	} elseif ( $wbcc_revisions < 0 ) {
		define( 'WP_POST_REVISIONS', true );
	} else {
		define( 'WP_POST_REVISIONS', $wbcc_revisions );
	}
}
if ( '' !== $wbcc_settings['autosave_interval'] && ! defined( 'AUTOSAVE_INTERVAL' ) ) {
	define( 'AUTOSAVE_INTERVAL', max( 10, (int) $wbcc_settings['autosave_interval'] ) );
}
unset( $wbcc_settings, $wbcc_revisions );

require_once WEBLOCK_CORE_CONTROL_DIR . 'includes/core-disable.php';
require_once WEBLOCK_CORE_CONTROL_DIR . 'includes/collision.php';
require_once WEBLOCK_CORE_CONTROL_DIR . 'includes/permalink.php';

/**
 * Activation: default options (everything off / unset = stock WordPress).
 */
function weblock_core_control_activate() {
	if ( false === get_option( 'weblock_core_control_settings' ) ) {
		add_option( 'weblock_core_control_settings', weblock_core_control_default_settings() );
	}
}
register_activation_hook( __FILE__, 'weblock_core_control_activate' );

/**
 * Deactivation: drop our rewrite rules so URLs return to stock behaviour.
 */
function weblock_core_control_deactivate() {
	// Rules are still registered in this request, so flushing would re-save
	// them. Deleting the option makes WordPress regenerate stock rules.
	delete_option( 'rewrite_rules' );
}
register_deactivation_hook( __FILE__, 'weblock_core_control_deactivate' );

require_once WEBLOCK_CORE_CONTROL_DIR . 'includes/weblock-update-checker.php';
weblock_core_control_update_checker_init( 'core-control', __FILE__, WEBLOCK_CORE_CONTROL_VERSION, 'WeBlock Core Control' );
