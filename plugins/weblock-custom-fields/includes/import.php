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
 * @param mixed $location ACF location.
 * @return array
 */
function weblock_cf_convert_acf_location( $location ) {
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
			if ( 'post_template' === $param ) {
				$param = 'page_template';
			}
			if ( ! in_array( $param, weblock_cf_location_params(), true ) ) {
				continue;
			}
			$clean[] = array(
				'param'    => $param,
				'operator' => isset( $rule['operator'] ) ? $rule['operator'] : '==',
				'value'    => isset( $rule['value'] ) ? (string) $rule['value'] : '',
			);
		}
		if ( $clean ) {
			$out[] = $clean;
		}
	}
	return $out;
}

/**
 * Import one ACF group array (JSON shape). Returns new group ID.
 *
 * @param array $acf_group ACF group.
 * @return int
 */
function weblock_cf_import_acf_group_array( $acf_group ) {
	$fields = array();
	if ( ! empty( $acf_group['fields'] ) && is_array( $acf_group['fields'] ) ) {
		foreach ( $acf_group['fields'] as $acf_field ) {
			$fields[] = weblock_cf_convert_acf_field( $acf_field );
		}
	}
	$position_map = array(
		'normal'      => 'normal',
		'side'        => 'side',
		'acf_after_title' => 'after_title',
	);
	$settings = array(
		'position'              => isset( $acf_group['position'] ) && isset( $position_map[ $acf_group['position'] ] ) ? $position_map[ $acf_group['position'] ] : 'normal',
		'style'                 => isset( $acf_group['style'] ) && 'seamless' === $acf_group['style'] ? 'seamless' : 'default',
		'label_placement'       => isset( $acf_group['label_placement'] ) && 'left' === $acf_group['label_placement'] ? 'left' : 'top',
		'instruction_placement' => isset( $acf_group['instruction_placement'] ) && 'field' === $acf_group['instruction_placement'] ? 'field' : 'label',
		'hide_on_screen'        => isset( $acf_group['hide_on_screen'] ) && is_array( $acf_group['hide_on_screen'] ) ? array_values( $acf_group['hide_on_screen'] ) : array(),
		'menu_order'            => isset( $acf_group['menu_order'] ) ? (int) $acf_group['menu_order'] : 0,
		'show_in_rest'          => isset( $acf_group['show_in_rest'] ) ? ( ! empty( $acf_group['show_in_rest'] ) ? 1 : 0 ) : 1,
	);
	return weblock_cf_save_group(
		array(
			'title'    => isset( $acf_group['title'] ) ? $acf_group['title'] : __( 'インポートしたグループ', 'weblock-custom-fields' ),
			'key'      => isset( $acf_group['key'] ) ? $acf_group['key'] : '',
			'active'   => ! isset( $acf_group['active'] ) || $acf_group['active'],
			'fields'   => $fields,
			'location' => weblock_cf_convert_acf_location( isset( $acf_group['location'] ) ? $acf_group['location'] : array() ),
			'settings' => $settings,
		)
	);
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
 * Import page.
 */
function weblock_cf_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$acf_groups = weblock_cf_acf_db_groups();
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php weblock_cf_admin_header( 'import', __( 'インポート / ACFからの移行', 'weblock-custom-fields' ), __( 'ACFで作ったフィールドグループをそのまま移行できます。', 'weblock-custom-fields' ) ); ?>
		<?php weblock_cf_notice(); ?>

		<div class="wb-ui-card">
		<div class="wb-ui-card__head"><h2 class="wb-ui-card__title"><?php esc_html_e( 'ACFのフィールドグループ（データベース）', 'weblock-custom-fields' ); ?></h2></div>
		<?php if ( $acf_groups ) : ?>
			<table class="wb-ui-table">
				<thead><tr>
					<th><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?></th>
					<th><?php esc_html_e( 'キー', 'weblock-custom-fields' ); ?></th>
					<th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $acf_groups as $acf_group ) : ?>
					<tr>
						<td><?php echo esc_html( $acf_group->post_title ); ?></td>
						<td><code><?php echo esc_html( $acf_group->post_name ); ?></code></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'wbcf_import_acf_db' ); ?>
								<input type="hidden" name="action" value="wbcf_import_acf_db">
								<input type="hidden" name="acf_group_id" value="<?php echo esc_attr( $acf_group->ID ); ?>">
								<button type="submit" class="wb-ui-btn wb-ui-btn--sm"><?php esc_html_e( '移行する', 'weblock-custom-fields' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( '移行してもACF側のデータは削除されません。値（投稿メタ）は同じフィールド名で保存されているため、そのまま get_field() で取得できます。', 'weblock-custom-fields' ); ?></p>
		<?php else : ?>
			<div class="wb-ui-empty"><?php esc_html_e( 'データベースにACFのフィールドグループは見つかりませんでした。', 'weblock-custom-fields' ); ?></div>
		<?php endif; ?>
		</div>

		<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'ACF JSONファイルのインポート', 'weblock-custom-fields' ); ?></h2>
			<p class="wb-ui-card__desc"><?php esc_html_e( 'ACFの「ツール → エクスポート」で書き出したJSONファイル、またはこのプラグインのエクスポートJSONをアップロードしてください。', 'weblock-custom-fields' ); ?></p>
		</div>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wb-ui-inline-form">
			<?php wp_nonce_field( 'wbcf_import_json' ); ?>
			<input type="hidden" name="action" value="wbcf_import_json">
			<input type="file" name="wbcf_json" accept=".json,application/json" required>
			<button type="submit" class="wb-ui-btn wb-ui-btn--primary"><?php esc_html_e( 'インポート', 'weblock-custom-fields' ); ?></button>
		</form>
		</div>
	</div>
	<?php
}

/**
 * Import from ACF DB handler.
 */
function weblock_cf_handle_import_acf_db() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_import_acf_db' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	global $wpdb;
	$acf_group_id = isset( $_POST['acf_group_id'] ) ? absint( $_POST['acf_group_id'] ) : 0;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'acf-field-group'", $acf_group_id ) );
	if ( ! $row ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import&wbcf_error=' . rawurlencode( __( 'ACFグループが見つかりません。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	$settings = maybe_unserialize( $row->post_content );
	$settings = is_array( $settings ) ? $settings : array();
	$new_id   = weblock_cf_save_group(
		array(
			'title'    => $row->post_title,
			'key'      => $row->post_name,
			'active'   => 'publish' === $row->post_status,
			'fields'   => weblock_cf_acf_db_fields( $row->ID ),
			'location' => weblock_cf_convert_acf_location( isset( $settings['location'] ) ? $settings['location'] : array() ),
		)
	);
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-edit&group=' . $new_id . '&wbcf_notice=imported' ) );
	exit;
}
add_action( 'admin_post_wbcf_import_acf_db', 'weblock_cf_handle_import_acf_db' );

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
	// Single group object vs list of groups.
	$groups = isset( $data['fields'] ) ? array( $data ) : $data;
	$count  = 0;
	foreach ( $groups as $acf_group ) {
		if ( is_array( $acf_group ) && isset( $acf_group['fields'] ) ) {
			if ( weblock_cf_import_acf_group_array( $acf_group ) ) {
				$count++;
			}
		}
	}
	if ( ! $count ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-import&wbcf_error=' . rawurlencode( __( 'インポートできるグループがありませんでした。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf&wbcf_notice=imported' ) );
	exit;
}
add_action( 'admin_post_wbcf_import_json', 'weblock_cf_handle_import_json' );
