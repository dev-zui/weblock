<?php
/**
 * ACF-compatible template functions + shortcode.
 *
 * Only defined when ACF itself is not providing them, so this plugin
 * can coexist with ACF without fatal errors.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ACF-style user array for the user field.
 *
 * @param int $id User ID.
 * @return array|null
 */
function weblock_cf_user_array( $id ) {
	$user = get_userdata( $id );
	if ( ! $user ) {
		return null;
	}
	return array(
		'ID'           => (int) $user->ID,
		'user_login'   => $user->user_login,
		'display_name' => $user->display_name,
		'user_email'   => $user->user_email,
		'user_url'     => $user->user_url,
		'roles'        => (array) $user->roles,
	);
}

/**
 * Format one user ID per a user field's return format.
 *
 * @param array $field Field definition.
 * @param int   $id User ID.
 * @return mixed WP_User|array|int|null
 */
function weblock_cf_format_user( $field, $id ) {
	$id = absint( $id );
	if ( ! $id ) {
		return null;
	}
	$format = isset( $field['return_format'] ) ? $field['return_format'] : '';
	if ( 'id' === $format ) {
		return $id;
	}
	if ( 'object' === $format ) {
		$user = get_userdata( $id );
		return $user ? $user : null;
	}
	return weblock_cf_user_array( $id );
}

/**
 * ACF-style term array for the taxonomy field.
 *
 * @param int $id Term ID.
 * @return array|null
 */
function weblock_cf_term_array( $id ) {
	$term = get_term( $id );
	if ( ! $term || is_wp_error( $term ) ) {
		return null;
	}
	return array(
		'term_id'          => (int) $term->term_id,
		'name'             => $term->name,
		'slug'             => $term->slug,
		'taxonomy'         => $term->taxonomy,
		'description'      => $term->description,
		'parent'           => (int) $term->parent,
		'count'            => (int) $term->count,
		'term_group'       => (int) $term->term_group,
		'taxonomy_id'      => (int) $term->taxonomy_id,
		'term_taxonomy_id' => (int) $term->term_taxonomy_id,
		'link'             => get_term_link( $term ),
	);
}

/**
 * Format one term ID per a taxonomy field's return format.
 *
 * @param array $field Field definition.
 * @param int   $id Term ID.
 * @return mixed array|int|null
 */
function weblock_cf_format_term( $field, $id ) {
	$id = absint( $id );
	if ( ! $id ) {
		return null;
	}
	if ( isset( $field['return_format'] ) && 'id' === $field['return_format'] ) {
		return $id;
	}
	return weblock_cf_term_array( $id );
}

/**
 * Format a raw value for output based on field type.
 *
 * @param array $field Field definition (may be empty).
 * @param mixed $value Raw value.
 * @return mixed
 */
