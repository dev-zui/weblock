<?php
/**
 * WeBlock theme functions.
 *
 * Plugin storefront for weblock.works.
 * Catch copy: アフィリエイターの右腕になるWordPressプラグイン
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBLOCK_VERSION', '1.11.59' );

/* -------------------------------------------------------------------------
 * Theme setup
 * ---------------------------------------------------------------------- */
function weblock_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 80,
		'width'       => 440,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );

	register_nav_menus( array(
		'primary' => 'ヘッダーメニュー',
		'footer'  => 'フッターメニュー',
	) );
}
add_action( 'after_setup_theme', 'weblock_setup' );

function weblock_assets() {
	wp_enqueue_style( 'weblock-style', get_stylesheet_uri(), array(), WEBLOCK_VERSION );
	wp_enqueue_script( 'weblock-main', get_template_directory_uri() . '/assets/js/main.js', array(), WEBLOCK_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'weblock_assets' );

/* -------------------------------------------------------------------------
 * Customizer: prices and store links (editable without touching code)
 * ---------------------------------------------------------------------- */
function weblock_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'weblock_store', array(
		'title'       => 'WeBlock 設定',
		'description' => '無料ダウンロード先などを設定します。',
		'priority'    => 30,
	) );

	$fields = array(
		'wb_gtm_id' => array( 'GTMコンテナID（例：GTM-XXXXXXX）', 'GTM-M3C9QBVW', 'text' ),
		'wb_gsc_verification' => array( 'Search Console確認コード', 'WwUGOavwZsjjOmvXU6w6dmd8x28Td_HPB2K_kj6fUKs', 'text' ),
		'wb_download_url' => array( '無料版ダウンロードURL', '', 'url' ),
		'wb_contact_email' => array( 'お問い合わせ受信メール（空欄なら管理者メール）', '', 'email' ),
	);

	foreach ( $fields as $key => $field ) {
		$wp_customize->add_setting( $key, array(
			'default'           => $field[1],
			'sanitize_callback' => ( 'number' === $field[2] ) ? 'absint' : ( ( 'email' === $field[2] ) ? 'sanitize_email' : ( ( 'text' === $field[2] ) ? 'sanitize_text_field' : 'esc_url_raw' ) ),
		) );
		$wp_customize->add_control( $key, array(
			'label'   => $field[0],
			'section' => 'weblock_store',
			'type'    => $field[2],
		) );
	}
}
add_action( 'customize_register', 'weblock_customize_register' );

function weblock_price_single() {
	return (int) get_theme_mod( 'wb_price_single', 480 );
}

function weblock_price_bundle() {
	return (int) get_theme_mod( 'wb_price_bundle', 980 );
}

function weblock_yen( $amount ) {
	return number_format_i18n( (int) $amount ) . '円';
}

/* -------------------------------------------------------------------------
 * Plugin catalogue (custom post type)
 * ---------------------------------------------------------------------- */
function weblock_register_plugin_cpt() {
	register_post_type( 'wb_plugin', array(
		'labels' => array(
			'name'          => 'プロダクト',
			'singular_name' => 'プロダクト',
			'add_new_item'  => 'プロダクトを追加',
			'edit_item'     => 'プロダクトを編集',
			'search_items'  => 'プロダクトを検索',
			'not_found'     => 'プロダクトが見つかりません',
		),
		'public'       => true,
		'has_archive'  => 'products',
		'rewrite'      => array( 'slug' => 'products', 'with_front' => false ),
		'menu_icon'    => 'dashicons-layout',
		'menu_position' => 5,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
		'show_in_rest' => true,
	) );
}
add_action( 'init', 'weblock_register_plugin_cpt' );

