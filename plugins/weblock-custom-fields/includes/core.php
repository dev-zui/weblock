<?php
/**
 * Core: field group storage, field types, sanitisation, location rules.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the field group post type (internal storage only).
 */
function weblock_cf_register_cpt() {
	register_post_type(
		'wb_field_group',
		array(
			'labels'       => array(
				'name' => __( 'フィールドグループ', 'weblock-custom-fields' ),
			),
			'public'       => false,
			'show_ui'      => false,
			'show_in_menu' => false,
			'supports'     => array( 'title' ),
		)
	);
}
add_action( 'init', 'weblock_cf_register_cpt' );

/**
 * All supported field types: slug => label.
 *
 * @return array
 */
function weblock_cf_field_types() {
	return array(
		'text'             => __( 'テキスト', 'weblock-custom-fields' ),
		'textarea'         => __( 'テキストエリア', 'weblock-custom-fields' ),
		'number'           => __( '数値', 'weblock-custom-fields' ),
		'range'            => __( 'レンジ（スライダー）', 'weblock-custom-fields' ),
		'email'            => __( 'メール', 'weblock-custom-fields' ),
		'url'              => __( 'URL', 'weblock-custom-fields' ),
		'password'         => __( 'パスワード', 'weblock-custom-fields' ),
		'wysiwyg'          => __( 'WYSIWYGエディタ', 'weblock-custom-fields' ),
		'oembed'           => __( 'oEmbed', 'weblock-custom-fields' ),
		'image'            => __( '画像', 'weblock-custom-fields' ),
		'file'             => __( 'ファイル', 'weblock-custom-fields' ),
		'gallery'          => __( 'ギャラリー', 'weblock-custom-fields' ),
		'select'           => __( '選択（セレクト）', 'weblock-custom-fields' ),
		'checkbox'         => __( 'チェックボックス', 'weblock-custom-fields' ),
		'radio'            => __( 'ラジオボタン', 'weblock-custom-fields' ),
		'button_group'     => __( 'ボタングループ', 'weblock-custom-fields' ),
		'true_false'       => __( '真 / 偽', 'weblock-custom-fields' ),
		'date_picker'      => __( '日付', 'weblock-custom-fields' ),
		'date_time_picker' => __( '日時', 'weblock-custom-fields' ),
		'time_picker'      => __( '時刻', 'weblock-custom-fields' ),
		'color_picker'     => __( 'カラーピッカー', 'weblock-custom-fields' ),
		'icon_picker'      => __( 'アイコンピッカー', 'weblock-custom-fields' ),
		'link'             => __( 'リンク', 'weblock-custom-fields' ),
		'post_object'      => __( '投稿オブジェクト', 'weblock-custom-fields' ),
		'page_link'        => __( 'ページリンク', 'weblock-custom-fields' ),
		'relationship'     => __( '関係', 'weblock-custom-fields' ),
		'user'             => __( 'ユーザー', 'weblock-custom-fields' ),
		'taxonomy_field'   => __( 'タクソノミー', 'weblock-custom-fields' ),
		'repeater'         => __( 'リピーター', 'weblock-custom-fields' ),
		'flexible_content' => __( 'フレキシブルコンテンツ', 'weblock-custom-fields' ),
		'group'            => __( 'グループ', 'weblock-custom-fields' ),
		'clone'            => __( 'クローン', 'weblock-custom-fields' ),
		'tab'              => __( 'タブ', 'weblock-custom-fields' ),
		'accordion'        => __( 'アコーディオン', 'weblock-custom-fields' ),
		'message'          => __( 'メッセージ', 'weblock-custom-fields' ),
	);
}

/**
 * Generate a field key.
 *
 * @return string
 */
function weblock_cf_new_key() {
	return 'field_' . substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 13 );
}

/**
 * Sanitise conditional logic: list of OR groups, each a list of AND
 * rules { field (target field name or key), operator, value }.
 *
 * @param mixed $logic Raw conditional logic.
 * @return array
 */
function weblock_cf_sanitize_conditional_logic( $logic ) {
	$out       = array();
	$operators = array( '==', '!=', 'empty', 'not_empty', '>', '<' );
	if ( ! is_array( $logic ) ) {
		return $out;
	}
	foreach ( $logic as $group ) {
		if ( ! is_array( $group ) ) {
			continue;
		}
		$clean_group = array();
		foreach ( $group as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['field'] ) ) {
				continue;
			}
			$clean_group[] = array(
				'field'    => sanitize_key( $rule['field'] ),
				'operator' => isset( $rule['operator'] ) && in_array( $rule['operator'], $operators, true ) ? $rule['operator'] : '==',
				'value'    => isset( $rule['value'] ) ? sanitize_text_field( $rule['value'] ) : '',
			);
		}
		if ( $clean_group ) {
			$out[] = $clean_group;
		}
	}
	return $out;
}

/**
 * Sanitise a wrapper definition { width (%), class, id }.
 *
 * @param mixed $wrapper Raw wrapper.
 * @return array
 */
function weblock_cf_sanitize_wrapper( $wrapper ) {
	$wrapper = is_array( $wrapper ) ? $wrapper : array();
	$width   = isset( $wrapper['width'] ) ? absint( $wrapper['width'] ) : 0;
	if ( $width > 100 ) {
		$width = 100;
	}
	return array(
		'width' => $width,
		'class' => isset( $wrapper['class'] ) ? sanitize_text_field( $wrapper['class'] ) : '',
		'id'    => isset( $wrapper['id'] ) ? sanitize_text_field( $wrapper['id'] ) : '',
	);
}

/**
 * Sanitise a numeric-or-empty setting (min / max / step). Keeps the
 * string form so "0" stays distinguishable from "not set".
 *
 * @param mixed $value Raw value.
 * @return string
 */
function weblock_cf_sanitize_number_setting( $value ) {
	if ( ! isset( $value ) || '' === $value || ! is_numeric( $value ) ) {
		return '';
	}
	return (string) ( $value + 0 );
}

/**
 * Sanitise a list of slugs (roles, post types) from raw input.
 *
 * @param mixed $values Raw values.
 * @return array
 */
function weblock_cf_sanitize_key_list( $values ) {
	$out = array();
	foreach ( (array) $values as $value ) {
		$value = sanitize_key( (string) $value );
		if ( '' !== $value && ! in_array( $value, $out, true ) ) {
			$out[] = $value;
		}
	}
	return $out;
}

/**
 * Normalise a date/time string to a PHP date() format.
 *
 * Accepts the HTML input formats (Y-m-d\TH:i[:s], H:i[:s]) as well as
 * the stored formats. Returns '' when the value cannot be parsed.
 *
 * @param string $value Raw value.
 * @param string $format Target date() format.
 * @param bool   $date Whether a date part is expected (datetime).
 * @return string
 */
function weblock_cf_normalize_datetime( $value, $format, $date = true ) {
	$value = trim( sanitize_text_field( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}
	if ( '' === $format ) {
		$format = $date ? 'Y-m-d H:i:s' : 'H:i:s';
	}
	$parsed = null;
	$try    = $date
		? array( 'Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d' )
		: array( 'H:i:s', 'H:i' );
	foreach ( $try as $candidate ) {
		$dt = DateTime::createFromFormat( $candidate, $value );
		if ( $dt && $dt->format( $candidate ) === $value ) {
			$parsed = $dt;
			break;
		}
	}
	if ( ! $parsed ) {
		$timestamp = strtotime( $value );
		if ( false === $timestamp ) {
			return '';
		}
		$parsed = new DateTime( '@' . $timestamp );
		$parsed->setTimezone( wp_timezone() );
	}
	return $parsed->format( $format );
}

/**
 * Whether a field type holds no value (layout-only types).
 *
 * @param string $type Field type.
 * @return bool
 */
function weblock_cf_is_layout_type( $type ) {
	return in_array( $type, array( 'tab', 'message', 'accordion' ), true );
}

/**
 * Sanitise one field definition (recursive).
 *
 * @param array $field Raw field.
 * @return array|null
 */
function weblock_cf_sanitize_field( $field ) {
	if ( ! is_array( $field ) ) {
		return null;
	}
	$types = weblock_cf_field_types();
	$type  = isset( $field['type'] ) ? sanitize_key( $field['type'] ) : 'text';
	if ( ! isset( $types[ $type ] ) ) {
		$type = 'text';
	}
	$name = isset( $field['name'] ) ? sanitize_key( $field['name'] ) : '';
	$out  = array(
		'key'          => isset( $field['key'] ) && '' !== $field['key'] ? sanitize_key( $field['key'] ) : weblock_cf_new_key(),
		'label'        => isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '',
		'name'         => $name,
		'type'         => $type,
		'required'     => ! empty( $field['required'] ) ? 1 : 0,
		'instructions' => isset( $field['instructions'] ) ? sanitize_textarea_field( $field['instructions'] ) : '',
		'default'      => isset( $field['default'] ) ? sanitize_text_field( $field['default'] ) : '',
		'placeholder'  => isset( $field['placeholder'] ) ? sanitize_text_field( $field['placeholder'] ) : '',
		'choices'      => isset( $field['choices'] ) ? sanitize_textarea_field( $field['choices'] ) : '',
		'post_type'    => isset( $field['post_type'] ) ? sanitize_key( $field['post_type'] ) : '',
		'return_format' => isset( $field['return_format'] ) ? sanitize_key( $field['return_format'] ) : '',
		'clone_group'  => isset( $field['clone_group'] ) ? absint( $field['clone_group'] ) : 0,
		'button_label' => isset( $field['button_label'] ) ? sanitize_text_field( $field['button_label'] ) : '',
		'message'      => isset( $field['message'] ) ? sanitize_textarea_field( $field['message'] ) : '',
		'wrapper'      => weblock_cf_sanitize_wrapper( isset( $field['wrapper'] ) ? $field['wrapper'] : array() ),
		'conditional_logic' => weblock_cf_sanitize_conditional_logic( isset( $field['conditional_logic'] ) ? $field['conditional_logic'] : array() ),
		'maxlength'    => isset( $field['maxlength'] ) ? absint( $field['maxlength'] ) : 0,
		'min'          => weblock_cf_sanitize_number_setting( isset( $field['min'] ) ? $field['min'] : '' ),
		'max'          => weblock_cf_sanitize_number_setting( isset( $field['max'] ) ? $field['max'] : '' ),
		'step'         => weblock_cf_sanitize_number_setting( isset( $field['step'] ) ? $field['step'] : '' ),
		'pattern'      => isset( $field['pattern'] ) ? sanitize_text_field( $field['pattern'] ) : '',
		// Settings for the field types added in 0.0.11.
		'allow_null'   => ! empty( $field['allow_null'] ) ? 1 : 0,
		'multiple'     => ! empty( $field['multiple'] ) ? 1 : 0,
		'layout'       => isset( $field['layout'] ) && in_array( $field['layout'], array( 'horizontal', 'vertical', 'table', 'block', 'row', 'top', 'left' ), true ) ? $field['layout'] : '',
		'display_format' => isset( $field['display_format'] ) ? sanitize_text_field( $field['display_format'] ) : '',
		'value_format' => isset( $field['value_format'] ) ? sanitize_text_field( $field['value_format'] ) : '',
		'roles'        => weblock_cf_sanitize_key_list( isset( $field['roles'] ) ? $field['roles'] : array() ),
		'post_types'   => weblock_cf_sanitize_key_list( isset( $field['post_types'] ) ? $field['post_types'] : array() ),
		'taxonomy'     => isset( $field['taxonomy'] ) ? sanitize_key( $field['taxonomy'] ) : '',
		'taxonomy_ui'  => isset( $field['taxonomy_ui'] ) && in_array( $field['taxonomy_ui'], array( 'checkbox', 'multi_select', 'radio', 'select' ), true ) ? $field['taxonomy_ui'] : 'checkbox',
		'add_term'     => ! empty( $field['add_term'] ) ? 1 : 0,
		'open'         => ! empty( $field['open'] ) ? 1 : 0,
		'multi_expand' => ! empty( $field['multi_expand'] ) ? 1 : 0,
		'endpoint'     => ! empty( $field['endpoint'] ) ? 1 : 0,
		// Settings added in 0.0.12 (per-type detail settings). Every key
		// defaults to the pre-0.0.12 behaviour when unset.
		'prepend'      => isset( $field['prepend'] ) ? sanitize_text_field( $field['prepend'] ) : '',
		'append'       => isset( $field['append'] ) ? sanitize_text_field( $field['append'] ) : '',
		'rows'         => isset( $field['rows'] ) ? absint( $field['rows'] ) : 0,
		'new_lines'    => isset( $field['new_lines'] ) && in_array( $field['new_lines'], array( 'wpautop', 'br', 'none' ), true ) ? $field['new_lines'] : '',
		'other_choice' => ! empty( $field['other_choice'] ) ? 1 : 0,
		'toggle_all'   => ! empty( $field['toggle_all'] ) ? 1 : 0,
		'ui_style'     => isset( $field['ui_style'] ) && in_array( $field['ui_style'], array( 'enhanced', 'checkbox', 'switch' ), true ) ? $field['ui_style'] : '',
		'ui_on_text'   => isset( $field['ui_on_text'] ) ? sanitize_text_field( $field['ui_on_text'] ) : '',
		'ui_off_text'  => isset( $field['ui_off_text'] ) ? sanitize_text_field( $field['ui_off_text'] ) : '',
		'toolbar'      => isset( $field['toolbar'] ) && in_array( $field['toolbar'], array( 'full', 'basic' ), true ) ? $field['toolbar'] : '',
		'editor_tabs'  => isset( $field['editor_tabs'] ) && in_array( $field['editor_tabs'], array( 'all', 'visual', 'text' ), true ) ? $field['editor_tabs'] : '',
		'media_upload' => ! isset( $field['media_upload'] ) || '' === $field['media_upload'] ? 1 : ( ! empty( $field['media_upload'] ) ? 1 : 0 ),
		'first_day'    => isset( $field['first_day'] ) && '' !== $field['first_day'] && is_numeric( $field['first_day'] ) ? max( 0, min( 6, (int) $field['first_day'] ) ) : '',
		'enable_opacity' => ! empty( $field['enable_opacity'] ) ? 1 : 0,
		'min_width'    => isset( $field['min_width'] ) ? absint( $field['min_width'] ) : 0,
		'max_width'    => isset( $field['max_width'] ) ? absint( $field['max_width'] ) : 0,
		'min_height'   => isset( $field['min_height'] ) ? absint( $field['min_height'] ) : 0,
		'max_height'   => isset( $field['max_height'] ) ? absint( $field['max_height'] ) : 0,
		'min_size'     => weblock_cf_sanitize_number_setting( isset( $field['min_size'] ) ? $field['min_size'] : '' ),
		'max_size'     => weblock_cf_sanitize_number_setting( isset( $field['max_size'] ) ? $field['max_size'] : '' ),
		'mime_types'   => isset( $field['mime_types'] ) ? sanitize_text_field( $field['mime_types'] ) : '',
		'preview_size' => isset( $field['preview_size'] ) ? sanitize_key( $field['preview_size'] ) : '',
		'library'      => isset( $field['library'] ) && 'uploaded_to' === $field['library'] ? 'uploaded_to' : '',
		'min_count'    => isset( $field['min_count'] ) ? absint( $field['min_count'] ) : 0,
		'max_count'    => isset( $field['max_count'] ) ? absint( $field['max_count'] ) : 0,
		'filters'      => weblock_cf_sanitize_key_list( isset( $field['filters'] ) ? $field['filters'] : array() ),
		'elements'     => weblock_cf_sanitize_key_list( isset( $field['elements'] ) ? $field['elements'] : array() ),
		'collapsed'    => isset( $field['collapsed'] ) ? sanitize_key( $field['collapsed'] ) : '',
		'display'      => isset( $field['display'] ) && 'group' === $field['display'] ? 'group' : '',
		'prefix_label' => ! empty( $field['prefix_label'] ) ? 1 : 0,
		'prefix_name'  => ! empty( $field['prefix_name'] ) ? 1 : 0,
		'sub_fields'   => array(),
		'layouts'      => array(),
	);
	if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
		foreach ( $field['sub_fields'] as $sub ) {
			$clean = weblock_cf_sanitize_field( $sub );
			if ( $clean ) {
				$out['sub_fields'][] = $clean;
			}
		}
	}
	if ( ! empty( $field['layouts'] ) && is_array( $field['layouts'] ) ) {
		foreach ( $field['layouts'] as $layout ) {
			if ( ! is_array( $layout ) ) {
				continue;
			}
			$clean_layout = array(
				'key'        => isset( $layout['key'] ) && '' !== $layout['key'] ? sanitize_key( $layout['key'] ) : weblock_cf_new_key(),
				'name'       => isset( $layout['name'] ) ? sanitize_key( $layout['name'] ) : '',
				'label'      => isset( $layout['label'] ) ? sanitize_text_field( $layout['label'] ) : '',
				'sub_fields' => array(),
			);
			if ( ! empty( $layout['sub_fields'] ) && is_array( $layout['sub_fields'] ) ) {
				foreach ( $layout['sub_fields'] as $sub ) {
					$clean = weblock_cf_sanitize_field( $sub );
					if ( $clean ) {
						$clean_layout['sub_fields'][] = $clean;
					}
				}
			}
			if ( '' !== $clean_layout['name'] ) {
				$out['layouts'][] = $clean_layout;
			}
		}
	}
	// Tab/message fields may have no name; others need one to store a value.
	if ( '' === $out['name'] && ! in_array( $type, array( 'tab', 'message', 'accordion' ), true ) ) {
		$out['name'] = $out['key'];
	}
	return $out;
}

