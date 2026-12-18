<?php
/**
 * Admin settings screen (single page: XML / HTML / advanced sections).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_sitemap_admin_menu() {
	add_options_page(
		__( 'WeBlock XML Sitemap', 'weblock-sitemap' ),
		__( 'サイトマップ', 'weblock-sitemap' ),
		'manage_options',
		'weblock-sitemap',
		'weblock_sitemap_settings_page'
	);
}
add_action( 'admin_menu', 'weblock_sitemap_admin_menu' );

function weblock_sitemap_register_settings() {
	register_setting(
		'wbsm_settings_group',
		'wbsm_settings',
		array( 'sanitize_callback' => 'weblock_sitemap_sanitize_settings' )
	);
}
add_action( 'admin_init', 'weblock_sitemap_register_settings' );

/**
 * Admin assets: shared WeBlock UI (admin-ui.css) + plugin tweaks.
 *
 * @param string $hook Current admin page hook.
 */
function weblock_sitemap_admin_assets( $hook ) {
	if ( 'settings_page_weblock-sitemap' !== $hook ) {
		return;
	}
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_SITEMAP_URL . 'assets/css/admin-ui.css',
		array(),
		WEBLOCK_SITEMAP_VERSION
	);
	wp_enqueue_style(
		'weblock-sitemap-admin',
		WEBLOCK_SITEMAP_URL . 'assets/css/admin.css',
		array( 'weblock-admin-ui' ),
		WEBLOCK_SITEMAP_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_sitemap_admin_assets' );

/**
 * Shared admin header: brand bar + page title.
 */
function weblock_sitemap_admin_header() {
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_SITEMAP_URL . 'assets/weblock-logo.png' ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">XML Sitemap</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_SITEMAP_VERSION ); ?></span>
			</div>
		</div>
		<div class="wb-ui-header__row">
			<div class="wb-ui-header__main">
				<h1><?php esc_html_e( 'WeBlock XML Sitemap', 'weblock-sitemap' ); ?></h1>
				<p class="wb-ui-header__desc"><?php esc_html_e( 'XMLサイトマップはこのプラグインが /sitemap.xml を所有します（サイトマップインデックス形式）。他のSEOプラグインのサイトマップ機能と併用する場合は、どちらか一方を無効にしてください。', 'weblock-sitemap' ); ?></p>
			</div>
			<div class="wb-ui-header__actions">
				<a class="wb-ui-btn" href="<?php echo esc_url( home_url( '/sitemap.xml' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( home_url( '/sitemap.xml' ) ); ?></a>
			</div>
		</div>
	</div>
	<?php
}

function weblock_sitemap_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s       = weblock_sitemap_settings();
	$types   = weblock_sitemap_available_post_types();
	$enabled = (array) $s['post_types'];
	?>
	<div class="wrap wb-ui">
		<?php weblock_sitemap_admin_header(); ?>
		<nav class="wb-ui-tabs">
			<a href="#wbsm-sec-xml"><?php esc_html_e( 'XMLサイトマップ', 'weblock-sitemap' ); ?></a>
			<a href="#wbsm-sec-html"><?php esc_html_e( 'HTMLサイトマップ', 'weblock-sitemap' ); ?></a>
			<a href="#wbsm-sec-advanced"><?php esc_html_e( '詳細', 'weblock-sitemap' ); ?></a>
		</nav>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbsm_settings_group' ); ?>

			<div class="wb-ui-card" id="wbsm-sec-xml">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( 'XMLサイトマップ', 'weblock-sitemap' ); ?></h2>
			</div>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'XMLサイトマップ', 'weblock-sitemap' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbsm_settings[xml_enabled]" value="1" <?php checked( $s['xml_enabled'] ); ?>>
							<span><?php esc_html_e( '/sitemap.xml を出力する', 'weblock-sitemap' ); ?></span>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( '対象投稿タイプ', 'weblock-sitemap' ); ?></th>
					<td>
						<?php foreach ( $types as $type => $obj ) : ?>
							<p class="wbsm-type-row">
								<label class="wb-ui-chip">
									<input type="checkbox" name="wbsm_settings[post_types][]" value="<?php echo esc_attr( $type ); ?>"
										<?php checked( in_array( $type, $enabled, true ) ); ?>>
									<span><?php echo esc_html( $obj->labels->name ); ?>（<?php echo esc_html( $type ); ?>）</span>
								</label>
								<label class="wbsm-inline-field">
									changefreq
									<select name="wbsm_settings[changefreq][<?php echo esc_attr( $type ); ?>]">
										<?php foreach ( weblock_sitemap_changefreq_options() as $freq ) : ?>
											<option value="<?php echo esc_attr( $freq ); ?>"
												<?php selected( weblock_sitemap_type_changefreq( $type ), $freq ); ?>>
												<?php echo esc_html( $freq ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</label>
								<label class="wbsm-inline-field">
									priority
									<input type="number" step="0.1" min="0" max="1"
										name="wbsm_settings[priority][<?php echo esc_attr( $type ); ?>]"
										value="<?php echo esc_attr( number_format( weblock_sitemap_type_priority( $type ), 1 ) ); ?>">
								</label>
							</p>
						<?php endforeach; ?>
						<p class="description">
							<?php esc_html_e( '投稿タイプ別に /sitemap-{タイプ}.xml へ分割出力します。noindex設定の投稿は自動で除外されます。', 'weblock-sitemap' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wbsm-exclude"><?php esc_html_e( '除外ID', 'weblock-sitemap' ); ?></label></th>
					<td>
						<input type="text" id="wbsm-exclude" class="regular-text"
							name="wbsm_settings[exclude_ids]" value="<?php echo esc_attr( $s['exclude_ids'] ); ?>"
							placeholder="12,34,56">
						<p class="description"><?php esc_html_e( 'サイトマップに含めない投稿・固定ページのIDをカンマ区切りで入力（例: ログイン・マイページ）。', 'weblock-sitemap' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wbsm-per-file"><?php esc_html_e( '1ファイルあたりの上限', 'weblock-sitemap' ); ?></label></th>
					<td>
						<input type="number" id="wbsm-per-file" min="10" max="50000"
							name="wbsm_settings[per_file]" value="<?php echo esc_attr( $s['per_file'] ); ?>">
						<p class="description"><?php esc_html_e( '超えた場合は /sitemap-{タイプ}-2.xml のように番号分割します。', 'weblock-sitemap' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'トップ・アーカイブ', 'weblock-sitemap' ); ?></th>
					<td>
						<p class="wbsm-toggle-row"><label class="wb-ui-toggle">
							<input type="checkbox" name="wbsm_settings[include_home]" value="1" <?php checked( $s['include_home'] ); ?>>
							<span><?php esc_html_e( 'トップページを含める', 'weblock-sitemap' ); ?></span>
						</label></p>
						<p class="wbsm-toggle-row"><label class="wb-ui-toggle">
							<input type="checkbox" name="wbsm_settings[include_archives]" value="1" <?php checked( $s['include_archives'] ); ?>>
							<span><?php esc_html_e( '投稿タイプアーカイブURLを含める', 'weblock-sitemap' ); ?></span>
						</label></p>
					</td>
				</tr>
			</table>
			</div>

			<div class="wb-ui-card" id="wbsm-sec-html">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( 'HTMLサイトマップ', 'weblock-sitemap' ); ?></h2>
			</div>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( '表示方法', 'weblock-sitemap' ); ?></th>
					<td>
						<p><code>[weblock_sitemap]</code> <?php esc_html_e( 'ショートコード、または「サイトマップ」ブロックで表示できます。', 'weblock-sitemap' ); ?></p>
						<p class="wb-ui-chips wbsm-radio-chips">
							<label class="wb-ui-chip">
								<input type="radio" name="wbsm_settings[html_groupby]" value="type" <?php checked( $s['html_groupby'], 'type' ); ?>>
								<span><?php esc_html_e( '投稿タイプ別', 'weblock-sitemap' ); ?></span>
							</label>
							<label class="wb-ui-chip">
								<input type="radio" name="wbsm_settings[html_groupby]" value="category" <?php checked( $s['html_groupby'], 'category' ); ?>>
								<span><?php esc_html_e( 'カテゴリ別（投稿）', 'weblock-sitemap' ); ?></span>
							</label>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wbsm-accent"><?php esc_html_e( 'アクセントカラー', 'weblock-sitemap' ); ?></label></th>
					<td>
						<input type="color" id="wbsm-accent" name="wbsm_settings[accent]"
							value="<?php echo esc_attr( $s['accent'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( '表示オプション', 'weblock-sitemap' ); ?></th>
					<td>
						<p class="wbsm-toggle-row"><label class="wb-ui-toggle">
							<input type="checkbox" name="wbsm_settings[html_show_date]" value="1" <?php checked( $s['html_show_date'] ); ?>>
							<span><?php esc_html_e( '公開日を表示する', 'weblock-sitemap' ); ?></span>
						</label></p>
						<p class="wbsm-type-row">
							<label class="wbsm-inline-field" for="wbsm-limit"><?php esc_html_e( '1グループの表示上限（0=無制限）', 'weblock-sitemap' ); ?></label>
							<input type="number" id="wbsm-limit" min="0" max="10000"
								name="wbsm_settings[html_limit]" value="<?php echo esc_attr( $s['html_limit'] ); ?>">
						</p>
					</td>
				</tr>
			</table>
			</div>

			<div class="wb-ui-card" id="wbsm-sec-advanced">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( '詳細', 'weblock-sitemap' ); ?></h2>
			</div>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">robots.txt</th>
					<td><label class="wb-ui-toggle">
						<input type="checkbox" name="wbsm_settings[robots_sitemap]" value="1" <?php checked( $s['robots_sitemap'] ); ?>>
						<span><?php esc_html_e( 'robots.txt に Sitemap 行を追加する', 'weblock-sitemap' ); ?></span>
					</label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'WP標準サイトマップ', 'weblock-sitemap' ); ?></th>
					<td><label class="wb-ui-toggle">
						<input type="checkbox" name="wbsm_settings[disable_core]" value="1" <?php checked( $s['disable_core'] ); ?>>
						<span><?php esc_html_e( '/wp-sitemap.xml を無効化する（推奨）', 'weblock-sitemap' ); ?></span>
					</label></td>
				</tr>
			</table>
			</div>

			<div class="wb-ui-footer-actions">
				<?php submit_button( '', 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
}
