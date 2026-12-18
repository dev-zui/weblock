<?php
/**
 * SESERAGI theme functions.
 *
 * Web制作者向け・カスタマイズ前提のベーステーマ。
 * 親テーマはアップデートし続け、カスタマイズは子テーマ
 * （SESERAGI Child）またはアドオンプラグインに閉じ込める。
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SESERAGI_VERSION', '0.1.7' );
define( 'SESERAGI_DIR', get_template_directory() );
define( 'SESERAGI_URI', get_template_directory_uri() );

require_once SESERAGI_DIR . '/inc/class-seseragi.php';
require_once SESERAGI_DIR . '/inc/helpers.php';
require_once SESERAGI_DIR . '/inc/setup.php';
require_once SESERAGI_DIR . '/inc/customizer.php';
require_once SESERAGI_DIR . '/inc/patterns.php';
require_once SESERAGI_DIR . '/inc/author-profile.php';
require_once SESERAGI_DIR . '/inc/admin.php';

/**
 * Child theme support: when the child theme is active, fall back to the
 * parent theme's customizer settings (theme_mods) and additional CSS,
 * so switching parent -> child never resets the design.
 */
function seseragi_child_theme_mods_fallback( $value ) {
	$parent_mods = get_option( 'theme_mods_' . get_template(), array() );
	if ( ! is_array( $parent_mods ) || empty( $parent_mods ) ) {
		return $value;
	}
	remove_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'seseragi_child_theme_mods_fallback' );
	$child_mods = get_option( 'theme_mods_' . get_stylesheet(), array() );
	add_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'seseragi_child_theme_mods_fallback' );
	if ( ! is_array( $child_mods ) ) {
		$child_mods = array();
	}
	return array_merge( $parent_mods, $child_mods );
}
if ( is_child_theme() ) {
	add_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'seseragi_child_theme_mods_fallback' );
}

/** Migrate parent customizer settings + additional CSS to the child on switch. */
function seseragi_migrate_settings_to_child() {
	if ( ! is_child_theme() ) {
		return;
	}
	$parent = get_template();
	remove_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'seseragi_child_theme_mods_fallback' );
	$child_mods = get_option( 'theme_mods_' . get_stylesheet(), array() );
	add_filter( 'pre_option_theme_mods_' . get_stylesheet(), 'seseragi_child_theme_mods_fallback' );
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
add_action( 'after_switch_theme', 'seseragi_migrate_settings_to_child' );
