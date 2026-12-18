<?php
/**
 * Author profile settings (profile screen) + author slug change.
 *
 * Adds a "SESERAGI 著者情報" section to the user profile screen:
 * job title, profile image, SNS URLs and the author slug
 * (user_nicename) used in author archive URLs.
 * Display name / biography / website keep using the WordPress
 * standard fields.
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'seseragi_author_profile_fields' ) ) {
	/**
	 * SNS fields shown on the profile screen.
	 *
	 * @return array<string,array{label:string,placeholder:string,icon:string}>
	 */
	function seseragi_author_profile_fields() {
		return array(
			'seseragi_sns_x'         => array(
				'label'       => __( 'X URL', 'seseragi' ),
				'placeholder' => 'https://x.com/username',
				'icon'        => 'x',
			),
			'seseragi_sns_instagram' => array(
				'label'       => __( 'Instagram URL', 'seseragi' ),
				'placeholder' => 'https://www.instagram.com/username/',
				'icon'        => 'instagram',
			),
			'seseragi_sns_youtube'   => array(
				'label'       => __( 'YouTube URL', 'seseragi' ),
				'placeholder' => 'https://www.youtube.com/@channel',
				'icon'        => 'youtube',
			),
			'seseragi_sns_note'      => array(
				'label'       => __( 'note URL', 'seseragi' ),
				'placeholder' => 'https://note.com/username',
				'icon'        => 'note',
			),
		);
	}
}

if ( ! function_exists( 'seseragi_author_avatar_html' ) ) {
	/**
	 * Author avatar: custom profile image if set, otherwise Gravatar.
	 *
	 * @param int $user_id User ID.
	 * @param int $size    Size in px.
	 * @return string
	 */
	function seseragi_author_avatar_html( $user_id, $size = 96 ) {
		$url = (string) get_user_meta( $user_id, 'seseragi_avatar_url', true );
		if ( '' !== $url ) {
			$user = get_userdata( $user_id );
			$alt  = $user ? $user->display_name : '';
			return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async">';
		}
		return get_avatar( $user_id, $size );
	}
}

if ( ! function_exists( 'seseragi_author_sns_links' ) ) {
	/**
	 * SNS / website links for the author box.
	 *
	 * @param int $user_id User ID.
	 * @return array<string,array{label:string,url:string,icon:string}>
	 */
	function seseragi_author_sns_links( $user_id ) {
		$links = array();
		foreach ( seseragi_author_profile_fields() as $key => $field ) {
			$url = (string) get_user_meta( $user_id, $key, true );
			if ( '' !== $url ) {
				$links[ $key ] = array(
					'label' => $field['label'],
					'url'   => $url,
					'icon'  => $field['icon'],
				);
			}
		}
		$website = (string) get_the_author_meta( 'user_url', $user_id );
		if ( '' !== $website ) {
			$links['website'] = array(
				'label' => __( 'ウェブサイト', 'seseragi' ),
				'url'   => $website,
				'icon'  => 'link',
			);
		}
		/** Filter: seseragi_author_sns_links */
		return apply_filters( 'seseragi_author_sns_links', $links, $user_id );
	}
}

/**
 * Render the SESERAGI section on the profile screen.
 *
 * @param WP_User $user User being edited.
 */
