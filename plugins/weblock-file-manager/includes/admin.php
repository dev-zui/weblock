<?php
/**
 * WeBlock File Manager — admin menu, page shell and settings.
 *
 * The page is a small single-page app: the PHP side only renders the
 * shell (tabs, containers, in-page modal); all data moves over the
 * nonce-protected AJAX endpoints in files.php / database.php.
 *
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the top-level admin menu.
 */
function weblock_file_manager_admin_menu() {
	add_menu_page(
		'WeBlock File Manager',
		'File Manager',
		'manage_options',
		'weblock-file-manager',
		'weblock_file_manager_render_page',
		'dashicons-portfolio',
		81
	);
}
add_action( 'admin_menu', 'weblock_file_manager_admin_menu' );

/**
 * Enqueue assets on the plugin page only.
 *
 * @param string $hook Current admin page hook.
 */
function weblock_file_manager_admin_assets( $hook ) {
	if ( 'toplevel_page_weblock-file-manager' !== $hook ) {
		return;
	}
	wp_enqueue_style(
		'weblock-file-manager-admin-ui',
		WEBLOCK_FILE_MANAGER_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_FILE_MANAGER_VERSION
	);
	wp_enqueue_style(
		'weblock-file-manager',
		WEBLOCK_FILE_MANAGER_URL . 'assets/file-manager.css',
		array( 'weblock-file-manager-admin-ui' ),
		WEBLOCK_FILE_MANAGER_VERSION
	);
	wp_enqueue_script(
		'weblock-file-manager',
		WEBLOCK_FILE_MANAGER_URL . 'assets/file-manager.js',
		array(),
		WEBLOCK_FILE_MANAGER_VERSION,
		true
	);
	$editor_settings = wp_enqueue_code_editor( array( 'type' => 'text/x-php' ) );
	if ( false !== $editor_settings ) {
		wp_localize_script( 'weblock-file-manager', 'wbfmCodeEditor', $editor_settings );
	}
	$settings = weblock_file_manager_settings();
	wp_localize_script(
		'weblock-file-manager',
		'wbfmData',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'weblock_file_manager' ),
			'downloadUrl' => admin_url( 'admin-post.php' ),
			'downloadNonce' => wp_create_nonce( 'weblock_file_manager_download' ),
			'canDelete'   => $settings['allow_delete'],
			'canSql'      => $settings['allow_sql'],
			'editorTheme' => 'dark' === get_user_meta( get_current_user_id(), 'wbfm_editor_theme', true ) ? 'dark' : 'light',
			'rootLabel'   => 'サイトルート',
		)
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_file_manager_admin_assets' );

/**
 * Save the safety settings (AJAX).
 */
function weblock_file_manager_ajax_save_settings() {
	weblock_file_manager_ajax_guard();
	$settings = array(
		'allow_delete' => '1' === weblock_file_manager_post_string( 'allow_delete' ),
		'allow_sql'    => '1' === weblock_file_manager_post_string( 'allow_sql' ),
	);
	update_option( 'weblock_file_manager_settings', $settings );
	wp_send_json_success(
		array(
			'message'   => '設定を保存しました。',
			'canDelete' => $settings['allow_delete'],
			'canSql'    => $settings['allow_sql'],
		)
	);
}
add_action( 'wp_ajax_wbfm_save_settings', 'weblock_file_manager_ajax_save_settings' );

/**
 * Save the editor color theme for the current user (AJAX).
 */
function weblock_file_manager_ajax_save_editor_theme() {
	weblock_file_manager_ajax_guard();
	$theme = 'dark' === weblock_file_manager_post_string( 'theme' ) ? 'dark' : 'light';
	update_user_meta( get_current_user_id(), 'wbfm_editor_theme', $theme );
	wp_send_json_success( array( 'theme' => $theme ) );
}
add_action( 'wp_ajax_wbfm_save_editor_theme', 'weblock_file_manager_ajax_save_editor_theme' );

/**
 * Inline SVG line icon for the file-manager toolbar.
 *
 * Stroke-based, currentColor, so buttons can grey icons out with
 * color/opacity when disabled (XServer-style toolbar).
 *
 * @param string $name Icon key.
 * @return string SVG markup.
 */
