<?php
/**
 * KISARAGI admin settings page（タブ式）.
 *
 * 役割分担:
 * - デザイン系（カラー・フォント・ヘッダー・フッター等）: カスタマイザー
 * - 運用系（高速化・計測・エディター設定・コード挿入）: この管理画面設定
 *   （option: ksg_settings に一括保存）
 * 既存カスタマイザー項目と重なるもの（headコード・PR文言・追加CSS・
 * ファビコン）は、同じ保存先を編集する形にして二重管理しない。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/admin-editor.php';

function kisaragi_admin_menu() {
	add_menu_page(
		__( 'KISARAGI', 'kisaragi' ),
		__( 'KISARAGI', 'kisaragi' ),
		'edit_theme_options',
		'kisaragi',
		'kisaragi_admin_page',
		KISARAGI_URI . '/assets/img/logo-mark-white-40.png',
		60
	);
	add_submenu_page(
		'kisaragi',
		__( 'KISARAGI設定', 'kisaragi' ),
		__( 'KISARAGI設定', 'kisaragi' ),
		'edit_theme_options',
		'kisaragi',
		'kisaragi_admin_page'
	);
}
add_action( 'admin_menu', 'kisaragi_admin_menu' );

/** アドミンバーに「KISARAGI設定」メニューを追加（SWELL方式）。 */
function kisaragi_admin_bar_menu( $wp_admin_bar ) {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$icon = '<img src="' . esc_url( KISARAGI_URI . '/assets/img/logo-mark-white-40.png' ) . '" alt="" style="width:16px;height:16px;vertical-align:-3px;margin-right:5px;">';
	$wp_admin_bar->add_node( array(
		'id'    => 'ksg-settings',
		'title' => $icon . esc_html__( 'KISARAGI設定', 'kisaragi' ),
		'href'  => admin_url( 'admin.php?page=kisaragi' ),
	) );
	// 入れ子にはカスタマイザーではなく、KISARAGI設定の各タブへのリンクを並べる。
	foreach ( kisaragi_admin_tabs() as $tab_key => $tab_label ) {
		$wp_admin_bar->add_node( array(
			'id'     => 'ksg-settings-' . $tab_key,
			'parent' => 'ksg-settings',
			'title'  => esc_html( $tab_label ),
			'href'   => admin_url( 'admin.php?page=kisaragi&tab=' . $tab_key ),
		) );
	}
}
add_action( 'admin_bar_menu', 'kisaragi_admin_bar_menu', 80 );

/** 左メニューのKISARAGIロゴアイコンを標準サイズに収める。 */
function kisaragi_admin_menu_icon_css() {
	echo '<style>#adminmenu .toplevel_page_kisaragi .wp-menu-image img{width:20px;height:20px;padding:7px 0 0;opacity:1}</style>' . "\n";
}
add_action( 'admin_head', 'kisaragi_admin_menu_icon_css' );

/** 管理画面フォームの入力は16px以上（スマホでの自動ズーム防止）。 */
function kisaragi_admin_form_styles() {
	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}
	if ( 'toplevel_page_kisaragi' === $screen->id || 'ksg_ad' === $screen->post_type || in_array( $screen->id, array( 'edit-category', 'edit-post_tag', 'post', 'page' ), true ) ) {
		echo '<style>.ksg-admin-form input,.ksg-admin-form select,.ksg-admin-form textarea{font-size:16px}</style>' . "\n";
	}
}
add_action( 'admin_head', 'kisaragi_admin_form_styles' );

function kisaragi_admin_assets( $hook ) {
	$screen = get_current_screen();
	$is_ad_screen = $screen && 'ksg_ad' === $screen->post_type;
	$is_term_screen = $screen && in_array( $screen->id, array( 'edit-category', 'edit-post_tag' ), true );
	if ( 'toplevel_page_kisaragi' !== $hook && ! $is_ad_screen && ! $is_term_screen ) {
		return;
	}
	wp_enqueue_media();
	if ( 'toplevel_page_kisaragi' === $hook ) {
		// WeBlock共通UI（wb-ui-*）。原本はWeBlock Custom Fieldのadmin-ui.cssと同一内容をコピー。
		wp_enqueue_style( 'kisaragi-admin-ui', KISARAGI_URI . '/assets/css/admin-ui.css', array(), KISARAGI_VERSION );
		wp_enqueue_style( 'kisaragi-admin', KISARAGI_URI . '/assets/css/admin.css', array( 'kisaragi-admin-ui' ), KISARAGI_VERSION );
	}
	wp_enqueue_script( 'kisaragi-admin-settings', KISARAGI_URI . '/assets/js/admin-settings.js', array(), KISARAGI_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'kisaragi_admin_assets' );

function kisaragi_admin_tabs() {
	$tabs = array(
		'basic'  => __( '基本設定', 'kisaragi' ),
		'speed'  => __( '高速化', 'kisaragi' ),
		'editor' => __( 'アセット', 'kisaragi' ),
		'ads'    => __( '広告・計測', 'kisaragi' ),
		'schema' => __( '構造化データ', 'kisaragi' ),
		'stop'   => __( '機能停止', 'kisaragi' ),
		'other'  => __( 'その他', 'kisaragi' ),
	);
	/**
	 * KISARAGI設定画面のタブ一覧を変更する。追加タブの内容は kisaragi_admin_tab_content アクションで出力する。
	 *
	 * @param array $tabs タブslug => ラベル。
	 */
	return apply_filters( 'kisaragi_admin_tabs', $tabs );
}

function kisaragi_admin_current_tab() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示タブの選択のみ。
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'basic';
	return isset( kisaragi_admin_tabs()[ $tab ] ) ? $tab : 'basic';
}

