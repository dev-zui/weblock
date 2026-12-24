<?php
/**
 * KISARAGI SVGアイコンライブラリ。
 * 線画アイコン（24x24、stroke currentColor、stroke-width 1.8、round cap/join）を
 * テーマ共通で使う。定義は assets/js/blocks.js の ICON_PATHS と一致させること。
 * スマホ固定フッター（カスタマイザー項目方式＋ボタン表示タイプ）の描画もここ。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** アイコン名 => パス（d属性）。既存22種の名前・パスは互換のため不変。 */
function kisaragi_icon_paths() {
	$paths = array(
		'check' => 'M4 12.5l5 5L20 6.5',
		'bolt' => 'M13 2 4.5 13.5H11L9.5 22 19 10h-6.5z',
		'chart' => 'M4 20h16 M7 20v-6 M12 20V5 M17 20v-9',
		'shield' => 'M12 3l7 2.8V11c0 4.8-2.9 8.2-7 10-4.1-1.8-7-5.2-7-10V5.8z M9 11.8l2.2 2.2L15.5 9.5',
		'pen' => 'M4 20l1-4L16.5 4.5a2.12 2.12 0 0 1 3 3L8 19z M14.5 6.5l3 3',
		'camera' => 'M4 8h3l1.5-2.5h7L17 8h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z M12 16.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z',
		'cart' => 'M3 4h2.2L8 16h10.5L21 8H6.5 M10 20.2h.01 M17.5 20.2h.01',
		'heart' => 'M12 20.5S4 15.5 4 9.8A4.6 4.6 0 0 1 12 7a4.6 4.6 0 0 1 8 2.8c0 5.7-8 10.7-8 10.7z',
		'star' => 'M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z',
		'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3.5 2',
		'yen' => 'M6 4l6 7 6-7 M12 11v9 M8.5 14h7 M8.5 17.5h7',
		'users' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M3.5 20c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5 M16 4.6a3.5 3.5 0 0 1 0 6.8 M17.8 15.3c1.7.7 2.8 2.3 3.2 4.7',
		'code' => 'M8.5 6 3 12l5.5 6 M15.5 6 21 12l-5.5 6',
		'layout' => 'M4 4h16v16H4z M4 10h16 M10 10v10',
		'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z M16.5 16.5 21 21',
		'mail' => 'M3 6h18v12H3z M3.5 7l8.5 6 8.5-6',
		'food' => 'M3.5 19h17 M5 19a7 7 0 0 1 14 0 M12 12V9.5 M9.5 8.5h5',
		'calendar' => 'M5 5h14v15H5z M5 10h14 M9 3v4 M15 3v4 M8.5 14h.01 M12 14h.01 M15.5 14h.01',
		'phone' => 'M5 4h4l1.5 4.5L8 10a12 12 0 0 0 6 6l1.5-2.5L20 15v4a2 2 0 0 1-2.2 2A17 17 0 0 1 3 6.2 2 2 0 0 1 5 4z',
		'pin' => 'M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21z M12 13a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
		'sparkle' => 'M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z M19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z',
		'cross' => 'M6 6l12 12 M18 6L6 18',
		'home' => 'M4 11l8-7 8 7 M6.5 9.5V20h11V9.5 M10 20v-5h4v5',
		'menu' => 'M4 7h16 M4 12h16 M4 17h16',
		'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M5 20c.8-3.4 3.4-5 7-5s6.2 1.6 7 5',
		'bell' => 'M6 16v-5a6 6 0 0 1 12 0v5l1.5 3h-15z M10 21a2.2 2.2 0 0 0 4 0',
		'settings' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M12 3v3 M12 18v3 M3 12h3 M18 12h3 M5.6 5.6l2.1 2.1 M16.3 16.3l2.1 2.1 M18.4 5.6l-2.1 2.1 M7.7 16.3l-2.1 2.1',
		'share' => 'M12 15V4 M7.5 8L12 3.5 16.5 8 M5 13v7h14v-7',
		'comment' => 'M4 5h16v11H9l-5 4z M8 9h8 M8 12.5h5',
		'tag' => 'M4 4h7l9 9-7 7-9-9z M8 8h.01',
		'folder' => 'M3 6h6l2 3h10v9H3z M3 9h18',
		'file' => 'M7 3h7l4 4v14H7z M14 3v4h4 M10 12h5 M10 16h5',
		'image' => 'M4 5h16v14H4z M4 16l5-5 3 3 3-3 5 5 M9 9h.01',
		'video' => 'M4 6h12v12H4z M16 10.5l5-3v9l-5-3',
		'music' => 'M9 18V6l10-2v11 M9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0z M19 15a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
		'gift' => 'M4 11h16v9H4z M12 11v9 M3 7h18v4H3z M12 7a3 3 0 1 1 3-3c0 2-3 3-3 3z M12 7a3 3 0 1 0-3-3c0 2 3 3 3 3z',
		'percent' => 'M19 5L5 19 M7.5 9.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z M16.5 19.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
		'truck' => 'M3 7h11v9H3z M14 10h4l3 3v3h-7 M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z M17 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
		'store' => 'M4 10l1-5h14l1 5 M4 10a2.8 2.8 0 0 0 5.3 0 2.8 2.8 0 0 0 5.4 0 2.8 2.8 0 0 0 5.3 0 M5.5 12.5V20h13v-7.5 M10 20v-4.5h4V20',
		'briefcase' => 'M4 8h16v11H4z M9 8V5h6v3 M4 13h16 M10 13v2h4v-2',
		'graduation' => 'M12 5L2.5 9.5 12 14l9.5-4.5z M6.5 11.5V16c0 1.7 2.5 3 5.5 3s5.5-1.3 5.5-3v-4.5 M21.5 9.5V15',
		'lock' => 'M6 11h12v9H6z M9 11V8a3 3 0 0 1 6 0v3 M12 15.5h.01',
		'thumbs-up' => 'M3 11h4v10H3z M7 11l4-7c2 0 3.2 1.4 2.8 3.4L13 11h7.2l-1.4 8.2A2 2 0 0 1 16.8 21H7',
		'crown' => 'M3 8l4.5 4L12 5l4.5 7L21 8l-1.8 10H4.8z',
		'trophy' => 'M7 4h10v5a5 5 0 0 1-10 0z M7 5H4a3 3 0 0 0 3.5 3 M17 5h3a3 3 0 0 1-3.5 3 M12 14v3 M8.5 20h7 M10 17h4l.7 3H9.3z',
		'car' => 'M5 15l1.8-5.5A2 2 0 0 1 8.7 8h6.6a2 2 0 0 1 1.9 1.5L19 15 M4 15h16v5h-3 M4 20h3 M7.5 17.8h.01 M16.5 17.8h.01',
		'train' => 'M6 3h12v13H6z M6 11h12 M9 19l-2 2 M15 19l2 2 M9.5 14h.01 M14.5 14h.01',
		'plane' => 'M21 3L10 14 M21 3l-7 18-4-7-7-4z',
		'hotel' => 'M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16 M4 21h16 M10 21v-4h4v4 M9.5 7h.01 M14.5 7h.01 M9.5 11h.01 M14.5 11h.01',
		'restaurant' => 'M7 3v18 M5 3v5 M9 3v5 M5 8h4 M16 3v18 M16 3c2.5 3 2.5 7 0 9',
		'medical' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 8v8 M8 12h8',
		'beauty' => 'M12 9.5c-2-2-2-5 0-6.5 2 1.5 2 4.5 0 6.5z M14.5 12c2-2 5-2 6.5 0-1.5 2-4.5 2-6.5 0z M12 14.5c2 2 2 5 0 6.5-2-1.5-2-4.5 0-6.5z M9.5 12c-2 2-5 2-6.5 0 1.5-2 4.5-2 6.5 0z M12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
		'fitness' => 'M7 8v8 M4 10v4 M17 8v8 M20 10v4 M7 12h10',
		'pet' => 'M12 20c-3 0-5.5-2-5.5-4.5S9 11 12 11s5.5 2 5.5 4.5S15 20 12 20z M5.5 11a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 5.5 11z M9.5 7.5a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 9.5 7.5z M14.5 7.5a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 14.5 7.5z M18.5 11a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 18.5 11z',
		'baby' => 'M12 21a8 8 0 1 0 0-16 8 8 0 0 0 0 16z M10 12h.01 M14 12h.01 M9.5 16a3.5 3.5 0 0 0 5 0 M12 5c.5-1.5 2-2 3.5-1.5',
		'senior' => 'M10 7a2.2 2.2 0 1 0 0-4.4A2.2 2.2 0 0 0 10 7z M10 9v6l-2.5 6 M10 15l3 3v3 M10 11l4 1.5 M18 10v11 M18 10a2 2 0 0 1 4 0',
		'arrow-right' => 'M4 12h15 M14 6l6 6-6 6',
		'arrow-left' => 'M20 12H5 M10 6l-6 6 6 6',
		'arrow-up' => 'M12 20V5 M6 10l6-6 6 6',
		'arrow-down' => 'M12 4v15 M6 14l6 6 6-6',
		'plus' => 'M12 5v14 M5 12h14',
		'minus' => 'M5 12h14',
		'info' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 11v6 M12 7.5h.01',
		'question' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M9.5 9.5A2.6 2.6 0 1 1 12 12.5V14 M12 17.5h.01',
		'warning' => 'M12 4L2.5 20h19z M12 10v5 M12 17.8h.01',
		'download' => 'M12 4v11 M7 10l5 5 5-5 M5 20h14',
		'upload' => 'M12 15V4 M7 9l5-5 5 5 M5 20h14',
		'external' => 'M14 5h5v5 M19 5l-8 8 M19 14v5H5V5h5',
		'box' => 'M4 4h16v16H4z',
		'step' => 'M3 21h4.5v-4.5H12V12h4.5V7.5H21',
		'list' => 'M9 6h11 M9 12h11 M9 18h11 M4.6 6h.01 M4.6 12h.01 M4.6 18h.01',
		'section' => 'M4 4h16v16H4z M4 9.3h16 M4 14.6h16',
		'tabs' => 'M4 20v-8h16v8z M4 12V5h7v7 M13 12V5h7v7',
		'expand' => 'M9 4H4v5 M15 4h5v5 M20 15v5h-5 M4 15v5h5',
		'link' => 'M10.5 13.5a4 4 0 0 0 5.7 0l2.8-2.8a4 4 0 1 0-5.7-5.7l-1.4 1.4 M13.5 10.5a4 4 0 0 0-5.7 0L5 13.3a4 4 0 1 0 5.7 5.7l1.4-1.4',
		'slides' => 'M8.5 8.5H21V21H8.5z M3 15.5V3h12.5',
		'columns' => 'M4 4h16v16H4z M9.3 4v16 M14.6 4v16',
		'grid' => 'M4 4h7v7H4z M13 4h7v7h-7z M4 13h7v7H4z M13 13h7v7h-7z',
		'rss' => 'M5 10.8A9.2 9.2 0 0 1 14.2 20 M5 4a16 16 0 0 1 16 16 M6.6 17.8h.01',
		'quote' => 'M6.8 6.8C5.2 8.3 4.2 10.2 4.2 13.4c0 2 1.2 3.4 3.1 3.4 1.7 0 3-1.3 3-3.1 0-1.8-1.2-3-2.9-3.1l.7-2.2z M16.8 6.8c-1.6 1.5-2.6 3.4-2.6 6.6 0 2 1.2 3.4 3.1 3.4 1.7 0 3-1.3 3-3.1 0-1.8-1.2-3-2.9-3.1l.7-2.2z',
	);
	/**
	 * オリジナルSVGアイコン一覧（名前 => パスd属性）を変更する。追加時はラベルも kisaragi_icon_labels で追加すること。
	 *
	 * @param array $paths アイコン名 => SVGパス。
	 */
	return apply_filters( 'kisaragi_icon_paths', $paths );
}

