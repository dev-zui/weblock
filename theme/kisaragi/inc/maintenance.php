<?php
/**
 * KISARAGI maintenance mode + 404 page.
 *
 * メンテナンスモード（カスタマイザー「メンテナンス・404」）:
 * ON の間、管理者以外には全ページでメンテナンス画面を表示し、
 * HTTP 503 + Retry-After を返す。
 *
 * SEO上の扱い:
 * 503 + Retry-After は「一時的に利用できない」ことを検索エンジンに
 * 伝える正しい方法で、インデックスは維持され、再試行後に再クロール
 * される。noindex メタや X-Robots-Tag を付けるとインデックス削除の
 * 対象になり得るため、意図的に付けない。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** メンテナンスモードが有効か。 */
function kisaragi_maintenance_enabled() {
	return (bool) kisaragi_mod( 'maintenance_enabled' );
}

/**
 * 指定された固定ページ（公開済み）を取得する。
 * 未指定・非公開・削除済み・固定ページ以外は null。
 *
 * @param string $key 設定キー（maintenance_page / notfound_page）。
 * @return WP_Post|null
 */
function kisaragi_designated_page( $key ) {
	$page_id = (int) kisaragi_mod( $key );
	if ( ! $page_id ) {
		return null;
	}
	$page = get_post( $page_id );
	if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status ) {
		return null;
	}
	return $page;
}

/**
 * メンテナンス判定。管理者・管理画面・AJAX・Cron・REST・robots.txt は素通り。
 * ログイン画面は template_redirect を通らないため自然に除外される。
 */
function kisaragi_maintenance_gate() {
	if ( ! kisaragi_maintenance_enabled() ) {
		return;
	}
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_robots() ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}
	kisaragi_maintenance_render();
	exit;
}
add_action( 'template_redirect', 'kisaragi_maintenance_gate', 0 );

/** メンテナンス画面を出力する（503 + Retry-After、noindexは付けない）。 */
function kisaragi_maintenance_render() {
	$retry_after = (int) kisaragi_mod( 'maintenance_retry_after' );
	if ( ! in_array( $retry_after, array( 3600, 10800, 21600, 43200, 86400 ), true ) ) {
		$retry_after = 3600;
	}
	status_header( 503 );
	header( 'Retry-After: ' . $retry_after );
	nocache_headers();

	$title = trim( (string) kisaragi_mod( 'maintenance_title' ) );
	if ( '' === $title ) {
		$title = __( 'メンテナンス中です', 'kisaragi' );
	}
	// <title> はリクエスト先ページではなくメンテナンス画面のものにする。
	add_filter( 'pre_get_document_title', function () use ( $title ) {
		return $title . ' | ' . get_bloginfo( 'name' );
	} );
	// ログイン中（非管理者）でも管理バーは出さない。
	add_filter( 'show_admin_bar', '__return_false' );

	$page = kisaragi_designated_page( 'maintenance_page' );
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'ksg-maintenance' ); ?>>
<?php wp_body_open(); ?>
	<?php if ( $page ) : ?>
<main id="ksg-main" class="ksg-main ksg-maintenance__page ksg-entry__content">
		<?php
		// ヘッダー/フッターやコンテナで包まず、固定ページ側のデザインをそのまま出す。
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content フィルタ適用済みの本文。
		echo apply_filters( 'the_content', $page->post_content );
		?>
</main>
	<?php else : ?>
<main id="ksg-main" class="ksg-main ksg-maintenance__standard">
	<div class="ksg-maintenance__card">
		<p class="ksg-maintenance__site"><?php bloginfo( 'name' ); ?></p>
		<h1 class="ksg-maintenance__title"><?php echo esc_html( $title ); ?></h1>
		<?php
		$message = trim( (string) kisaragi_mod( 'maintenance_message' ) );
		if ( '' !== $message ) :
			?>
		<p class="ksg-maintenance__message"><?php echo nl2br( esc_html( $message ) ); ?></p>
		<?php endif; ?>
		<p class="ksg-maintenance__links">
			<?php if ( is_user_logged_in() ) : ?>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'ログアウト', 'kisaragi' ); ?></a>
			<?php endif; ?>
			<a href="<?php echo esc_url( wp_login_url( kisaragi_current_url() ) ); ?>"><?php esc_html_e( '管理者ログイン', 'kisaragi' ); ?></a>
		</p>
	</div>
</main>
	<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
	<?php
}

/** 現在のリクエストURL（ログイン後の戻り先用）。 */
function kisaragi_current_url() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- 出力時に esc_url / wp_login_url でエンコードされる。
	if ( ! is_string( $request_uri ) || '' === $request_uri || '/' !== $request_uri[0] ) {
		$request_uri = '/';
	}
	return home_url( $request_uri );
}

/** メンテナンスON中は管理画面に警告を出す。 */
function kisaragi_maintenance_admin_notice() {
	if ( ! kisaragi_maintenance_enabled() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$customize_url = admin_url( 'customize.php?autofocus[section]=ksg_maintenance' );
	?>
	<div class="notice notice-warning">
		<p>
			<?php esc_html_e( 'メンテナンスモードがONです。管理者以外にはメンテナンス画面が表示されています（503）。', 'kisaragi' ); ?>
			<a href="<?php echo esc_url( $customize_url ); ?>"><?php esc_html_e( 'カスタマイザーで設定を変更', 'kisaragi' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'kisaragi_maintenance_admin_notice' );
