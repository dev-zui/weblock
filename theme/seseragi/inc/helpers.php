<?php
/**
 * Template helpers. Every output function has a matching filter so a
 * child theme can rewrite it without copying template files.
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'seseragi_thumbnail' ) ) {
	/**
	 * Post thumbnail HTML (featured image, no-image fallback, or placeholder).
	 *
	 * @param string $size Image size.
	 * @return string
	 */
	function seseragi_thumbnail( $size = 'large' ) {
		$html = '';
		if ( has_post_thumbnail() ) {
			$html = get_the_post_thumbnail( get_the_ID(), $size, array( 'class' => 'p-postList__img', 'loading' => 'lazy' ) );
		} elseif ( Seseragi::get_setting( 'no_image' ) ) {
			$html = '<img class="p-postList__img" src="' . esc_url( Seseragi::get_setting( 'no_image' ) ) . '" alt="" loading="lazy">';
		} else {
			$html = '<span class="p-postList__noimg" aria-hidden="true">NO IMAGE</span>';
		}
		/** Filter: seseragi_thumbnail */
		return apply_filters( 'seseragi_thumbnail', $html, $size );
	}
}

if ( ! function_exists( 'seseragi_post_date' ) ) {
	/** Published / modified date HTML. */
	function seseragi_post_date( $show_modified = false ) {
		$html = '<time class="p-meta__date" datetime="' . esc_attr( get_the_date( 'c' ) ) . '">'
			. Seseragi::get_svg( 'calendar' ) . esc_html( get_the_date() ) . '</time>';
		if ( $show_modified && get_the_modified_date( 'Ymd' ) !== get_the_date( 'Ymd' ) ) {
			$html .= '<time class="p-meta__date p-meta__date--modified" datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">'
				. esc_html__( '更新', 'seseragi' ) . ' ' . esc_html( get_the_modified_date() ) . '</time>';
		}
		/** Filter: seseragi_post_date */
		return apply_filters( 'seseragi_post_date', $html, $show_modified );
	}
}

if ( ! function_exists( 'seseragi_term_links' ) ) {
	/** Category / tag links HTML. */
	function seseragi_term_links( $taxonomy = 'category' ) {
		$terms = get_the_terms( get_the_ID(), $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$links = array();
		foreach ( $terms as $term ) {
			$links[] = '<a class="p-meta__term" href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
		}
		$html = '<span class="p-meta__terms p-meta__terms--' . esc_attr( $taxonomy ) . '">' . implode( '', $links ) . '</span>';
		/** Filter: seseragi_term_links */
		return apply_filters( 'seseragi_term_links', $html, $taxonomy );
	}
}

if ( ! function_exists( 'seseragi_breadcrumbs_data' ) ) {
	/**
	 * Breadcrumb items as data: array of [label, url|null].
	 *
	 * @return array<int,array{0:string,1:string|null}>
	 */
	function seseragi_breadcrumbs_data() {
		$items = array( array( (string) Seseragi::get_setting( 'breadcrumbs_home_text' ), home_url( '/' ) ) );
		if ( is_singular( 'post' ) ) {
			$cats = get_the_category();
			if ( $cats ) {
				$items[] = array( $cats[0]->name, get_category_link( $cats[0] ) );
			}
			$items[] = array( get_the_title(), null );
		} elseif ( is_page() ) {
			$ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
			foreach ( $ancestors as $ancestor ) {
				$items[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
			}
			$items[] = array( get_the_title(), null );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$items[] = array( single_term_title( '', false ), null );
		} elseif ( is_search() ) {
			$items[] = array( sprintf( __( '「%s」の検索結果', 'seseragi' ), get_search_query() ), null );
		} elseif ( is_author() ) {
			$seseragi_author_obj = get_queried_object();
			$items[] = array( $seseragi_author_obj instanceof WP_User ? $seseragi_author_obj->display_name : get_the_author(), null );
		} elseif ( is_404() ) {
			$items[] = array( __( 'ページが見つかりません', 'seseragi' ), null );
		} elseif ( is_archive() ) {
			$items[] = array( get_the_archive_title(), null );
		}
		/** Filter: seseragi_breadcrumbs_data */
		return apply_filters( 'seseragi_breadcrumbs_data', $items );
	}
}

if ( ! function_exists( 'seseragi_archive_title' ) ) {
	/** Clean archive title (no "Category:" prefix). */
	function seseragi_archive_title() {
		if ( is_category() || is_tag() || is_tax() ) {
			$title = single_term_title( '', false );
		} elseif ( is_author() ) {
			$seseragi_author_obj = get_queried_object();
			$title = $seseragi_author_obj instanceof WP_User ? $seseragi_author_obj->display_name : get_the_author();
		} elseif ( is_search() ) {
			$title = sprintf( __( '「%s」の検索結果', 'seseragi' ), get_search_query() );
		} else {
			$title = get_the_archive_title();
		}
		/** Filter: seseragi_archive_title */
		return apply_filters( 'seseragi_archive_title', $title );
	}
}

if ( ! function_exists( 'seseragi_list_layout' ) ) {
	/** Post-list layout for the current view. */
	function seseragi_list_layout() {
		$layout = (string) Seseragi::get_setting( 'list_layout' );
		if ( is_search() ) {
			/** Filter: seseragi_list_layout_on_search */
			$layout = apply_filters( 'seseragi_list_layout_on_search', $layout );
		} elseif ( is_author() ) {
			/** Filter: seseragi_list_layout_on_author */
			$layout = apply_filters( 'seseragi_list_layout_on_author', $layout );
		} elseif ( is_archive() ) {
			/** Filter: seseragi_list_layout_on_archive */
			$layout = apply_filters( 'seseragi_list_layout_on_archive', $layout );
		} elseif ( is_home() || is_front_page() ) {
			/** Filter: seseragi_list_layout_on_home */
			$layout = apply_filters( 'seseragi_list_layout_on_home', $layout );
		}
		/** Filter: seseragi_list_layout */
		return apply_filters( 'seseragi_list_layout', $layout );
	}
}

if ( ! function_exists( 'seseragi_related_posts' ) ) {
	/** Related posts query (same categories, excluding current). */
	function seseragi_related_posts() {
		$cats = wp_get_post_categories( get_the_ID() );
		$args = array(
			'post_type'           => get_post_type(),
			'posts_per_page'      => (int) Seseragi::get_setting( 'related_count' ),
			'post__not_in'        => array( get_the_ID() ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		if ( $cats ) {
			$args['category__in'] = $cats;
		}
		/** Filter: seseragi_related_posts_args */
		$args = apply_filters( 'seseragi_related_posts_args', $args );
		return new WP_Query( $args );
	}
}

if ( ! function_exists( 'seseragi_share_links' ) ) {
	/** Simple share links (no external JS). */
	function seseragi_share_links() {
		$url   = urlencode( get_permalink() );
		$title = urlencode( get_the_title() );
		$links = array(
			'x'    => array( 'X', 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title ),
			'line' => array( 'LINE', 'https://social-plugins.line.me/lineit/share?url=' . $url ),
			'copy' => array( __( 'リンクをコピー', 'seseragi' ), get_permalink() ),
		);
		/** Filter: seseragi_share_links */
		$links = apply_filters( 'seseragi_share_links', $links );
		$html  = '';
		foreach ( $links as $key => $link ) {
			$html .= '<a class="p-share__link p-share__link--' . esc_attr( $key ) . '" href="' . esc_url( $link[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $link[0] ) . '</a>';
		}
		return $html;
	}
}