function weblock_cf_format_value( $field, $value ) {
	if ( null === $value || '' === $value ) {
		return null;
	}
	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	switch ( $type ) {
		case 'image':
		case 'file':
			$id = absint( $value );
			if ( ! $id ) {
				return null;
			}
			if ( isset( $field['return_format'] ) && 'url' === $field['return_format'] ) {
				return wp_get_attachment_url( $id );
			}
			if ( isset( $field['return_format'] ) && 'id' === $field['return_format'] ) {
				return $id;
			}
			return weblock_cf_attachment_array( $id );
		case 'gallery':
			$out = array();
			foreach ( (array) $value as $id ) {
				$id = absint( $id );
				if ( $id ) {
					$out[] = ( isset( $field['return_format'] ) && 'id' === $field['return_format'] )
						? $id
						: weblock_cf_attachment_array( $id );
				}
			}
			return $out;
		case 'post_object':
			if ( ! empty( $field['multiple'] ) ) {
				$out = array();
				foreach ( (array) $value as $id ) {
					$post = get_post( absint( $id ) );
					if ( $post ) {
						$out[] = ( isset( $field['return_format'] ) && 'id' === $field['return_format'] ) ? (int) $post->ID : $post;
					}
				}
				return $out;
			}
			$post = get_post( absint( $value ) );
			if ( isset( $field['return_format'] ) && 'id' === $field['return_format'] ) {
				return $post ? (int) $post->ID : null;
			}
			return $post;
		case 'select':
		case 'checkbox':
		case 'radio':
			// Return format (0.0.12): '' = value(s), 'label' =
			// label(s), 'both' = array of { value, label }.
			$choices = weblock_cf_parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' );
			$format  = isset( $field['return_format'] ) ? $field['return_format'] : '';
			$convert = function ( $single ) use ( $choices, $format ) {
				$single = (string) $single;
				$label  = isset( $choices[ $single ] ) ? $choices[ $single ] : $single;
				if ( 'label' === $format ) {
					return $label;
				}
				if ( 'both' === $format ) {
					return array(
						'value' => $single,
						'label' => $label,
					);
				}
				return $single;
			};
			if ( 'checkbox' === $type || ! empty( $field['multiple'] ) ) {
				$out = array();
				foreach ( (array) $value as $single ) {
					$out[] = $convert( $single );
				}
				return $out;
			}
			return $convert( $value );
		case 'link':
			if ( isset( $field['return_format'] ) && 'url' === $field['return_format'] ) {
				return is_array( $value ) && isset( $value['url'] ) ? $value['url'] : '';
			}
			return $value;
		case 'color_picker':
			if ( isset( $field['return_format'] ) && 'array' === $field['return_format'] && ! empty( $field['enable_opacity'] )
				&& preg_match( '/^rgba\((\d+),(\d+),(\d+),([0-9.]+)\)$/', (string) $value, $m ) ) {
				return array(
					'red'   => (int) $m[1],
					'green' => (int) $m[2],
					'blue'  => (int) $m[3],
					'alpha' => (float) $m[4],
				);
			}
			return $value;
		case 'textarea':
			$new_lines = isset( $field['new_lines'] ) ? $field['new_lines'] : '';
			if ( 'wpautop' === $new_lines ) {
				return wpautop( (string) $value );
			}
			if ( 'br' === $new_lines ) {
				return nl2br( (string) $value );
			}
			return $value;
		case 'relationship':
			$out = array();
			foreach ( (array) $value as $id ) {
				$post = get_post( absint( $id ) );
				if ( $post ) {
					$out[] = ( isset( $field['return_format'] ) && 'id' === $field['return_format'] ) ? (int) $post->ID : $post;
				}
			}
			return $out;
		case 'true_false':
			return ! empty( $value );
		case 'range':
			return is_numeric( $value ) ? $value + 0 : null;
		case 'button_group':
			$choices = weblock_cf_parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' );
			$label   = isset( $choices[ (string) $value ] ) ? $choices[ (string) $value ] : (string) $value;
			$format  = isset( $field['return_format'] ) ? $field['return_format'] : '';
			if ( 'label' === $format ) {
				return $label;
			}
			if ( 'both' === $format ) {
				return array(
					'value' => (string) $value,
					'label' => $label,
				);
			}
			return (string) $value;
		case 'user':
			if ( ! empty( $field['multiple'] ) ) {
				$out = array();
				foreach ( (array) $value as $id ) {
					$formatted = weblock_cf_format_user( $field, $id );
					if ( null !== $formatted ) {
						$out[] = $formatted;
					}
				}
				return $out;
			}
			return weblock_cf_format_user( $field, $value );
		case 'taxonomy_field':
			$ui       = isset( $field['taxonomy_ui'] ) ? $field['taxonomy_ui'] : 'checkbox';
			$multiple = ! empty( $field['multiple'] ) || in_array( $ui, array( 'checkbox', 'multi_select' ), true );
			if ( $multiple ) {
				$out = array();
				foreach ( (array) $value as $id ) {
					$formatted = weblock_cf_format_term( $field, $id );
					if ( null !== $formatted ) {
						$out[] = $formatted;
					}
				}
				return $out;
			}
			return weblock_cf_format_term( $field, $value );
		case 'wysiwyg':
			return apply_filters( 'the_content', (string) $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		case 'group':
		case 'clone':
			$out = array();
			foreach ( weblock_cf_clone_sub_fields( $field ) as $sub ) {
				$sub_key      = weblock_cf_sub_name( $field, $sub );
				$out[ $sub_key ] = weblock_cf_format_value( $sub, isset( $value[ $sub_key ] ) ? $value[ $sub_key ] : ( isset( $value[ $sub['name'] ] ) ? $value[ $sub['name'] ] : null ) );
			}
			return $out;
		case 'repeater':
			$out = array();
			foreach ( (array) $value as $row ) {
				$clean = array();
				foreach ( (array) $field['sub_fields'] as $sub ) {
					$clean[ $sub['name'] ] = weblock_cf_format_value( $sub, isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : null );
				}
				$out[] = $clean;
			}
			return $out;
		case 'flexible_content':
			$layouts = array();
			foreach ( (array) $field['layouts'] as $layout ) {
				$layouts[ $layout['name'] ] = $layout;
			}
			$out = array();
			foreach ( (array) $value as $row ) {
				if ( ! is_array( $row ) || empty( $row['acf_fc_layout'] ) || ! isset( $layouts[ $row['acf_fc_layout'] ] ) ) {
					continue;
				}
				$clean = array( 'acf_fc_layout' => $row['acf_fc_layout'] );
				foreach ( (array) $layouts[ $row['acf_fc_layout'] ]['sub_fields'] as $sub ) {
					$clean[ $sub['name'] ] = weblock_cf_format_value( $sub, isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : null );
				}
				$out[] = $clean;
			}
			return $out;
		default:
			return $value;
	}
}

/**
 * ACF-style attachment array.
 *
 * @param int $id Attachment ID.
 * @return array
 */
function weblock_cf_attachment_array( $id ) {
	$meta = wp_get_attachment_metadata( $id );
	return array(
		'ID'          => $id,
		'id'          => $id,
		'url'         => wp_get_attachment_url( $id ),
		'alt'         => get_post_meta( $id, '_wp_attachment_image_alt', true ),
		'title'       => get_the_title( $id ),
		'caption'     => wp_get_attachment_caption( $id ),
		'description' => get_post_field( 'post_content', $id ),
		'mime_type'   => get_post_mime_type( $id ),
		'width'       => isset( $meta['width'] ) ? $meta['width'] : null,
		'height'      => isset( $meta['height'] ) ? $meta['height'] : null,
		'sizes'       => isset( $meta['sizes'] ) ? $meta['sizes'] : array(),
	);
}

/**
 * Internal get_field implementation.
 *
 * @param string     $selector Field name or key.
 * @param int|string $post_id Post ID or 'option'.
 * @return mixed
 */
function weblock_cf_get_field( $selector, $post_id = false ) {
	// Block contexts (0.0.15): inside a block template, values come
	// from the block's attributes, not from post meta. An explicit
	// "block_..." target always resolves against the blocks.
	if ( function_exists( 'weblock_cf_resolve_block_field' ) ) {
		$block_hit = weblock_cf_resolve_block_field( $selector, $post_id );
		if ( null !== $block_hit ) {
			$field = $block_hit['field'];
			$value = $block_hit['value'];
			if ( null === $value && $field && '' !== $field['default'] ) {
				$value = $field['default'];
			}
			return weblock_cf_format_value( $field ? $field : array(), $value );
		}
	}
	$field = weblock_cf_find_field( $selector );
	$name  = $field ? $field['name'] : $selector;
	$value = weblock_cf_raw_value( $name, $post_id ? $post_id : get_the_ID() );
	if ( null === $value && $field && '' !== $field['default'] ) {
		$value = $field['default'];
	}
	return weblock_cf_format_value( $field ? $field : array(), $value );
}

/**
 * Internal update_field implementation.
 *
 * @param string     $selector Field name or key.
 * @param mixed      $value Value.
 * @param int|string $post_id Post ID or 'option'.
 * @return bool
 */
function weblock_cf_update_field( $selector, $value, $post_id = false ) {
	$field = weblock_cf_find_field( $selector );
	if ( ! $field ) {
		$field = array(
			'key'  => $selector,
			'name' => $selector,
			'type' => 'text',
		);
	}
	$target = $post_id ? $post_id : get_the_ID();
	if ( ! $target ) {
		return false;
	}
	weblock_cf_store_value( $field, weblock_cf_sanitize_value( $field, $value ), $target );
	return true;
}

/* -------------------------------------------------------------------------
 * Loop state for have_rows() / the_row() / get_sub_field()
 * ---------------------------------------------------------------------- */
$GLOBALS['wbcf_loop_stack'] = array();

/**
 * Push a rows loop.
 *
 * @param string $selector Field name.
 * @param array  $rows Rows.
 */
function weblock_cf_loop_push( $selector, $rows ) {
	$GLOBALS['wbcf_loop_stack'][] = array(
		'selector' => $selector,
		'rows'     => array_values( (array) $rows ),
		'index'    => -1,
	);
}

/**
 * Current loop (by reference index).
 *
 * @return int|null Stack index.
 */
function weblock_cf_loop_current() {
	$count = count( $GLOBALS['wbcf_loop_stack'] );
	return $count ? $count - 1 : null;
}

if ( ! function_exists( 'get_field' ) ) {
	/**
	 * ACF-compatible get_field().
	 *
	 * @param string     $selector Field name or key.
	 * @param int|string $post_id Post ID or 'option'.
	 * @return mixed
	 */
	function get_field( $selector, $post_id = false ) {
		return weblock_cf_get_field( $selector, $post_id );
	}
}

if ( ! function_exists( 'the_field' ) ) {
	/**
	 * ACF-compatible the_field().
	 *
	 * @param string     $selector Field name or key.
	 * @param int|string $post_id Post ID or 'option'.
	 */
	function the_field( $selector, $post_id = false ) {
		$value = weblock_cf_get_field( $selector, $post_id );
		if ( is_scalar( $value ) ) {
			echo wp_kses_post( (string) $value );
		}
	}
}

if ( ! function_exists( 'get_field_object' ) ) {
	/**
	 * ACF-compatible get_field_object().
	 *
	 * @param string     $selector Field name or key.
	 * @param int|string $post_id Post ID or 'option'.
	 * @return array|false
	 */
	function get_field_object( $selector, $post_id = false ) {
		$field = weblock_cf_find_field( $selector );
		if ( ! $field ) {
			return false;
		}
		$field['value'] = weblock_cf_get_field( $selector, $post_id );
		return $field;
	}
}

/**
 * Convert one of our field definitions to the ACF array shape
 * acf_get_field() returns. Built on the JSON export converter
 * (weblock_cf_export_fields()), with the keys it omits but
 * acf_get_field() consumers read — return_format and the
 * type-specific settings — filled back in from our definition.
 *
 * @param array $field Field definition (our shape).
 * @return array|false ACF-shaped field, or false.
 */
function weblock_cf_field_to_acf( $field ) {
	if ( ! is_array( $field ) ) {
		return false;
	}
	$converted = weblock_cf_export_fields( array( $field ) );
	$acf       = $converted ? $converted[0] : array();
	// Our taxonomy field type is called "taxonomy" in ACF.
	if ( isset( $field['type'] ) && 'taxonomy_field' === $field['type'] ) {
		$acf['type'] = 'taxonomy';
	}
	$acf['return_format'] = isset( $field['return_format'] ) ? $field['return_format'] : '';
	foreach ( array( 'multiple', 'allow_null' ) as $flag ) {
		$acf[ $flag ] = ! empty( $field[ $flag ] ) ? 1 : 0;
	}
	foreach ( array( 'min', 'max', 'step', 'button_label', 'message', 'post_type', 'post_types', 'taxonomy', 'display_format', 'value_format', 'roles', 'clone_group' ) as $key ) {
		if ( isset( $field[ $key ] ) ) {
			$acf[ $key ] = $field[ $key ];
		}
	}
	return $acf;
}

if ( ! function_exists( 'acf_get_field' ) ) {
	/**
	 * ACF-compatible acf_get_field(): the field definition for
	 * a field key or field name (sub fields included), in ACF's
	 * array shape — e.g. for reading a select field's choices.
	 *
	 * @param string $selector Field key or name.
	 * @return array|false Field definition, or false when the
	 *                     field is not defined anywhere.
	 */
	function acf_get_field( $selector ) {
		$field = weblock_cf_find_field( $selector );
		if ( ! $field ) {
			return false;
		}
		return weblock_cf_field_to_acf( $field );
	}
}

if ( ! function_exists( 'acf_add_local_field_group' ) ) {
	/**
	 * ACF-compatible acf_add_local_field_group(): register a
	 * field group defined in PHP (theme / another plugin). The
	 * group is converted and held in memory for this request
	 * only — nothing is written to the DB — and joins location
	 * matching, metabox rendering and get_field() lookups. A
	 * DB-backed group with the same key takes precedence.
	 *
	 * @param array $group ACF field group array.
	 * @return bool True when the group was registered.
	 */
	function acf_add_local_field_group( $group ) {
		return weblock_cf_register_local_group( $group );
	}
}

if ( ! function_exists( 'update_field' ) ) {
	/**
	 * ACF-compatible update_field().
	 *
	 * @param string     $selector Field name or key.
	 * @param mixed      $value Value.
	 * @param int|string $post_id Post ID or 'option'.
	 * @return bool
	 */
	function update_field( $selector, $value, $post_id = false ) {
		return weblock_cf_update_field( $selector, $value, $post_id );
	}
}

if ( ! function_exists( 'have_rows' ) ) {
	/**
	 * ACF-compatible have_rows() for repeater / flexible content.
	 *
	 * @param string     $selector Field name (or sub field name when nested).
	 * @param int|string $post_id Post ID or 'option'.
	 * @return bool
	 */
	function have_rows( $selector, $post_id = false ) {
		$current = weblock_cf_loop_current();
		// Continuing an existing loop for this selector?
		if ( null !== $current && $GLOBALS['wbcf_loop_stack'][ $current ]['selector'] === $selector ) {
			$loop = $GLOBALS['wbcf_loop_stack'][ $current ];
			if ( $loop['index'] + 1 < count( $loop['rows'] ) ) {
				return true;
			}
			array_pop( $GLOBALS['wbcf_loop_stack'] );
			return false;
		}
		// Nested: rows inside the current row.
		if ( null !== $current ) {
			$loop = $GLOBALS['wbcf_loop_stack'][ $current ];
			$row  = isset( $loop['rows'][ $loop['index'] ] ) ? $loop['rows'][ $loop['index'] ] : null;
			if ( is_array( $row ) && isset( $row[ $selector ] ) && is_array( $row[ $selector ] ) && $row[ $selector ] ) {
				weblock_cf_loop_push( $selector, $row[ $selector ] );
				return true;
			}
		}
		$value = weblock_cf_get_field( $selector, $post_id );
		if ( is_array( $value ) && $value ) {
			weblock_cf_loop_push( $selector, $value );
			return true;
		}
		return false;
	}
}

if ( ! function_exists( 'the_row' ) ) {
	/**
	 * ACF-compatible the_row().
	 *
	 * @return array|false Current row.
	 */
	function the_row() {
		$current = weblock_cf_loop_current();
		if ( null === $current ) {
			return false;
		}
		$GLOBALS['wbcf_loop_stack'][ $current ]['index']++;
		$loop = $GLOBALS['wbcf_loop_stack'][ $current ];
		return isset( $loop['rows'][ $loop['index'] ] ) ? $loop['rows'][ $loop['index'] ] : false;
	}
}

if ( ! function_exists( 'get_sub_field' ) ) {
	/**
	 * ACF-compatible get_sub_field().
	 *
	 * @param string $selector Sub field name.
	 * @return mixed
	 */
	function get_sub_field( $selector ) {
		$current = weblock_cf_loop_current();
		if ( null === $current ) {
			return null;
		}
		$loop = $GLOBALS['wbcf_loop_stack'][ $current ];
		$row  = isset( $loop['rows'][ $loop['index'] ] ) ? $loop['rows'][ $loop['index'] ] : null;
		return is_array( $row ) && isset( $row[ $selector ] ) ? $row[ $selector ] : null;
	}
}

if ( ! function_exists( 'the_sub_field' ) ) {
	/**
	 * ACF-compatible the_sub_field().
	 *
	 * @param string $selector Sub field name.
	 */
	function the_sub_field( $selector ) {
		$value = function_exists( 'get_sub_field' ) ? get_sub_field( $selector ) : null;
		if ( is_scalar( $value ) ) {
			echo wp_kses_post( (string) $value );
		}
	}
}

if ( ! function_exists( 'get_row_layout' ) ) {
	/**
	 * ACF-compatible get_row_layout() for flexible content.
	 *
	 * @return string|false
	 */
	function get_row_layout() {
		$layout = function_exists( 'get_sub_field' ) ? get_sub_field( 'acf_fc_layout' ) : null;
		return $layout ? $layout : false;
	}
}

/**
 * Shortcode: [weblock_field name="field_name" post_id="123|option"]
 *
 * @param array $atts Attributes.
 * @return string
 */
function weblock_cf_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'name'    => '',
			'post_id' => '',
		),
		$atts,
		'weblock_field'
	);
	if ( '' === $atts['name'] ) {
		return '';
	}
	$post_id = '' !== $atts['post_id'] ? $atts['post_id'] : false;
	$value   = weblock_cf_get_field( $atts['name'], $post_id );
	if ( is_array( $value ) ) {
		if ( isset( $value['url'] ) ) {
			return esc_url( $value['url'] );
		}
		return esc_html( implode( ', ', array_filter( array_map( 'strval', $value ), 'is_scalar' ) ) );
	}
	if ( $value instanceof WP_Post ) {
		return esc_html( get_the_title( $value ) );
	}
	if ( $value instanceof WP_User ) {
		return esc_html( $value->display_name );
	}
	if ( is_object( $value ) ) {
		return '';
	}
	if ( is_bool( $value ) ) {
		return $value ? esc_html__( 'はい', 'weblock-custom-fields' ) : esc_html__( 'いいえ', 'weblock-custom-fields' );
	}
	return wp_kses_post( (string) $value );
}
add_shortcode( 'weblock_field', 'weblock_cf_shortcode' );

