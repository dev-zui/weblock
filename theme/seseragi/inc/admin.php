<?php
/**
 * SESERAGI admin settings page (WeBlock共通UI).
 *
 * カスタマイザーの7セクション69項目を、管理画面の設定ページからも
 * 編集できるようにする。保存先はカスタマイザーと同じ
 * seseragi_settings オプションなので、どちらで変更しても同期する。
 * 見た目はWeBlock共通UI（wb-ui-*、assets/css/admin-ui.css が原本コピー）。
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 設定ページのセクション（カスタマイザーのセクションと対応）。 */
function seseragi_admin_sections() {
	return array(
		'global'    => array(
			'label' => __( '全体', 'seseragi' ),
			'desc'  => __( 'カラー、コンテンツ幅、本文の文字サイズ・行間、パンくずリストなど、サイト全体に関わる設定です。', 'seseragi' ),
		),
		'header'    => array(
			'label' => __( 'ヘッダー', 'seseragi' ),
			'desc'  => __( 'ヘッダーの色、追従・透明ヘッダー、ロゴ幅、検索・ドロワーボタンの表示設定です。', 'seseragi' ),
		),
		'footer'    => array(
			'label' => __( 'フッター', 'seseragi' ),
			'desc'  => __( 'フッターの色、ウィジェットの列数、ページトップボタン、コピーライトの設定です。', 'seseragi' ),
		),
		'sidebar'   => array(
			'label' => __( 'サイドバー', 'seseragi' ),
			'desc'  => __( 'ページ種別ごとのサイドバー表示、位置、幅の設定です。', 'seseragi' ),
		),
		'post_list' => array(
			'label' => __( '投稿リスト', 'seseragi' ),
			'desc'  => __( 'アーカイブやトップの投稿リストのレイアウト、列数、表示項目の設定です。', 'seseragi' ),
		),
		'single'    => array(
			'label' => __( '投稿ページ', 'seseragi' ),
			'desc'  => __( '投稿詳細のメタ情報、関連記事、前後リンク、著者ボックスなどの表示設定です。', 'seseragi' ),
		),
		'page'      => array(
			'label' => __( '固定ページ', 'seseragi' ),
			'desc'  => __( '固定ページのタイトル位置・寄せ、アイキャッチ、パンくずリストの設定です。', 'seseragi' ),
		),
	);
}

function seseragi_admin_menu() {
	add_menu_page(
		__( 'SESERAGI', 'seseragi' ),
		__( 'SESERAGI', 'seseragi' ),
		'edit_theme_options',
		'seseragi',
		'seseragi_admin_page',
		'dashicons-admin-appearance',
		60
	);
	add_submenu_page(
		'seseragi',
		__( 'SESERAGI設定', 'seseragi' ),
		__( 'SESERAGI設定', 'seseragi' ),
		'edit_theme_options',
		'seseragi',
		'seseragi_admin_page'
	);
}
add_action( 'admin_menu', 'seseragi_admin_menu' );

