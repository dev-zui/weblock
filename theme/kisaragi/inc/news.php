<?php
/**
 * KISARAGI news custom post type（お知らせ）.
 *
 * テーマ標準のカスタム投稿タイプ「お知らせ」（ksg_news、URL: /news/）と
 * 専用カテゴリー「お知らせカテゴリー」（ksg_news_cat、URL: /news-cat/）。
 * 通常投稿のカテゴリーで運用する形ではなく、コーポレート／オウンドメディア
 * でもそのまま使えるよう、投稿とは分けて管理できる。
 *
 * オン／オフは管理画面「KISARAGI設定 > 基本設定」の
 * 「お知らせ（カスタム投稿）」で切り替える（初期値ON）。
 * オフにすると投稿タイプ自体を登録しないため、管理画面メニュー・
 * フロント（/news/ 等）・検索・サイトマップのいずれにも出なくなる。
 * 登録済みのお知らせ記事データは削除されないので、再度オンにすれば戻る。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * お知らせカスタム投稿が有効か。
 *
 * 正式な切り替え方法は管理画面「KISARAGI設定 > 基本設定」の設定UI。
 * フィルタ kisaragi_news_enabled は子テーマ等からの上書き用（補助）。
 *
 * @return bool
 */
function kisaragi_news_enabled() {
	// 機能停止タブの stop_news と同期するが、不整合時も停止を優先する。
	$enabled = (bool) kisaragi_setting( 'news_enabled' ) && ! kisaragi_setting( 'stop_news' );
	return (bool) apply_filters( 'kisaragi_news_enabled', $enabled );
}

/**
 * お知らせ投稿タイプ名。
 *
 * @return string
 */
function kisaragi_news_post_type() {
	return 'ksg_news';
}

/**
 * お知らせカテゴリーのタクソノミー名。
 *
 * @return string
 */
function kisaragi_news_taxonomy() {
	return 'ksg_news_cat';
}

/**
 * 投稿に付いている「表示用カテゴリー」ターム一覧。
 *
 * 通常投稿は category、お知らせは ksg_news_cat を返す。
 * カード・詳細・お知らせリストのカテゴリピル表示で共用する。
 *
 * @param int|WP_Post|null $post 投稿（省略時は現在の投稿）。
 * @return WP_Term[] ターム一覧（無ければ空配列）。
 */
function kisaragi_post_display_terms( $post = null ) {
	$post_id   = $post ? ( is_object( $post ) ? (int) $post->ID : (int) $post ) : (int) get_the_ID();
	$post_type = $post_id ? get_post_type( $post_id ) : '';
	if ( kisaragi_news_post_type() === $post_type ) {
		$terms = get_the_terms( $post_id, kisaragi_news_taxonomy() );
		return ( $terms && ! is_wp_error( $terms ) ) ? $terms : array();
	}
	// カスタム投稿タイプは専用タクソノミー（階層あり・公開）のタームを優先表示する。
	if ( $post_type && 'post' !== $post_type ) {
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $tax ) {
			if ( empty( $tax->public ) || empty( $tax->hierarchical ) ) {
				continue;
			}
			$terms = get_the_terms( $post_id, $tax->name );
			if ( $terms && ! is_wp_error( $terms ) ) {
				return $terms;
			}
		}
	}
	$cats = $post_id ? get_the_category( $post_id ) : array();
	return $cats ? $cats : array();
}

