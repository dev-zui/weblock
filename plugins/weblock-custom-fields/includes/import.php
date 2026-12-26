<?php
/**
 * ACF migration: import from ACF posts in DB or ACF JSON export.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Map an ACF field type to ours (mostly identical names).
 *
 * @param string $type ACF type.
 * @return string
 */
function weblock_cf_map_acf_type( $type ) {
	$map = array(
		'text'             => 'text',
		'textarea'         => 'textarea',
		'number'           => 'number',
		'range'            => 'range',
		'email'            => 'email',
		'url'              => 'url',
		'password'         => 'password',
		'wysiwyg'          => 'wysiwyg',
		'oembed'           => 'oembed',
		'image'            => 'image',
		'file'             => 'file',
		'gallery'          => 'gallery',
		'select'           => 'select',
		'checkbox'         => 'checkbox',
		'radio'            => 'radio',
		'button_group'     => 'button_group',
		'true_false'       => 'true_false',
		'date_picker'      => 'date_picker',
		'date_time_picker' => 'date_time_picker',
		'time_picker'      => 'time_picker',
		'color_picker'     => 'color_picker',
		'icon_picker'      => 'icon_picker',
		'link'             => 'link',
		'post_object'      => 'post_object',
		'page_link'        => 'page_link',
		'relationship'     => 'relationship',
		'taxonomy'         => 'taxonomy_field',
		'user'             => 'user',
		// No native Google Map field (needs API key management):
		// values keep working as a textarea, as before.
		'google_map'       => 'textarea',
		'repeater'         => 'repeater',
		'flexible_content' => 'flexible_content',
		'group'            => 'group',
		'clone'            => 'clone',
		'tab'              => 'tab',
		'message'          => 'message',
		'accordion'        => 'accordion',
	);
	return isset( $map[ $type ] ) ? $map[ $type ] : 'text';
}

/**
 * Convert one ACF field array (JSON shape) to our shape.
 *
 * @param array $acf_field ACF field.
 * @return array
 */
function weblock_cf_convert_acf_field( $acf_field ) {
	$choices = '';
	if ( ! empty( $acf_field['choices'] ) && is_array( $acf_field['choices'] ) ) {
		$lines = array();
		foreach ( $acf_field['choices'] as $value => $label ) {
			$lines[] = $value . ' : ' . $label;
		}
		$choices = implode( "\n", $lines );
	}
	$type           = weblock_cf_map_acf_type( isset( $acf_field['type'] ) ? $acf_field['type'] : 'text' );
	$return_format  = isset( $acf_field['return_format'] ) ? $acf_field['return_format'] : '';
	$acf_post_types = isset( $acf_field['post_type'] ) ? (array) $acf_field['post_type'] : array();
	// Return format vocabularies differ per type: normalise the ones
	// whose meaning changed with the native types added in 0.0.11.
	if ( 'button_group' === $type && 'value' === $return_format ) {
		$return_format = '';
	}
	if ( 'taxonomy_field' === $type ) {
		$return_format = 'id' === $return_format ? 'id' : '';
	}
	if ( in_array( $type, array( 'select', 'checkbox', 'radio' ), true ) ) {
		$return_format = 'array' === $return_format ? 'both' : ( 'value' === $return_format ? '' : $return_format );
	}
	if ( 'color_picker' === $type ) {
		$return_format = 'array' === $return_format ? 'array' : '';
	}
	if ( 'link' === $type ) {
		$return_format = 'url' === $return_format ? 'url' : '';
	}
	$taxonomy_ui_map = array(
		'checkbox'     => 'checkbox',
		'multi_select' => 'multi_select',
		'radio_button' => 'radio',
		'radio'        => 'radio',
		'select'       => 'select',
	);
	$field = array(
		'key'           => isset( $acf_field['key'] ) ? $acf_field['key'] : '',
		'label'         => isset( $acf_field['label'] ) ? $acf_field['label'] : '',
		'name'          => isset( $acf_field['name'] ) ? $acf_field['name'] : '',
		'type'          => $type,
		'required'      => ! empty( $acf_field['required'] ) ? 1 : 0,
		'instructions'  => isset( $acf_field['instructions'] ) ? $acf_field['instructions'] : '',
		'default'       => isset( $acf_field['default_value'] ) && is_scalar( $acf_field['default_value'] ) ? $acf_field['default_value'] : '',
		'placeholder'   => isset( $acf_field['placeholder'] ) ? $acf_field['placeholder'] : '',
		'choices'       => $choices,
		'post_type'     => $acf_post_types ? reset( $acf_post_types ) : '',
		'return_format' => $return_format,
		'button_label'  => isset( $acf_field['button_label'] ) ? $acf_field['button_label'] : '',
		'message'       => isset( $acf_field['message'] ) ? $acf_field['message'] : '',
		// Settings for the native types added in 0.0.11.
		'min'           => isset( $acf_field['min'] ) ? $acf_field['min'] : '',
		'max'           => isset( $acf_field['max'] ) ? $acf_field['max'] : '',
		'step'          => isset( $acf_field['step'] ) ? $acf_field['step'] : '',
		'allow_null'    => ! empty( $acf_field['allow_null'] ) ? 1 : 0,
		'multiple'      => ! empty( $acf_field['multiple'] ) ? 1 : 0,
		'layout'        => isset( $acf_field['layout'] ) ? $acf_field['layout'] : '',
		'display_format' => isset( $acf_field['display_format'] ) ? $acf_field['display_format'] : '',
		'value_format'  => in_array( $type, array( 'date_time_picker', 'time_picker', 'date_picker' ), true ) ? ( isset( $acf_field['return_format'] ) ? $acf_field['return_format'] : '' ) : '',
		'roles'         => isset( $acf_field['role'] ) ? (array) $acf_field['role'] : array(),
		'post_types'    => $acf_post_types,
		'taxonomy'      => isset( $acf_field['taxonomy'] ) ? $acf_field['taxonomy'] : '',
		'taxonomy_ui'   => isset( $acf_field['field_type'] ) && isset( $taxonomy_ui_map[ $acf_field['field_type'] ] ) ? $taxonomy_ui_map[ $acf_field['field_type'] ] : 'checkbox',
		'add_term'      => ! empty( $acf_field['add_term'] ) ? 1 : 0,
		'open'          => ! empty( $acf_field['open'] ) ? 1 : 0,
		'multi_expand'  => ! empty( $acf_field['multi_expand'] ) ? 1 : 0,
		'endpoint'      => ! empty( $acf_field['endpoint'] ) ? 1 : 0,
		// Detail settings added in 0.0.12.
		'prepend'       => isset( $acf_field['prepend'] ) ? $acf_field['prepend'] : '',
		'append'        => isset( $acf_field['append'] ) ? $acf_field['append'] : '',
		'rows'          => isset( $acf_field['rows'] ) ? $acf_field['rows'] : '',
		'new_lines'     => isset( $acf_field['new_lines'] ) ? ( 'wpautop' === $acf_field['new_lines'] ? 'wpautop' : ( 'br' === $acf_field['new_lines'] ? 'br' : '' ) ) : '',
		'other_choice'  => ! empty( $acf_field['other_choice'] ) ? 1 : 0,
		'toggle_all'    => ! empty( $acf_field['toggle_all'] ) ? 1 : 0,
		'ui_on_text'    => isset( $acf_field['ui_on_text'] ) ? $acf_field['ui_on_text'] : '',
		'ui_off_text'   => isset( $acf_field['ui_off_text'] ) ? $acf_field['ui_off_text'] : '',
		'toolbar'       => isset( $acf_field['toolbar'] ) && 'basic' === $acf_field['toolbar'] ? 'basic' : '',
		'editor_tabs'   => isset( $acf_field['tabs'] ) ? ( 'visual' === $acf_field['tabs'] ? 'visual' : ( 'text' === $acf_field['tabs'] ? 'text' : '' ) ) : '',
		'media_upload'  => isset( $acf_field['media_upload'] ) ? ( ! empty( $acf_field['media_upload'] ) ? 1 : 0 ) : 1,
		'first_day'     => isset( $acf_field['first_day'] ) ? $acf_field['first_day'] : '',
		'enable_opacity' => ! empty( $acf_field['enable_opacity'] ) ? 1 : 0,
		'min_width'     => isset( $acf_field['min_width'] ) ? $acf_field['min_width'] : '',
		'max_width'     => isset( $acf_field['max_width'] ) ? $acf_field['max_width'] : '',
		'min_height'    => isset( $acf_field['min_height'] ) ? $acf_field['min_height'] : '',
		'max_height'    => isset( $acf_field['max_height'] ) ? $acf_field['max_height'] : '',
		'min_size'      => isset( $acf_field['min_size'] ) ? $acf_field['min_size'] : '',
		'max_size'      => isset( $acf_field['max_size'] ) ? $acf_field['max_size'] : '',
		'mime_types'    => isset( $acf_field['mime_types'] ) ? $acf_field['mime_types'] : ( isset( $acf_field['allowed_file_types'] ) ? $acf_field['allowed_file_types'] : '' ),
		'preview_size'  => isset( $acf_field['preview_size'] ) ? $acf_field['preview_size'] : '',
		'library'       => isset( $acf_field['library'] ) && 'uploadedTo' === $acf_field['library'] ? 'uploaded_to' : '',
		'min_count'     => isset( $acf_field['min'] ) && in_array( $type, array( 'gallery', 'relationship', 'repeater', 'flexible_content' ), true ) ? $acf_field['min'] : ( isset( $acf_field['min_images'] ) ? $acf_field['min_images'] : '' ),
		'max_count'     => isset( $acf_field['max'] ) && in_array( $type, array( 'gallery', 'relationship', 'repeater', 'flexible_content' ), true ) ? $acf_field['max'] : ( isset( $acf_field['max_images'] ) ? $acf_field['max_images'] : '' ),
		'filters'       => isset( $acf_field['filters'] ) && is_array( $acf_field['filters'] ) ? array_values( array_map( function ( $f ) { return 'post_type' === $f ? 'post_type' : ( 'taxonomy' === $f ? 'taxonomy' : 'search' ); }, $acf_field['filters'] ) ) : array(),
		'elements'      => isset( $acf_field['elements'] ) && false !== strpos( (string) $acf_field['elements'], 'featured_image' ) ? array( 'featured_image' ) : array(),
		'collapsed'     => isset( $acf_field['collapsed'] ) ? $acf_field['collapsed'] : '',
		'display'       => isset( $acf_field['display'] ) && 'group' === $acf_field['display'] ? 'group' : '',
		'prefix_label'  => ! empty( $acf_field['prefix_label'] ) ? 1 : 0,
		'prefix_name'   => ! empty( $acf_field['prefix_name'] ) ? 1 : 0,
		'sub_fields'    => array(),
		'layouts'       => array(),
	);
	if ( ! empty( $acf_field['sub_fields'] ) && is_array( $acf_field['sub_fields'] ) ) {
		foreach ( $acf_field['sub_fields'] as $sub ) {
			$field['sub_fields'][] = weblock_cf_convert_acf_field( $sub );
		}
	}
	if ( ! empty( $acf_field['layouts'] ) && is_array( $acf_field['layouts'] ) ) {
		foreach ( $acf_field['layouts'] as $layout ) {
			$clean = array(
				'key'        => isset( $layout['key'] ) ? $layout['key'] : '',
				'name'       => isset( $layout['name'] ) ? $layout['name'] : '',
				'label'      => isset( $layout['label'] ) ? $layout['label'] : '',
				'sub_fields' => array(),
			);
			if ( ! empty( $layout['sub_fields'] ) ) {
				foreach ( $layout['sub_fields'] as $sub ) {
					$clean['sub_fields'][] = weblock_cf_convert_acf_field( $sub );
				}
			}
			$field['layouts'][] = $clean;
		}
	}
	// Clone: ACF stores cloned field/group keys. Keep them as sub fields
	// when they resolve to a known group later; otherwise note the key.
	if ( 'clone' === $field['type'] && ! empty( $acf_field['clone'] ) && is_array( $acf_field['clone'] ) ) {
		$field['instructions'] = trim( $field['instructions'] . ' [clone: ' . implode( ', ', array_map( 'sanitize_text_field', $acf_field['clone'] ) ) . ']' );
	}
	return $field;
}

