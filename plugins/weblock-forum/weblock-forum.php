<?php
/**
 * Plugin Name:       WeBlock Forum
 * Plugin URI:        https://weblock.works/
 * Description:       シンプルで軽いフォーラムプラグイン。不具合報告・質問・要望などのコミュニティを、インストールだけでサイトに追加できます。
 * Update URI:        https://weblock.works
 * Version:           0.0.4
 * Author:            WeBlock
 * Author URI:        https://weblock.works/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       weblock-forum
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * WeBlock Forum is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_FORUM_VERSION', '0.0.4' );
define( 'WEBLOCK_FORUM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBLOCK_FORUM_URL', plugin_dir_url( __FILE__ ) );
define( 'WEBLOCK_FORUM_OPTION', 'weblock_forum_settings' );

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */
function weblock_forum_defaults() {
	return array(
		'guest_posting' => 0,
		'notify_reply'  => 1,
		'per_page'      => 20,
		'accent_color'  => '#c80100',
		'topic_fields'  => array(),
		'login_url'     => '/login/',
		'register_url'  => '/register/',
		'discord_webhook_url' => '',
		'discord_notify_target' => 'both',
	);
}

function weblock_forum_settings() {
	$settings = get_option( WEBLOCK_FORUM_OPTION, array() );
	if ( ! is_array( $settings ) ) {
		$settings = array();
	}
	return array_merge( weblock_forum_defaults(), $settings );
}

