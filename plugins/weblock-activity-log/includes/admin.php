<?php
/**
 * WeBlock Activity Log — 管理画面。
 *
 * トップメニュー「Activity Log」。ログ一覧（フィルター・ページネーション・
 * 詳細展開・CSVエクスポート）と設定（保持期間・記録ON/OFF・IPマスク）。
 * 閲覧・設定・出力はいずれも manage_options が必要。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WeBlock_Activity_Log_Admin {

	const PAGE_SLUG = 'weblock-activity-log';
	const PER_PAGE  = 50;
	const CSV_LIMIT = 10000;

	/** @var string 管理画面のフックサフィックス。 */
	private static $hook_suffix = '';

	/**
	 * フック登録。
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_weblock_activity_log_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_weblock_activity_log_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_weblock_activity_log_cleanup', array( __CLASS__, 'handle_cleanup' ) );
	}

	/**
	 * トップメニュー「Activity Log」。
	 */
	public static function admin_menu() {
		self::$hook_suffix = add_menu_page(
			__( 'Activity Log', 'weblock-activity-log' ),
			__( 'Activity Log', 'weblock-activity-log' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-list-view',
			76
		);
	}

	/**
	 * 自画面でのみアセットを読み込む。
	 *
	 * @param string $hook 現在の管理画面フック。
	 */
	public static function enqueue_assets( $hook ) {
		if ( $hook !== self::$hook_suffix ) {
			return;
		}
		wp_enqueue_style(
			'weblock-admin-ui',
			WEBLOCK_ACTIVITY_LOG_URL . 'assets/admin-ui.css',
			array(),
			WEBLOCK_ACTIVITY_LOG_VERSION
		);
		wp_enqueue_style(
			'weblock-activity-log',
			WEBLOCK_ACTIVITY_LOG_URL . 'assets/css/activity-log.css',
			array( 'weblock-admin-ui' ),
			WEBLOCK_ACTIVITY_LOG_VERSION
		);
		wp_enqueue_script(
			'weblock-activity-log',
			WEBLOCK_ACTIVITY_LOG_URL . 'assets/js/activity-log.js',
			array(),
			WEBLOCK_ACTIVITY_LOG_VERSION,
			true
		);
	}

	/* ---------------------------------------------------------------
	 * フィルター・クエリ
	 * ------------------------------------------------------------- */

	/**
	 * リクエストからフィルターを取り出してサニタイズする。
	 *
	 * @param array $source $_GET 相当。
	 * @return array{user:string,action:string,from:string,to:string,keyword:string}
	 */
	private static function filters_from_request( $source ) {
		$get = function ( $key ) use ( $source ) {
			return isset( $source[ $key ] ) ? sanitize_text_field( wp_unslash( $source[ $key ] ) ) : '';
		};
		$from = $get( 'from' );
		$to   = $get( 'to' );
		// 日付形式（Y-m-d）以外は無効にする。
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
			$from = '';
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
			$to = '';
		}
		$action = $get( 'action_filter' );
		$known  = array();
		foreach ( WeBlock_Activity_Log::action_labels() as $actions ) {
			$known = array_merge( $known, array_keys( $actions ) );
		}
		if ( ! in_array( $action, $known, true ) ) {
			$action = '';
		}
		return array(
			'user'    => $get( 'user_filter' ),
			'action'  => $action,
			'from'    => $from,
			'to'      => $to,
			'keyword' => $get( 'keyword' ),
		);
	}

	/**
	 * フィルターから WHERE 句とプレースホルダ値を作る。
	 *
	 * @param array $filters filters_from_request() の結果。
	 * @return array{0:string,1:array} WHERE句（先頭に WHERE なし）と値一覧。
	 */
	private static function build_where( $filters ) {
		global $wpdb;
		$clauses = array( '1=1' );
		$values  = array();

		if ( '' !== $filters['user'] ) {
			// ユーザーフィルターは user_login の完全一致（ログイン失敗の試行名も拾える）。
			$clauses[] = 'user_login = %s';
			$values[]  = $filters['user'];
		}
		if ( '' !== $filters['action'] ) {
			$clauses[] = 'action = %s';
			$values[]  = $filters['action'];
		}
		if ( '' !== $filters['from'] ) {
			$clauses[] = 'created_at >= %s';
			$values[]  = $filters['from'] . ' 00:00:00';
		}
		if ( '' !== $filters['to'] ) {
			$clauses[] = 'created_at <= %s';
			$values[]  = $filters['to'] . ' 23:59:59';
		}
		if ( '' !== $filters['keyword'] ) {
			$like      = '%' . $wpdb->esc_like( $filters['keyword'] ) . '%';
			$clauses[] = '(object_title LIKE %s OR user_login LIKE %s OR details LIKE %s OR ip LIKE %s OR action LIKE %s)';
			$values    = array_merge( $values, array( $like, $like, $like, $like, $like ) );
		}
		return array( implode( ' AND ', $clauses ), $values );
	}

	/**
	 * ログ取得。
	 *
	 * @param array $filters フィルター。
	 * @param int   $page    ページ番号（1始まり）。
	 * @param int   $per_page 1ページ件数。
	 * @return array{rows:array,total:int}
	 */
	private static function query_logs( $filters, $page, $per_page ) {
		global $wpdb;
		$table               = WeBlock_Activity_Log::table();
		list( $where, $values ) = self::build_where( $filters );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- テーブル名は prefix 由来、条件は prepare 済み。
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where}", $values ) );

		$offset       = max( 0, ( $page - 1 ) * $per_page );
		$query_values = array_merge( $values, array( $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- 同上。
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d",
				$query_values
			)
		);
		return array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * フィルター用: ログに現れるユーザー名一覧。
	 *
	 * @return string[]
	 */
	private static function log_users() {
		global $wpdb;
		$table = WeBlock_Activity_Log::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- テーブル名は prefix 由来で固定。
		$users = $wpdb->get_col( "SELECT DISTINCT user_login FROM {$table} WHERE user_login <> '' ORDER BY user_login ASC LIMIT 200" );
		return is_array( $users ) ? $users : array();
	}

	/* ---------------------------------------------------------------
	 * 画面描画
	 * ------------------------------------------------------------- */

	/**
	 * ページ全体。
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'このページを表示する権限がありません。', 'weblock-activity-log' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示タブの切替のみ。
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'logs';
		if ( ! in_array( $tab, array( 'logs', 'settings' ), true ) ) {
			$tab = 'logs';
		}
		?>
		<div class="wrap wb-ui wbal-admin">
			<?php self::render_header( $tab ); ?>
			<?php self::render_notice(); ?>
			<?php
			if ( 'settings' === $tab ) {
				self::render_settings();
			} else {
				self::render_logs();
			}
			?>
		</div>
		<?php
	}

	/**
	 * WeBlock共通UIヘッダー（黒バー＋ロゴ＋Activity Log＋バージョン）＋環境表示。
	 *
	 * @param string $tab 現在のタブ。
	 */
	private static function render_header( $tab ) {
		$env  = WeBlock_Activity_Log::environment();
		$tabs = array(
			'logs'     => __( 'ログ一覧', 'weblock-activity-log' ),
			'settings' => __( '設定', 'weblock-activity-log' ),
		);
		?>
		<div class="wb-ui-header">
			<div class="wb-ui-topbar">
				<div class="wb-ui-brand">
					<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_ACTIVITY_LOG_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_ACTIVITY_LOG_VERSION ); ?>" alt="WeBlock">
					<span class="wb-ui-brand__sep"></span>
					<span class="wb-ui-brand__name">Activity Log</span>
					<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_ACTIVITY_LOG_VERSION ); ?></span>
				</div>
				<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'Activity Log', 'weblock-activity-log' ); ?>">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<a class="wb-ui-nav__link<?php echo $key === $tab ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=' . $key ) ); ?>"
							<?php echo $key === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1><?php echo 'settings' === $tab ? esc_html__( '設定', 'weblock-activity-log' ) : esc_html__( 'ログ一覧', 'weblock-activity-log' ); ?></h1>
					<p class="wb-ui-header__desc"><?php esc_html_e( 'どのユーザーが、いつ、どの環境で、どのデバイスで、何を変えたかを記録しています。', 'weblock-activity-log' ); ?></p>
					<p class="wbal-env">
						<span class="wb-ui-badge"><?php echo esc_html( $env['site_url'] ); ?></span>
						<span class="wb-ui-badge">WordPress <?php echo esc_html( $env['wp_version'] ); ?></span>
						<span class="wb-ui-badge">PHP <?php echo esc_html( $env['php_version'] ); ?></span>
						<span class="wb-ui-badge"><?php echo esc_html( sprintf( /* translators: %s: environment type */ __( '環境: %s', 'weblock-activity-log' ), $env['environment_type'] ) ); ?></span>
						<span class="wb-ui-badge"><?php echo $env['is_multisite'] ? esc_html__( 'マルチサイト', 'weblock-activity-log' ) : esc_html__( 'シングルサイト', 'weblock-activity-log' ); ?></span>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * 保存・削除後の通知。
	 */
	private static function render_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示用フラグのみ。
		$notice = isset( $_GET['wbal_notice'] ) ? sanitize_key( wp_unslash( $_GET['wbal_notice'] ) ) : '';
		if ( 'saved' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( '設定を保存しました。', 'weblock-activity-log' ) . '</p></div>';
		} elseif ( 'cleaned' === $notice ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示用件数のみ。
			$count = isset( $_GET['wbal_deleted'] ) ? absint( wp_unslash( $_GET['wbal_deleted'] ) ) : 0;
			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html( sprintf( /* translators: %d: deleted count */ __( '保持期間を過ぎたログを %d 件削除しました。', 'weblock-activity-log' ), $count ) )
				. '</p></div>';
		}
	}

	/**
	 * ログ一覧タブ。
	 */
	private static function render_logs() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- フィルター表示のみ、状態変更なし。
		$filters = self::filters_from_request( $_GET );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- ページ番号のみ。
		$page    = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$result  = self::query_logs( $filters, $page, self::PER_PAGE );
		$rows    = $result['rows'];
		$total   = $result['total'];
		$pages   = max( 1, (int) ceil( $total / self::PER_PAGE ) );
		$users   = self::log_users();

		$export_url = wp_nonce_url(
			add_query_arg(
				array(
					'action'        => 'weblock_activity_log_export',
					'user_filter'   => $filters['user'],
					'action_filter' => $filters['action'],
					'from'          => $filters['from'],
					'to'            => $filters['to'],
					'keyword'       => $filters['keyword'],
				),
				admin_url( 'admin-post.php' )
			),
			'weblock_activity_log_export'
		);
		?>
		<div class="wb-ui-card">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wbal-filters">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>">
				<label class="wbal-filter">
					<span><?php esc_html_e( 'ユーザー', 'weblock-activity-log' ); ?></span>
					<select name="user_filter">
						<option value=""><?php esc_html_e( 'すべて', 'weblock-activity-log' ); ?></option>
						<?php foreach ( $users as $login ) : ?>
							<option value="<?php echo esc_attr( $login ); ?>" <?php selected( $filters['user'], $login ); ?>><?php echo esc_html( $login ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="wbal-filter">
					<span><?php esc_html_e( '操作種別', 'weblock-activity-log' ); ?></span>
					<select name="action_filter">
						<option value=""><?php esc_html_e( 'すべて', 'weblock-activity-log' ); ?></option>
						<?php foreach ( WeBlock_Activity_Log::action_labels() as $category => $actions ) : ?>
							<optgroup label="<?php echo esc_attr( WeBlock_Activity_Log::categories()[ $category ] ); ?>">
								<?php foreach ( $actions as $action => $label ) : ?>
									<option value="<?php echo esc_attr( $action ); ?>" <?php selected( $filters['action'], $action ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</optgroup>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="wbal-filter">
					<span><?php esc_html_e( '期間（開始）', 'weblock-activity-log' ); ?></span>
					<input type="date" name="from" value="<?php echo esc_attr( $filters['from'] ); ?>">
				</label>
				<label class="wbal-filter">
					<span><?php esc_html_e( '期間（終了）', 'weblock-activity-log' ); ?></span>
					<input type="date" name="to" value="<?php echo esc_attr( $filters['to'] ); ?>">
				</label>
				<label class="wbal-filter wbal-filter--keyword">
					<span><?php esc_html_e( 'キーワード', 'weblock-activity-log' ); ?></span>
					<input type="search" name="keyword" value="<?php echo esc_attr( $filters['keyword'] ); ?>"
						placeholder="<?php esc_attr_e( '対象タイトル・ユーザー・IPなど', 'weblock-activity-log' ); ?>">
				</label>
				<div class="wbal-filter-actions">
					<button type="submit" class="wb-ui-btn wb-ui-btn--primary"><?php esc_html_e( '絞り込む', 'weblock-activity-log' ); ?></button>
					<a class="wb-ui-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>"><?php esc_html_e( 'リセット', 'weblock-activity-log' ); ?></a>
					<a class="wb-ui-btn" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'CSVエクスポート', 'weblock-activity-log' ); ?></a>
				</div>
			</form>
			<p class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: total count, 2: CSV limit */
						__( '%1$d 件のログがあります。CSVエクスポートは現在のフィルターを適用し、最大 %2$d 件まで出力します。', 'weblock-activity-log' ),
						$total,
						self::CSV_LIMIT
					)
				);
				?>
			</p>
		</div>

		<div class="wb-ui-card wbal-table-card">
			<?php if ( ! $rows ) : ?>
				<div class="wb-ui-empty"><?php esc_html_e( '条件に合うログがありません。', 'weblock-activity-log' ); ?></div>
			<?php else : ?>
				<div class="wbal-table-wrap">
					<table class="wb-ui-table wbal-table">
						<thead>
							<tr>
								<th><?php esc_html_e( '日時', 'weblock-activity-log' ); ?></th>
								<th><?php esc_html_e( 'ユーザー', 'weblock-activity-log' ); ?></th>
								<th><?php esc_html_e( '操作', 'weblock-activity-log' ); ?></th>
								<th><?php esc_html_e( '対象', 'weblock-activity-log' ); ?></th>
								<th><?php esc_html_e( 'デバイス', 'weblock-activity-log' ); ?></th>
								<th><?php esc_html_e( 'ブラウザ', 'weblock-activity-log' ); ?></th>
								<th>IP</th>
								<th><?php esc_html_e( '詳細', 'weblock-activity-log' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<tr>
									<td class="wbal-nowrap"><?php echo esc_html( mysql2date( 'Y-m-d H:i:s', $row->created_at ) ); ?></td>
									<td>
										<?php echo esc_html( '' !== $row->user_login ? $row->user_login : __( '（不明）', 'weblock-activity-log' ) ); ?>
										<?php if ( '' !== $row->user_role ) : ?>
											<span class="wb-ui-badge"><?php echo esc_html( $row->user_role ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( WeBlock_Activity_Log::action_label( $row->action ) ); ?></td>
									<td>
										<?php echo esc_html( '' !== $row->object_title ? $row->object_title : '—' ); ?>
										<?php if ( '' !== $row->object_type ) : ?>
											<div class="wbal-sub"><?php echo esc_html( $row->object_type . ( $row->object_id ? ' #' . (int) $row->object_id : '' ) ); ?></div>
										<?php endif; ?>
									</td>
									<td class="wbal-nowrap"><?php echo esc_html( $row->device . ( '' !== $row->os ? ' / ' . $row->os : '' ) ); ?></td>
									<td class="wbal-nowrap"><?php echo esc_html( $row->browser ); ?></td>
									<td class="wbal-nowrap"><?php echo esc_html( WeBlock_Activity_Log::display_ip( $row->ip ) ); ?></td>
									<td>
										<button type="button" class="wb-ui-btn wb-ui-btn--sm wbal-detail-toggle"
											aria-expanded="false" aria-controls="wbal-detail-<?php echo (int) $row->id; ?>"
											data-target="wbal-detail-<?php echo (int) $row->id; ?>">
											<?php esc_html_e( '詳細', 'weblock-activity-log' ); ?>
										</button>
									</td>
								</tr>
								<tr class="wbal-detail-row" id="wbal-detail-<?php echo (int) $row->id; ?>" hidden>
									<td colspan="8">
										<div class="wbal-detail">
											<div>
												<h3><?php esc_html_e( '詳細', 'weblock-activity-log' ); ?></h3>
												<pre><?php echo esc_html( self::pretty_json( $row->details ) ); ?></pre>
											</div>
											<div>
												<h3><?php esc_html_e( '環境', 'weblock-activity-log' ); ?></h3>
												<pre><?php echo esc_html( self::pretty_json( $row->environment ) ); ?></pre>
											</div>
											<div>
												<h3>User-Agent</h3>
												<pre><?php echo esc_html( '' !== $row->user_agent ? $row->user_agent : __( '（なし）', 'weblock-activity-log' ) ); ?></pre>
											</div>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>

			<?php if ( $pages > 1 ) : ?>
				<nav class="wbal-pagination" aria-label="<?php esc_attr_e( 'ページネーション', 'weblock-activity-log' ); ?>">
					<?php
					$base_args = array_filter(
						array(
							'page'          => self::PAGE_SLUG,
							'user_filter'   => $filters['user'],
							'action_filter' => $filters['action'],
							'from'          => $filters['from'],
							'to'            => $filters['to'],
							'keyword'       => $filters['keyword'],
						),
						function ( $value ) {
							return '' !== $value;
						}
					);
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links はエスケープ済みHTMLを返す。
					echo paginate_links(
						array(
							'base'      => add_query_arg( 'paged', '%#%', admin_url( 'admin.php?' . http_build_query( $base_args ) ) ),
							'format'    => '',
							'current'   => $page,
							'total'     => $pages,
							'prev_text' => __( '前へ', 'weblock-activity-log' ),
							'next_text' => __( '次へ', 'weblock-activity-log' ),
						)
					);
					?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * JSON文字列を見やすく整形する（壊れていればそのまま返す）。
	 *
	 * @param string|null $json JSON文字列。
	 * @return string
	 */
	private static function pretty_json( $json ) {
		if ( ! is_string( $json ) || '' === $json ) {
			return '—';
		}
		$decoded = json_decode( $json, true );
		if ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
			return $json;
		}
		if ( array() === $decoded ) {
			return '—';
		}
		return (string) wp_json_encode( $decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
	}

	/**
	 * 設定タブ。
	 */
	private static function render_settings() {
		global $wpdb;
		$settings = WeBlock_Activity_Log::settings();
		$table    = WeBlock_Activity_Log::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- テーブル名は prefix 由来で固定。
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );

		$retention_options = array(
			30  => __( '30日', 'weblock-activity-log' ),
			90  => __( '90日', 'weblock-activity-log' ),
			180 => __( '180日', 'weblock-activity-log' ),
			365 => __( '365日', 'weblock-activity-log' ),
			0   => __( '無制限（自動削除しない）', 'weblock-activity-log' ),
		);
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="weblock_activity_log_save_settings">
			<?php wp_nonce_field( 'weblock_activity_log_save_settings' ); ?>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '記録する操作', 'weblock-activity-log' ); ?></h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( '種別ごとに記録のON/OFFを切り替えられます。OFFにした種別は記録されません（過去のログは残ります）。', 'weblock-activity-log' ); ?></p>
				</div>
				<?php foreach ( WeBlock_Activity_Log::categories() as $key => $label ) : ?>
					<div class="wb-ui-field-row">
						<div class="wb-ui-field-row__label"><?php echo esc_html( $label ); ?></div>
						<div>
							<label class="wb-ui-toggle">
								<input type="checkbox" name="categories[<?php echo esc_attr( $key ); ?>]" value="1"
									<?php checked( ! empty( $settings['categories'][ $key ] ) ); ?>>
								<span><?php esc_html_e( '記録する', 'weblock-activity-log' ); ?></span>
							</label>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '保持期間・プライバシー', 'weblock-activity-log' ); ?></h2>
					<p class="wb-ui-card__desc">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: total log count */
								__( '現在のログ件数: %d 件', 'weblock-activity-log' ),
								$total
							)
						);
						?>
					</p>
				</div>
				<div class="wb-ui-field-row">
					<div class="wb-ui-field-row__label">
						<?php esc_html_e( '保持期間', 'weblock-activity-log' ); ?>
						<div class="wb-ui-field-row__desc"><?php esc_html_e( '保持期間を過ぎたログは、WP-Cronで1日1回自動削除されます。', 'weblock-activity-log' ); ?></div>
					</div>
					<div>
						<select name="retention_days">
							<?php foreach ( $retention_options as $days => $label ) : ?>
								<option value="<?php echo (int) $days; ?>" <?php selected( $settings['retention_days'], $days ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="wb-ui-field-row">
					<div class="wb-ui-field-row__label">
						<?php esc_html_e( 'IPアドレスのマスク', 'weblock-activity-log' ); ?>
						<div class="wb-ui-field-row__desc"><?php esc_html_e( 'ONにすると、一覧画面とCSVでIPアドレスの末尾をマスクして表示します（表示時マスク）。データベースにはマスク前のIPが保存されるため、OFFに戻すと元のIPが表示されます。', 'weblock-activity-log' ); ?></div>
					</div>
					<div>
						<label class="wb-ui-toggle">
							<input type="checkbox" name="ip_mask" value="1" <?php checked( ! empty( $settings['ip_mask'] ) ); ?>>
							<span><?php esc_html_e( '末尾をマスクして表示する', 'weblock-activity-log' ); ?></span>
						</label>
					</div>
				</div>
			</div>

			<div class="wb-ui-footer-actions">
				<button type="submit" class="wb-ui-btn wb-ui-btn--primary"><?php esc_html_e( '設定を保存', 'weblock-activity-log' ); ?></button>
			</div>
		</form>

		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php esc_html_e( '古いログの手動削除', 'weblock-activity-log' ); ?></h2>
				<p class="wb-ui-card__desc"><?php esc_html_e( '保持期間を過ぎたログを今すぐ削除します。保持期間が「無制限」の場合は何も削除されません。', 'weblock-activity-log' ); ?></p>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbal-cleanup-form">
				<input type="hidden" name="action" value="weblock_activity_log_cleanup">
				<?php wp_nonce_field( 'weblock_activity_log_cleanup' ); ?>
				<button type="submit" class="wb-ui-btn wb-ui-btn--danger"><?php esc_html_e( '保持期間を過ぎたログを削除', 'weblock-activity-log' ); ?></button>
			</form>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------
	 * admin-post ハンドラ
	 * ------------------------------------------------------------- */

	/**
	 * 設定保存。
	 */
	public static function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '権限がありません。', 'weblock-activity-log' ) );
		}
		check_admin_referer( 'weblock_activity_log_save_settings' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 下でキーごとに検証する。
		$posted_categories = isset( $_POST['categories'] ) && is_array( $_POST['categories'] ) ? wp_unslash( $_POST['categories'] ) : array();
		$categories        = array();
		foreach ( array_keys( WeBlock_Activity_Log::categories() ) as $key ) {
			$categories[ $key ] = ! empty( $posted_categories[ $key ] ) ? 1 : 0;
		}

		$retention = isset( $_POST['retention_days'] ) ? absint( wp_unslash( $_POST['retention_days'] ) ) : 365;
		if ( ! in_array( $retention, array( 0, 30, 90, 180, 365 ), true ) ) {
			$retention = 365;
		}

		update_option(
			WeBlock_Activity_Log::OPTION,
			array(
				'retention_days' => $retention,
				'ip_mask'        => ! empty( $_POST['ip_mask'] ) ? 1 : 0,
				'categories'     => $categories,
			)
		);

		wp_safe_redirect(
			admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=settings&wbal_notice=saved' )
		);
		exit;
	}

	/**
	 * 古いログの手動削除。
	 */
	public static function handle_cleanup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '権限がありません。', 'weblock-activity-log' ) );
		}
		check_admin_referer( 'weblock_activity_log_cleanup' );
		$deleted = WeBlock_Activity_Log::cleanup();
		wp_safe_redirect(
			admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=settings&wbal_notice=cleaned&wbal_deleted=' . $deleted )
		);
		exit;
	}

	/**
	 * CSVエクスポート（フィルター適用、UTF-8 BOM付き、最大件数あり）。
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '権限がありません。', 'weblock-activity-log' ) );
		}
		check_admin_referer( 'weblock_activity_log_export' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 上で nonce 検証済み。
		$filters = self::filters_from_request( $_GET );
		$result  = self::query_logs( $filters, 1, self::CSV_LIMIT );

		$filename = 'weblock-activity-log-' . date_i18n( 'Ymd-His' ) . '.csv';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			exit;
		}
		// Excelで文字化けしないようUTF-8 BOMを付ける。
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv(
			$out,
			array(
				'ID',
				__( '日時', 'weblock-activity-log' ),
				__( 'ユーザーID', 'weblock-activity-log' ),
				__( 'ユーザー名', 'weblock-activity-log' ),
				__( 'ロール', 'weblock-activity-log' ),
				__( '操作', 'weblock-activity-log' ),
				__( '操作ラベル', 'weblock-activity-log' ),
				__( '対象種別', 'weblock-activity-log' ),
				__( '対象ID', 'weblock-activity-log' ),
				__( '対象タイトル', 'weblock-activity-log' ),
				__( 'デバイス', 'weblock-activity-log' ),
				'OS',
				__( 'ブラウザ', 'weblock-activity-log' ),
				'IP',
				'User-Agent',
				__( '詳細JSON', 'weblock-activity-log' ),
				__( '環境JSON', 'weblock-activity-log' ),
			)
		);
		foreach ( $result['rows'] as $row ) {
			fputcsv(
				$out,
				array_map(
					array( __CLASS__, 'csv_cell' ),
					array(
						(int) $row->id,
						$row->created_at,
						(int) $row->user_id,
						$row->user_login,
						$row->user_role,
						$row->action,
						WeBlock_Activity_Log::action_label( $row->action ),
						$row->object_type,
						(int) $row->object_id,
						$row->object_title,
						$row->device,
						$row->os,
						$row->browser,
						WeBlock_Activity_Log::display_ip( $row->ip ),
						$row->user_agent,
						(string) $row->details,
						(string) $row->environment,
					)
				)
			);
		}
		fclose( $out );
		exit;
	}

	/**
	 * CSVセルの数式インジェクション対策（= + - @ 始まりを無効化）。
	 *
	 * @param mixed $value セル値。
	 * @return string
	 */
	private static function csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$str = "'" . $str;
		}
		return $str;
	}
}
