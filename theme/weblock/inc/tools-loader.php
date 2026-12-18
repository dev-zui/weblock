<?php
if ( ! function_exists( 'wb_voter_key' ) ) {
	function wb_voter_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return hash( 'sha256', $ip . '|' . $ua . '|' . wp_salt() );
	}
}

if ( ! function_exists( 'wb_now_utc' ) ) {
	function wb_now_utc() {
		return gmdate( 'Y-m-d H:i:s' );
	}
}

/**
 * Tools & demo sites ported from Ephemeral Studio (2026-12-16).
 * Guest use, no member/points dependency.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Turnstile (optional: enabled only when keys are set in options). */
function wb_turnstile_site_key() {
	return (string) get_option( 'wb_turnstile_site_key', '' );
}
function wb_turnstile_enabled() {
	return '' !== wb_turnstile_site_key() && '' !== (string) get_option( 'wb_turnstile_secret_key', '' );
}
function wb_turnstile_verify() {
	if ( ! wb_turnstile_enabled() ) {
		return true;
	}
	$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by callers.
	if ( '' === $token ) {
		return false;
	}
	$response = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
		'body' => array(
			'secret'   => (string) get_option( 'wb_turnstile_secret_key', '' ),
			'response' => $token,
		),
	) );
	if ( is_wp_error( $response ) ) {
		return false;
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	return ! empty( $data['success'] );
}

require_once get_template_directory() . '/inc/tools/schedule.php';
require_once get_template_directory() . '/inc/tools/poll.php';
require_once get_template_directory() . '/inc/tools/css-animations.php';

/* Demo sites: /demo/{slug}/ */
add_action( 'init', function () {
	add_rewrite_rule( '^demo/(restaurant|construction|sales|web)/?$', 'index.php?wb_demo=$matches[1]', 'top' );
} );
add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'wb_demo';
	return $vars;
} );
add_filter( 'template_include', function ( $template ) {
	if ( get_query_var( 'wb_demo' ) ) {
		return get_template_directory() . '/tool-templates/demo.php';
	}
	return $template;
} );

/* Tool stylesheet on tool pages. */
add_action( 'wp_enqueue_scripts', function () {
	if ( get_query_var( 'wb_schedule_page' ) || get_query_var( 'wb_poll_page' ) || get_query_var( 'wb_cssanim' ) || get_query_var( 'wb_tool' ) ) {
		wp_enqueue_style( 'weblock-tools', get_template_directory_uri() . '/assets/css/tools.css', array(), WEBLOCK_VERSION );
	}
}, 5 );

/* DB tables + rewrite flush once per version. */
add_action( 'init', function () {
	if ( get_option( 'wb_tools_version' ) !== WEBLOCK_VERSION ) {
		wb_schedule_create_tables();
		wb_poll_create_tables();
		flush_rewrite_rules();
		update_option( 'wb_tools_version', WEBLOCK_VERSION );
	}
}, 20 );