function weblock_forum_setting( $key ) {
	$settings = weblock_forum_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/custom-fields.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/reactions.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/discord.php';

/* -------------------------------------------------------------------------
 * Post types
 * ---------------------------------------------------------------------- */
function weblock_forum_register_post_types() {
	register_post_type( 'wb_forum', array(
		'labels' => array(
			'name'          => __( 'フォーラム', 'weblock-forum' ),
			'singular_name' => __( 'フォーラム', 'weblock-forum' ),
			'add_new_item'  => __( 'フォーラムを追加', 'weblock-forum' ),
			'edit_item'     => __( 'フォーラムを編集', 'weblock-forum' ),
			'search_items'  => __( 'フォーラムを検索', 'weblock-forum' ),
			'not_found'     => __( 'フォーラムが見つかりません', 'weblock-forum' ),
			'menu_name'     => __( 'フォーラム', 'weblock-forum' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_icon'           => 'dashicons-format-chat',
		'menu_position'       => 26,
		'supports'            => array( 'title', 'editor', 'page-attributes' ),
		'rewrite'             => false,
		'exclude_from_search' => true,
	) );

	register_post_type( 'wb_topic', array(
		'labels' => array(
			'name'          => __( 'トピック', 'weblock-forum' ),
			'singular_name' => __( 'トピック', 'weblock-forum' ),
			'add_new_item'  => __( 'トピックを追加', 'weblock-forum' ),
			'edit_item'     => __( 'トピックを編集', 'weblock-forum' ),
			'search_items'  => __( 'トピックを検索', 'weblock-forum' ),
			'not_found'     => __( 'トピックが見つかりません', 'weblock-forum' ),
			'menu_name'     => __( 'トピック', 'weblock-forum' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'edit.php?post_type=wb_forum',
		'supports'            => array( 'title', 'editor', 'author', 'comments' ),
		'rewrite'             => false,
		'exclude_from_search' => true,
	) );
}
add_action( 'init', 'weblock_forum_register_post_types' );

/* -------------------------------------------------------------------------
 * Rewrite rules: /forum/, /forum/{forum}/, /forum/topic/{topic}/, /forum/my/
 * ---------------------------------------------------------------------- */
function weblock_forum_rewrite_rules() {
	add_rewrite_rule( '^forum/?$', 'index.php?wbf_page=index', 'top' );
	add_rewrite_rule( '^forum/my/?$', 'index.php?wbf_page=my', 'top' );
	add_rewrite_rule( '^forum/topic/([^/]+)/?$', 'index.php?wbf_page=topic&wbf_topic=$matches[1]', 'top' );
	add_rewrite_rule( '^forum/([^/]+)/?$', 'index.php?wbf_page=forum&wbf_forum=$matches[1]', 'top' );
}
add_action( 'init', 'weblock_forum_rewrite_rules' );

function weblock_forum_query_vars( $vars ) {
	$vars[] = 'wbf_page';
	$vars[] = 'wbf_forum';
	$vars[] = 'wbf_topic';
	$vars[] = 'wbf_paged';
	$vars[] = 'wbf_q';
	$vars[] = 'wbf_msg';
	return $vars;
}
add_filter( 'query_vars', 'weblock_forum_query_vars' );

function weblock_forum_template( $template ) {
	$page = get_query_var( 'wbf_page' );
	if ( ! $page ) {
		return $template;
	}
	$map = array(
		'index' => 'forum-index.php',
		'forum' => 'forum-single.php',
		'topic' => 'topic-single.php',
		'my'    => 'my-topics.php',
	);
	if ( isset( $map[ $page ] ) ) {
		$file = WEBLOCK_FORUM_DIR . 'templates/' . $map[ $page ];
		if ( file_exists( $file ) ) {
			return $file;
		}
	}
	return $template;
}
add_filter( 'template_include', 'weblock_forum_template' );

/* -------------------------------------------------------------------------
 * Activation / deactivation
 * ---------------------------------------------------------------------- */
function weblock_forum_activate() {
	weblock_forum_register_post_types();
	weblock_forum_rewrite_rules();

	$existing = get_posts( array(
		'post_type'      => 'wb_forum',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	if ( ! $existing ) {
		$forums = array(
			array(
				'title'   => '不具合の報告',
				'slug'    => 'bug-report',
				'content' => 'プロダクトの不具合はこちらへ。WordPress・PHP・テーマのバージョンと、再現手順をあわせて教えてください。',
			),
			array(
				'title'   => '使い方の質問',
				'slug'    => 'questions',
				'content' => '設定方法や使い方の質問はこちらへ。',
			),
			array(
				'title'   => '要望・リクエスト',
				'slug'    => 'requests',
				'content' => 'こんな機能・こんなブロックがほしい、という要望はこちらへ。',
			),
		);
		$order = 0;
		foreach ( $forums as $forum ) {
			wp_insert_post( array(
				'post_type'    => 'wb_forum',
				'post_status'  => 'publish',
				'post_title'   => $forum['title'],
				'post_name'    => $forum['slug'],
				'post_content' => $forum['content'],
				'menu_order'   => $order++,
			) );
		}
	}

	if ( false === get_option( WEBLOCK_FORUM_OPTION ) ) {
		add_option( WEBLOCK_FORUM_OPTION, weblock_forum_defaults() );
	}
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'weblock_forum_activate' );

function weblock_forum_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'weblock_forum_deactivate' );

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */
function weblock_forum_assets() {
	wp_enqueue_style(
		'weblock-forum',
		WEBLOCK_FORUM_URL . 'assets/css/forum.css',
		array(),
		WEBLOCK_FORUM_VERSION
	);
	$accent = sanitize_hex_color( (string) weblock_forum_setting( 'accent_color' ) );
	if ( $accent ) {
		wp_add_inline_style( 'weblock-forum', ':root{--wbf-accent:' . $accent . ';}' );
	}
	wp_enqueue_script(
		'weblock-forum',
		WEBLOCK_FORUM_URL . 'assets/js/forum.js',
		array(),
		WEBLOCK_FORUM_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'weblock_forum_assets' );

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */
function weblock_forum_url( $path = '' ) {
	return home_url( '/forum/' . ltrim( $path, '/' ) );
}

function weblock_forum_topic_url( $topic ) {
	$slug = is_object( $topic ) ? $topic->post_name : get_post_field( 'post_name', $topic );
	return weblock_forum_url( 'topic/' . $slug . '/' );
}

function weblock_forum_forum_url( $forum ) {
	$slug = is_object( $forum ) ? $forum->post_name : get_post_field( 'post_name', $forum );
	return weblock_forum_url( $slug . '/' );
}

function weblock_forum_get_forum_by_slug( $slug ) {
	$posts = get_posts( array(
		'post_type'      => 'wb_forum',
		'post_status'    => 'publish',
		'name'           => sanitize_title( $slug ),
		'posts_per_page' => 1,
	) );
	return $posts ? $posts[0] : null;
}

function weblock_forum_get_topic_by_slug( $slug ) {
	$posts = get_posts( array(
		'post_type'      => 'wb_topic',
		'post_status'    => 'publish',
		'name'           => sanitize_title( $slug ),
		'posts_per_page' => 1,
	) );
	return $posts ? $posts[0] : null;
}

function weblock_forum_can_post() {
	return is_user_logged_in() || (bool) weblock_forum_setting( 'guest_posting' );
}

function weblock_forum_is_admin() {
	return current_user_can( 'manage_options' ) || current_user_can( 'edit_others_posts' );
}

function weblock_forum_can_manage_topic( $topic ) {
	if ( weblock_forum_is_admin() ) {
		return true;
	}
	return is_user_logged_in() && (int) $topic->post_author === get_current_user_id();
}

function weblock_forum_author_name( $post ) {
	if ( $post->post_author ) {
		$name = get_the_author_meta( 'display_name', $post->post_author );
		if ( $name ) {
			return $name;
		}
	}
	$guest = get_post_meta( $post->ID, '_wbf_guest_name', true );
	return $guest ? $guest : __( 'ゲスト', 'weblock-forum' );
}

function weblock_forum_format_body( $text ) {
	return wpautop( make_clickable( wp_kses_post( $text ) ) );
}

function weblock_forum_time( $datetime ) {
	$time = strtotime( $datetime );
	if ( ! $time ) {
		return '';
	}
	$diff = current_time( 'timestamp' ) - $time; // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
	if ( $diff >= 0 && $diff < WEEK_IN_SECONDS ) {
		return sprintf(
			/* translators: %s: human-readable time difference */
			__( '%s前', 'weblock-forum' ),
			human_time_diff( $time, current_time( 'timestamp' ) ) // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		);
	}
	return date_i18n( 'Y年n月j日 H:i', $time );
}

function weblock_forum_touch_topic( $topic_id ) {
	update_post_meta( $topic_id, '_wbf_last_activity', current_time( 'mysql' ) );
}

/** Ensure topic meta defaults exist (also for topics created in wp-admin). */
function weblock_forum_topic_defaults( $post_id, $post ) {
	if ( 'wb_topic' !== $post->post_type || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$defaults = array(
		'_wbf_sticky'        => 0,
		'_wbf_solved'        => 0,
		'_wbf_closed'        => 0,
		'_wbf_views'         => 0,
		'_wbf_last_activity' => $post->post_date,
	);
	foreach ( $defaults as $key => $value ) {
		if ( '' === get_post_meta( $post_id, $key, true ) ) {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post', 'weblock_forum_topic_defaults', 10, 2 );

/** Topic query args: sticky first, then last activity. */
function weblock_forum_topic_query_args( $extra = array() ) {
	$args = array(
		'post_type'      => 'wb_topic',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, (int) weblock_forum_setting( 'per_page' ) ),
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'relation'        => 'AND',
			'sticky_clause'   => array(
				'key'     => '_wbf_sticky',
				'type'    => 'NUMERIC',
				'compare' => 'EXISTS',
			),
			'activity_clause' => array(
				'key'     => '_wbf_last_activity',
				'type'    => 'DATETIME',
				'compare' => 'EXISTS',
			),
		),
		'orderby'        => array(
			'sticky_clause'   => 'DESC',
			'activity_clause' => 'DESC',
		),
	);
	return array_merge( $args, $extra );
}

/* -------------------------------------------------------------------------
 * Front-end actions (POST)
 * ---------------------------------------------------------------------- */
function weblock_forum_redirect( $url, $msg = '' ) {
	if ( $msg ) {
		$url = add_query_arg( 'wbf_msg', $msg, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

function weblock_forum_handle_actions() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['wbf_action'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['wbf_action'] ) );
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbf_' . $action ) ) {
		wp_die( esc_html__( '不正なリクエストです。', 'weblock-forum' ) );
	}

	$current_url = wp_get_referer() ? wp_get_referer() : weblock_forum_url();

	/* ---- New topic ---- */
	if ( 'new_topic' === $action ) {
		$forum_id = isset( $_POST['wbf_forum_id'] ) ? absint( $_POST['wbf_forum_id'] ) : 0;
		$forum    = $forum_id ? get_post( $forum_id ) : null;
		if ( ! $forum || 'wb_forum' !== $forum->post_type ) {
			weblock_forum_redirect( weblock_forum_url(), 'error' );
		}
		if ( ! weblock_forum_can_post() ) {
			weblock_forum_redirect( weblock_forum_login_url( weblock_forum_forum_url( $forum ) ) );
		}
		$title = isset( $_POST['wbf_title'] ) ? sanitize_text_field( wp_unslash( $_POST['wbf_title'] ) ) : '';
		$body  = isset( $_POST['wbf_body'] ) ? wp_kses_post( wp_unslash( $_POST['wbf_body'] ) ) : '';
		if ( '' === $title || '' === trim( wp_strip_all_tags( $body ) ) ) {
			weblock_forum_redirect( weblock_forum_forum_url( $forum ), 'empty' );
		}
		$field_values = weblock_forum_collect_topic_fields();
		if ( is_wp_error( $field_values ) ) {
			weblock_forum_redirect( weblock_forum_forum_url( $forum ), 'empty' );
		}
		$logged_in = is_user_logged_in();
		$topic_id  = wp_insert_post( array(
			'post_type'      => 'wb_topic',
			'post_status'    => $logged_in ? 'publish' : 'pending',
			'post_title'     => $title,
			'post_content'   => $body,
			'post_author'    => $logged_in ? get_current_user_id() : 0,
			'comment_status' => 'open',
		), true );
		if ( is_wp_error( $topic_id ) ) {
			weblock_forum_redirect( weblock_forum_forum_url( $forum ), 'error' );
		}
		update_post_meta( $topic_id, '_wbf_forum_id', $forum_id );
		update_post_meta( $topic_id, '_wbf_fields', $field_values );
		update_post_meta( $topic_id, '_wbf_sticky', 0 );
		update_post_meta( $topic_id, '_wbf_solved', 0 );
		update_post_meta( $topic_id, '_wbf_closed', 0 );
		update_post_meta( $topic_id, '_wbf_views', 0 );
		weblock_forum_touch_topic( $topic_id );
		if ( ! $logged_in ) {
			$guest_name = isset( $_POST['wbf_guest_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wbf_guest_name'] ) ) : '';
			update_post_meta( $topic_id, '_wbf_guest_name', $guest_name );
			weblock_forum_redirect( weblock_forum_forum_url( $forum ), 'pending' );
		}
		weblock_forum_discord_topic( $topic_id );
		weblock_forum_redirect( weblock_forum_topic_url( $topic_id ), 'created' );
	}

	/* ---- Actions on an existing topic ---- */
	$topic_id = isset( $_POST['wbf_topic_id'] ) ? absint( $_POST['wbf_topic_id'] ) : 0;
	$topic    = $topic_id ? get_post( $topic_id ) : null;
	if ( ! $topic || 'wb_topic' !== $topic->post_type ) {
		weblock_forum_redirect( weblock_forum_url(), 'error' );
	}
	$topic_url = weblock_forum_topic_url( $topic );
	$forum_id  = (int) get_post_meta( $topic_id, '_wbf_forum_id', true );
	$forum     = $forum_id ? get_post( $forum_id ) : null;
	$forum_url = $forum ? weblock_forum_forum_url( $forum ) : weblock_forum_url();

	if ( 'reply' === $action ) {
		if ( get_post_meta( $topic_id, '_wbf_closed', true ) && ! weblock_forum_is_admin() ) {
			weblock_forum_redirect( $topic_url, 'closed' );
		}
		if ( ! weblock_forum_can_post() ) {
			weblock_forum_redirect( weblock_forum_login_url( $topic_url ) );
		}
		$body = isset( $_POST['wbf_body'] ) ? wp_kses_post( wp_unslash( $_POST['wbf_body'] ) ) : '';
		if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
			weblock_forum_redirect( $topic_url, 'empty' );
		}
		$user       = wp_get_current_user();
		$logged_in  = is_user_logged_in();
		$guest_name = isset( $_POST['wbf_guest_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wbf_guest_name'] ) ) : '';
		$comment_id = wp_insert_comment( array(
			'comment_post_ID'      => $topic_id,
			'comment_content'      => $body,
			'user_id'              => $logged_in ? $user->ID : 0,
			'comment_author'       => $logged_in ? $user->display_name : ( $guest_name ? $guest_name : __( 'ゲスト', 'weblock-forum' ) ),
			'comment_author_email' => $logged_in ? $user->user_email : '',
			'comment_approved'     => $logged_in ? 1 : 0,
			'comment_type'         => 'comment',
		) );
		if ( ! $comment_id ) {
			weblock_forum_redirect( $topic_url, 'error' );
		}
		weblock_forum_touch_topic( $topic_id );
		weblock_forum_notify_reply( $topic, $comment_id );
		if ( $logged_in ) { weblock_forum_discord_reply( $topic, $comment_id ); }
		weblock_forum_redirect( $topic_url . '#wbf-reply-' . $comment_id, $logged_in ? 'replied' : 'pending' );
	}

	if ( 'edit_topic' === $action ) {
		if ( ! weblock_forum_can_manage_topic( $topic ) ) {
			weblock_forum_redirect( $topic_url, 'error' );
		}
		$title = isset( $_POST['wbf_title'] ) ? sanitize_text_field( wp_unslash( $_POST['wbf_title'] ) ) : '';
		$body  = isset( $_POST['wbf_body'] ) ? wp_kses_post( wp_unslash( $_POST['wbf_body'] ) ) : '';
		if ( '' === $title || '' === trim( wp_strip_all_tags( $body ) ) ) {
			weblock_forum_redirect( $topic_url, 'empty' );
		}
		wp_update_post( array(
			'ID'           => $topic_id,
			'post_title'   => $title,
			'post_content' => $body,
		) );
		weblock_forum_redirect( $topic_url, 'updated' );
	}

	if ( 'delete_topic' === $action ) {
		if ( ! weblock_forum_can_manage_topic( $topic ) ) {
			weblock_forum_redirect( $topic_url, 'error' );
		}
		wp_trash_post( $topic_id );
		weblock_forum_redirect( $forum_url, 'deleted' );
	}

	if ( 'toggle_solved' === $action ) {
		if ( ! weblock_forum_can_manage_topic( $topic ) ) {
			weblock_forum_redirect( $topic_url, 'error' );
		}
		$solved = get_post_meta( $topic_id, '_wbf_solved', true ) ? 0 : 1;
		update_post_meta( $topic_id, '_wbf_solved', $solved );
		weblock_forum_redirect( $topic_url, $solved ? 'solved' : 'unsolved' );
	}

	if ( 'toggle_sticky' === $action || 'toggle_closed' === $action ) {
		if ( ! weblock_forum_is_admin() ) {
			weblock_forum_redirect( $topic_url, 'error' );
		}
		$key = 'toggle_sticky' === $action ? '_wbf_sticky' : '_wbf_closed';
		update_post_meta( $topic_id, $key, get_post_meta( $topic_id, $key, true ) ? 0 : 1 );
		weblock_forum_redirect( $topic_url, 'updated' );
	}

	/* ---- Reply edit / delete ---- */
	if ( 'edit_reply' === $action || 'delete_reply' === $action ) {
		$comment_id = isset( $_POST['wbf_comment_id'] ) ? absint( $_POST['wbf_comment_id'] ) : 0;
		$comment    = $comment_id ? get_comment( $comment_id ) : null;
		if ( ! $comment || (int) $comment->comment_post_ID !== $topic_id ) {
			weblock_forum_redirect( $topic_url, 'error' );
		}
		$can_manage = weblock_forum_is_admin()
			|| ( is_user_logged_in() && (int) $comment->user_id === get_current_user_id() );
		if ( ! $can_manage ) {
			weblock_forum_redirect( $topic_url, 'error' );
		}
		if ( 'delete_reply' === $action ) {
			wp_delete_comment( $comment_id, false );
			weblock_forum_redirect( $topic_url, 'deleted' );
		}
		$body = isset( $_POST['wbf_body'] ) ? wp_kses_post( wp_unslash( $_POST['wbf_body'] ) ) : '';
		if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
			weblock_forum_redirect( $topic_url, 'empty' );
		}
		wp_update_comment( array(
			'comment_ID'      => $comment_id,
			'comment_content' => $body,
		) );
		weblock_forum_redirect( $topic_url . '#wbf-reply-' . $comment_id, 'updated' );
	}

	weblock_forum_redirect( $current_url, 'error' );
}
add_action( 'template_redirect', 'weblock_forum_handle_actions' );

/** Mail the topic author when a reply is posted. */
function weblock_forum_notify_reply( $topic, $comment_id ) {
	if ( ! weblock_forum_setting( 'notify_reply' ) || ! $topic->post_author ) {
		return;
	}
	if ( is_user_logged_in() && (int) $topic->post_author === get_current_user_id() ) {
		return;
	}
	$author = get_userdata( $topic->post_author );
	if ( ! $author || ! $author->user_email ) {
		return;
	}
	$comment = get_comment( $comment_id );
	if ( ! $comment || '1' !== (string) $comment->comment_approved ) {
		return;
	}
	$subject = sprintf(
		/* translators: %s: site name */
		__( '[%s] フォーラムに返信がありました', 'weblock-forum' ),
		get_bloginfo( 'name' )
	);
	$body = sprintf(
		/* translators: 1: topic title, 2: reply author, 3: topic URL */
		__( "あなたのトピック「%1\$s」に、%2\$s さんから返信がありました。\n\n%3\$s\n", 'weblock-forum' ),
		$topic->post_title,
		$comment ? $comment->comment_author : '',
		weblock_forum_topic_url( $topic )
	);
	wp_mail( $author->user_email, $subject, $body );
}

/* -------------------------------------------------------------------------
 * Rendering helpers (shared by templates and the shortcode)
 * ---------------------------------------------------------------------- */
function weblock_forum_message() {
	$msg = get_query_var( 'wbf_msg' );
	if ( ! $msg ) {
		return;
	}
	$messages = array(
		'created'  => __( 'トピックを作成しました。', 'weblock-forum' ),
		'replied'  => __( '返信を投稿しました。', 'weblock-forum' ),
		'updated'  => __( '更新しました。', 'weblock-forum' ),
		'deleted'  => __( '削除しました。', 'weblock-forum' ),
		'solved'   => __( '解決済みにしました。', 'weblock-forum' ),
		'unsolved' => __( '解決済みを取り消しました。', 'weblock-forum' ),
		'pending'  => __( '投稿を受け付けました。承認後に表示されます。', 'weblock-forum' ),
		'empty'    => __( 'タイトルと本文を入力してください。', 'weblock-forum' ),
		'closed'   => __( 'このトピックはクローズされているため返信できません。', 'weblock-forum' ),
		'error'    => __( 'エラーが発生しました。もう一度お試しください。', 'weblock-forum' ),
	);
	if ( ! isset( $messages[ $msg ] ) ) {
		return;
	}
	$class = in_array( $msg, array( 'error', 'empty', 'closed' ), true ) ? 'wbf-notice wbf-notice--error' : 'wbf-notice';
	echo '<p class="' . esc_attr( $class ) . '">' . esc_html( $messages[ $msg ] ) . '</p>';
}


function weblock_forum_login_url( $redirect = '' ) {
	$path = (string) weblock_forum_setting( 'login_url' );
	$url  = apply_filters( 'weblock_forum_login_url', 0 === strpos( $path, 'http' ) ? $path : home_url( $path ) );
	if ( $redirect ) {
		$url = add_query_arg( 'redirect_to', $redirect, $url );
	}
	return $url;
}


function weblock_forum_register_url() {
	$path = (string) weblock_forum_setting( 'register_url' );
	return apply_filters( 'weblock_forum_register_url', 0 === strpos( $path, 'http' ) ? $path : home_url( $path ) );
}

function weblock_forum_badges( $topic ) {
	$out = '';
	if ( get_post_meta( $topic->ID, '_wbf_sticky', true ) ) {
		$out .= '<span class="wbf-badge wbf-badge--sticky" title="' . esc_attr__( '固定', 'weblock-forum' ) . '" aria-label="' . esc_attr__( '固定', 'weblock-forum' ) . '"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 3a1 1 0 0 1 .7.3l4 4a1 1 0 0 1-.4 1.6l-2.8.7-3.2 3.2.1 4.2a1 1 0 0 1-1.7.7L9.6 14.6l-4.3 4.3a1 1 0 0 1-1.4-1.4l4.3-4.3L5.1 10a1 1 0 0 1 .7-1.7l4.2.1 3.2-3.2.7-2.8A1 1 0 0 1 15.5 1.9L16 3z" transform="rotate(20 12 12)"/></svg></span>';
	}
	if ( get_post_meta( $topic->ID, '_wbf_solved', true ) ) {
		$out .= '<span class="wbf-badge wbf-badge--solved">' . esc_html__( '解決済み', 'weblock-forum' ) . '</span>';
	}
	if ( get_post_meta( $topic->ID, '_wbf_closed', true ) ) {
		$out .= '<span class="wbf-badge wbf-badge--closed">' . esc_html__( 'クローズ', 'weblock-forum' ) . '</span>';
	}
	return $out;
}

function weblock_forum_forum_stats( $forum_id ) {
	$topics = get_posts( array(
		'post_type'      => 'wb_topic',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'   => '_wbf_forum_id',
				'value' => $forum_id,
			),
		),
	) );
	$replies = 0;
	foreach ( $topics as $topic_id ) {
		$replies += (int) get_comments_number( $topic_id );
	}
	$last = null;
	if ( $topics ) {
		$last_posts = get_posts( weblock_forum_topic_query_args( array(
			'posts_per_page' => 1,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation'        => 'AND',
				array(
					'key'   => '_wbf_forum_id',
					'value' => $forum_id,
				),
				'sticky_clause'   => array(
					'key'     => '_wbf_sticky',
					'type'    => 'NUMERIC',
					'compare' => 'EXISTS',
				),
				'activity_clause' => array(
					'key'     => '_wbf_last_activity',
					'type'    => 'DATETIME',
					'compare' => 'EXISTS',
				),
			),
			'orderby'        => array( 'activity_clause' => 'DESC' ),
		) ) );
		$last = $last_posts ? $last_posts[0] : null;
	}
	return array(
		'topics'  => count( $topics ),
		'replies' => $replies,
		'last'    => $last,
	);
}

function weblock_forum_render_forum_list() {
	$forums = get_posts( array(
		'post_type'      => 'wb_forum',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'date'       => 'ASC',
		),
	) );
	ob_start();
	if ( ! $forums ) {
		echo '<p class="wbf-empty">' . esc_html__( 'フォーラムはまだありません。', 'weblock-forum' ) . '</p>';
		return ob_get_clean();
	}
	echo '<div class="wbf-forum-list">';
	foreach ( $forums as $forum ) {
		$stats = weblock_forum_forum_stats( $forum->ID );
		?>
		<article class="wbf-forum-card">
			<div class="wbf-forum-card__main">
				<h2 class="wbf-forum-card__title"><a href="<?php echo esc_url( weblock_forum_forum_url( $forum ) ); ?>"><?php echo esc_html( $forum->post_title ); ?></a></h2>
				<?php if ( $forum->post_content ) : ?>
					<p class="wbf-forum-card__desc"><?php echo esc_html( wp_strip_all_tags( $forum->post_content ) ); ?></p>
				<?php endif; ?>
				<p class="wbf-forum-card__counts">
					<?php
					printf(
						/* translators: 1: topic count, 2: reply count */
						esc_html__( 'トピック %1$s件 ／ 返信 %2$s件', 'weblock-forum' ),
						esc_html( number_format_i18n( $stats['topics'] ) ),
						esc_html( number_format_i18n( $stats['replies'] ) )
					);
					?>
				</p>
			</div>
			<div class="wbf-forum-card__last">
				<?php if ( $stats['last'] ) : ?>
					<p class="wbf-forum-card__last-label"><?php esc_html_e( '最終投稿', 'weblock-forum' ); ?></p>
					<p><a href="<?php echo esc_url( weblock_forum_topic_url( $stats['last'] ) ); ?>"><?php echo esc_html( $stats['last']->post_title ); ?></a></p>
					<p class="wbf-meta">
						<?php echo esc_html( weblock_forum_author_name( $stats['last'] ) ); ?> ／
						<?php echo esc_html( weblock_forum_time( get_post_meta( $stats['last']->ID, '_wbf_last_activity', true ) ) ); ?>
					</p>
				<?php else : ?>
					<p class="wbf-meta"><?php esc_html_e( 'まだ投稿がありません', 'weblock-forum' ); ?></p>
				<?php endif; ?>
			</div>
		</article>
		<?php
	}
	echo '</div>';
	return ob_get_clean();
}

function weblock_forum_shortcode() {
	return '<div class="wbf-wrap">' . weblock_forum_render_forum_list() . '</div>';
}
add_shortcode( 'weblock_forum', 'weblock_forum_shortcode' );

/** Topic list rows for a WP_Query of topics. */
function weblock_forum_render_topic_list( $query, $show_forum = false ) {
	if ( ! $query->have_posts() ) {
		echo '<p class="wbf-empty">' . esc_html__( 'トピックはまだありません。最初の投稿をしてみましょう。', 'weblock-forum' ) . '</p>';
		return;
	}
	echo '<div class="wbf-topic-list">';
	while ( $query->have_posts() ) {
		$query->the_post();
		$topic   = get_post();
		$forum   = null;
		if ( $show_forum ) {
			$forum_id = (int) get_post_meta( $topic->ID, '_wbf_forum_id', true );
			$forum    = $forum_id ? get_post( $forum_id ) : null;
		}
		?>
		<article class="wbf-topic-row">
			<div class="wbf-topic-row__avatar"><?php echo get_avatar( $topic->post_author, 44 ); ?></div>
			<div class="wbf-topic-row__main">
				<p class="wbf-topic-row__title">
					<?php echo weblock_forum_badges( $topic ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<a href="<?php echo esc_url( weblock_forum_topic_url( $topic ) ); ?>"><?php echo esc_html( $topic->post_title ); ?></a>
				</p>
			</div>
			<footer class="wbf-topic-row__footer">
				<span><?php echo esc_html( weblock_forum_author_name( $topic ) ); ?></span>
				<?php if ( $forum ) : ?><span>／ <a href="<?php echo esc_url( weblock_forum_forum_url( $forum ) ); ?>"><?php echo esc_html( $forum->post_title ); ?></a></span><?php endif; ?>
				<span><?php esc_html_e( '返信', 'weblock-forum' ); ?> <strong><?php echo esc_html( number_format_i18n( get_comments_number( $topic->ID ) ) ); ?></strong></span>
				<span><?php esc_html_e( '閲覧', 'weblock-forum' ); ?> <strong><?php echo esc_html( number_format_i18n( (int) get_post_meta( $topic->ID, '_wbf_views', true ) ) ); ?></strong></span>
				<span><?php echo esc_html( get_the_date( 'Y/m/d', $topic ) ); ?></span>
			</footer>
		</article>
		<?php
	}
	echo '</div>';
	wp_reset_postdata();
}

function weblock_forum_pagination( $query, $base_url ) {
	if ( $query->max_num_pages < 2 ) {
		return;
	}
	$current = max( 1, (int) get_query_var( 'wbf_paged' ) );
	$links   = paginate_links( array(
		'base'      => add_query_arg( 'wbf_paged', '%#%', $base_url ),
		'format'    => '',
		'current'   => $current,
		'total'     => $query->max_num_pages,
		'prev_text' => __( '前へ', 'weblock-forum' ),
		'next_text' => __( '次へ', 'weblock-forum' ),
	) );
	if ( $links ) {
		echo '<nav class="wbf-pagination">' . $links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/** Login prompt shown when posting requires an account. */
function weblock_forum_login_prompt( $redirect ) {
	?>
	<div class="wbf-login-prompt">
		<p><?php esc_html_e( '投稿にはログインが必要です。', 'weblock-forum' ); ?></p>
		<p>
			<a class="wbf-btn wbf-btn--primary" href="<?php echo esc_url( weblock_forum_login_url( $redirect ) ); ?>"><?php esc_html_e( 'ログイン', 'weblock-forum' ); ?></a>
			<?php if ( get_option( 'users_can_register' ) ) : ?>
				<a class="wbf-btn" href="<?php echo esc_url( weblock_forum_register_url() ); ?>"><?php esc_html_e( '会員登録', 'weblock-forum' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
	<?php
}

function weblock_forum_guest_name_field() {
	if ( is_user_logged_in() ) {
		return;
	}
	?>
	<label class="wbf-field">
		<span><?php esc_html_e( 'お名前', 'weblock-forum' ); ?></span>
		<input type="text" name="wbf_guest_name" required>
	</label>
	<?php
}

/* -------------------------------------------------------------------------
 * Admin: settings + topic meta box
 * ---------------------------------------------------------------------- */

/**
 * Admin assets: shared WeBlock Admin UI + Forum-specific additions.
 * Loaded only on the settings page and the forum/topic screens.
 *
 * @param string $hook Current admin page hook.
 */
function weblock_forum_admin_assets( $hook ) {
	$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$is_ours  = false !== strpos( (string) $hook, 'weblock-forum-settings' )
		|| ( $screen && in_array( $screen->post_type, array( 'wb_forum', 'wb_topic' ), true ) );
	if ( ! $is_ours ) {
		return;
	}
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_FORUM_URL . 'assets/css/admin-ui.css',
		array(),
		WEBLOCK_FORUM_VERSION
	);
	wp_enqueue_style(
		'weblock-forum-admin',
		WEBLOCK_FORUM_URL . 'assets/css/admin.css',
		array( 'weblock-admin-ui' ),
		WEBLOCK_FORUM_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_forum_admin_assets' );

/**
 * Shared admin header: brand bar with navigation + page title.
 *
 * @param string $active      Active nav key: forums|topics|settings.
 * @param string $title       Page title; empty renders the brand bar only
 *                            (forum/topic list & edit screens keep the
 *                            WordPress title below the bar).
 * @param string $description Optional description under the title.
 */
function weblock_forum_admin_header( $active, $title = '', $description = '' ) {
	$nav = array(
		'forums'   => array( __( 'フォーラム', 'weblock-forum' ), 'edit.php?post_type=wb_forum' ),
		'topics'   => array( __( 'トピック', 'weblock-forum' ), 'edit.php?post_type=wb_topic' ),
		'settings' => array( __( '設定', 'weblock-forum' ), 'admin.php?page=weblock-forum-settings' ),
	);
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_FORUM_URL . 'assets/weblock-logo.png' ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Forum</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_FORUM_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'フォーラム', 'weblock-forum' ); ?>">
				<?php foreach ( $nav as $key => $item ) : ?>
					<a class="wb-ui-nav__link<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( $item[1] ) ); ?>"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>
		<?php if ( $title ) : ?>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1><?php echo esc_html( $title ); ?></h1>
					<?php if ( $description ) : ?>
						<p class="wb-ui-header__desc"><?php echo esc_html( $description ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Brand bar on the forum/topic list & edit screens
 * (the settings page renders its own header with a title).
 */
function weblock_forum_admin_screen_header() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->post_type, array( 'wb_forum', 'wb_topic' ), true ) ) {
		return;
	}
	echo '<div class="wb-ui wbf-admin-screen-head">';
	weblock_forum_admin_header( 'wb_topic' === $screen->post_type ? 'topics' : 'forums' );
	echo '</div>';
}
add_action( 'all_admin_notices', 'weblock_forum_admin_screen_header' );

function weblock_forum_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=wb_forum',
		__( 'フォーラム設定', 'weblock-forum' ),
		__( '設定', 'weblock-forum' ),
		'manage_options',
		'weblock-forum-settings',
		'weblock_forum_settings_page'
	);
}
add_action( 'admin_menu', 'weblock_forum_admin_menu' );

function weblock_forum_register_settings() {
	register_setting( 'weblock_forum', WEBLOCK_FORUM_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'weblock_forum_sanitize_settings',
		'default'           => weblock_forum_defaults(),
	) );
}
add_action( 'admin_init', 'weblock_forum_register_settings' );

function weblock_forum_sanitize_settings( $input ) {
	$defaults = weblock_forum_defaults();
	if ( ! is_array( $input ) ) {
		return $defaults;
	}
	$accent = isset( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : '';
	return array(
		'guest_posting' => empty( $input['guest_posting'] ) ? 0 : 1,
		'notify_reply'  => empty( $input['notify_reply'] ) ? 0 : 1,
		'per_page'      => isset( $input['per_page'] ) ? max( 1, min( 100, absint( $input['per_page'] ) ) ) : $defaults['per_page'],
		'accent_color'  => $accent ? $accent : $defaults['accent_color'],
		'topic_fields'  => weblock_forum_sanitize_topic_fields( $input['topic_fields'] ?? array() ),
		'login_url'     => isset( $input['login_url'] ) && '' !== trim( (string) $input['login_url'] ) ? esc_url_raw( trim( (string) $input['login_url'] ) ) : $defaults['login_url'],
		'discord_webhook_url' => isset( $input['discord_webhook_url'] ) ? esc_url_raw( trim( (string) $input['discord_webhook_url'] ) ) : '',
		'discord_notify_target' => isset( $input['discord_notify_target'] ) && 'topics' === $input['discord_notify_target'] ? 'topics' : 'both',
		'register_url'  => isset( $input['register_url'] ) && '' !== trim( (string) $input['register_url'] ) ? esc_url_raw( trim( (string) $input['register_url'] ) ) : $defaults['register_url'],
	);
}

function weblock_forum_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = weblock_forum_settings();
	?>
	<div class="wrap wb-ui">
		<?php
		weblock_forum_admin_header(
			'settings',
			__( 'フォーラム設定', 'weblock-forum' ),
			__( 'ゲスト投稿・返信通知・表示件数・アクセントカラーと、トピック作成フォームの入力項目を設定できます。', 'weblock-forum' )
		);
		settings_errors();
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'weblock_forum' ); ?>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '基本設定', 'weblock-forum' ); ?></h2>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'ゲスト投稿', 'weblock-forum' ); ?><p class="wb-ui-desc-text"><?php esc_html_e( 'ログインしていない訪問者の投稿は、承認後に表示されます。', 'weblock-forum' ); ?></p></th>
						<td>
							<label class="wb-ui-toggle">
								<input type="checkbox" name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[guest_posting]" value="1" <?php checked( $settings['guest_posting'] ); ?>>
								<span><?php esc_html_e( 'ログインしていない訪問者の投稿を許可する（承認後に表示されます）', 'weblock-forum' ); ?></span>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '返信メール通知', 'weblock-forum' ); ?><p class="wb-ui-desc-text"><?php esc_html_e( 'トピック作成者へメールで知らせます。', 'weblock-forum' ); ?></p></th>
						<td>
							<label class="wb-ui-toggle">
								<input type="checkbox" name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[notify_reply]" value="1" <?php checked( $settings['notify_reply'] ); ?>>
								<span><?php esc_html_e( 'トピックに返信が付いたら作成者へメールで知らせる', 'weblock-forum' ); ?></span>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wbf-per-page"><?php esc_html_e( '1ページのトピック数', 'weblock-forum' ); ?></label></th>
						<td>
							<input type="number" id="wbf-per-page" min="1" max="100"
								name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[per_page]"
								value="<?php echo esc_attr( $settings['per_page'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wbf-accent"><?php esc_html_e( 'アクセントカラー', 'weblock-forum' ); ?></label></th>
						<td>
							<input type="color" id="wbf-accent"
								name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[accent_color]"
								value="<?php echo esc_attr( $settings['accent_color'] ); ?>">
							<code><?php echo esc_html( $settings['accent_color'] ); ?></code>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wbf-login-url"><?php esc_html_e( 'ログインボタンの遷移先', 'weblock-forum' ); ?></label></th>
						<td><input type="text" id="wbf-login-url" name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[login_url]" value="<?php echo esc_attr( $settings['login_url'] ); ?>" placeholder="/login/"><p class="description"><?php esc_html_e( 'パーマリンク（例: /login/）またはURLを指定できます。空欄の場合は /login/ になります。', 'weblock-forum' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="wbf-register-url"><?php esc_html_e( '会員登録ボタンの遷移先', 'weblock-forum' ); ?></label></th>
						<td><input type="text" id="wbf-register-url" name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[register_url]" value="<?php echo esc_attr( $settings['register_url'] ); ?>" placeholder="/register/"><p class="description"><?php esc_html_e( 'パーマリンク（例: /register/）またはURLを指定できます。空欄の場合は /register/ になります。', 'weblock-forum' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="wbf-discord-webhook"><?php esc_html_e( 'Discord Webhook URL', 'weblock-forum' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( '新規トピック・返信をDiscordチャンネルへ通知します。空欄なら通知しません。', 'weblock-forum' ); ?></p></th>
						<td><input type="url" id="wbf-discord-webhook" name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[discord_webhook_url]" value="<?php echo esc_attr( $settings['discord_webhook_url'] ); ?>" placeholder="https://discord.com/api/webhooks/..." autocomplete="off" style="width:min(560px,100%)"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wbf-discord-target"><?php esc_html_e( 'Discord通知対象', 'weblock-forum' ); ?></label></th>
						<td><select id="wbf-discord-target" name="<?php echo esc_attr( WEBLOCK_FORUM_OPTION ); ?>[discord_notify_target]"><option value="both" <?php selected( $settings['discord_notify_target'], 'both' ); ?>><?php esc_html_e( 'トピック＋返信', 'weblock-forum' ); ?></option><option value="topics" <?php selected( $settings['discord_notify_target'], 'topics' ); ?>><?php esc_html_e( 'トピックのみ', 'weblock-forum' ); ?></option></select></td>
					</tr>
				</table>
			</div>
			<?php weblock_forum_fields_builder_html(); ?>
			<div class="wb-ui-footer-actions">
				<?php submit_button( __( '変更を保存', 'weblock-forum' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( 'フォーラムのURL・ショートコード', 'weblock-forum' ); ?></h2>
			</div>
			<p>
				<?php esc_html_e( 'フォーラム一覧:', 'weblock-forum' ); ?>
				<a href="<?php echo esc_url( weblock_forum_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( weblock_forum_url() ); ?></a>
				／ <?php esc_html_e( 'ショートコード:', 'weblock-forum' ); ?> <code>[weblock_forum]</code>
			</p>
		</div>
	</div>
	<?php
}

function weblock_forum_topic_meta_box() {
	add_meta_box(
		'wbf_topic_info',
		__( 'フォーラム情報', 'weblock-forum' ),
		'weblock_forum_topic_meta_box_html',
		'wb_topic',
		'side'
	);
}
add_action( 'add_meta_boxes', 'weblock_forum_topic_meta_box' );

function weblock_forum_topic_meta_box_html( $post ) {
	wp_nonce_field( 'wbf_topic_meta', 'wbf_topic_meta_nonce' );
	$forums   = get_posts( array(
		'post_type'      => 'wb_forum',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'date'       => 'ASC',
		),
	) );
	$forum_id = (int) get_post_meta( $post->ID, '_wbf_forum_id', true );
	?>
	<div class="wb-ui wbf-admin-metabox">
	<p>
		<label for="wbf-forum-id"><?php esc_html_e( '所属フォーラム', 'weblock-forum' ); ?></label><br>
		<select id="wbf-forum-id" name="wbf_forum_id">
			<option value="0"><?php esc_html_e( '— 選択してください —', 'weblock-forum' ); ?></option>
			<?php foreach ( $forums as $forum ) : ?>
				<option value="<?php echo esc_attr( $forum->ID ); ?>" <?php selected( $forum_id, $forum->ID ); ?>>
					<?php echo esc_html( $forum->post_title ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>
	<?php
	$flags = array(
		'_wbf_sticky' => __( '固定トピック', 'weblock-forum' ),
		'_wbf_solved' => __( '解決済み', 'weblock-forum' ),
		'_wbf_closed' => __( 'クローズ（返信不可）', 'weblock-forum' ),
	);
	foreach ( $flags as $key => $label ) :
		?>
		<p>
			<label class="wb-ui-toggle">
				<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1"
					<?php checked( get_post_meta( $post->ID, $key, true ) ); ?>>
				<span><?php echo esc_html( $label ); ?></span>
			</label>
		</p>
	<?php endforeach; ?>
	<p>
		<span class="wb-ui-badge"><?php esc_html_e( '閲覧数:', 'weblock-forum' ); ?> <?php echo esc_html( number_format_i18n( (int) get_post_meta( $post->ID, '_wbf_views', true ) ) ); ?></span>
	</p>
	</div>
	<?php
}

function weblock_forum_save_topic_meta( $post_id, $post ) {
	if ( 'wb_topic' !== $post->post_type || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['wbf_topic_meta_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbf_topic_meta_nonce'] ) ), 'wbf_topic_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['wbf_forum_id'] ) ) {
		update_post_meta( $post_id, '_wbf_forum_id', absint( $_POST['wbf_forum_id'] ) );
	}
	foreach ( array( '_wbf_sticky', '_wbf_solved', '_wbf_closed' ) as $key ) {
		update_post_meta( $post_id, $key, empty( $_POST[ $key ] ) ? 0 : 1 );
	}
}
add_action( 'save_post', 'weblock_forum_save_topic_meta', 10, 2 );

/* WeBlock self-hosted updates */
require_once plugin_dir_path( __FILE__ ) . 'includes/weblock-update-checker.php';
weblock_update_checker_init( 'forum', __FILE__, '0.0.4', 'WeBlock Forum' );