/** 設定ページでのみ共通UI＋SESERAGI固有CSS/JSを読み込む。 */
function seseragi_admin_assets( $hook ) {
	if ( 'toplevel_page_seseragi' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	// WeBlock共通UI（wb-ui-*）。原本はWeBlock Custom Fieldのadmin-ui.cssと同一内容をコピー。
	wp_enqueue_style( 'seseragi-admin-ui', SESERAGI_URI . '/assets/css/admin-ui.css', array(), SESERAGI_VERSION );
	wp_enqueue_style( 'seseragi-admin', SESERAGI_URI . '/assets/css/admin.css', array( 'seseragi-admin-ui', 'wp-color-picker' ), SESERAGI_VERSION );
	wp_enqueue_script( 'seseragi-admin-settings', SESERAGI_URI . '/assets/js/admin-settings.js', array( 'jquery', 'wp-color-picker' ), SESERAGI_VERSION, true );
	wp_localize_script(
		'seseragi-admin-settings',
		'seseragiAdmin',
		array(
			'mediaTitle'  => __( '画像を選択', 'seseragi' ),
			'mediaButton' => __( 'この画像を使う', 'seseragi' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'seseragi_admin_assets' );

/** 現在のタブ（?tab= または保存後のリダイレクトで指定）。 */
function seseragi_admin_current_tab() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示タブの選択のみ。
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'global';
	return isset( seseragi_admin_sections()[ $tab ] ) ? $tab : 'global';
}

/** 項目1件分のコントロールを描画する。 */
function seseragi_admin_render_field( $key, $field ) {
	$type  = $field[1];
	$label = $field[2];
	$extra = isset( $field[3] ) ? $field[3] : array();
	$value = Seseragi::get_setting( $key );
	$id    = 'seseragi-field-' . $key;
	$name  = 'seseragi_settings[' . $key . ']';
	?>
	<div class="wb-ui-field-row">
		<div class="wb-ui-field-row__label">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php if ( ! empty( $extra['description'] ) ) : ?>
				<p class="wb-ui-field-row__desc"><?php echo esc_html( $extra['description'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="wb-ui-field-row__control">
			<?php if ( 'checkbox' === $type ) : ?>
				<label class="wb-ui-toggle">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1"<?php checked( (bool) $value ); ?>>
					<span><?php echo esc_html( $value ? __( '有効', 'seseragi' ) : __( '無効', 'seseragi' ) ); ?></span>
				</label>
			<?php elseif ( 'color' === $type ) : ?>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" class="seseragi-color-field" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" data-default-color="<?php echo esc_attr( (string) Seseragi::get_default_setting( $key ) ); ?>">
			<?php elseif ( 'range' === $type || 'number' === $type ) : ?>
				<?php
				$min  = isset( $extra['min'] ) ? (int) $extra['min'] : 0;
				$max  = isset( $extra['max'] ) ? (int) $extra['max'] : 100;
				$step = isset( $extra['step'] ) ? (int) $extra['step'] : 1;
				?>
				<span class="ssr-range">
					<input type="range" class="ssr-range__slider" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
					<input type="number" id="<?php echo esc_attr( $id ); ?>" class="ssr-range__number" name="<?php echo esc_attr( $name ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
				</span>
			<?php elseif ( 'select' === $type ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<?php foreach ( ( isset( $extra['choices'] ) ? $extra['choices'] : array() ) as $choice => $choice_label ) : ?>
						<option value="<?php echo esc_attr( (string) $choice ); ?>"<?php echo (string) $value === (string) $choice ? ' selected' : ''; ?>><?php echo esc_html( $choice_label ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'image' === $type ) : ?>
				<span class="ssr-image-field">
					<input type="url" id="<?php echo esc_attr( $id ); ?>" class="ssr-image-field__url" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" placeholder="https://">
					<button type="button" class="button ssr-image-field__select"><?php esc_html_e( 'メディアから選択', 'seseragi' ); ?></button>
					<button type="button" class="button ssr-image-field__clear"><?php esc_html_e( 'クリア', 'seseragi' ); ?></button>
					<img class="ssr-image-field__preview" src="<?php echo esc_url( (string) $value ); ?>" alt=""<?php echo $value ? '' : ' hidden'; ?>>
				</span>
			<?php elseif ( 'textarea' === $type ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4"><?php echo esc_textarea( (string) $value ); ?></textarea>
			<?php else : ?>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
			<?php endif; ?>
		</div>
	</div>
	<?php
}

function seseragi_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$sections = seseragi_admin_sections();
	$fields   = seseragi_customizer_fields();
	$tab      = seseragi_admin_current_tab();
	?>
	<div class="wrap ssr-settings wb-ui">
		<div class="wb-ui-header">
			<div class="wb-ui-topbar">
				<div class="wb-ui-brand">
					<img class="wb-ui-brand__logo" src="<?php echo esc_url( SESERAGI_URI . '/assets/img/logo-white.png' ); ?>" alt="SESERAGI">
					<span class="wb-ui-brand__sep"></span>
					<span class="wb-ui-brand__name"><?php esc_html_e( 'SESERAGI設定', 'seseragi' ); ?></span>
					<span class="wb-ui-brand__version">v<?php echo esc_html( SESERAGI_VERSION ); ?></span>
				</div>
				<nav class="wb-ui-nav" role="tablist" aria-label="<?php esc_attr_e( 'SESERAGI設定', 'seseragi' ); ?>">
					<?php foreach ( $sections as $slug => $section ) : ?>
						<a class="wb-ui-nav__link<?php echo $slug === $tab ? ' is-active' : ''; ?>" role="tab" data-ssr-tab="<?php echo esc_attr( $slug ); ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=seseragi&tab=' . $slug ) ); ?>"<?php echo $slug === $tab ? ' aria-selected="true"' : ' aria-selected="false"'; ?>><?php echo esc_html( $section['label'] ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1><?php esc_html_e( 'SESERAGI設定', 'seseragi' ); ?></h1>
					<p class="wb-ui-header__desc"><?php esc_html_e( 'カスタマイザーの全項目をこの画面でも編集できます。保存先はカスタマイザーと同じなので、どちらで変更しても同期します。プレビューを見ながら調整したいときはカスタマイザーを開いてください。', 'seseragi' ); ?></p>
				</div>
				<div class="wb-ui-header__actions">
					<a class="wb-ui-btn" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'カスタマイザーを開く', 'seseragi' ); ?></a>
				</div>
			</div>
		</div>

		<?php if ( isset( $_GET['seseragi_updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( '設定を保存しました。', 'seseragi' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ssr-admin-form">
			<input type="hidden" name="action" value="seseragi_save_settings">
			<input type="hidden" name="seseragi_tab" value="<?php echo esc_attr( $tab ); ?>">
			<?php wp_nonce_field( 'seseragi_save_settings' ); ?>

			<?php foreach ( $sections as $slug => $section ) : ?>
				<section class="wb-ui-card ssr-panel" id="ssr-panel-<?php echo esc_attr( $slug ); ?>" data-ssr-panel="<?php echo esc_attr( $slug ); ?>">
					<div class="wb-ui-card__head">
						<h2 class="wb-ui-card__title"><?php echo esc_html( $section['label'] ); ?></h2>
						<p class="wb-ui-card__desc"><?php echo esc_html( $section['desc'] ); ?></p>
					</div>
					<?php
					foreach ( $fields as $key => $field ) {
						if ( $slug === $field[0] ) {
							seseragi_admin_render_field( $key, $field );
						}
					}
					?>
				</section>
			<?php endforeach; ?>

			<div class="wb-ui-footer-actions ssr-savebar">
				<button type="submit" class="button button-primary"><?php esc_html_e( '設定を保存', 'seseragi' ); ?></button>
				<span class="description"><?php esc_html_e( '全タブの設定がまとめて保存されます。', 'seseragi' ); ?></span>
			</div>
		</form>
	</div>
	<?php
}

/** 設定保存: カスタマイザーと同じ seseragi_settings オプションへ書き込む。 */
function seseragi_admin_save_settings() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'seseragi' ) );
	}
	check_admin_referer( 'seseragi_save_settings' );

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 項目ごとに seseragi_sanitize_setting() でサニタイズする。
	$input = isset( $_POST['seseragi_settings'] ) && is_array( $_POST['seseragi_settings'] ) ? wp_unslash( $_POST['seseragi_settings'] ) : array();
	$saved = get_option( 'seseragi_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	foreach ( seseragi_customizer_fields() as $key => $field ) {
		if ( 'checkbox' === $field[1] ) {
			// チェックが外れた項目は送信されないので、未送信 = 0 として扱う。
			$saved[ $key ] = seseragi_sanitize_setting( isset( $input[ $key ] ) ? $input[ $key ] : 0, $key );
		} elseif ( isset( $input[ $key ] ) ) {
			$saved[ $key ] = seseragi_sanitize_setting( $input[ $key ], $key );
		}
	}
	update_option( 'seseragi_settings', $saved );

	$tab = isset( $_POST['seseragi_tab'] ) ? sanitize_key( wp_unslash( $_POST['seseragi_tab'] ) ) : 'global';
	if ( ! isset( seseragi_admin_sections()[ $tab ] ) ) {
		$tab = 'global';
	}
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'              => 'seseragi',
				'tab'               => $tab,
				'seseragi_updated'  => '1',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_seseragi_save_settings', 'seseragi_admin_save_settings' );