/**
 * Sanitise a list of field definitions.
 *
 * @param mixed $fields Raw fields.
 * @return array
 */
function weblock_cf_sanitize_fields( $fields ) {
	$out = array();
	if ( is_array( $fields ) ) {
		foreach ( $fields as $field ) {
			$clean = weblock_cf_sanitize_field( $field );
			if ( $clean ) {
				$out[] = $clean;
			}
		}
	}
	return $out;
}

/**
 * Sanitise location rules: list of OR groups, each a list of AND rules.
 *
 * @param mixed $location Raw location.
 * @return array
 */
function weblock_cf_location_params() {
	// All 23 location params ACF offers (free + Pro), so an imported
	// ACF group never loses a rule just because the param is unknown
	// here. Added in 0.0.14: post_template, post_category,
	// current_user, current_user_role, user_form, nav_menu_item,
	// block.
	return array(
		'post_type', 'post_template', 'post_status', 'post_format', 'post_category', 'post_taxonomy', 'post',
		'page', 'page_template', 'page_type', 'page_parent',
		'current_user', 'current_user_role', 'user_form', 'user_role',
		'taxonomy', 'attachment', 'comment',
		'widget', 'nav_menu', 'nav_menu_item',
		'block', 'options_page',
	);
}

/**
 * Location param labels (builder UI, list summary, import reports).
 *
 * @return array param => label.
 */
function weblock_cf_location_param_labels() {
	return array(
		'post_type'         => __( '投稿タイプ', 'weblock-custom-fields' ),
		'post_template'     => __( '投稿テンプレート', 'weblock-custom-fields' ),
		'post_status'       => __( '投稿ステータス', 'weblock-custom-fields' ),
		'post_format'       => __( '投稿フォーマット', 'weblock-custom-fields' ),
		'post_category'     => __( '投稿カテゴリー', 'weblock-custom-fields' ),
		'post_taxonomy'     => __( '投稿タクソノミー', 'weblock-custom-fields' ),
		'post'              => __( '個別投稿', 'weblock-custom-fields' ),
		'page'              => __( '固定ページ', 'weblock-custom-fields' ),
		'page_template'     => __( 'ページテンプレート', 'weblock-custom-fields' ),
		'page_type'         => __( 'ページタイプ', 'weblock-custom-fields' ),
		'page_parent'       => __( '親ページ', 'weblock-custom-fields' ),
		'current_user'      => __( '現在のユーザー', 'weblock-custom-fields' ),
		'current_user_role' => __( '現在のユーザーのロール', 'weblock-custom-fields' ),
		'user_form'         => __( 'ユーザーフォーム', 'weblock-custom-fields' ),
		'user_role'         => __( 'ユーザーロール', 'weblock-custom-fields' ),
		'taxonomy'          => __( 'タクソノミー', 'weblock-custom-fields' ),
		'attachment'        => __( 'メディア', 'weblock-custom-fields' ),
		'comment'           => __( 'コメント', 'weblock-custom-fields' ),
		'widget'            => __( 'ウィジェット', 'weblock-custom-fields' ),
		'nav_menu'          => __( 'メニュー', 'weblock-custom-fields' ),
		'nav_menu_item'     => __( 'メニュー項目', 'weblock-custom-fields' ),
		'block'             => __( 'ブロック', 'weblock-custom-fields' ),
		'options_page'      => __( '設定ページ', 'weblock-custom-fields' ),
	);
}

function weblock_cf_sanitize_location( $location ) {
	$out    = array();
	$params = weblock_cf_location_params();
	if ( ! is_array( $location ) ) {
		return $out;
	}
	foreach ( $location as $group ) {
		if ( ! is_array( $group ) ) {
			continue;
		}
		$clean_group = array();
		foreach ( $group as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['param'] ) || ! in_array( $rule['param'], $params, true ) ) {
				continue;
			}
			$clean_group[] = array(
				'param'    => sanitize_key( $rule['param'] ),
				'operator' => isset( $rule['operator'] ) && '!=' === $rule['operator'] ? '!=' : '==',
				'value'    => isset( $rule['value'] ) ? sanitize_text_field( $rule['value'] ) : '',
			);
		}
		if ( $clean_group ) {
			$out[] = $clean_group;
		}
	}
	return $out;
}

/**
 * Screen elements a field group can hide (hide_on_screen keys).
 *
 * @return array key => label.
 */
function weblock_cf_hide_on_screen_options() {
	return array(
		'permalink'       => __( 'パーマリンク', 'weblock-custom-fields' ),
		'the_content'     => __( '本文エディター', 'weblock-custom-fields' ),
		'excerpt'         => __( '抜粋', 'weblock-custom-fields' ),
		'discussion'      => __( 'ディスカッション', 'weblock-custom-fields' ),
		'comments'        => __( 'コメント', 'weblock-custom-fields' ),
		'revisions'       => __( 'リビジョン', 'weblock-custom-fields' ),
		'slug'            => __( 'スラッグ', 'weblock-custom-fields' ),
		'author'          => __( '投稿者', 'weblock-custom-fields' ),
		'format'          => __( 'フォーマット', 'weblock-custom-fields' ),
		'page_attributes' => __( 'ページ属性', 'weblock-custom-fields' ),
		'featured_image'  => __( 'アイキャッチ画像', 'weblock-custom-fields' ),
		'categories'      => __( 'カテゴリー', 'weblock-custom-fields' ),
		'tags'            => __( 'タグ', 'weblock-custom-fields' ),
		'send_trackbacks' => __( 'トラックバック送信', 'weblock-custom-fields' ),
	);
}

/**
 * Default field group display settings (0.0.12). Defaults reproduce
 * the pre-0.0.12 behaviour: normal position, standard style, labels
 * on top, instructions under the label, nothing hidden, and the
 * group included in REST field values (the historic behaviour of
 * the plugin-level rest_fields option).
 *
 * @return array
 */
function weblock_cf_group_settings_defaults() {
	return array(
		'position'              => 'normal',
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen'        => array(),
		'menu_order'            => 0,
		'show_in_rest'          => 1,
	);
}

/**
 * Sanitise field group display settings.
 *
 * @param mixed $settings Raw settings.
 * @return array
 */
