<?php
/**
 * Admin: menus, field group list/builder, options pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register admin menus (incl. dynamic settings pages).
 *
 * Top-level submenu order is: field groups, post types, taxonomies,
 * その他. Settings pages, import and the plugin settings are grouped
 * under その他 (the settings page list is its landing page; the pages
 * themselves are hidden menu entries reached from the header dropdown).
 * The post type / taxonomy menus are registered by
 * weblock_cf_types_admin_menu() at the default priority; the menus
 * below use later priorities to keep that order.
 */
function weblock_cf_admin_menu() {
	add_menu_page(
		__( 'カスタムフィールド', 'weblock-custom-fields' ),
		__( 'カスタムフィールド', 'weblock-custom-fields' ),
		'manage_options',
		'weblock-cf',
		'weblock_cf_groups_page',
		'dashicons-list-view',
		81
	);
	add_submenu_page(
		'weblock-cf',
		__( 'フィールドグループ', 'weblock-custom-fields' ),
		__( 'フィールドグループ', 'weblock-custom-fields' ),
		'manage_options',
		'weblock-cf',
		'weblock_cf_groups_page'
	);
	add_submenu_page(
		'weblock-cf',
		__( '新規追加', 'weblock-custom-fields' ),
		__( '新規追加', 'weblock-custom-fields' ),
		'manage_options',
		'weblock-cf-edit',
		'weblock_cf_edit_page'
	);
	if ( weblock_cf_setting( 'settings_pages_ui' ) ) {
		foreach ( weblock_cf_options_pages() as $page ) {
			$capability  = ! empty( $page['capability'] ) ? $page['capability'] : 'manage_options';
			$menu_title  = ! empty( $page['menu_title'] ) ? $page['menu_title'] : $page['title'];
			$menu_slug   = 'wbcf-' . $page['slug'];
			$position    = isset( $page['position'] ) && '' !== $page['position'] && is_numeric( $page['position'] ) ? (int) $page['position'] : null;
			if ( ! empty( $page['parent_slug'] ) ) {
				// Sub page: nested under the chosen parent menu.
				add_submenu_page(
					$page['parent_slug'],
					$page['title'],
					$menu_title,
					$capability,
					$menu_slug,
					'weblock_cf_options_page_render',
					$position
				);
			} else {
				add_menu_page(
					$page['title'],
					$menu_title,
					$capability,
					$menu_slug,
					'weblock_cf_options_page_render',
					! empty( $page['menu_icon'] ) ? $page['menu_icon'] : 'dashicons-admin-settings',
					null !== $position ? $position : 82
				);
			}
		}
	}
}
add_action( 'admin_menu', 'weblock_cf_admin_menu' );

/**
 * Register the settings page management menus (after post types /
 * taxonomies, before import, to keep the submenu order).
 */
function weblock_cf_settings_pages_admin_menu() {
	if ( ! weblock_cf_setting( 'settings_pages_ui' ) ) {
		// Keep the "その他" sidebar entry even without settings pages:
		// it lands on the import page (registered here, not by the
		// import menu function, to avoid a duplicate slug).
		add_submenu_page(
			'weblock-cf',
			__( 'インポート / 移行', 'weblock-custom-fields' ),
			__( 'その他', 'weblock-custom-fields' ),
			'manage_options',
			'weblock-cf-import',
			'weblock_cf_import_page'
		);
		return;
	}
	// The settings page list is the landing page of the "その他"
	// sidebar entry (ACF's "詳細" pattern); 設定ページ / インポート・
	// 移行 / 設定 are grouped under it via the header dropdown.
	add_submenu_page(
		'weblock-cf',
		__( '設定ページ', 'weblock-custom-fields' ),
		__( 'その他', 'weblock-custom-fields' ),
		'manage_options',
		'weblock-cf-settings-pages',
		'weblock_cf_settings_pages_page'
	);
	// Create/edit view lives on its own page (same pattern as the field
	// group builder): the list page only links here via the "新規追加"
	// button and the row edit links. An empty parent slug registers it
	// as a hidden page (no menu entry of its own).
	add_submenu_page(
		'',
		__( '設定ページを作成・編集', 'weblock-custom-fields' ),
		__( '設定ページを作成・編集', 'weblock-custom-fields' ),
		'manage_options',
		'weblock-cf-settings-page-edit',
		'weblock_cf_settings_page_edit_page'
	);
}
add_action( 'admin_menu', 'weblock_cf_settings_pages_admin_menu', 11 );

/**
 * Register the import menu as a hidden page (grouped under the
 * "その他" sidebar entry; reached from the header dropdown).
 * When the settings pages UI is off, weblock_cf_settings_pages_admin_menu()
 * registers the import page as the "その他" landing page instead, so
 * this function skips it to avoid a duplicate slug.
 */
function weblock_cf_import_admin_menu() {
	if ( ! weblock_cf_setting( 'settings_pages_ui' ) ) {
		return;
	}
	add_submenu_page(
		'',
		__( 'インポート / 移行', 'weblock-custom-fields' ),
		__( 'インポート / 移行', 'weblock-custom-fields' ),
		'manage_options',
		'weblock-cf-import',
		'weblock_cf_import_page'
	);
}
add_action( 'admin_menu', 'weblock_cf_import_admin_menu', 12 );

/**
 * Admin notice from query args.
 */
