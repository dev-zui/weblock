<?php
/**
 * KISARAGI author profile settings.
 *
 * ユーザープロフィール画面に「KISARAGI 著者情報」セクションを追加し、
 * 著者スラッグ（user_nicename）・役職・プロフィール文・画像・URL・SNSリンクを
 * 設定できるようにする。表示名は標準欄を使う。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** SNS項目の定義（キー => ラベル / アイコン名 / usermetaキー）。 */
function kisaragi_author_sns_definitions() {
	$definitions = array(
		'x'         => array( 'label' => 'X', 'icon' => 'x', 'meta' => 'ksg_sns_x' ),
		'instagram' => array( 'label' => 'Instagram', 'icon' => 'instagram', 'meta' => 'ksg_sns_instagram' ),
		'tiktok'    => array( 'label' => 'TikTok', 'icon' => 'tiktok', 'meta' => 'ksg_sns_tiktok' ),
		'youtube'   => array( 'label' => 'YouTube', 'icon' => 'youtube', 'meta' => 'ksg_sns_youtube' ),
		'note'      => array( 'label' => 'note', 'icon' => 'note', 'meta' => 'ksg_sns_note' ),
		'github'    => array( 'label' => 'GitHub', 'icon' => 'github', 'meta' => 'ksg_sns_github' ),
	);
	/**
	 * 著者SNS項目の定義一覧を変更する。
	 *
	 * @param array $definitions キー => array( 'label','icon','meta' )。
	 */
	return apply_filters( 'kisaragi_author_sns_definitions', $definitions );
}

/** 著者の役職・肩書き。未設定なら空文字。 */
function kisaragi_author_job_title( $user_id ) {
	$title = trim( (string) get_user_meta( (int) $user_id, 'ksg_job_title', true ) );
	/**
	 * 著者の役職・肩書きを変更する。
	 *
	 * @param string $title   役職・肩書き。
	 * @param int    $user_id ユーザーID。
	 */
	return apply_filters( 'kisaragi_author_job_title', $title, (int) $user_id );
}

/**
 * 著者のSNSリンク一覧（設定済みのみ）。
 *
 * @return array[] label / url / icon を持つ配列のリスト。
 */
function kisaragi_author_sns_links( $user_id ) {
	$links = array();
	foreach ( kisaragi_author_sns_definitions() as $def ) {
		$url = trim( (string) get_user_meta( (int) $user_id, $def['meta'], true ) );
		if ( '' !== $url ) {
			$links[] = array(
				'label' => $def['label'],
				'url'   => $url,
				'icon'  => $def['icon'],
			);
		}
	}
	// ウェブサイトURL（WP標準 user_url）もリンク列・構造化データ sameAs に含める。
	$user = get_userdata( (int) $user_id );
	if ( $user && '' !== trim( (string) $user->user_url ) ) {
		$links[] = array(
			'label' => __( 'ウェブサイト', 'kisaragi' ),
			'url'   => trim( (string) $user->user_url ),
			'icon'  => 'link',
		);
	}
	/**
	 * 著者のSNSリンク一覧（設定済みのみ）を変更する。
	 *
	 * @param array $links   array( array( 'label','url','icon' ) )。
	 * @param int   $user_id ユーザーID。
	 */
	return apply_filters( 'kisaragi_author_sns_links', $links, (int) $user_id );
}

