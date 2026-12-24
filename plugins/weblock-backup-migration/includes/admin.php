<?php
/**
 * 管理画面と AJAX ハンドラー。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 管理メニューを追加する。
 */
function weblock_backup_migration_admin_menu() {
	add_menu_page(
		'WeBlock Backup & Migration',
		'Backup & Migration',
		'manage_options',
		WEBLOCK_BACKUP_MIGRATION_SLUG,
		'weblock_backup_migration_render_admin',
		'dashicons-backup',
		81
	);
}
add_action( 'admin_menu', 'weblock_backup_migration_admin_menu' );

/**
 * 管理画面用アセットを読み込む。
 *
 * @param string $hook 現在の画面。
 */
function weblock_backup_migration_admin_assets( $hook ) {
	if ( 'toplevel_page_' . WEBLOCK_BACKUP_MIGRATION_SLUG !== $hook ) {
		return;
	}
	wp_enqueue_style( 'weblock-backup-migration-admin-ui', WEBLOCK_BACKUP_MIGRATION_URL . 'assets/admin-ui.css', array(), WEBLOCK_BACKUP_MIGRATION_VERSION );
	wp_enqueue_style( 'weblock-backup-migration', WEBLOCK_BACKUP_MIGRATION_URL . 'assets/backup-migration.css', array( 'weblock-backup-migration-admin-ui' ), WEBLOCK_BACKUP_MIGRATION_VERSION );
	wp_enqueue_script( 'weblock-backup-migration', WEBLOCK_BACKUP_MIGRATION_URL . 'assets/backup-migration.js', array(), WEBLOCK_BACKUP_MIGRATION_VERSION, true );
	wp_localize_script(
		'weblock-backup-migration',
		'weblockBackupMigration',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'weblock_backup_migration' ),
			'maxUploadBytes' => weblock_backup_migration_effective_upload_limit(),
			'i18n'    => array(
				'confirmDelete'  => __( 'このバックアップを削除しますか？', 'weblock-backup-migration' ),
				'confirmCancel'  => __( '実行中の処理を中止しますか？', 'weblock-backup-migration' ),
				'confirmForceRelease' => __( '実行中ジョブを強制終了してロックを解除しますか？実際に処理が動いている場合は、途中で止まります。', 'weblock-backup-migration' ),
				'error'          => __( 'エラーが発生しました。', 'weblock-backup-migration' ),
				'uploading'      => __( 'アップロードしています…', 'weblock-backup-migration' ),
				'listUpdated'    => __( '一覧を更新しました。', 'weblock-backup-migration' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_backup_migration_admin_assets' );

/**
 * ヘッダーバー＋ピルタブを描画する。
 *
 * @param string $active 現在のタブ。
 */
function weblock_backup_migration_render_header( $active ) {
	$tabs = array(
		'backup'   => __( 'バックアップ', 'weblock-backup-migration' ),
		'restore'  => __( '復元・インポート', 'weblock-backup-migration' ),
		'settings' => __( '設定', 'weblock-backup-migration' ),
	);
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_BACKUP_MIGRATION_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_BACKUP_MIGRATION_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">Backup &amp; Migration</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_BACKUP_MIGRATION_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'Backup & Migration', 'weblock-backup-migration' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a class="wb-ui-nav__link<?php echo $key === $active ? ' is-active' : ''; ?>"
						href="<?php echo esc_url( admin_url( 'admin.php?page=' . WEBLOCK_BACKUP_MIGRATION_SLUG . '&tab=' . $key ) ); ?>"
						<?php echo $key === $active ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>
	</div>
	<?php
}

/**
 * 実行中ジョブの表示＋強制終了ボタン（期限切れロックは自動解放される）。
 */
function weblock_backup_migration_render_running_job() {
	$lock = weblock_backup_migration_job_lock_info();
	if ( ! $lock ) {
		return;
	}
	$state = weblock_backup_migration_job_get( $lock['job'] );
	$kind  = $lock['kind'] ?: ( $state['kind'] ?? '' );
	$labels = array(
		'backup'  => __( 'バックアップ', 'weblock-backup-migration' ),
		'restore' => __( '復元', 'weblock-backup-migration' ),
	);
	?>
	<div class="wb-ui-card wbm-running" id="wbm-running-job">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( '実行中のジョブがあります', 'weblock-backup-migration' ); ?></h2>
			<p class="wb-ui-card__desc">
				<?php esc_html_e( '別のバックアップ／復元が実行中として記録されています。進捗が止まっている場合は、自動解放時刻にロックが解除されます。今すぐ解除する場合は強制終了してください。', 'weblock-backup-migration' ); ?>
			</p>
		</div>
		<dl class="wbm-manifest">
			<div><dt><?php esc_html_e( '種類', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( $labels[ $kind ] ?? ( $kind ?: '-' ) ); ?></dd></div>
			<div><dt><?php esc_html_e( '開始時刻', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( wp_date( 'Y-m-d H:i:s', $lock['started'] ) ); ?></dd></div>
			<div><dt><?php esc_html_e( '最終進捗時刻', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( wp_date( 'Y-m-d H:i:s', $lock['updated'] ) ); ?></dd></div>
			<div><dt><?php esc_html_e( '自動解放時刻', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( wp_date( 'Y-m-d H:i:s', $lock['expires'] ) ); ?></dd></div>
		</dl>
		<div class="wb-ui-actions">
			<button type="button" class="wb-ui-btn wb-ui-btn--danger" id="wbm-force-release"><?php esc_html_e( '実行中ジョブを強制終了', 'weblock-backup-migration' ); ?></button>
		</div>
	</div>
	<?php
}

/**
 * 中断したジョブの案内（再開／破棄／巻き戻し）。
 *
 * 復元が途中で止まると、セッションが切れて再ログインが必要になる。
 * 再ログイン後にここから続きを再開できるよう、状態を残して表示する。
 */
function weblock_backup_migration_render_interrupted_job() {
	// 期限切れロックがあれば先に中断として確定させる。
	weblock_backup_migration_job_lock_info();
	$state = weblock_backup_migration_job_find_interrupted();
	if ( ! $state ) {
		return;
	}
	$kind        = $state['kind'] ?? '';
	$phase       = $state['phase_before_error'] ?? $state['phase'] ?? '';
	$kind_label  = 'restore' === $kind
		? __( '復元', 'weblock-backup-migration' )
		: __( 'バックアップ', 'weblock-backup-migration' );
	$prebackup   = $state['prebackup_file'] ?? '';
	?>
	<div class="wb-ui-card wbm-interrupted" id="wbm-interrupted-job">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title">
				<?php
				printf(
					/* translators: %s: job kind */
					esc_html__( '中断した%sがあります', 'weblock-backup-migration' ),
					esc_html( $kind_label )
				);
				?>
			</h2>
			<p class="wb-ui-card__desc">
				<?php esc_html_e( '処理が途中で止まっています。まずは「続きから再開する」をお試しください。再開しても同じエラーになる場合は、復元前バックアップから復元して巻き戻すことができます。', 'weblock-backup-migration' ); ?>
			</p>
		</div>
		<dl class="wbm-manifest">
			<div><dt><?php esc_html_e( '止まった段階', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( weblock_backup_migration_phase_label( $kind, $phase ) ); ?></dd></div>
			<div><dt><?php esc_html_e( '開始時刻', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( ! empty( $state['started'] ) ? wp_date( 'Y-m-d H:i:s', (int) $state['started'] ) : '-' ); ?></dd></div>
			<?php if ( ! empty( $state['error_message'] ) ) : ?>
				<div><dt><?php esc_html_e( 'エラー内容', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( $state['error_message'] ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $prebackup ) : ?>
				<div><dt><?php esc_html_e( '復元前バックアップ（巻き戻し用）', 'weblock-backup-migration' ); ?></dt><dd><?php echo esc_html( $prebackup ); ?></dd></div>
			<?php endif; ?>
		</dl>
		<?php if ( 'restore' === $kind && $prebackup ) : ?>
			<p class="wbm-muted">
				<?php
				printf(
					/* translators: %s: pre-restore backup file name */
					esc_html__( '巻き戻す場合は、バックアップタブの一覧から「%s」（種類: 復元前）を復元してください。復元前の状態に戻ります。', 'weblock-backup-migration' ),
					esc_html( $prebackup )
				);
				?>
			</p>
		<?php endif; ?>
		<div class="wb-ui-actions">
			<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbm-resume-job" data-job-id="<?php echo esc_attr( $state['job_id'] ); ?>"><?php esc_html_e( '続きから再開する', 'weblock-backup-migration' ); ?></button>
			<button type="button" class="wb-ui-btn wb-ui-btn--danger" id="wbm-discard-job" data-job-id="<?php echo esc_attr( $state['job_id'] ); ?>"><?php esc_html_e( '中断ジョブを破棄する', 'weblock-backup-migration' ); ?></button>
		</div>
	</div>
	<?php
}

/**
 * 進捗表示エリア（JSが操作）。
 */
function weblock_backup_migration_render_progress() {
	?>
	<div class="wb-ui-card wbm-progress" id="wbm-progress" hidden>
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title" id="wbm-progress-title"><?php esc_html_e( '処理中…', 'weblock-backup-migration' ); ?></h2>
			<p class="wb-ui-card__desc" id="wbm-progress-label"></p>
		</div>
		<div class="wbm-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="wbm-progress-bar-wrap">
			<div class="wbm-progress__fill" id="wbm-progress-fill"></div>
		</div>
		<p class="wbm-progress__percent"><span id="wbm-progress-percent">0</span>%</p>
		<div class="wb-ui-actions">
			<button type="button" class="wb-ui-btn wb-ui-btn--danger" id="wbm-cancel"><?php esc_html_e( '中止する', 'weblock-backup-migration' ); ?></button>
		</div>
	</div>
	<div class="wb-ui-card wbm-result" id="wbm-result" hidden></div>
	<?php
}

/**
 * 復元確認パネル（JSが内容を埋める）。
 */
function weblock_backup_migration_render_restore_confirm() {
	?>
	<div class="wb-ui-card wbm-confirm" id="wbm-confirm" hidden>
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( '復元の確認', 'weblock-backup-migration' ); ?></h2>
			<p class="wb-ui-card__desc">
				<?php esc_html_e( '現在のサイトのデータベースとファイルが、バックアップの内容で上書きされます。復元の直前に、現在の状態のバックアップを自動で作成します。', 'weblock-backup-migration' ); ?>
			</p>
		</div>
		<dl class="wbm-manifest" id="wbm-confirm-manifest"></dl>
		<div class="wbm-target-field">
			<label class="wbm-file-label" for="wbm-target-url"><?php esc_html_e( '移行先URL', 'weblock-backup-migration' ); ?></label>
			<input type="url" id="wbm-target-url" class="wbm-input wbm-target-url" inputmode="url" autocomplete="off" spellcheck="false" placeholder="https://example.com">
			<p class="wbm-muted wbm-target-desc">
				<?php esc_html_e( 'バックアップ元のURLは、このURLに置換して復元します。別ドメインへ移行・検証用サイトを構築する場合は、移行先のURLを指定してください。通常は現在のサイトURLのままで問題ありません。', 'weblock-backup-migration' ); ?>
			</p>
			<p class="wbm-target-note" id="wbm-target-note" hidden>
				<?php esc_html_e( '現在のサイトとは異なるURLが指定されています。復元後は、指定したURLでサイトにアクセスしてください（この管理画面のURLも変わります）。', 'weblock-backup-migration' ); ?>
			</p>
		</div>
		<p class="wbm-target-note">
			<?php esc_html_e( '注意: 復元するとユーザーは移行元サイトのものに置き換わります。下の「このサイトのユーザーを保持する」が有効な場合、このサイトの全ユーザーを残したまま移行元のユーザーが追加されます。', 'weblock-backup-migration' ); ?>
		</p>
		<label class="wbm-confirm__check">
			<input type="checkbox" id="wbm-keep-users" checked>
			<span id="wbm-keep-users-label"><?php esc_html_e( 'このサイトのユーザーを保持する（推奨）', 'weblock-backup-migration' ); ?></span>
		</label>
		<p class="wbm-muted wbm-target-desc">
			<?php esc_html_e( '有効にすると、このサイトの全アカウント（管理者・一般ユーザーとも）を保持したまま、移行元サイトのユーザーが追加されます。同じユーザー名・パスワードでログインできます。無効にすると、復元後は移行元サイトのユーザーだけになります。', 'weblock-backup-migration' ); ?>
		</p>
		<div class="wbm-target-field" id="wbm-keep-users-conflict">
			<span class="wbm-file-label"><?php esc_html_e( 'ユーザー名・メールアドレスが重なった場合', 'weblock-backup-migration' ); ?></span>
			<label class="wbm-confirm__check">
				<input type="radio" name="wbm-keep-users-conflict" value="overwrite" checked>
				<span><?php esc_html_e( 'このサイトのユーザーで上書きする（推奨）', 'weblock-backup-migration' ); ?></span>
			</label>
			<p class="wbm-muted wbm-target-desc">
				<?php esc_html_e( '同じユーザー名・メールアドレスの移行元ユーザーは、このサイトのパスワード・権限などに置き換わります。', 'weblock-backup-migration' ); ?>
			</p>
			<label class="wbm-confirm__check">
				<input type="radio" name="wbm-keep-users-conflict" value="keep_source">
				<span><?php esc_html_e( '保存しない（移行元のユーザーのままにする）', 'weblock-backup-migration' ); ?></span>
			</label>
			<p class="wbm-muted wbm-target-desc">
				<?php esc_html_e( '重なったこのサイトのユーザーは保存されず、移行元ユーザーがそのまま残ります。重なっていないユーザーは保持されます。', 'weblock-backup-migration' ); ?>
			</p>
		</div>
		<label class="wbm-confirm__check">
			<input type="checkbox" id="wbm-confirm-check">
			<?php esc_html_e( '現在のサイトが上書きされることを理解しました', 'weblock-backup-migration' ); ?>
		</label>
		<div class="wb-ui-actions">
			<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbm-confirm-restore" disabled><?php esc_html_e( '復元を実行する', 'weblock-backup-migration' ); ?></button>
			<button type="button" class="wb-ui-btn wb-ui-btn--ghost" id="wbm-confirm-close"><?php esc_html_e( 'キャンセル', 'weblock-backup-migration' ); ?></button>
		</div>
	</div>
	<?php
}

/**
 * バックアップ一覧の中身（空表示またはテーブル）をHTMLで返す。
 * 完了後のその場更新（AJAX）でも同じ描画を使う。
 *
 * @return string
 */
function weblock_backup_migration_backup_list_html() {
	$backups = weblock_backup_migration_list_backups();
	$types   = array(
		'manual'      => __( '手動', 'weblock-backup-migration' ),
		'scheduled'   => __( '自動', 'weblock-backup-migration' ),
		'pre-restore' => __( '復元前', 'weblock-backup-migration' ),
	);
	ob_start();
	?>
		<?php if ( ! $backups ) : ?>
			<p class="wb-ui-empty"><?php esc_html_e( 'まだバックアップがありません。', 'weblock-backup-migration' ); ?></p>
		<?php else : ?>
			<table class="wb-ui-table wbm-table">
				<thead>
					<tr>
						<th><?php esc_html_e( '作成日時', 'weblock-backup-migration' ); ?></th>
						<th><?php esc_html_e( '種類', 'weblock-backup-migration' ); ?></th>
						<th><?php esc_html_e( '内容', 'weblock-backup-migration' ); ?></th>
						<th><?php esc_html_e( 'サイズ', 'weblock-backup-migration' ); ?></th>
						<th><?php esc_html_e( '操作', 'weblock-backup-migration' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $backups as $backup ) : ?>
						<?php $m = $backup['manifest'] ?? array(); ?>
						<tr>
							<td>
								<?php echo esc_html( wp_date( 'Y-m-d H:i', $backup['mtime'] ) ); ?><br>
								<span class="wbm-muted"><?php echo esc_html( $backup['file'] ); ?></span>
							</td>
							<td><span class="wb-ui-badge"><?php echo esc_html( $types[ $m['type'] ?? 'manual' ] ?? ( $m['type'] ?? '-' ) ); ?></span></td>
							<td>
								<?php
								$parts = array();
								if ( ! empty( $m['include_db'] ) ) {
									$parts[] = sprintf(
										/* translators: %s: table count */
										__( 'DB %s テーブル', 'weblock-backup-migration' ),
										number_format_i18n( count( $m['tables'] ?? array() ) )
									);
								}
								if ( ! empty( $m['include_files'] ) ) {
									$parts[] = sprintf(
										/* translators: %s: file count */
										__( 'ファイル %s 件', 'weblock-backup-migration' ),
										number_format_i18n( (int) ( $m['file_count'] ?? 0 ) )
									);
								}
								echo esc_html( $parts ? implode( ' / ', $parts ) : '-' );
								?>
							</td>
							<td><?php echo esc_html( weblock_backup_migration_format_bytes( $backup['size'] ) ); ?></td>
							<td>
								<div class="wbm-row-actions">
									<a class="wb-ui-btn wb-ui-btn--sm" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=weblock_backup_migration_download&file=' . rawurlencode( $backup['file'] ) ), 'weblock_backup_migration_download' ) ); ?>">
										<?php esc_html_e( 'ダウンロード', 'weblock-backup-migration' ); ?>
									</a>
									<button type="button" class="wb-ui-btn wb-ui-btn--sm wbm-restore-btn" data-file="<?php echo esc_attr( $backup['file'] ); ?>">
										<?php esc_html_e( '復元', 'weblock-backup-migration' ); ?>
									</button>
									<button type="button" class="wb-ui-btn wb-ui-btn--sm wb-ui-btn--danger wbm-delete-btn" data-file="<?php echo esc_attr( $backup['file'] ); ?>">
										<?php esc_html_e( '削除', 'weblock-backup-migration' ); ?>
									</button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	<?php
	return ob_get_clean();
}

/**
 * バックアップタブ。
 */
function weblock_backup_migration_render_backup_tab() {
	?>
	<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'バックアップを作成', 'weblock-backup-migration' ); ?></h2>
			<p class="wb-ui-card__desc">
				<?php esc_html_e( 'データベースと wp-content（uploads / themes / plugins など）を1つのzipにまとめます。大きなサイトでも段階実行で進捗を表示します。', 'weblock-backup-migration' ); ?>
			</p>
		</div>
		<div class="wb-ui-actions">
			<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbm-create-backup"><?php esc_html_e( '今すぐバックアップを作成', 'weblock-backup-migration' ); ?></button>
		</div>
	</div>

	<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'バックアップ一覧', 'weblock-backup-migration' ); ?></h2>
			<p class="wb-ui-card__desc">
				<?php
				printf(
					/* translators: %s: backup directory path */
					esc_html__( '保存先は %s です。直接URLではアクセスできず、ダウンロードはこの画面から行います。', 'weblock-backup-migration' ),
					esc_html( implode( ' / ', weblock_backup_migration_backup_dirs() ) )
				);
				?>
			</p>
		</div>
		<div id="wbm-backup-list"><?php echo weblock_backup_migration_backup_list_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	</div>
	<?php
}

/**
 * 復元・インポートタブ。
 */
function weblock_backup_migration_render_restore_tab() {
	$max_upload = size_format( weblock_backup_migration_effective_upload_limit() );
	?>
	<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( 'バックアップファイルをインポートして復元', 'weblock-backup-migration' ); ?></h2>
			<p class="wb-ui-card__desc">
				<?php
				printf(
					/* translators: %s: max upload size */
					esc_html__( '別のサイトで作成した WeBlock Backup & Migration のzipをアップロードして、このサイトへ移行・復元できます。アップロード上限は %s です。大きなファイルはFTP等で uploads/weblock-backups/ に置き、バックアップタブの一覧から復元してください。', 'weblock-backup-migration' ),
					esc_html( $max_upload )
				);
				?>
			</p>
		</div>
		<form id="wbm-upload-form">
			<label class="wbm-file-label" for="wbm-upload-file"><?php esc_html_e( 'バックアップzipを選択', 'weblock-backup-migration' ); ?></label>
			<input type="file" id="wbm-upload-file" name="backup_file" accept=".zip,application/zip" required>
			<div class="wb-ui-actions">
				<button type="submit" class="wb-ui-btn wb-ui-btn--primary"><?php esc_html_e( 'アップロードして確認する', 'weblock-backup-migration' ); ?></button>
			</div>
		</form>
		<p class="wbm-muted">
			<?php esc_html_e( '復元すると現在のサイトが上書きされます。復元直前に現在の状態のバックアップを自動作成しますが、大切なサイトでは事前に手動バックアップのダウンロードもおすすめします。', 'weblock-backup-migration' ); ?>
		</p>
	</div>
	<?php
}

/**
 * 設定タブ。
 */
function weblock_backup_migration_render_settings_tab() {
	$settings  = weblock_backup_migration_settings();
	$next      = wp_next_scheduled( 'weblock_backup_migration_scheduled_backup' );
	$schedules = array(
		'none'    => __( '自動バックアップしない', 'weblock-backup-migration' ),
		'daily'   => __( '毎日', 'weblock-backup-migration' ),
		'weekly'  => __( '毎週', 'weblock-backup-migration' ),
		'monthly' => __( '毎月', 'weblock-backup-migration' ),
	);
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="weblock_backup_migration_save_settings">
		<?php wp_nonce_field( 'weblock_backup_migration_settings' ); ?>

		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( '自動バックアップ', 'weblock-backup-migration' ); ?></h2>
				<p class="wb-ui-card__desc">
					<?php
					if ( $next ) {
						printf(
							/* translators: %s: next run datetime */
							esc_html__( '次回実行予定: %s（WP-Cronのため、サイトへのアクセス状況で前後します）', 'weblock-backup-migration' ),
							esc_html( wp_date( 'Y-m-d H:i', $next ) )
						);
					} else {
						esc_html_e( '現在、自動バックアップは登録されていません。', 'weblock-backup-migration' );
					}
					?>
				</p>
			</div>
			<div class="wb-ui-field-row">
				<div>
					<label class="wb-ui-field-row__label" for="wbm-schedule"><?php esc_html_e( 'スケジュール', 'weblock-backup-migration' ); ?></label>
					<p class="wb-ui-field-row__desc"><?php esc_html_e( 'WP-Cronで定期的にバックアップを作成します。', 'weblock-backup-migration' ); ?></p>
				</div>
				<select id="wbm-schedule" name="schedule" class="wbm-input">
					<?php foreach ( $schedules as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['schedule'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="wb-ui-field-row">
				<div>
					<label class="wb-ui-field-row__label" for="wbm-retention"><?php esc_html_e( '保持するバックアップ数', 'weblock-backup-migration' ); ?></label>
					<p class="wb-ui-field-row__desc"><?php esc_html_e( '新しいバックアップ作成時に、古いものから自動削除します。0で無制限です。', 'weblock-backup-migration' ); ?></p>
				</div>
				<input type="number" id="wbm-retention" name="retention" class="wbm-input" min="0" max="100" value="<?php echo esc_attr( $settings['retention'] ); ?>">
			</div>
		</div>

		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( 'バックアップ対象と除外', 'weblock-backup-migration' ); ?></h2>
			</div>
			<div class="wb-ui-field-row">
				<div>
					<span class="wb-ui-field-row__label"><?php esc_html_e( 'データベースを含める', 'weblock-backup-migration' ); ?></span>
				</div>
				<label class="wb-ui-toggle"><input type="checkbox" name="include_db" value="1" <?php checked( $settings['include_db'] ); ?>></label>
			</div>
			<div class="wb-ui-field-row">
				<div>
					<span class="wb-ui-field-row__label"><?php esc_html_e( 'ファイル（wp-content）を含める', 'weblock-backup-migration' ); ?></span>
				</div>
				<label class="wb-ui-toggle"><input type="checkbox" name="include_files" value="1" <?php checked( $settings['include_files'] ); ?>></label>
			</div>
			<div class="wb-ui-field-row">
				<div>
					<span class="wb-ui-field-row__label"><?php esc_html_e( 'メディア（uploads）を除外する', 'weblock-backup-migration' ); ?></span>
					<p class="wb-ui-field-row__desc"><?php esc_html_e( '容量を抑えたい場合に。復元してもメディアは戻りません。', 'weblock-backup-migration' ); ?></p>
				</div>
				<label class="wb-ui-toggle"><input type="checkbox" name="exclude_media" value="1" <?php checked( $settings['exclude_media'] ); ?>></label>
			</div>
			<div class="wb-ui-field-row">
				<div>
					<label class="wb-ui-field-row__label" for="wbm-exclude-dirs"><?php esc_html_e( '除外フォルダ', 'weblock-backup-migration' ); ?></label>
					<p class="wb-ui-field-row__desc"><?php esc_html_e( 'wp-content からの相対パスを1行に1つ。例: uploads/cache', 'weblock-backup-migration' ); ?></p>
				</div>
				<textarea id="wbm-exclude-dirs" name="exclude_dirs" class="wbm-input" rows="4"><?php echo esc_textarea( $settings['exclude_dirs'] ); ?></textarea>
			</div>
			<div class="wb-ui-field-row">
				<div>
					<label class="wb-ui-field-row__label" for="wbm-exclude-tables"><?php esc_html_e( '除外テーブル', 'weblock-backup-migration' ); ?></label>
					<p class="wb-ui-field-row__desc"><?php esc_html_e( 'テーブル名を1行に1つ。末尾に * を付けると前方一致です。', 'weblock-backup-migration' ); ?></p>
				</div>
				<textarea id="wbm-exclude-tables" name="exclude_tables" class="wbm-input" rows="4"><?php echo esc_textarea( $settings['exclude_tables'] ); ?></textarea>
			</div>
			<div class="wb-ui-footer-actions">
				<button type="submit" class="wb-ui-btn wb-ui-btn--primary"><?php esc_html_e( '設定を保存', 'weblock-backup-migration' ); ?></button>
			</div>
		</div>
	</form>

	<div class="wb-ui-card">
		<div class="wb-ui-card__head">
			<h2 class="wb-ui-card__title"><?php esc_html_e( '壊れた % 表記の修復', 'weblock-backup-migration' ); ?></h2>
			<p class="wb-ui-card__desc">
				<?php esc_html_e( '旧バージョンのバックアップを復元したサイトでは、CSSの「100%」などの % が {ハッシュ文字列} に置き換わっている場合があります。このボタンでデータベース全体を走査し、% に戻します（シリアライズデータ対応）。実行前にバックアップを作成してください。', 'weblock-backup-migration' ); ?>
			</p>
		</div>
		<div class="wb-ui-actions">
			<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wbm-repair-placeholder"><?php esc_html_e( '% 表記を修復する', 'weblock-backup-migration' ); ?></button>
		</div>
		<p class="wbm-muted" id="wbm-repair-placeholder-result" hidden></p>
	</div>
	<?php
}

/**
 * 管理画面本体。
 */
function weblock_backup_migration_render_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-backup-migration' ) );
	}
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'backup'; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! in_array( $tab, array( 'backup', 'restore', 'settings' ), true ) ) {
		$tab = 'backup';
	}
	?>
	<div class="wrap wb-ui">
		<?php weblock_backup_migration_render_header( $tab ); ?>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( '設定を保存しました。', 'weblock-backup-migration' ); ?></p></div>
		<?php endif; ?>
		<?php weblock_backup_migration_render_running_job(); ?>
		<?php weblock_backup_migration_render_interrupted_job(); ?>
		<?php weblock_backup_migration_render_progress(); ?>
		<?php weblock_backup_migration_render_restore_confirm(); ?>
		<?php
		if ( 'restore' === $tab ) {
			weblock_backup_migration_render_restore_tab();
		} elseif ( 'settings' === $tab ) {
			weblock_backup_migration_render_settings_tab();
		} else {
			weblock_backup_migration_render_backup_tab();
		}
		?>
	</div>
	<?php
}

/**
 * 設定保存（admin-post）。
 */
function weblock_backup_migration_save_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-backup-migration' ) );
	}
	check_admin_referer( 'weblock_backup_migration_settings' );
	$schedule = isset( $_POST['schedule'] ) ? sanitize_key( wp_unslash( $_POST['schedule'] ) ) : 'none';
	if ( ! in_array( $schedule, array( 'none', 'daily', 'weekly', 'monthly' ), true ) ) {
		$schedule = 'none';
	}
	$settings = array(
		'schedule'       => $schedule,
		'retention'      => isset( $_POST['retention'] ) ? max( 0, min( 100, (int) $_POST['retention'] ) ) : 5,
		'include_db'     => empty( $_POST['include_db'] ) ? 0 : 1,
		'include_files'  => empty( $_POST['include_files'] ) ? 0 : 1,
		'exclude_media'  => empty( $_POST['exclude_media'] ) ? 0 : 1,
		'exclude_dirs'   => isset( $_POST['exclude_dirs'] ) ? sanitize_textarea_field( wp_unslash( $_POST['exclude_dirs'] ) ) : '',
		'exclude_tables' => isset( $_POST['exclude_tables'] ) ? sanitize_textarea_field( wp_unslash( $_POST['exclude_tables'] ) ) : '',
	);
	update_option( 'weblock_backup_migration_settings', $settings );
	weblock_backup_migration_reschedule();
	wp_safe_redirect( admin_url( 'admin.php?page=' . WEBLOCK_BACKUP_MIGRATION_SLUG . '&tab=settings&saved=1' ) );
	exit;
}
add_action( 'admin_post_weblock_backup_migration_save_settings', 'weblock_backup_migration_save_settings' );

/**
 * ダウンロード（権限チェック経由のみ）。
 */
function weblock_backup_migration_download() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-backup-migration' ) );
	}
	check_admin_referer( 'weblock_backup_migration_download' );
	$file = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
	if ( ! weblock_backup_migration_is_backup_filename( $file ) ) {
		wp_die( esc_html__( '不正なファイル名です。', 'weblock-backup-migration' ) );
	}
	$path = weblock_backup_migration_find_backup_file( $file );
	if ( ! $path ) {
		wp_die( esc_html__( 'ファイルが見つかりません。', 'weblock-backup-migration' ) );
	}
	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . $file . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore
	exit;
}
add_action( 'admin_post_weblock_backup_migration_download', 'weblock_backup_migration_download' );

/**
 * AJAX: バックアップ開始。
 */
function weblock_backup_migration_ajax_start_backup() {
	weblock_backup_migration_ajax_guard();
	$state = weblock_backup_migration_backup_start( 'manual' );
	if ( is_wp_error( $state ) ) {
		wp_send_json_error( array( 'message' => $state->get_error_message() ) );
	}
	$progress = weblock_backup_migration_backup_progress( $state );
	wp_send_json_success(
		array(
			'job_id'   => $state['job_id'],
			'progress' => $progress['progress'],
			'label'    => $progress['label'],
			'done'     => false,
		)
	);
}
add_action( 'wp_ajax_weblock_backup_migration_start_backup', 'weblock_backup_migration_ajax_start_backup' );

/**
 * ジョブ継続リクエストを認可し、ジョブ状態を返す。
 *
 * 復元ではDB上書きでユーザーが入れ替わり、ログイン／nonceが無効になることがある。
 * そのため復元開始時に発行した秘密トークン（状態にはハッシュのみ保存）でも
 * 継続を認可する。トークンが無い場合は通常の管理者権限＋nonceチェック。
 *
 * @param string $job_id ジョブID。
 * @return array ジョブ状態（失敗時はJSONエラーで終了）。
 */
function weblock_backup_migration_job_authorize( $job_id ) {
	$token = isset( $_POST['job_token'] ) ? sanitize_text_field( wp_unslash( $_POST['job_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' !== $token ) {
		$state = weblock_backup_migration_job_get( $job_id );
		if ( $state && ! empty( $state['job_token_hash'] ) && hash_equals( (string) $state['job_token_hash'], hash( 'sha256', $token ) ) ) {
			return $state;
		}
		wp_send_json_error( array( 'message' => __( 'ジョブが見つかりません。最初からやり直してください。', 'weblock-backup-migration' ) ), 403 );
	}
	weblock_backup_migration_ajax_guard();
	$state = weblock_backup_migration_job_get( $job_id );
	if ( ! $state ) {
		wp_send_json_error( array( 'message' => __( 'ジョブが見つかりません。最初からやり直してください。', 'weblock-backup-migration' ) ) );
	}
	return $state;
}

/**
 * AJAX: ジョブを1ステップ進める（バックアップ／復元共通）。
 */
function weblock_backup_migration_ajax_job_step() {
	$job_id = isset( $_POST['job_id'] ) ? sanitize_key( wp_unslash( $_POST['job_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$state  = weblock_backup_migration_job_authorize( $job_id );
	// ロックの生存確認（最終進捗・期限延長）を更新する。
	weblock_backup_migration_job_touch( $job_id );
	weblock_backup_migration_job_register_shutdown_release( $job_id );

	$phase_before = $state['phase'] ?? '';
	try {
		$state = ( 'restore' === $state['kind'] ) ? weblock_backup_migration_restore_step( $state ) : weblock_backup_migration_backup_step( $state );
	} catch ( Throwable $e ) {
		$state = new WP_Error( 'exception', $e->getMessage() );
	}
	if ( is_wp_error( $state ) ) {
		// ロックは確実に解放するが、状態は中断として残して再開できるようにする。
		// （DB上書き後でもファイル基準で解放できる。）
		$original  = weblock_backup_migration_job_get( $job_id );
		$kind      = $original['kind'] ?? 'restore';
		$message   = $state->get_error_message();
		$prebackup = $original['prebackup_file'] ?? '';
		if ( is_array( $original ) ) {
			$original['phase'] = $phase_before;
			weblock_backup_migration_job_mark_error( $original, $message );
		} else {
			weblock_backup_migration_job_lock_release_only( $job_id );
			weblock_backup_migration_log_error( $kind . ':' . $phase_before, $message );
		}
		wp_send_json_error(
			array(
				'message'        => $message,
				'phase'          => $phase_before,
				'phase_label'    => weblock_backup_migration_phase_label( $kind, $phase_before ),
				'kind'           => $kind,
				'job_id'         => $job_id,
				'resumable'      => is_array( $original ),
				'prebackup_file' => $prebackup,
			)
		);
	}
	$progress = ( 'restore' === $state['kind'] ) ? weblock_backup_migration_restore_progress( $state ) : weblock_backup_migration_backup_progress( $state );
	$done     = ( 'done' === $state['phase'] );
	if ( $done ) {
		weblock_backup_migration_job_delete( $job_id );
	} else {
		weblock_backup_migration_job_save( $job_id, $state );
	}
	wp_send_json_success(
		array(
			'job_id'   => $job_id,
			'progress' => $progress['progress'],
			'label'    => $progress['label'],
			'done'     => $done,
			'result'   => $state['result'] ?? null,
		)
	);
}
add_action( 'wp_ajax_weblock_backup_migration_job_step', 'weblock_backup_migration_ajax_job_step' );

/**
 * AJAX: ジョブ中止。
 */
function weblock_backup_migration_ajax_job_cancel() {
	$job_id = isset( $_POST['job_id'] ) ? sanitize_key( wp_unslash( $_POST['job_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$state  = weblock_backup_migration_job_authorize( $job_id );
	if ( 'restore' === $state['kind'] && ! in_array( $state['phase'], array( 'prebackup', 'extract' ), true ) ) {
		wp_send_json_error( array( 'message' => __( '復元の上書きが始まっているため中止できません。完了までお待ちください。', 'weblock-backup-migration' ) ) );
	}
	if ( ! empty( $state['prebackup']['tmp_dir'] ) ) {
		weblock_backup_migration_rmdir_recursive( $state['prebackup']['tmp_dir'] );
	}
	if ( ! empty( $state['tmp_dir'] ) ) {
		weblock_backup_migration_rmdir_recursive( $state['tmp_dir'] );
	}
	weblock_backup_migration_job_delete( $job_id );
	wp_send_json_success();
}
add_action( 'wp_ajax_weblock_backup_migration_job_cancel', 'weblock_backup_migration_ajax_job_cancel' );

/**
 * AJAX: 実行中ジョブを強制終了し、ロックを解除する。
 */
function weblock_backup_migration_ajax_job_force_release() {
	weblock_backup_migration_ajax_guard();
	weblock_backup_migration_job_force_release();
	wp_send_json_success();
}
add_action( 'wp_ajax_weblock_backup_migration_job_force_release', 'weblock_backup_migration_ajax_job_force_release' );

/**
 * AJAX: バックアップ削除。
 */
function weblock_backup_migration_ajax_delete_backup() {
	weblock_backup_migration_ajax_guard();
	$file = isset( $_POST['file'] ) ? sanitize_file_name( wp_unslash( $_POST['file'] ) ) : '';
	if ( ! weblock_backup_migration_is_backup_filename( $file ) ) {
		wp_send_json_error( array( 'message' => __( '不正なファイル名です。', 'weblock-backup-migration' ) ) );
	}
	$path = weblock_backup_migration_find_backup_file( $file );
	if ( $path ) {
		@unlink( $path ); // phpcs:ignore
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_weblock_backup_migration_delete_backup', 'weblock_backup_migration_ajax_delete_backup' );

/**
 * AJAX: バックアップ一覧HTML（完了・削除後のその場更新用）。
 */
function weblock_backup_migration_ajax_list_backups() {
	weblock_backup_migration_ajax_guard();
	// 完了済み・残留ロックがあればこの時点で掃除する。
	weblock_backup_migration_job_lock_info();
	wp_send_json_success( array( 'html' => weblock_backup_migration_backup_list_html() ) );
}
add_action( 'wp_ajax_weblock_backup_migration_list_backups', 'weblock_backup_migration_ajax_list_backups' );

/**
 * マニフェストを確認画面用に整形する。
 *
 * @param array $manifest マニフェスト。
 * @return array
 */
function weblock_backup_migration_manifest_summary( $manifest ) {
	return array(
		'site_url'    => $manifest['site_url'] ?? '-',
		'source_home_url'  => weblock_backup_migration_normalize_url_base( $manifest['home'] ?? $manifest['home_url'] ?? $manifest['site_url'] ?? '' ),
		'source_siteurl'   => weblock_backup_migration_normalize_url_base( $manifest['siteurl'] ?? '' ),
		'current_home_url' => weblock_backup_migration_normalize_url_base( get_option( 'home' ) ),
		'current_siteurl'  => weblock_backup_migration_normalize_url_base( get_option( 'siteurl' ) ),
		'created_at'  => isset( $manifest['created_at'] ) ? wp_date( 'Y-m-d H:i', strtotime( $manifest['created_at'] ) ) : '-',
		'wp_version'  => $manifest['wp_version'] ?? '-',
		'php_version' => $manifest['php_version'] ?? '-',
		'tables'      => count( $manifest['tables'] ?? array() ),
		'file_count'  => (int) ( $manifest['file_count'] ?? 0 ),
		'include_db'  => ! empty( $manifest['include_db'] ),
		'include_files' => ! empty( $manifest['include_files'] ),
		'theme'       => $manifest['stylesheet'] ?? '',
		'parent_theme' => $manifest['template'] ?? '',
		'current_user_login' => wp_get_current_user() ? wp_get_current_user()->user_login : '',
	);
}

/**
 * AJAX: 復元対象の情報取得（確認画面用）。
 */
function weblock_backup_migration_ajax_restore_info() {
	weblock_backup_migration_ajax_guard();
	$file = isset( $_POST['file'] ) ? sanitize_file_name( wp_unslash( $_POST['file'] ) ) : '';
	if ( ! weblock_backup_migration_is_backup_filename( $file ) ) {
		wp_send_json_error( array( 'message' => __( '不正なファイル名です。', 'weblock-backup-migration' ) ) );
	}
	$path     = weblock_backup_migration_find_backup_file( $file );
	$manifest = $path ? weblock_backup_migration_read_manifest( $path ) : null;
	// 旧名（WeBlock Manager & Backup）時代に作成したバックアップも受け付ける。
	if ( ! $manifest || ! in_array( $manifest['format'] ?? '', array( 'weblock-backup-migration', 'weblock-manager-backup' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'このファイルは WeBlock Backup & Migration のバックアップ形式ではありません。', 'weblock-backup-migration' ) ) );
	}
	wp_send_json_success(
		array(
			'file'     => $file,
			'manifest' => weblock_backup_migration_manifest_summary( $manifest ),
		)
	);
}
add_action( 'wp_ajax_weblock_backup_migration_restore_info', 'weblock_backup_migration_ajax_restore_info' );

/**
 * AJAX: インポート用zipアップロード。
 */
function weblock_backup_migration_ajax_upload_import() {
	// post_max_size を超えると $_POST 自体が空になり、nonce チェックで
	// 原因不明のエラーになるため、先に具体的なメッセージを返す。
	$content_length = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0; // phpcs:ignore
	if ( empty( $_POST ) && $content_length > 0 ) { // phpcs:ignore
		wp_send_json_error(
			array(
				'message' => sprintf(
					/* translators: %s: max upload size */
					__( 'ファイルが大きすぎてアップロードできませんでした。アップロード上限は %s です。大きなバックアップはFTP等で uploads/weblock-backups/ に置き、バックアップタブの一覧から復元してください。', 'weblock-backup-migration' ),
					size_format( weblock_backup_migration_effective_upload_limit() )
				),
			),
			413
		);
	}
	weblock_backup_migration_ajax_guard();
	if ( empty( $_FILES['backup_file'] ) || ! isset( $_FILES['backup_file']['error'] ) || UPLOAD_ERR_OK !== (int) $_FILES['backup_file']['error'] ) { // phpcs:ignore
		$upload_error = isset( $_FILES['backup_file']['error'] ) ? (int) $_FILES['backup_file']['error'] : UPLOAD_ERR_NO_FILE; // phpcs:ignore
		if ( in_array( $upload_error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			$message = sprintf(
				/* translators: %s: max upload size */
				__( 'ファイルが大きすぎてアップロードできませんでした。アップロード上限は %s です。大きなバックアップはFTP等で uploads/weblock-backups/ に置き、バックアップタブの一覧から復元してください。', 'weblock-backup-migration' ),
				size_format( weblock_backup_migration_effective_upload_limit() )
			);
		} elseif ( UPLOAD_ERR_PARTIAL === $upload_error ) {
			$message = __( 'アップロードが途中で中断されました。通信環境を確認して、もう一度お試しください。', 'weblock-backup-migration' );
		} elseif ( UPLOAD_ERR_NO_FILE === $upload_error ) {
			$message = __( 'ファイルが選択されていません。', 'weblock-backup-migration' );
		} else {
			$message = sprintf(
				/* translators: %d: upload error code */
				__( 'アップロードに失敗しました（エラーコード: %d）。サーバーの一時フォルダや書き込み権限を確認してください。', 'weblock-backup-migration' ),
				$upload_error
			);
		}
		weblock_backup_migration_log_error( 'upload', $message );
		wp_send_json_error( array( 'message' => $message ) );
	}
	weblock_backup_migration_ensure_backup_dir();
	$filename = 'weblock-import-' . gmdate( 'Ymd-His' ) . '-' . wp_generate_password( 10, false ) . '.zip';
	$dest     = weblock_backup_migration_backup_dir() . $filename;
	$tmp_name = sanitize_text_field( wp_unslash( $_FILES['backup_file']['tmp_name'] ) ); // phpcs:ignore
	if ( ! is_uploaded_file( $tmp_name ) || ! move_uploaded_file( $tmp_name, $dest ) ) { // phpcs:ignore
		wp_send_json_error( array( 'message' => __( 'アップロードファイルを保存できませんでした。', 'weblock-backup-migration' ) ) );
	}
	$manifest = weblock_backup_migration_read_manifest( $dest );
	// 旧名（WeBlock Manager & Backup）時代に作成したバックアップも受け付ける。
	if ( ! $manifest || ! in_array( $manifest['format'] ?? '', array( 'weblock-backup-migration', 'weblock-manager-backup' ), true ) ) {
		@unlink( $dest ); // phpcs:ignore
		wp_send_json_error( array( 'message' => __( 'このファイルは WeBlock Backup & Migration のバックアップ形式ではありません。', 'weblock-backup-migration' ) ) );
	}
	wp_send_json_success(
		array(
			'file'     => $filename,
			'manifest' => weblock_backup_migration_manifest_summary( $manifest ),
		)
	);
}
add_action( 'wp_ajax_weblock_backup_migration_upload_import', 'weblock_backup_migration_ajax_upload_import' );

/**
 * AJAX: 復元開始。
 */
function weblock_backup_migration_ajax_start_restore() {
	weblock_backup_migration_ajax_guard();
	$file = isset( $_POST['file'] ) ? sanitize_file_name( wp_unslash( $_POST['file'] ) ) : '';
	if ( ! weblock_backup_migration_is_backup_filename( $file ) ) {
		wp_send_json_error( array( 'message' => __( '不正なファイル名です。', 'weblock-backup-migration' ) ) );
	}
	$target_url = isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : '';
	$keep_users = ! isset( $_POST['keep_users'] ) && ! isset( $_POST['keep_admin'] )
		|| '0' !== (string) wp_unslash( $_POST['keep_users'] ?? $_POST['keep_admin'] ); // phpcs:ignore
	$keep_users_overwrite = ! isset( $_POST['keep_users_overwrite'] )
		|| '0' !== (string) wp_unslash( $_POST['keep_users_overwrite'] ); // phpcs:ignore
	$path       = weblock_backup_migration_find_backup_file( $file );
	if ( ! $path ) {
		wp_send_json_error( array( 'message' => __( 'ファイルが見つかりません。', 'weblock-backup-migration' ) ) );
	}
	$state      = weblock_backup_migration_restore_start( $path, 0 === strpos( $file, 'weblock-import-' ), $target_url, $keep_users, $keep_users_overwrite );
	if ( is_wp_error( $state ) ) {
		wp_send_json_error( array( 'message' => $state->get_error_message() ) );
	}
	$progress = weblock_backup_migration_restore_progress( $state );
	wp_send_json_success(
		array(
			'job_id'    => $state['job_id'],
			'job_token' => $state['job_token'] ?? '',
			'progress'  => $progress['progress'],
			'label'     => $progress['label'],
			'done'      => false,
		)
	);
}
add_action( 'wp_ajax_weblock_backup_migration_start_restore', 'weblock_backup_migration_ajax_start_restore' );

/**
 * AJAX: 中断したジョブを続きから再開する。
 */
function weblock_backup_migration_ajax_job_resume() {
	weblock_backup_migration_ajax_guard();
	$job_id = isset( $_POST['job_id'] ) ? sanitize_key( wp_unslash( $_POST['job_id'] ) ) : '';
	$state  = weblock_backup_migration_job_get( $job_id );
	if ( ! $state || 'done' === ( $state['phase'] ?? '' ) ) {
		wp_send_json_error( array( 'message' => __( '中断したジョブが見つかりません。最初からやり直してください。', 'weblock-backup-migration' ) ) );
	}
	if ( ! weblock_backup_migration_job_lock( $job_id, $state['kind'] ?? '' ) ) {
		wp_send_json_error( array( 'message' => weblock_backup_migration_job_locked_message() ) );
	}
	// 止まった段階から再開する（DBの読み位置・ファイル展開の続きは状態に残っている）。
	if ( 'error' === ( $state['phase'] ?? '' ) ) {
		$state['phase'] = $state['phase_before_error'] ?? 'extract';
	}
	// 旧バージョンで開始した復元ジョブにはユーザースナップショットが無い。
	// 復元前バックアップからこのサイトの全ユーザーを取り出して保持を効かせる。
	// （DB未上書きの段階なら現在の全ユーザーをそのまま控える。）
	if ( 'restore' === ( $state['kind'] ?? '' ) && empty( $state['keep_users'] ) && empty( $state['keep_admin'] )
		&& ! isset( $state['keep_users_requested'] ) && ! isset( $state['keep_admin_requested'] ) ) {
		$recovered = null;
		if ( ! empty( $state['prebackup_file'] ) ) {
			$prebackup_path = weblock_backup_migration_find_backup_file( $state['prebackup_file'] );
			if ( $prebackup_path ) {
				$recovered = weblock_backup_migration_snapshot_users_from_backup( $prebackup_path );
			}
		}
		if ( ! $recovered && in_array( $state['phase'], array( 'prebackup', 'extract', 'files' ), true ) ) {
			$recovered = weblock_backup_migration_snapshot_all_users();
		}
		if ( $recovered ) {
			$state['keep_users']           = $recovered;
			$state['keep_users_requested'] = true;
			if ( ! isset( $state['keep_users_overwrite'] ) ) {
				$state['keep_users_overwrite'] = true;
			}
		}
	}
	unset( $state['error_message'], $state['error_at'], $state['phase_before_error'] );
	// 継続トークンは再発行する（再ログイン後でも安全に継続できるように）。
	$job_token = '';
	if ( 'restore' === ( $state['kind'] ?? '' ) ) {
		$job_token               = wp_generate_password( 32, false );
		$state['job_token_hash'] = hash( 'sha256', $job_token );
	}
	weblock_backup_migration_job_save( $job_id, $state );
	$progress = ( 'restore' === $state['kind'] ) ? weblock_backup_migration_restore_progress( $state ) : weblock_backup_migration_backup_progress( $state );
	wp_send_json_success(
		array(
			'job_id'    => $job_id,
			'job_token' => $job_token,
			'kind'      => $state['kind'] ?? '',
			'progress'  => $progress['progress'],
			'label'     => $progress['label'],
			'done'      => false,
		)
	);
}
add_action( 'wp_ajax_weblock_backup_migration_job_resume', 'weblock_backup_migration_ajax_job_resume' );

/**
 * AJAX: 中断したジョブを破棄する（作業フォルダと状態を削除）。
 */
function weblock_backup_migration_ajax_job_discard() {
	weblock_backup_migration_ajax_guard();
	$job_id = isset( $_POST['job_id'] ) ? sanitize_key( wp_unslash( $_POST['job_id'] ) ) : '';
	$state  = weblock_backup_migration_job_get( $job_id );
	if ( is_array( $state ) ) {
		// DB上書き後に破棄する場合も、このサイトのユーザーは復活させてから消す。
		if ( 'restore' === ( $state['kind'] ?? '' ) && ( ! empty( $state['keep_users'] ) || ! empty( $state['keep_admin'] ) ) ) {
			$phase = $state['phase_before_error'] ?? $state['phase'] ?? '';
			if ( in_array( $phase, array( 'db', 'url', 'finalize' ), true ) ) {
				weblock_backup_migration_restore_apply_kept_users( $state );
			}
		}
		weblock_backup_migration_job_cleanup_state( $state );
	}
	weblock_backup_migration_job_delete( $job_id );
	wp_send_json_success();
}
add_action( 'wp_ajax_weblock_backup_migration_job_discard', 'weblock_backup_migration_ajax_job_discard' );

/**
 * AJAX: 壊れた % 表記（{sha256}）をDB全体で一括修復する。
 *
 * 旧バージョンのバックアップを復元したサイト向け。復元し直さなくても
 * CSSの 100% 等を元に戻せる。
 */
function weblock_backup_migration_ajax_repair_placeholder() {
	weblock_backup_migration_ajax_guard();
	$result = weblock_backup_migration_repair_placeholder_escapes();
	weblock_backup_migration_log_error(
		'repair_placeholder',
		sprintf( 'rows=%d replacements=%d tables=%d', $result['rows'], $result['replacements'], $result['tables'] )
	);
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_weblock_backup_migration_repair_placeholder', 'weblock_backup_migration_ajax_repair_placeholder' );
