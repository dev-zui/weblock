<?php
/**
 * SESERAGI core class: settings API and template-part loader.
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Seseragi' ) ) {

	/**
	 * Public API for child themes and add-on plugins.
	 *
	 * - Seseragi::get_setting( $key )        Read a theme setting.
	 * - Seseragi::get_default_setting( $key ) Read the default value.
	 * - Seseragi::overwrite_setting( $k, $v ) Override for this request only.
	 * - Seseragi::get_part( $slug, $args )    Load a template part with hooks.
	 */
	class Seseragi {

		/** @var array|null Merged settings cache. */
		private static $settings = null;

		/** @var array Runtime overrides (never saved). */
		private static $overrides = array();

		/**
		 * Default values for every setting.
		 * Keys here are the single source of truth for the customizer.
		 *
		 * @return array<string,mixed>
		 */
		public static function defaults() {
			return array(
				// Global.
				'color_main'            => '#c80100',
				'color_sub'             => '#111111',
				'color_text'            => '#222222',
				'color_link'            => '#c80100',
				'color_bg'              => '#ffffff',
				'color_gray'            => '#f5f5f5',
				'container_width'       => 1200,
				'slim_width'            => 800,
				'font_size'             => 16,
				'line_height'           => '1.85',
				'smooth_scroll'         => 1,
				'breadcrumbs_pos'       => 'top',
				'breadcrumbs_home_text' => 'ホーム',
				'no_image'              => '',
				'js_enabled'            => 1,
				// Header.
				'header_bg'             => '#ffffff',
				'header_text'           => '#111111',
				'header_sticky'         => 1,
				'header_overlay'        => 0,
				'header_overlay_front'  => 1,
				'logo_width_pc'         => 220,
				'logo_width_sp'         => 160,
				'show_tagline'          => 0,
				'show_search_btn'       => 1,
				'show_drawer_btn'       => 1,
				'drawer_side'           => 'right',
				'header_border'         => 1,
				'header_bar_bg'         => '#111111',
				'header_bar_text'       => '#ffffff',
				// Footer.
				'footer_bg'             => '#111111',
				'footer_text'           => '#f5f5f5',
				'footer_columns'        => 4,
				'show_pagetop'          => 1,
				'copyright'             => '',
				'show_footer_logo'      => 1,
				'footer_logo'           => '',
				'footer_border'         => 0,
				// Sidebar.
				'show_sidebar_top'      => 1,
				'show_sidebar_page'     => 0,
				'show_sidebar_post'     => 1,
				'show_sidebar_archive'  => 1,
				'sidebar_position'      => 'right',
				'sidebar_width'         => 320,
				// Post list.
				'list_layout'           => 'card',
				'list_columns'          => 3,
				'excerpt_length'        => 80,
				'show_list_thumb'       => 1,
				'show_list_cat'         => 1,
				'show_list_date'        => 1,
				'show_list_modified'    => 0,
				'show_list_author'      => 0,
				'show_list_excerpt'     => 1,
				'thumb_ratio'           => '16-9',
				// Single.
				'show_entry_date'       => 1,
				'show_entry_modified'   => 1,
				'show_entry_cat'        => 1,
				'show_entry_tag'        => 1,
				'show_entry_author'     => 1,
				'show_entry_thumb'      => 1,
				'show_related'          => 1,
				'related_count'         => 4,
				'show_prev_next'        => 1,
				'show_author_box'       => 1,
				'show_comments'         => 1,
				'show_share'            => 1,
				// Page.
				'page_title_pos'        => 'top',
				'show_page_thumb'       => 0,
				'page_title_align'      => 'left',
				'show_page_breadcrumbs' => 1,
			);
		}

		/** All merged settings (defaults + saved + overrides). */
		public static function get_settings() {
			if ( null === self::$settings ) {
				$saved          = get_option( 'seseragi_settings', array() );
				self::$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
			}
			return array_merge( self::$settings, self::$overrides );
		}

		/**
		 * Read one setting. With no key, returns all settings.
		 *
		 * @param string|null $key Setting key.
		 * @return mixed
		 */
		public static function get_setting( $key = null ) {
			$all = self::get_settings();
			if ( null === $key ) {
				return $all;
			}
			return isset( $all[ $key ] ) ? $all[ $key ] : null;
		}

		/** Default value of one setting (or all defaults). */
		public static function get_default_setting( $key = null ) {
			$defaults = self::defaults();
			if ( null === $key ) {
				return $defaults;
			}
			return isset( $defaults[ $key ] ) ? $defaults[ $key ] : null;
		}

		/**
		 * Override a setting for the current request only. Nothing is saved.
		 * Typical use: add_action( 'wp', ... ) with a conditional.
		 */
		public static function overwrite_setting( $key, $value ) {
			self::$overrides[ $key ] = $value;
		}

		/**
		 * Effective link colour.
		 * While color_link is untouched (unsaved or still the default),
		 * the link colour follows color_main. Once the user explicitly
		 * sets a different link colour, that value is respected.
		 *
		 * @return string Hex colour.
		 */
		public static function get_link_color() {
			$saved = get_option( 'seseragi_settings', array() );
			$link  = ( is_array( $saved ) && isset( $saved['color_link'] ) ) ? (string) $saved['color_link'] : '';
			if ( '' === $link || strtolower( $link ) === strtolower( (string) self::get_default_setting( 'color_link' ) ) ) {
				$link = (string) self::get_setting( 'color_main' );
			}
			/** Filter: seseragi_link_color */
			return apply_filters( 'seseragi_link_color', $link );
		}

		/** Whether breadcrumbs should be shown at all on the current view. */
		public static function is_show_breadcrumbs() {
			$show = 'none' !== self::get_setting( 'breadcrumbs_pos' );
			if ( $show && is_front_page() ) {
				// The front page is the root of the trail; no breadcrumbs there.
				$show = false;
			}
			if ( $show && is_page() && ! self::get_setting( 'show_page_breadcrumbs' ) ) {
				$show = false;
			}
			/** Filter: seseragi_is_show_breadcrumbs */
			return (bool) apply_filters( 'seseragi_is_show_breadcrumbs', $show );
		}

		/** Whether the sidebar should be shown on the current view. */
		public static function is_show_sidebar() {
			if ( is_front_page() || is_home() ) {
				$show = (bool) self::get_setting( 'show_sidebar_top' );
			} elseif ( is_singular( 'post' ) ) {
				$show = (bool) self::get_setting( 'show_sidebar_post' );
			} elseif ( is_page() ) {
				$show = (bool) self::get_setting( 'show_sidebar_page' );
			} elseif ( is_archive() || is_search() ) {
				$show = (bool) self::get_setting( 'show_sidebar_archive' );
			} else {
				$show = false;
			}
			if ( ! is_active_sidebar( 'sidebar-1' ) ) {
				$show = false;
			}
			/** Filter: seseragi_is_show_sidebar */
			return (bool) apply_filters( 'seseragi_is_show_sidebar', $show );
		}

		/** Whether the header overlays the hero on the current view. */
		public static function is_header_overlay() {
			$overlay = (bool) self::get_setting( 'header_overlay' );
			if ( $overlay && self::get_setting( 'header_overlay_front' ) && ! is_front_page() ) {
				$overlay = false;
			}
			/** Filter: seseragi_is_header_overlay */
			return (bool) apply_filters( 'seseragi_is_header_overlay', $overlay );
		}

		/**
		 * Load a template part with per-part hooks.
		 *
		 * Search order: child theme template-parts/{slug}.php,
		 * then the path returned by the seseragi_part_path__{slug} filter,
		 * then parent theme template-parts/{slug}.php.
		 *
		 * Hooks (slug example: "single/foot-related"):
		 * - action seseragi_pre_get_part__{slug}   Before the part.
		 * - filter seseragi_part_args__{slug}      Modify $args.
		 * - filter seseragi_part_path__{slug}      Replace the file path.
		 * - filter seseragi_part_cache__{slug}     Return cached HTML to skip loading.
		 * - filter seseragi_part__{slug}           Modify the rendered HTML.
		 * - action seseragi_did_get_part__{slug}   After the part.
		 *
		 * Inside the part file, $args is available as an array and each
		 * string key is also extracted to a variable of the same name.
		 *
		 * @param string $slug Part slug, e.g. 'header/logo'.
		 * @param array  $args Arguments passed to the part.
		 */
		public static function get_part( $slug, $args = array() ) {
			$slug = trim( (string) $slug, '/' );

			/** Action: seseragi_pre_get_part__{slug} */
			do_action( 'seseragi_pre_get_part__' . $slug, $args );

			/** Filter: seseragi_part_args__{slug} */
			$args = apply_filters( 'seseragi_part_args__' . $slug, $args );
			if ( ! is_array( $args ) ) {
				$args = array();
			}

			/** Filter: seseragi_part_cache__{slug} */
			$cached = apply_filters( 'seseragi_part_cache__' . $slug, null, $args );
			if ( is_string( $cached ) ) {
				$html = $cached;
			} else {
				$relative = 'template-parts/' . $slug . '.php';
				$path     = '';
				if ( is_child_theme() && file_exists( get_stylesheet_directory() . '/' . $relative ) ) {
					$path = get_stylesheet_directory() . '/' . $relative;
				}
				/** Filter: seseragi_part_path__{slug} */
				$filtered = apply_filters( 'seseragi_part_path__' . $slug, $path, $args );
				if ( is_string( $filtered ) && '' !== $filtered && file_exists( $filtered ) ) {
					$path = $filtered;
				}
				if ( '' === $path && file_exists( get_template_directory() . '/' . $relative ) ) {
					$path = get_template_directory() . '/' . $relative;
				}
				$html = '';
				if ( '' !== $path ) {
					ob_start();
					// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- documented part API.
					extract( $args, EXTR_SKIP );
					include $path;
					$html = (string) ob_get_clean();
				}
			}

			/** Filter: seseragi_part__{slug} */
			$html = apply_filters( 'seseragi_part__' . $slug, $html, $args );
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- part HTML.

			/** Action: seseragi_did_get_part__{slug} */
			do_action( 'seseragi_did_get_part__' . $slug, $args );
		}

		/** Inline SVG icon (stroke style, currentColor). */
		public static function get_svg( $name ) {
			$paths = array(
				'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/>',
				'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
				'close'   => '<path d="M6 6l12 12M18 6L6 18"/>',
				'chevron' => '<path d="m6 9 6 6 6-6"/>',
				'arrow-r' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
				'arrow-l' => '<path d="M20 12H5m6-6-6 6 6 6"/>',
				'arrow-u' => '<path d="M12 20V5m-6 6 6-6 6 6"/>',
				'calendar' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
				'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-6 8-6s6.5 2 8 6"/>',
				'folder'  => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
				'tag'     => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.6"/>',
				'x'       => '<path d="M4 4l16 16M20 4L4 20"/>',
				'link'    => '<path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
				'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="0.6" fill="currentColor"/>',
				'youtube' => '<rect x="2.5" y="5" width="19" height="14" rx="4"/><path d="m10.5 9.5 5 2.5-5 2.5z"/>',
				'note'    => '<path d="M5 3h11l3 3v15H5z"/><path d="M16 3v3h3M8.5 11h7M8.5 15h5"/>',
			);
			/** Filter: seseragi_get_svg */
			$paths = apply_filters( 'seseragi_get_svg_paths', $paths );
			if ( ! isset( $paths[ $name ] ) ) {
				return '';
			}
			return '<svg class="c-icon c-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
		}

		public static function the_svg( $name ) {
			echo self::get_svg( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
