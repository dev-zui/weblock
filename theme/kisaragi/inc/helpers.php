<?php
/**
 * KISARAGI helpers: defaults, CSS variables, breadcrumb, SNS, TOC,
 * view counting, ranking query, OGP / structured data, block parts.
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** カスタマイザーのデフォルト値（キー => 値）。設定名は ksg_{キー}。 */
function kisaragi_defaults() {
	return array(
		// 基本デザイン
		'design_preset'     => 'standard',
		'color_preset'      => 'red',
		'main_color'        => '#c80100',
		'sub_color'         => '#111111',
		'text_color'        => '#222222',
		'bg_color'          => '#ffffff',
		'link_color'        => '#c80100',
		'body_font'         => 'system',
		'heading_font'      => 'system',
		'google_font_code'  => '',
		'google_font_css'   => '',
		'heading_weight'    => '700',
		'font_size'         => 16,
		'line_height'       => '1.85',
		'content_width'     => 800,
		'sidebar_position'  => 'right',
		'h1_style'          => 'simple',
		'h2_style'          => 'border',
		'h3_style'          => 'line',
		'h4_style'          => 'dot',
		'h5_style'          => 'simple',
		'h6_style'          => 'simple',
		'radius'            => 8,
		'thumb_ratio'       => '16-9',
		'thumb_ratio_w'     => 16,
		'thumb_ratio_h'     => 9,
		// ヘッダー
		'header_layout'     => 'left',
		'header_sticky'     => 1,
		'header_bg'         => '#ffffff',
		'header_text'       => '#111111',
		'topbar_show'       => 0,
		'topbar_text'       => '',
		'topbar_link_text'  => '',
		'topbar_link_url'   => '',
		'header_search'     => 1,
		'header_sns'        => 0,
		'header_cta_text'   => '',
		'header_cta_url'    => '',
		// コーポレート（ヘッダー上部バー／フッター会社情報）
		'corp_topbar_show'  => 0,
		'corp_catchphrase'  => '',
		'corp_phone'        => '',
		'corp_hours'        => '',
		'corp_contact_text' => '',
		'corp_contact_url'  => '',
		'company_show'      => 0,
		'company_name'      => '',
		'company_address'   => '',
		'company_phone'     => '',
		'company_hours'     => '',
		// フッター
		'footer_bg'         => '#111111',
		'footer_text'       => '#f5f5f5',
		'copyright'         => '',
		'backtotop'         => 1,
		// スマホ固定フッターメニュー（メニュー未割当時は表示されない）
		'mobile_fixed_show' => 1,
		'mobile_fixed_bg'   => '#ffffff',
		'mobile_fixed_text' => '#111111',
		'mobile_fixed_type' => 'menu',
		'mobile_fixed_item1_label' => '',
		'mobile_fixed_item1_url' => '',
		'mobile_fixed_item1_icon' => '',
		'mobile_fixed_item1_icon_color' => '',
		'mobile_fixed_item1_icon_custom' => '',
		'mobile_fixed_item1_bg' => '',
		'mobile_fixed_item1_text' => '',
		'mobile_fixed_item2_label' => '',
		'mobile_fixed_item2_url' => '',
		'mobile_fixed_item2_icon' => '',
		'mobile_fixed_item2_icon_color' => '',
		'mobile_fixed_item2_icon_custom' => '',
		'mobile_fixed_item2_bg' => '',
		'mobile_fixed_item2_text' => '',
		'mobile_fixed_item3_label' => '',
		'mobile_fixed_item3_url' => '',
		'mobile_fixed_item3_icon' => '',
		'mobile_fixed_item3_icon_color' => '',
		'mobile_fixed_item3_icon_custom' => '',
		'mobile_fixed_item3_bg' => '',
		'mobile_fixed_item3_text' => '',
		'mobile_fixed_item4_label' => '',
		'mobile_fixed_item4_url' => '',
		'mobile_fixed_item4_icon' => '',
		'mobile_fixed_item4_icon_color' => '',
		'mobile_fixed_item4_icon_custom' => '',
		'mobile_fixed_item4_bg' => '',
		'mobile_fixed_item4_text' => '',
		'mobile_fixed_item5_label' => '',
		'mobile_fixed_item5_url' => '',
		'mobile_fixed_item5_icon' => '',
		'mobile_fixed_item5_icon_color' => '',
		'mobile_fixed_item5_icon_custom' => '',
		'mobile_fixed_item5_bg' => '',
		'mobile_fixed_item5_text' => '',
		// PC追従ボタン（画面端の縦型タブ、最大3個）
		'side_button_show' => 0,
		'side_button_position' => 'right',
		'side_button_trigger' => 'always',
		'side_button_offset' => 300,
		'side_button_item1_label' => '',
		'side_button_item1_url' => '',
		'side_button_item1_icon' => '',
		'side_button_item1_icon_color' => '',
		'side_button_item1_icon_custom' => '',
		'side_button_item1_bg' => '',
		'side_button_item1_text' => '',
		'side_button_item2_label' => '',
		'side_button_item2_url' => '',
		'side_button_item2_icon' => '',
		'side_button_item2_icon_color' => '',
		'side_button_item2_icon_custom' => '',
		'side_button_item2_bg' => '',
		'side_button_item2_text' => '',
		'side_button_item3_label' => '',
		'side_button_item3_url' => '',
		'side_button_item3_icon' => '',
		'side_button_item3_icon_color' => '',
		'side_button_item3_icon_custom' => '',
		'side_button_item3_bg' => '',
		'side_button_item3_text' => '',
		// トップページ（最新投稿表示時のヒーロー＋一覧セクション）
		'hero_show'         => 1,
		'hero_eyebrow'      => 'KISARAGI',
		'hero_title'        => 'ブロックエディタで、自由に作る。',
		'hero_sub'          => 'アフィリエイト・ブログ・コーポレートサイト対応のWordPressテーマ。専用ブロックとパターンで、トップページも記事も思い通りに組み立てられます。',
		'hero_btn_text'     => '機能を見る',
		'hero_btn_url'      => '',
		'hero_btn2_text'    => '',
		'hero_btn2_url'     => '',
		'hero_image'        => '',
		'hero_overlay'      => 35,
		'hero_height'       => 'medium',
		'hero_align'        => 'center',
		// トップはブロック構築が基本のため追加セクションは初期OFF。
		'top_pickup_show'   => 0,
		'top_latest_show'   => 0,
		'top_latest_count'  => 6,
		'top_layout'        => 'card',
		'top_columns'       => 3,
		'archive_paging'    => 'pagination',
		'more_link_style'   => 'button',
		'top_popular_show'  => 0,
		'top_popular_count' => 6,
		// ピックアップバナー（トップページ）
		'pickup_banner_show'   => 0,
		'pickup_banner_source' => 'menu',
		'pickup_banner_category' => 0,
		'pickup_banner_pages'  => '',
		'pickup_banner_count'  => 4,
		// 記事ページ
		'toc_show'          => 1,
		'entry_thumb_show'  => 1,
		'entry_thumb_position' => 'below_title',
		'author_box'        => 1,
		'related_show'      => 1,
		'related_count'     => 3,
		'share_show'        => 1,
		'reading_time'      => 1,
		'updated_date'      => 1,
		'breadcrumb_show'   => 1,
		'pr_show'           => 0,
		'pr_text'           => 'PR・広告を含みます',
		// SNS
		'sns_x'             => '',
		'sns_instagram'     => '',
		'sns_youtube'       => '',
		'sns_note'          => '',
		// 広告枠
		'ad_header_under'   => '',
		'ad_article_top'    => '',
		'ad_article_bottom' => '',
		'ad_sidebar'        => '',
		// ブロックパーツ配置
		'part_header_under' => 0,
		'part_footer_top'   => 0,
		'part_article_top'  => 0,
		'part_article_bottom' => 0,
		'part_top_bottom'   => 0,
		'header_under_widget_scope' => 'top',
		// 高度な設定
		'head_code'         => '',
		'ogp_show'          => 1,
		'schema_show'       => 1,
		// メンテナンス・404
		'maintenance_enabled'     => 0,
		'maintenance_page'        => 0,
		'maintenance_title'       => 'メンテナンス中です',
		'maintenance_message'     => 'ただいまメンテナンスを行っています。しばらくしてから再度アクセスしてください。',
		'maintenance_retry_after' => 3600,
		'notfound_page'           => 0,
	);
}

function kisaragi_mod( $key ) {
	$defaults = kisaragi_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( 'ksg_' . $key, $default );
}