/** アイコン名 => 日本語ラベル（ピッカー表示用）。 */
function kisaragi_icon_labels() {
	$labels = array(
		'check' => __( 'チェック', 'kisaragi' ),
		'bolt' => __( '稲妻（高速）', 'kisaragi' ),
		'chart' => __( 'グラフ', 'kisaragi' ),
		'shield' => __( '盾（安心）', 'kisaragi' ),
		'pen' => __( 'ペン（編集）', 'kisaragi' ),
		'camera' => __( 'カメラ', 'kisaragi' ),
		'cart' => __( 'カート', 'kisaragi' ),
		'heart' => __( 'ハート', 'kisaragi' ),
		'star' => __( '星', 'kisaragi' ),
		'clock' => __( '時計', 'kisaragi' ),
		'yen' => __( '円（料金）', 'kisaragi' ),
		'users' => __( 'ユーザー（複数）', 'kisaragi' ),
		'code' => __( 'コード', 'kisaragi' ),
		'layout' => __( 'レイアウト', 'kisaragi' ),
		'search' => __( '検索', 'kisaragi' ),
		'mail' => __( 'メール', 'kisaragi' ),
		'food' => __( '飲食', 'kisaragi' ),
		'calendar' => __( 'カレンダー', 'kisaragi' ),
		'phone' => __( '電話', 'kisaragi' ),
		'pin' => __( '地図ピン', 'kisaragi' ),
		'sparkle' => __( 'きらめき', 'kisaragi' ),
		'cross' => __( 'バツ', 'kisaragi' ),
		'home' => __( 'ホーム', 'kisaragi' ),
		'menu' => __( 'メニュー', 'kisaragi' ),
		'user' => __( 'ユーザー', 'kisaragi' ),
		'bell' => __( 'ベル（お知らせ）', 'kisaragi' ),
		'settings' => __( '設定', 'kisaragi' ),
		'share' => __( '共有', 'kisaragi' ),
		'comment' => __( 'コメント', 'kisaragi' ),
		'tag' => __( 'タグ', 'kisaragi' ),
		'folder' => __( 'フォルダ', 'kisaragi' ),
		'file' => __( 'ファイル', 'kisaragi' ),
		'image' => __( '画像', 'kisaragi' ),
		'video' => __( '動画', 'kisaragi' ),
		'music' => __( '音楽', 'kisaragi' ),
		'gift' => __( 'ギフト', 'kisaragi' ),
		'percent' => __( 'パーセント', 'kisaragi' ),
		'truck' => __( '配送', 'kisaragi' ),
		'store' => __( '店舗', 'kisaragi' ),
		'briefcase' => __( '仕事', 'kisaragi' ),
		'graduation' => __( '学び', 'kisaragi' ),
		'lock' => __( '施錠', 'kisaragi' ),
		'thumbs-up' => __( 'いいね', 'kisaragi' ),
		'crown' => __( '王冠', 'kisaragi' ),
		'trophy' => __( 'トロフィー', 'kisaragi' ),
		'car' => __( '車', 'kisaragi' ),
		'train' => __( '電車', 'kisaragi' ),
		'plane' => __( '飛行機', 'kisaragi' ),
		'hotel' => __( 'ホテル', 'kisaragi' ),
		'restaurant' => __( 'レストラン', 'kisaragi' ),
		'medical' => __( '医療', 'kisaragi' ),
		'beauty' => __( '美容', 'kisaragi' ),
		'fitness' => __( 'フィットネス', 'kisaragi' ),
		'pet' => __( 'ペット', 'kisaragi' ),
		'baby' => __( 'ベビー', 'kisaragi' ),
		'senior' => __( 'シニア', 'kisaragi' ),
		'arrow-right' => __( '右矢印', 'kisaragi' ),
		'arrow-left' => __( '左矢印', 'kisaragi' ),
		'arrow-up' => __( '上矢印', 'kisaragi' ),
		'arrow-down' => __( '下矢印', 'kisaragi' ),
		'plus' => __( 'プラス', 'kisaragi' ),
		'minus' => __( 'マイナス', 'kisaragi' ),
		'info' => __( '情報', 'kisaragi' ),
		'question' => __( '質問', 'kisaragi' ),
		'warning' => __( '注意', 'kisaragi' ),
		'download' => __( 'ダウンロード', 'kisaragi' ),
		'upload' => __( 'アップロード', 'kisaragi' ),
		'external' => __( '外部リンク', 'kisaragi' ),
		'box' => __( 'ボックス', 'kisaragi' ),
		'step' => __( 'ステップ', 'kisaragi' ),
		'list' => __( 'リスト', 'kisaragi' ),
		'section' => __( 'セクション', 'kisaragi' ),
		'tabs' => __( 'タブ', 'kisaragi' ),
		'expand' => __( '拡大', 'kisaragi' ),
		'link' => __( 'リンク', 'kisaragi' ),
		'slides' => __( 'スライド', 'kisaragi' ),
		'columns' => __( 'カラム', 'kisaragi' ),
		'grid' => __( 'グリッド', 'kisaragi' ),
		'rss' => __( 'RSS', 'kisaragi' ),
		'quote' => __( '引用', 'kisaragi' ),
	);
	/**
	 * アイコン名 => 日本語ラベル一覧を変更する。
	 *
	 * @param array $labels アイコン名 => ラベル。
	 */
	return apply_filters( 'kisaragi_icon_labels', $labels );
}