/**
 * Convert ACF location rules to ours.
 *
 * Every ACF param is supported since 0.0.14 (see
 * weblock_cf_location_params()), so in practice nothing is
 * dropped; third-party params registered via ACF's custom
 * location types can still appear, though. Those are NOT dropped
 * silently: each one is counted into $dropped (param => count)
 * so the import report can say so honestly.
 *
 * Note: ACF's post_template is kept as post_template (it targets
 * any post type, not just pages). Before 0.0.14 it was rewritten
 * to page_template; both params match identically here, and
 * groups imported earlier keep working unchanged.
 *
 * @param mixed $location ACF location.
 * @param array $dropped  Optional, by reference: param => count of
 *                        rules that could not be converted.
 * @return array
 */
function weblock_cf_convert_acf_location( $location, &$dropped = null ) {
	$out = array();
	if ( ! is_array( $location ) ) {
		return $out;
	}
	foreach ( $location as $group ) {
		$clean = array();
		foreach ( (array) $group as $rule ) {
			if ( empty( $rule['param'] ) ) {
				continue;
			}
			$param = $rule['param'];
			if ( ! in_array( $param, weblock_cf_location_params(), true ) ) {
				if ( null !== $dropped ) {
					$dropped[ $param ] = isset( $dropped[ $param ] ) ? $dropped[ $param ] + 1 : 1;
				}
				continue;
			}
			$rule_value = isset( $rule['value'] ) ? (string) $rule['value'] : '';
			// Blocks registered by this plugin live under the
			// "wbcf/" namespace (0.0.15). ACF block references in
			// location rules ("acf/testimonial") are rewritten so
			// an imported group attaches to the imported block.
			if ( 'block' === $param && 0 === strpos( $rule_value, 'acf/' ) ) {
				$rule_value = 'wbcf/' . substr( $rule_value, strlen( 'acf/' ) );
			}
			$clean[] = array(
				'param'    => $param,
				'operator' => isset( $rule['operator'] ) ? $rule['operator'] : '==',
				'value'    => $rule_value,
			);
		}
		if ( $clean ) {
			$out[] = $clean;
		}
	}
	return $out;
}

/**
 * Convert one ACF group array (JSON shape) to the data array
 * weblock_cf_save_group() accepts, WITHOUT saving it. Split out
 * of weblock_cf_import_acf_group_array() so the local group
 * registry (acf_add_local_field_group()) can run the exact same
 * conversion and keep the result in memory instead.
 *
 * @param array $acf_group ACF group.
 * @param array $dropped   Optional, by reference: unconvertible
 *                         location rules (param => count).
 * @return array Data for weblock_cf_save_group().
 */
function weblock_cf_convert_acf_group_array( $acf_group, &$dropped = null ) {
	$fields = array();
	if ( ! empty( $acf_group['fields'] ) && is_array( $acf_group['fields'] ) ) {
		foreach ( $acf_group['fields'] as $acf_field ) {
			$fields[] = weblock_cf_convert_acf_field( $acf_field );
		}
	}
	// Our own exports (pre-0.0.13) nested the display settings under a
	// "settings" key; ACF keeps them at the top level. Accept both.
	$src = $acf_group;
	if ( isset( $acf_group['settings'] ) && is_array( $acf_group['settings'] ) ) {
		$src = array_merge( $acf_group['settings'], $acf_group );
	}
	$position_map = array(
		'normal'      => 'normal',
		'side'        => 'side',
		'acf_after_title' => 'after_title',
		'after_title' => 'after_title',
	);
	$settings = array(
		'position'              => isset( $src['position'] ) && isset( $position_map[ $src['position'] ] ) ? $position_map[ $src['position'] ] : 'normal',
		'style'                 => isset( $src['style'] ) && 'seamless' === $src['style'] ? 'seamless' : 'default',
		'label_placement'       => isset( $src['label_placement'] ) && 'left' === $src['label_placement'] ? 'left' : 'top',
		'instruction_placement' => isset( $src['instruction_placement'] ) && 'field' === $src['instruction_placement'] ? 'field' : 'label',
		'hide_on_screen'        => isset( $src['hide_on_screen'] ) && is_array( $src['hide_on_screen'] ) ? array_values( $src['hide_on_screen'] ) : array(),
		'menu_order'            => isset( $src['menu_order'] ) ? (int) $src['menu_order'] : 0,
		'show_in_rest'          => isset( $src['show_in_rest'] ) ? ( ! empty( $src['show_in_rest'] ) ? 1 : 0 ) : 1,
		// Block definition (0.0.15): only our own exports carry it,
		// nested in the "settings" key. ACF definitions arrive as
		// separate block.json items and are applied afterwards.
		'block'                 => isset( $acf_group['settings']['block'] ) && is_array( $acf_group['settings']['block'] ) ? $acf_group['settings']['block'] : array(),
	);
	return array(
		'title'    => isset( $acf_group['title'] ) ? $acf_group['title'] : __( 'インポートしたグループ', 'weblock-custom-fields' ),
		'key'      => isset( $acf_group['key'] ) ? $acf_group['key'] : '',
		'active'   => ! isset( $acf_group['active'] ) || $acf_group['active'],
		'fields'   => $fields,
		'location' => weblock_cf_convert_acf_location( isset( $acf_group['location'] ) ? $acf_group['location'] : array(), $dropped ),
		'settings' => $settings,
	);
}

/**
 * Import one ACF group array (JSON shape). Returns group ID.
 *
 * @param array $acf_group  ACF group.
 * @param int   $existing_id When > 0, update that group instead of
 *                           creating a new one (Local JSON sync).
 * @param array $dropped    Optional, by reference: unconvertible
 *                          location rules (param => count).
 * @return int
 */
function weblock_cf_import_acf_group_array( $acf_group, $existing_id = 0, &$dropped = null ) {
	return weblock_cf_save_group(
		weblock_cf_convert_acf_group_array( $acf_group, $dropped ),
		(int) $existing_id
	);
}

/**
 * Convert one ACF block.json definition to our block settings
 * (0.0.15). The block is re-homed under the "wbcf/" namespace;
 * the original full name is kept in "_source_name" so the
 * matching field group can be found.
 *
 * @param array $item block.json item.
 * @return array|null Block settings (+ _source_name), or null.
 */
function weblock_cf_convert_acf_block_json( $item ) {
	if ( ! is_array( $item ) || empty( $item['name'] ) || ! is_string( $item['name'] ) ) {
		return null;
	}
	$parts = explode( '/', $item['name'], 2 );
	$slug  = isset( $parts[1] ) ? sanitize_key( $parts[1] ) : '';
	if ( '' === $slug ) {
		return null;
	}
	$icon = '';
	if ( isset( $item['icon'] ) && is_string( $item['icon'] ) ) {
		$icon = $item['icon'];
	} elseif ( isset( $item['icon'] ) && is_array( $item['icon'] ) && isset( $item['icon']['src'] ) ) {
		$icon = (string) $item['icon']['src'];
	}
	$keywords = array();
	if ( isset( $item['keywords'] ) && is_array( $item['keywords'] ) ) {
		foreach ( $item['keywords'] as $keyword ) {
			if ( is_string( $keyword ) ) {
				$keywords[] = $keyword;
			}
		}
	}
	$acf_supports = isset( $item['supports'] ) && is_array( $item['supports'] ) ? $item['supports'] : array();
	$mode         = 'auto';
	if ( isset( $item['acf']['mode'] ) && is_string( $item['acf']['mode'] ) ) {
		$mode = $item['acf']['mode'];
	}
	return array(
		'_source_name'   => (string) $item['name'],
		'enabled'        => 1,
		'name'           => $slug,
		'title'          => isset( $item['title'] ) ? (string) $item['title'] : '',
		'description'    => isset( $item['description'] ) ? (string) $item['description'] : '',
		'category'       => isset( $item['category'] ) && is_string( $item['category'] ) ? $item['category'] : 'text',
		'category_label' => '',
		'icon'           => $icon,
		'keywords'       => $keywords,
		'mode'           => $mode,
		'supports'       => array(
			'align'             => ! empty( $acf_supports['align'] ),
			'anchor'            => ! empty( $acf_supports['anchor'] ),
			'custom_class_name' => ! isset( $acf_supports['customClassName'] ) || ! empty( $acf_supports['customClassName'] ),
			'html'              => ! empty( $acf_supports['html'] ),
			'multiple'          => ! isset( $acf_supports['multiple'] ) || ! empty( $acf_supports['multiple'] ),
			'inserter'          => ! isset( $acf_supports['inserter'] ) || ! empty( $acf_supports['inserter'] ),
		),
	);
}

/**
 * Apply a converted block definition: attach it to the field
 * group whose location targets the block (the normal ACF shape),
 * or create a fields-less group for it when no group matches, so
 * the block itself is never lost.
 *
 * @param array $block_def Converted definition (with _source_name).
 * @return bool True when a group was saved.
 */
function weblock_cf_apply_imported_block( $block_def ) {
	$source = isset( $block_def['_source_name'] ) ? (string) $block_def['_source_name'] : '';
	$slug   = isset( $block_def['name'] ) ? (string) $block_def['name'] : '';
	if ( '' === $slug ) {
		return false;
	}
	$full  = 'wbcf/' . $slug;
	$block = $block_def;
	unset( $block['_source_name'] );
	foreach ( weblock_cf_get_groups( false ) as $group ) {
		$targets = false;
		foreach ( (array) $group['location'] as $rules ) {
			foreach ( (array) $rules as $rule ) {
				if ( isset( $rule['param'] ) && 'block' === $rule['param'] && isset( $rule['value'] )
					&& in_array( (string) $rule['value'], array( $source, $full ), true ) ) {
					$targets = true;
					break 2;
				}
			}
		}
		if ( ! $targets ) {
			continue;
		}
		$settings          = isset( $group['settings'] ) && is_array( $group['settings'] ) ? $group['settings'] : array();
		$settings['block'] = $block;
		$saved             = weblock_cf_save_group(
			array(
				'title'    => $group['title'],
				'key'      => $group['key'],
				'active'   => $group['active'],
				'fields'   => $group['fields'],
				'location' => $group['location'],
				'settings' => $settings,
			),
			(int) $group['ID']
		);
		return $saved > 0;
	}
	// No group targets this block: create one so the definition
	// survives; fields can be added to it afterwards.
	$created = weblock_cf_save_group(
		array(
			'title'    => '' !== $block['title'] ? $block['title'] : $full,
			'active'   => true,
			'fields'   => array(),
			'location' => array(
				array(
					array(
						'param'    => 'block',
						'operator' => '==',
						'value'    => $full,
					),
				),
			),
			'settings' => array( 'block' => $block ),
		)
	);
	return $created > 0;
}

/**
 * ACF field groups present in the DB (acf-field-group posts).
 *
 * @return array WP_Post list.
 */
function weblock_cf_acf_db_groups() {
	if ( ! post_type_exists( 'acf-field-group' ) && ! weblock_cf_table_has_acf() ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => 'acf-field-group',
			'post_status'    => array( 'publish', 'draft', 'acf-disabled' ),
			'posts_per_page' => -1,
		)
	);
}

/**
 * Whether acf-field-group posts exist even if ACF is inactive.
 *
 * @return bool
 */
function weblock_cf_table_has_acf() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", 'acf-field-group' ) );
	return $count > 0;
}

/**
 * Read ACF fields (acf-field children) recursively from DB.
 *
 * @param int $parent_id Parent post ID (group or field).
 * @return array Fields in our shape.
 */
function weblock_cf_acf_db_fields( $parent_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->posts} WHERE post_type = 'acf-field' AND post_parent = %d ORDER BY menu_order ASC, ID ASC",
			$parent_id
		)
	);
	$fields = array();
	foreach ( (array) $rows as $row ) {
		$settings = maybe_unserialize( $row->post_content );
		$settings = is_array( $settings ) ? $settings : array();
		$acf_field = array_merge(
			$settings,
			array(
				'key'   => $row->post_name,
				'label' => $row->post_title,
				'name'  => $row->post_excerpt,
			)
		);
		// Sub fields are child posts; flexible layouts live in settings.
		$children = weblock_cf_acf_db_fields( $row->ID );
		if ( $children && 'flexible_content' !== ( isset( $settings['type'] ) ? $settings['type'] : '' ) ) {
			$acf_field['sub_fields'] = array();
			foreach ( $children as $child ) {
				$acf_field['sub_fields'][] = $child;
			}
			$fields[] = weblock_cf_convert_acf_field( array_merge( $acf_field, array( 'sub_fields' => array() ) ) );
			$fields[ count( $fields ) - 1 ]['sub_fields'] = $children;
			continue;
		}
		if ( 'flexible_content' === ( isset( $settings['type'] ) ? $settings['type'] : '' ) && ! empty( $settings['layouts'] ) ) {
			// Layout sub fields are child posts keyed by parent_layout.
			$layouts = array();
			foreach ( (array) $settings['layouts'] as $layout ) {
				$layout_subs = array();
				foreach ( $children as $child ) {
					// Children carry no layout marker after conversion;
					// fall back to settings sub_fields if present.
					$layout_subs[] = $child;
				}
				$layouts[] = array(
					'key'        => isset( $layout['key'] ) ? $layout['key'] : '',
					'name'       => isset( $layout['name'] ) ? $layout['name'] : '',
					'label'      => isset( $layout['label'] ) ? $layout['label'] : '',
					'sub_fields' => isset( $layout['sub_fields'] ) && is_array( $layout['sub_fields'] )
						? array_map( 'weblock_cf_convert_acf_field', $layout['sub_fields'] )
						: $layout_subs,
				);
			}
			$converted            = weblock_cf_convert_acf_field( $acf_field );
			$converted['layouts'] = $layouts;
			$fields[]             = $converted;
			continue;
		}
		$fields[] = weblock_cf_convert_acf_field( $acf_field );
	}
	return $fields;
}

