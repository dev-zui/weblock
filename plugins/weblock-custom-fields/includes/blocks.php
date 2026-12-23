<?php
/**
 * Block creation (0.0.15): field groups can register themselves as
 * Gutenberg blocks (ACF Blocks equivalent).
 *
 * Design:
 * - The block definition lives in the group's settings ("block"
 *   key, sanitised by weblock_cf_sanitize_block_settings()).
 * - Blocks are registered server-side with register_block_type()
 *   and a render_callback, so the front end is rendered by PHP.
 *   The template is looked up in the theme first:
 *     {theme}/weblock-cf-blocks/{block-name}.php
 *   When no template exists, a safe default rendering of the
 *   formatted field values is used.
 * - Field values live in the block's attributes (stored in the
 *   post content by the editor), NOT in post meta. Inside a
 *   template, get_field() / have_rows() resolve against the
 *   block currently being rendered (context stack), or against
 *   an explicit block id ("block_..." passed as $post_id).
 * - Other field groups whose location rules match the block
 *   (param "block" == the block name, wired up in 0.0.14) have
 *   their fields merged into the block.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Full block name for a group's block settings, or '' when the
 * group does not define a usable block.
 *
 * @param array $group Field group.
 * @return string e.g. "wbcf/testimonial".
 */
function weblock_cf_block_full_name( $group ) {
	$block = isset( $group['settings']['block'] ) && is_array( $group['settings']['block'] )
		? $group['settings']['block']
		: weblock_cf_sanitize_block_settings( array() );
	if ( empty( $block['enabled'] ) || '' === $block['name'] ) {
		return '';
	}
	return 'wbcf/' . $block['name'];
}

/**
 * Dashicons name for block registration. The stored icon can be a
 * Dashicons class ("dashicons-book-alt"), a bare name, an image
 * URL or an SVG data URI; only Dashicons names can be passed to
 * register_block_type(), everything else falls back to the
 * generic block icon.
 *
 * @param string $icon Stored icon value.
 * @return string Dashicons name without the "dashicons-" prefix.
 */
function weblock_cf_block_icon_name( $icon ) {
	$icon = trim( (string) $icon );
	if ( '' === $icon || weblock_cf_icon_is_image( $icon ) ) {
		return 'block-default';
	}
	if ( 0 === strpos( $icon, 'dashicons-' ) ) {
		$icon = substr( $icon, strlen( 'dashicons-' ) );
	}
	$icon = sanitize_key( $icon );
	return '' !== $icon ? $icon : 'block-default';
}

/**
 * Fields that belong to a block: the defining group's own fields
 * plus the fields of every other active group whose location
 * rules match this block (the "block" location param).
 *
 * @param array $group Defining field group.
 * @return array Field list.
 */
function weblock_cf_block_fields( $group ) {
	$fields = isset( $group['fields'] ) && is_array( $group['fields'] ) ? $group['fields'] : array();
	$full   = weblock_cf_block_full_name( $group );
	if ( '' === $full ) {
		return $fields;
	}
	foreach ( weblock_cf_get_groups( true ) as $other ) {
		if ( isset( $other['ID'], $group['ID'] ) && (int) $other['ID'] === (int) $group['ID'] ) {
			continue;
		}
		if ( weblock_cf_location_matches( $other, array( 'block' => $full ) ) ) {
			$fields = array_merge( $fields, isset( $other['fields'] ) && is_array( $other['fields'] ) ? $other['fields'] : array() );
		}
	}
	return $fields;
}

/**
 * Attribute type for one field, for register_block_type() and the
 * editor. Values are stored in the block comment JSON, so the
 * types stay coarse on purpose.
 *
 * @param array $field Field definition.
 * @return string string|number|integer|boolean|array|object
 */
