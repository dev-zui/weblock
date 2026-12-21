<?php
/**
 * KISARAGI カテゴリー／タグ個別設定。
 *
 * カテゴリー: カラー・アイキャッチ画像・説明文の表示位置・
 * 上部／下部コンテンツ（ブロックパーツ）・一覧レイアウト・サイドバー上書き。
 * タグ: カラー設定のみ。未設定時は従来表示のまま。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** カテゴリー設定フィールド定義: キー => array(label, type, choices)。 */
function kisaragi_term_fields() {
	$fields = array(
		'_ksg_term_color'         => array( __( 'KISARAGI: カテゴリーカラー', 'kisaragi' ), 'color', array() ),
		'_ksg_term_image'         => array( __( 'KISARAGI: アイキャッチ画像URL', 'kisaragi' ), 'image', array() ),
		'_ksg_term_desc_position' => array( __( 'KISARAGI: 説明文の表示位置', 'kisaragi' ), 'select', array(
			''      => __( '上部（標準）', 'kisaragi' ),
			'below' => __( '一覧の下部', 'kisaragi' ),
			'hide'  => __( '表示しない', 'kisaragi' ),
		) ),
		'_ksg_term_part_top'      => array( __( 'KISARAGI: 上部コンテンツ（ブロックパーツ）', 'kisaragi' ), 'part', array() ),
		'_ksg_term_part_bottom'   => array( __( 'KISARAGI: 下部コンテンツ（ブロックパーツ）', 'kisaragi' ), 'part', array() ),
		'_ksg_term_layout'        => array( __( 'KISARAGI: 一覧レイアウト', 'kisaragi' ), 'select', array(
			''            => __( 'テーマ設定に従う', 'kisaragi' ),
			'card'        => __( 'カード', 'kisaragi' ),
			'list'        => __( 'リスト', 'kisaragi' ),
			'thumb-large' => __( 'サムネイル大', 'kisaragi' ),
			'text'        => __( 'テキストのみ', 'kisaragi' ),
			'news'        => __( 'ニュースリスト（日付＋カテゴリー）', 'kisaragi' ),
		) ),
		'_ksg_term_sidebar'       => array( __( 'KISARAGI: サイドバー位置', 'kisaragi' ), 'select', array(
			''      => __( 'テーマ設定に従う', 'kisaragi' ),
			'right' => __( '右', 'kisaragi' ),
			'left'  => __( '左', 'kisaragi' ),
			'none'  => __( 'なし', 'kisaragi' ),
		) ),
		'_ksg_archive_template_page' => array( __( 'KISARAGI: アーカイブテンプレートページ', 'kisaragi' ), 'page', array() ),
	);
	/**
	 * カテゴリー／タグ個別設定フィールド定義一覧を変更する。
	 *
	 * @param array $fields メタキー => array( ラベル, タイプ, 選択肢 )。
	 */
	return apply_filters( 'kisaragi_term_fields', $fields );
}

