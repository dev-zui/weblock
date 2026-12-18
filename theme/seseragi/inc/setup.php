<?php
/**
 * Theme setup, assets, menus, widgets, editor integration.
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Theme supports, menus, text domain. */
function seseragi_setup() {
	load_theme_textdomain( 'seseragi', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 120,
			'width'       => 640,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	// Variables + utilities first so the editor canvas matches the front end.
	add_editor_style(
		array(
			'assets/css/variables.css',
			'assets/css/utilities.css',
			'assets/css/editor.css',
		)
	);

	add_image_size( 'seseragi-card', 800, 450, true );

	register_nav_menus(
		array(
			'header_menu' => __( 'ヘッダーメニュー', 'seseragi' ),
			'drawer_menu' => __( 'ドロワーメニュー', 'seseragi' ),
			'footer_menu' => __( 'フッターメニュー', 'seseragi' ),
		)
	);
}
add_action( 'after_setup_theme', 'seseragi_setup' );

/** Widget areas. */
function seseragi_widgets_init() {
	$areas = array(
		'sidebar-1'     => __( 'サイドバー', 'seseragi' ),
		'drawer-bottom' => __( 'ドロワーメニューの下', 'seseragi' ),
		'footer-1'      => __( 'フッター1', 'seseragi' ),
		'footer-2'      => __( 'フッター2', 'seseragi' ),
		'footer-3'      => __( 'フッター3', 'seseragi' ),
		'footer-4'      => __( 'フッター4', 'seseragi' ),
	);
	/** Filter: seseragi_widget_areas */
	$areas = apply_filters( 'seseragi_widget_areas', $areas );
	foreach ( $areas as $id => $name ) {
		register_sidebar(
			array(
				'name'          => $name,
				'id'            => $id,
				'before_widget' => '<section id="%1$s" class="p-widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="p-widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'seseragi_widgets_init' );

/**
 * CSS custom properties generated from settings.
 * The same variables are printed on the front end and in the editor,
 * so the customizer colours always win over theme.json defaults.
 *
 * @return string
 */
function seseragi_css_vars() {
	$s    = Seseragi::get_settings();
	$vars = array(
		'--ssr-color-main'      => $s['color_main'],
		'--ssr-color-sub'       => $s['color_sub'],
		'--ssr-color-text'      => $s['color_text'],
		'--ssr-color-link'      => Seseragi::get_link_color(), // Follows main colour while untouched.
		'--ssr-color-bg'        => $s['color_bg'],
		'--ssr-color-gray'      => $s['color_gray'],
		'--ssr-container-width' => absint( $s['container_width'] ) . 'px',
		'--ssr-slim-width'      => absint( $s['slim_width'] ) . 'px',
		'--ssr-sidebar-width'   => absint( $s['sidebar_width'] ) . 'px',
		'--ssr-font-size'       => absint( $s['font_size'] ) . 'px',
		'--ssr-line-height'     => $s['line_height'],
		'--ssr-header-bg'       => $s['header_bg'],
		'--ssr-header-text'     => $s['header_text'],
		'--ssr-header-bar-bg'   => $s['header_bar_bg'],
		'--ssr-header-bar-text' => $s['header_bar_text'],
		'--ssr-footer-bg'       => $s['footer_bg'],
		'--ssr-footer-text'     => $s['footer_text'],
		'--ssr-logo-width-pc'   => absint( $s['logo_width_pc'] ) . 'px',
		'--ssr-logo-width-sp'   => absint( $s['logo_width_sp'] ) . 'px',
	);
	/** Filter: seseragi_css_vars */
	$vars = apply_filters( 'seseragi_css_vars', $vars );
	$css  = ':root{';
	foreach ( $vars as $name => $value ) {
		$css .= $name . ':' . $value . ';';
	}
	$css .= '}';
	if ( ! $s['smooth_scroll'] ) {
		$css .= 'html{scroll-behavior:auto}';
	}
	return $css;
}

/** Front-end assets. JS can be disabled entirely from the customizer. */
function seseragi_enqueue_assets() {
	// Extended CSS variables first, then the base style (customizer values
	// are inlined after it), then utilities so they can override components.
	// The child theme style depends on 'seseragi-style' and is enqueued
	// after this, so child overrides still win over utilities.
	wp_enqueue_style( 'seseragi-variables', get_template_directory_uri() . '/assets/css/variables.css', array(), SESERAGI_VERSION );
	wp_enqueue_style( 'seseragi-style', get_template_directory_uri() . '/style.css', array( 'seseragi-variables' ), SESERAGI_VERSION );
	wp_add_inline_style( 'seseragi-style', seseragi_css_vars() );
	wp_enqueue_style( 'seseragi-utilities', get_template_directory_uri() . '/assets/css/utilities.css', array( 'seseragi-style' ), SESERAGI_VERSION );

	/** Filter: seseragi_js_enabled */
	$js_enabled = apply_filters( 'seseragi_js_enabled', (bool) Seseragi::get_setting( 'js_enabled' ) );
	if ( $js_enabled ) {
		wp_enqueue_script( 'seseragi-main', get_template_directory_uri() . '/assets/js/main.js', array(), SESERAGI_VERSION, true );
		wp_localize_script(
			'seseragi-main',
			'seseragiConfig',
			array(
				'drawerSide' => Seseragi::get_setting( 'drawer_side' ),
				'sticky'     => (bool) Seseragi::get_setting( 'header_sticky' ),
				'overlay'    => Seseragi::is_header_overlay(),
				/** Filter: seseragi_js_config */
				'features'   => apply_filters(
					'seseragi_js_features',
					array(
						'drawer'   => true,
						'search'   => true,
						'submenu'  => true,
						'pagetop'  => true,
						'copyLink' => true,
					)
				),
			)
		);
	}
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'seseragi_enqueue_assets' );

/** Editor: same CSS variables so the canvas matches the front end. */
function seseragi_editor_assets() {
	wp_enqueue_style( 'seseragi-editor-vars', get_template_directory_uri() . '/assets/css/editor-vars.css', array(), SESERAGI_VERSION );
	wp_add_inline_style( 'seseragi-editor-vars', seseragi_css_vars() );
}
add_action( 'enqueue_block_editor_assets', 'seseragi_editor_assets' );

/**
 * Make theme.json global styles follow the customizer colours.
 * Without this, core buttons/links keep the static theme.json colour.
 *
 * @param WP_Theme_JSON_Data $theme_json Theme JSON data.
 * @return WP_Theme_JSON_Data
 */
function seseragi_theme_json_colors( $theme_json ) {
	$s    = Seseragi::get_settings();
	$data = array(
		'version'  => 2,
		'settings' => array(
			'color' => array(
				'palette' => array(
					array( 'slug' => 'ssr-main', 'color' => $s['color_main'], 'name' => __( 'メインカラー', 'seseragi' ) ),
					array( 'slug' => 'ssr-sub', 'color' => $s['color_sub'], 'name' => __( 'サブカラー', 'seseragi' ) ),
					array( 'slug' => 'ssr-text', 'color' => $s['color_text'], 'name' => __( 'テキスト', 'seseragi' ) ),
					array( 'slug' => 'ssr-gray', 'color' => $s['color_gray'], 'name' => __( 'グレー背景', 'seseragi' ) ),
					array( 'slug' => 'ssr-white', 'color' => '#ffffff', 'name' => __( 'ホワイト', 'seseragi' ) ),
				),
			),
		),
		'styles'   => array(
			'color'    => array(
				'background' => $s['color_bg'],
				'text'       => $s['color_text'],
			),
			'elements' => array(
				'link'   => array( 'color' => array( 'text' => Seseragi::get_link_color() ) ),
				'button' => array(
					'color' => array(
						'background' => $s['color_main'],
						'text'       => '#ffffff',
					),
				),
			),
		),
	);
	return $theme_json->update_with( $data );
}
add_filter( 'wp_theme_json_data_theme', 'seseragi_theme_json_colors' );

/** Body classes describing the current layout state. */
function seseragi_body_classes( $classes ) {
	$classes[] = Seseragi::is_show_sidebar() ? 'has-sidebar' : 'no-sidebar';
	$classes[] = 'sidebar-' . Seseragi::get_setting( 'sidebar_position' );
	if ( Seseragi::is_header_overlay() ) {
		$classes[] = 'is-header-overlay';
	}
	if ( Seseragi::get_setting( 'header_sticky' ) ) {
		$classes[] = 'is-header-sticky';
	}
	if ( ! Seseragi::get_setting( 'js_enabled' ) ) {
		$classes[] = 'is-js-disabled';
	}
	/** Filter: seseragi_body_classes */
	return apply_filters( 'seseragi_body_classes', $classes );
}
add_filter( 'body_class', 'seseragi_body_classes' );

/** Excerpt length from settings. */
function seseragi_excerpt_length() {
	/** Filter: seseragi_excerpt_length */
	return (int) apply_filters( 'seseragi_excerpt_length', (int) Seseragi::get_setting( 'excerpt_length' ) );
}
add_filter( 'excerpt_length', 'seseragi_excerpt_length' );

function seseragi_excerpt_more() {
	/** Filter: seseragi_excerpt_more */
	return apply_filters( 'seseragi_excerpt_more', '…' );
}
add_filter( 'excerpt_more', 'seseragi_excerpt_more' );

/** Content width for embeds. */
function seseragi_content_width() {
	/** Filter: seseragi_content_width */
	$GLOBALS['content_width'] = (int) apply_filters( 'seseragi_content_width', (int) Seseragi::get_setting( 'slim_width' ) );
}
add_action( 'after_setup_theme', 'seseragi_content_width', 0 );
