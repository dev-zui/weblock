<?php
/**
 * KISARAGI theme functions.
 *
 * ブロックエディタで自由にサイトを作れるWordPressテーマ。
 * 土台（カラー／フォント／ヘッダー／フッター／サイドバー）はカスタマイザー＋ウィジェット、
 * ページの中身はブロックエディタで構築する SWELL方式ハイブリッド。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KISARAGI_VERSION', '1.10.125' );
define( 'KISARAGI_DIR', get_template_directory() );
define( 'KISARAGI_URI', get_template_directory_uri() );

require_once KISARAGI_DIR . '/inc/helpers.php';
require_once KISARAGI_DIR . '/inc/icons.php';
require_once KISARAGI_DIR . '/inc/youtube.php';
require_once KISARAGI_DIR . '/inc/news.php';
require_once KISARAGI_DIR . '/inc/customizer.php';
require_once KISARAGI_DIR . '/inc/blocks.php';
require_once KISARAGI_DIR . '/inc/patterns.php';
require_once KISARAGI_DIR . '/inc/widgets.php';
require_once KISARAGI_DIR . '/inc/metabox.php';
require_once KISARAGI_DIR . '/inc/term-settings.php';
require_once KISARAGI_DIR . '/inc/archive-template.php';
require_once KISARAGI_DIR . '/inc/ads.php';
require_once KISARAGI_DIR . '/inc/performance.php';
require_once KISARAGI_DIR . '/inc/compat.php';
require_once KISARAGI_DIR . '/inc/admin.php';
require_once KISARAGI_DIR . '/inc/maintenance.php';
require_once KISARAGI_DIR . '/inc/author.php';
require_once KISARAGI_DIR . '/inc/schema.php';
require_once KISARAGI_DIR . '/inc/demo.php';
require_once KISARAGI_DIR . '/inc/weblock-update-checker.php';
weblock_theme_update_checker_init( 'kisaragi-theme', 'kisaragi', KISARAGI_VERSION );

/* -------------------------------------------------------------------------
 * Child theme support
 * ---------------------------------------------------------------------- */

/**
 * 子テーマ有効時、カスタマイザー設定（theme_mods）を親テーマからフォールバックで読む。
 * 子テーマ側で保存された値が優先される。
 */
function kisaragi_child_theme_mods_fallback( $value ) {
	$parent_mods = get_option( 'theme_mods_' . get_template(), array() );
	if ( ! is_array( $parent_mods ) || empty( $parent_mods ) ) {
		return $value;
	}
	// pre_option フィルタ内では保存済みの子テーマ mods を直接読む。
	remove_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'kisaragi_child_theme_mods_fallback' );
	$child_mods = get_option( 'theme_mods_' . get_stylesheet(), array() );
	add_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'kisaragi_child_theme_mods_fallback' );
	if ( ! is_array( $child_mods ) ) {
		$child_mods = array();
	}
	return array_merge( $parent_mods, $child_mods );
}
if ( is_child_theme() ) {
	add_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'kisaragi_child_theme_mods_fallback' );
}

/**
 * 子テーマへ切り替えたとき、親テーマのカスタマイザー設定と追加CSSを引き継ぐ。
 * 子テーマ側に既に設定がある場合は上書きしない。
 */
function kisaragi_migrate_settings_to_child( $old_name, $old_theme ) {
	if ( ! is_child_theme() ) {
		return;
	}
	$parent = get_template();
	remove_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'kisaragi_child_theme_mods_fallback' );
	$child_mods = get_option( 'theme_mods_' . get_stylesheet(), array() );
	add_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'kisaragi_child_theme_mods_fallback' );
	if ( ! is_array( $child_mods ) || empty( $child_mods ) ) {
		$parent_mods = get_option( 'theme_mods_' . $parent, array() );
		if ( is_array( $parent_mods ) && ! empty( $parent_mods ) ) {
			update_option( 'theme_mods_' . get_stylesheet(), $parent_mods );
		}
	}
	if ( '' === trim( (string) wp_get_custom_css() ) ) {
		$parent_css = wp_get_custom_css( $parent );
		if ( '' !== trim( (string) $parent_css ) ) {
			wp_update_custom_css_post( $parent_css );
		}
	}
}
add_action( 'after_switch_theme', 'kisaragi_migrate_settings_to_child', 10, 2 );