/**
 * アイコンSVGを返す。
 *
 * @param string $name  アイコン名（未定義なら check にフォールバック）。
 * @param string $class 追加クラス。
 * @param string $color アイコン色（hex。空なら currentColor を継承）。
 */
function kisaragi_icon_svg( $name, $class = '', $color = '' ) {
	$paths = kisaragi_icon_paths();
	if ( ! isset( $paths[ $name ] ) ) {
		$name = 'check';
	}
	$color = $color ? sanitize_hex_color( $color ) : '';
	$style = $color ? ' style="color:' . esc_attr( $color ) . '"' : '';
	$svg   = '<svg class="ksg-icon' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"' . $style . '><path d="' . esc_attr( $paths[ $name ] ) . '"/></svg>';
	/**
	 * アイコンSVGのHTMLを変更する。
	 *
	 * @param string $svg   SVG HTML。
	 * @param string $name  アイコン名。
	 * @param string $class 追加クラス。
	 * @param string $color アイコン色。
	 */
	return apply_filters( 'kisaragi_icon_svg', $svg, $name, $class, $color );
}

/**
 * 外部アイコン（カスタムSVGコード）を安全化する。
 * script / foreignObject / style 等の危険要素と on* 属性、
 * javascript: 等の危険な href を除去したうえで wp_kses を通す。
 */