/**
 * リンク色の実効値。リンク色が初期値（#c80100）のままでメインカラーが
 * 変更されている場合は、メインカラーに追従する。
 */
function kisaragi_link_color() {
	$link = kisaragi_mod( 'link_color' );
	$main = kisaragi_mod( 'main_color' );
	if ( '#c80100' === strtolower( (string) $link ) && '#c80100' !== strtolower( (string) $main ) ) {
		return $main;
	}
	return $link;
}

/** 見出しデザイン一覧（slug => ラベル）。カスタマイザー初期値と見出しブロック個別設定で共通。 */
function kisaragi_heading_styles() {
	return array(
		'simple' => __( 'シンプル', 'kisaragi' ),
		'border' => __( '左ボーダー', 'kisaragi' ),
		'line' => __( '細い下線', 'kisaragi' ),
		'underline' => __( '下線＋アクセント', 'kisaragi' ),
		'fill' => __( '塗り', 'kisaragi' ),
		'fill-light' => __( '薄い塗り', 'kisaragi' ),
		'box' => __( '枠線ボックス', 'kisaragi' ),
		'bracket' => __( '括弧', 'kisaragi' ),
		'center-lines' => __( '中央＋左右線', 'kisaragi' ),
		'marker' => __( 'マーカー', 'kisaragi' ),
		'dot' => __( 'ドット付き', 'kisaragi' ),
		'gradient' => __( 'グラデーション文字', 'kisaragi' ),
		'ribbon' => __( 'リボン', 'kisaragi' ),
	);
}

/** H1〜H6 の初期見出しデザイン（カスタマイザー値、不正値はデフォルトへ）。 */
function kisaragi_heading_style_mod( $level ) {
	$level    = max( 1, min( 6, (int) $level ) );
	$slug     = kisaragi_mod( 'h' . $level . '_style' );
	$defaults = kisaragi_defaults();
	return isset( kisaragi_heading_styles()[ $slug ] ) ? $slug : $defaults[ 'h' . $level . '_style' ];
}

/**
 * 見出しデザインのCSS宣言（セレクタ接尾辞 => 宣言）。
 * style.css の見出しデザイン部分と同一内容（フロントは静的CSS、
 * エディタは kisaragi_editor_dynamic_css() がここから生成する）。
 */
function kisaragi_heading_style_css( $slug ) {
	$styles = array(
		'simple' => array(
			'' => 'border:none;background:none;padding-left:0;padding-bottom:0',
			'::before' => 'content:none',
			'::after' => 'content:none',
		),
		'border' => array(
			'' => 'border-left:5px solid var(--ksg-main);padding-left:16px',
			'.has-text-align-center' => 'border-left:none;padding-left:0',
			'.has-text-align-right' => 'border-left:none;padding-left:0',
		),
		'line' => array(
			'' => 'border-bottom:1px solid var(--ksg-line);padding-bottom:8px',
		),
		'underline' => array(
			'' => 'border-bottom:2px solid var(--ksg-sub);padding-bottom:10px;position:relative',
			'::after' => 'content:"";position:absolute;left:0;bottom:-2px;width:70px;height:2px;background:var(--ksg-main)',
			'.has-text-align-center::after' => 'left:50%;transform:translateX(-50%)',
			'.has-text-align-right::after' => 'left:auto;right:0',
		),
		'fill' => array(
			'' => 'background:var(--ksg-sub);color:#fff;padding:14px 20px;border-radius:var(--ksg-radius)',
			' a' => 'color:inherit',
		),
		'fill-light' => array(
			'' => 'background:color-mix(in srgb,var(--ksg-main) 10%,transparent);padding:12px 18px;border-radius:var(--ksg-radius)',
		),
		'box' => array(
			'' => 'border:2px solid color-mix(in srgb,var(--ksg-main) 60%,var(--ksg-line));padding:12px 18px;border-radius:var(--ksg-radius)',
		),
		'bracket' => array(
			'' => 'padding-left:0',
			'::before' => 'content:"［";color:var(--ksg-main);margin-right:.15em',
			'::after' => 'content:"］";color:var(--ksg-main);margin-left:.15em',
		),
		'center-lines' => array(
			'' => 'display:flex;align-items:center;gap:18px;text-align:center',
			'::before' => 'content:"";flex:1 1 0;height:1px;background:color-mix(in srgb,var(--ksg-main) 45%,var(--ksg-line))',
			'::after' => 'content:"";flex:1 1 0;height:1px;background:color-mix(in srgb,var(--ksg-main) 45%,var(--ksg-line))',
		),
		'marker' => array(
			'' => 'display:table;max-width:100%;background:linear-gradient(transparent 60%,color-mix(in srgb,var(--ksg-main) 30%,transparent) 60%);padding:0 .15em',
			'.has-text-align-center' => 'margin-inline:auto',
			'.has-text-align-right' => 'margin-left:auto',
			':is(.alignfull,.alignwide)' => 'display:block',
		),
		'dot' => array(
			'' => 'position:relative;padding-left:1.05em',
			'::before' => 'content:"";position:absolute;left:0;top:.72em;transform:translateY(-50%);width:.55em;height:.55em;border-radius:50%;background:var(--ksg-main)',
			'.has-text-align-center' => 'padding-left:0',
			'.has-text-align-center::before' => 'position:static;display:inline-block;transform:none;margin-right:.45em;vertical-align:.12em',
			'.has-text-align-right' => 'padding-left:0',
			'.has-text-align-right::before' => 'position:static;display:inline-block;transform:none;margin-right:.45em;vertical-align:.12em',
		),
		'gradient' => array(
			'' => 'background:linear-gradient(90deg,var(--ksg-main),var(--ksg-sub));-webkit-background-clip:text;background-clip:text;color:transparent;border-bottom:1px solid var(--ksg-line);padding-bottom:8px',
			' a' => 'color:transparent',
		),
		'ribbon' => array(
			'' => 'position:relative;background:var(--ksg-main);color:#fff;padding:12px 20px 12px 26px;border-radius:0 var(--ksg-radius) var(--ksg-radius) 0',
			'::before' => 'content:"";position:absolute;left:0;bottom:-10px;width:0;height:0;border-top:10px solid color-mix(in srgb,var(--ksg-main) 65%,#000);border-left:16px solid transparent',
			' a' => 'color:inherit',
		),
	);
	return isset( $styles[ $slug ] ) ? $styles[ $slug ] : array();
}

/** 見出しデザインCSSを、与えたベースセレクタ群に適用して文字列化する。 */
function kisaragi_heading_css_for_selectors( $slug, $selectors ) {
	$css = '';
	foreach ( kisaragi_heading_style_css( $slug ) as $suffix => $decl ) {
		$parts = array();
		foreach ( $selectors as $selector ) {
			$parts[] = $selector . $suffix;
		}
		$css .= implode( ',', $parts ) . '{' . $decl . '}';
	}
	return $css;
}

/* -------------------------------------------------------------------------
 * 管理画面「KISARAGI設定」（option: ksg_settings）
 * 役割分担: デザイン系はカスタマイザー、高速化／計測／エディター設定／
 * コード挿入など運用系は管理画面設定に一本化する（二重管理しない）。
 * ---------------------------------------------------------------------- */
function kisaragi_settings_defaults() {
	return array(
		// 高速化
		'speed_lazy_images'     => 1,
		'speed_lazy_iframes'    => 1,
		'speed_disable_emoji'   => 1,
		'speed_disable_embed'   => 0,
		'speed_prefetch'        => 1,
		'speed_font_preconnect' => 1,
		'speed_pjax'            => 0,
		// 乗り換え互換（他テーマのショートコード互換表示）
		'compat_enabled'        => 0,
		'compat_swell'          => 1,
		'compat_cocoon'         => 1,
		'compat_generic'        => 1,
		// 広告・計測
		'tracking_enabled'      => 1,
		// 構造化データ
		'schema_org_type'       => 'Organization',
		'schema_org_name'       => '',
		'schema_org_logo'       => '',
		'schema_org_sameas'     => '',
		'schema_website'        => 1,
		'schema_breadcrumb'     => 1,
		'schema_article_type'   => 'Article',
		// 基本
		'news_enabled'          => 1,
		'youtube_pip_enabled'   => 1,
		// 機能停止（1=停止。news/youtube_pip/tracking は既存キーと同期）
		'stop_seo'              => 0,
		'stop_toc'              => 0,
		'stop_pv'               => 0,
		'stop_smooth_scroll'    => 0,
		'stop_patterns'         => 0,
		'stop_news'             => 0,
		'stop_ad_cpt'           => 0,
		'stop_part_cpt'         => 0,
		'stop_youtube_pip'      => 0,
		'stop_tracking'         => 0,
		'stop_ab_tracking'      => 0,
		'stop_pr'               => 0,
		'stop_breadcrumb'       => 0,
		'stop_comments'         => 0,
		'body_end_code'         => '',
		'ogp_default_image'     => '',
		// エディター
		'editor_colors'         => '',
		'marker_color'          => '#ffe66d',
		'marker_color_sub'      => '#ffc4d6',
		'button_color'          => '',
		'button_text_color'     => '',
		'custom_formats'        => '',
		'border_boxes'          => '',
		'icon_boxes'            => '',
		'balloon_sets'          => '',
		'editor_font_sizes'     => '',
		'default_block_margin'  => '',
	);
}