function weblock_cf_notice() {
	if ( isset( $_GET['wbcf_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$messages = array(
			'saved'    => __( '保存しました。', 'weblock-custom-fields' ),
			'deleted'  => __( '削除しました。', 'weblock-custom-fields' ),
			'imported' => __( 'インポートしました。', 'weblock-custom-fields' ),
		);
		$key = sanitize_key( wp_unslash( $_GET['wbcf_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $messages[ $key ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $key ] ) . '</p></div>';
		}
	}
	if ( isset( $_GET['wbcf_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['wbcf_error'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
}

/**
 * Shared admin header: brand bar with navigation + page title.
 *
 * @param string $active      Active nav key: groups|post-types|taxonomies|settings-pages|import|settings|''.
 * @param string $title       Page title (already translated).
 * @param string $description Optional description under the title.
 * @param array  $action      Optional action button: label, url, primary.
 */
function weblock_cf_admin_header( $active, $title, $description = '', $action = array() ) {
	$nav = array(
		'groups' => array( __( 'フィールドグループ', 'weblock-custom-fields' ), 'weblock-cf' ),
	);
	if ( weblock_cf_setting( 'types_ui' ) ) {
		$nav['post-types'] = array( __( '投稿タイプ', 'weblock-custom-fields' ), 'weblock-cf-post-types' );
		$nav['taxonomies'] = array( __( 'タクソノミー', 'weblock-custom-fields' ), 'weblock-cf-taxonomies' );
	}
	// "その他" dropdown (ACF's "詳細" pattern): settings pages, import
	// and the plugin settings live inside it instead of top level.
	$more = array();
	if ( weblock_cf_setting( 'settings_pages_ui' ) ) {
		$more['settings-pages'] = array( __( '設定ページ', 'weblock-custom-fields' ), 'weblock-cf-settings-pages' );
	}
	$more['import']   = array( __( 'インポート・移行', 'weblock-custom-fields' ), 'weblock-cf-import' );
	$more['settings'] = array( __( '設定', 'weblock-custom-fields' ), 'weblock-cf-settings' );
	$more_active      = isset( $more[ $active ] );
	?>
	<div class="wb-ui-header">
		<div class="wb-ui-topbar">
			<div class="wb-ui-brand">
				<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_CF_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_CF_VERSION ); ?>" alt="WeBlock">
				<span class="wb-ui-brand__sep"></span>
				<span class="wb-ui-brand__name">Custom Fields</span>
				<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_CF_VERSION ); ?></span>
			</div>
			<nav class="wb-ui-nav" aria-label="<?php esc_attr_e( 'カスタムフィールド', 'weblock-custom-fields' ); ?>">
				<?php foreach ( $nav as $key => $item ) : ?>
					<a class="wb-ui-nav__link<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $item[1] ) ); ?>"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a>
				<?php endforeach; ?>
				<div class="wb-ui-nav__group">
					<button type="button" class="wb-ui-nav__link wb-ui-nav__toggle<?php echo $more_active ? ' is-active' : ''; ?>" aria-haspopup="true" aria-expanded="false"><?php esc_html_e( 'その他', 'weblock-custom-fields' ); ?> <span class="wb-ui-nav__caret" aria-hidden="true">▾</span></button>
					<div class="wb-ui-nav__dropdown">
						<?php foreach ( $more as $key => $item ) : ?>
							<a class="wb-ui-nav__sublink<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $item[1] ) ); ?>"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a>
						<?php endforeach; ?>
					</div>
				</div>
			</nav>
		</div>
		<div class="wb-ui-header__row">
			<div class="wb-ui-header__main">
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( $description ) : ?>
					<p class="wb-ui-header__desc"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $action['label'] ) && ! empty( $action['url'] ) ) : ?>
				<div class="wb-ui-header__actions">
					<a href="<?php echo esc_url( $action['url'] ); ?>" class="wb-ui-btn<?php echo ! empty( $action['primary'] ) ? ' wb-ui-btn--primary' : ''; ?>"><?php echo esc_html( $action['label'] ); ?></a>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Field group list.
 */
function weblock_cf_groups_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$groups = weblock_cf_get_groups( false );
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php
		weblock_cf_admin_header(
			'groups',
			__( 'フィールドグループ', 'weblock-custom-fields' ),
			__( 'カスタムフィールドのまとまりを作成し、投稿タイプや固定ページごとに表示できます。', 'weblock-custom-fields' ),
			array(
				'label'   => __( '＋ 新規追加', 'weblock-custom-fields' ),
				'url'     => admin_url( 'admin.php?page=weblock-cf-edit' ),
				'primary' => true,
			)
		);
	?>
		<?php weblock_cf_notice(); ?>
		<div class="wb-ui-card">
		<table class="wb-ui-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?></th>
					<th><?php esc_html_e( 'フィールド数', 'weblock-custom-fields' ); ?></th>
					<th><?php esc_html_e( '表示条件', 'weblock-custom-fields' ); ?></th>
					<th><?php esc_html_e( '状態', 'weblock-custom-fields' ); ?></th>
					<th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $groups ) : ?>
				<tr><td colspan="5" class="wb-ui-empty"><?php esc_html_e( 'フィールドグループがまだありません。「新規追加」から作成してください。', 'weblock-custom-fields' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $groups as $group ) : ?>
				<tr>
					<td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-cf-edit&group=' . $group['ID'] ) ); ?>"><?php echo esc_html( $group['title'] ); ?></a></strong></td>
					<td><?php echo esc_html( count( $group['fields'] ) ); ?></td>
					<td><?php echo esc_html( weblock_cf_location_summary( $group['location'] ) ); ?></td>
					<td><span class="wb-ui-badge<?php echo $group['active'] ? ' wb-ui-badge--on' : ''; ?>"><?php echo $group['active'] ? esc_html__( '有効', 'weblock-custom-fields' ) : esc_html__( '無効', 'weblock-custom-fields' ); ?></span></td>
					<td><span class="wb-ui-actions">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-cf-edit&group=' . $group['ID'] ) ); ?>"><?php esc_html_e( '編集', 'weblock-custom-fields' ); ?></a>
						<a class="is-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_delete_group&group=' . $group['ID'] ), 'wbcf_delete_' . $group['ID'] ) ); ?>" onclick="return confirm('<?php echo esc_js( __( '削除しますか？', 'weblock-custom-fields' ) ); ?>');"><?php esc_html_e( '削除', 'weblock-custom-fields' ); ?></a>
					</span></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</div>
	<?php
}

/**
 * Settings page list.
 */
function weblock_cf_settings_pages_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$pages = weblock_cf_options_pages();
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php
		weblock_cf_admin_header(
			'settings-pages',
			__( '設定ページ', 'weblock-custom-fields' ),
			__( 'サイト全体で使う値を入れる、独立した設定ページを作成します。フィールドグループの表示条件で「設定ページ」を指定すると、そのページで値を編集できます。値は get_field( \'フィールド名\', \'option\' ) で取得できます。', 'weblock-custom-fields' ),
			array(
				'label'   => __( '＋ 新規追加', 'weblock-custom-fields' ),
				'url'     => admin_url( 'admin.php?page=weblock-cf-settings-page-edit' ),
				'primary' => true,
			)
		);
		?>
		<?php weblock_cf_notice(); ?>
		<div class="wb-ui-card">
		<table class="wb-ui-table">
			<thead><tr>
				<th><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?></th>
				<th><?php esc_html_e( 'スラッグ', 'weblock-custom-fields' ); ?></th>
				<th><?php esc_html_e( '権限', 'weblock-custom-fields' ); ?></th>
				<th><?php esc_html_e( '操作', 'weblock-custom-fields' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $pages ) : ?>
				<tr><td colspan="4" class="wb-ui-empty"><?php esc_html_e( '設定ページがまだありません。「新規追加」から作成してください。', 'weblock-custom-fields' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $pages as $page ) : ?>
				<tr>
					<td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=wbcf-' . $page['slug'] ) ); ?>"><?php echo esc_html( $page['title'] ); ?></a></strong></td>
					<td><code><?php echo esc_html( $page['slug'] ); ?></code></td>
					<td><?php echo esc_html( $page['capability'] ); ?></td>
					<td><span class="wb-ui-actions">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-cf-settings-page-edit&edit=' . $page['slug'] ) ); ?>"><?php esc_html_e( '編集', 'weblock-custom-fields' ); ?></a>
						<a class="is-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_delete_options_page&slug=' . $page['slug'] ), 'wbcf_delete_options_page' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( '削除しますか？', 'weblock-custom-fields' ) ); ?>');"><?php esc_html_e( '削除', 'weblock-custom-fields' ); ?></a>
					</span></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</div>
	<?php
}

/**
 * Settings page create / edit view.
 */
