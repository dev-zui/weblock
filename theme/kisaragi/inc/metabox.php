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
		'_ksg_padding_top'    => array( __( 'ページ上部の余白', 'kisaragi' ), array( '' => __( 'デフォルト', 'kisaragi' ), 'none' => __( '余白なし', 'kisaragi' ), 'small' => __( '小（24px）', 'kisaragi' ), 'medium' => __( '中（48px）', 'kisaragi' ), 'large' => __( '大（96px）', 'kisaragi' ) ) ),
		'_ksg_padding_bottom' => array( __( 'ページ下部の余白', 'kisaragi' ), array( '' => __( 'デフォルト', 'kisaragi' ), 'none' => __( '余白なし', 'kisaragi' ), 'small' => __( '小（24px）', 'kisaragi' ), 'medium' => __( '中（48px）', 'kisaragi' ), 'large' => __( '大（96px）', 'kisaragi' ) ) ),
		'_ksg_mobile_fixed_mode' => array( __( 'スマホ固定メニュー', 'kisaragi' ), array( '' => $inherit, 'always' => __( '常に表示', 'kisaragi' ), 'scroll' => __( 'スクロールで表示', 'kisaragi' ) ) ),
	);
}

function kisaragi_add_metabox( $post_type, $post ) {
	// ブロックエディタではネイティブパネル（editor-panel.js）を使うため、
	// メタボックスはクラシックエディタ時のフォールバックとしてのみ出す。
	if ( $post && function_exists( 'use_block_editor_for_post' ) && use_block_editor_for_post( $post ) ) {
		return;
	}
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
add_action( 'add_meta_boxes', 'kisaragi_add_metabox', 10, 2 );

function kisaragi_metabox_html( $post ) {
	wp_nonce_field( 'kisaragi_metabox', 'kisaragi_metabox_nonce' );
	echo '<div class="ksg-admin-form">';
	foreach ( kisaragi_metabox_select_fields() as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $field[0] ) . '</strong></label><br>';
		echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" style="width:100%;max-width:100%;box-sizing:border-box;font-size:16px">';
		foreach ( $field[1] as $choice_value => $choice_label ) {
			echo '<option value="' . esc_attr( $choice_value ) . '"' . selected( $value, $choice_value, false ) . '>' . esc_html( $choice_label ) . '</option>';
		}
		echo '</select></p>';
	}
	echo '<p><label for="_ksg_youtube_url"><strong>' . esc_html__( 'YouTubeサムネイル（URL）', 'kisaragi' ) . '</strong></label><br>';
	echo '<input type="url" id="_ksg_youtube_url" name="_ksg_youtube_url" style="width:100%;max-width:100%;box-sizing:border-box;font-size:16px" value="' . esc_url( get_post_meta( $post->ID, '_ksg_youtube_url', true ) ) . '" placeholder="https://www.youtube.com/watch?v=...">';
	echo '<span class="description">' . esc_html__( '設定すると一覧のサムネイルが動画サムネイルになり、記事詳細のアイキャッチ位置に埋め込みプレイヤーが表示されます（アイキャッチより優先）。', 'kisaragi' ) . '</span></p>';
	$yt_pip_checked = get_post_meta( $post->ID, '_ksg_youtube_pip', true ) ? ' checked' : '';
	echo '<p><label><input type="checkbox" name="_ksg_youtube_pip" value="1"' . $yt_pip_checked . '> ' . esc_html__( '記事内でスクロール追従（PiP）', 'kisaragi' ) . '</label></p>'; // phpcs:ignore -- checked is static.
	echo '<p><label for="_ksg_pr_text"><strong>' . esc_html__( 'PR表記の文言（上書き）', 'kisaragi' ) . '</strong></label><br>';
	echo '<input type="text" id="_ksg_pr_text" name="_ksg_pr_text" style="width:100%;max-width:100%;box-sizing:border-box;font-size:16px" value="' . esc_attr( get_post_meta( $post->ID, '_ksg_pr_text', true ) ) . '" placeholder="' . esc_attr( kisaragi_mod( 'pr_text' ) ) . '"></p>';
	foreach ( kisaragi_metabox_fields() as $key => $label ) {
		$checked = get_post_meta( $post->ID, $key, true ) ? ' checked' : '';
		echo '<p><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1"' . $checked . '> ' . esc_html( $label ) . '</label></p>'; // phpcs:ignore -- checked is static.
	}
	echo '<p><label for="_ksg_redirect_url"><strong>' . esc_html__( 'リダイレクトURL（任意）', 'kisaragi' ) . '</strong></label><br>';
	echo '<input type="url" id="_ksg_redirect_url" name="_ksg_redirect_url" style="width:100%;max-width:100%;box-sizing:border-box;font-size:16px" value="' . esc_url( get_post_meta( $post->ID, '_ksg_redirect_url', true ) ) . '" placeholder="https://">';
	echo '<span class="description">' . esc_html__( '設定すると、この記事を開いた訪問者をそのURLへ転送します（プレビュー時は転送しません）。', 'kisaragi' ) . '</span></p>';
	$noindex_checked = get_post_meta( $post->ID, '_ksg_noindex', true ) ? ' checked' : '';
	echo '<p><label><input type="checkbox" name="_ksg_noindex" value="1"' . $noindex_checked . '> ' . esc_html__( 'noindexにする', 'kisaragi' ) . '</label><br>'; // phpcs:ignore -- checked is static.
	echo '<span class="description">' . esc_html__( '検索エンジンにインデックスさせない（noindex, follow）。KISARAGI設定「基本設定＞便利機能」で「SEO/OGP・構造化データの出力」をオフにしている場合は出力されません（SEOプラグイン側で設定してください）。', 'kisaragi' ) . '</span></p>';
	$hide_bc_checked = get_post_meta( $post->ID, '_ksg_hide_breadcrumb', true ) ? ' checked' : '';
	echo '<p><label><input type="checkbox" name="_ksg_hide_breadcrumb" value="1"' . $hide_bc_checked . '> ' . esc_html__( 'パンくずリストを非表示にする', 'kisaragi' ) . '</label><br>'; // phpcs:ignore -- checked is static.
	echo '<span class="description">' . esc_html__( 'このページではパンくずリストを表示しません（表示だけの設定で、構造化データのBreadcrumbListはそのまま出力されます）。', 'kisaragi' ) . '</span></p>';
	echo '<p><label for="_ksg_canonical_url"><strong>' . esc_html__( 'カノニカルURL', 'kisaragi' ) . '</strong></label><br>';
	echo '<input type="url" id="_ksg_canonical_url" name="_ksg_canonical_url" style="width:100%;max-width:100%;box-sizing:border-box;font-size:16px" value="' . esc_url( get_post_meta( $post->ID, '_ksg_canonical_url', true ) ) . '" placeholder="https://">';
	echo '<span class="description">' . esc_html__( '空欄なら通常のURLがカノニカルになります。KISARAGI設定「基本設定＞便利機能」で「SEO/OGP・構造化データの出力」をオフにしている場合は反映されません（SEOプラグイン側で設定してください）。', 'kisaragi' ) . '</span></p>';
	if ( current_user_can( 'unfiltered_html' ) ) {
		echo '<p><label for="_ksg_custom_css"><strong>' . esc_html__( 'カスタムCSS（この記事のみ）', 'kisaragi' ) . '</strong></label><br>';
		echo '<textarea id="_ksg_custom_css" name="_ksg_custom_css" rows="5" style="width:100%;max-width:100%;box-sizing:border-box;font-size:16px" class="code">' . esc_textarea( get_post_meta( $post->ID, '_ksg_custom_css', true ) ) . '</textarea>';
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
	if ( isset( $_POST['_ksg_noindex'] ) ) {
		update_post_meta( $post_id, '_ksg_noindex', 1 );
	} else {
		delete_post_meta( $post_id, '_ksg_noindex' );
	}
	if ( isset( $_POST['_ksg_hide_breadcrumb'] ) ) {
		update_post_meta( $post_id, '_ksg_hide_breadcrumb', 1 );
	} else {
		delete_post_meta( $post_id, '_ksg_hide_breadcrumb' );
	}
	$canonical = isset( $_POST['_ksg_canonical_url'] ) ? esc_url_raw( wp_unslash( $_POST['_ksg_canonical_url'] ) ) : '';
	if ( '' === $canonical ) {
		delete_post_meta( $post_id, '_ksg_canonical_url' );
	} else {
		update_post_meta( $post_id, '_ksg_canonical_url', $canonical );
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
 * Gutenbergネイティブパネル（サイドバー固定）
 * ---------------------------------------------------------------------- */
/** パネル対象の投稿タイプ。 */
function kisaragi_panel_post_types() {
	/**
	 * 「KISARAGI 記事設定」パネルを表示する投稿タイプを変更する。
	 *
	 * @param array $post_types 投稿タイプ一覧。
	 */
	return apply_filters( 'kisaragi_panel_post_types', array( 'post', 'page', kisaragi_news_post_type() ) );
}

/** 記事設定メタをREST公開する（ブロックエディタパネル用）。 */
function kisaragi_register_panel_meta() {
	$auth = function ( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	};
	$auth_css = function ( $allowed, $meta_key, $post_id ) {
		// カスタムCSSは管理者相当（unfiltered_html）権限者のみ読み書き可。
		return current_user_can( 'edit_post', $post_id ) && current_user_can( 'unfiltered_html' );
	};
	$string = array(
		'type'          => 'string',
		'single'        => true,
		'show_in_rest'  => true,
		'default'       => '',
		'auth_callback' => $auth,
	);
	$boolean = array(
		'type'              => 'boolean',
		'single'            => true,
		'show_in_rest'      => true,
		'default'           => false,
		'auth_callback'     => $auth,
		'sanitize_callback' => 'rest_sanitize_boolean',
	);
	$defs = array();
	foreach ( kisaragi_metabox_select_fields() as $key => $field ) {
		$choices = array_keys( $field[1] );
		$defs[ $key ] = array_merge( $string, array(
			'sanitize_callback' => function ( $value ) use ( $choices ) {
				$value = sanitize_key( (string) $value );
				return in_array( $value, $choices, true ) ? $value : '';
			},
		) );
	}
	foreach ( array_keys( kisaragi_metabox_fields() ) as $key ) {
		$defs[ $key ] = $boolean;
	}
	$defs['_ksg_youtube_pip']  = $boolean;
	$defs['_ksg_youtube_url']  = array_merge( $string, array( 'sanitize_callback' => 'esc_url_raw' ) );
	$defs['_ksg_youtube_id']   = array_merge( $string, array( 'sanitize_callback' => 'sanitize_key' ) );
	$defs['_ksg_redirect_url'] = array_merge( $string, array( 'sanitize_callback' => 'esc_url_raw' ) );
	$defs['_ksg_pr_text']      = array_merge( $string, array( 'sanitize_callback' => 'sanitize_text_field' ) );
	$defs['_ksg_noindex']      = $boolean;
	$defs['_ksg_hide_breadcrumb'] = $boolean;
	$defs['_ksg_canonical_url'] = array_merge( $string, array( 'sanitize_callback' => 'esc_url_raw' ) );
	$defs['_ksg_custom_css']   = array_merge( $string, array(
		'auth_callback'     => $auth_css,
		'sanitize_callback' => function ( $value ) {
			return str_ireplace( array( '</style', '<style' ), '', (string) $value );
		},
	) );
	foreach ( kisaragi_panel_post_types() as $post_type ) {
		foreach ( $defs as $key => $args ) {
			register_post_meta( $post_type, $key, $args );
		}
	}
}
add_action( 'init', 'kisaragi_register_panel_meta', 20 );

/**
 * YouTube URL変更時に動画IDを同期する（REST保存・クラシック保存共通）。
 * URLが無効ならIDとPiPを消す。
 */
function kisaragi_sync_youtube_meta( $meta_id, $post_id, $meta_key, $meta_value ) {
	if ( '_ksg_youtube_url' === $meta_key ) {
		$youtube_id = kisaragi_youtube_extract_id( (string) $meta_value );
		if ( '' === $youtube_id ) {
			delete_post_meta( $post_id, '_ksg_youtube_id' );
			delete_post_meta( $post_id, '_ksg_youtube_pip' );
		} elseif ( get_post_meta( $post_id, '_ksg_youtube_id', true ) !== $youtube_id ) {
			update_post_meta( $post_id, '_ksg_youtube_id', $youtube_id );
		}
	} elseif ( '_ksg_youtube_pip' === $meta_key && $meta_value ) {
		if ( '' === kisaragi_youtube_extract_id( (string) get_post_meta( $post_id, '_ksg_youtube_url', true ) ) ) {
			delete_post_meta( $post_id, '_ksg_youtube_pip' );
		}
	}
}
add_action( 'added_post_meta', 'kisaragi_sync_youtube_meta', 10, 4 );
add_action( 'updated_post_meta', 'kisaragi_sync_youtube_meta', 10, 4 );

/** 記事設定パネルJSを読み込む。 */
function kisaragi_enqueue_editor_panel() {
	wp_enqueue_script(
		'kisaragi-editor-panel',
		KISARAGI_URI . '/assets/js/editor-panel.js',
		array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data' ),
		KISARAGI_VERSION,
		true
	);
	$selects = array();
	foreach ( kisaragi_metabox_select_fields() as $key => $field ) {
		$options = array();
		foreach ( $field[1] as $value => $label ) {
			$options[] = array( 'value' => $value, 'label' => $label );
		}
		$selects[] = array( 'key' => $key, 'label' => $field[0], 'options' => $options );
	}
	$checkboxes = array();
	foreach ( kisaragi_metabox_fields() as $key => $label ) {
		$checkboxes[] = array( 'key' => $key, 'label' => $label );
	}
	wp_localize_script( 'kisaragi-editor-panel', 'kisaragiPanel', array(
		'postTypes'         => kisaragi_panel_post_types(),
		'logoMark'          => KISARAGI_URI . '/assets/img/logo-mark.png',
		'selects'           => $selects,
		'checkboxes'        => $checkboxes,
		'canCustomCss'      => current_user_can( 'unfiltered_html' ),
		'prTextPlaceholder' => kisaragi_mod( 'pr_text' ),
		'labels'            => array(
			'title'         => __( 'KISARAGI 記事設定', 'kisaragi' ),
			'youtubeUrl'    => __( 'YouTubeサムネイル（URL）', 'kisaragi' ),
			'youtubeHelp'   => __( '設定すると一覧のサムネイルが動画サムネイルになり、記事詳細のアイキャッチ位置に埋め込みプレイヤーが表示されます（アイキャッチより優先）。', 'kisaragi' ),
			'youtubePip'    => __( '記事内でスクロール追従（PiP）', 'kisaragi' ),
			'prText'        => __( 'PR表記の文言（上書き）', 'kisaragi' ),
			'redirectUrl'   => __( 'リダイレクトURL（任意）', 'kisaragi' ),
			'redirectHelp'  => __( '設定すると、この記事を開いた訪問者をそのURLへ転送します（プレビュー時は転送しません）。', 'kisaragi' ),
			'noindex'       => __( 'noindexにする', 'kisaragi' ),
			'hideBreadcrumb' => __( 'パンくずリストを非表示にする', 'kisaragi' ),
			'hideBreadcrumbHelp' => __( '表示だけの設定です。構造化データのBreadcrumbListはそのまま出力されます。', 'kisaragi' ),
			'noindexHelp'   => __( '検索エンジンにインデックスさせない（noindex, follow）。KISARAGI設定「基本設定＞便利機能」で「SEO/OGP・構造化データの出力」をオフにしている場合は出力されません（SEOプラグイン側で設定してください）。', 'kisaragi' ),
			'canonicalUrl'  => __( 'カノニカルURL', 'kisaragi' ),
			'canonicalHelp' => __( '空欄なら通常のURLがカノニカルになります。KISARAGI設定「基本設定＞便利機能」で「SEO/OGP・構造化データの出力」をオフにしている場合は反映されません（SEOプラグイン側で設定してください）。', 'kisaragi' ),
			'customCss'     => __( 'カスタムCSS（この記事のみ）', 'kisaragi' ),
			'customCssHelp' => __( '管理者（unfiltered_html権限）のみ保存できます。', 'kisaragi' ),
			'note'          => __( '固定ページはテンプレート「ブロック全幅」も使えます。', 'kisaragi' ),
		),
	) );
}
add_action( 'enqueue_block_editor_assets', 'kisaragi_enqueue_editor_panel' );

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
/**
 * ページ単位のメイン上下余白（記事設定パネルのプルダウン）を #ksg-main へ反映する。
 * アーカイブテンプレート使用時はテンプレート固定ページ側の設定を見る。
 */
function kisaragi_main_padding_css() {
	$post_id = 0;
	if ( is_singular() ) {
		$post_id = get_queried_object_id();
	} elseif ( function_exists( 'kisaragi_archive_template_page_id' ) ) {
		$post_id = kisaragi_archive_template_page_id();
	}
	if ( ! $post_id ) {
		return;
	}
	$map   = array(
		'none'   => '0',
		'small'  => '24px',
		'medium' => '48px',
		'large'  => '96px',
	);
	$rules = array();
	$top   = (string) get_post_meta( $post_id, '_ksg_padding_top', true );
	if ( isset( $map[ $top ] ) ) {
		$rules[] = 'padding-top:' . $map[ $top ];
	}
	$bottom = (string) get_post_meta( $post_id, '_ksg_padding_bottom', true );
	if ( isset( $map[ $bottom ] ) ) {
		$rules[] = 'padding-bottom:' . $map[ $bottom ];
	}
	if ( ! $rules ) {
		return;
	}
	/**
	 * ページ単位のメイン余白CSSを変更する。
	 *
	 * @param string $css     CSS。
	 * @param int    $post_id 投稿ID。
	 */
	$css = apply_filters( 'kisaragi_main_padding_css', '#ksg-main{' . implode( ';', $rules ) . '}', $post_id );
	echo '<style id="ksg-main-padding">' . $css . '</style>' . "\n"; // phpcs:ignore
}
add_action( 'wp_head', 'kisaragi_main_padding_css', 98 );

add_action( 'wp_head', 'kisaragi_post_custom_css', 99 );

/* -------------------------------------------------------------------------
 * noindex / カノニカルURL
 * KISARAGI設定「便利機能」の「SEO/OGP・構造化データの出力」がオフの時はどちらも出力しない
 * （WeBlock SEO等のSEOプラグイン側で設定する想定）。
 * ---------------------------------------------------------------------- */
/** この投稿をnoindexにするか。 */
function kisaragi_post_noindex( $post_id ) {
	$noindex = (bool) get_post_meta( $post_id, '_ksg_noindex', true );
	/**
	 * 投稿をnoindexにするか変更する。
	 *
	 * @param bool $noindex noindexの場合はtrue。
	 * @param int  $post_id 投稿ID。
	 */
	return (bool) apply_filters( 'kisaragi_noindex', $noindex, $post_id );
}

/** この投稿のカノニカルURL上書き（空文字＝通常のURL）。 */
function kisaragi_post_canonical_url( $post_id ) {
	$url = esc_url( get_post_meta( $post_id, '_ksg_canonical_url', true ) );
	/**
	 * 投稿のカノニカルURLを変更する。空文字で通常のURLに戻る。
	 *
	 * @param string $url     カノニカルURL。
	 * @param int    $post_id 投稿ID。
	 */
	return esc_url( apply_filters( 'kisaragi_canonical_url', $url, $post_id ) );
}

/** noindex指定時はWP標準のrobotsメタに noindex, follow を出す。 */
function kisaragi_robots_noindex( $robots ) {
	if ( kisaragi_setting( 'stop_seo' ) || ! is_singular() ) {
		return $robots;
	}
	$post_id = get_queried_object_id();
	if ( ! $post_id || ! in_array( get_post_type( $post_id ), kisaragi_panel_post_types(), true ) ) {
		return $robots;
	}
	if ( kisaragi_post_noindex( $post_id ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['nofollow'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'kisaragi_robots_noindex' );

/** カノニカルURL指定時は rel_canonical のURLを差し替える。 */
function kisaragi_canonical_url_override( $canonical_url, $post ) {
	if ( kisaragi_setting( 'stop_seo' ) || ! $post ) {
		return $canonical_url;
	}
	if ( ! in_array( $post->post_type, kisaragi_panel_post_types(), true ) ) {
		return $canonical_url;
	}
	$url = kisaragi_post_canonical_url( $post->ID );
	return '' !== $url ? $url : $canonical_url;
}
add_filter( 'get_canonical_url', 'kisaragi_canonical_url_override', 10, 2 );