function kisaragi_settings() {
	$saved = get_option( 'ksg_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( kisaragi_settings_defaults(), $saved );
}

function kisaragi_setting( $key ) {
	$settings = kisaragi_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : '';
}

/**
 * エディターカラーセットの登録行をパースする。
 * 1行1色。「名前 #rrggbb」または「#rrggbb」形式。最大24色。
 *
 * @return array<int,array{name:string,slug:string,color:string}>
 */
function kisaragi_editor_color_set() {
	$colors = array();
	$lines  = preg_split( '/\r\n|\r|\n/', (string) kisaragi_setting( 'editor_colors' ) );
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line || count( $colors ) >= 24 ) {
			continue;
		}
		if ( ! preg_match( '/(#[0-9a-fA-F]{3,8})\s*$/', $line, $match ) ) {
			continue;
		}
		$hex = sanitize_hex_color( $match[1] );
		if ( ! $hex ) {
			continue;
		}
		$name = trim( substr( $line, 0, strlen( $line ) - strlen( $match[1] ) ) );
		if ( '' === $name ) {
			$name = $hex;
		}
		$colors[] = array(
			'name'  => $name,
			'slug'  => 'ksg-custom-' . ( count( $colors ) + 1 ),
			'color' => $hex,
		);
	}
	return $colors;
}

/**
 * カスタム書式の登録行をパースする。
 * 1行1書式。「クラス名 | CSS宣言」または「表示名 | クラス名 | CSS宣言」形式。最大20件。
 *
 * @return array<int,array{label:string,class:string,css:string}>
 */
function kisaragi_custom_formats() {
	$formats = array();
	$lines   = preg_split( '/\r\n|\r|\n/', (string) kisaragi_setting( 'custom_formats' ) );
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line || count( $formats ) >= 20 || false === strpos( $line, '|' ) ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) >= 3 ) {
			$label = sanitize_text_field( $parts[0] );
			$class = $parts[1];
			$css   = implode( '|', array_slice( $parts, 2 ) );
		} else {
			$label = '';
			$class = $parts[0];
			$css   = isset( $parts[1] ) ? $parts[1] : '';
		}
		$class = sanitize_html_class( $class );
		// 宣言部のみ許可: タグ・波括弧・危険なキーワードを除去する。
		$css = str_replace( array( '<', '>', '{', '}' ), '', wp_strip_all_tags( $css ) );
		$css = preg_replace( '/(expression|javascript\s*:|behavior\s*:)/i', '', $css );
		if ( '' === $class || '' === trim( (string) $css ) ) {
			continue;
		}
		$formats[] = array(
			'label' => '' !== $label ? $label : $class,
			'class' => $class,
			'css'   => trim( (string) $css ),
		);
	}
	return $formats;
}

/** カスタム書式のCSS（フロント／エディタ共通）。 */
function kisaragi_custom_format_css() {
	$css = '';
	foreach ( kisaragi_custom_formats() as $format ) {
		$css .= '.' . $format['class'] . '{' . $format['css'] . '}';
	}
	return $css;
}

/**
 * ボーダーボックス／アイコンボックス登録行をパースする。
 * ボーダー: 「名前 | #色 | スタイル(solid/dashed/double/shadow)」
 * アイコン: 「名前 | #色 | アイコン文字（1〜2文字）」
 */
function kisaragi_editor_box_styles( $kind ) {
	$key   = ( 'icon' === $kind ) ? 'icon_boxes' : 'border_boxes';
	$boxes = array();
	$lines = preg_split( '/\r\n|\r|\n/', (string) kisaragi_setting( $key ) );
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line || count( $boxes ) >= 12 || false === strpos( $line, '|' ) ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		$name  = sanitize_text_field( $parts[0] );
		$color = isset( $parts[1] ) ? sanitize_hex_color( $parts[1] ) : '';
		if ( '' === $name || ! $color ) {
			continue;
		}
		$extra = isset( $parts[2] ) ? $parts[2] : '';
		if ( 'icon' === $kind ) {
			$extra = mb_substr( str_replace( array( '"', "'", '\\', '<', '>' ), '', sanitize_text_field( $extra ) ), 0, 2 );
			if ( '' === $extra ) {
				$extra = '!';
			}
		} else {
			$extra = in_array( $extra, array( 'solid', 'dashed', 'double', 'shadow' ), true ) ? $extra : 'solid';
		}
		$boxes[] = array(
			'name'  => $name,
			'color' => $color,
			'extra' => $extra,
			'slug'  => 'ksg-' . $kind . '-box-' . ( count( $boxes ) + 1 ),
		);
	}
	return $boxes;
}

/** ボーダーボックス／アイコンボックスのCSS（フロント／エディタ共通）。 */
function kisaragi_editor_box_css() {
	$css = '';
	foreach ( kisaragi_editor_box_styles( 'border' ) as $box ) {
		$selector = '.ksg-box.is-style-' . $box['slug'];
		if ( 'shadow' === $box['extra'] ) {
			$css .= $selector . '{border:1px solid ' . $box['color'] . ';box-shadow:0 8px 24px ' . $box['color'] . '33}';
		} elseif ( 'double' === $box['extra'] ) {
			$css .= $selector . '{border:4px double ' . $box['color'] . '}';
		} else {
			$css .= $selector . '{border:2px ' . $box['extra'] . ' ' . $box['color'] . '}';
		}
		$css .= $selector . ' .ksg-box__title::before{background:' . $box['color'] . '}';
	}
	foreach ( kisaragi_editor_box_styles( 'icon' ) as $box ) {
		$selector = '.ksg-box.is-style-' . $box['slug'];
		$css .= $selector . '{border:1px solid ' . $box['color'] . '}';
		$css .= $selector . ' .ksg-box__title::before{content:"' . $box['extra'] . '";width:26px;height:26px;border-radius:50%;background:' . $box['color'] . ';color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.85em}';
	}
	return $css;
}

/**
 * ふきだしセット登録行をパースする。
 * 1行1セット「名前 | アイコン画像URL | #色 | 向き(left/right、省略可)」。最大20件。
 */
function kisaragi_balloon_sets() {
	$sets  = array();
	$lines = preg_split( '/\r\n|\r|\n/', (string) kisaragi_setting( 'balloon_sets' ) );
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line || count( $sets ) >= 20 || false === strpos( $line, '|' ) ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		$name  = sanitize_text_field( $parts[0] );
		if ( '' === $name ) {
			continue;
		}
		$sets[] = array(
			'name'  => $name,
			'image' => isset( $parts[1] ) ? esc_url_raw( $parts[1] ) : '',
			'color' => isset( $parts[2] ) ? (string) sanitize_hex_color( $parts[2] ) : '',
			'side'  => ( isset( $parts[3] ) && 'right' === $parts[3] ) ? 'right' : 'left',
		);
	}
	return $sets;
}

/**
 * エディタ用フォントサイズ追加登録行をパースする。
 * 1行1サイズ「名前 | サイズ(px)」または「名前 サイズ」。最大12件。
 */
function kisaragi_editor_font_sizes() {
	$sizes = array();
	$lines = preg_split( '/\r\n|\r|\n/', (string) kisaragi_setting( 'editor_font_sizes' ) );
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line || count( $sizes ) >= 12 ) {
			continue;
		}
		if ( ! preg_match( '/^(.*?)[\s\|]+(\d{1,3})\s*(?:px)?$/u', $line, $match ) ) {
			continue;
		}
		$name = sanitize_text_field( trim( $match[1] ) );
		$size = max( 8, min( 96, (int) $match[2] ) );
		if ( '' === $name ) {
			continue;
		}
		$sizes[] = array(
			'name' => $name,
			'slug' => 'ksg-size-' . ( count( $sizes ) + 1 ),
			'size' => $size,
		);
	}
	return $sizes;
}