function weblock_cf_sanitize_group_settings( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$defaults = weblock_cf_group_settings_defaults();
	$hide     = array();
	foreach ( (array) ( isset( $settings['hide_on_screen'] ) ? $settings['hide_on_screen'] : array() ) as $key ) {
		$key = sanitize_key( (string) $key );
		if ( isset( weblock_cf_hide_on_screen_options()[ $key ] ) && ! in_array( $key, $hide, true ) ) {
			$hide[] = $key;
		}
	}
	return array(
		'position'              => isset( $settings['position'] ) && in_array( $settings['position'], array( 'normal', 'side', 'after_title' ), true ) ? $settings['position'] : $defaults['position'],
		'style'                 => isset( $settings['style'] ) && 'seamless' === $settings['style'] ? 'seamless' : $defaults['style'],
		'label_placement'       => isset( $settings['label_placement'] ) && 'left' === $settings['label_placement'] ? 'left' : $defaults['label_placement'],
		'instruction_placement' => isset( $settings['instruction_placement'] ) && 'field' === $settings['instruction_placement'] ? 'field' : $defaults['instruction_placement'],
		'hide_on_screen'        => $hide,
		'menu_order'            => isset( $settings['menu_order'] ) ? (int) $settings['menu_order'] : 0,
		// Only an explicitly saved 0 hides the group from REST; groups
		// saved before 0.0.12 have no settings and stay included.
		'show_in_rest'          => array_key_exists( 'show_in_rest', $settings ) ? ( ! empty( $settings['show_in_rest'] ) ? 1 : 0 ) : 1,
		// Block definition (0.0.15). Groups saved before 0.0.15 have
		// no "block" key and stay disabled.
		'block'                 => weblock_cf_sanitize_block_settings( isset( $settings['block'] ) ? $settings['block'] : array() ),
	);
}

/**
 * Default block definition for a field group (0.0.15).
 * A group only becomes a block when "enabled" is on and a valid
 * name is set; the full block name is "wbcf/{name}".
 *
 * @return array
 */
function weblock_cf_block_settings_defaults() {
	return array(
		'enabled'        => 0,
		'name'           => '',
		'title'          => '',
		'description'    => '',
		'category'       => 'text',
		'category_label' => '',
		'icon'           => '',
		'keywords'       => array(),
		'mode'           => 'auto',
		'supports'       => array(
			'align'            => 0,
			'anchor'           => 0,
			'custom_class_name' => 1,
			'html'             => 0,
			'multiple'         => 1,
			'inserter'         => 1,
		),
	);
}

/**
 * Sanitise a group's block definition.
 *
 * @param mixed $block Raw block settings.
 * @return array
 */
function weblock_cf_sanitize_block_settings( $block ) {
	$defaults = weblock_cf_block_settings_defaults();
	if ( ! is_array( $block ) ) {
		return $defaults;
	}
	// Block name: the slug part only (the "wbcf/" namespace is added
	// at registration). Must start with a letter or digit and use
	// lowercase letters, digits, dashes and underscores, like a
	// post type slug. Anything else is rejected to an empty name,
	// which keeps the block unregistered.
	$name = isset( $block['name'] ) ? sanitize_key( (string) $block['name'] ) : '';
	if ( '' !== $name && ! preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $name ) ) {
		$name = '';
	}
	// Keywords: array, or a comma / newline separated string.
	$keywords = array();
	$raw_kw   = isset( $block['keywords'] ) ? $block['keywords'] : array();
	if ( is_string( $raw_kw ) ) {
		$raw_kw = preg_split( '/[\r\n,]+/', $raw_kw );
	}
	foreach ( (array) $raw_kw as $keyword ) {
		$keyword = sanitize_text_field( (string) $keyword );
		if ( '' !== $keyword && ! in_array( $keyword, $keywords, true ) ) {
			$keywords[] = $keyword;
		}
		if ( count( $keywords ) >= 3 ) {
			break;
		}
	}
	$raw_supports = isset( $block['supports'] ) && is_array( $block['supports'] ) ? $block['supports'] : array();
	$supports     = array();
	foreach ( $defaults['supports'] as $support_key => $support_default ) {
		$supports[ $support_key ] = array_key_exists( $support_key, $raw_supports )
			? ( ! empty( $raw_supports[ $support_key ] ) ? 1 : 0 )
			: $support_default;
	}
	return array(
		'enabled'        => ! empty( $block['enabled'] ) ? 1 : 0,
		'name'           => $name,
		'title'          => isset( $block['title'] ) ? sanitize_text_field( (string) $block['title'] ) : '',
		'description'    => isset( $block['description'] ) ? sanitize_textarea_field( (string) $block['description'] ) : '',
		'category'       => isset( $block['category'] ) && '' !== $block['category'] ? sanitize_key( (string) $block['category'] ) : $defaults['category'],
		'category_label' => isset( $block['category_label'] ) ? sanitize_text_field( (string) $block['category_label'] ) : '',
		// Same storage rule as the post type / options page icons:
		// a Dashicons class name, an image URL or an SVG data URI.
		'icon'           => isset( $block['icon'] ) ? sanitize_text_field( (string) $block['icon'] ) : '',
		'keywords'       => $keywords,
		'mode'           => isset( $block['mode'] ) && in_array( $block['mode'], array( 'preview', 'edit', 'auto' ), true ) ? $block['mode'] : $defaults['mode'],
		'supports'       => $supports,
	);
}

/**
 * Effective sub field storage name for group / clone fields.
 * With prefix_name on, values are stored under
 * "{parent name}_{sub name}" (ACF-compatible behaviour).
 *
 * @param array $parent Group / clone field.
 * @param array $sub Sub field.
 * @return string
 */
function weblock_cf_sub_name( $parent, $sub ) {
	$name = isset( $sub['name'] ) ? $sub['name'] : '';
	if ( ! empty( $parent['prefix_name'] ) && ! empty( $parent['name'] ) && '' !== $name ) {
		return $parent['name'] . '_' . $name;
	}
	return $name;
}

/**
 * Get one field group as an array.
 *
 * @param int $group_id Group post ID.
 * @return array|null
 */
function weblock_cf_get_group( $group_id ) {
	$group_id = (int) $group_id;
	// Local groups (registered in memory via
	// acf_add_local_field_group()) carry synthetic IDs and are
	// resolved from the registry, so the metabox save handlers —
	// which re-fetch the group by the posted ID — work for them
	// exactly like for DB-backed groups.
	if ( $group_id && ! empty( $GLOBALS['wbcf_local_groups'] ) && is_array( $GLOBALS['wbcf_local_groups'] ) ) {
		foreach ( $GLOBALS['wbcf_local_groups'] as $local ) {
			if ( isset( $local['ID'] ) && (int) $local['ID'] === $group_id ) {
				return $local;
			}
		}
	}
	$post = get_post( $group_id );
	if ( ! $post || 'wb_field_group' !== $post->post_type ) {
		return null;
	}
	$fields   = get_post_meta( $group_id, '_wbcf_fields', true );
	$location = get_post_meta( $group_id, '_wbcf_location', true );
	$settings = get_post_meta( $group_id, '_wbcf_settings', true );
	return array(
		'ID'         => (int) $group_id,
		'title'      => $post->post_title,
		'key'        => get_post_meta( $group_id, '_wbcf_key', true ),
		'fields'     => is_array( $fields ) ? $fields : array(),
		'location'   => is_array( $location ) ? $location : array(),
		'active'     => 'publish' === $post->post_status,
		'menu_order' => (int) $post->menu_order,
		'settings'   => weblock_cf_sanitize_group_settings( is_array( $settings ) ? $settings : array() ),
	);
}

/**
 * Get all field groups.
 *
 * @param bool $active_only Only published groups.
 * @return array
 */
function weblock_cf_get_groups( $active_only = true ) {
	$posts = get_posts(
		array(
			'post_type'      => 'wb_field_group',
			'post_status'    => $active_only ? 'publish' : array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);
	$groups = array();
	foreach ( $posts as $post ) {
		$group = weblock_cf_get_group( $post->ID );
		if ( $group ) {
			$groups[] = $group;
		}
	}
	// Local groups (acf_add_local_field_group()) join the same
	// enumeration, so location matching, metabox rendering and
	// field lookups see them too. A DB-backed group with the
	// same key wins: the local copy is skipped entirely so the
	// group never appears twice.
	$db_keys = array();
	foreach ( $groups as $group ) {
		if ( ! empty( $group['key'] ) ) {
			$db_keys[ (string) $group['key'] ] = true;
		}
	}
	foreach ( weblock_cf_local_groups() as $local ) {
		if ( ! empty( $local['key'] ) && isset( $db_keys[ (string) $local['key'] ] ) ) {
			continue;
		}
		if ( $active_only && empty( $local['active'] ) ) {
			continue;
		}
		$groups[] = $local;
	}
	return $groups;
}

/**
 * Local field groups registered in memory for this request
 * (via acf_add_local_field_group()). Stored in the same shape
 * as weblock_cf_get_group() returns, plus a 'local' flag and a
 * synthetic ID (1,000,000,000+, far above any real post ID, so
 * ID-based flows — metabox ids, nonces, save handlers — never
 * collide with a DB-backed group).
 *
 * @return array List of group arrays.
 */
function weblock_cf_local_groups() {
	if ( empty( $GLOBALS['wbcf_local_groups'] ) || ! is_array( $GLOBALS['wbcf_local_groups'] ) ) {
		return array();
	}
	return array_values( $GLOBALS['wbcf_local_groups'] );
}

/**
 * Register one ACF-shaped field group as a local (in-memory)
 * group. The group is converted with the same ACF -> CF
 * converter the importer uses and sanitised like a stored
 * group, but nothing is written to the DB: themes call this on
 * every request, exactly like ACF's local groups.
 *
 * Re-registering the same group key replaces the previous
 * registration and keeps its synthetic ID.
 *
 * @param array $acf_group ACF field group array.
 * @return bool True when the group was registered.
 */
function weblock_cf_register_local_group( $acf_group ) {
	if ( ! is_array( $acf_group ) || ! function_exists( 'weblock_cf_convert_acf_group_array' ) ) {
		return false;
	}
	$dropped = array();
	$data    = weblock_cf_convert_acf_group_array( $acf_group, $dropped );
	$key     = isset( $data['key'] ) ? (string) $data['key'] : '';
	if ( '' === $key ) {
		// ACF requires a key; derive a stable one from the
		// definition itself so repeat calls with the same
		// array still deduplicate.
		$key = 'group_' . substr( md5( (string) wp_json_encode( $acf_group ) ), 0, 13 );
	}
	if ( empty( $GLOBALS['wbcf_local_groups'] ) || ! is_array( $GLOBALS['wbcf_local_groups'] ) ) {
		$GLOBALS['wbcf_local_groups'] = array();
	}
	if ( isset( $GLOBALS['wbcf_local_groups'][ $key ] ) ) {
		$id = (int) $GLOBALS['wbcf_local_groups'][ $key ]['ID'];
	} else {
		$seq                             = isset( $GLOBALS['wbcf_local_group_seq'] ) ? (int) $GLOBALS['wbcf_local_group_seq'] : 0;
		$GLOBALS['wbcf_local_group_seq'] = $seq + 1;
		$id                              = 1000000000 + $seq + 1;
	}
	$settings = weblock_cf_sanitize_group_settings( isset( $data['settings'] ) ? $data['settings'] : array() );
	$GLOBALS['wbcf_local_groups'][ $key ] = array(
		'ID'         => $id,
		'title'      => isset( $data['title'] ) ? sanitize_text_field( (string) $data['title'] ) : '',
		'key'        => $key,
		'fields'     => weblock_cf_sanitize_fields( isset( $data['fields'] ) ? $data['fields'] : array() ),
		'location'   => weblock_cf_sanitize_location( isset( $data['location'] ) ? $data['location'] : array() ),
		'active'     => ! empty( $data['active'] ),
		'menu_order' => $settings['menu_order'],
		'settings'   => $settings,
		'local'      => true,
	);
	return true;
}

/**
 * Save a field group.
 *
 * @param array $data title, fields, location, active, key.
 * @param int   $group_id Existing group ID (0 = new).
 * @return int Group ID.
 */
function weblock_cf_save_group( $data, $group_id = 0 ) {
	$group_settings = weblock_cf_sanitize_group_settings( isset( $data['settings'] ) ? $data['settings'] : array() );
	$postarr = array(
		'post_type'   => 'wb_field_group',
		'post_title'  => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : __( '無題のグループ', 'weblock-custom-fields' ),
		'post_status' => ! empty( $data['active'] ) ? 'publish' : 'draft',
		'menu_order'  => $group_settings['menu_order'],
	);
	if ( $group_id ) {
		$postarr['ID'] = $group_id;
		$group_id      = wp_update_post( $postarr );
	} else {
		$group_id = wp_insert_post( $postarr );
	}
	if ( ! $group_id || is_wp_error( $group_id ) ) {
		return 0;
	}
	update_post_meta( $group_id, '_wbcf_fields', weblock_cf_sanitize_fields( isset( $data['fields'] ) ? $data['fields'] : array() ) );
	update_post_meta( $group_id, '_wbcf_location', weblock_cf_sanitize_location( isset( $data['location'] ) ? $data['location'] : array() ) );
	update_post_meta( $group_id, '_wbcf_settings', $group_settings );
	$key = isset( $data['key'] ) && '' !== $data['key'] ? sanitize_key( $data['key'] ) : get_post_meta( $group_id, '_wbcf_key', true );
	if ( ! $key ) {
		$key = 'group_' . substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 13 );
	}
	update_post_meta( $group_id, '_wbcf_key', $key );
	/**
	 * Fires after a field group is saved (used by Local JSON sync).
	 *
	 * @param int $group_id Group ID.
	 */
	do_action( 'weblock_cf_group_saved', (int) $group_id );
	return (int) $group_id;
}

