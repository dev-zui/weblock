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
function weblock_cf_render_fields( $fields, $values, $prefix = 'wbcf' ) {
	$tab_open = false;
	echo '<div class="wbcf-fields">';
	foreach ( (array) $fields as $field ) {
		if ( 'tab' === $field['type'] ) {
			if ( $tab_open ) {
				echo '</div>';
			}
			echo '<div class="wbcf-tab-panel" data-wbcf-tab="' . esc_attr( $field['key'] ) . '">';
			$tab_open = true;
			continue;
		}
		$value = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : ( isset( $field['default'] ) ? $field['default'] : '' );
		weblock_cf_render_field( $field, $value, $prefix . '[' . $field['name'] . ']', $fields, $values );
	}
	if ( $tab_open ) {
		echo '</div>';
	}
	echo '</div>';
}

/**
 * Tab navigation for a field list (if tabs exist).
 *
 * @param array $fields Fields.
 */
function weblock_cf_render_tabs_nav( $fields ) {
	$tabs = array();
	foreach ( (array) $fields as $field ) {
		if ( 'tab' === $field['type'] ) {
			$tabs[] = $field;
		}
	}
	if ( ! $tabs ) {
		return;
	}
	echo '<ul class="wbcf-tabs">';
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
	if ( ! empty( $field['instructions'] ) ) {
		echo '<p class="wbcf-field__instructions">' . esc_html( $field['instructions'] ) . '</p>';
	}

	switch ( $type ) {
		case 'textarea':
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="5" class="large-text" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . weblock_cf_text_attrs( $field ) . '>' . esc_textarea( (string) $value ) . '</textarea>';
			break;

		case 'wysiwyg':
			if ( substr_count( $name, '[' ) <= 1 ) {
				wp_editor(
					(string) $value,
					$id,
					array(
						'textarea_name' => $name,
						'textarea_rows' => 8,
						'media_buttons' => true,
					)
				);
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

		case 'email':
		case 'url':
		case 'password':
			echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . weblock_cf_text_attrs( $field ) . '>';
			break;

		case 'date_picker':
			echo '<input type="date" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '">';
			break;

		case 'color_picker':
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="wbcf-color-picker">';
			break;

		case 'true_false':
			echo '<label class="wbcf-switch wb-ui-toggle"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $value ), true, false ) . '> ' . esc_html__( '有効', 'weblock-custom-fields' ) . '</label>';
			break;

		case 'select':
			$choices = weblock_cf_parse_choices( $field['choices'] );
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			echo '<option value="">' . esc_html__( '— 選択 —', 'weblock-custom-fields' ) . '</option>';
			foreach ( $choices as $choice_value => $choice_label ) {
				echo '<option value="' . esc_attr( $choice_value ) . '"' . selected( (string) $value, (string) $choice_value, false ) . '>' . esc_html( $choice_label ) . '</option>';
			}
			echo '</select>';
			break;

		case 'radio':
		case 'checkbox':
			$choices = weblock_cf_parse_choices( $field['choices'] );
			foreach ( $choices as $choice_value => $choice_label ) {
				$checked = 'checkbox' === $type
					? in_array( (string) $choice_value, array_map( 'strval', (array) $value ), true )
					: (string) $value === (string) $choice_value;
				$input_name = 'checkbox' === $type ? $name . '[]' : $name;
				echo '<label class="wbcf-choice"><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $input_name ) . '" value="' . esc_attr( $choice_value ) . '"' . checked( $checked, true, false ) . '> ' . esc_html( $choice_label ) . '</label>';
			}
			break;

		case 'image':
		case 'file':
			$attachment_id = absint( $value );
			echo '<div class="wbcf-media" data-wbcf-media="' . esc_attr( $type ) . '">';
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $attachment_id ) . '" class="wbcf-media__id">';
			echo '<div class="wbcf-media__preview">';
			if ( $attachment_id ) {
				if ( 'image' === $type ) {
					echo wp_get_attachment_image( $attachment_id, 'thumbnail' );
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
			echo '<div class="wbcf-gallery" data-wbcf-gallery>';
			echo '<div class="wbcf-gallery__items">';
			foreach ( $ids as $attachment_id ) {
				echo '<div class="wbcf-gallery__item">';
				echo wp_get_attachment_image( $attachment_id, 'thumbnail' );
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
			$post_type = ! empty( $field['post_type'] ) ? $field['post_type'] : 'post';
			$posts     = get_posts(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			$selected  = array_map( 'absint', (array) $value );
			$multiple  = 'relationship' === $type;
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . ( $multiple ? '[]' : '' ) . '"' . ( $multiple ? ' multiple size="8"' : '' ) . ' class="wbcf-post-select">';
			if ( ! $multiple ) {
				echo '<option value="">' . esc_html__( '— 選択 —', 'weblock-custom-fields' ) . '</option>';
			}
			foreach ( $posts as $option_post ) {
				echo '<option value="' . esc_attr( $option_post->ID ) . '"' . selected( in_array( (int) $option_post->ID, $selected, true ), true, false ) . '>' . esc_html( get_the_title( $option_post ) ) . '</option>';
			}
			echo '</select>';
			if ( $multiple ) {
				echo '<p class="wbcf-field__instructions">' . esc_html__( 'Ctrl / Command キーを押しながら複数選択できます。', 'weblock-custom-fields' ) . '</p>';
			}
			break;

		case 'group':
		case 'clone':
			$sub_values = is_array( $value ) ? $value : array();
			echo '<div class="wbcf-group">';
			weblock_cf_render_fields( weblock_cf_clone_sub_fields( $field ), $sub_values, $name );
			echo '</div>';
			break;

		case 'repeater':
			$rows = is_array( $value ) && $value ? array_values( $value ) : array();
			echo '<div class="wbcf-repeater" data-wbcf-repeater>';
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
			echo '<div class="wbcf-flex" data-wbcf-flex>';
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
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . weblock_cf_text_attrs( $field ) . '>';
			break;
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
		add_meta_box(
			'wbcf-group-' . $group['ID'],
			$group['title'],
			'weblock_cf_render_metabox',
			$post_type,
			'normal',
			'high',
			array( 'group' => $group )
		);
	}
}
add_action( 'add_meta_boxes', 'weblock_cf_add_metaboxes', 10, 2 );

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
	weblock_cf_render_fields( $group['fields'], $values, 'wbcf_' . $group['ID'] );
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
			if ( in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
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
				if ( in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
					continue;
				}
				$value = array_key_exists( $field['name'], $clean ) ? $clean[ $field['name'] ] : null;
				if ( '' !== weblock_cf_validate_value( $field, $value ) ) {
					$invalid[] = $field['name'];
				}
			}
			set_transient( 'wbcf_errors_' . $post_id . '_' . get_current_user_id(), $errors, 5 * MINUTE_IN_SECONDS );
			foreach ( $group['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'tab', 'message' ), true ) || in_array( $field['name'], $invalid, true ) ) {
					continue;
				}
				weblock_cf_store_value( $field, $clean[ $field['name'] ], $post_id );
			}
			continue;
		}
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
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
