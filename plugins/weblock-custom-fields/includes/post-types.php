<?php
/**
 * Custom post types and taxonomies builder (ACF Pro parity).
 *
 * 0.0.9: full registration settings (labels, visibility, URLs,
 * permissions, REST) plus a Dashicons picker. Every new key is
 * optional: entries saved before 0.0.9 simply lack the keys and the
 * registration code falls back to the exact pre-0.0.9 behaviour.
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

/**
 * Tri-state stored value: '' (or missing) = "not set", '1' / '0'.
 *
 * @param array  $entry Stored entry.
 * @param string $key   Key name.
 * @return bool|null Null when unset.
 */
function weblock_cf_tri_value( $entry, $key ) {
	if ( ! isset( $entry[ $key ] ) || '' === $entry[ $key ] ) {
		return null;
	}
	return '1' === (string) $entry[ $key ];
}

/**
 * Render a tri-state select (デフォルト / 有効 / 無効).
 *
 * @param string $name    Input name.
 * @param string $current Current stored value ('', '1' or '0').
 */
function weblock_cf_tri_select( $name, $current ) {
	$current = isset( $current ) ? (string) $current : '';
	?>
	<select name="<?php echo esc_attr( $name ); ?>">
		<option value="" <?php selected( $current, '' ); ?>>デフォルト</option>
		<option value="1" <?php selected( $current, '1' ); ?>>有効</option>
		<option value="0" <?php selected( $current, '0' ); ?>>無効</option>
	</select>
	<?php
}

/**
 * Sanitise a tri-state POST value.
 *
 * @param string $key POST key.
 * @return string '', '1' or '0'.
 */
function weblock_cf_post_tri( $key ) {
	$value = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	return in_array( $value, array( '1', '0' ), true ) ? $value : '';
}

/**
 * Sanitise a labels sub-array from POST against a whitelist of keys.
 * Only non-empty values are stored, so empty fields keep the
 * auto-generated wording.
 *
 * @param string   $key  POST key ('labels').
 * @param string[] $keys Allowed label keys.
 * @return array
 */
function weblock_cf_sanitize_labels( $key, $keys ) {
	$out = array();
	$raw = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	foreach ( $keys as $label_key ) {
		if ( isset( $raw[ $label_key ] ) && '' !== trim( (string) $raw[ $label_key ] ) ) {
			$out[ $label_key ] = sanitize_text_field( $raw[ $label_key ] );
		}
	}
	return $out;
}

/**
 * Post type label keys (ACF / WordPress `labels` parity) with the
 * Japanese caption used in the edit form.
 *
 * @return array<string,string>
 */
function weblock_cf_post_type_label_keys() {
	return array(
		'name'                     => '名前（複数形）',
		'singular_name'            => '名前（単数形）',
		'menu_name'                => 'メニュー名',
		'add_new'                  => '新規追加',
		'add_new_item'             => '新規追加（項目）',
		'edit_item'                => '編集',
		'new_item'                 => '新規（項目）',
		'view_item'                => '表示',
		'view_items'               => '表示（一覧）',
		'search_items'             => '検索',
		'not_found'                => '見つかりません',
		'not_found_in_trash'       => 'ゴミ箱に見つかりません',
		'parent_item_colon'        => '親項目',
		'all_items'                => '一覧',
		'archives'                 => 'アーカイブ',
		'insert_into_item'         => '項目へ挿入',
		'uploaded_to_this_item'    => 'この項目へアップロード',
		'featured_image'           => 'アイキャッチ画像',
		'set_featured_image'       => 'アイキャッチ画像を設定',
		'remove_featured_image'    => 'アイキャッチ画像を削除',
		'use_featured_image'       => 'アイキャッチ画像として使う',
		'filter_items_list'        => '一覧を絞り込む',
		'items_list_navigation'    => '一覧ナビゲーション',
		'items_list'               => '一覧',
		'item_published'           => '公開しました',
		'item_published_privately' => '非公開で公開しました',
		'item_reverted_to_draft'   => '下書きに戻しました',
		'item_scheduled'           => '予約投稿しました',
		'item_updated'             => '更新しました',
	);
}

/**
 * Auto-generated post type labels (the pre-0.0.9 set). Stored label
 * overrides are merged on top by the caller.
 *
 * @param string $label    Plural label.
 * @param string $singular Singular label.
 * @return array
 */
function weblock_cf_post_type_label_defaults( $label, $singular ) {
	return array(
		'name'          => $label,
		'singular_name' => $singular,
		'add_new'       => '新規追加',
		'add_new_item'  => $singular . 'を追加',
		'edit_item'     => $singular . 'を編集',
		'view_item'     => $singular . 'を表示',
		'search_items'  => $label . 'を検索',
		'not_found'     => $label . 'が見つかりません',
		'all_items'     => $label . '一覧',
		'menu_name'     => $label,
	);
}

/**
 * Taxonomy label keys with the Japanese caption used in the form.
 *
 * @return array<string,string>
 */
function weblock_cf_taxonomy_label_keys() {
	return array(
		'name'                       => '名前（複数形）',
		'singular_name'              => '名前（単数形）',
		'menu_name'                  => 'メニュー名',
		'search_items'               => '検索',
		'popular_items'              => 'よく使う項目',
		'all_items'                  => '一覧',
		'parent_item'                => '親項目',
		'parent_item_colon'          => '親項目（コロン付き）',
		'edit_item'                  => '編集',
		'view_item'                  => '表示',
		'update_item'                => '更新',
		'add_new_item'               => '新規追加',
		'new_item_name'              => '新規項目名',
		'separate_items_with_commas' => 'カンマで区切る案内',
		'add_or_remove_items'        => '追加・削除の案内',
		'choose_from_most_used'      => 'よく使うものから選ぶ',
		'not_found'                  => '見つかりません',
		'no_terms'                   => '項目がありません',
		'items_list_navigation'      => '一覧ナビゲーション',
		'items_list'                 => '一覧',
		'most_used'                  => 'よく使う',
		'back_to_items'              => '項目へ戻る',
	);
}