/** ブロックのデフォルト下余白（em文字列、未設定は空）。 */
function kisaragi_default_block_margin() {
	$value = (string) kisaragi_setting( 'default_block_margin' );
	return in_array( $value, array( '0', '0.5', '1', '1.5', '2', '3', '4', '6' ), true ) ? $value : '';
}

/**
 * Google Fontsカスタムコード欄から、許可ホストのCSS URLだけを抽出する。
 * <link>形式・<style>@import</style>形式・URL直貼りのいずれにも対応し、
 * 生HTMLは出力しない（fonts.googleapis.com / fonts.gstatic.com 以外は無視）。
 */
function kisaragi_google_custom_font_urls() {
	$code = html_entity_decode( (string) kisaragi_mod( 'google_font_code' ), ENT_QUOTES, 'UTF-8' );
	if ( '' === trim( $code ) ) {
		return array();
	}
	if ( ! preg_match_all( '#(?:https?:)?//[^\s"\'<>()]+#', $code, $matches ) ) {
		return array();
	}
	$urls = array();
	foreach ( $matches[0] as $url ) {
		$url   = rtrim( $url, '.,;' );
		$parts = wp_parse_url( 0 === strpos( $url, '//' ) ? 'https:' . $url : $url );
		if ( ! $parts || empty( $parts['host'] ) ) {
			continue;
		}
		if ( ! in_array( strtolower( $parts['host'] ), array( 'fonts.googleapis.com', 'fonts.gstatic.com' ), true ) ) {
			continue;
		}
		$clean  = 'https://' . strtolower( $parts['host'] );
		$clean .= isset( $parts['path'] ) ? $parts['path'] : '';
		$clean .= isset( $parts['query'] ) && '' !== $parts['query'] ? '?' . $parts['query'] : '';
		$urls[] = $clean;
	}
	return array_values( array_unique( $urls ) );
}

/** 本文／見出しのどちらかでGoogle Fontsカスタムコードが選ばれているか。 */
function kisaragi_uses_google_custom_font() {
	return 'google-custom' === kisaragi_mod( 'body_font' ) || 'google-custom' === kisaragi_mod( 'heading_font' );
}

/**
 * font-family指定をサニタイズする。
 * `"Kaisei Decol", serif` 形式でも `font-family: "Kaisei Decol", serif;` 形式でも受け付け、
 * 値だけを取り出して検証・再構築する。不正な場合は空文字を返す。
 */
function kisaragi_sanitize_font_family( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/font-family\s*:\s*([^;}]+)/i', $value, $m ) ) {
		$value = trim( $m[1] );
	}
	$value = trim( $value, " \t\r\n;" );
	if ( '' === $value || preg_match( '/url\s*\(|expression\s*\(|[<>{};\\\\]/i', $value ) ) {
		return '';
	}
	$generic = array( 'serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui', 'ui-serif', 'ui-sans-serif', 'ui-monospace', 'ui-rounded', 'math', 'emoji', 'fangsong' );
	$names   = array();
	foreach ( explode( ',', $value ) as $name ) {
		$name = trim( trim( $name ), "\"'" );
		$name = preg_replace( '/\s+/', ' ', $name );
		if ( '' === $name || ! preg_match( '/^[\p{L}\p{N} _-]+$/u', $name ) ) {
			return '';
		}
		$names[] = in_array( strtolower( $name ), $generic, true ) ? strtolower( $name ) : '"' . $name . '"';
	}
	return implode( ',', $names );
}

function kisaragi_font_stack( $key ) {
	$stacks = array(
		'system'      => '"Hiragino Kaku Gothic ProN","Hiragino Sans","Noto Sans JP","Yu Gothic",Meiryo,sans-serif',
		'noto-sans'   => '"Noto Sans JP","Hiragino Kaku Gothic ProN",sans-serif',
		'zen-kaku'    => '"Zen Kaku Gothic New","Hiragino Kaku Gothic ProN",sans-serif',
		'mplus-round' => '"M PLUS Rounded 1c","Hiragino Maru Gothic ProN",sans-serif',
		'shippori'    => '"Shippori Mincho","Hiragino Mincho ProN","Yu Mincho",serif',
		'noto-serif'  => '"Noto Serif JP","Hiragino Mincho ProN","Yu Mincho",serif',
		'mincho'      => '"Hiragino Mincho ProN","Yu Mincho","MS PMincho",serif',
	);
	if ( 'google-custom' === $key ) {
		$custom = kisaragi_sanitize_font_family( kisaragi_mod( 'google_font_css' ) );
		return '' !== $custom ? $custom : $stacks['system'];
	}
	return isset( $stacks[ $key ] ) ? $stacks[ $key ] : $stacks['system'];
}

/**
 * サムネイル比率（横, 縦）。プリセットまたはカスタム入力を検証して返す。
 * 不正な値は初期値 16:9 に戻す。
 *
 * @return array{0:int,1:int}
 */
function kisaragi_thumb_ratio() {
	$presets = array(
		'16-9' => array( 16, 9 ),
		'4-3'  => array( 4, 3 ),
		'3-2'  => array( 3, 2 ),
		'1-1'  => array( 1, 1 ),
		'21-9' => array( 21, 9 ),
	);
	$key = kisaragi_mod( 'thumb_ratio' );
	if ( isset( $presets[ $key ] ) ) {
		return $presets[ $key ];
	}
	if ( 'custom' === $key ) {
		$w = (int) kisaragi_mod( 'thumb_ratio_w' );
		$h = (int) kisaragi_mod( 'thumb_ratio_h' );
		if ( $w >= 1 && $w <= 32 && $h >= 1 && $h <= 32 ) {
			return array( $w, $h );
		}
	}
	return array( 16, 9 );
}

/** カスタマイザー値をCSS変数として出力する文字列。 */
function kisaragi_css_vars() {
	$vars = array(
		'--ksg-main'          => kisaragi_mod( 'main_color' ),
		'--ksg-sub'           => kisaragi_mod( 'sub_color' ),
		'--ksg-text'          => kisaragi_mod( 'text_color' ),
		'--ksg-bg'            => kisaragi_mod( 'bg_color' ),
		'--ksg-link'          => kisaragi_link_color(),
		'--ksg-radius'        => (int) kisaragi_mod( 'radius' ) . 'px',
		'--ksg-content-width' => (int) kisaragi_mod( 'content_width' ) . 'px',
		'--ksg-font-size'     => (int) kisaragi_mod( 'font_size' ) . 'px',
		'--ksg-line-height'   => kisaragi_mod( 'line_height' ),
		'--ksg-heading-weight' => kisaragi_mod( 'heading_weight' ),
		'--ksg-font-body'     => kisaragi_font_stack( kisaragi_mod( 'body_font' ) ),
		'--ksg-font-heading'  => kisaragi_font_stack( kisaragi_mod( 'heading_font' ) ),
		'--ksg-header-bg'     => kisaragi_mod( 'header_bg' ),
		'--ksg-header-text'   => kisaragi_mod( 'header_text' ),
		'--ksg-footer-bg'     => kisaragi_mod( 'footer_bg' ),
		'--ksg-footer-text'   => kisaragi_mod( 'footer_text' ),
		'--ksg-mobile-fixed-bg'   => kisaragi_mod( 'mobile_fixed_bg' ),
		'--ksg-mobile-fixed-text' => kisaragi_mod( 'mobile_fixed_text' ),
		'--ksg-marker'        => sanitize_hex_color( (string) kisaragi_setting( 'marker_color' ) ) ? kisaragi_setting( 'marker_color' ) : '#ffe66d',
		'--ksg-marker-sub'    => sanitize_hex_color( (string) kisaragi_setting( 'marker_color_sub' ) ) ? kisaragi_setting( 'marker_color_sub' ) : '#ffc4d6',
	);
	// ボタン色プリセット（未設定時はメインカラー／白を使うため変数を出さない）。
	$button_color = sanitize_hex_color( (string) kisaragi_setting( 'button_color' ) );
	if ( $button_color ) {
		$vars['--ksg-btn-bg'] = $button_color;
	}
	$button_text = sanitize_hex_color( (string) kisaragi_setting( 'button_text_color' ) );
	if ( $button_text ) {
		$vars['--ksg-btn-text'] = $button_text;
	}
	list( $thumb_w, $thumb_h ) = kisaragi_thumb_ratio();
	$vars['--ksg-thumb-ratio']   = $thumb_w . ' / ' . $thumb_h;
	$vars['--ksg-thumb-ratio-w'] = $thumb_w;
	$vars['--ksg-thumb-ratio-h'] = $thumb_h;
	$css = ':root{';
	foreach ( $vars as $name => $value ) {
		$css .= $name . ':' . $value . ';';
	}
	$css .= '}';
	// カラーセット登録色のクラス（theme.json 経由のプリセットCSSでも
	// 生成されるが、フロント／エディタ双方で確実に効くよう明示する）。
	foreach ( kisaragi_editor_color_set() as $custom_color ) {
		$css .= '.has-' . $custom_color['slug'] . '-color{color:' . $custom_color['color'] . '}'
			. '.has-' . $custom_color['slug'] . '-background-color{background-color:' . $custom_color['color'] . '}'
			. '.has-' . $custom_color['slug'] . '-border-color{border-color:' . $custom_color['color'] . '}';
	}
	return $css;
}

