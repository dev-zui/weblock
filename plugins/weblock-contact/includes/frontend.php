<?php
/**
 * Frontend: shortcode rendering, validation, captcha, mail sending.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['wbc_state'] = array();

function weblock_contact_assets() {
	$settings = weblock_contact_settings();
	wp_enqueue_style( 'weblock-contact', WEBLOCK_CONTACT_URL . 'assets/css/contact.css', array(), WEBLOCK_CONTACT_VERSION );
	if ( ! empty( $settings['accent'] ) ) {
		wp_add_inline_style( 'weblock-contact', ':root{--wbc-accent:' . esc_attr( $settings['accent'] ) . ';}' );
	}
	wp_enqueue_script( 'weblock-contact', WEBLOCK_CONTACT_URL . 'assets/js/contact.js', array(), WEBLOCK_CONTACT_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'weblock_contact_assets' );

/* -------------------------------------------------------------------------
 * Validation
 * ---------------------------------------------------------------------- */
function weblock_contact_validate( $fields, $input, $files_input ) {
	$values = array();
	$errors = array();
	$settings = weblock_contact_settings();
	// Conditional display: judge visibility from the submitted values first.
	// Hidden fields are excluded from validation and their values ignored.
	$raw_values = array();
	foreach ( $fields as $field ) {
		$fname = $field['name'];
		if ( 'checkbox' === $field['type'] ) {
			$raw = isset( $input[ $fname ] ) && is_array( $input[ $fname ] ) ? array_map( 'sanitize_text_field', wp_unslash( $input[ $fname ] ) ) : array();
			$raw_values[ $fname ] = array_values( array_intersect( $raw, weblock_contact_field_options( $field ) ) );
		} elseif ( 'file' === $field['type'] ) {
			$raw_values[ $fname ] = '';
		} else {
			$raw_values[ $fname ] = isset( $input[ $fname ] ) && ! is_array( $input[ $fname ] ) ? sanitize_text_field( wp_unslash( $input[ $fname ] ) ) : '';
		}
	}
	$visible = weblock_contact_visibility( $fields, $raw_values );
	// Linked options are judged against the effective (visible-only)
	// source values, matching how the form was displayed.
	$effective = weblock_contact_effective_values( $fields, $raw_values, $visible );
	foreach ( $fields as $field ) {
		$name  = $field['name'];
		$label = $field['label'];
		$type  = $field['type'];
		if ( empty( $visible[ $name ] ) ) {
			$values[ $name ] = 'checkbox' === $type ? array() : '';
			continue;
		}
		if ( 'file' === $type ) {
			$file = $files_input[ $name ] ?? null;
			$has  = $file && ! empty( $file['name'] ) && UPLOAD_ERR_NO_FILE !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
			if ( ! $has ) {
				if ( ! empty( $field['required'] ) ) {
					$errors[ $name ] = sprintf( __( '%sを選択してください。', 'weblock-contact' ), $label );
				}
				$values[ $name ] = '';
				continue;
			}
			if ( UPLOAD_ERR_OK !== $file['error'] ) {
				$errors[ $name ] = sprintf( __( '%sのアップロードに失敗しました。', 'weblock-contact' ), $label );
				continue;
			}
			$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, weblock_contact_allowed_extensions(), true ) ) {
				$errors[ $name ] = sprintf( __( '%sは許可されていないファイル形式です。', 'weblock-contact' ), $label );
				continue;
			}
			$max = (int) $settings['max_file_mb'] * 1024 * 1024;
			if ( (int) $file['size'] > $max ) {
				$errors[ $name ] = sprintf( __( '%sは%dMB以下にしてください。', 'weblock-contact' ), $label, (int) $settings['max_file_mb'] );
				continue;
			}
			$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
			if ( empty( $check['ext'] ) ) {
				$errors[ $name ] = sprintf( __( '%sは許可されていないファイル形式です。', 'weblock-contact' ), $label );
				continue;
			}
			$values[ $name ] = sanitize_file_name( $file['name'] );
			continue;
		}
		if ( 'checkbox' === $type ) {
			$raw = isset( $input[ $name ] ) && is_array( $input[ $name ] ) ? array_map( 'sanitize_text_field', wp_unslash( $input[ $name ] ) ) : array();
			// Options outside the current linked group are discarded.
			$allowed = weblock_contact_linked_options( $field, $effective );
			$raw = array_values( array_intersect( $raw, $allowed ) );
			if ( ! empty( $field['required'] ) && ! $raw ) {
				$errors[ $name ] = sprintf( __( '%sを選択してください。', 'weblock-contact' ), $label );
			}
			$values[ $name ] = $raw;
			continue;
		}
		$raw = isset( $input[ $name ] ) ? sanitize_text_field( wp_unslash( $input[ $name ] ) ) : '';
		if ( 'textarea' === $type ) {
			$raw = isset( $input[ $name ] ) ? sanitize_textarea_field( wp_unslash( $input[ $name ] ) ) : '';
		}
		if ( 'consent' === $type ) {
			$raw = $raw ? '同意する' : '';
			if ( '' === $raw ) {
				$errors[ $name ] = sprintf( __( '%sに同意してください。', 'weblock-contact' ), $label );
			}
			$values[ $name ] = $raw;
			continue;
		}
		if ( in_array( $type, array( 'select', 'radio' ), true ) && '' !== $raw
			&& '' !== weblock_contact_link_field_name( $field )
			&& ! in_array( $raw, weblock_contact_linked_options( $field, $effective ), true )
			&& in_array( $raw, weblock_contact_field_options( $field ), true ) ) {
			// A real option, but from another linked group: discard it.
			// The required check below then asks for a fresh selection.
			$raw = '';
		}
		if ( ! empty( $field['required'] ) && '' === $raw ) {
			$errors[ $name ] = sprintf( __( '%sを入力してください。', 'weblock-contact' ), $label );
			$values[ $name ] = $raw;
			continue;
		}
		if ( '' !== $raw ) {
			if ( 'email' === $type && ! is_email( $raw ) ) {
				$errors[ $name ] = sprintf( __( '%sの形式が正しくありません。', 'weblock-contact' ), $label );
			} elseif ( 'tel' === $type && ! preg_match( '/^[0-9+\-() ]{8,20}$/', $raw ) ) {
				$errors[ $name ] = sprintf( __( '%sの形式が正しくありません。', 'weblock-contact' ), $label );
			} elseif ( 'date' === $type && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ) {
				$errors[ $name ] = sprintf( __( '%sの形式が正しくありません。', 'weblock-contact' ), $label );
			} elseif ( in_array( $type, array( 'select', 'radio' ), true ) ) {
				$allowed = weblock_contact_linked_options( $field, $effective );
				if ( $allowed && ! in_array( $raw, $allowed, true ) ) {
					$errors[ $name ] = sprintf( __( '%sを選択してください。', 'weblock-contact' ), $label );
				}
			}
		}
		$values[ $name ] = $raw;
	}
	return array( $values, $errors );
}

