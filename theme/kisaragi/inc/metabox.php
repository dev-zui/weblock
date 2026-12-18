<?php
/**
 * KISARAGI per-post settings metabox（投稿単位の上書き設定）。
 *
 * 全項目「テーマ設定に従う」がデフォルトで、未設定の既存投稿の表示は変わらない。
 * 旧チェックボックス（_ksg_hide_sidebar 等）は互換のため残し、新しい
 * セレクト項目が設定されていればそちらを優先する。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 旧チェックボックス項目（互換維持）。 */
function kisaragi_metabox_fields() {
	return array(
		'_ksg_hide_sidebar'  => __( 'サイドバーを非表示にする', 'kisaragi' ),
		'_ksg_fullwidth'     => __( 'フルワイド表示（サイドバーなし・全幅）', 'kisaragi' ),
		'_ksg_hide_title'    => __( 'タイトルを非表示にする', 'kisaragi' ),
		'_ksg_hide_toc'      => __( '目次を非表示にする', 'kisaragi' ),
		'_ksg_show_pr'       => __( 'PR表記（広告表記）を表示する', 'kisaragi' ),
		'_ksg_hide_thumb'    => __( 'アイキャッチ画像を非表示にする', 'kisaragi' ),
		'_ksg_hide_header'   => __( 'ヘッダーを非表示にする（LP用）', 'kisaragi' ),
		'_ksg_hide_footer'   => __( 'フッターを非表示にする（LP用）', 'kisaragi' ),
	);
}

/** セレクト式の上書き項目: キー => array(label, choices)。空文字＝テーマ設定に従う。 */
function kisaragi_metabox_select_fields() {
	$inherit = __( 'テーマ設定に従う', 'kisaragi' );
	$show    = __( '表示する', 'kisaragi' );
	$hide    = __( '表示しない', 'kisaragi' );
	return array(
		'_ksg_toc_mode'       => array( __( '目次', 'kisaragi' ), array( '' => $inherit, 'show' => $show, 'hide' => $hide ) ),
		'_ksg_pr_mode'        => array( __( 'PR表記', 'kisaragi' ), array( '' => $inherit, 'show' => $show, 'hide' => $hide ) ),
		'_ksg_sidebar_pos'    => array( __( 'サイドバー位置', 'kisaragi' ), array( '' => $inherit, 'right' => __( '右', 'kisaragi' ), 'left' => __( '左', 'kisaragi' ), 'none' => __( 'なし', 'kisaragi' ) ) ),
		'_ksg_content_width'  => array( __( 'コンテンツ幅', 'kisaragi' ), array( '' => __( '標準', 'kisaragi' ), 'wide' => __( '広い', 'kisaragi' ), 'full' => __( 'フル', 'kisaragi' ) ) ),
		'_ksg_title_position' => array( __( 'タイトル表示位置', 'kisaragi' ), array( '' => $inherit, 'before_thumb' => __( 'アイキャッチの上（画像はタイトルの下）', 'kisaragi' ), 'after_thumb' => __( 'アイキャッチの下（画像はタイトルの上）', 'kisaragi' ), 'hide' => $hide ) ),
		'_ksg_thumb_mode'     => array( __( 'アイキャッチ画像', 'kisaragi' ), array( '' => $inherit, 'show' => $show, 'hide' => $hide ) ),
		'_ksg_share_mode'     => array( __( 'シェアボタン', 'kisaragi' ), array( '' => $inherit, 'show' => $show, 'hide' => $hide ) ),
		'_ksg_related_mode'   => array( __( '関連記事', 'kisaragi' ), array( '' => $inherit, 'show' => $show, 'hide' => $hide ) ),
	);
}

function kisaragi_add_metabox() {
	foreach ( array( 'post', 'page', kisaragi_news_post_type() ) as $screen ) {
		add_meta_box(
			'kisaragi-settings',
			__( 'KISARAGI 記事設定', 'kisaragi' ),
			'kisaragi_metabox_html',
			$screen,
			'side',
			'default'
		);
	}
}
add_action( 'add_meta_boxes', 'kisaragi_add_metabox' );