/**
 * Auto-generated taxonomy labels (the pre-0.0.9 set).
 *
 * @param string $label    Plural label.
 * @param string $singular Singular label.
 * @return array
 */
function weblock_cf_taxonomy_label_defaults( $label, $singular ) {
	return array(
		'name'          => $label,
		'singular_name' => $singular,
		'search_items'  => $label . 'を検索',
		'all_items'     => $label . '一覧',
		'edit_item'     => $label . 'を編集',
		'add_new_item'  => $label . 'を追加',
		'menu_name'     => $label,
	);
}

/**
 * Build a rewrite argument from the stored slug / advanced flags.
 * Returns true (WordPress default) when nothing was customised,
 * which matches the pre-0.0.9 behaviour exactly.
 *
 * @param array  $entry     Stored entry.
 * @param string $slug_key  Key holding the custom rewrite slug.
 * @param bool   $with_hier Whether a hierarchical flag exists.
 * @return bool|array
 */
function weblock_cf_build_rewrite( $entry, $slug_key, $with_hier ) {
	$slug     = ! empty( $entry[ $slug_key ] ) ? $entry[ $slug_key ] : '';
	$advanced = array();
	foreach ( array( 'rewrite_with_front', 'rewrite_feeds', 'rewrite_pages' ) as $flag ) {
		$value = weblock_cf_tri_value( $entry, $flag );
		if ( null !== $value ) {
			$advanced[ str_replace( 'rewrite_', '', $flag ) ] = $value;
		}
	}
	if ( $with_hier ) {
		$value = weblock_cf_tri_value( $entry, 'rewrite_hierarchical' );
		if ( null !== $value ) {
			$advanced['hierarchical'] = $value;
		}
	}
	if ( '' === $slug && ! $advanced ) {
		return true;
	}
	$rewrite = array();
	if ( '' !== $slug ) {
		$rewrite['slug'] = $slug;
	}
	return array_merge( $rewrite, $advanced );
}

/**
 * Resolve a query_var argument: custom string wins, then the
 * tri-state, then null (argument omitted = WordPress default).
 *
 * @param array $entry Stored entry.
 * @return bool|string|null
 */
function weblock_cf_build_query_var( $entry ) {
	if ( ! empty( $entry['query_var_custom'] ) ) {
		return $entry['query_var_custom'];
	}
	return weblock_cf_tri_value( $entry, 'query_var' );
}