/* -------------------------------------------------------------------------
 * Theme setup
 * ---------------------------------------------------------------------- */

/**
 * エディタのカラーパレット（カスタマイザーのテーマカラー＋カラーセット登録色）。
 *
 * @return array<int,array{name:string,slug:string,color:string}>
 */
function kisaragi_editor_palette() {
	$palette = array(
		array( 'name' => __( 'メインカラー', 'kisaragi' ), 'slug' => 'ksg-main', 'color' => kisaragi_mod( 'main_color' ) ),
		array( 'name' => __( 'サブカラー', 'kisaragi' ), 'slug' => 'ksg-sub', 'color' => kisaragi_mod( 'sub_color' ) ),
		array( 'name' => __( 'テキスト', 'kisaragi' ), 'slug' => 'ksg-text', 'color' => kisaragi_mod( 'text_color' ) ),
		array( 'name' => __( 'グレー背景', 'kisaragi' ), 'slug' => 'ksg-gray', 'color' => '#f7f7f7' ),
		array( 'name' => __( 'ホワイト', 'kisaragi' ), 'slug' => 'ksg-white', 'color' => '#ffffff' ),
	);
	foreach ( kisaragi_editor_color_set() as $custom_color ) {
		$palette[] = $custom_color;
	}
	/**
	 * エディタのカラーパレット一覧を変更する。
	 *
	 * @param array $palette array( array( 'name'=>名前, 'slug'=>slug, 'color'=>色 ) )。
	 */
	return apply_filters( 'kisaragi_editor_palette', $palette );
}

/**
 * エディタのフォントサイズプリセット（標準5種＋管理画面で登録した追加分）。
 *
 * @return array<int,array{name:string,slug:string,size:int}>
 */
function kisaragi_editor_font_size_presets() {
	$font_sizes = array(
		array( 'name' => __( '小', 'kisaragi' ), 'slug' => 'small', 'size' => 14 ),
		array( 'name' => __( '標準', 'kisaragi' ), 'slug' => 'normal', 'size' => 16 ),
		array( 'name' => __( '中', 'kisaragi' ), 'slug' => 'medium', 'size' => 18 ),
		array( 'name' => __( '大', 'kisaragi' ), 'slug' => 'large', 'size' => 22 ),
		array( 'name' => __( '特大', 'kisaragi' ), 'slug' => 'x-large', 'size' => 30 ),
	);
	foreach ( kisaragi_editor_font_sizes() as $custom_size ) {
		$font_sizes[] = $custom_size;
	}
	/**
	 * エディタのフォントサイズプリセット一覧を変更する。
	 *
	 * @param array $font_sizes array( array( 'name'=>名前, 'slug'=>slug, 'size'=>px ) )。
	 */
	return apply_filters( 'kisaragi_editor_font_size_presets', $font_sizes );
}

/**
 * theme.json のパレット／フォントサイズを動的な登録値で上書きする。
 *
 * theme.json に settings.color.palette があると、add_theme_support(
 * 'editor-color-palette' ) より theme.json が優先され、カスタマイザーの
 * テーマカラーやカラーセット登録色がエディタに出ない。そのため
 * wp_theme_json_data_theme フィルタで theme.json データ自体に
 * パレットとフォントサイズを注入する（プリセットCSS変数・
 * has-*-color クラスもこれで生成される）。
 *
 * @param WP_Theme_JSON_Data $theme_json theme.json データ。
 * @return WP_Theme_JSON_Data
 */