function weblock_plugin_meta_box() {
	add_meta_box( 'wb_plugin_info', '製品情報', 'weblock_plugin_meta_box_html', 'wb_plugin', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'weblock_plugin_meta_box' );

function weblock_plugin_meta_box_html( $post ) {
	wp_nonce_field( 'wb_plugin_meta', 'wb_plugin_meta_nonce' );
	$fields = array(
		'_wb_badge'        => 'バッジ（例：無料 / 人気）',
		'_wb_price_label'  => '料金表示（例：無料）',
		'_wb_category'     => 'カテゴリ（例：ブロック）',
		'_wb_features'     => '特長（1行に1つ）',
		'_wb_purchase_url' => '外部URL（任意）',
		'_wb_download_url' => '無料ダウンロードURL（空欄なら販売設定のURL）',
		'_wb_demo_url'     => 'デモURL（任意）',
	);
	foreach ( $fields as $key => $label ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $label ) . '</strong></label><br>';
		if ( '_wb_features' === $key ) {
			echo '<textarea id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" rows="5" style="width:100%">' . esc_textarea( $value ) . '</textarea></p>';
		} else {
			echo '<input type="text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" style="width:100%"></p>';
		}
	}
}

function weblock_save_plugin_meta( $post_id ) {
	if ( ! isset( $_POST['wb_plugin_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wb_plugin_meta_nonce'] ) ), 'wb_plugin_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$keys = array( '_wb_badge', '_wb_price_label', '_wb_category', '_wb_features', '_wb_purchase_url', '_wb_download_url', '_wb_demo_url' );
	foreach ( $keys as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$value = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
			if ( false !== strpos( $key, '_url' ) ) {
				$value = esc_url_raw( $value );
			}
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post_wb_plugin', 'weblock_save_plugin_meta' );

/** Purchase / download URL for a plugin post, falling back to Customizer. */
function weblock_plugin_url( $post_id, $kind ) {
	$meta = get_post_meta( $post_id, '_wb_' . $kind . '_url', true );
	if ( $meta ) {
		return $meta;
	}
	return get_theme_mod( 'wb_' . $kind . '_url', '' );
}

/* -------------------------------------------------------------------------
 * Shared FAQ data (front page + FAQ page)
 * ---------------------------------------------------------------------- */
function weblock_faqs() {
	return array(
		array(
			'q' => 'どのテーマでも使えますか？',
			'a' => 'プラグインはテーマに依存しない作りで、SWELL・Cocoon・Lightning・標準テーマなどで使えます。WeBlock Blocksはテーマを変えても同じ見た目で表示されます。WeBlock Custom Fieldなど、表示をテーマ側で実装するプラグインは、テーマのテンプレートに合わせた実装が必要です。KISARAGIはテーマそのものです。',
		),
		array(
			'q' => '料金はかかりますか？',
			'a' => 'いいえ。現在公開しているWeBlockのプロダクトはすべて完全無料で、全機能をそのままお使いいただけます。今後、新しい有料プロダクトを追加する可能性はありますが、現在無料の機能を後から有料にすることはありません。',
		),
		array(
			'q' => '複数サイトで使えますか？',
			'a' => 'はい、ご自身のサイトであれば複数サイトでお使いいただけます。',
		),
		array(
			'q' => 'プラグインを止めたら、書いた内容は消えますか？',
			'a' => 'プロダクトによって異なります。WeBlock Blocksは内容が投稿内に保存されるので、無効化しても文字は残り、装飾のみ外れます。フォーラム・メンバーシップ・WeBlock Custom Fieldなどは、無効化すると機能や入力欄は表示されなくなりますが、保存されたデータ自体は削除されません。再度有効化すれば元に戻ります。',
		),
		array(
			'q' => '動作環境を教えてください。',
			'a' => 'WordPress 6.0以上／PHP 7.4以上です。WeBlock BlocksとKISARAGIはブロックエディター（Gutenberg）専用で、クラシックエディターでは使えません。その他のプラグインは管理画面やショートコードで動作します。',
		),
		array(
			'q' => '不具合を見つけたらどうすればいいですか？',
			'a' => 'フォーラムの「不具合の報告」へ投稿してください。プロダクト名とバージョン、WordPress・PHP・テーマのバージョン、再現手順をあわせて教えていただけると助かります。',
		),
	);
}

/* -------------------------------------------------------------------------
 * Basic SEO / OGP (kept light; disable by using an SEO plugin if desired)
 * ---------------------------------------------------------------------- */
function weblock_meta_tags() {
	if ( is_admin() || ( function_exists( 'weblock_seo_plugin_active' ) && weblock_seo_plugin_active() ) ) {
		return;
	}
	$description = 'WeBlockはWordPressのプラグインとテーマのプロダクトを届けるブランドです。料金表・口コミ・比較表・ランキング・FAQ・CTAのブロックプラグイン「WeBlock Blocks」を公開中。';
	if ( is_singular() ) {
		$excerpt = get_the_excerpt();
		if ( $excerpt ) {
			$description = wp_trim_words( wp_strip_all_tags( $excerpt ), 60, '' );
		}
	}
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array(), $GLOBALS['wp']->request ? '/' . $GLOBALS['wp']->request . '/' : '/' ) );
	$image = get_template_directory_uri() . '/assets/img/weblock-ogp.jpg';
	if ( is_singular() && has_post_thumbnail() ) {
		$image = get_the_post_thumbnail_url( null, 'large' );
	}
	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="' . ( is_front_page() ? 'website' : 'article' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	echo '<meta property="og:site_name" content="WeBlock">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}
add_action( 'wp_head', 'weblock_meta_tags', 5 );

/** Favicon fallback (W mark) until a site icon is set in the Customizer. */
function weblock_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	echo '<link rel="icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/weblock-favicon.png' ) . '" sizes="512x512">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/weblock-favicon.png' ) . '">' . "\n";
}
add_action( 'wp_head', 'weblock_favicon', 6 );