function kisaragi_metabox_html( $post ) {
	wp_nonce_field( 'kisaragi_metabox', 'kisaragi_metabox_nonce' );
	echo '<div class="ksg-admin-form">';
	foreach ( kisaragi_metabox_select_fields() as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $field[0] ) . '</strong></label><br>';
		echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" style="width:100%">';
		foreach ( $field[1] as $choice_value => $choice_label ) {
			echo '<option value="' . esc_attr( $choice_value ) . '"' . selected( $value, $choice_value, false ) . '>' . esc_html( $choice_label ) . '</option>';
		}
		echo '</select></p>';
	}
	echo '<p><label for="_ksg_youtube_url"><strong>' . esc_html__( 'YouTubeサムネイル（URL）', 'kisaragi' ) . '</strong></label><br>';
	echo '<input type="url" id="_ksg_youtube_url" name="_ksg_youtube_url" style="width:100%;font-size:16px" value="' . esc_url( get_post_meta( $post->ID, '_ksg_youtube_url', true ) ) . '" placeholder="https://www.youtube.com/watch?v=...">';
	echo '<span class="description">' . esc_html__( '設定すると一覧のサムネイルが動画サムネイルになり、記事詳細のアイキャッチ位置に埋め込みプレイヤーが表示されます（アイキャッチより優先）。', 'kisaragi' ) . '</span></p>';
	$yt_pip_checked = get_post_meta( $post->ID, '_ksg_youtube_pip', true ) ? ' checked' : '';
	echo '<p><label><input type="checkbox" name="_ksg_youtube_pip" value="1"' . $yt_pip_checked . '> ' . esc_html__( '記事内でスクロール追従（PiP）', 'kisaragi' ) . '</label></p>'; // phpcs:ignore -- checked is static.
	echo '<p><label for="_ksg_pr_text"><strong>' . esc_html__( 'PR表記の文言（上書き）', 'kisaragi' ) . '</strong></label><br>';
	echo '<input type="text" id="_ksg_pr_text" name="_ksg_pr_text" style="width:100%" value="' . esc_attr( get_post_meta( $post->ID, '_ksg_pr_text', true ) ) . '" placeholder="' . esc_attr( kisaragi_mod( 'pr_text' ) ) . '"></p>';
	foreach ( kisaragi_metabox_fields() as $key => $label ) {
		$checked = get_post_meta( $post->ID, $key, true ) ? ' checked' : '';
		echo '<p><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1"' . $checked . '> ' . esc_html( $label ) . '</label></p>'; // phpcs:ignore -- checked is static.
	}
	echo '<p><label for="_ksg_redirect_url"><strong>' . esc_html__( 'リダイレクトURL（任意）', 'kisaragi' ) . '</strong></label><br>';
	echo '<input type="url" id="_ksg_redirect_url" name="_ksg_redirect_url" style="width:100%" value="' . esc_url( get_post_meta( $post->ID, '_ksg_redirect_url', true ) ) . '" placeholder="https://">';
	echo '<span class="description">' . esc_html__( '設定すると、この記事を開いた訪問者をそのURLへ転送します（プレビュー時は転送しません）。', 'kisaragi' ) . '</span></p>';
	if ( current_user_can( 'unfiltered_html' ) ) {
		echo '<p><label for="_ksg_custom_css"><strong>' . esc_html__( 'カスタムCSS（この記事のみ）', 'kisaragi' ) . '</strong></label><br>';
		echo '<textarea id="_ksg_custom_css" name="_ksg_custom_css" rows="5" style="width:100%" class="code">' . esc_textarea( get_post_meta( $post->ID, '_ksg_custom_css', true ) ) . '</textarea>';
		echo '<span class="description">' . esc_html__( '管理者（unfiltered_html権限）のみ保存できます。', 'kisaragi' ) . '</span></p>';
	}
	echo '<p class="description">' . esc_html__( '固定ページはテンプレート「ブロック全幅」も使えます。', 'kisaragi' ) . '</p>';
	echo '</div>';
}