function kisaragi_sanitize_svg( $svg ) {
	$svg = (string) $svg;
	if ( false === stripos( $svg, '<svg' ) ) {
		return '';
	}
	// 危険要素を中身ごと除去。
	$svg = preg_replace( '#<(script|foreignObject|iframe|object|embed|link|meta|style|animate|set)\b[^>]*>.*?</\1\s*>#is', '', $svg );
	$svg = preg_replace( '#<(script|foreignObject|iframe|object|embed|link|meta|style|animate|set)\b[^>]*/>#is', '', $svg );
	// イベントハンドラ属性を除去。
	$svg = preg_replace( '/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg );
	// 危険な href / xlink:href を除去（http/https・#・相対のみ許可）。
	$svg = preg_replace_callback(
		'/\s(xlink:href|href)\s*=\s*("([^"]*)"|\'([^\']*)\')/i',
		function ( $m ) {
			$url = isset( $m[3] ) && '' !== $m[3] ? $m[3] : ( isset( $m[4] ) ? $m[4] : '' );
			$url = trim( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) );
			if ( preg_match( '#^(https?:)?//#i', $url ) || 0 === strpos( $url, '#' ) || 0 === strpos( $url, '/' ) ) {
				return $m[0];
			}
			return '';
		},
		$svg
	);
	$common = array(
		'class'           => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'stroke-dasharray' => true,
		'opacity'         => true,
		'transform'       => true,
	);
	$allowed = array(
		'svg'      => array_merge( $common, array( 'viewbox' => true, 'width' => true, 'height' => true, 'xmlns' => true, 'aria-hidden' => true, 'focusable' => true, 'role' => true ) ),
		'path'     => array_merge( $common, array( 'd' => true, 'fill-rule' => true, 'clip-rule' => true ) ),
		'circle'   => array_merge( $common, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
		'ellipse'  => array_merge( $common, array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ) ),
		'rect'     => array_merge( $common, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ) ),
		'line'     => array_merge( $common, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
		'polyline' => array_merge( $common, array( 'points' => true ) ),
		'polygon'  => array_merge( $common, array( 'points' => true ) ),
		'g'        => $common,
		'defs'     => array(),
		'title'    => array(),
		'desc'     => array(),
	);
	$svg = wp_kses( $svg, $allowed );
	return false !== stripos( $svg, '<svg' ) ? trim( $svg ) : '';
}