/**
 * Find a field group by its stored key.
 *
 * @param string $key Group key (e.g. group_xxxxxxxxxxxxx).
 * @return array|null
 */
function weblock_cf_find_group_by_key( $key ) {
	if ( '' === (string) $key ) {
		return null;
	}
	$posts = get_posts(
		array(
			'post_type'      => 'wb_field_group',
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			'meta_key'       => '_wbcf_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	foreach ( (array) $posts as $post ) {
		$group = weblock_cf_get_group( $post->ID );
		if ( $group ) {
			return $group;
		}
	}
	return null;
}

/**
 * Find a field definition by name or key across all groups (recursive).
 *
 * @param string $name_or_key Field name or key.
 * @return array|null
 */
function weblock_cf_find_field( $name_or_key ) {
	foreach ( weblock_cf_get_groups( false ) as $group ) {
		$found = weblock_cf_find_field_in( $group['fields'], $name_or_key );
		if ( $found ) {
			return $found;
		}
	}
	return null;
}

/**
 * Recursive field search.
 *
 * @param array  $fields Fields.
 * @param string $name_or_key Name or key.
 * @return array|null
 */
function weblock_cf_find_field_in( $fields, $name_or_key ) {
	foreach ( (array) $fields as $field ) {
		if ( ( isset( $field['name'] ) && $field['name'] === $name_or_key ) || ( isset( $field['key'] ) && $field['key'] === $name_or_key ) ) {
			return $field;
		}
		if ( ! empty( $field['sub_fields'] ) ) {
			$found = weblock_cf_find_field_in( $field['sub_fields'], $name_or_key );
			if ( $found ) {
				return $found;
			}
		}
		if ( ! empty( $field['layouts'] ) ) {
			foreach ( $field['layouts'] as $layout ) {
				$found = weblock_cf_find_field_in( isset( $layout['sub_fields'] ) ? $layout['sub_fields'] : array(), $name_or_key );
				if ( $found ) {
					return $found;
				}
			}
		}
	}
	return null;
}

/**
 * Expand a clone field into the cloned group's fields.
 *
 * @param array $field Clone field.
 * @return array Sub fields.
 */
function weblock_cf_clone_sub_fields( $field ) {
	if ( ! empty( $field['sub_fields'] ) ) {
		return $field['sub_fields'];
	}
	if ( ! empty( $field['clone_group'] ) ) {
		$group = weblock_cf_get_group( (int) $field['clone_group'] );
		if ( $group ) {
			return $group['fields'];
		}
	}
	return array();
}

/**
 * Options pages registry.
 *
 * @return array List of array(slug,title,menu_title,capability).
 */
function weblock_cf_options_pages() {
	$pages = get_option( 'wbcf_options_pages', array() );
	return is_array( $pages ) ? $pages : array();
}

/**
 * Match one location rule against a context.
 *
 * Context keys: post (WP_Post|null), options_page (slug string).
 *
 * @param array $rule Rule.
 * @param array $context Context.
 * @return bool
 */
function weblock_cf_rule_matches( $rule, $context ) {
	$param    = isset( $rule['param'] ) ? $rule['param'] : '';
	$operator = isset( $rule['operator'] ) ? $rule['operator'] : '==';
	$value    = isset( $rule['value'] ) ? (string) $rule['value'] : '';
	$post     = isset( $context['post'] ) ? $context['post'] : null;
	$actual   = null;

	// Multi-value params (a post can carry several terms / formats):
	// == matches when any actual value equals, != when none does.
	$multi = null;

	switch ( $param ) {
		case 'post_type':
			$actual = $post ? $post->post_type : null;
			break;
		case 'page':
			if ( $post && 'page' === $post->post_type ) {
				$actual = (string) $post->ID;
				if ( ! is_numeric( $value ) ) {
					$actual = $post->post_name;
				}
			}
			break;
		case 'page_template':
		case 'post_template':
			// ACF has both params (page_template for pages,
			// post_template for any post type); the template slug
			// lookup is identical for both.
			$actual = $post ? (string) get_page_template_slug( $post ) : null;
			if ( '' === $actual ) {
				$actual = 'default';
			}
			break;
		case 'user_role':
			$user = ! empty( $context['user'] ) && is_object( $context['user'] ) ? $context['user'] : wp_get_current_user();
			if ( $user && $user->ID ) {
				$match = 'all' === $value || in_array( $value, (array) $user->roles, true );
				return '!=' === $operator ? ! $match : $match;
			}
			return false;
		case 'current_user_role':
			// Always the logged-in user (unlike user_role, which
			// targets the user being edited when a context user
			// is given).
			$current = ! empty( $context['current_user'] ) && is_object( $context['current_user'] ) ? $context['current_user'] : wp_get_current_user();
			if ( $current && $current->ID ) {
				$match = 'all' === $value || in_array( $value, (array) $current->roles, true );
				return '!=' === $operator ? ! $match : $match;
			}
			return false;
		case 'current_user':
			// ACF values: logged_in / viewing_front / viewing_back.
			$state = isset( $context['current_user_state'] ) ? (string) $context['current_user_state'] : '';
			if ( '' === $state ) {
				if ( 'logged_in' === $value ) {
					$cu     = wp_get_current_user();
					$state  = $cu && $cu->ID ? 'logged_in' : '';
				} else {
					$state = function_exists( 'is_admin' ) && is_admin() ? 'viewing_back' : 'viewing_front';
				}
			}
			$actual = $state;
			break;
		case 'user_form':
			// ACF values: all / add / edit / register.
			$form = isset( $context['user_form'] ) ? (string) $context['user_form'] : '';
			if ( '' === $form ) {
				return false;
			}
			$match = 'all' === $value || $value === $form;
			return '!=' === $operator ? ! $match : $match;
		case 'options_page':
			$actual = isset( $context['options_page'] ) ? (string) $context['options_page'] : null;
			break;
		case 'post':
			if ( $post ) {
				$actual = (string) $post->ID;
				if ( ! is_numeric( $value ) ) {
					$actual = $post->post_name;
				}
			}
			break;
		case 'post_status':
			$actual = $post ? (string) $post->post_status : null;
			break;
		case 'post_format':
			if ( $post ) {
				$format = function_exists( 'get_post_format' ) ? get_post_format( $post ) : false;
				$actual = $format ? (string) $format : 'standard';
			}
			break;
		case 'post_taxonomy':
		case 'post_category':
			// Value forms seen in the wild:
			// - post_taxonomy: "taxonomy:term_slug" (older exports
			//   and hand-written rules) and "taxonomy:term_id"
			//   (current ACF, whose value list is built from term
			//   IDs and whose own matcher accepts both). Accept
			//   both: the post's terms are collected as slugs AND
			//   IDs and the part after ":" is compared against
			//   the union.
			// - post_category: a bare term ID (or slug) of the
			//   "category" taxonomy.
			// A bare value searches every taxonomy attached to
			// the post (post_taxonomy) or just "category"
			// (post_category).
			if ( $post ) {
				$multi = array();
				if ( 'post_category' === $param ) {
					$taxonomies = array( 'category' );
					if ( false !== strpos( $value, ':' ) ) {
						list( , $value ) = explode( ':', $value, 2 );
					}
				} elseif ( false !== strpos( $value, ':' ) ) {
					list( $tax_name, $value ) = explode( ':', $value, 2 );
					$taxonomies = array( $tax_name );
				} else {
					$taxonomies = (array) get_object_taxonomies( $post->post_type );
				}
				foreach ( $taxonomies as $tax_name ) {
					$terms = function_exists( 'wp_get_post_terms' ) ? wp_get_post_terms( $post->ID, $tax_name, array( 'fields' => 'all' ) ) : array();
					if ( ! is_array( $terms ) || is_wp_error( $terms ) ) {
						continue;
					}
					foreach ( $terms as $term ) {
						if ( is_object( $term ) ) {
							if ( isset( $term->slug ) ) {
								$multi[] = (string) $term->slug;
							}
							if ( isset( $term->term_id ) ) {
								$multi[] = (string) $term->term_id;
							}
						} elseif ( is_scalar( $term ) ) {
							$multi[] = (string) $term;
						}
					}
				}
			}
			break;
		case 'page_type':
			if ( $post ) {
				$types = array();
				if ( 'page' === $post->post_type ) {
					$front = (int) get_option( 'page_on_front' );
					$index = (int) get_option( 'page_for_posts' );
					if ( $front && $front === (int) $post->ID ) {
						$types[] = 'front_page';
					}
					if ( $index && $index === (int) $post->ID ) {
						$types[] = 'posts_page';
					}
				}
				if ( 0 === (int) $post->post_parent ) {
					$types[] = 'top_level';
				} else {
					$types[] = 'child';
				}
				$children = function_exists( 'get_children' ) ? get_children( array( 'post_parent' => $post->ID, 'post_type' => $post->post_type, 'numberposts' => 1, 'fields' => 'ids' ) ) : array();
				if ( $children ) {
					$types[] = 'parent';
				}
				$multi = $types;
			}
			break;
		case 'page_parent':
			if ( $post ) {
				$actual = (string) (int) $post->post_parent;
				if ( ! is_numeric( $value ) ) {
					$parent = (int) $post->post_parent ? get_post( (int) $post->post_parent ) : null;
					$actual = $parent ? (string) $parent->post_name : '0';
				}
			}
			break;
		case 'taxonomy':
			// Term edit screens pass the term being edited.
			if ( ! empty( $context['term'] ) && is_object( $context['term'] ) && isset( $context['term']->taxonomy ) ) {
				$actual = (string) $context['term']->taxonomy;
			} elseif ( ! empty( $context['taxonomy'] ) ) {
				$actual = (string) $context['taxonomy'];
			}
			if ( 'all' === $value && null !== $actual ) {
				return '!=' === $operator ? false : true;
			}
			break;
		case 'attachment':
			// ACF values: "all", a mime group ("image") or a full
			// mime type ("image/jpeg", also "image/*"). All three
			// forms are accepted.
			$attachment = null;
			if ( ! empty( $context['attachment'] ) && is_object( $context['attachment'] ) ) {
				$attachment = $context['attachment'];
			} elseif ( $post && 'attachment' === $post->post_type ) {
				$attachment = $post;
			}
			if ( $attachment ) {
				$mime = function_exists( 'get_post_mime_type' ) ? (string) get_post_mime_type( $attachment ) : (string) ( isset( $attachment->post_mime_type ) ? $attachment->post_mime_type : '' );
				if ( '' !== $mime ) {
					$group  = false !== strpos( $mime, '/' ) ? substr( $mime, 0, strpos( $mime, '/' ) ) : $mime;
					$match  = 'all' === $value || $value === $mime || $value === $group || ( '/*' === substr( $value, -2 ) && substr( $value, 0, -2 ) === $group );
					return '!=' === $operator ? ! $match : $match;
				}
			}
			break;
		case 'comment':
			// Value is the post type the comment belongs to
			// ("all" matches any comment).
			if ( ! empty( $context['comment'] ) && is_object( $context['comment'] ) && isset( $context['comment']->comment_post_ID ) ) {
				$comment_post = get_post( (int) $context['comment']->comment_post_ID );
				$actual       = $comment_post ? (string) $comment_post->post_type : null;
				if ( 'all' === $value && null !== $actual ) {
					return '!=' === $operator ? false : true;
				}
			}
			break;
		case 'widget':
			$actual = isset( $context['widget'] ) ? (string) $context['widget'] : null;
			if ( 'all' === $value && null !== $actual && '' !== $actual ) {
				return '!=' === $operator ? false : true;
			}
			break;
		case 'nav_menu':
			if ( isset( $context['nav_menu'] ) ) {
				$menu   = $context['nav_menu'];
				$actual = is_object( $menu ) ? (string) $menu->slug : (string) $menu;
				if ( is_numeric( $value ) && is_object( $menu ) && isset( $menu->term_id ) ) {
					$actual = (string) $menu->term_id;
				}
				if ( 'all' === $value && '' !== $actual ) {
					return '!=' === $operator ? false : true;
				}
			}
			break;
		case 'nav_menu_item':
			// Value is the slug (or ID) of the menu the edited
			// item belongs to, or "all". The render layer passes
			// the menu in the context.
			if ( isset( $context['nav_menu_item'] ) ) {
				$menu_item_menu = $context['nav_menu_item'];
				$actual         = is_object( $menu_item_menu ) ? (string) $menu_item_menu->slug : (string) $menu_item_menu;
				if ( is_numeric( $value ) && is_object( $menu_item_menu ) && isset( $menu_item_menu->term_id ) ) {
					$actual = (string) $menu_item_menu->term_id;
				}
			} elseif ( isset( $context['nav_menu'] ) ) {
				$menu   = $context['nav_menu'];
				$actual = is_object( $menu ) ? (string) $menu->slug : (string) $menu;
				if ( is_numeric( $value ) && is_object( $menu ) && isset( $menu->term_id ) ) {
					$actual = (string) $menu->term_id;
				}
			}
			if ( 'all' === $value && null !== $actual && '' !== $actual ) {
				return '!=' === $operator ? false : true;
			}
			break;
		case 'block':
			// Value is a block name (e.g. "acf/testimonial") or
			// "all". Evaluated when a block context is given.
			$actual = isset( $context['block'] ) ? (string) $context['block'] : null;
			if ( 'all' === $value && null !== $actual && '' !== $actual ) {
				return '!=' === $operator ? false : true;
			}
			break;
	}
	if ( null !== $multi ) {
		$found = in_array( $value, $multi, true );
		return '!=' === $operator ? ! $found : $found;
	}
	if ( null === $actual ) {
		return false;
	}
	return '!=' === $operator ? $actual !== $value : $actual === $value;
}

/**
 * Whether a group's location matches a context.
 *
 * @param array $group Field group.
 * @param array $context Context.
 * @return bool
 */
function weblock_cf_location_matches( $group, $context ) {
	if ( empty( $group['location'] ) ) {
		return false;
	}
	foreach ( $group['location'] as $rules ) {
		$all = true;
		foreach ( (array) $rules as $rule ) {
			if ( ! weblock_cf_rule_matches( $rule, $context ) ) {
				$all = false;
				break;
			}
		}
		if ( $all ) {
			return true;
		}
	}
	return false;
}

/**
 * Groups matching a context.
 *
 * @param array $context Context.
 * @return array
 */
function weblock_cf_groups_for_context( $context ) {
	$out = array();
	foreach ( weblock_cf_get_groups( true ) as $group ) {
		if ( weblock_cf_location_matches( $group, $context ) ) {
			$out[] = $group;
		}
	}
	return $out;
}

/**
 * Parse choices text ("value : label" per line, or just value).
 *
 * @param string $text Choices text.
 * @return array value => label
 */
function weblock_cf_parse_choices( $text ) {
	$choices = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( false !== strpos( $line, ':' ) ) {
			list( $value, $label ) = array_map( 'trim', explode( ':', $line, 2 ) );
		} else {
			$value = $line;
			$label = $line;
		}
		$choices[ $value ] = $label;
	}
	return $choices;
}

