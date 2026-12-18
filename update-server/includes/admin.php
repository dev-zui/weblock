<?php
/**
 * Admin screen: 「更新サーバー」product registry.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_us_admin_menu() {
	add_menu_page(
		'更新サーバー',
		'更新サーバー',
		'manage_options',
		'weblock-update-server',
		'weblock_us_admin_page',
		'dashicons-update',
		81
	);
}
add_action( 'admin_menu', 'weblock_us_admin_menu' );

/**
 * Handle the save form (one product per submit).
 */
function weblock_us_handle_save() {
	if ( ! isset( $_POST['weblock_us_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-update-server' ) );
	}
	check_admin_referer( 'weblock_us_save', 'weblock_us_nonce' );

	$slug     = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
	$products = weblock_us_products();
	if ( ! isset( $products[ $slug ] ) ) {
		wp_die( esc_html__( '不明なプロダクトです。', 'weblock-update-server' ) );
	}

	$all     = weblock_us_get_all();
	$current = isset( $all[ $slug ] ) ? $all[ $slug ] : array();

	$entry = array(
		'version'      => isset( $_POST['version'] ) ? sanitize_text_field( wp_unslash( $_POST['version'] ) ) : '',
		'requires'     => isset( $_POST['requires'] ) ? sanitize_text_field( wp_unslash( $_POST['requires'] ) ) : '',
		'tested'       => isset( $_POST['tested'] ) ? sanitize_text_field( wp_unslash( $_POST['tested'] ) ) : '',
		'requires_php' => isset( $_POST['requires_php'] ) ? sanitize_text_field( wp_unslash( $_POST['requires_php'] ) ) : '',
		'changelog'    => isset( $_POST['changelog'] ) ? wp_kses_post( wp_unslash( $_POST['changelog'] ) ) : '',
		'download_url' => isset( $current['download_url'] ) ? $current['download_url'] : '',
		'file_name'    => isset( $current['file_name'] ) ? $current['file_name'] : '',
		'updated_at'   => current_time( 'mysql' ),
	);

	// Optional zip upload into uploads/weblock-updates/.
	if ( ! empty( $_FILES['package']['name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below.
		$file = $_FILES['package']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$name = sanitize_file_name( wp_unslash( $file['name'] ) );
		if ( 'zip' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			wp_die( esc_html__( 'zipファイルのみアップロードできます。', 'weblock-update-server' ) );
		}
		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			wp_die( esc_html__( 'アップロードに失敗しました。', 'weblock-update-server' ) );
		}
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'weblock-updates';
		if ( ! wp_mkdir_p( $dir ) ) {
			wp_die( esc_html__( '保存先フォルダを作成できませんでした。', 'weblock-update-server' ) );
		}
		// Block directory listing; the zip itself stays downloadable.
		$index = $dir . '/index.html';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		$dest = $dir . '/' . $name;
		if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.WP.AlternativeFunctions.file_system_operations_move_uploaded_file
			wp_die( esc_html__( 'ファイルの保存に失敗しました。', 'weblock-update-server' ) );
		}
		$entry['download_url'] = set_url_scheme( trailingslashit( $uploads['baseurl'] ) . 'weblock-updates/' . $name, 'https' );
		$entry['file_name']    = $name;
	}

	$history = isset( $current['history'] ) && is_array( $current['history'] ) ? $current['history'] : array();
	if ( $entry['version'] && ( empty( $history ) || $history[0]['version'] !== $entry['version'] ) ) {
		array_unshift( $history, array(
			'version'   => $entry['version'],
			'date'      => $entry['updated_at'],
			'changelog' => $entry['changelog'],
		) );
	} elseif ( $history && $entry['changelog'] ) {
		$history[0]['changelog'] = $entry['changelog'];
	}
	$entry['history'] = $history;
	$all[ $slug ] = $entry;
	update_option( WEBLOCK_US_OPTION, $all );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'weblock-update-server',
				'updated' => $slug,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'weblock_us_handle_save' );

