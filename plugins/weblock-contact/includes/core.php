<?php
/**
* Core: post types, settings, field definitions, helpers.
*/

if (! defined( 'ABSPATH')) {
exit;
}

function weblock_contact_register_types() {
register_post_type(
'wbc_form',
array(
'labels' => array(
'name' => __( 'コンタクト', 'weblock-contact'),
'singular_name' => __( 'フォーム', 'weblock-contact'),
'add_new_item' => __( 'フォームを追加', 'weblock-contact'),
'edit_item' => __( 'フォームを編集', 'weblock-contact'),
),
'public' => false,
'show_ui' => true,
'show_in_menu' => true,
'menu_icon' => 'dashicons-email-alt',
'menu_position' => 26,
'supports' => array( 'title'),
'capability_type' => 'post',
'map_meta_cap' => true,
)
);
register_post_type(
'wbc_entry',
array(
'labels' => array(
'name' => __( '送信履歴', 'weblock-contact'),
'singular_name' => __( '送信履歴', 'weblock-contact'),
),
'public' => false,
'show_ui' => false,
'supports' => array( 'title'),
'capabilities' => array(
'create_posts' => 'do_not_allow',
),
'map_meta_cap' => true,
)
);
}
add_action( 'init', 'weblock_contact_register_types');

function weblock_contact_field_types() {
return array(
'text' => __( 'テキスト', 'weblock-contact'),
'email' => __( 'メールアドレス', 'weblock-contact'),
'tel' => __( '電話番号', 'weblock-contact'),
'textarea' => __( 'テキストエリア', 'weblock-contact'),
'select' => __( '選択（プルダウン）', 'weblock-contact'),
'checkbox' => __( 'チェックボックス（複数選択）', 'weblock-contact'),
'radio' => __( 'ラジオボタン', 'weblock-contact'),
'date' => __( '日付', 'weblock-contact'),
'file' => __( 'ファイル添付', 'weblock-contact'),
'consent' => __( '同意チェック', 'weblock-contact'),
);
}

function weblock_contact_default_settings() {
return array(
'from_name' => '',
'from_email' => '',
'accent' => '#c80100',
'turnstile_site_key' => '',
'turnstile_secret' => '',
'recaptcha_site_key' => '',
'recaptcha_secret' => '',
'rate_limit_seconds' => 30,
'max_file_mb' => 5,
);
}

function weblock_contact_settings() {
$saved = get_option( 'weblock_contact_settings', array());
return wp_parse_args( is_array( $saved)? $saved: array(), weblock_contact_default_settings());
}

function weblock_contact_default_fields() {
return array(
array( 'name' => 'your_name', 'label' => __( 'お名前', 'weblock-contact'), 'type' => 'text', 'required' => 1, 'placeholder' => __( '例：山田 太郎', 'weblock-contact'), 'options' => ''),
array( 'name' => 'your_email', 'label' => __( 'メールアドレス', 'weblock-contact'), 'type' => 'email', 'required' => 1, 'placeholder' => 'example@example.com', 'options' => ''),
array( 'name' => 'subject', 'label' => __( '件名', 'weblock-contact'), 'type' => 'text', 'required' => 0, 'placeholder' => '', 'options' => ''),
array( 'name' => 'message', 'label' => __( 'お問い合わせ内容', 'weblock-contact'), 'type' => 'textarea', 'required' => 1, 'placeholder' => __( 'お問い合わせ内容をご入力ください', 'weblock-contact'), 'options' => ''),
);
}

function weblock_contact_default_form_settings() {
return array(
'confirm' => 1,
'captcha' => 'none', // none | turnstile | recaptcha_v2 | recaptcha_v3
'mail_to' => get_option( 'admin_email'),
'mail_subject' => __( 'お問い合わせがありました', 'weblock-contact'),
'mail_body' => "{all_fields}\n\n--\n{site_name}\n{date}",
'autoreply' => 1,
'autoreply_subject' => __( 'お問い合わせを受け付けました', 'weblock-contact'),
'autoreply_body' => __( "お問い合わせありがとうございます。以下の内容で受け付けました。\n\n{all_fields}\n\n内容を確認のうえ、担当者よりご連絡いたします。\n\n--\n{site_name}", 'weblock-contact'),
'complete_message' => __( 'お問い合わせありがとうございました。内容を確認のうえ、ご連絡いたします。', 'weblock-contact'),
'submit_label' => __( '送信する', 'weblock-contact'),
);
}