/**
 * Any ACF internal posts of a type, read straight from the posts
 * table so it works even while ACF itself is inactive.
 *
 * @param string $post_type acf-field-group|acf-post-type|acf-taxonomy|acf-ui-options-page.
 * @return array Row objects (ID, post_title, post_name, post_status, post_content).
 */
function weblock_cf_acf_db_posts( $post_type ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_title, post_name, post_status, post_content FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID ASC",
			$post_type
		)
	);
	return is_array( $rows ) ? $rows : array();
}

/**
 * Whether an ACF internal item is active. ACF stores the flag both
 * in the post status (acf-disabled) and in the settings array.
 *
 * @param object $row DB row.
 * @param array  $settings Unserialised settings.
 * @return bool
 */
function weblock_cf_acf_item_active( $row, $settings ) {
	if ( isset( $row->post_status ) && 'acf-disabled' === $row->post_status ) {
		return false;
	}
	if ( isset( $settings['active'] ) && ! $settings['active'] ) {
		return false;
	}
	return true;
}

/**
 * ACF boolean-ish value to our tri-state string ('', '1', '0').
 * Missing key returns '' (unset = default behaviour).
 *
 * @param array  $item Source item.
 * @param string $key  Key name.
 * @return string
 */
function weblock_cf_acf_tri( $item, $key ) {
	if ( ! array_key_exists( $key, $item ) || '' === $item[ $key ] || null === $item[ $key ] ) {
		return '';
	}
	return ! empty( $item[ $key ] ) ? '1' : '0';
}

/**
 * ACF boolean-ish value to 1/0 with a default for missing keys.
 *
 * @param array  $item    Source item.
 * @param string $key     Key name.
 * @param int    $default Default when missing.
 * @return int
 */
function weblock_cf_acf_bool( $item, $key, $default = 0 ) {
	if ( ! array_key_exists( $key, $item ) || '' === $item[ $key ] || null === $item[ $key ] ) {
		return $default;
	}
	return ! empty( $item[ $key ] ) ? 1 : 0;
}

/**
 * Filter an ACF labels array down to the label keys we store,
 * dropping empty values.
 *
 * @param mixed $labels Raw labels.
 * @param array $allowed Allowed keys (key => caption map).
 * @return array
 */
function weblock_cf_acf_labels( $labels, $allowed ) {
	$out = array();
	if ( ! is_array( $labels ) ) {
		return $out;
	}
	foreach ( $labels as $key => $value ) {
		if ( isset( $allowed[ $key ] ) && is_scalar( $value ) && '' !== trim( (string) $value ) ) {
			$out[ $key ] = (string) $value;
		}
	}
	return $out;
}

/**
 * Convert an ACF post type definition (JSON export shape or the
 * unserialised content of an acf-post-type post) to our stored
 * post type entry. Returns null when no slug can be determined.
 *
 * ACF shape: { key: "post_type_...", title, post_type: "slug",
 * labels: {name, singular_name, ...}, public, has_archive (bool or
 * archive slug string), rewrite: {slug, with_front, feeds, pages} |
 * string | bool, query_var: bool | string, supports: [...], ... }
 *
 * @param array $item ACF post type.
 * @return array|null
 */
function weblock_cf_convert_acf_post_type( $item ) {
	$slug = '';
	foreach ( array( 'post_type', 'slug' ) as $slug_key ) {
		if ( ! empty( $item[ $slug_key ] ) && is_string( $item[ $slug_key ] ) ) {
			$slug = sanitize_key( $item[ $slug_key ] );
			break;
		}
	}
	if ( '' === $slug && isset( $item['key'] ) && 0 === strpos( (string) $item['key'], 'post_type_' ) && ! empty( $item['name'] ) ) {
		$slug = sanitize_key( (string) $item['name'] );
	}
	if ( '' === $slug ) {
		return null;
	}
	$labels   = weblock_cf_acf_labels( isset( $item['labels'] ) ? $item['labels'] : array(), weblock_cf_post_type_label_keys() );
	$label    = isset( $labels['name'] ) ? $labels['name'] : ( isset( $item['title'] ) ? (string) $item['title'] : $slug );
	$singular = isset( $labels['singular_name'] ) ? $labels['singular_name'] : ( isset( $item['singular'] ) ? (string) $item['singular'] : '' );

	$has_archive  = weblock_cf_acf_bool( $item, 'has_archive', 0 );
	$archive_slug = '';
	if ( isset( $item['has_archive'] ) && is_string( $item['has_archive'] ) && ! in_array( $item['has_archive'], array( '', '0', '1', 'true', 'false' ), true ) ) {
		$has_archive  = 1;
		$archive_slug = sanitize_title( $item['has_archive'] );
	}
	if ( ! $archive_slug && ! empty( $item['archive_slug'] ) ) {
		$archive_slug = sanitize_title( (string) $item['archive_slug'] );
	}

	$rewrite_slug = '';
	$rw_front     = '';
	$rw_feeds     = '';
	$rw_pages     = '';
	if ( isset( $item['rewrite'] ) ) {
		if ( is_array( $item['rewrite'] ) ) {
			$rewrite_slug = isset( $item['rewrite']['slug'] ) ? sanitize_title( (string) $item['rewrite']['slug'] ) : '';
			$rw_front     = weblock_cf_acf_tri( $item['rewrite'], 'with_front' );
			$rw_feeds     = weblock_cf_acf_tri( $item['rewrite'], 'feeds' );
			$rw_pages     = weblock_cf_acf_tri( $item['rewrite'], 'pages' );
		} elseif ( is_string( $item['rewrite'] ) && '' !== $item['rewrite'] ) {
			$rewrite_slug = sanitize_title( $item['rewrite'] );
		}
	}
	if ( ! $rewrite_slug && ! empty( $item['rewrite_slug'] ) ) {
		$rewrite_slug = sanitize_title( (string) $item['rewrite_slug'] );
	}

	$query_var        = '';
	$query_var_custom = '';
	if ( isset( $item['query_var'] ) ) {
		if ( is_string( $item['query_var'] ) && ! in_array( $item['query_var'], array( '0', '1', 'true', 'false' ), true ) ) {
			$query_var_custom = sanitize_key( $item['query_var'] );
		} else {
			$query_var = weblock_cf_acf_tri( $item, 'query_var' );
		}
	}
	if ( ! empty( $item['query_var_custom'] ) ) {
		$query_var_custom = sanitize_key( (string) $item['query_var_custom'] );
	}

	$show_in_menu = '';
	if ( isset( $item['show_in_menu'] ) ) {
		if ( is_string( $item['show_in_menu'] ) && '' !== $item['show_in_menu'] ) {
			$show_in_menu = sanitize_text_field( $item['show_in_menu'] );
		} elseif ( ! $item['show_in_menu'] ) {
			$show_in_menu = '0';
		}
	}

	$supports = array();
	foreach ( (array) ( isset( $item['supports'] ) ? $item['supports'] : array() ) as $support ) {
		$supports[] = sanitize_key( (string) $support );
	}
	if ( ! $supports ) {
		$supports = array( 'title', 'editor', 'thumbnail' );
	}
	$taxonomies = array();
	foreach ( (array) ( isset( $item['taxonomies'] ) ? $item['taxonomies'] : array() ) as $tax ) {
		$taxonomies[] = sanitize_key( (string) $tax );
	}

	return array(
		'slug'                  => $slug,
		'label'                 => $label,
		'singular'              => $singular,
		'description'           => isset( $item['description'] ) ? (string) $item['description'] : '',
		'public'                => weblock_cf_acf_bool( $item, 'public', 1 ),
		'has_archive'           => $has_archive,
		'archive_slug'          => $archive_slug,
		'rewrite_slug'          => $rewrite_slug,
		'hierarchical'          => weblock_cf_acf_bool( $item, 'hierarchical', 0 ),
		'show_in_rest'          => weblock_cf_acf_bool( $item, 'show_in_rest', 1 ),
		'menu_icon'             => isset( $item['menu_icon'] ) && '' !== $item['menu_icon'] ? (string) $item['menu_icon'] : ( isset( $item['icon_url'] ) && '' !== $item['icon_url'] ? (string) $item['icon_url'] : 'dashicons-admin-post' ),
		'menu_position'         => isset( $item['menu_position'] ) && is_numeric( $item['menu_position'] ) ? (int) $item['menu_position'] : '',
		'supports'              => $supports,
		'taxonomies'            => $taxonomies,
		'show_ui'               => weblock_cf_acf_tri( $item, 'show_ui' ),
		'show_in_menu'          => $show_in_menu,
		'show_in_admin_bar'     => weblock_cf_acf_tri( $item, 'show_in_admin_bar' ),
		'exclude_from_search'   => weblock_cf_acf_tri( $item, 'exclude_from_search' ),
		'show_in_nav_menus'     => weblock_cf_acf_tri( $item, 'show_in_nav_menus' ),
		'can_export'            => weblock_cf_acf_tri( $item, 'can_export' ),
		'delete_with_user'      => weblock_cf_acf_tri( $item, 'delete_with_user' ),
		'query_var'             => $query_var,
		'query_var_custom'      => $query_var_custom,
		'rewrite_with_front'    => $rw_front,
		'rewrite_feeds'         => $rw_feeds,
		'rewrite_pages'         => $rw_pages,
		'capability_type'       => isset( $item['capability_type'] ) ? (string) $item['capability_type'] : '',
		'map_meta_cap'          => weblock_cf_acf_tri( $item, 'map_meta_cap' ),
		'rest_base'             => isset( $item['rest_base'] ) ? sanitize_key( (string) $item['rest_base'] ) : '',
		'rest_namespace'        => isset( $item['rest_namespace'] ) ? (string) $item['rest_namespace'] : '',
		'rest_controller_class' => isset( $item['rest_controller_class'] ) ? (string) $item['rest_controller_class'] : '',
		'labels'                => $labels,
	);
}

/**
 * Convert an ACF taxonomy definition to our stored taxonomy entry.
 * Returns null when no slug can be determined.
 *
 * ACF shape: { key: "taxonomy_...", title, taxonomy: "slug",
 * object_type: ["post", ...], labels: {...}, hierarchical,
 * show_admin_column, rewrite: {slug, with_front, hierarchical},
 * query_var, capabilities: {manage_terms, ...},
 * default_term: {name, slug} | string, meta_box_cb, ... }
 *
 * @param array $item ACF taxonomy.
 * @return array|null
 */
