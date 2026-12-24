<?php
/**
 * Settings: defaults, sanitization, admin page (shared WeBlock UI),
 * bulk conversion UI.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function weblock_image_conversion_default_settings() {
	return array(
		'format'       => 'webp',
		'quality'      => 82,
		'max_width'    => 0,
		'max_height'   => 0,
		'auto_convert' => 1,
		'keep_original' => 1,
		'rewrite_content_urls' => 1,
		'rewrite_meta_urls' => 1,
		'source_jpeg'  => 1,
		'source_png'   => 1,
		'source_gif'   => 1,
	);
}

/**
 * Saved settings merged with defaults.
 *
 * @return array
 */
function weblock_image_conversion_settings() {
	$saved = get_option( 'weblock_image_conversion_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( weblock_image_conversion_default_settings(), $saved );
}

/**
 * Sanitize settings.
 *
 * @param mixed $in Raw input.
 * @return array
 */
function weblock_image_conversion_sanitize_settings( $in ) {
	$in     = is_array( $in ) ? $in : array();
	$format = isset( $in['format'] ) ? sanitize_key( $in['format'] ) : 'webp';
	if ( ! in_array( $format, array( 'webp', 'avif', 'both', 'none' ), true ) ) {
		$format = 'webp';
	}
	return array(
		'format'        => $format,
		'quality'       => max( 1, min( 100, absint( $in['quality'] ?? 82 ) ) ),
		'max_width'     => absint( $in['max_width'] ?? 0 ),
		'max_height'    => absint( $in['max_height'] ?? 0 ),
		'auto_convert'  => empty( $in['auto_convert'] ) ? 0 : 1,
		'keep_original' => empty( $in['keep_original'] ) ? 0 : 1,
		'rewrite_content_urls' => empty( $in['rewrite_content_urls'] ) ? 0 : 1,
		'rewrite_meta_urls' => empty( $in['rewrite_meta_urls'] ) ? 0 : 1,
		'source_jpeg'   => empty( $in['source_jpeg'] ) ? 0 : 1,
		'source_png'    => empty( $in['source_png'] ) ? 0 : 1,
		'source_gif'    => empty( $in['source_gif'] ) ? 0 : 1,
	);
}

function weblock_image_conversion_register_settings() {
	register_setting(
		'weblock_image_conversion',
		'weblock_image_conversion_settings',
		'weblock_image_conversion_sanitize_settings'
	);
}
add_action( 'admin_init', 'weblock_image_conversion_register_settings' );

function weblock_image_conversion_admin_menu() {
	add_menu_page(
		__( 'WeBlock Image Conversion', 'weblock-image-conversion' ),
		__( 'Image Conversion', 'weblock-image-conversion' ),
		'manage_options',
		'weblock-image-conversion',
		'weblock_image_conversion_settings_page',
		'dashicons-format-image',
		59
	);
}
add_action( 'admin_menu', 'weblock_image_conversion_admin_menu' );

function weblock_image_conversion_admin_assets( $hook ) {
	if ( 'toplevel_page_weblock-image-conversion' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'weblock-admin-ui', WEBLOCK_IMAGE_CONVERSION_URL . 'assets/css/admin-ui.css', array(), WEBLOCK_IMAGE_CONVERSION_VERSION );
	wp_enqueue_style( 'weblock-image-conversion-admin', WEBLOCK_IMAGE_CONVERSION_URL . 'assets/css/admin.css', array( 'weblock-admin-ui' ), WEBLOCK_IMAGE_CONVERSION_VERSION );
	wp_enqueue_script( 'weblock-image-conversion-admin', WEBLOCK_IMAGE_CONVERSION_URL . 'assets/js/admin.js', array(), WEBLOCK_IMAGE_CONVERSION_VERSION, true );
	wp_localize_script(
		'weblock-image-conversion-admin',
		'wbicAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wbic_bulk' ),
			'cleanupNonce' => wp_create_nonce( 'wbic_cleanup' ),
			'i18n'    => array(
				'running' => __( '変換中…', 'weblock-image-conversion' ),
				'done'    => __( '一括変換が完了しました。', 'weblock-image-conversion' ),
				'error'   => __( 'エラーが発生しました。', 'weblock-image-conversion' ),
				/* translators: %d: remaining count. */
				'remaining' => __( '残り %d 件', 'weblock-image-conversion' ),
				'confirmDeleteOriginals' => __( '削除可能な元ファイルをすべて削除します。削除したファイルは戻せません。よろしいですか？', 'weblock-image-conversion' ),
				'confirmDeleteOne' => __( 'この画像の元ファイルを削除します。削除したファイルは戻せません。よろしいですか？', 'weblock-image-conversion' ),
				'deleting' => __( '削除中…', 'weblock-image-conversion' ),
				'deleteDone' => __( '削除が完了しました。画面を再読み込みします。', 'weblock-image-conversion' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_image_conversion_admin_assets' );

/**
 * Shared admin topbar.
 *
 * @param string $active Active nav key.
 */
function weblock_image_conversion_admin_topbar( $active ) {
	$nav = array(
		'settings' => array( __( '設定・一括変換', 'weblock-image-conversion' ), 'admin.php?page=weblock-image-conversion' ),
		'media'    => array( __( 'メディアライブラリ', 'weblock-image-conversion' ), 'upload.php' ),
	);
	?>
	<div class="wb-ui-topbar">
		<div class="wb-ui-brand">
			<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_IMAGE_CONVERSION_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_IMAGE_CONVERSION_VERSION ); ?>" alt="WeBlock">
			<span class="wb-ui-brand__sep"></span>
			<span class="wb-ui-brand__name">Image Conversion</span>
			<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_IMAGE_CONVERSION_VERSION ); ?></span>
		</div>
		<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'WeBlock Image Conversion', 'weblock-image-conversion' ); ?>">
			<?php foreach ( $nav as $key => $item ) : ?>
				<a class="wb-ui-nav__link<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( $item[1] ) ); ?>"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php
}

function weblock_image_conversion_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s       = weblock_image_conversion_settings();
	$support = weblock_image_conversion_support();
	$pending = (int) weblock_image_conversion_bulk_query( 1 )->found_posts;
	?>
	<div class="wrap wb-ui wbic-admin">
		<div class="wb-ui-header">
			<?php weblock_image_conversion_admin_topbar( 'settings' ); ?>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1><?php esc_html_e( '画像変換設定', 'weblock-image-conversion' ); ?></h1>
					<p class="wb-ui-header__desc"><?php esc_html_e( 'アップロードした画像をWebP / AVIFに自動変換して、サイトを高速化します。', 'weblock-image-conversion' ); ?></p>
				</div>
			</div>
		</div>
		<hr class="wp-header-end">

		<?php if ( ! $support['webp'] && ! $support['avif'] ) : ?>
			<div class="notice notice-error"><p><strong><?php esc_html_e( 'このサーバーはWebPにもAVIFにも対応していないため、画像変換は利用できません。PHPのImagickまたはGD拡張をご確認ください。', 'weblock-image-conversion' ); ?></strong></p></div>
		<?php elseif ( ! $support['avif'] ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'このサーバーはAVIF非対応です。AVIFへの変換は利用できません（WebPは利用できます）。', 'weblock-image-conversion' ); ?></p></div>
		<?php elseif ( ! $support['webp'] ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'このサーバーはWebP非対応です。WebPへの変換は利用できません（AVIFは利用できます）。', 'weblock-image-conversion' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'weblock_image_conversion' ); ?>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '変換設定', 'weblock-image-conversion' ); ?></h2>
					<p class="wb-ui-card__desc">
						<?php
						printf(
							/* translators: 1: WebP support, 2: AVIF support. */
							esc_html__( 'サーバー対応状況: WebP %1$s / AVIF %2$s', 'weblock-image-conversion' ),
							$support['webp'] ? esc_html__( '対応', 'weblock-image-conversion' ) : esc_html__( '非対応', 'weblock-image-conversion' ),
							$support['avif'] ? esc_html__( '対応', 'weblock-image-conversion' ) : esc_html__( '非対応', 'weblock-image-conversion' )
						);
						?>
					</p>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( '変換先フォーマット', 'weblock-image-conversion' ); ?></th>
						<td>
							<div class="wb-ui-chips">
								<label class="wb-ui-chip"><input type="radio" name="weblock_image_conversion_settings[format]" value="webp" <?php checked( $s['format'], 'webp' ); disabled( ! $support['webp'] ); ?>> WebP<?php echo $support['webp'] ? '' : esc_html__( '（非対応）', 'weblock-image-conversion' ); ?></label>
								<label class="wb-ui-chip"><input type="radio" name="weblock_image_conversion_settings[format]" value="avif" <?php checked( $s['format'], 'avif' ); disabled( ! $support['avif'] ); ?>> AVIF<?php echo $support['avif'] ? '' : esc_html__( '（非対応）', 'weblock-image-conversion' ); ?></label>
								<label class="wb-ui-chip"><input type="radio" name="weblock_image_conversion_settings[format]" value="both" <?php checked( $s['format'], 'both' ); disabled( ! $support['webp'] || ! $support['avif'] ); ?>> <?php esc_html_e( '両方', 'weblock-image-conversion' ); ?></label>
								<label class="wb-ui-chip"><input type="radio" name="weblock_image_conversion_settings[format]" value="none" <?php checked( $s['format'], 'none' ); ?>> <?php esc_html_e( '変換しない', 'weblock-image-conversion' ); ?></label>
							</div>
							<p class="description"><?php esc_html_e( '「両方」の場合、WebPとAVIFの両方を生成し、添付画像自体はAVIF（非対応時はWebP）に差し替わります。', 'weblock-image-conversion' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( '画質（1〜100）', 'weblock-image-conversion' ); ?></th>
						<td>
							<input type="number" min="1" max="100" name="weblock_image_conversion_settings[quality]" value="<?php echo esc_attr( $s['quality'] ); ?>">
							<p class="description"><?php esc_html_e( '数値が大きいほど高画質・大容量になります。目安は75〜85です。', 'weblock-image-conversion' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( '最大サイズ（リサイズ）', 'weblock-image-conversion' ); ?></th>
						<td>
							<label><?php esc_html_e( '最大幅', 'weblock-image-conversion' ); ?> <input type="number" min="0" name="weblock_image_conversion_settings[max_width]" value="<?php echo esc_attr( $s['max_width'] ); ?>"> px</label>
							<label style="margin-left:16px;"><?php esc_html_e( '最大高さ', 'weblock-image-conversion' ); ?> <input type="number" min="0" name="weblock_image_conversion_settings[max_height]" value="<?php echo esc_attr( $s['max_height'] ); ?>"> px</label>
							<p class="description"><?php esc_html_e( '変換時にこのサイズ以内へ縮小します（拡大はしません）。0は無制限です。', 'weblock-image-conversion' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( '変換対象の元フォーマット', 'weblock-image-conversion' ); ?></th>
						<td>
							<div class="wb-ui-chips">
								<label class="wb-ui-chip"><input type="checkbox" name="weblock_image_conversion_settings[source_jpeg]" value="1" <?php checked( ! empty( $s['source_jpeg'] ) ); ?>> JPEG</label>
								<label class="wb-ui-chip"><input type="checkbox" name="weblock_image_conversion_settings[source_png]" value="1" <?php checked( ! empty( $s['source_png'] ) ); ?>> PNG</label>
								<label class="wb-ui-chip"><input type="checkbox" name="weblock_image_conversion_settings[source_gif]" value="1" <?php checked( ! empty( $s['source_gif'] ) ); ?>> GIF</label>
							</div>
							<p class="description"><?php esc_html_e( 'アニメーションGIFは自動で対象外になります。透過PNGの透過は保持されます。', 'weblock-image-conversion' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'アップロード時の自動変換', 'weblock-image-conversion' ); ?></th>
						<td>
							<label class="wb-ui-toggle"><input type="checkbox" name="weblock_image_conversion_settings[auto_convert]" value="1" <?php checked( ! empty( $s['auto_convert'] ) ); ?>> <span><?php esc_html_e( 'アップロード時に自動で変換する', 'weblock-image-conversion' ); ?></span></label>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( '元の画像', 'weblock-image-conversion' ); ?></th>
						<td>
							<label class="wb-ui-toggle"><input type="checkbox" name="weblock_image_conversion_settings[keep_original]" value="1" <?php checked( ! empty( $s['keep_original'] ) ); ?>> <span><?php esc_html_e( '変換後も元の画像ファイルをサーバーに残す', 'weblock-image-conversion' ); ?></span></label>
							<p class="description"><?php esc_html_e( 'オフにすると、変換後に元のファイル（と旧サムネイル）を削除して容量を節約します。添付画像自体はどちらの場合も変換後のファイルに差し替わります。', 'weblock-image-conversion' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( '本文内の旧URL書き換え', 'weblock-image-conversion' ); ?></th>
						<td>
							<label class="wb-ui-toggle"><input type="checkbox" name="weblock_image_conversion_settings[rewrite_content_urls]" value="1" <?php checked( ! empty( $s['rewrite_content_urls'] ) ); ?>> <span><?php esc_html_e( '既存画像の変換時に、投稿本文内の旧URLを新しいURLに書き換える', 'weblock-image-conversion' ); ?></span></label>
							<p class="description"><?php esc_html_e( 'フルURL・相対パス・サムネイルサイズのURLに対応します。書き換えた投稿は変更前の本文をバックアップし、下の「本文URL書き換えのバックアップ」から元に戻せます。アップロード時の自動変換では書き換えません。', 'weblock-image-conversion' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'カスタムフィールド内の旧URL書き換え', 'weblock-image-conversion' ); ?></th>
						<td>
							<label class="wb-ui-toggle"><input type="checkbox" name="weblock_image_conversion_settings[rewrite_meta_urls]" value="1" <?php checked( ! empty( $s['rewrite_meta_urls'] ) ); ?>> <span><?php esc_html_e( '既存画像の変換時に、カスタムフィールド（postmeta）内の旧URLを新しいURLに書き換える', 'weblock-image-conversion' ); ?></span></label>
							<p class="description"><?php esc_html_e( 'フルURL・相対パス・サムネイルサイズのURLに対応し、配列やオブジェクト形式で保存された値の中のURLも安全に書き換えます。添付ID（数値）で保存された値は自動で追随するため変更しません。書き換えたフィールドは変更前の値をバックアップし、下の「URL書き換えのバックアップ」から元に戻せます。対象は投稿のカスタムフィールド（postmeta）のみで、ユーザー・タームのメタやオプション（テーマ設定など）は書き換えません。アップロード時の自動変換では書き換えません。', 'weblock-image-conversion' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-footer-actions">
				<?php submit_button( null, 'primary', 'submit', false ); ?>
			</div>
		</form>

		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( '既存画像の一括変換', 'weblock-image-conversion' ); ?></h2>
				<p class="wb-ui-card__desc"><?php esc_html_e( 'メディアライブラリ内の未変換画像を、上記の設定でまとめて変換します。変換した画像は添付画像自体が差し替わり（同じ添付IDのままです）、設定がオンの場合は投稿本文内・カスタムフィールド内に直書きされた旧URLも新しいURLに書き換えます。', 'weblock-image-conversion' ); ?></p>
			</div>
			<p>
				<?php
				printf(
					/* translators: %d: number of unconverted images. */
					esc_html__( '未変換の画像: %d 件', 'weblock-image-conversion' ),
					(int) $pending
				);
				?>
			</p>
			<p>
				<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbic-bulk-start" <?php disabled( 0 === $pending || ! weblock_image_conversion_target_formats( $s ) ); ?>>
					<?php esc_html_e( '一括変換を開始', 'weblock-image-conversion' ); ?>
				</button>
				<span id="wbic-bulk-status" aria-live="polite"></span>
			</p>
			<div class="wbic-progress" hidden>
				<div class="wbic-progress__bar" id="wbic-bulk-bar"></div>
			</div>
			<ul class="wbic-bulk-log" id="wbic-bulk-log"></ul>
			<p class="description"><?php esc_html_e( '変換できない画像（アニメーションGIFなど）はスキップされ、次回以降の対象から外れます。1件ずつ変換したい場合はメディアライブラリの各画像の「WebPに変換」「AVIFに変換」から行えます。', 'weblock-image-conversion' ); ?></p>
		</div>

		<?php weblock_image_conversion_render_cleanup_section(); ?>

		<?php weblock_image_conversion_render_backups_section(); ?>
	</div>
	<?php
}

/**
 * When settings change, previously skipped images become bulk targets again.
 */
function weblock_image_conversion_clear_skipped() {
	delete_post_meta_by_key( '_wbic_skip' );
}
add_action( 'update_option_weblock_image_conversion_settings', 'weblock_image_conversion_clear_skipped' );