function weblock_us_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$products = weblock_us_products();
	$all      = weblock_us_get_all();
	$updated  = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap">
		<h1>更新サーバー</h1>
		<p>WeBlockプロダクトの最新バージョンとzipを登録します。クライアント側は
			<code><?php echo esc_html( rest_url( 'weblock-updates/v1/{slug}' ) ); ?></code>
			を参照して自動更新を行います。</p>
		<?php if ( $updated && isset( $products[ $updated ] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $products[ $updated ] ); ?> の更新情報を保存しました。</p></div>
		<?php endif; ?>

		<table class="widefat striped" style="margin-bottom:32px;">
			<thead><tr><th>プロダクト</th><th>slug</th><th>最新バージョン</th><th>zip</th><th>API</th></tr></thead>
			<tbody>
			<?php foreach ( $products as $slug => $name ) : ?>
				<?php $e = isset( $all[ $slug ] ) ? $all[ $slug ] : array(); ?>
				<tr>
					<td><strong><?php echo esc_html( $name ); ?></strong></td>
					<td><code><?php echo esc_html( $slug ); ?></code></td>
					<td><?php echo ! empty( $e['version'] ) ? esc_html( $e['version'] ) : '—'; ?></td>
					<td><?php echo ! empty( $e['file_name'] ) ? esc_html( $e['file_name'] ) : '—'; ?></td>
					<td><a href="<?php echo esc_url( rest_url( 'weblock-updates/v1/' . $slug ) ); ?>" target="_blank" rel="noopener">JSON</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php foreach ( $products as $slug => $name ) : ?>
			<?php $e = isset( $all[ $slug ] ) ? $all[ $slug ] : array(); ?>
			<div style="background:#fff;border:1px solid #dcdcde;border-left:4px solid #c80100;padding:16px 20px;margin-bottom:20px;">
				<h2 style="margin-top:0;"><?php echo esc_html( $name ); ?> <code style="font-size:13px;"><?php echo esc_html( $slug ); ?></code></h2>
				<form method="post" enctype="multipart/form-data">
					<?php wp_nonce_field( 'weblock_us_save', 'weblock_us_nonce' ); ?>
					<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="version-<?php echo esc_attr( $slug ); ?>">最新バージョン</label></th>
							<td><input type="text" class="regular-text" id="version-<?php echo esc_attr( $slug ); ?>" name="version"
								value="<?php echo esc_attr( $e['version'] ?? '' ); ?>" placeholder="1.0.0"></td>
						</tr>
						<tr>
							<th scope="row"><label for="package-<?php echo esc_attr( $slug ); ?>">zipファイル</label></th>
							<td>
								<input type="file" id="package-<?php echo esc_attr( $slug ); ?>" name="package" accept=".zip">
								<?php if ( ! empty( $e['download_url'] ) ) : ?>
									<p class="description">現在: <a href="<?php echo esc_url( $e['download_url'] ); ?>"><?php echo esc_html( $e['file_name'] ?? $e['download_url'] ); ?></a>（空欄なら維持）</p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="requires-<?php echo esc_attr( $slug ); ?>">対応WPバージョン（requires）</label></th>
							<td><input type="text" class="regular-text" id="requires-<?php echo esc_attr( $slug ); ?>" name="requires"
								value="<?php echo esc_attr( $e['requires'] ?? '' ); ?>" placeholder="6.0"></td>
						</tr>
						<tr>
							<th scope="row"><label for="tested-<?php echo esc_attr( $slug ); ?>">検証済みWPバージョン（tested）</label></th>
							<td><input type="text" class="regular-text" id="tested-<?php echo esc_attr( $slug ); ?>" name="tested"
								value="<?php echo esc_attr( $e['tested'] ?? '' ); ?>" placeholder="6.8"></td>
						</tr>
						<tr>
							<th scope="row"><label for="requires-php-<?php echo esc_attr( $slug ); ?>">PHP要件</label></th>
							<td><input type="text" class="regular-text" id="requires-php-<?php echo esc_attr( $slug ); ?>" name="requires_php"
								value="<?php echo esc_attr( $e['requires_php'] ?? '' ); ?>" placeholder="7.4"></td>
						</tr>
						<tr>
							<th scope="row"><label for="changelog-<?php echo esc_attr( $slug ); ?>">変更履歴（HTML可）</label></th>
							<td><textarea class="large-text" rows="5" id="changelog-<?php echo esc_attr( $slug ); ?>" name="changelog"><?php echo esc_textarea( $e['changelog'] ?? '' ); ?></textarea></td>
						</tr>
					</table>
					<?php submit_button( '保存', 'primary', 'submit', false ); ?>
				</form>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}