function weblock_cf_block_attribute_type( $field ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	switch ( $type ) {
		case 'number':
		case 'range':
			return 'number';
		case 'true_false':
			return 'boolean';
		case 'checkbox':
		case 'gallery':
		case 'repeater':
		case 'flexible_content':
		case 'group':
		case 'clone':
		case 'relationship':
			return 'array';
		case 'image':
		case 'file':
			return 'integer';
		case 'post_object':
		case 'user':
			return ! empty( $field['multiple'] ) ? 'array' : 'integer';
		case 'taxonomy_field':
			$ui       = isset( $field['taxonomy_ui'] ) ? $field['taxonomy_ui'] : 'checkbox';
			$multiple = ! empty( $field['multiple'] ) || in_array( $ui, array( 'checkbox', 'multi_select' ), true );
			return $multiple ? 'array' : 'integer';
		case 'link':
			return 'object';
		default:
			return 'string';
	}
}

/**
 * Build the attribute schema for a block's fields.
 * Layout-only types (tab / message / accordion) hold no value and
 * are skipped. Support-driven attributes (align / anchor /
 * className) are declared when the matching support is on, so
 * they survive WP_Block's attribute preparation on render.
 *
 * @param array $fields Fields.
 * @param array $block  Block settings.
 * @return array Attribute schema.
 */
function weblock_cf_block_attribute_schema( $fields, $block ) {
	$attributes = array(
		'wbcfId' => array( 'type' => 'string', 'default' => '' ),
	);
	foreach ( (array) $fields as $field ) {
		if ( ! is_array( $field ) || empty( $field['name'] ) || weblock_cf_is_layout_type( isset( $field['type'] ) ? $field['type'] : '' ) ) {
			continue;
		}
		$attr_type = weblock_cf_block_attribute_type( $field );
		$attr      = array( 'type' => $attr_type );
		$default   = isset( $field['default'] ) ? $field['default'] : '';
		if ( 'string' === $attr_type && '' !== $default ) {
			$attr['default'] = (string) $default;
		} elseif ( 'number' === $attr_type && '' !== $default && is_numeric( $default ) ) {
			$attr['default'] = $default + 0;
		}
		$attributes[ $field['name'] ] = $attr;
	}
	$supports = isset( $block['supports'] ) && is_array( $block['supports'] ) ? $block['supports'] : array();
	if ( ! empty( $supports['align'] ) ) {
		$attributes['align'] = array( 'type' => 'string' );
	}
	if ( ! empty( $supports['anchor'] ) ) {
		$attributes['anchor'] = array( 'type' => 'string' );
	}
	if ( ! empty( $supports['custom_class_name'] ) ) {
		$attributes['className'] = array( 'type' => 'string' );
	}
	return $attributes;
}

/**
 * Supports array for register_block_type().
 *
 * @param array $block Block settings.
 * @return array
 */
function weblock_cf_block_supports( $block ) {
	$raw = isset( $block['supports'] ) && is_array( $block['supports'] ) ? $block['supports'] : array();
	return array(
		'align'           => ! empty( $raw['align'] ),
		'anchor'          => ! empty( $raw['anchor'] ),
		'customClassName' => ! empty( $raw['custom_class_name'] ),
		'html'            => ! empty( $raw['html'] ),
		'multiple'        => ! empty( $raw['multiple'] ),
		'inserter'        => ! empty( $raw['inserter'] ),
	);
}

/**
 * Registry entry for one block name, built from the groups.
 * Returns null when no active group defines the block.
 *
 * @param string $full_name e.g. "wbcf/testimonial".
 * @return array|null { group, block, fields }
 */
function weblock_cf_block_entry_for_name( $full_name ) {
	foreach ( weblock_cf_get_groups( true ) as $group ) {
		if ( weblock_cf_block_full_name( $group ) === $full_name ) {
			return array(
				'group'  => $group,
				'block'  => $group['settings']['block'],
				'fields' => weblock_cf_block_fields( $group ),
			);
		}
	}
	return null;
}

/**
 * Register every block defined by an active field group.
 * The first group wins when two groups claim the same name.
 */