/**
 * 外部アイコン入力（カスタムSVGコード or 画像URL）のサニタイズ。
 * SVGコードは安全化、URLは esc_url_raw、それ以外は空。
 */
function kisaragi_sanitize_icon_custom( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( false !== stripos( $value, '<svg' ) ) {
		return kisaragi_sanitize_svg( $value );
	}
	return esc_url_raw( $value );
}

/**
 * アイコンHTMLを返す（外部アイコン優先、次にライブラリアイコン）。
 *
 * @param string $icon   ライブラリアイコン名（空可）。
 * @param string $custom カスタムSVGコード or 画像URL（空可）。
 * @param string $color  アイコン色（hex、空可）。
 * @param string $class  ラッパー追加クラス。
 * @return string アイコンが無ければ空文字。
 */
function kisaragi_icon_html( $icon, $custom = '', $color = '', $class = '' ) {
	$custom = trim( (string) $custom );
	$color  = $color ? sanitize_hex_color( $color ) : '';
	$style  = $color ? ' style="color:' . esc_attr( $color ) . '"' : '';
	$wrap   = 'ksg-icon-wrap' . ( $class ? ' ' . $class : '' );
	$html = '';
	if ( '' !== $custom ) {
		if ( false !== stripos( $custom, '<svg' ) ) {
			$svg = kisaragi_sanitize_svg( $custom );
			if ( '' !== $svg ) {
				$html = '<span class="' . esc_attr( $wrap ) . ' is-custom"' . $style . ' aria-hidden="true">' . $svg . '</span>';
			}
		} else {
			$url = esc_url( $custom );
			if ( $url ) {
				$html = '<span class="' . esc_attr( $wrap ) . ' is-image" aria-hidden="true"><img src="' . $url . '" alt="" loading="lazy"></span>';
			}
		}
	}
	if ( '' === $html ) {
		$paths = kisaragi_icon_paths();
		if ( $icon && isset( $paths[ $icon ] ) ) {
			$html = '<span class="' . esc_attr( $wrap ) . '"' . $style . ' aria-hidden="true">' . kisaragi_icon_svg( $icon ) . '</span>';
		}
	}
	/**
	 * アイコンHTML（ラッパー込み）を変更する。
	 *
	 * @param string $html   HTML（無ければ空文字）。
	 * @param string $icon   ライブラリアイコン名。
	 * @param string $custom カスタムSVG／画像URL。
	 * @param string $color  アイコン色。
	 * @param string $class  ラッパー追加クラス。
	 */
	return apply_filters( 'kisaragi_icon_html', $html, $icon, $custom, $color, $class );
}