function weblock_cf_register_custom_types() {
	if ( ! weblock_cf_setting( 'types_ui' ) ) { return; }
	foreach ( weblock_cf_post_types() as $type ) {
		if ( empty( $type['slug'] ) || post_type_exists( $type['slug'] ) ) { continue; }
		$label = $type['label'] ? $type['label'] : $type['slug'];
		$singular = ! empty( $type['singular'] ) ? $type['singular'] : $label;
		$labels = weblock_cf_post_type_label_defaults( $label, $singular );
		if ( ! empty( $type['labels'] ) && is_array( $type['labels'] ) ) {
			$labels = array_merge( $labels, array_intersect_key( $type['labels'], weblock_cf_post_type_label_keys() ) );
		}
		$args = array(
			'labels' => $labels,
			'public' => ! empty( $type['public'] ),
			'publicly_queryable' => ! empty( $type['public'] ),
			'show_ui' => true,
			'show_in_rest' => ! empty( $type['show_in_rest'] ),
			'has_archive' => ! empty( $type['has_archive'] ) ? ( ! empty( $type['archive_slug'] ) ? $type['archive_slug'] : true ) : false,
			'hierarchical' => ! empty( $type['hierarchical'] ),
			'menu_icon' => ! empty( $type['menu_icon'] ) ? $type['menu_icon'] : 'dashicons-admin-post',
			'supports' => ! empty( $type['supports'] ) && is_array( $type['supports'] ) ? $type['supports'] : array( 'title', 'editor', 'thumbnail' ),
			'rewrite' => weblock_cf_build_rewrite( $type, 'rewrite_slug', false ),
			'capability_type' => 'post',
		);
		// Optional arguments: only passed when explicitly stored, so
		// pre-0.0.9 entries register exactly as before.
		if ( ! empty( $type['description'] ) ) {
			$args['description'] = $type['description'];
		}
		if ( isset( $type['menu_position'] ) && '' !== $type['menu_position'] && is_numeric( $type['menu_position'] ) ) {
			$args['menu_position'] = (int) $type['menu_position'];
		}
		$show_ui = weblock_cf_tri_value( $type, 'show_ui' );
		if ( null !== $show_ui ) {
			$args['show_ui'] = $show_ui;
		}
		if ( isset( $type['show_in_menu'] ) && '' !== $type['show_in_menu'] ) {
			$args['show_in_menu'] = '1' === (string) $type['show_in_menu'] ? true : ( '0' === (string) $type['show_in_menu'] ? false : $type['show_in_menu'] );
		} else {
			$args['show_in_menu'] = true;
		}
		foreach ( array( 'show_in_admin_bar', 'exclude_from_search', 'show_in_nav_menus', 'can_export', 'delete_with_user', 'map_meta_cap' ) as $flag ) {
			$value = weblock_cf_tri_value( $type, $flag );
			if ( null !== $value ) {
				$args[ $flag ] = $value;
			}
		}
		$query_var = weblock_cf_build_query_var( $type );
		if ( null !== $query_var ) {
			$args['query_var'] = $query_var;
		}
		if ( ! empty( $type['capability_type'] ) ) {
			$cap = $type['capability_type'];
			$args['capability_type'] = false !== strpos( $cap, ',' )
				? array_values( array_filter( array_map( 'trim', explode( ',', $cap ) ) ) )
				: $cap;
		}
		foreach ( array( 'rest_base', 'rest_namespace', 'rest_controller_class' ) as $rest_key ) {
			if ( ! empty( $type[ $rest_key ] ) ) {
				$args[ $rest_key ] = $type[ $rest_key ];
			}
		}
		if ( ! empty( $type['taxonomies'] ) && is_array( $type['taxonomies'] ) ) {
			$args['taxonomies'] = $type['taxonomies'];
		}
		register_post_type( $type['slug'], $args );
	}
	foreach ( weblock_cf_taxonomies() as $tax ) {
		if ( empty( $tax['slug'] ) || taxonomy_exists( $tax['slug'] ) ) { continue; }
		$label = $tax['label'] ? $tax['label'] : $tax['slug'];
		$singular = ! empty( $tax['singular'] ) ? $tax['singular'] : $label;
		$objects = ! empty( $tax['object_types'] ) && is_array( $tax['object_types'] ) ? $tax['object_types'] : array( 'post' );
		$labels = weblock_cf_taxonomy_label_defaults( $label, $singular );
		if ( ! empty( $tax['labels'] ) && is_array( $tax['labels'] ) ) {
			$labels = array_merge( $labels, array_intersect_key( $tax['labels'], weblock_cf_taxonomy_label_keys() ) );
		}
		$args = array(
			'labels' => $labels,
			'public' => ! empty( $tax['public'] ),
			'hierarchical' => ! empty( $tax['hierarchical'] ),
			'show_ui' => true,
			'show_admin_column' => isset( $tax['show_admin_column'] ) ? ! empty( $tax['show_admin_column'] ) : true,
			'show_in_rest' => ! empty( $tax['show_in_rest'] ),
			'rewrite' => weblock_cf_build_rewrite( $tax, 'rewrite_slug', true ),
		);
		if ( ! empty( $tax['description'] ) ) {
			$args['description'] = $tax['description'];
		}
		foreach ( array( 'show_in_nav_menus', 'show_tagcloud', 'show_in_quick_edit' ) as $flag ) {
			$value = weblock_cf_tri_value( $tax, $flag );
			if ( null !== $value ) {
				$args[ $flag ] = $value;
			}
		}
		$query_var = weblock_cf_build_query_var( $tax );
		if ( null !== $query_var ) {
			$args['query_var'] = $query_var;
		}
		foreach ( array( 'rest_base', 'rest_namespace', 'rest_controller_class' ) as $rest_key ) {
			if ( ! empty( $tax[ $rest_key ] ) ) {
				$args[ $rest_key ] = $tax[ $rest_key ];
			}
		}
		if ( ! empty( $tax['default_term_name'] ) ) {
			$args['default_term'] = array(
				'name' => $tax['default_term_name'],
				'slug' => ! empty( $tax['default_term_slug'] ) ? $tax['default_term_slug'] : sanitize_title( $tax['default_term_name'] ),
			);
		}
		if ( ! empty( $tax['meta_box'] ) ) {
			if ( 'categories' === $tax['meta_box'] ) {
				$args['meta_box_cb'] = 'post_categories_meta_box';
			} elseif ( 'tags' === $tax['meta_box'] ) {
				$args['meta_box_cb'] = 'post_tags_meta_box';
			} elseif ( 'none' === $tax['meta_box'] ) {
				$args['meta_box_cb'] = false;
			}
		}
		$capabilities = array();
		foreach ( array( 'manage_terms', 'edit_terms', 'delete_terms', 'assign_terms' ) as $cap_key ) {
			if ( ! empty( $tax[ 'cap_' . $cap_key ] ) ) {
				$capabilities[ $cap_key ] = $tax[ 'cap_' . $cap_key ];
			}
		}
		if ( $capabilities ) {
			$args['capabilities'] = $capabilities;
		}
		register_taxonomy( $tax['slug'], $objects, $args );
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

/**
 * Default values for the post type edit form. New 0.0.9 keys default
 * to "unset" so existing entries keep their previous behaviour.
 *
 * @return array
 */
function weblock_cf_post_type_defaults() {
	return array(
		'slug' => '', 'label' => '', 'singular' => '', 'description' => '',
		'public' => 1, 'has_archive' => 1, 'archive_slug' => '', 'rewrite_slug' => '',
		'menu_icon' => 'dashicons-admin-post', 'hierarchical' => 0, 'show_in_rest' => 1,
		'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions' ),
		'menu_position' => '', 'show_ui' => '', 'show_in_menu' => '', 'show_in_admin_bar' => '',
		'exclude_from_search' => '', 'show_in_nav_menus' => '', 'can_export' => '',
		'delete_with_user' => '', 'query_var' => '', 'query_var_custom' => '',
		'rewrite_with_front' => '', 'rewrite_feeds' => '', 'rewrite_pages' => '',
		'capability_type' => '', 'map_meta_cap' => '',
		'rest_base' => '', 'rest_namespace' => '', 'rest_controller_class' => '',
		'taxonomies' => array(), 'labels' => array(),
	);
}

function weblock_cf_post_type_edit_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$types = weblock_cf_post_types();
	$edit_slug = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$edit = weblock_cf_post_type_defaults();
	$found = false;
	foreach ( $types as $t ) { if ( $t['slug'] === $edit_slug ) { $edit = array_merge( $edit, $t ); $found = true; } }
	if ( $edit_slug && ! $found ) {
		echo '<div class="wrap"><p>投稿タイプが見つかりません。</p></div>';
		return;
	}
	$supports_all = array( 'title' => 'タイトル', 'editor' => 'エディター', 'thumbnail' => 'アイキャッチ画像', 'excerpt' => '抜粋', 'author' => '作成者', 'comments' => 'コメント', 'revisions' => 'リビジョン', 'page-attributes' => 'ページ属性（順序）', 'custom-fields' => 'カスタムフィールド', 'trackbacks' => 'トラックバック', 'post-formats' => '投稿フォーマット' );
	$label_keys = weblock_cf_post_type_label_keys();
	$label_defaults = weblock_cf_post_type_label_defaults( $edit['label'] ? $edit['label'] : '（ラベル）', ! empty( $edit['singular'] ) ? $edit['singular'] : ( $edit['label'] ? $edit['label'] : '（ラベル）' ) );
	$all_taxonomies = get_taxonomies( array( 'show_ui' => true ), 'objects' );
	global $menu;
	$menu_parents = array();
	if ( is_array( $menu ) ) {
		foreach ( $menu as $menu_item ) {
			if ( ! empty( $menu_item[2] ) && ! empty( $menu_item[0] ) ) {
				$menu_parents[ $menu_item[2] ] = wp_strip_all_tags( $menu_item[0] );
			}
		}
	}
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
				<tr><th>説明文</th><td><textarea name="description" rows="2" class="large-text" placeholder="この投稿タイプの説明（管理画面などでは通常表示されません）"><?php echo esc_textarea( $edit['description'] ); ?></textarea></td></tr>
				<tr><th>公開</th><td><label class="wb-ui-toggle"><input type="checkbox" name="public" value="1" <?php checked( ! empty( $edit['public'] ) ); ?>> <span>公開する</span></label></td></tr>
				<tr><th>アーカイブ</th><td><label class="wb-ui-toggle"><input type="checkbox" name="has_archive" value="1" <?php checked( ! empty( $edit['has_archive'] ) ); ?>> <span>アーカイブページを持つ</span></label>
				<input name="archive_slug" value="<?php echo esc_attr( $edit['archive_slug'] ); ?>" placeholder="アーカイブスラッグ（空なら投稿タイプキー）"></td></tr>
				<tr><th>URLスラッグ</th><td><input name="rewrite_slug" value="<?php echo esc_attr( $edit['rewrite_slug'] ); ?>" placeholder="空なら投稿タイプキー"></td></tr>
				<tr><th>階層</th><td><label class="wb-ui-toggle"><input type="checkbox" name="hierarchical" value="1" <?php checked( ! empty( $edit['hierarchical'] ) ); ?>> <span>階層あり（固定ページ型）</span></label></td></tr>
				<tr><th>REST API</th><td><label class="wb-ui-toggle"><input type="checkbox" name="show_in_rest" value="1" <?php checked( ! empty( $edit['show_in_rest'] ) ); ?>> <span>ブロックエディタ・REST APIで使う</span></label></td></tr>
				<tr><th>メニューアイコン</th><td><?php weblock_cf_icon_field( 'menu_icon', $edit['menu_icon'], 'wbcf-pt-menu-icon' ); ?></td></tr>
				<tr><th>メニュー位置</th><td><input type="number" name="menu_position" value="<?php echo esc_attr( $edit['menu_position'] ); ?>" placeholder="空なら自動" style="width:120px"><p class="description">管理メニュー内の表示位置（数値）。例: 5=投稿の下、20=固定ページの下、25=コメントの下</p></td></tr>
				<tr><th>サポート<p class="wb-ui-desc-text">編集画面で使う機能を選んでください。コメントをオンにすると、記事ごとにコメントの許可／不許可を切り替えられます。</p></th><td><div class="wb-ui-chips"><?php foreach ( $supports_all as $key => $name ) : ?>
					<label class="wb-ui-chip"><input type="checkbox" name="supports[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $edit['supports'], true ) ); ?>> <?php echo esc_html( $name ); ?></label>
				<?php endforeach; ?></div></td></tr>
				<tr><th>関連タクソノミー</th><td><div class="wb-ui-chips"><?php foreach ( $all_taxonomies as $tax_obj ) : if ( 'wb_field_group' === $tax_obj->name ) { continue; } ?>
					<label class="wb-ui-chip"><input type="checkbox" name="taxonomies[]" value="<?php echo esc_attr( $tax_obj->name ); ?>" <?php checked( in_array( $tax_obj->name, (array) $edit['taxonomies'], true ) ); ?>> <?php echo esc_html( $tax_obj->labels->name ); ?> (<?php echo esc_html( $tax_obj->name ); ?>)</label>
				<?php endforeach; ?></div><p class="description">この投稿タイプに紐付けるタクソノミーを選んでください。</p></td></tr>
			</table>

			<details class="wbcf-details">
				<summary>表示・公開の詳細設定</summary>
				<div class="wbcf-details__body">
				<table class="form-table">
					<tr><th>管理画面に表示（show_ui）</th><td><?php weblock_cf_tri_select( 'show_ui', $edit['show_ui'] ); ?><p class="description">デフォルトは「公開」と同じ扱いです（従来は常に表示）。</p></td></tr>
					<tr><th>管理メニューに表示（show_in_menu）</th><td>
						<select name="show_in_menu">
							<option value="" <?php selected( (string) $edit['show_in_menu'], '' ); ?>>表示する（デフォルト）</option>
							<option value="0" <?php selected( (string) $edit['show_in_menu'], '0' ); ?>>表示しない</option>
							<?php foreach ( $menu_parents as $parent_slug => $parent_name ) : ?>
								<option value="<?php echo esc_attr( $parent_slug ); ?>" <?php selected( (string) $edit['show_in_menu'], $parent_slug ); ?>><?php echo esc_html( $parent_name ); ?> のサブメニューにする</option>
							<?php endforeach; ?>
						</select></td></tr>
					<tr><th>管理バーに表示</th><td><?php weblock_cf_tri_select( 'show_in_admin_bar', $edit['show_in_admin_bar'] ); ?></td></tr>
					<tr><th>検索から除外</th><td><?php weblock_cf_tri_select( 'exclude_from_search', $edit['exclude_from_search'] ); ?><p class="description">デフォルトは「公開」の反対（公開なら検索対象）です。</p></td></tr>
					<tr><th>ナビメニューに表示</th><td><?php weblock_cf_tri_select( 'show_in_nav_menus', $edit['show_in_nav_menus'] ); ?></td></tr>
					<tr><th>エクスポート可否</th><td><?php weblock_cf_tri_select( 'can_export', $edit['can_export'] ); ?><p class="description">ツール &gt; エクスポートの対象にするかどうか。デフォルトは可。</p></td></tr>
					<tr><th>ユーザー削除時に削除</th><td><?php weblock_cf_tri_select( 'delete_with_user', $edit['delete_with_user'] ); ?><p class="description">作成者が削除されたときに投稿も削除します。デフォルトは削除しない。</p></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>URL・リライトの詳細設定</summary>
				<div class="wbcf-details__body">
				<table class="form-table">
					<tr><th>フロントベースを含める（with_front）</th><td><?php weblock_cf_tri_select( 'rewrite_with_front', $edit['rewrite_with_front'] ); ?></td></tr>
					<tr><th>フィード（feeds）</th><td><?php weblock_cf_tri_select( 'rewrite_feeds', $edit['rewrite_feeds'] ); ?></td></tr>
					<tr><th>ページング（pages）</th><td><?php weblock_cf_tri_select( 'rewrite_pages', $edit['rewrite_pages'] ); ?></td></tr>
					<tr><th>クエリ変数（query_var）</th><td><?php weblock_cf_tri_select( 'query_var', $edit['query_var'] ); ?>
					<input name="query_var_custom" value="<?php echo esc_attr( $edit['query_var_custom'] ); ?>" placeholder="カスタム名（入力した場合はこちらを優先）"></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>REST API の詳細設定</summary>
				<div class="wbcf-details__body">
				<table class="form-table">
					<tr><th>RESTベース</th><td><input name="rest_base" value="<?php echo esc_attr( $edit['rest_base'] ); ?>" placeholder="空なら投稿タイプキー"></td></tr>
					<tr><th>REST名前空間</th><td><input name="rest_namespace" value="<?php echo esc_attr( $edit['rest_namespace'] ); ?>" placeholder="空なら wp/v2"></td></tr>
					<tr><th>RESTコントローラー</th><td><input name="rest_controller_class" value="<?php echo esc_attr( $edit['rest_controller_class'] ); ?>" placeholder="空なら WP_REST_Posts_Controller"></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>権限の詳細設定</summary>
				<div class="wbcf-details__body">
				<table class="form-table">
					<tr><th>権限タイプ（capability_type）</th><td><input name="capability_type" value="<?php echo esc_attr( $edit['capability_type'] ); ?>" placeholder="空なら post"><p class="description">単数形,複数形 の形式でも指定できます。例: book,books</p></td></tr>
					<tr><th>メタ権限のマッピング（map_meta_cap）</th><td><?php weblock_cf_tri_select( 'map_meta_cap', $edit['map_meta_cap'] ); ?></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>詳細ラベル</summary>
				<div class="wbcf-details__body">
				<p class="description">空欄の項目は自動生成の文言が使われます。</p>
				<table class="form-table">
					<?php foreach ( $label_keys as $label_key => $label_caption ) : ?>
					<tr><th><?php echo esc_html( $label_caption ); ?><br><code><?php echo esc_html( $label_key ); ?></code></th><td><input name="labels[<?php echo esc_attr( $label_key ); ?>]" value="<?php echo esc_attr( isset( $edit['labels'][ $label_key ] ) ? $edit['labels'][ $label_key ] : '' ); ?>" placeholder="<?php echo esc_attr( isset( $label_defaults[ $label_key ] ) ? $label_defaults[ $label_key ] : '（WordPress標準）' ); ?>"></td></tr>
					<?php endforeach; ?>
				</table>
				</div>
			</details>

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
	$supports = isset( $_POST['supports'] ) && is_array( $_POST['supports'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['supports'] ) ) : array( 'title' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$supports = array_values( array_intersect( $supports, array_keys( array( 'title' => 1, 'editor' => 1, 'thumbnail' => 1, 'excerpt' => 1, 'author' => 1, 'comments' => 1, 'revisions' => 1, 'page-attributes' => 1, 'custom-fields' => 1, 'trackbacks' => 1, 'post-formats' => 1 ) ) ) );
	if ( ! $supports ) { $supports = array( 'title' ); }
	$taxonomies = isset( $_POST['taxonomies'] ) && is_array( $_POST['taxonomies'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['taxonomies'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$show_in_menu = isset( $_POST['show_in_menu'] ) ? sanitize_text_field( wp_unslash( $_POST['show_in_menu'] ) ) : '';
	if ( ! in_array( $show_in_menu, array( '', '0' ), true ) && ! post_type_exists( $show_in_menu ) && 0 !== strpos( $show_in_menu, 'edit.php' ) && 0 !== strpos( $show_in_menu, 'admin.php' ) && 0 !== strpos( $show_in_menu, 'options-' ) && 0 !== strpos( $show_in_menu, 'themes.php' ) && 0 !== strpos( $show_in_menu, 'plugins.php' ) && 0 !== strpos( $show_in_menu, 'users.php' ) && 0 !== strpos( $show_in_menu, 'tools.php' ) && 0 !== strpos( $show_in_menu, 'options-general.php' ) && 0 !== strpos( $show_in_menu, 'upload.php' ) && 0 !== strpos( $show_in_menu, 'edit-comments.php' ) && 0 !== strpos( $show_in_menu, 'index.php' ) && 0 !== strpos( $show_in_menu, 'weblock-cf' ) ) {
		$show_in_menu = '';
	}
	$item = array(
		'slug' => $slug,
		'label' => isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : $slug,
		'singular' => isset( $_POST['singular'] ) ? sanitize_text_field( wp_unslash( $_POST['singular'] ) ) : '',
		'description' => isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '',
		'public' => ! empty( $_POST['public'] ) ? 1 : 0,
		'has_archive' => ! empty( $_POST['has_archive'] ) ? 1 : 0,
		'archive_slug' => isset( $_POST['archive_slug'] ) ? sanitize_title( wp_unslash( $_POST['archive_slug'] ) ) : '',
		'rewrite_slug' => isset( $_POST['rewrite_slug'] ) ? sanitize_title( wp_unslash( $_POST['rewrite_slug'] ) ) : '',
		'hierarchical' => ! empty( $_POST['hierarchical'] ) ? 1 : 0,
		'show_in_rest' => ! empty( $_POST['show_in_rest'] ) ? 1 : 0,
		'menu_icon' => isset( $_POST['menu_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['menu_icon'] ) ) : 'dashicons-admin-post',
		'menu_position' => isset( $_POST['menu_position'] ) && is_numeric( wp_unslash( $_POST['menu_position'] ) ) ? (int) $_POST['menu_position'] : '',
		'supports' => $supports,
		'taxonomies' => $taxonomies,
		'show_ui' => weblock_cf_post_tri( 'show_ui' ),
		'show_in_menu' => $show_in_menu,
		'show_in_admin_bar' => weblock_cf_post_tri( 'show_in_admin_bar' ),
		'exclude_from_search' => weblock_cf_post_tri( 'exclude_from_search' ),
		'show_in_nav_menus' => weblock_cf_post_tri( 'show_in_nav_menus' ),
		'can_export' => weblock_cf_post_tri( 'can_export' ),
		'delete_with_user' => weblock_cf_post_tri( 'delete_with_user' ),
		'query_var' => weblock_cf_post_tri( 'query_var' ),
		'query_var_custom' => isset( $_POST['query_var_custom'] ) ? sanitize_key( wp_unslash( $_POST['query_var_custom'] ) ) : '',
		'rewrite_with_front' => weblock_cf_post_tri( 'rewrite_with_front' ),
		'rewrite_feeds' => weblock_cf_post_tri( 'rewrite_feeds' ),
		'rewrite_pages' => weblock_cf_post_tri( 'rewrite_pages' ),
		'capability_type' => isset( $_POST['capability_type'] ) ? sanitize_text_field( wp_unslash( $_POST['capability_type'] ) ) : '',
		'map_meta_cap' => weblock_cf_post_tri( 'map_meta_cap' ),
		'rest_base' => isset( $_POST['rest_base'] ) ? sanitize_key( wp_unslash( $_POST['rest_base'] ) ) : '',
		'rest_namespace' => isset( $_POST['rest_namespace'] ) ? sanitize_text_field( wp_unslash( $_POST['rest_namespace'] ) ) : '',
		'rest_controller_class' => isset( $_POST['rest_controller_class'] ) ? sanitize_text_field( wp_unslash( $_POST['rest_controller_class'] ) ) : '',
		'labels' => weblock_cf_sanitize_labels( 'labels', array_keys( weblock_cf_post_type_label_keys() ) ),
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

/**
 * Default values for the taxonomy edit form.
 *
 * @return array
 */
function weblock_cf_taxonomy_defaults() {
	return array(
		'slug' => '', 'label' => '', 'singular' => '', 'description' => '',
		'object_types' => array( 'post' ), 'public' => 1, 'hierarchical' => 1,
		'show_in_rest' => 1, 'rewrite_slug' => '',
		'show_admin_column' => 1, 'show_in_nav_menus' => '', 'show_tagcloud' => '',
		'show_in_quick_edit' => '', 'query_var' => '', 'query_var_custom' => '',
		'rewrite_with_front' => '', 'rewrite_hierarchical' => '',
		'rest_base' => '', 'rest_namespace' => '', 'rest_controller_class' => '',
		'default_term_name' => '', 'default_term_slug' => '', 'meta_box' => '',
		'cap_manage_terms' => '', 'cap_edit_terms' => '', 'cap_delete_terms' => '', 'cap_assign_terms' => '',
		'labels' => array(),
	);
}

function weblock_cf_taxonomy_edit_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$taxes = weblock_cf_taxonomies();
	$edit_slug = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$edit = weblock_cf_taxonomy_defaults();
	$found = false;
	foreach ( $taxes as $t ) { if ( $t['slug'] === $edit_slug ) { $edit = array_merge( $edit, $t ); $found = true; } }
	if ( $edit_slug && ! $found ) {
		echo '<div class="wrap"><p>タクソノミーが見つかりません。</p></div>';
		return;
	}
	$objects = get_post_types( array( 'show_ui' => true ), 'objects' );
	$label_keys = weblock_cf_taxonomy_label_keys();
	$label_defaults = weblock_cf_taxonomy_label_defaults( $edit['label'] ? $edit['label'] : '（ラベル）', ! empty( $edit['singular'] ) ? $edit['singular'] : ( $edit['label'] ? $edit['label'] : '（ラベル）' ) );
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
				<tr><th>単数形ラベル</th><td><input name="singular" value="<?php echo esc_attr( $edit['singular'] ); ?>" placeholder="空ならラベルと同じ"></td></tr>
				<tr><th>タクソノミーキー*</th><td><input name="slug" required pattern="[a-z0-9_-]+" maxlength="32" value="<?php echo esc_attr( $edit['slug'] ); ?>" placeholder="例: manual_category"></td></tr>
				<tr><th>説明文</th><td><textarea name="description" rows="2" class="large-text" placeholder="このタクソノミーの説明"><?php echo esc_textarea( $edit['description'] ); ?></textarea></td></tr>
				<tr><th>対象の投稿タイプ</th><td><div class="wb-ui-chips"><?php foreach ( $objects as $obj ) : if ( 'wb_field_group' === $obj->name ) { continue; } ?>
					<label class="wb-ui-chip"><input type="checkbox" name="object_types[]" value="<?php echo esc_attr( $obj->name ); ?>" <?php checked( in_array( $obj->name, (array) $edit['object_types'], true ) ); ?>> <?php echo esc_html( $obj->labels->name ); ?> (<?php echo esc_html( $obj->name ); ?>)</label>
				<?php endforeach; ?></div></td></tr>
				<tr><th>階層</th><td><label class="wb-ui-toggle"><input type="checkbox" name="hierarchical" value="1" <?php checked( ! empty( $edit['hierarchical'] ) ); ?>> <span>階層あり（カテゴリ型）</span></label></td></tr>
				<tr><th>公開</th><td><label class="wb-ui-toggle"><input type="checkbox" name="public" value="1" <?php checked( ! empty( $edit['public'] ) ); ?>> <span>公開する</span></label></td></tr>
				<tr><th>REST API</th><td><label class="wb-ui-toggle"><input type="checkbox" name="show_in_rest" value="1" <?php checked( ! empty( $edit['show_in_rest'] ) ); ?>> <span>ブロックエディタ・REST APIで使う</span></label></td></tr>
				<tr><th>URLスラッグ</th><td><input name="rewrite_slug" value="<?php echo esc_attr( $edit['rewrite_slug'] ); ?>" placeholder="空ならタクソノミーキー"></td></tr>
				<tr><th>管理画面の一覧カラム</th><td><label class="wb-ui-toggle"><input type="checkbox" name="show_admin_column" value="1" <?php checked( ! empty( $edit['show_admin_column'] ) ); ?>> <span>投稿一覧にこのタクソノミーのカラムを表示する</span></label></td></tr>
				<tr><th>メタボックスの形式</th><td><select name="meta_box">
					<option value="" <?php selected( (string) $edit['meta_box'], '' ); ?>>デフォルト（階層ありはチェックボックス、なしはタグ入力）</option>
					<option value="categories" <?php selected( (string) $edit['meta_box'], 'categories' ); ?>>カテゴリ型（チェックボックス）</option>
					<option value="tags" <?php selected( (string) $edit['meta_box'], 'tags' ); ?>>タグ型（テキスト入力）</option>
					<option value="none" <?php selected( (string) $edit['meta_box'], 'none' ); ?>>表示しない</option>
				</select></td></tr>
				<tr><th>デフォルトターム</th><td><input name="default_term_name" value="<?php echo esc_attr( $edit['default_term_name'] ); ?>" placeholder="ターム名（例: 未分類）">
				<input name="default_term_slug" value="<?php echo esc_attr( $edit['default_term_slug'] ); ?>" placeholder="スラッグ（空ならターム名から生成）"><p class="description">タームが未選択の投稿に自動で付けるタームです。</p></td></tr>
			</table>

			<details class="wbcf-details">
				<summary>表示の詳細設定</summary>
				<div class="wbcf-details__body">
				<table class="form-table">
					<tr><th>ナビメニューに表示</th><td><?php weblock_cf_tri_select( 'show_in_nav_menus', $edit['show_in_nav_menus'] ); ?></td></tr>
					<tr><th>タグクラウドに表示</th><td><?php weblock_cf_tri_select( 'show_tagcloud', $edit['show_tagcloud'] ); ?></td></tr>
					<tr><th>クイック編集に表示</th><td><?php weblock_cf_tri_select( 'show_in_quick_edit', $edit['show_in_quick_edit'] ); ?></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>URL・リライトの詳細設定</summary>
				<div class="wbcf-details__body">
				<table class="form-table">
					<tr><th>フロントベースを含める（with_front）</th><td><?php weblock_cf_tri_select( 'rewrite_with_front', $edit['rewrite_with_front'] ); ?></td></tr>
					<tr><th>階層URL（hierarchical）</th><td><?php weblock_cf_tri_select( 'rewrite_hierarchical', $edit['rewrite_hierarchical'] ); ?><p class="description">親子タームを階層URLにします。</p></td></tr>
					<tr><th>クエリ変数（query_var）</th><td><?php weblock_cf_tri_select( 'query_var', $edit['query_var'] ); ?>
					<input name="query_var_custom" value="<?php echo esc_attr( $edit['query_var_custom'] ); ?>" placeholder="カスタム名（入力した場合はこちらを優先）"></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>REST API の詳細設定</summary>
				<div class="wbcf-details__body">
				<table class="form-table">
					<tr><th>RESTベース</th><td><input name="rest_base" value="<?php echo esc_attr( $edit['rest_base'] ); ?>" placeholder="空ならタクソノミーキー"></td></tr>
					<tr><th>REST名前空間</th><td><input name="rest_namespace" value="<?php echo esc_attr( $edit['rest_namespace'] ); ?>" placeholder="空なら wp/v2"></td></tr>
					<tr><th>RESTコントローラー</th><td><input name="rest_controller_class" value="<?php echo esc_attr( $edit['rest_controller_class'] ); ?>" placeholder="空なら WP_REST_Terms_Controller"></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>権限の詳細設定</summary>
				<div class="wbcf-details__body">
				<p class="description">空欄の項目はWordPress標準の権限が使われます（管理: edit_posts 系など）。</p>
				<table class="form-table">
					<tr><th>管理（manage_terms）</th><td><input name="cap_manage_terms" value="<?php echo esc_attr( $edit['cap_manage_terms'] ); ?>" placeholder="例: manage_categories"></td></tr>
					<tr><th>編集（edit_terms）</th><td><input name="cap_edit_terms" value="<?php echo esc_attr( $edit['cap_edit_terms'] ); ?>" placeholder="例: manage_categories"></td></tr>
					<tr><th>削除（delete_terms）</th><td><input name="cap_delete_terms" value="<?php echo esc_attr( $edit['cap_delete_terms'] ); ?>" placeholder="例: manage_categories"></td></tr>
					<tr><th>割り当て（assign_terms）</th><td><input name="cap_assign_terms" value="<?php echo esc_attr( $edit['cap_assign_terms'] ); ?>" placeholder="例: edit_posts"></td></tr>
				</table>
				</div>
			</details>

			<details class="wbcf-details">
				<summary>詳細ラベル</summary>
				<div class="wbcf-details__body">
				<p class="description">空欄の項目は自動生成の文言が使われます。</p>
				<table class="form-table">
					<?php foreach ( $label_keys as $label_key => $label_caption ) : ?>
					<tr><th><?php echo esc_html( $label_caption ); ?><br><code><?php echo esc_html( $label_key ); ?></code></th><td><input name="labels[<?php echo esc_attr( $label_key ); ?>]" value="<?php echo esc_attr( isset( $edit['labels'][ $label_key ] ) ? $edit['labels'][ $label_key ] : '' ); ?>" placeholder="<?php echo esc_attr( isset( $label_defaults[ $label_key ] ) ? $label_defaults[ $label_key ] : '（WordPress標準）' ); ?>"></td></tr>
					<?php endforeach; ?>
				</table>
				</div>
			</details>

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
	$objects = isset( $_POST['object_types'] ) && is_array( $_POST['object_types'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['object_types'] ) ) : array( 'post' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$meta_box = isset( $_POST['meta_box'] ) ? sanitize_key( wp_unslash( $_POST['meta_box'] ) ) : '';
	if ( ! in_array( $meta_box, array( '', 'categories', 'tags', 'none' ), true ) ) { $meta_box = ''; }
	$item = array(
		'slug' => $slug,
		'label' => isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : $slug,
		'singular' => isset( $_POST['singular'] ) ? sanitize_text_field( wp_unslash( $_POST['singular'] ) ) : '',
		'description' => isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '',
		'object_types' => $objects,
		'public' => ! empty( $_POST['public'] ) ? 1 : 0,
		'hierarchical' => ! empty( $_POST['hierarchical'] ) ? 1 : 0,
		'show_in_rest' => ! empty( $_POST['show_in_rest'] ) ? 1 : 0,
		'rewrite_slug' => isset( $_POST['rewrite_slug'] ) ? sanitize_title( wp_unslash( $_POST['rewrite_slug'] ) ) : '',
		'show_admin_column' => ! empty( $_POST['show_admin_column'] ) ? 1 : 0,
		'show_in_nav_menus' => weblock_cf_post_tri( 'show_in_nav_menus' ),
		'show_tagcloud' => weblock_cf_post_tri( 'show_tagcloud' ),
		'show_in_quick_edit' => weblock_cf_post_tri( 'show_in_quick_edit' ),
		'query_var' => weblock_cf_post_tri( 'query_var' ),
		'query_var_custom' => isset( $_POST['query_var_custom'] ) ? sanitize_key( wp_unslash( $_POST['query_var_custom'] ) ) : '',
		'rewrite_with_front' => weblock_cf_post_tri( 'rewrite_with_front' ),
		'rewrite_hierarchical' => weblock_cf_post_tri( 'rewrite_hierarchical' ),
		'rest_base' => isset( $_POST['rest_base'] ) ? sanitize_key( wp_unslash( $_POST['rest_base'] ) ) : '',
		'rest_namespace' => isset( $_POST['rest_namespace'] ) ? sanitize_text_field( wp_unslash( $_POST['rest_namespace'] ) ) : '',
		'rest_controller_class' => isset( $_POST['rest_controller_class'] ) ? sanitize_text_field( wp_unslash( $_POST['rest_controller_class'] ) ) : '',
		'default_term_name' => isset( $_POST['default_term_name'] ) ? sanitize_text_field( wp_unslash( $_POST['default_term_name'] ) ) : '',
		'default_term_slug' => isset( $_POST['default_term_slug'] ) ? sanitize_title( wp_unslash( $_POST['default_term_slug'] ) ) : '',
		'meta_box' => $meta_box,
		'cap_manage_terms' => isset( $_POST['cap_manage_terms'] ) ? sanitize_key( wp_unslash( $_POST['cap_manage_terms'] ) ) : '',
		'cap_edit_terms' => isset( $_POST['cap_edit_terms'] ) ? sanitize_key( wp_unslash( $_POST['cap_edit_terms'] ) ) : '',
		'cap_delete_terms' => isset( $_POST['cap_delete_terms'] ) ? sanitize_key( wp_unslash( $_POST['cap_delete_terms'] ) ) : '',
		'cap_assign_terms' => isset( $_POST['cap_assign_terms'] ) ? sanitize_key( wp_unslash( $_POST['cap_assign_terms'] ) ) : '',
		'labels' => weblock_cf_sanitize_labels( 'labels', array_keys( weblock_cf_taxonomy_label_keys() ) ),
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
