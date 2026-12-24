<?php
/**
 * Admin: form builder meta boxes + plugin settings page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_contact_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}
	if ( 'wbc_form' === $screen->post_type || false !== strpos( $hook, 'weblock-contact' ) ) {
		wp_enqueue_style( 'weblock-admin-ui', WEBLOCK_CONTACT_URL . 'assets/css/admin-ui.css', array(), WEBLOCK_CONTACT_VERSION );
		wp_enqueue_style( 'weblock-contact-admin', WEBLOCK_CONTACT_URL . 'assets/css/admin.css', array( 'weblock-admin-ui' ), WEBLOCK_CONTACT_VERSION );
		wp_enqueue_script( 'weblock-contact-admin', WEBLOCK_CONTACT_URL . 'assets/js/admin.js', array(), WEBLOCK_CONTACT_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'weblock_contact_admin_assets' );

/**
 * Shared admin topbar: black brand bar (logo + plugin name + version) with navigation.
 *
 * @param string $active Active nav key: forms|entries|settings|''.
 */
function weblock_contact_admin_topbar( $active ) {
	$nav = array(
		'forms'   => array( __( 'フォーム一覧', 'weblock-contact' ), 'edit.php?post_type=wbc_form' ),
		'entries' => array( __( '送信履歴', 'weblock-contact' ), 'edit.php?post_type=wbc_form&page=weblock-contact-entries' ),
	);
	if ( current_user_can( 'manage_options' ) ) {
		$nav['settings'] = array( __( '設定', 'weblock-contact' ), 'edit.php?post_type=wbc_form&page=weblock-contact-settings' );
	}
	?>
	<div class="wb-ui-topbar">
		<div class="wb-ui-brand">
			<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_CONTACT_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_CONTACT_VERSION ); ?>" alt="WeBlock">
			<span class="wb-ui-brand__sep"></span>
			<span class="wb-ui-brand__name">Contact</span>
			<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_CONTACT_VERSION ); ?></span>
		</div>
		<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'WeBlock Contact', 'weblock-contact' ); ?>">
			<?php foreach ( $nav as $key => $item ) : ?>
				<a class="wb-ui-nav__link<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( $item[1] ) ); ?>"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php
}

/**
 * Shared admin header: brand bar with navigation + page title.
 *
 * @param string $active      Active nav key: forms|entries|settings|''.
 * @param string $title       Page title (already translated).
 * @param string $description Optional description under the title.
 * @param array  $action      Optional action button: label, url, primary.
 */
function weblock_contact_admin_header( $active, $title, $description = '', $action = array() ) {
	?>
	<div class="wb-ui-header">
		<?php weblock_contact_admin_topbar( $active ); ?>
		<div class="wb-ui-header__row">
			<div class="wb-ui-header__main">
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( $description ) : ?>
					<p class="wb-ui-header__desc"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $action['label'] ) && ! empty( $action['url'] ) ) : ?>
				<div class="wb-ui-header__actions">
					<a href="<?php echo esc_url( $action['url'] ); ?>" class="wb-ui-btn<?php echo ! empty( $action['primary'] ) ? ' wb-ui-btn--primary' : ''; ?>"><?php echo esc_html( $action['label'] ); ?></a>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<hr class="wp-header-end">
	<?php
}

/**
 * Form list / edit screens are core screens: apply the shared UI via a
 * body class and inject the brand bar above the core heading.
 */
function weblock_contact_is_form_screen() {
	$screen = get_current_screen();
	return $screen && in_array( $screen->id, array( 'edit-wbc_form', 'wbc_form' ), true );
}

function weblock_contact_admin_body_class( $classes ) {
	if ( weblock_contact_is_form_screen() ) {
		$classes .= ' wb-ui wbc-admin-screen';
	}
	return $classes;
}
add_filter( 'admin_body_class', 'weblock_contact_admin_body_class' );

function weblock_contact_form_screen_topbar() {
	if ( ! weblock_contact_is_form_screen() ) {
		return;
	}
	echo '<div class="wbc-topbar-wrap">';
	weblock_contact_admin_topbar( 'forms' );
	echo '</div>';
}
add_action( 'admin_notices', 'weblock_contact_form_screen_topbar' );

