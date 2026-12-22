<?php
/**
 * Field input rendering (metabox / options page), saving.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a list of fields.
 *
 * @param array  $fields Fields.
 * @param array  $values Values keyed by field name.
 * @param string $prefix Input name prefix, e.g. wbcf.
 */
function weblock_cf_render_fields( $fields, $values, $prefix = 'wbcf', $group_settings = null ) {
	$tab_open       = false;
	$accordion_open = false;
	$pushed         = false;
	if ( null !== $group_settings ) {
		$GLOBALS['wbcf_group_settings_stack'][] = $group_settings;
		$pushed = true;
	}
	$settings = weblock_cf_current_group_settings();
	$classes  = 'wbcf-fields';
	if ( isset( $settings['label_placement'] ) && 'left' === $settings['label_placement'] ) {
		$classes .= ' wbcf-fields--labels-left';
	}
	if ( isset( $settings['style'] ) && 'seamless' === $settings['style'] ) {
		$classes .= ' wbcf-fields--seamless';
	}
	echo '<div class="' . esc_attr( $classes ) . '">';
	foreach ( (array) $fields as $field ) {
		if ( 'tab' === $field['type'] ) {
			if ( $accordion_open ) {
				echo '</div></div>';
				$accordion_open = false;
			}
			if ( $tab_open ) {
				echo '</div>';
				$tab_open = false;
			}
			// Endpoint tab: closes the current panel, opens none.
			if ( ! empty( $field['endpoint'] ) ) {
				continue;
			}
			echo '<div class="wbcf-tab-panel" data-wbcf-tab="' . esc_attr( $field['key'] ) . '">';
			$tab_open = true;
			continue;
		}
		if ( 'accordion' === $field['type'] ) {
			if ( $accordion_open ) {
				echo '</div></div>';
				$accordion_open = false;
			}
			// An endpoint accordion only closes the current section.
			if ( ! empty( $field['endpoint'] ) ) {
				continue;
			}
			$expanded = ! empty( $field['open'] );
			echo '<div class="wbcf-accordion" data-wbcf-accordion data-wbcf-multi-expand="' . ( ! empty( $field['multi_expand'] ) ? '1' : '0' ) . '">';
			echo '<button type="button" class="wbcf-accordion__head" aria-expanded="' . ( $expanded ? 'true' : 'false' ) . '">' . esc_html( $field['label'] ) . '<span class="wbcf-accordion__icon" aria-hidden="true"></span></button>';
			echo '<div class="wbcf-accordion__body"' . ( $expanded ? '' : ' hidden' ) . '>';
			$accordion_open = true;
			continue;
		}
		$value = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : ( isset( $field['default'] ) ? $field['default'] : '' );
		weblock_cf_render_field( $field, $value, $prefix . '[' . $field['name'] . ']', $fields, $values );
	}
	if ( $accordion_open ) {
		echo '</div></div>';
	}
	if ( $tab_open ) {
		echo '</div>';
	}
	echo '</div>';
	if ( $pushed ) {
		array_pop( $GLOBALS['wbcf_group_settings_stack'] );
	}
}

/**
 * Group display settings currently in effect for rendering
 * (innermost group wins; nested field lists inherit).
 *
 * @return array
 */
function weblock_cf_current_group_settings() {
	$stack = isset( $GLOBALS['wbcf_group_settings_stack'] ) && is_array( $GLOBALS['wbcf_group_settings_stack'] ) ? $GLOBALS['wbcf_group_settings_stack'] : array();
	if ( $stack ) {
		return (array) end( $stack );
	}
	return weblock_cf_group_settings_defaults();
}

/**
 * Tab navigation for a field list (if tabs exist).
 *
 * @param array $fields Fields.
 */
function weblock_cf_render_tabs_nav( $fields ) {
	$tabs = array();
	foreach ( (array) $fields as $field ) {
		if ( 'tab' === $field['type'] && empty( $field['endpoint'] ) ) {
			$tabs[] = $field;
		}
	}
	if ( ! $tabs ) {
		return;
	}
	$placement = isset( $tabs[0]['layout'] ) && 'left' === $tabs[0]['layout'] ? ' wbcf-tabs--left' : '';
	echo '<ul class="wbcf-tabs' . esc_attr( $placement ) . '">';
	foreach ( $tabs as $i => $tab ) {
		echo '<li><button type="button" class="wbcf-tab-btn' . ( 0 === $i ? ' is-active' : '' ) . '" data-wbcf-tab-btn="' . esc_attr( $tab['key'] ) . '">' . esc_html( $tab['label'] ) . '</button></li>';
	}
	echo '</ul>';
}

/**
 * Validation / maxlength attributes shared by text-like inputs.
 *
 * @param array $field Field.
 * @return string Escaped attribute string (leading space included).
 */
function weblock_cf_text_attrs( $field ) {
	$attrs = '';
	if ( ! empty( $field['maxlength'] ) ) {
		$attrs .= ' maxlength="' . esc_attr( (int) $field['maxlength'] ) . '"';
	}
	if ( ! empty( $field['pattern'] ) ) {
		$attrs .= ' pattern="' . esc_attr( $field['pattern'] ) . '"';
	}
	return $attrs;
}

/**
 * Convert a stored date/time value to the value an HTML
 * datetime-local / time input expects.
 *
 * @param mixed  $value Stored value.
 * @param string $format Stored (return) format.
 * @param bool   $date Whether a date part is expected.
 * @return string
 */
function weblock_cf_html_datetime_value( $value, $format, $date = true ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( '' === $format ) {
		$format = $date ? 'Y-m-d H:i:s' : 'H:i:s';
	}
	$dt = DateTime::createFromFormat( $format, $value );
	if ( ! $dt ) {
		$normalised = weblock_cf_normalize_datetime( $value, $format, $date );
		$dt         = '' !== $normalised ? DateTime::createFromFormat( $format, $normalised ) : null;
	}
	if ( ! $dt ) {
		return '';
	}
	$with_seconds = false !== strpos( $format, 's' );
	return $dt->format( $date ? ( 'Y-m-d\TH:i' . ( $with_seconds ? ':s' : '' ) ) : ( 'H:i' . ( $with_seconds ? ':s' : '' ) ) );
}

/**
 * Option groups for a page_link field: site home, post type archives
 * and individual posts of the configured post types.
 *
 * @param array $field Field definition.
 * @return array Group label => array( URL => label ).
 */
function weblock_cf_page_link_options( $field ) {
	$post_types = ! empty( $field['post_types'] ) ? (array) $field['post_types'] : array( 'post', 'page' );
	$groups     = array();
	$general    = array( home_url( '/' ) => __( 'トップページ', 'weblock-custom-fields' ) );
	foreach ( $post_types as $post_type ) {
		$archive = get_post_type_archive_link( $post_type );
		if ( $archive ) {
			$object             = get_post_type_object( $post_type );
			$general[ $archive ] = sprintf( '%s %s', $object ? $object->label : $post_type, __( 'アーカイブ', 'weblock-custom-fields' ) );
		}
	}
	$groups[ __( 'アーカイブ', 'weblock-custom-fields' ) ] = $general;
	foreach ( $post_types as $post_type ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		if ( ! $posts ) {
			continue;
		}
		$object  = get_post_type_object( $post_type );
		$options = array();
		foreach ( $posts as $option_post ) {
			$url = get_permalink( $option_post );
			if ( $url ) {
				$options[ $url ] = get_the_title( $option_post );
			}
		}
		if ( $options ) {
			$groups[ $object ? $object->label : $post_type ] = $options;
		}
	}
	return $groups;
}

/**
 * Data attributes carrying a media field's client-side constraints
 * (allowed extensions, size limits in MB, library restriction).
 *
 * @param array $field Field.
 * @return string
 */
function weblock_cf_media_data_attrs( $field ) {
	$attrs = '';
	if ( ! empty( $field['mime_types'] ) ) {
		$exts = array();
		foreach ( preg_split( '/[\s,]+/', (string) $field['mime_types'] ) as $ext ) {
			$ext = strtolower( trim( $ext, " \t\n\r\0\x0B." ) );
			if ( '' !== $ext ) {
				$exts[] = $ext;
			}
		}
		if ( $exts ) {
			$attrs .= ' data-mime-types="' . esc_attr( implode( ',', $exts ) ) . '"';
		}
	}
	if ( isset( $field['min_size'] ) && '' !== $field['min_size'] ) {
		$attrs .= ' data-min-size="' . esc_attr( $field['min_size'] ) . '"';
	}
	if ( isset( $field['max_size'] ) && '' !== $field['max_size'] ) {
		$attrs .= ' data-max-size="' . esc_attr( $field['max_size'] ) . '"';
	}
	if ( isset( $field['library'] ) && 'uploaded_to' === $field['library'] ) {
		global $post;
		if ( $post && isset( $post->ID ) ) {
			$attrs .= ' data-uploaded-to="' . esc_attr( (int) $post->ID ) . '"';
		}
	}
	return $attrs;
}

/**
 * Wrap a text-like input with its prepend / append text (0.0.12).
 *
 * @param array  $field Field.
 * @param string $input_html Input markup.
 * @return string
 */
function weblock_cf_wrap_affix( $field, $input_html ) {
	$prepend = isset( $field['prepend'] ) ? (string) $field['prepend'] : '';
	$append  = isset( $field['append'] ) ? (string) $field['append'] : '';
	if ( '' === $prepend && '' === $append ) {
		return $input_html;
	}
	$html = '<span class="wbcf-affix">';
	if ( '' !== $prepend ) {
		$html .= '<span class="wbcf-affix__text">' . esc_html( $prepend ) . '</span>';
	}
	$html .= $input_html;
	if ( '' !== $append ) {
		$html .= '<span class="wbcf-affix__text">' . esc_html( $append ) . '</span>';
	}
	return $html . '</span>';
}