function weblock_file_manager_icon( $name ) {
	$paths = array(
		'up'        => '<path d="M12 19V5"/><path d="M5 12l7-7 7 7"/>',
		'new-file'  => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M12 12v6M9 15h6"/>',
		'new-dir'   => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M12 11v6M9 14h6"/>',
		'copy'      => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
		'open'      => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
		'edit'      => '<path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"/>',
		'upload'    => '<path d="M12 15V3"/><path d="M7 8l5-5 5 5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
		'download'  => '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
		'zip'       => '<path d="M3 3h18v5H3z"/><path d="M5 8v11a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
		'unzip'     => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/>',
		'rename'    => '<path d="M5 7V4h14v3"/><path d="M12 4v16"/><path d="M9 20h6"/>',
		'chmod'     => '<circle cx="7.5" cy="16.5" r="4"/><path d="M10.3 13.7L20 4"/><path d="M15.5 5.5L19 9"/>',
		'delete'    => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-13"/><path d="M10 11v6M14 11v6"/>',
		'refresh'   => '<path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/>',
		'view-list' => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1.3" fill="currentColor" stroke="none"/><circle cx="4.5" cy="12" r="1.3" fill="currentColor" stroke="none"/><circle cx="4.5" cy="18" r="1.3" fill="currentColor" stroke="none"/>',
		'view-grid' => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="wbfm-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Render the admin page shell.
 */
function weblock_file_manager_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '権限がありません。' );
	}
	$settings = weblock_file_manager_settings();
	?>
	<div class="wrap wb-ui wbfm">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_FILE_MANAGER_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_FILE_MANAGER_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">WeBlock File Manager</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_FILE_MANAGER_VERSION ); ?></span>
			</div>
		</div>

		<div class="wbfm-tabs" role="tablist">
			<button type="button" class="wbfm-tab is-active" data-tab="files">ファイル</button>
			<button type="button" class="wbfm-tab" data-tab="database">データベース</button>
			<button type="button" class="wbfm-tab" data-tab="settings">設定</button>
		</div>

		<!-- Files tab -->
		<section class="wbfm-panel is-active" data-panel="files">
			<div class="wbfm-notice" id="wbfm-file-notice" hidden></div>
			<div class="wbfm-window" id="wbfm-window">
				<div class="wbfm-fm-toolbar" role="toolbar" aria-label="ファイル操作">
					<button type="button" class="wbfm-tool" id="wbfm-tb-up"><?php echo weblock_file_manager_icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed internal SVG map. ?><span>上のフォルダへ</span></button>
					<span class="wbfm-tool-sep" aria-hidden="true"></span>
					<button type="button" class="wbfm-tool" id="wbfm-tb-new-file"><?php echo weblock_file_manager_icon( 'new-file' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>新規ファイル</span></button>
					<button type="button" class="wbfm-tool" id="wbfm-tb-new-dir"><?php echo weblock_file_manager_icon( 'new-dir' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>新規フォルダ</span></button>
					<label class="wbfm-tool wbfm-upload-label" id="wbfm-tb-upload-label"><?php echo weblock_file_manager_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>アップロード</span><input type="file" id="wbfm-upload" hidden></label>
					<span class="wbfm-tool-sep" aria-hidden="true"></span>
					<button type="button" class="wbfm-tool" id="wbfm-tb-open"><?php echo weblock_file_manager_icon( 'open' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>開く</span></button>
					<button type="button" class="wbfm-tool" id="wbfm-tb-download"><?php echo weblock_file_manager_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>ダウンロード</span></button>
					<button type="button" class="wbfm-tool" id="wbfm-tb-copy"><?php echo weblock_file_manager_icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>コピー</span></button>
					<button type="button" class="wbfm-tool" id="wbfm-tb-rename"><?php echo weblock_file_manager_icon( 'rename' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>名前変更</span></button>
					<span class="wbfm-tool-sep" aria-hidden="true"></span>
					<button type="button" class="wbfm-tool" id="wbfm-tb-zip"><?php echo weblock_file_manager_icon( 'zip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>圧縮</span></button>
					<button type="button" class="wbfm-tool" id="wbfm-tb-unzip"><?php echo weblock_file_manager_icon( 'unzip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>展開</span></button>
					<button type="button" class="wbfm-tool" id="wbfm-tb-chmod"><?php echo weblock_file_manager_icon( 'chmod' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>パーミッション変更</span></button>
					<button type="button" class="wbfm-tool wbfm-tool--danger" id="wbfm-tb-delete"><?php echo weblock_file_manager_icon( 'delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>削除</span></button>
					<span class="wbfm-tool-sep" aria-hidden="true"></span>
					<button type="button" class="wbfm-tool" id="wbfm-tb-refresh"><?php echo weblock_file_manager_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>再読み込み</span></button>
				</div>
				<div class="wbfm-fm-main">
					<aside class="wbfm-tree-pane">
						<div class="wbfm-tree-head">フォルダ</div>
						<ul class="wbfm-tree" id="wbfm-tree"></ul>
					</aside>
					<div class="wbfm-list-pane">
						<div class="wbfm-pathbar">
							<div class="wbfm-breadcrumb" id="wbfm-breadcrumb"></div>
							<div class="wbfm-view-toggle" role="group" aria-label="表示切替">
								<button type="button" class="wbfm-view-btn is-active" id="wbfm-view-list" title="リスト表示"><?php echo weblock_file_manager_icon( 'view-list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
								<button type="button" class="wbfm-view-btn" id="wbfm-view-grid" title="グリッド表示"><?php echo weblock_file_manager_icon( 'view-grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
							</div>
						</div>
						<div class="wbfm-list-scroll" id="wbfm-list-scroll">
							<table class="wbfm-table wbfm-file-table" id="wbfm-file-table">
								<thead>
									<tr>
										<th class="wbfm-col-check"><span class="screen-reader-text">選択</span></th>
										<th>名前</th>
										<th class="wbfm-col-perms">権限</th>
										<th class="wbfm-col-date">更新日時</th>
										<th class="wbfm-col-size">サイズ</th>
										<th class="wbfm-col-type">種類</th>
									</tr>
								</thead>
								<tbody id="wbfm-file-list"></tbody>
							</table>
							<div class="wbfm-grid" id="wbfm-file-grid" hidden></div>
						</div>
						<div class="wbfm-statusbar" id="wbfm-statusbar"></div>
					</div>
				</div>
				<div class="wbfm-context-menu" id="wbfm-context-menu" hidden></div>
			</div>

			<div class="wbfm-editor" id="wbfm-editor" hidden>
				<div class="wbfm-editor-head">
					<span class="wbfm-editor-name" id="wbfm-editor-name"></span>
					<span class="wbfm-editor-locked" id="wbfm-editor-locked" hidden>保護されているため編集できません</span>
					<span class="wbfm-editor-actions">
						<button type="button" class="wb-ui-btn wbfm-theme-toggle" id="wbfm-editor-theme" aria-label="エディタの配色を切り替え" title="エディタの配色を切り替え">
							<svg class="wbfm-theme-toggle__icon wbfm-theme-toggle__icon--moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
							<svg class="wbfm-theme-toggle__icon wbfm-theme-toggle__icon--sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
						</button>
						<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbfm-editor-save">保存</button>
						<button type="button" class="wb-ui-btn" id="wbfm-editor-close">閉じる</button>
					</span>
				</div>
				<div class="wbfm-editor-find" id="wbfm-editor-find" hidden>
					<input type="search" class="wbfm-editor-find-input" id="wbfm-editor-find-input" placeholder="検索" aria-label="ファイル内検索">
					<span class="wbfm-editor-find-count" id="wbfm-editor-find-count"></span>
					<button type="button" class="wb-ui-btn" id="wbfm-editor-find-prev">前へ</button>
					<button type="button" class="wb-ui-btn" id="wbfm-editor-find-next">次へ</button>
					<button type="button" class="wb-ui-btn" id="wbfm-editor-find-close">閉じる</button>
				</div>
				<div class="wbfm-editor-body">
					<pre class="wbfm-editor-lines" id="wbfm-editor-lines" aria-hidden="true"></pre>
					<textarea class="wbfm-editor-text" id="wbfm-editor-text" spellcheck="false"></textarea>
				</div>
			</div>
		</section>

		<!-- Database tab -->
		<section class="wbfm-panel" data-panel="database">
			<div class="wbfm-db-layout">
				<div class="wbfm-db-tables">
					<h3>テーブル</h3>
					<ul id="wbfm-db-table-list"></ul>
				</div>
				<div class="wbfm-db-main">
					<div class="wbfm-notice" id="wbfm-db-notice" hidden></div>
					<div class="wbfm-db-browser" id="wbfm-db-browser" hidden>
						<div class="wbfm-toolbar">
							<strong id="wbfm-db-current"></strong>
							<input type="search" class="wbfm-search" id="wbfm-db-search" placeholder="キーワード検索（文字列の列が対象）">
							<button type="button" class="wb-ui-btn" id="wbfm-db-search-btn">検索</button>
							<span class="wbfm-db-pager">
								<button type="button" class="wb-ui-btn" id="wbfm-db-prev">前へ</button>
								<span id="wbfm-db-page-info"></span>
								<button type="button" class="wb-ui-btn" id="wbfm-db-next">次へ</button>
							</span>
						</div>
						<div class="wbfm-db-scroll">
							<table class="wbfm-table" id="wbfm-db-table">
								<thead id="wbfm-db-thead"></thead>
								<tbody id="wbfm-db-tbody"></tbody>
							</table>
						</div>
					</div>
					<div class="wbfm-sql">
						<h3>SQL実行</h3>
						<?php if ( ! $settings['allow_sql'] ) : ?>
							<p class="wbfm-warn">SQL実行は初期状態で無効化されています。設定タブで「SQL実行を有効化」をオンにすると使えます。</p>
						<?php endif; ?>
						<textarea class="wbfm-sql-text" id="wbfm-sql-text" placeholder="SELECT * FROM wp_posts LIMIT 10" <?php disabled( ! $settings['allow_sql'] ); ?>></textarea>
						<p>
							<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbfm-sql-run" <?php disabled( ! $settings['allow_sql'] ); ?>>SQLを実行</button>
							<span class="wbfm-sql-note">SELECT系は最大200行まで表示します。複数文の同時実行には対応していません。</span>
						</p>
						<div class="wbfm-db-scroll">
							<table class="wbfm-table" id="wbfm-sql-table">
								<thead id="wbfm-sql-thead"></thead>
								<tbody id="wbfm-sql-tbody"></tbody>
							</table>
						</div>
						<p class="wbfm-sql-result" id="wbfm-sql-result"></p>
					</div>
				</div>
			</div>
		</section>

		<!-- Settings tab -->
		<section class="wbfm-panel" data-panel="settings">
			<div class="wb-ui-card">
				<h3>安全設定</h3>
				<p>危険な操作は初期状態で無効化されています。必要なときだけ有効化してください。</p>
				<label class="wbfm-check">
					<input type="checkbox" id="wbfm-setting-delete" <?php checked( $settings['allow_delete'] ); ?>>
					削除操作を有効化（ファイル・フォルダの削除、データベースの行削除）
				</label>
				<label class="wbfm-check">
					<input type="checkbox" id="wbfm-setting-sql" <?php checked( $settings['allow_sql'] ); ?>>
					SQL実行を有効化（任意のSQLをデータベースに対して実行）
				</label>
				<p><button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbfm-settings-save">設定を保存</button></p>
				<div class="wbfm-notice" id="wbfm-settings-notice" hidden></div>
				<h3>常時適用される保護</h3>
				<ul class="wbfm-protect-list">
					<li>wp-config.php は編集・名前変更・削除ができません。</li>
					<li>このプラグイン自身のフォルダ内は編集・作成・アップロード・名前変更・コピー・パーミッション変更・削除ができません。</li>
					<li>操作できるのは管理者（manage_options権限）のみで、全ての操作にnonce検証を行います。</li>
					<li>サイトルートの外側のファイルにはアクセスできません。</li>
				</ul>
			</div>
		</section>

		<!-- In-page modal (confirm / input / row edit) -->
		<div class="wbfm-modal-backdrop" id="wbfm-modal-backdrop" hidden>
			<div class="wbfm-modal" role="dialog" aria-modal="true" aria-labelledby="wbfm-modal-title">
				<h3 class="wbfm-modal-title" id="wbfm-modal-title"></h3>
				<div class="wbfm-modal-body" id="wbfm-modal-body"></div>
				<div class="wbfm-modal-actions">
					<button type="button" class="wb-ui-btn" id="wbfm-modal-cancel">キャンセル</button>
					<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbfm-modal-ok">OK</button>
				</div>
			</div>
		</div>
	</div>
	<?php
}