/* -------------------------------------------------------------------------
 * スマホ固定フッター（カスタマイザー項目1〜5＋ボタン表示タイプ）
 * カスタマイザー項目が設定されていれば優先表示し、未設定なら
 * 従来のメニュー位置 mobile-fixed の割当表示にフォールバックする。
 * ---------------------------------------------------------------------- */

/** 表示タイプ（menu / button1 / button2-50 / button2-70 / button2-30）。 */
function kisaragi_mobile_fixed_type() {
	$type = (string) kisaragi_mod( 'mobile_fixed_type' );
	$type = in_array( $type, array( 'menu', 'button1', 'button2-50', 'button2-70', 'button2-30' ), true ) ? $type : 'menu';
	/**
	 * スマホ固定フッターの表示タイプを変更する。
	 *
	 * @param string $type menu / button1 / button2-50 / button2-70 / button2-30。
	 */
	return apply_filters( 'kisaragi_mobile_fixed_type', $type );
}

/**
 * カスタマイザー設定の項目一覧（ラベルがあるものだけ）。
 * ボタン型では項目1（と項目2）だけを使う。
 */
function kisaragi_mobile_fixed_items() {
	$type  = kisaragi_mobile_fixed_type();
	$max   = 'menu' === $type ? 5 : ( 'button1' === $type ? 1 : 2 );
	$items = array();
	for ( $i = 1; $i <= $max; $i++ ) {
		$label = trim( (string) kisaragi_mod( 'mobile_fixed_item' . $i . '_label' ) );
		if ( '' === $label ) {
			continue;
		}
		$items[] = array(
			'label'  => $label,
			'url'    => (string) kisaragi_mod( 'mobile_fixed_item' . $i . '_url' ),
			'icon'   => (string) kisaragi_mod( 'mobile_fixed_item' . $i . '_icon' ),
			'color'  => (string) kisaragi_mod( 'mobile_fixed_item' . $i . '_icon_color' ),
			'custom' => (string) kisaragi_mod( 'mobile_fixed_item' . $i . '_icon_custom' ),
			'bg'     => (string) kisaragi_mod( 'mobile_fixed_item' . $i . '_bg' ),
			'text'   => (string) kisaragi_mod( 'mobile_fixed_item' . $i . '_text' ),
		);
	}
	/**
	 * スマホ固定フッターの項目一覧を変更する。
	 *
	 * @param array  $items array( array( 'label','url','icon','color','custom','bg','text' ) )。
	 * @param string $type  表示タイプ。
	 */
	return apply_filters( 'kisaragi_mobile_fixed_items', $items, $type );
}

/** スマホ固定フッターを表示するか（表示ON＋項目 or メニュー割当あり）。 */
function kisaragi_has_mobile_fixed() {
	$has = (bool) kisaragi_mod( 'mobile_fixed_show' ) && ( ! empty( kisaragi_mobile_fixed_items() ) || has_nav_menu( 'mobile-fixed' ) );
	/**
	 * スマホ固定フッターを表示するか変更する。
	 *
	 * @param bool $has 表示する場合はtrue。
	 */
	return (bool) apply_filters( 'kisaragi_show_mobile_fixed', $has );
}

/** スマホ固定フッターを「スクロールで表示」にするか（記事設定の上書き＞カスタマイザー）。 */
function kisaragi_mobile_fixed_scroll_enabled() {
	$enabled = (bool) kisaragi_mod( 'mobile_fixed_scroll' );
	if ( is_singular() ) {
		$mode = (string) get_post_meta( get_queried_object_id(), '_ksg_mobile_fixed_mode', true );
		if ( 'scroll' === $mode ) {
			$enabled = true;
		} elseif ( 'always' === $mode ) {
			$enabled = false;
		}
	}
	/**
	 * スマホ固定フッターをスクロールで表示するか変更する。
	 *
	 * @param bool $enabled スクロールで表示する場合は true。
	 */
	return (bool) apply_filters( 'kisaragi_mobile_fixed_scroll', $enabled );
}

