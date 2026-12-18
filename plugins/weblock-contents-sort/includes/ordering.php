<?php
/**
 * WeBlock Contents Sort — 並び順の保存先とフロントへの自動適用。
 *
 * 投稿: menu_order（page-attributes 非対応の投稿タイプでも使える）
 * タクソノミー: termmeta `_wb_sort_order`
 *
 * 自動適用は「並び替えを保存したことがある」投稿タイプ／タクソノミー
 * だけに効く。明示的に orderby が指定されたクエリは尊重する。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 設定（自動適用ON/OFF）。デフォルトは両方ON。
 *
 * @return array{auto_posts:int,auto_terms:int}
 */
function weblock_contents_sort_settings() {
	$defaults = array(
		'auto_posts' => 1,
		'auto_terms' => 1,
	);
	$saved    = get_option( 'weblock_contents_sort_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$settings = array_merge( $defaults, $saved );
	return array(
		'auto_posts' => empty( $settings['auto_posts'] ) ? 0 : 1,
		'auto_terms' => empty( $settings['auto_terms'] ) ? 0 : 1,
	);
}

/**
 * 並び替えを保存済みの対象一覧。
 *
 * @return array{post_types:string[],taxonomies:string[]}
 */
function weblock_contents_sort_sorted_targets() {
	$saved = get_option( 'weblock_contents_sort_sorted', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array(
		'post_types' => isset( $saved['post_types'] ) && is_array( $saved['post_types'] ) ? array_values( array_map( 'sanitize_key', $saved['post_types'] ) ) : array(),
		'taxonomies' => isset( $saved['taxonomies'] ) && is_array( $saved['taxonomies'] ) ? array_values( array_map( 'sanitize_key', $saved['taxonomies'] ) ) : array(),
	);
}

/**
 * 対象を「並び替え保存済み」として記録／解除する。
 *
 * @param string $kind   'post' または 'taxonomy'。
 * @param string $target 投稿タイプ名／タクソノミー名。
 * @param bool   $sorted true で記録、false で解除。
 */
function weblock_contents_sort_mark_sorted( $kind, $target, $sorted = true ) {
	$targets = weblock_contents_sort_sorted_targets();
	$key     = ( 'taxonomy' === $kind ) ? 'taxonomies' : 'post_types';
	if ( $sorted ) {
		if ( ! in_array( $target, $targets[ $key ], true ) ) {
			$targets[ $key ][] = $target;
		}
	} else {
		$targets[ $key ] = array_values( array_diff( $targets[ $key ], array( $target ) ) );
	}
	update_option( 'weblock_contents_sort_sorted', $targets );
}

/**
 * 並び替え対象にできる投稿タイプ一覧（管理画面に表示されるもの）。
 *
 * @return WP_Post_Type[]
 */
function weblock_contents_sort_post_types() {
	$types = get_post_types( array( 'show_ui' => true ), 'objects' );
	unset( $types['attachment'] );
	// 投稿・固定ページを先頭に寄せる。
	$ordered = array();
	foreach ( array( 'post', 'page' ) as $slug ) {
		if ( isset( $types[ $slug ] ) ) {
			$ordered[ $slug ] = $types[ $slug ];
			unset( $types[ $slug ] );
		}
	}
	return $ordered + $types;
}

/**
 * 並び替え対象にできるタクソノミー一覧（管理画面に表示されるもの）。
 *
 * @return WP_Taxonomy[]
 */
function weblock_contents_sort_taxonomies() {
	$taxonomies = get_taxonomies( array( 'show_ui' => true ), 'objects' );
	$ordered    = array();
	foreach ( array( 'category', 'post_tag' ) as $slug ) {
		if ( isset( $taxonomies[ $slug ] ) ) {
			$ordered[ $slug ] = $taxonomies[ $slug ];
			unset( $taxonomies[ $slug ] );
		}
	}
	return $ordered + $taxonomies;
}

/**
 * フロントの投稿クエリに並び順を自動適用する。
 *
 * - 管理画面・検索・フィード・個別表示には適用しない。
 * - 明示的に orderby が指定されたクエリは尊重する
 *   （orderby 未指定のクエリだけが対象。get_posts() はデフォルトで
 *   orderby=date が入るため対象外になる）。
 * - 並び替えを保存済みの投稿タイプだけが対象。
 *
 * @param WP_Query $query クエリ。
 */
function weblock_contents_sort_pre_get_posts( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query ) {
		return;
	}
	if ( $query->is_search() || $query->is_feed() || $query->is_singular() ) {
		return;
	}
	$settings = weblock_contents_sort_settings();
	if ( empty( $settings['auto_posts'] ) ) {
		return;
	}
	$orderby = $query->get( 'orderby' );
	if ( ! empty( $orderby ) ) {
		return; // 明示指定を尊重。
	}
	$sorted = weblock_contents_sort_sorted_targets();
	if ( empty( $sorted['post_types'] ) ) {
		return;
	}
	$post_type = $query->get( 'post_type' );
	if ( empty( $post_type ) ) {
		// ホーム／アーカイブのメインクエリは投稿が対象。
		if ( ! $query->is_main_query() || ! ( $query->is_home() || $query->is_archive() ) ) {
			return;
		}
		$post_type = array( 'post' );
	} elseif ( 'any' === $post_type ) {
		return;
	} else {
		$post_type = (array) $post_type;
	}
	foreach ( $post_type as $type ) {
		if ( ! in_array( $type, $sorted['post_types'], true ) ) {
			return; // 対象外の投稿タイプが混ざるクエリには適用しない。
		}
	}
	$query->set(
		'orderby',
		array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		)
	);
}
add_action( 'pre_get_posts', 'weblock_contents_sort_pre_get_posts' );

