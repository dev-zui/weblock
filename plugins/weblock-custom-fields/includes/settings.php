<?php
/**
 * Plugin settings ("設定" screen): interface / API toggles.
 *
 * Settings live in a single option (wbcf_settings) and every feature
 * checks them through weblock_cf_setting(), so the toggles change real
 * behaviour rather than just the screen. Defaults match the behaviour
 * the plugin had before this screen existed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setting defaults (same behaviour as before the settings screen).
 *
 * @return array
 */
function weblock_cf_setting_defaults() {
	return array(
		// Post type / taxonomy builder UI + registration.
		'types_ui'          => 1,
		// Settings pages (旧オプションページ) management + value screens.
		'settings_pages_ui' => 1,
		// Hide the core "カスタムフィールド" metabox on edit screens.
		'remove_wp_metabox' => 0,
		// Include field values in REST API responses.
		'rest_fields'       => 0,
	);
}

/**
 * All settings merged with defaults, normalised to 0/1.
 *
 * @return array
 */
function weblock_cf_get_settings() {
	$stored = get_option( 'wbcf_settings', array() );
	$out    = array();
	foreach ( weblock_cf_setting_defaults() as $key => $default ) {
		$out[ $key ] = is_array( $stored ) && isset( $stored[ $key ] ) ? ( ! empty( $stored[ $key ] ) ? 1 : 0 ) : $default;
	}
	return $out;
}

/**
 * One setting as a boolean.
 *
 * @param string $key Setting key.
 * @return bool
 */
function weblock_cf_setting( $key ) {
	$settings = weblock_cf_get_settings();
	return ! empty( $settings[ $key ] );
}

/**
 * Register the "設定" menu as a hidden page (grouped under the
 * "その他" sidebar entry; reached from the header dropdown).
 */
function weblock_cf_plugin_settings_admin_menu() {
	add_submenu_page(
		'',
		__( '設定', 'weblock-custom-fields' ),
		__( '設定', 'weblock-custom-fields' ),
		'manage_options',
		'weblock-cf-settings',
		'weblock_cf_settings_page'
	);
}
add_action( 'admin_menu', 'weblock_cf_plugin_settings_admin_menu', 13 );

/**
 * Settings screen.
 */
function weblock_cf_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = weblock_cf_get_settings();
	$rows     = array(
		'interface' => array(
			'title' => __( 'インターフェース', 'weblock-custom-fields' ),
			'items' => array(
				'types_ui'          => array(
					__( '投稿タイプとタクソノミーのUI', 'weblock-custom-fields' ),
					__( 'カスタム投稿タイプとタクソノミーをこのプラグインで作成・管理します。OFFにすると管理メニューが表示されなくなり、登録済みの投稿タイプ・タクソノミーもWordPressに登録されなくなります（既存の投稿データ自体は削除されません）。', 'weblock-custom-fields' ),
				),
				'remove_wp_metabox' => array(
					__( 'WPメタボックスを削除', 'weblock-custom-fields' ),
					__( 'ONにすると、編集画面に標準で表示されるWordPressの「カスタムフィールド」パネルを非表示にします。', 'weblock-custom-fields' ),
				),
				'settings_pages_ui' => array(
					__( '設定ページUI', 'weblock-custom-fields' ),
					__( '設定ページ（サイト全体の値を入れるページ）の管理メニューと値の編集画面を表示します。OFFにするとどちらも表示されなくなります（保存済みの値は削除されません）。', 'weblock-custom-fields' ),
				),
			),
		),
		'api'       => array(
			'title' => __( 'API', 'weblock-custom-fields' ),
			'items' => array(
				'rest_fields' => array(
					__( 'REST APIにフィールド値を含める', 'weblock-custom-fields' ),
					__( 'ONにすると、フィールドグループが割り当てられた投稿タイプのREST APIレスポンスに、weblock_fields としてフィールド値を含めます。', 'weblock-custom-fields' ),
				),
			),
		),
	);
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php
		weblock_cf_admin_header(
			'settings',
			__( '設定', 'weblock-custom-fields' ),
			__( 'プラグイン自体の動作設定です。', 'weblock-custom-fields' )
		);
		?>
		<?php weblock_cf_notice(); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wbcf_save_settings' ); ?>
			<input type="hidden" name="action" value="wbcf_save_settings">
			<?php foreach ( $rows as $section ) : ?>
				<div class="wb-ui-card">
					<div class="wb-ui-card__head"><h2 class="wb-ui-card__title"><?php echo esc_html( $section['title'] ); ?></h2></div>
					<table class="form-table">
						<?php foreach ( $section['items'] as $key => $item ) : ?>
							<tr>
								<th><?php echo esc_html( $item[0] ); ?><p class="wb-ui-desc-text"><?php echo esc_html( $item[1] ); ?></p></th>
								<td><label class="wb-ui-toggle"><input type="checkbox" name="wbcf_settings[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $settings[ $key ] ) ); ?>> <span><?php esc_html_e( '有効', 'weblock-custom-fields' ); ?></span></label></td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
			<?php endforeach; ?>
			<div class="wb-ui-footer-actions"><?php submit_button( __( '設定を保存', 'weblock-custom-fields' ), 'primary', 'submit', false ); ?></div>
		</form>
	</div>
	<?php
}

/**
 * Save settings handler.
 */
function weblock_cf_handle_save_settings() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_save_settings' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$submitted = isset( $_POST['wbcf_settings'] ) && is_array( $_POST['wbcf_settings'] ) ? wp_unslash( $_POST['wbcf_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checkbox flags only.
	$settings  = array();
	foreach ( array_keys( weblock_cf_setting_defaults() ) as $key ) {
		$settings[ $key ] = ! empty( $submitted[ $key ] ) ? 1 : 0;
	}
	update_option( 'wbcf_settings', $settings );
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings&wbcf_notice=saved' ) );
	exit;
}
add_action( 'admin_post_wbcf_save_settings', 'weblock_cf_handle_save_settings' );

/**
 * Hide the core "カスタムフィールド" metabox when the setting is on.
 */
function weblock_cf_remove_wp_metabox() {
	if ( ! weblock_cf_setting( 'remove_wp_metabox' ) ) {
		return;
	}
	foreach ( get_post_types( array( 'show_ui' => true ), 'names' ) as $post_type ) {
		remove_meta_box( 'postcustom', $post_type, 'normal' );
	}
}
add_action( 'add_meta_boxes', 'weblock_cf_remove_wp_metabox', 99 );