function weblock_cf_register_blocks() {
	$GLOBALS['wbcf_registered_blocks'] = array();
	foreach ( weblock_cf_get_groups( true ) as $group ) {
		$full = weblock_cf_block_full_name( $group );
		if ( '' === $full || isset( $GLOBALS['wbcf_registered_blocks'][ $full ] ) ) {
			continue;
		}
		$block = $group['settings']['block'];
		$entry = array(
			'group'  => $group,
			'block'  => $block,
			'fields' => weblock_cf_block_fields( $group ),
		);
		$registered = register_block_type(
			$full,
			array(
				'title'           => '' !== $block['title'] ? $block['title'] : $group['title'],
				'description'     => $block['description'],
				'category'        => $block['category'],
				'icon'            => weblock_cf_block_icon_name( $block['icon'] ),
				'keywords'        => $block['keywords'],
				'attributes'      => weblock_cf_block_attribute_schema( $entry['fields'], $block ),
				'supports'        => weblock_cf_block_supports( $block ),
				'editor_script'   => 'weblock-custom-fields-blocks-editor',
				'render_callback' => 'weblock_cf_render_block',
			)
		);
		if ( $registered ) {
			$GLOBALS['wbcf_registered_blocks'][ $full ] = $entry;
		}
	}
}
add_action( 'init', 'weblock_cf_register_blocks', 20 );

/**
 * Register custom block categories declared by block definitions
 * (a category label in the group settings means "register this
 * category with this label").
 *
 * @param array $categories Existing categories.
 * @return array
 */
function weblock_cf_block_categories( $categories ) {
	$known = array();
	foreach ( (array) $categories as $category ) {
		if ( isset( $category['slug'] ) ) {
			$known[ $category['slug'] ] = true;
		}
	}
	foreach ( weblock_cf_get_groups( true ) as $group ) {
		if ( '' === weblock_cf_block_full_name( $group ) ) {
			continue;
		}
		$block = $group['settings']['block'];
		if ( '' !== $block['category_label'] && ! isset( $known[ $block['category'] ] ) ) {
			$categories[] = array(
				'slug'  => $block['category'],
				'title' => $block['category_label'],
			);
			$known[ $block['category'] ] = true;
		}
	}
	return $categories;
}
add_filter( 'block_categories_all', 'weblock_cf_block_categories', 10, 1 );

/**
 * Register the block editor script (definitions are localised
 * per-request on enqueue_block_editor_assets).
 */
function weblock_cf_register_block_editor_script() {
	wp_register_script(
		'weblock-custom-fields-blocks-editor',
		WEBLOCK_CF_URL . 'assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
		WEBLOCK_CF_VERSION,
		true
	);
}
add_action( 'init', 'weblock_cf_register_block_editor_script', 20 );

/**
 * Block definitions for the editor script.
 *
 * @return array
 */
function weblock_cf_block_editor_defs() {
	$defs = array();
	$registered = isset( $GLOBALS['wbcf_registered_blocks'] ) && is_array( $GLOBALS['wbcf_registered_blocks'] ) ? $GLOBALS['wbcf_registered_blocks'] : array();
	foreach ( $registered as $full => $entry ) {
		$block  = $entry['block'];
		$fields = array();
		foreach ( (array) $entry['fields'] as $field ) {
			if ( ! is_array( $field ) || empty( $field['name'] ) || weblock_cf_is_layout_type( isset( $field['type'] ) ? $field['type'] : '' ) ) {
				continue;
			}
			$choices = array();
			foreach ( weblock_cf_parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' ) as $choice_value => $choice_label ) {
				$choices[] = array(
					'value' => (string) $choice_value,
					'label' => (string) $choice_label,
				);
			}
			$fields[] = array(
				'name'         => $field['name'],
				'label'        => isset( $field['label'] ) && '' !== $field['label'] ? $field['label'] : $field['name'],
				'type'         => isset( $field['type'] ) ? $field['type'] : 'text',
				'instructions' => isset( $field['instructions'] ) ? $field['instructions'] : '',
				'required'     => ! empty( $field['required'] ),
				'choices'      => $choices,
				'multiple'     => ! empty( $field['multiple'] ),
				'attributeType' => weblock_cf_block_attribute_type( $field ),
				'min'          => isset( $field['min'] ) ? $field['min'] : '',
				'max'          => isset( $field['max'] ) ? $field['max'] : '',
				'step'         => isset( $field['step'] ) ? $field['step'] : '',
				'rows'         => isset( $field['rows'] ) ? (int) $field['rows'] : 0,
				'placeholder'  => isset( $field['placeholder'] ) ? $field['placeholder'] : '',
			);
		}
		$defs[] = array(
			'name'        => $full,
			'title'       => '' !== $block['title'] ? $block['title'] : $entry['group']['title'],
			'description' => $block['description'],
			'category'    => $block['category'],
			'icon'        => weblock_cf_block_icon_name( $block['icon'] ),
			'keywords'    => $block['keywords'],
			'mode'        => $block['mode'],
			'supports'    => weblock_cf_block_supports( $block ),
			'attributes'  => weblock_cf_block_attribute_schema( $entry['fields'], $block ),
			'fields'      => $fields,
		);
	}
	return $defs;
}

