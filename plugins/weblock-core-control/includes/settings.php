<?php
/**
 * Settings: defaults, save handler (with collision validation), admin page.
 *
 * Everything defaults to OFF / unset, i.e. stock WordPress behaviour.
 * Saving is handled by our own admin-post handler (not options.php) so a
 * permalink collision can block the save entirely with an alert.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Toggle definitions: key => [ label, description ].
 *
 * @return array<string,array{0:string,1:string}>
 */
function weblock_core_control_toggle_definitions() {
	return array(
		'disable_emoji'            => array( __( '絵文字スクリプト / CSSを停止', 'weblock-core-control' ), __( 'wp-emoji のスクリプトとスタイル、絵文字変換を停止します。', 'weblock-core-control' ) ),
		'disable_oembed'           => array( __( 'oEmbedを停止', 'weblock-core-control' ), __( 'oEmbedの検出リンク・ホスト用スクリプト（wp-embed）を停止します。', 'weblock-core-control' ) ),
		'remove_rest_link'         => array( __( 'REST APIリンクを削除', 'weblock-core-control' ), __( 'head内のREST API検出リンク（rel="https://api.w.org/"）を削除します。REST API自体は止まりません。', 'weblock-core-control' ) ),
		'remove_rsd'               => array( __( 'RSDリンクを削除', 'weblock-core-control' ), __( 'head内のRSD（Really Simple Discovery）リンクを削除します。', 'weblock-core-control' ) ),
		'remove_wlwmanifest'       => array( __( 'wlwmanifestリンクを削除', 'weblock-core-control' ), __( 'head内のWindows Live Writer用マニフェストリンクを削除します。', 'weblock-core-control' ) ),
		'remove_generator'         => array( __( 'generatorタグを削除', 'weblock-core-control' ), __( 'WordPressバージョンを示すgeneratorメタタグを削除します。', 'weblock-core-control' ) ),
		'remove_feed_links'        => array( __( 'フィードリンクを削除', 'weblock-core-control' ), __( 'head内のRSSフィード検出リンクを削除します。フィード自体は止まりません。', 'weblock-core-control' ) ),
		'disable_jquery_migrate'   => array( __( 'jQuery Migrateを停止', 'weblock-core-control' ), __( 'フロントでjQuery Migrateを読み込まないようにします。古いテーマ・プラグインでは表示が崩れる場合があります。', 'weblock-core-control' ) ),
		'disable_block_library_css' => array( __( 'ブロックライブラリCSSを停止', 'weblock-core-control' ), __( 'wp-block-library / wp-block-library-theme のCSSをフロントで読み込まないようにします。ブロックの見た目が崩れる場合があります。', 'weblock-core-control' ) ),
		'disable_global_styles'    => array( __( 'グローバルスタイルを停止', 'weblock-core-control' ), __( 'theme.json由来のグローバルスタイル（global-styles）の出力を停止します。', 'weblock-core-control' ) ),
		'disable_duotone'          => array( __( 'Duotone SVGフィルターを停止', 'weblock-core-control' ), __( 'body直後に出力されるDuotone用SVGフィルター定義を停止します。', 'weblock-core-control' ) ),
		'disable_xmlrpc'           => array( __( 'XML-RPCを無効化', 'weblock-core-control' ), __( 'XML-RPCを無効化します。外部アプリからの投稿やJetpack等が使えなくなります。', 'weblock-core-control' ) ),
		'disable_self_pingback'    => array( __( 'セルフピンバックを停止', 'weblock-core-control' ), __( '自サイト内リンクへのピンバック送信を停止します。', 'weblock-core-control' ) ),
		'disable_date_archive'     => array( __( '日付アーカイブを404にする', 'weblock-core-control' ), __( '年・月・日アーカイブページを404にします。', 'weblock-core-control' ) ),
		'disable_author_archive'   => array( __( '著者アーカイブを404にする', 'weblock-core-control' ), __( '著者アーカイブページを404にします。', 'weblock-core-control' ) ),
		'disable_search'           => array( __( '検索結果ページを404にする', 'weblock-core-control' ), __( 'サイト内検索の結果ページ（?s=）を404にします。', 'weblock-core-control' ) ),
		'disable_attachment_page'  => array( __( '添付ファイルページを404にする', 'weblock-core-control' ), __( 'メディアの添付ファイルページを404にします。', 'weblock-core-control' ) ),
		'disable_category_archive' => array( __( 'カテゴリーアーカイブを404にする', 'weblock-core-control' ), __( 'カテゴリーアーカイブページを404にします。', 'weblock-core-control' ) ),
		'disable_tag_archive'      => array( __( 'タグアーカイブを404にする', 'weblock-core-control' ), __( 'タグアーカイブページを404にします。', 'weblock-core-control' ) ),
		'remove_category_base'     => array( __( 'カテゴリーベース（/category/）を除去', 'weblock-core-control' ), __( 'カテゴリーURLから /category/ を取り除きます（旧URLは301リダイレクト）。下のタクソノミーURL設定でカテゴリーを指定している場合はそちらが優先されます。', 'weblock-core-control' ) ),
	);
}