/**
 * エディタキャンバス専用の動的CSS。
 * フロントでは body クラス（ksg-h1〜h6-* / ksg-preset-*）と
 * .ksg-entry__content 配下で効いている見出し装飾・プリセットの見た目が、
 * エディタでは body クラスも .ksg-entry__content も無いため効かない。
 * カスタマイザーの現在値から .editor-styles-wrapper スコープで再現する。
 */
function kisaragi_editor_dynamic_css() {
	$css = '';
	// 見出しデザイン: 個別クラス（.ksg-hstyle-*、BlockListBlockで付与）と
	// H1〜H6初期値（カスタマイザー）を、フロントと同じ宣言で再現する。
	$excl = ':not(.ksg-section__title):not(.ksg-hero__title):not(.ksg-card__title):not(.ksg-section-head__title):not(.ksg-media-text__title):not(.ksg-check-list__title):not(.ksg-tab-item__title)';
	foreach ( array_keys( kisaragi_heading_styles() ) as $slug ) {
		$selectors = array( '.editor-styles-wrapper .ksg-hstyle-' . $slug );
		for ( $level = 1; $level <= 6; $level++ ) {
			if ( $slug === kisaragi_heading_style_mod( $level ) ) {
				$selectors[] = '.editor-styles-wrapper h' . $level . $excl . ':not([class*="ksg-hstyle-"])';
			}
		}
		$css .= kisaragi_heading_css_for_selectors( $slug, $selectors );
	}
	// デザインプリセットの土台（フロントは body.ksg-preset-*）。
	$preset = kisaragi_mod( 'design_preset' );
	if ( 'corporate' === $preset ) {
		$css .= '.editor-styles-wrapper .ksg-card{box-shadow:none}'
			. '.editor-styles-wrapper .ksg-btn,.editor-styles-wrapper .wp-block-button__link{letter-spacing:.04em}';
	} elseif ( 'minimal' === $preset ) {
		$css .= '.editor-styles-wrapper .ksg-card{border:none;background:transparent;box-shadow:none}'
			. '.editor-styles-wrapper .ksg-btn,.editor-styles-wrapper .wp-block-button__link{border-width:1px;font-weight:600}';
	} elseif ( 'magazine' === $preset ) {
		$css .= '.editor-styles-wrapper .ksg-card{box-shadow:0 2px 10px rgba(0,0,0,.05)}'
			. '.editor-styles-wrapper .ksg-card__cat{text-transform:uppercase;letter-spacing:.12em}';
	}
	// フロントの「追加CSS」（カスタマイザー／管理画面）は通常エディタ
	// キャンバスに読み込まれないため、フロントだけに効く装飾（ランキング
	// バッジ・タブ中央寄せ・セクション背景の上書き等）がエディタとズレる。
	// フロントと同じ順序感で最後に読み込み、見た目を揃える。
	if ( function_exists( 'wp_get_custom_css' ) ) {
		$custom_css = trim( (string) wp_get_custom_css() );
		if ( '' !== $custom_css ) {
			$css .= $custom_css;
		}
	}
	return $css;
}

/** サイドバー位置（記事ごとのメタで上書き可能）。 */
function kisaragi_sidebar_position() {
	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		// 投稿単位の上書き（右／左／なし）が最優先。未設定なら従来判定。
		$override = $post_id ? get_post_meta( $post_id, '_ksg_sidebar_pos', true ) : '';
		if ( in_array( $override, array( 'right', 'left', 'none' ), true ) ) {
			return $override;
		}
		if ( $post_id && get_post_meta( $post_id, '_ksg_hide_sidebar', true ) ) {
			return 'none';
		}
		if ( $post_id && get_post_meta( $post_id, '_ksg_fullwidth', true ) ) {
			return 'full';
		}
	}
	if ( is_category() ) {
		$term     = get_queried_object();
		$override = ( $term && isset( $term->term_id ) ) ? get_term_meta( $term->term_id, '_ksg_term_sidebar', true ) : '';
		if ( in_array( $override, array( 'right', 'left', 'none' ), true ) ) {
			return $override;
		}
	}
	$pos = kisaragi_mod( 'sidebar_position' );
	return in_array( $pos, array( 'right', 'left', 'none' ), true ) ? $pos : 'right';
}

function kisaragi_layout_class() {
	$pos = kisaragi_sidebar_position();
	if ( 'left' === $pos ) {
		return 'ksg-layout ksg-layout--left';
	}
	if ( 'none' === $pos ) {
		return 'ksg-layout ksg-layout--none';
	}
	if ( 'full' === $pos ) {
		return 'ksg-layout ksg-layout--none ksg-layout--full';
	}
	return 'ksg-layout';
}

function kisaragi_has_sidebar() {
	$pos = kisaragi_sidebar_position();
	return ( 'right' === $pos || 'left' === $pos );
}

/* -------------------------------------------------------------------------
 * SNS icons
 * ---------------------------------------------------------------------- */
