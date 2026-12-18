<?php
/**
 * Topic custom fields builder (like a contact form builder).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_forum_field_types() {
	return array(
		'text'     => 'テキスト',
		'url'      => 'URL',
		'textarea' => 'テキストエリア',
		'select'   => 'セレクトボックス',
		'radio'    => 'ラジオボタン',
		'checkbox' => 'チェックボックス（複数選択）',
	);
}

function weblock_forum_topic_fields() {
	$fields = weblock_forum_setting( 'topic_fields' );
	return is_array( $fields ) ? $fields : array();
}

function weblock_forum_sanitize_topic_fields( $input ) {
	$out = array();
	if ( ! is_array( $input ) ) {
		return $out;
	}
	foreach ( $input as $field ) {
		if ( ! is_array( $field ) || empty( $field['label'] ) ) {
			continue;
		}
		$type = isset( $field['type'] ) && isset( weblock_forum_field_types()[ $field['type'] ] ) ? $field['type'] : 'text';
		$out[] = array(
			'label'       => sanitize_text_field( $field['label'] ),
			'type'        => $type,
			'required'    => empty( $field['required'] ) ? 0 : 1,
			'placeholder' => sanitize_text_field( $field['placeholder'] ?? '' ),
			'help'        => sanitize_text_field( $field['help'] ?? '' ),
			'options'     => sanitize_textarea_field( $field['options'] ?? '' ),
			'source'      => sanitize_key( $field['source'] ?? '' ),
			'width'       => ( isset( $field['width'] ) && 'half' === $field['width'] ) ? 'half' : 'full',
			'select2'     => empty( $field['select2'] ) ? 0 : 1,
		);
	}
	return $out;
}

function weblock_forum_field_options( $field ) {
	if ( ! empty( $field['source'] ) && post_type_exists( $field['source'] ) ) {
		$posts = get_posts( array(
			'post_type'      => $field['source'],
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );
		return array_map( function ( $post ) {
			return $post->post_title;
		}, $posts );
	}
	$options = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) ( $field['options'] ?? '' ) ) ) );
	return array_values( $options );
}

function weblock_forum_render_topic_fields() {
	$fields = weblock_forum_topic_fields();
	if ( ! $fields ) {
		return;
	}
	echo '<div class="wbf-custom-fields">';
	foreach ( $fields as $i => $field ) {
		$name     = 'wbf_field_' . $i;
		$required = ! empty( $field['required'] );
		$class    = 'wbf-field' . ( 'half' === ( $field['width'] ?? 'full' ) ? ' wbf-field--half' : '' );
		echo '<div class="' . esc_attr( $class ) . '">';
		echo '<span class="wbf-field__label">' . esc_html( $field['label'] );
		if ( $required ) {
			echo ' <em class="wbf-required">*</em>';
		}
		echo '</span>';
		if ( ! empty( $field['help'] ) ) {
			echo '<span class="wbf-field__help">' . esc_html( $field['help'] ) . '</span>';
		}
		$options = weblock_forum_field_options( $field );
		switch ( $field['type'] ) {
			case 'textarea':
				echo '<textarea name="' . esc_attr( $name ) . '" rows="4" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . ( $required ? ' required' : '' ) . '></textarea>';
				break;
			case 'select':
				$select2 = ! empty( $field['select2'] ) ? ' wbf-select2' : '';
				echo '<select name="' . esc_attr( $name ) . '" class="wbf-select' . esc_attr( $select2 ) . '"' . ( $required ? ' required' : '' ) . '>';
				echo '<option value="">' . esc_html( $field['placeholder'] ? $field['placeholder'] : '選択してください' ) . '</option>';
				foreach ( $options as $option ) {
					echo '<option value="' . esc_attr( $option ) . '">' . esc_html( $option ) . '</option>';
				}
				echo '</select>';
				break;
			case 'radio':
			case 'checkbox':
				$input_type = 'radio' === $field['type'] ? 'radio' : 'checkbox';
				$input_name = 'checkbox' === $field['type'] ? $name . '[]' : $name;
				echo '<span class="wbf-choices">';
				foreach ( $options as $option ) {
					echo '<label class="wbf-choice"><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $input_name ) . '" value="' . esc_attr( $option ) . '"' . ( $required && 'radio' === $field['type'] ? ' required' : '' ) . '> ' . esc_html( $option ) . '</label>';
				}
				echo '</span>';
				break;
			case 'url':
				echo '<input type="url" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . ( $required ? ' required' : '' ) . '>';
				break;
			default:
				echo '<input type="text" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . ( $required ? ' required' : '' ) . '>';
		}
		echo '</div>';
	}
	echo '</div>';
}

/** Validate + collect submitted values. Returns array or WP_Error. */
function weblock_forum_collect_topic_fields() {
	$values = array();
	foreach ( weblock_forum_topic_fields() as $i => $field ) {
		$name  = 'wbf_field_' . $i;
		$value = '';
		if ( isset( $_POST[ $name ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$raw = wp_unslash( $_POST[ $name ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( is_array( $raw ) ) {
				$value = implode( '、', array_map( 'sanitize_text_field', $raw ) );
			} elseif ( 'textarea' === $field['type'] ) {
				$value = sanitize_textarea_field( $raw );
			} elseif ( 'url' === $field['type'] ) {
				$value = esc_url_raw( $raw );
			} else {
				$value = sanitize_text_field( $raw );
			}
		}
		if ( ! empty( $field['required'] ) && '' === trim( $value ) ) {
			return new WP_Error( 'wbf_field_required', $field['label'] );
		}
		if ( '' !== trim( $value ) ) {
			$values[] = array(
				'label' => $field['label'],
				'value' => $value,
				'type'  => $field['type'],
			);
		}
	}
	return $values;
}

function weblock_forum_render_topic_field_values( $topic_id ) {
	$values = get_post_meta( $topic_id, '_wbf_fields', true );
	if ( ! is_array( $values ) || ! $values ) {
		return;
	}
	echo '<table class="wbf-field-values"><tbody>';
	foreach ( $values as $row ) {
		echo '<tr><th>' . esc_html( $row['label'] ) . '</th><td>';
		if ( 'url' === ( $row['type'] ?? '' ) ) {
			echo '<a href="' . esc_url( $row['value'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $row['value'] ) . '</a>';
		} else {
			echo nl2br( esc_html( $row['value'] ) );
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action( 'wp_enqueue_scripts', function () {
	foreach ( weblock_forum_topic_fields() as $field ) {
		if ( 'select' === $field['type'] && ! empty( $field['select2'] ) ) {
			wp_enqueue_style( 'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', array(), '4.1.0' );
			wp_enqueue_script( 'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array( 'jquery' ), '4.1.0', true );
			wp_add_inline_script( 'select2', 'jQuery(function($){$(".wbf-select2").select2({width:"100%",placeholder:"選択してください"});});' );
			break;
		}
	}
} );

/* Admin builder UI (rendered inside the settings page). */
function weblock_forum_fields_builder_html() {
	$fields = weblock_forum_topic_fields();
	$types  = weblock_forum_field_types();
	?>
	<h2>トピック入力項目</h2>
	<p>トピック作成フォームに追加する入力項目を設定できます。選択肢は1行に1つ入力してください。取得元に投稿タイプ（例: wb_plugin）を指定すると、その投稿タイトルが選択肢になります。</p>
	<div id="wbf-fields-builder">
		<?php
		$rows = $fields ? $fields : array();
		foreach ( $rows as $i => $field ) :
			weblock_forum_field_row_html( $i, $field, $types );
		endforeach;
		?>
	</div>
	<p><button type="button" class="button" id="wbf-add-field">＋ 項目を追加</button></p>
	<template id="wbf-field-template">
		<?php weblock_forum_field_row_html( '__INDEX__', array(), $types ); ?>
	</template>
	<script>
	(function(){
		var builder=document.getElementById('wbf-fields-builder');
		var template=document.getElementById('wbf-field-template');
		function renumber(){
			builder.querySelectorAll('.wbf-field-row').forEach(function(row,i){
				row.querySelectorAll('[name]').forEach(function(input){
					input.name=input.name.replace(/\[topic_fields\]\[[^\]]+\]/,'[topic_fields]['+i+']');
				});
			});
		}
		document.getElementById('wbf-add-field').addEventListener('click',function(){
			var html=template.innerHTML.replace(/__INDEX__/g,builder.querySelectorAll('.wbf-field-row').length);
			var wrap=document.createElement('div');wrap.innerHTML=html;
			builder.appendChild(wrap.firstElementChild);renumber();
		});
		builder.addEventListener('click',function(e){
			var row=e.target.closest('.wbf-field-row');if(!row)return;
			if(e.target.classList.contains('wbf-remove-field')){row.remove();renumber();}
			if(e.target.classList.contains('wbf-move-up')&&row.previousElementSibling){builder.insertBefore(row,row.previousElementSibling);renumber();}
			if(e.target.classList.contains('wbf-move-down')&&row.nextElementSibling){builder.insertBefore(row.nextElementSibling,row);renumber();}
		});
	})();
	</script>
	<style>
	.wbf-field-row{border:1px solid #dcdcde;background:#fff;padding:14px;margin-bottom:12px;border-radius:8px}
	.wbf-field-row input[type=text],.wbf-field-row select,.wbf-field-row textarea{font-size:16px}
	.wbf-field-row .wbf-row-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
	.wbf-field-row label{display:block;font-weight:600;margin-bottom:4px}
	</style>
	<?php
}

function weblock_forum_field_row_html( $i, $field, $types ) {
	$base = WEBLOCK_FORUM_OPTION . '[topic_fields][' . $i . ']';
	$field = array_merge( array(
		'label' => '', 'type' => 'text', 'required' => 0, 'placeholder' => '',
		'help' => '', 'options' => '', 'source' => '', 'width' => 'full', 'select2' => 0,
	), is_array( $field ) ? $field : array() );
	?>
	<div class="wbf-field-row">
		<div class="wbf-row-grid">
			<div>
				<label>項目名</label>
				<input type="text" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $field['label'] ); ?>" style="width:100%">
			</div>
			<div>
				<label>種類</label>
				<select name="<?php echo esc_attr( $base ); ?>[type]" style="width:100%">
					<?php foreach ( $types as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $field['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label>プレースホルダー</label>
				<input type="text" name="<?php echo esc_attr( $base ); ?>[placeholder]" value="<?php echo esc_attr( $field['placeholder'] ); ?>" style="width:100%">
			</div>
			<div>
				<label>説明文</label>
				<input type="text" name="<?php echo esc_attr( $base ); ?>[help]" value="<?php echo esc_attr( $field['help'] ); ?>" style="width:100%">
			</div>
			<div>
				<label>選択肢（1行に1つ）</label>
				<textarea name="<?php echo esc_attr( $base ); ?>[options]" rows="3" style="width:100%"><?php echo esc_textarea( $field['options'] ); ?></textarea>
			</div>
			<div>
				<label>選択肢の取得元（投稿タイプ、例: wb_plugin）</label>
				<input type="text" name="<?php echo esc_attr( $base ); ?>[source]" value="<?php echo esc_attr( $field['source'] ); ?>" style="width:100%">
			</div>
		</div>
		<p>
			<label style="display:inline"><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[required]" value="1" <?php checked( $field['required'] ); ?>> 必須</label>
			<label style="display:inline;margin-left:16px"><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[select2]" value="1" <?php checked( $field['select2'] ); ?>> Select2（検索付きセレクト）</label>
			<label style="display:inline;margin-left:16px">幅
				<select name="<?php echo esc_attr( $base ); ?>[width]">
					<option value="full" <?php selected( $field['width'], 'full' ); ?>>全幅</option>
					<option value="half" <?php selected( $field['width'], 'half' ); ?>>半分</option>
				</select>
			</label>
		</p>
		<p>
			<button type="button" class="button wbf-move-up">↑ 上へ</button>
			<button type="button" class="button wbf-move-down">↓ 下へ</button>
			<button type="button" class="button wbf-remove-field">削除</button>
		</p>
	</div>
	<?php
}
