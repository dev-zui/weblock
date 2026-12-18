<?php
/**
 * Settings screen (tabbed): 基本 / OGP・SNS / サイトマップ / 計測・認証 / リダイレクト / 404
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_seo_admin_menu() {
	add_menu_page(
		'WeBlock SEO',
		'WeBlock SEO',
		'manage_options',
		'weblock-complete-seo',
		'weblock_seo_admin_page',
		'dashicons-chart-area',
		58
	);
}
add_action( 'admin_menu', 'weblock_seo_admin_menu' );

function weblock_seo_tabs() {
	return array(
		'basic'     => '基本',
		'ogp'       => 'OGP・SNS',
		'sitemap'   => 'サイトマップ',
		'tracking'  => '計測・認証',
		'redirects' => 'リダイレクト',
		'monitor'   => '404モニター',
	);
}

/**
 * Handle all admin form submissions.
 */
function weblock_seo_admin_actions() {
	if ( ! isset( $_POST['wbcs_action'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['wbcs_action'] ) );
	check_admin_referer( 'wbcs_admin' );
	$tab = isset( $_POST['wbcs_tab'] ) ? sanitize_key( wp_unslash( $_POST['wbcs_tab'] ) ) : 'basic';

	if ( 'save_settings' === $action ) {
		$input = isset( $_POST['wbcs'] ) ? wp_unslash( $_POST['wbcs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in weblock_seo_sanitize_tab().
		update_option( 'wbcs_settings', weblock_seo_sanitize_tab( $input, $tab ) );
		if ( 'sitemap' === $tab ) {
			flush_rewrite_rules();
		}
	} elseif ( 'add_redirect' === $action ) {
		$from = isset( $_POST['wbcs_from'] ) ? sanitize_text_field( wp_unslash( $_POST['wbcs_from'] ) ) : '';
		$to   = isset( $_POST['wbcs_to'] ) ? esc_url_raw( wp_unslash( $_POST['wbcs_to'] ) ) : '';
		$code = isset( $_POST['wbcs_code'] ) && 302 === (int) $_POST['wbcs_code'] ? 302 : 301;
		// Accept relative destination paths too.
		if ( $to && 0 === strpos( $to, '/' ) ) {
			$to = home_url( $to );
		}
		if ( $from && $to ) {
			$redirects   = weblock_seo_redirects();
			$redirects[] = array(
				'from' => weblock_seo_normalise_path( wp_parse_url( $from, PHP_URL_PATH ) ? wp_parse_url( $from, PHP_URL_PATH ) : $from ),
				'to'   => $to,
				'code' => $code,
			);
			update_option( 'wbcs_redirects', $redirects );
		}
	} elseif ( 'delete_redirect' === $action ) {
		$index     = isset( $_POST['wbcs_index'] ) ? (int) $_POST['wbcs_index'] : -1;
		$redirects = weblock_seo_redirects();
		if ( isset( $redirects[ $index ] ) ) {
			unset( $redirects[ $index ] );
			update_option( 'wbcs_redirects', array_values( $redirects ) );
		}
	} elseif ( 'clear_404' === $action ) {
		delete_option( 'wbcs_404_log' );
	} elseif ( 'delete_404' === $action ) {
		$path = isset( $_POST['wbcs_path'] ) ? sanitize_text_field( wp_unslash( $_POST['wbcs_path'] ) ) : '';
		$log  = get_option( 'wbcs_404_log', array() );
		if ( is_array( $log ) && isset( $log[ $path ] ) ) {
			unset( $log[ $path ] );
			update_option( 'wbcs_404_log', $log, false );
		}
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'         => 'weblock-complete-seo',
				'tab'          => $tab,
				'wbcs-updated' => 1,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'weblock_seo_admin_actions' );

function weblock_seo_field_text( $key, $label, $desc = '', $placeholder = '' ) {
	$value = weblock_seo_setting( $key );
	?>
	<tr>
		<th scope="row"><label for="wbcs-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="text" id="wbcs-<?php echo esc_attr( $key ); ?>" name="wbcs[<?php echo esc_attr( $key ); ?>]"
				class="regular-text" value="<?php echo esc_attr( $value ); ?>"
				placeholder="<?php echo esc_attr( $placeholder ); ?>">
			<?php if ( $desc ) : ?><p class="description"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

function weblock_seo_field_textarea( $key, $label, $desc = '', $rows = 3 ) {
	?>
	<tr>
		<th scope="row"><label for="wbcs-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<textarea id="wbcs-<?php echo esc_attr( $key ); ?>" name="wbcs[<?php echo esc_attr( $key ); ?>]"
				class="large-text" rows="<?php echo esc_attr( $rows ); ?>"><?php echo esc_textarea( weblock_seo_setting( $key ) ); ?></textarea>
			<?php if ( $desc ) : ?><p class="description"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

function weblock_seo_field_check( $key, $label, $desc = '' ) {
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td>
			<label>
				<input type="checkbox" name="wbcs[<?php echo esc_attr( $key ); ?>]" value="1"
					<?php checked( (bool) weblock_seo_setting( $key ) ); ?>>
				有効にする
			</label>
			<?php if ( $desc ) : ?><p class="description"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

function weblock_seo_field_media( $key, $label, $desc = '' ) {
	?>
	<tr>
		<th scope="row"><label for="wbcs-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="url" id="wbcs-<?php echo esc_attr( $key ); ?>" name="wbcs[<?php echo esc_attr( $key ); ?>]"
				class="regular-text" value="<?php echo esc_attr( weblock_seo_setting( $key ) ); ?>">
			<button type="button" class="button" data-wbcs-media="wbcs-<?php echo esc_attr( $key ); ?>">画像を選択</button>
			<?php if ( $desc ) : ?><p class="description"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

function weblock_seo_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = weblock_seo_tabs();
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'basic'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'basic';
	}
	?>
	<div class="wrap wbcs-wrap">
		<h1>WeBlock SEO</h1>
		<?php if ( isset( $_GET['wbcs-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p>保存しました。</p></div>
		<?php endif; ?>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>"
					href="<?php echo esc_url( add_query_arg( array( 'page' => 'weblock-complete-seo', 'tab' => $key ), admin_url( 'admin.php' ) ) ); ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<?php if ( 'redirects' === $tab ) : ?>
			<?php weblock_seo_redirects_tab(); ?>
		<?php elseif ( 'monitor' === $tab ) : ?>
			<?php weblock_seo_monitor_tab(); ?>
		<?php else : ?>
			<form method="post">
				<?php wp_nonce_field( 'wbcs_admin' ); ?>
				<input type="hidden" name="wbcs_action" value="save_settings">
				<input type="hidden" name="wbcs_tab" value="<?php echo esc_attr( $tab ); ?>">
				<table class="form-table" role="presentation">
					<?php
					if ( 'basic' === $tab ) {
						weblock_seo_field_text( 'title_separator', 'タイトルの区切り文字', '例：｜ / - / |' );
						weblock_seo_field_text( 'title_format', 'タイトル形式', '使える変数：%title% %site_name% %sep% %tagline%' );
						weblock_seo_field_text( 'home_title', 'トップページのタイトル', '空欄ならサイト名＋キャッチフレーズ' );
						weblock_seo_field_textarea( 'meta_description', 'メタディスクリプション初期値', '個別設定・抜粋がない場合に使います' );
						weblock_seo_field_text( 'description_format', 'ディスクリプション形式', '使える変数：%excerpt% %title% %site_name%' );
						weblock_seo_field_check( 'canonical', 'canonical自動出力' );
						weblock_seo_field_check( 'noindex_search', '検索結果ページをnoindex' );
						weblock_seo_field_check( 'noindex_archive', 'アーカイブをnoindex', 'カテゴリー・タグ・投稿タイプアーカイブ等' );
						weblock_seo_field_check( 'noindex_author', '投稿者アーカイブをnoindex' );
						weblock_seo_field_check( 'noindex_date', '日付アーカイブをnoindex' );
						weblock_seo_field_check( 'noindex_attachment', '添付ファイルページをnoindex' );
						weblock_seo_field_check( 'noindex_404', '404ページをnoindex' );
					} elseif ( 'ogp' === $tab ) {
						weblock_seo_field_check( 'og_enabled', 'OGP・Twitterカード出力' );
						weblock_seo_field_media( 'og_image', 'OGPデフォルト画像', '推奨 1200×630。個別設定・アイキャッチがない場合に使います' );
						weblock_seo_field_text( 'og_site_name', 'og:site_name', '空欄ならサイト名' );
						weblock_seo_field_text( 'fb_app_id', 'Facebook App ID' );
						?>
						<tr>
							<th scope="row"><label for="wbcs-twitter_card">Twitterカードの種類</label></th>
							<td>
								<select id="wbcs-twitter_card" name="wbcs[twitter_card]">
									<option value="summary_large_image" <?php selected( weblock_seo_setting( 'twitter_card' ), 'summary_large_image' ); ?>>summary_large_image（大きい画像）</option>
									<option value="summary" <?php selected( weblock_seo_setting( 'twitter_card' ), 'summary' ); ?>>summary（小さい画像）</option>
								</select>
							</td>
						</tr>
						<?php
						weblock_seo_field_text( 'twitter_site', 'X（Twitter）アカウント', '@なしで入力', 'dev_zui' );
						weblock_seo_field_check( 'schema_enabled', '構造化データ（JSON-LD）', 'トップにWebSite/Organization、記事にArticleを出力' );
						weblock_seo_field_text( 'org_name', '組織名（Organization）', '空欄ならサイト名' );
						weblock_seo_field_media( 'org_logo', '組織ロゴURL' );
						weblock_seo_field_textarea( 'org_sameas', '公式SNS URL（sameAs）', '1行に1URL' );
					} elseif ( 'sitemap' === $tab ) {
						weblock_seo_field_check( 'sitemap_enabled', 'XMLサイトマップ', '有効時は ' . home_url( '/sitemap.xml' ) . ' で生成し、WordPress標準サイトマップは無効化します' );
						?>
						<tr>
							<th scope="row">含める投稿タイプ</th>
							<td>
								<?php
								$selected = (array) weblock_seo_setting( 'sitemap_types' );
								foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) :
									if ( 'attachment' === $type->name ) {
										continue;
									}
									?>
									<label style="display:block;margin:4px 0">
										<input type="checkbox" name="wbcs[sitemap_types][]" value="<?php echo esc_attr( $type->name ); ?>"
											<?php checked( in_array( $type->name, $selected, true ) ); ?>>
										<?php echo esc_html( $type->labels->name ); ?>（<?php echo esc_html( $type->name ); ?>）
									</label>
								<?php endforeach; ?>
								<p class="description">noindex設定の記事は自動で除外されます。</p>
							</td>
						</tr>
						<?php
						weblock_seo_field_text( 'sitemap_exclude', '除外する投稿ID', 'カンマ区切り。例：12,34,56' );
						weblock_seo_field_check( 'robots_sitemap', 'robots.txtにサイトマップURLを追記' );
					} elseif ( 'tracking' === $tab ) {
						weblock_seo_field_text( 'gtm_id', 'GTMコンテナID', 'head/bodyスニペットを自動出力します', 'GTM-XXXXXXX' );
						weblock_seo_field_text( 'ga4_id', 'GA4測定ID', 'gtag.jsを出力します', 'G-XXXXXXXXXX' );
						if ( weblock_seo_setting( 'gtm_id' ) && weblock_seo_setting( 'ga4_id' ) ) {
							echo '<tr><th></th><td><div class="notice notice-warning inline"><p><strong>注意：</strong>GTMとGA4の両方が設定されています。GTM側でもGA4タグを配信している場合、二重計測になります。どちらか一方にしてください。</p></div></td></tr>';
						}
						weblock_seo_field_text( 'gsc_code', 'Google Search Console確認コード', 'メタタグ全体を貼っても、コードだけでもOK' );
						weblock_seo_field_text( 'bing_code', 'Bing確認コード', 'メタタグ全体を貼っても、コードだけでもOK' );
						if ( current_user_can( 'unfiltered_html' ) ) {
							weblock_seo_field_textarea( 'custom_head', 'head内カスタムコード', '管理者のみ保存できます', 5 );
							weblock_seo_field_textarea( 'custom_body', 'body開始直後カスタムコード', '管理者のみ保存できます', 5 );
							weblock_seo_field_textarea( 'custom_footer', 'footerカスタムコード', '管理者のみ保存できます', 5 );
						} else {
							echo '<tr><th scope="row">カスタムコード</th><td><p class="description">カスタムコード欄は unfiltered_html 権限を持つ管理者のみ編集できます。</p></td></tr>';
						}
					}
					?>
				</table>
				<?php submit_button( '保存する' ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

function weblock_seo_redirects_tab() {
	$redirects = weblock_seo_redirects();
	?>
	<h2>リダイレクト追加</h2>
	<form method="post" class="wbcs-inline-form">
		<?php wp_nonce_field( 'wbcs_admin' ); ?>
		<input type="hidden" name="wbcs_action" value="add_redirect">
		<input type="hidden" name="wbcs_tab" value="redirects">
		<input type="text" name="wbcs_from" placeholder="/old-page/" required>
		<span aria-hidden="true">→</span>
		<input type="text" name="wbcs_to" placeholder="/new-page/ または https://…" required>
		<select name="wbcs_code">
			<option value="301">301（恒久的）</option>
			<option value="302">302（一時的）</option>
		</select>
		<button type="submit" class="button button-primary">追加</button>
	</form>
	<h2>登録済みリダイレクト（<?php echo esc_html( count( $redirects ) ); ?>件）</h2>
	<table class="widefat striped">
		<thead><tr><th>旧URL</th><th>新URL</th><th>コード</th><th></th></tr></thead>
		<tbody>
			<?php if ( ! $redirects ) : ?>
				<tr><td colspan="4">まだ登録されていません。</td></tr>
			<?php endif; ?>
			<?php foreach ( $redirects as $index => $redirect ) : ?>
				<tr>
					<td><code><?php echo esc_html( $redirect['from'] ); ?></code></td>
					<td><?php echo esc_html( $redirect['to'] ); ?></td>
					<td><?php echo esc_html( $redirect['code'] ); ?></td>
					<td>
						<form method="post" onsubmit="return confirm('削除しますか？');">
							<?php wp_nonce_field( 'wbcs_admin' ); ?>
							<input type="hidden" name="wbcs_action" value="delete_redirect">
							<input type="hidden" name="wbcs_tab" value="redirects">
							<input type="hidden" name="wbcs_index" value="<?php echo esc_attr( $index ); ?>">
							<button type="submit" class="button button-small">削除</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function weblock_seo_monitor_tab() {
	$log = get_option( 'wbcs_404_log', array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	uasort(
		$log,
		function ( $a, $b ) {
			return $b['count'] - $a['count'];
		}
	);
	?>
	<form method="post">
		<?php wp_nonce_field( 'wbcs_admin' ); ?>
		<input type="hidden" name="wbcs_action" value="save_settings">
		<input type="hidden" name="wbcs_tab" value="monitor">
		<table class="form-table" role="presentation">
			<?php weblock_seo_field_check( 'monitor_404', '404モニター', '404になったURLと回数を記録します（最大500件、画像・CSS等の静的ファイルは除外）' ); ?>
		</table>
		<?php submit_button( '保存する' ); ?>
	</form>
	<h2>404一覧（<?php echo esc_html( count( $log ) ); ?>件）</h2>
	<?php if ( $log ) : ?>
		<form method="post" onsubmit="return confirm('404ログをすべて削除しますか？');" style="margin-bottom:12px">
			<?php wp_nonce_field( 'wbcs_admin' ); ?>
			<input type="hidden" name="wbcs_action" value="clear_404">
			<input type="hidden" name="wbcs_tab" value="monitor">
			<button type="submit" class="button">すべて削除</button>
		</form>
	<?php endif; ?>
	<table class="widefat striped">
		<thead><tr><th>URL</th><th>回数</th><th>最終発生</th><th></th></tr></thead>
		<tbody>
			<?php if ( ! $log ) : ?>
				<tr><td colspan="4">まだ記録がありません。</td></tr>
			<?php endif; ?>
			<?php foreach ( $log as $path => $entry ) : ?>
				<tr>
					<td><code><?php echo esc_html( $path ); ?></code></td>
					<td><?php echo esc_html( $entry['count'] ); ?></td>
					<td><?php echo esc_html( $entry['last'] ); ?></td>
					<td>
						<form method="post">
							<?php wp_nonce_field( 'wbcs_admin' ); ?>
							<input type="hidden" name="wbcs_action" value="delete_404">
							<input type="hidden" name="wbcs_tab" value="monitor">
							<input type="hidden" name="wbcs_path" value="<?php echo esc_attr( $path ); ?>">
							<button type="submit" class="button button-small">削除</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description">よく発生する404は「リダイレクト」タブで新URLへ転送するのがおすすめです。</p>
	<?php
}