/* -------------------------------------------------------------------------
 * REST API: optionally expose field values as "weblock_fields".
 * ---------------------------------------------------------------------- */

/**
 * Register the weblock_fields REST field for every post type that an
 * active field group targets (via a post_type location rule).
 * Only runs when the "REST APIにフィールド値を含める" setting is on.
 */
function weblock_cf_register_rest_fields() {
	if ( ! weblock_cf_setting( 'rest_fields' ) ) {
		return;
	}
	$post_types = array();
	foreach ( weblock_cf_get_groups( true ) as $group ) {
		foreach ( (array) $group['location'] as $rules ) {
			foreach ( (array) $rules as $rule ) {
				if ( isset( $rule['param'] ) && 'post_type' === $rule['param'] && isset( $rule['operator'] ) && '==' === $rule['operator'] && ! empty( $rule['value'] ) ) {
					$post_types[ $rule['value'] ] = true;
				}
			}
		}
	}
	foreach ( array_keys( $post_types ) as $post_type ) {
		if ( ! post_type_exists( $post_type ) ) {
			continue;
		}
		register_rest_field(
			$post_type,
			'weblock_fields',
			array(
				'get_callback' => 'weblock_cf_rest_fields_value',
				'schema'       => array(
					'description' => __( 'WeBlock Custom Fields のフィールド値（フィールド名 => 値）', 'weblock-custom-fields' ),
					'type'        => 'object',
				),
			)
		);
	}
}
add_action( 'rest_api_init', 'weblock_cf_register_rest_fields' );

/**
 * REST get_callback: formatted values of every group matching the post.
 *
 * @param array $object REST object data (contains 'id').
 * @return array Field name => formatted value.
 */
function weblock_cf_rest_fields_value( $object ) {
	$post_id = isset( $object['id'] ) ? (int) $object['id'] : 0;
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( ! $post ) {
		return array();
	}
	$values = array();
	foreach ( weblock_cf_groups_for_context( array( 'post' => $post ) ) as $group ) {
		if ( isset( $group['settings'] ) && array_key_exists( 'show_in_rest', (array) $group['settings'] ) && empty( $group['settings']['show_in_rest'] ) ) {
			continue;
		}
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) || '' === $field['name'] ) {
				continue;
			}
			$values[ $field['name'] ] = weblock_cf_get_field( $field['name'], $post->ID );
		}
	}
	return $values;
}