function kisaragi_sns_icon( $name ) {
	$icons = array(
		'x'         => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-4.9-6.4L6.4 22H3.3l7.3-8.3L2.8 2h6.4l4.4 5.9L18.9 2zm-1.1 18h1.7L8.1 3.9H6.3L17.8 20z"/></svg>',
		'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.2c3.2 0 3.6 0 4.9.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.9.1s-3.6 0-4.8-.1c-3.3-.1-4.8-1.7-4.9-4.9C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8C2.4 4 4 2.4 7.2 2.3 8.4 2.2 8.8 2.2 12 2.2zM12 0C8.7 0 8.3 0 7.1.1 2.7.3.3 2.7.1 7.1 0 8.3 0 8.7 0 12s0 3.7.1 4.9c.2 4.4 2.6 6.8 7 7 1.2.1 1.6.1 4.9.1s3.7 0 4.9-.1c4.4-.2 6.8-2.6 7-7 .1-1.2.1-1.6.1-4.9s0-3.7-.1-4.9c-.2-4.4-2.6-6.8-7-7C15.7 0 15.3 0 12 0zm0 5.9A6.1 6.1 0 1 0 18.1 12 6.1 6.1 0 0 0 12 5.9zm0 10.1A4 4 0 1 1 16 12a4 4 0 0 1-4 4zm7.8-10.4a1.4 1.4 0 1 1-2.9 0 1.4 1.4 0 0 1 2.9 0z"/></svg>',
		'youtube'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.3 31.3 0 0 0 0 12a31.3 31.3 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.3 31.3 0 0 0 24 12a31.3 31.3 0 0 0-.5-5.8zM9.6 15.6V8.4L15.8 12z"/></svg>',
		'note'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.4 2.6a2.4 2.4 0 0 0-1.7-.7H4.3a2.4 2.4 0 0 0-1.7.7A2.4 2.4 0 0 0 2 4.3v15.4a2.4 2.4 0 0 0 .6 1.7 2.4 2.4 0 0 0 1.7.7h15.4a2.4 2.4 0 0 0 1.7-.7 2.4 2.4 0 0 0 .6-1.7V4.3a2.4 2.4 0 0 0-.6-1.7zM8 18.2H5.6V8.4L8 7.1v11.1zm7.6 0h-2.4v-5.1c0-1.2-.4-2-1.6-2-.9 0-1.4.6-1.6 1.2-.1.2-.1.5-.1.8v5.1H7.5V8.2h2.4v1c.3-.5 1-1.2 2.3-1.2 1.7 0 3 1.1 3 3.5v6.7zm3.4-11.7a1.4 1.4 0 1 1 0-2.8 1.4 1.4 0 0 1 0 2.8z"/></svg>',
		'facebook'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12a12 12 0 1 0-13.9 11.9v-8.4h-3v-3.5h3V9.4c0-3 1.8-4.7 4.5-4.7 1.3 0 2.7.2 2.7.2v3h-1.5c-1.5 0-2 .9-2 1.9V12h3.4l-.5 3.5h-2.9v8.4A12 12 0 0 0 24 12z"/></svg>',
		'line'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3C6.5 3 2 6.6 2 11c0 4 3.5 7.3 8.2 7.9.3.1.8.2.9.5.1.3.1.7 0 1l-.1.9c0 .3-.2 1 .9.6 1.1-.5 6-3.6 8.2-6.1 1.5-1.7 2-3.4 2-4.8 0-4.4-4.5-8-10-8z"/></svg>',
		'github'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12z"/></svg>',
		'link'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.6 13.4a4 4 0 0 0 5.7 0l3-3a4 4 0 1 0-5.7-5.7l-1.5 1.5 1.4 1.4 1.5-1.5a2 2 0 1 1 2.9 2.9l-3 3a2 2 0 0 1-2.9 0l-1.4 1.4zm2.8-2.8a4 4 0 0 0-5.7 0l-3 3a4 4 0 1 0 5.7 5.7l1.5-1.5-1.4-1.4-1.5 1.5a2 2 0 1 1-2.9-2.9l3-3a2 2 0 0 1 2.9 0l1.4-1.4z"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/** カスタマイザーにSNS URLが1つでも設定されているか。 */
function kisaragi_has_sns_links() {
	foreach ( array( 'sns_x', 'sns_instagram', 'sns_youtube', 'sns_note' ) as $key ) {
		if ( trim( (string) kisaragi_mod( $key ) ) !== '' ) {
			return true;
		}
	}
	return false;
}

/** カスタマイザーのSNSリンクをアイコン列で出力。未設定なら何も出さない。 */
function kisaragi_sns_links() {
	$services = array(
		'x'         => array( 'X', kisaragi_mod( 'sns_x' ) ),
		'instagram' => array( 'Instagram', kisaragi_mod( 'sns_instagram' ) ),
		'youtube'   => array( 'YouTube', kisaragi_mod( 'sns_youtube' ) ),
		'note'      => array( 'note', kisaragi_mod( 'sns_note' ) ),
	);
	$html = '';
	foreach ( $services as $key => $service ) {
		if ( $service[1] ) {
			$html .= '<a href="' . esc_url( $service[1] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $service[0] ) . '">' . kisaragi_sns_icon( $key ) . '</a>';
		}
	}
	if ( $html ) {
		echo '<div class="ksg-sns">' . $html . '</div>'; // phpcs:ignore -- escaped above, icons are static SVG.
	}
}

/**
 * 著者表示名。display_name がメールアドレス形式の場合は nickname、
 * それも無ければサイト名にフォールバックする（アカウント自体は変更しない）。
 */
function kisaragi_author_name( $user_id = null ) {
	if ( ! $user_id ) {
		global $post;
		$user_id = ( $post && isset( $post->post_author ) ) ? (int) $post->post_author : (int) get_the_author_meta( 'ID' );
	}
	$name = $user_id ? get_the_author_meta( 'display_name', $user_id ) : '';
	if ( ! $name || is_email( $name ) ) {
		$nickname = $user_id ? get_the_author_meta( 'nickname', $user_id ) : '';
		$name     = ( $nickname && ! is_email( $nickname ) ) ? $nickname : get_bloginfo( 'name' );
	}
	return $name;
}

/* -------------------------------------------------------------------------
 * Breadcrumb
 * ---------------------------------------------------------------------- */
/**
 * パンくず階層を配列で返す（表示とBreadcrumbList構造化データで共用）。
 *
 * @return array<int,array{name:string,url:string}> url が空文字の項目が現在ページ。
 */
function kisaragi_breadcrumb_items() {
	$items   = array();
	$items[] = array( 'name' => __( 'ホーム', 'kisaragi' ), 'url' => home_url( '/' ) );
	if ( is_singular( kisaragi_news_post_type() ) ) {
		$items[]    = array( 'name' => __( 'お知らせ', 'kisaragi' ), 'url' => (string) get_post_type_archive_link( kisaragi_news_post_type() ) );
		$news_terms = kisaragi_post_display_terms();
		if ( $news_terms ) {
			$term_link = get_term_link( $news_terms[0] );
			$items[]   = array( 'name' => $news_terms[0]->name, 'url' => is_wp_error( $term_link ) ? '' : $term_link );
		}
		$items[] = array( 'name' => get_the_title(), 'url' => '' );
	} elseif ( is_post_type_archive( kisaragi_news_post_type() ) ) {
		$items[] = array( 'name' => __( 'お知らせ', 'kisaragi' ), 'url' => '' );
	} elseif ( is_tax( kisaragi_news_taxonomy() ) ) {
		$items[] = array( 'name' => __( 'お知らせ', 'kisaragi' ), 'url' => (string) get_post_type_archive_link( kisaragi_news_post_type() ) );
		$items[] = array( 'name' => single_term_title( '', false ), 'url' => '' );
	} elseif ( is_single() ) {
		$pt_obj = get_post_type_object( get_post_type() );
		if ( $pt_obj && 'post' !== $pt_obj->name && ! empty( $pt_obj->has_archive ) ) {
			$items[] = array( 'name' => $pt_obj->labels->name, 'url' => (string) get_post_type_archive_link( $pt_obj->name ) );
		}
		$terms = kisaragi_post_display_terms();
		if ( $terms ) {
			$term_link = get_term_link( $terms[0] );
			$items[]   = array( 'name' => $terms[0]->name, 'url' => is_wp_error( $term_link ) ? '' : $term_link );
		}
		$items[] = array( 'name' => get_the_title(), 'url' => '' );
	} elseif ( is_page() ) {
		$ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
		foreach ( $ancestors as $ancestor ) {
			$items[] = array( 'name' => get_the_title( $ancestor ), 'url' => (string) get_permalink( $ancestor ) );
		}
		$items[] = array( 'name' => get_the_title(), 'url' => '' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$items[] = array( 'name' => single_term_title( '', false ), 'url' => '' );
	} elseif ( is_search() ) {
		/* translators: %s: search query */
		$items[] = array( 'name' => sprintf( __( '「%s」の検索結果', 'kisaragi' ), get_search_query() ), 'url' => '' );
	} elseif ( is_author() ) {
		$items[] = array( 'name' => kisaragi_author_name( get_queried_object_id() ), 'url' => '' );
	} elseif ( is_post_type_archive() ) {
		$items[] = array( 'name' => post_type_archive_title( '', false ), 'url' => '' );
	} elseif ( is_archive() ) {
		$items[] = array( 'name' => wp_strip_all_tags( get_the_archive_title() ), 'url' => '' );
	} elseif ( is_404() ) {
		$items[] = array( 'name' => __( 'ページが見つかりません', 'kisaragi' ), 'url' => '' );
	}
	return $items;
}

function kisaragi_breadcrumb() {
	// 機能停止タブで停止中は、カスタマイザーの表示設定を保持したまま出力だけ止める。
	if ( kisaragi_setting( 'stop_breadcrumb' ) || is_front_page() || ! kisaragi_mod( 'breadcrumb_show' ) ) {
		return;
	}
	$items = array();
	foreach ( kisaragi_breadcrumb_items() as $item ) {
		if ( '' !== $item['url'] ) {
			$items[] = '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
		} else {
			$items[] = '<span aria-current="page">' . esc_html( $item['name'] ) . '</span>';
		}
	}
	echo '<nav class="ksg-breadcrumb" aria-label="' . esc_attr__( 'パンくずリスト', 'kisaragi' ) . '">' . implode( '<span aria-hidden="true">›</span>', $items ) . '</nav>'; // phpcs:ignore -- items escaped above.
}

// カスタム投稿タイプのアーカイブタイトルから「アーカイブ: 」接頭辞を外す。
add_filter( 'get_the_archive_title_prefix', function ( $prefix ) {
	return is_post_type_archive() ? '' : $prefix;
} );

/* -------------------------------------------------------------------------
 * Reading time / views / ranking
 * ---------------------------------------------------------------------- */
function kisaragi_reading_time( $post_id = null ) {
	$content = get_post_field( 'post_content', $post_id ? $post_id : get_the_ID() );
	$chars   = mb_strlen( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	return max( 1, (int) ceil( $chars / 500 ) );
}

function kisaragi_count_view() {
	if ( kisaragi_setting( 'stop_pv' ) || ! is_single() || is_preview() ) {
		return;
	}
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	$post_id = get_queried_object_id();
	$views   = (int) get_post_meta( $post_id, '_ksg_views', true );
	update_post_meta( $post_id, '_ksg_views', $views + 1 );
}
add_action( 'template_redirect', 'kisaragi_count_view' );

function kisaragi_popular_query( $count = 5, $cat = 0 ) {
	$args = array(
		'post_type'           => 'post',
		'posts_per_page'      => (int) $count,
		'meta_key'            => '_ksg_views',
		'orderby'             => 'meta_value_num',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $cat ) {
		$args['cat'] = (int) $cat;
	}
	$query = new WP_Query( $args );
	if ( ! $query->have_posts() ) {
		// 閲覧数がまだ無い場合は新着で代替する。
		unset( $args['meta_key'] );
		$args['orderby'] = 'date';
		$query = new WP_Query( $args );
	}
	return $query;
}

/**
 * 人気記事ランキングのHTML（ウィジェット／ショートコード共用）。
 *
 * $design: standard（従来）/ podium（1位フィーチャー＋メダル）/ medal /
 *          magazine（特大数字）/ bar（閲覧数バー）/ dark。
 *          記事リストブロックのランキングデザインと配色を揃える。
 *          standard の出力は従来と同一（後方互換）。
 */
function kisaragi_ranking_html( $count = 5, $cat = 0, $show_thumb = true, $design = 'standard' ) {
	if ( ! in_array( $design, array( 'standard', 'podium', 'medal', 'magazine', 'bar', 'dark', 'editorial' ), true ) ) {
		$design = 'standard';
	}
	$query = kisaragi_popular_query( $count, $cat );
	if ( ! $query->have_posts() ) {
		return '';
	}
	$max_views = 0;
	if ( 'bar' === $design ) {
		foreach ( $query->posts as $rank_post ) {
			$max_views = max( $max_views, (int) get_post_meta( $rank_post->ID, '_ksg_views', true ) );
		}
	}
	$html = '<ol class="ksg-ranking' . ( 'standard' !== $design ? ' ksg-ranking--' . esc_attr( $design ) : '' ) . '">';
	while ( $query->have_posts() ) {
		$query->the_post();
		$rank  = $query->current_post + 1;
		$views = (int) get_post_meta( get_the_ID(), '_ksg_views', true );
		$html .= '<li' . ( 'standard' !== $design ? ' class="ksg-card--rank-' . $rank . '"' : '' ) . '><span class="ksg-ranking__num">' . esc_html( $rank ) . '</span>';
		if ( $show_thumb || 'podium' === $design || 'editorial' === $design ) {
			$html .= '<a class="ksg-ranking__thumb" href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . kisaragi_thumb_html( 'thumbnail' ) . '</a>';
		}
		$meta = esc_html( get_the_date() );
		if ( 'bar' === $design || 'magazine' === $design ) {
			/* translators: %s: view count */
			$meta .= ' ・ ' . esc_html( sprintf( __( '%s回閲覧', 'kisaragi' ), number_format_i18n( $views ) ) );
		}
		$html .= '<div' . ( 'standard' !== $design ? ' class="ksg-ranking__body"' : '' ) . '><div class="ksg-ranking__title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></div>'
			. '<div class="ksg-ranking__meta">' . $meta . '</div>';
		if ( 'bar' === $design ) {
			$ratio = $max_views > 0 ? round( $views / $max_views * 100 ) : 0;
			$html .= '<span class="ksg-rank-bar" aria-hidden="true"><span class="ksg-rank-bar__fill" style="width:' . esc_attr( $ratio ) . '%"></span></span>';
		}
		$html .= '</div></li>';
	}
	$html .= '</ol>';
	wp_reset_postdata();
	return $html;
}

function kisaragi_ranking_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'count' => 5, 'cat' => 0, 'design' => 'standard' ), $atts, 'kisaragi_ranking' );
	return kisaragi_ranking_html( (int) $atts['count'], (int) $atts['cat'], true, sanitize_key( $atts['design'] ) );
}
add_shortcode( 'kisaragi_ranking', 'kisaragi_ranking_shortcode' );

/** アイキャッチ、無ければカテゴリ名のグラデーションフォールバック。 */
function kisaragi_thumb_html( $size = 'kisaragi-card', $post = null ) {
	// YouTubeサムネイル設定がある投稿は動画サムネイル＋再生バッジを優先する。
	$youtube = kisaragi_youtube_thumb_html( $post );
	if ( '' !== $youtube ) {
		return $youtube;
	}
	$post_id = $post ? ( is_object( $post ) ? $post->ID : (int) $post ) : get_the_ID();
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, $size, array( 'loading' => 'lazy', 'alt' => '' ) );
	}
	$cats  = get_the_category( $post_id );
	$label = $cats ? $cats[0]->name : get_bloginfo( 'name' );
	return '<span class="ksg-card__fallback">' . esc_html( $label ) . '</span>';
}

