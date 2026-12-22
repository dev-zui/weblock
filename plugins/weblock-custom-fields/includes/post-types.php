<?php
/**
 * Custom post types and taxonomies builder (ACF Pro parity).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function weblock_cf_post_types() {
	$types = get_option( 'wbcf_post_types', array() );
	return is_array( $types ) ? $types : array();
}
function weblock_cf_taxonomies() {
	$taxes = get_option( 'wbcf_taxonomies', array() );
	return is_array( $taxes ) ? $taxes : array();
}

function weblock_cf_register_custom_types() {
	if ( ! weblock_cf_setting( 'types_ui' ) ) { return; }
	foreach ( weblock_cf_post_types() as $type ) {
		if ( empty( $type['slug'] ) || post_type_exists( $type['slug'] ) ) { continue; }
		$label = $type['label'] ? $type['label'] : $type['slug'];
		$singular = ! empty( $type['singular'] ) ? $type['singular'] : $label;
		register_post_type( $type['slug'], array(
			'labels' => array(
				'name' => $label, 'singular_name' => $singular,
				'add_new' => '新規追加', 'add_new_item' => $singular . 'を追加',
				'edit_item' => $singular . 'を編集', 'view_item' => $singular . 'を表示',
				'search_items' => $label . 'を検索', 'not_found' => $label . 'が見つかりません',
				'all_items' => $label . '一覧', 'menu_name' => $label,
			),
			'public' => ! empty( $type['public'] ),
			'publicly_queryable' => ! empty( $type['public'] ),
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_rest' => ! empty( $type['show_in_rest'] ),
			'has_archive' => ! empty( $type['has_archive'] ) ? ( ! empty( $type['archive_slug'] ) ? $type['archive_slug'] : true ) : false,
			'hierarchical' => ! empty( $type['hierarchical'] ),
			'menu_icon' => ! empty( $type['menu_icon'] ) ? $type['menu_icon'] : 'dashicons-admin-post',
			'supports' => ! empty( $type['supports'] ) && is_array( $type['supports'] ) ? $type['supports'] : array( 'title', 'editor', 'thumbnail' ),
			'rewrite' => ! empty( $type['rewrite_slug'] ) ? array( 'slug' => $type['rewrite_slug'] ) : true,
			'capability_type' => 'post',
		) );
	}
	foreach ( weblock_cf_taxonomies() as $tax ) {
		if ( empty( $tax['slug'] ) || taxonomy_exists( $tax['slug'] ) ) { continue; }
		$label = $tax['label'] ? $tax['label'] : $tax['slug'];
		$objects = ! empty( $tax['object_types'] ) && is_array( $tax['object_types'] ) ? $tax['object_types'] : array( 'post' );
		register_taxonomy( $tax['slug'], $objects, array(
			'labels' => array(
				'name' => $label, 'singular_name' => $label,
				'search_items' => $label . 'を検索', 'all_items' => $label . '一覧',
				'edit_item' => $label . 'を編集', 'add_new_item' => $label . 'を追加',
				'menu_name' => $label,
			),
			'public' => ! empty( $tax['public'] ),
			'hierarchical' => ! empty( $tax['hierarchical'] ),
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_rest' => ! empty( $tax['show_in_rest'] ),
			'rewrite' => ! empty( $tax['rewrite_slug'] ) ? array( 'slug' => $tax['rewrite_slug'] ) : true,
		) );
	}
}
add_action( 'init', 'weblock_cf_register_custom_types' );

function weblock_cf_types_admin_menu() {
	if ( ! weblock_cf_setting( 'types_ui' ) ) { return; }
	add_submenu_page( 'weblock-cf', 'カスタム投稿タイプ', 'カスタム投稿タイプ', 'manage_options', 'weblock-cf-post-types', 'weblock_cf_post_types_page' );
	add_submenu_page( 'weblock-cf', 'タクソノミー', 'タクソノミー', 'manage_options', 'weblock-cf-taxonomies', 'weblock_cf_taxonomies_page' );
	// Create/edit views live on their own pages (same pattern as the field group builder):
	// the list pages only link here via the "新規追加" button and the row edit links.
	// An empty parent slug registers them as hidden pages (no menu entry of their own).
	add_submenu_page( '', '投稿タイプを作成・編集', '投稿タイプを作成・編集', 'manage_options', 'weblock-cf-post-type-edit', 'weblock_cf_post_type_edit_page' );
	add_submenu_page( '', 'タクソノミーを作成・編集', 'タクソノミーを作成・編集', 'manage_options', 'weblock-cf-taxonomy-edit', 'weblock_cf_taxonomy_edit_page' );
}
add_action( 'admin_menu', 'weblock_cf_types_admin_menu' );

function weblock_cf_post_types_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$types = weblock_cf_post_types();
	?>
	<div class="wrap wbcf-wrap wb-ui">
		<?php weblock_cf_admin_header( 'post-types', 'カスタム投稿タイプ', 'お知らせやマニュアルなど、用途に合わせた投稿の種類を作成できます。', array( 'label' => '＋ 新規追加', 'url' => admin_url( 'admin.php?page=weblock-cf-post-type-edit' ), 'primary' => true ) ); ?>
		<?php weblock_cf_notice(); ?>
		<div class="wb-ui-card">
		<table class="wb-ui-table">
			<thead><tr><th>ラベル</th><th>スラッグ</th><th>アーカイブ</th><th></th></tr></thead><tbody>
			<?php if ( ! $types ) : ?><tr><td colspan="4" class="wb-ui-empty">まだありません。「新規追加」から作成してください。</td></tr><?php endif; ?>
			<?php foreach ( $types as $t ) : ?>
			<tr><td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-cf-post-type-edit&edit=' . $t['slug'] ) ); ?>"><?php echo esc_html( $t['label'] ); ?></a></strong></td><td><code><?php echo esc_html( $t['slug'] ); ?></code></td>
			<td><?php echo ! empty( $t['has_archive'] ) ? esc_html( '/' . ( ! empty( $t['archive_slug'] ) ? $t['archive_slug'] : $t['slug'] ) . '/' ) : 'なし'; ?></td>
			<td><span class="wb-ui-actions"><a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-cf-post-type-edit&edit=' . $t['slug'] ) ); ?>">編集</a>
			<a class="is-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_delete_post_type&slug=' . $t['slug'] ), 'wbcf_delete_post_type' ) ); ?>" onclick="return confirm('削除しますか？投稿データは残ります。');">削除</a></span></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		</div>
	</div>
	<?php
}

function weblock_cf_post_type_edit_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$types = weblock_cf_post_types();
	$edit_slug = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore
	$edit = array( 'slug' => '', 'label' => '', 'singular' => '', 'public' => 1, 'has_archive' => 1, 'archive_slug' => '', 'rewrite_slug' => '', 'menu_icon' => 'dashicons-admin-post', 'hierarchical' => 0, 'show_in_rest' => 1, 'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions' ) );
	$found = false;
	foreach ( $types as $t ) { if ( $t['slug'] === $edit_slug ) { $edit = array_merge( $edit, $t ); $found = true; } }
	if ( $edit_slug && ! $found ) {
		echo '<div class="wrap"><p>投稿タイプが見つかりません。</p></div>';
		return;
	}
	$supports_all = array( 'title' => 'タイトル', 'editor' => 'エディター', 'thumbnail' => 'アイキャッチ画像', 'excerpt' => '抜粋', 'author' => '作成者', 'comments' => 'コメント', 'revisions' => 'リビジョン', 'page-attributes' => 'ページ属性（順序）', 'custom-fields' => 'カスタムフィールド' );
	?>
	<div class="wrap wbcf-wrap wb-ui">
		<?php weblock_cf_admin_header( 'post-types', $edit_slug ? '投稿タイプを編集' : '投稿タイプを追加', 'お知らせやマニュアルなど、用途に合わせた投稿の種類を作成できます。', array( 'label' => '一覧へ戻る', 'url' => admin_url( 'admin.php?page=weblock-cf-post-types' ) ) ); ?>
		<?php weblock_cf_notice(); ?>
		<div class="wb-ui-card">
		<div class="wb-ui-card__head"><h2 class="wb-ui-card__title"><?php echo $edit_slug ? '投稿タイプを編集' : '投稿タイプを追加'; ?></h2></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbcf-form">
			<?php wp_nonce_field( 'wbcf_save_post_type' ); ?>
			<input type="hidden" name="action" value="wbcf_save_post_type">
			<input type="hidden" name="original_slug" value="<?php echo esc_attr( $edit_slug ); ?>">
			<table class="form-table">
				<tr><th>ラベル（複数形）*</th><td><input name="label" required value="<?php echo esc_attr( $edit['label'] ); ?>" placeholder="例: マニュアル"></td></tr>
				<tr><th>単数形ラベル</th><td><input name="singular" value="<?php echo esc_attr( $edit['singular'] ); ?>" placeholder="空ならラベルと同じ"></td></tr>
				<tr><th>投稿タイプキー（スラッグ）*</th><td><input name="slug" required pattern="[a-z0-9_-]+" maxlength="20" value="<?php echo esc_attr( $edit['slug'] ); ?>" placeholder="例: manual"><p class="description">英小文字・数字・ハイフン・アンダースコア、20文字まで</p></td></tr>
				<tr><th>公開</th><td><label class="wb-ui-toggle"><input type="checkbox" name="public" value="1" <?php checked( ! empty( $edit['public'] ) ); ?>> <span>公開する</span></label></td></tr>
				<tr><th>アーカイブ</th><td><label class="wb-ui-toggle"><input type="checkbox" name="has_archive" value="1" <?php checked( ! empty( $edit['has_archive'] ) ); ?>> <span>アーカイブページを持つ</span></label>
				<input name="archive_slug" value="<?php echo esc_attr( $edit['archive_slug'] ); ?>" placeholder="アーカイブスラッグ（空なら投稿タイプキー）"></td></tr>
				<tr><th>URLスラッグ</th><td><input name="rewrite_slug" value="<?php echo esc_attr( $edit['rewrite_slug'] ); ?>" placeholder="空なら投稿タイプキー"></td></tr>
				<tr><th>階層</th><td><label class="wb-ui-toggle"><input type="checkbox" name="hierarchical" value="1" <?php checked( ! empty( $edit['hierarchical'] ) ); ?>> <span>階層あり（固定ページ型）</span></label></td></tr>
				<tr><th>REST API</th><td><label class="wb-ui-toggle"><input type="checkbox" name="show_in_rest" value="1" <?php checked( ! empty( $edit['show_in_rest'] ) ); ?>> <span>ブロックエディタ・REST APIで使う</span></label></td></tr>
				<tr><th>メニューアイコン</th><td><input name="menu_icon" value="<?php echo esc_attr( $edit['menu_icon'] ); ?>" placeholder="dashicons-admin-post"><p class="description">Dashicons名。例: dashicons-book</p></td></tr>
				<tr><th>サポート<p class="wb-ui-desc-text">編集画面で使う機能を選んでください。コメントをオンにすると、記事ごとにコメントの許可／不許可を切り替えられます。</p></th><td><div class="wb-ui-chips"><?php foreach ( $supports_all as $key => $name ) : ?>
					<label class="wb-ui-chip"><input type="checkbox" name="supports[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $edit['supports'], true ) ); ?>> <?php echo esc_html( $name ); ?></label>
				<?php endforeach; ?></div></td></tr>
			</table>
			<div class="wb-ui-footer-actions"><?php submit_button( $edit_slug ? '更新する' : '投稿タイプを作成', 'primary', 'submit', false ); ?></div>
		</form>
		</div>
	</div>
	<?php
}

function weblock_cf_handle_save_post_type() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_save_post_type' ) ) { wp_die( '権限がありません' ); }
	$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
	$original = isset( $_POST['original_slug'] ) ? sanitize_key( wp_unslash( $_POST['original_slug'] ) ) : '';
	$types = weblock_cf_post_types();
	$reserved = array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wb_field_group' );
	if ( '' === $slug || in_array( $slug, $reserved, true ) || ( $slug !== $original && post_type_exists( $slug ) ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-post-types&wbcf_error=' . rawurlencode( 'そのスラッグは使えません' ) ) ); exit;
	}
	$supports = isset( $_POST['supports'] ) && is_array( $_POST['supports'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['supports'] ) ) : array( 'title' ); // phpcs:ignore
	$item = array(
		'slug' => $slug,
		'label' => isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : $slug,
		'singular' => isset( $_POST['singular'] ) ? sanitize_text_field( wp_unslash( $_POST['singular'] ) ) : '',
		'public' => ! empty( $_POST['public'] ) ? 1 : 0,
		'has_archive' => ! empty( $_POST['has_archive'] ) ? 1 : 0,
		'archive_slug' => isset( $_POST['archive_slug'] ) ? sanitize_title( wp_unslash( $_POST['archive_slug'] ) ) : '',
		'rewrite_slug' => isset( $_POST['rewrite_slug'] ) ? sanitize_title( wp_unslash( $_POST['rewrite_slug'] ) ) : '',
		'hierarchical' => ! empty( $_POST['hierarchical'] ) ? 1 : 0,
		'show_in_rest' => ! empty( $_POST['show_in_rest'] ) ? 1 : 0,
		'menu_icon' => isset( $_POST['menu_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['menu_icon'] ) ) : 'dashicons-admin-post',
		'supports' => $supports,
	);
	$found = false;
	foreach ( $types as $i => $t ) { if ( $t['slug'] === $original ) { $types[ $i ] = $item; $found = true; } }
	if ( ! $found ) { $types[] = $item; }
	update_option( 'wbcf_post_types', array_values( $types ) );
	flush_rewrite_rules();
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-post-types&wbcf_notice=saved' ) ); exit;
}
add_action( 'admin_post_wbcf_save_post_type', 'weblock_cf_handle_save_post_type' );

function weblock_cf_handle_delete_post_type() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_delete_post_type' ) ) { wp_die( '権限がありません' ); }
	$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
	$types = array_filter( weblock_cf_post_types(), function ( $t ) use ( $slug ) { return $t['slug'] !== $slug; } );
	update_option( 'wbcf_post_types', array_values( $types ) );
	flush_rewrite_rules();
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-post-types&wbcf_notice=deleted' ) ); exit;
}
add_action( 'admin_post_wbcf_delete_post_type', 'weblock_cf_handle_delete_post_type' );

function weblock_cf_taxonomies_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$taxes = weblock_cf_taxonomies();
	?>
	<div class="wrap wbcf-wrap wb-ui">
		<?php weblock_cf_admin_header( 'taxonomies', 'タクソノミー', 'カテゴリやタグのような分類を作成できます。', array( 'label' => '＋ 新規追加', 'url' => admin_url( 'admin.php?page=weblock-cf-taxonomy-edit' ), 'primary' => true ) ); ?>
		<?php weblock_cf_notice(); ?>
		<div class="wb-ui-card">
		<table class="wb-ui-table">
			<thead><tr><th>ラベル</th><th>スラッグ</th><th>対象</th><th></th></tr></thead><tbody>
			<?php if ( ! $taxes ) : ?><tr><td colspan="4" class="wb-ui-empty">まだありません。「新規追加」から作成してください。</td></tr><?php endif; ?>
			<?php foreach ( $taxes as $t ) : ?>
			<tr><td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-cf-taxonomy-edit&edit=' . $t['slug'] ) ); ?>"><?php echo esc_html( $t['label'] ); ?></a></strong></td><td><code><?php echo esc_html( $t['slug'] ); ?></code></td>
			<td><?php echo esc_html( implode( ', ', (array) $t['object_types'] ) ); ?></td>
			<td><span class="wb-ui-actions"><a href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-cf-taxonomy-edit&edit=' . $t['slug'] ) ); ?>">編集</a>
			<a class="is-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbcf_delete_taxonomy&slug=' . $t['slug'] ), 'wbcf_delete_taxonomy' ) ); ?>" onclick="return confirm('削除しますか？');">削除</a></span></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		</div>
	</div>
	<?php
}

function weblock_cf_taxonomy_edit_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$taxes = weblock_cf_taxonomies();
	$edit_slug = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore
	$edit = array( 'slug' => '', 'label' => '', 'object_types' => array( 'post' ), 'public' => 1, 'hierarchical' => 1, 'show_in_rest' => 1, 'rewrite_slug' => '' );
	$found = false;
	foreach ( $taxes as $t ) { if ( $t['slug'] === $edit_slug ) { $edit = array_merge( $edit, $t ); $found = true; } }
	if ( $edit_slug && ! $found ) {
		echo '<div class="wrap"><p>タクソノミーが見つかりません。</p></div>';
		return;
	}
	$objects = get_post_types( array( 'show_ui' => true ), 'objects' );
	?>
	<div class="wrap wbcf-wrap wb-ui">
		<?php weblock_cf_admin_header( 'taxonomies', $edit_slug ? 'タクソノミーを編集' : 'タクソノミーを追加', 'カテゴリやタグのような分類を作成できます。', array( 'label' => '一覧へ戻る', 'url' => admin_url( 'admin.php?page=weblock-cf-taxonomies' ) ) ); ?>
		<?php weblock_cf_notice(); ?>
		<div class="wb-ui-card">
		<div class="wb-ui-card__head"><h2 class="wb-ui-card__title"><?php echo $edit_slug ? 'タクソノミーを編集' : 'タクソノミーを追加'; ?></h2></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbcf-form">
			<?php wp_nonce_field( 'wbcf_save_taxonomy' ); ?>
			<input type="hidden" name="action" value="wbcf_save_taxonomy">
			<input type="hidden" name="original_slug" value="<?php echo esc_attr( $edit_slug ); ?>">
			<table class="form-table">
				<tr><th>ラベル*</th><td><input name="label" required value="<?php echo esc_attr( $edit['label'] ); ?>" placeholder="例: マニュアルカテゴリ"></td></tr>
				<tr><th>タクソノミーキー*</th><td><input name="slug" required pattern="[a-z0-9_-]+" maxlength="32" value="<?php echo esc_attr( $edit['slug'] ); ?>" placeholder="例: manual_category"></td></tr>
				<tr><th>対象の投稿タイプ</th><td><div class="wb-ui-chips"><?php foreach ( $objects as $obj ) : if ( 'wb_field_group' === $obj->name ) { continue; } ?>
					<label class="wb-ui-chip"><input type="checkbox" name="object_types[]" value="<?php echo esc_attr( $obj->name ); ?>" <?php checked( in_array( $obj->name, (array) $edit['object_types'], true ) ); ?>> <?php echo esc_html( $obj->labels->name ); ?> (<?php echo esc_html( $obj->name ); ?>)</label>
				<?php endforeach; ?></div></td></tr>
				<tr><th>階層</th><td><label class="wb-ui-toggle"><input type="checkbox" name="hierarchical" value="1" <?php checked( ! empty( $edit['hierarchical'] ) ); ?>> <span>階層あり（カテゴリ型）</span></label></td></tr>
				<tr><th>公開</th><td><label class="wb-ui-toggle"><input type="checkbox" name="public" value="1" <?php checked( ! empty( $edit['public'] ) ); ?>> <span>公開する</span></label></td></tr>
				<tr><th>REST API</th><td><label class="wb-ui-toggle"><input type="checkbox" name="show_in_rest" value="1" <?php checked( ! empty( $edit['show_in_rest'] ) ); ?>> <span>ブロックエディタ・REST APIで使う</span></label></td></tr>
				<tr><th>URLスラッグ</th><td><input name="rewrite_slug" value="<?php echo esc_attr( $edit['rewrite_slug'] ); ?>" placeholder="空ならタクソノミーキー"></td></tr>
			</table>
			<div class="wb-ui-footer-actions"><?php submit_button( $edit_slug ? '更新する' : 'タクソノミーを作成', 'primary', 'submit', false ); ?></div>
		</form>
		</div>
	</div>
	<?php
}

function weblock_cf_handle_save_taxonomy() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wbcf_save_taxonomy' ) ) { wp_die( '権限がありません' ); }
	$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
	$original = isset( $_POST['original_slug'] ) ? sanitize_key( wp_unslash( $_POST['original_slug'] ) ) : '';
	if ( '' === $slug || ( $slug !== $original && taxonomy_exists( $slug ) ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-taxonomies&wbcf_error=' . rawurlencode( 'そのスラッグは使えません' ) ) ); exit;
	}
	$objects = isset( $_POST['object_types'] ) && is_array( $_POST['object_types'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['object_types'] ) ) : array( 'post' ); // phpcs:ignore
	$item = array(
		'slug' => $slug,
		'label' => isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : $slug,
		'object_types' => $objects,
		'public' => ! empty( $_POST['public'] ) ? 1 : 0,
		'hierarchical' => ! empty( $_POST['hierarchical'] ) ? 1 : 0,
		'show_in_rest' => ! empty( $_POST['show_in_rest'] ) ? 1 : 0,
		'rewrite_slug' => isset( $_POST['rewrite_slug'] ) ? sanitize_title( wp_unslash( $_POST['rewrite_slug'] ) ) : '',
	);
	$taxes = weblock_cf_taxonomies(); $found = false;
	foreach ( $taxes as $i => $t ) { if ( $t['slug'] === $original ) { $taxes[ $i ] = $item; $found = true; } }
	if ( ! $found ) { $taxes[] = $item; }
	update_option( 'wbcf_taxonomies', array_values( $taxes ) );
	flush_rewrite_rules();
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-taxonomies&wbcf_notice=saved' ) ); exit;
}
add_action( 'admin_post_wbcf_save_taxonomy', 'weblock_cf_handle_save_taxonomy' );

function weblock_cf_handle_delete_taxonomy() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wbcf_delete_taxonomy' ) ) { wp_die( '権限がありません' ); }
	$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
	$taxes = array_filter( weblock_cf_taxonomies(), function ( $t ) use ( $slug ) { return $t['slug'] !== $slug; } );
	update_option( 'wbcf_taxonomies', array_values( $taxes ) );
	flush_rewrite_rules();
	wp_safe_redirect( admin_url( 'admin.php?page=weblock-cf-taxonomies&wbcf_notice=deleted' ) ); exit;
}
add_action( 'admin_post_wbcf_delete_taxonomy', 'weblock_cf_handle_delete_taxonomy' );