/* -------------------------------------------------------------------------
 * Contact form (wp_mail, honeypot, simple rate limit)
 * ---------------------------------------------------------------------- */
function weblock_handle_contact() {
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/contact/' );
	if ( ! isset( $_POST['wb_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wb_contact_nonce'] ) ), 'wb_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'wb_contact', 'error', $redirect ) );
		exit;
	}
	// Honeypot: bots fill this hidden field.
	if ( ! empty( $_POST['wb_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'wb_contact', 'sent', $redirect ) );
		exit;
	}
	$name    = isset( $_POST['wb_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wb_name'] ) ) : '';
	$email   = isset( $_POST['wb_email'] ) ? sanitize_email( wp_unslash( $_POST['wb_email'] ) ) : '';
	$subject = isset( $_POST['wb_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['wb_subject'] ) ) : '';
	$message = isset( $_POST['wb_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wb_message'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) || '' === $message ) {
		wp_safe_redirect( add_query_arg( 'wb_contact', 'error', $redirect ) );
		exit;
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key = 'wb_contact_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		wp_safe_redirect( add_query_arg( 'wb_contact', 'limit', $redirect ) );
		exit;
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$to = get_theme_mod( 'wb_contact_email', '' );
	if ( ! $to || ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}
	$mail_subject = '[WeBlock] お問い合わせ: ' . ( $subject ? $subject : '（件名なし）' );
	$body = "お名前: {$name}\nメール: {$email}\n件名: {$subject}\n\n{$message}\n";
	$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );
	$sent = wp_mail( $to, $mail_subject, $body, $headers );
	wp_safe_redirect( add_query_arg( 'wb_contact', $sent ? 'sent' : 'error', $redirect ) );
	exit;
}
add_action( 'admin_post_wb_contact', 'weblock_handle_contact' );
add_action( 'admin_post_nopriv_wb_contact', 'weblock_handle_contact' );

/* -------------------------------------------------------------------------
 * Seed content on theme activation (pages + plugin catalogue)
 * Only creates what does not exist yet; never overwrites existing content.
 * ---------------------------------------------------------------------- */
function weblock_seed_content() {
	weblock_register_plugin_cpt();

	$pages = array(
		'about'   => array( '開発者について', '' ),
		'column'  => array( 'コラム', '' ),
		'faq'     => array( 'よくある質問', '' ),
		'contact' => array( 'お問い合わせ', '' ),
		'privacy' => array( 'プライバシーポリシー', "本サイト（WeBlock）における個人情報の取り扱いについて定めます。\n\nお問い合わせフォームで取得したお名前・メールアドレス・相談内容は、お問い合わせへの回答のためにのみ利用します。\n\n※販売開始前に、事業者情報・利用目的・第三者提供・開示請求の窓口などを追記してください。" ),
	);
	foreach ( $pages as $slug => $page ) {
		if ( ! get_page_by_path( $slug ) ) {
			wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page[0],
				'post_name'    => $slug,
				'post_content' => $page[1],
			) );
		}
	}

	$existing = get_posts( array( 'post_type' => 'wb_plugin', 'posts_per_page' => 1, 'post_status' => 'any' ) );
	if ( empty( $existing ) ) {
		$single = weblock_price_single();
		$items = array(
			array(
				'title'    => 'WeBlock Blocks',
				'slug'     => 'afiblock',
				'badge'    => '無料',
				'price'    => '無料',
				'category' => 'プラグイン',
				'excerpt'  => '料金表・口コミ・比較表・ランキング・FAQ・CTAの6ブロックが、テーマ不問・インストールだけで使えるブロックプラグイン。ブロックに直接入力して作れます。',
				'features' => "オリジナルブロック6種\nブロック内直接編集\nテーマ不問・フロント側JavaScriptゼロ",
				'content'  => "アフィリエイト記事やLPでよく使う「売れるページのパーツ」を、ブロックとして追加できるプラグインです。\n\n料金表・口コミ・比較表・ランキング・FAQ・CTAの6ブロックを収録。表示されているブロックに直接文字を入力して作れるので、右側パネルを行き来する必要がありません。色や文字サイズなどの詳細設定は右側パネルで調整できます。",
			),
		);
		$order = 0;
		foreach ( $items as $item ) {
			$order += 10;
			$post_id = wp_insert_post( array(
				'post_type'    => 'wb_plugin',
				'post_status'  => 'publish',
				'post_title'   => $item['title'],
				'post_name'    => $item['slug'],
				'post_excerpt' => $item['excerpt'],
				'post_content' => $item['content'],
				'menu_order'   => $order,
			) );
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				update_post_meta( $post_id, '_wb_badge', $item['badge'] );
				update_post_meta( $post_id, '_wb_price_label', $item['price'] );
				update_post_meta( $post_id, '_wb_category', $item['category'] );
				update_post_meta( $post_id, '_wb_features', $item['features'] );
			}
		}
	}

	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'weblock_seed_content' );

