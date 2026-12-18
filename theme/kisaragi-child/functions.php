<?php
/**
 * KISARAGI Child functions.
 *
 * カスタマイズ用のPHPはこのファイルに追加してください。
 * 親テーマ（KISARAGI）の更新で上書きされません。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 子テーマのスタイルシートを読み込む（親テーマの後に読み込まれます）。
 */
function kisaragi_child_enqueue_styles() {
	wp_enqueue_style(
		'kisaragi-child',
		get_stylesheet_uri(),
		array( 'kisaragi-style' ),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'kisaragi_child_enqueue_styles', 20 );