function seseragi_render_author_profile_fields( $user ) {
	if ( ! current_user_can( 'edit_user', $user->ID ) ) {
		return;
	}
	$avatar_url = (string) get_user_meta( $user->ID, 'seseragi_avatar_url', true );
	?>
	<h2><?php esc_html_e( 'SESERAGI 著者情報', 'seseragi' ); ?></h2>
	<p class="description">
		<?php esc_html_e( '記事下の著者情報と著者ページに表示されます。名前は上の「ブログ上の表示名」、紹介文は「プロフィール情報」、サイトURLは「ウェブサイト」欄がそのまま使われます。', 'seseragi' ); ?>
	</p>
	<?php wp_nonce_field( 'seseragi_author_profile', 'seseragi_author_profile_nonce' ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="seseragi_author_slug"><?php esc_html_e( '著者スラッグ', 'seseragi' ); ?></label></th>
			<td class="seseragi-author-field">
				<input type="text" id="seseragi_author_slug" name="seseragi_author_slug" class="regular-text" style="font-size:16px" value="<?php echo esc_attr( $user->user_nicename ); ?>">
				<p class="description">
					<?php
					printf(
						/* translators: %s: author archive URL */
						esc_html__( '著者ページのURLに使われます。現在: %s（変更しても旧URLからは自動でリダイレクトされます）', 'seseragi' ),
						esc_html( get_author_posts_url( $user->ID ) )
					);
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th><label for="seseragi_job_title"><?php esc_html_e( '役職・肩書き', 'seseragi' ); ?></label></th>
			<td class="seseragi-author-field">
				<input type="text" id="seseragi_job_title" name="seseragi_job_title" class="regular-text" style="font-size:16px" value="<?php echo esc_attr( get_user_meta( $user->ID, 'seseragi_job_title', true ) ); ?>" placeholder="<?php esc_attr_e( '例: 編集長 / Webデザイナー', 'seseragi' ); ?>">
			</td>
		</tr>
		<tr>
			<th><label for="seseragi_avatar_url"><?php esc_html_e( 'プロフィール画像', 'seseragi' ); ?></label></th>
			<td class="seseragi-author-field">
				<input type="url" id="seseragi_avatar_url" name="seseragi_avatar_url" class="regular-text" style="font-size:16px" value="<?php echo esc_url( $avatar_url ); ?>" placeholder="https://example.com/avatar.jpg">
				<button type="button" class="button" id="seseragi_avatar_select"><?php esc_html_e( 'メディアから選択', 'seseragi' ); ?></button>
				<button type="button" class="button" id="seseragi_avatar_clear"><?php esc_html_e( 'クリア', 'seseragi' ); ?></button>
				<p>
					<img id="seseragi_avatar_preview" src="<?php echo esc_url( $avatar_url ); ?>" alt="" width="96" height="96" style="border-radius:50%;object-fit:cover;<?php echo '' === $avatar_url ? 'display:none' : ''; ?>">
				</p>
				<p class="description"><?php esc_html_e( '未設定の場合はGravatarが表示されます。正方形の画像がおすすめです。', 'seseragi' ); ?></p>
			</td>
		</tr>
		<?php foreach ( seseragi_author_profile_fields() as $key => $field ) : ?>
		<tr>
			<th><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
			<td class="seseragi-author-field">
				<input type="url" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" class="regular-text" style="font-size:16px" value="<?php echo esc_url( get_user_meta( $user->ID, $key, true ) ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>">
			</td>
		</tr>
		<?php endforeach; ?>
	</table>
	<?php
}
add_action( 'show_user_profile', 'seseragi_render_author_profile_fields' );
add_action( 'edit_user_profile', 'seseragi_render_author_profile_fields' );

/**
 * Media picker JS, only on the profile screens.
 *
 * @param string $hook_suffix Current admin page.
 */
function seseragi_author_profile_admin_assets( $hook_suffix ) {
	if ( 'profile.php' !== $hook_suffix && 'user-edit.php' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_media();
	wp_register_script( 'seseragi-author-profile', false, array(), SESERAGI_VERSION, true );
	wp_enqueue_script( 'seseragi-author-profile' );
	$js = <<<'JS'
(function () {
	var input = document.getElementById('seseragi_avatar_url');
	var preview = document.getElementById('seseragi_avatar_preview');
	var selectBtn = document.getElementById('seseragi_avatar_select');
	var clearBtn = document.getElementById('seseragi_avatar_clear');
	if (!input || !preview || !selectBtn) { return; }
	function syncPreview() {
		if (input.value) {
			preview.src = input.value;
			preview.style.display = '';
		} else {
			preview.removeAttribute('src');
			preview.style.display = 'none';
		}
	}
	var frame = null;
	selectBtn.addEventListener('click', function () {
		if (!window.wp || !wp.media) { return; }
		if (!frame) {
			frame = wp.media({ title: 'プロフィール画像を選択', button: { text: 'この画像を使う' }, multiple: false, library: { type: 'image' } });
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				input.value = attachment.url || '';
				syncPreview();
			});
		}
		frame.open();
	});
	if (clearBtn) {
		clearBtn.addEventListener('click', function () { input.value = ''; syncPreview(); });
	}
	input.addEventListener('change', syncPreview);
})();
JS;
	wp_add_inline_script( 'seseragi-author-profile', $js );
}
add_action( 'admin_enqueue_scripts', 'seseragi_author_profile_admin_assets' );

/**
 * Validate the author slug before the profile is saved.
 *
 * @param WP_Error $errors Errors object.
 * @param bool     $update Whether this is an update.
 * @param stdClass $user   User data being saved.
 */
function seseragi_validate_author_slug( $errors, $update, $user ) {
	if ( ! isset( $_POST['seseragi_author_slug'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified below.
		return;
	}
	if ( ! isset( $_POST['seseragi_author_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seseragi_author_profile_nonce'] ) ), 'seseragi_author_profile' ) ) {
		$errors->add( 'seseragi_author_profile_nonce', __( 'SESERAGI著者情報の保存に失敗しました。画面を再読み込みして、もう一度お試しください。', 'seseragi' ) );
		return;
	}
	$slug = sanitize_title( wp_unslash( $_POST['seseragi_author_slug'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_title applied.
	if ( '' === $slug ) {
		$errors->add( 'seseragi_author_slug_empty', __( '著者スラッグは空にできません。', 'seseragi' ) );
		return;
	}
	if ( ctype_digit( $slug ) ) {
		$errors->add( 'seseragi_author_slug_numeric', __( '著者スラッグに数字だけは使えません。英字を含めてください。', 'seseragi' ) );
		return;
	}
	$user_id  = isset( $user->ID ) ? (int) $user->ID : 0;
	$existing = get_user_by( 'slug', $slug );
	if ( $existing && (int) $existing->ID !== $user_id ) {
		$errors->add( 'seseragi_author_slug_taken', __( 'その著者スラッグは他のユーザーが使用しています。', 'seseragi' ) );
		return;
	}
	// Slugs another author used before are reserved for their redirect.
	$old_owners = get_users(
		array(
			'meta_key'   => 'seseragi_old_nicename', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value' => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'fields'     => 'ID',
			'number'     => 1,
		)
	);
	if ( ! empty( $old_owners ) && (int) $old_owners[0] !== $user_id ) {
		$errors->add( 'seseragi_author_slug_taken_old', __( 'その著者スラッグは他のユーザーが以前使用していたため使えません。', 'seseragi' ) );
	}
}
add_action( 'user_profile_update_errors', 'seseragi_validate_author_slug', 10, 3 );

/**
 * Save author profile fields + slug change.
 *
 * @param int $user_id User ID.
 */
function seseragi_save_author_profile_fields( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	if ( ! isset( $_POST['seseragi_author_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seseragi_author_profile_nonce'] ) ), 'seseragi_author_profile' ) ) {
		return;
	}

	$text_fields = array( 'seseragi_job_title' );
	foreach ( $text_fields as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			if ( '' === $value ) {
				delete_user_meta( $user_id, $key );
			} else {
				update_user_meta( $user_id, $key, $value );
			}
		}
	}

	$url_fields = array_merge( array( 'seseragi_avatar_url' ), array_keys( seseragi_author_profile_fields() ) );
	foreach ( $url_fields as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$value = esc_url_raw( wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw applied.
			if ( '' === $value ) {
				delete_user_meta( $user_id, $key );
			} else {
				update_user_meta( $user_id, $key, $value );
			}
		}
	}

	if ( isset( $_POST['seseragi_author_slug'] ) ) {
		$slug = sanitize_title( wp_unslash( $_POST['seseragi_author_slug'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_title applied.
		$user = get_userdata( $user_id );
		if ( $user && '' !== $slug && ! ctype_digit( $slug ) && $slug !== $user->user_nicename ) {
			$existing = get_user_by( 'slug', $slug );
			if ( ! $existing || (int) $existing->ID === $user_id ) {
				global $wpdb;
				$old_slug = $user->user_nicename;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- user_nicename has no update API.
				$updated = $wpdb->update( $wpdb->users, array( 'user_nicename' => $slug ), array( 'ID' => $user_id ), array( '%s' ), array( '%d' ) );
				if ( false !== $updated ) {
					$old_slugs = get_user_meta( $user_id, 'seseragi_old_nicename' );
					if ( ! in_array( $old_slug, $old_slugs, true ) ) {
						add_user_meta( $user_id, 'seseragi_old_nicename', $old_slug );
					}
					// Changing back to a previous slug: it is current again, not "old".
					delete_user_meta( $user_id, 'seseragi_old_nicename', $slug );
					clean_user_cache( $user_id );
				}
			}
		}
	}
}
add_action( 'personal_options_update', 'seseragi_save_author_profile_fields' );
add_action( 'edit_user_profile_update', 'seseragi_save_author_profile_fields' );

/**
 * Redirect old author URLs to the current slug (301).
 */
function seseragi_redirect_old_author_slug() {
	$author_name = get_query_var( 'author_name' );
	if ( ! is_string( $author_name ) || '' === $author_name ) {
		return;
	}
	$slug = sanitize_title( $author_name );
	if ( get_user_by( 'slug', $slug ) ) {
		return; // Current slug: normal author archive.
	}
	$owners = get_users(
		array(
			'meta_key'   => 'seseragi_old_nicename', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value' => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'fields'     => 'ID',
			'number'     => 1,
		)
	);
	if ( empty( $owners ) ) {
		return;
	}
	$url   = get_author_posts_url( (int) $owners[0] );
	$paged = (int) get_query_var( 'paged' );
	if ( $paged > 1 ) {
		$url = trailingslashit( $url ) . 'page/' . $paged . '/';
	}
	wp_safe_redirect( $url, 301 );
	exit;
}
add_action( 'template_redirect', 'seseragi_redirect_old_author_slug' );