/**
 * Enqueue the editor script + definitions in the block editor.
 */
function weblock_cf_enqueue_block_editor_assets() {
	$defs = weblock_cf_block_editor_defs();
	if ( ! $defs ) {
		return;
	}
	wp_enqueue_script( 'weblock-custom-fields-blocks-editor' );
	wp_localize_script(
		'weblock-custom-fields-blocks-editor',
		'wbcfBlockDefs',
		array( 'blocks' => $defs )
	);
}
add_action( 'enqueue_block_editor_assets', 'weblock_cf_enqueue_block_editor_assets' );

/**
 * Resolve the PHP template for a block: the theme folder
 * weblock-cf-blocks/{name}.php wins (child theme first, via
 * locate_template); filterable for code-defined paths.
 *
 * @param string $slug Block name without the "wbcf/" namespace.
 * @return string Template path, or '' when none exists.
 */
function weblock_cf_block_template_path( $slug ) {
	$path = locate_template( 'weblock-cf-blocks/' . $slug . '.php' );
	if ( ! $path ) {
		$path = '';
	}
	/**
	 * Filter the template path used to render a block.
	 *
	 * @param string $path Current path ('' = default rendering).
	 * @param string $slug Block name without namespace.
	 */
	return (string) apply_filters( 'weblock_cf_block_template_path', $path, $slug );
}

/**
 * render_callback for every wbcf/* block.
 *
 * @param array    $attributes Block attributes (field values).
 * @param string   $content    Inner content (unused: no inner blocks).
 * @param WP_Block $block      Block instance.
 * @return string
 */
function weblock_cf_render_block( $attributes, $content = '', $block = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- render_callback signature.
	$full = is_object( $block ) && isset( $block->name ) ? (string) $block->name : '';
	if ( '' === $full ) {
		return '';
	}
	$entry = isset( $GLOBALS['wbcf_registered_blocks'][ $full ] ) ? $GLOBALS['wbcf_registered_blocks'][ $full ] : weblock_cf_block_entry_for_name( $full );
	if ( ! $entry ) {
		return '';
	}
	$attributes = is_array( $attributes ) ? $attributes : array();
	$values     = array();
	foreach ( (array) $entry['fields'] as $field ) {
		if ( ! is_array( $field ) || empty( $field['name'] ) || weblock_cf_is_layout_type( isset( $field['type'] ) ? $field['type'] : '' ) ) {
			continue;
		}
		$values[ $field['name'] ] = array_key_exists( $field['name'], $attributes ) ? $attributes[ $field['name'] ] : null;
	}
	$block_id = isset( $attributes['wbcfId'] ) ? (string) $attributes['wbcfId'] : '';
	$context  = array(
		'name'       => $full,
		'id'         => $block_id,
		'fields'     => $entry['fields'],
		'data'       => $values,
		'attributes' => $attributes,
		'group'      => $entry['group'],
	);
	if ( ! isset( $GLOBALS['wbcf_block_context_stack'] ) || ! is_array( $GLOBALS['wbcf_block_context_stack'] ) ) {
		$GLOBALS['wbcf_block_context_stack'] = array();
	}
	$GLOBALS['wbcf_block_context_stack'][] = $context;
	if ( '' !== $block_id ) {
		if ( ! isset( $GLOBALS['wbcf_block_contexts'] ) || ! is_array( $GLOBALS['wbcf_block_contexts'] ) ) {
			$GLOBALS['wbcf_block_contexts'] = array();
		}
		$GLOBALS['wbcf_block_contexts'][ $block_id ] = $context;
	}

	$slug     = substr( $full, strlen( 'wbcf/' ) );
	$template = weblock_cf_block_template_path( $slug );
	if ( '' !== $template && file_exists( $template ) ) {
		// Variables available to the template (besides get_field()
		// and friends, which read the context pushed above).
		$group = $entry['group']; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- exposed to templates.
		ob_start();
		include $template;
		$out = (string) ob_get_clean();
	} else {
		$out = weblock_cf_render_block_default( $entry, $values, $attributes );
	}
	array_pop( $GLOBALS['wbcf_block_context_stack'] );
	return $out;
}