/* Shortcode column in the form list. */
function weblock_contact_list_columns( $columns ) {
	$columns['wbc_shortcode'] = __( 'ショートコード', 'weblock-contact' );
	return $columns;
}
add_filter( 'manage_wbc_form_posts_columns', 'weblock_contact_list_columns' );

function weblock_contact_list_column_content( $column, $post_id ) {
	if ( 'wbc_shortcode' === $column ) {
		echo '<code>[weblock_contact id="' . esc_html( $post_id ) . '"]</code>';
	}
}
add_action( 'manage_wbc_form_posts_custom_column', 'weblock_contact_list_column_content', 10, 2 );

function weblock_contact_meta_boxes() {
	add_meta_box( 'wbc-fields', __( 'フィールド', 'weblock-contact' ), 'weblock_contact_fields_box', 'wbc_form', 'normal', 'high' );
	add_meta_box( 'wbc-form-settings', __( 'フォーム設定・メール設定', 'weblock-contact' ), 'weblock_contact_form_settings_box', 'wbc_form', 'normal', 'default' );
	add_meta_box( 'wbc-shortcode', __( 'ショートコード', 'weblock-contact' ), 'weblock_contact_shortcode_box', 'wbc_form', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'weblock_contact_meta_boxes' );

function weblock_contact_shortcode_box( $post ) {
	echo '<div class="wb-ui wbc-admin">';
	echo '<p>' . esc_html__( 'このフォームを表示したいページに貼り付けてください。', 'weblock-contact' ) . '</p>';
	echo '<code>[weblock_contact id="' . esc_html( $post->ID ) . '"]</code>';
	echo '</div>';
}

function weblock_contact_field_row( $index, $field, $all_fields = array() ) {
	$types      = weblock_contact_field_types();
	$type       = $field['type'] ?? 'text';
	$cond_field = $field['cond_field'] ?? '';
	$cond_value = $field['cond_value'] ?? '';
	$link_field = $field['link_field'] ?? '';
	// Condition source candidates: other select/radio/checkbox fields.
	$sources = array();
	foreach ( $all_fields as $other ) {
		if ( ( $other['name'] ?? '' ) === ( $field['name'] ?? '' ) ) {
			continue;
		}
		if ( in_array( $other['type'] ?? '', array( 'select', 'radio', 'checkbox' ), true ) ) {
			$sources[] = $other;
		}
	}
	$cond_options = array();
	foreach ( $sources as $source ) {
		if ( $source['name'] === $cond_field ) {
			$cond_options = weblock_contact_field_options( $source );
		}
	}
	$prefix = 'wbc_fields[' . $index . ']';
	?>
	<div class="wbc-field">
		<div class="wbc-field-head">
			<span class="wbc-drag" title="<?php esc_attr_e( 'ドラッグで並び替え', 'weblock-contact' ); ?>">⠿</span>
			<button type="button" class="wbc-field-toggle" aria-expanded="false">
				<span class="wbc-field-head__label"><?php echo esc_html( '' !== trim( (string) ( $field['label'] ?? '' ) ) ? $field['label'] : __( '（ラベル未設定）', 'weblock-contact' ) ); ?></span>
				<code class="wbc-field-head__name"><?php echo esc_html( $field['name'] ?? '' ); ?></code>
				<span class="wb-ui-badge wbc-field-head__type"><?php echo esc_html( $types[ $type ] ?? $type ); ?></span>
				<span class="wb-ui-badge wb-ui-badge--accent wbc-field-head__required"<?php echo empty( $field['required'] ) ? ' hidden' : ''; ?>><?php esc_html_e( '必須', 'weblock-contact' ); ?></span>
				<span class="wb-ui-badge wbc-field-head__cond"<?php echo '' === $cond_field ? ' hidden' : ''; ?>><?php esc_html_e( '条件付き表示', 'weblock-contact' ); ?></span>
				<span class="wb-ui-badge wbc-field-head__link"<?php echo '' === $link_field ? ' hidden' : ''; ?>><?php esc_html_e( '選択肢連動', 'weblock-contact' ); ?></span>
				<span class="wbc-field-head__chevron" aria-hidden="true"></span>
			</button>
			<span class="wbc-field-head__actions">
				<button type="button" class="wb-ui-btn wb-ui-btn--sm wbc-move-up" aria-label="<?php esc_attr_e( '上へ移動', 'weblock-contact' ); ?>">↑</button>
				<button type="button" class="wb-ui-btn wb-ui-btn--sm wbc-move-down" aria-label="<?php esc_attr_e( '下へ移動', 'weblock-contact' ); ?>">↓</button>
				<button type="button" class="wb-ui-btn wb-ui-btn--sm wb-ui-btn--danger wbc-remove-field"><?php esc_html_e( '削除', 'weblock-contact' ); ?></button>
			</span>
		</div>
		<div class="wbc-field-panel" hidden>
			<div class="wbc-field-grid">
				<div class="wbc-setting">
					<label class="wbc-setting__label"><?php esc_html_e( 'ラベル', 'weblock-contact' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[label]" value="<?php echo esc_attr( $field['label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( '例：お名前', 'weblock-contact' ); ?>">
				</div>
				<div class="wbc-setting">
					<label class="wbc-setting__label"><?php esc_html_e( '名前（name）', 'weblock-contact' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[name]" value="<?php echo esc_attr( $field['name'] ?? '' ); ?>" placeholder="your_name" pattern="[a-zA-Z0-9_-]*">
					<p class="description"><?php esc_html_e( '英数字と _ - のみ。メール本文では {your_name} のように置換できます。', 'weblock-contact' ); ?></p>
				</div>
				<div class="wbc-setting">
					<label class="wbc-setting__label"><?php esc_html_e( '種類', 'weblock-contact' ); ?></label>
					<select name="<?php echo esc_attr( $prefix ); ?>[type]" class="wbc-field-type">
						<?php foreach ( $types as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="wbc-setting">
					<span class="wbc-setting__label"><?php esc_html_e( '必須', 'weblock-contact' ); ?></span>
					<label class="wb-ui-toggle"><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[required]" value="1" <?php checked( ! empty( $field['required'] ) ); ?>> <span><?php esc_html_e( '必須項目にする', 'weblock-contact' ); ?></span></label>
				</div>
				<div class="wbc-setting wbc-setting--placeholder">
					<label class="wbc-setting__label"><?php esc_html_e( 'プレースホルダー', 'weblock-contact' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[placeholder]" value="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>" placeholder="<?php esc_attr_e( '入力欄に薄く表示する例文', 'weblock-contact' ); ?>">
				</div>
				<div class="wbc-setting wbc-setting--wide wbc-setting--options">
					<label class="wbc-setting__label"><?php esc_html_e( '選択肢', 'weblock-contact' ); ?></label>
					<textarea name="<?php echo esc_attr( $prefix ); ?>[options]" rows="6" placeholder="<?php esc_attr_e( '選択肢を1行に1つ入力してください', 'weblock-contact' ); ?>"><?php echo esc_textarea( $field['options'] ?? '' ); ?></textarea>
					<p class="description"><?php esc_html_e( '1行に1つ入力してください。「選択肢の連動」を使う場合は「条件値 | 選択肢」の形式で入力します。', 'weblock-contact' ); ?></p>
				</div>
				<div class="wbc-setting wbc-setting--wide">
					<span class="wbc-setting__label"><?php esc_html_e( '表示条件', 'weblock-contact' ); ?></span>
					<div class="wbc-detail-item">
						<select name="<?php echo esc_attr( $prefix ); ?>[cond_field]" class="wbc-cond-field">
							<option value=""><?php esc_html_e( '常に表示', 'weblock-contact' ); ?></option>
							<?php foreach ( $sources as $source ) : ?>
								<option value="<?php echo esc_attr( $source['name'] ); ?>" <?php selected( $cond_field, $source['name'] ); ?>><?php echo esc_html( $source['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="wbc-detail-text"><?php esc_html_e( 'が', 'weblock-contact' ); ?></span>
						<select name="<?php echo esc_attr( $prefix ); ?>[cond_value]" class="wbc-cond-value">
							<option value=""><?php esc_html_e( '（選択してください）', 'weblock-contact' ); ?></option>
							<?php foreach ( $cond_options as $opt ) : ?>
								<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $cond_value, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="wbc-detail-text"><?php esc_html_e( 'のときだけ表示', 'weblock-contact' ); ?></span>
					</div>
					<p class="description"><?php esc_html_e( '条件を設定すると、条件元の選択項目が指定の値のときだけこのフィールドを表示します（非表示の間は必須チェック・送信の対象外）。', 'weblock-contact' ); ?></p>
				</div>
				<div class="wbc-setting wbc-setting--wide wbc-setting--link"<?php echo in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ? '' : ' hidden'; ?>>
					<span class="wbc-setting__label"><?php esc_html_e( '選択肢の連動', 'weblock-contact' ); ?></span>
					<div class="wbc-detail-item">
						<select name="<?php echo esc_attr( $prefix ); ?>[link_field]" class="wbc-link-field">
							<option value=""><?php esc_html_e( '連動しない', 'weblock-contact' ); ?></option>
							<?php foreach ( $sources as $source ) : ?>
								<option value="<?php echo esc_attr( $source['name'] ); ?>" <?php selected( $link_field, $source['name'] ); ?>><?php echo esc_html( $source['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="wbc-detail-text"><?php esc_html_e( 'の選択によって選択肢を切り替える', 'weblock-contact' ); ?></span>
					</div>
					<p class="description"><?php esc_html_e( '連動元を選ぶと、選択肢を「条件値 | 選択肢」の形式で書けます。条件値が連動元の現在の値と一致する選択肢だけが表示され（対象外の選択肢は一覧に表示されません）、「|」のない行はどの値でも表示される共通選択肢になります。表示できる選択肢がないとき（連動元が未選択、またはその値の選択肢が未設定）は、このフィールド自体が非表示になります（必須チェック・送信の対象外）。', 'weblock-contact' ); ?></p>
					<p class="wbc-link-hints" hidden>
						<span class="wbc-detail-text"><?php esc_html_e( '条件値の書き方:', 'weblock-contact' ); ?></span>
						<span class="wbc-link-hint-list"></span>
					</p>
				</div>
				<div class="wbc-setting wbc-setting--wide wbc-param-info">
					<span class="wbc-setting__label"><?php esc_html_e( '初期値パラメータ', 'weblock-contact' ); ?></span>
					<span class="wbc-param-examples"></span>
					<p class="description"><?php esc_html_e( 'フォームページのURLに付けると、その値が最初から入力・選択された状態で開きます。複数フィールドは & でつなげられます。', 'weblock-contact' ); ?></p>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function weblock_contact_fields_box( $post ) {
	wp_nonce_field( 'wbc_save_form', 'wbc_nonce' );
	$fields = weblock_contact_form_fields( $post->ID );
	?>
	<div class="wb-ui wbc-admin">
	<p class="description"><?php esc_html_e( '各フィールドをクリックすると詳細設定が開きます。ドラッグまたは ↑↓ で並び替えできます。', 'weblock-contact' ); ?></p>
	<p class="wbc-fields-toolbar">
		<button type="button" class="wb-ui-btn wb-ui-btn--sm" id="wbc-expand-all"><?php esc_html_e( 'すべて開く', 'weblock-contact' ); ?></button>
		<button type="button" class="wb-ui-btn wb-ui-btn--sm" id="wbc-collapse-all"><?php esc_html_e( 'すべて閉じる', 'weblock-contact' ); ?></button>
	</p>
	<div class="wbc-fields" id="wbc-fields-body">
		<?php foreach ( $fields as $i => $field ) { weblock_contact_field_row( $i, $field, $fields ); } ?>
	</div>
	<p><button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbc-add-field"><?php esc_html_e( '＋ フィールドを追加', 'weblock-contact' ); ?></button></p>
	<template id="wbc-field-template"><?php weblock_contact_field_row( '__INDEX__', array( 'label' => '', 'name' => '', 'type' => 'text', 'required' => 0, 'placeholder' => '', 'options' => '' ) ); ?></template>
	</div>
	<?php
}

function weblock_contact_form_settings_box( $post ) {
	$s = weblock_contact_form_settings( $post->ID );
	?>
	<div class="wb-ui wbc-admin">
	<table class="form-table" role="presentation">
		<tr>
			<th><?php esc_html_e( '確認画面', 'weblock-contact' ); ?></th>
			<td><label class="wb-ui-toggle"><input type="checkbox" name="wbc_settings[confirm]" value="1" <?php checked( ! empty( $s['confirm'] ) ); ?>> <span><?php esc_html_e( '送信前に確認画面を表示する', 'weblock-contact' ); ?></span></label></td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'スパム対策（CAPTCHA）', 'weblock-contact' ); ?></th>
			<td>
				<select name="wbc_settings[captcha]">
					<option value="none" <?php selected( $s['captcha'], 'none' ); ?>><?php esc_html_e( '使わない', 'weblock-contact' ); ?></option>
					<option value="turnstile" <?php selected( $s['captcha'], 'turnstile' ); ?>>Cloudflare Turnstile</option>
					<option value="recaptcha_v2" <?php selected( $s['captcha'], 'recaptcha_v2' ); ?>>Google reCAPTCHA v2（チェックボックス）</option>
					<option value="recaptcha_v3" <?php selected( $s['captcha'], 'recaptcha_v3' ); ?>>Google reCAPTCHA v3</option>
				</select>
				<p class="description"><?php esc_html_e( 'キーは「コンタクト → 設定」で登録してください。', 'weblock-contact' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( '送信ボタン文言', 'weblock-contact' ); ?></th>
			<td><input type="text" class="regular-text" name="wbc_settings[submit_label]" value="<?php echo esc_attr( $s['submit_label'] ); ?>"></td>
		</tr>
		<tr>
			<th><?php esc_html_e( '完了メッセージ', 'weblock-contact' ); ?></th>
			<td><textarea class="large-text" rows="2" name="wbc_settings[complete_message]"><?php echo esc_textarea( $s['complete_message'] ); ?></textarea></td>
		</tr>
		<tr><th colspan="2"><h3 class="wb-ui-section-title"><?php esc_html_e( '管理者宛通知メール', 'weblock-contact' ); ?></h3></th></tr>
		<tr>
			<th><?php esc_html_e( '宛先メールアドレス', 'weblock-contact' ); ?></th>
			<td><input type="text" class="regular-text" name="wbc_settings[mail_to]" value="<?php echo esc_attr( $s['mail_to'] ); ?>"><p class="description"><?php esc_html_e( 'カンマ区切りで複数指定できます。', 'weblock-contact' ); ?></p></td>
		</tr>
		<tr>
			<th><?php esc_html_e( '件名', 'weblock-contact' ); ?></th>
			<td><input type="text" class="large-text" name="wbc_settings[mail_subject]" value="<?php echo esc_attr( $s['mail_subject'] ); ?>"></td>
		</tr>
		<tr>
			<th><?php esc_html_e( '本文', 'weblock-contact' ); ?></th>
			<td><textarea class="large-text" rows="6" name="wbc_settings[mail_body]"><?php echo esc_textarea( $s['mail_body'] ); ?></textarea>
			<p class="description">{all_fields} / {フィールド名} / {form_title} / {site_name} / {date} が使えます。</p></td>
		</tr>
		<tr><th colspan="2"><h3 class="wb-ui-section-title"><?php esc_html_e( '自動返信メール（送信者宛）', 'weblock-contact' ); ?></h3></th></tr>
		<tr>
			<th><?php esc_html_e( '自動返信', 'weblock-contact' ); ?></th>
			<td><label class="wb-ui-toggle"><input type="checkbox" name="wbc_settings[autoreply]" value="1" <?php checked( ! empty( $s['autoreply'] ) ); ?>> <span><?php esc_html_e( '送信者に自動返信メールを送る（メールアドレス項目が必要です）', 'weblock-contact' ); ?></span></label></td>
		</tr>
		<tr>
			<th><?php esc_html_e( '件名', 'weblock-contact' ); ?></th>
			<td><input type="text" class="large-text" name="wbc_settings[autoreply_subject]" value="<?php echo esc_attr( $s['autoreply_subject'] ); ?>"></td>
		</tr>
		<tr>
			<th><?php esc_html_e( '本文', 'weblock-contact' ); ?></th>
			<td><textarea class="large-text" rows="6" name="wbc_settings[autoreply_body]"><?php echo esc_textarea( $s['autoreply_body'] ); ?></textarea></td>
		</tr>
	</table>
	</div>
	<?php
}

function weblock_contact_save_form( $post_id ) {
	if ( ! isset( $_POST['wbc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbc_nonce'] ) ), 'wbc_save_form' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$types  = array_keys( weblock_contact_field_types() );
	$fields = array();
	$used   = array();
	$raw    = isset( $_POST['wbc_fields'] ) && is_array( $_POST['wbc_fields'] ) ? wp_unslash( $_POST['wbc_fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$label = sanitize_text_field( $row['label'] ?? '' );
		if ( '' === $label ) {
			continue;
		}
		$name = sanitize_key( $row['name'] ?? '' );
		if ( '' === $name ) {
			$name = 'field_' . ( count( $fields ) + 1 );
		}
		$base = $name;
		$n    = 2;
		while ( isset( $used[ $name ] ) ) {
			$name = $base . '_' . $n;
			$n++;
		}
		$used[ $name ] = true;
		$type = sanitize_key( $row['type'] ?? 'text' );
		if ( ! in_array( $type, $types, true ) ) {
			$type = 'text';
		}
		$fields[] = array(
			'name'        => $name,
			'label'       => $label,
			'type'        => $type,
			'required'    => empty( $row['required'] ) ? 0 : 1,
			'placeholder' => sanitize_text_field( $row['placeholder'] ?? '' ),
			'options'     => sanitize_textarea_field( $row['options'] ?? '' ),
			'cond_field'  => sanitize_key( $row['cond_field'] ?? '' ),
			'cond_value'  => sanitize_text_field( $row['cond_value'] ?? '' ),
			'link_field'  => sanitize_key( $row['link_field'] ?? '' ),
		);
	}
	// Validate display conditions against the final field list.
	// Normalize link sources first so option values used below match
	// what the runtime will see.
	$fields  = weblock_contact_normalize_fields( $fields );
	$by_name = array();
	foreach ( $fields as $field ) {
		$by_name[ $field['name'] ] = $field;
	}
	foreach ( $fields as $i => $field ) {
		$source = $by_name[ $field['cond_field'] ] ?? null;
		if ( ! $source || $field['cond_field'] === $field['name']
			|| ! in_array( $source['type'], array( 'select', 'radio', 'checkbox' ), true )
			|| ! in_array( $field['cond_value'], weblock_contact_field_options( $source ), true ) ) {
			$fields[ $i ]['cond_field'] = '';
			$fields[ $i ]['cond_value'] = '';
		}
		// Validate the linked-options source the same way. Option lines
		// keep their "condition | option" notation as entered; a
		// condition value that matches nothing simply never shows.
		$link_source = $by_name[ $field['link_field'] ] ?? null;
		if ( ! in_array( $field['type'], array( 'select', 'radio', 'checkbox' ), true )
			|| ! $link_source || $field['link_field'] === $field['name']
			|| ! in_array( $link_source['type'], array( 'select', 'radio', 'checkbox' ), true ) ) {
			$fields[ $i ]['link_field'] = '';
		}
	}
	update_post_meta( $post_id, '_wbc_fields', $fields );

	$in = isset( $_POST['wbc_settings'] ) && is_array( $_POST['wbc_settings'] ) ? wp_unslash( $_POST['wbc_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$captcha = sanitize_key( $in['captcha'] ?? 'none' );
	if ( ! in_array( $captcha, array( 'none', 'turnstile', 'recaptcha_v2', 'recaptcha_v3' ), true ) ) {
		$captcha = 'none';
	}
	$settings = array(
		'confirm'           => empty( $in['confirm'] ) ? 0 : 1,
		'captcha'           => $captcha,
		'mail_to'           => sanitize_text_field( $in['mail_to'] ?? '' ),
		'mail_subject'      => sanitize_text_field( $in['mail_subject'] ?? '' ),
		'mail_body'         => sanitize_textarea_field( $in['mail_body'] ?? '' ),
		'autoreply'         => empty( $in['autoreply'] ) ? 0 : 1,
		'autoreply_subject' => sanitize_text_field( $in['autoreply_subject'] ?? '' ),
		'autoreply_body'    => sanitize_textarea_field( $in['autoreply_body'] ?? '' ),
		'complete_message'  => sanitize_textarea_field( $in['complete_message'] ?? '' ),
		'submit_label'      => sanitize_text_field( $in['submit_label'] ?? '' ),
	);
	update_post_meta( $post_id, '_wbc_form_settings', $settings );
}
add_action( 'save_post_wbc_form', 'weblock_contact_save_form' );

/* -------------------------------------------------------------------------
 * Settings page
 * ---------------------------------------------------------------------- */
function weblock_contact_menus() {
	add_submenu_page(
		'edit.php?post_type=wbc_form',
		__( '送信履歴', 'weblock-contact' ),
		__( '送信履歴', 'weblock-contact' ),
		'edit_posts',
		'weblock-contact-entries',
		'weblock_contact_entries_page'
	);
	add_submenu_page(
		'edit.php?post_type=wbc_form',
		__( '設定', 'weblock-contact' ),
		__( '設定', 'weblock-contact' ),
		'manage_options',
		'weblock-contact-settings',
		'weblock_contact_settings_page'
	);
}
add_action( 'admin_menu', 'weblock_contact_menus' );

function weblock_contact_register_settings() {
	register_setting( 'weblock_contact', 'weblock_contact_settings', 'weblock_contact_sanitize_settings' );
}
add_action( 'admin_init', 'weblock_contact_register_settings' );

function weblock_contact_sanitize_settings( $in ) {
	$in = is_array( $in ) ? $in : array();
	return array(
		'from_name'          => sanitize_text_field( $in['from_name'] ?? '' ),
		'from_email'         => sanitize_email( $in['from_email'] ?? '' ),
		'accent'             => sanitize_hex_color( $in['accent'] ?? '#c80100' ) ?: '#c80100',
		'turnstile_site_key' => sanitize_text_field( $in['turnstile_site_key'] ?? '' ),
		'turnstile_secret'   => sanitize_text_field( $in['turnstile_secret'] ?? '' ),
		'recaptcha_site_key' => sanitize_text_field( $in['recaptcha_site_key'] ?? '' ),
		'recaptcha_secret'   => sanitize_text_field( $in['recaptcha_secret'] ?? '' ),
		'rate_limit_seconds' => max( 0, absint( $in['rate_limit_seconds'] ?? 30 ) ),
		'max_file_mb'        => max( 1, absint( $in['max_file_mb'] ?? 5 ) ),
	);
}

function weblock_contact_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = weblock_contact_settings();
	?>
	<div class="wrap wb-ui wbc-admin">
		<?php
		weblock_contact_admin_header(
			'settings',
			__( '設定', 'weblock-contact' ),
			__( 'メール送信元やスパム対策（CAPTCHA）のキーを設定します。', 'weblock-contact' )
		);
		?>
		<?php if ( ! weblock_contact_from_configured() ) : ?><div class="notice notice-error"><p><strong><?php esc_html_e( '送信元名と送信元メールアドレスが未設定です。設定するまでフォームは送信できません。', 'weblock-contact' ); ?></strong></p></div><?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'weblock_contact' ); ?>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'メール送信元', 'weblock-contact' ); ?></h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( '通知メール・自動返信メールの送信元として使われます。どちらも必須です。', 'weblock-contact' ); ?></p>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( '送信元名', 'weblock-contact' ); ?></th>
						<td><input type="text" class="regular-text" name="weblock_contact_settings[from_name]" required value="<?php echo esc_attr( $s['from_name'] ); ?>"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( '送信元メールアドレス', 'weblock-contact' ); ?></th>
						<td><input type="email" class="regular-text" name="weblock_contact_settings[from_email]" required value="<?php echo esc_attr( $s['from_email'] ); ?>"></td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">Cloudflare Turnstile</h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( '使うフォームごとに「フォーム設定・メール設定」で有効化してください。', 'weblock-contact' ); ?></p>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( 'サイトキー', 'weblock-contact' ); ?></th>
						<td><input type="text" class="regular-text" name="weblock_contact_settings[turnstile_site_key]" value="<?php echo esc_attr( $s['turnstile_site_key'] ); ?>" autocomplete="off"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'シークレットキー', 'weblock-contact' ); ?></th>
						<td><input type="password" class="regular-text" name="weblock_contact_settings[turnstile_secret]" value="<?php echo esc_attr( $s['turnstile_secret'] ); ?>" autocomplete="new-password"></td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title">Google reCAPTCHA</h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( '使うフォームごとに「フォーム設定・メール設定」で有効化してください。', 'weblock-contact' ); ?></p>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( 'サイトキー', 'weblock-contact' ); ?></th>
						<td><input type="text" class="regular-text" name="weblock_contact_settings[recaptcha_site_key]" value="<?php echo esc_attr( $s['recaptcha_site_key'] ); ?>" autocomplete="off">
						<p class="description"><?php esc_html_e( 'v2とv3でキーが異なります。使うバージョンのキーを登録してください。', 'weblock-contact' ); ?></p></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'シークレットキー', 'weblock-contact' ); ?></th>
						<td><input type="password" class="regular-text" name="weblock_contact_settings[recaptcha_secret]" value="<?php echo esc_attr( $s['recaptcha_secret'] ); ?>" autocomplete="new-password"></td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'その他', 'weblock-contact' ); ?></h2>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( 'アクセントカラー', 'weblock-contact' ); ?></th>
						<td><input type="color" name="weblock_contact_settings[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( '送信間隔制限（秒）', 'weblock-contact' ); ?></th>
						<td><input type="number" min="0" name="weblock_contact_settings[rate_limit_seconds]" value="<?php echo esc_attr( $s['rate_limit_seconds'] ); ?>">
						<p class="description"><?php esc_html_e( '同じIPアドレスからの連続送信をこの秒数ブロックします（0で無効）。', 'weblock-contact' ); ?></p></td>
					</tr>
					<tr>
						<th><?php esc_html_e( '添付ファイル最大サイズ（MB）', 'weblock-contact' ); ?></th>
						<td><input type="number" min="1" name="weblock_contact_settings[max_file_mb]" value="<?php echo esc_attr( $s['max_file_mb'] ); ?>"></td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-footer-actions">
				<?php submit_button( null, 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
}


function weblock_contact_from_notice() {
	if ( current_user_can( 'manage_options' ) && ! weblock_contact_from_configured() ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WeBlock Contact: 送信元名と送信元メールアドレスを設定してください。設定するまでフォームは送信できません。', 'weblock-contact' ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=wbc_form&page=weblock-contact-settings' ) ) . '">' . esc_html__( '設定する', 'weblock-contact' ) . '</a></p></div>';
	}
}
add_action( 'admin_notices', 'weblock_contact_from_notice' );

/**
 * Unified admin menu: keep only the top-level sidebar entry;
 * page navigation happens through the header tabs.
 */
function weblock_contact_hide_submenus() {
	remove_submenu_page( 'edit.php?post_type=wbc_form', 'edit.php?post_type=wbc_form' );
	remove_submenu_page( 'edit.php?post_type=wbc_form', 'post-new.php?post_type=wbc_form' );
	remove_submenu_page( 'edit.php?post_type=wbc_form', 'weblock-contact-entries' );
	remove_submenu_page( 'edit.php?post_type=wbc_form', 'weblock-contact-settings' );
}
add_action( 'admin_menu', 'weblock_contact_hide_submenus', 999 );

/**
 * The brand bar is injected above the WordPress list screens; hide the
 * Screen Options tab there so it cannot overlap the header.
 */
function weblock_contact_show_screen_options( $show, $screen ) {
	if ( $screen && 'wbc_form' === $screen->post_type ) {
		return false;
	}
	return $show;
}
add_filter( 'screen_options_show_screen', 'weblock_contact_show_screen_options', 10, 2 );
