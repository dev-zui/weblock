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
		'layout'       => isset( $field['layout'] ) && in_array( $field['layout'], array( 'horizontal', 'vertical' ), true ) ? $field['layout'] : '',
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
function weblock_cf_sanitize_location( $location ) {
	$out    = array();
	$params = array( 'post_type', 'page', 'page_template', 'user_role', 'options_page' );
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
 * Get one field group as an array.
 *
 * @param int $group_id Group post ID.
 * @return array|null
 */
function weblock_cf_get_group( $group_id ) {
	$post = get_post( $group_id );
	if ( ! $post || 'wb_field_group' !== $post->post_type ) {
		return null;
	}
	$fields   = get_post_meta( $group_id, '_wbcf_fields', true );
	$location = get_post_meta( $group_id, '_wbcf_location', true );
	return array(
		'ID'       => (int) $group_id,
		'title'    => $post->post_title,
		'key'      => get_post_meta( $group_id, '_wbcf_key', true ),
		'fields'   => is_array( $fields ) ? $fields : array(),
		'location' => is_array( $location ) ? $location : array(),
		'active'   => 'publish' === $post->post_status,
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
	return $groups;
}

/**
 * Save a field group.
 *
 * @param array $data title, fields, location, active, key.
 * @param int   $group_id Existing group ID (0 = new).
 * @return int Group ID.
 */
function weblock_cf_save_group( $data, $group_id = 0 ) {
	$postarr = array(
		'post_type'   => 'wb_field_group',
		'post_title'  => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : __( '無題のグループ', 'weblock-custom-fields' ),
		'post_status' => ! empty( $data['active'] ) ? 'publish' : 'draft',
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
	$key = isset( $data['key'] ) && '' !== $data['key'] ? sanitize_key( $data['key'] ) : get_post_meta( $group_id, '_wbcf_key', true );
	if ( ! $key ) {
		$key = 'group_' . substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 13 );
	}
	update_post_meta( $group_id, '_wbcf_key', $key );
	return (int) $group_id;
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
			$actual = $post ? (string) get_page_template_slug( $post ) : null;
			if ( '' === $actual ) {
				$actual = 'default';
			}
			break;
		case 'user_role':
			$user = wp_get_current_user();
			if ( $user && $user->ID ) {
				$match = in_array( $value, (array) $user->roles, true );
				return '!=' === $operator ? ! $match : $match;
			}
			return false;
		case 'options_page':
			$actual = isset( $context['options_page'] ) ? (string) $context['options_page'] : null;
			break;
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
		case 'post_object':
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
		case 'radio':
		case 'button_group':
			$choices = weblock_cf_parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' );
			$value   = sanitize_text_field( (string) $value );
			return ( ! $choices || isset( $choices[ $value ] ) ) ? $value : '';
		case 'true_false':
			return ! empty( $value ) ? 1 : 0;
		case 'date_picker':
			$value = sanitize_text_field( (string) $value );
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
		case 'color_picker':
			$color = sanitize_hex_color( (string) $value );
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
				$raw = is_array( $value ) && isset( $value[ $sub['name'] ] ) ? $value[ $sub['name'] ] : null;
				$out[ $sub['name'] ] = weblock_cf_sanitize_value( $sub, $raw );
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
 * @param string     $name Field name.
 * @param int|string $post_id Post ID or 'option'.
 * @return mixed
 */
function weblock_cf_raw_value( $name, $post_id ) {
	if ( 'option' === $post_id || 'options' === $post_id ) {
		return get_option( 'wbcf_option_' . $name, null );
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
		return;
	}
	$post_id = (int) $post_id;
	update_post_meta( $post_id, $field['name'], $value );
	update_post_meta( $post_id, '_' . $field['name'], $field['key'] );
}