/**
 * Default rendering when the theme has no template: a definition
 * list of the formatted values. Templates are the intended way to
 * present a block; this fallback exists so a block never renders
 * as a fatal or as raw JSON.
 *
 * @param array $entry      Registry entry.
 * @param array $values     Raw values keyed by field name.
 * @param array $attributes Block attributes.
 * @return string
 */
function weblock_cf_render_block_default( $entry, $values, $attributes ) {
	$block_def = $entry['block'];
	$slug      = $block_def['name'];
	$classes   = 'wp-block-wbcf-' . $slug . ' wbcf-block';
	if ( ! empty( $attributes['align'] ) ) {
		$classes .= ' align' . sanitize_key( (string) $attributes['align'] );
	}
	if ( ! empty( $attributes['className'] ) ) {
		$classes .= ' ' . sanitize_text_field( (string) $attributes['className'] );
	}
	$anchor = ! empty( $attributes['anchor'] ) ? ' id="' . esc_attr( (string) $attributes['anchor'] ) . '"' : '';
	$rows   = '';
	foreach ( (array) $entry['fields'] as $field ) {
		if ( ! is_array( $field ) || empty( $field['name'] ) || weblock_cf_is_layout_type( isset( $field['type'] ) ? $field['type'] : '' ) ) {
			continue;
		}
		$raw = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : null;
		if ( null === $raw && '' !== ( isset( $field['default'] ) ? $field['default'] : '' ) ) {
			$raw = $field['default'];
		}
		$formatted = weblock_cf_format_value( $field, $raw );
		if ( null === $formatted || '' === $formatted || array() === $formatted ) {
			continue;
		}
		$label = isset( $field['label'] ) && '' !== $field['label'] ? $field['label'] : $field['name'];
		$rows .= '<div class="wbcf-block__row wbcf-block__row--' . esc_attr( $field['type'] ) . '">'
			. '<dt class="wbcf-block__label">' . esc_html( $label ) . '</dt>'
			. '<dd class="wbcf-block__value">' . weblock_cf_block_value_html( $field, $formatted ) . '</dd>'
			. '</div>';
	}
	if ( '' === $rows ) {
		return '';
	}
	return '<dl class="' . esc_attr( $classes ) . '"' . $anchor . '>' . $rows . '</dl>';
}

/**
 * Render one formatted value as safe HTML for the default block
 * rendering.
 *
 * @param array $field    Field definition.
 * @param mixed $formatted Output of weblock_cf_format_value().
 * @return string
 */