/**
 * Render one field input.
 *
 * @param array  $field Field.
 * @param mixed  $value Value.
 * @param string $name Input name.
 * @param array  $siblings Field definitions in the same list (for
 *                         conditional logic initial state).
 * @param array  $values Current values keyed by field name.
 */
function weblock_cf_render_field( $field, $value, $name, $siblings = array(), $values = array() ) {
	$type  = $field['type'];
	$id    = 'wbcf-' . sanitize_html_class( str_replace( array( '[', ']' ), '-', $name ) );
	$label = isset( $field['label'] ) ? $field['label'] : $field['name'];

	$wrapper    = isset( $field['wrapper'] ) && is_array( $field['wrapper'] ) ? $field['wrapper'] : array();
	$classes    = 'wbcf-field wbcf-field--' . $type;
	if ( ! empty( $wrapper['class'] ) ) {
		foreach ( preg_split( '/\s+/', trim( $wrapper['class'] ) ) as $extra_class ) {
			if ( '' !== $extra_class ) {
				$classes .= ' ' . sanitize_html_class( $extra_class );
			}
		}
	}
	$open = '<div class="' . esc_attr( $classes ) . '"';
	if ( ! empty( $wrapper['id'] ) ) {
		$open .= ' id="' . esc_attr( $wrapper['id'] ) . '"';
	}
	if ( ! empty( $wrapper['width'] ) ) {
		$open .= ' style="width:' . esc_attr( min( 100, absint( $wrapper['width'] ) ) ) . '%"';
	}
	$open .= ' data-wbcf-name="' . esc_attr( $field['name'] ) . '" data-wbcf-key="' . esc_attr( isset( $field['key'] ) ? $field['key'] : '' ) . '"';
	if ( ! empty( $field['conditional_logic'] ) ) {
		$open .= ' data-wbcf-conditions="' . esc_attr( wp_json_encode( $field['conditional_logic'] ) ) . '"';
		if ( ! weblock_cf_field_is_visible( $field, $siblings, $values ) ) {
			$open .= ' hidden';
		}
	}
	$open .= '>';
	echo $open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from escaped parts above.
	if ( 'message' !== $type ) {
		echo '<label class="wbcf-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label );
		if ( ! empty( $field['required'] ) ) {
			echo ' <span class="wbcf-required">*</span>';
		}
		echo '</label>';
	}
	$wbcf_settings       = weblock_cf_current_group_settings();
	$instructions_after  = isset( $wbcf_settings['instruction_placement'] ) && 'field' === $wbcf_settings['instruction_placement'];
	$instructions_html   = '';
	if ( ! empty( $field['instructions'] ) ) {
		$instructions_html = '<p class="wbcf-field__instructions">' . esc_html( $field['instructions'] ) . '</p>';
	}
	if ( ! $instructions_after ) {
		echo $instructions_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
	ob_start();

	switch ( $type ) {
		case 'textarea':
			$rows = ! empty( $field['rows'] ) ? (int) $field['rows'] : 5;
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( $rows ) . '" class="large-text" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . weblock_cf_text_attrs( $field ) . '>' . esc_textarea( (string) $value ) . '</textarea>';
			break;

		case 'wysiwyg':
			if ( substr_count( $name, '[' ) <= 1 ) {
				$editor_tabs = isset( $field['editor_tabs'] ) ? $field['editor_tabs'] : '';
				$editor_args = array(
					'textarea_name' => $name,
					'textarea_rows' => 8,
					'media_buttons' => ! isset( $field['media_upload'] ) || ! empty( $field['media_upload'] ),
					'quicktags'     => 'text' === $editor_tabs || 'all' === $editor_tabs || '' === $editor_tabs,
				);
				if ( 'text' === $editor_tabs ) {
					$editor_args['tinymce'] = false;
				}
				if ( isset( $field['toolbar'] ) && 'basic' === $field['toolbar'] ) {
					$editor_args['tinymce'] = array(
						'toolbar1' => 'bold,italic,underline,bullist,numlist,link,unlink,undo,redo',
						'toolbar2' => '',
					);
				}
				wp_editor( (string) $value, $id, $editor_args );
			} else {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="6" class="large-text">' . esc_textarea( (string) $value ) . '</textarea>';
			}
			break;

		case 'number':
			$number_attrs = '';
			if ( isset( $field['min'] ) && '' !== $field['min'] ) {
				$number_attrs .= ' min="' . esc_attr( $field['min'] ) . '"';
			}
			if ( isset( $field['max'] ) && '' !== $field['max'] ) {
				$number_attrs .= ' max="' . esc_attr( $field['max'] ) . '"';
			}
			$number_attrs .= ' step="' . esc_attr( isset( $field['step'] ) && '' !== $field['step'] ? $field['step'] : 'any' ) . '"';
			echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . $number_attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $number_attrs is built from escaped parts.
			break;

		case 'range':
			$range_min  = isset( $field['min'] ) && '' !== $field['min'] ? $field['min'] : '0';
			$range_max  = isset( $field['max'] ) && '' !== $field['max'] ? $field['max'] : '100';
			$range_step = isset( $field['step'] ) && '' !== $field['step'] ? $field['step'] : '1';
			echo '<div class="wbcf-range" data-wbcf-range>';
			echo '<input type="range" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( $range_min ) . '" max="' . esc_attr( $range_max ) . '" step="' . esc_attr( $range_step ) . '" class="wbcf-range__slider">';
			echo '<input type="number" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( $range_min ) . '" max="' . esc_attr( $range_max ) . '" step="' . esc_attr( $range_step ) . '" class="wbcf-range__num" aria-label="' . esc_attr__( '数値で入力', 'weblock-custom-fields' ) . '">';
			echo '</div>';
			break;

		case 'email':
		case 'url':
		case 'password':
			echo weblock_cf_wrap_affix( $field, '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . weblock_cf_text_attrs( $field ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped.
			break;

		case 'date_picker':
			$date_value_format = isset( $field['value_format'] ) ? $field['value_format'] : '';
			$date_input_value  = weblock_cf_html_datetime_value( $value, $date_value_format, true );
			// html_datetime_value returns a datetime string; keep the date part.
			$date_input_value = substr( (string) $date_input_value, 0, 10 );
			$first_day_attr   = isset( $field['first_day'] ) && '' !== $field['first_day'] ? ' data-first-day="' . esc_attr( (int) $field['first_day'] ) . '"' : '';
			echo '<input type="date" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $date_input_value ) . '"' . $first_day_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr escaped above.
			if ( ! empty( $field['display_format'] ) && '' !== (string) $value ) {
				$display = weblock_cf_normalize_datetime( (string) $value, $field['display_format'], true );
				if ( '' !== $display ) {
					echo '<p class="wbcf-field__instructions">' . esc_html( sprintf( __( '表示形式: %s', 'weblock-custom-fields' ), $display ) ) . '</p>';
				}
			}
			break;

		case 'date_time_picker':
		case 'time_picker':
			$is_datetime  = 'date_time_picker' === $type;
			$value_format = isset( $field['value_format'] ) ? $field['value_format'] : '';
			$input_value  = weblock_cf_html_datetime_value( $value, $value_format, $is_datetime );
			$with_seconds = false !== strpos( '' !== $value_format ? $value_format : ( $is_datetime ? 'Y-m-d H:i:s' : 'H:i:s' ), 's' );
			$first_day_attr = $is_datetime && isset( $field['first_day'] ) && '' !== $field['first_day'] ? ' data-first-day="' . esc_attr( (int) $field['first_day'] ) . '"' : '';
			echo '<input type="' . ( $is_datetime ? 'datetime-local' : 'time' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $input_value ) . '"' . ( $with_seconds ? ' step="1"' : '' ) . $first_day_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs escaped above.
			if ( ! empty( $field['display_format'] ) && '' !== (string) $value ) {
				$display = weblock_cf_normalize_datetime( $value, $field['display_format'], $is_datetime );
				if ( '' !== $display ) {
					echo '<p class="wbcf-field__instructions">' . esc_html( sprintf( __( '表示形式: %s', 'weblock-custom-fields' ), $display ) ) . '</p>';
				}
			}
			break;

		case 'color_picker':
			$alpha_attr = ! empty( $field['enable_opacity'] ) ? ' data-alpha-enabled="true" data-alpha="true"' : '';
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="wbcf-color-picker"' . $alpha_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attr string.
			break;

		case 'icon_picker':
			weblock_cf_icon_field( $name, (string) $value, $id );
			break;

		case 'oembed':
			echo '<input type="url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text" placeholder="' . esc_attr( $field['placeholder'] ) . '">';
			if ( '' !== (string) $value ) {
				$embed = wp_oembed_get( (string) $value );
				if ( $embed ) {
					echo '<div class="wbcf-oembed__preview">' . $embed . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oEmbed HTML from WordPress core.
				}
			}
			break;

		case 'button_group':
			$choices = weblock_cf_parse_choices( $field['choices'] );
			$layout  = isset( $field['layout'] ) && 'vertical' === $field['layout'] ? ' wbcf-button-group--vertical' : '';
			echo '<div class="wbcf-button-group' . esc_attr( $layout ) . '" role="radiogroup">';
			if ( ! empty( $field['allow_null'] ) ) {
				echo '<label class="wbcf-button-group__item"><input type="radio" name="' . esc_attr( $name ) . '" value=""' . checked( '' === (string) $value, true, false ) . '><span>' . esc_html__( '— なし —', 'weblock-custom-fields' ) . '</span></label>';
			}
			foreach ( $choices as $choice_value => $choice_label ) {
				echo '<label class="wbcf-button-group__item"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $choice_value ) . '"' . checked( (string) $value, (string) $choice_value, false ) . '><span>' . esc_html( $choice_label ) . '</span></label>';
			}
			echo '</div>';
			break;

		case 'true_false':
			$tf_on  = ! empty( $field['ui_on_text'] ) ? $field['ui_on_text'] : __( '有効', 'weblock-custom-fields' );
			$tf_off = ! empty( $field['ui_off_text'] ) ? $field['ui_off_text'] : __( '無効', 'weblock-custom-fields' );
			if ( isset( $field['ui_style'] ) && 'checkbox' === $field['ui_style'] ) {
				echo '<label class="wbcf-choice"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $value ), true, false ) . '> ' . esc_html( ! empty( $field['message'] ) ? $field['message'] : $tf_on ) . '</label>';
			} else {
				echo '<label class="wbcf-switch wb-ui-toggle"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $value ), true, false ) . '> <span class="wbcf-truefalse__state" data-on="' . esc_attr( $tf_on ) . '" data-off="' . esc_attr( $tf_off ) . '">' . esc_html( ! empty( $value ) ? $tf_on : $tf_off ) . '</span></label>';
				if ( ! empty( $field['message'] ) ) {
					echo ' <span class="wbcf-field__instructions">' . esc_html( $field['message'] ) . '</span>';
				}
			}
			break;

		case 'select':
			$choices       = weblock_cf_parse_choices( $field['choices'] );
			$is_multiple   = ! empty( $field['multiple'] );
			$selected_vals = array_map( 'strval', (array) $value );
			$select_class  = isset( $field['ui_style'] ) && 'enhanced' === $field['ui_style'] ? ' class="wbcf-select-enhanced"' : '';
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . ( $is_multiple ? '[]' : '' ) . '"' . ( $is_multiple ? ' multiple size="6"' : '' ) . $select_class . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $select_class is a fixed string.
			if ( ! $is_multiple ) {
				echo '<option value="">' . esc_html__( '— 選択 —', 'weblock-custom-fields' ) . '</option>';
			}
			foreach ( $choices as $choice_value => $choice_label ) {
				echo '<option value="' . esc_attr( $choice_value ) . '"' . selected( in_array( (string) $choice_value, $selected_vals, true ), true, false ) . '>' . esc_html( $choice_label ) . '</option>';
			}
			echo '</select>';
			if ( $is_multiple && empty( $field['allow_null'] ) ) {
				echo '<p class="wbcf-field__instructions">' . esc_html__( 'Ctrl / Command キーを押しながら複数選択できます。', 'weblock-custom-fields' ) . '</p>';
			}
			break;

		case 'radio':
		case 'checkbox':
			$choices     = weblock_cf_parse_choices( $field['choices'] );
			$layout_cls  = isset( $field['layout'] ) && 'vertical' === $field['layout'] ? ' wbcf-choices--vertical' : ' wbcf-choices--horizontal';
			echo '<div class="wbcf-choices' . esc_attr( $layout_cls ) . '">';
			if ( 'checkbox' === $type && ! empty( $field['toggle_all'] ) ) {
				echo '<label class="wbcf-choice wbcf-choice--toggle-all"><input type="checkbox" class="wbcf-toggle-all"> ' . esc_html__( 'すべて選択', 'weblock-custom-fields' ) . '</label>';
			}
			if ( 'radio' === $type && ! empty( $field['allow_null'] ) ) {
				echo '<label class="wbcf-choice"><input type="radio" name="' . esc_attr( $name ) . '" value=""' . checked( '' === (string) $value, true, false ) . '> ' . esc_html__( '— なし —', 'weblock-custom-fields' ) . '</label>';
			}
			foreach ( $choices as $choice_value => $choice_label ) {
				$checked = 'checkbox' === $type
					? in_array( (string) $choice_value, array_map( 'strval', (array) $value ), true )
					: (string) $value === (string) $choice_value;
				$input_name = 'checkbox' === $type ? $name . '[]' : $name;
				echo '<label class="wbcf-choice"><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $input_name ) . '" value="' . esc_attr( $choice_value ) . '"' . checked( $checked, true, false ) . '> ' . esc_html( $choice_label ) . '</label>';
			}
			if ( 'radio' === $type && ! empty( $field['other_choice'] ) ) {
				$is_other = '' !== (string) $value && ! isset( $choices[ (string) $value ] );
				echo '<label class="wbcf-choice wbcf-choice--other"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $is_other ? (string) $value : '' ) . '" class="wbcf-other-radio"' . checked( $is_other, true, false ) . '> ' . esc_html__( 'その他', 'weblock-custom-fields' ) . '</label>';
				echo '<input type="text" class="wbcf-other-text" value="' . esc_attr( $is_other ? (string) $value : '' ) . '" placeholder="' . esc_attr__( 'その他の内容', 'weblock-custom-fields' ) . '" aria-label="' . esc_attr__( 'その他の内容', 'weblock-custom-fields' ) . '">';
			}
			echo '</div>';
			break;

		case 'image':
		case 'file':
			$attachment_id = absint( $value );
			echo '<div class="wbcf-media" data-wbcf-media="' . esc_attr( $type ) . '"' . weblock_cf_media_data_attrs( $field ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs escaped in helper.
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $attachment_id ) . '" class="wbcf-media__id">';
			echo '<div class="wbcf-media__preview">';
			if ( $attachment_id ) {
				if ( 'image' === $type ) {
					echo wp_get_attachment_image( $attachment_id, ! empty( $field['preview_size'] ) ? $field['preview_size'] : 'thumbnail' );
				} else {
					echo '<span class="wbcf-media__filename">' . esc_html( basename( (string) get_attached_file( $attachment_id ) ) ) . '</span>';
				}
			}
			echo '</div>';
			echo '<button type="button" class="wb-ui-btn wb-ui-btn--sm wbcf-media__select">' . esc_html__( '選択', 'weblock-custom-fields' ) . '</button> ';
			echo '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm wbcf-media__remove">' . esc_html__( '削除', 'weblock-custom-fields' ) . '</button>';
			echo '</div>';
			break;

		case 'gallery':
			$ids = array_filter( array_map( 'absint', (array) $value ) );
			echo '<div class="wbcf-gallery" data-wbcf-gallery' . weblock_cf_media_data_attrs( $field ) . ' data-min-count="' . esc_attr( (int) ( isset( $field['min_count'] ) ? $field['min_count'] : 0 ) ) . '" data-max-count="' . esc_attr( (int) ( isset( $field['max_count'] ) ? $field['max_count'] : 0 ) ) . '">';
			echo '<div class="wbcf-gallery__items">';
			foreach ( $ids as $attachment_id ) {
				echo '<div class="wbcf-gallery__item">';
				echo wp_get_attachment_image( $attachment_id, ! empty( $field['preview_size'] ) ? $field['preview_size'] : 'thumbnail' );
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $attachment_id ) . '">';
				echo '<button type="button" class="wbcf-gallery__remove" aria-label="' . esc_attr__( '削除', 'weblock-custom-fields' ) . '">×</button>';
				echo '</div>';
			}
			echo '</div>';
			echo '<button type="button" class="wb-ui-btn wb-ui-btn--sm wbcf-gallery__add">' . esc_html__( '画像を追加', 'weblock-custom-fields' ) . '</button>';
			echo '<template class="wbcf-gallery__template"><div class="wbcf-gallery__item"><img src="" alt=""><input type="hidden" name="' . esc_attr( $name ) . '[]" value=""><button type="button" class="wbcf-gallery__remove" aria-label="' . esc_attr__( '削除', 'weblock-custom-fields' ) . '">×</button></div></template>';
			echo '</div>';
			break;

		case 'link':
			$link = is_array( $value ) ? $value : array();
			echo '<div class="wbcf-link">';
			echo '<input type="url" name="' . esc_attr( $name ) . '[url]" value="' . esc_attr( isset( $link['url'] ) ? $link['url'] : '' ) . '" placeholder="URL" class="regular-text"> ';
			echo '<input type="text" name="' . esc_attr( $name ) . '[title]" value="' . esc_attr( isset( $link['title'] ) ? $link['title'] : '' ) . '" placeholder="' . esc_attr__( 'リンクテキスト', 'weblock-custom-fields' ) . '"> ';
			echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[target]" value="_blank"' . checked( isset( $link['target'] ) && '_blank' === $link['target'], true, false ) . '> ' . esc_html__( '新しいタブで開く', 'weblock-custom-fields' ) . '</label>';
			echo '</div>';
			break;

		case 'post_object':
		case 'relationship':
			$is_rel        = 'relationship' === $type;
			$multiple      = $is_rel || ! empty( $field['multiple'] );
			$filters       = isset( $field['filters'] ) && is_array( $field['filters'] ) ? $field['filters'] : array();
			$filter_types  = array();
			if ( $is_rel && in_array( 'post_type', $filters, true ) && ! empty( $field['post_types'] ) ) {
				$filter_types = (array) $field['post_types'];
			} elseif ( ! empty( $field['post_type'] ) ) {
				$filter_types = array( $field['post_type'] );
			} else {
				$filter_types = array( 'post' );
			}
			$posts     = get_posts(
				array(
					'post_type'      => $filter_types,
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			$selected      = array_map( 'absint', (array) $value );
			$filter_tax    = ( $is_rel && in_array( 'taxonomy', $filters, true ) && ! empty( $field['taxonomy'] ) ) ? $field['taxonomy'] : ( ! $is_rel && ! empty( $field['taxonomy'] ) ? $field['taxonomy'] : '' );
			$show_search   = $is_rel && in_array( 'search', $filters, true );
			$show_type_f   = $is_rel && in_array( 'post_type', $filters, true ) && count( $filter_types ) > 1;
			$show_tax_f    = '' !== $filter_tax && taxonomy_exists( $filter_tax );
			$with_thumbs   = $is_rel && isset( $field['elements'] ) && is_array( $field['elements'] ) && in_array( 'featured_image', $field['elements'], true );
			if ( $show_search || $show_type_f || $show_tax_f ) {
				echo '<div class="wbcf-rel-filters">';
				if ( $show_search ) {
					echo '<input type="search" class="wbcf-rel-search" placeholder="' . esc_attr__( '検索', 'weblock-custom-fields' ) . '" aria-label="' . esc_attr__( '検索', 'weblock-custom-fields' ) . '">';
				}
				if ( $show_type_f ) {
					echo '<select class="wbcf-rel-type-filter" aria-label="' . esc_attr__( '投稿タイプで絞り込み', 'weblock-custom-fields' ) . '"><option value="">' . esc_html__( 'すべての投稿タイプ', 'weblock-custom-fields' ) . '</option>';
					foreach ( $filter_types as $ft ) {
						$ft_obj = get_post_type_object( $ft );
						echo '<option value="' . esc_attr( $ft ) . '">' . esc_html( $ft_obj ? $ft_obj->label : $ft ) . '</option>';
					}
					echo '</select>';
				}
				if ( $show_tax_f ) {
					$filter_terms = get_terms( array( 'taxonomy' => $filter_tax, 'hide_empty' => false, 'orderby' => 'name' ) );
					if ( ! is_wp_error( $filter_terms ) && $filter_terms ) {
						echo '<select class="wbcf-rel-tax-filter" aria-label="' . esc_attr__( 'タームで絞り込み', 'weblock-custom-fields' ) . '"><option value="">' . esc_html__( 'すべてのターム', 'weblock-custom-fields' ) . '</option>';
						foreach ( $filter_terms as $filter_term ) {
							echo '<option value="' . esc_attr( $filter_term->slug ) . '">' . esc_html( $filter_term->name ) . '</option>';
						}
						echo '</select>';
					} else {
						$show_tax_f = false;
					}
				}
				echo '</div>';
			}
			$select_attrs = ' class="wbcf-post-select' . ( isset( $field['ui_style'] ) && 'enhanced' === $field['ui_style'] ? ' wbcf-select-enhanced' : '' ) . '"';
			if ( $show_search || $show_type_f || $show_tax_f ) {
				$select_attrs .= ' data-wbcf-rel-select="1"';
			}
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . ( $multiple ? '[]' : '' ) . '"' . ( $multiple ? ' multiple size="8"' : '' ) . $select_attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs built from fixed strings.
			if ( ! $multiple ) {
				echo '<option value="">' . esc_html__( '— 選択 —', 'weblock-custom-fields' ) . '</option>';
			}
			foreach ( $posts as $option_post ) {
				$option_attrs = '';
				if ( $show_type_f ) {
					$option_attrs .= ' data-post-type="' . esc_attr( $option_post->post_type ) . '"';
				}
				if ( $show_tax_f ) {
					$post_terms = wp_get_post_terms( $option_post->ID, $filter_tax, array( 'fields' => 'slugs' ) );
					$option_attrs .= ' data-terms="' . esc_attr( is_array( $post_terms ) && ! is_wp_error( $post_terms ) ? implode( ',', $post_terms ) : '' ) . '"';
				}
				if ( $with_thumbs ) {
					$thumb = get_the_post_thumbnail_url( $option_post->ID, 'thumbnail' );
					$option_attrs .= ' data-thumb="' . esc_url( $thumb ? $thumb : '' ) . '"';
				}
				echo '<option value="' . esc_attr( $option_post->ID ) . '"' . selected( in_array( (int) $option_post->ID, $selected, true ), true, false ) . $option_attrs . '>' . esc_html( get_the_title( $option_post ) ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs escaped above.
			}
			echo '</select>';
			if ( $multiple ) {
				echo '<p class="wbcf-field__instructions">' . esc_html__( 'Ctrl / Command キーを押しながら複数選択できます。', 'weblock-custom-fields' ) . '</p>';
			}
			if ( $with_thumbs ) {
				echo '<div class="wbcf-rel-thumbs">';
				foreach ( $posts as $option_post ) {
					if ( ! in_array( (int) $option_post->ID, $selected, true ) ) {
						continue;
					}
					$thumb = get_the_post_thumbnail_url( $option_post->ID, 'thumbnail' );
					if ( $thumb ) {
						echo '<span class="wbcf-rel-thumb" data-rel-thumb="' . esc_attr( $option_post->ID ) . '"><img src="' . esc_url( $thumb ) . '" alt="">' . esc_html( get_the_title( $option_post ) ) . '</span>';
					}
				}
				echo '</div>';
			}
			break;

		case 'user':
			$user_args = array(
				'orderby' => 'display_name',
				'order'   => 'ASC',
				'number'  => 500,
				'fields'  => array( 'ID', 'display_name', 'user_login' ),
			);
			if ( ! empty( $field['roles'] ) ) {
				$user_args['role__in'] = (array) $field['roles'];
			}
			$users    = get_users( $user_args );
			$multiple = ! empty( $field['multiple'] );
			$selected = array_map( 'absint', (array) $value );
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . ( $multiple ? '[]' : '' ) . '"' . ( $multiple ? ' multiple size="8"' : '' ) . ' class="wbcf-post-select">';
			if ( ! $multiple ) {
				echo '<option value="">' . esc_html__( '— 選択 —', 'weblock-custom-fields' ) . '</option>';
			}
			foreach ( $users as $option_user ) {
				$user_label = $option_user->display_name ? $option_user->display_name : $option_user->user_login;
				echo '<option value="' . esc_attr( $option_user->ID ) . '"' . selected( in_array( (int) $option_user->ID, $selected, true ), true, false ) . '>' . esc_html( $user_label ) . '</option>';
			}
			echo '</select>';
			if ( $multiple ) {
				echo '<p class="wbcf-field__instructions">' . esc_html__( 'Ctrl / Command キーを押しながら複数選択できます。', 'weblock-custom-fields' ) . '</p>';
			}
			break;

		case 'taxonomy_field':
			$taxonomy = isset( $field['taxonomy'] ) ? $field['taxonomy'] : '';
			$ui       = isset( $field['taxonomy_ui'] ) ? $field['taxonomy_ui'] : 'checkbox';
			$terms    = ( '' !== $taxonomy && taxonomy_exists( $taxonomy ) )
				? get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
						'orderby'    => 'name',
						'order'      => 'ASC',
					)
				)
				: array();
			if ( is_wp_error( $terms ) ) {
				$terms = array();
			}
			$multiple = ! empty( $field['multiple'] ) || in_array( $ui, array( 'checkbox', 'multi_select' ), true );
			$selected = array_map( 'absint', (array) $value );
			if ( 'checkbox' === $ui ) {
				foreach ( $terms as $term ) {
					echo '<label class="wbcf-choice"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $term->term_id ) . '"' . checked( in_array( (int) $term->term_id, $selected, true ), true, false ) . '> ' . esc_html( $term->name ) . '</label>';
				}
			} elseif ( 'radio' === $ui ) {
				if ( ! empty( $field['allow_null'] ) ) {
					echo '<label class="wbcf-choice"><input type="radio" name="' . esc_attr( $name ) . '" value=""' . checked( ! $selected, true, false ) . '> ' . esc_html__( '— なし —', 'weblock-custom-fields' ) . '</label>';
				}
				foreach ( $terms as $term ) {
					echo '<label class="wbcf-choice"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $term->term_id ) . '"' . checked( in_array( (int) $term->term_id, $selected, true ), true, false ) . '> ' . esc_html( $term->name ) . '</label>';
				}
			} else {
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . ( $multiple ? '[]' : '' ) . '"' . ( $multiple ? ' multiple size="8"' : '' ) . ' class="wbcf-post-select">';
				if ( ! $multiple ) {
					echo '<option value="">' . esc_html__( '— 選択 —', 'weblock-custom-fields' ) . '</option>';
				}
				foreach ( $terms as $term ) {
					echo '<option value="' . esc_attr( $term->term_id ) . '"' . selected( in_array( (int) $term->term_id, $selected, true ), true, false ) . '>' . esc_html( $term->name ) . '</option>';
				}
				echo '</select>';
			}
			if ( ! empty( $field['add_term'] ) && '' !== $taxonomy ) {
				echo '<div class="wbcf-add-term"><input type="text" name="' . esc_attr( $name ) . '[__new_term]" value="" placeholder="' . esc_attr__( '新しいターム名', 'weblock-custom-fields' ) . '"> <span class="wbcf-field__instructions">' . esc_html__( '入力して保存すると新規タームを追加し、この投稿に選択します。', 'weblock-custom-fields' ) . '</span></div>';
			}
			if ( '' === $taxonomy ) {
				echo '<p class="wbcf-field__instructions">' . esc_html__( '対象タクソノミーが設定されていません。フィールドの設定で選択してください。', 'weblock-custom-fields' ) . '</p>';
			}
			break;

		case 'page_link':
			$multiple = ! empty( $field['multiple'] );
			$selected = array_map( 'strval', (array) $value );
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . ( $multiple ? '[]' : '' ) . '"' . ( $multiple ? ' multiple size="8"' : '' ) . ' class="wbcf-post-select">';
			if ( ! $multiple ) {
				echo '<option value="">' . esc_html__( '— 選択 —', 'weblock-custom-fields' ) . '</option>';
			}
			foreach ( weblock_cf_page_link_options( $field ) as $group_label => $options ) {
				echo '<optgroup label="' . esc_attr( $group_label ) . '">';
				foreach ( $options as $url => $option_label ) {
					echo '<option value="' . esc_attr( $url ) . '"' . selected( in_array( (string) $url, $selected, true ), true, false ) . '>' . esc_html( $option_label ) . '</option>';
				}
				echo '</optgroup>';
			}
			echo '</select>';
			break;

		case 'accordion':
			// Handled structurally by weblock_cf_render_fields() (the
			// heading + body wrap the following fields). Nothing to
			// render for a direct call: label/instructions above suffice.
			break;

		case 'group':
		case 'clone':
			$sub_values  = is_array( $value ) ? $value : array();
			$sub_fields  = weblock_cf_clone_sub_fields( $field );
			$group_layout = isset( $field['layout'] ) && in_array( $field['layout'], array( 'table', 'row', 'block' ), true ) ? $field['layout'] : 'block';
			$display_vals = array();
			foreach ( $sub_fields as $sub_field ) {
				$sub_key = weblock_cf_sub_name( $field, $sub_field );
				$display_vals[ $sub_key ] = array_key_exists( $sub_key, $sub_values ) ? $sub_values[ $sub_key ] : ( isset( $sub_values[ $sub_field['name'] ] ) ? $sub_values[ $sub_field['name'] ] : null );
			}
			// Re-key the sub field definitions so input names and
			// stored keys use the effective (possibly prefixed) name.
			$render_subs = array();
			foreach ( $sub_fields as $sub_field ) {
				$sub_field['name'] = weblock_cf_sub_name( $field, $sub_field );
				if ( ! empty( $field['prefix_label'] ) && '' !== $label ) {
					$sub_field['label'] = $label . ' ' . ( isset( $sub_field['label'] ) ? $sub_field['label'] : '' );
				}
				$render_subs[] = $sub_field;
			}
			$group_cls = 'wbcf-group wbcf-group--layout-' . $group_layout . ( isset( $field['display'] ) && 'group' === $field['display'] ? ' wbcf-group--boxed' : ' wbcf-group--seamless' );
			echo '<div class="' . esc_attr( $group_cls ) . '">';
			weblock_cf_render_fields( $render_subs, $display_vals, $name );
			echo '</div>';
			break;

		case 'repeater':
			$rows = is_array( $value ) && $value ? array_values( $value ) : array();
			$rep_layout = isset( $field['layout'] ) && in_array( $field['layout'], array( 'table', 'row', 'block' ), true ) ? $field['layout'] : '';
			echo '<div class="wbcf-repeater' . ( $rep_layout ? ' wbcf-repeater--layout-' . esc_attr( $rep_layout ) : '' ) . '" data-wbcf-repeater data-min-count="' . esc_attr( (int) ( isset( $field['min_count'] ) ? $field['min_count'] : 0 ) ) . '" data-max-count="' . esc_attr( (int) ( isset( $field['max_count'] ) ? $field['max_count'] : 0 ) ) . '">';
			echo '<div class="wbcf-repeater__rows">';
			foreach ( $rows as $index => $row ) {
				weblock_cf_render_repeater_row( $field, is_array( $row ) ? $row : array(), $name . '[' . $index . ']' );
			}
			echo '</div>';
			echo '<template class="wbcf-repeater__template">';
			weblock_cf_render_repeater_row( $field, array(), $name . '[__INDEX__]' );
			echo '</template>';
			$button_label = ! empty( $field['button_label'] ) ? $field['button_label'] : __( '行を追加', 'weblock-custom-fields' );
			echo '<button type="button" class="wb-ui-btn wb-ui-btn--sm wbcf-repeater__add">' . esc_html( $button_label ) . '</button>';
			echo '</div>';
			break;

		case 'flexible_content':
			$rows = is_array( $value ) && $value ? array_values( $value ) : array();
			echo '<div class="wbcf-flex" data-wbcf-flex data-min-count="' . esc_attr( (int) ( isset( $field['min_count'] ) ? $field['min_count'] : 0 ) ) . '" data-max-count="' . esc_attr( (int) ( isset( $field['max_count'] ) ? $field['max_count'] : 0 ) ) . '">';
			echo '<div class="wbcf-flex__rows">';
			foreach ( $rows as $index => $row ) {
				if ( is_array( $row ) && ! empty( $row['acf_fc_layout'] ) ) {
					weblock_cf_render_flex_row( $field, $row, $name . '[' . $index . ']' );
				}
			}
			echo '</div>';
			foreach ( (array) $field['layouts'] as $layout ) {
				echo '<template class="wbcf-flex__template" data-layout="' . esc_attr( $layout['name'] ) . '">';
				weblock_cf_render_flex_row( $field, array( 'acf_fc_layout' => $layout['name'] ), $name . '[__INDEX__]' );
				echo '</template>';
			}
			echo '<div class="wbcf-flex__add">';
			if ( ! empty( $field['button_label'] ) ) {
				echo '<p class="wbcf-flex__add-label">' . esc_html( $field['button_label'] ) . '</p>';
			}
			foreach ( (array) $field['layouts'] as $layout ) {
				echo '<button type="button" class="wb-ui-btn wb-ui-btn--sm wbcf-flex__add-btn" data-layout="' . esc_attr( $layout['name'] ) . '">+ ' . esc_html( $layout['label'] ? $layout['label'] : $layout['name'] ) . '</button> ';
			}
			echo '</div>';
			echo '</div>';
			break;

		case 'message':
			echo '<div class="wbcf-message">' . wp_kses_post( wpautop( isset( $field['message'] ) ? $field['message'] : '' ) ) . '</div>';
			break;

		default:
			echo weblock_cf_wrap_affix( $field, '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . weblock_cf_text_attrs( $field ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped.
			break;
	}
	$wbcf_input_html = ob_get_clean();
	echo $wbcf_input_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- field input markup built with escaping inside the switch.
	if ( $instructions_after ) {
		echo $instructions_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
	echo '</div>';
}

/**
 * One repeater row.
 *
 * @param array  $field Repeater field.
 * @param array  $row Row values.
 * @param string $name Input name prefix.
 */
function weblock_cf_render_repeater_row( $field, $row, $name ) {
	echo '<div class="wbcf-repeater__row">';
	echo '<div class="wbcf-repeater__row-head">';
	echo '<span class="wbcf-repeater__handle" title="' . esc_attr__( 'ドラッグで並び替え', 'weblock-custom-fields' ) . '">☰</span>';
	if ( ! empty( $field['collapsed'] ) ) {
		$collapsed_value = '';
		foreach ( (array) $field['sub_fields'] as $sub ) {
			if ( ( isset( $sub['name'] ) && $sub['name'] === $field['collapsed'] ) || ( isset( $sub['key'] ) && $sub['key'] === $field['collapsed'] ) ) {
				$raw_collapsed   = isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : '';
				$collapsed_value = is_scalar( $raw_collapsed ) ? (string) $raw_collapsed : '';
				echo '<span class="wbcf-repeater__summary" data-collapsed-name="' . esc_attr( $sub['name'] ) . '">' . esc_html( $collapsed_value ) . '</span>';
				break;
			}
		}
	}
	echo '<span class="wbcf-repeater__row-actions">';
	echo '<button type="button" class="button-link wbcf-row-up">↑</button>';
	echo '<button type="button" class="button-link wbcf-row-down">↓</button>';
	echo '<button type="button" class="button-link wbcf-row-remove">' . esc_html__( '削除', 'weblock-custom-fields' ) . '</button>';
	echo '</span></div>';
	weblock_cf_render_fields( (array) $field['sub_fields'], $row, $name );
	echo '</div>';
}

/**
 * One flexible content row.
 *
 * @param array  $field Flexible field.
 * @param array  $row Row values incl. acf_fc_layout.
 * @param string $name Input name prefix.
 */
function weblock_cf_render_flex_row( $field, $row, $name ) {
	$layout = null;
	foreach ( (array) $field['layouts'] as $candidate ) {
		if ( $candidate['name'] === $row['acf_fc_layout'] ) {
			$layout = $candidate;
			break;
		}
	}
	if ( ! $layout ) {
		return;
	}
	echo '<div class="wbcf-flex__row">';
	echo '<div class="wbcf-repeater__row-head">';
	echo '<span class="wbcf-flex__layout-label">' . esc_html( $layout['label'] ? $layout['label'] : $layout['name'] ) . '</span>';
	echo '<span class="wbcf-repeater__row-actions">';
	echo '<button type="button" class="button-link wbcf-row-up">↑</button>';
	echo '<button type="button" class="button-link wbcf-row-down">↓</button>';
	echo '<button type="button" class="button-link wbcf-row-remove">' . esc_html__( '削除', 'weblock-custom-fields' ) . '</button>';
	echo '</span></div>';
	echo '<input type="hidden" name="' . esc_attr( $name ) . '[acf_fc_layout]" value="' . esc_attr( $layout['name'] ) . '">';
	weblock_cf_render_fields( (array) $layout['sub_fields'], $row, $name );
	echo '</div>';
}

/**
 * Add metaboxes for matching groups.
 *
 * @param string  $post_type Post type.
 * @param WP_Post $post Post.
 */
function weblock_cf_add_metaboxes( $post_type, $post ) {
	if ( ! $post || 'wb_field_group' === $post_type ) {
		return;
	}
	$groups = weblock_cf_groups_for_context( array( 'post' => $post ) );
	foreach ( $groups as $group ) {
		// Skip groups that only target an options page.
		$has_options_rule = false;
		foreach ( $group['location'] as $rules ) {
			foreach ( $rules as $rule ) {
				if ( 'options_page' === $rule['param'] ) {
					$has_options_rule = true;
				}
			}
		}
		if ( $has_options_rule && ! weblock_cf_location_matches( $group, array( 'post' => $post ) ) ) {
			continue;
		}
		$group_settings = isset( $group['settings'] ) ? (array) $group['settings'] : array();
		$position       = isset( $group_settings['position'] ) ? $group_settings['position'] : 'normal';
		if ( 'after_title' === $position ) {
			// Rendered by weblock_cf_render_after_title_groups().
			$GLOBALS['wbcf_after_title_groups'][ $post_type ][] = $group;
			continue;
		}
		add_meta_box(
			'wbcf-group-' . $group['ID'],
			$group['title'],
			'weblock_cf_render_metabox',
			$post_type,
			'side' === $position ? 'side' : 'normal',
			'high',
			array( 'group' => $group )
		);
	}
}
add_action( 'add_meta_boxes', 'weblock_cf_add_metaboxes', 10, 2 );

/**
 * Render "after title" position groups below the title field.
 * Uses the same POST shape as metaboxes (wbcf_groups[] + nonce),
 * so weblock_cf_save_post() handles them unchanged.
 *
 * @param WP_Post $post Post being edited.
 */
function weblock_cf_render_after_title_groups( $post ) {
	if ( ! $post || empty( $GLOBALS['wbcf_after_title_groups'][ $post->post_type ] ) ) {
		return;
	}
	foreach ( $GLOBALS['wbcf_after_title_groups'][ $post->post_type ] as $group ) {
		echo '<div class="wbcf-after-title postbox">';
		echo '<h2 class="wbcf-after-title__title">' . esc_html( $group['title'] ) . '</h2>';
		echo '<div class="inside">';
		wp_nonce_field( 'wbcf_save_' . $group['ID'], 'wbcf_nonce_' . $group['ID'] );
		echo '<input type="hidden" name="wbcf_groups[]" value="' . esc_attr( $group['ID'] ) . '">';
		$values = array();
		foreach ( $group['fields'] as $field ) {
			$values[ $field['name'] ] = weblock_cf_raw_value( $field['name'], $post->ID );
		}
		weblock_cf_render_tabs_nav( $group['fields'] );
		weblock_cf_render_fields( $group['fields'], $values, 'wbcf_' . $group['ID'], isset( $group['settings'] ) ? $group['settings'] : null );
		echo '</div></div>';
	}
}
add_action( 'edit_form_after_title', 'weblock_cf_render_after_title_groups' );

/**
 * Apply the union of matching groups' hide_on_screen settings:
 * real metaboxes are removed; the permalink box and the content
 * editor (not metaboxes) are hidden with CSS.
 *
 * @param string  $post_type Post type.
 * @param WP_Post $post Post.
 */
function weblock_cf_apply_hide_on_screen( $post_type, $post ) {
	if ( ! $post || 'wb_field_group' === $post_type ) {
		return;
	}
	$hide = array();
	foreach ( weblock_cf_groups_for_context( array( 'post' => $post ) ) as $group ) {
		if ( ! empty( $group['settings']['hide_on_screen'] ) && is_array( $group['settings']['hide_on_screen'] ) ) {
			$hide = array_merge( $hide, $group['settings']['hide_on_screen'] );
		}
	}
	if ( ! $hide ) {
		return;
	}
	$hide   = array_unique( $hide );
	$boxes  = array(
		'excerpt'         => 'postexcerpt',
		'discussion'      => 'commentstatusdiv',
		'comments'        => 'commentsdiv',
		'revisions'       => 'revisionsdiv',
		'slug'            => 'slugdiv',
		'author'          => 'authordiv',
		'format'          => 'formatdiv',
		'page_attributes' => 'pageparentdiv',
		'featured_image'  => 'postimagediv',
		'categories'      => 'categorydiv',
		'tags'            => 'tagsdiv-post_tag',
		'send_trackbacks' => 'trackbacksdiv',
	);
	foreach ( $boxes as $key => $box_id ) {
		if ( in_array( $key, $hide, true ) ) {
			remove_meta_box( $box_id, $post_type, 'normal' );
			remove_meta_box( $box_id, $post_type, 'side' );
			remove_meta_box( $box_id, $post_type, 'advanced' );
		}
	}
	$GLOBALS['wbcf_hide_css'] = array(
		'permalink'   => in_array( 'permalink', $hide, true ),
		'the_content' => in_array( 'the_content', $hide, true ),
	);
}
add_action( 'add_meta_boxes', 'weblock_cf_apply_hide_on_screen', 99, 2 );

/**
 * Print the CSS for hide_on_screen items that are not metaboxes.
 */
function weblock_cf_hide_on_screen_css() {
	if ( empty( $GLOBALS['wbcf_hide_css'] ) ) {
		return;
	}
	$rules = array();
	if ( ! empty( $GLOBALS['wbcf_hide_css']['permalink'] ) ) {
		$rules[] = '#edit-slug-box{display:none}';
	}
	if ( ! empty( $GLOBALS['wbcf_hide_css']['the_content'] ) ) {
		$rules[] = '#postdivrich{display:none}';
	}
	if ( $rules ) {
		echo '<style>' . implode( '', $rules ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed rule strings.
	}
}
add_action( 'admin_head-post.php', 'weblock_cf_hide_on_screen_css' );
add_action( 'admin_head-post-new.php', 'weblock_cf_hide_on_screen_css' );

/**
 * Render a metabox.
 *
 * @param WP_Post $post Post.
 * @param array   $box Metabox args.
 */
function weblock_cf_render_metabox( $post, $box ) {
	$group = $box['args']['group'];
	wp_nonce_field( 'wbcf_save_' . $group['ID'], 'wbcf_nonce_' . $group['ID'] );
	echo '<input type="hidden" name="wbcf_groups[]" value="' . esc_attr( $group['ID'] ) . '">';
	$values = array();
	foreach ( $group['fields'] as $field ) {
		$values[ $field['name'] ] = weblock_cf_raw_value( $field['name'], $post->ID );
	}
	weblock_cf_render_tabs_nav( $group['fields'] );
	weblock_cf_render_fields( $group['fields'], $values, 'wbcf_' . $group['ID'], isset( $group['settings'] ) ? $group['settings'] : null );
}

/**
 * Save metabox values.
 *
 * @param int $post_id Post ID.
 */
function weblock_cf_save_post( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || empty( $_POST['wbcf_groups'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked per group below.
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$group_ids = array_map( 'absint', (array) wp_unslash( $_POST['wbcf_groups'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	foreach ( $group_ids as $group_id ) {
		if ( ! isset( $_POST[ 'wbcf_nonce_' . $group_id ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'wbcf_nonce_' . $group_id ] ) ), 'wbcf_save_' . $group_id ) ) {
			continue;
		}
		$group = weblock_cf_get_group( $group_id );
		if ( ! $group ) {
			continue;
		}
		$submitted = isset( $_POST[ 'wbcf_' . $group_id ] ) && is_array( $_POST[ 'wbcf_' . $group_id ] )
			? wp_unslash( $_POST[ 'wbcf_' . $group_id ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field below.
			: array();
		$clean  = array();
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			$raw = isset( $submitted[ $field['name'] ] ) ? $submitted[ $field['name'] ] : null;
			$clean[ $field['name'] ] = weblock_cf_sanitize_value( $field, $raw );
		}
		// Validation (0.0.10): invalid fields keep their previous value;
		// the post itself and all valid fields still save.
		$errors = weblock_cf_validate_fields( $group['fields'], $clean );
		if ( $errors ) {
			$invalid = array();
			foreach ( $group['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
					continue;
				}
				$value = array_key_exists( $field['name'], $clean ) ? $clean[ $field['name'] ] : null;
				if ( '' !== weblock_cf_validate_value( $field, $value ) ) {
					$invalid[] = $field['name'];
				}
			}
			set_transient( 'wbcf_errors_' . $post_id . '_' . get_current_user_id(), $errors, 5 * MINUTE_IN_SECONDS );
			foreach ( $group['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) || in_array( $field['name'], $invalid, true ) ) {
					continue;
				}
				weblock_cf_store_value( $field, $clean[ $field['name'] ], $post_id );
			}
			continue;
		}
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			weblock_cf_store_value( $field, $clean[ $field['name'] ], $post_id );
		}
	}
}
add_action( 'save_post', 'weblock_cf_save_post' );

/**
 * Show validation errors saved by weblock_cf_save_post() on the post
 * edit screen (the save itself redirects back here).
 */
function weblock_cf_validation_notices() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'post' !== $screen->base || empty( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$post_id = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$key     = 'wbcf_errors_' . $post_id . '_' . get_current_user_id();
	$errors  = get_transient( $key );
	if ( ! is_array( $errors ) || ! $errors ) {
		return;
	}
	delete_transient( $key );
	echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'カスタムフィールドの入力エラー', 'weblock-custom-fields' ) . '</strong></p><ul style="list-style:disc;margin-left:20px">';
	foreach ( $errors as $error ) {
		echo '<li>' . esc_html( $error ) . '</li>';
	}
	echo '</ul><p>' . esc_html__( 'エラーがあったフィールドは保存されず、以前の値のままになっています。', 'weblock-custom-fields' ) . '</p></div>';
}
add_action( 'admin_notices', 'weblock_cf_validation_notices' );

/* -------------------------------------------------------------------------
 * Additional edit screens (0.0.12): taxonomy terms, user profiles,
 * attachments, comments, widgets and nav menu items. Values are
 * stored through weblock_cf_store_value() with the extended targets
 * ('term_{id}', 'user_{id}', 'comment_{id}') or, for nav menu items
 * and attachments, as post meta on the item post.
 * ---------------------------------------------------------------------- */

/**
 * Clean + validate + store submitted values for a list of groups.
 * Invalid fields keep their previous value (same policy as posts).
 *
 * @param array      $groups Groups.
 * @param array      $submitted_by_group group ID => raw values.
 * @param int|string $target Store target (post ID / 'option' /
 *                             'term_{id}' / 'user_{id}' / 'comment_{id}').
 */
function weblock_cf_save_groups_to_target( $groups, $submitted_by_group, $target ) {
	foreach ( (array) $groups as $group ) {
		$submitted = isset( $submitted_by_group[ $group['ID'] ] ) && is_array( $submitted_by_group[ $group['ID'] ] ) ? $submitted_by_group[ $group['ID'] ] : array();
		foreach ( (array) $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			$raw   = isset( $submitted[ $field['name'] ] ) ? $submitted[ $field['name'] ] : null;
			$clean = weblock_cf_sanitize_value( $field, $raw );
			if ( '' !== weblock_cf_validate_value( $field, $clean ) ) {
				continue;
			}
			weblock_cf_store_value( $field, $clean, $target );
		}
	}
}

/**
 * Render groups for a non-post screen, each with its nonce and the
 * wbcf_groups[] marker (same POST shape as post metaboxes).
 *
 * @param array      $groups Groups.
 * @param array      $context Location context (for value loading the
 *                            caller passes $target instead).
 * @param int|string $target Value target for weblock_cf_raw_value().
 */
function weblock_cf_render_screen_groups( $groups, $target ) {
	foreach ( (array) $groups as $group ) {
		echo '<div class="wbcf-screen-group">';
		wp_nonce_field( 'wbcf_save_' . $group['ID'], 'wbcf_nonce_' . $group['ID'] );
		echo '<input type="hidden" name="wbcf_groups[]" value="' . esc_attr( $group['ID'] ) . '">';
		$values = array();
		foreach ( (array) $group['fields'] as $field ) {
			$values[ $field['name'] ] = weblock_cf_raw_value( $field['name'], $target );
		}
		weblock_cf_render_tabs_nav( $group['fields'] );
		weblock_cf_render_fields( $group['fields'], $values, 'wbcf_' . $group['ID'], isset( $group['settings'] ) ? $group['settings'] : null );
		echo '</div>';
	}
}

/**
 * Read + verify the wbcf_groups[] submission (per-group nonces).
 *
 * @return array Groups that passed verification.
 */
function weblock_cf_verified_submitted_groups() {
	if ( empty( $_POST['wbcf_groups'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified per group below.
		return array();
	}
	$groups = array();
	foreach ( array_map( 'absint', (array) wp_unslash( $_POST['wbcf_groups'] ) ) as $group_id ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST[ 'wbcf_nonce_' . $group_id ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'wbcf_nonce_' . $group_id ] ) ), 'wbcf_save_' . $group_id ) ) {
			continue;
		}
		$group = weblock_cf_get_group( $group_id );
		if ( $group ) {
			$groups[] = $group;
		}
	}
	return $groups;
}

/**
 * Submitted raw values per group from the standard POST shape.
 *
 * @param array $groups Groups.
 * @return array
 */
function weblock_cf_submitted_by_group( $groups ) {
	$out = array();
	foreach ( (array) $groups as $group ) {
		$out[ $group['ID'] ] = isset( $_POST[ 'wbcf_' . $group['ID'] ] ) && is_array( $_POST[ 'wbcf_' . $group['ID'] ] )
			? wp_unslash( $_POST[ 'wbcf_' . $group['ID'] ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field on save.
			: array();
	}
	return $out;
}

/* --- Taxonomy term add / edit forms --- */

/**
 * Register term form hooks for every UI taxonomy.
 */
function weblock_cf_register_term_hooks() {
	foreach ( get_taxonomies( array( 'show_ui' => true ) ) as $taxonomy ) {
		add_action( $taxonomy . '_add_form_fields', 'weblock_cf_term_add_fields', 10, 1 );
		add_action( $taxonomy . '_edit_form_fields', 'weblock_cf_term_edit_fields', 10, 2 );
	}
	add_action( 'created_term', 'weblock_cf_save_term_fields', 10, 3 );
	add_action( 'edited_term', 'weblock_cf_save_term_fields', 10, 3 );
}
add_action( 'init', 'weblock_cf_register_term_hooks', 20 );

/**
 * Groups matching a term context.
 *
 * @param WP_Term|string $term Term (edit) or taxonomy name (add).
 * @return array
 */
function weblock_cf_groups_for_term( $term ) {
	if ( is_object( $term ) ) {
		return weblock_cf_groups_for_context( array( 'term' => $term, 'taxonomy' => $term->taxonomy ) );
	}
	return weblock_cf_groups_for_context( array( 'taxonomy' => (string) $term ) );
}

/**
 * Term add form fields.
 *
 * @param string $taxonomy Taxonomy.
 */
function weblock_cf_term_add_fields( $taxonomy ) {
	$groups = weblock_cf_groups_for_term( $taxonomy );
	if ( ! $groups ) {
		return;
	}
	echo '<div class="form-field wbcf-term-fields">';
	weblock_cf_render_screen_groups( $groups, 'term_0' );
	echo '</div>';
}

/**
 * Term edit form fields.
 *
 * @param WP_Term $term Term.
 * @param string  $taxonomy Taxonomy.
 */
function weblock_cf_term_edit_fields( $term, $taxonomy ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- hook signature.
	$groups = weblock_cf_groups_for_term( $term );
	if ( ! $groups ) {
		return;
	}
	echo '<tr class="form-field wbcf-term-fields"><th scope="row"></th><td>';
	weblock_cf_render_screen_groups( $groups, 'term_' . $term->term_id );
	echo '</td></tr>';
}

/**
 * Save term fields on create / edit.
 *
 * @param int    $term_id Term ID.
 * @param int    $tt_id Term taxonomy ID.
 * @param string $taxonomy Taxonomy.
 */
function weblock_cf_save_term_fields( $term_id, $tt_id, $taxonomy ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- hook signature.
	if ( ! current_user_can( 'edit_term', $term_id ) && ! current_user_can( 'manage_terms', $taxonomy ) ) {
		return;
	}
	$groups = weblock_cf_verified_submitted_groups();
	if ( ! $groups ) {
		return;
	}
	// Only store groups that actually target this taxonomy.
	$term = get_term( $term_id, $taxonomy );
	$own  = array();
	foreach ( $groups as $group ) {
		if ( weblock_cf_location_matches( $group, array( 'term' => $term, 'taxonomy' => $taxonomy ) ) ) {
			$own[] = $group;
		}
	}
	weblock_cf_save_groups_to_target( $own, weblock_cf_submitted_by_group( $own ), 'term_' . $term_id );
}

/* --- User profile --- */

/**
 * User profile fields.
 *
 * @param WP_User $user User being edited.
 */
function weblock_cf_user_profile_fields( $user ) {
	if ( ! $user ) {
		return;
	}
	$groups = weblock_cf_groups_for_context( array( 'user' => $user, 'user_form' => 'edit' ) );
	if ( ! $groups ) {
		return;
	}
	echo '<h2>' . esc_html__( 'カスタムフィールド', 'weblock-custom-fields' ) . '</h2>';
	weblock_cf_render_screen_groups( $groups, 'user_' . $user->ID );
}
add_action( 'show_user_profile', 'weblock_cf_user_profile_fields' );
add_action( 'edit_user_profile', 'weblock_cf_user_profile_fields' );

/**
 * Save user profile fields.
 *
 * @param int $user_id User ID.
 */
function weblock_cf_save_user_profile_fields( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	$groups = weblock_cf_verified_submitted_groups();
	if ( ! $groups ) {
		return;
	}
	$user = get_userdata( $user_id );
	$own  = array();
	foreach ( $groups as $group ) {
		if ( weblock_cf_location_matches( $group, array( 'user' => $user, 'user_form' => 'edit' ) ) ) {
			$own[] = $group;
		}
	}
	weblock_cf_save_groups_to_target( $own, weblock_cf_submitted_by_group( $own ), 'user_' . $user_id );
}
add_action( 'personal_options_update', 'weblock_cf_save_user_profile_fields' );
add_action( 'edit_user_profile_update', 'weblock_cf_save_user_profile_fields' );

/**
 * Fields on the "add user" form (admin) — user_form = add.
 */
function weblock_cf_user_new_fields() {
	$groups = weblock_cf_groups_for_context( array( 'user_form' => 'add' ) );
	if ( ! $groups ) {
		return;
	}
	echo '<h2>' . esc_html__( 'カスタムフィールド', 'weblock-custom-fields' ) . '</h2>';
	echo '<table class="form-table"><tr><td>';
	weblock_cf_render_screen_groups( $groups, 'user_0' );
	echo '</td></tr></table>';
}
add_action( 'user_new_form', 'weblock_cf_user_new_fields' );

/**
 * Fields on the frontend registration form — user_form = register.
 */
function weblock_cf_register_form_fields() {
	$groups = weblock_cf_groups_for_context( array( 'user_form' => 'register' ) );
	if ( ! $groups ) {
		return;
	}
	weblock_cf_render_screen_groups( $groups, 'user_0' );
}
add_action( 'register_form', 'weblock_cf_register_form_fields' );

/**
 * Save fields submitted from the add / register user forms.
 * Both forms end in the user_register action; the saved groups
 * are matched against both form contexts with the new user.
 *
 * @param int $user_id New user ID.
 */
function weblock_cf_save_user_register_fields( $user_id ) {
	$groups = weblock_cf_verified_submitted_groups();
	if ( ! $groups ) {
		return;
	}
	$user = get_userdata( $user_id );
	$own  = array();
	foreach ( $groups as $group ) {
		if ( weblock_cf_location_matches( $group, array( 'user' => $user, 'user_form' => 'add' ) )
			|| weblock_cf_location_matches( $group, array( 'user' => $user, 'user_form' => 'register' ) ) ) {
			$own[] = $group;
		}
	}
	weblock_cf_save_groups_to_target( $own, weblock_cf_submitted_by_group( $own ), 'user_' . $user_id );
}
add_action( 'user_register', 'weblock_cf_save_user_register_fields' );

/* --- Attachments (media edit screen / modal) --- */

/**
 * Add matching groups to the attachment edit form.
 *
 * @param array   $fields Attachment fields.
 * @param WP_Post $post Attachment.
 * @return array
 */
function weblock_cf_attachment_fields_to_edit( $fields, $post ) {
	if ( ! $post ) {
		return $fields;
	}
	foreach ( weblock_cf_groups_for_context( array( 'post' => $post ) ) as $group ) {
		$values = array();
		foreach ( (array) $group['fields'] as $field ) {
			$values[ $field['name'] ] = weblock_cf_raw_value( $field['name'], $post->ID );
		}
		ob_start();
		wp_nonce_field( 'wbcf_save_' . $group['ID'], 'wbcf_nonce_' . $group['ID'] );
		echo '<input type="hidden" name="wbcf_groups[]" value="' . esc_attr( $group['ID'] ) . '">';
		weblock_cf_render_tabs_nav( $group['fields'] );
		weblock_cf_render_fields( $group['fields'], $values, 'wbcf_' . $group['ID'], isset( $group['settings'] ) ? $group['settings'] : null );
		$html = ob_get_clean();
		$fields[ 'wbcf_group_' . $group['ID'] ] = array(
			'label' => $group['title'],
			'input' => 'html',
			'html'  => $html,
		);
	}
	return $fields;
}
add_filter( 'attachment_fields_to_edit', 'weblock_cf_attachment_fields_to_edit', 10, 2 );

/**
 * Save attachment fields.
 *
 * @param array $post Attachment data.
 * @param array $attachment Submitted attachment data.
 * @return array
 */
function weblock_cf_attachment_fields_to_save( $post, $attachment ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- hook signature.
	if ( empty( $post['ID'] ) || ! current_user_can( 'edit_post', $post['ID'] ) ) {
		return $post;
	}
	$groups = weblock_cf_verified_submitted_groups();
	if ( $groups ) {
		$attachment_post = get_post( $post['ID'] );
		$own             = array();
		foreach ( $groups as $group ) {
			if ( weblock_cf_location_matches( $group, array( 'post' => $attachment_post ) ) ) {
				$own[] = $group;
			}
		}
		weblock_cf_save_groups_to_target( $own, weblock_cf_submitted_by_group( $own ), (int) $post['ID'] );
	}
	return $post;
}
add_filter( 'attachment_fields_to_save', 'weblock_cf_attachment_fields_to_save', 10, 2 );

/* --- Comments --- */

/**
 * Metaboxes on the comment edit screen.
 *
 * @param WP_Comment $comment Comment.
 */
function weblock_cf_comment_metaboxes( $comment ) {
	if ( ! $comment ) {
		return;
	}
	foreach ( weblock_cf_groups_for_context( array( 'comment' => $comment ) ) as $group ) {
		add_meta_box(
			'wbcf-group-' . $group['ID'],
			$group['title'],
			'weblock_cf_render_comment_metabox',
			'comment',
			'normal',
			'high',
			array( 'group' => $group )
		);
	}
}
add_action( 'add_meta_boxes_comment', 'weblock_cf_comment_metaboxes' );

/**
 * Render a comment metabox.
 *
 * @param WP_Comment $comment Comment.
 * @param array      $box Metabox args.
 */
function weblock_cf_render_comment_metabox( $comment, $box ) {
	$group = $box['args']['group'];
	wp_nonce_field( 'wbcf_save_' . $group['ID'], 'wbcf_nonce_' . $group['ID'] );
	echo '<input type="hidden" name="wbcf_groups[]" value="' . esc_attr( $group['ID'] ) . '">';
	$values = array();
	foreach ( (array) $group['fields'] as $field ) {
		$values[ $field['name'] ] = weblock_cf_raw_value( $field['name'], 'comment_' . $comment->comment_ID );
	}
	weblock_cf_render_tabs_nav( $group['fields'] );
	weblock_cf_render_fields( $group['fields'], $values, 'wbcf_' . $group['ID'], isset( $group['settings'] ) ? $group['settings'] : null );
}

/**
 * Save comment fields.
 *
 * @param int $comment_id Comment ID.
 */
function weblock_cf_save_comment_fields( $comment_id ) {
	if ( ! current_user_can( 'moderate_comments' ) && ! current_user_can( 'edit_comment', $comment_id ) ) {
		return;
	}
	$groups = weblock_cf_verified_submitted_groups();
	if ( ! $groups ) {
		return;
	}
	$comment = get_comment( $comment_id );
	$own     = array();
	foreach ( $groups as $group ) {
		if ( weblock_cf_location_matches( $group, array( 'comment' => $comment ) ) ) {
			$own[] = $group;
		}
	}
	weblock_cf_save_groups_to_target( $own, weblock_cf_submitted_by_group( $own ), 'comment_' . $comment_id );
}
add_action( 'edit_comment', 'weblock_cf_save_comment_fields' );

/* --- Widgets --- */

/**
 * Fields inside every widget form (matched by widget id_base).
 *
 * @param WP_Widget $widget Widget.
 * @param null      $return Return reference (unused).
 * @param array     $instance Current instance values.
 */
function weblock_cf_in_widget_form( $widget, &$return, $instance ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- hook signature.
	$groups = weblock_cf_groups_for_context( array( 'widget' => $widget->id_base ) );
	if ( ! $groups ) {
		return;
	}
	foreach ( $groups as $group ) {
		echo '<div class="wbcf-widget-group"><p><strong>' . esc_html( $group['title'] ) . '</strong></p>';
		$values = array();
		foreach ( (array) $group['fields'] as $field ) {
			$values[ $field['name'] ] = isset( $instance[ $field['name'] ] ) ? $instance[ $field['name'] ] : null;
		}
		weblock_cf_render_fields( $group['fields'], $values, 'wbcf-widget[' . $widget->id_base . '][' . $group['ID'] . ']', isset( $group['settings'] ) ? $group['settings'] : null );
		echo '</div>';
	}
}
add_action( 'in_widget_form', 'weblock_cf_in_widget_form', 10, 3 );

/**
 * Save widget field values into the widget instance.
 *
 * @param array     $instance New instance.
 * @param array     $new_instance Submitted instance.
 * @param array     $old_instance Previous instance.
 * @param WP_Widget $widget Widget.
 * @return array
 */
function weblock_cf_widget_update( $instance, $new_instance, $old_instance, $widget ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInLastUsedAndUnused -- hook signature.
	if ( empty( $_POST['wbcf-widget'][ $widget->id_base ] ) || ! is_array( $_POST['wbcf-widget'][ $widget->id_base ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the widget save itself is nonce-verified by core; values are sanitised per field.
		return $instance;
	}
	$submitted = wp_unslash( $_POST['wbcf-widget'][ $widget->id_base ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field below.
	foreach ( weblock_cf_groups_for_context( array( 'widget' => $widget->id_base ) ) as $group ) {
		$group_values = isset( $submitted[ $group['ID'] ] ) && is_array( $submitted[ $group['ID'] ] ) ? $submitted[ $group['ID'] ] : array();
		foreach ( (array) $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			$raw   = isset( $group_values[ $field['name'] ] ) ? $group_values[ $field['name'] ] : null;
			$clean = weblock_cf_sanitize_value( $field, $raw );
			if ( '' !== weblock_cf_validate_value( $field, $clean ) ) {
				continue;
			}
			$instance[ $field['name'] ] = $clean;
		}
	}
	return $instance;
}
add_filter( 'widget_update_callback', 'weblock_cf_widget_update', 10, 4 );

/* --- Nav menu items --- */

/**
 * Fields on each nav menu item (matched by the menu and the item).
 *
 * @param int    $item_id Menu item ID.
 * @param object $item Menu item object.
 */
function weblock_cf_nav_menu_item_fields( $item_id, $item ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- hook signature.
	global $nav_menu_selected_id;
	$menu   = $nav_menu_selected_id ? get_term( $nav_menu_selected_id, 'nav_menu' ) : null;
	$menu   = $menu && ! is_wp_error( $menu ) ? $menu : $nav_menu_selected_id;
	$post   = get_post( $item_id );
	$groups = weblock_cf_groups_for_context( array( 'post' => $post, 'nav_menu' => $menu, 'nav_menu_item' => $menu ) );
	if ( ! $groups ) {
		return;
	}
	echo '<div class="wbcf-menu-item-fields">';
	foreach ( $groups as $group ) {
		echo '<p><strong>' . esc_html( $group['title'] ) . '</strong></p>';
		echo '<input type="hidden" name="wbcf_menu_groups[' . esc_attr( $item_id ) . '][]" value="' . esc_attr( $group['ID'] ) . '">';
		$values = array();
		foreach ( (array) $group['fields'] as $field ) {
			$values[ $field['name'] ] = weblock_cf_raw_value( $field['name'], (int) $item_id );
		}
		weblock_cf_render_fields( $group['fields'], $values, 'wbcf_menu_' . $item_id . '_' . $group['ID'], isset( $group['settings'] ) ? $group['settings'] : null );
	}
	echo '</div>';
}
add_action( 'wp_nav_menu_item_custom_fields', 'weblock_cf_nav_menu_item_fields', 10, 2 );

/**
 * Save nav menu item fields (stored as post meta on the item).
 *
 * @param int $menu_id Menu ID.
 * @param int $menu_item_db_id Menu item ID.
 */
function weblock_cf_save_nav_menu_item_fields( $menu_id, $menu_item_db_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- hook signature.
	if ( empty( $_POST['wbcf_menu_groups'][ $menu_item_db_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nav menu save is nonce-verified by core; values are sanitised per field.
		return;
	}
	if ( ! current_user_can( 'edit_post', $menu_item_db_id ) ) {
		return;
	}
	$submitted = array();
	foreach ( array_map( 'absint', (array) wp_unslash( $_POST['wbcf_menu_groups'][ $menu_item_db_id ] ) ) as $group_id ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$group = weblock_cf_get_group( $group_id );
		if ( ! $group ) {
			continue;
		}
		$key              = 'wbcf_menu_' . $menu_item_db_id . '_' . $group_id;
		$submitted[ $group_id ] = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field on save.
		$own              = array( $group );
		weblock_cf_save_groups_to_target( $own, $submitted, (int) $menu_item_db_id );
	}
}
add_action( 'wp_update_nav_menu_item', 'weblock_cf_save_nav_menu_item_fields', 10, 2 );