function weblock_cf_convert_acf_taxonomy( $item ) {
	$slug = '';
	foreach ( array( 'taxonomy', 'slug' ) as $slug_key ) {
		if ( ! empty( $item[ $slug_key ] ) && is_string( $item[ $slug_key ] ) ) {
			$slug = sanitize_key( $item[ $slug_key ] );
			break;
		}
	}
	if ( '' === $slug ) {
		return null;
	}
	$labels   = weblock_cf_acf_labels( isset( $item['labels'] ) ? $item['labels'] : array(), weblock_cf_taxonomy_label_keys() );
	$label    = isset( $labels['name'] ) ? $labels['name'] : ( isset( $item['title'] ) ? (string) $item['title'] : $slug );
	$singular = isset( $labels['singular_name'] ) ? $labels['singular_name'] : ( isset( $item['singular'] ) ? (string) $item['singular'] : '' );

	$objects = array();
	foreach ( (array) ( isset( $item['object_type'] ) ? $item['object_type'] : ( isset( $item['object_types'] ) ? $item['object_types'] : array() ) ) as $object ) {
		$objects[] = sanitize_key( (string) $object );
	}
	if ( ! $objects ) {
		$objects = array( 'post' );
	}

	$rewrite_slug = '';
	$rw_front     = '';
	$rw_hier      = '';
	if ( isset( $item['rewrite'] ) ) {
		if ( is_array( $item['rewrite'] ) ) {
			$rewrite_slug = isset( $item['rewrite']['slug'] ) ? sanitize_title( (string) $item['rewrite']['slug'] ) : '';
			$rw_front     = weblock_cf_acf_tri( $item['rewrite'], 'with_front' );
			$rw_hier      = weblock_cf_acf_tri( $item['rewrite'], 'hierarchical' );
		} elseif ( is_string( $item['rewrite'] ) && '' !== $item['rewrite'] ) {
			$rewrite_slug = sanitize_title( $item['rewrite'] );
		}
	}
	if ( ! $rewrite_slug && ! empty( $item['rewrite_slug'] ) ) {
		$rewrite_slug = sanitize_title( (string) $item['rewrite_slug'] );
	}

	$query_var        = '';
	$query_var_custom = '';
	if ( isset( $item['query_var'] ) ) {
		if ( is_string( $item['query_var'] ) && ! in_array( $item['query_var'], array( '0', '1', 'true', 'false' ), true ) ) {
			$query_var_custom = sanitize_key( $item['query_var'] );
		} else {
			$query_var = weblock_cf_acf_tri( $item, 'query_var' );
		}
	}
	if ( ! empty( $item['query_var_custom'] ) ) {
		$query_var_custom = sanitize_key( (string) $item['query_var_custom'] );
	}

	$default_name = '';
	$default_slug = '';
	if ( isset( $item['default_term'] ) ) {
		if ( is_array( $item['default_term'] ) ) {
			$default_name = isset( $item['default_term']['name'] ) ? (string) $item['default_term']['name'] : '';
			$default_slug = isset( $item['default_term']['slug'] ) ? sanitize_title( (string) $item['default_term']['slug'] ) : '';
		} elseif ( is_string( $item['default_term'] ) ) {
			$default_name = $item['default_term'];
		}
	}
	if ( ! $default_name && ! empty( $item['default_term_name'] ) ) {
		$default_name = (string) $item['default_term_name'];
		$default_slug = ! empty( $item['default_term_slug'] ) ? sanitize_title( (string) $item['default_term_slug'] ) : '';
	}

	$meta_box = isset( $item['meta_box'] ) && in_array( $item['meta_box'], array( '', 'categories', 'tags', 'none' ), true ) ? $item['meta_box'] : '';
	if ( isset( $item['meta_box_cb'] ) ) {
		if ( 'post_categories_meta_box' === $item['meta_box_cb'] ) {
			$meta_box = 'categories';
		} elseif ( 'post_tags_meta_box' === $item['meta_box_cb'] ) {
			$meta_box = 'tags';
		} elseif ( false === $item['meta_box_cb'] || '' === $item['meta_box_cb'] ) {
			$meta_box = 'none';
		}
	}

	$caps = isset( $item['capabilities'] ) && is_array( $item['capabilities'] ) ? $item['capabilities'] : array();

	return array(
		'slug'                  => $slug,
		'label'                 => $label,
		'singular'              => $singular,
		'description'           => isset( $item['description'] ) ? (string) $item['description'] : '',
		'object_types'          => $objects,
		'public'                => weblock_cf_acf_bool( $item, 'public', 1 ),
		'hierarchical'          => weblock_cf_acf_bool( $item, 'hierarchical', 0 ),
		'show_in_rest'          => weblock_cf_acf_bool( $item, 'show_in_rest', 1 ),
		'rewrite_slug'          => $rewrite_slug,
		'show_admin_column'     => weblock_cf_acf_bool( $item, 'show_admin_column', 1 ),
		'show_in_nav_menus'     => weblock_cf_acf_tri( $item, 'show_in_nav_menus' ),
		'show_tagcloud'         => weblock_cf_acf_tri( $item, 'show_tagcloud' ),
		'show_in_quick_edit'    => weblock_cf_acf_tri( $item, 'show_in_quick_edit' ),
		'query_var'             => $query_var,
		'query_var_custom'      => $query_var_custom,
		'rewrite_with_front'    => $rw_front,
		'rewrite_hierarchical'  => $rw_hier,
		'rest_base'             => isset( $item['rest_base'] ) ? sanitize_key( (string) $item['rest_base'] ) : '',
		'rest_namespace'        => isset( $item['rest_namespace'] ) ? (string) $item['rest_namespace'] : '',
		'rest_controller_class' => isset( $item['rest_controller_class'] ) ? (string) $item['rest_controller_class'] : '',
		'default_term_name'     => $default_name,
		'default_term_slug'     => $default_slug,
		'meta_box'              => $meta_box,
		'cap_manage_terms'      => isset( $caps['manage_terms'] ) ? (string) $caps['manage_terms'] : ( isset( $item['cap_manage_terms'] ) ? (string) $item['cap_manage_terms'] : '' ),
		'cap_edit_terms'        => isset( $caps['edit_terms'] ) ? (string) $caps['edit_terms'] : ( isset( $item['cap_edit_terms'] ) ? (string) $item['cap_edit_terms'] : '' ),
		'cap_delete_terms'      => isset( $caps['delete_terms'] ) ? (string) $caps['delete_terms'] : ( isset( $item['cap_delete_terms'] ) ? (string) $item['cap_delete_terms'] : '' ),
		'cap_assign_terms'      => isset( $caps['assign_terms'] ) ? (string) $caps['assign_terms'] : ( isset( $item['cap_assign_terms'] ) ? (string) $item['cap_assign_terms'] : '' ),
		'labels'                => $labels,
	);
}

/**
 * Convert an ACF UI options page definition to our settings page
 * entry. Returns null when no menu slug can be determined.
 *
 * ACF shape: { key: "ui_options_page_...", title / page_title,
 * menu_slug, menu_title, parent_slug, capability, position,
 * icon_url / menu_icon, update_button, updated_message, post_id }.
 * Note: a custom ACF post_id has no equivalent here — values are
 * always stored under "option" — the page itself is still imported.
 *
 * @param array $item ACF options page.
 * @return array|null
 */
function weblock_cf_convert_acf_options_page( $item ) {
	$slug = '';
	foreach ( array( 'menu_slug', 'slug' ) as $slug_key ) {
		if ( ! empty( $item[ $slug_key ] ) && is_string( $item[ $slug_key ] ) ) {
			$slug = sanitize_title( $item[ $slug_key ] );
			break;
		}
	}
	if ( '' === $slug ) {
		return null;
	}
	$title = isset( $item['title'] ) && '' !== $item['title'] ? (string) $item['title'] : ( isset( $item['page_title'] ) ? (string) $item['page_title'] : $slug );
	return array(
		'slug'            => $slug,
		'title'           => $title,
		'menu_title'      => isset( $item['menu_title'] ) && '' !== $item['menu_title'] ? (string) $item['menu_title'] : $title,
		'capability'      => isset( $item['capability'] ) && '' !== $item['capability'] ? (string) $item['capability'] : 'manage_options',
		'menu_icon'       => isset( $item['menu_icon'] ) && '' !== $item['menu_icon'] ? (string) $item['menu_icon'] : ( isset( $item['icon_url'] ) && '' !== $item['icon_url'] ? (string) $item['icon_url'] : 'dashicons-admin-settings' ),
		'position'        => isset( $item['position'] ) && is_numeric( $item['position'] ) ? (int) $item['position'] : '',
		'parent_slug'     => isset( $item['parent_slug'] ) ? (string) $item['parent_slug'] : '',
		'update_button'   => isset( $item['update_button'] ) ? (string) $item['update_button'] : '',
		'updated_message' => isset( $item['updated_message'] ) ? (string) $item['updated_message'] : '',
	);
}

/**
 * Upsert a post type definition (keyed by slug). Returns
 * 'registered' or 'skipped' (invalid slug, reserved slug, or the
 * slug is already registered by WordPress / another plugin and is
 * not one of ours).
 *
 * @param array $entry Our post type entry shape.
 * @return string
 */
function weblock_cf_save_post_type_definition( $entry ) {
	$slug = isset( $entry['slug'] ) ? sanitize_key( $entry['slug'] ) : '';
	if ( '' === $slug || strlen( $slug ) > 20 ) {
		return 'skipped';
	}
	$reserved = array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wb_field_group' );
	if ( in_array( $slug, $reserved, true ) ) {
		return 'skipped';
	}
	$types  = weblock_cf_post_types();
	$is_own = false;
	foreach ( $types as $type ) {
		if ( isset( $type['slug'] ) && $type['slug'] === $slug ) {
			$is_own = true;
			break;
		}
	}
	if ( ! $is_own && function_exists( 'post_type_exists' ) && post_type_exists( $slug ) ) {
		return 'skipped';
	}
	$entry['slug'] = $slug;
	$found         = false;
	foreach ( $types as $i => $type ) {
		if ( isset( $type['slug'] ) && $type['slug'] === $slug ) {
			$types[ $i ] = $entry;
			$found       = true;
		}
	}
	if ( ! $found ) {
		$types[] = $entry;
	}
	update_option( 'wbcf_post_types', array_values( $types ) );
	if ( function_exists( 'flush_rewrite_rules' ) ) {
		flush_rewrite_rules();
	}
	return 'registered';
}

/**
 * Upsert a taxonomy definition (keyed by slug).
 *
 * @param array $entry Our taxonomy entry shape.
 * @return string 'registered' or 'skipped'.
 */
function weblock_cf_save_taxonomy_definition( $entry ) {
	$slug = isset( $entry['slug'] ) ? sanitize_key( $entry['slug'] ) : '';
	if ( '' === $slug || strlen( $slug ) > 32 ) {
		return 'skipped';
	}
	$taxes  = weblock_cf_taxonomies();
	$is_own = false;
	foreach ( $taxes as $tax ) {
		if ( isset( $tax['slug'] ) && $tax['slug'] === $slug ) {
			$is_own = true;
			break;
		}
	}
	if ( ! $is_own && function_exists( 'taxonomy_exists' ) && taxonomy_exists( $slug ) ) {
		return 'skipped';
	}
	$entry['slug'] = $slug;
	$found         = false;
	foreach ( $taxes as $i => $tax ) {
		if ( isset( $tax['slug'] ) && $tax['slug'] === $slug ) {
			$taxes[ $i ] = $entry;
			$found       = true;
		}
	}
	if ( ! $found ) {
		$taxes[] = $entry;
	}
	update_option( 'wbcf_taxonomies', array_values( $taxes ) );
	if ( function_exists( 'flush_rewrite_rules' ) ) {
		flush_rewrite_rules();
	}
	return 'registered';
}

/**
 * Upsert a settings page definition (keyed by slug).
 *
 * @param array $entry Our options page entry shape.
 * @return string 'registered' or 'skipped'.
 */
function weblock_cf_save_options_page_definition( $entry ) {
	$slug = isset( $entry['slug'] ) ? sanitize_title( $entry['slug'] ) : '';
	if ( '' === $slug ) {
		return 'skipped';
	}
	$entry['slug'] = $slug;
	$pages         = weblock_cf_options_pages();
	$found         = false;
	foreach ( $pages as $i => $page ) {
		if ( isset( $page['slug'] ) && $page['slug'] === $slug ) {
			$pages[ $i ] = $entry;
			$found       = true;
		}
	}
	if ( ! $found ) {
		$pages[] = $entry;
	}
	update_option( 'wbcf_options_pages', array_values( $pages ) );
	return 'registered';
}

/**
 * Classify one item of an import file.
 *
 * ACF 6.x export JSON is a flat list mixing all four kinds; the
 * kind is determined by the identifying key, falling back to the
 * ACF key prefix (group_ / post_type_ / taxonomy_ /
 * ui_options_page_). Anything else is 'unknown' and is reported
 * as out of scope instead of being guessed at.
 *
 * @param mixed $item One item.
 * @return string group|post_type|taxonomy|options_page|block_json|unknown
 */