function kisaragi_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tab = kisaragi_admin_current_tab();
	?>
	<div class="wrap ksg-settings wb-ui">
		<div class="wb-ui-header">
			<div class="wb-ui-topbar">
				<div class="wb-ui-brand">
					<img class="wb-ui-brand__logo" src="<?php echo esc_url( KISARAGI_URI . '/assets/img/logo.png' ); ?>" alt="KISARAGI">
					<span class="wb-ui-brand__sep"></span>
					<span class="wb-ui-brand__name"><?php esc_html_e( 'KISARAGI設定', 'kisaragi' ); ?></span>
					<span class="wb-ui-brand__version">v<?php echo esc_html( KISARAGI_VERSION ); ?></span>
				</div>
				<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'KISARAGI設定', 'kisaragi' ); ?>">
					<?php foreach ( kisaragi_admin_tabs() as $slug => $label ) : ?>
						<a class="wb-ui-nav__link<?php echo $slug === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=kisaragi&tab=' . $slug ) ); ?>"<?php echo $slug === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1><?php esc_html_e( 'KISARAGI設定', 'kisaragi' ); ?></h1>
					<p class="wb-ui-header__desc"><?php esc_html_e( 'デザイン（カラー・フォント・ヘッダー・フッター）はカスタマイザー、高速化・計測・アセットなどの運用系はこの画面で設定します。ページの中身はブロックエディタで自由に作れます（専用ブロック31種・パターン・ブロックパーツ）。', 'kisaragi' ); ?></p>
				</div>
			</div>
		</div>

		<?php if ( isset( $_GET['ksg_updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( '設定を保存しました。', 'kisaragi' ); ?></p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['ksg_demo'] ) && 'done' === $_GET['ksg_demo'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'デモコンテンツをインポートしました。トップページ・記事・メニュー・ウィジェットが設定されています。', 'kisaragi' ); ?></p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['ksg_import'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<?php if ( 'done' === $_GET['ksg_import'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( '設定をインポートしました。', 'kisaragi' ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'インポートに失敗しました。JSONファイルを確認してください。', 'kisaragi' ); ?></p></div>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		/**
		 * KISARAGI設定画面のタブ内容の前に実行する。
		 *
		 * @param string $tab 現在のタブ。
		 */
		do_action( 'kisaragi_admin_before_tab_content', $tab );
		if ( 'speed' === $tab ) {
			kisaragi_admin_tab_speed();
		} elseif ( 'editor' === $tab ) {
			kisaragi_admin_tab_editor();
		} elseif ( 'ads' === $tab ) {
			kisaragi_admin_tab_ads();
		} elseif ( 'schema' === $tab ) {
			kisaragi_admin_tab_schema();
		} elseif ( 'stop' === $tab ) {
			kisaragi_admin_tab_stop();
		} elseif ( 'other' === $tab ) {
			kisaragi_admin_tab_other();
		} elseif ( 'basic' === $tab ) {
			kisaragi_admin_tab_basic();
		} else {
			/**
			 * 追加タブ（kisaragi_admin_tabsで追加）の内容を出力する。
			 *
			 * @param string $tab タブslug。
			 */
			do_action( 'kisaragi_admin_tab_content', $tab );
		}
		/**
		 * KISARAGI設定画面のタブ内容の後に実行する。
		 *
		 * @param string $tab 現在のタブ。
		 */
		do_action( 'kisaragi_admin_after_tab_content', $tab );
		?>
	</div>
	<?php
}

/** 設定保存フォームの開始タグ＋nonce＋タブ。 */
function kisaragi_admin_form_open( $tab ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="ksg-admin-form">';
	echo '<input type="hidden" name="action" value="kisaragi_save_settings">';
	echo '<input type="hidden" name="ksg_tab" value="' . esc_attr( $tab ) . '">';
	wp_nonce_field( 'kisaragi_save_settings' );
}

function kisaragi_admin_checkbox_row( $key, $label, $description = '', $checked = null ) {
	if ( null === $checked ) {
		$checked = (bool) kisaragi_setting( $key );
	}
	?>
	<tr class="ksg-check-row">
		<td>
			<label class="wb-ui-toggle"><input type="checkbox" name="ksg_settings[<?php echo esc_attr( $key ); ?>]" value="1"<?php checked( $checked ); ?>> <span><?php echo esc_html( $label ); ?></span></label>
			<?php if ( $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/* -------------------------------------------------------------------------
 * タブ: 基本設定
 * ---------------------------------------------------------------------- */
function kisaragi_admin_tab_basic() {
	$sections = array(
		'ksg_design'      => __( 'サイト全体デザイン', 'kisaragi' ),
		'ksg_header'      => __( 'ヘッダー', 'kisaragi' ),
		'ksg_drawer'      => __( 'ハンバーガーメニュー', 'kisaragi' ),
		'ksg_footer'      => __( 'フッター・スマホ固定メニュー', 'kisaragi' ),
		'ksg_top'         => __( 'トップページ・記事一覧', 'kisaragi' ),
		'ksg_archive_template' => __( 'アーカイブテンプレート', 'kisaragi' ),
		'ksg_single'      => __( '記事ページ', 'kisaragi' ),
		'ksg_corporate'   => __( '会社情報', 'kisaragi' ),
		'ksg_sns'         => __( 'SNSリンク', 'kisaragi' ),
		'ksg_ads'         => __( '広告枠', 'kisaragi' ),
		'ksg_parts'       => __( 'ブロックパーツ配置', 'kisaragi' ),
		'ksg_side_buttons' => __( 'PC追従ボタン', 'kisaragi' ),
		'ksg_maintenance' => __( 'メンテナンス・404', 'kisaragi' ),
		'ksg_advanced'    => __( '高度な設定', 'kisaragi' ),
	);
	$site_icon_id = (int) get_option( 'site_icon' );
	$site_icon_url = $site_icon_id ? wp_get_attachment_image_url( $site_icon_id, 'thumbnail' ) : '';
	?>
	<h2><?php esc_html_e( 'カスタマイザー（デザイン）', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<table class="widefat striped">
		<tbody>
		<?php foreach ( $sections as $id => $label ) : ?>
			<tr>
				<td><?php echo esc_html( $label ); ?></td>
				<td><a class="button" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=' . $id ) ); ?>"><?php esc_html_e( '設定する', 'kisaragi' ); ?></a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>

	<h2><?php esc_html_e( 'サイト全体', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<?php kisaragi_admin_form_open( 'basic' ); ?>
	<table class="form-table" role="presentation">
		<?php
		kisaragi_admin_checkbox_row(
			'youtube_pip_enabled',
			__( 'YouTube PiP追従（全体）', 'kisaragi' ),
			__( '投稿単位設定で「記事内でスクロール追従（PiP）」を有効にした記事で、埋め込みが画面外に出たときに右下の小さい固定プレイヤーとして追従表示します。オフにすると全記事で追従しません。', 'kisaragi' )
		);
		kisaragi_admin_checkbox_row(
			'news_enabled',
			__( 'お知らせ（カスタム投稿）', 'kisaragi' ),
			__( 'テーマ標準のカスタム投稿タイプ「お知らせ」（一覧: /news/、カテゴリー付き）を使います。オフにすると管理画面メニューとフロントのお知らせページが無効になります（登録済みのお知らせ記事は削除されず、再度オンにすると戻ります）。', 'kisaragi' )
		);
		?>
		<tr>
			<th scope="row"><label for="ksg_site_icon"><?php esc_html_e( 'ファビコン（サイトアイコン）', 'kisaragi' ); ?></label></th>
			<td>
				<?php if ( $site_icon_url ) : ?>
					<img src="<?php echo esc_url( $site_icon_url ); ?>" alt="" style="width:48px;height:48px;vertical-align:middle;margin-right:10px">
				<?php endif; ?>
				<input type="url" id="ksg_site_icon" name="ksg_site_icon" class="regular-text" value="<?php echo esc_url( $site_icon_url ); ?>" placeholder="https://">
				<button type="button" class="button" data-ksg-media-target="ksg_site_icon"><?php esc_html_e( 'メディアから選択', 'kisaragi' ); ?></button>
				<p class="description"><?php esc_html_e( 'WordPress標準のサイトアイコンとして保存されます（空欄で解除）。512×512px以上の正方形画像がおすすめです。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_ogp_default_image"><?php esc_html_e( 'OGPデフォルト画像', 'kisaragi' ); ?></label></th>
			<td>
				<input type="url" id="ksg_ogp_default_image" name="ksg_settings[ogp_default_image]" class="regular-text" value="<?php echo esc_url( kisaragi_setting( 'ogp_default_image' ) ); ?>" placeholder="https://">
				<button type="button" class="button" data-ksg-media-target="ksg_ogp_default_image"><?php esc_html_e( 'メディアから選択', 'kisaragi' ); ?></button>
				<p class="description"><?php esc_html_e( 'アイキャッチが無いページのSNSシェア画像に使われます（1200×630px推奨）。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_additional_css"><?php esc_html_e( '追加CSS', 'kisaragi' ); ?></label></th>
			<td>
				<textarea id="ksg_additional_css" name="ksg_additional_css" class="large-text code" rows="8"><?php echo esc_textarea( wp_get_custom_css() ); ?></textarea>
				<p class="description"><?php esc_html_e( 'WordPress標準の「追加CSS」として保存されます（カスタマイザーと共通）。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_head_code"><?php esc_html_e( 'head内コード', 'kisaragi' ); ?></label></th>
			<td>
				<textarea id="ksg_head_code" name="ksg_head_code" class="large-text code" rows="5"><?php echo esc_textarea( kisaragi_mod( 'head_code' ) ); ?></textarea>
				<p class="description"><?php esc_html_e( '解析タグ等。カスタマイザー「高度な設定」と共通の保存先です。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_body_end_code"><?php esc_html_e( 'body終了前コード', 'kisaragi' ); ?></label></th>
			<td>
				<textarea id="ksg_body_end_code" name="ksg_settings[body_end_code]" class="large-text code" rows="5"><?php echo esc_textarea( kisaragi_setting( 'body_end_code' ) ); ?></textarea>
				<p class="description"><?php esc_html_e( '&lt;/body&gt; の直前に出力されます。コード系は unfiltered_html 権限（通常は管理者）のみ保存できます。', 'kisaragi' ); ?></p>
			</td>
		</tr>
	</table>
	<?php submit_button( __( '設定を保存', 'kisaragi' ) ); ?>
	</form>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * タブ: 高速化
 * ---------------------------------------------------------------------- */
function kisaragi_admin_tab_speed() {
	?>
	<h2><?php esc_html_e( '高速化', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p><?php esc_html_e( '表示速度のための設定です。Pjaxは効果が大きい反面、プラグインや広告コードと干渉する場合があるため、初期値はOFFです。有効化後は主要ページの表示・計測をご確認ください。', 'kisaragi' ); ?></p>
	<?php kisaragi_admin_form_open( 'speed' ); ?>
	<table class="form-table" role="presentation">
		<?php
		kisaragi_admin_checkbox_row( 'speed_lazy_images', __( '画像の遅延読み込み', 'kisaragi' ), __( '先頭2枚（ロゴ・アイキャッチ等）は即時読み込みし、それ以外に loading="lazy" / decoding="async" を付けます。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'speed_lazy_iframes', __( 'iframeの遅延読み込み', 'kisaragi' ), __( '本文中の埋め込み（YouTube・地図等）に loading="lazy" を付けます。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'speed_disable_emoji', __( '絵文字スクリプトを無効化', 'kisaragi' ), __( 'WordPress標準の絵文字変換スクリプト・スタイルを読み込みません。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'speed_disable_embed', __( 'wp-embedを無効化', 'kisaragi' ), __( '他サイトへの埋め込み用スクリプトを読み込みません。自サイトの記事を他所に埋め込む場合はOFFにしてください。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'speed_prefetch', __( '内部リンクのPrefetch', 'kisaragi' ), __( 'リンクにマウスを乗せた／タッチした時点で遷移先を先読みし、ページ遷移を速くします。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'speed_pjax', __( 'Pjax（ページ遷移の高速化）', 'kisaragi' ), __( '内部リンクの遷移をページ全体の再読み込みなしで行い、遷移を速くします。管理画面・外部リンク・ダウンロード・ログイン等は通常遷移になります。広告コードやフォーム系プラグインと干渉する場合はOFFにしてください。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'speed_font_preconnect', __( 'Google Fontsへpreconnect', 'kisaragi' ), __( 'Google Fonts使用時に fonts.googleapis.com / fonts.gstatic.com へ事前接続します。', 'kisaragi' ) );
		?>
	</table>
	<?php submit_button( __( '設定を保存', 'kisaragi' ) ); ?>
	</form>
	</div>
	<?php
}

/* エディタータブは inc/admin-editor.php（GUI） */

/* -------------------------------------------------------------------------
 * タブ: 広告・計測（設定＋レポート）
 * ---------------------------------------------------------------------- */
function kisaragi_admin_tab_ads() {
	?>
	<h2><?php esc_html_e( '広告・計測の設定', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<?php kisaragi_admin_form_open( 'ads' ); ?>
	<table class="form-table" role="presentation">
		<?php kisaragi_admin_checkbox_row( 'tracking_enabled', __( '表示・クリック計測', 'kisaragi' ), __( '広告タグと、計測IDを設定したCTAブロックの表示回数・クリック数を記録します。ボットと管理者のアクセスは除外されます。', 'kisaragi' ) ); ?>
		<tr>
			<th scope="row"><label for="ksg_pr_text"><?php esc_html_e( 'PR表記のデフォルト文言', 'kisaragi' ); ?></label></th>
			<td>
				<input type="text" id="ksg_pr_text" name="ksg_pr_text" class="regular-text" value="<?php echo esc_attr( kisaragi_mod( 'pr_text' ) ); ?>">
				<p class="description"><?php esc_html_e( 'カスタマイザー「記事ページ」と共通の保存先です。', 'kisaragi' ); ?></p>
			</td>
		</tr>
	</table>
	<?php submit_button( __( '設定を保存', 'kisaragi' ) ); ?>
	</form>
	</div>

	<h2><?php esc_html_e( '広告タグ', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<?php if ( kisaragi_setting( 'stop_ad_cpt' ) ) : ?>
		<p><?php esc_html_e( '広告タグ管理は「機能停止」タブで停止中です。登録済みデータは残っています。再開するには機能停止を解除してください。', 'kisaragi' ); ?></p>
	<?php else : ?>
	<p>
		<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=ksg_ad' ) ); ?>"><?php esc_html_e( '広告タグ一覧', 'kisaragi' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=ksg_ad' ) ); ?>"><?php esc_html_e( '広告タグを追加', 'kisaragi' ); ?></a>
	</p>
	<?php endif; ?>
	</div>

	<h2><?php esc_html_e( '計測レポート: 広告タグ', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<?php
	$ads = get_posts( array(
		'post_type'      => 'ksg_ad',
		'posts_per_page' => 200,
		'post_status'    => 'publish',
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	if ( ! $ads ) :
		?>
		<p><?php esc_html_e( '公開中の広告タグがありません。', 'kisaragi' ); ?></p>
		<?php
	else :
		?>
		<table class="widefat striped ksg-stats-table">
			<thead>
				<tr>
					<th><?php esc_html_e( '広告タグ', 'kisaragi' ); ?></th>
					<th><?php esc_html_e( 'タイプ', 'kisaragi' ); ?></th>
					<th><?php esc_html_e( '表示回数', 'kisaragi' ); ?></th>
					<th><?php esc_html_e( 'クリック数', 'kisaragi' ); ?></th>
					<th><?php esc_html_e( 'CTR', 'kisaragi' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $ads as $ad ) : ?>
				<?php
				$views  = (int) get_post_meta( $ad->ID, '_ksg_ad_views', true );
				$clicks = (int) get_post_meta( $ad->ID, '_ksg_ad_clicks', true );
				$types  = kisaragi_ad_types();
				?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_post_link( $ad->ID ) ); ?>"><?php echo esc_html( $ad->post_title ? $ad->post_title : '#' . $ad->ID ); ?></a></td>
					<td><?php echo esc_html( $types[ kisaragi_ad_type( $ad->ID ) ] ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $views ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $clicks ) ); ?></td>
					<td><?php echo esc_html( kisaragi_ctr_text( $views, $clicks ) ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form">
							<input type="hidden" name="action" value="kisaragi_reset_stats">
							<input type="hidden" name="ksg_reset_type" value="ad">
							<input type="hidden" name="ksg_reset_id" value="<?php echo esc_attr( $ad->ID ); ?>">
							<?php wp_nonce_field( 'kisaragi_reset_stats' ); ?>
							<button type="submit" class="button button-small"><?php esc_html_e( 'リセット', 'kisaragi' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	endif;
	?>

	</div>

	<h2><?php esc_html_e( '計測レポート: CTA', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<?php
	$cta_stats = get_option( 'ksg_cta_stats', array() );
	if ( ! is_array( $cta_stats ) || ! $cta_stats ) :
		?>
		<p><?php esc_html_e( 'まだ計測データがありません。CTAブロックに計測IDを設定すると、ここに表示されます。', 'kisaragi' ); ?></p>
		<?php
	else :
		?>
		<table class="widefat striped ksg-stats-table">
			<thead>
				<tr>
					<th><?php esc_html_e( '計測ID', 'kisaragi' ); ?></th>
					<th><?php esc_html_e( '表示回数', 'kisaragi' ); ?></th>
					<th><?php esc_html_e( 'クリック数', 'kisaragi' ); ?></th>
					<th><?php esc_html_e( 'CTR', 'kisaragi' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $cta_stats as $cta_id => $stat ) : ?>
				<?php
				$views  = isset( $stat['views'] ) ? (int) $stat['views'] : 0;
				$clicks = isset( $stat['clicks'] ) ? (int) $stat['clicks'] : 0;
				?>
				<tr>
					<td><code><?php echo esc_html( $cta_id ); ?></code></td>
					<td><?php echo esc_html( number_format_i18n( $views ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $clicks ) ); ?></td>
					<td><?php echo esc_html( kisaragi_ctr_text( $views, $clicks ) ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form">
							<input type="hidden" name="action" value="kisaragi_reset_stats">
							<input type="hidden" name="ksg_reset_type" value="cta">
							<input type="hidden" name="ksg_reset_id" value="<?php echo esc_attr( $cta_id ); ?>">
							<?php wp_nonce_field( 'kisaragi_reset_stats' ); ?>
							<button type="submit" class="button button-small"><?php esc_html_e( 'リセット', 'kisaragi' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form">
			<input type="hidden" name="action" value="kisaragi_reset_stats">
			<input type="hidden" name="ksg_reset_type" value="cta-all">
			<?php wp_nonce_field( 'kisaragi_reset_stats' ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'CTA計測をすべてリセット', 'kisaragi' ); ?></button>
		</form>
		<?php
	endif;
	?>
	</div>
	<?php
	// ABテストレポート（テストごとにパターン別表示／クリック／CTR＋勝者目安）。
	$ab_stats = get_option( 'ksg_ab_stats', array() );
	?>
	<h2><?php esc_html_e( '計測レポート: ABテスト', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<?php if ( ! is_array( $ab_stats ) || ! $ab_stats ) : ?>
		<p><?php esc_html_e( 'まだ計測データがありません。ABテストブロックを配置すると、ここにパターン別の結果が表示されます。', 'kisaragi' ); ?></p>
	<?php else : ?>
		<?php foreach ( $ab_stats as $test_id => $patterns ) : ?>
			<?php
			if ( ! is_array( $patterns ) ) {
				continue;
			}
			$total_views = 0;
			$best_label  = '';
			$best_ctr    = -1;
			foreach ( $patterns as $pattern_label => $stat ) {
				$views  = isset( $stat['views'] ) ? (int) $stat['views'] : 0;
				$clicks = isset( $stat['clicks'] ) ? (int) $stat['clicks'] : 0;
				$total_views += $views;
				$ctr = $views ? $clicks / $views : 0;
				if ( $views && $ctr > $best_ctr ) {
					$best_ctr   = $ctr;
					$best_label = $pattern_label;
				}
			}
			?>
			<h3><?php echo esc_html( sprintf( __( 'テストID: %s', 'kisaragi' ), $test_id ) ); ?></h3>
			<table class="widefat striped ksg-stats-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'パターン', 'kisaragi' ); ?></th>
						<th><?php esc_html_e( '表示回数', 'kisaragi' ); ?></th>
						<th><?php esc_html_e( 'クリック数', 'kisaragi' ); ?></th>
						<th><?php esc_html_e( 'CTR', 'kisaragi' ); ?></th>
						<th><?php esc_html_e( '判定', 'kisaragi' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $patterns as $pattern_label => $stat ) : ?>
					<?php
					$views  = isset( $stat['views'] ) ? (int) $stat['views'] : 0;
					$clicks = isset( $stat['clicks'] ) ? (int) $stat['clicks'] : 0;
					$is_best = $total_views >= 100 && $pattern_label === $best_label;
					?>
					<tr>
						<td><?php echo esc_html( $pattern_label ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $views ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $clicks ) ); ?></td>
						<td><?php echo esc_html( kisaragi_ctr_text( $views, $clicks ) ); ?></td>
						<td><?php echo $is_best ? '<strong>' . esc_html__( '勝者候補', 'kisaragi' ) . '</strong>' : esc_html__( '—', 'kisaragi' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $total_views < 100 ) : ?>
				<p class="description"><?php esc_html_e( '勝者判定の目安は合計100表示以上です。まだデータが少ないため判定は保留しています。', 'kisaragi' ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form">
				<input type="hidden" name="action" value="kisaragi_reset_stats">
				<input type="hidden" name="ksg_reset_type" value="ab">
				<input type="hidden" name="ksg_reset_id" value="<?php echo esc_attr( $test_id ); ?>">
				<?php wp_nonce_field( 'kisaragi_reset_stats' ); ?>
				<button type="submit" class="button button-small"><?php esc_html_e( 'このテストをリセット', 'kisaragi' ); ?></button>
			</form>
		<?php endforeach; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form" style="margin-top:16px">
			<input type="hidden" name="action" value="kisaragi_reset_stats">
			<input type="hidden" name="ksg_reset_type" value="ab-all">
			<?php wp_nonce_field( 'kisaragi_reset_stats' ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'ABテスト計測をすべてリセット', 'kisaragi' ); ?></button>
		</form>
	<?php endif; ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * タブ: 構造化データ（JSON-LD）
 * ---------------------------------------------------------------------- */
function kisaragi_admin_tab_schema() {
	?>
	<h2><?php esc_html_e( '構造化データ（JSON-LD）', 'kisaragi' ); ?></h2>
	<p class="ksg-settings-intro"><?php esc_html_e( '検索エンジン向けの構造化データ（JSON-LD）の設定です。トップページにWebSiteと運営者、記事にArticle系（著者はユーザー設定の著者情報から生成）、固定ページにWebPage、パンくずのあるページにBreadcrumbListを出力します。アコーディオンブロックは、ブロック側の「FAQ構造化データを出力」トグルでFAQPageを出せます。記事のArticle出力ON/OFFはカスタマイザー「高度な設定」、全体停止は機能停止タブの「SEO/OGP・構造化データの出力」で行います。', 'kisaragi' ); ?></p>
	<div class="ksg-card wb-ui-card">
	<?php kisaragi_admin_form_open( 'schema' ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="ksg_schema_org_type"><?php esc_html_e( '運営者タイプ', 'kisaragi' ); ?></label></th>
			<td>
				<select id="ksg_schema_org_type" name="ksg_settings[schema_org_type]">
					<option value="Organization"<?php selected( kisaragi_setting( 'schema_org_type' ), 'Organization' ); ?>><?php esc_html_e( '組織・会社（Organization）', 'kisaragi' ); ?></option>
					<option value="Person"<?php selected( kisaragi_setting( 'schema_org_type' ), 'Person' ); ?>><?php esc_html_e( '個人（Person）', 'kisaragi' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( '記事のpublisherとトップページの運営者情報に使われます。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_schema_org_name"><?php esc_html_e( '運営者名', 'kisaragi' ); ?></label></th>
			<td>
				<input type="text" id="ksg_schema_org_name" name="ksg_settings[schema_org_name]" class="regular-text" value="<?php echo esc_attr( kisaragi_setting( 'schema_org_name' ) ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
				<p class="description"><?php esc_html_e( '空欄の場合はサイト名が使われます。会社名や個人名がサイト名と違う場合に設定してください。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_schema_org_logo"><?php esc_html_e( 'ロゴ画像URL', 'kisaragi' ); ?></label></th>
			<td>
				<input type="url" id="ksg_schema_org_logo" name="ksg_settings[schema_org_logo]" class="regular-text" value="<?php echo esc_url( kisaragi_setting( 'schema_org_logo' ) ); ?>" placeholder="https://">
				<button type="button" class="button" data-ksg-media-target="ksg_schema_org_logo"><?php esc_html_e( 'メディアから選択', 'kisaragi' ); ?></button>
				<p class="description"><?php esc_html_e( '空欄の場合はカスタムロゴが使われます。組織の場合はlogo、個人の場合はimageとして出力されます。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_schema_org_sameas"><?php esc_html_e( '公式SNS URL（sameAs）', 'kisaragi' ); ?></label></th>
			<td>
				<textarea id="ksg_schema_org_sameas" name="ksg_settings[schema_org_sameas]" class="large-text" rows="4" placeholder="https://x.com/example&#10;https://www.instagram.com/example/"><?php echo esc_textarea( kisaragi_setting( 'schema_org_sameas' ) ); ?></textarea>
				<p class="description"><?php esc_html_e( '1行に1URL。運営者の公式SNS・外部プロフィールのURLを入力してください。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="ksg_schema_article_type"><?php esc_html_e( '記事タイプ', 'kisaragi' ); ?></label></th>
			<td>
				<select id="ksg_schema_article_type" name="ksg_settings[schema_article_type]">
					<option value="Article"<?php selected( kisaragi_setting( 'schema_article_type' ), 'Article' ); ?>>Article</option>
					<option value="BlogPosting"<?php selected( kisaragi_setting( 'schema_article_type' ), 'BlogPosting' ); ?>>BlogPosting</option>
					<option value="NewsArticle"<?php selected( kisaragi_setting( 'schema_article_type' ), 'NewsArticle' ); ?>>NewsArticle</option>
				</select>
				<p class="description"><?php esc_html_e( '記事ページの構造化データのタイプです。ブログはBlogPosting、ニュース・メディアはNewsArticleが目安です。', 'kisaragi' ); ?></p>
			</td>
		</tr>
		<?php
		kisaragi_admin_checkbox_row( 'schema_website', __( 'WebSite構造化データを出力', 'kisaragi' ), __( 'トップページにWebSiteと運営者、固定ページにWebPageを出力します。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'schema_breadcrumb', __( 'パンくず（BreadcrumbList）を出力', 'kisaragi' ), __( '投稿・固定ページ・カテゴリー・著者など、パンくず階層のあるページにBreadcrumbListを出力します。', 'kisaragi' ) );
		?>
	</table>
	<?php submit_button( __( '設定を保存', 'kisaragi' ) ); ?>
	</form>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * タブ: 機能停止
 * チェック＝停止。データはDBに残り、解除すれば元に戻る。
 * news / youtube_pip / tracking は既存キーと同期（二重管理しない）。
 * ---------------------------------------------------------------------- */
function kisaragi_admin_tab_stop() {
	$stop_items = array(
		array( 'key' => 'stop_seo', 'label' => __( '「SEO/OGP・構造化データの出力」を停止する', 'kisaragi' ), 'description' => __( 'OGP / Twitterカードと構造化データ（JSON-LD: WebSite・運営者・Article・WebPage・パンくず・アコーディオンのFAQPage）の出力をすべて止めます。WeBlock SEO等のSEOプラグインを使う場合に。カスタマイザーと構造化データタブの設定は保持されます。head内コードは止まりません。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_toc', 'label' => __( '「目次（TOC）の自動挿入」を停止する', 'kisaragi' ), 'description' => __( '記事への目次の自動挿入を止めます（記事ごとの表示設定も含む）。WeBlock TOC等の目次プラグインを使う場合に。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_pv', 'label' => __( '「PV計測」を停止する', 'kisaragi' ), 'description' => __( '記事の閲覧数カウントを止めます。人気記事ランキングの表示自体は残り、既存の閲覧数データも残ります。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_smooth_scroll', 'label' => __( '「スムーススクロール」を停止する', 'kisaragi' ), 'description' => __( 'ページ内リンクや「トップへ戻る」のなめらかなスクロールを止め、即座に移動するようになります。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_patterns', 'label' => __( '「ブロックパターン」を停止する', 'kisaragi' ), 'description' => __( 'KISARAGIのブロックパターン（カテゴリ含む）をエディタに表示しません。挿入済みのパターンは通常のブロックとしてそのまま残ります。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_youtube_pip', 'label' => __( '「YouTube PiP追従」を停止する', 'kisaragi' ), 'description' => __( 'YouTube埋め込みのスクロール追従（PiP）を全記事で止めます。基本設定タブの「YouTube PiP追従（全体）」と連動します。', 'kisaragi' ), 'checked' => ! kisaragi_setting( 'youtube_pip_enabled' ) || (bool) kisaragi_setting( 'stop_youtube_pip' ), 'group' => 'feature' ),
		array( 'key' => 'stop_tracking', 'label' => __( '「表示・クリック計測」を停止する', 'kisaragi' ), 'description' => __( '広告タグとCTAブロックの表示回数・クリック数の記録を止めます。広告・計測タブの「表示・クリック計測」と連動します。既存の計測データは残ります。', 'kisaragi' ), 'checked' => ! kisaragi_setting( 'tracking_enabled' ) || (bool) kisaragi_setting( 'stop_tracking' ), 'group' => 'feature' ),
		array( 'key' => 'stop_ab_tracking', 'label' => __( '「ABテスト計測」を停止する', 'kisaragi' ), 'description' => __( 'ABテストブロックの表示・クリック記録だけを止めます。パターンの出し分け表示自体は残ります。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_pr', 'label' => __( '「PR表記の自動表示」を停止する', 'kisaragi' ), 'description' => __( '記事上部のPR表記の自動表示を止めます。カスタマイザーと記事ごとの設定は保持され、解除すれば戻ります。広告タグごとのPR表示は対象外です。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_comments', 'label' => __( '「コメント」を停止する', 'kisaragi' ), 'description' => __( 'コメント欄の表示と投稿を止めます。既存のコメントは削除されず、解除すれば戻ります。WordPressのディスカッション設定で新規投稿のコメントを止めても、既存記事のコメント欄は閉じないため、完全に止めたい場合はこちらをオンにしてください。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_breadcrumb', 'label' => __( '「パンくずリスト」を停止する', 'kisaragi' ), 'description' => __( 'パンくずリストの表示を止めます。カスタマイザーの表示設定は保持され、解除すれば戻ります。', 'kisaragi' ), 'checked' => null, 'group' => 'feature' ),
		array( 'key' => 'stop_news', 'label' => __( '「お知らせ」を停止する', 'kisaragi' ), 'description' => __( 'お知らせカスタム投稿タイプを止めます。管理画面メニューとフロントのお知らせページ（/news/等）が無効になります。基本設定タブの「お知らせ（カスタム投稿）」と連動します。', 'kisaragi' ), 'checked' => ! kisaragi_setting( 'news_enabled' ) || (bool) kisaragi_setting( 'stop_news' ), 'group' => 'cpt' ),
		array( 'key' => 'stop_ad_cpt', 'label' => __( '「広告タグ管理」を停止する', 'kisaragi' ), 'description' => __( '広告タグの管理画面を止めます。既存記事の広告ブロック／ショートコードは表示されなくなりますが、エラーにはならず、データも残ります。', 'kisaragi' ), 'checked' => null, 'group' => 'cpt' ),
		array( 'key' => 'stop_part_cpt', 'label' => __( '「ブロックパーツ」を停止する', 'kisaragi' ), 'description' => __( 'ブロックパーツの管理画面を止めます。既存のブロック／ショートコード／配置は表示されなくなりますが、エラーにはならず、データも残ります。', 'kisaragi' ), 'checked' => null, 'group' => 'cpt' ),
	);
	/**
	 * 機能停止タブの項目一覧を変更する（追加項目の保存には kisaragi_sanitize_checkbox_keys と
	 * kisaragi_tab_checkboxes へのキー追加も必要）。
	 *
	 * @param array $stop_items array( array( 'key','label','description','checked','group' ) )。groupは feature / cpt。
	 */
	$stop_items = apply_filters( 'kisaragi_stop_items', $stop_items );
	?>
	<h2><?php esc_html_e( '機能停止', 'kisaragi' ); ?></h2>
	<p class="ksg-settings-intro"><?php esc_html_e( '停止しても、すでに設定・登録済みのデータはデータベースに残ります。再度有効化すれば元に戻ります。他のプラグイン（WeBlock SEO / TOC / XML Sitemap等）を使いたい場合は、テーマ側の同等機能をここで停止してください。', 'kisaragi' ); ?></p>
	<?php kisaragi_admin_form_open( 'stop' ); ?>

	<h2><?php esc_html_e( 'KISARAGIの機能', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<table class="form-table" role="presentation">
		<?php
		foreach ( $stop_items as $stop_item ) {
			if ( 'cpt' === $stop_item['group'] ) {
				continue;
			}
			kisaragi_admin_checkbox_row( $stop_item['key'], $stop_item['label'], $stop_item['description'], $stop_item['checked'] );
		}
		?>
	</table>
	</div>

	<h2><?php esc_html_e( 'カスタム投稿タイプ', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<table class="form-table" role="presentation">
		<?php
		foreach ( $stop_items as $stop_item ) {
			if ( 'cpt' !== $stop_item['group'] ) {
				continue;
			}
			kisaragi_admin_checkbox_row( $stop_item['key'], $stop_item['label'], $stop_item['description'], $stop_item['checked'] );
		}
		?>
	</table>
	<?php submit_button( __( '設定を保存', 'kisaragi' ) ); ?>
	</div>
	</form>
	<?php
}

/* -------------------------------------------------------------------------
 * タブ: その他（デモ／エクスポート・インポート／リセット／バージョン）
 * ---------------------------------------------------------------------- */
function kisaragi_admin_tab_other() {
	$imported = get_option( 'kisaragi_demo_imported' );
	?>
	<h2><?php esc_html_e( 'ブロックパーツ', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p>
		<?php esc_html_e( 'CTAやプロフィールなど、使い回すブロックのまとまりを作成して、どこにでも挿入できます。ショートコード', 'kisaragi' ); ?>
		<code>[kisaragi_part id="123"]</code>
		<?php esc_html_e( 'でも使えます。', 'kisaragi' ); ?>
	</p>
	<?php if ( kisaragi_setting( 'stop_part_cpt' ) ) : ?>
		<p><?php esc_html_e( 'ブロックパーツは「機能停止」タブで停止中です。登録済みデータは残っています。再開するには機能停止を解除してください。', 'kisaragi' ); ?></p>
	<?php else : ?>
	<p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=ksg_part' ) ); ?>"><?php esc_html_e( 'ブロックパーツを管理', 'kisaragi' ); ?></a></p>
	<?php endif; ?>

	</div>

	<h2><?php esc_html_e( 'リダイレクト設定', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p><?php esc_html_e( 'URLを変更したときの転送（301）を設定します。1行に1件、「転送元パス,転送先」の形式で書いてください。転送先はパス（/manual/install/）でも完全なURLでも構いません。', 'kisaragi' ); ?></p>
	<?php kisaragi_admin_form_open( 'other' ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="ksg_redirects"><?php esc_html_e( 'リダイレクト一覧', 'kisaragi' ); ?></label></th>
			<td>
				<textarea id="ksg_redirects" name="ksg_settings[redirects]" class="large-text code" rows="8" placeholder="/install/,/manual/install/"><?php echo esc_textarea( kisaragi_setting( 'redirects' ) ); ?></textarea>
			</td>
		</tr>
	</table>
	<?php submit_button( __( '設定を保存', 'kisaragi' ) ); ?>
	</form>
	</div>

	<h2><?php esc_html_e( '乗り換えサポート（他テーマのショートコード互換）', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p><?php esc_html_e( 'SWELL・Cocoon・JIN等から乗り換えた際、既存記事に残ったショートコードがそのまま文字列表示されないよう、代表的なものをKISARAGIの見た目で描画するか、安全に非表示化します。他テーマの完全再現ではありません。広告タグ・ブログパーツは、同じIDのKISARAGI広告タグ／ブロックパーツがある場合のみ描画されます。商品リンク（Amazon等）はプレースホルダ表示になるため、アフィリエイトリンクは再設定してください。既に同名ショートコードを登録しているプラグインがある場合は、そちらが優先されます。', 'kisaragi' ); ?></p>
	<?php kisaragi_admin_form_open( 'other' ); ?>
	<table class="form-table" role="presentation">
		<?php
		kisaragi_admin_checkbox_row( 'compat_enabled', __( '乗り換え互換を有効化', 'kisaragi' ), __( '有効化すると、下記の互換ショートコードが登録されます。乗り換え直後のサイト向けです。', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'compat_swell', __( 'SWELL系', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'compat_cocoon', __( 'Cocoon系', 'kisaragi' ) );
		kisaragi_admin_checkbox_row( 'compat_generic', __( '汎用・その他', 'kisaragi' ) );
		?>
	</table>
	<?php submit_button( __( '設定を保存', 'kisaragi' ) ); ?>
	</form>
	<h3><?php esc_html_e( '対応ショートコード一覧', 'kisaragi' ); ?></h3>
	<?php foreach ( kisaragi_compat_shortcodes() as $ksg_compat_group ) : ?>
		<h4><?php echo esc_html( $ksg_compat_group['label'] ); ?></h4>
		<table class="widefat striped" style="max-width:900px;margin-bottom:20px">
			<tbody>
			<?php foreach ( $ksg_compat_group['codes'] as $ksg_compat_tag => $ksg_compat_desc ) : ?>
				<tr>
					<td style="width:220px"><code>[<?php echo esc_html( $ksg_compat_tag ); ?>]</code></td>
					<td><?php echo esc_html( $ksg_compat_desc ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endforeach; ?>

	</div>

	<h2><?php esc_html_e( 'デモコンテンツ', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p><?php esc_html_e( 'ブロックだけで構築したトップページ、サンプル記事6本、固定ページ、メニュー、ウィジェット、広告タグ、カスタマイザー初期値を一括で作成します。サイトタイトルとキャッチフレーズは変更しません。', 'kisaragi' ); ?></p>
	<p><?php esc_html_e( '注意: 実行すると、カスタマイザーのデザイン設定（デザインプリセット・カラー・フォント・ヘッダー／フッター・コーポレート会社情報など）はデモ初期値（スタンダード）にリセットされます。SNSリンク・広告枠コード・headコードと、広告／CTA／ABテストの計測数値は保持されます。', 'kisaragi' ); ?></p>
	<?php if ( $imported ) : ?>
		<p><strong><?php esc_html_e( 'インポート済みです。', 'kisaragi' ); ?></strong>
		<?php esc_html_e( '再実行すると、同じスラッグのデモページ・記事・パーツの本文が最新形式に更新され、設定も再適用されます。デモ以外のコンテンツには触りません。', 'kisaragi' ); ?></p>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form">
		<input type="hidden" name="action" value="kisaragi_demo_import">
		<?php wp_nonce_field( 'kisaragi_demo_import' ); ?>
		<?php submit_button( $imported ? __( 'デモコンテンツを再インポート', 'kisaragi' ) : __( 'デモコンテンツをインポート', 'kisaragi' ), 'primary', 'submit', false ); ?>
	</form>

	</div>

	<h2><?php esc_html_e( '設定のエクスポート／インポート', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p><?php esc_html_e( '管理画面設定（高速化・計測・アセット等）とカスタマイザー設定（KISARAGI分）をJSONで書き出し／読み込みできます。', 'kisaragi' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form" style="display:inline-block;margin-right:24px">
		<input type="hidden" name="action" value="kisaragi_export_settings">
		<?php wp_nonce_field( 'kisaragi_export_settings' ); ?>
		<button type="submit" class="button"><?php esc_html_e( '設定をエクスポート（JSON）', 'kisaragi' ); ?></button>
	</form>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form" style="display:inline-block">
		<input type="hidden" name="action" value="kisaragi_import_settings">
		<?php wp_nonce_field( 'kisaragi_import_settings' ); ?>
		<input type="file" name="ksg_import_file" accept="application/json,.json" required>
		<button type="submit" class="button"><?php esc_html_e( '設定をインポート', 'kisaragi' ); ?></button>
	</form>

	</div>

	<h2><?php esc_html_e( '設定リセット', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p><?php esc_html_e( '管理画面設定（高速化・計測・アセット・コード挿入）を初期値に戻します。カスタマイザーのデザイン設定と計測データは消えません。', 'kisaragi' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ksg-admin-form">
		<input type="hidden" name="action" value="kisaragi_reset_settings">
		<?php wp_nonce_field( 'kisaragi_reset_settings' ); ?>
		<button type="submit" class="button"><?php esc_html_e( '管理画面設定をリセット', 'kisaragi' ); ?></button>
	</form>

	</div>

	<h2><?php esc_html_e( 'バージョン情報', 'kisaragi' ); ?></h2>
	<div class="ksg-card wb-ui-card">
	<p>KISARAGI v<?php echo esc_html( KISARAGI_VERSION ); ?> / WordPress <?php echo esc_html( get_bloginfo( 'version' ) ); ?> / PHP <?php echo esc_html( PHP_VERSION ); ?></p>
	<?php
	$readme = KISARAGI_DIR . '/readme.txt';
	if ( file_exists( $readme ) ) {
		$text = file_get_contents( $readme ); // phpcs:ignore -- theme-bundled file.
		$pos  = strpos( $text, '== Changelog ==' );
		if ( false !== $pos ) {
			echo '<h3>' . esc_html__( '更新履歴', 'kisaragi' ) . '</h3>';
			echo '<pre style="background:#fff;border:1px solid #ddd;padding:16px;max-width:900px;overflow:auto;font-size:13px">'
				. esc_html( trim( substr( $text, $pos + strlen( '== Changelog ==' ) ) ) ) . '</pre>';
		}
	}
	?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * 保存処理
 * ---------------------------------------------------------------------- */
/** ksg_settings の値をキーごとにサニタイズする（保存・インポート共用）。 */
function kisaragi_sanitize_settings( $input, $current ) {
	$checkbox_keys = array(
		'speed_lazy_images', 'speed_lazy_iframes', 'speed_disable_emoji',
		'speed_disable_embed', 'speed_prefetch', 'speed_font_preconnect', 'speed_pjax',
		'compat_enabled', 'compat_swell', 'compat_cocoon', 'compat_generic',
		'tracking_enabled', 'news_enabled', 'youtube_pip_enabled',
		'schema_website', 'schema_breadcrumb',
		'stop_seo', 'stop_toc', 'stop_pv', 'stop_smooth_scroll', 'stop_patterns',
		'stop_news', 'stop_ad_cpt', 'stop_part_cpt', 'stop_youtube_pip',
		'stop_tracking', 'stop_ab_tracking', 'stop_pr', 'stop_breadcrumb', 'stop_comments',
	);
	/**
	 * チェックボックスとして保存する設定キー一覧を変更する。
	 *
	 * @param array $checkbox_keys キー一覧。
	 */
	$checkbox_keys = apply_filters( 'kisaragi_sanitize_checkbox_keys', $checkbox_keys );
	$settings      = $current;
	foreach ( $checkbox_keys as $key ) {
		if ( array_key_exists( $key, $input ) ) {
			$settings[ $key ] = $input[ $key ] ? 1 : 0;
		}
	}
	// 機能停止タブと既存キーの同期（二重管理しない）。
	// stop_* が送信されていればそちらを正とし、無ければ既存キーから stop_* を合わせる。
	$stop_sync = array(
		'stop_news'        => 'news_enabled',
		'stop_youtube_pip' => 'youtube_pip_enabled',
		'stop_tracking'    => 'tracking_enabled',
	);
	foreach ( $stop_sync as $stop_key => $enabled_key ) {
		if ( array_key_exists( $stop_key, $input ) ) {
			$settings[ $enabled_key ] = $settings[ $stop_key ] ? 0 : 1;
		} elseif ( array_key_exists( $enabled_key, $input ) ) {
			$settings[ $stop_key ] = $settings[ $enabled_key ] ? 0 : 1;
		}
	}
	if ( array_key_exists( 'ogp_default_image', $input ) && is_scalar( $input['ogp_default_image'] ) ) {
		$settings['ogp_default_image'] = esc_url_raw( $input['ogp_default_image'] );
	}
	foreach ( array( 'marker_color', 'marker_color_sub', 'button_color', 'button_text_color' ) as $key ) {
		if ( array_key_exists( $key, $input ) && is_scalar( $input[ $key ] ) ) {
			$color = sanitize_hex_color( (string) $input[ $key ] );
			$settings[ $key ] = $color ? $color : kisaragi_settings_defaults()[ $key ];
		}
	}
	if ( array_key_exists( 'editor_colors', $input ) && is_scalar( $input['editor_colors'] ) ) {
		$settings['editor_colors'] = sanitize_textarea_field( $input['editor_colors'] );
	}
	if ( array_key_exists( 'custom_formats', $input ) && is_scalar( $input['custom_formats'] ) ) {
		$settings['custom_formats'] = sanitize_textarea_field( $input['custom_formats'] );
	}
	foreach ( array( 'border_boxes', 'icon_boxes', 'balloon_sets', 'editor_font_sizes', 'redirects', 'button_presets' ) as $key ) {
		if ( array_key_exists( $key, $input ) && is_scalar( $input[ $key ] ) ) {
			$settings[ $key ] = sanitize_textarea_field( $input[ $key ] );
		}
	}
	if ( array_key_exists( 'default_block_margin', $input ) && is_scalar( $input['default_block_margin'] ) ) {
		$margin = (string) $input['default_block_margin'];
		$settings['default_block_margin'] = in_array( $margin, array( '0', '0.5', '1', '1.5', '2', '3', '4', '6' ), true ) ? $margin : '';
	}
	if ( array_key_exists( 'schema_org_type', $input ) && is_scalar( $input['schema_org_type'] ) ) {
		$settings['schema_org_type'] = 'Person' === $input['schema_org_type'] ? 'Person' : 'Organization';
	}
	if ( array_key_exists( 'schema_article_type', $input ) && is_scalar( $input['schema_article_type'] ) ) {
		$settings['schema_article_type'] = in_array( $input['schema_article_type'], array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ? $input['schema_article_type'] : 'Article';
	}
	if ( array_key_exists( 'schema_org_name', $input ) && is_scalar( $input['schema_org_name'] ) ) {
		$settings['schema_org_name'] = sanitize_text_field( $input['schema_org_name'] );
	}
	if ( array_key_exists( 'schema_org_logo', $input ) && is_scalar( $input['schema_org_logo'] ) ) {
		$settings['schema_org_logo'] = esc_url_raw( $input['schema_org_logo'] );
	}
	if ( array_key_exists( 'schema_org_sameas', $input ) && is_scalar( $input['schema_org_sameas'] ) ) {
		$sameas_urls = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $input['schema_org_sameas'] ) as $sameas_line ) {
			$sameas_url = esc_url_raw( trim( $sameas_line ) );
			if ( '' !== $sameas_url ) {
				$sameas_urls[] = $sameas_url;
			}
		}
		$settings['schema_org_sameas'] = implode( "\n", $sameas_urls );
	}
	if ( array_key_exists( 'body_end_code', $input ) && is_scalar( $input['body_end_code'] ) ) {
		// コード挿入は unfiltered_html 権限者のみ。それ以外は既存値を保持。
		if ( current_user_can( 'unfiltered_html' ) ) {
			$settings['body_end_code'] = $input['body_end_code'];
		}
	}
	/**
	 * サニタイズ済みの管理画面設定を変更する（保存・インポート共用）。
	 *
	 * @param array $settings 設定値一覧。
	 * @param array $input    入力値一覧。
	 * @param array $current  現在の設定値一覧。
	 */
	return apply_filters( 'kisaragi_sanitized_settings', $settings, $input, $current );
}

function kisaragi_save_settings_handler() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'kisaragi' ) );
	}
	check_admin_referer( 'kisaragi_save_settings' );
	$tab = isset( $_POST['ksg_tab'] ) ? sanitize_key( wp_unslash( $_POST['ksg_tab'] ) ) : 'basic';
	if ( ! isset( kisaragi_admin_tabs()[ $tab ] ) ) {
		$tab = 'basic';
	}
	$input = isset( $_POST['ksg_settings'] ) && is_array( $_POST['ksg_settings'] )
		? wp_unslash( $_POST['ksg_settings'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- キーごとにサニタイズ。
		: array();
	// チェックボックスは未送信＝OFFとして扱う（タブ内の項目のみ）。
	$tab_checkboxes = array(
		'basic' => array( 'news_enabled', 'youtube_pip_enabled' ),
		'speed' => array( 'speed_lazy_images', 'speed_lazy_iframes', 'speed_disable_emoji', 'speed_disable_embed', 'speed_prefetch', 'speed_font_preconnect', 'speed_pjax' ),
		'other' => array( 'compat_enabled', 'compat_swell', 'compat_cocoon', 'compat_generic' ),
		'ads'   => array( 'tracking_enabled' ),
		'schema' => array( 'schema_website', 'schema_breadcrumb' ),
		'stop'  => array( 'stop_seo', 'stop_toc', 'stop_pv', 'stop_smooth_scroll', 'stop_patterns', 'stop_news', 'stop_ad_cpt', 'stop_part_cpt', 'stop_youtube_pip', 'stop_tracking', 'stop_ab_tracking', 'stop_pr', 'stop_breadcrumb', 'stop_comments' ),
	);
	/**
	 * タブごとのチェックボックスキー一覧（未送信＝OFF扱い）を変更する。
	 *
	 * @param array  $tab_checkboxes タブslug => キー一覧。
	 * @param string $tab            現在のタブ。
	 */
	$tab_checkboxes = apply_filters( 'kisaragi_tab_checkboxes', $tab_checkboxes, $tab );
	if ( isset( $tab_checkboxes[ $tab ] ) ) {
		foreach ( $tab_checkboxes[ $tab ] as $key ) {
			if ( ! array_key_exists( $key, $input ) ) {
				$input[ $key ] = 0;
			}
		}
	}
	if ( 'editor' === $tab ) {
		// 未設定のまま保存した場合は、表示用初期値（メインカラー／白）を固定しない。
		$previous = kisaragi_settings();
		if ( '' === $previous['button_color'] && isset( $input['button_color'] ) && sanitize_hex_color( (string) $input['button_color'] ) === sanitize_hex_color( (string) kisaragi_mod( 'main_color' ) ) ) {
			$input['button_color'] = '';
		}
		if ( '' === $previous['button_text_color'] && isset( $input['button_text_color'] ) && '#ffffff' === sanitize_hex_color( (string) $input['button_text_color'] ) ) {
			$input['button_text_color'] = '';
		}
	}
	if ( 'editor' === $tab && isset( $_POST['ksg_button_color_reset'] ) ) {
		$input['button_color']      = '';
		$input['button_text_color'] = '';
	}
	$previous_settings = kisaragi_settings();
	$new_settings      = kisaragi_sanitize_settings( $input, $previous_settings );
	update_option( 'ksg_settings', $new_settings );
	/**
	 * 管理画面設定の保存後に実行する。
	 *
	 * @param array  $new_settings      新しい設定値一覧。
	 * @param array  $previous_settings 旧設定値一覧。
	 * @param string $tab               保存したタブslug。
	 */
	do_action( 'kisaragi_after_save_settings', $new_settings, $previous_settings, $tab );
	// お知らせのオン／オフが変わったら、次リクエストでリライトルールを
	// 再生成する（このリクエストでは旧設定で登録済みのため即時flush不可）。
	if ( (bool) $previous_settings['news_enabled'] !== (bool) $new_settings['news_enabled'] ) {
		update_option( 'ksg_news_flush_pending', 1 );
	}

	if ( 'basic' === $tab ) {
		// 既存の保存先を直接編集する（二重管理防止）。
		if ( isset( $_POST['ksg_head_code'] ) && current_user_can( 'unfiltered_html' ) ) {
			set_theme_mod( 'ksg_head_code', wp_unslash( $_POST['ksg_head_code'] ) ); // phpcs:ignore -- 管理者入力前提。
		}
		if ( isset( $_POST['ksg_additional_css'] ) && current_user_can( 'unfiltered_html' ) ) {
			wp_update_custom_css_post( wp_unslash( $_POST['ksg_additional_css'] ) ); // phpcs:ignore -- 管理者入力前提。
		}
		if ( isset( $_POST['ksg_site_icon'] ) ) {
			$icon_url = esc_url_raw( wp_unslash( $_POST['ksg_site_icon'] ) );
			if ( '' === $icon_url ) {
				delete_option( 'site_icon' );
			} else {
				$icon_id = attachment_url_to_postid( $icon_url );
				if ( $icon_id ) {
					update_option( 'site_icon', $icon_id );
				}
			}
		}
	}
	if ( 'ads' === $tab && isset( $_POST['ksg_pr_text'] ) ) {
		set_theme_mod( 'ksg_pr_text', sanitize_text_field( wp_unslash( $_POST['ksg_pr_text'] ) ) );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=kisaragi&tab=' . $tab . '&ksg_updated=1' ) );
	exit;
}
add_action( 'admin_post_kisaragi_save_settings', 'kisaragi_save_settings_handler' );

function kisaragi_reset_stats_handler() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'kisaragi' ) );
	}
	check_admin_referer( 'kisaragi_reset_stats' );
	$type = isset( $_POST['ksg_reset_type'] ) ? sanitize_key( wp_unslash( $_POST['ksg_reset_type'] ) ) : '';
	$id   = isset( $_POST['ksg_reset_id'] ) ? sanitize_text_field( wp_unslash( $_POST['ksg_reset_id'] ) ) : '';
	if ( 'ad' === $type ) {
		$ad_id = absint( $id );
		if ( $ad_id && 'ksg_ad' === get_post_type( $ad_id ) ) {
			delete_post_meta( $ad_id, '_ksg_ad_views' );
			delete_post_meta( $ad_id, '_ksg_ad_clicks' );
		}
	} elseif ( 'cta' === $type ) {
		$stats  = get_option( 'ksg_cta_stats', array() );
		$cta_id = substr( sanitize_key( $id ), 0, 64 );
		if ( is_array( $stats ) && isset( $stats[ $cta_id ] ) ) {
			unset( $stats[ $cta_id ] );
			update_option( 'ksg_cta_stats', $stats, false );
		}
	} elseif ( 'cta-all' === $type ) {
		delete_option( 'ksg_cta_stats' );
	} elseif ( 'ab' === $type ) {
		$stats   = get_option( 'ksg_ab_stats', array() );
		$test_id = substr( sanitize_key( $id ), 0, 64 );
		if ( is_array( $stats ) && isset( $stats[ $test_id ] ) ) {
			unset( $stats[ $test_id ] );
			update_option( 'ksg_ab_stats', $stats, false );
		}
	} elseif ( 'ab-all' === $type ) {
		delete_option( 'ksg_ab_stats' );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=kisaragi&tab=ads&ksg_updated=1' ) );
	exit;
}
add_action( 'admin_post_kisaragi_reset_stats', 'kisaragi_reset_stats_handler' );

function kisaragi_export_settings_handler() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'kisaragi' ) );
	}
	check_admin_referer( 'kisaragi_export_settings' );
	$mods = array();
	foreach ( array_keys( kisaragi_defaults() ) as $key ) {
		$mods[ $key ] = kisaragi_mod( $key );
	}
	$data = array(
		'theme'    => 'kisaragi',
		'version'  => KISARAGI_VERSION,
		'settings' => kisaragi_settings(),
		'mods'     => $mods,
	);
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=kisaragi-settings-' . gmdate( 'Ymd' ) . '.json' );
	echo wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
	exit;
}
add_action( 'admin_post_kisaragi_export_settings', 'kisaragi_export_settings_handler' );

function kisaragi_import_settings_handler() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'kisaragi' ) );
	}
	check_admin_referer( 'kisaragi_import_settings' );
	$ok = false;
	if ( isset( $_FILES['ksg_import_file'] ) && UPLOAD_ERR_OK === $_FILES['ksg_import_file']['error'] ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- アップロードファイルパス。
		$contents = file_get_contents( $_FILES['ksg_import_file']['tmp_name'] );
		$data     = $contents ? json_decode( $contents, true ) : null;
		if ( is_array( $data ) && isset( $data['theme'] ) && 'kisaragi' === $data['theme'] ) {
			if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
				// 既知キーのみ、保存時と同じサニタイズを通す。
				$input = array_intersect_key( $data['settings'], kisaragi_settings_defaults() );
				update_option( 'ksg_settings', kisaragi_sanitize_settings( $input, kisaragi_settings_defaults() ) );
				// お知らせのオン／オフが変わっている可能性があるため再生成を予約。
				update_option( 'ksg_news_flush_pending', 1 );
			}
			if ( isset( $data['mods'] ) && is_array( $data['mods'] ) ) {
				foreach ( array_keys( kisaragi_defaults() ) as $key ) {
					if ( ! array_key_exists( $key, $data['mods'] ) ) {
						continue;
					}
					$value = $data['mods'][ $key ];
					// コード系（head・広告枠）は unfiltered_html 権限者のみ生で取り込む。
					if ( in_array( $key, array( 'head_code', 'ad_header_under', 'ad_article_top', 'ad_article_bottom', 'ad_sidebar' ), true ) ) {
						if ( ! current_user_can( 'unfiltered_html' ) || ! is_string( $value ) ) {
							continue;
						}
						set_theme_mod( 'ksg_' . $key, $value );
						continue;
					}
					if ( is_string( $value ) && preg_match( '/_color$|_bg$|_text$/', $key ) ) {
						$color = sanitize_hex_color( $value );
						if ( ! $color ) {
							continue;
						}
						$value = $color;
					} elseif ( is_string( $value ) ) {
						$value = sanitize_text_field( $value );
					} elseif ( ! is_numeric( $value ) ) {
						continue;
					}
					set_theme_mod( 'ksg_' . $key, $value );
				}
			}
			$ok = true;
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=kisaragi&tab=other&ksg_import=' . ( $ok ? 'done' : 'error' ) ) );
	exit;
}
add_action( 'admin_post_kisaragi_import_settings', 'kisaragi_import_settings_handler' );

function kisaragi_reset_settings_handler() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'kisaragi' ) );
	}
	check_admin_referer( 'kisaragi_reset_settings' );
	delete_option( 'ksg_settings' );
	// お知らせは初期値（オン）に戻るためリライトルール再生成を予約。
	update_option( 'ksg_news_flush_pending', 1 );
	wp_safe_redirect( admin_url( 'admin.php?page=kisaragi&tab=other&ksg_updated=1' ) );
	exit;
}
add_action( 'admin_post_kisaragi_reset_settings', 'kisaragi_reset_settings_handler' );
