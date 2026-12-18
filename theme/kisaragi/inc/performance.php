<?php
/**
 * KISARAGI performance basics.
 * 設定は管理画面「KISARAGI設定 > 高速化」（option: ksg_settings）。
 * Pjaxは管理画面「高速化」でON/OFF（初期値OFF）。実装は assets/js/main.js。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * 画像の遅延読み込み強化
 * ---------------------------------------------------------------------- */
/**
 * アタッチメント画像: 先頭2枚（ロゴ・アイキャッチ等のファーストビュー想定）は即時読み込み、
 * それ以降に loading=lazy / decoding=async を付ける。
 */
function kisaragi_lazy_attachment_attrs( $attr ) {
	if ( ! kisaragi_setting( 'speed_lazy_images' ) || is_admin() ) {
		return $attr;
	}
	static $count = 0;
	$count++;
	/**
	 * 即時読み込み（eager）にする先頭画像の枚数を変更する。
	 *
	 * @param int $eager_count 枚数。
	 */
	$eager_count = max( 0, (int) apply_filters( 'kisaragi_lazy_eager_count', 2 ) );
	if ( $count <= $eager_count ) {
		if ( ! isset( $attr['loading'] ) ) {
			$attr['loading'] = 'eager';
		}
		return $attr;
	}
	if ( ! isset( $attr['loading'] ) && ! isset( $attr['fetchpriority'] ) ) {
		$attr['loading'] = 'lazy';
	}
	if ( ! isset( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	/**
	 * アタッチメント画像の属性（loading/decoding等）を変更する。
	 *
	 * @param array $attr 属性一覧。
	 * @param int   $count 何枚目の画像か。
	 */
	return apply_filters( 'kisaragi_lazy_attachment_attrs', $attr, $count );
}
add_filter( 'wp_get_attachment_image_attributes', 'kisaragi_lazy_attachment_attrs' );

/**
 * 本文HTML内の img / iframe に遅延属性を補う。
 * コアの wp_filter_content_tags（優先度12）の後に実行し、
 * コアが eager と判定したもの・fetchpriority付き・ksg-no-lazy は触らない。
 */
function kisaragi_lazy_content_tags( $content ) {
	$lazy_images  = (bool) kisaragi_setting( 'speed_lazy_images' );
	$lazy_iframes = (bool) kisaragi_setting( 'speed_lazy_iframes' );
	/**
	 * 本文画像・iframeの遅延読み込み対象を変更する。
	 *
	 * @param array $targets array( 'images' => bool, 'iframes' => bool )。
	 */
	$targets      = apply_filters( 'kisaragi_lazy_targets', array( 'images' => $lazy_images, 'iframes' => $lazy_iframes ) );
	$lazy_images  = ! empty( $targets['images'] );
	$lazy_iframes = ! empty( $targets['iframes'] );
	if ( ! $lazy_images && ! $lazy_iframes ) {
		return $content;
	}
	if ( $lazy_images ) {
		$img_index = 0;
		$content = preg_replace_callback( '/<img\b[^>]*>/i', function ( $match ) use ( &$img_index ) {
			$img_index++;
			$tag = $match[0];
			// 本文先頭の画像はファーストビューに入る可能性があるため遅延しない。
			if ( 1 === $img_index && is_singular() ) {
				if ( ! preg_match( '/\bdecoding\s*=/i', $tag ) ) {
					return preg_replace( '/^<img\b/i', '<img decoding="async"', $tag, 1 );
				}
				return $tag;
			}
			if ( preg_match( '/\bloading\s*=/i', $tag ) && preg_match( '/\bdecoding\s*=/i', $tag ) ) {
				return $tag;
			}
			if ( preg_match( '/fetchpriority\s*=\s*["\']high["\']/i', $tag ) || false !== strpos( $tag, 'ksg-no-lazy' ) ) {
				return $tag;
			}
			$add = '';
			if ( ! preg_match( '/\bloading\s*=/i', $tag ) ) {
				$add .= ' loading="lazy"';
			}
			if ( ! preg_match( '/\bdecoding\s*=/i', $tag ) ) {
				$add .= ' decoding="async"';
			}
			return preg_replace( '/^<img\b/i', '<img' . $add, $tag, 1 );
		}, $content );
	}
	if ( $lazy_iframes ) {
		$content = preg_replace_callback( '/<iframe\b[^>]*>/i', function ( $match ) {
			$tag = $match[0];
			if ( preg_match( '/\bloading\s*=/i', $tag ) || false !== strpos( $tag, 'ksg-no-lazy' ) ) {
				return $tag;
			}
			return preg_replace( '/^<iframe\b/i', '<iframe loading="lazy"', $tag, 1 );
		}, $content );
	}
	return $content;
}
add_filter( 'the_content', 'kisaragi_lazy_content_tags', 20 );

/* -------------------------------------------------------------------------
 * 絵文字スクリプトの無効化
 * ---------------------------------------------------------------------- */
function kisaragi_disable_emoji() {
	if ( ! kisaragi_setting( 'speed_disable_emoji' ) ) {
		return;
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'tiny_mce_plugins', function ( $plugins ) {
		return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : $plugins;
	} );
	add_filter( 'wp_resource_hints', function ( $urls, $relation_type ) {
		if ( 'dns-prefetch' === $relation_type ) {
			$urls = array_filter( $urls, function ( $url ) {
				$href = is_array( $url ) ? ( isset( $url['href'] ) ? $url['href'] : '' ) : $url;
				return false === strpos( (string) $href, 's.w.org' );
			} );
		}
		return $urls;
	}, 10, 2 );
}
add_action( 'init', 'kisaragi_disable_emoji' );

/* -------------------------------------------------------------------------
 * wp-embed の無効化
 * ---------------------------------------------------------------------- */
function kisaragi_disable_embed() {
	if ( ! kisaragi_setting( 'speed_disable_embed' ) ) {
		return;
	}
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	add_action( 'wp_enqueue_scripts', function () {
		wp_dequeue_script( 'wp-embed' );
		wp_deregister_script( 'wp-embed' );
	}, 20 );
}
add_action( 'init', 'kisaragi_disable_embed' );

/* -------------------------------------------------------------------------
 * Google Fonts への preconnect
 * ---------------------------------------------------------------------- */
function kisaragi_font_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' !== $relation_type || ! kisaragi_setting( 'speed_font_preconnect' ) ) {
		return $urls;
	}
	$uses_google = kisaragi_google_font_url( kisaragi_mod( 'body_font' ) ) || kisaragi_google_font_url( kisaragi_mod( 'heading_font' ) ) || ( kisaragi_uses_google_custom_font() && kisaragi_google_custom_font_urls() );
	if ( ! $uses_google ) {
		return $urls;
	}
	$urls[] = array( 'href' => 'https://fonts.googleapis.com' );
	$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous' );
	/**
	 * Google Fontsへのpreconnect対象URL一覧を変更する。
	 *
	 * @param array  $urls          URL一覧。
	 * @param string $relation_type リレーション種別。
	 */
	return apply_filters( 'kisaragi_font_resource_hints', $urls, $relation_type );
}
add_filter( 'wp_resource_hints', 'kisaragi_font_resource_hints', 10, 2 );