/**
 * Sanitise a submitted value according to its field type (recursive).
 *
 * @param array $field Field definition.
 * @param mixed $value Raw value.
 * @return mixed
 */
function weblock_cf_sanitize_value( $field, $value ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	switch ( $type ) {
		case 'textarea':
		case 'message':
			return sanitize_textarea_field( (string) $value );
		case 'wysiwyg':
			return wp_kses_post( (string) $value );
		case 'number':
			return is_numeric( $value ) ? $value + 0 : '';
		case 'range':
			if ( ! is_numeric( $value ) ) {
				return '';
			}
			$number = $value + 0;
			if ( isset( $field['min'] ) && '' !== $field['min'] && is_numeric( $field['min'] ) && $number < $field['min'] + 0 ) {
				$number = $field['min'] + 0;
			}
			if ( isset( $field['max'] ) && '' !== $field['max'] && is_numeric( $field['max'] ) && $number > $field['max'] + 0 ) {
				$number = $field['max'] + 0;
			}
			return $number;
		case 'date_time_picker':
			$format = ! empty( $field['value_format'] ) ? $field['value_format'] : 'Y-m-d H:i:s';
			return weblock_cf_normalize_datetime( $value, $format, true );
		case 'time_picker':
			$format = ! empty( $field['value_format'] ) ? $field['value_format'] : 'H:i:s';
			return weblock_cf_normalize_datetime( $value, $format, false );
		case 'oembed':
			return esc_url_raw( (string) $value );
		case 'icon_picker':
			$value = sanitize_text_field( (string) $value );
			if ( '' === $value ) {
				return '';
			}
			// Dashicons class name (letters, digits, hyphens) or an image URL / data URI.
			return preg_match( '/^[a-zA-Z0-9\-]+$/', $value ) || weblock_cf_icon_is_image( $value ) ? $value : '';
		case 'user':
			if ( ! empty( $field['multiple'] ) ) {
				$ids = array();
				foreach ( (array) $value as $id ) {
					$id = absint( $id );
					if ( $id ) {
						$ids[] = $id;
					}
				}
				return $ids;
			}
			return absint( $value );
		case 'taxonomy_field':
			$new_term = null;
			if ( is_array( $value ) && isset( $value['__new_term'] ) ) {
				$new_term = sanitize_text_field( (string) $value['__new_term'] );
				unset( $value['__new_term'] );
			}
			$ui       = isset( $field['taxonomy_ui'] ) ? $field['taxonomy_ui'] : 'checkbox';
			$multiple = ! empty( $field['multiple'] ) || in_array( $ui, array( 'checkbox', 'multi_select' ), true );
			$ids      = array();
			foreach ( (array) $value as $id ) {
				$id = absint( $id );
				if ( $id ) {
					$ids[] = $id;
				}
			}
			if ( null !== $new_term && '' !== $new_term && ! empty( $field['add_term'] ) && ! empty( $field['taxonomy'] ) && taxonomy_exists( $field['taxonomy'] ) ) {
				$existing = get_term_by( 'name', $new_term, $field['taxonomy'] );
				if ( $existing ) {
					$ids[] = (int) $existing->term_id;
				} else {
					$created = wp_insert_term( $new_term, $field['taxonomy'] );
					if ( ! is_wp_error( $created ) && ! empty( $created['term_id'] ) ) {
						$ids[] = (int) $created['term_id'];
					}
				}
			}
			$ids = array_values( array_unique( $ids ) );
			return $multiple ? $ids : ( $ids ? $ids[0] : 0 );
		case 'page_link':
			if ( ! empty( $field['multiple'] ) ) {
				$urls = array();
				foreach ( (array) $value as $url ) {
					$url = esc_url_raw( (string) $url );
					if ( '' !== $url ) {
						$urls[] = $url;
					}
				}
				return $urls;
			}
			return esc_url_raw( (string) $value );
		case 'email':
			return sanitize_email( (string) $value );
		case 'url':
			return esc_url_raw( (string) $value );
		case 'password':
			return (string) $value;
		case 'image':
		case 'file':
			return absint( $value );
		case 'post_object':
			if ( ! empty( $field['multiple'] ) ) {
				$ids = array();
				foreach ( (array) $value as $id ) {
					$id = absint( $id );
					if ( $id ) {
						$ids[] = $id;
					}
				}
				return $ids;
			}
			return absint( $value );
		case 'gallery':
		case 'relationship':
			$ids = array();
			foreach ( (array) $value as $id ) {
				$id = absint( $id );
				if ( $id ) {
					$ids[] = $id;
				}
			}
			return $ids;
		case 'checkbox':
			$choices = weblock_cf_parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' );
			$out     = array();
			foreach ( (array) $value as $item ) {
				$item = sanitize_text_field( (string) $item );
				if ( ! $choices || isset( $choices[ $item ] ) ) {
					$out[] = $item;
				}
			}
			return $out;
		case 'select':
			$choices = weblock_cf_parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' );
			if ( ! empty( $field['multiple'] ) ) {
				$out = array();
				foreach ( (array) $value as $item ) {
					$item = sanitize_text_field( (string) $item );
					if ( ! $choices || isset( $choices[ $item ] ) ) {
						$out[] = $item;
					}
				}
				return $out;
			}
			$value = sanitize_text_field( (string) $value );
			return ( ! $choices || isset( $choices[ $value ] ) ) ? $value : '';
		case 'radio':
		case 'button_group':
			$choices = weblock_cf_parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' );
			$value   = sanitize_text_field( (string) $value );
			if ( '' === $value ) {
				return '';
			}
			if ( ! $choices || isset( $choices[ $value ] ) ) {
				return $value;
			}
			// "Other" choice (radio): free text is stored as-is.
			return ( 'radio' === $type && ! empty( $field['other_choice'] ) ) ? $value : '';
		case 'true_false':
			return ! empty( $value ) ? 1 : 0;
		case 'date_picker':
			$value = sanitize_text_field( (string) $value );
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
				return '';
			}
			$date_format = ! empty( $field['value_format'] ) ? $field['value_format'] : 'Y-m-d';
			if ( 'Y-m-d' !== $date_format ) {
				$converted = weblock_cf_normalize_datetime( $value, $date_format, true );
				return '' !== $converted ? $converted : $value;
			}
			return $value;
		case 'color_picker':
			$value = trim( (string) $value );
			if ( ! empty( $field['enable_opacity'] ) && preg_match( '/^rgba\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(0|1|0?\.\d+)\s*\)$/', $value, $m ) ) {
				if ( (int) $m[1] <= 255 && (int) $m[2] <= 255 && (int) $m[3] <= 255 ) {
					return sprintf( 'rgba(%d,%d,%d,%s)', (int) $m[1], (int) $m[2], (int) $m[3], (string) (float) $m[4] );
				}
				return '';
			}
			$color = sanitize_hex_color( $value );
			return $color ? $color : '';
		case 'link':
			$value = is_array( $value ) ? $value : array();
			return array(
				'url'    => isset( $value['url'] ) ? esc_url_raw( $value['url'] ) : '',
				'title'  => isset( $value['title'] ) ? sanitize_text_field( $value['title'] ) : '',
				'target' => isset( $value['target'] ) && '_blank' === $value['target'] ? '_blank' : '',
			);
		case 'group':
		case 'clone':
			$out = array();
			foreach ( weblock_cf_clone_sub_fields( $field ) as $sub ) {
				if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
					continue;
				}
				$sub_key     = weblock_cf_sub_name( $field, $sub );
				$raw         = is_array( $value ) && isset( $value[ $sub_key ] ) ? $value[ $sub_key ] : ( is_array( $value ) && isset( $value[ $sub['name'] ] ) ? $value[ $sub['name'] ] : null );
				$out[ $sub_key ] = weblock_cf_sanitize_value( $sub, $raw );
			}
			return $out;
		case 'repeater':
			$out = array();
			foreach ( (array) $value as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$clean_row = array();
				foreach ( (array) $field['sub_fields'] as $sub ) {
					if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
						continue;
					}
					$raw = isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : null;
					$clean_row[ $sub['name'] ] = weblock_cf_sanitize_value( $sub, $raw );
				}
				$out[] = $clean_row;
			}
			return $out;
		case 'flexible_content':
			$out     = array();
			$layouts = array();
			foreach ( (array) $field['layouts'] as $layout ) {
				$layouts[ $layout['name'] ] = $layout;
			}
			foreach ( (array) $value as $row ) {
				if ( ! is_array( $row ) || empty( $row['acf_fc_layout'] ) || ! isset( $layouts[ $row['acf_fc_layout'] ] ) ) {
					continue;
				}
				$layout    = $layouts[ $row['acf_fc_layout'] ];
				$clean_row = array( 'acf_fc_layout' => $layout['name'] );
				foreach ( (array) $layout['sub_fields'] as $sub ) {
					if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
						continue;
					}
					$raw = isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : null;
					$clean_row[ $sub['name'] ] = weblock_cf_sanitize_value( $sub, $raw );
				}
				$out[] = $clean_row;
			}
			return $out;
		case 'tab':
		case 'accordion':
			return '';
		default:
			return sanitize_text_field( (string) $value );
	}
}