function weblock_cf_settings_page_edit_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$edit_slug = isset( $_GET['edit'] ) ? sanitize_title( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$edit      = null;
	foreach ( weblock_cf_options_pages() as $page ) {
		if ( $page['slug'] === $edit_slug ) {
			$edit = $page;
			break;
		}
	}
	if ( $edit_slug && ! $edit ) {
		echo '<div class="wrap"><p>' . esc_html__( '設定ページが見つかりません。', 'weblock-custom-fields' ) . '</p></div>';
		return;
	}
	$is_edit = null !== $edit;
	$edit    = array_merge(
		array(
			'slug'            => '',
			'title'           => '',
			'menu_title'      => '',
			'capability'      => 'manage_options',
			'menu_icon'       => 'dashicons-admin-settings',
			'position'        => '',
			'parent_slug'     => '',
			'update_button'   => '',
			'updated_message' => '',
		),
		$is_edit ? $edit : array()
	);
	$capability_presets = array( 'manage_options', 'edit_posts' );
	$capability_custom  = in_array( $edit['capability'], $capability_presets, true ) ? '' : $edit['capability'];
	// Parent menu candidates: top-level menus plus other settings pages.
	$parent_options = array( '' => __( 'トップレベル', 'weblock-custom-fields' ) );
	global $menu;
	if ( is_array( $menu ) ) {
		foreach ( $menu as $menu_item ) {
			if ( ! empty( $menu_item[2] ) && ! empty( $menu_item[0] ) ) {
				$parent_options[ $menu_item[2] ] = wp_strip_all_tags( $menu_item[0] );
			}
		}
	}
	foreach ( weblock_cf_options_pages() as $other_page ) {
		if ( $other_page['slug'] !== $edit['slug'] ) {
			$parent_options[ 'wbcf-' . $other_page['slug'] ] = sprintf(
				/* translators: %s: settings page title. */
				__( '設定ページ「%s」', 'weblock-custom-fields' ),
				$other_page['title']
			);
		}
	}
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php
		weblock_cf_admin_header(
			'settings-pages',
			$is_edit ? __( '設定ページを編集', 'weblock-custom-fields' ) : __( '設定ページを追加', 'weblock-custom-fields' ),
			__( 'サイト全体で使う値を入れる、独立した設定ページを作成します。フィールドグループの表示条件で「設定ページ」を指定すると、そのページで値を編集できます。値は get_field( \'フィールド名\', \'option\' ) で取得できます。', 'weblock-custom-fields' ),
			array(
				'label' => __( '一覧へ戻る', 'weblock-custom-fields' ),
				'url'   => admin_url( 'admin.php?page=weblock-cf-settings-pages' ),
			)
		);
		?>
		<?php weblock_cf_notice(); ?>
		<div class="wb-ui-card">
		<div class="wb-ui-card__head"><h2 class="wb-ui-card__title"><?php echo $is_edit ? esc_html__( '設定ページを編集', 'weblock-custom-fields' ) : esc_html__( '設定ページを追加', 'weblock-custom-fields' ); ?></h2></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbcf-form">
			<?php if ( $is_edit ) : ?>
				<?php wp_nonce_field( 'wbcf_update_options_page' ); ?>
				<input type="hidden" name="action" value="wbcf_update_options_page">
				<input type="hidden" name="original_slug" value="<?php echo esc_attr( $edit_slug ); ?>">
			<?php else : ?>
				<?php wp_nonce_field( 'wbcf_add_options_page' ); ?>
				<input type="hidden" name="action" value="wbcf_add_options_page">
			<?php endif; ?>
			<table class="form-table">
				<tr>
					<th><label for="wbcf-settings-title"><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?>*</label></th>
					<td><input type="text" id="wbcf-settings-title" name="title" value="<?php echo esc_attr( $edit['title'] ); ?>" placeholder="<?php esc_attr_e( '例：サイト設定', 'weblock-custom-fields' ); ?>" required></td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-slug"><?php esc_html_e( 'スラッグ', 'weblock-custom-fields' ); ?>*</label></th>
					<td>
						<?php if ( $is_edit ) : ?>
							<code><?php echo esc_html( $edit['slug'] ); ?></code>
							<p class="description"><?php esc_html_e( 'スラッグは表示条件や値の紐付けに使われるため、変更できません。', 'weblock-custom-fields' ); ?></p>
						<?php else : ?>
							<input type="text" id="wbcf-settings-slug" name="slug" value="" placeholder="<?php esc_attr_e( '例：site-settings', 'weblock-custom-fields' ); ?>" required pattern="[a-z0-9\-]+">
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-menu-title"><?php esc_html_e( 'メニュータイトル', 'weblock-custom-fields' ); ?></label></th>
					<td><input type="text" id="wbcf-settings-menu-title" name="menu_title" value="<?php echo esc_attr( $edit['menu_title'] ); ?>" placeholder="<?php esc_attr_e( '空ならタイトルと同じ', 'weblock-custom-fields' ); ?>"></td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-menu-icon"><?php esc_html_e( 'メニューアイコン', 'weblock-custom-fields' ); ?></label></th>
					<td><?php weblock_cf_icon_field( 'menu_icon', $edit['menu_icon'], 'wbcf-settings-menu-icon' ); ?></td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-parent"><?php esc_html_e( '親メニュー', 'weblock-custom-fields' ); ?></label></th>
					<td><select id="wbcf-settings-parent" name="parent_slug">
						<?php foreach ( $parent_options as $parent_value => $parent_label ) : ?>
							<option value="<?php echo esc_attr( $parent_value ); ?>" <?php selected( (string) $edit['parent_slug'], (string) $parent_value ); ?>><?php echo esc_html( $parent_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'トップレベル以外を選ぶと、そのメニューのサブメニューとして表示されます。', 'weblock-custom-fields' ); ?></p></td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-position"><?php esc_html_e( 'メニュー位置', 'weblock-custom-fields' ); ?></label></th>
					<td><input type="number" id="wbcf-settings-position" name="position" value="<?php echo esc_attr( $edit['position'] ); ?>" placeholder="<?php esc_attr_e( '空なら自動（82）', 'weblock-custom-fields' ); ?>" style="width:120px"></td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-capability"><?php esc_html_e( '権限', 'weblock-custom-fields' ); ?></label></th>
					<td><select id="wbcf-settings-capability" name="capability">
						<option value="manage_options" <?php selected( $capability_custom ? 'manage_options' : $edit['capability'], 'manage_options' ); ?>><?php esc_html_e( '管理者', 'weblock-custom-fields' ); ?></option>
						<option value="edit_posts" <?php selected( $capability_custom ? 'manage_options' : $edit['capability'], 'edit_posts' ); ?>><?php esc_html_e( '投稿者以上', 'weblock-custom-fields' ); ?></option>
					</select>
					<input type="text" name="capability_custom" value="<?php echo esc_attr( $capability_custom ); ?>" placeholder="<?php esc_attr_e( 'カスタム権限（入力した場合はこちらを優先）', 'weblock-custom-fields' ); ?>">
					<p class="description"><?php esc_html_e( '例: edit_pages / publish_posts など、WordPressの権限名を直接指定できます。', 'weblock-custom-fields' ); ?></p></td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-update-button"><?php esc_html_e( '更新ボタンの文言', 'weblock-custom-fields' ); ?></label></th>
					<td><input type="text" id="wbcf-settings-update-button" name="update_button" value="<?php echo esc_attr( $edit['update_button'] ); ?>" placeholder="<?php esc_attr_e( '空なら「保存」', 'weblock-custom-fields' ); ?>"></td>
				</tr>
				<tr>
					<th><label for="wbcf-settings-updated-message"><?php esc_html_e( '更新メッセージ', 'weblock-custom-fields' ); ?></label></th>
					<td><input type="text" id="wbcf-settings-updated-message" name="updated_message" value="<?php echo esc_attr( $edit['updated_message'] ); ?>" placeholder="<?php esc_attr_e( '空なら「保存しました。」', 'weblock-custom-fields' ); ?>"></td>
				</tr>
			</table>
			<div class="wb-ui-footer-actions"><?php submit_button( $is_edit ? __( '更新する', 'weblock-custom-fields' ) : __( '設定ページを追加', 'weblock-custom-fields' ), 'primary', 'submit', false ); ?></div>
		</form>
		</div>
	</div>
	<?php
}

/**
 * Human-readable location summary.
 *
 * @param array $location Location rules.
 * @return string
 */
function weblock_cf_location_summary( $location ) {
	$labels = weblock_cf_location_param_labels();
	$parts = array();
	foreach ( (array) $location as $group ) {
		$rules = array();
		foreach ( (array) $group as $rule ) {
			$rules[] = ( isset( $labels[ $rule['param'] ] ) ? $labels[ $rule['param'] ] : $rule['param'] ) . ' ' . $rule['operator'] . ' ' . $rule['value'];
		}
		$parts[] = implode( ' ' . __( 'かつ', 'weblock-custom-fields' ) . ' ', $rules );
	}
	return $parts ? implode( ' / ', $parts ) : __( '未設定', 'weblock-custom-fields' );
}

/**
 * Field group builder page.
 */