function weblock_cf_block_value_html( $field, $formatted ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	if ( is_object( $formatted ) ) {
		// Post-like objects (post_object / relationship).
		if ( isset( $formatted->post_title ) ) {
			$url = function_exists( 'get_permalink' ) ? get_permalink( $formatted ) : '';
			$title = (string) $formatted->post_title;
			return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title );
		}
		return '';
	}
	if ( is_array( $formatted ) ) {
		if ( array() === $formatted ) {
			return '';
		}
		// Attachment arrays (image / file with array return format).
		if ( isset( $formatted['url'] ) && ( 'image' === $type || 'file' === $type ) ) {
			if ( 'image' === $type ) {
				return '<img src="' . esc_url( (string) $formatted['url'] ) . '" alt="' . esc_attr( isset( $formatted['alt'] ) ? (string) $formatted['alt'] : '' ) . '">';
			}
			return '<a href="' . esc_url( (string) $formatted['url'] ) . '">' . esc_html( isset( $formatted['title'] ) && '' !== $formatted['title'] ? (string) $formatted['title'] : (string) $formatted['url'] ) . '</a>';
		}
		// Select "both" format.
		if ( isset( $formatted['value'] ) && isset( $formatted['label'] ) ) {
			return esc_html( (string) $formatted['label'] );
		}
		$items = '';
		$is_list = array_keys( $formatted ) === range( 0, count( $formatted ) - 1 );
		foreach ( $formatted as $key => $item ) {
			if ( $is_list ) {
				$items .= '<li>' . weblock_cf_block_value_html( $field, $item ) . '</li>';
			} else {
				$items .= '<div><span class="wbcf-block__sublabel">' . esc_html( (string) $key ) . '</span>: ' . weblock_cf_block_value_html( $field, $item ) . '</div>';
			}
		}
		return $is_list ? '<ul>' . $items . '</ul>' : $items;
	}
	if ( is_bool( $formatted ) ) {
		return $formatted ? esc_html__( 'はい', 'weblock-custom-fields' ) : esc_html__( 'いいえ', 'weblock-custom-fields' );
	}
	if ( 'wysiwyg' === $type ) {
		// weblock_cf_format_value() already ran the_content filters.
		return (string) $formatted;
	}
	if ( 'image' === $type && is_string( $formatted ) ) {
		// URL return format.
		return '<img src="' . esc_url( $formatted ) . '" alt="">';
	}
	if ( 'file' === $type && is_string( $formatted ) ) {
		return '<a href="' . esc_url( $formatted ) . '">' . esc_html( $formatted ) . '</a>';
	}
	if ( 'url' === $type || 'page_link' === $type || 'oembed' === $type ) {
		return '<a href="' . esc_url( (string) $formatted ) . '">' . esc_html( (string) $formatted ) . '</a>';
	}
	return esc_html( (string) $formatted );
}

/**
 * Resolve a field against the block contexts (used by
 * weblock_cf_get_field()). Returns null when the request is not
 * about a block, so normal post/option resolution continues.
 *
 * Resolution order:
 * - $post_id "block_..." → the context registered under that id
 *   during this request (a hit with a null value is still a hit:
 *   the caller must not fall through to post meta).
 * - $post_id false → the innermost block currently rendering,
 *   but only when the selector names one of its fields.
 *
 * @param string     $selector Field name or key.
 * @param int|string $post_id  Post target passed to get_field().
 * @return array|null { field: array|null, value: mixed }
 */
function weblock_cf_resolve_block_field( $selector, $post_id = false ) {
	$context = null;
	if ( is_string( $post_id ) && 0 === strpos( $post_id, 'block_' ) ) {
		$contexts = isset( $GLOBALS['wbcf_block_contexts'] ) && is_array( $GLOBALS['wbcf_block_contexts'] ) ? $GLOBALS['wbcf_block_contexts'] : array();
		if ( isset( $contexts[ $post_id ] ) ) {
			$context = $contexts[ $post_id ];
		} else {
			// An explicit block id that is not (or no longer) known:
			// still a block request, never a post meta lookup.
			return array( 'field' => null, 'value' => null );
		}
	} elseif ( false === $post_id ) {
		$stack = isset( $GLOBALS['wbcf_block_context_stack'] ) && is_array( $GLOBALS['wbcf_block_context_stack'] ) ? $GLOBALS['wbcf_block_context_stack'] : array();
		if ( ! $stack ) {
			return null;
		}
		$context = end( $stack );
	}
	if ( ! $context ) {
		return null;
	}
	$field = weblock_cf_find_field_in( isset( $context['fields'] ) ? $context['fields'] : array(), $selector );
	if ( false === $post_id && ! $field ) {
		// Inside a template, a selector that is not one of the
		// block's fields belongs to the surrounding post.
		return null;
	}
	$name  = $field ? $field['name'] : $selector;
	$value = isset( $context['data'] ) && is_array( $context['data'] ) && array_key_exists( $name, $context['data'] ) ? $context['data'][ $name ] : null;
	return array(
		'field' => $field,
		'value' => $value,
	);
}