/** Redirect old catalogue URLs to the product catalogue. */
function weblock_old_url_redirects() {
	if ( is_admin() ) {
		return;
	}
	$path = isset( $GLOBALS['wp']->request ) ? trim( $GLOBALS['wp']->request, '/' ) : '';
	if ( 'plugins' === $path || 0 === strpos( $path, 'plugins/' ) ) {
		$rest = trim( substr( $path, strlen( 'plugins' ) ), '/' );
		if ( 'ephemeral-blocks' === $rest || preg_match( '/-block-pro$/', $rest ) ) {
			$rest = 'afiblock';
		}
		wp_safe_redirect( home_url( '/products/' . ( $rest ? $rest . '/' : '' ) ), 301 );
		exit;
	}
	if ( in_array( $path, array( 'themes', 'pricing', 'demo', 'works' ), true ) ) {
		wp_safe_redirect( home_url( '/products/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'weblock_old_url_redirects' );

/* -------------------------------------------------------------------------
 * News (お知らせ) custom post type
 * ---------------------------------------------------------------------- */
function weblock_register_news() {
	register_post_type( 'wb_news', array(
		'labels' => array(
			'name'          => 'お知らせ',
			'singular_name' => 'お知らせ',
			'add_new_item'  => 'お知らせを追加',
			'edit_item'     => 'お知らせを編集',
			'search_items'  => 'お知らせを検索',
			'not_found'     => 'お知らせが見つかりません',
		),
		'public'       => true,
		'has_archive'  => 'news',
		'rewrite'      => array( 'slug' => 'news', 'with_front' => false ),
		'menu_icon'    => 'dashicons-megaphone',
		'menu_position' => 6,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
		'show_in_rest' => true,
	) );
}
add_action( 'init', 'weblock_register_news' );

/* -------------------------------------------------------------------------
 * Google Tag Manager + dataLayer context (GA4 via GTM)
 * ---------------------------------------------------------------------- */
function weblock_seo_plugin_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return is_plugin_active( 'weblock-complete-seo/weblock-complete-seo.php' );
}

function weblock_gtm_id() {
	if ( weblock_seo_plugin_active() ) {
		return '';
	}
	$id = trim( (string) get_theme_mod( 'wb_gtm_id', 'GTM-M3C9QBVW' ) );
	return preg_match( '/^GTM-[A-Z0-9]+$/', $id ) ? $id : '';
}

function weblock_datalayer_context() {
	$user_type = 'guest';
	if ( is_user_logged_in() ) {
		$user_type = current_user_can( 'manage_options' ) ? 'admin' : 'member';
	}
	$context = array(
		'page_type'  => 'other',
		'logged_in'  => is_user_logged_in() ? 'yes' : 'no',
		'user_type'  => $user_type,
		'traffic_type' => 'admin' === $user_type ? 'internal' : 'external',
	);
	if ( is_front_page() ) {
		$context['page_type'] = 'home';
	} elseif ( is_singular( 'wb_plugin' ) ) {
		$context['page_type']    = 'product';
		$context['product_name'] = get_the_title();
		$context['product_slug'] = get_post_field( 'post_name' );
	} elseif ( is_post_type_archive( 'wb_plugin' ) ) {
		$context['page_type'] = 'product_list';
	} elseif ( is_singular( 'post' ) ) {
		$context['page_type'] = 'column';
		$cats = get_the_category();
		if ( $cats ) {
			$context['column_category'] = $cats[0]->name;
		}
	} elseif ( is_page( 'column' ) ) {
		$context['page_type'] = 'column_list';
	} elseif ( is_singular( 'wb_news' ) || is_post_type_archive( 'wb_news' ) ) {
		$context['page_type'] = 'news';
	} elseif ( is_page( array( 'login', 'register', 'mypage' ) ) ) {
		$context['page_type'] = get_post_field( 'post_name' );
	} elseif ( false !== strpos( (string) ( $GLOBALS['wp']->request ?? '' ), 'forum' ) ) {
		$context['page_type'] = 'forum';
	}
	if ( is_user_logged_in() && function_exists( 'weblock_membership_is_official' ) ) {
		$context['official'] = weblock_membership_is_official( get_current_user_id() ) ? 'yes' : 'no';
	}
	return $context;
}

function weblock_gtm_head() {
	$id = weblock_gtm_id();
	?>
	<script>window.dataLayer=window.dataLayer||[];window.dataLayer.push(<?php echo wp_json_encode( weblock_datalayer_context() ); ?>);</script>
	<?php
	if ( ! $id ) {
		return;
	}
	?>
	<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js( $id ); ?>');</script>
	<?php
}
add_action( 'wp_head', 'weblock_gtm_head', 1 );

function weblock_gtm_body() {
	$id = weblock_gtm_id();
	if ( ! $id ) {
		return;
	}
	?>
	<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr( $id ); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
	<?php
}
add_action( 'wp_body_open', 'weblock_gtm_body', 1 );

function weblock_gsc_verification_meta() {
	if ( weblock_seo_plugin_active() ) {
		return;
	}
	$code = trim( (string) get_theme_mod( 'wb_gsc_verification', 'WwUGOavwZsjjOmvXU6w6dmd8x28Td_HPB2K_kj6fUKs' ) );
	if ( $code ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $code ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'weblock_gsc_verification_meta', 1 );

/* OGP / Twitter card */
function weblock_ogp_meta() {
	if ( weblock_seo_plugin_active() ) {
		return;
	}
	$image = get_template_directory_uri() . '/assets/img/weblock-ogp.jpg';
	if ( is_singular() && has_post_thumbnail() ) {
		$thumb = get_the_post_thumbnail_url( null, 'large' );
		if ( $thumb ) {
			$image = $thumb;
		}
	}
	$title = wp_get_document_title();
	$desc  = get_bloginfo( 'description' );
	if ( is_singular() ) {
		$excerpt = get_the_excerpt();
		if ( $excerpt ) {
			$desc = wp_trim_words( wp_strip_all_tags( $excerpt ), 60, '…' );
		}
	}
	$url = is_singular() ? get_permalink() : home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );
	$type = is_singular( 'post' ) ? 'article' : 'website';
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
}
add_action( 'wp_head', 'weblock_ogp_meta', 2 );

/* Product archive order: menu_order ascending, newest first on ties */
function weblock_product_archive_order( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( 'wb_plugin' ) ) {
		$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
		$query->set( 'posts_per_page', -1 );
	}
}
add_action( 'pre_get_posts', 'weblock_product_archive_order' );

require_once get_template_directory() . '/inc/product-order.php';
require_once get_template_directory() . '/inc/column-import.php';
require_once get_template_directory() . '/inc/tools-loader.php';