/**
 * Default settings: everything off / unset.
 *
 * @return array
 */
function weblock_core_control_default_settings() {
	$defaults = array();
	foreach ( array_keys( weblock_core_control_toggle_definitions() ) as $key ) {
		$defaults[ $key ] = 0;
	}
	$defaults['revisions_limit']   = ''; // '' = WordPress default, 0 = disabled, -1 = unlimited, n = keep n.
	$defaults['autosave_interval'] = ''; // '' = default (60s), otherwise seconds.
	$defaults['heartbeat']         = ''; // '' = default, 'disable', or seconds.
	$defaults['permalink']         = array(); // post_type => [ 'structure' => 'news/%category%/%postname%/', 'taxonomy' => 'news-cat' ]
	$defaults['taxonomy_base']     = array(); // taxonomy => [ 'set' => 1, 'base' => '' ] (base may be empty string)
	return $defaults;
}

/**
 * Saved settings merged with defaults.
 *
 * @return array
 */
function weblock_core_control_settings() {
	$saved = get_option( 'weblock_core_control_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( weblock_core_control_default_settings(), $saved );
}

/**
 * Post types offered for permalink customisation.
 *
 * @return WP_Post_Type[]
 */
function weblock_core_control_post_types() {
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'], $types['page'] ); // Pages keep hierarchy URLs.
	return $types;
}

/**
 * Taxonomies offered for URL-base customisation.
 *
 * @return WP_Taxonomy[]
 */
function weblock_core_control_taxonomies() {
	$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
	unset( $taxonomies['post_format'] );
	foreach ( $taxonomies as $name => $taxonomy ) {
		if ( empty( $taxonomy->rewrite ) ) {
			unset( $taxonomies[ $name ] );
		}
	}
	return $taxonomies;
}

/**
 * Normalise a permalink structure / base path.
 * Static segments are slugified, %tags% are kept as-is.
 *
 * @param string $raw Raw input.
 * @return string Normalised path without leading/trailing slash ('' allowed).
 */
function weblock_core_control_normalize_path( $raw ) {
	$raw   = trim( (string) $raw );
	$raw   = trim( $raw, '/' );
	if ( '' === $raw ) {
		return '';
	}
	$segments = array();
	foreach ( explode( '/', $raw ) as $segment ) {
		$segment = trim( $segment );
		if ( '' === $segment ) {
			continue;
		}
		if ( preg_match( '/^%[a-z_]+%$/', $segment ) ) {
			$segments[] = $segment;
		} else {
			$segments[] = sanitize_title( $segment );
		}
	}
	return implode( '/', $segments );
}

/**
 * Validate one permalink structure.
 *
 * @param string $post_type Post type name.
 * @param string $structure Normalised structure.
 * @param string $taxonomy  Taxonomy chosen for %category%.
 * @return string[] Error messages (empty = valid).
 */
function weblock_core_control_validate_structure( $post_type, $structure, $taxonomy ) {
	$errors  = array();
	$allowed = array( '%postname%', '%post_id%', '%category%', '%year%', '%monthnum%', '%day%' );
	preg_match_all( '/%[a-z_]+%/', $structure, $matches );
	$tags = $matches[0];
	foreach ( $tags as $tag ) {
		if ( ! in_array( $tag, $allowed, true ) ) {
			/* translators: %s: unknown tag. */
			$errors[] = sprintf( __( '使えないタグ %s が含まれています。使えるタグは %%postname%% %%post_id%% %%category%% %%year%% %%monthnum%% %%day%% です。', 'weblock-core-control' ), $tag );
		}
	}
	if ( count( $tags ) !== count( array_unique( $tags ) ) ) {
		$errors[] = __( '同じタグを2回以上使うことはできません。', 'weblock-core-control' );
	}
	if ( ! in_array( '%postname%', $tags, true ) && ! in_array( '%post_id%', $tags, true ) ) {
		$errors[] = __( 'URL構造には %postname% か %post_id% が必要です。', 'weblock-core-control' );
	}
	if ( in_array( '%category%', $tags, true ) ) {
		if ( '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			$errors[] = __( '%category% を使う場合は、対応するタクソノミーを選択してください。', 'weblock-core-control' );
		} elseif ( ! is_object_in_taxonomy( $post_type, $taxonomy ) ) {
			$errors[] = __( '選択したタクソノミーはこの投稿タイプに紐づいていません。', 'weblock-core-control' );
		}
	}
	return $errors;
}

/**
 * Parse + validate the submitted settings form.
 *
 * @param array $in Raw $_POST['wbcc'].
 * @return array{0:array,1:string[]} [ settings, errors ]
 */
function weblock_core_control_parse_submission( $in ) {
	$in       = is_array( $in ) ? $in : array();
	$settings = weblock_core_control_default_settings();
	$errors   = array();

	foreach ( array_keys( weblock_core_control_toggle_definitions() ) as $key ) {
		$settings[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
	}

	$revisions = isset( $in['revisions_limit'] ) ? trim( (string) $in['revisions_limit'] ) : '';
	$settings['revisions_limit'] = ( '' === $revisions ) ? '' : (string) max( -1, (int) $revisions );

	$autosave = isset( $in['autosave_interval'] ) ? trim( (string) $in['autosave_interval'] ) : '';
	$settings['autosave_interval'] = ( '' === $autosave ) ? '' : (string) max( 10, (int) $autosave );

	$heartbeat = isset( $in['heartbeat'] ) ? trim( (string) $in['heartbeat'] ) : '';
	if ( 'disable' === $heartbeat ) {
		$settings['heartbeat'] = 'disable';
	} elseif ( '' === $heartbeat ) {
		$settings['heartbeat'] = '';
	} else {
		$settings['heartbeat'] = (string) max( 15, (int) $heartbeat );
	}

	$settings['permalink'] = array();
	if ( ! empty( $in['permalink'] ) && is_array( $in['permalink'] ) ) {
		foreach ( $in['permalink'] as $post_type => $row ) {
			$post_type = sanitize_key( $post_type );
			if ( ! post_type_exists( $post_type ) || ! is_array( $row ) ) {
				continue;
			}
			$structure = weblock_core_control_normalize_path( $row['structure'] ?? '' );
			if ( '' === $structure ) {
				continue; // Empty = stock WordPress URL.
			}
			$taxonomy = isset( $row['taxonomy'] ) ? sanitize_key( $row['taxonomy'] ) : '';
			$type_obj = get_post_type_object( $post_type );
			foreach ( weblock_core_control_validate_structure( $post_type, $structure, $taxonomy ) as $error ) {
				$errors[] = sprintf( '[%s] %s', $type_obj ? $type_obj->labels->singular_name : $post_type, $error );
			}
			$settings['permalink'][ $post_type ] = array(
				'structure' => $structure,
				'taxonomy'  => $taxonomy,
			);
		}
	}

	$settings['taxonomy_base'] = array();
	if ( ! empty( $in['taxonomy_base'] ) && is_array( $in['taxonomy_base'] ) ) {
		foreach ( $in['taxonomy_base'] as $taxonomy => $row ) {
			$taxonomy = sanitize_key( $taxonomy );
			if ( ! taxonomy_exists( $taxonomy ) || ! is_array( $row ) || empty( $row['set'] ) ) {
				continue;
			}
			$settings['taxonomy_base'][ $taxonomy ] = array(
				'set'  => 1,
				'base' => weblock_core_control_normalize_path( $row['base'] ?? '' ),
			);
		}
	}

	return array( $settings, $errors );
}

/**
 * Save handler. Blocks the save (with alerts) when validation or the
 * collision check fails; otherwise stores, keeps the previous permalink
 * config for 301 redirects, and forces rewrite-rule regeneration.
 */
function weblock_core_control_save_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-core-control' ) );
	}
	check_admin_referer( 'wbcc_save_settings' );

	$in = isset( $_POST['wbcc'] ) && is_array( $_POST['wbcc'] ) ? wp_unslash( $_POST['wbcc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in parse.
	list( $settings, $errors ) = weblock_core_control_parse_submission( $in );

	if ( empty( $errors ) ) {
		$errors = weblock_core_control_collision_check_config( $settings );
	}

	$redirect = admin_url( 'admin.php?page=weblock-core-control' );
	if ( ! empty( $errors ) ) {
		set_transient( 'wbcc_errors_' . get_current_user_id(), $errors, 120 );
		set_transient( 'wbcc_old_input_' . get_current_user_id(), $settings, 120 );
		wp_safe_redirect( add_query_arg( 'wbcc_error', '1', $redirect ) );
		exit;
	}

	$old = weblock_core_control_settings();
	$old_permalink = array(
		'permalink'            => $old['permalink'],
		'taxonomy_base'        => $old['taxonomy_base'],
		'remove_category_base' => $old['remove_category_base'],
	);
	$new_permalink = array(
		'permalink'            => $settings['permalink'],
		'taxonomy_base'        => $settings['taxonomy_base'],
		'remove_category_base' => $settings['remove_category_base'],
	);
	if ( $old_permalink !== $new_permalink ) {
		$history = get_option( 'weblock_core_control_permalink_history', array() );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		array_unshift( $history, $old_permalink );
		update_option( 'weblock_core_control_permalink_history', array_slice( $history, 0, 10 ) );
	}

	update_option( 'weblock_core_control_settings', $settings );
	// Regenerate rewrite rules on the next request with the new settings
	// (flushing in this request would keep rules registered from the old ones).
	delete_option( 'rewrite_rules' );

	wp_safe_redirect( add_query_arg( 'wbcc_saved', '1', $redirect ) );
	exit;
}
add_action( 'admin_post_wbcc_save_settings', 'weblock_core_control_save_settings' );

function weblock_core_control_admin_menu() {
	add_menu_page(
		__( 'WeBlock Core Control', 'weblock-core-control' ),
		__( 'Core Control', 'weblock-core-control' ),
		'manage_options',
		'weblock-core-control',
		'weblock_core_control_settings_page',
		'dashicons-admin-settings',
		59
	);
}
add_action( 'admin_menu', 'weblock_core_control_admin_menu' );

function weblock_core_control_admin_assets( $hook ) {
	if ( 'toplevel_page_weblock-core-control' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'weblock-admin-ui', WEBLOCK_CORE_CONTROL_URL . 'assets/css/admin-ui.css', array(), WEBLOCK_CORE_CONTROL_VERSION );
	wp_enqueue_style( 'weblock-core-control-admin', WEBLOCK_CORE_CONTROL_URL . 'assets/css/admin.css', array( 'weblock-admin-ui' ), WEBLOCK_CORE_CONTROL_VERSION );
	wp_enqueue_script( 'weblock-core-control-admin', WEBLOCK_CORE_CONTROL_URL . 'assets/js/admin.js', array(), WEBLOCK_CORE_CONTROL_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'weblock_core_control_admin_assets' );

/**
 * Sample values for URL previews.
 *
 * @param string $post_type Post type name.
 * @return array{postname:string,post_id:string,category:string,year:string,monthnum:string,day:string}
 */
function weblock_core_control_preview_sample( $post_type ) {
	$sample = array(
		'postname' => 'sample-post',
		'post_id'  => '123',
		'category' => 'update',
		'year'     => gmdate( 'Y' ),
		'monthnum' => gmdate( 'm' ),
		'day'      => gmdate( 'd' ),
	);
	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
		)
	);
	if ( $posts ) {
		$post               = $posts[0];
		$sample['postname'] = $post->post_name;
		$sample['post_id']  = (string) $post->ID;
		$sample['year']     = get_post_time( 'Y', false, $post );
		$sample['monthnum'] = get_post_time( 'm', false, $post );
		$sample['day']      = get_post_time( 'd', false, $post );
	}
	return $sample;
}

/**
 * Render one toggle row.
 *
 * @param string $key     Setting key.
 * @param array  $s       Current settings.
 * @param array  $def     [ label, description ].
 */
function weblock_core_control_toggle_row( $key, $s, $def ) {
	?>
	<tr>
		<th><?php echo esc_html( $def[0] ); ?></th>
		<td>
			<label class="wb-ui-toggle"><input type="checkbox" name="wbcc[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $s[ $key ] ) ); ?>> <span><?php esc_html_e( '有効にする', 'weblock-core-control' ); ?></span></label>
			<p class="description"><?php echo esc_html( $def[1] ); ?></p>
		</td>
	</tr>
	<?php
}

function weblock_core_control_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s      = weblock_core_control_settings();
	$errors = get_transient( 'wbcc_errors_' . get_current_user_id() );
	$old    = get_transient( 'wbcc_old_input_' . get_current_user_id() );
	if ( is_array( $old ) ) {
		$s = array_merge( $s, $old );
		delete_transient( 'wbcc_old_input_' . get_current_user_id() );
	}
	if ( $errors ) {
		delete_transient( 'wbcc_errors_' . get_current_user_id() );
	}

	$defs       = weblock_core_control_toggle_definitions();
	$speed_keys = array( 'disable_emoji', 'disable_oembed', 'remove_rest_link', 'remove_rsd', 'remove_wlwmanifest', 'remove_generator', 'remove_feed_links', 'disable_jquery_migrate', 'disable_block_library_css', 'disable_global_styles', 'disable_duotone' );
	$other_keys = array( 'disable_xmlrpc', 'disable_self_pingback' );
	$archive_keys = array( 'disable_date_archive', 'disable_author_archive', 'disable_search', 'disable_attachment_page', 'disable_category_archive', 'disable_tag_archive' );

	$post_types = weblock_core_control_post_types();
	$taxonomies = weblock_core_control_taxonomies();
	$home_path  = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	?>
	<div class="wrap wb-ui wbcc-admin">
		<div class="wb-ui-header">
			<div class="wb-ui-topbar">
				<div class="wb-ui-brand">
					<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_CORE_CONTROL_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_CORE_CONTROL_VERSION ); ?>" alt="WeBlock">
					<span class="wb-ui-brand__sep"></span>
					<span class="wb-ui-brand__name">Core Control</span>
					<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_CORE_CONTROL_VERSION ); ?></span>
				</div>
			</div>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1><?php esc_html_e( 'コア機能・パーマリンク設定', 'weblock-core-control' ); ?></h1>
					<p class="wb-ui-header__desc"><?php esc_html_e( 'WordPressコア機能の停止と、投稿タイプごとのパーマリンク自由化ができます。初期状態では何も変更しません。', 'weblock-core-control' ); ?></p>
				</div>
			</div>
		</div>
		<hr class="wp-header-end">

		<?php if ( ! empty( $_GET['wbcc_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( '設定を保存しました。', 'weblock-core-control' ); ?></p></div>
		<?php endif; ?>
		<?php if ( is_array( $errors ) && $errors ) : ?>
			<div class="notice notice-error">
				<p><strong><?php esc_html_e( '保存できませんでした。以下を確認してください。', 'weblock-core-control' ); ?></strong></p>
				<ul class="wbcc-error-list">
					<?php foreach ( $errors as $error ) : ?>
						<li><?php echo esc_html( $error ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wbcc_save_settings">
			<?php wp_nonce_field( 'wbcc_save_settings' ); ?>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '高速化・不要な出力の停止', 'weblock-core-control' ); ?></h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( 'すべてオフがWordPress標準の動作です。', 'weblock-core-control' ); ?></p>
				</div>
				<table class="form-table" role="presentation">
					<?php foreach ( $speed_keys as $key ) { weblock_core_control_toggle_row( $key, $s, $defs[ $key ] ); } ?>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'セキュリティ・その他', 'weblock-core-control' ); ?></h2>
				</div>
				<table class="form-table" role="presentation">
					<?php foreach ( $other_keys as $key ) { weblock_core_control_toggle_row( $key, $s, $defs[ $key ] ); } ?>
					<tr>
						<th><?php esc_html_e( 'リビジョン数の制限', 'weblock-core-control' ); ?></th>
						<td>
							<input type="number" min="-1" name="wbcc[revisions_limit]" value="<?php echo esc_attr( $s['revisions_limit'] ); ?>" placeholder="<?php esc_attr_e( '標準', 'weblock-core-control' ); ?>">
							<p class="description"><?php esc_html_e( '空欄 = WordPress標準、0 = リビジョンを保存しない、-1 = 無制限、数値 = その件数まで保持。wp-config.phpでWP_POST_REVISIONSを定義している場合はそちらが優先されます。', 'weblock-core-control' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( '自動保存の間隔（秒）', 'weblock-core-control' ); ?></th>
						<td>
							<input type="number" min="10" name="wbcc[autosave_interval]" value="<?php echo esc_attr( $s['autosave_interval'] ); ?>" placeholder="60">
							<p class="description"><?php esc_html_e( '空欄 = 標準（60秒）。wp-config.phpでAUTOSAVE_INTERVALを定義している場合はそちらが優先されます。', 'weblock-core-control' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'ハートビート制御', 'weblock-core-control' ); ?></th>
						<td>
							<input type="text" name="wbcc[heartbeat]" value="<?php echo esc_attr( $s['heartbeat'] ); ?>" placeholder="<?php esc_attr_e( '標準 / disable / 秒数', 'weblock-core-control' ); ?>">
							<p class="description"><?php esc_html_e( '空欄 = 標準、disable = ハートビート停止、数値 = 間隔（秒、最小15秒）。停止すると編集中の自動保存・ロック通知が効かなくなります。', 'weblock-core-control' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'アーカイブページの無効化', 'weblock-core-control' ); ?></h2>
				</div>
				<table class="form-table" role="presentation">
					<?php foreach ( $archive_keys as $key ) { weblock_core_control_toggle_row( $key, $s, $defs[ $key ] ); } ?>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'パーマリンク自由化（投稿タイプ）', 'weblock-core-control' ); ?></h2>
					<p class="wb-ui-card__desc">
						<?php esc_html_e( '投稿タイプごとにURL構造を設定できます。空欄にするとWordPress標準のURLに戻ります。使えるタグ: %postname% %post_id% %category% %year% %monthnum% %day%。例: news/%category%/%postname%/ と設定すると記事URLは /news/カテゴリー/記事/ になります。変更前のURLからは301リダイレクトされます。', 'weblock-core-control' ); ?>
					</p>
					<p class="wb-ui-card__desc">
						<?php esc_html_e( '注意: URLが変わるため、設定前に必ず確認してください。カテゴリー名と投稿・固定ページのスラッグが同じ階層で衝突する場合は、アラートが出て保存できません。', 'weblock-core-control' ); ?>
					</p>
				</div>
				<table class="form-table" role="presentation">
					<?php foreach ( $post_types as $post_type => $type_obj ) :
						$row       = $s['permalink'][ $post_type ] ?? array( 'structure' => '', 'taxonomy' => '' );
						$sample    = weblock_core_control_preview_sample( $post_type );
						$attached  = get_object_taxonomies( $post_type, 'objects' );
						?>
						<tr>
							<th><?php echo esc_html( $type_obj->labels->singular_name ); ?> <code><?php echo esc_html( $post_type ); ?></code></th>
							<td>
								<input type="text" class="wbcc-structure" name="wbcc[permalink][<?php echo esc_attr( $post_type ); ?>][structure]" value="<?php echo esc_attr( $row['structure'] ); ?>" placeholder="<?php esc_attr_e( '空欄 = 標準URL', 'weblock-core-control' ); ?>" data-sample="<?php echo esc_attr( wp_json_encode( $sample ) ); ?>" data-home-path="<?php echo esc_attr( $home_path ); ?>">
								<?php if ( $attached ) : ?>
									<label class="wbcc-taxonomy-label">
										<?php esc_html_e( '%category%のタクソノミー', 'weblock-core-control' ); ?>
										<select name="wbcc[permalink][<?php echo esc_attr( $post_type ); ?>][taxonomy]">
											<option value=""><?php esc_html_e( '選択してください', 'weblock-core-control' ); ?></option>
											<?php foreach ( $attached as $tax_name => $tax_obj ) : ?>
												<option value="<?php echo esc_attr( $tax_name ); ?>" <?php selected( $row['taxonomy'], $tax_name ); ?>><?php echo esc_html( $tax_obj->labels->singular_name ); ?> (<?php echo esc_html( $tax_name ); ?>)</option>
											<?php endforeach; ?>
										</select>
									</label>
								<?php endif; ?>
								<p class="description wbcc-preview" aria-live="polite"></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'パーマリンク自由化（タクソノミー）', 'weblock-core-control' ); ?></h2>
					<p class="wb-ui-card__desc">
						<?php esc_html_e( 'カテゴリーページなどのURLの先頭部分（ベース）を変更できます。「カスタマイズする」にチェックしてベースを空欄にすると、/update/ のようにターム名だけのURLになります。変更前のURLからは301リダイレクトされます。', 'weblock-core-control' ); ?>
					</p>
				</div>
				<table class="form-table" role="presentation">
					<?php foreach ( $taxonomies as $taxonomy => $tax_obj ) :
						$row          = $s['taxonomy_base'][ $taxonomy ] ?? array( 'set' => 0, 'base' => '' );
						$default_base = is_array( $tax_obj->rewrite ) && ! empty( $tax_obj->rewrite['slug'] ) ? $tax_obj->rewrite['slug'] : $taxonomy;
						$terms        = get_terms( array( 'taxonomy' => $taxonomy, 'number' => 1, 'hide_empty' => false ) );
						$sample_slug  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : 'update';
						?>
						<tr>
							<th><?php echo esc_html( $tax_obj->labels->singular_name ); ?> <code><?php echo esc_html( $taxonomy ); ?></code></th>
							<td>
								<label class="wb-ui-toggle"><input type="checkbox" class="wbcc-tax-set" name="wbcc[taxonomy_base][<?php echo esc_attr( $taxonomy ); ?>][set]" value="1" <?php checked( ! empty( $row['set'] ) ); ?>> <span><?php esc_html_e( 'カスタマイズする', 'weblock-core-control' ); ?></span></label>
								<input type="text" class="wbcc-tax-base" name="wbcc[taxonomy_base][<?php echo esc_attr( $taxonomy ); ?>][base]" value="<?php echo esc_attr( $row['base'] ); ?>" placeholder="<?php echo esc_attr( sprintf( __( '空欄 = ベースなし（標準: %s）', 'weblock-core-control' ), $default_base ) ); ?>" data-sample-slug="<?php echo esc_attr( $sample_slug ); ?>" data-home-path="<?php echo esc_attr( $home_path ); ?>">
								<p class="description wbcc-tax-preview" aria-live="polite"></p>
							</td>
						</tr>
					<?php endforeach; ?>
					<?php weblock_core_control_toggle_row( 'remove_category_base', $s, $defs['remove_category_base'] ); ?>
				</table>
			</div>

			<div class="wb-ui-footer-actions">
				<?php submit_button( __( '設定を保存', 'weblock-core-control' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
}
