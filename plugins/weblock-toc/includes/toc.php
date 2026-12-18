<?php
/**
 * Core: heading extraction, anchor IDs, TOC rendering,
 * auto-insertion, shortcode and block rendering.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Headings collected for the current post while filtering the_content,
 * so the shortcode / block can reuse them.
 *
 * @var array<int, array>
 */
$GLOBALS['wbtoc_headings'] = array();
$GLOBALS['wbtoc_counter']  = 0;

/**
 * Whether the TOC should be shown for a post.
 * Per-post meta (_wbtoc_mode: show|hide) overrides the global settings.
 *
 * @param WP_Post $post Post object.
 * @param bool    $manual True for shortcode / block placement.
 */
function weblock_toc_is_enabled_for_post( $post, $manual = false ) {
	if ( ! $post ) {
		return false;
	}
	$mode = get_post_meta( $post->ID, '_wbtoc_mode', true );
	if ( 'hide' === $mode ) {
		return false;
	}
	if ( 'show' === $mode ) {
		return true;
	}
	if ( $manual ) {
		return true;
	}
	$s = weblock_toc_settings();
	return ! empty( $s['auto_insert'] ) && in_array( $post->post_type, (array) $s['post_types'], true );
}

/**
 * Generate a URL-safe anchor from heading text (Japanese kept as-is).
 *
 * @param string $text Heading text.
 * @param array  $used Already used anchors (by reference).
 */
function weblock_toc_make_anchor( $text, &$used ) {
	$anchor = mb_strtolower( trim( $text ), 'UTF-8' );
	$anchor = preg_replace( '/[^\p{L}\p{N}\-_]+/u', '-', $anchor );
	$anchor = trim( (string) $anchor, '-' );
	if ( '' === $anchor ) {
		$anchor = 'toc-heading';
	}
	$base = $anchor;
	$i    = 2;
	while ( isset( $used[ $anchor ] ) ) {
		$anchor = $base . '-' . $i;
		$i++;
	}
	$used[ $anchor ] = true;
	return $anchor;
}

/**
 * Parse headings in content, add missing IDs, and return
 * [ modified_content, headings[] ] where each heading is
 * array( level, text, id ).
 *
 * @param string $content Post content HTML.
 */
function weblock_toc_process_content( $content ) {
	$s        = weblock_toc_settings();
	$levels   = array_map( 'intval', (array) $s['heading_levels'] );
	$excludes = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $s['exclude_texts'] ) ) );
	$headings = array();
	$used     = array();

	// Collect existing IDs first so generated anchors never collide.
	if ( preg_match_all( '/\sid\s*=\s*(["\'])(.*?)\1/i', $content, $m ) ) {
		foreach ( $m[2] as $existing ) {
			$used[ $existing ] = true;
		}
	}

	$pattern = '/<h([2-6])((?:\s[^>]*)?)>(.*?)<\/h\1>/is';
	$content = preg_replace_callback(
		$pattern,
		function ( $match ) use ( $levels, $excludes, &$headings, &$used ) {
			$level = (int) $match[1];
			$attrs = $match[2];
			$inner = $match[3];
			if ( ! in_array( $level, $levels, true ) ) {
				return $match[0];
			}
			$text = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $text ) {
				return $match[0];
			}
			foreach ( $excludes as $exclude ) {
				if ( '' !== $exclude && false !== mb_strpos( $text, $exclude ) ) {
					return $match[0];
				}
			}

			if ( preg_match( '/\sid\s*=\s*(["\'])(.*?)\1/i', $attrs, $id_match ) && '' !== $id_match[2] ) {
				$id = $id_match[2];
			} else {
				$id    = weblock_toc_make_anchor( $text, $used );
				$attrs = ' id="' . esc_attr( $id ) . '"' . $attrs;
			}

			// Mark the heading for scroll-margin styling.
			if ( preg_match( '/\sclass\s*=\s*(["\'])(.*?)\1/i', $attrs, $class_match ) ) {
				if ( false === strpos( ' ' . $class_match[2] . ' ', ' wbtoc-heading ' ) ) {
					$attrs = str_replace(
						$class_match[0],
						' class="' . esc_attr( trim( $class_match[2] . ' wbtoc-heading' ) ) . '"',
						$attrs
					);
				}
			} else {
				$attrs .= ' class="wbtoc-heading"';
			}

			$headings[] = array(
				'level' => $level,
				'text'  => $text,
				'id'    => $id,
			);
			return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
		},
		$content
	);

	return array( $content, $headings );
}

/**
 * Assign display numbers to headings according to the numbering setting.
 *
 * @param array $headings Headings list.
 * @return array Headings with a 'number' key added.
 */