/**
 * Normalise a value for conditional logic comparison.
 *
 * Returns a list of string values (multi-value fields give several).
 * true_false collapses to '1' / '' so "empty" means OFF.
 *
 * @param array $field Target field definition.
 * @param mixed $value Raw value.
 * @return array
 */
function weblock_cf_condition_values( $field, $value ) {
	if ( 'true_false' === ( isset( $field['type'] ) ? $field['type'] : '' ) ) {
		return array( ! empty( $value ) ? '1' : '' );
	}
	if ( is_array( $value ) ) {
		// Link-like values compare by URL.
		if ( isset( $value['url'] ) ) {
			return array( (string) $value['url'] );
		}
		$out = array();
		foreach ( $value as $item ) {
			if ( is_scalar( $item ) ) {
				$out[] = (string) $item;
			}
		}
		return $out;
	}
	if ( null === $value ) {
		return array( '' );
	}
	return array( (string) $value );
}

/**
 * Evaluate one conditional logic rule.
 *
 * @param array $rule Rule { field, operator, value }.
 * @param array $target_field Target field definition.
 * @param mixed $target_value Target field's current value.
 * @return bool
 */
function weblock_cf_condition_rule_matches( $rule, $target_field, $target_value ) {
	$operator = isset( $rule['operator'] ) ? $rule['operator'] : '==';
	$expected = isset( $rule['value'] ) ? (string) $rule['value'] : '';
	$values   = weblock_cf_condition_values( $target_field, $target_value );
	$is_empty = true;
	foreach ( $values as $candidate ) {
		if ( '' !== $candidate ) {
			$is_empty = false;
			break;
		}
	}
	switch ( $operator ) {
		case 'empty':
			return $is_empty;
		case 'not_empty':
			return ! $is_empty;
		case '==':
			return in_array( $expected, $values, true );
		case '!=':
			return ! in_array( $expected, $values, true );
		case '>':
		case '<':
			foreach ( $values as $candidate ) {
				if ( is_numeric( $candidate ) && is_numeric( $expected ) ) {
					return '>' === $operator ? (float) $candidate > (float) $expected : (float) $candidate < (float) $expected;
				}
			}
			return false;
	}
	return true;
}

/**
 * Whether a field is visible under its conditional logic.
 *
 * Rules reference sibling fields by name (or key). Values come from
 * $values (keyed by field name), falling back to each field's default.
 * Fields without conditional logic are always visible.
 *
 * @param array $field Field definition.
 * @param array $siblings Field definitions in the same list.
 * @param array $values Current values keyed by field name.
 * @return bool
 */
function weblock_cf_field_is_visible( $field, $siblings, $values ) {
	if ( empty( $field['conditional_logic'] ) || ! is_array( $field['conditional_logic'] ) ) {
		return true;
	}
	$by_name = array();
	$by_key  = array();
	foreach ( (array) $siblings as $sibling ) {
		if ( ! empty( $sibling['name'] ) ) {
			$by_name[ $sibling['name'] ] = $sibling;
		}
		if ( ! empty( $sibling['key'] ) ) {
			$by_key[ $sibling['key'] ] = $sibling;
		}
	}
	foreach ( $field['conditional_logic'] as $group ) {
		$all = true;
		foreach ( (array) $group as $rule ) {
			$target_ref = isset( $rule['field'] ) ? $rule['field'] : '';
			$target     = null;
			if ( isset( $by_name[ $target_ref ] ) ) {
				$target = $by_name[ $target_ref ];
			} elseif ( isset( $by_key[ $target_ref ] ) ) {
				$target = $by_key[ $target_ref ];
			}
			if ( ! $target ) {
				// Unknown target: do not hide the field.
				continue;
			}
			$target_value = array_key_exists( $target['name'], (array) $values )
				? $values[ $target['name'] ]
				: ( isset( $target['default'] ) ? $target['default'] : '' );
			if ( ! weblock_cf_condition_rule_matches( $rule, $target, $target_value ) ) {
				$all = false;
				break;
			}
		}
		if ( $all ) {
			return true;
		}
	}
	return false;
}

/**
 * Validate one attachment against a media field's constraints
 * (allowed mime types, file size in MB, image dimensions).
 * Added in 0.0.12.
 *
 * @param array $field Field definition.
 * @param int   $attachment_id Attachment ID.
 * @return string Error message, or '' when valid / not applicable.
 */
