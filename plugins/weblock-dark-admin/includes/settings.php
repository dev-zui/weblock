<?php
/**
 * Settings storage for WeBlock Dark Admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_dark_admin_default_settings() {
	return array(
		'enabled'       => 1,
		'default_theme' => 'dark',
		'palette'       => 'navy',
		'editor_chrome' => 1,
	);
}

function weblock_dark_admin_settings() {
	$saved = (array) get_option( 'wbda_settings', array() );
	return array_merge( weblock_dark_admin_default_settings(), $saved );
}

function weblock_dark_admin_sanitize_settings( $input ) {
	$input = (array) $input;
	$out   = weblock_dark_admin_default_settings();
	$out['enabled']       = ! empty( $input['enabled'] ) ? 1 : 0;
	$out['editor_chrome'] = ! empty( $input['editor_chrome'] ) ? 1 : 0;
	$out['default_theme'] = ( isset( $input['default_theme'] ) && 'light' === $input['default_theme'] ) ? 'light' : 'dark';
	$out['palette']       = ( isset( $input['palette'] ) && in_array( $input['palette'], array( 'navy', 'dim', 'black' ), true ) ) ? $input['palette'] : 'navy';
	return $out;
}

/**
 * The theme in effect for a user: their own choice wins, otherwise the
 * site default from the settings.
 *
 * @param int $user_id User ID (0 = current user).
 * @return string 'dark' or 'light'.
 */
function weblock_dark_admin_user_theme( $user_id = 0 ) {
	if ( ! $user_id ) {
		$user_id = get_current_user_id();
	}
	$choice = $user_id ? get_user_meta( $user_id, 'wbda_theme', true ) : '';
	if ( 'dark' === $choice || 'light' === $choice ) {
		return $choice;
	}
	$settings = weblock_dark_admin_settings();
	return 'light' === $settings['default_theme'] ? 'light' : 'dark';
}