function kisaragi_term_field_input( $key, $field, $value ) {
	$label = $field[0];
	$type  = $field[1];
	if ( 'color' === $type ) {
		$color = $value ? $value : '#c80100';
		echo '<label><input type="color" name="' . esc_attr( $key ) . '" value="' . esc_attr( $color ) . '"> ';
		echo '<input type="checkbox" name="' . esc_attr( $key ) . '_clear" value="1"> ' . esc_html__( '色を設定しない', 'kisaragi' ) . '</label>';
		if ( $value ) {
			echo '<p class="description">' . esc_html__( '現在の設定色:', 'kisaragi' ) . ' ' . esc_html( $value ) . '</p>';
		}
		return;
	}
	if ( 'image' === $type ) {
		echo '<input type="url" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" class="large-text" value="' . esc_url( $value ) . '" placeholder="https://">';
		echo ' <button type="button" class="button" data-ksg-media-target="' . esc_attr( $key ) . '">' . esc_html__( 'メディアから選択', 'kisaragi' ) . '</button>';
		return;
	}
	if ( 'page' === $type ) {
		echo '<select name="' . esc_attr( $key ) . '">';
		echo '<option value="0"' . selected( (int) $value, 0, false ) . '>' . esc_html__( '未指定（従来表示）', 'kisaragi' ) . '</option>';
		foreach ( get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_title' ) ) as $page ) {
			echo '<option value="' . esc_attr( $page->ID ) . '"' . selected( (int) $value, (int) $page->ID, false ) . '>' . esc_html( $page->post_title ? $page->post_title : sprintf( '#%d', $page->ID ) ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( '指定すると、このタームのアーカイブは固定ページの内容で表示されます。記事一覧は「記事リスト」ブロックの「アーカイブ連動」をONにして置いてください。', 'kisaragi' ) . '</p>';
		return;
	}
	if ( 'part' === $type ) {
		echo '<select name="' . esc_attr( $key ) . '">';
		foreach ( kisaragi_part_choices() as $part_id => $part_label ) {
			echo '<option value="' . esc_attr( $part_id ) . '"' . selected( (int) $value, (int) $part_id, false ) . '>' . esc_html( $part_label ) . '</option>';
		}
		echo '</select>';
		return;
	}
	echo '<select name="' . esc_attr( $key ) . '">';
	foreach ( $field[2] as $choice_value => $choice_label ) {
		echo '<option value="' . esc_attr( $choice_value ) . '"' . selected( $value, $choice_value, false ) . '>' . esc_html( $choice_label ) . '</option>';
	}
	echo '</select>';
	// $label は呼び出し側で出力する。
	unset( $label );
}

/** カテゴリー追加画面。 */
function kisaragi_category_add_fields() {
	wp_nonce_field( 'kisaragi_term_settings', 'kisaragi_term_nonce' );
	foreach ( kisaragi_term_fields() as $key => $field ) {
		echo '<div class="form-field ksg-admin-form">';
		echo '<label for="' . esc_attr( $key ) . '">' . esc_html( $field[0] ) . '</label>';
		kisaragi_term_field_input( $key, $field, '' );
		echo '</div>';
	}
}
add_action( 'category_add_form_fields', 'kisaragi_category_add_fields' );

/** カテゴリー編集画面。 */
function kisaragi_category_edit_fields( $term ) {
	wp_nonce_field( 'kisaragi_term_settings', 'kisaragi_term_nonce' );
	foreach ( kisaragi_term_fields() as $key => $field ) {
		$value = get_term_meta( $term->term_id, $key, true );
		echo '<tr class="form-field ksg-admin-form"><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $field[0] ) . '</label></th><td>';
		kisaragi_term_field_input( $key, $field, $value );
		echo '</td></tr>';
	}
}
add_action( 'category_edit_form_fields', 'kisaragi_category_edit_fields' );

/** タグ追加／編集画面（カラーのみ）。 */
function kisaragi_tag_add_fields() {
	wp_nonce_field( 'kisaragi_term_settings', 'kisaragi_term_nonce' );
	$field = array( __( 'KISARAGI: タグカラー', 'kisaragi' ), 'color', array() );
	echo '<div class="form-field ksg-admin-form">';
	echo '<label for="_ksg_term_color">' . esc_html( $field[0] ) . '</label>';
	kisaragi_term_field_input( '_ksg_term_color', $field, '' );
	echo '</div>';
	kisaragi_archive_template_term_add_field();
}
add_action( 'post_tag_add_form_fields', 'kisaragi_tag_add_fields' );

function kisaragi_tag_edit_fields( $term ) {
	wp_nonce_field( 'kisaragi_term_settings', 'kisaragi_term_nonce' );
	$field = array( __( 'KISARAGI: タグカラー', 'kisaragi' ), 'color', array() );
	$value = get_term_meta( $term->term_id, '_ksg_term_color', true );
	echo '<tr class="form-field ksg-admin-form"><th scope="row"><label for="_ksg_term_color">' . esc_html( $field[0] ) . '</label></th><td>';
	kisaragi_term_field_input( '_ksg_term_color', $field, $value );
	echo '</td></tr>';
	kisaragi_archive_template_term_edit_field( $term );
}
add_action( 'post_tag_edit_form_fields', 'kisaragi_tag_edit_fields' );

/** 保存（nonce＋権限チェック）。 */
function kisaragi_save_term_settings( $term_id ) {
	if ( ! isset( $_POST['kisaragi_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kisaragi_term_nonce'] ) ), 'kisaragi_term_settings' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	foreach ( kisaragi_term_fields() as $key => $field ) {
		if ( ! isset( $_POST[ $key ] ) && ! isset( $_POST[ $key . '_clear' ] ) ) {
			continue;
		}
		$type = $field[1];
		if ( 'color' === $type ) {
			if ( isset( $_POST[ $key . '_clear' ] ) ) {
				delete_term_meta( $term_id, $key );
				continue;
			}
			$color = isset( $_POST[ $key ] ) ? sanitize_hex_color( wp_unslash( $_POST[ $key ] ) ) : '';
			if ( $color ) {
				update_term_meta( $term_id, $key, $color );
			} else {
				delete_term_meta( $term_id, $key );
			}
		} elseif ( 'image' === $type ) {
			$url = esc_url_raw( wp_unslash( $_POST[ $key ] ) );
			if ( '' === $url ) {
				delete_term_meta( $term_id, $key );
			} else {
				update_term_meta( $term_id, $key, $url );
			}
		} elseif ( 'part' === $type || 'page' === $type ) {
			$part_id = absint( $_POST[ $key ] );
			if ( $part_id ) {
				update_term_meta( $term_id, $key, $part_id );
			} else {
				delete_term_meta( $term_id, $key );
			}
		} else {
			$value = sanitize_key( wp_unslash( $_POST[ $key ] ) );
			if ( '' === $value || ! array_key_exists( $value, $field[2] ) ) {
				delete_term_meta( $term_id, $key );
			} else {
				update_term_meta( $term_id, $key, $value );
			}
		}
	}
}
add_action( 'created_category', 'kisaragi_save_term_settings' );
add_action( 'edited_category', 'kisaragi_save_term_settings' );
add_action( 'created_post_tag', 'kisaragi_save_term_settings' );
add_action( 'edited_post_tag', 'kisaragi_save_term_settings' );

/** アーカイブテンプレートページ欄（タグ・その他タクソノミー共通、追加画面）。 */
function kisaragi_archive_template_term_add_field() {
	$field = array( __( 'KISARAGI: アーカイブテンプレートページ', 'kisaragi' ), 'page', array() );
	echo '<div class="form-field ksg-admin-form">';
	echo '<label for="_ksg_archive_template_page">' . esc_html( $field[0] ) . '</label>';
	kisaragi_term_field_input( '_ksg_archive_template_page', $field, '' );
	echo '</div>';
}

/** アーカイブテンプレートページ欄（タグ・その他タクソノミー共通、編集画面）。 */
function kisaragi_archive_template_term_edit_field( $term ) {
	$field = array( __( 'KISARAGI: アーカイブテンプレートページ', 'kisaragi' ), 'page', array() );
	$value = get_term_meta( $term->term_id, '_ksg_archive_template_page', true );
	echo '<tr class="form-field ksg-admin-form"><th scope="row"><label for="_ksg_archive_template_page">' . esc_html( $field[0] ) . '</label></th><td>';
	kisaragi_term_field_input( '_ksg_archive_template_page', $field, $value );
	echo '</td></tr>';
}

/**
 * カテゴリー／タグ以外の公開タクソノミーにも
 * アーカイブテンプレートページ欄と保存処理を付ける。
 */
function kisaragi_archive_template_term_fields_register() {
	foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $taxonomy ) {
		if ( in_array( $taxonomy, array( 'category', 'post_tag' ), true ) ) {
			continue;
		}
		add_action( $taxonomy . '_add_form_fields', function () {
			wp_nonce_field( 'kisaragi_term_settings', 'kisaragi_term_nonce' );
			kisaragi_archive_template_term_add_field();
		} );
		add_action( $taxonomy . '_edit_form_fields', function ( $term ) {
			wp_nonce_field( 'kisaragi_term_settings', 'kisaragi_term_nonce' );
			kisaragi_archive_template_term_edit_field( $term );
		} );
		add_action( 'created_' . $taxonomy, 'kisaragi_save_term_settings' );
		add_action( 'edited_' . $taxonomy, 'kisaragi_save_term_settings' );
	}
}
add_action( 'init', 'kisaragi_archive_template_term_fields_register', 20 );