function kisaragi_theme_json_data( $theme_json ) {
	$font_sizes = array();
	foreach ( kisaragi_editor_font_size_presets() as $font_size ) {
		$font_sizes[] = array(
			'name' => $font_size['name'],
			'slug' => $font_size['slug'],
			'size' => (int) $font_size['size'] . 'px',
		);
	}
	$gradients = array();
	foreach ( kisaragi_gradient_presets() as $gradient_preset ) {
		$gradients[] = array(
			'name'     => $gradient_preset['name'],
			'slug'     => $gradient_preset['slug'],
			'gradient' => $gradient_preset['css'],
		);
	}
	$data = array(
		'version'  => 2,
		'settings' => array(
			'color'      => array(
				'palette'   => kisaragi_editor_palette(),
				'gradients' => $gradients,
			),
			'typography' => array(
				'fontSizes' => $font_sizes,
			),
		),
		// カスタマイザーのカラー設定をグローバルスタイルにも反映する
		// （コアボタンの背景・リンク色・引用ボーダーが赤固定にならないように）。
		'styles'   => array(
			'color'    => array(
				'background' => kisaragi_mod( 'bg_color' ),
				'text'       => kisaragi_mod( 'text_color' ),
			),
			'elements' => array(
				'link'   => array(
					'color' => array( 'text' => kisaragi_link_color() ),
				),
				'button' => array(
					'color' => array(
						'background' => kisaragi_mod( 'main_color' ),
						'text'       => '#ffffff',
					),
				),
			),
			'blocks'   => array(
				'core/quote' => array(
					'border' => array(
						'left' => array(
							'color' => kisaragi_mod( 'main_color' ),
							'width' => '3px',
						),
					),
				),
			),
		),
	);
	/**
	 * theme.jsonへ注入するデータ（パレット・フォントサイズ・グローバルスタイル）を変更する。
	 *
	 * @param array $data theme.json形式のデータ。
	 */
	$data = apply_filters( 'kisaragi_theme_json_data', $data );
	return $theme_json->update_with( $data );
}
add_filter( 'wp_theme_json_data_theme', 'kisaragi_theme_json_data' );