function weblock_cf_validate_attachment( $field, $attachment_id ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id ) {
		return '';
	}
	$label = ! empty( $field['label'] ) ? $field['label'] : ( isset( $field['name'] ) ? $field['name'] : '' );
	if ( ! empty( $field['mime_types'] ) ) {
		$allowed = array();
		foreach ( preg_split( '/[\s,]+/', (string) $field['mime_types'] ) as $ext ) {
			$ext = strtolower( trim( $ext, " \t\n\r\0\x0B." ) );
			if ( '' !== $ext ) {
				$allowed[] = $ext;
			}
		}
		if ( $allowed ) {
			$file = function_exists( 'get_attached_file' ) ? (string) get_attached_file( $attachment_id ) : '';
			$ext  = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, $allowed, true ) ) {
				return sprintf(
					/* translators: 1: field label, 2: allowed extensions. */
					__( '「%1$s」で使えるファイル形式は %2$s のみです。', 'weblock-custom-fields' ),
					$label,
					implode( ', ', $allowed )
				);
			}
		}
	}
	$file = function_exists( 'get_attached_file' ) ? (string) get_attached_file( $attachment_id ) : '';
	if ( '' !== $file && file_exists( $file ) ) {
		$size_mb = filesize( $file ) / 1048576;
		if ( isset( $field['min_size'] ) && '' !== $field['min_size'] && is_numeric( $field['min_size'] ) && $size_mb < (float) $field['min_size'] ) {
			return sprintf(
				/* translators: 1: field label, 2: minimum size (MB). */
				__( '「%1$s」のファイルサイズは %2$s MB 以上にしてください。', 'weblock-custom-fields' ),
				$label,
				$field['min_size']
			);
		}
		if ( isset( $field['max_size'] ) && '' !== $field['max_size'] && is_numeric( $field['max_size'] ) && $size_mb > (float) $field['max_size'] ) {
			return sprintf(
				/* translators: 1: field label, 2: maximum size (MB). */
				__( '「%1$s」のファイルサイズは %2$s MB 以下にしてください。', 'weblock-custom-fields' ),
				$label,
				$field['max_size']
			);
		}
	}
	if ( 'image' === ( isset( $field['type'] ) ? $field['type'] : '' ) || 'gallery' === ( isset( $field['type'] ) ? $field['type'] : '' ) ) {
		$meta = function_exists( 'wp_get_attachment_metadata' ) ? wp_get_attachment_metadata( $attachment_id ) : false;
		if ( is_array( $meta ) && isset( $meta['width'], $meta['height'] ) ) {
			$width  = (int) $meta['width'];
			$height = (int) $meta['height'];
			if ( ! empty( $field['min_width'] ) && $width < (int) $field['min_width'] ) {
				return sprintf( __( '「%1$s」の画像の幅は %2$d px 以上にしてください。', 'weblock-custom-fields' ), $label, (int) $field['min_width'] ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			}
			if ( ! empty( $field['max_width'] ) && $width > (int) $field['max_width'] ) {
				return sprintf( __( '「%1$s」の画像の幅は %2$d px 以下にしてください。', 'weblock-custom-fields' ), $label, (int) $field['max_width'] ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			}
			if ( ! empty( $field['min_height'] ) && $height < (int) $field['min_height'] ) {
				return sprintf( __( '「%1$s」の画像の高さは %2$d px 以上にしてください。', 'weblock-custom-fields' ), $label, (int) $field['min_height'] ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			}
			if ( ! empty( $field['max_height'] ) && $height > (int) $field['max_height'] ) {
				return sprintf( __( '「%1$s」の画像の高さは %2$d px 以下にしてください。', 'weblock-custom-fields' ), $label, (int) $field['max_height'] ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			}
		}
	}
	return '';
}

/**
 * Validate one field value against its validation settings.
 *
 * Only the settings introduced in 0.0.10 are checked here (maxlength,
 * min/max/step, pattern); empty values always pass.
 *
 * @param array $field Field definition.
 * @param mixed $value Sanitised value.
 * @return string Error message, or '' when valid.
 */
function weblock_cf_validate_value( $field, $value ) {
	$type  = isset( $field['type'] ) ? $field['type'] : 'text';
	$label = ! empty( $field['label'] ) ? $field['label'] : ( isset( $field['name'] ) ? $field['name'] : '' );

	if ( 'number' === $type || 'range' === $type ) {
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			return '';
		}
		$number = (float) $value;
		if ( isset( $field['min'] ) && '' !== $field['min'] && is_numeric( $field['min'] ) && $number < (float) $field['min'] ) {
			return sprintf(
				/* translators: 1: field label, 2: minimum value. */
				__( '「%1$s」は %2$s 以上で入力してください。', 'weblock-custom-fields' ),
				$label,
				$field['min']
			);
		}
		if ( isset( $field['max'] ) && '' !== $field['max'] && is_numeric( $field['max'] ) && $number > (float) $field['max'] ) {
			return sprintf(
				/* translators: 1: field label, 2: maximum value. */
				__( '「%1$s」は %2$s 以下で入力してください。', 'weblock-custom-fields' ),
				$label,
				$field['max']
			);
		}
		if ( isset( $field['step'] ) && '' !== $field['step'] && is_numeric( $field['step'] ) && 0.0 !== (float) $field['step'] ) {
			$base  = isset( $field['min'] ) && '' !== $field['min'] && is_numeric( $field['min'] ) ? (float) $field['min'] : 0.0;
			$steps = ( $number - $base ) / (float) $field['step'];
			if ( abs( $steps - round( $steps ) ) > 0.000001 ) {
				return sprintf(
					/* translators: 1: field label, 2: step value. */
					__( '「%1$s」は %2$s 刻みで入力してください。', 'weblock-custom-fields' ),
					$label,
					$field['step']
				);
			}
		}
		return '';
	}

	if ( in_array( $type, array( 'text', 'textarea', 'email', 'url', 'password' ), true ) ) {
		$text = is_scalar( $value ) ? (string) $value : '';
		if ( '' === $text ) {
			return '';
		}
		if ( ! empty( $field['maxlength'] ) && mb_strlen( $text ) > (int) $field['maxlength'] ) {
			return sprintf(
				/* translators: 1: field label, 2: maximum length. */
				__( '「%1$s」は %2$d 文字以内で入力してください。', 'weblock-custom-fields' ),
				$label,
				(int) $field['maxlength']
			);
		}
		if ( ! empty( $field['pattern'] ) ) {
			$regex = '/' . str_replace( '/', '\\/', $field['pattern'] ) . '/u';
			// An invalid pattern disables the check instead of erroring.
			if ( false !== @preg_match( $regex, '' ) && ! preg_match( $regex, $text ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- validity probe.
				return sprintf(
					/* translators: %s: field label. */
					__( '「%s」の形式が正しくありません。', 'weblock-custom-fields' ),
					$label
				);
			}
		}
	}

	// Media constraints (0.0.12).
	if ( 'image' === $type || 'file' === $type ) {
		return weblock_cf_validate_attachment( $field, absint( $value ) );
	}

	// Count constraints (0.0.12): gallery items, relationship /
	// post_object selections, repeater rows, flexible layouts.
	if ( in_array( $type, array( 'gallery', 'relationship', 'repeater', 'flexible_content' ), true ) || ( 'post_object' === $type && ! empty( $field['multiple'] ) ) || ( 'select' === $type && ! empty( $field['multiple'] ) ) ) {
		$count = is_array( $value ) ? count( array_filter( (array) $value ) ) : 0;
		if ( ! empty( $field['min_count'] ) && $count < (int) $field['min_count'] ) {
			return sprintf(
				/* translators: 1: field label, 2: minimum count. */
				__( '「%1$s」は %2$d 件以上選択・追加してください。', 'weblock-custom-fields' ),
				$label,
				(int) $field['min_count']
			);
		}
		if ( ! empty( $field['max_count'] ) && $count > (int) $field['max_count'] ) {
			return sprintf(
				/* translators: 1: field label, 2: maximum count. */
				__( '「%1$s」は %2$d 件以内にしてください。', 'weblock-custom-fields' ),
				$label,
				(int) $field['max_count']
			);
		}
		if ( 'gallery' === $type ) {
			foreach ( (array) $value as $attachment_id ) {
				$error = weblock_cf_validate_attachment( $field, $attachment_id );
				if ( '' !== $error ) {
					return $error;
				}
			}
		}
	}
	return '';
}

/**
 * Validate a list of fields against submitted values (recursive for
 * group / clone / repeater / flexible content).
 *
 * @param array $fields Field definitions.
 * @param array $values Sanitised values keyed by field name.
 * @return array List of error messages.
 */
function weblock_cf_validate_fields( $fields, $values ) {
	$errors = array();
	foreach ( (array) $fields as $field ) {
		if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
			continue;
		}
		$value = is_array( $values ) && array_key_exists( $field['name'], $values ) ? $values[ $field['name'] ] : null;
		$error = weblock_cf_validate_value( $field, $value );
		if ( '' !== $error ) {
			$errors[] = $error;
		}
		if ( 'group' === $field['type'] || 'clone' === $field['type'] ) {
			$errors = array_merge( $errors, weblock_cf_validate_fields( weblock_cf_clone_sub_fields( $field ), is_array( $value ) ? $value : array() ) );
		} elseif ( 'repeater' === $field['type'] ) {
			foreach ( (array) $value as $row ) {
				if ( is_array( $row ) ) {
					$errors = array_merge( $errors, weblock_cf_validate_fields( (array) $field['sub_fields'], $row ) );
				}
			}
		} elseif ( 'flexible_content' === $field['type'] ) {
			$layouts = array();
			foreach ( (array) $field['layouts'] as $layout ) {
				$layouts[ $layout['name'] ] = $layout;
			}
			foreach ( (array) $value as $row ) {
				if ( is_array( $row ) && ! empty( $row['acf_fc_layout'] ) && isset( $layouts[ $row['acf_fc_layout'] ] ) ) {
					$errors = array_merge( $errors, weblock_cf_validate_fields( (array) $layouts[ $row['acf_fc_layout'] ]['sub_fields'], $row ) );
				}
			}
		}
	}
	return $errors;
}

/**
 * Raw stored value.
 *
 * Reads the CF-native single row first. For composite fields
 * (group / clone / repeater / flexible content) whose single row is
 * not a usable CF-shaped value, the value is rebuilt from the ACF
 * flat storage format ("{name}_{sub}", "{name}_{i}_{sub}", repeater
 * row counts, flexible layout-name lists) so sites migrated from
 * ACF keep working without a data conversion pass. Every read path
 * (get_field(), the editor metaboxes, term / user / comment editors
 * and options pages) goes through this function, so the rebuild
 * applies to all of them.
 *
 * @param string     $name Field name.
 * @param int|string $post_id Post ID or 'option'.
 * @return mixed
 */
function weblock_cf_raw_value( $name, $post_id ) {
	$value = weblock_cf_raw_single( $name, $post_id );
	if ( ! is_string( $name ) || '' === $name ) {
		return $value;
	}
	$field = weblock_cf_value_field( $name );
	if ( ! $field || weblock_cf_composite_is_native( $field, $value ) ) {
		return $value;
	}
	$ops = weblock_cf_target_ops( $post_id );
	if ( ! $ops ) {
		return $value;
	}
	$rebuilt = weblock_cf_rebuild_flat_value( $field, $name, $ops['get'] );
	return null !== $rebuilt ? $rebuilt : $value;
}

/**
 * Raw single-row stored value (CF-native storage only).
 *
 * @param string     $name Field name.
 * @param int|string $post_id Post ID or 'option'.
 * @return mixed
 */
function weblock_cf_raw_single( $name, $post_id ) {
	if ( 'option' === $post_id || 'options' === $post_id ) {
		return get_option( 'wbcf_option_' . $name, null );
	}
	// Extended targets (0.0.12): 'term_{id}', 'user_{id}', 'comment_{id}'.
	if ( is_string( $post_id ) && preg_match( '/^(term|user|comment)_(\d+)$/', $post_id, $target_match ) ) {
		$target_id = (int) $target_match[2];
		if ( 'term' === $target_match[1] ) {
			$value = get_term_meta( $target_id, $name, true );
		} elseif ( 'user' === $target_match[1] ) {
			$value = get_user_meta( $target_id, $name, true );
		} else {
			$value = get_comment_meta( $target_id, $name, true );
		}
		return '' === $value ? null : $value;
	}
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	if ( ! $post_id ) {
		return null;
	}
	$value = get_post_meta( $post_id, $name, true );
	return '' === $value ? null : $value;
}

/**
 * Store a value (+ ACF-style reference meta).
 *
 * @param array      $field Field definition.
 * @param mixed      $value Sanitised value.
 * @param int|string $post_id Post ID or 'option'.
 */
function weblock_cf_store_value( $field, $value, $post_id ) {
	if ( 'option' === $post_id || 'options' === $post_id ) {
		update_option( 'wbcf_option_' . $field['name'], $value );
		update_option( '_wbcf_option_' . $field['name'], $field['key'] );
		weblock_cf_store_flat_value( $field, $value, $post_id );
		return;
	}
	// Extended targets (0.0.12): 'term_{id}', 'user_{id}', 'comment_{id}'.
	if ( is_string( $post_id ) && preg_match( '/^(term|user|comment)_(\d+)$/', $post_id, $target_match ) ) {
		$target_id = (int) $target_match[2];
		if ( 'term' === $target_match[1] ) {
			update_term_meta( $target_id, $field['name'], $value );
			update_term_meta( $target_id, '_' . $field['name'], $field['key'] );
		} elseif ( 'user' === $target_match[1] ) {
			update_user_meta( $target_id, $field['name'], $value );
			update_user_meta( $target_id, '_' . $field['name'], $field['key'] );
		} else {
			update_comment_meta( $target_id, $field['name'], $value );
			update_comment_meta( $target_id, '_' . $field['name'], $field['key'] );
		}
		weblock_cf_store_flat_value( $field, $value, $post_id );
		return;
	}
	$post_id = (int) $post_id;
	update_post_meta( $post_id, $field['name'], $value );
	update_post_meta( $post_id, '_' . $field['name'], $field['key'] );
	weblock_cf_store_flat_value( $field, $value, $post_id );
}

/* -------------------------------------------------------------------------
 * ACF flat storage compatibility.
 *
 * ACF stores composite field values spread over many meta rows:
 *   group / clone : "{name}_{sub name}" per sub field (no parent row)
 *   repeater      : "{name}" = row count, "{name}_{i}_{sub name}"
 *   flexible      : "{name}" = list of layout names,
 *                   "{name}_{i}_{sub name}", each row also carrying
 *                   its layout in "acf_fc_layout"
 * plus a "_{flat key}" reference row holding the sub field's key for
 * every node. CF natively stores one (array) row per field instead.
 * The helpers below rebuild CF-shaped values from the flat rows on
 * read, and mirror writes into the flat rows, so a site migrated
 * from ACF (where only the flat rows exist) works as-is, and a site
 * saved by CF stays readable by ACF-shaped consumers.
 * ---------------------------------------------------------------------- */

/**
 * Composite field definition for a top-level field name, memoised
 * per request (weblock_cf_find_field() scans every group).
 *
 * @param string $name Field name.
 * @return array|null Field definition, or null when the field is
 *                    unknown or not composite.
 */
function weblock_cf_value_field( $name ) {
	static $cache = array();
	if ( ! array_key_exists( $name, $cache ) ) {
		$field         = weblock_cf_find_field( $name );
		$cache[ $name ] = ( $field && isset( $field['type'] ) && in_array( $field['type'], array( 'group', 'clone', 'repeater', 'flexible_content' ), true ) ) ? $field : null;
	}
	return $cache[ $name ];
}

/**
 * Whether a stored single-row value already has the CF-native shape
 * for a composite field (and must be used as-is).
 *
 * CF native: group / clone = associative array, repeater / flexible
 * = list of row arrays. ACF flat storage never looks like that in
 * the parent row: a group has no parent row at all, a repeater
 * parent row is the integer row count, and a flexible parent row is
 * a list of layout-name strings.
 *
 * @param array $field Field definition.
 * @param mixed $value Single-row value.
 * @return bool
 */
function weblock_cf_composite_is_native( $field, $value ) {
	if ( ! is_array( $value ) ) {
		return false;
	}
	if ( 'group' === $field['type'] || 'clone' === $field['type'] ) {
		return true;
	}
	if ( array() === $value ) {
		return true;
	}
	$first = reset( $value );
	return is_array( $first );
}

/**
 * Storage operations (get / set / del / keys) for a value target,
 * mirroring the target branches of weblock_cf_raw_single() and
 * weblock_cf_store_value(). "get" normalises missing / empty values
 * to null. "keys" lists every meta key stored for the target and is
 * null where keys cannot be enumerated (options).
 *
 * @param int|string $post_id Post ID, 'option', or an extended
 *                            'term_{id}' / 'user_{id}' / 'comment_{id}'
 *                            target.
 * @return array|null Operations, or null when the target is invalid.
 */
function weblock_cf_target_ops( $post_id ) {
	if ( 'option' === $post_id || 'options' === $post_id ) {
		return array(
			'get'  => function ( $key ) {
				$value = get_option( $key, null );
				if ( null === $value ) {
					// ACF stores options-page values under an
					// "options_" prefixed name as well.
					$value = get_option( 'options_' . $key, null );
				}
				return ( null === $value || false === $value || '' === $value ) ? null : $value;
			},
			'set'  => function ( $key, $value ) {
				update_option( $key, $value );
			},
			'del'  => function ( $key ) {
				delete_option( $key );
			},
			'keys' => null,
		);
	}
	// Extended targets (0.0.12): 'term_{id}', 'user_{id}', 'comment_{id}'.
	if ( is_string( $post_id ) && preg_match( '/^(term|user|comment)_(\d+)$/', $post_id, $target_match ) ) {
		$kind = $target_match[1];
		$id   = (int) $target_match[2];
		return array(
			'get'  => function ( $key ) use ( $kind, $id ) {
				$value = call_user_func( 'get_' . $kind . '_meta', $id, $key, true );
				return ( '' === $value || false === $value ) ? null : $value;
			},
			'set'  => function ( $key, $value ) use ( $kind, $id ) {
				call_user_func( 'update_' . $kind . '_meta', $id, $key, $value );
			},
			'del'  => function ( $key ) use ( $kind, $id ) {
				call_user_func( 'delete_' . $kind . '_meta', $id, $key );
			},
			'keys' => function () use ( $kind, $id ) {
				$all = call_user_func( 'get_' . $kind . '_meta', $id );
				return is_array( $all ) ? array_keys( $all ) : array();
			},
		);
	}
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( ! $post_id ) {
		return null;
	}
	return array(
		'get'  => function ( $key ) use ( $post_id ) {
			$value = get_post_meta( $post_id, $key, true );
			return ( '' === $value || false === $value ) ? null : $value;
		},
		'set'  => function ( $key, $value ) use ( $post_id ) {
			update_post_meta( $post_id, $key, $value );
		},
		'del'  => function ( $key ) use ( $post_id ) {
			delete_post_meta( $post_id, $key );
		},
		'keys' => function () use ( $post_id ) {
			$all = get_post_meta( $post_id );
			return is_array( $all ) ? array_keys( $all ) : array();
		},
	);
}

/**
 * Rebuild a CF-shaped value for a field from ACF flat rows.
 *
 * @param array    $field Field definition.
 * @param string   $prefix Flat key prefix for this field (its own
 *                         flat key, e.g. "job_address" or
 *                         "items_0_job_address" when nested).
 * @param callable $get Single-row reader (null when missing).
 * @return mixed Rebuilt value, or null when no flat data exists.
 */
function weblock_cf_rebuild_flat_value( $field, $prefix, $get ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	if ( 'group' === $type || 'clone' === $type ) {
		$out   = array();
		$found = false;
		foreach ( weblock_cf_clone_sub_fields( $field ) as $sub ) {
			if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			$sub_value = weblock_cf_rebuild_flat_value( $sub, $prefix . '_' . $sub['name'], $get );
			if ( null !== $sub_value ) {
				$found = true;
			}
			$out[ weblock_cf_sub_name( $field, $sub ) ] = $sub_value;
		}
		return $found ? $out : null;
	}
	if ( 'repeater' === $type ) {
		$count = call_user_func( $get, $prefix );
		if ( ! is_numeric( $count ) ) {
			// No ACF row count row: probe row indexes while any sub
			// field (value row or reference row) exists for the row.
			$count = weblock_cf_probe_flat_rows( $field, $prefix, $get );
			if ( 0 === $count ) {
				return null;
			}
		}
		$rows = array();
		for ( $i = 0; $i < (int) $count; $i++ ) {
			$rows[] = weblock_cf_rebuild_flat_row( (array) $field['sub_fields'], $prefix . '_' . $i, $get );
		}
		return $rows;
	}
	if ( 'flexible_content' === $type ) {
		$stored = call_user_func( $get, $prefix );
		if ( ! is_array( $stored ) ) {
			return null;
		}
		$layouts = array();
		foreach ( (array) $field['layouts'] as $layout ) {
			$layouts[ $layout['name'] ] = $layout;
		}
		$rows = array();
		foreach ( array_values( $stored ) as $i => $layout_name ) {
			if ( ! is_string( $layout_name ) && ! is_numeric( $layout_name ) ) {
				// Not an ACF layout-name list after all.
				return null;
			}
			$layout_name = (string) $layout_name;
			$row         = array( 'acf_fc_layout' => $layout_name );
			if ( isset( $layouts[ $layout_name ] ) ) {
				$row = array_merge( $row, weblock_cf_rebuild_flat_row( (array) $layouts[ $layout_name ]['sub_fields'], $prefix . '_' . $i, $get ) );
			}
			$rows[] = $row;
		}
		return $rows;
	}
	return call_user_func( $get, $prefix );
}

/**
 * Rebuild one repeater / flexible row from ACF flat rows.
 *
 * @param array    $sub_fields Sub field definitions.
 * @param string   $row_prefix Flat key prefix of the row
 *                             ("{field}_{i}").
 * @param callable $get Single-row reader (null when missing).
 * @return array Row keyed by sub field name.
 */
function weblock_cf_rebuild_flat_row( $sub_fields, $row_prefix, $get ) {
	$row = array();
	foreach ( $sub_fields as $sub ) {
		if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
			continue;
		}
		$row[ $sub['name'] ] = weblock_cf_rebuild_flat_value( $sub, $row_prefix . '_' . $sub['name'], $get );
	}
	return $row;
}

/**
 * Count ACF flat rows of a repeater whose parent row is not a
 * numeric count, by probing successive row indexes.
 *
 * @param array    $field Repeater field definition.
 * @param string   $prefix Flat key prefix of the field.
 * @param callable $get Single-row reader (null when missing).
 * @return int Number of consecutive rows found, starting at 0.
 */
function weblock_cf_probe_flat_rows( $field, $prefix, $get ) {
	$count = 0;
	for ( $i = 0; $i < 10000; $i++ ) {
		$exists = false;
		foreach ( (array) $field['sub_fields'] as $sub ) {
			$key = $prefix . '_' . $i . '_' . $sub['name'];
			if ( null !== call_user_func( $get, $key ) || null !== call_user_func( $get, '_' . $key ) ) {
				$exists = true;
				break;
			}
		}
		if ( ! $exists ) {
			break;
		}
		$count = $i + 1;
	}
	return $count;
}

/**
 * Mirror a composite field's value into ACF flat rows.
 *
 * Called from weblock_cf_store_value() after the CF-native single
 * row has been written; simple fields are a no-op.
 *
 * @param array      $field Field definition.
 * @param mixed      $value Sanitised value.
 * @param int|string $post_id Value target.
 */
function weblock_cf_store_flat_value( $field, $value, $post_id ) {
	if ( ! isset( $field['type'] ) || ! in_array( $field['type'], array( 'group', 'clone', 'repeater', 'flexible_content' ), true ) ) {
		return;
	}
	$ops = weblock_cf_target_ops( $post_id );
	if ( ! $ops ) {
		return;
	}
	weblock_cf_write_flat_value( $field, $value, $field['name'], $ops );
}

/**
 * Write one composite field's payload into ACF flat rows: sub field
 * rows for group / clone, the row count (repeater) or layout-name
 * list (flexible) plus per-row sub field rows. The node's own
 * reference row is the caller's responsibility (weblock_cf_store_value()
 * for the top-level field, weblock_cf_write_flat_node() for sub fields).
 *
 * @param array  $field Field definition (composite).
 * @param mixed  $value Sanitised value.
 * @param string $prefix Flat key prefix of the field.
 * @param array  $ops Storage operations from weblock_cf_target_ops().
 */
function weblock_cf_write_flat_value( $field, $value, $prefix, $ops ) {
	$type = $field['type'];
	if ( 'group' === $type || 'clone' === $type ) {
		foreach ( weblock_cf_clone_sub_fields( $field ) as $sub ) {
			if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			$sub_key   = weblock_cf_sub_name( $field, $sub );
			$sub_value = null;
			if ( is_array( $value ) && array_key_exists( $sub_key, $value ) ) {
				$sub_value = $value[ $sub_key ];
			} elseif ( is_array( $value ) && array_key_exists( $sub['name'], $value ) ) {
				$sub_value = $value[ $sub['name'] ];
			}
			weblock_cf_write_flat_node( $sub, $sub_value, $prefix . '_' . $sub['name'], $ops );
		}
		return;
	}
	if ( 'repeater' === $type || 'flexible_content' === $type ) {
		$rows = is_array( $value ) ? array_values( $value ) : array();
		// Previous row count, captured before the parent row is
		// overwritten; used by the key-scan-less cleanup fallback.
		$old_count = 0;
		$old_flat  = call_user_func( $ops['get'], $prefix );
		if ( is_numeric( $old_flat ) ) {
			$old_count = (int) $old_flat;
		} elseif ( is_array( $old_flat ) ) {
			$old_count = count( $old_flat );
		}
		if ( 'repeater' === $type ) {
			call_user_func( $ops['set'], $prefix, count( $rows ) );
			foreach ( $rows as $i => $row ) {
				foreach ( (array) $field['sub_fields'] as $sub ) {
					if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
						continue;
					}
					$sub_value = ( is_array( $row ) && array_key_exists( $sub['name'], $row ) ) ? $row[ $sub['name'] ] : null;
					weblock_cf_write_flat_node( $sub, $sub_value, $prefix . '_' . $i . '_' . $sub['name'], $ops );
				}
			}
		} else {
			$layouts = array();
			foreach ( (array) $field['layouts'] as $layout ) {
				$layouts[ $layout['name'] ] = $layout;
			}
			$layout_names = array();
			foreach ( $rows as $row ) {
				$layout_names[] = ( is_array( $row ) && ! empty( $row['acf_fc_layout'] ) ) ? (string) $row['acf_fc_layout'] : '';
			}
			call_user_func( $ops['set'], $prefix, $layout_names );
			foreach ( $rows as $i => $row ) {
				$layout_name = $layout_names[ $i ];
				if ( ! isset( $layouts[ $layout_name ] ) ) {
					continue;
				}
				foreach ( (array) $layouts[ $layout_name ]['sub_fields'] as $sub ) {
					if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
						continue;
					}
					$sub_value = ( is_array( $row ) && array_key_exists( $sub['name'], $row ) ) ? $row[ $sub['name'] ] : null;
					weblock_cf_write_flat_node( $sub, $sub_value, $prefix . '_' . $i . '_' . $sub['name'], $ops );
				}
			}
		}
		weblock_cf_delete_stale_flat_rows( $field, $prefix, count( $rows ), $old_count, $ops );
	}
}