/* -------------------------------------------------------------------------
 * TOC (single post, H2/H3)
 * ---------------------------------------------------------------------- */
function kisaragi_add_toc( $content ) {
	if ( kisaragi_setting( 'stop_toc' ) || ! is_single() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$toc_mode = get_post_meta( get_the_ID(), '_ksg_toc_mode', true );
	if ( 'hide' === $toc_mode || get_post_meta( get_the_ID(), '_ksg_hide_toc', true ) ) {
		return $content;
	}
	if ( 'show' !== $toc_mode && ! kisaragi_mod( 'toc_show' ) ) {
		return $content;
	}
	if ( ! preg_match_all( '/<h([23])([^>]*)>(.*?)<\/h\1>/is', $content, $matches, PREG_SET_ORDER ) || count( $matches ) < 2 ) {
		return $content;
	}
	$items = '';
	$index = 0;
	foreach ( $matches as $match ) {
		$index++;
		$id    = 'ksg-heading-' . $index;
		$text  = wp_strip_all_tags( $match[3] );
		$class = ( '3' === $match[1] ) ? ' class="ksg-toc__h3"' : '';
		$items .= '<li' . $class . '><a href="#' . esc_attr( $id ) . '">' . esc_html( $text ) . '</a></li>';
		$old   = $match[0];
		if ( preg_match( '/\sid=["\']([^"\']+)["\']/', $match[2], $id_match ) ) {
			$items = str_replace( '#ksg-heading-' . $index, '#' . $id_match[1], $items );
			continue;
		}
		$new     = '<h' . $match[1] . $match[2] . ' id="' . $id . '">' . $match[3] . '</h' . $match[1] . '>';
		$content = preg_replace( '/' . preg_quote( $old, '/' ) . '/', $new, $content, 1 );
	}
	$toc = '<div class="ksg-toc"><p class="ksg-toc__title">' . esc_html__( '目次', 'kisaragi' ) . '</p><ol>' . $items . '</ol></div>';
	// 目次上／目次下ウィジェットエリア（空なら何も出さない）。
	$before = kisaragi_widget_area_html( 'ksg-toc-before' );
	$after  = kisaragi_widget_area_html( 'ksg-toc-after' );
	return $before . $toc . $after . $content;
}
add_filter( 'the_content', 'kisaragi_add_toc', 20 );

/* -------------------------------------------------------------------------
 * Block parts (ksg_part)
 * ---------------------------------------------------------------------- */
function kisaragi_register_part_type() {
	// 機能停止タブで停止中は登録しない（データはDBに残る）。
	if ( kisaragi_setting( 'stop_part_cpt' ) ) {
		return;
	}
	register_post_type( 'ksg_part', array(
		'labels'       => array(
			'name'          => __( 'ブロックパーツ', 'kisaragi' ),
			'singular_name' => __( 'ブロックパーツ', 'kisaragi' ),
			'add_new_item'  => __( 'ブロックパーツを追加', 'kisaragi' ),
			'edit_item'     => __( 'ブロックパーツを編集', 'kisaragi' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-layout',
		'supports'     => array( 'title', 'editor', 'revisions' ),
		'capability_type' => 'page',
	) );
}
add_action( 'init', 'kisaragi_register_part_type' );

function kisaragi_render_part( $part_id ) {
	$part_id = (int) $part_id;
	// 停止中は既存ブロック／ショートコード／配置が残っていても何も出さない。
	if ( ! $part_id || kisaragi_setting( 'stop_part_cpt' ) ) {
		return '';
	}
	$part = get_post( $part_id );
	if ( ! $part || 'ksg_part' !== $part->post_type || 'publish' !== $part->post_status ) {
		return '';
	}
	return '<div class="ksg-part">' . apply_filters( 'the_content', $part->post_content ) . '</div>';
}

function kisaragi_part_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'kisaragi_part' );
	return kisaragi_render_part( $atts['id'] );
}
add_shortcode( 'kisaragi_part', 'kisaragi_part_shortcode' );

/** カスタマイザーで配置されたパーツ＋広告枠を出力。 */
function kisaragi_output_slot( $part_key, $ad_key = '' ) {
	$part_id = kisaragi_mod( $part_key );
	if ( $part_id ) {
		echo kisaragi_render_part( $part_id ); // phpcs:ignore -- block content, filtered by the_content.
	}
	if ( $ad_key ) {
		$ad = kisaragi_mod( $ad_key );
		if ( trim( (string) $ad ) !== '' ) {
			// 広告コードは管理者（edit_theme_options）のみ入力可能なためそのまま出力。
			echo '<div class="ksg-ad">' . $ad . '</div>'; // phpcs:ignore
		}
	}
}

/* -------------------------------------------------------------------------
 * OGP / Twitter card / Article schema / head code
 * ---------------------------------------------------------------------- */
function kisaragi_head_meta() {
	if ( ! kisaragi_setting( 'stop_seo' ) && kisaragi_mod( 'ogp_show' ) ) {
		$title = wp_get_document_title();
		$desc  = get_bloginfo( 'description' );
		$url   = home_url( '/' );
		$image = '';
		$type  = 'website';
		if ( is_singular() ) {
			$post  = get_queried_object();
			$title = get_the_title( $post );
			$desc  = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 60, '…' );
			$url   = get_permalink( $post );
			$type  = is_single() ? 'article' : 'website';
			$image = kisaragi_post_thumb_url( $post, 'large' );
		}
		if ( ! $image ) {
			$image = esc_url( (string) kisaragi_setting( 'ogp_default_image' ) );
		}
		if ( ! $image && has_custom_logo() ) {
			$logo  = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' );
			$image = $logo ? $logo[0] : '';
		}
		echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	}
	if ( ! kisaragi_setting( 'stop_seo' ) && function_exists( 'kisaragi_schema_jsonld_output' ) ) {
		kisaragi_schema_jsonld_output();
	}
	$head_code = kisaragi_mod( 'head_code' );
	if ( trim( (string) $head_code ) !== '' ) {
		// 解析タグ等、管理者のみ入力可能なためそのまま出力。
		echo $head_code . "\n"; // phpcs:ignore
	}
}
add_action( 'wp_head', 'kisaragi_head_meta', 5 );