/** 著者SNSアイコンリンク列のHTML。未設定なら空文字。 */
function kisaragi_author_sns_html( $user_id ) {
	$links = kisaragi_author_sns_links( $user_id );
	$html  = '';
	if ( $links ) {
		foreach ( $links as $link ) {
			$html .= '<a href="' . esc_url( $link['url'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $link['label'] ) . '">' . kisaragi_sns_icon( $link['icon'] ) . '</a>';
		}
		$html = '<div class="ksg-sns ksg-author__sns">' . $html . '</div>';
	}
	/**
	 * 著者SNSアイコンリンク列のHTMLを変更する。
	 *
	 * @param string $html    HTML（未設定は空文字）。
	 * @param int    $user_id ユーザーID。
	 * @param array  $links   リンク一覧。
	 */
	return apply_filters( 'kisaragi_author_sns_html', $html, (int) $user_id, $links );
}

/* -------------------------------------------------------------------------
 * プロフィール画面の入力欄
 * ---------------------------------------------------------------------- */

/** プロフィール画面（自分のプロフィール／ユーザー編集）だけメディアとJSを読み込む。 */
function kisaragi_author_profile_assets( $hook ) {
	if ( ! in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'kisaragi-author-profile', KISARAGI_URI . '/assets/js/author-profile.js', array( 'jquery' ), KISARAGI_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'kisaragi_author_profile_assets' );

/** 「KISARAGI 著者情報」セクションをプロフィール画面に追加する。 */
function kisaragi_author_profile_fields( $user ) {
	if ( ! current_user_can( 'edit_user', $user->ID ) ) {
		return;
	}
	$avatar_id  = (int) get_user_meta( $user->ID, 'ksg_avatar_id', true );
	$avatar_url = $avatar_id ? wp_get_attachment_image_url( $avatar_id, array( 96, 96 ) ) : '';
	$author_url = get_author_posts_url( $user->ID );
	?>
	<h2><?php esc_html_e( 'KISARAGI 著者情報', 'kisaragi' ); ?></h2>
	<p class="description"><?php esc_html_e( '記事下の著者ボックスと著者ページに表示される情報です。表示名は上の「ブログ上の表示名」で設定してください。', 'kisaragi' ); ?></p>
	<style>
		.ksg-author-fields input[type="text"],.ksg-author-fields input[type="url"],.ksg-author-fields textarea{font-size:16px}
		.ksg-author-avatar-preview{width:96px;height:96px;border-radius:50%;object-fit:cover;display:block;margin-bottom:8px}
	</style>
	<?php wp_nonce_field( 'ksg_author_profile', 'ksg_author_nonce' ); ?>
	<table class="form-table ksg-author-fields" role="presentation">
		<tr>
			<th><label for="ksg_author_slug"><?php esc_html_e( '著者スラッグ', 'kisaragi' ); ?></label></th>
			<td>
				<input type="text" id="ksg_author_slug" name="ksg_author_slug" class="regular-text" value="<?php echo esc_attr( $user->user_nicename ); ?>" data-ksg-current-slug="<?php echo esc_attr( $user->user_nicename ); ?>" data-ksg-current-url="<?php echo esc_url( $author_url ); ?>">
				<p class="description">
					<?php esc_html_e( '著者ページURLの末尾部分です（半角英数字とハイフン）。変更すると旧URLは新URLへ自動でリダイレクトされます。', 'kisaragi' ); ?><br>
					<?php esc_html_e( '現在の著者URL：', 'kisaragi' ); ?><span id="ksg-author-url-preview"><?php echo esc_html( $author_url ); ?></span>
				</p>
			</td>
		</tr>
		<tr>
			<th><label for="ksg_job_title"><?php esc_html_e( '役職・肩書き', 'kisaragi' ); ?></label></th>
			<td>
				<input type="text" id="ksg_job_title" name="ksg_job_title" class="regular-text" value="<?php echo esc_attr( kisaragi_author_job_title( $user->ID ) ); ?>" placeholder="<?php esc_attr_e( '例：編集長／Webデザイナー', 'kisaragi' ); ?>">
				<p class="description"><?php esc_html_e( '著者名の下に表示されます。空欄なら表示されません。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="ksg_description"><?php esc_html_e( 'プロフィール文', 'kisaragi' ); ?></label></th>
			<td>
				<textarea id="ksg_description" name="ksg_description" class="regular-text" rows="4"><?php echo esc_textarea( $user->description ); ?></textarea>
				<p class="description"><?php esc_html_e( '著者名・役職の下に表示されます。標準の「プロフィール情報」と同期されます。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label><?php esc_html_e( 'プロフィール画像', 'kisaragi' ); ?></label></th>
			<td>
				<img id="ksg-author-avatar-preview" class="ksg-author-avatar-preview" src="<?php echo esc_url( $avatar_url ); ?>" alt=""<?php echo $avatar_url ? '' : ' style="display:none"'; ?>>
				<input type="hidden" id="ksg_avatar_id" name="ksg_avatar_id" value="<?php echo esc_attr( $avatar_id ? $avatar_id : '' ); ?>">
				<button type="button" class="button" id="ksg-author-avatar-select"><?php esc_html_e( 'メディアライブラリから選択', 'kisaragi' ); ?></button>
				<button type="button" class="button" id="ksg-author-avatar-remove"<?php echo $avatar_url ? '' : ' style="display:none"'; ?>><?php esc_html_e( '画像を削除', 'kisaragi' ); ?></button>
				<p class="description"><?php esc_html_e( '著者ボックスやコメントのアバターとして使われます。未設定の場合はGravatarが表示されます。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="ksg_user_url"><?php esc_html_e( 'URL（ウェブサイト）', 'kisaragi' ); ?></label></th>
			<td>
				<input type="url" id="ksg_user_url" name="ksg_user_url" class="regular-text" value="<?php echo esc_url( $user->user_url ); ?>" placeholder="https://">
				<p class="description"><?php esc_html_e( '著者ボックスにリンクアイコンとして表示されます。標準の「サイト」と同期されます。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<?php foreach ( kisaragi_author_sns_definitions() as $def ) : ?>
			<tr>
				<th><label for="<?php echo esc_attr( $def['meta'] ); ?>"><?php echo esc_html( $def['label'] ); ?></label></th>
				<td>
					<input type="url" id="<?php echo esc_attr( $def['meta'] ); ?>" name="<?php echo esc_attr( $def['meta'] ); ?>" class="regular-text" value="<?php echo esc_url( get_user_meta( $user->ID, $def['meta'], true ) ); ?>" placeholder="https://">
				</td>
			</tr>
		<?php endforeach; ?>
	</table>
	<?php
}
add_action( 'show_user_profile', 'kisaragi_author_profile_fields' );
add_action( 'edit_user_profile', 'kisaragi_author_profile_fields' );

/* -------------------------------------------------------------------------
 * 保存
 * ---------------------------------------------------------------------- */

/**
 * 著者スラッグの検証。問題なければ空文字、あればエラーメッセージを返す。
 *
 * @param string $slug    sanitize_title 済みスラッグ。
 * @param int    $user_id 対象ユーザーID。
 */
function kisaragi_author_slug_error( $slug, $user_id ) {
	if ( '' === $slug ) {
		return __( '著者スラッグは空にできません。', 'kisaragi' );
	}
	if ( ctype_digit( $slug ) ) {
		return __( '著者スラッグは数字のみにできません。', 'kisaragi' );
	}
	$by_slug = get_user_by( 'slug', $slug );
	if ( $by_slug && (int) $by_slug->ID !== (int) $user_id ) {
		return __( 'その著者スラッグは他のユーザーが使用しています。', 'kisaragi' );
	}
	$by_login = get_user_by( 'login', $slug );
	if ( $by_login && (int) $by_login->ID !== (int) $user_id ) {
		return __( 'その著者スラッグは他のユーザーが使用しています。', 'kisaragi' );
	}
	return '';
}

/** スラッグ変更エラーを次の管理画面表示で通知する。 */
function kisaragi_author_slug_error_notice() {
	$key     = 'ksg_author_slug_error_' . get_current_user_id();
	$message = get_transient( $key );
	if ( $message ) {
		delete_transient( $key );
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'kisaragi_author_slug_error_notice' );

/** プロフィール保存時に著者情報を保存する。 */
function kisaragi_author_profile_save( $user_id ) {
	if ( ! isset( $_POST['ksg_author_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ksg_author_nonce'] ) ), 'ksg_author_profile' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}

	// 役職・肩書き。
	if ( isset( $_POST['ksg_job_title'] ) ) {
		$job_title = sanitize_text_field( wp_unslash( $_POST['ksg_job_title'] ) );
		if ( '' === $job_title ) {
			delete_user_meta( $user_id, 'ksg_job_title' );
		} else {
			update_user_meta( $user_id, 'ksg_job_title', $job_title );
		}
	}

	// プロフィール画像（attachment ID）。
	if ( isset( $_POST['ksg_avatar_id'] ) ) {
		$avatar_id = absint( $_POST['ksg_avatar_id'] );
		if ( $avatar_id && 'attachment' === get_post_type( $avatar_id ) && wp_attachment_is_image( $avatar_id ) ) {
			update_user_meta( $user_id, 'ksg_avatar_id', $avatar_id );
		} else {
			delete_user_meta( $user_id, 'ksg_avatar_id' );
		}
	}

	// プロフィール文（WP標準 description と同期。このセクションの値を正とする）。
	if ( isset( $_POST['ksg_description'] ) ) {
		$description = sanitize_textarea_field( wp_unslash( $_POST['ksg_description'] ) );
		// personal_options_update はWP標準保存より前に発火するため、
		// 標準欄のPOST値も書き換えて後段の保存で上書きされないようにする。
		$_POST['description'] = $description;
		update_user_meta( $user_id, 'description', $description );
	}

	// URL（WP標準 user_url と同期。このセクションの値を正とする）。
	if ( isset( $_POST['ksg_user_url'] ) ) {
		$user_url = esc_url_raw( trim( (string) wp_unslash( $_POST['ksg_user_url'] ) ) );
		$_POST['url'] = $user_url;
		wp_update_user( array( 'ID' => $user_id, 'user_url' => $user_url ) );
	}

	// SNSリンク。
	foreach ( kisaragi_author_sns_definitions() as $def ) {
		if ( ! isset( $_POST[ $def['meta'] ] ) ) {
			continue;
		}
		$url = esc_url_raw( trim( (string) wp_unslash( $_POST[ $def['meta'] ] ) ) );
		if ( '' === $url ) {
			delete_user_meta( $user_id, $def['meta'] );
		} else {
			update_user_meta( $user_id, $def['meta'], $url );
		}
	}

	// 著者スラッグ（本人、または edit_users 権限者のみ変更可）。
	if ( ! isset( $_POST['ksg_author_slug'] ) ) {
		return;
	}
	if ( get_current_user_id() !== (int) $user_id && ! current_user_can( 'edit_users' ) ) {
		return;
	}
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}
	$new_slug = sanitize_title( wp_unslash( $_POST['ksg_author_slug'] ) );
	if ( $new_slug === $user->user_nicename ) {
		return;
	}
	$error = kisaragi_author_slug_error( $new_slug, $user_id );
	if ( '' !== $error ) {
		set_transient( 'ksg_author_slug_error_' . get_current_user_id(), $error, MINUTE_IN_SECONDS );
		return;
	}

	$old_slug = $user->user_nicename;
	global $wpdb;
	// user_nicename は wp_update_user では変更できないため直接更新する。
	$updated = $wpdb->update( $wpdb->users, array( 'user_nicename' => $new_slug ), array( 'ID' => $user_id ) );
	if ( false === $updated ) {
		set_transient( 'ksg_author_slug_error_' . get_current_user_id(), __( '著者スラッグの変更に失敗しました。', 'kisaragi' ), MINUTE_IN_SECONDS );
		return;
	}

	// 旧スラッグを記録し、旧URLからリダイレクトできるようにする。
	$old_slugs = get_user_meta( $user_id, 'ksg_old_nicenames', true );
	$old_slugs = is_array( $old_slugs ) ? $old_slugs : array();
	$old_slugs[] = $old_slug;
	// 現在のスラッグに戻した場合は旧一覧から外す。
	$old_slugs = array_values( array_unique( array_diff( $old_slugs, array( $new_slug ) ) ) );
	update_user_meta( $user_id, 'ksg_old_nicenames', $old_slugs );

	clean_user_cache( $user_id );
}
add_action( 'personal_options_update', 'kisaragi_author_profile_save' );
add_action( 'edit_user_profile_update', 'kisaragi_author_profile_save' );

/* -------------------------------------------------------------------------
 * 旧著者URLのリダイレクト
 * ---------------------------------------------------------------------- */

/** リクエストURLから著者スラッグ候補を取り出す。無ければ空文字。 */
function kisaragi_author_requested_slug() {
	$author_name = get_query_var( 'author_name' );
	if ( $author_name ) {
		return sanitize_title( $author_name );
	}
	global $wp_rewrite;
	$base = ( $wp_rewrite && $wp_rewrite->author_base ) ? $wp_rewrite->author_base : 'author';
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $path, PHP_URL_PATH );
	if ( preg_match( '#/' . preg_quote( $base, '#' ) . '/([^/]+)/?$#', $path, $matches ) ) {
		return sanitize_title( urldecode( $matches[1] ) );
	}
	return '';
}

/** 旧スラッグが記録されているユーザーIDを返す。無ければ0。 */
function kisaragi_author_id_by_old_slug( $slug ) {
	if ( '' === $slug ) {
		return 0;
	}
	global $wpdb;
	// シリアライズ済み配列内の "slug" を候補として絞り込み、PHP側で厳密に照合する。
	$like    = '%' . $wpdb->esc_like( '"' . $slug . '"' ) . '%';
	$user_ids = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'ksg_old_nicenames' AND meta_value LIKE %s", $like ) );
	foreach ( (array) $user_ids as $candidate_id ) {
		$old_slugs = get_user_meta( (int) $candidate_id, 'ksg_old_nicenames', true );
		if ( is_array( $old_slugs ) && in_array( $slug, $old_slugs, true ) ) {
			return (int) $candidate_id;
		}
	}
	return 0;
}

/** 旧著者URL（404）から現在の著者URLへ301リダイレクトする。 */
function kisaragi_author_old_slug_redirect() {
	if ( ! is_404() ) {
		return;
	}
	$slug = kisaragi_author_requested_slug();
	if ( '' === $slug || get_user_by( 'slug', $slug ) ) {
		return;
	}
	$user_id = kisaragi_author_id_by_old_slug( $slug );
	if ( $user_id ) {
		wp_safe_redirect( get_author_posts_url( $user_id ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'kisaragi_author_old_slug_redirect' );

/* -------------------------------------------------------------------------
 * アバター差し替え
 * ---------------------------------------------------------------------- */

/** get_avatar の対象からユーザーIDを解決する。解決できなければ0。 */
function kisaragi_avatar_user_id( $id_or_email ) {
	if ( is_numeric( $id_or_email ) ) {
		return (int) $id_or_email;
	}
	if ( $id_or_email instanceof WP_User ) {
		return (int) $id_or_email->ID;
	}
	if ( $id_or_email instanceof WP_Post ) {
		return (int) $id_or_email->post_author;
	}
	if ( $id_or_email instanceof WP_Comment ) {
		return (int) $id_or_email->user_id;
	}
	if ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
		return $user ? (int) $user->ID : 0;
	}
	return 0;
}

/** プロフィール画像が設定されていればアバターとして使う。 */
function kisaragi_author_avatar_data( $args, $id_or_email ) {
	$user_id = kisaragi_avatar_user_id( $id_or_email );
	if ( ! $user_id ) {
		return $args;
	}
	$avatar_id = (int) get_user_meta( $user_id, 'ksg_avatar_id', true );
	if ( ! $avatar_id ) {
		return $args;
	}
	$size = isset( $args['size'] ) ? $args['size'] : 96;
	$src  = wp_get_attachment_image_src( $avatar_id, is_numeric( $size ) ? array( (int) $size, (int) $size ) : $size );
	if ( ! $src ) {
		return $args;
	}
	$args['url']          = $src[0];
	$args['found_avatar'] = true;
	if ( ! empty( $src[1] ) ) {
		$args['width'] = $src[1];
	}
	if ( ! empty( $src[2] ) ) {
		$args['height'] = $src[2];
	}
	return $args;
}
add_filter( 'pre_get_avatar_data', 'kisaragi_author_avatar_data', 10, 2 );

/**
 * 著者アーカイブに対象投稿タイプを広げる。
 * WP標準は post のみのため、お知らせ（ksg_news）や著者対応の公開カスタム投稿タイプ
 * しか書いていない著者は「記事なし」になってしまう。
 */
function kisaragi_author_archive_post_types( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_author() ) {
		return;
	}
	$types = array( 'post' );
	foreach ( get_post_types( array( 'public' => true, 'publicly_queryable' => true ), 'names' ) as $type ) {
		if ( in_array( $type, array( 'post', 'page', 'attachment' ), true ) ) {
			continue;
		}
		// 著者サポート未宣言の公開カスタム投稿タイプ（マニュアル等）も拾う。
		$types[] = $type;
	}
	/**
	 * 著者アーカイブの対象投稿タイプ一覧を変更する。
	 *
	 * @param array    $types 投稿タイプ名一覧。
	 * @param WP_Query $query クエリ。
	 */
	$query->set( 'post_type', apply_filters( 'kisaragi_author_archive_post_types', $types, $query ) );
}
add_action( 'pre_get_posts', 'kisaragi_author_archive_post_types' );