/**
 * Write one sub field node (reference row + value) into ACF flat
 * storage, recursing into composite sub fields.
 *
 * @param array  $field Sub field definition.
 * @param mixed  $value Sanitised sub value.
 * @param string $prefix Flat key of this node.
 * @param array  $ops Storage operations from weblock_cf_target_ops().
 */
function weblock_cf_write_flat_node( $field, $value, $prefix, $ops ) {
	call_user_func( $ops['set'], '_' . $prefix, $field['key'] );
	if ( isset( $field['type'] ) && in_array( $field['type'], array( 'group', 'clone', 'repeater', 'flexible_content' ), true ) ) {
		weblock_cf_write_flat_value( $field, $value, $prefix, $ops );
		return;
	}
	call_user_func( $ops['set'], $prefix, null === $value ? '' : $value );
}

/**
 * Delete ACF flat rows of a repeater / flexible field whose row
 * index is at or beyond the new row count.
 *
 * Where every stored key can be listed (post / term / user /
 * comment meta), keys are matched against this node's prefix.
 * Otherwise (options) the known sub field keys of the removed rows
 * are deleted one by one.
 *
 * @param array  $field Field definition (repeater / flexible).
 * @param string $prefix Flat key prefix of the field.
 * @param int    $new_count New row count.
 * @param int    $old_count Previous row count.
 * @param array  $ops Storage operations from weblock_cf_target_ops().
 */
function weblock_cf_delete_stale_flat_rows( $field, $prefix, $new_count, $old_count, $ops ) {
	if ( null !== $ops['keys'] ) {
		$pattern = '/^_?' . preg_quote( $prefix, '/' ) . '_(\d+)(?:_|$)/';
		foreach ( (array) call_user_func( $ops['keys'] ) as $key ) {
			if ( preg_match( $pattern, (string) $key, $matches ) && (int) $matches[1] >= $new_count ) {
				call_user_func( $ops['del'], $key );
			}
		}
		return;
	}
	for ( $i = $new_count; $i < $old_count; $i++ ) {
		foreach ( weblock_cf_flat_row_sub_fields( $field ) as $sub ) {
			weblock_cf_delete_flat_node( $sub, $prefix . '_' . $i . '_' . $sub['name'], $ops );
		}
	}
}

/**
 * Sub field definitions that can appear in a repeater / flexible
 * row (for flexible content, the union of all layouts' sub fields).
 *
 * @param array $field Field definition (repeater / flexible).
 * @return array Sub field definitions keyed by name.
 */
function weblock_cf_flat_row_sub_fields( $field ) {
	if ( 'flexible_content' !== $field['type'] ) {
		return (array) $field['sub_fields'];
	}
	$subs = array();
	foreach ( (array) $field['layouts'] as $layout ) {
		foreach ( (array) $layout['sub_fields'] as $sub ) {
			$subs[ $sub['name'] ] = $sub;
		}
	}
	return array_values( $subs );
}

/**
 * Delete one sub field node's flat rows (value + reference),
 * recursing into composite sub fields. Used by the key-scan-less
 * cleanup fallback; nested repeater / flexible row counts are read
 * back from their flat parent rows.
 *
 * @param array  $field Sub field definition.
 * @param string $prefix Flat key of this node.
 * @param array  $ops Storage operations from weblock_cf_target_ops().
 */
function weblock_cf_delete_flat_node( $field, $prefix, $ops ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	if ( 'group' === $type || 'clone' === $type ) {
		foreach ( weblock_cf_clone_sub_fields( $field ) as $sub ) {
			if ( in_array( $sub['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			weblock_cf_delete_flat_node( $sub, $prefix . '_' . $sub['name'], $ops );
		}
	} elseif ( 'repeater' === $type || 'flexible_content' === $type ) {
		$old       = call_user_func( $ops['get'], $prefix );
		$old_count = is_numeric( $old ) ? (int) $old : ( is_array( $old ) ? count( $old ) : 0 );
		for ( $i = 0; $i < $old_count; $i++ ) {
			foreach ( weblock_cf_flat_row_sub_fields( $field ) as $sub ) {
				weblock_cf_delete_flat_node( $sub, $prefix . '_' . $i . '_' . $sub['name'], $ops );
			}
		}
	}
	call_user_func( $ops['del'], $prefix );
	call_user_func( $ops['del'], '_' . $prefix );
}
