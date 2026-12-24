<?php
/**
 * Admin: settings screen (single page) and per-post meta box.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_toc_admin_menu() {
	add_menu_page(
		__( 'WeBlock Table of Contents', 'weblock-toc' ),
		__( '目次（TOC）', 'weblock-toc' ),
		'manage_options',
		'weblock-toc',
		'weblock_toc_settings_screen',
		'dashicons-list-view',
		59
	);
}
add_action( 'admin_menu', 'weblock_toc_admin_menu' );

function weblock_toc_register_settings() {
	register_setting(
		'wbtoc_settings_group',
		'wbtoc_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'weblock_toc_sanitize_settings',
		)
	);
}
add_action( 'admin_init', 'weblock_toc_register_settings' );

/**
 * Admin assets: shared WeBlock Admin UI + colour pickers (settings screen only).
 *
 * @param string $hook Current admin page hook.
 */
function weblock_toc_admin_assets( $hook ) {
	if ( 'toplevel_page_weblock-toc' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script(
		'wp-color-picker',
		'jQuery(function($){ $(".wbtoc-color").wpColorPicker(); });'
	);
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_TOC_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_TOC_VERSION
	);
	wp_enqueue_style(
		'weblock-toc-admin',
		WEBLOCK_TOC_URL . 'assets/css/admin.css',
		array( 'weblock-admin-ui', 'wp-color-picker' ),
		WEBLOCK_TOC_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_toc_admin_assets' );

/**
 * Shared admin header: brand bar with navigation + page title.
 *
 * @param string $title       Page title (already translated).
 * @param string $description Optional description under the title.
 */
function weblock_toc_admin_header( $title, $description = '' ) {
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_TOC_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_TOC_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock Table of Contents</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_TOC_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'WeBlock Table of Contents', 'weblock-toc' ); ?>">
				<a class="wb-ui-nav__link is-active" href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-toc' ) ); ?>" aria-current="page"><?php esc_html_e( '設定', 'weblock-toc' ); ?></a>
			</nav>
		</div>
		<div class="wb-ui-header__row">
			<div class="wb-ui-header__main">
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( $description ) : ?>
					<p class="wb-ui-header__desc"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

function weblock_toc_settings_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = weblock_toc_settings();
	?>
	<div class="wrap wbtoc-settings wb-ui">
		<?php
		weblock_toc_admin_header(
			__( 'WeBlock Table of Contents 設定', 'weblock-toc' ),
			__( '見出しから目次を自動生成します。ショートコード [weblock_toc] とブロック「目次（WeBlock Table of Contents）」でも任意の位置に表示できます。', 'weblock-toc' )
		);
		settings_errors();
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbtoc_settings_group' ); ?>

			<nav class="wb-ui-tabs" aria-label="<?php esc_attr_e( 'WeBlock Table of Contents 設定', 'weblock-toc' ); ?>">
				<a href="#wbtoc-sec-display"><?php esc_html_e( '表示', 'weblock-toc' ); ?></a>
				<a href="#wbtoc-sec-design"><?php esc_html_e( 'デザイン', 'weblock-toc' ); ?></a>
				<a href="#wbtoc-sec-scroll"><?php esc_html_e( 'スクロール', 'weblock-toc' ); ?></a>
			</nav>

			<div class="wb-ui-card" id="wbtoc-sec-display">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '表示', 'weblock-toc' ); ?></h2>
				</div>
			<table class="form-table" role="presentation">
				<tr>
					<th><?php esc_html_e( '自動挿入', 'weblock-toc' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbtoc_settings[auto_insert]" value="1" <?php checked( $s['auto_insert'] ); ?>>
							<span><?php esc_html_e( '最初の見出しの前に目次を自動挿入する', 'weblock-toc' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'ショートコード／ブロックがある記事では自動挿入しません。', 'weblock-toc' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( '対象の投稿タイプ', 'weblock-toc' ); ?></th>
					<td>
						<div class="wb-ui-chips">
						<?php foreach ( weblock_toc_available_post_types() as $type ) : ?>
							<label class="wb-ui-chip">
								<input type="checkbox" name="wbtoc_settings[post_types][]" value="<?php echo esc_attr( $type->name ); ?>"
									<?php checked( in_array( $type->name, (array) $s['post_types'], true ) ); ?>>
								<?php echo esc_html( $type->labels->name ); ?>
							</label>
						<?php endforeach; ?>
						</div>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( '対象の見出しレベル', 'weblock-toc' ); ?></th>
					<td>
						<div class="wb-ui-chips">
						<?php for ( $level = 2; $level <= 6; $level++ ) : ?>
							<label class="wb-ui-chip">
								<input type="checkbox" name="wbtoc_settings[heading_levels][]" value="<?php echo (int) $level; ?>"
									<?php checked( in_array( $level, array_map( 'intval', (array) $s['heading_levels'] ), true ) ); ?>>
								h<?php echo (int) $level; ?>
							</label>
						<?php endfor; ?>
						</div>
					</td>
				</tr>
				<tr>
					<th><label for="wbtoc-min"><?php esc_html_e( '最小見出し数', 'weblock-toc' ); ?></label></th>
					<td>
						<input type="number" id="wbtoc-min" name="wbtoc_settings[min_headings]" value="<?php echo (int) $s['min_headings']; ?>" min="1" max="20" class="small-text">
						<p class="description"><?php esc_html_e( '見出しがこの数に満たない記事では目次を表示しません。', 'weblock-toc' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="wbtoc-exclude"><?php esc_html_e( '除外する見出し', 'weblock-toc' ); ?></label></th>
					<td>
						<textarea id="wbtoc-exclude" name="wbtoc_settings[exclude_texts]" rows="3" class="large-text"
							placeholder="<?php esc_attr_e( '1行に1つ。部分一致で除外します', 'weblock-toc' ); ?>"><?php echo esc_textarea( $s['exclude_texts'] ); ?></textarea>
					</td>
				</tr>
			</table>

			</div>

			<div class="wb-ui-card" id="wbtoc-sec-design">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'デザイン', 'weblock-toc' ); ?></h2>
				</div>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="wbtoc-title"><?php esc_html_e( 'タイトル文言', 'weblock-toc' ); ?></label></th>
					<td><input type="text" id="wbtoc-title" name="wbtoc_settings[title]" value="<?php echo esc_attr( $s['title'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><?php esc_html_e( '番号表示', 'weblock-toc' ); ?></th>
					<td>
						<div class="wb-ui-chips">
						<label class="wb-ui-chip">
							<input type="radio" name="wbtoc_settings[numbering]" value="hierarchical" <?php checked( $s['numbering'], 'hierarchical' ); ?>>
							<?php esc_html_e( '階層番号（1. 1-1.）', 'weblock-toc' ); ?>
						</label>
						<label class="wb-ui-chip">
							<input type="radio" name="wbtoc_settings[numbering]" value="simple" <?php checked( $s['numbering'], 'simple' ); ?>>
							<?php esc_html_e( '通し番号（1. 2. 3.）', 'weblock-toc' ); ?>
						</label>
						<label class="wb-ui-chip">
							<input type="radio" name="wbtoc_settings[numbering]" value="none" <?php checked( $s['numbering'], 'none' ); ?>>
							<?php esc_html_e( 'なし', 'weblock-toc' ); ?>
						</label>
						</div>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( '開閉トグル', 'weblock-toc' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbtoc_settings[toggle]" value="1" <?php checked( $s['toggle'] ); ?>>
							<span><?php esc_html_e( '開閉ボタンを表示する', 'weblock-toc' ); ?></span>
						</label>
						<div class="wb-ui-chips">
							<label class="wb-ui-chip">
								<input type="radio" name="wbtoc_settings[initial_state]" value="open" <?php checked( $s['initial_state'], 'open' ); ?>>
								<?php esc_html_e( '初期状態: 開く', 'weblock-toc' ); ?>
							</label>
							<label class="wb-ui-chip">
								<input type="radio" name="wbtoc_settings[initial_state]" value="closed" <?php checked( $s['initial_state'], 'closed' ); ?>>
								<?php esc_html_e( '初期状態: 閉じる', 'weblock-toc' ); ?>
							</label>
						</div>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( '枠', 'weblock-toc' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbtoc_settings[show_border]" value="1" <?php checked( $s['show_border'] ); ?>>
							<span><?php esc_html_e( '枠線を表示する', 'weblock-toc' ); ?></span>
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="wbtoc-bg"><?php esc_html_e( '背景色', 'weblock-toc' ); ?></label></th>
					<td><input type="text" id="wbtoc-bg" class="wbtoc-color" name="wbtoc_settings[bg_color]" value="<?php echo esc_attr( $s['bg_color'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="wbtoc-accent"><?php esc_html_e( 'アクセントカラー', 'weblock-toc' ); ?></label></th>
					<td><input type="text" id="wbtoc-accent" class="wbtoc-color" name="wbtoc_settings[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="wbtoc-radius"><?php esc_html_e( '角丸（px）', 'weblock-toc' ); ?></label></th>
					<td><input type="number" id="wbtoc-radius" name="wbtoc_settings[radius]" value="<?php echo (int) $s['radius']; ?>" min="0" max="40" class="small-text"></td>
				</tr>
				<tr>
					<th><label for="wbtoc-font"><?php esc_html_e( '文字サイズ（px）', 'weblock-toc' ); ?></label></th>
					<td><input type="number" id="wbtoc-font" name="wbtoc_settings[font_size]" value="<?php echo (int) $s['font_size']; ?>" min="11" max="24" class="small-text"></td>
				</tr>
				<tr>
					<th><label for="wbtoc-indent"><?php esc_html_e( '階層インデント（px）', 'weblock-toc' ); ?></label></th>
					<td><input type="number" id="wbtoc-indent" name="wbtoc_settings[indent]" value="<?php echo (int) $s['indent']; ?>" min="0" max="48" class="small-text"></td>
				</tr>
			</table>

			</div>

			<div class="wb-ui-card" id="wbtoc-sec-scroll">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'スクロール', 'weblock-toc' ); ?></h2>
				</div>
			<table class="form-table" role="presentation">
				<tr>
					<th><?php esc_html_e( '追従ハイライト', 'weblock-toc' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbtoc_settings[scroll_highlight]" value="1" <?php checked( $s['scroll_highlight'] ); ?>>
							<span><?php esc_html_e( '現在位置の見出しを目次でアクティブ表示する', 'weblock-toc' ); ?></span>
						</label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'スムーズスクロール', 'weblock-toc' ); ?></th>
					<td>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="wbtoc_settings[smooth_scroll]" value="1" <?php checked( $s['smooth_scroll'] ); ?>>
							<span><?php esc_html_e( '目次クリック時にスムーズにスクロールする', 'weblock-toc' ); ?></span>
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="wbtoc-offset"><?php esc_html_e( 'ヘッダーオフセット（px）', 'weblock-toc' ); ?></label></th>
					<td>
						<input type="number" id="wbtoc-offset" name="wbtoc_settings[header_offset]" value="<?php echo (int) $s['header_offset']; ?>" min="0" max="400" class="small-text">
						<p class="description"><?php esc_html_e( '固定ヘッダーの高さ分、スクロール位置をずらします。', 'weblock-toc' ); ?></p>
					</td>
				</tr>
			</table>

			</div>

			<div class="wb-ui-footer-actions">
				<?php submit_button(); ?>
			</div>
		</form>
	</div>
	<?php
}

/**
 * Per-post meta box: show / hide override.
 */
function weblock_toc_add_meta_box() {
	foreach ( array_keys( weblock_toc_available_post_types() ) as $type ) {
		add_meta_box(
			'wbtoc-mode',
			__( '目次（WeBlock Table of Contents）', 'weblock-toc' ),
			'weblock_toc_meta_box_html',
			$type,
			'side',
			'default'
		);
	}
}
add_action( 'add_meta_boxes', 'weblock_toc_add_meta_box' );

/**
 * @param WP_Post $post Current post.
 */
function weblock_toc_meta_box_html( $post ) {
	wp_nonce_field( 'wbtoc_mode', 'wbtoc_mode_nonce' );
	$mode = get_post_meta( $post->ID, '_wbtoc_mode', true );
	?>
	<p>
		<label>
			<input type="radio" name="wbtoc_mode" value="" <?php checked( $mode, '' ); ?>>
			<?php esc_html_e( '設定に従う', 'weblock-toc' ); ?>
		</label><br>
		<label>
			<input type="radio" name="wbtoc_mode" value="show" <?php checked( $mode, 'show' ); ?>>
			<?php esc_html_e( 'この記事では表示する', 'weblock-toc' ); ?>
		</label><br>
		<label>
			<input type="radio" name="wbtoc_mode" value="hide" <?php checked( $mode, 'hide' ); ?>>
			<?php esc_html_e( 'この記事では非表示にする', 'weblock-toc' ); ?>
		</label>
	</p>
	<p class="description"><?php esc_html_e( '任意の位置に置く場合はショートコード [weblock_toc] か目次ブロックを使ってください。', 'weblock-toc' ); ?></p>
	<?php
}

/**
 * Save the per-post mode.
 *
 * @param int $post_id Post ID.
 */
function weblock_toc_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['wbtoc_mode_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbtoc_mode_nonce'] ) ), 'wbtoc_mode' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$mode = isset( $_POST['wbtoc_mode'] ) ? sanitize_key( wp_unslash( $_POST['wbtoc_mode'] ) ) : '';
	if ( in_array( $mode, array( 'show', 'hide' ), true ) ) {
		update_post_meta( $post_id, '_wbtoc_mode', $mode );
	} else {
		delete_post_meta( $post_id, '_wbtoc_mode' );
	}
}
add_action( 'save_post', 'weblock_toc_save_meta_box' );