/**
 * スマホ固定フッターを描画する（footer.php とLPテンプレート共通）。
 * LPテンプレート（ヘッダー・フッターなし）でもボタン表示が出るよう、
 * フッターとは独立した描画にしている。
 */
function kisaragi_render_mobile_fixed() {
	if ( ! kisaragi_has_mobile_fixed() ) {
		return;
	}
	$type  = kisaragi_mobile_fixed_type();
	$items = kisaragi_mobile_fixed_items();
	/**
	 * スマホ固定フッター本体（nav要素）の直前に出力する。
	 *
	 * @param string $type 表示タイプ。
	 */
	do_action( 'kisaragi_before_mobile_fixed_nav', $type );
	?>
	<nav class="ksg-mobile-fixed is-type-<?php echo esc_attr( $type ); ?>" aria-label="<?php esc_attr_e( 'スマホ固定フッターメニュー', 'kisaragi' ); ?>">
		<?php if ( $items ) : ?>
			<ul class="ksg-mobile-fixed__list">
				<?php foreach ( $items as $item ) : ?>
					<?php
					$icon_html = kisaragi_icon_html( $item['icon'], $item['custom'], $item['color'], 'ksg-mobile-fixed__icon' );
					$style     = '';
					if ( 'menu' !== $type ) {
						$bg   = $item['bg'] ? sanitize_hex_color( $item['bg'] ) : '';
						$text = $item['text'] ? sanitize_hex_color( $item['text'] ) : '';
						if ( $bg ) {
							$style .= 'background:' . $bg . ';';
						}
						if ( $text ) {
							$style .= 'color:' . $text . ';';
						}
					}
					?>
					<li class="<?php echo $icon_html ? 'ksg-has-icon' : ''; ?>">
						<a href="<?php echo esc_url( $item['url'] ? $item['url'] : '#' ); ?>"<?php echo $style ? ' style="' . esc_attr( $style ) . '"' : ''; ?>>
							<?php echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kisaragi_icon_html 内でエスケープ済み。 ?>
							<span class="ksg-mobile-fixed__label"><?php echo esc_html( $item['label'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'mobile-fixed',
				'container'      => false,
				'menu_class'     => 'ksg-mobile-fixed__list',
				'depth'          => 1,
			) );
			?>
		<?php endif; ?>
	</nav>
	<?php
	/**
	 * スマホ固定フッター本体（nav要素）の直後に出力する。
	 *
	 * @param string $type 表示タイプ。
	 */
	do_action( 'kisaragi_after_mobile_fixed_nav', $type );
}

/* -------------------------------------------------------------------------
 * カスタマイザー用アイコンピッカーコントロール
 * ---------------------------------------------------------------------- */