/**
 * get_terms() の並び順に `_wb_sort_order` を自動適用する。
 *
 * - 並び替えを保存済みのタクソノミー（単一指定）だけが対象。
 * - orderby がデフォルト（name）以外の明示指定は尊重する。
 * - args に 'wb_contents_sort' => false を渡すと無効化できる。
 *
 * @param array $clauses    SQL句。
 * @param array $taxonomies タクソノミー名の配列。
 * @param array $args       get_terms() の引数。
 * @return array
 */
function weblock_contents_sort_terms_clauses( $clauses, $taxonomies, $args ) {
	if ( isset( $args['wb_contents_sort'] ) && false === $args['wb_contents_sort'] ) {
		return $clauses;
	}
	$settings = weblock_contents_sort_settings();
	if ( empty( $settings['auto_terms'] ) ) {
		return $clauses;
	}
	$orderby = isset( $args['orderby'] ) ? $args['orderby'] : 'name';
	if ( ! in_array( $orderby, array( 'name', '' ), true ) ) {
		return $clauses; // 明示指定を尊重。
	}
	$taxonomies = (array) $taxonomies;
	if ( 1 !== count( $taxonomies ) ) {
		return $clauses;
	}
	$sorted = weblock_contents_sort_sorted_targets();
	if ( ! in_array( $taxonomies[0], $sorted['taxonomies'], true ) ) {
		return $clauses;
	}
	global $wpdb;
	$clauses['join']   .= " LEFT JOIN {$wpdb->termmeta} AS wbcs_tm ON ( t.term_id = wbcs_tm.term_id AND wbcs_tm.meta_key = '_wb_sort_order' )";
	$clauses['orderby'] = 'ORDER BY COALESCE( CAST( wbcs_tm.meta_value AS SIGNED ), 999999 ) ASC, t.name ASC';
	return $clauses;
}
add_filter( 'terms_clauses', 'weblock_contents_sort_terms_clauses', 10, 3 );

/**
 * 並び替え済みの投稿タイプで新規投稿されたら、末尾に付ける。
 * （menu_order=0 のままだと先頭に割り込んでしまうため）
 *
 * @param int     $post_id 投稿ID。
 * @param WP_Post $post    投稿。
 */
function weblock_contents_sort_new_post( $post_id, $post ) {
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! empty( $post->menu_order ) ) {
		return;
	}
	$sorted = weblock_contents_sort_sorted_targets();
	if ( ! in_array( $post->post_type, $sorted['post_types'], true ) ) {
		return;
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- menu_order の最大値取得。
	$max = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT MAX(menu_order) FROM {$wpdb->posts} WHERE post_type = %s AND post_parent = %d AND ID != %d",
			$post->post_type,
			(int) $post->post_parent,
			$post_id
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- save_post の再帰を避ける直接更新。
	$wpdb->update( $wpdb->posts, array( 'menu_order' => (int) $max + 1 ), array( 'ID' => $post_id ), array( '%d' ), array( '%d' ) );
	clean_post_cache( $post_id );
}
add_action( 'save_post', 'weblock_contents_sort_new_post', 20, 2 );

/**
 * 並び替え済みのタクソノミーで新規タームが作られたら、末尾に付ける。
 *
 * @param int    $term_id  タームID。
 * @param int    $tt_id    term_taxonomy ID。
 * @param string $taxonomy タクソノミー名。
 */
function weblock_contents_sort_new_term( $term_id, $tt_id, $taxonomy ) {
	$sorted = weblock_contents_sort_sorted_targets();
	if ( ! in_array( $taxonomy, $sorted['taxonomies'], true ) ) {
		return;
	}
	if ( '' !== get_term_meta( $term_id, '_wb_sort_order', true ) ) {
		return;
	}
	$term   = get_term( $term_id, $taxonomy );
	$parent = ( $term && ! is_wp_error( $term ) ) ? (int) $term->parent : 0;
	$terms  = get_terms(
		array(
			'taxonomy'         => $taxonomy,
			'hide_empty'       => false,
			'parent'           => $parent,
			'fields'           => 'ids',
			'wb_contents_sort' => false,
		)
	);
	$max = 0;
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $id ) {
			$value = get_term_meta( (int) $id, '_wb_sort_order', true );
			if ( '' !== $value ) {
				$max = max( $max, (int) $value );
			}
		}
	}
	update_term_meta( $term_id, '_wb_sort_order', $max + 1 );
}
add_action( 'created_term', 'weblock_contents_sort_new_term', 10, 3 );
