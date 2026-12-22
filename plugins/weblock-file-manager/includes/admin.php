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
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_FILE_MANAGER_URL . 'assets/weblock-logo.png' ); ?>" alt="WeBlock">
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
			<div class="wbfm-breadcrumb" id="wbfm-breadcrumb"></div>
			<div class="wbfm-toolbar">
				<button type="button" class="wb-ui-btn" id="wbfm-btn-up">上のフォルダへ</button>
				<button type="button" class="wb-ui-btn" id="wbfm-btn-new-file">新規ファイル</button>
				<button type="button" class="wb-ui-btn" id="wbfm-btn-new-dir">新規フォルダ</button>
				<label class="wb-ui-btn wbfm-upload-label">
					アップロード
					<input type="file" id="wbfm-upload" hidden>
				</label>
				<button type="button" class="wb-ui-btn" id="wbfm-btn-refresh">再読み込み</button>
			</div>
			<div class="wbfm-notice" id="wbfm-file-notice" hidden></div>
			<table class="wbfm-table" id="wbfm-file-table">
				<thead>
					<tr><th>名前</th><th class="wbfm-col-size">サイズ</th><th class="wbfm-col-date">更新日時</th><th class="wbfm-col-actions">操作</th></tr>
				</thead>
				<tbody id="wbfm-file-list"></tbody>
			</table>

			<div class="wbfm-editor" id="wbfm-editor" hidden>
				<div class="wbfm-editor-head">
					<span class="wbfm-editor-name" id="wbfm-editor-name"></span>
					<span class="wbfm-editor-locked" id="wbfm-editor-locked" hidden>保護されているため編集できません</span>
					<span class="wbfm-editor-actions">
						<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbfm-editor-save">保存</button>
						<button type="button" class="wb-ui-btn" id="wbfm-editor-close">閉じる</button>
					</span>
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
					<li>このプラグイン自身のフォルダ内は編集・作成・アップロード・名前変更・削除ができません。</li>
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