function weblock_toc_add_numbers( $headings ) {
	$mode = weblock_toc_setting( 'numbering' );
	if ( 'none' === $mode || ! $headings ) {
		foreach ( $headings as &$h ) {
			$h['number'] = '';
		}
		return $headings;
	}
	if ( 'simple' === $mode ) {
		$i = 1;
		foreach ( $headings as &$h ) {
			$h['number'] = $i . '.';
			$i++;
		}
		return $headings;
	}
	// Hierarchical: 1. / 1-1. / 1-1-1.
	$min_level = min( array_column( $headings, 'level' ) );
	$counters  = array();
	foreach ( $headings as &$h ) {
		$depth = $h['level'] - $min_level;
		if ( ! isset( $counters[ $depth ] ) ) {
			$counters[ $depth ] = 0;
		}
		$counters[ $depth ]++;
		foreach ( array_keys( $counters ) as $d ) {
			if ( $d > $depth ) {
				unset( $counters[ $d ] );
			}
		}
		// Fill gaps (e.g. h2 followed directly by h4) with 1.
		for ( $d = 0; $d < $depth; $d++ ) {
			if ( ! isset( $counters[ $d ] ) ) {
				$counters[ $d ] = 1;
			}
		}
		$parts = array();
		for ( $d = 0; $d <= $depth; $d++ ) {
			$parts[] = isset( $counters[ $d ] ) ? $counters[ $d ] : 1;
		}
		$h['number'] = implode( '-', $parts ) . '.';
	}
	return $headings;
}

/**
 * Build a nested tree from the flat headings list.
 *
 * @param array $headings Headings list.
 * @return array Tree nodes: array( heading, children[] ).
 */
function weblock_toc_build_tree( $headings ) {
	$tree  = array();
	$stack = array(); // Each: array( level, &children reference target path )
	foreach ( $headings as $h ) {
		$node = array(
			'heading'  => $h,
			'children' => array(),
		);
		while ( $stack && $stack[ count( $stack ) - 1 ]['level'] >= $h['level'] ) {
			array_pop( $stack );
		}
		if ( ! $stack ) {
			$tree[]  = $node;
			$stack[] = array(
				'level' => $h['level'],
				'ref'   => &$tree[ count( $tree ) - 1 ]['children'],
			);
		} else {
			$parent_ref   = &$stack[ count( $stack ) - 1 ]['ref'];
			$parent_ref[] = $node;
			$stack[]      = array(
				'level' => $h['level'],
				'ref'   => &$parent_ref[ count( $parent_ref ) - 1 ]['children'],
			);
			unset( $parent_ref );
		}
	}
	return $tree;
}

/**
 * Render nested list items.
 *
 * @param array $nodes Tree nodes.
 * @return string HTML.
 */
function weblock_toc_render_items( $nodes ) {
	$html = '';
	foreach ( $nodes as $node ) {
		$h     = $node['heading'];
		$html .= '<li class="wbtoc__item wbtoc__item--h' . (int) $h['level'] . '">';
		$html .= '<a class="wbtoc__link" href="#' . esc_attr( $h['id'] ) . '" data-wbtoc-target="' . esc_attr( $h['id'] ) . '">';
		if ( '' !== $h['number'] ) {
			$html .= '<span class="wbtoc__number">' . esc_html( $h['number'] ) . '</span>';
		}
		$html .= '<span class="wbtoc__text">' . esc_html( $h['text'] ) . '</span>';
		$html .= '</a>';
		if ( $node['children'] ) {
			$html .= '<ul class="wbtoc__list wbtoc__list--child">' . weblock_toc_render_items( $node['children'] ) . '</ul>';
		}
		$html .= '</li>';
	}
	return $html;
}

/**
 * Render the TOC box for a headings list. Returns '' when below the
 * minimum heading count.
 *
 * @param array $headings Headings list.
 * @return string HTML.
 */
function weblock_toc_render( $headings ) {
	$s = weblock_toc_settings();
	if ( count( $headings ) < (int) $s['min_headings'] ) {
		return '';
	}
	weblock_toc_enqueue_assets();

	$GLOBALS['wbtoc_counter']++;
	$uid    = 'wbtoc-' . $GLOBALS['wbtoc_counter'];
	$closed = ! empty( $s['toggle'] ) && 'closed' === $s['initial_state'];

	$classes = array( 'wbtoc' );
	if ( empty( $s['show_border'] ) ) {
		$classes[] = 'wbtoc--no-border';
	}
	if ( $closed ) {
		$classes[] = 'is-closed';
	}

	$html  = '<nav class="' . esc_attr( implode( ' ', $classes ) ) . '" id="' . esc_attr( $uid ) . '"'
		. ' aria-label="' . esc_attr( $s['title'] ) . '"'
		. ' data-wbtoc-smooth="' . ( empty( $s['smooth_scroll'] ) ? '0' : '1' ) . '"'
		. ' data-wbtoc-highlight="' . ( empty( $s['scroll_highlight'] ) ? '0' : '1' ) . '"'
		. ' data-wbtoc-offset="' . (int) $s['header_offset'] . '">';
	$html .= '<div class="wbtoc__head">';
	$html .= '<span class="wbtoc__title">' . esc_html( $s['title'] ) . '</span>';
	if ( ! empty( $s['toggle'] ) ) {
		$html .= '<button type="button" class="wbtoc__toggle" aria-expanded="' . ( $closed ? 'false' : 'true' ) . '"'
			. ' aria-controls="' . esc_attr( $uid ) . '-body" aria-label="' . esc_attr__( '目次の開閉', 'weblock-toc' ) . '">'
			. '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>'
			. '</button>';
	}
	$html .= '</div>';
	$html .= '<div class="wbtoc__body" id="' . esc_attr( $uid ) . '-body"' . ( $closed ? ' hidden' : '' ) . '>';
	$html .= '<ul class="wbtoc__list">' . weblock_toc_render_items( weblock_toc_build_tree( weblock_toc_add_numbers( $headings ) ) ) . '</ul>';
	$html .= '</div></nav>';
	return $html;
}