function kisaragi_setup() {
	load_theme_textdomain( 'kisaragi', KISARAGI_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'custom-logo', array(
		'height'      => 90,
		'width'       => 490,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'custom-background', array( 'default-color' => 'ffffff' ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'style.css', 'assets/css/editor.css' ) );

	// エディタのカラーパレット／フォントサイズ。theme.json がある場合は
	// kisaragi_theme_json_data() の注入が実効値になるが、互換のため
	// theme support でも同じ値を登録しておく。
	add_theme_support( 'editor-color-palette', kisaragi_editor_palette() );
	add_theme_support( 'editor-font-sizes', kisaragi_editor_font_size_presets() );

	$menus = array(
		'header'       => __( 'ヘッダーメニュー', 'kisaragi' ),
		'footer'       => __( 'フッターメニュー', 'kisaragi' ),
		'drawer'       => __( 'ドロワーメニュー（モバイル）', 'kisaragi' ),
		'topbar'       => __( 'トップバーメニュー', 'kisaragi' ),
		'mobile-fixed' => __( 'スマホ固定フッターメニュー', 'kisaragi' ),
		'pickup'       => __( 'ピックアップバナー（トップページ）', 'kisaragi' ),
	);
	/**
	 * 登録するナビゲーションメニュー位置一覧を変更する。
	 *
	 * @param array $menus 位置slug => ラベル。
	 */
	register_nav_menus( apply_filters( 'kisaragi_nav_menus', $menus ) );

	/**
	 * カード用画像サイズ（幅・高さ・切り抜き）を変更する。
	 *
	 * @param array $size array( 幅, 高さ, 切り抜きbool )。
	 */
	$card_size = apply_filters( 'kisaragi_card_image_size', array( 800, 450, true ) );
	add_image_size( 'kisaragi-card', $card_size[0], $card_size[1], $card_size[2] );
	/**
	 * テーマセットアップ（after_setup_theme）の最後に実行する。
	 */
	do_action( 'kisaragi_after_setup' );
}
add_action( 'after_setup_theme', 'kisaragi_setup' );

/** テーマ有効化時にリライトルールを再生成する（パーマリンク404防止）。 */
function kisaragi_flush_on_switch() {
	flush_rewrite_rules( true );
}
add_action( 'after_switch_theme', 'kisaragi_flush_on_switch' );

/**
 * スクロールバーを除いた実表示幅をCSS変数 --ksg-vw に入れる。
 * alignfull の 100vw はスクロールバー幅を含んで数pxはみ出すため、
 * 幅計算にはこちらを使う（横スクロールバーの根本対策）。
 */
function kisaragi_viewport_width_script() {
	echo '<script>(function(){function s(){document.documentElement.style.setProperty("--ksg-vw",document.documentElement.clientWidth+"px");}s();window.addEventListener("resize",s);})();</script>' . "\n";
}
add_action( 'wp_head', 'kisaragi_viewport_width_script', 1 );

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */
function kisaragi_google_font_url( $key ) {
	$fonts = array(
		'noto-sans'   => 'Noto+Sans+JP:wght@400;500;700;900',
		'zen-kaku'    => 'Zen+Kaku+Gothic+New:wght@500;700;900',
		'mplus-round' => 'M+PLUS+Rounded+1c:wght@400;700;800',
		'shippori'    => 'Shippori+Mincho:wght@500;700;800',
		'noto-serif'  => 'Noto+Serif+JP:wght@400;600;700',
	);
	$url = isset( $fonts[ $key ] ) ? 'https://fonts.googleapis.com/css2?family=' . $fonts[ $key ] . '&display=swap' : '';
	/**
	 * Google Fontsプリセットの読み込みURLを変更する。
	 *
	 * @param string $url   URL（対象外キーは空文字）。
	 * @param string $key   フォントキー。
	 * @param array  $fonts プリセット一覧。
	 */
	return apply_filters( 'kisaragi_google_font_url', $url, $key, $fonts );
}

function kisaragi_assets() {
	$families = array_unique( array( kisaragi_mod( 'body_font' ), kisaragi_mod( 'heading_font' ) ) );
	foreach ( $families as $i => $family ) {
		$url = kisaragi_google_font_url( $family );
		if ( $url ) {
			wp_enqueue_style( 'kisaragi-font-' . $i, $url, array(), null );
		}
	}
	if ( kisaragi_uses_google_custom_font() ) {
		foreach ( kisaragi_google_custom_font_urls() as $i => $url ) {
			wp_enqueue_style( 'kisaragi-font-custom-' . $i, $url, array(), null );
		}
	}
	wp_enqueue_style( 'kisaragi-style', get_template_directory_uri() . '/style.css', array(), KISARAGI_VERSION );
	wp_add_inline_style( 'kisaragi-style', kisaragi_css_vars() . kisaragi_custom_format_css() . kisaragi_editor_box_css() );
	if ( is_child_theme() && '' === trim( (string) wp_get_custom_css() ) ) {
		$parent_css = wp_get_custom_css( get_template() );
		if ( '' !== trim( (string) $parent_css ) ) {
			wp_add_inline_style( 'kisaragi-style', $parent_css );
		}
	}
	wp_enqueue_script( 'kisaragi-main', KISARAGI_URI . '/assets/js/main.js', array(), KISARAGI_VERSION, array(
		'in_footer' => true,
		'strategy'  => 'defer',
	) );
	$config = array(
		'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
		'postListNonce' => wp_create_nonce( 'kisaragi_post_list_more' ),
		'tracking' => kisaragi_tracking_enabled(),
		'prefetch' => (bool) kisaragi_setting( 'speed_prefetch' ),
		'pjax'     => (bool) kisaragi_setting( 'speed_pjax' ) && ! is_customize_preview(),
	);
	/**
	 * フロントJSへ渡す設定（kisaragiConfig）を変更する。
	 *
	 * @param array $config 設定一覧。
	 */
	wp_localize_script( 'kisaragi-main', 'kisaragiConfig', apply_filters( 'kisaragi_js_config', $config ) );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
	/**
	 * テーマのCSS/JS読み込み後に追加アセットを読み込む（wp_enqueue_scripts内）。
	 */
	do_action( 'kisaragi_enqueue_assets' );
}
add_action( 'wp_enqueue_scripts', 'kisaragi_assets' );

/** エディタキャンバスにもカスタマイザーのCSS変数を反映する。 */
function kisaragi_editor_settings( $settings ) {
	$settings['styles'][] = array( 'css' => kisaragi_css_vars() . kisaragi_editor_dynamic_css() . kisaragi_custom_format_css() . kisaragi_editor_box_css() );
	/**
	 * ブロックエディタ設定（block_editor_settings_all）を変更する。
	 *
	 * @param array $settings エディタ設定。
	 */
	return apply_filters( 'kisaragi_editor_settings', $settings );
}

/** ブロックエディタ内でも選択中のGoogle Fonts（プリセット／カスタムコード）を読み込む。 */
function kisaragi_editor_font_styles() {
	$families = array_unique( array( kisaragi_mod( 'body_font' ), kisaragi_mod( 'heading_font' ) ) );
	foreach ( $families as $i => $family ) {
		$url = kisaragi_google_font_url( $family );
		if ( $url ) {
			wp_enqueue_style( 'kisaragi-editor-font-' . $i, $url, array(), null );
		}
	}
	if ( kisaragi_uses_google_custom_font() ) {
		foreach ( kisaragi_google_custom_font_urls() as $i => $url ) {
			wp_enqueue_style( 'kisaragi-editor-font-custom-' . $i, $url, array(), null );
		}
	}
}
add_action( 'enqueue_block_editor_assets', 'kisaragi_editor_font_styles' );
add_filter( 'block_editor_settings_all', 'kisaragi_editor_settings' );

function kisaragi_body_classes( $classes ) {
	$design_preset = kisaragi_mod( 'design_preset' );
	$classes[] = 'ksg-preset-' . ( in_array( $design_preset, array( 'standard', 'corporate', 'minimal', 'magazine', 'landing' ), true ) ? $design_preset : 'standard' );
	for ( $level = 1; $level <= 6; $level++ ) {
		$classes[] = 'ksg-h' . $level . '-' . kisaragi_heading_style_mod( $level );
	}
	$classes[] = 'ksg-sidebar-' . kisaragi_sidebar_position();
	if ( kisaragi_has_mobile_fixed() ) {
		$classes[] = 'ksg-has-mobile-fixed';
		if ( kisaragi_mobile_fixed_scroll_enabled() ) {
			$classes[] = 'ksg-spmenu-scroll';
		}
	}
	if ( kisaragi_setting( 'stop_smooth_scroll' ) ) {
		$classes[] = 'ksg-no-smooth-scroll';
	}
	// 投稿単位の上書き（コンテンツ幅・ヘッダー／フッター非表示）。
	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		$width   = $post_id ? get_post_meta( $post_id, '_ksg_content_width', true ) : '';
		if ( in_array( $width, array( 'wide', 'full' ), true ) ) {
			$classes[] = 'ksg-width-' . $width;
		}
		if ( $post_id && get_post_meta( $post_id, '_ksg_hide_header', true ) ) {
			$classes[] = 'ksg-hide-header';
		}
		if ( $post_id && get_post_meta( $post_id, '_ksg_hide_footer', true ) ) {
			$classes[] = 'ksg-hide-footer';
		}
	}
	/**
	 * KISARAGIが追加するbodyクラス一覧を変更する。
	 *
	 * @param array $classes bodyクラス一覧。
	 */
	return apply_filters( 'kisaragi_body_classes', $classes );
}
add_filter( 'body_class', 'kisaragi_body_classes' );

/** 抜粋の長さ・末尾。 */
function kisaragi_excerpt_length() {
	/**
	 * 抜粋の長さ（文字数）を変更する。
	 *
	 * @param int $length 長さ。
	 */
	return (int) apply_filters( 'kisaragi_excerpt_length', 60 );
}
add_filter( 'excerpt_length', 'kisaragi_excerpt_length' );
function kisaragi_excerpt_more() {
	/**
	 * 抜粋末尾の続き文字を変更する。
	 *
	 * @param string $more 続き文字。
	 */
	return apply_filters( 'kisaragi_excerpt_more', '…' );
}
add_filter( 'excerpt_more', 'kisaragi_excerpt_more' );