function kisaragi_save_metabox( $post_id ) {
	if ( ! isset( $_POST['kisaragi_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kisaragi_metabox_nonce'] ) ), 'kisaragi_metabox' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array_keys( kisaragi_metabox_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, 1 );
		} else {
			delete_post_meta( $post_id, $key );
		}
	}
	foreach ( kisaragi_metabox_select_fields() as $key => $field ) {
		$value = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';
		if ( '' === $value || ! array_key_exists( $value, $field[1] ) ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
	$pr_text = isset( $_POST['_ksg_pr_text'] ) ? sanitize_text_field( wp_unslash( $_POST['_ksg_pr_text'] ) ) : '';
	if ( '' === $pr_text ) {
		delete_post_meta( $post_id, '_ksg_pr_text' );
	} else {
		update_post_meta( $post_id, '_ksg_pr_text', $pr_text );
	}
	$youtube_url = isset( $_POST['_ksg_youtube_url'] ) ? esc_url_raw( wp_unslash( $_POST['_ksg_youtube_url'] ) ) : '';
	$youtube_id  = kisaragi_youtube_extract_id( $youtube_url );
	if ( '' === $youtube_id ) {
		delete_post_meta( $post_id, '_ksg_youtube_id' );
		delete_post_meta( $post_id, '_ksg_youtube_url' );
		delete_post_meta( $post_id, '_ksg_youtube_pip' );
	} else {
		update_post_meta( $post_id, '_ksg_youtube_id', $youtube_id );
		update_post_meta( $post_id, '_ksg_youtube_url', $youtube_url );
		if ( isset( $_POST['_ksg_youtube_pip'] ) ) {
			update_post_meta( $post_id, '_ksg_youtube_pip', 1 );
		} else {
			delete_post_meta( $post_id, '_ksg_youtube_pip' );
		}
	}
	$redirect = isset( $_POST['_ksg_redirect_url'] ) ? esc_url_raw( wp_unslash( $_POST['_ksg_redirect_url'] ) ) : '';
	if ( '' === $redirect ) {
		delete_post_meta( $post_id, '_ksg_redirect_url' );
	} else {
		update_post_meta( $post_id, '_ksg_redirect_url', $redirect );
	}
	// カスタムCSSは管理者相当（unfiltered_html）権限者のみ保存できる。
	if ( isset( $_POST['_ksg_custom_css'] ) && current_user_can( 'unfiltered_html' ) ) {
		$css = wp_unslash( $_POST['_ksg_custom_css'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- 権限確認済み、下でstyleタグ混入を除去。
		$css = str_ireplace( array( '</style', '<style' ), '', (string) $css );
		if ( '' === trim( $css ) ) {
			delete_post_meta( $post_id, '_ksg_custom_css' );
		} else {
			update_post_meta( $post_id, '_ksg_custom_css', $css );
		}
	}
}
add_action( 'save_post', 'kisaragi_save_metabox' );

/* -------------------------------------------------------------------------
 * 上書き判定ヘルパー
 * ---------------------------------------------------------------------- */
/** 表示モード（show/hide/空）＋テーマ設定＋旧チェックから表示可否を決める。 */
function kisaragi_post_show_override( $post_id, $mode_key, $theme_key, $legacy_key = '' ) {
	$mode = get_post_meta( $post_id, $mode_key, true );
	if ( 'show' === $mode ) {
		$show = true;
	} elseif ( 'hide' === $mode ) {
		$show = false;
	} elseif ( $legacy_key && '_ksg_show_pr' === $legacy_key && get_post_meta( $post_id, $legacy_key, true ) ) {
		$show = true;
	} else {
		$show = (bool) kisaragi_mod( $theme_key );
	}
	/**
	 * 投稿単位の表示可否（PR・シェア・関連記事等）を変更する。
	 *
	 * @param bool   $show       表示する場合はtrue。
	 * @param int    $post_id    投稿ID。
	 * @param string $mode_key   投稿メタキー。
	 * @param string $theme_key  テーマ設定キー。
	 * @param string $legacy_key 旧メタキー。
	 */
	return (bool) apply_filters( 'kisaragi_post_show_override', $show, $post_id, $mode_key, $theme_key, $legacy_key );
}

function kisaragi_post_pr_text( $post_id ) {
	$override = get_post_meta( $post_id, '_ksg_pr_text', true );
	$text     = '' !== trim( (string) $override ) ? $override : kisaragi_mod( 'pr_text' );
	/**
	 * PR表記の文言を変更する。空文字で非表示にはならない（表示可否は kisaragi_post_show_override）。
	 *
	 * @param string $text    文言。
	 * @param int    $post_id 投稿ID。
	 */
	return apply_filters( 'kisaragi_pr_label', $text, $post_id );
}

function kisaragi_post_title_hidden( $post_id ) {
	$hidden = 'hide' === get_post_meta( $post_id, '_ksg_title_position', true )
		|| (bool) get_post_meta( $post_id, '_ksg_hide_title', true );
	/**
	 * 記事タイトルを非表示にするか変更する。
	 *
	 * @param bool $hidden  非表示の場合はtrue。
	 * @param int  $post_id 投稿ID。
	 */
	return (bool) apply_filters( 'kisaragi_post_title_hidden', $hidden, $post_id );
}

function kisaragi_post_thumb_hidden( $post_id ) {
	$mode = get_post_meta( $post_id, '_ksg_thumb_mode', true );
	if ( 'hide' === $mode ) {
		$hidden = true;
	} elseif ( 'show' === $mode ) {
		$hidden = false;
	} elseif ( get_post_meta( $post_id, '_ksg_hide_thumb', true ) ) {
		$hidden = true;
	} else {
		$hidden = ! kisaragi_mod( 'entry_thumb_show' );
	}
	/**
	 * 記事アイキャッチ（YouTube埋め込み含む）を非表示にするか変更する。
	 *
	 * @param bool $hidden  非表示の場合はtrue。
	 * @param int  $post_id 投稿ID。
	 */
	return (bool) apply_filters( 'kisaragi_post_thumb_hidden', $hidden, $post_id );
}

/**
 * アイキャッチ画像をタイトルの上に表示するか。
 * 記事ごとのタイトル表示位置が優先され、未設定時はカスタマイザーの
 * 全体設定（初期値: タイトルの下＝従来表示）に従う。
 */
function kisaragi_post_thumb_above_title( $post_id ) {
	$position = get_post_meta( $post_id, '_ksg_title_position', true );
	if ( 'after_thumb' === $position ) {
		$above = true;
	} elseif ( 'before_thumb' === $position ) {
		$above = false;
	} else {
		$above = 'above_title' === kisaragi_mod( 'entry_thumb_position' );
	}
	/**
	 * アイキャッチをタイトルの上に表示するか変更する。
	 *
	 * @param bool $above   タイトルの上に表示する場合はtrue。
	 * @param int  $post_id 投稿ID。
	 */
	return (bool) apply_filters( 'kisaragi_post_thumb_above_title', $above, $post_id );
}

/** 投稿単位リダイレクト（プレビュー・管理画面では転送しない）。 */
function kisaragi_post_redirect() {
	if ( ! is_singular() || is_preview() || is_admin() ) {
		return;
	}
	$post_id = get_queried_object_id();
	$url     = $post_id ? esc_url( get_post_meta( $post_id, '_ksg_redirect_url', true ) ) : '';
	/**
	 * 投稿単位リダイレクト先URLを変更する。空文字でリダイレクト無効。
	 *
	 * @param string $url     URL。
	 * @param int    $post_id 投稿ID。
	 */
	$url = apply_filters( 'kisaragi_post_redirect_url', $url, $post_id );
	if ( '' === $url || $url === get_permalink( $post_id ) ) {
		return;
	}
	wp_redirect( $url, 302 ); // phpcs:ignore WordPress.Security.SafeRedirect -- 管理者が設定した任意URLへの転送が目的。
	exit;
}
add_action( 'template_redirect', 'kisaragi_post_redirect', 1 );

/** 投稿単位カスタムCSSをheadに出力する。 */
function kisaragi_post_custom_css() {
	if ( ! is_singular() ) {
		return;
	}
	$css = get_post_meta( get_queried_object_id(), '_ksg_custom_css', true );
	/**
	 * 投稿単位カスタムCSSを変更する。
	 *
	 * @param string $css     CSS。
	 * @param int    $post_id 投稿ID。
	 */
	$css = apply_filters( 'kisaragi_post_custom_css', $css, get_queried_object_id() );
	if ( '' !== trim( (string) $css ) ) {
		// 保存時に unfiltered_html 権限を確認済み。
		echo '<style id="ksg-post-custom-css">' . $css . '</style>' . "\n"; // phpcs:ignore
	}
}
add_action( 'wp_head', 'kisaragi_post_custom_css', 99 );