/**
 * Headings for a post: reuse the ones collected during the_content
 * filtering, otherwise parse the raw post content (editor preview etc.).
 *
 * @param WP_Post $post Post object.
 * @return array
 */
function weblock_toc_headings_for_post( $post ) {
	if ( isset( $GLOBALS['wbtoc_headings'][ $post->ID ] ) ) {
		return $GLOBALS['wbtoc_headings'][ $post->ID ];
	}
	list( , $headings ) = weblock_toc_process_content( $post->post_content );
	return $headings;
}

/**
 * the_content filter: add heading IDs and auto-insert the TOC
 * before the first heading (unless a shortcode / block is present).
 *
 * Runs at priority 8, before do_blocks (9) and do_shortcode (11),
 * so headings are parsed from the stored HTML.
 *
 * @param string $content Post content.
 * @return string
 */
function weblock_toc_filter_content( $content ) {
	if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post ) {
		return $content;
	}
	$manual = has_shortcode( $content, 'weblock_toc' ) || has_block( 'weblock/toc', $post );
	if ( ! $manual && ! weblock_toc_is_enabled_for_post( $post ) ) {
		return $content;
	}
	if ( $manual && ! weblock_toc_is_enabled_for_post( $post, true ) ) {
		return $content;
	}

	list( $content, $headings ) = weblock_toc_process_content( $content );
	$GLOBALS['wbtoc_headings'][ $post->ID ] = $headings;

	if ( $manual ) {
		return $content;
	}

	$toc = weblock_toc_render( $headings );
	if ( '' === $toc ) {
		return $content;
	}
	// Insert before the first collected heading.
	$first_id = $headings[0]['id'];
	$pos      = strpos( $content, 'id="' . $first_id . '"' );
	if ( false === $pos ) {
		return $toc . $content;
	}
	$tag_start = strrpos( substr( $content, 0, $pos ), '<h' );
	if ( false === $tag_start ) {
		return $toc . $content;
	}
	return substr( $content, 0, $tag_start ) . $toc . substr( $content, $tag_start );
}
add_filter( 'the_content', 'weblock_toc_filter_content', 8 );

/**
 * [weblock_toc] shortcode.
 *
 * @return string
 */
function weblock_toc_shortcode() {
	$post = get_post();
	if ( ! $post || ! weblock_toc_is_enabled_for_post( $post, true ) ) {
		return '';
	}
	return weblock_toc_render( weblock_toc_headings_for_post( $post ) );
}
add_shortcode( 'weblock_toc', 'weblock_toc_shortcode' );

/**
 * Block render callback (dynamic block).
 *
 * @return string
 */
function weblock_toc_render_block( $attributes = array(), $content = '', $block = null ) {
	$post = get_post();
	if ( ! $post && $block && ! empty( $block->context['postId'] ) ) {
		$post = get_post( (int) $block->context['postId'] );
	}
	if ( ! $post ) {
		// Editor preview without a global post.
		return '<div class="wbtoc wbtoc--placeholder"><div class="wbtoc__head"><span class="wbtoc__title">'
			. esc_html( weblock_toc_setting( 'title' ) ) . '</span></div>'
			. '<p class="wbtoc__placeholder-note">' . esc_html__( '見出しから目次が自動生成されます。', 'weblock-toc' ) . '</p></div>';
	}
	if ( ! weblock_toc_is_enabled_for_post( $post, true ) ) {
		return '';
	}
	$html = weblock_toc_render( weblock_toc_headings_for_post( $post ) );
	if ( '' === $html && is_admin() ) {
		return '<div class="wbtoc wbtoc--placeholder"><div class="wbtoc__head"><span class="wbtoc__title">'
			. esc_html( weblock_toc_setting( 'title' ) ) . '</span></div>'
			. '<p class="wbtoc__placeholder-note">' . esc_html__( '見出しが最小数に満たないため、目次は表示されません。', 'weblock-toc' ) . '</p></div>';
	}
	return $html;
}