function weblock_cf_classify_import_item( $item ) {
	if ( ! is_array( $item ) ) {
		return 'unknown';
	}
	// ACF Blocks definition (block.json shape, 0.0.15): a namespaced
	// "name" plus a title, and an "acf" key (or the block.json
	// "$schema" / "apiVersion" markers). It carries no fields; the
	// fields live in the field group whose location targets it.
	if ( isset( $item['name'] ) && is_string( $item['name'] ) && false !== strpos( $item['name'], '/' )
		&& isset( $item['title'] )
		&& ( isset( $item['acf'] ) || isset( $item['$schema'] ) || isset( $item['apiVersion'] ) ) ) {
		return 'block_json';
	}
	if ( isset( $item['fields'] ) && is_array( $item['fields'] ) ) {
		return 'group';
	}
	if ( ! empty( $item['post_type'] ) && is_string( $item['post_type'] ) ) {
		return 'post_type';
	}
	if ( ! empty( $item['taxonomy'] ) && is_string( $item['taxonomy'] ) ) {
		return 'taxonomy';
	}
	if ( ! empty( $item['menu_slug'] ) && is_string( $item['menu_slug'] ) ) {
		return 'options_page';
	}
	$key = isset( $item['key'] ) ? (string) $item['key'] : '';
	if ( 0 === strpos( $key, 'group_' ) ) {
		return 'group';
	}
	if ( 0 === strpos( $key, 'post_type_' ) ) {
		return 'post_type';
	}
	if ( 0 === strpos( $key, 'taxonomy_' ) ) {
		return 'taxonomy';
	}
	if ( 0 === strpos( $key, 'ui_options_page_' ) ) {
		return 'options_page';
	}
	if ( isset( $item['object_type'] ) && isset( $item['labels'] ) ) {
		return 'taxonomy';
	}
	return 'unknown';
}

/**
 * Normalise decoded import JSON into a flat list of items.
 * Accepts: a single item object, a flat list (ACF export), a map
 * keyed by item key, or a container object with per-kind lists
 * (field_groups / post_types / taxonomies / options_pages).
 *
 * @param mixed $data Decoded JSON.
 * @return array List of items.
 */
function weblock_cf_normalize_import_data( $data ) {
	if ( ! is_array( $data ) ) {
		return array();
	}
	if ( 'unknown' !== weblock_cf_classify_import_item( $data ) ) {
		return array( $data );
	}
	$containers = array( 'field_groups', 'post_types', 'taxonomies', 'options_pages', 'ui_options_pages', 'items' );
	$found      = false;
	$out        = array();
	foreach ( $containers as $container ) {
		if ( isset( $data[ $container ] ) && is_array( $data[ $container ] ) ) {
			$found = true;
			foreach ( $data[ $container ] as $item ) {
				$out[] = $item;
			}
		}
	}
	if ( $found ) {
		return $out;
	}
	// Sequential list, or a map keyed by item key: both flatten the
	// same way.
	return array_values( $data );
}

/**
 * Empty import report.
 *
 * @return array
 */
function weblock_cf_import_report_empty() {
	return array(
		'group'          => array( 'registered' => 0, 'skipped' => 0 ),
		'post_type'      => array( 'registered' => 0, 'skipped' => 0 ),
		'taxonomy'       => array( 'registered' => 0, 'skipped' => 0 ),
		'options_page'   => array( 'registered' => 0, 'skipped' => 0 ),
		'block'          => array( 'registered' => 0, 'skipped' => 0 ),
		'unsupported'    => 0,
		'dropped_rules'  => 0,
		'dropped_params' => array(),
	);
}

/**
 * Import a list of items (any mix of the four kinds). Returns the
 * per-kind report: registered / skipped counts plus the number of
 * items whose format could not be identified (対象外).
 *
 * @param array $items Items.
 * @return array Report.
 */
function weblock_cf_import_items( $items ) {
	$report = weblock_cf_import_report_empty();
	// Block definitions (block.json) are applied AFTER the field
	// groups, because a definition attaches to the group whose
	// location targets it.
	$block_defs = array();
	$rest       = array();
	foreach ( (array) $items as $item ) {
		if ( 'block_json' === weblock_cf_classify_import_item( $item ) ) {
			$converted = weblock_cf_convert_acf_block_json( $item );
			if ( $converted ) {
				$block_defs[] = $converted;
			} else {
				$report['block']['skipped']++;
			}
			continue;
		}
		$rest[] = $item;
	}
	foreach ( $rest as $item ) {
		$kind = weblock_cf_classify_import_item( $item );
		switch ( $kind ) {
			case 'group':
				if ( isset( $item['active'] ) && ! $item['active'] ) {
					// Inactive groups are still imported (as drafts),
					// matching the pre-0.0.13 behaviour.
				}
				$dropped = array();
				$id      = weblock_cf_import_acf_group_array( $item, 0, $dropped );
				foreach ( $dropped as $param => $count ) {
					$report['dropped_rules'] += $count;
					$report['dropped_params'][ $param ] = isset( $report['dropped_params'][ $param ] ) ? $report['dropped_params'][ $param ] + $count : $count;
				}
				$report['group'][ $id ? 'registered' : 'skipped' ]++;
				break;
			case 'post_type':
				if ( isset( $item['active'] ) && ! $item['active'] ) {
					$report['post_type']['skipped']++;
					break;
				}
				$entry = weblock_cf_convert_acf_post_type( $item );
				if ( ! $entry ) {
					$report['post_type']['skipped']++;
					break;
				}
				$report['post_type'][ weblock_cf_save_post_type_definition( $entry ) ]++;
				break;
			case 'taxonomy':
				if ( isset( $item['active'] ) && ! $item['active'] ) {
					$report['taxonomy']['skipped']++;
					break;
				}
				$entry = weblock_cf_convert_acf_taxonomy( $item );
				if ( ! $entry ) {
					$report['taxonomy']['skipped']++;
					break;
				}
				$report['taxonomy'][ weblock_cf_save_taxonomy_definition( $entry ) ]++;
				break;
			case 'options_page':
				if ( isset( $item['active'] ) && ! $item['active'] ) {
					$report['options_page']['skipped']++;
					break;
				}
				$entry = weblock_cf_convert_acf_options_page( $item );
				if ( ! $entry ) {
					$report['options_page']['skipped']++;
					break;
				}
				$report['options_page'][ weblock_cf_save_options_page_definition( $entry ) ]++;
				break;
			default:
				$report['unsupported']++;
				break;
		}
	}
	foreach ( $block_defs as $block_def ) {
		$report['block'][ weblock_cf_apply_imported_block( $block_def ) ? 'registered' : 'skipped' ]++;
	}
	return $report;
}

/**
 * Import decoded JSON data (any supported top-level shape).
 *
 * @param mixed $data Decoded JSON.
 * @return array Report.
 */
function weblock_cf_import_json_data( $data ) {
	return weblock_cf_import_items( weblock_cf_normalize_import_data( $data ) );
}

/**
 * Human-readable one-line summary of an import report.
 *
 * @param array $report Report from weblock_cf_import_items().
 * @return string
 */
function weblock_cf_import_report_summary( $report ) {
	$labels = array(
		'group'        => __( 'フィールドグループ', 'weblock-custom-fields' ),
		'post_type'    => __( '投稿タイプ', 'weblock-custom-fields' ),
		'taxonomy'     => __( 'タクソノミー', 'weblock-custom-fields' ),
		'options_page' => __( '設定ページ', 'weblock-custom-fields' ),
		'block'        => __( 'ブロック', 'weblock-custom-fields' ),
	);
	$parts  = array();
	foreach ( $labels as $kind => $label ) {
		if ( 'block' === $kind && empty( $report['block']['registered'] ) && empty( $report['block']['skipped'] ) ) {
			// Only mention blocks when the file actually carried
			// block definitions (pre-0.0.15 reports stay unchanged).
			continue;
		}
		$counts = isset( $report[ $kind ] ) ? $report[ $kind ] : array( 'registered' => 0, 'skipped' => 0 );
		$parts[] = sprintf(
			/* translators: 1: kind label, 2: registered count, 3: skipped count. */
			__( '%1$s: 登録 %2$d 件 / スキップ %3$d 件', 'weblock-custom-fields' ),
			$label,
			(int) $counts['registered'],
			(int) $counts['skipped']
		);
	}
	if ( ! empty( $report['unsupported'] ) ) {
		$parts[] = sprintf(
			/* translators: %d: count of unrecognised items. */
			__( '対象外（形式を判別できない項目）: %d 件', 'weblock-custom-fields' ),
			(int) $report['unsupported']
		);
	}
	if ( ! empty( $report['dropped_rules'] ) ) {
		$parts[] = sprintf(
			/* translators: 1: count of unconverted location rules, 2: their param names. */
			__( '表示条件ルール %1$d 件は未対応のため変換されませんでした（%2$s）', 'weblock-custom-fields' ),
			(int) $report['dropped_rules'],
			implode( ', ', array_keys( (array) $report['dropped_params'] ) )
		);
	}
	return implode( '、', $parts );
}

/**
 * Stash an import report for display on the tools page.
 *
 * @param string $summary Summary text.
 */
function weblock_cf_stash_import_report( $summary ) {
	if ( function_exists( 'set_transient' ) ) {
		set_transient( 'wbcf_import_report_' . get_current_user_id(), $summary, 5 * MINUTE_IN_SECONDS );
	}
}

/**
 * Import one ACF field group DB row (acf-field-group post).
 * Shared by the per-item DB import and the bulk migration.
 *
 * Idempotent: a group already imported under the same key
 * (the ACF post_name) is updated in place instead of being
 * duplicated, so re-running a migration is safe.
 *
 * @param object $row     DB row (ID, post_title, post_name,
 *                        post_status, post_content).
 * @param array  $dropped Optional, by reference: unconvertible
 *                        location rules (param => count).
 * @return int Imported group ID (0 on failure).
 */
function weblock_cf_import_acf_db_group_row( $row, &$dropped = null ) {
	$settings        = maybe_unserialize( $row->post_content );
	$settings        = is_array( $settings ) ? $settings : array();
	$db_position_map = array( 'acf_after_title' => 'after_title' );
	$db_position     = isset( $settings['position'] ) ? (string) $settings['position'] : 'normal';
	$dropped_local   = array();
	$existing        = weblock_cf_find_group_by_key( $row->post_name );
	$new_id          = weblock_cf_save_group(
		array(
			'title'    => $row->post_title,
			'key'      => $row->post_name,
			'active'   => weblock_cf_acf_item_active( $row, $settings ),
			'fields'   => weblock_cf_acf_db_fields( $row->ID ),
			'location' => weblock_cf_convert_acf_location( isset( $settings['location'] ) ? $settings['location'] : array(), $dropped_local ),
			'settings' => array(
				'position'              => isset( $db_position_map[ $db_position ] ) ? $db_position_map[ $db_position ] : $db_position,
				'style'                 => isset( $settings['style'] ) ? $settings['style'] : 'default',
				'label_placement'       => isset( $settings['label_placement'] ) ? $settings['label_placement'] : 'top',
				'instruction_placement' => isset( $settings['instruction_placement'] ) ? $settings['instruction_placement'] : 'label',
				'hide_on_screen'        => isset( $settings['hide_on_screen'] ) ? $settings['hide_on_screen'] : array(),
				'menu_order'            => isset( $settings['menu_order'] ) ? (int) $settings['menu_order'] : 0,
				'show_in_rest'          => isset( $settings['show_in_rest'] ) ? ( ! empty( $settings['show_in_rest'] ) ? 1 : 0 ) : 1,
			),
		),
		$existing ? (int) $existing['ID'] : 0
	);
	if ( null !== $dropped ) {
		$dropped = $dropped_local;
	}
	return (int) $new_id;
}

/**
 * Import one ACF definition DB row (post type / taxonomy /
 * options page). Shared by the per-item DB import and the bulk
 * migration. The save_*_definition() upserts key on the slug,
 * so re-running is idempotent.
 *
 * @param object $row  DB row.
 * @param string $kind post_type|taxonomy|options_page.
 * @return string 'registered', 'skipped' (inactive, or the slug
 *                could not be taken over) or 'failed' (the
 *                definition could not be converted at all).
 */
