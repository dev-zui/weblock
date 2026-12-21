<?php
/**
 * SESERAGI Child functions.
 *
 * カスタマイズはこのファイル（と style.css、template-parts/）に書きます。
 * 親テーマ SESERAGI がアップデートされても、ここは上書きされません。
 *
 * @package SESERAGI_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SESERAGI_CHILD_VERSION', '1.0.0' );

/** Load parent style first, then child style. */
function seseragi_child_enqueue_styles() {
	// Parent style.css is already enqueued by the parent theme as
	// 'seseragi-style' (with customizer CSS variables attached).
	// The child style loads after it so overrides win.
	wp_enqueue_style( 'seseragi-child-style', get_stylesheet_directory_uri() . '/style.css', array( 'seseragi-style' ), SESERAGI_CHILD_VERSION );
}
add_action( 'wp_enqueue_scripts', 'seseragi_child_enqueue_styles' );

/* ============================================================
 * カスタマイズ例1: フックで差し込む（推奨）
 * ファイルをコピーせず、任意の場所に出力を追加できます。
 * ============================================================ */

/*
// ヘッダーの上に告知バーを出す（登録したときだけバーが現れます）
add_action( 'seseragi_header_bar_content', function () {
	echo '<p>年末年始の営業日のお知らせ</p>';
} );

// 投稿本文の前に注意書きを出す
add_action( 'seseragi_before_entry_content', function () {
	if ( is_singular( 'post' ) ) {
		echo '<p class="u-bg-gray u-mb-20" style="padding:12px 16px;border-radius:8px">PRを含みます</p>';
	}
} );

// お問い合わせページだけサイドバーを消す
add_filter( 'seseragi_is_show_sidebar', function ( $show ) {
	if ( is_page( 'contact' ) ) {
		return false;
	}
	return $show;
} );

// 関連記事の見出しを変える
add_filter( 'seseragi_related_title', function () {
	return 'あわせて読みたい';
} );

// 設定を実行時だけ上書きする（DBには保存されません）
add_action( 'wp', function () {
	if ( is_front_page() ) {
		Seseragi::overwrite_setting( 'header_overlay', 1 );
	}
} );
*/

/* ============================================================
 * カスタマイズ例2: テンプレート部品の上書き
 * 親テーマの template-parts/ と同じパスにファイルを置くと、
 * 子テーマ側が優先して読み込まれます。
 * 例: seseragi-child/template-parts/header/logo.php
 *
 * 部品ごとのフックも使えます:
 * - seseragi_pre_get_part__{部品}   部品の直前に出力
 * - seseragi_part_args__{部品}      部品への引数を変更
 * - seseragi_part_path__{部品}      読み込むファイルを差し替え
 * - seseragi_part_cache__{部品}     キャッシュHTMLを返す
 * - seseragi_part__{部品}           出力HTMLを書き換え
 * - seseragi_did_get_part__{部品}   部品の直後に出力
 * ============================================================ */

/* ============================================================
 * 公式サイト用カスタマイズ例（SESERAGI公式サイトの実例）
 * ------------------------------------------------------------
 * 公式サイト自体を子テーマで作り込むためのフック活用例です。
 * 自分のサイトでは不要な部分を消して使ってください。
 * ============================================================ */

/** 公式サイト用JS（スクロール表示アニメーション）を読み込む */
function seseragi_child_enqueue_official_js() {
	wp_enqueue_script(
		'seseragi-child-official',
		get_stylesheet_directory_uri() . '/assets/js/official.js',
		array(),
		SESERAGI_CHILD_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'seseragi_child_enqueue_official_js' );

/**
 * フッターのコピーライト直前に一文を差し込む（フック活用例）。
 * ファイルをコピーせず、seseragi_before_copyright フックで追加しています。
 */
function seseragi_child_official_note() {
	echo '<p class="ssr-official-note">このサイトは、SESERAGIの子テーマ「SESERAGI Child」でカスタマイズしています。親テーマは素のままです。</p>';
}
add_action( 'seseragi_before_copyright', 'seseragi_child_official_note' );
