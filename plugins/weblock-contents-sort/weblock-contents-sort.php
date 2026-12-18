<?php
/**
 * Plugin Name:       WeBlock Contents Sort
 * Plugin URI:        https://weblock.works/
 * Description:       投稿・固定ページ・カスタム投稿タイプやカテゴリー・タグなどのタクソノミーの表示順を、管理画面でドラッグ&ドロップして直感的に入れ替えられます。
 * Update URI:        https://weblock.works
 * Version:           0.0.1
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-contents-sort
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Contents Sort is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_CONTENTS_SORT_VERSION', '0.0.1' );
define( 'WEBLOCK_CONTENTS_SORT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_CONTENTS_SORT_URL', plugin_dir_url( __FILE__ ) );

/** 1画面に表示する最大件数。 */
define( 'WEBLOCK_CONTENTS_SORT_MAX_ITEMS', 500 );

require_once WEBLOCK_CONTENTS_SORT_DIR . 'includes/ordering.php';

if ( is_admin() ) {
	require_once WEBLOCK_CONTENTS_SORT_DIR . 'includes/admin.php';
}

require_once WEBLOCK_CONTENTS_SORT_DIR . 'includes/weblock-update-checker.php';
weblock_contents_sort_update_checker_init( 'contents-sort', __FILE__, WEBLOCK_CONTENTS_SORT_VERSION, 'WeBlock Contents Sort' );