function weblock_cf_import_acf_db_definition_row( $row, $kind ) {
	$settings = maybe_unserialize( $row->post_content );
	$settings = is_array( $settings ) ? $settings : array();
	if ( ! weblock_cf_acf_item_active( $row, $settings ) ) {
		return 'skipped';
	}
	if ( 'post_type' === $kind ) {
		if ( empty( $settings['labels']['name'] ) && $row->post_title ) {
			$settings['labels']['name'] = $row->post_title;
		}
		$entry = weblock_cf_convert_acf_post_type( $settings );
		return $entry ? weblock_cf_save_post_type_definition( $entry ) : 'failed';
	}
	if ( 'taxonomy' === $kind ) {
		if ( empty( $settings['labels']['name'] ) && $row->post_title ) {
			$settings['labels']['name'] = $row->post_title;
		}
		$entry = weblock_cf_convert_acf_taxonomy( $settings );
		return $entry ? weblock_cf_save_taxonomy_definition( $entry ) : 'failed';
	}
	// options_page.
	if ( empty( $settings['title'] ) && $row->post_title ) {
		$settings['title'] = $row->post_title;
	}
	$entry = weblock_cf_convert_acf_options_page( $settings );
	return $entry ? weblock_cf_save_options_page_definition( $entry ) : 'failed';
}

/**
 * Collect every field key used by a list of fields (recursive:
 * sub fields and flexible content layout sub fields).
 *
 * @param array $fields Fields.
 * @param array $keys   By reference: key => true.
 */
function weblock_cf_collect_field_keys( $fields, &$keys ) {
	foreach ( (array) $fields as $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}
		if ( ! empty( $field['key'] ) ) {
			$keys[ (string) $field['key'] ] = true;
		}
		if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
			weblock_cf_collect_field_keys( $field['sub_fields'], $keys );
		}
		if ( ! empty( $field['layouts'] ) && is_array( $field['layouts'] ) ) {
			foreach ( $field['layouts'] as $layout ) {
				if ( ! is_array( $layout ) ) {
					continue;
				}
				if ( ! empty( $layout['key'] ) ) {
					$keys[ (string) $layout['key'] ] = true;
				}
				if ( ! empty( $layout['sub_fields'] ) && is_array( $layout['sub_fields'] ) ) {
					weblock_cf_collect_field_keys( $layout['sub_fields'], $keys );
				}
			}
		}
	}
}

/**
 * Reference-key integrity check: ACF stores a reference row in
 * postmeta for every field value (meta_key "_<field name>" with
 * the field key "field_..." as its value). After a migration,
 * every referenced key should exist in an imported field
 * definition; the ones that do not are leftovers of fields
 * whose definitions were not migrated (or were deleted).
 *
 * @return array { referenced: int, orphan_count: int,
 *                 orphans: string[] (first 20, sorted) }
 */
function weblock_cf_reference_key_check() {
	global $wpdb;
	$known = array();
	foreach ( weblock_cf_get_groups( false ) as $group ) {
		weblock_cf_collect_field_keys( isset( $group['fields'] ) ? $group['fields'] : array(), $known );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$referenced = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key LIKE %s AND meta_value LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name only.
			$wpdb->esc_like( '_' ) . '%',
			$wpdb->esc_like( 'field_' ) . '%'
		)
	);
	$orphans = array();
	foreach ( (array) $referenced as $key ) {
		$key = (string) $key;
		if ( ! isset( $known[ $key ] ) ) {
			$orphans[] = $key;
		}
	}
	sort( $orphans );
	return array(
		'referenced'   => count( (array) $referenced ),
		'orphan_count' => count( $orphans ),
		'orphans'      => array_slice( $orphans, 0, 20 ),
	);
}

/**
 * Bulk migration: import EVERY ACF definition stored in the DB
 * (field groups, post types, taxonomies, options pages) in one
 * pass, reusing the per-kind import helpers. Post types and
 * taxonomies land in the wbcf_post_types / wbcf_taxonomies
 * options, which the normal init flow registers from — so they
 * are live as soon as the import finishes.
 *
 * @return array Structured report: per-kind registered /
 *               skipped / failed counts with the skipped and
 *               failed item names, unconverted location rules,
 *               and the reference-key integrity check.
 */
function weblock_cf_migrate_acf_db_all() {
	$report = array(
		'kinds'          => array(),
		'dropped_rules'  => 0,
		'dropped_params' => array(),
		'ref_check'      => array(
			'referenced'   => 0,
			'orphan_count' => 0,
			'orphans'      => array(),
		),
	);
	foreach ( array( 'group', 'post_type', 'taxonomy', 'options_page' ) as $kind ) {
		$report['kinds'][ $kind ] = array(
			'registered'    => 0,
			'skipped'       => 0,
			'failed'        => 0,
			'skipped_names' => array(),
			'failed_names'  => array(),
		);
	}
	foreach ( weblock_cf_acf_db_groups() as $row ) {
		$dropped = array();
		$id      = weblock_cf_import_acf_db_group_row( $row, $dropped );
		$name    = '' !== $row->post_title ? $row->post_title : $row->post_name;
		if ( $id ) {
			$report['kinds']['group']['registered']++;
		} else {
			$report['kinds']['group']['failed']++;
			$report['kinds']['group']['failed_names'][] = $name;
		}
		foreach ( $dropped as $param => $count ) {
			$report['dropped_rules'] += $count;
			$report['dropped_params'][ $param ] = isset( $report['dropped_params'][ $param ] ) ? $report['dropped_params'][ $param ] + $count : $count;
		}
	}
	$definition_posts = array(
		'post_type'    => 'acf-post-type',
		'taxonomy'     => 'acf-taxonomy',
		'options_page' => 'acf-ui-options-page',
	);
	foreach ( $definition_posts as $kind => $acf_post_type ) {
		foreach ( weblock_cf_acf_db_posts( $acf_post_type ) as $row ) {
			$result = weblock_cf_import_acf_db_definition_row( $row, $kind );
			$name   = '' !== $row->post_title ? $row->post_title : $row->post_name;
			$report['kinds'][ $kind ][ $result ]++;
			if ( 'skipped' === $result ) {
				$report['kinds'][ $kind ]['skipped_names'][] = $name;
			} elseif ( 'failed' === $result ) {
				$report['kinds'][ $kind ]['failed_names'][] = $name;
			}
		}
	}
	$report['ref_check'] = weblock_cf_reference_key_check();
	return $report;
}

/**
 * Render the bulk migration report stashed by the handler.
 *
 * @param array $report Report from weblock_cf_migrate_acf_db_all().
 */
function weblock_cf_render_bulk_report( $report ) {
	$labels = array(
		'group'        => __( 'フィールドグループ', 'weblock-custom-fields' ),
		'post_type'    => __( '投稿タイプ', 'weblock-custom-fields' ),
		'taxonomy'     => __( 'タクソノミー', 'weblock-custom-fields' ),
		'options_page' => __( '設定ページ', 'weblock-custom-fields' ),
	);
	?>
	<div class="wb-ui-card">
		<div class="wb-ui-card__head"><h2 class="wb-ui-card__title"><?php esc_html_e( '一括移行レポート', 'weblock-custom-fields' ); ?></h2></div>
		<?php foreach ( $labels as $kind => $label ) : ?>
			<?php $counts = isset( $report['kinds'][ $kind ] ) ? $report['kinds'][ $kind ] : array( 'registered' => 0, 'skipped' => 0, 'failed' => 0, 'skipped_names' => array(), 'failed_names' => array() ); ?>
			<p>
				<?php
				printf(
					/* translators: 1: kind label, 2: registered count, 3: skipped count, 4: failed count. */
					esc_html__( '%1$s: 登録 %2$d 件 / スキップ %3$d 件 / 変換不可 %4$d 件', 'weblock-custom-fields' ),
					esc_html( $label ),
					(int) $counts['registered'],
					(int) $counts['skipped'],
					(int) $counts['failed']
				);
				?>
			</p>
			<?php if ( ! empty( $counts['failed_names'] ) ) : ?>
				<p class="description">
					<?php
					printf(
						/* translators: %s: comma-separated item names. */
						esc_html__( '変換できなかった項目: %s', 'weblock-custom-fields' ),
						esc_html( implode( '、', (array) $counts['failed_names'] ) )
					);
					?>
				</p>
			<?php endif; ?>
			<?php if ( ! empty( $counts['skipped_names'] ) ) : ?>
				<p class="description">
					<?php
					printf(
						/* translators: %s: comma-separated item names. */
						esc_html__( 'スキップした項目（無効化されている、または既に登録済みのスラッグです）: %s', 'weblock-custom-fields' ),
						esc_html( implode( '、', (array) $counts['skipped_names'] ) )
					);
					?>
				</p>
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( ! empty( $report['dropped_rules'] ) ) : ?>
			<p class="description">
				<?php
				printf(
					/* translators: 1: count of unconverted location rules, 2: their param names. */
					esc_html__( '表示条件ルール %1$d 件は未対応のため変換されませんでした（%2$s）', 'weblock-custom-fields' ),
					(int) $report['dropped_rules'],
					esc_html( implode( ', ', array_keys( (array) $report['dropped_params'] ) ) )
				);
				?>
			</p>
		<?php endif; ?>
		<?php $ref = isset( $report['ref_check'] ) && is_array( $report['ref_check'] ) ? $report['ref_check'] : array( 'referenced' => 0, 'orphan_count' => 0, 'orphans' => array() ); ?>
		<p>
			<?php
			printf(
				/* translators: 1: number of referenced field keys, 2: number without a matching definition. */
				esc_html__( '値の参照キー整合チェック: 参照されているフィールドキー %1$d 件のうち、取り込み済みの定義に存在しないものが %2$d 件ありました。', 'weblock-custom-fields' ),
				(int) $ref['referenced'],
				(int) $ref['orphan_count']
			);
			?>
		</p>
		<?php if ( ! empty( $ref['orphans'] ) ) : ?>
			<p class="description">
				<?php esc_html_e( '定義が見つからないキー（最大20件）:', 'weblock-custom-fields' ); ?>
				<?php foreach ( (array) $ref['orphans'] as $orphan ) : ?>
					<code><?php echo esc_html( $orphan ); ?></code>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}
/**
 * Render one DB migration table (ACF internal posts of one kind).
 *
 * @param string $heading   Card sub-heading.
 * @param array  $rows      DB rows.
 * @param string $kind      group|post_type|taxonomy|options_page.
 * @param string $empty_msg Message when there are no rows.
 */
function weblock_cf_render_acf_db_table( $heading, $rows, $kind, $empty_msg ) {
	?>
	<h3 style="margin:18px 0 8px"><?php echo esc_html( $heading ); ?></h3>
	<?php if ( $rows ) : ?>
		<table class="wb-ui-table">
			<thead><tr>
				<th><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?></th>
				<th><?php esc_html_e( 'キー', 'weblock-custom-fields' ); ?></th>
				<th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row->post_title ); ?></td>
					<td><code><?php echo esc_html( $row->post_name ); ?></code></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'wbcf_import_acf_db' ); ?>
							<input type="hidden" name="action" value="wbcf_import_acf_db">
							<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
							<input type="hidden" name="acf_id" value="<?php echo esc_attr( $row->ID ); ?>">
							<button type="submit" class="wb-ui-btn wb-ui-btn--sm"><?php esc_html_e( '移行する', 'weblock-custom-fields' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<div class="wb-ui-empty"><?php echo esc_html( $empty_msg ); ?></div>
	<?php endif; ?>
	<?php
}

/**
 * Tools page: DB migration (4 kinds), JSON import (4 kinds),
 * per-item JSON export (4 kinds) and the Local JSON status.
 */
