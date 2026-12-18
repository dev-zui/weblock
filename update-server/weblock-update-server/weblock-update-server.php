<?php
/**
 * Plugin Name:       WeBlock Update Server
 * Plugin URI:        https://weblock.works/
 * Description:       WeBlockプロダクト（プラグイン・テーマ）の自前自動更新サーバー。内部用プラグインです。
 * Version:           1.0.12
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-update-server
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Update Server is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_US_VERSION', '1.0.3' );
define( 'WEBLOCK_US_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_US_OPTION', 'weblock_update_server_products' );

/**
 * Fixed product list: slug => display name.
 *
 * @return array<string,string>
 */
function weblock_us_products() {
	return array(
		'afiblock'       => 'WeBlock Blocks',
		'forum'          => 'WeBlock Forum',
		'membership'     => 'WeBlock Membership',
		'custom-fields'  => 'WeBlock Custom Field',
		'contact'        => 'WeBlock Contact',
		'complete-seo'   => 'WeBlock SEO',
		'toc'            => 'WeBlock TOC',
		'sitemap'        => 'WeBlock XML Sitemap',
		'search'         => 'WeBlock Search',
		'smtp-mail'      => 'WeBlock SMTP Mail',
		'cookie-setting' => 'WeBlock Cookie Setting',
		'popup-banner'   => 'WeBlock Popup Banner',
		'recruiting'     => 'WeBlock Recruiting',
		'rich-table'     => 'WeBlock Rich Table',
		'kisaragi-theme' => 'KISARAGI（テーマ）',
		'kisaragi-child' => 'KISARAGI Child（子テーマ）',
		'seseragi-theme' => 'SESERAGI（テーマ）',
		'seseragi-child' => 'SESERAGI Child（子テーマ）',
		'contents-sort' => 'WeBlock Content Sort',
		'activity-log' => 'WeBlock Activity Log',
		'backup-migration' => 'WeBlock Backup & Migration',
	);
}

/**
 * Registered update info for all products.
 *
 * @return array<string,array>
 */
function weblock_us_get_all() {
	$data = get_option( WEBLOCK_US_OPTION, array() );
	return is_array( $data ) ? $data : array();
}

/**
 * Registered update info for one product, or null.
 *
 * @param string $slug Product slug.
 * @return array|null
 */
function weblock_us_get( $slug ) {
	$all = weblock_us_get_all();
	return isset( $all[ $slug ] ) && is_array( $all[ $slug ] ) ? $all[ $slug ] : null;
}

require_once WEBLOCK_US_DIR . 'includes/admin.php';
require_once WEBLOCK_US_DIR . 'includes/rest.php';