function kisaragi_register_news_type() {
	if ( ! kisaragi_news_enabled() ) {
		return;
	}

	register_taxonomy( kisaragi_news_taxonomy(), array( kisaragi_news_post_type() ), array(
		'labels'            => array(
			'name'          => __( 'お知らせカテゴリー', 'kisaragi' ),
			'singular_name' => __( 'お知らせカテゴリー', 'kisaragi' ),
			'search_items'  => __( 'お知らせカテゴリーを検索', 'kisaragi' ),
			'all_items'     => __( 'すべてのお知らせカテゴリー', 'kisaragi' ),
			'edit_item'     => __( 'お知らせカテゴリーを編集', 'kisaragi' ),
			'update_item'   => __( 'お知らせカテゴリーを更新', 'kisaragi' ),
			'add_new_item'  => __( '新しいお知らせカテゴリーを追加', 'kisaragi' ),
			'new_item_name' => __( '新しいお知らせカテゴリー名', 'kisaragi' ),
			'menu_name'     => __( 'お知らせカテゴリー', 'kisaragi' ),
		),
		'public'            => true,
		'publicly_queryable' => true,
		'hierarchical'      => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_nav_menus' => true,
		'show_in_rest'      => true,
		'query_var'         => true,
		'rewrite'           => array( 'slug' => 'news-cat', 'with_front' => false ),
	) );

	register_post_type( kisaragi_news_post_type(), array(
		'labels'              => array(
			'name'                  => __( 'お知らせ', 'kisaragi' ),
			'singular_name'         => __( 'お知らせ', 'kisaragi' ),
			'menu_name'             => __( 'お知らせ', 'kisaragi' ),
			'name_admin_bar'        => __( 'お知らせ', 'kisaragi' ),
			'add_new'               => __( '新規追加', 'kisaragi' ),
			'add_new_item'          => __( '新しいお知らせを追加', 'kisaragi' ),
			'edit_item'             => __( 'お知らせを編集', 'kisaragi' ),
			'new_item'              => __( '新しいお知らせ', 'kisaragi' ),
			'view_item'             => __( 'お知らせを表示', 'kisaragi' ),
			'view_items'            => __( 'お知らせ一覧を表示', 'kisaragi' ),
			'search_items'          => __( 'お知らせを検索', 'kisaragi' ),
			'not_found'             => __( 'お知らせが見つかりませんでした', 'kisaragi' ),
			'not_found_in_trash'    => __( 'ゴミ箱にお知らせはありません', 'kisaragi' ),
			'all_items'             => __( 'お知らせ一覧', 'kisaragi' ),
			'archives'              => __( 'お知らせ一覧', 'kisaragi' ),
			'insert_into_item'      => __( 'お知らせに挿入', 'kisaragi' ),
			'uploaded_to_this_item' => __( 'このお知らせへのアップロード', 'kisaragi' ),
			'featured_image'        => __( 'アイキャッチ画像', 'kisaragi' ),
			'set_featured_image'    => __( 'アイキャッチ画像を設定', 'kisaragi' ),
			'remove_featured_image' => __( 'アイキャッチ画像を削除', 'kisaragi' ),
			'use_featured_image'    => __( 'アイキャッチ画像として使用', 'kisaragi' ),
		),
		'description'         => __( 'サイトのお知らせ・プレスリリース等を投稿するカスタム投稿タイプです。', 'kisaragi' ),
		'public'              => true,
		'publicly_queryable'  => true,
		'exclude_from_search' => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => true,
		'show_in_admin_bar'   => true,
		'show_in_rest'        => true,
		'menu_position'       => 5,
		'menu_icon'           => 'dashicons-megaphone',
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
		'hierarchical'        => false,
		'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'comments' ),
		'taxonomies'          => array( kisaragi_news_taxonomy() ),
		'has_archive'         => 'news',
		'query_var'           => true,
		'rewrite'             => array( 'slug' => 'news', 'with_front' => false ),
	) );
}
add_action( 'init', 'kisaragi_register_news_type' );

/**
 * オン／オフ切替・テーマ有効化・設定インポート／リセットの直後に
 * リライトルールを再生成する。
 *
 * 設定保存リクエスト内では旧設定で投稿タイプが登録済みのため、その場で
 * flush しても新しい状態のルールにならない。そこでフラグを立てておき、
 * 次のリクエストの init（投稿タイプ登録後）で一度だけ flush する。
 */
function kisaragi_news_maybe_flush_rewrite() {
	if ( get_option( 'ksg_news_flush_pending' ) ) {
		delete_option( 'ksg_news_flush_pending' );
		flush_rewrite_rules( false );
	}
}
add_action( 'init', 'kisaragi_news_maybe_flush_rewrite', 20 );

/** テーマ有効化直後も、次リクエストで /news/ 等のルールを確実に生成する。 */
function kisaragi_news_flush_on_switch() {
	update_option( 'ksg_news_flush_pending', 1 );
}
add_action( 'after_switch_theme', 'kisaragi_news_flush_on_switch' );
