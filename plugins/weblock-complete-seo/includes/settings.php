<?php
/**
 * Settings storage and sanitisation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_seo_defaults() {
	return array(
		// 基本
		'title_separator'    => '｜',
		'title_format'       => '%title% %sep% %site_name%',
		'home_title'         => '',
		'meta_description'   => '',
		'description_format' => '%excerpt%',
		'canonical'          => 1,
		'noindex_search'     => 1,
		'noindex_archive'    => 0,
		'noindex_author'     => 1,
		'noindex_date'       => 1,
		'noindex_attachment' => 1,
		'noindex_404'        => 1,
		// OGP・SNS
		'og_enabled'         => 1,
		'og_image'           => '',
		'og_site_name'       => '',
		'fb_app_id'          => '',
		'twitter_card'       => 'summary_large_image',
		'twitter_site'       => '',
		// サイトマップ
		'sitemap_enabled'    => 1,
		'sitemap_types'      => array( 'post', 'page' ),
		'sitemap_exclude'    => '',
		'robots_sitemap'     => 1,
		// 構造化データ
		'schema_enabled'     => 1,
		'schema_type'        => 'org',
		'website_alternate_name' => '',
		'publisher_alternate_name' => '',
		'org_name'           => '',
		'org_logo'           => '',
		'org_sameas'         => '',
		// 計測・認証
		'gtm_id'             => '',
		'ga4_id'             => '',
		'gsc_code'           => '',
		'bing_code'          => '',
		'custom_head'        => '',
		'custom_body'        => '',
		'custom_footer'      => '',
		// 404
		'monitor_404'        => 1,
	);
}

function weblock_seo_settings() {
	$saved = get_option( 'wbcs_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( weblock_seo_defaults(), $saved );
}

function weblock_seo_setting( $key ) {
	$settings = weblock_seo_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * Sanitise one tab's submitted values and merge into stored settings.
 * Custom code fields are only saved for users with unfiltered_html.
 *
 * @param array  $input Raw $_POST['wbcs'] values.
 * @param string $tab   Tab being saved.
 * @return array Merged settings.
 */
function weblock_seo_sanitize_tab( $input, $tab ) {
	$current = weblock_seo_settings();
	if ( ! is_array( $input ) ) {
		$input = array();
	}
	$text = function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) ? sanitize_text_field( wp_unslash( $input[ $key ] ) ) : '';
	};
	$area = function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) ? sanitize_textarea_field( wp_unslash( $input[ $key ] ) ) : '';
	};
	$check = function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) ? 1 : 0;
	};
	$url = function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) ? esc_url_raw( wp_unslash( $input[ $key ] ) ) : '';
	};

	if ( 'basic' === $tab ) {
		$current['title_separator']    = $text( 'title_separator' );
		$current['title_format']       = $text( 'title_format' );
		$current['home_title']         = $text( 'home_title' );
		$current['meta_description']   = $area( 'meta_description' );
		$current['description_format'] = $text( 'description_format' );
		$current['canonical']          = $check( 'canonical' );
		foreach ( array( 'search', 'archive', 'author', 'date', 'attachment', '404' ) as $kind ) {
			$current[ 'noindex_' . $kind ] = $check( 'noindex_' . $kind );
		}
	} elseif ( 'ogp' === $tab ) {
		$current['og_enabled']   = $check( 'og_enabled' );
		$current['og_image']     = $url( 'og_image' );
		$current['og_site_name'] = $text( 'og_site_name' );
		$current['fb_app_id']    = preg_replace( '/[^0-9]/', '', $text( 'fb_app_id' ) );
		$card                    = $text( 'twitter_card' );
		$current['twitter_card'] = in_array( $card, array( 'summary', 'summary_large_image' ), true ) ? $card : 'summary_large_image';
		$current['twitter_site'] = ltrim( $text( 'twitter_site' ), '@' );
		$current['schema_enabled'] = $check( 'schema_enabled' );
		$type                      = $text( 'schema_type' );
		$current['schema_type']    = in_array( $type, array( 'org', 'person' ), true ) ? $type : 'org';
		$current['website_alternate_name']   = $area( 'website_alternate_name' );
		$current['publisher_alternate_name'] = $area( 'publisher_alternate_name' );
		$current['org_name']       = $text( 'org_name' );
		$current['org_logo']       = $url( 'org_logo' );
		$current['org_sameas']     = $area( 'org_sameas' );
	} elseif ( 'sitemap' === $tab ) {
		$current['sitemap_enabled'] = $check( 'sitemap_enabled' );
		$types                      = isset( $input['sitemap_types'] ) && is_array( $input['sitemap_types'] )
			? array_map( 'sanitize_key', wp_unslash( $input['sitemap_types'] ) ) : array();
		$public                     = get_post_types( array( 'public' => true ), 'names' );
		$current['sitemap_types']   = array_values( array_intersect( $types, $public ) );
		$current['sitemap_exclude'] = $text( 'sitemap_exclude' );
		$current['robots_sitemap']  = $check( 'robots_sitemap' );
	} elseif ( 'tracking' === $tab ) {
		$gtm = strtoupper( $text( 'gtm_id' ) );
		$current['gtm_id'] = preg_match( '/^GTM-[A-Z0-9]+$/', $gtm ) ? $gtm : '';
		$ga4 = strtoupper( $text( 'ga4_id' ) );
		$current['ga4_id']    = preg_match( '/^G-[A-Z0-9]+$/', $ga4 ) ? $ga4 : '';
		$current['gsc_code']  = $text( 'gsc_code' );
		$current['bing_code'] = $text( 'bing_code' );
		if ( current_user_can( 'unfiltered_html' ) ) {
			foreach ( array( 'custom_head', 'custom_body', 'custom_footer' ) as $key ) {
				// 管理者のみ保存可。コードそのまま保持する。
				$current[ $key ] = isset( $input[ $key ] ) ? wp_unslash( $input[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			}
		}
	} elseif ( 'monitor' === $tab ) {
		$current['monitor_404'] = $check( 'monitor_404' );
	}
	return $current;
}

/**
 * Replace template variables in a format string.
 *
 * @param string $format Format with %variables%.
 * @param array  $vars   Variable map (without %).
 * @return string
 */
function weblock_seo_format( $format, $vars ) {
	$out = (string) $format;
	foreach ( $vars as $key => $value ) {
		$out = str_replace( '%' . $key . '%', (string) $value, $out );
	}
	$out = preg_replace( '/%[a-z_]+%/', '', $out );
	return trim( preg_replace( '/\s+/', ' ', $out ) );
}