if ( class_exists( 'WP_Customize_Control' ) ) {
	class Kisaragi_Icon_Picker_Control extends WP_Customize_Control {
		public $type = 'kisaragi-icon-picker';

		public function render_content() {
			$value  = (string) $this->value();
			$labels = kisaragi_icon_labels();
			?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="ksg-icon-picker" data-ksg-icon-picker>
				<div class="ksg-icon-picker__current">
					<span class="ksg-icon-picker__preview" data-ksg-icon-preview>
						<?php echo $value ? kisaragi_icon_html( $value ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- エスケープ済み。 ?>
					</span>
					<span class="ksg-icon-picker__name" data-ksg-icon-name>
						<?php echo esc_html( $value && isset( $labels[ $value ] ) ? $labels[ $value ] : __( 'なし', 'kisaragi' ) ); ?>
					</span>
					<button type="button" class="button" data-ksg-icon-toggle><?php esc_html_e( 'アイコンを選ぶ', 'kisaragi' ); ?></button>
					<button type="button" class="button-link" data-ksg-icon-clear><?php esc_html_e( 'なし', 'kisaragi' ); ?></button>
				</div>
				<div class="ksg-icon-picker__panel" data-ksg-icon-panel hidden>
					<input type="search" class="ksg-icon-picker__search" data-ksg-icon-search placeholder="<?php esc_attr_e( 'アイコンを検索（例: 電話、home）', 'kisaragi' ); ?>">
					<div class="ksg-icon-picker__grid" data-ksg-icon-grid>
						<?php foreach ( $labels as $name => $label ) : ?>
							<button type="button" class="ksg-icon-picker__item<?php echo $value === $name ? ' is-selected' : ''; ?>"
								data-ksg-icon-value="<?php echo esc_attr( $name ); ?>"
								data-ksg-icon-label="<?php echo esc_attr( $label ); ?>"
								title="<?php echo esc_attr( $label . '（' . $name . '）' ); ?>"
								aria-label="<?php echo esc_attr( $label ); ?>">
								<?php echo kisaragi_icon_svg( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- エスケープ済み。 ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
				<input type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( $value ); ?>" data-ksg-icon-input>
			</div>
			<?php
		}
	}
}


/* -------------------------------------------------------------------------
 * PC追従ボタン（画面右端／左端の縦型タブ、最大3個、PC幅のみ表示）
 * カスタマイザー「PC追従ボタン」セクションで設定。LPテンプレートでも
 * wp_footer 経由で表示される。
 * ---------------------------------------------------------------------- */

/** PC追従ボタンの項目一覧（ラベルがあるものだけ、最大3個）。 */
function kisaragi_side_button_items() {
	$items = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$label = trim( (string) kisaragi_mod( 'side_button_item' . $i . '_label' ) );
		if ( '' === $label ) {
			continue;
		}
		$items[] = array(
			'label'  => $label,
			'url'    => (string) kisaragi_mod( 'side_button_item' . $i . '_url' ),
			'icon'   => (string) kisaragi_mod( 'side_button_item' . $i . '_icon' ),
			'color'  => (string) kisaragi_mod( 'side_button_item' . $i . '_icon_color' ),
			'custom' => (string) kisaragi_mod( 'side_button_item' . $i . '_icon_custom' ),
			'bg'     => (string) kisaragi_mod( 'side_button_item' . $i . '_bg' ),
			'text'   => (string) kisaragi_mod( 'side_button_item' . $i . '_text' ),
		);
	}
	/**
	 * PC追従ボタンの項目一覧を変更する。
	 *
	 * @param array $items array( array( 'label','url','icon','color','custom','bg','text' ) )。
	 */
	return apply_filters( 'kisaragi_side_button_items', $items );
}

/** PC追従ボタンを描画する（表示OFF・項目なしでは何も出さない）。 */
function kisaragi_render_side_buttons() {
	/**
	 * PC追従ボタンを表示するか変更する。
	 *
	 * @param bool $show 表示する場合はtrue。
	 */
	if ( ! apply_filters( 'kisaragi_show_side_buttons', (bool) kisaragi_mod( 'side_button_show' ) ) ) {
		return;
	}
	$items = kisaragi_side_button_items();
	if ( ! $items ) {
		return;
	}
	$position = 'left' === kisaragi_mod( 'side_button_position' ) ? 'left' : 'right';
	$trigger  = 'scroll' === kisaragi_mod( 'side_button_trigger' ) ? 'scroll' : 'always';
	$offset   = max( 0, (int) kisaragi_mod( 'side_button_offset' ) );
	/**
	 * PC追従ボタン本体（nav要素）の直前に出力する。
	 */
	do_action( 'kisaragi_before_side_buttons' );
	?>
	<nav class="ksg-side-buttons is-<?php echo esc_attr( $position ); ?> is-trigger-<?php echo esc_attr( $trigger ); ?>"
		data-ksg-side-buttons data-trigger="<?php echo esc_attr( $trigger ); ?>" data-offset="<?php echo esc_attr( $offset ); ?>"
		aria-label="<?php esc_attr_e( '追従ボタン', 'kisaragi' ); ?>">
		<?php foreach ( $items as $item ) : ?>
			<?php
			$style = '';
			$bg    = $item['bg'] ? sanitize_hex_color( $item['bg'] ) : '';
			$text  = $item['text'] ? sanitize_hex_color( $item['text'] ) : '';
			if ( $bg ) {
				$style .= 'background:' . $bg . ';';
			}
			if ( $text ) {
				$style .= 'color:' . $text . ';';
			}
			$icon_html = kisaragi_icon_html( $item['icon'], $item['custom'], $item['color'], 'ksg-side-buttons__icon' );
			?>
			<a class="ksg-side-buttons__btn" href="<?php echo esc_url( $item['url'] ? $item['url'] : '#' ); ?>"<?php echo $style ? ' style="' . esc_attr( $style ) . '"' : ''; ?>>
				<?php echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- エスケープ済み。 ?>
				<span class="ksg-side-buttons__label"><?php echo esc_html( $item['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
	/**
	 * PC追従ボタン本体（nav要素）の直後に出力する。
	 */
	do_action( 'kisaragi_after_side_buttons' );
}
add_action( 'wp_footer', 'kisaragi_render_side_buttons', 20 );