function weblock_contact_form_fields( $form_id) {
$fields = get_post_meta( $form_id, '_wbc_fields', true);
$fields = is_array( $fields) && $fields? $fields: weblock_contact_default_fields();
return weblock_contact_normalize_fields( $fields);
}

function weblock_contact_form_settings( $form_id) {
$saved = get_post_meta( $form_id, '_wbc_form_settings', true);
return wp_parse_args( is_array( $saved)? $saved: array(), weblock_contact_default_form_settings());
}

function weblock_contact_field_options( $field) {
$values = array();
foreach ( weblock_contact_field_option_items( $field) as $item) {
$values[] = $item['value'];
}
return $values;
}

function weblock_contact_allowed_extensions() {
return array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'zip', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx');
}

function weblock_contact_client_ip() {
$ip = isset( $_SERVER['REMOTE_ADDR'])? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'])): '';
return $ip;
}

/**
* Replace {field_name}, {all_fields}, {form_title}, {site_name}, {date}.
*/
function weblock_contact_replace_tags( $template, $form, $fields, $values) {
$all = array();
$visible = weblock_contact_visibility( $fields, $values);
foreach ( $fields as $field) {
$name = $field['name'];
$value = isset( $values[ $name])? $values[ $name]: '';
if ( is_array( $value)) {
$value = implode( '、', $value);
}
if ( ! empty( $visible[ $name])) {
$all[] = $field['label']. '：'. $value;
}
$template = str_replace( '{'. $name. '}', (string) $value, $template);
}
$template = str_replace( '{all_fields}', implode( "\n", $all), $template);
$template = str_replace( '{form_title}', $form->post_title, $template);
$template = str_replace( '{site_name}', get_bloginfo( 'name'), $template);
$template = str_replace( '{date}', date_i18n( 'Y年n月j日 H:i'), $template);
return $template;
}


function weblock_contact_from_configured() {
	$s = weblock_contact_settings();
	return '' !== trim( (string) $s['from_name'] ) && is_email( $s['from_email'] );
}

/* -------------------------------------------------------------------------
 * URL parameter initial values + conditional display
 * ---------------------------------------------------------------------- */

/**
 * Initial values from URL parameters: ?wbc_{field_name}={value}
 * select/radio/checkbox only accept values that exist in the options.
 * checkbox accepts an array (?wbc_x[]=a&wbc_x[]=b) or comma-separated.
 */
