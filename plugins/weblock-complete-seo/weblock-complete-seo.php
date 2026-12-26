<?php
/**
 * Plugin Name:       WeBlock SEO
 * Plugin URI:        https://weblock.works/
 * Description:       タイトル・メタ・OGP・サイトマップ・パンくず・構造化データ・計測タグ・リダイレクト・404モニターまで、SEOに必要な設定をこれ1つで。完全無料。
 * Update URI:        https://weblock.works
 * Version:           0.0.6
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-complete-seo
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock SEO is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_SEO_VERSION', '0.0.6' );
define( 'WEBLOCK_SEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_SEO_URL', plugin_dir_url( __FILE__ ) );

require_once WEBLOCK_SEO_DIR . 'includes/settings.php';
require_once WEBLOCK_SEO_DIR . 'includes/frontend.php';
require_once WEBLOCK_SEO_DIR . 'includes/meta-box.php';
require_once WEBLOCK_SEO_DIR . 'includes/sitemap.php';
require_once WEBLOCK_SEO_DIR . 'includes/redirects.php';
require_once WEBLOCK_SEO_DIR . 'includes/admin.php';
require_once WEBLOCK_SEO_DIR . 'includes/kisaragi.php';

/**
 * Activation: default options + sitemap rewrite rule.
 */
function weblock_seo_activate() {
	if ( false === get_option( 'wbcs_settings' ) ) {
		add_option( 'wbcs_settings', weblock_seo_defaults() );
	}
	weblock_seo_sitemap_rewrite();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'weblock_seo_activate' );

function weblock_seo_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'weblock_seo_deactivate' );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'complete-seo', __FILE__, '0.0.6', 'WeBlock SEO' );