function weblock_cf_edit_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$group_id = isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$group    = $group_id ? weblock_cf_get_group( $group_id ) : null;
	if ( $group_id && ! $group ) {
		echo '<div class="wrap"><p>' . esc_html__( 'グループが見つかりません。', 'weblock-custom-fields' ) . '</p></div>';
		return;
	}
	$fields   = $group ? $group['fields'] : array();
	$location = $group && $group['location'] ? $group['location'] : array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) );

	$post_types = get_post_types( array( 'show_ui' => true ), 'objects' );
	$templates  = get_page_templates();
	$roles      = wp_roles()->roles;
	$pages      = get_pages();
	$all_groups = weblock_cf_get_groups( false );
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php
		weblock_cf_admin_header(
			'groups',
			$group ? __( 'フィールドグループを編集', 'weblock-custom-fields' ) : __( 'フィールドグループを追加', 'weblock-custom-fields' ),
			__( 'フィールドを追加して、表示する場所（ロケーション）を決めてください。', 'weblock-custom-fields' ),
			array(
				'label' => __( '一覧へ戻る', 'weblock-custom-fields' ),
				'url'   => admin_url( 'admin.php?page=weblock-cf' ),
			)
		);
	?>
		<?php weblock_cf_notice(); ?>
		<?php if ( $group ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0 0 12px">
				<?php wp_nonce_field( 'wbcf_duplicate_' . $group_id ); ?>
				<input type="hidden" name="action" value="wbcf_duplicate_group">
				<input type="hidden" name="group" value="<?php echo esc_attr( $group_id ); ?>">
				<button type="submit" class="wb-ui-btn"><?php esc_html_e( 'このグループを複製する', 'weblock-custom-fields' ); ?></button>
				<span class="description"><?php esc_html_e( 'フィールドキーとグループキーは新しいものが割り当てられます。', 'weblock-custom-fields' ); ?></span>
			</form>
		<?php endif; ?>
		<nav class="wb-ui-tabs">
			<a href="#wbcf-sec-settings"><?php esc_html_e( 'グループ設定', 'weblock-custom-fields' ); ?></a>
			<a href="#wbcf-sec-fields"><?php esc_html_e( 'フィールド', 'weblock-custom-fields' ); ?></a>
			<a href="#wbcf-sec-location"><?php esc_html_e( '表示条件', 'weblock-custom-fields' ); ?></a>
			<a href="#wbcf-sec-block"><?php esc_html_e( 'ブロック', 'weblock-custom-fields' ); ?></a>
		</nav>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbcf-builder-form">
			<?php wp_nonce_field( 'wbcf_save_group' ); ?>
			<input type="hidden" name="action" value="wbcf_save_group">
			<input type="hidden" name="group_id" value="<?php echo esc_attr( $group_id ); ?>">
			<input type="hidden" name="fields_json" id="wbcf-fields-json" value="">
			<input type="hidden" name="location_json" id="wbcf-location-json" value="">

			<div class="wb-ui-card" id="wbcf-sec-settings">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'グループ設定', 'weblock-custom-fields' ); ?></h2>
				</div>
				<table class="form-table">
					<tr>
						<th><label for="wbcf-title"><?php esc_html_e( 'タイトル', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( '編集画面に表示される名前です。', 'weblock-custom-fields' ); ?></p></th>
						<td><input type="text" id="wbcf-title" name="title" value="<?php echo esc_attr( $group ? $group['title'] : '' ); ?>" required></td>
					</tr>
					<tr>
						<th><?php esc_html_e( '状態', 'weblock-custom-fields' ); ?><p class="wb-ui-desc-text"><?php esc_html_e( '無効にすると編集画面に表示されません。', 'weblock-custom-fields' ); ?></p></th>
						<td><label class="wb-ui-toggle"><input type="checkbox" name="active" value="1" <?php checked( ! $group || $group['active'] ); ?>> <span><?php esc_html_e( '有効', 'weblock-custom-fields' ); ?></span></label></td>
					</tr>
					<?php $wbcf_gs = $group && isset( $group['settings'] ) ? $group['settings'] : weblock_cf_group_settings_defaults(); ?>
					<tr>
						<th><label for="wbcf-gs-position"><?php esc_html_e( '表示位置', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( '編集画面でメタボックスを表示する位置です。', 'weblock-custom-fields' ); ?></p></th>
						<td><select id="wbcf-gs-position" name="group_position">
							<option value="normal" <?php selected( $wbcf_gs['position'], 'normal' ); ?>><?php esc_html_e( '通常（本文の下）', 'weblock-custom-fields' ); ?></option>
							<option value="side" <?php selected( $wbcf_gs['position'], 'side' ); ?>><?php esc_html_e( 'サイド', 'weblock-custom-fields' ); ?></option>
							<option value="after_title" <?php selected( $wbcf_gs['position'], 'after_title' ); ?>><?php esc_html_e( 'タイトルの直下', 'weblock-custom-fields' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th><label for="wbcf-gs-style"><?php esc_html_e( 'スタイル', 'weblock-custom-fields' ); ?></label></th>
						<td><select id="wbcf-gs-style" name="group_style">
							<option value="default" <?php selected( $wbcf_gs['style'], 'default' ); ?>><?php esc_html_e( '標準', 'weblock-custom-fields' ); ?></option>
							<option value="seamless" <?php selected( $wbcf_gs['style'], 'seamless' ); ?>><?php esc_html_e( 'シームレス（枠線なし）', 'weblock-custom-fields' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th><label for="wbcf-gs-label-placement"><?php esc_html_e( 'ラベルの配置', 'weblock-custom-fields' ); ?></label></th>
						<td><select id="wbcf-gs-label-placement" name="group_label_placement">
							<option value="top" <?php selected( $wbcf_gs['label_placement'], 'top' ); ?>><?php esc_html_e( '上', 'weblock-custom-fields' ); ?></option>
							<option value="left" <?php selected( $wbcf_gs['label_placement'], 'left' ); ?>><?php esc_html_e( '左', 'weblock-custom-fields' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th><label for="wbcf-gs-instruction-placement"><?php esc_html_e( '説明の配置', 'weblock-custom-fields' ); ?></label></th>
						<td><select id="wbcf-gs-instruction-placement" name="group_instruction_placement">
							<option value="label" <?php selected( $wbcf_gs['instruction_placement'], 'label' ); ?>><?php esc_html_e( 'ラベルの下', 'weblock-custom-fields' ); ?></option>
							<option value="field" <?php selected( $wbcf_gs['instruction_placement'], 'field' ); ?>><?php esc_html_e( 'フィールドの下', 'weblock-custom-fields' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th><?php esc_html_e( '非表示にする画面要素', 'weblock-custom-fields' ); ?><p class="wb-ui-desc-text"><?php esc_html_e( 'このグループが表示される編集画面で、標準の要素を非表示にします。', 'weblock-custom-fields' ); ?></p></th>
						<td>
							<?php foreach ( weblock_cf_hide_on_screen_options() as $hide_key => $hide_label ) : ?>
								<label style="display:inline-block;margin:0 14px 6px 0"><input type="checkbox" name="group_hide_on_screen[]" value="<?php echo esc_attr( $hide_key ); ?>" <?php checked( in_array( $hide_key, (array) $wbcf_gs['hide_on_screen'], true ) ); ?>> <?php echo esc_html( $hide_label ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th><label for="wbcf-gs-menu-order"><?php esc_html_e( '表示順', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( '小さい数ほど上に表示されます。', 'weblock-custom-fields' ); ?></p></th>
						<td><input type="number" id="wbcf-gs-menu-order" name="group_menu_order" value="<?php echo esc_attr( (int) $wbcf_gs['menu_order'] ); ?>" style="width:120px"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'REST API', 'weblock-custom-fields' ); ?><p class="wb-ui-desc-text"><?php esc_html_e( 'プラグイン設定でREST連携が有効なとき、このグループの値を weblock_fields に含めるか。', 'weblock-custom-fields' ); ?></p></th>
						<td><label class="wb-ui-toggle"><input type="checkbox" name="group_show_in_rest" value="1" <?php checked( ! empty( $wbcf_gs['show_in_rest'] ) ); ?>> <span><?php esc_html_e( 'REST APIに含める', 'weblock-custom-fields' ); ?></span></label></td>
					</tr>
				</table>
			</div>

			<div class="wb-ui-card" id="wbcf-sec-fields">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'フィールド', 'weblock-custom-fields' ); ?></h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( 'フィールド名の行をクリックすると設定が開きます。行はドラッグ（☰）または↑↓で並び替えできます。開いた中は「一般／バリデーション／表示／条件付きロジック」のタブで設定を切り替えます。', 'weblock-custom-fields' ); ?></p>
				</div>
				<div id="wbcf-builder"></div>
				<p><button type="button" class="wb-ui-btn wb-ui-btn--primary wbcf-add-field-btn" id="wbcf-add-field"><?php esc_html_e( '＋ フィールドを追加', 'weblock-custom-fields' ); ?></button></p>
			</div>

			<div class="wb-ui-card" id="wbcf-sec-location">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( '表示条件（ロケーションルール）', 'weblock-custom-fields' ); ?></h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( '同じグループ内のルールは「かつ」、グループ同士は「または」で判定します。', 'weblock-custom-fields' ); ?></p>
				</div>
				<div id="wbcf-location"></div>
				<p class="wb-ui-actions">
					<button type="button" class="wb-ui-btn" id="wbcf-add-rule"><?php esc_html_e( 'ルールを追加', 'weblock-custom-fields' ); ?></button>
					<button type="button" class="wb-ui-btn" id="wbcf-add-rule-group"><?php esc_html_e( 'ルールグループを追加', 'weblock-custom-fields' ); ?></button>
				</p>
			</div>

			<?php $wbcf_block = $group && isset( $group['settings']['block'] ) ? $group['settings']['block'] : weblock_cf_sanitize_block_settings( array() ); ?>
			<div class="wb-ui-card" id="wbcf-sec-block">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php esc_html_e( 'ブロック', 'weblock-custom-fields' ); ?></h2>
					<p class="wb-ui-card__desc"><?php esc_html_e( 'このグループをブロックエディターで使えるブロックとして登録します。表示はテーマ内のテンプレート（weblock-cf-blocks フォルダ）で制御でき、テンプレートが無い場合はフィールドの値がそのまま一覧表示されます。', 'weblock-custom-fields' ); ?></p>
				</div>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'ブロックとして登録', 'weblock-custom-fields' ); ?></th>
						<td><label class="wb-ui-toggle"><input type="checkbox" name="block_enabled" value="1" <?php checked( ! empty( $wbcf_block['enabled'] ) ); ?>> <span><?php esc_html_e( 'このグループをブロックとして登録する', 'weblock-custom-fields' ); ?></span></label></td>
					</tr>
					<tr>
						<th><label for="wbcf-block-name"><?php esc_html_e( 'ブロック名', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( '半角英小文字・数字・ハイフン・アンダースコア。登録名は wbcf/ブロック名 になります。あとから変更すると、既存の投稿に挿入済みのブロックが表示されなくなるので注意してください。', 'weblock-custom-fields' ); ?></p></th>
						<td><span>wbcf/</span><input type="text" id="wbcf-block-name" name="block_name" value="<?php echo esc_attr( $wbcf_block['name'] ); ?>" placeholder="testimonial" style="width:260px"></td>
					</tr>
					<tr>
						<th><label for="wbcf-block-title"><?php esc_html_e( 'ブロックタイトル', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( '空欄の場合はグループのタイトルを使います。', 'weblock-custom-fields' ); ?></p></th>
						<td><input type="text" id="wbcf-block-title" name="block_title" value="<?php echo esc_attr( $wbcf_block['title'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="wbcf-block-description"><?php esc_html_e( '説明', 'weblock-custom-fields' ); ?></label></th>
						<td><textarea id="wbcf-block-description" name="block_description" rows="2" class="large-text"><?php echo esc_textarea( $wbcf_block['description'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="wbcf-block-category"><?php esc_html_e( 'カテゴリー', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( 'カスタムカテゴリーを使う場合は、下の2欄に入力してください（スラッグが優先されます）。カテゴリー名を入力すると、その名前でカテゴリー自体も登録されます。', 'weblock-custom-fields' ); ?></p></th>
						<td>
							<select id="wbcf-block-category" name="block_category">
								<?php
								$wbcf_block_categories = array(
									'text'    => __( 'テキスト', 'weblock-custom-fields' ),
									'media'   => __( 'メディア', 'weblock-custom-fields' ),
									'design'  => __( 'デザイン', 'weblock-custom-fields' ),
									'widgets' => __( 'ウィジェット', 'weblock-custom-fields' ),
									'theme'   => __( 'テーマ', 'weblock-custom-fields' ),
									'embed'   => __( '埋め込み', 'weblock-custom-fields' ),
								);
								if ( ! isset( $wbcf_block_categories[ $wbcf_block['category'] ] ) ) {
									$wbcf_block_categories[ $wbcf_block['category'] ] = $wbcf_block['category'];
								}
								foreach ( $wbcf_block_categories as $cat_slug => $cat_label ) :
									?>
									<option value="<?php echo esc_attr( $cat_slug ); ?>" <?php selected( $wbcf_block['category'], $cat_slug ); ?>><?php echo esc_html( $cat_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p style="margin:8px 0 4px"><label><?php esc_html_e( 'カスタムカテゴリ（スラッグ）', 'weblock-custom-fields' ); ?> <input type="text" name="block_category_custom" value="<?php echo esc_attr( in_array( $wbcf_block['category'], array( 'text', 'media', 'design', 'widgets', 'theme', 'embed' ), true ) ? '' : $wbcf_block['category'] ); ?>" style="width:200px"></label></p>
							<p style="margin:4px 0 0"><label><?php esc_html_e( 'カスタムカテゴリ名', 'weblock-custom-fields' ); ?> <input type="text" name="block_category_label" value="<?php echo esc_attr( $wbcf_block['category_label'] ); ?>" style="width:200px"></label></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'アイコン', 'weblock-custom-fields' ); ?></th>
						<td><?php weblock_cf_icon_field( 'block_icon', $wbcf_block['icon'], 'wbcf-block-icon' ); ?></td>
					</tr>
					<tr>
						<th><label for="wbcf-block-keywords"><?php esc_html_e( 'キーワード', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( 'ブロック検索でヒットさせる語句。カンマ区切りで最大3つまで。', 'weblock-custom-fields' ); ?></p></th>
						<td><input type="text" id="wbcf-block-keywords" name="block_keywords" value="<?php echo esc_attr( implode( ', ', (array) $wbcf_block['keywords'] ) ); ?>" class="large-text"></td>
					</tr>
					<tr>
						<th><label for="wbcf-block-mode"><?php esc_html_e( '表示モード', 'weblock-custom-fields' ); ?></label><p class="wb-ui-desc-text"><?php esc_html_e( 'エディターでの初期表示です。「自動」は選択中は入力フォーム、それ以外はプレビューを表示します。', 'weblock-custom-fields' ); ?></p></th>
						<td><select id="wbcf-block-mode" name="block_mode">
							<option value="auto" <?php selected( $wbcf_block['mode'], 'auto' ); ?>><?php esc_html_e( '自動', 'weblock-custom-fields' ); ?></option>
							<option value="preview" <?php selected( $wbcf_block['mode'], 'preview' ); ?>><?php esc_html_e( 'プレビュー', 'weblock-custom-fields' ); ?></option>
							<option value="edit" <?php selected( $wbcf_block['mode'], 'edit' ); ?>><?php esc_html_e( '編集', 'weblock-custom-fields' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th><?php esc_html_e( '対応する要素（supports）', 'weblock-custom-fields' ); ?></th>
						<td>
							<?php
							$wbcf_block_supports = array(
								'align'             => __( '配置（左／中央／右／幅広／全幅）', 'weblock-custom-fields' ),
								'anchor'            => __( 'HTMLアンカー', 'weblock-custom-fields' ),
								'custom_class_name' => __( '追加CSSクラス', 'weblock-custom-fields' ),
								'html'              => __( 'HTMLとして編集', 'weblock-custom-fields' ),
								'multiple'          => __( '同じページで複数使用可', 'weblock-custom-fields' ),
								'inserter'          => __( 'ブロック挿入UIに表示', 'weblock-custom-fields' ),
							);
							foreach ( $wbcf_block_supports as $support_key => $support_label ) :
								?>
								<label style="display:inline-block;margin:0 14px 6px 0"><input type="checkbox" name="block_supports[<?php echo esc_attr( $support_key ); ?>]" value="1" <?php checked( ! empty( $wbcf_block['supports'][ $support_key ] ) ); ?>> <?php echo esc_html( $support_label ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<?php if ( ! empty( $wbcf_block['enabled'] ) && '' !== $wbcf_block['name'] ) : ?>
					<tr>
						<th><?php esc_html_e( 'テンプレート', 'weblock-custom-fields' ); ?></th>
						<td>
							<code><?php echo esc_html( '{テーマ}/weblock-cf-blocks/' . $wbcf_block['name'] . '.php' ); ?></code>
							<p class="wb-ui-desc-text"><?php esc_html_e( 'このファイルがあると表示に使われます。テンプレート内では get_field() / the_field() / have_rows() でこのブロックの値を取得できます。', 'weblock-custom-fields' ); ?></p>
						</td>
					</tr>
					<?php endif; ?>
				</table>
			</div>

			<div class="wb-ui-footer-actions">
				<?php submit_button( __( '保存', 'weblock-custom-fields' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<script>
	window.wbcfBuilderData = {
		fields: <?php echo wp_json_encode( $fields ); ?>,
		location: <?php echo wp_json_encode( $location ); ?>,
		types: <?php echo wp_json_encode( weblock_cf_field_types() ); ?>,
		postTypes: <?php echo wp_json_encode( array_values( array_map( function ( $pt ) { return array( 'value' => $pt->name, 'label' => $pt->label ); }, $post_types ) ) ); ?>,
		templates: <?php echo wp_json_encode( array_merge( array( array( 'value' => 'default', 'label' => __( 'デフォルト', 'weblock-custom-fields' ) ) ), array_values( array_map( function ( $file, $name ) { return array( 'value' => $file, 'label' => $name ); }, array_keys( $templates ), $templates ) ) ) ); ?>,
		roles: <?php echo wp_json_encode( array_values( array_map( function ( $slug, $role ) { return array( 'value' => $slug, 'label' => $role['name'] ); }, array_keys( $roles ), $roles ) ) ); ?>,
		pages: <?php echo wp_json_encode( array_values( array_map( function ( $page ) { return array( 'value' => (string) $page->ID, 'label' => $page->post_title ); }, $pages ) ) ); ?>,
		optionsPages: <?php echo wp_json_encode( array_values( array_map( function ( $page ) { return array( 'value' => $page['slug'], 'label' => $page['title'] ); }, weblock_cf_options_pages() ) ) ); ?>,
		posts: <?php echo wp_json_encode( array_values( array_map( function ( $p ) { return array( 'value' => (string) $p->ID, 'label' => get_the_title( $p ) . '（' . $p->post_type . '）' ); }, get_posts( array( 'post_type' => get_post_types( array( 'show_ui' => true ) ), 'post_status' => array( 'publish', 'draft', 'private' ), 'posts_per_page' => 200, 'orderby' => 'date', 'order' => 'DESC' ) ) ) ) ); ?>,
		postStatuses: <?php echo wp_json_encode( array_values( array_map( function ( $st ) { return array( 'value' => $st->name, 'label' => $st->label ); }, get_post_stati( array(), 'objects' ) ) ) ); ?>,
		postFormats: <?php echo wp_json_encode( array_values( array_map( function ( $slug, $label ) { return array( 'value' => $slug, 'label' => $label ); }, array_keys( get_post_format_strings() ), get_post_format_strings() ) ) ); ?>,
		postTaxonomies: <?php echo wp_json_encode( call_user_func( function () { $out = array(); foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $tx ) { $terms = get_terms( array( 'taxonomy' => $tx->name, 'hide_empty' => false, 'number' => 200, 'orderby' => 'name' ) ); if ( is_wp_error( $terms ) ) { continue; } foreach ( $terms as $term ) { $out[] = array( 'value' => $tx->name . ':' . $term->slug, 'label' => $tx->label . '：' . $term->name ); } } return $out; } ) ); ?>,
		pageTypes: <?php echo wp_json_encode( array( array( 'value' => 'front_page', 'label' => __( 'フロントページ', 'weblock-custom-fields' ) ), array( 'value' => 'posts_page', 'label' => __( '投稿一覧ページ', 'weblock-custom-fields' ) ), array( 'value' => 'top_level', 'label' => __( 'トップレベル（親なし）', 'weblock-custom-fields' ) ), array( 'value' => 'parent', 'label' => __( '子ページを持つ', 'weblock-custom-fields' ) ), array( 'value' => 'child', 'label' => __( '子ページ（親あり）', 'weblock-custom-fields' ) ) ) ); ?>,
		attachments: <?php echo wp_json_encode( array( array( 'value' => 'image', 'label' => __( '画像', 'weblock-custom-fields' ) ), array( 'value' => 'video', 'label' => __( '動画', 'weblock-custom-fields' ) ), array( 'value' => 'audio', 'label' => __( '音声', 'weblock-custom-fields' ) ), array( 'value' => 'application', 'label' => __( 'アプリ／文書', 'weblock-custom-fields' ) ), array( 'value' => 'text', 'label' => __( 'テキスト', 'weblock-custom-fields' ) ) ) ); ?>,
		widgets: <?php echo wp_json_encode( call_user_func( function () { global $wp_widget_factory; $out = array(); if ( isset( $wp_widget_factory ) && is_object( $wp_widget_factory ) && ! empty( $wp_widget_factory->widgets ) ) { foreach ( $wp_widget_factory->widgets as $widget ) { $out[] = array( 'value' => $widget->id_base, 'label' => $widget->name ); } } return $out; } ) ); ?>,
		navMenus: <?php echo wp_json_encode( array_values( array_map( function ( $menu ) { return array( 'value' => $menu->slug, 'label' => $menu->name ); }, wp_get_nav_menus() ) ) ); ?>,
		taxonomies: <?php echo wp_json_encode( array_values( array_map( function ( $tx ) { return array( 'value' => $tx->name, 'label' => $tx->label ); }, get_taxonomies( array( 'show_ui' => true ), 'objects' ) ) ) ); ?>,
		groups: <?php echo wp_json_encode( array_values( array_map( function ( $g ) { return array( 'value' => $g['ID'], 'label' => $g['title'] ); }, $all_groups ) ) ); ?>,
		postCategories: <?php echo wp_json_encode( call_user_func( function () { $out = array(); $terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'number' => 200, 'orderby' => 'name' ) ); if ( is_wp_error( $terms ) ) { return $out; } foreach ( $terms as $term ) { $out[] = array( 'value' => (string) $term->term_id, 'label' => $term->name ); } return $out; } ) ); ?>,
		roleOptions: <?php echo wp_json_encode( array_merge( array( array( 'value' => 'all', 'label' => __( 'すべてのロール', 'weblock-custom-fields' ) ) ), array_values( array_map( function ( $slug, $role ) { return array( 'value' => $slug, 'label' => $role['name'] ); }, array_keys( $roles ), $roles ) ) ) ); ?>,
		currentUserStates: <?php echo wp_json_encode( array( array( 'value' => 'logged_in', 'label' => __( 'ログインしている', 'weblock-custom-fields' ) ), array( 'value' => 'viewing_front', 'label' => __( 'サイトを表示している', 'weblock-custom-fields' ) ), array( 'value' => 'viewing_back', 'label' => __( '管理画面を表示している', 'weblock-custom-fields' ) ) ) ); ?>,
		userForms: <?php echo wp_json_encode( array( array( 'value' => 'all', 'label' => __( 'すべて', 'weblock-custom-fields' ) ), array( 'value' => 'add', 'label' => __( '追加', 'weblock-custom-fields' ) ), array( 'value' => 'edit', 'label' => __( '編集', 'weblock-custom-fields' ) ), array( 'value' => 'register', 'label' => __( '登録', 'weblock-custom-fields' ) ) ) ); ?>,
		locTaxonomies: <?php echo wp_json_encode( array_merge( array( array( 'value' => 'all', 'label' => __( 'すべてのタクソノミー', 'weblock-custom-fields' ) ) ), array_values( array_map( function ( $tx ) { return array( 'value' => $tx->name, 'label' => $tx->label ); }, get_taxonomies( array( 'show_ui' => true ), 'objects' ) ) ) ) ); ?>,
		locWidgets: <?php echo wp_json_encode( call_user_func( function () { global $wp_widget_factory; $out = array( array( 'value' => 'all', 'label' => __( 'すべてのウィジェット', 'weblock-custom-fields' ) ) ); if ( isset( $wp_widget_factory ) && is_object( $wp_widget_factory ) && ! empty( $wp_widget_factory->widgets ) ) { foreach ( $wp_widget_factory->widgets as $widget ) { $out[] = array( 'value' => $widget->id_base, 'label' => $widget->name ); } } return $out; } ) ); ?>,
		locNavMenus: <?php echo wp_json_encode( array_merge( array( array( 'value' => 'all', 'label' => __( 'すべてのメニュー', 'weblock-custom-fields' ) ) ), array_values( array_map( function ( $menu ) { return array( 'value' => $menu->slug, 'label' => $menu->name ); }, wp_get_nav_menus() ) ) ) ); ?>,
		locAttachments: <?php echo wp_json_encode( array_merge( array( array( 'value' => 'all', 'label' => __( 'すべてのメディア', 'weblock-custom-fields' ) ) ), array( array( 'value' => 'image', 'label' => __( '画像', 'weblock-custom-fields' ) ), array( 'value' => 'video', 'label' => __( '動画', 'weblock-custom-fields' ) ), array( 'value' => 'audio', 'label' => __( '音声', 'weblock-custom-fields' ) ), array( 'value' => 'application', 'label' => __( 'アプリ／文書', 'weblock-custom-fields' ) ), array( 'value' => 'text', 'label' => __( 'テキスト', 'weblock-custom-fields' ) ) ) ) ); ?>,
		blocks: <?php echo wp_json_encode( call_user_func( function () { $out = array( array( 'value' => 'all', 'label' => __( 'すべてのブロック', 'weblock-custom-fields' ) ) ); if ( class_exists( 'WP_Block_Type_Registry' ) ) { foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $block_name => $block_type ) { $out[] = array( 'value' => $block_name, 'label' => ! empty( $block_type->title ) ? $block_type->title . '（' . $block_name . '）' : $block_name ); } } return $out; } ) ); ?>
	};
	</script>
	<?php
}

/**
 * Save field group handler.
 */
function weblock_cf_handle_save_group() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_save_group' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$group_id = isset( $_POST['group_id'] ) ? absint( $_POST['group_id'] ) : 0;
	$fields   = isset( $_POST['fields_json'] ) ? json_decode( wp_unslash( $_POST['fields_json'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in save.
	$location = isset( $_POST['location_json'] ) ? json_decode( wp_unslash( $_POST['location_json'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	// Block supports: build every key explicitly, because unchecked
	// checkboxes do not submit and the sanitiser would otherwise
	// fall back to the defaults for the missing keys.
	$block_supports_in = isset( $_POST['block_supports'] ) && is_array( $_POST['block_supports'] ) ? (array) wp_unslash( $_POST['block_supports'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- reduced to booleans below.
	$block_supports    = array();
	foreach ( array( 'align', 'anchor', 'custom_class_name', 'html', 'multiple', 'inserter' ) as $support_key ) {
		$block_supports[ $support_key ] = ! empty( $block_supports_in[ $support_key ] ) ? 1 : 0;
	}
	$saved_id = weblock_cf_save_group(
		array(
			'title'    => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'active'   => ! empty( $_POST['active'] ),
			'fields'   => is_array( $fields ) ? $fields : array(),
			'location' => is_array( $location ) ? $location : array(),
			'settings' => array(
				'position'              => isset( $_POST['group_position'] ) ? sanitize_key( wp_unslash( $_POST['group_position'] ) ) : 'normal',
				'style'                 => isset( $_POST['group_style'] ) ? sanitize_key( wp_unslash( $_POST['group_style'] ) ) : 'default',
				'label_placement'       => isset( $_POST['group_label_placement'] ) ? sanitize_key( wp_unslash( $_POST['group_label_placement'] ) ) : 'top',
				'instruction_placement' => isset( $_POST['group_instruction_placement'] ) ? sanitize_key( wp_unslash( $_POST['group_instruction_placement'] ) ) : 'label',
				'hide_on_screen'        => isset( $_POST['group_hide_on_screen'] ) ? (array) wp_unslash( $_POST['group_hide_on_screen'] ) : array(), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in weblock_cf_sanitize_group_settings().
				'menu_order'            => isset( $_POST['group_menu_order'] ) ? (int) $_POST['group_menu_order'] : 0,
				'show_in_rest'          => ! empty( $_POST['group_show_in_rest'] ) ? 1 : 0,
				// Block definition (0.0.15). The custom category slug
				// wins over the select when filled in. Full
				// sanitisation happens in
				// weblock_cf_sanitize_block_settings().
				'block'                 => array(
					'enabled'        => ! empty( $_POST['block_enabled'] ),
					'name'           => isset( $_POST['block_name'] ) ? sanitize_text_field( wp_unslash( $_POST['block_name'] ) ) : '',
					'title'          => isset( $_POST['block_title'] ) ? sanitize_text_field( wp_unslash( $_POST['block_title'] ) ) : '',
					'description'    => isset( $_POST['block_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['block_description'] ) ) : '',
					'category'       => isset( $_POST['block_category_custom'] ) && '' !== trim( (string) wp_unslash( $_POST['block_category_custom'] ) )
						? sanitize_text_field( wp_unslash( $_POST['block_category_custom'] ) )
						: ( isset( $_POST['block_category'] ) ? sanitize_text_field( wp_unslash( $_POST['block_category'] ) ) : '' ),
					'category_label' => isset( $_POST['block_category_label'] ) ? sanitize_text_field( wp_unslash( $_POST['block_category_label'] ) ) : '',
					'icon'           => isset( $_POST['block_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['block_icon'] ) ) : '',
					'keywords'       => isset( $_POST['block_keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['block_keywords'] ) ) : '',
					'mode'           => isset( $_POST['block_mode'] ) ? sanitize_key( wp_unslash( $_POST['block_mode'] ) ) : 'auto',
					'supports'       => $block_supports,
				),
			),
		),
		$group_id
	);
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-edit&group=' . $saved_id . '&wbcf_notice=saved' ) );
	exit;
}
add_action( 'admin_post_wbcf_save_group', 'weblock_cf_handle_save_group' );

/**
 * Delete field group handler.
 */
function weblock_cf_handle_delete_group() {
	$group_id = isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0;
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_delete_' . $group_id ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	wp_delete_post( $group_id, true );
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf&wbcf_notice=deleted' ) );
	exit;
}
add_action( 'admin_post_wbcf_delete_group', 'weblock_cf_handle_delete_group' );

/**
 * Build the export array for one field group (ACF-compatible shape).
 * Display settings are written both in ACF's top-level keys (so the
 * file can go back into ACF) and in our own "settings" key.
 *
 * @param array $group Field group.
 * @return array
 */
function weblock_cf_group_export_array( $group ) {
	$settings     = isset( $group['settings'] ) ? $group['settings'] : weblock_cf_group_settings_defaults();
	$position_map = array(
		'normal'      => 'normal',
		'side'        => 'side',
		'after_title' => 'acf_after_title',
	);
	return array(
		'key'                   => $group['key'],
		'title'                 => $group['title'],
		'fields'                => weblock_cf_export_fields( $group['fields'] ),
		'location'              => $group['location'],
		'active'                => $group['active'],
		'position'              => isset( $position_map[ $settings['position'] ] ) ? $position_map[ $settings['position'] ] : 'normal',
		'style'                 => isset( $settings['style'] ) ? $settings['style'] : 'default',
		'label_placement'       => isset( $settings['label_placement'] ) ? $settings['label_placement'] : 'top',
		'instruction_placement' => isset( $settings['instruction_placement'] ) ? $settings['instruction_placement'] : 'label',
		'hide_on_screen'        => isset( $settings['hide_on_screen'] ) ? $settings['hide_on_screen'] : array(),
		'menu_order'            => isset( $settings['menu_order'] ) ? (int) $settings['menu_order'] : 0,
		'show_in_rest'          => isset( $settings['show_in_rest'] ) ? (int) $settings['show_in_rest'] : 1,
		'settings'              => $settings,
	);
}

/**
 * Export group as ACF-compatible JSON.
 */
function weblock_cf_handle_export_group() {
	$group_id = isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0;
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_export_' . $group_id ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$group = weblock_cf_get_group( $group_id );
	if ( ! $group ) {
		wp_die( esc_html__( 'グループが見つかりません。', 'weblock-custom-fields' ) );
	}
	$export = array( weblock_cf_group_export_array( $group ) );
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="weblock-cf-' . $group_id . '.json"' );
	echo wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
	exit;
}
add_action( 'admin_post_wbcf_export_group', 'weblock_cf_handle_export_group' );

/**
 * Recursively assign fresh keys to fields (used when duplicating a
 * group, so the copy never collides with the original's field keys).
 *
 * @param array $fields Fields.
 * @return array
 */
function weblock_cf_regenerate_field_keys( $fields ) {
	$out = array();
	foreach ( (array) $fields as $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}
		$field['key'] = weblock_cf_new_key();
		if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
			$field['sub_fields'] = weblock_cf_regenerate_field_keys( $field['sub_fields'] );
		}
		if ( ! empty( $field['layouts'] ) && is_array( $field['layouts'] ) ) {
			foreach ( $field['layouts'] as $i => $layout ) {
				if ( ! is_array( $layout ) ) {
					continue;
				}
				$field['layouts'][ $i ]['key'] = weblock_cf_new_key();
				if ( ! empty( $layout['sub_fields'] ) && is_array( $layout['sub_fields'] ) ) {
					$field['layouts'][ $i ]['sub_fields'] = weblock_cf_regenerate_field_keys( $layout['sub_fields'] );
				}
			}
		}
		$out[] = $field;
	}
	return $out;
}

/**
 * Duplicate a field group. The entry point lives on the group's edit
 * screen (a button above the builder form), NOT in the list row
 * actions — the list rows stay "編集 / 削除" only.
 */
function weblock_cf_handle_duplicate_group() {
	$group_id = isset( $_POST['group'] ) ? absint( $_POST['group'] ) : 0;
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_duplicate_' . $group_id ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$group = weblock_cf_get_group( $group_id );
	if ( ! $group ) {
		wp_die( esc_html__( 'グループが見つかりません。', 'weblock-custom-fields' ) );
	}
	$new_id = weblock_cf_save_group(
		array(
			'title'    => sprintf(
				/* translators: %s: original group title. */
				__( '%s（コピー）', 'weblock-custom-fields' ),
				$group['title']
			),
			'active'   => $group['active'],
			'fields'   => weblock_cf_regenerate_field_keys( $group['fields'] ),
			'location' => $group['location'],
			'settings' => isset( $group['settings'] ) ? $group['settings'] : array(),
		)
	);
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-edit&group=' . $new_id . '&wbcf_notice=saved' ) );
	exit;
}
add_action( 'admin_post_wbcf_duplicate_group', 'weblock_cf_handle_duplicate_group' );

/**
 * Convert fields to ACF JSON shape.
 *
 * @param array $fields Fields.
 * @return array
 */
function weblock_cf_export_fields( $fields ) {
	$out = array();
	foreach ( (array) $fields as $field ) {
		$item = array(
			'key'           => $field['key'],
			'label'         => $field['label'],
			'name'          => $field['name'],
			'type'          => $field['type'],
			'required'      => ! empty( $field['required'] ) ? 1 : 0,
			'instructions'  => $field['instructions'],
			'default_value' => $field['default'],
			'placeholder'   => $field['placeholder'],
			'choices'       => weblock_cf_parse_choices( $field['choices'] ),
		);
		if ( ! empty( $field['conditional_logic'] ) ) {
			$item['conditional_logic'] = $field['conditional_logic'];
		}
		if ( ! empty( $field['wrapper'] ) && ( ! empty( $field['wrapper']['width'] ) || '' !== $field['wrapper']['class'] || '' !== $field['wrapper']['id'] ) ) {
			$item['wrapper'] = $field['wrapper'];
		}
		if ( ! empty( $field['maxlength'] ) ) {
			$item['maxlength'] = (int) $field['maxlength'];
		}
		// Detail settings added in 0.0.12: export only non-default values.
		foreach ( array( 'prepend', 'append', 'rows', 'new_lines', 'other_choice', 'toggle_all', 'ui_style', 'ui_on_text', 'ui_off_text', 'toolbar', 'editor_tabs', 'first_day', 'enable_opacity', 'min_width', 'max_width', 'min_height', 'max_height', 'min_size', 'max_size', 'mime_types', 'preview_size', 'library', 'min_count', 'max_count', 'collapsed', 'display', 'prefix_label', 'prefix_name' ) as $extra_key ) {
			if ( isset( $field[ $extra_key ] ) && '' !== $field[ $extra_key ] && 0 !== $field[ $extra_key ] && '0' !== $field[ $extra_key ] ) {
				$item[ $extra_key ] = $field[ $extra_key ];
			}
		}
		foreach ( array( 'filters', 'elements' ) as $extra_list_key ) {
			if ( ! empty( $field[ $extra_list_key ] ) ) {
				$item[ $extra_list_key ] = $field[ $extra_list_key ];
			}
		}
		if ( isset( $field['media_upload'] ) && empty( $field['media_upload'] ) ) {
			$item['media_upload'] = 0;
		}
		if ( ! empty( $field['sub_fields'] ) ) {
			$item['sub_fields'] = weblock_cf_export_fields( $field['sub_fields'] );
		}
		if ( ! empty( $field['layouts'] ) ) {
			$item['layouts'] = array();
			foreach ( $field['layouts'] as $layout ) {
				$item['layouts'][] = array(
					'key'        => $layout['key'],
					'name'       => $layout['name'],
					'label'      => $layout['label'],
					'sub_fields' => weblock_cf_export_fields( $layout['sub_fields'] ),
				);
			}
		}
		$out[] = $item;
	}
	return $out;
}

/**
 * Read the settings page fields (beyond title/slug) from POST.
 * Missing keys fall back to the pre-0.0.9 behaviour.
 *
 * @param string $title Page title (menu_title fallback).
 * @return array
 */
function weblock_cf_read_options_page_fields( $title ) {
	$cap_custom = isset( $_POST['capability_custom'] ) ? sanitize_key( wp_unslash( $_POST['capability_custom'] ) ) : '';
	$cap        = isset( $_POST['capability'] ) ? sanitize_key( wp_unslash( $_POST['capability'] ) ) : 'manage_options';
	if ( '' !== $cap_custom ) {
		$capability = $cap_custom;
	} else {
		$capability = in_array( $cap, array( 'manage_options', 'edit_posts' ), true ) ? $cap : 'manage_options';
	}
	$menu_title = isset( $_POST['menu_title'] ) ? sanitize_text_field( wp_unslash( $_POST['menu_title'] ) ) : '';
	return array(
		'menu_title'      => '' !== $menu_title ? $menu_title : $title,
		'capability'      => $capability,
		'menu_icon'       => isset( $_POST['menu_icon'] ) && '' !== trim( (string) wp_unslash( $_POST['menu_icon'] ) ) ? sanitize_text_field( wp_unslash( $_POST['menu_icon'] ) ) : 'dashicons-admin-settings',
		'position'        => isset( $_POST['position'] ) && is_numeric( wp_unslash( $_POST['position'] ) ) ? (int) $_POST['position'] : '',
		'parent_slug'     => isset( $_POST['parent_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['parent_slug'] ) ) : '',
		'update_button'   => isset( $_POST['update_button'] ) ? sanitize_text_field( wp_unslash( $_POST['update_button'] ) ) : '',
		'updated_message' => isset( $_POST['updated_message'] ) ? sanitize_text_field( wp_unslash( $_POST['updated_message'] ) ) : '',
	);
}

/**
 * Add settings page handler.
 */
function weblock_cf_handle_add_options_page() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_add_options_page' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$slug  = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
	if ( '' === $title || '' === $slug ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings-pages&wbcf_error=' . rawurlencode( __( 'タイトルとスラッグを入力してください。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	$pages = weblock_cf_options_pages();
	foreach ( $pages as $page ) {
		if ( $page['slug'] === $slug ) {
			wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings-pages&wbcf_error=' . rawurlencode( __( 'そのスラッグは使用中です。', 'weblock-custom-fields' ) ) ) );
			exit;
		}
	}
	$pages[] = array_merge(
		array(
			'slug'  => $slug,
			'title' => $title,
		),
		weblock_cf_read_options_page_fields( $title )
	);
	update_option( 'wbcf_options_pages', $pages );
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings-pages&wbcf_notice=saved' ) );
	exit;
}
add_action( 'admin_post_wbcf_add_options_page', 'weblock_cf_handle_add_options_page' );

/**
 * Update settings page handler (title / capability; the slug is the
 * storage and location key, so it cannot be changed).
 */
function weblock_cf_handle_update_options_page() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_update_options_page' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$original = isset( $_POST['original_slug'] ) ? sanitize_title( wp_unslash( $_POST['original_slug'] ) ) : '';
	$title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	if ( '' === $title ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings-pages&wbcf_error=' . rawurlencode( __( 'タイトルを入力してください。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	$fields = weblock_cf_read_options_page_fields( $title );
	$pages  = weblock_cf_options_pages();
	$found  = false;
	foreach ( $pages as $i => $page ) {
		if ( $page['slug'] === $original ) {
			$pages[ $i ]['title'] = $title;
			foreach ( $fields as $field_key => $field_value ) {
				$pages[ $i ][ $field_key ] = $field_value;
			}
			$found = true;
		}
	}
	if ( ! $found ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings-pages&wbcf_error=' . rawurlencode( __( '設定ページが見つかりません。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	update_option( 'wbcf_options_pages', $pages );
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings-pages&wbcf_notice=saved' ) );
	exit;
}
add_action( 'admin_post_wbcf_update_options_page', 'weblock_cf_handle_update_options_page' );

/**
 * Delete settings page handler.
 */
function weblock_cf_handle_delete_options_page() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_delete_options_page' ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$slug  = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : '';
	$pages = array_values(
		array_filter(
			weblock_cf_options_pages(),
			function ( $page ) use ( $slug ) {
				return $page['slug'] !== $slug;
			}
		)
	);
	update_option( 'wbcf_options_pages', $pages );
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-settings-pages&wbcf_notice=deleted' ) );
	exit;
}
add_action( 'admin_post_wbcf_delete_options_page', 'weblock_cf_handle_delete_options_page' );

/**
 * Render an options page (assigned groups' fields).
 */
function weblock_cf_options_page_render() {
	if ( ! weblock_cf_setting( 'settings_pages_ui' ) ) {
		return;
	}
	$screen_slug = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$slug        = preg_replace( '/^wbcf-/', '', $screen_slug );
	$page        = null;
	foreach ( weblock_cf_options_pages() as $candidate ) {
		if ( $candidate['slug'] === $slug ) {
			$page = $candidate;
			break;
		}
	}
	if ( ! $page || ! current_user_can( $page['capability'] ) ) {
		return;
	}
	$groups = weblock_cf_groups_for_context( array( 'options_page' => $slug ) );
	?>
	<div class="wrap wbcf-admin wb-ui">
		<?php weblock_cf_admin_header( '', $page['title'] ); ?>
		<?php weblock_cf_notice(); ?>
		<?php if ( isset( $_GET['wbcf_updated'] ) && ! empty( $page['updated_message'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $page['updated_message'] ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! $groups ) : ?>
			<div class="wb-ui-empty"><?php esc_html_e( 'この設定ページに割り当てられたフィールドグループがありません。フィールドグループの表示条件で「設定ページ」を指定してください。', 'weblock-custom-fields' ); ?></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wbcf_save_options_' . $slug ); ?>
			<input type="hidden" name="action" value="wbcf_save_options">
			<input type="hidden" name="options_slug" value="<?php echo esc_attr( $slug ); ?>">
			<?php foreach ( $groups as $group ) : ?>
				<div class="wbcf-options-group wb-ui-card">
					<h2 class="wb-ui-card__title"><?php echo esc_html( $group['title'] ); ?></h2>
					<input type="hidden" name="wbcf_groups[]" value="<?php echo esc_attr( $group['ID'] ); ?>">
					<?php
					$values = array();
					foreach ( $group['fields'] as $field ) {
						$values[ $field['name'] ] = weblock_cf_raw_value( $field['name'], 'option' );
					}
					weblock_cf_render_tabs_nav( $group['fields'] );
					weblock_cf_render_fields( $group['fields'], $values, 'wbcf_' . $group['ID'], isset( $group['settings'] ) ? $group['settings'] : null );
					?>
				</div>
			<?php endforeach; ?>
			<?php if ( $groups ) : ?>
				<div class="wb-ui-footer-actions"><?php submit_button( ! empty( $page['update_button'] ) ? $page['update_button'] : __( '保存', 'weblock-custom-fields' ), 'primary', 'submit', false ); ?></div>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

/**
 * Save options page values.
 */
function weblock_cf_handle_save_options() {
	$slug = isset( $_POST['options_slug'] ) ? sanitize_title( wp_unslash( $_POST['options_slug'] ) ) : '';
	$page = null;
	foreach ( weblock_cf_options_pages() as $candidate ) {
		if ( $candidate['slug'] === $slug ) {
			$page = $candidate;
			break;
		}
	}
	if ( ! $page || ! current_user_can( $page['capability'] ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_save_options_' . $slug ) ) {
		wp_die( esc_html__( '権限がありません。', 'weblock-custom-fields' ) );
	}
	$group_ids  = isset( $_POST['wbcf_groups'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['wbcf_groups'] ) ) : array();
	$all_errors = array();
	foreach ( $group_ids as $group_id ) {
		$group = weblock_cf_get_group( $group_id );
		if ( ! $group ) {
			continue;
		}
		$submitted = isset( $_POST[ 'wbcf_' . $group_id ] ) && is_array( $_POST[ 'wbcf_' . $group_id ] )
			? wp_unslash( $_POST[ 'wbcf_' . $group_id ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
			: array();
		$clean = array();
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			$raw = isset( $submitted[ $field['name'] ] ) ? $submitted[ $field['name'] ] : null;
			$clean[ $field['name'] ] = weblock_cf_sanitize_value( $field, $raw );
		}
		// Validation (0.0.10): invalid fields keep their previous value.
		$all_errors = array_merge( $all_errors, weblock_cf_validate_fields( $group['fields'], $clean ) );
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
				continue;
			}
			if ( '' !== weblock_cf_validate_value( $field, $clean[ $field['name'] ] ) ) {
				continue;
			}
			weblock_cf_store_value( $field, $clean[ $field['name'] ], 'option' );
		}
	}
	if ( $all_errors ) {
		wp_safe_redirect( admin_url( 'admin.php?page=wbcf-' . $slug . '&wbcf_error=' . rawurlencode( implode( ' ', $all_errors ) . __( 'エラーがあったフィールドは保存されませんでした。', 'weblock-custom-fields' ) ) ) );
		exit;
	}
	if ( ! empty( $page['updated_message'] ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=wbcf-' . $slug . '&wbcf_updated=1' ) );
	} else {
		wp_safe_redirect( admin_url( 'admin.php?page=wbcf-' . $slug . '&wbcf_notice=saved' ) );
	}
	exit;
}
add_action( 'admin_post_wbcf_save_options', 'weblock_cf_handle_save_options' );

/**
 * Unified admin menu: keep only the top-level sidebar entry;
 * page navigation happens through the header tabs.
 */
function weblock_cf_hide_submenus() {
	remove_submenu_page( 'weblock-cf', 'weblock-cf' );
	remove_submenu_page( 'weblock-cf', 'weblock-cf-edit' );
	remove_submenu_page( 'weblock-cf', 'weblock-cf-post-types' );
	remove_submenu_page( 'weblock-cf', 'weblock-cf-taxonomies' );
	remove_submenu_page( 'weblock-cf', 'weblock-cf-settings-pages' );
	remove_submenu_page( 'weblock-cf', 'weblock-cf-import' );
}
add_action( 'admin_menu', 'weblock_cf_hide_submenus', 999 );