function weblock_contact_initial_values( $fields ) {
	$values = array();
	foreach ( $fields as $field ) {
		$name = $field['name'];
		$key  = 'wbc_' . $name;
		if ( ! isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			continue;
		}
		$raw  = wp_unslash( $_GET[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
		$type = $field['type'];
		if ( 'file' === $type ) {
			continue;
		}
		if ( 'checkbox' === $type ) {
			$items = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
			$items = array_map( 'sanitize_text_field', $items );
			$items = array_values( array_intersect( $items, weblock_contact_field_options( $field ) ) );
			if ( $items ) {
				$values[ $name ] = $items;
			}
			continue;
		}
		if ( is_array( $raw ) ) {
			continue;
		}
		if ( 'consent' === $type ) {
			if ( '1' === (string) $raw ) {
				$values[ $name ] = '同意する';
			}
			continue;
		}
		$value = 'textarea' === $type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		if ( in_array( $type, array( 'select', 'radio' ), true ) ) {
			if ( ! in_array( $value, weblock_contact_field_options( $field ), true ) ) {
				continue;
			}
		} elseif ( 'date' === $type && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			continue;
		}
		$values[ $name ] = mb_substr( $value, 0, 2000 );
	}
	// Linked options: keep a pre-selected value only when it belongs to
	// the group for the current source value and the field is visible.
	// Repeat so chained links (type -> category -> plan) settle.
	for ( $i = 0; $i <= count( $fields ); $i++ ) {
		$visible = weblock_contact_visibility( $fields, $values );
		$changed = false;
		foreach ( $fields as $field ) {
			$name = $field['name'];
			if ( '' === weblock_contact_link_field_name( $field ) || ! isset( $values[ $name ] ) ) {
				continue;
			}
			if ( empty( $visible[ $name ] ) ) {
				unset( $values[ $name ] );
				$changed = true;
				continue;
			}
			$allowed = weblock_contact_linked_options( $field, $values );
			if ( is_array( $values[ $name ] ) ) {
				$kept = array_values( array_intersect( $values[ $name ], $allowed ) );
				if ( $kept !== $values[ $name ] ) {
					if ( $kept ) {
						$values[ $name ] = $kept;
					} else {
						unset( $values[ $name ] );
					}
					$changed = true;
				}
			} elseif ( ! in_array( $values[ $name ], $allowed, true ) ) {
				unset( $values[ $name ] );
				$changed = true;
			}
		}
		if ( ! $changed ) {
			break;
		}
	}
	return $values;
}

/**
 * Whether a field's display condition is met by the given values.
 * Fields without a condition are always visible.
 */
function weblock_contact_condition_met( $field, $values ) {
	$cond_field = isset( $field['cond_field'] ) ? (string) $field['cond_field'] : '';
	$cond_value = isset( $field['cond_value'] ) ? (string) $field['cond_value'] : '';
	if ( '' === $cond_field || '' === $cond_value ) {
		return true;
	}
	$source = isset( $values[ $cond_field ] ) ? $values[ $cond_field ] : '';
	if ( is_array( $source ) ) {
		return in_array( $cond_value, $source, true );
	}
	return (string) $source === $cond_value;
}

/**
 * Values with hidden fields emptied, for evaluating conditions/links
 * and for server-side validation of linked options.
 */
function weblock_contact_effective_values( $fields, $values, $visible ) {
	$effective = $values;
	foreach ( $fields as $field ) {
		if ( empty( $visible[ $field['name'] ] ) ) {
			$effective[ $field['name'] ] = 'checkbox' === $field['type'] ? array() : '';
		}
	}
	return $effective;
}

/**
 * Visibility map (field name => bool) for the given values.
 * Hidden fields count as empty when evaluating other fields' conditions,
 * so chained conditions collapse together. Iterates until stable.
 *
 * A field with linked options is also hidden when its link source is
 * hidden, or when no option is available for the current source value
 * (e.g. the source is unselected, or a value with no option group).
 */
function weblock_contact_visibility( $fields, $values ) {
	$visible = array();
	foreach ( $fields as $field ) {
		$visible[ $field['name'] ] = true;
	}
	for ( $i = 0; $i <= count( $fields ); $i++ ) {
		$effective = weblock_contact_effective_values( $fields, $values, $visible );
		$changed = false;
		foreach ( $fields as $field ) {
			$met = weblock_contact_condition_met( $field, $effective );
			if ( $met ) {
				$link = weblock_contact_link_field_name( $field );
				if ( '' !== $link ) {
					if ( isset( $visible[ $link ] ) && empty( $visible[ $link ] ) ) {
						$met = false;
					} elseif ( ! weblock_contact_linked_options( $field, $effective ) ) {
						$met = false;
					}
				}
			}
			if ( $met !== $visible[ $field['name'] ] ) {
				$visible[ $field['name'] ] = $met;
				$changed = true;
			}
		}
		if ( ! $changed ) {
			break;
		}
	}
	return $visible;
}

/* -------------------------------------------------------------------------
 * Linked options: option choices that change with another field's value
 *
 * A select/radio/checkbox field may name a link source field
 * ('link_field'). Each option line may then be written as
 * "condition value | option", meaning the option is shown only while
 * the source field holds that value. Lines without "|" are common
 * options shown for every source value. When no option is available
 * for the current source value, the field itself is hidden.
 * ---------------------------------------------------------------------- */

/**
 * Drop link settings that point at a missing/self/non-choice field so
 * the runtime never has to guess. Existing saved fields without a
 * 'link_field' key simply get an empty one (no linkage).
 */
function weblock_contact_normalize_fields( $fields ) {
	$by_name = array();
	foreach ( $fields as $field ) {
		if ( isset( $field['name'] ) ) {
			$by_name[ $field['name'] ] = $field;
		}
	}
	foreach ( $fields as $i => $field ) {
		$link = isset( $field['link_field'] ) ? (string) $field['link_field'] : '';
		$source = '' !== $link && isset( $by_name[ $link ] ) ? $by_name[ $link ] : null;
		if ( '' === $link
			|| ! in_array( $field['type'] ?? '', array( 'select', 'radio', 'checkbox' ), true )
			|| ! $source
			|| $link === ( $field['name'] ?? '' )
			|| ! in_array( $source['type'] ?? '', array( 'select', 'radio', 'checkbox' ), true ) ) {
			$link = '';
		}
		$fields[ $i ]['link_field'] = $link;
	}
	return $fields;
}

/**
 * Link source field name for a field, or '' when linkage is inactive.
 */
function weblock_contact_link_field_name( $field ) {
	$link = isset( $field['link_field'] ) ? (string) $field['link_field'] : '';
	if ( '' === $link
		|| $link === ( $field['name'] ?? '' )
		|| ! in_array( $field['type'] ?? '', array( 'select', 'radio', 'checkbox' ), true ) ) {
		return '';
	}
	return $link;
}

/**
 * Option lines parsed into value + condition value (null = common).
 * The "condition | option" notation is only interpreted when the field
 * has an active link source; otherwise lines stay literal, so existing
 * forms keep working unchanged.
 */
function weblock_contact_field_option_items( $field ) {
	$raw = isset( $field['options'] ) ? (string) $field['options'] : '';
	$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ) );
	$linked = '' !== weblock_contact_link_field_name( $field );
	$items = array();
	foreach ( $lines as $line ) {
		$cond = null;
		$value = $line;
		if ( $linked && false !== strpos( $line, '|' ) ) {
			$parts = explode( '|', $line, 2 );
			$cond = trim( $parts[0] );
			$value = trim( $parts[1] );
			if ( '' === $cond ) {
				$cond = null;
			}
			if ( '' === $value ) {
				continue;
			}
		}
		$items[] = array(
			'value' => $value,
			'cond'  => $cond,
		);
	}
	return $items;
}