/* Product pages for tools / demos / Ephemeral Studio portal. */
function weblock_import_tool_products_20261216() {
	if ( get_option( 'wb_tool_products_20261216' ) || ! current_user_can( 'publish_posts' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$products = array(
		array( 'schedule', 'スケジュール調整', 'Webアプリ', '/tool/schedule/', 'schedule.png', '会員登録不要・完全無料。期間と時間を設定して作成すると専用URLが発行され、URLを開いた人は誰でも匿名で希望日時を登録できます。リンクは作成から30日間有効です。', 21 ),
		array( 'poll', '匿名投票・アンケート', 'Webアプリ', '/tool/poll/', 'poll.webp', '誰でも匿名で投票できるアンケートを作成してURLを共有できます。選択肢は2〜20個、複数選択・結果公開タイミング・締切の設定に対応。リンクは作成から30日間有効です。', 22 ),
		array( 'css-animations', 'CSSアニメーション集', 'Webアプリ', '/tool/css-animations/', 'css-animations.webp', 'よく使う洗練されたCSSアニメーションを一覧表示。検索・プレビューして、ソースコードをそのままコピペで使えます。無料・登録不要。', 23 ),
		array( 'ephemeral-studio', 'Ephemeral Studio', 'Webアプリ', 'https://ephemeralstudio.net/', '', '色んなゲームを楽しめるポータルサイト。ガチャやタイピング道場など、つい遊んでしまうゲームを公開しています。', 26 ),
		array( 'demo-restaurant', '飲食店HTMLテンプレート「和食ダイニング 凛」', 'HTMLテンプレート', '/demo/restaurant/', 'demo-restaurant.png', '高級和食店のLP型HTMLテンプレートです。季節の味を、静かな時間とともに。', 31 ),
		array( 'demo-construction', '建設HTMLテンプレート「青空建設」', 'HTMLテンプレート', '/demo/construction/', 'demo-construction.png', '大手ゼネコン型ポータル型HTMLテンプレートです。確かな技術で、まちの未来を建てる。', 32 ),
		array( 'demo-sales', '営業HTMLテンプレート「営業支援パートナーズ」', 'HTMLテンプレート', '/demo/sales/', 'demo-sales.png', 'SaaS・コンサル型ホームページ用HTMLテンプレートです。売れる仕組みを、現場からつくる。', 33 ),
		array( 'demo-web', 'Web制作HTMLテンプレート「Web Studio Nova」', 'HTMLテンプレート', '/demo/web/', 'demo-web.png', '制作会社ギャラリー型HTMLテンプレートです。伝わるサイトを、速く美しく。', 34 ),
	);
	foreach ( $products as $p ) {
		list( $slug, $title, $category, $url, $thumb, $excerpt, $order ) = $p;
		$open_url = ( 0 === strpos( $url, 'http' ) ) ? $url : home_url( $url );
		$existing = get_page_by_path( $slug, OBJECT, 'wb_plugin' );
		$post_id  = $existing ? $existing->ID : wp_insert_post( array(
			'post_type'    => 'wb_plugin',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_excerpt' => $excerpt,
			'post_content' => '<p>' . esc_html( $excerpt ) . '</p>',
			'menu_order'   => $order,
		) );
		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}
		update_post_meta( $post_id, '_wb_category', $category );
		update_post_meta( $post_id, '_wb_badge', '無料' );
		update_post_meta( $post_id, '_wb_price_label', '無料' );
		update_post_meta( $post_id, '_wb_demo_url', $open_url );
		if ( $thumb && ! has_post_thumbnail( $post_id ) ) {
			$file = get_template_directory() . '/assets/img/products/' . $thumb;
			if ( file_exists( $file ) ) {
				$upload = wp_upload_bits( $thumb, null, file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				if ( empty( $upload['error'] ) ) {
					$mime = ( 'webp' === pathinfo( $thumb, PATHINFO_EXTENSION ) ) ? 'image/webp' : 'image/png';
					$attach_id = wp_insert_attachment( array(
						'post_mime_type' => $mime,
						'post_title'     => $title,
						'post_status'    => 'inherit',
					), $upload['file'], $post_id );
					if ( $attach_id ) {
						wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
						set_post_thumbnail( $post_id, $attach_id );
					}
				}
			}
		}
	}
	update_option( 'wb_tool_products_20261216', 1 );
}
add_action( 'admin_init', 'weblock_import_tool_products_20261216' );

/* Rename categories: ツール→Webアプリ / デモサイト→HTMLテンプレート (2026-12-16). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_category_rename2_20261216' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$map = array( 'ツール' => 'Webアプリ', 'Webツール' => 'Webアプリ', 'デモサイト' => 'HTMLテンプレート' );
	$posts = get_posts( array( 'post_type' => 'wb_plugin', 'posts_per_page' => -1, 'post_status' => 'any' ) );
	foreach ( $posts as $post ) {
		$cat = get_post_meta( $post->ID, '_wb_category', true );
		if ( isset( $map[ $cat ] ) ) { update_post_meta( $post->ID, '_wb_category', $map[ $cat ] ); }
		$title = str_replace( 'デモサイト', 'HTMLテンプレート', $post->post_title );
		$excerpt = str_replace( array( 'デモサイトです', 'デモサイト' ), array( 'HTMLテンプレートです', 'HTMLテンプレート' ), $post->post_excerpt );
		$content = str_replace( array( 'デモサイトです', 'デモサイト' ), array( 'HTMLテンプレートです', 'HTMLテンプレート' ), $post->post_content );
		if ( $title !== $post->post_title || $excerpt !== $post->post_excerpt || $content !== $post->post_content ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_title' => $title, 'post_excerpt' => $excerpt, 'post_content' => $content ) );
		}
	}
	update_option( 'wb_category_rename2_20261216', 1 );
} );

/* Delete warikan/roulette products (2026-12-16). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_delete_warikan_roulette_20261216' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	foreach ( array( 'warikan', 'roulette' ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'wb_plugin' );
		if ( $post ) { wp_delete_post( $post->ID, true ); }
	}
	flush_rewrite_rules();
	update_option( 'wb_delete_warikan_roulette_20261216', 1 );
} );

/* Ephemeral Studio product thumbnail = its OGP image (2026-12-16). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_ephemeral_ogp_thumb_20261216' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$post = get_page_by_path( 'ephemeral-studio', OBJECT, 'wb_plugin' );
	if ( ! $post ) { return; }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$attach_id = media_sideload_image( 'https://ephemeralstudio.net/img/ogp.png', $post->ID, 'Ephemeral Studio', 'id' );
	if ( ! is_wp_error( $attach_id ) && $attach_id ) {
		set_post_thumbnail( $post->ID, $attach_id );
		update_option( 'wb_ephemeral_ogp_thumb_20261216', 1 );
	}
} );

/* サーチ by WeBlock product page (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_search_product_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$existing = get_page_by_path( 'search', OBJECT, 'wb_plugin' );
	$excerpt = 'キーワード・カテゴリ・タグ・期間・カスタムフィールドで絞り込み検索できる検索フォームを、ブロックとショートコードで設置できます。';
	$content = '<p>' . $excerpt . '</p><h2>できること</h2><ul><li>キーワード／タクソノミー／期間／カスタムフィールドの絞り込み検索</li><li>選択肢はチェックボックス・ラジオボタン・セレクトボックスから選択</li><li>検索結果はサムネイル付きグリッドで表示</li><li>ブロックとショートコードの両対応。対象の投稿タイプを指定できます</li></ul><h2>表示例</h2><p>このサイトのプロダクト一覧ページ上部で、実際にプロダクト検索として使われています。</p>';
	$post_id = $existing ? $existing->ID : wp_insert_post( array( 'post_type' => 'wb_plugin', 'post_status' => 'publish', 'post_title' => 'サーチ by WeBlock', 'post_name' => 'search', 'post_excerpt' => $excerpt, 'post_content' => $content, 'menu_order' => 9 ) );
	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_wb_category', 'プラグイン' );
		update_post_meta( $post_id, '_wb_badge', '無料' );
		update_post_meta( $post_id, '_wb_price_label', '無料' );
		if ( ! has_post_thumbnail( $post_id ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$file = get_template_directory() . '/assets/img/products/search.png';
			if ( file_exists( $file ) ) {
				$upload = wp_upload_bits( 'search.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'サーチ by WeBlock', 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
		update_option( 'wb_search_product_20261217', 1 );
	}
} );

/* Rename plugin products to WeBlock X (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_plugin_rename_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$map = array(
		'afiblock' => 'WeBlock Blocks', 'forum' => 'WeBlock Forum', 'membership' => 'WeBlock Membership',
		'custom-fields' => 'WeBlock Custom Field', 'contact' => 'WeBlock Contact', 'complete-seo' => 'WeBlock SEO',
		'toc' => 'WeBlock TOC', 'sitemap' => 'WeBlock XML Sitemap', 'search' => 'WeBlock Search',
	);
	foreach ( $map as $slug => $title ) {
		$post = get_page_by_path( $slug, OBJECT, 'wb_plugin' );
		if ( $post && $post->post_title !== $title ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_title' => $title ) );
		}
	}
	update_option( 'wb_plugin_rename_20261217', 1 );
} );

/* HTML template thumbnails = demo screenshots (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_template_shot2_thumbs_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	foreach ( array( 'restaurant', 'construction', 'sales', 'web' ) as $slug ) {
		$post = get_page_by_path( 'demo-' . $slug, OBJECT, 'wb_plugin' );
		$file = get_template_directory() . '/assets/img/products/demo-' . $slug . '-shot2.jpg';
		if ( ! $post || ! file_exists( $file ) ) { continue; }
		$upload = wp_upload_bits( 'demo-' . $slug . '-shot2.jpg', null, file_get_contents( $file ) ); // phpcs:ignore
		if ( empty( $upload['error'] ) ) {
			$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => $post->post_title, 'post_status' => 'inherit' ), $upload['file'], $post->ID );
			wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
			set_post_thumbnail( $post->ID, $attach_id );
		}
	}
	update_option( 'wb_template_shot2_thumbs_20261217', 1 );
} );

/* WeBlock SMTP Mail product (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_smtp_product_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	if ( ! get_page_by_path( 'smtp-mail', OBJECT, 'wb_plugin' ) ) {
		$content = "## WordPressのメールが届かない問題を解決\n\nWordPressは初期状態ではPHPメールで送信するため、問い合わせ通知や会員登録メールが迷惑メールに入ったり、届かなかったりします。WeBlock SMTP Mailは送信方法をSMTPや配信サービスのAPIに切り替えて、確実に届くようにします。\n\n## 対応メーラー\n\n- その他のSMTP（汎用：ホスト・ポート・TLS/SSL・認証）\n- Gmail / Google Workspace（SMTP）\n- Outlook / Microsoft 365（SMTP）\n- SendGrid（API）\n- Brevo（API）\n- Mailgun（API）\n- Postmark（API）\n- Resend（API）\n\n## 送信元設定とテストメール\n\n送信元メールアドレスと送信者名を設定でき、他のプラグインが指定した送信元も強制的に上書きできます。設定画面からテストメールを送って、その場で動作確認できます。\n\n## メールログと再送（無料）\n\n送信したメールの日時・宛先・件名・メーラー・成功/失敗を記録します。失敗したメールはエラー内容を確認してワンクリックで再送できます。ログの保持日数も設定でき、ダッシュボードで直近7日の送信状況を確認できます。\n\n## 失敗通知\n\n送信に失敗したら指定アドレスへ通知メールを送れるので、メールが止まっていることにすぐ気づけます。\n\n## インストール方法\n\n1. このページからzipをダウンロードします。\n2. WordPress管理画面の「プラグイン > 新規追加 > プラグインのアップロード」からzipを選択してインストールし、有効化します。\n3. 管理画面「WeBlock SMTP」でメーラーと送信元を設定し、テストメールで確認します。";
		$post_id = wp_insert_post( array(
			'post_type'    => 'wb_plugin',
			'post_status'  => 'publish',
			'post_name'    => 'smtp-mail',
			'post_title'   => 'WeBlock SMTP Mail',
			'post_excerpt' => 'WordPressのメールをSMTP・SendGrid・Brevo・Mailgun・Postmark・Resendで確実に配信。メールログ・再送・失敗通知まで完全無料。',
			'post_content' => $content,
		) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wb_category', 'プラグイン' );
			update_post_meta( $post_id, '_wb_badge', '無料' );
			update_post_meta( $post_id, '_wb_price_label', '無料' );
			update_post_meta( $post_id, '_wb_features', "SMTP・主要APIメーラー対応\nメールログ・再送\n失敗通知・テストメール" );
			$file = get_template_directory() . '/assets/img/products/smtp-mail.png';
			if ( file_exists( $file ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$upload = wp_upload_bits( 'smtp-mail.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'WeBlock SMTP Mail', 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
	}
	update_option( 'wb_smtp_product_20261217', 1 );
} );

/* WeBlock Cookie Setting product (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_cookie_setting_product_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$a = json_decode( base64_decode( 'eyJzbHVnIjogImNvb2tpZS1zZXR0aW5nIiwgInRpdGxlIjogIldlQmxvY2sgQ29va2llIFNldHRpbmciLCAiZXhjZXJwdCI6ICLpm7vmsJfpgJrkv6Hkuovmpa3ms5Xjg7tHRFBSL2VQcml2YWN544O7Q0NQQS9DUFJB77yIR1BD5a++5b+c77yJ44Gr6YWN5oWu44GX44GfQ29va2ll5ZCM5oSP44OQ44OK44O844CC5ZCM5oSP5YmN6YGu5pat44O744Kr44OG44K044Oq5Yil5ZCM5oSP44O75ZCM5oSP44Ot44Kw44G+44Gn5a6M5YWo54Sh5paZ44CCIiwgImZlYXR1cmVzIjogIuOCquODl+ODiOOCpOODsy/jgqrjg5fjg4jjgqLjgqbjg4jliIfmm79cbuWQjOaEj+WJjeOCueOCr+ODquODl+ODiOmBruaWrVxu5ZCM5oSP44Ot44Kw44O7R1BD5a++5b+cIiwgImNvbnRlbnQiOiAiIyMg5Zu95YaF5aSW44Gu5rOV6KaP5Yi244Gr6YWN5oWu44GX44GfQ29va2ll5ZCM5oSP44OQ44OK44O8XG5cbkNvb2tpZeWQjOaEj+OBr+OAgeWbveODu+WcsOWfn+OBp+axguOCgeOCieOCjOOCi+W9ouOBjOmBleOBhOOBvuOBmeOAgldlQmxvY2sgQ29va2llIFNldHRpbmfjga/kuLvopoHjgaropo/liLbjgavphY3mha7jgZfjgZ/oqK3oqIjjgafjgIHjg6Ljg7zjg4njgpLliIfjgormm7/jgYjjgabkvb/jgYjjgb7jgZnjgIJcblxuLSAqKuaXpeacrO+8mumbu+awl+mAmuS/oeS6i+alreazleOBruWklumDqOmAgeS/oeimj+W+iyoqIOKAlCDlpJbpg6jpgIHkv6HjgZnjgovmg4XloLHjga7pgJrnn6Xjg7vlkIzmhI/lj5blvpfjgavlr77lv5xcbi0gKipFVe+8mkdEUFIgLyBlUHJpdmFjeeaMh+S7pCoqIOKAlCDlkIzmhI/jgZnjgovjgb7jgafop6PmnpDjg7vluoPlkYpDb29raWXjgpLpga7mlq3jgZnjgovjgqrjg5fjg4jjgqTjg7PmlrnlvI/vvIjjgrzjg63jgq/jg4Pjgq3jg7zjg63jg7zjg4nvvIlcbi0gKirjgqLjg6Hjg6rjgqvvvJpDQ1BBIC8gQ1BSQSoqIOKAlCDjgIzlgIvkurrmg4XloLHjga7osqnlo7Ljg7vlhbHmnInjgpLmi5LlkKbjgZnjgovjgI3jgqrjg5fjg4jjgqLjgqbjg4jmlrnlvI/jgajjgIFHUEPvvIhHbG9iYWwgUHJpdmFjeSBDb250cm9s77yJ5L+h5Y+344Gu5bCK6YeNXG5cbiMjIOOCq+ODhuOCtOODquWIpeWQjOaEj1xuXG7lv4XpoIjjg7vmqZ/og73jg7vop6PmnpDjg7vluoPlkYrjga4044Kr44OG44K044Oq44Gn44CB6Kiq5ZWP6ICF44GM5YCL5Yil44Gr44Kq44OzL+OCquODleOCkumBuOOBueOBvuOBmeOAguOAjOOBmeOBueOBpuWQjOaEj+OAjeOAjOOBmeOBueOBpuaLkuWQpuOAjeOCguWQjOOBmOWkp+OBjeOBleOBp+ihqOekuuOBl+OAgeWQjOaEj+OBruaSpOWbnueUqOOAjENvb2tpZeioreWumuOAjeODnOOCv+ODs+OCguW4uOaZguihqOekuuOBp+OBjeOBvuOBmeOAglxuXG4jIyDlkIzmhI/liY3jgrnjgq/jg6rjg5fjg4jpga7mlq3vvIjjgrzjg63jgq/jg4Pjgq3jg7zjg63jg7zjg4nvvIlcblxu6Kej5p6Q44O75bqD5ZGK44K544Kv44Oq44OX44OI44KS5bCC55So5b2i5byP44Gn5pu444GP44Go44CB6Kmy5b2T44Kr44OG44K044Oq44Gr5ZCM5oSP44GZ44KL44G+44Gn5a6f6KGM44GV44KM44G+44Gb44KT44CCR29vZ2xlIENvbnNlbnQgTW9kZSB2MuOBqOOCgumAo+aQuuOBl+OAgeWQjOaEj+eKtuaFi+OCkkdvb2dsZeOCv+OCsOOBuOS8neOBiOOBvuOBmeOAglxuXG4jIyDlkIzmhI/jg63jgrBcblxu44GE44Gk44O744Gp44Gu44Kr44OG44K044Oq44Gr5ZCM5oSP44GX44Gf44GL44KS6KiY6Yyy44GX44G+44GZ77yISVDjga/jg4/jg4Pjgrfjg6XljJbvvInjgILlkIzmhI/jga7mnInlirnml6XmlbDjgoLoqK3lrprjgafjgY3jgb7jgZnjgIJcblxuIyMg44Kk44Oz44K544OI44O844Or5pa55rOVXG5cbjEuIOOBk+OBruODmuODvOOCuOOBi+OCiXppcOOCkuODgOOCpuODs+ODreODvOODieOBl+OBvuOBmeOAglxuMi4gV29yZFByZXNz566h55CG55S76Z2i44Gu44CM44OX44Op44Kw44Kk44OzID4g5paw6KaP6L+95YqgID4g44OX44Op44Kw44Kk44Oz44Gu44Ki44OD44OX44Ot44O844OJ44CN44GL44KJ44Kk44Oz44K544OI44O844Or44GX44CB5pyJ5Yq55YyW44GX44G+44GZ44CCXG4zLiDnrqHnkIbnlLvpnaLjgIxDb29raWXoqK3lrprjgI3jgafjg6Ljg7zjg4njg7vmlofoqIDjg7vjg5fjg6njgqTjg5Djgrfjg7zjg53jg6rjgrfjg7xVUkzjgpLoqK3lrprjgZfjgb7jgZnjgIIifQ==' ), true ); // phpcs:ignore
	if ( ! get_page_by_path( $a['slug'], OBJECT, 'wb_plugin' ) ) {
		$post_id = wp_insert_post( array( 'post_type' => 'wb_plugin', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'] ) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wb_category', 'プラグイン' );
			update_post_meta( $post_id, '_wb_badge', '無料' );
			update_post_meta( $post_id, '_wb_price_label', '無料' );
			update_post_meta( $post_id, '_wb_features', $a['features'] );
			$file = get_template_directory() . '/assets/img/products/' . $a['slug'] . '.png';
			if ( file_exists( $file ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$upload = wp_upload_bits( $a['slug'] . '.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $a['title'], 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
	}
	update_option( 'wb_cookie_setting_product_20261217', 1 );
} );

/* WeBlock Popup Banner product (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_popup_banner_product_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$a = json_decode( base64_decode( 'eyJzbHVnIjogInBvcHVwLWJhbm5lciIsICJ0aXRsZSI6ICJXZUJsb2NrIFBvcHVwIEJhbm5lciIsICJleGNlcnB0IjogIuODneODg+ODl+OCouODg+ODl+ODkOODiuODvOOCkuikh+aVsOS9nOaIkOOBl+OAgeODiOODquOCrOODvOODu+ihqOekuumgu+W6puODu+ihqOekuuODmuODvOOCuOODu+ODh+ODkOOCpOOCueadoeS7tuOCkuioreWumuOBp+OBjeOCi+WujOWFqOeEoeaWmeODl+ODqeOCsOOCpOODs+OAgiIsICJmZWF0dXJlcyI6ICLjg4jjg6rjgqzjg7w056iu77yI6YGF5bu2L+OCueOCr+ODreODvOODqy/pm6LohLHmhI/lm7PvvIlcbuihqOekuumgu+W6puODu+ODmuODvOOCuOadoeS7tlxu5Lit5aSuL+S4i+mDqC/lj7PkuIsv5bem5LiLIiwgImNvbnRlbnQiOiAiIyMg44GK55+l44KJ44Gb44O744Kt44Oj44Oz44Oa44O844Oz44KS44Od44OD44OX44Ki44OD44OX44GnXG5cbuOCu+ODvOODq+WRiuefpeOAgeODoeODq+ODnuOCrOeZu+mMsuOAgeOCr+ODvOODneODs+mFjeW4g+OBquOBqeOAgeimi+OBpuOBu+OBl+OBhOaDheWgseOCkuODneODg+ODl+OCouODg+ODl+ODkOODiuODvOOBp+ihqOekuuOBp+OBjeOBvuOBmeOAguODneODg+ODl+OCouODg+ODl+OBr+ikh+aVsOS9nOaIkOOBp+OBjeOAgeOBneOCjOOBnuOCjOadoeS7tuOCkuioreWumuOBp+OBjeOBvuOBmeOAglxuXG4jIyDooajnpLrjg4jjg6rjgqzjg7xcblxuLSDmmYLplpPntYzpgY7lvozvvIjnp5LmjIflrprvvIlcbi0g44K544Kv44Ot44O844Or546H77yIJeaMh+Wumu+8iVxuLSDpm6LohLHmhI/lm7PvvIjjg57jgqbjgrnjgYznlLvpnaLkuIrpg6jjgbjnp7vli5XvvIlcbi0g44GZ44GQ6KGo56S6XG5cbiMjIOihqOekuumgu+W6puOBqOadoeS7tlxuXG7mr47lm57vvI/jgrvjg4Pjgrfjg6fjg7Pjgasx5Zue77yPMeaXpeOBqzHlm57vvI8x6YCx6ZaT44GrMeWbnu+8j+S4gOW6puOBoOOBkeOAgeOBi+OCiemBuOOBueOBvuOBmeOAguihqOekuuODmuODvOOCuO+8iOOBmeOBueOBpuODu+ODiOODg+ODl+OBruOBv+ODu+aMh+WumuODmuODvOOCuOODu+mZpOWklu+8ieOAgeODh+ODkOOCpOOCue+8iFBDL+OCueODnuODm++8ieOAgeODreOCsOOCpOODs+eKtuaFi+OBp+OCgue1nuOCiui+vOOCgeOBvuOBmeOAglxuXG4jIyDjg4fjgrbjgqTjg7Ncblxu5Lit5aSu44Oi44O844OA44Or44O75LiL6YOo44OQ44O844O75Y+z5LiL44O75bem5LiL44GuNOS9jee9ruOAguOCv+OCpOODiOODq+ODu+acrOaWh+ODu+eUu+WDj+ODu+ODnOOCv+ODs++8iOaWh+iogOOBqFVSTO+8ieODu+OCouOCr+OCu+ODs+ODiOOCq+ODqeODvOOCkuioreWumuOBp+OBjeOBvuOBmeOAguiDjOaZr+OCr+ODquODg+OCr+OChEVzY+OCreODvOOBp+mWieOBmOOCi+WLleS9nOOBq+OCguWvvuW/nOOBl+OBpuOBhOOBvuOBmeOAglxuXG4jIyDjgqTjg7Pjgrnjg4jjg7zjg6vmlrnms5VcblxuMS4g44GT44Gu44Oa44O844K444GL44KJemlw44KS44OA44Km44Oz44Ot44O844OJ44GX44G+44GZ44CCXG4yLiBXb3JkUHJlc3PnrqHnkIbnlLvpnaLjga7jgIzjg5fjg6njgrDjgqTjg7MgPiDmlrDopo/ov73liqAgPiDjg5fjg6njgrDjgqTjg7Pjga7jgqLjg4Pjg5fjg63jg7zjg4njgI3jgYvjgonjgqTjg7Pjgrnjg4jjg7zjg6vjgZfjgIHmnInlirnljJbjgZfjgb7jgZnjgIJcbjMuIOeuoeeQhueUu+mdouOAjOODneODg+ODl+OCouODg+ODl+OAjeOBi+OCieS9nOaIkOOBl+OAgeWFrOmWi+OBmeOCi+OBqOihqOekuuOBleOCjOOBvuOBmeOAgiJ9' ), true ); // phpcs:ignore
	if ( ! get_page_by_path( $a['slug'], OBJECT, 'wb_plugin' ) ) {
		$post_id = wp_insert_post( array( 'post_type' => 'wb_plugin', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'] ) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wb_category', 'プラグイン' );
			update_post_meta( $post_id, '_wb_badge', '無料' );
			update_post_meta( $post_id, '_wb_price_label', '無料' );
			update_post_meta( $post_id, '_wb_features', $a['features'] );
			$file = get_template_directory() . '/assets/img/products/' . $a['slug'] . '.png';
			if ( file_exists( $file ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$upload = wp_upload_bits( $a['slug'] . '.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $a['title'], 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
	}
	update_option( 'wb_popup_banner_product_20261217', 1 );
} );

/* WeBlock CMS product (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_cms_product_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$a = json_decode( base64_decode( 'eyJzbHVnIjogIndlYmxvY2stY21zIiwgInRpdGxlIjogIldlQmxvY2sgQ01TIiwgImV4Y2VycHQiOiAi44K144O844OQ44O844Gr44Ki44OD44OX44Ot44O844OJ44GZ44KL44Gg44GR44Gn5qmf6IO944GZ44KLQ01T44CC44OH44O844K/44OZ44O844K55LiN6KaB44O75pyI6aGN44Gq44GX44CB44OH44K244Kk44Oz552A44Gb5pu/44GI44O744GK55+l44KJ44Gb44O744OV44Kp44O844Og5LuY44GN44Gn5a6M5YWo54Sh5paZ44CCIiwgImZlYXR1cmVzIjogIuOCouODg+ODl+ODreODvOODieOBoOOBkeOBp+WFrOmWi1xu44OH44K244Kk44Oz44OV44Os44O844OgNueorlxu44GK55+l44KJ44Gb44O744OV44Kp44O844Og5qiZ5rqW6KOF5YKZIiwgImNvbnRlbnQiOiAiIyMg44K144O844OQ44O844Gr44Ki44OD44OX44Ot44O844OJ44GZ44KL44Gg44GR44Gn44CB44K144Kk44OI44GM5a6M5oiQXG5cbldlQmxvY2sgQ01T44Gv44CB44OH44O844K/44OZ44O844K55LiN6KaB44O75pyI6aGN44Gq44GX44GuQ01T44Gn44GZ44CCemlw44KS6Kej5YeN44GX44Gm44K144O844OQ44O844Gr44Ki44OD44OX44Ot44O844OJ44GX44CB44OW44Op44Km44K244Gn6ZaL44GE44Gm44K144Kk44OI5ZCN44Go566h55CG44OR44K544Ov44O844OJ44KS6Kit5a6a44GZ44KL44Gg44GR44Gn5YWs6ZaL44Gn44GN44G+44GZ44CCTXlTUUzjga7kvZzmiJDjgoLjgIHjgqTjg7Pjgrnjg4jjg7zjg6vkvZzmpa3jgoLjgYLjgorjgb7jgZvjgpPjgIJcblxuIyMg5Lit6Lqr44Gv44Gd44Gu44G+44G+44CB44OH44K244Kk44Oz44Gg44GR552A44Gb5pu/44GIXG5cbuODmuODvOOCuOODu+aWh+eroOODu+eUu+WDj+OBr+OBneOBruOBvuOBvuOBq+OAgeODh+OCtuOCpOODs+ODleODrOODvOODoOOCkuWIh+OCiuabv+OBiOOBpuimi+OBn+ebruOCkuWkieOBiOOCieOCjOOBvuOBmeOAguODleODrOODvOODoOOBrzbnqK7poZ7vvIjjgrfjg7Pjg5fjg6vvvI/jg5Pjgrjjg43jgrnvvI/jgqvjg5XjgqfvvI/jg6Ljg4Djg7PvvI/jg5Xjg6zjg4Pjgrfjg6XvvI/jg5/jg4vjg57jg6vvvInjgIHjg4bjg7zjg57jgqvjg6njg7zjgoLoh6rnlLHjgavlpInmm7TjgafjgY3jgb7jgZnjgIJcblxuIyMg44K744Kv44K344On44Oz44KS57WE44G/5ZCI44KP44Gb44Gm44Oa44O844K45L2c5oiQXG5cbuODoeOCpOODs+ODk+OCuOODpeOCouODq+OAgeimi+WHuuOBl++8i+acrOaWh+OAgeeUu+WDj+OAgeOCq+ODvOODieS4gOimp+OAgeOCiOOBj+OBguOCi+izquWVj+OAgeOBiuefpeOCieOBm+S4gOimp+OAgUNUQeODkOODiuODvOOAgeOBiuWVj+OBhOWQiOOCj+OBm+ODleOCqeODvOODoOOBrjjnqK7poZ7jga7jgrvjgq/jgrfjg6fjg7PjgpLntYTjgb/lkIjjgo/jgZvjgabjg5rjg7zjgrjjgpLkvZzjgozjgb7jgZnjgILjg5rjg7zjgrjjga7ov73liqDjg7vjg6Hjg4vjg6Xjg7zooajnpLrjgoLnrqHnkIbnlLvpnaLjgYvjgonooYzjgYjjgb7jgZnjgIJcblxuIyMg44GK55+l44KJ44Gb44Go44GK5ZWP44GE5ZCI44KP44GbXG5cbuOBiuefpeOCieOBm+OBruaKleeov+ODu+e3qOmbhuOAgeOBiuWVj+OBhOWQiOOCj+OBm+ODleOCqeODvOODoOOBruWPl+S/oeeuseOCkuaomea6luijheWCmeOAgueUu+WDj+OCouODg+ODl+ODreODvOODieOBq+OCguWvvuW/nOOBl+OBpuOBhOOBvuOBmeOAglxuXG4jIyDjg5Djg4Pjgq/jgqLjg4Pjg5fjg7vlvJXjgaPotorjgZfjga/jgrPjg5Tjg7zjgaDjgZFcblxu44OH44O844K/44Gv44OV44Kh44Kk44Or77yIZGF0YS9zaXRlLmpzb27vvInjgajnlLvlg4/jg5Xjgqnjg6vjg4Djgavkv53lrZjjgZXjgozjgb7jgZnjgILjg5Djg4Pjgq/jgqLjg4Pjg5fjgoLjgrXjg7zjg5Djg7zjga7lvJXjgaPotorjgZfjgoLjgIHjg5Xjgqnjg6vjg4DjgpLjgrPjg5Tjg7zjgZnjgovjgaDjgZHjgafjgZnjgIJcblxuIyMg5L2/44GE5pa5XG5cbjEuIOOBk+OBruODmuODvOOCuOOBi+OCiXppcOOCkuODgOOCpuODs+ODreODvOODieOBl+OBpuino+WHjeOBl+OBvuOBmeOAglxuMi4g44OV44Kp44Or44OA44Gu5Lit6Lqr44KS44K144O844OQ44O844Gu5YWs6ZaL44OV44Kp44Or44OA44Gr44Ki44OD44OX44Ot44O844OJ44GX44G+44GZ44CCXG4zLiDjg5bjg6njgqbjgrbjgadVUkzjgpLplovjgY3jgIHjgrXjgqTjg4jlkI3jgajnrqHnkIbjg5Hjgrnjg6/jg7zjg4njgpLoqK3lrprjgZfjgb7jgZnjgIJcbjQuIOeuoeeQhueUu+mdou+8iD9hY3Rpb249bG9naW7vvInjgYvjgonjg5rjg7zjgrjjgoTjg4fjgrbjgqTjg7PjgpLnt6jpm4bjgZfjgb7jgZnjgIJcblxu5YuV5L2c55Kw5aKD77yaUEhQIDcuNOS7peS4iuOBjOWLleOBj+OCteODvOODkOODvO+8iOS4gOiIrOeahOOBquODrOODs+OCv+ODq+OCteODvOODkOODvOOBp+WIqeeUqOWPr+iDve+8iSJ9' ), true ); // phpcs:ignore
	if ( ! get_page_by_path( $a['slug'], OBJECT, 'wb_plugin' ) ) {
		$post_id = wp_insert_post( array( 'post_type' => 'wb_plugin', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'] ) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wb_category', 'Webアプリ' );
			update_post_meta( $post_id, '_wb_badge', '無料' );
			update_post_meta( $post_id, '_wb_price_label', '無料' );
			update_post_meta( $post_id, '_wb_features', $a['features'] );
			update_post_meta( $post_id, '_wb_download', get_template_directory_uri() . '/assets/downloads/weblock-cms-1.0.0.zip' );
			$file = get_template_directory() . '/assets/img/products/weblock-cms.png';
			if ( file_exists( $file ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$upload = wp_upload_bits( 'weblock-cms.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $a['title'], 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
	}
	update_option( 'wb_cms_product_20261217', 1 );
} );

/* WeBlock CMS download URL fix (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_cms_download_fix_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$post = get_page_by_path( 'weblock-cms', OBJECT, 'wb_plugin' );
	if ( $post ) {
		update_post_meta( $post->ID, '_wb_download_url', get_template_directory_uri() . '/assets/downloads/weblock-cms-1.0.0.zip' );
	}
	update_option( 'wb_cms_download_fix_20261217', 1 );
} );

/* WeBlock Recruiting product (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_recruiting_product_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$a = json_decode( base64_decode( 'eyJzbHVnIjogInJlY3J1aXRpbmciLCAidGl0bGUiOiAiV2VCbG9jayBSZWNydWl0aW5nIiwgImV4Y2VycHQiOiAi44OP44Ot44O844Ov44O844Kv5rGC5Lq656Wo44Gr5rqW5oug44GX44Gf6aCF55uu44Gn5rGC5Lq644Oa44O844K444KS5L2c5oiQ44CC5qSc57Si44O75b+c5Yuf5Y+X5LuY44O75b+c5Yuf566h55CG44O7Sm9iUG9zdGluZ+ani+mAoOWMluODh+ODvOOCv+OBvuOBp+WujOWFqOeEoeaWmeOAgiIsICJmZWF0dXJlcyI6ICLjg4/jg63jg7zjg6/jg7zjgq/mupbmi6Djga7msYLkurrnpajpoIXnm65cbuW/nOWLn+ODleOCqeODvOODoOODu+W/nOWLn+euoeeQhlxuSm9iUG9zdGluZ+ani+mAoOWMluODh+ODvOOCvyIsICJjb250ZW50IjogIiMjIOODj+ODreODvOODr+ODvOOCr+axguS6uuelqOOBq+a6luaLoOOBl+OBn+mgheebruOBp+axguS6uuODmuODvOOCuOOCkuS9nOaIkFxuXG5XZUJsb2NrIFJlY3J1aXRpbmfjga/jgIHoh6rnpL7jgrXjgqTjg4jjgavmsYLkurrjg5rjg7zjgrjjgpLkvZzjgaPjgablv5zli5/jgb7jgaflj5fjgZHku5jjgZHjgonjgozjgovjg5fjg6njgrDjgqTjg7PjgafjgZnjgILoqK3lrprpoIXnm67jga/jg4/jg63jg7zjg6/jg7zjgq/jga7msYLkurrnpajjgavmupbmi6DjgZfjgabjgYTjgovjga7jgafjgIHmsYLkurrnpajjga7lhoXlrrnjgpLjgZ3jga7jgb7jgb7ou6LoqJjjgafjgY3jgb7jgZnjgIJcblxuIyMg6Kit5a6a6aCF55uuXG5cbuS8muekvuWQjeODu+iBt+eoruODu+mbh+eUqOW9ouaFi+ODu+S7leS6i+WGheWuueODu+WwsealreWgtOaJgOODu+S6pOmAmuOCouOCr+OCu+OCueODu+e1puS4ju+8iOW9ouaFi++8j+S4i+mZkO+8j+S4iumZkO+8j+aJi+W9k+ODu+WbuuWumuaui+alreS7o+OBruWCmeiAg++8ieODu+iznuS4juODu+aYh+e1puODu+WwsealreaZgumWk+ODu+S8keaGqeODu+aZgumWk+WkluWKtOWDjeODu+S8keaXpeODu+W5tOmWk+S8keaXpeaVsOODu+S8keaah+WItuW6puODu+WKoOWFpeS/nemZuuODu+emj+WIqeWOmueUn+ODu+WtpuattOODu+W/heimgeOBque1jOmok+ODu+WFjeioseizh+agvOODu+W5tOm9ouWItumZkOODu+aOoeeUqOS6uuaVsOODu+mBuOiAg+aWueazleODu+W/nOWLn+abuOmhnuODu+WLn+mbhuacn+mZkOODu+ODquODouODvOODiOODr+ODvOOCr+WPr+WQpuOBvuOBp+OAgeaxguS6uuelqOOBrumgheebruOCkue2sue+heOBl+OBpuOBhOOBvuOBmeOAglxuXG4jIyDmsYLkurrkuIDopqfjg7vmpJzntKLjg7vlv5zli59cblxu5rGC5Lq65LiA6Kan44Oa44O844K477yIL2pvYnMv77yJ44Gr44Kt44O844Ov44O844OJ44O76ZuH55So5b2i5oWL44Gu5qSc57Si5LuY44GN44Gn6KGo56S644CC6Kmz57Sw44Oa44O844K444Gv5rGC5Lq656Wo5b2i5byP44Gu6KGo44Gn6KGo56S644GV44KM44CB44Gd44Gu44G+44G+5b+c5Yuf44OV44Kp44O844Og44GL44KJ5b+c5Yuf44Gn44GN44G+44GZ44CC5b+c5Yuf44Gv566h55CG55S76Z2i44CM5b+c5Yuf44CN44Gr5L+d5a2Y44GV44KM44CB5ouF5b2T6ICF44G444Gu6YCa55+l44Oh44O844Or44Go5b+c5Yuf6ICF44G444Gu6Ieq5YuV6L+U5L+h44KC6YCB5L+h44GV44KM44G+44GZ44CCXG5cbiMjIEpvYlBvc3Rpbmfmp4vpgKDljJbjg4fjg7zjgr9cblxuR29vZ2xl44GX44GU44Go5qSc57Si44Gr5a++5b+c44GX44GfSm9iUG9zdGluZ+ani+mAoOWMluODh+ODvOOCv+OCkuOAgeaxguS6uumgheebruOBi+OCieiHquWLleeUn+aIkOOBl+OBvuOBmeOAguS8muekvuWQjeODu+ODreOCtOODu+e1puS4juODu+WLpOWLmeWcsOODu+mbh+eUqOW9ouaFi+ODu+WLn+mbhuacn+mZkOODu+ODquODouODvOODiOWPr+WQpuOBvuOBp+WPjeaYoOOBleOCjOOAgeWHuuWKm+OBruOCquODsy/jgqrjg5XjgoTkvJrnpL7mg4XloLHjga/oqK3lrprnlLvpnaLjgaflpInmm7TjgafjgY3jgb7jgZnjgIJcblxuIyMg44Kk44Oz44K544OI44O844Or5pa55rOVXG5cbjEuIOOBk+OBruODmuODvOOCuOOBi+OCiXppcOOCkuODgOOCpuODs+ODreODvOODieOBl+OBvuOBmeOAglxuMi4gV29yZFByZXNz566h55CG55S76Z2i44Gu44CM44OX44Op44Kw44Kk44OzID4g5paw6KaP6L+95YqgID4g44OX44Op44Kw44Kk44Oz44Gu44Ki44OD44OX44Ot44O844OJ44CN44GL44KJ44Kk44Oz44K544OI44O844Or44GX44CB5pyJ5Yq55YyW44GX44G+44GZ44CCXG4zLiDnrqHnkIbnlLvpnaLjgIzmsYLkurrjgI3jgYvjgonmsYLkurrjgpLkvZzmiJDjgZfjgablhazplovjgZnjgovjgajjgIHkuIDopqfjg7voqbPntLDjg7vlv5zli5/jg5Xjgqnjg7zjg6DjgYzkvb/jgYjjgb7jgZnjgIIifQ==' ), true ); // phpcs:ignore
	if ( ! get_page_by_path( $a['slug'], OBJECT, 'wb_plugin' ) ) {
		$post_id = wp_insert_post( array( 'post_type' => 'wb_plugin', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'] ) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wb_category', 'プラグイン' );
			update_post_meta( $post_id, '_wb_badge', '無料' );
			update_post_meta( $post_id, '_wb_price_label', '無料' );
			update_post_meta( $post_id, '_wb_features', $a['features'] );
			$file = get_template_directory() . '/assets/img/products/recruiting.png';
			if ( file_exists( $file ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$upload = wp_upload_bits( 'recruiting.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $a['title'], 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
	}
	update_option( 'wb_recruiting_product_20261217', 1 );
} );

/* News title rename (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_news_rename_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$posts = get_posts( array( 'post_type' => 'wb_news', 'posts_per_page' => 20, 'post_status' => 'publish' ) );
	foreach ( $posts as $post ) {
		if ( false !== strpos( $post->post_title, 'アフィブロック' ) ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_title' => 'WeBlockを公開しました' ) );
		}
	}
	update_option( 'wb_news_rename_20261217', 1 );
} );

/* Old product names cleanup (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_old_names_fix_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$repls = array(
		'コンプリートSEO by WeBlock' => 'WeBlock SEO',
		'コンプリートSEO' => 'WeBlock SEO',
		'アフィブロック by WeBlock' => 'WeBlock Blocks',
		'アフィブロック' => 'WeBlock Blocks',
	);
	$posts = get_posts( array( 'post_type' => array( 'wb_plugin', 'post', 'page' ), 'posts_per_page' => 200, 'post_status' => array( 'publish', 'draft' ) ) );
	foreach ( $posts as $post ) {
		$content = str_replace( array_keys( $repls ), array_values( $repls ), $post->post_content );
		$excerpt = str_replace( array_keys( $repls ), array_values( $repls ), $post->post_excerpt );
		if ( $content !== $post->post_content || $excerpt !== $post->post_excerpt ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content, 'post_excerpt' => $excerpt ) );
		}
		foreach ( array( '_wbcs_title', '_wbcs_description', '_wseo_title', '_wseo_description' ) as $meta_key ) {
			$meta = get_post_meta( $post->ID, $meta_key, true );
			if ( $meta ) {
				$new = str_replace( array_keys( $repls ), array_values( $repls ), $meta );
				if ( $new !== $meta ) {
					update_post_meta( $post->ID, $meta_key, $new );
				}
			}
		}
	}
	update_option( 'wb_old_names_fix_20261217', 1 );
} );

/* WeBlock Rich Table product (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_rich_table_product_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$a = json_decode( base64_decode( 'eyJzbHVnIjogInJpY2gtdGFibGUiLCAidGl0bGUiOiAiV2VCbG9jayBSaWNoIFRhYmxlIiwgImV4Y2VycHQiOiAi6KGo44OW44Ot44OD44Kv77yL44Kw44Op44OV5aSJ5o+b44CC572r57ea44O76KaL5Ye644GX44O744K544Oe44Ob6KGo56S644KS6Kit5a6a44Gn44GN44CB5qOS44O75oqY44KM57ea44O75YaG44Gq44GpMTPnqK7poZ7jga7jgrDjg6njg5XjgavlpInmj5vjgafjgY3jgovlrozlhajnhKHmlpnjg5fjg6njgrDjgqTjg7PjgIIiLCAiZmVhdHVyZXMiOiAi6KGo4oaS44Kw44Op44OV5aSJ5o+bMTPnqK7poZ5cbue9q+e3muODu+imi+WHuuOBl+ODu+e4nuaooeanmOioreWumlxu44K544Oe44Ob44K544Kv44Ot44O844OrL+e4puS4puOBsyIsICJjb250ZW50IjogIiMjIOihqOOCkuWFpeWKm+OBl+OBn+OCieOAgeOBneOBruOBvuOBvuOCsOODqeODleOBq+WkieaPm+OBp+OBjeOCi1xuXG5XZUJsb2NrIFJpY2ggVGFibGXjga/jgIHooajvvIjjg4bjg7zjg5bjg6vvvInjg5bjg63jg4Pjgq/jgavjgrDjg6njg5XlpInmj5vmqZ/og73jgpLku5jjgZHjgZ/jg5fjg6njgrDjgqTjg7PjgafjgZnjgILooajjgpLlhaXlipvjgZfjgabjgrDjg6njg5Xjga7nqK7poZ7jgpLpgbjjgbbjgaDjgZHjgafjgIHmo5LjgrDjg6njg5Xjg7vmipjjgoznt5rjg7vlhobjgrDjg6njg5XjgarjganjgavlpInmj5vjgafjgY3jgb7jgZnjgILlpJbpg6jjg6njgqTjg5bjg6njg6rkuI3opoHjgafou73ph4/jgafjgZnjgIJcblxuIyMg44Kw44Op44OV44GvMTPnqK7poZ5cblxu57im5qOS44O75qiq5qOS44O756mN44G/5LiK44GS5qOS44O75oqY44KM57ea44O76Z2i44O756mN44G/5LiK44GS6Z2i44O75YaG44O744OJ44O844OK44OE44O744Os44O844OA44O844O75qW15bqn5qiZ44O75pWj5biD5Zuz44O744OQ44OW44Or44O76KSH5ZCI77yI5qOS77yL5oqY44KM57ea77yJ44GuMTPnqK7poZ7jgIJFeGNlbOOBp+OBiuOBquOBmOOBv+OBruOCsOODqeODleOBr+S4gOmAmuOCiuaPg+OBo+OBpuOBhOOBvuOBmeOAguihqOOBruS4i++8j+S4iu+8j+OCsOODqeODleOBruOBv++8j+WIh+OCiuabv+OBiOODnOOCv+ODs+S7mOOBjeOAgeOBruihqOekuuaWueazleOCgumBuOOBueOBvuOBmeOAglxuXG4jIyDooajjga7jg4fjgrbjgqTjg7PoqK3lrppcblxu572r57ea44Gu6Imy44Go5aSq44GV44CB6KaL5Ye644GX6KGM44O76KaL5Ye644GX5YiX44CB6KaL5Ye644GX44Gu6IOM5pmv6Imy44Go5paH5a2X6Imy44CB57ie5qih5qeY44CB5paH5a2X44Gu5a+E44Gb44CB44Kt44Oj44OX44K344On44Oz44KS6Kit5a6a44Gn44GN44G+44GZ44CC6KGM44O75YiX44Gu6L+95Yqg5YmK6Zmk44Gv44Oc44K/44Oz44Gn44CBRXhjZWzjgoTjgrnjg5fjg6zjg4Pjg4njgrfjg7zjg4jjgYvjgonjga7osrzjgorku5jjgZHjgqTjg7Pjg53jg7zjg4jjgavjgoLlr77lv5zjgZfjgabjgYTjgb7jgZnjgIJcblxuIyMg44K544Oe44Ob6KGo56S644KC6YG444G544KLXG5cbuOCueODnuODm+OBp+OBr+W3puWPs+OCueOCr+ODreODvOODq+OBq+OBmeOCi+OBi+OAgee4puS4puOBs+OBruOCq+ODvOODieihqOekuuOBq+OBmeOCi+OBi+OCkuWIh+OCiuabv+OBiOOCieOCjOOBvuOBmeOAguWIl+aVsOOBjOWkmuOBhOihqOOBp+OCguW0qeOCjOOBvuOBm+OCk+OAglxuXG4jIyDjgqTjg7Pjgrnjg4jjg7zjg6vmlrnms5VcblxuMS4g44GT44Gu44Oa44O844K444GL44KJemlw44KS44OA44Km44Oz44Ot44O844OJ44GX44G+44GZ44CCXG4yLiBXb3JkUHJlc3PnrqHnkIbnlLvpnaLjga7jgIzjg5fjg6njgrDjgqTjg7MgPiDmlrDopo/ov73liqAgPiDjg5fjg6njgrDjgqTjg7Pjga7jgqLjg4Pjg5fjg63jg7zjg4njgI3jgYvjgonjgqTjg7Pjgrnjg4jjg7zjg6vjgZfjgIHmnInlirnljJbjgZfjgb7jgZnjgIJcbjMuIOiomOS6i+e3qOmbhueUu+mdouOBp+OAjFdlQmxvY2sgUmljaCBUYWJsZeOAjeODluODreODg+OCr+OCkui/veWKoOOBl+OBvuOBmeOAgiJ9' ), true ); // phpcs:ignore
	if ( ! get_page_by_path( $a['slug'], OBJECT, 'wb_plugin' ) ) {
		$post_id = wp_insert_post( array( 'post_type' => 'wb_plugin', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'] ) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wb_category', 'プラグイン' );
			update_post_meta( $post_id, '_wb_badge', '無料' );
			update_post_meta( $post_id, '_wb_price_label', '無料' );
			update_post_meta( $post_id, '_wb_features', $a['features'] );
			$file = get_template_directory() . '/assets/img/products/rich-table.png';
			if ( file_exists( $file ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$upload = wp_upload_bits( 'rich-table.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $a['title'], 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
	}
	update_option( 'wb_rich_table_product_20261217', 1 );
} );

/* Convert column HTML tables to Rich Table blocks (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_column_tables_rich_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$posts = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 100, 'post_status' => 'publish' ) );
	foreach ( $posts as $post ) {
		if ( false === strpos( $post->post_content, '<table' ) ) { continue; }
		$content = preg_replace_callback( '/<table.*?<\/table>/s', function ( $m ) {
			preg_match_all( '/<tr[^>]*>(.*?)<\/tr>/s', $m[0], $rows );
			$cells = array();
			foreach ( $rows[1] as $row_html ) {
				preg_match_all( '/<t[hd][^>]*>(.*?)<\/t[hd]>/s', $row_html, $cols );
				$cells[] = array_map( function ( $c ) { return trim( wp_strip_all_tags( $c ) ); }, $cols[1] );
			}
			if ( ! $cells ) { return $m[0]; }
			$attrs = array(
				'cells' => $cells, 'headerRow' => true, 'headerCol' => true,
				'borderColor' => '#e3e7ee', 'headerBg' => '#f7f8fa', 'headerColor' => '#16181d',
				'mobileScroll' => true, 'mobileStack' => false, 'chartType' => 'none',
			);
			return '<!-- wp:weblock/rich-table ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE ) . ' /-->';
		}, $post->post_content );
		if ( $content !== $post->post_content ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content ) );
		}
	}
	update_option( 'wb_column_tables_rich_20261217', 1 );
} );

/* Rich Table header nowrap on existing blocks (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_rich_table_nowrap_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$posts = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 100, 'post_status' => 'publish' ) );
	foreach ( $posts as $post ) {
		if ( false === strpos( $post->post_content, 'weblock/rich-table' ) ) { continue; }
		$content = str_replace( '"chartType":"none"', '"chartType":"none","headerNoWrap":true', $post->post_content );
		if ( $content !== $post->post_content ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content ) );
		}
	}
	update_option( 'wb_rich_table_nowrap_20261217', 1 );
} );

/* Reset release history to 1.0.0 only (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_release_history_reset_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$products = get_option( 'weblock_update_server_products', array() );
	foreach ( $products as $slug => $product ) {
		$products[ $slug ]['history'] = array(
			array(
				'version'   => '1.0.0',
				'date'      => $product['updated_at'] ?? '2026-12-17',
				'changelog' => '初回リリースです。',
			),
		);
	}
	update_option( 'weblock_update_server_products', $products );
	update_option( 'wb_release_history_reset_20261217', 1 );
} );

/* Forum topic fields preset (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_forum_fields_preset_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$settings = get_option( 'weblock_forum_settings', array() );
	if ( is_array( $settings ) && empty( $settings['topic_fields'] ) ) {
		$settings['topic_fields'] = json_decode( base64_decode( 'W3sibGFiZWwiOiAi5a++6LGh44OX44Ot44OA44Kv44OIIiwgInR5cGUiOiAic2VsZWN0IiwgInJlcXVpcmVkIjogMSwgInBsYWNlaG9sZGVyIjogIuODl+ODreODgOOCr+ODiOOCkumBuOaKniIsICJoZWxwIjogIiIsICJvcHRpb25zIjogIiIsICJzb3VyY2UiOiAid2JfcGx1Z2luIiwgIndpZHRoIjogImZ1bGwiLCAic2VsZWN0MiI6IDF9LCB7ImxhYmVsIjogIueiuuiqjemgheebriIsICJ0eXBlIjogImNoZWNrYm94IiwgInJlcXVpcmVkIjogMCwgInBsYWNlaG9sZGVyIjogIiIsICJoZWxwIjogIiIsICJvcHRpb25zIjogIuOCiOOBj+OBguOCi+izquWVj+OCkuWFiOOBq+ODgeOCp+ODg+OCr+a4iOOBv+OBp+OBmVxu6YGO5Y6744Gr5ZCM44GY44KI44GG44Gq44OI44OU44OD44Kv44GM44Gq44GE44GL5qSc57Si5riI44G/44Gn44GZXG7jg5fjg6njgrDjgqTjg7PjgpLlgZzmraLjgZfjgabjgoLlkIzjgZjjgZPjgajjgYzotbfjgZPjgovjgZPjgajjgpLnorroqo3jgZfjgb7jgZfjgZ9cbuODh+ODleOCqeODq+ODiOODhuODvOODnuetieOAgeS7luOBruODhuODvOODnuOBp+OCguWQjOOBmOOBk+OBqOOBjOi1t+OBk+OCi+OBk+OBqOOCkueiuuiqjeOBl+OBvuOBl+OBn1xu6Ieq5YiG44Gn6L+95Yqg44GX44Gf44Kz44O844OJ44Gr5ZWP6aGM44GM44Gq44GE44GL44OB44Kn44OD44Kv5riI44G/44Gn44GZIiwgInNvdXJjZSI6ICIiLCAid2lkdGgiOiAiZnVsbCIsICJzZWxlY3QyIjogMH0sIHsibGFiZWwiOiAi5ZWP6aGM44GM56K66KqN44Gn44GN44KL44Oa44O844K444GuVVJMIiwgInR5cGUiOiAidXJsIiwgInJlcXVpcmVkIjogMSwgInBsYWNlaG9sZGVyIjogImh0dHBzOi8vZXhhbXBsZS5jb20iLCAiaGVscCI6ICJVUkzjgpLmj5DnpLrjgZfjgabjgYTjgZ/jgaDjgZHjgarjgYTloLTlkIjjga/jgIHlm57nrZTjgafjgY3jgarjgYTlj6/og73mgKfjgYzpq5jjgY/jgarjgorjgb7jgZnjgIIiLCAib3B0aW9ucyI6ICIiLCAic291cmNlIjogIiIsICJ3aWR0aCI6ICJmdWxsIiwgInNlbGVjdDIiOiAwfSwgeyJsYWJlbCI6ICLliKnnlKjkuK3jga7jg5fjg63jg4Djgq/jg4jjga7jg5Djg7zjgrjjg6fjg7MiLCAidHlwZSI6ICJ0ZXh0IiwgInJlcXVpcmVkIjogMSwgInBsYWNlaG9sZGVyIjogIjEuMC4wIOOBquOBqeOAgeeVquWPt+OBp+WFpeWKmyIsICJoZWxwIjogIiIsICJvcHRpb25zIjogIiIsICJzb3VyY2UiOiAiIiwgIndpZHRoIjogImhhbGYiLCAic2VsZWN0MiI6IDB9LCB7ImxhYmVsIjogIuWIqeeUqOS4reOBrldvcmRQcmVzc+ODkOODvOOCuOODp+ODsyIsICJ0eXBlIjogInRleHQiLCAicmVxdWlyZWQiOiAxLCAicGxhY2Vob2xkZXIiOiAiNi44IOOBquOBqeOAgeeVquWPt+OBp+WFpeWKmyIsICJoZWxwIjogIiIsICJvcHRpb25zIjogIiIsICJzb3VyY2UiOiAiIiwgIndpZHRoIjogImhhbGYiLCAic2VsZWN0MiI6IDB9LCB7ImxhYmVsIjogIuWIqeeUqOS4reOBrlBIUOODkOODvOOCuOODp+ODsyIsICJ0eXBlIjogInRleHQiLCAicmVxdWlyZWQiOiAwLCAicGxhY2Vob2xkZXIiOiAiOC4zIOOBquOBqeOAgeeVquWPt+OBp+WFpeWKmyIsICJoZWxwIjogIiIsICJvcHRpb25zIjogIiIsICJzb3VyY2UiOiAiIiwgIndpZHRoIjogImhhbGYiLCAic2VsZWN0MiI6IDB9LCB7ImxhYmVsIjogIuWIqeeUqOS4reOBruOCteODvOODkOODvOS8muekviIsICJ0eXBlIjogInRleHQiLCAicmVxdWlyZWQiOiAwLCAicGxhY2Vob2xkZXIiOiAiWOOCteODvOODkOODvOOAgUNvbm9IYeOBquOBqeOBruWQjeWJjeOCkuWFpeWKmyIsICJoZWxwIjogIiIsICJvcHRpb25zIjogIiIsICJzb3VyY2UiOiAiIiwgIndpZHRoIjogImhhbGYiLCAic2VsZWN0MiI6IDB9LCB7ImxhYmVsIjogIk9TIiwgInR5cGUiOiAidGV4dCIsICJyZXF1aXJlZCI6IDAsICJwbGFjZWhvbGRlciI6ICJNYWNPUywgV2luZG93cywgaVBob25lLCBBbmRyb2lkLCAuLi4iLCAiaGVscCI6ICIiLCAib3B0aW9ucyI6ICIiLCAic291cmNlIjogIiIsICJ3aWR0aCI6ICJoYWxmIiwgInNlbGVjdDIiOiAwfSwgeyJsYWJlbCI6ICLjg5bjg6njgqbjgrYiLCAidHlwZSI6ICJ0ZXh0IiwgInJlcXVpcmVkIjogMCwgInBsYWNlaG9sZGVyIjogIkNocm9tZSwgU2FmYXJpLCBFZGdlLCAuLi4iLCAiaGVscCI6ICIiLCAib3B0aW9ucyI6ICIiLCAic291cmNlIjogIiIsICJ3aWR0aCI6ICJoYWxmIiwgInNlbGVjdDIiOiAwfSwgeyJsYWJlbCI6ICLliKnnlKjkuK3jga7jg5fjg6njgrDjgqTjg7PkuIDopqciLCAidHlwZSI6ICJ0ZXh0YXJlYSIsICJyZXF1aXJlZCI6IDAsICJwbGFjZWhvbGRlciI6ICIiLCAiaGVscCI6ICIiLCAib3B0aW9ucyI6ICIiLCAic291cmNlIjogIiIsICJ3aWR0aCI6ICJmdWxsIiwgInNlbGVjdDIiOiAwfV0=' ), true ); // phpcs:ignore
		update_option( 'weblock_forum_settings', $settings );
	}
	update_option( 'wb_forum_fields_preset_20261217', 1 );
} );

/* Newsletter label preset (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_newsletter_label_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$settings = get_option( 'wbm_settings', array() );
	if ( is_array( $settings ) && empty( $settings['newsletter_label'] ) ) {
		$settings['newsletter_label'] = 'WeBlockからのお知らせ';
		update_option( 'wbm_settings', $settings );
	}
	update_option( 'wb_newsletter_label_20261217', 1 );
} );

/* KISARAGI product page wording (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_kisaragi_official_link_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$post = get_page_by_path( 'kisaragi', OBJECT, 'wb_plugin' );
	if ( $post ) {
		$content = str_replace( 'HTMLテンプレートを見る', '公式サイトへ', $post->post_content );
		if ( $content !== $post->post_content ) { wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content ) ); }
	}
	update_option( 'wb_kisaragi_official_link_20261217', 1 );
} );

/* Replace news announcement (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_news_official_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$old = get_posts( array( 'post_type' => 'wb_news', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $old as $id ) { wp_delete_post( $id, true ); }
	wp_insert_post( array(
		'post_type' => 'wb_news', 'post_status' => 'publish',
		'post_title' => '公式サイトを公開しました',
		'post_content' => 'WeBlockの公式サイトを公開しました。WordPressプラグイン・テーマ・HTMLテンプレート・Webアプリを、すべて無料で配布しています。',
	) );
	update_option( 'wb_news_official_20261217', 1 );
} );

/* KISARAGI product page refresh (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_kisaragi_page_refresh_20261217b' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$data = json_decode( base64_decode( 'eyJjb250ZW50IjogIktJU0FSQUdJ44Gv44CB44Ki44OV44Kj44Oq44Ko44Kk44OI44O744OW44Ot44Kw44O744Kz44O844Od44Os44O844OI44K144Kk44OI44O744Kq44Km44Oz44OJ44Oh44OH44Kj44Ki44G+44Gn44CB44OW44Ot44OD44Kv44Ko44OH44Kj44K/44Gg44GR44Gn5L2c44KK6L6844KB44KL54Sh5paZV29yZFByZXNz44OG44O844Oe44Gn44GZ44CC5bCC55So44OW44Ot44OD44KvMzLnqK7jgajjg5Hjgr/jg7zjg7MzOeeoruOAgeOCpuOCo+OCuOOCp+ODg+ODiOOCqOODquOCojIx44GL5omA44KS5YKZ44GI44CB44OH44K244Kk44Oz44OX44Oq44K744OD44OINOeoru+8iOOCueOCv+ODs+ODgOODvOODie+8j+OCs+ODvOODneODrOODvOODiO+8j+ODn+ODi+ODnuODq++8j+ODnuOCrOOCuOODs++8ieOBp+eUqOmAlOOBq+WQiOOCj+OBm+OBn+imi+OBn+ebruOCkuODr+ODs+OCr+ODquODg+OCr+OBp+WIh+OCiuabv+OBiOOCieOCjOOBvuOBmeOAguips+OBl+OBhOS9v+OBhOaWueOBqOODh+ODouOBr+WFrOW8j+OCteOCpOODiO+8iGh0dHBzOi8vd2VibG9jay53b3Jrcy9raXNhcmFnaS/vvInjgafnorroqo3jgafjgY3jgb7jgZnjgIJcblxuIyMg5Y+O55uK5YyW44KS5pSv44GI44KL6KiI5ris5qmf6IO9XG7luoPlkYrjgr/jgrDjgpLkuIDlhYPnrqHnkIbjgZfjgIHooajnpLrlm57mlbDjg7vjgq/jg6rjg4Pjgq/mlbDjg7tDVFLjgpLoqIjmuKzjgafjgY3jgb7jgZnjgIJDVEHjg5zjgr/jg7Pjga7jgq/jg6rjg4Pjgq/oqIjmuKzjgoTjgIFBQuODhuOCueODiO+8iOihqOekuuOCkuWbuuWumuOBl+OBpuavlOi8g++8ieOBq+OCguWvvuW/nOOAguOCouODleOCo+ODquOCqOOCpOODiOODquODs+OCr+OBruaIkOaenOOCkuOAgeaEn+immuOBp+OBr+OBquOBj+aVsOWtl+OBp+aUueWWhOOBp+OBjeOBvuOBmeOAglxuXG4jIyDoqJjkuovjgaXjgY/jgorjgpLpgJ/jgY/jgZnjgovjg5bjg63jg4Pjgq9cbuODqeODs+OCreODs+OCsDbjg4fjgrbjgqTjg7PvvIvjgqjjg4fjgqPjg4jjg6rjgqLjg6vlnovjgIHmipXnqL/jg6rjgrnjg4g344Os44Kk44Ki44Km44OI77yI44Kr44O844OJ77yP44K344Oz44OX44Or77yP44Oq44K544OI77yP44OW44Ot44Kw77yP44K144Og44ON44Kk44Or5aSn77yP44OG44Kt44K544OI77yP44OL44Ol44O844K577yJ44CBWW91VHViZeOCteODoOODjeOCpOODq+ihqOekuuOBqFBpUOi/veW+k+WGjeeUn+OAgeOBiuefpeOCieOBm+apn+iDveOBquOBqeOAgeiomOS6i+OBruimi+OBm+aWueOCkuixiuWvjOOBq+eUqOaEj+OBl+OBpuOBhOOBvuOBmeOAguOCquODquOCuOODiuODq1NWR+OCouOCpOOCs+ODszY456iu44Gv44OW44Ot44OD44Kv44KE44Oh44OL44Ol44O844Gn44Gd44Gu44G+44G+5L2/44GI44G+44GZ44CCXG5cbiMjIOOCueODnuODm+OBqFBD44Gu5bCO57ea6Kit6KiIXG7jgrnjg57jg5vlm7rlrprjg5Xjg4Pjgr/jg7zjga/jgqLjgqTjgrPjg7Pjg7voibLjg7vlpJbpg6jjgqLjgqTjgrPjg7Pjgb7jgafjgqvjgrnjgr/jg57jgqTjgrbjg7zjgafoqK3lrprjgafjgY3jgIFMUOeUqOOBruODnOOCv+ODs+Wei++8iOWFqOW5he+8jzUwLTUw77yPNzAtMzDvvI8zMC03MO+8ieOBq+OCguWvvuW/nOOAglBD44Gn44Gv5Y+z56uv44O75bem56uv44Gu44K144Kk44OJ6L+95b6T44Oc44K/44Oz44Gn44GK5ZWP44GE5ZCI44KP44Gb5bCO57ea44KS5bi45pmC6KGo56S644Gn44GN44G+44GZ44CCXG5cbiMjIOmrmOmAn+WMluOBqOenu+ihjOOBruOBl+OChOOBmeOBlVxu6auY6YCf5YyW44Gu5Z+65pys6Kit5a6a44GoUGpheO+8iOWIneacn09GRu+8ieOBq+WvvuW/nOOAguS7luODhuODvOODnuOBi+OCieOBruenu+ihjOOCkuWKqeOBkeOCi+S6kuaPm+OCt+ODp+ODvOODiOOCs+ODvOODie+8iOWIneacn09GRu+8ieOCgueUqOaEj+OBl+OBpuOBhOOBvuOBmeOAglxuXG4jIyDlrozlhajnhKHmlplcbktJU0FSQUdJ44Gv5a6M5YWo54Sh5paZ44Gn44GZ44CC5a2Q44OG44O844Oe44KC44GC44KP44Gb44Gm6YWN5biD44GX44Gm44GE44G+44GZ44CC5YWs5byP44K144Kk44OIIGh0dHBzOi8vd2VibG9jay53b3Jrcy9raXNhcmFnaS8g44Gn44Gv44OH44Oi44K144Kk44OI44Go5L2/44GE5pa544KS56K66KqN44Gn44GN44G+44GZ44CCIiwgImV4Y2VycHQiOiAi5bCC55So44OW44Ot44OD44KvMzLnqK7jg7vjg5Hjgr/jg7zjg7MzOeeoruOAgeW6g+WRiuioiOa4rOODu0FC44OG44K544OI44O744K544Oe44Ob5Zu65a6a44OV44OD44K/44O844G+44Gn5YKZ44GI44Gf5a6M5YWo54Sh5paZ44GuV29yZFByZXNz44OG44O844Oe44CCIiwgImZlYXR1cmVzIjogIuWwgueUqOODluODreODg+OCrzMy56iu44O744OR44K/44O844OzMznnqK5cbuW6g+WRiuOCv+OCsOS4gOWFg+euoeeQhu+8i+ihqOekuuODu+OCr+ODquODg+OCr+ioiOa4rFxu44K544Oe44Ob5Zu65a6a44OV44OD44K/44O877yPUEPjgrXjgqTjg4nov73lvpPjg5zjgr/jg7NcbuWujOWFqOeEoeaWmSJ9' ), true );
	$post = get_page_by_path( 'kisaragi', OBJECT, 'wb_plugin' );
	if ( $post && $data ) {
		wp_update_post( array( 'ID' => $post->ID, 'post_content' => $data['content'], 'post_excerpt' => $data['excerpt'] ) );
		update_post_meta( $post->ID, '_wb_features', $data['features'] );
	}
	update_option( 'wb_kisaragi_page_refresh_20261217b', 1 );
} );

/* KISARAGI product page pagination features (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_kisaragi_page_pagination_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$post = get_page_by_path( 'kisaragi', OBJECT, 'wb_plugin' );
	if ( $post && false === strpos( $post->post_content, 'ページ送りも選べます' ) ) {
		$content = str_replace( '## 完全無料', base64_decode( 'PGgyPuODmuODvOOCuOmAgeOCiuOCgumBuOOBueOBvuOBmTwvaDI+CjxwPuiomOS6i+S4gOimp+ODmuODvOOCuOOBruODmuODvOOCuOmAgeOCiuaWueW8j+OBr+OCq+OCueOCv+ODnuOCpOOCtuODvOOBp+mBuOaKnuOBp+OBjeOBvuOBme+8iOODmuODvOOCuOODjeODvOOCt+ODp+ODs++8j+mdnuWQjOacn+iqreOBv+i+vOOBv+ODu+OCguOBo+OBqOimi+OCi+ODnOOCv+ODs++8j+mdnuWQjOacn+iqreOBv+i+vOOBv+ODu+OCueOCr+ODreODvOODq+iHquWLle+8ieOAguaKleeov+ODquOCueODiOODluODreODg+OCr+OBp+OCguS4gOimp+ODmuODvOOCuOmBt+enu++8j+mdnuWQjOacn+iqreOBv+i+vOOBv++8iOODnOOCv+ODs+ODu+iHquWLle+8ieOCkuODluODreODg+OCr+OBlOOBqOOBq+mBuOOBueOAgeOAjOS4gOimp+OBuOOAjeODquODs+OCr+OBr+ODnOOCv+ODs+ihqOekuuOBqOODhuOCreOCueODiOihqOekuuOCkuWIh+OCiuabv+OBiOOCieOCjOOBvuOBmeOAgjwvcD4K' ) . "\n## 完全無料", $post->post_content );
		wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content ) );
	}
	update_option( 'wb_kisaragi_page_pagination_20261217', 1 );
} );

/* Fix KISARAGI pagination section markup (2026-12-17). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_kisaragi_page_pagination_fix_20261217' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$post = get_page_by_path( 'kisaragi', OBJECT, 'wb_plugin' );
	if ( $post ) {
		$content = str_replace( base64_decode( 'PGgyPuODmuODvOOCuOmAgeOCiuOCgumBuOOBueOBvuOBmTwvaDI+CjxwPuiomOS6i+S4gOimp+ODmuODvOOCuOOBruODmuODvOOCuOmAgeOCiuaWueW8j+OBr+OCq+OCueOCv+ODnuOCpOOCtuODvOOBp+mBuOaKnuOBp+OBjeOBvuOBme+8iOODmuODvOOCuOODjeODvOOCt+ODp+ODs++8j+mdnuWQjOacn+iqreOBv+i+vOOBv+ODu+OCguOBo+OBqOimi+OCi+ODnOOCv+ODs++8j+mdnuWQjOacn+iqreOBv+i+vOOBv+ODu+OCueOCr+ODreODvOODq+iHquWLle+8ieOAguaKleeov+ODquOCueODiOODluODreODg+OCr+OBp+OCguS4gOimp+ODmuODvOOCuOmBt+enu++8j+mdnuWQjOacn+iqreOBv+i+vOOBv++8iOODnOOCv+ODs+ODu+iHquWLle+8ieOCkuODluODreODg+OCr+OBlOOBqOOBq+mBuOOBueOAgeOAjOS4gOimp+OBuOOAjeODquODs+OCr+OBr+ODnOOCv+ODs+ihqOekuuOBqOODhuOCreOCueODiOihqOekuuOCkuWIh+OCiuabv+OBiOOCieOCjOOBvuOBmeOAgjwvcD4K' ), base64_decode( 'IyMg44Oa44O844K46YCB44KK44KC6YG444G544G+44GZCuiomOS6i+S4gOimp+ODmuODvOOCuOOBruODmuODvOOCuOmAgeOCiuaWueW8j+OBr+OCq+OCueOCv+ODnuOCpOOCtuODvOOBp+mBuOaKnuOBp+OBjeOBvuOBme+8iOODmuODvOOCuOODjeODvOOCt+ODp+ODs++8j+mdnuWQjOacn+iqreOBv+i+vOOBv+ODu+OCguOBo+OBqOimi+OCi+ODnOOCv+ODs++8j+mdnuWQjOacn+iqreOBv+i+vOOBv+ODu+OCueOCr+ODreODvOODq+iHquWLle+8ieOAguaKleeov+ODquOCueODiOODluODreODg+OCr+OBp+OCguS4gOimp+ODmuODvOOCuOmBt+enu++8j+mdnuWQjOacn+iqreOBv+i+vOOBv++8iOODnOOCv+ODs+ODu+iHquWLle+8ieOCkuODluODreODg+OCr+OBlOOBqOOBq+mBuOOBueOAgeOAjOS4gOimp+OBuOOAjeODquODs+OCr+OBr+ODnOOCv+ODs+ihqOekuuOBqOODhuOCreOCueODiOihqOekuuOCkuWIh+OCiuabv+OBiOOCieOCjOOBvuOBmeOAggo=' ), $post->post_content );
		if ( $content !== $post->post_content ) { wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content ) ); }
	}
	update_option( 'wb_kisaragi_page_pagination_fix_20261217', 1 );
} );

/* Password reset page (2026-12-18). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_password_reset_page_20261218' ) || ! current_user_can( 'publish_pages' ) ) { return; }
	if ( ! get_page_by_path( 'password-reset' ) ) {
		wp_insert_post( array(
			'post_type' => 'page', 'post_status' => 'publish',
			'post_title' => 'パスワード再設定', 'post_name' => 'password-reset',
			'post_content' => '[weblock_password_reset]',
		) );
	}
	update_option( 'wb_password_reset_page_20261218', 1 );
} );

/* News title to KISARAGI release (2026-12-18). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_news_kisaragi_20261218' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$news = get_posts( array( 'post_type' => 'wb_news', 'post_status' => 'any', 'numberposts' => 1 ) );
	if ( $news ) {
		wp_update_post( array(
			'ID' => $news[0]->ID,
			'post_title' => 'WordPressテーマ「KISARAGI」をリリースしました',
			'post_content' => 'WordPressテーマ「KISARAGI」をリリースしました。アフィリエイト・ブログ向けに、専用ブロックやカスタマイザーで自由に作れる無料テーマです。公式サイトでデモとマニュアルをご覧いただけます。',
		) );
	}
	update_option( 'wb_news_kisaragi_20261218', 1 );
} );

/* News title revert to official site announcement (2026-12-18). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_news_revert_20261218' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$news = get_posts( array( 'post_type' => 'wb_news', 'post_status' => 'any', 'numberposts' => 1 ) );
	if ( $news ) {
		wp_update_post( array(
			'ID' => $news[0]->ID,
			'post_title' => '公式サイトを公開しました',
			'post_content' => 'WeBlockの公式サイトを公開しました。WordPressプラグイン・テーマ・HTMLテンプレート・Webアプリを、すべて無料で配布しています。',
		) );
	}
	update_option( 'wb_news_revert_20261218', 1 );
} );

/* Beta badges for plugins, theme and CMS (2026-12-18). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_beta_badges_20261218' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$products = get_posts( array( 'post_type' => 'wb_plugin', 'post_status' => 'any', 'numberposts' => -1 ) );
	foreach ( $products as $product ) {
		$category = get_post_meta( $product->ID, '_wb_category', true );
		if ( in_array( $category, array( 'プラグイン', 'テーマ' ), true ) || 'weblock-cms' === $product->post_name ) {
			update_post_meta( $product->ID, '_wb_badge', 'ベータ版' );
		}
	}
	update_option( 'wb_beta_badges_20261218', 1 );
} );

/* CMS beta 0.0.1 download (2026-12-18). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_cms_beta_20261218' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$post = get_page_by_path( 'weblock-cms', OBJECT, 'wb_plugin' );
	if ( $post ) {
		update_post_meta( $post->ID, '_wb_download_url', content_url( 'themes/weblock/assets/downloads/weblock-cms-0.0.1.zip' ) );
	}
	update_option( 'wb_cms_beta_20261218', 1 );
} );

/* Beta history reset to v0.0.1 only (2026-12-18). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_beta_history_20261218' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$products = get_option( 'weblock_update_server_products', array() );
	foreach ( $products as $slug => $product ) {
		$products[ $slug ]['history'] = array(
			array(
				'version'   => '0.0.1',
				'date'      => $product['updated_at'] ?? '2026-12-18',
				'changelog' => 'ベータ版リリースです。',
			),
		);
	}
	update_option( 'weblock_update_server_products', $products );
	update_option( 'wb_beta_history_20261218', 1 );
} );


/* SESERAGI product (2026-12-18). */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_seseragi_product_20261218' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$a = json_decode( base64_decode( 'eyJzbHVnIjogInNlc2VyYWdpIiwgInRpdGxlIjogIlNFU0VSQUdJIiwgImV4Y2VycHQiOiAi5Zu955Sj44O75a6M5YWo54Sh5paZ44GuV2Vi5Yi25L2c6ICF5ZCR44GRV29yZFByZXNz44OG44O844Oe44CC44OV44OD44KvMTA056iu44Go44OG44Oz44OX44Os44O844OI6YOo5ZOBNTPlgIvjgafjgIHlrZDjg4bjg7zjg57jgYvjgonoh6rnlLHjgavjgqvjgrnjgr/jg57jgqTjgrrjgafjgY3jgb7jgZnjgIIiLCAiZmVhdHVyZXMiOiAi5Zu955SjV29yZFByZXNz44OG44O844OeXG7lrozlhajnhKHmlplcbuODleODg+OCrzEwNOeoruODu+mDqOWTgTUz5YCLIiwgImNvbnRlbnQiOiAiIyMg5Zu955Sj44O75a6M5YWo54Sh5paZ44CBV2Vi5Yi25L2c6ICF5ZCR44GR44OZ44O844K544OG44O844OeXG5TRVNFUkFHSeOBr+OAgeOCq+OCueOCv+ODnuOCpOOCuuWJjeaPkOOBp+S9nOOCi1dlYuWItuS9nOiAheWQkeOBkeOBruWbveeUo1dvcmRQcmVzc+ODhuODvOODnuOBp+OBmeOAguimquODhuODvOODnuOBr+OCouODg+ODl+ODh+ODvOODiOOBl+e2muOBkeOAgeOCq+OCueOCv+ODnuOCpOOCuuOBr+WtkOODhuODvOODnuOBq+mbhue0hOOBmeOCi+W9ouOCkuWJjeaPkOOBq+OBl+OBpuOBhOOBvuOBmeOAguWujOWFqOeEoeaWmeOBp+mFjeW4g+OBl+OBpuOBhOOBvuOBmeOAglxuXG4jIyDjg5Xjg4Pjgq/jgajjg4bjg7Pjg5fjg6zjg7zjg4jpg6jlk4FcbuOCouOCr+OCt+ODp+ODs+ODleODg+OCrzUx56iu44CB44OV44Kj44Or44K/44O844OV44OD44KvNTPnqK7jgIHjg4bjg7Pjg5fjg6zjg7zjg4jpg6jlk4E1M+WAi++8iOmDqOWTgeOBlOOBqOOBqzbjg5Xjg4Pjgq/oh6rli5XnlJ/miJDvvInjgpLnlKjmhI/jgILjg4bjg7zjg57jgpLnm7TmjqXnt6jpm4bjgZvjgZrjgIHlrZDjg4bjg7zjg57jgYvjgonooajnpLrjgpLlt67jgZfmm7/jgYjjg7vmi6HlvLXjgafjgY3jgb7jgZnjgIJcblxuIyMg6Kit5a6a44Go44OH44K244Kk44Oz5Z+655ukXG7jgqvjgrnjgr/jg57jgqTjgrbjg7zoqK3lrpo2OemgheebruOAgUNTU+WkieaVsDUx56iu44CB44Om44O844OG44Kj44Oq44OG44KjNTDnqK7jgIHjgrPjgqLjg5bjg63jg4Pjgq/nlKjjg5Hjgr/jg7zjg7MxMueoruOAguiRl+iAheODl+ODreODleOCo+ODvOODq+ioreWumu+8iOW9ueiBt+ODu+eUu+WDj+ODu1NOU+ODu+iRl+iAheOCueODqeODg+OCsOWkieabtO+8ieOBq+OCguWvvuW/nOOBl+OBpuOBhOOBvuOBmeOAglxuXG4jIyDopqrjg4bjg7zjg57vvIvlrZDjg4bjg7zjg57jgafphY3luINcbuODgOOCpuODs+ODreODvOODieOBr+imquODhuODvOODnuOBqOWtkOODhuODvOODnuOBrjLngrnjgrvjg4Pjg4jjgafjgZnjgILjgb7jgZrlhazlvI/jgrXjgqTjg4jjgaflrp/pmpvjga7ooajnpLrjgpLnorroqo3jgZfjgabjgY/jgaDjgZXjgYTjgIIifQ==' ), true ); // phpcs:ignore
	if ( ! get_page_by_path( $a['slug'], OBJECT, 'wb_plugin' ) ) {
		$post_id = wp_insert_post( array( 'post_type' => 'wb_plugin', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'] ) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wb_category', 'テーマ' );
			update_post_meta( $post_id, '_wb_badge', 'ベータ版' );
			update_post_meta( $post_id, '_wb_price_label', '無料' );
			update_post_meta( $post_id, '_wb_features', $a['features'] );
			$file = get_template_directory() . '/assets/img/products/seseragi.png';
			if ( file_exists( $file ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$upload = wp_upload_bits( 'seseragi.png', null, file_get_contents( $file ) ); // phpcs:ignore
				if ( empty( $upload['error'] ) ) {
					$attach_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $a['title'], 'post_status' => 'inherit' ), $upload['file'], $post_id );
					wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
					set_post_thumbnail( $post_id, $attach_id );
				}
			}
		}
	}
	update_option( 'wb_seseragi_product_20261218', 1 );
} );