function weblock_cf_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$acf_groups       = weblock_cf_acf_db_groups();
	$acf_post_types   = weblock_cf_acf_db_posts( 'acf-post-type' );
	$acf_taxonomies   = weblock_cf_acf_db_posts( 'acf-taxonomy' );
	$acf_options_rows = weblock_cf_acf_db_posts( 'acf-ui-options-page' );
	$report           = function_exists( 'get_transient' ) ? get_transient( 'wbcf_import_report_' . get_current_user_id() ) : false;
	if ( $report && function_exists( 'delete_transient' ) ) {
		delete_transient( 'wbcf_import_report_' . get_current_user_id() );
	}
	$bulk_report = function_exists( 'get_transient' ) ? get_transient( 'wbcf_bulk_report_' . get_current_user_id() ) : false;
	if ( $bulk_report && function_exists( 'delete_transient' ) ) {
		delete_transient( 'wbcf_bulk_report_' . get_current_user_id() );
	}
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php weblock_cf_admin_header( 'import', __( 'インポート / 移行・エクスポート', 'weblock-custom-fields' ), __( 'ACFで作ったフィールドグループ・投稿タイプ・タクソノミー・設定ページをそのまま移行できます。', 'weblock-custom-fields' ) ); ?>
		<?php weblock_cf_notice(); ?>
		<?php if ( $report ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $report ); ?></p></div>
		<?php endif; ?>

		<?php if ( is_array( $bulk_report ) ) : ?>
			<?php weblock_cf_render_bulk_report( $bulk_report ); ?>
		<?php endif; ?>

		<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'ACFから一括移行（データベース）', 'weblock-custom-fields' ); ?></h2>
			<p class="wb-ui-card__desc"><?php esc_html_e( 'データベースに残っているACFの定義（フィールドグループ・投稿タイプ・タクソノミー・設定ページ）を、まとめて取り込みます。投稿タイプとタクソノミーは取り込み後に有効化されます。同じキー／スラッグの項目は移行内容で上書きされるため、繰り返し実行しても二重登録にはなりません。実行後は移行レポート（種別ごとの件数、変換できなかった項目、値の参照キー整合チェック）を表示します。ACF側のデータは削除されません。', 'weblock-custom-fields' ); ?></p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wb-ui-inline-form">
			<?php wp_nonce_field( 'wbcf_import_acf_db_all' ); ?>
			<input type="hidden" name="action" value="wbcf_import_acf_db_all">
			<button type="submit" class="wb-ui-btn wb-ui-btn--primary"><?php esc_html_e( 'ACFから一括移行する', 'weblock-custom-fields' ); ?></button>
		</form>
		</div>

		<div class="wb-ui-card">
		<div class="wb-ui-card__head"><h2 class="wb-ui-card__title"><?php esc_html_e( 'ACFからの移行（データベース）', 'weblock-custom-fields' ); ?></h2></div>
		<?php
		weblock_cf_render_acf_db_table( __( 'フィールドグループ', 'weblock-custom-fields' ), $acf_groups, 'group', __( 'データベースにACFのフィールドグループは見つかりませんでした。', 'weblock-custom-fields' ) );
		weblock_cf_render_acf_db_table( __( '投稿タイプ', 'weblock-custom-fields' ), $acf_post_types, 'post_type', __( 'データベースにACFの投稿タイプは見つかりませんでした。', 'weblock-custom-fields' ) );
		weblock_cf_render_acf_db_table( __( 'タクソノミー', 'weblock-custom-fields' ), $acf_taxonomies, 'taxonomy', __( 'データベースにACFのタクソノミーは見つかりませんでした。', 'weblock-custom-fields' ) );
		// ACF options pages are defined in code on most sites
		// (acf_add_options_page()) and only exist as
		// acf-ui-options-page posts when created in the ACF UI
		// (ACF 6+). When there are no such posts there is simply
		// nothing stored to migrate — say so honestly.
		weblock_cf_render_acf_db_table( __( '設定ページ', 'weblock-custom-fields' ), $acf_options_rows, 'options_page', __( 'データベースにACFの設定ページ定義は見つかりませんでした。ACFの設定ページはコードで定義されていることが多く、その場合は移行対象がありません（このプラグインの「設定ページ」から同じ内容を作成してください）。', 'weblock-custom-fields' ) );
		?>
		<p class="description"><?php esc_html_e( '移行してもACF側のデータは削除されません。値（投稿メタ）は同じフィールド名で保存されているため、そのまま get_field() で取得できます。同じスラッグの投稿タイプ／タクソノミー／設定ページが既にある場合は、移行内容で上書きされます。', 'weblock-custom-fields' ); ?></p>
		</div>

		<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'JSONファイルのインポート', 'weblock-custom-fields' ); ?></h2>
			<p class="wb-ui-card__desc"><?php esc_html_e( 'ACFの「ツール → エクスポート」で書き出したJSONファイル、またはこのプラグインのエクスポートJSONをアップロードしてください。ファイルにフィールドグループ・投稿タイプ・タクソノミー・設定ページの定義が含まれていれば、まとめて登録します。取り込み結果は種別ごとに件数（登録／スキップ／対象外）で表示します。', 'weblock-custom-fields' ); ?></p>
		</div>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wb-ui-inline-form">
			<?php wp_nonce_field( 'wbcf_import_json' ); ?>
			<input type="hidden" name="action" value="wbcf_import_json">
			<input type="file" name="wbcf_json" accept=".json,application/json" required>
			<button type="submit" class="wb-ui-btn wb-ui-btn--primary"><?php esc_html_e( 'インポート', 'weblock-custom-fields' ); ?></button>
		</form>
		</div>

		<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'JSONエクスポート', 'weblock-custom-fields' ); ?></h2>
			<p class="wb-ui-card__desc"><?php esc_html_e( 'ダウンロードしたい項目を1件ずつ選んでください。書き出したJSONはこの画面からそのまま再インポートできます。', 'weblock-custom-fields' ); ?></p>
		</div>
		<?php weblock_cf_render_export_tables(); ?>
		</div>

		<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'ローカルJSON同期', 'weblock-custom-fields' ); ?></h2>
		</div>
		<?php weblock_cf_render_local_json_status(); ?>
		</div>
	</div>
	<?php
}

/**
 * Per-kind export tables on the tools page: one download link per
 * item (no bulk selection — one item at a time by design).
 */