/**
 * Current values of a link source field as a list of strings.
 */
function weblock_contact_source_values( $field, $values ) {
	$link = weblock_contact_link_field_name( $field );
	if ( '' === $link || ! isset( $values[ $link ] ) ) {
		return array();
	}
	$source = $values[ $link ];
	if ( ! is_array( $source ) ) {
		$source = '' === (string) $source ? array() : array( (string) $source );
	}
	return array_values( array_filter( array_map( 'strval', $source ), 'strlen' ) );
}

/**
 * Whether one parsed option item is available for the source values.
 */
function weblock_contact_option_available( $item, $source_values ) {
	return null === $item['cond'] || in_array( $item['cond'], $source_values, true );
}

/**
 * Option values available for the given form values. Without linkage
 * this is every option (duplicates kept, as before); with linkage it
 * is the common options plus the current source value's group,
 * de-duplicated in display order.
 */
function weblock_contact_linked_options( $field, $values ) {
	if ( '' === weblock_contact_link_field_name( $field ) ) {
		return weblock_contact_field_options( $field );
	}
	$source_values = weblock_contact_source_values( $field, $values );
	$options = array();
	foreach ( weblock_contact_field_option_items( $field ) as $item ) {
		if ( weblock_contact_option_available( $item, $source_values )
			&& ! in_array( $item['value'], $options, true ) ) {
			$options[] = $item['value'];
		}
	}
	return $options;
}