/** body終了前コード（管理画面設定。unfiltered_html権限者のみ保存可能）。 */
function kisaragi_body_end_code() {
	$code = kisaragi_setting( 'body_end_code' );
	if ( trim( (string) $code ) !== '' ) {
		echo $code . "\n"; // phpcs:ignore -- 管理者入力前提（保存時に権限チェック済み）。
	}
}
add_action( 'wp_footer', 'kisaragi_body_end_code', 99 );

/** ウィジェットエリアのHTML（空・未登録なら空文字）。 */
function kisaragi_widget_area_html( $area_id, $class = '' ) {
	if ( ! is_active_sidebar( $area_id ) ) {
		return '';
	}
	ob_start();
	dynamic_sidebar( $area_id );
	$html = trim( (string) ob_get_clean() );
	if ( '' === $html ) {
		return '';
	}
	return '<div class="ksg-widget-area' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">' . $html . '</div>';
}

/** ウィジェットエリアを出力する（空なら何も出さない）。 */
function kisaragi_widget_area( $area_id, $class = '' ) {
	echo kisaragi_widget_area_html( $area_id, $class ); // phpcs:ignore -- widget output.
}

/** ターム（カテゴリー／タグ）の設定色。未設定は空。 */
function kisaragi_term_color( $term_id ) {
	$color = get_term_meta( (int) $term_id, '_ksg_term_color', true );
	return $color ? (string) sanitize_hex_color( $color ) : '';
}

/** カンマ区切りID文字列を整数配列にする。 */
function kisaragi_parse_id_list( $value ) {
	$ids = array();
	foreach ( preg_split( '/[,\s]+/', (string) $value ) as $part ) {
		$id = absint( $part );
		if ( $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/**
 * トップページのピックアップバナー。
 * 取得元: メニュー位置「ピックアップバナー」／カテゴリー新着／固定ページID指定。
 */
function kisaragi_pickup_banner() {
	if ( ! kisaragi_mod( 'pickup_banner_show' ) ) {
		return;
	}
	$count  = max( 2, min( 8, (int) kisaragi_mod( 'pickup_banner_count' ) ) );
	$source = kisaragi_mod( 'pickup_banner_source' );
	$items  = array(); // array( url, title, image )
	if ( 'category' === $source ) {
		$args = array(
			'post_type'           => 'post',
			'posts_per_page'      => $count,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		if ( kisaragi_mod( 'pickup_banner_category' ) ) {
			$args['cat'] = (int) kisaragi_mod( 'pickup_banner_category' );
		}
		$query = new WP_Query( $args );
		while ( $query->have_posts() ) {
			$query->the_post();
			$items[] = array( get_permalink(), get_the_title(), kisaragi_post_thumb_url( get_the_ID(), 'kisaragi-card' ) );
		}
		wp_reset_postdata();
	} elseif ( 'pages' === $source ) {
		foreach ( array_slice( kisaragi_parse_id_list( kisaragi_mod( 'pickup_banner_pages' ) ), 0, $count ) as $page_id ) {
			$page = get_post( $page_id );
			if ( ! $page || 'publish' !== $page->post_status ) {
				continue;
			}
			$items[] = array( get_permalink( $page ), get_the_title( $page ), kisaragi_post_thumb_url( $page, 'kisaragi-card' ) );
		}
	} else {
		$locations = get_nav_menu_locations();
		$menu_id   = isset( $locations['pickup'] ) ? $locations['pickup'] : 0;
		$menu_items = $menu_id ? wp_get_nav_menu_items( $menu_id ) : array();
		if ( $menu_items ) {
			foreach ( array_slice( $menu_items, 0, $count ) as $menu_item ) {
				$image = '';
				if ( ! empty( $menu_item->object_id ) ) {
					$image = kisaragi_post_thumb_url( $menu_item->object_id, 'kisaragi-card' );
				}
				$items[] = array( $menu_item->url, $menu_item->title, $image );
			}
		}
	}
	if ( ! $items ) {
		return;
	}
	echo '<div class="ksg-container"><nav class="ksg-pickup-banner" aria-label="' . esc_attr__( 'ピックアップ', 'kisaragi' ) . '">';
	foreach ( $items as $item ) {
		echo '<a class="ksg-pickup-banner__item" href="' . esc_url( $item[0] ) . '">';
		if ( $item[2] ) {
			echo '<img src="' . esc_url( $item[2] ) . '" alt="" loading="lazy" decoding="async">';
		}
		echo '<span>' . esc_html( $item[1] ) . '</span></a>';
	}
	echo '</nav></div>';
}

/** 検索フォーム（テーマデザイン）。 */
function kisaragi_search_form() {
	$form = '<form role="search" method="get" class="ksg-search-form" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<label class="screen-reader-text" for="ksg-search-field">' . esc_html__( '検索', 'kisaragi' ) . '</label>'
		. '<input type="search" id="ksg-search-field" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr__( 'キーワードを入力', 'kisaragi' ) . '">'
		. '<button type="submit">' . esc_html__( '検索', 'kisaragi' ) . '</button></form>';
	return $form;
}
add_filter( 'get_search_form', 'kisaragi_search_form' );

/** 機能停止「コメント」ON時はコメント受付を強制的に閉じる。 */
function kisaragi_stop_comments_open( $open ) {
	return kisaragi_setting( 'stop_comments' ) ? false : $open;
}
add_filter( 'comments_open', 'kisaragi_stop_comments_open' );
add_filter( 'pings_open', 'kisaragi_stop_comments_open' );
