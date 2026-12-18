<?php
/**
 * Customizer: 7 sections, GUI controls only.
 * All values are stored in the single seseragi_settings option.
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field definitions: key => [section, type, label, extra].
 * Types: color, checkbox, number, range, select, text, textarea, image.
 *
 * @return array<string,array>
 */
function seseragi_customizer_fields() {
	$fields = array(
		// Global.
		'color_main'            => array( 'global', 'color', __( 'メインカラー', 'seseragi' ), array( 'description' => __( 'リンクカラーが初期値のままなら、リンク色も追従します。', 'seseragi' ) ) ),
		'color_sub'             => array( 'global', 'color', __( 'サブカラー', 'seseragi' ) ),
		'color_text'            => array( 'global', 'color', __( 'テキストカラー', 'seseragi' ) ),
		'color_link'            => array( 'global', 'color', __( 'リンクカラー', 'seseragi' ), array( 'description' => __( '初期値のままならメインカラーに追従します。変更するとその色が優先されます。', 'seseragi' ) ) ),
		'color_bg'              => array( 'global', 'color', __( '背景カラー', 'seseragi' ) ),
		'color_gray'            => array( 'global', 'color', __( 'グレー背景カラー', 'seseragi' ) ),
		'container_width'       => array( 'global', 'range', __( 'コンテナ幅 (px)', 'seseragi' ), array( 'min' => 960, 'max' => 1600, 'step' => 10 ) ),
		'slim_width'            => array( 'global', 'range', __( 'スリム幅 / 本文幅 (px)', 'seseragi' ), array( 'min' => 560, 'max' => 1000, 'step' => 10 ) ),
		'font_size'             => array( 'global', 'range', __( '本文フォントサイズ (px)', 'seseragi' ), array( 'min' => 14, 'max' => 20, 'step' => 1 ) ),
		'line_height'           => array( 'global', 'select', __( '本文の行間', 'seseragi' ), array( 'choices' => array( '1.6' => '1.6', '1.75' => '1.75', '1.85' => '1.85', '2' => '2.0' ) ) ),
		'smooth_scroll'         => array( 'global', 'checkbox', __( 'スムーススクロール', 'seseragi' ) ),
		'breadcrumbs_pos'       => array( 'global', 'select', __( 'パンくずリストの位置', 'seseragi' ), array( 'choices' => array( 'top' => __( 'コンテンツ上部', 'seseragi' ), 'bottom' => __( 'コンテンツ下部', 'seseragi' ), 'none' => __( '表示しない', 'seseragi' ) ) ) ),
		'breadcrumbs_home_text' => array( 'global', 'text', __( 'パンくずのホーム文言', 'seseragi' ) ),
		'no_image'              => array( 'global', 'image', __( '代替画像 (no-image)', 'seseragi' ) ),
		'js_enabled'            => array( 'global', 'checkbox', __( 'テーマのJavaScriptを有効化（OFFでドロワー等のJS機能を全て停止）', 'seseragi' ) ),
		// Header.
		'header_bg'             => array( 'header', 'color', __( 'ヘッダー背景カラー', 'seseragi' ) ),
		'header_text'           => array( 'header', 'color', __( 'ヘッダーテキストカラー', 'seseragi' ) ),
		'header_sticky'         => array( 'header', 'checkbox', __( 'ヘッダーを追従させる', 'seseragi' ) ),
		'header_overlay'        => array( 'header', 'checkbox', __( 'ヘッダーをコンテンツに重ねる（透明ヘッダー）', 'seseragi' ) ),
		'header_overlay_front'  => array( 'header', 'checkbox', __( '透明ヘッダーはトップページのみ', 'seseragi' ) ),
		'logo_width_pc'         => array( 'header', 'range', __( 'ロゴ幅 PC (px)', 'seseragi' ), array( 'min' => 80, 'max' => 480, 'step' => 5 ) ),
		'logo_width_sp'         => array( 'header', 'range', __( 'ロゴ幅 スマホ (px)', 'seseragi' ), array( 'min' => 60, 'max' => 320, 'step' => 5 ) ),
		'show_tagline'          => array( 'header', 'checkbox', __( 'キャッチフレーズを表示', 'seseragi' ) ),
		'show_search_btn'       => array( 'header', 'checkbox', __( '検索ボタンを表示', 'seseragi' ) ),
		'show_drawer_btn'       => array( 'header', 'checkbox', __( 'ドロワーボタンを表示', 'seseragi' ) ),
		'drawer_side'           => array( 'header', 'select', __( 'ドロワーの開く方向', 'seseragi' ), array( 'choices' => array( 'right' => __( '右から', 'seseragi' ), 'left' => __( '左から', 'seseragi' ) ) ) ),
		'header_border'         => array( 'header', 'checkbox', __( 'ヘッダー下に境界線を表示', 'seseragi' ) ),
		'header_bar_bg'         => array( 'header', 'color', __( 'ヘッダーバー背景カラー', 'seseragi' ) ),
		'header_bar_text'       => array( 'header', 'color', __( 'ヘッダーバーテキストカラー', 'seseragi' ) ),
		// Footer.
		'footer_bg'             => array( 'footer', 'color', __( 'フッター背景カラー', 'seseragi' ) ),
		'footer_text'           => array( 'footer', 'color', __( 'フッターテキストカラー', 'seseragi' ) ),
		'footer_columns'        => array( 'footer', 'select', __( 'フッターウィジェットの列数', 'seseragi' ), array( 'choices' => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4' ) ) ),
		'show_pagetop'          => array( 'footer', 'checkbox', __( 'ページトップボタンを表示', 'seseragi' ) ),
		'copyright'             => array( 'footer', 'text', __( 'コピーライト（空欄で自動生成）', 'seseragi' ) ),
		'show_footer_logo'      => array( 'footer', 'checkbox', __( 'フッターにロゴを表示', 'seseragi' ) ),
		'footer_logo'           => array( 'footer', 'image', __( 'フッターロゴ画像（空欄でサイト名）', 'seseragi' ) ),
		'footer_border'         => array( 'footer', 'checkbox', __( 'フッター上に境界線を表示', 'seseragi' ) ),
		// Sidebar.
		'show_sidebar_top'      => array( 'sidebar', 'checkbox', __( 'トップページにサイドバーを表示', 'seseragi' ) ),
		'show_sidebar_page'     => array( 'sidebar', 'checkbox', __( '固定ページにサイドバーを表示', 'seseragi' ) ),
		'show_sidebar_post'     => array( 'sidebar', 'checkbox', __( '投稿ページにサイドバーを表示', 'seseragi' ) ),
		'show_sidebar_archive'  => array( 'sidebar', 'checkbox', __( 'アーカイブにサイドバーを表示', 'seseragi' ) ),
		'sidebar_position'      => array( 'sidebar', 'select', __( 'サイドバーの位置', 'seseragi' ), array( 'choices' => array( 'right' => __( '右', 'seseragi' ), 'left' => __( '左', 'seseragi' ) ) ) ),
		'sidebar_width'         => array( 'sidebar', 'range', __( 'サイドバー幅 (px)', 'seseragi' ), array( 'min' => 240, 'max' => 420, 'step' => 10 ) ),
		// Post list.
		'list_layout'           => array( 'post_list', 'select', __( '投稿リストのレイアウト', 'seseragi' ), array( 'choices' => array( 'card' => __( 'カード', 'seseragi' ), 'list' => __( 'リスト', 'seseragi' ), 'simple' => __( 'シンプル', 'seseragi' ), 'text' => __( 'テキストのみ', 'seseragi' ) ) ) ),
		'list_columns'          => array( 'post_list', 'select', __( 'カードの列数 (PC)', 'seseragi' ), array( 'choices' => array( '2' => '2', '3' => '3', '4' => '4' ) ) ),
		'excerpt_length'        => array( 'post_list', 'range', __( '抜粋の文字数', 'seseragi' ), array( 'min' => 0, 'max' => 200, 'step' => 5 ) ),
		'show_list_thumb'       => array( 'post_list', 'checkbox', __( 'サムネイルを表示', 'seseragi' ) ),
		'show_list_cat'         => array( 'post_list', 'checkbox', __( 'カテゴリーを表示', 'seseragi' ) ),
		'show_list_date'        => array( 'post_list', 'checkbox', __( '投稿日を表示', 'seseragi' ) ),
		'show_list_modified'    => array( 'post_list', 'checkbox', __( '更新日を表示', 'seseragi' ) ),
		'show_list_author'      => array( 'post_list', 'checkbox', __( '著者を表示', 'seseragi' ) ),
		'show_list_excerpt'     => array( 'post_list', 'checkbox', __( '抜粋を表示', 'seseragi' ) ),
		'thumb_ratio'           => array( 'post_list', 'select', __( 'サムネイルの比率', 'seseragi' ), array( 'choices' => array( '16-9' => '16:9', '4-3' => '4:3', '1-1' => '1:1', '3-2' => '3:2' ) ) ),
		// Single.
		'show_entry_date'       => array( 'single', 'checkbox', __( '投稿日を表示', 'seseragi' ) ),
		'show_entry_modified'   => array( 'single', 'checkbox', __( '更新日を表示', 'seseragi' ) ),
		'show_entry_cat'        => array( 'single', 'checkbox', __( 'カテゴリーを表示', 'seseragi' ) ),
		'show_entry_tag'        => array( 'single', 'checkbox', __( 'タグを表示', 'seseragi' ) ),
		'show_entry_author'     => array( 'single', 'checkbox', __( '著者を表示', 'seseragi' ) ),
		'show_entry_thumb'      => array( 'single', 'checkbox', __( 'アイキャッチを表示', 'seseragi' ) ),
		'show_related'          => array( 'single', 'checkbox', __( '関連記事を表示', 'seseragi' ) ),
		'related_count'         => array( 'single', 'range', __( '関連記事の件数', 'seseragi' ), array( 'min' => 1, 'max' => 12, 'step' => 1 ) ),
		'show_prev_next'        => array( 'single', 'checkbox', __( '前後の記事リンクを表示', 'seseragi' ) ),
		'show_author_box'       => array( 'single', 'checkbox', __( '著者ボックスを表示', 'seseragi' ) ),
		'show_comments'         => array( 'single', 'checkbox', __( 'コメントを表示', 'seseragi' ) ),
		'show_share'            => array( 'single', 'checkbox', __( 'シェアボタンを表示', 'seseragi' ) ),
		// Page.
		'page_title_pos'        => array( 'page', 'select', __( 'タイトルの位置', 'seseragi' ), array( 'choices' => array( 'top' => __( 'コンテンツ上部', 'seseragi' ), 'inner' => __( '本文内', 'seseragi' ), 'none' => __( '表示しない', 'seseragi' ) ) ) ),
		'show_page_thumb'       => array( 'page', 'checkbox', __( 'アイキャッチを表示', 'seseragi' ) ),
		'page_title_align'      => array( 'page', 'select', __( 'タイトルの寄せ', 'seseragi' ), array( 'choices' => array( 'left' => __( '左寄せ', 'seseragi' ), 'center' => __( '中央寄せ', 'seseragi' ) ) ) ),
		'show_page_breadcrumbs' => array( 'page', 'checkbox', __( 'パンくずリストを表示', 'seseragi' ) ),
	);
	/** Filter: seseragi_customizer_fields */
	return apply_filters( 'seseragi_customizer_fields', $fields );
}

/** Sanitize one setting value by field type. */
function seseragi_sanitize_setting( $value, $key ) {
	$fields = seseragi_customizer_fields();
	if ( ! isset( $fields[ $key ] ) ) {
		return $value;
	}
	$type = $fields[ $key ][1];
	switch ( $type ) {
		case 'color':
			$color = sanitize_hex_color( (string) $value );
			return $color ? $color : Seseragi::get_default_setting( $key );
		case 'checkbox':
			return $value ? 1 : 0;
		case 'number':
		case 'range':
			return absint( $value );
		case 'select':
			$choices = isset( $fields[ $key ][3]['choices'] ) ? $fields[ $key ][3]['choices'] : array();
			return isset( $choices[ (string) $value ] ) ? (string) $value : (string) Seseragi::get_default_setting( $key );
		case 'image':
			return esc_url_raw( (string) $value );
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		default:
			return sanitize_text_field( (string) $value );
	}
}

/** Register customizer sections, settings and controls. */
function seseragi_customize_register( $wp_customize ) {
	$sections = array(
		'global'    => __( 'SESERAGI: 全体', 'seseragi' ),
		'header'    => __( 'SESERAGI: ヘッダー', 'seseragi' ),
		'footer'    => __( 'SESERAGI: フッター', 'seseragi' ),
		'sidebar'   => __( 'SESERAGI: サイドバー', 'seseragi' ),
		'post_list' => __( 'SESERAGI: 投稿リスト', 'seseragi' ),
		'single'    => __( 'SESERAGI: 投稿ページ', 'seseragi' ),
		'page'      => __( 'SESERAGI: 固定ページ', 'seseragi' ),
	);
	$priority = 30;
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section(
			'seseragi_section_' . $id,
			array(
				'title'    => $title,
				'priority' => $priority++,
			)
		);
	}

	foreach ( seseragi_customizer_fields() as $key => $field ) {
		$section = $field[0];
		$type    = $field[1];
		$label   = $field[2];
		$extra   = isset( $field[3] ) ? $field[3] : array();
		$setting = 'seseragi_settings[' . $key . ']';

		// Settings that only change CSS variables preview instantly (postMessage).
		$live_keys = array(
			'color_main', 'color_sub', 'color_text', 'color_link', 'color_bg', 'color_gray',
			'container_width', 'slim_width', 'sidebar_width', 'font_size', 'line_height',
			'header_bg', 'header_text', 'header_bar_bg', 'header_bar_text',
			'footer_bg', 'footer_text', 'logo_width_pc', 'logo_width_sp',
		);
		$wp_customize->add_setting(
			$setting,
			array(
				'default'           => Seseragi::get_default_setting( $key ),
				'type'              => 'option',
				'transport'         => in_array( $key, $live_keys, true ) ? 'postMessage' : 'refresh',
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => static function ( $value ) use ( $key ) {
					return seseragi_sanitize_setting( $value, $key );
				},
			)
		);

		$args = array(
			'label'   => $label,
			'section' => 'seseragi_section_' . $section,
		);
		if ( ! empty( $extra['description'] ) ) {
			$args['description'] = $extra['description'];
		}
		if ( 'color' === $type ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $setting, $args ) );
		} elseif ( 'image' === $type ) {
			$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $setting, $args ) );
		} elseif ( 'range' === $type ) {
			$args['type']       = 'range';
			$args['input_attrs'] = array(
				'min'  => isset( $extra['min'] ) ? $extra['min'] : 0,
				'max'  => isset( $extra['max'] ) ? $extra['max'] : 100,
				'step' => isset( $extra['step'] ) ? $extra['step'] : 1,
			);
			$wp_customize->add_control( $setting, $args );
		} elseif ( 'select' === $type ) {
			$args['type']    = 'select';
			$args['choices'] = isset( $extra['choices'] ) ? $extra['choices'] : array();
			$wp_customize->add_control( $setting, $args );
		} else {
			$args['type'] = $type;
			$wp_customize->add_control( $setting, $args );
		}
	}

	/** Action: seseragi_customize_register */
	do_action( 'seseragi_customize_register', $wp_customize );
}
add_action( 'customize_register', 'seseragi_customize_register' );

/** Live-preview script: postMessage settings update CSS variables in place. */
function seseragi_customize_preview() {
	wp_enqueue_script(
		'seseragi-customize-preview',
		get_template_directory_uri() . '/assets/js/customize-preview.js',
		array( 'customize-preview' ),
		SESERAGI_VERSION,
		true
	);
	$saved      = get_option( 'seseragi_settings', array() );
	$saved_link = ( is_array( $saved ) && isset( $saved['color_link'] ) ) ? (string) $saved['color_link'] : '';
	wp_localize_script(
		'seseragi-customize-preview',
		'seseragiPreview',
		array(
			'defaultLink' => (string) Seseragi::get_default_setting( 'color_link' ),
			'linkFollows' => ( '' === $saved_link || strtolower( $saved_link ) === strtolower( (string) Seseragi::get_default_setting( 'color_link' ) ) ),
		)
	);
}
add_action( 'customize_preview_init', 'seseragi_customize_preview' );