/* -------------------------------------------------------------------------
 * Captcha verification (server side)
 * ---------------------------------------------------------------------- */
function weblock_contact_verify_captcha( $captcha_type ) {
	$settings = weblock_contact_settings();
	if ( 'turnstile' === $captcha_type ) {
		$secret = $settings['turnstile_secret'];
		$token  = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
		$url    = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
	} elseif ( in_array( $captcha_type, array( 'recaptcha_v2', 'recaptcha_v3' ), true ) ) {
		$secret = $settings['recaptcha_secret'];
		$token  = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '';
		$url    = 'https://www.google.com/recaptcha/api/siteverify';
	} else {
		return true;
	}
	if ( ! $secret ) {
		return true; // Keys not configured: do not block submissions.
	}
	if ( ! $token ) {
		return false;
	}
	$response = wp_remote_post(
		$url,
		array(
			'timeout' => 10,
			'body'    => array(
				'secret'   => $secret,
				'response' => $token,
				'remoteip' => weblock_contact_client_ip(),
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return false;
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $body['success'] ) ) {
		return false;
	}
	if ( 'recaptcha_v3' === $captcha_type && isset( $body['score'] ) && (float) $body['score'] < 0.5 ) {
		return false;
	}
	return true;
}

/* -------------------------------------------------------------------------
 * Temporary file storage between confirm and send steps
 * ---------------------------------------------------------------------- */
function weblock_contact_tmp_dir() {
	$uploads = wp_upload_dir();
	$dir     = $uploads['basedir'] . '/weblock-contact-tmp';
	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $dir . '/.htaccess', "Deny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

function weblock_contact_store_files( $fields, $files_input, $values = array() ) {
	$stored = array();
	$dir    = weblock_contact_tmp_dir();
	$visible = weblock_contact_visibility( $fields, $values );
	foreach ( $fields as $field ) {
		if ( 'file' !== $field['type'] || empty( $visible[ $field['name'] ] ) ) {
			continue;
		}
		$file = $files_input[ $field['name'] ] ?? null;
		if ( ! $file || empty( $file['name'] ) || UPLOAD_ERR_OK !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			continue;
		}
		$ext  = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		$dest = $dir . '/' . wp_generate_password( 24, false ) . '.' . $ext;
		if ( move_uploaded_file( $file['tmp_name'], $dest ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$stored[ $field['name'] ] = array(
				'path' => $dest,
				'name' => sanitize_file_name( $file['name'] ),
			);
		}
	}
	return $stored;
}

function weblock_contact_delete_files( $stored ) {
	foreach ( (array) $stored as $item ) {
		if ( ! empty( $item['path'] ) && file_exists( $item['path'] ) ) {
			wp_delete_file( $item['path'] );
		}
	}
}

/* -------------------------------------------------------------------------
 * Mail sending
 * ---------------------------------------------------------------------- */
function weblock_contact_send_mails( $form, $form_settings, $fields, $values, $stored_files ) {
	if ( ! weblock_contact_from_configured() ) { return; }
	$settings = weblock_contact_settings();
	$headers  = array();
	if ( ! empty( $settings['from_email'] ) ) {
		$from_name = $settings['from_name'] ? $settings['from_name'] : get_bloginfo( 'name' );
		$headers[] = 'From: ' . $from_name . ' <' . $settings['from_email'] . '>';
	}
	$sender_email = '';
	foreach ( $fields as $field ) {
		if ( 'email' === $field['type'] && ! empty( $values[ $field['name'] ] ) && is_email( $values[ $field['name'] ] ) ) {
			$sender_email = $values[ $field['name'] ];
			break;
		}
	}
	$attachments = array();
	foreach ( (array) $stored_files as $item ) {
		if ( ! empty( $item['path'] ) && file_exists( $item['path'] ) ) {
			$attachments[] = $item['path'];
		}
	}
	// Admin notification.
	$to = array_filter( array_map( 'trim', explode( ',', (string) $form_settings['mail_to'] ) ) );
	$to = array_filter( $to, 'is_email' );
	if ( ! $to ) {
		$to = array( get_option( 'admin_email' ) );
	}
	$admin_headers = $headers;
	if ( $sender_email ) {
		$admin_headers[] = 'Reply-To: ' . $sender_email;
	}
	wp_mail(
		$to,
		weblock_contact_replace_tags( $form_settings['mail_subject'], $form, $fields, $values ),
		weblock_contact_replace_tags( $form_settings['mail_body'], $form, $fields, $values ),
		$admin_headers,
		$attachments
	);
	// Auto-reply.
	if ( ! empty( $form_settings['autoreply'] ) && $sender_email ) {
		wp_mail(
			$sender_email,
			weblock_contact_replace_tags( $form_settings['autoreply_subject'], $form, $fields, $values ),
			weblock_contact_replace_tags( $form_settings['autoreply_body'], $form, $fields, $values ),
			$headers
		);
	}
}

/* -------------------------------------------------------------------------
 * Submission handling
 * ---------------------------------------------------------------------- */
function weblock_contact_handle_submission() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['wbc_form_id'] ) ) {
		return;
	}
	$form_id = absint( $_POST['wbc_form_id'] );
	if ( ! weblock_contact_from_configured() ) { return; }
	$form    = get_post( $form_id );
	if ( ! $form || 'wbc_form' !== $form->post_type || 'publish' !== $form->post_status ) {
		return;
	}
	if ( ! isset( $_POST['wbc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbc_nonce'] ) ), 'wbc_submit_' . $form_id ) ) {
		$GLOBALS['wbc_state'][ $form_id ] = array( 'step' => 'error', 'message' => __( '不正な送信です。ページを再読み込みして再度お試しください。', 'weblock-contact' ) );
		return;
	}
	// Honeypot: silently pretend success for bots.
	if ( ! empty( $_POST['wbc_website'] ) ) {
		$GLOBALS['wbc_state'][ $form_id ] = array( 'step' => 'complete' );
		return;
	}
	$fields        = weblock_contact_form_fields( $form_id );
	$form_settings = weblock_contact_form_settings( $form_id );
	$step          = isset( $_POST['wbc_step'] ) ? sanitize_key( $_POST['wbc_step'] ) : 'input';

	if ( 'send' === $step && ! empty( $form_settings['confirm'] ) ) {
		$token = isset( $_POST['wbc_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wbc_token'] ) ) : '';
		$data  = $token ? get_transient( 'wbc_' . $token ) : false;
		if ( ! is_array( $data ) || (int) $data['form_id'] !== $form_id ) {
			$GLOBALS['wbc_state'][ $form_id ] = array( 'step' => 'error', 'message' => __( 'セッションが切れました。最初から入力し直してください。', 'weblock-contact' ) );
			return;
		}
		delete_transient( 'wbc_' . $token );
		weblock_contact_finalize( $form, $form_settings, $fields, $data['values'], $data['files'] );
		return;
	}

	$input = isset( $_POST['wbc'] ) && is_array( $_POST['wbc'] ) ? $_POST['wbc'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$files = array();
	foreach ( $fields as $field ) {
		if ( 'file' === $field['type'] && isset( $_FILES[ 'wbc_file_' . $field['name'] ] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$files[ $field['name'] ] = $_FILES[ 'wbc_file_' . $field['name'] ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
	}
	list( $values, $errors ) = weblock_contact_validate( $fields, $input, $files );

	if ( ! weblock_contact_verify_captcha( $form_settings['captcha'] ) ) {
		$errors['_captcha'] = __( 'スパム対策の認証に失敗しました。もう一度お試しください。', 'weblock-contact' );
	}
	if ( $errors ) {
		$GLOBALS['wbc_state'][ $form_id ] = array(
			'step'   => 'input',
			'values' => $values,
			'errors' => $errors,
		);
		return;
	}

	$stored = weblock_contact_store_files( $fields, $files, $values );

	if ( ! empty( $form_settings['confirm'] ) && 'confirm' === $step ) {
		$token = wp_generate_password( 32, false );
		set_transient(
			'wbc_' . $token,
			array(
				'form_id' => $form_id,
				'values'  => $values,
				'files'   => $stored,
			),
			30 * MINUTE_IN_SECONDS
		);
		$GLOBALS['wbc_state'][ $form_id ] = array(
			'step'   => 'confirm',
			'values' => $values,
			'token'  => $token,
		);
		return;
	}
	weblock_contact_finalize( $form, $form_settings, $fields, $values, $stored );
}
add_action( 'template_redirect', 'weblock_contact_handle_submission' );

function weblock_contact_finalize( $form, $form_settings, $fields, $values, $stored_files ) {
	$settings = weblock_contact_settings();
	$limit    = (int) $settings['rate_limit_seconds'];
	if ( $limit > 0 ) {
		$key  = 'wbc_rate_' . md5( weblock_contact_client_ip() . '|' . $form->ID );
		$last = get_transient( $key );
		if ( $last ) {
			weblock_contact_delete_files( $stored_files );
			$GLOBALS['wbc_state'][ $form->ID ] = array(
				'step'    => 'error',
				'message' => sprintf( __( '送信間隔が短すぎます。%d秒ほど待ってから再度お試しください。', 'weblock-contact' ), $limit ),
			);
			return;
		}
		set_transient( $key, time(), $limit );
	}
	$file_names = array();
	foreach ( (array) $stored_files as $item ) {
		$file_names[] = $item['name'];
	}
	weblock_contact_save_entry( $form, $fields, $values, $file_names );
	weblock_contact_send_mails( $form, $form_settings, $fields, $values, $stored_files );
	weblock_contact_delete_files( $stored_files );
	$GLOBALS['wbc_state'][ $form->ID ] = array( 'step' => 'complete' );
}

/* -------------------------------------------------------------------------
 * Shortcode rendering
 * ---------------------------------------------------------------------- */
function weblock_contact_shortcode( $atts ) {
	$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'weblock_contact' );
	$form_id = absint( $atts['id'] );
	$form    = $form_id ? get_post( $form_id ) : null;
	if ( ! $form || 'wbc_form' !== $form->post_type || 'publish' !== $form->post_status ) {
		return '';
	}
	if ( ! weblock_contact_from_configured() ) {
		return '<div class="wbc-form wbc-form--unconfigured"><p>' . esc_html__( '現在お問い合わせフォームはご利用いただけません。しばらくしてから再度お試しください。', 'weblock-contact' ) . '</p></div>';
	}
	$fields        = weblock_contact_form_fields( $form_id );
	$form_settings = weblock_contact_form_settings( $form_id );
	$settings      = weblock_contact_settings();
	$state         = $GLOBALS['wbc_state'][ $form_id ] ?? array( 'step' => 'input' );

	// Captcha scripts.
	if ( 'turnstile' === $form_settings['captcha'] && $settings['turnstile_site_key'] ) {
		wp_enqueue_script( 'cloudflare-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
	}
	if ( in_array( $form_settings['captcha'], array( 'recaptcha_v2', 'recaptcha_v3' ), true ) && $settings['recaptcha_site_key'] ) {
		$src = 'https://www.google.com/recaptcha/api.js';
		if ( 'recaptcha_v3' === $form_settings['captcha'] ) {
			$src .= '?render=' . rawurlencode( $settings['recaptcha_site_key'] );
		}
		wp_enqueue_script( 'google-recaptcha', $src, array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
	}

	ob_start();
	if ( 'complete' === $state['step'] ) {
		echo '<div class="wbc-complete"><p>' . nl2br( esc_html( $form_settings['complete_message'] ) ) . '</p></div>';
		return ob_get_clean();
	}
	if ( 'error' === $state['step'] ) {
		echo '<div class="wbc-error-box"><p>' . esc_html( $state['message'] ) . '</p></div>';
		return ob_get_clean();
	}
	if ( 'confirm' === $state['step'] ) {
		?>
		<div class="wbc-confirm">
			<p class="wbc-confirm__lead"><?php esc_html_e( '以下の内容で送信します。よろしければ「送信する」を押してください。', 'weblock-contact' ); ?></p>
			<table class="wbc-confirm__table">
				<?php $confirm_visible = weblock_contact_visibility( $fields, $state['values'] ); ?>
				<?php foreach ( $fields as $field ) : ?>
					<?php if ( empty( $confirm_visible[ $field['name'] ] ) ) { continue; } ?>
					<?php $v = $state['values'][ $field['name'] ] ?? ''; ?>
					<tr>
						<th><?php echo esc_html( $field['label'] ); ?></th>
						<td><?php echo nl2br( esc_html( is_array( $v ) ? implode( '、', $v ) : (string) $v ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<form method="post" class="wbc-form">
				<?php wp_nonce_field( 'wbc_submit_' . $form_id, 'wbc_nonce' ); ?>
				<input type="hidden" name="wbc_form_id" value="<?php echo esc_attr( $form_id ); ?>">
				<input type="hidden" name="wbc_step" value="send">
				<input type="hidden" name="wbc_token" value="<?php echo esc_attr( $state['token'] ); ?>">
				<div class="wbc-actions">
					<button type="button" class="wbc-btn wbc-btn--ghost" onclick="history.back();"><?php esc_html_e( '戻る', 'weblock-contact' ); ?></button>
					<button type="submit" class="wbc-btn wbc-btn--primary"><?php echo esc_html( $form_settings['submit_label'] ? $form_settings['submit_label'] : __( '送信する', 'weblock-contact' ) ); ?></button>
				</div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	// Submitted values (validation error re-display) win over URL parameters.
	$values = isset( $state['values'] ) ? $state['values'] : weblock_contact_initial_values( $fields );
	$errors = $state['errors'] ?? array();
	$visible = weblock_contact_visibility( $fields, $values );
	$has_file = false;
	foreach ( $fields as $field ) {
		if ( 'file' === $field['type'] ) {
			$has_file = true;
		}
	}
	?>
	<form method="post" class="wbc-form" <?php echo $has_file ? 'enctype="multipart/form-data"' : ''; ?> novalidate>
		<?php wp_nonce_field( 'wbc_submit_' . $form_id, 'wbc_nonce' ); ?>
		<input type="hidden" name="wbc_form_id" value="<?php echo esc_attr( $form_id ); ?>">
		<input type="hidden" name="wbc_step" value="<?php echo ! empty( $form_settings['confirm'] ) ? 'confirm' : 'send'; ?>">
		<div class="wbc-honeypot" aria-hidden="true">
			<label><?php esc_html_e( 'この欄は入力しないでください', 'weblock-contact' ); ?><input type="text" name="wbc_website" tabindex="-1" autocomplete="off"></label>
		</div>
		<?php if ( ! empty( $errors['_captcha'] ) ) : ?>
			<p class="wbc-error"><?php echo esc_html( $errors['_captcha'] ); ?></p>
		<?php endif; ?>
		<?php foreach ( $fields as $field ) : ?>
			<?php
			$name     = $field['name'];
			$value    = $values[ $name ] ?? '';
			$required = ! empty( $field['required'] ) || 'consent' === $field['type'];
			$items    = weblock_contact_field_option_items( $field );
			$link     = weblock_contact_link_field_name( $field );
			$source_values = weblock_contact_source_values( $field, $values );
			?>
			<div class="wbc-field" data-wbc-field="<?php echo esc_attr( $name ); ?>"<?php if ( ! empty( $field['cond_field'] ) && ! empty( $field['cond_value'] ) ) : ?> data-wbc-cond-field="<?php echo esc_attr( $field['cond_field'] ); ?>" data-wbc-cond-value="<?php echo esc_attr( $field['cond_value'] ); ?>"<?php endif; ?><?php if ( '' !== $link ) : ?> data-wbc-link-field="<?php echo esc_attr( $link ); ?>"<?php endif; ?><?php echo empty( $visible[ $name ] ) ? ' hidden' : ''; ?>>
				<?php if ( 'consent' !== $field['type'] ) : ?>
					<label class="wbc-label" for="wbc-<?php echo esc_attr( $form_id . '-' . $name ); ?>">
						<?php echo esc_html( $field['label'] ); ?>
						<?php if ( $required ) : ?><span class="wbc-required"><?php esc_html_e( '必須', 'weblock-contact' ); ?></span><?php endif; ?>
					</label>
				<?php endif; ?>
				<?php switch ( $field['type'] ) :
					case 'textarea': ?>
						<textarea id="wbc-<?php echo esc_attr( $form_id . '-' . $name ); ?>" name="wbc[<?php echo esc_attr( $name ); ?>]" rows="6" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" <?php echo $required ? 'required' : ''; ?>><?php echo esc_textarea( is_array( $value ) ? '' : $value ); ?></textarea>
						<?php break;
					case 'select': ?>
						<select id="wbc-<?php echo esc_attr( $form_id . '-' . $name ); ?>" name="wbc[<?php echo esc_attr( $name ); ?>]" <?php echo $required ? 'required' : ''; ?>>
							<option value=""><?php esc_html_e( '選択してください', 'weblock-contact' ); ?></option>
							<?php foreach ( $items as $item ) : ?>
								<?php $available = weblock_contact_option_available( $item, $source_values ); ?>
								<option value="<?php echo esc_attr( $item['value'] ); ?>"<?php if ( null !== $item['cond'] ) : ?> data-wbc-cond="<?php echo esc_attr( $item['cond'] ); ?>"<?php endif; ?><?php echo $available ? '' : ' hidden disabled'; ?> <?php selected( $available && $value === $item['value'] ); ?>><?php echo esc_html( $item['value'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php break;
					case 'radio': ?>
						<div class="wbc-choices">
							<?php foreach ( $items as $item ) : ?>
								<?php $available = weblock_contact_option_available( $item, $source_values ); ?>
								<label<?php if ( null !== $item['cond'] ) : ?> data-wbc-cond="<?php echo esc_attr( $item['cond'] ); ?>"<?php endif; ?><?php echo $available ? '' : ' hidden'; ?>><input type="radio" name="wbc[<?php echo esc_attr( $name ); ?>]" value="<?php echo esc_attr( $item['value'] ); ?>" <?php checked( $available && $value === $item['value'] ); ?> <?php echo $required ? 'required' : ''; ?><?php echo $available ? '' : ' disabled'; ?>> <?php echo esc_html( $item['value'] ); ?></label>
							<?php endforeach; ?>
						</div>
						<?php break;
					case 'checkbox': ?>
						<div class="wbc-choices">
							<?php foreach ( $items as $item ) : ?>
								<?php $available = weblock_contact_option_available( $item, $source_values ); ?>
								<label<?php if ( null !== $item['cond'] ) : ?> data-wbc-cond="<?php echo esc_attr( $item['cond'] ); ?>"<?php endif; ?><?php echo $available ? '' : ' hidden'; ?>><input type="checkbox" name="wbc[<?php echo esc_attr( $name ); ?>][]" value="<?php echo esc_attr( $item['value'] ); ?>" <?php checked( $available && is_array( $value ) && in_array( $item['value'], $value, true ) ); ?><?php echo $available ? '' : ' disabled'; ?>> <?php echo esc_html( $item['value'] ); ?></label>
							<?php endforeach; ?>
						</div>
						<?php break;
					case 'file': ?>
						<input type="file" id="wbc-<?php echo esc_attr( $form_id . '-' . $name ); ?>" name="wbc_file_<?php echo esc_attr( $name ); ?>" accept=".<?php echo esc_attr( implode( ',.', weblock_contact_allowed_extensions() ) ); ?>" <?php echo $required ? 'required' : ''; ?>>
						<p class="wbc-note"><?php echo esc_html( sprintf( __( '%dMB以下（%s）', 'weblock-contact' ), (int) $settings['max_file_mb'], implode( ' / ', weblock_contact_allowed_extensions() ) ) ); ?></p>
						<?php break;
					case 'consent': ?>
						<label class="wbc-consent"><input type="checkbox" name="wbc[<?php echo esc_attr( $name ); ?>]" value="1" <?php checked( ! empty( $value ) ); ?> required> <?php echo esc_html( $field['label'] ); ?> <span class="wbc-required"><?php esc_html_e( '必須', 'weblock-contact' ); ?></span></label>
						<?php break;
					default: ?>
						<input type="<?php echo esc_attr( in_array( $field['type'], array( 'email', 'tel', 'date' ), true ) ? $field['type'] : 'text' ); ?>"
							id="wbc-<?php echo esc_attr( $form_id . '-' . $name ); ?>"
							name="wbc[<?php echo esc_attr( $name ); ?>]"
							value="<?php echo esc_attr( is_array( $value ) ? '' : $value ); ?>"
							placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
							<?php echo $required ? 'required' : ''; ?>>
				<?php endswitch; ?>
				<?php if ( ! empty( $errors[ $name ] ) ) : ?>
					<p class="wbc-error"><?php echo esc_html( $errors[ $name ] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<?php if ( 'turnstile' === $form_settings['captcha'] && $settings['turnstile_site_key'] ) : ?>
			<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $settings['turnstile_site_key'] ); ?>"></div>
		<?php endif; ?>
		<?php if ( 'recaptcha_v2' === $form_settings['captcha'] && $settings['recaptcha_site_key'] ) : ?>
			<div class="g-recaptcha" data-sitekey="<?php echo esc_attr( $settings['recaptcha_site_key'] ); ?>"></div>
		<?php endif; ?>
		<?php if ( 'recaptcha_v3' === $form_settings['captcha'] && $settings['recaptcha_site_key'] ) : ?>
			<input type="hidden" name="g-recaptcha-response" class="wbc-recaptcha-v3" data-sitekey="<?php echo esc_attr( $settings['recaptcha_site_key'] ); ?>">
		<?php endif; ?>

		<div class="wbc-actions">
			<button type="submit" class="wbc-btn wbc-btn--primary">
				<?php echo esc_html( ! empty( $form_settings['confirm'] ) ? __( '確認画面へ', 'weblock-contact' ) : ( $form_settings['submit_label'] ? $form_settings['submit_label'] : __( '送信する', 'weblock-contact' ) ) ); ?>
			</button>
		</div>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'weblock_contact', 'weblock_contact_shortcode' );