function weblock_cf_render_export_tables() {
	$groups = weblock_cf_get_groups( false );
	?>
	<h3 style="margin:18px 0 8px"><?php esc_html_e( 'フィールドグループ', 'weblock-custom-fields' ); ?></h3>
	<?php if ( $groups ) : ?>
		<table class="wb-ui-table">
			<thead><tr><th><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( 'キー', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $groups as $group ) : ?>
				<tr>
					<td><?php echo esc_html( $group['title'] ); ?></td>
					<td><code><?php echo esc_html( $group['key'] ); ?></code></td>
					<td><a class="wb-ui-btn wb-ui-btn--sm" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_export_group&group=' . $group['ID'] ), 'wbcf_export_' . $group['ID'] ) ); ?>"><?php esc_html_e( 'JSONをダウンロード', 'weblock-custom-fields' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<div class="wb-ui-empty"><?php esc_html_e( 'フィールドグループがまだありません。', 'weblock-custom-fields' ); ?></div>
	<?php endif; ?>

	<h3 style="margin:18px 0 8px"><?php esc_html_e( '投稿タイプ', 'weblock-custom-fields' ); ?></h3>
	<?php $types = weblock_cf_post_types(); ?>
	<?php if ( $types ) : ?>
		<table class="wb-ui-table">
			<thead><tr><th><?php esc_html_e( 'ラベル', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( 'スラッグ', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $types as $type ) : ?>
				<tr>
					<td><?php echo esc_html( $type['label'] ); ?></td>
					<td><code><?php echo esc_html( $type['slug'] ); ?></code></td>
					<td><a class="wb-ui-btn wb-ui-btn--sm" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_export_post_type&slug=' . $type['slug'] ), 'wbcf_export_post_type_' . $type['slug'] ) ); ?>"><?php esc_html_e( 'JSONをダウンロード', 'weblock-custom-fields' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<div class="wb-ui-empty"><?php esc_html_e( '投稿タイプがまだありません。', 'weblock-custom-fields' ); ?></div>
	<?php endif; ?>

	<h3 style="margin:18px 0 8px"><?php esc_html_e( 'タクソノミー', 'weblock-custom-fields' ); ?></h3>
	<?php $taxes = weblock_cf_taxonomies(); ?>
	<?php if ( $taxes ) : ?>
		<table class="wb-ui-table">
			<thead><tr><th><?php esc_html_e( 'ラベル', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( 'スラッグ', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $taxes as $tax ) : ?>
				<tr>
					<td><?php echo esc_html( $tax['label'] ); ?></td>
					<td><code><?php echo esc_html( $tax['slug'] ); ?></code></td>
					<td><a class="wb-ui-btn wb-ui-btn--sm" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_export_taxonomy&slug=' . $tax['slug'] ), 'wbcf_export_taxonomy_' . $tax['slug'] ) ); ?>"><?php esc_html_e( 'JSONをダウンロード', 'weblock-custom-fields' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<div class="wb-ui-empty"><?php esc_html_e( 'タクソノミーがまだありません。', 'weblock-custom-fields' ); ?></div>
	<?php endif; ?>

	<h3 style="margin:18px 0 8px"><?php esc_html_e( '設定ページ', 'weblock-custom-fields' ); ?></h3>
	<?php $pages = weblock_cf_options_pages(); ?>
	<?php if ( $pages ) : ?>
		<table class="wb-ui-table">
			<thead><tr><th><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( 'スラッグ', 'weblock-custom-fields' ); ?></th><th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $pages as $page ) : ?>
				<tr>
					<td><?php echo esc_html( $page['title'] ); ?></td>
					<td><code><?php echo esc_html( $page['slug'] ); ?></code></td>
					<td><a class="wb-ui-btn wb-ui-btn--sm" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_export_options_page&slug=' . $page['slug'] ), 'wbcf_export_options_page_' . $page['slug'] ) ); ?>"><?php esc_html_e( 'JSONをダウンロード', 'weblock-custom-fields' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<div class="wb-ui-empty"><?php esc_html_e( '設定ページがまだありません。', 'weblock-custom-fields' ); ?></div>
	<?php endif; ?>
	<?php
}

/**
 * Local JSON status block on the tools page.
 */
function weblock_cf_render_local_json_status() {
	if ( ! function_exists( 'weblock_cf_local_json_status' ) ) {
		echo '<div class="wb-ui-empty">' . esc_html__( 'ローカルJSON同期は利用できません。', 'weblock-custom-fields' ) . '</div>';
		return;
	}
	$status = weblock_cf_local_json_status();
	if ( ! $status['exists'] ) {
		?>
		<p><?php esc_html_e( '状態: 無効（同期フォルダがありません）', 'weblock-custom-fields' ); ?></p>
		<p class="description">
			<?php
			printf(
				/* translators: %s: folder path. */
				esc_html__( 'テーマ内に %s フォルダを作成すると、フィールドグループの保存時にJSONファイルへ書き出し、フォルダ側のJSONが新しければ自動で取り込む同期が有効になります。', 'weblock-custom-fields' ),
				'<code>' . esc_html( $status['dir'] ) . '</code>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);
			?>
		</p>
		<?php
		return;
	}
	?>
	<p>
		<?php
		printf(
			/* translators: 1: state, 2: file count. */
			esc_html__( '状態: %1$s（JSONファイル %2$d 件）', 'weblock-custom-fields' ),
			$status['writable'] ? esc_html__( '有効', 'weblock-custom-fields' ) : esc_html__( '読み取りのみ（フォルダに書き込み権限がないため書き出しは無効）', 'weblock-custom-fields' ),
			(int) $status['count']
		);
		?>
	</p>
	<p class="description"><code><?php echo esc_html( $status['dir'] ); ?></code></p>
	<?php
}

/**
 * Import from ACF DB handler (all four kinds).
 */
function weblock_cf_handle_import_acf_db() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_import_acf_db' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	global $wpdb;
	$kind       = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : 'group';
	// Backwards compatibility with the pre-0.0.13 form field name.
	$acf_id     = isset( $_POST['acf_id'] ) ? absint( $_POST['acf_id'] ) : ( isset( $_POST['acf_group_id'] ) ? absint( $_POST['acf_group_id'] ) : 0 );
	$post_types = array(
		'group'        => 'acf-field-group',
		'post_type'    => 'acf-post-type',
		'taxonomy'     => 'acf-taxonomy',
		'options_page' => 'acf-ui-options-page',
	);
	if ( ! isset( $post_types[ $kind ] ) ) {
		$kind = 'group';
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d AND post_type = %s", $acf_id, $post_types[ $kind ] ) );
	if ( ! $row ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import&wbcf_error=' . rawurlencode( __( 'ACFの項目が見つかりません。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	$report = weblock_cf_import_report_empty();

	if ( 'group' === $kind ) {
		$dropped = array();
		$new_id  = weblock_cf_import_acf_db_group_row( $row, $dropped );
		if ( $new_id && $dropped ) {
			// The group was imported, but some location rules
			// could not be converted: say so on the tools page
			// instead of silently landing on the edit screen.
			$report['group']['registered']++;
			foreach ( $dropped as $param => $count ) {
				$report['dropped_rules'] += $count;
				$report['dropped_params'][ $param ] = $count;
			}
			weblock_cf_stash_import_report( __( 'ACF（データベース）からの移行結果: ', 'weblock-custom-fields' ) . weblock_cf_import_report_summary( $report ) );
			wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import' ) );
			exit;
		}
		if ( $new_id ) {
			wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-edit&group=' . $new_id . '&wbcf_notice=imported' ) );
			exit;
		}
		$report['group']['skipped']++;
	} else {
		$result = weblock_cf_import_acf_db_definition_row( $row, $kind );
		// The one-line report only distinguishes registered /
		// skipped; a definition that failed to convert counts
		// as skipped here (the bulk migration report separates
		// the two).
		$report[ $kind ][ 'failed' === $result ? 'skipped' : $result ]++;
	}
	weblock_cf_stash_import_report( __( 'ACF（データベース）からの移行結果: ', 'weblock-custom-fields' ) . weblock_cf_import_report_summary( $report ) );
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import' ) );
	exit;
}
add_action( 'admin_post_wbcf_import_acf_db', 'weblock_cf_handle_import_acf_db' );

/**
 * Bulk migration handler: import every ACF definition in the
 * DB at once and stash the structured report for the tools
 * page.
 */
function weblock_cf_handle_import_acf_db_all() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_import_acf_db_all' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$report = weblock_cf_migrate_acf_db_all();
	if ( function_exists( 'set_transient' ) ) {
		set_transient( 'wbcf_bulk_report_' . get_current_user_id(), $report, 5 * MINUTE_IN_SECONDS );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import' ) );
	exit;
}
add_action( 'admin_post_wbcf_import_acf_db_all', 'weblock_cf_handle_import_acf_db_all' );

/**
 * Import JSON handler.
 */
function weblock_cf_handle_import_json() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_import_json' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	if ( empty( $_FILES['wbcf_json']['tmp_name'] ) || ! is_uploaded_file( $_FILES['wbcf_json']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import&wbcf_error=' . rawurlencode( __( 'ファイルを選択してください。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	$contents = file_get_contents( $_FILES['wbcf_json']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.ValidatedSanitizedInput
	$data     = json_decode( (string) $contents, true );
	if ( ! is_array( $data ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import&wbcf_error=' . rawurlencode( __( 'JSONを読み込めませんでした。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	$report     = weblock_cf_import_json_data( $data );
	$registered = $report['group']['registered'] + $report['post_type']['registered'] + $report['taxonomy']['registered'] + $report['options_page']['registered'];
	$summary    = __( 'JSONインポート結果: ', 'weblock-custom-fields' ) . weblock_cf_import_report_summary( $report );
	if ( ! $registered ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import&wbcf_error=' . rawurlencode( $summary ) ) );
		exit;
	}
	weblock_cf_stash_import_report( $summary );
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import' ) );
	exit;
}
add_action( 'admin_post_wbcf_import_json', 'weblock_cf_handle_import_json' );

/**
 * Build the ACF-shaped export item for one of our post types.
 *
 * @param array $type Stored post type entry.
 * @return array
 */
function weblock_cf_post_type_export_array( $type ) {
	$labels = weblock_cf_post_type_label_defaults( $type['label'], ! empty( $type['singular'] ) ? $type['singular'] : $type['label'] );
	if ( ! empty( $type['labels'] ) && is_array( $type['labels'] ) ) {
		$labels = array_merge( $labels, $type['labels'] );
	}
	$tri = function ( $key ) use ( $type ) {
		$value = weblock_cf_tri_value( $type, $key );
		return null === $value ? null : $value;
	};
	$item = array(
		'key'           => 'post_type_' . $type['slug'],
		'title'         => $type['label'],
		'post_type'     => $type['slug'],
		'description'   => isset( $type['description'] ) ? $type['description'] : '',
		'labels'        => $labels,
		'public'        => ! empty( $type['public'] ),
		'hierarchical'  => ! empty( $type['hierarchical'] ),
		'show_in_rest'  => ! empty( $type['show_in_rest'] ),
		'menu_icon'     => isset( $type['menu_icon'] ) ? $type['menu_icon'] : '',
		'menu_position' => isset( $type['menu_position'] ) ? $type['menu_position'] : '',
		'supports'      => isset( $type['supports'] ) ? $type['supports'] : array(),
		'taxonomies'    => isset( $type['taxonomies'] ) ? $type['taxonomies'] : array(),
		'has_archive'   => ! empty( $type['has_archive'] ) ? ( ! empty( $type['archive_slug'] ) ? $type['archive_slug'] : true ) : false,
		'rewrite'       => array(
			'slug'       => isset( $type['rewrite_slug'] ) ? $type['rewrite_slug'] : '',
			'with_front' => $tri( 'rewrite_with_front' ),
			'feeds'      => $tri( 'rewrite_feeds' ),
			'pages'      => $tri( 'rewrite_pages' ),
		),
		'query_var'     => ! empty( $type['query_var_custom'] ) ? $type['query_var_custom'] : $tri( 'query_var' ),
		'show_ui'         => $tri( 'show_ui' ),
		'show_in_menu'    => isset( $type['show_in_menu'] ) && '' !== $type['show_in_menu'] ? ( '0' === (string) $type['show_in_menu'] ? false : $type['show_in_menu'] ) : null,
		'show_in_admin_bar' => $tri( 'show_in_admin_bar' ),
		'exclude_from_search' => $tri( 'exclude_from_search' ),
		'show_in_nav_menus' => $tri( 'show_in_nav_menus' ),
		'can_export'      => $tri( 'can_export' ),
		'delete_with_user' => $tri( 'delete_with_user' ),
		'capability_type' => isset( $type['capability_type'] ) ? $type['capability_type'] : '',
		'map_meta_cap'    => $tri( 'map_meta_cap' ),
		'rest_base'       => isset( $type['rest_base'] ) ? $type['rest_base'] : '',
		'rest_namespace'  => isset( $type['rest_namespace'] ) ? $type['rest_namespace'] : '',
		'rest_controller_class' => isset( $type['rest_controller_class'] ) ? $type['rest_controller_class'] : '',
		'active'          => true,
	);
	// Drop nulls so unset tri-states stay unset on re-import.
	return array_filter( $item, function ( $value ) { return null !== $value; } );
}

/**
 * Build the ACF-shaped export item for one of our taxonomies.
 *
 * @param array $tax Stored taxonomy entry.
 * @return array
 */
function weblock_cf_taxonomy_export_array( $tax ) {
	$labels = weblock_cf_taxonomy_label_defaults( $tax['label'], ! empty( $tax['singular'] ) ? $tax['singular'] : $tax['label'] );
	if ( ! empty( $tax['labels'] ) && is_array( $tax['labels'] ) ) {
		$labels = array_merge( $labels, $tax['labels'] );
	}
	$tri        = function ( $key ) use ( $tax ) {
		$value = weblock_cf_tri_value( $tax, $key );
		return null === $value ? null : $value;
	};
	$meta_boxes = array( 'categories' => 'post_categories_meta_box', 'tags' => 'post_tags_meta_box', 'none' => false );
	$item       = array(
		'key'             => 'taxonomy_' . $tax['slug'],
		'title'           => $tax['label'],
		'taxonomy'        => $tax['slug'],
		'description'     => isset( $tax['description'] ) ? $tax['description'] : '',
		'object_type'     => isset( $tax['object_types'] ) ? $tax['object_types'] : array( 'post' ),
		'labels'          => $labels,
		'public'          => ! empty( $tax['public'] ),
		'hierarchical'    => ! empty( $tax['hierarchical'] ),
		'show_in_rest'    => ! empty( $tax['show_in_rest'] ),
		'show_admin_column' => ! empty( $tax['show_admin_column'] ),
		'show_in_nav_menus' => $tri( 'show_in_nav_menus' ),
		'show_tagcloud'   => $tri( 'show_tagcloud' ),
		'show_in_quick_edit' => $tri( 'show_in_quick_edit' ),
		'rewrite'         => array(
			'slug'         => isset( $tax['rewrite_slug'] ) ? $tax['rewrite_slug'] : '',
			'with_front'   => $tri( 'rewrite_with_front' ),
			'hierarchical' => $tri( 'rewrite_hierarchical' ),
		),
		'query_var'       => ! empty( $tax['query_var_custom'] ) ? $tax['query_var_custom'] : $tri( 'query_var' ),
		'rest_base'       => isset( $tax['rest_base'] ) ? $tax['rest_base'] : '',
		'rest_namespace'  => isset( $tax['rest_namespace'] ) ? $tax['rest_namespace'] : '',
		'rest_controller_class' => isset( $tax['rest_controller_class'] ) ? $tax['rest_controller_class'] : '',
		'default_term'    => ! empty( $tax['default_term_name'] ) ? array( 'name' => $tax['default_term_name'], 'slug' => isset( $tax['default_term_slug'] ) ? $tax['default_term_slug'] : '' ) : null,
		'meta_box_cb'     => isset( $tax['meta_box'] ) && isset( $meta_boxes[ $tax['meta_box'] ] ) ? $meta_boxes[ $tax['meta_box'] ] : null,
		'capabilities'    => array(
			'manage_terms' => isset( $tax['cap_manage_terms'] ) ? $tax['cap_manage_terms'] : '',
			'edit_terms'   => isset( $tax['cap_edit_terms'] ) ? $tax['cap_edit_terms'] : '',
			'delete_terms' => isset( $tax['cap_delete_terms'] ) ? $tax['cap_delete_terms'] : '',
			'assign_terms' => isset( $tax['cap_assign_terms'] ) ? $tax['cap_assign_terms'] : '',
		),
		'active'          => true,
	);
	return array_filter( $item, function ( $value ) { return null !== $value; } );
}

/**
 * Build the ACF-shaped export item for one of our settings pages.
 *
 * @param array $page Stored options page entry.
 * @return array
 */
function weblock_cf_options_page_export_array( $page ) {
	return array(
		'key'             => 'ui_options_page_' . $page['slug'],
		'title'           => $page['title'],
		'menu_slug'       => $page['slug'],
		'menu_title'      => isset( $page['menu_title'] ) ? $page['menu_title'] : $page['title'],
		'capability'      => isset( $page['capability'] ) ? $page['capability'] : 'manage_options',
		'menu_icon'       => isset( $page['menu_icon'] ) ? $page['menu_icon'] : '',
		'position'        => isset( $page['position'] ) ? $page['position'] : '',
		'parent_slug'     => isset( $page['parent_slug'] ) ? $page['parent_slug'] : '',
		'update_button'   => isset( $page['update_button'] ) ? $page['update_button'] : '',
		'updated_message' => isset( $page['updated_message'] ) ? $page['updated_message'] : '',
		'post_id'         => 'options',
		'active'          => true,
	);
}

/**
 * Send one export item as a JSON download.
 *
 * @param array  $item     Export item.
 * @param string $filename Download filename.
 */
function weblock_cf_send_json_download( $item, $filename ) {
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	echo wp_json_encode( array( $item ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
	exit;
}

/**
 * Export one post type as JSON (from the tools page).
 */
function weblock_cf_handle_export_post_type() {
	$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_export_post_type_' . $slug ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	foreach ( weblock_cf_post_types() as $type ) {
		if ( $type['slug'] === $slug ) {
			weblock_cf_send_json_download( weblock_cf_post_type_export_array( $type ), 'weblock-cf-post-type-' . $slug . '.json' );
		}
	}
	wp_die( esc_html__( '投稿タイプが見つかりません。', 'weblock-custom-fields' ) );
}
add_action( 'admin_post_wbcf_export_post_type', 'weblock_cf_handle_export_post_type' );

/**
 * Export one taxonomy as JSON (from the tools page).
 */
function weblock_cf_handle_export_taxonomy() {
	$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_export_taxonomy_' . $slug ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	foreach ( weblock_cf_taxonomies() as $tax ) {
		if ( $tax['slug'] === $slug ) {
			weblock_cf_send_json_download( weblock_cf_taxonomy_export_array( $tax ), 'weblock-cf-taxonomy-' . $slug . '.json' );
		}
	}
	wp_die( esc_html__( 'タクソノミーが見つかりません。', 'weblock-custom-fields' ) );
}
add_action( 'admin_post_wbcf_export_taxonomy', 'weblock_cf_handle_export_taxonomy' );

/**
 * Export one settings page as JSON (from the tools page).
 */
function weblock_cf_handle_export_options_page() {
	$slug = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : '';
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_export_options_page_' . $slug ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	foreach ( weblock_cf_options_pages() as $page ) {
		if ( $page['slug'] === $slug ) {
			weblock_cf_send_json_download( weblock_cf_options_page_export_array( $page ), 'weblock-cf-options-page-' . $slug . '.json' );
		}
	}
	wp_die( esc_html__( '設定ページが見つかりません。', 'weblock-custom-fields' ) );
}
add_action( 'admin_post_wbcf_export_options_page', 'weblock_cf_handle_export_options_page' );
