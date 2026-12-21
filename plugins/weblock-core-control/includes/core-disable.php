<?php
/**
 * Core feature disabling. Every feature is opt-in (default OFF).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Apply the toggles. Runs on init so removal hooks are in place in time.
 */
function weblock_core_control_apply_core_disable() {
	$s = weblock_core_control_settings();

	if ( ! empty( $s['disable_emoji'] ) ) {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter(
			'tiny_mce_plugins',
			function ( $plugins ) {
				return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : $plugins;
			}
		);
		add_filter(
			'wp_resource_hints',
			function ( $urls, $relation_type ) {
				if ( 'dns-prefetch' === $relation_type ) {
					$urls = array_filter(
						$urls,
						function ( $url ) {
							return false === strpos( is_array( $url ) ? ( $url['href'] ?? '' ) : $url, 's.w.org/images/core/emoji' );
						}
					);
				}
				return $urls;
			},
			10,
			2
		);
	}

	if ( ! empty( $s['disable_oembed'] ) ) {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		add_filter( 'embed_oembed_discover', '__return_false' );
		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_deregister_script( 'wp-embed' );
			},
			100
		);
	}

	if ( ! empty( $s['remove_rest_link'] ) ) {
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	}

	if ( ! empty( $s['remove_rsd'] ) ) {
		remove_action( 'wp_head', 'rsd_link' );
	}

	if ( ! empty( $s['remove_wlwmanifest'] ) ) {
		remove_action( 'wp_head', 'wlwmanifest_link' );
	}

	if ( ! empty( $s['remove_generator'] ) ) {
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );
	}

	if ( ! empty( $s['remove_feed_links'] ) ) {
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
	}

	if ( ! empty( $s['disable_jquery_migrate'] ) ) {
		add_action(
			'wp_default_scripts',
			function ( $scripts ) {
				if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
					$scripts->registered['jquery']->deps = array_diff(
						$scripts->registered['jquery']->deps,
						array( 'jquery-migrate' )
					);
				}
			}
		);
	}

	if ( ! empty( $s['disable_block_library_css'] ) ) {
		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_dequeue_style( 'wp-block-library' );
				wp_dequeue_style( 'wp-block-library-theme' );
			},
			100
		);
	}

	if ( ! empty( $s['disable_global_styles'] ) ) {
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_dequeue_style( 'global-styles' );
			},
			100
		);
	}

	if ( ! empty( $s['disable_duotone'] ) ) {
		remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
		add_filter(
			'render_block',
			function ( $content ) {
				// Strip inline duotone SVG filter definitions if present.
				return preg_replace( '#<svg[^>]*class="[^"]*wp-duotone[^"]*"[^>]*>.*?</svg>#s', '', $content );
			}
		);
	}

	if ( ! empty( $s['disable_xmlrpc'] ) ) {
		add_filter( 'xmlrpc_enabled', '__return_false' );
	}

	if ( ! empty( $s['disable_self_pingback'] ) ) {
		add_action(
			'pre_ping',
			function ( &$links ) {
				$home = home_url();
				foreach ( $links as $i => $link ) {
					if ( 0 === strpos( $link, $home ) ) {
						unset( $links[ $i ] );
					}
				}
			}
		);
	}

	if ( '' !== $s['heartbeat'] ) {
		if ( 'disable' === $s['heartbeat'] ) {
			add_action(
				'admin_enqueue_scripts',
				function () {
					wp_deregister_script( 'heartbeat' );
				},
				100
			);
			add_action(
				'wp_enqueue_scripts',
				function () {
					wp_deregister_script( 'heartbeat' );
				},
				100
			);
		} else {
			$interval = max( 15, (int) $s['heartbeat'] );
			add_filter(
				'heartbeat_settings',
				function ( $settings ) use ( $interval ) {
					$settings['interval'] = $interval;
					return $settings;
				}
			);
		}
	}
}
add_action( 'init', 'weblock_core_control_apply_core_disable', 1 );

/**
 * Archive disabling: turn the chosen archive types into 404s.
 */
function weblock_core_control_disable_archives() {
	if ( is_admin() ) {
		return;
	}
	$s       = weblock_core_control_settings();
	$disable = false;
	if ( ! empty( $s['disable_date_archive'] ) && is_date() ) {
		$disable = true;
	}
	if ( ! empty( $s['disable_author_archive'] ) && is_author() ) {
		$disable = true;
	}
	if ( ! empty( $s['disable_search'] ) && is_search() ) {
		$disable = true;
	}
	if ( ! empty( $s['disable_attachment_page'] ) && is_attachment() ) {
		$disable = true;
	}
	if ( ! empty( $s['disable_category_archive'] ) && is_category() ) {
		$disable = true;
	}
	if ( ! empty( $s['disable_tag_archive'] ) && is_tag() ) {
		$disable = true;
	}
	if ( $disable ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'weblock_core_control_disable_archives', 5 );
