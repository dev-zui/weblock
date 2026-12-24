<?php
/**
 * WeBlock Content Sort — 管理画面（ドラッグ&ドロップ並び替え）。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_contents_sort_admin_menu() {
	add_menu_page(
		'Content Sort',
		'Content Sort',
		'edit_posts',
		'weblock-contents-sort',
		'weblock_contents_sort_screen',
		'dashicons-sort',
		58
	);
}
add_action( 'admin_menu', 'weblock_contents_sort_admin_menu' );

function weblock_contents_sort_admin_assets( $hook ) {
	if ( 'toplevel_page_weblock-contents-sort' !== $hook ) {
		return;
	}
	wp_enqueue_style(
		'weblock-contents-sort-admin-ui',
		WEBLOCK_CONTENTS_SORT_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_CONTENTS_SORT_VERSION
	);
	wp_enqueue_style(
		'weblock-contents-sort',
		WEBLOCK_CONTENTS_SORT_URL . 'assets/contents-sort.css',
		array( 'weblock-contents-sort-admin-ui' ),
		WEBLOCK_CONTENTS_SORT_VERSION
	);
	wp_enqueue_script(
		'weblock-contents-sort',
		WEBLOCK_CONTENTS_SORT_URL . 'assets/contents-sort.js',
		array(),
		WEBLOCK_CONTENTS_SORT_VERSION,
		true
	);
	wp_localize_script(
		'weblock-contents-sort',
		'weblockContentsSort',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'weblock_contents_sort' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_contents_sort_admin_assets' );

/**
 * 現在選択中の対象（kind / target）を検証して返す。
 *
 * @return array{kind:string,target:string}
 */
function weblock_contents_sort_current_target() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示対象の選択のみ。
	$kind = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : 'post';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示対象の選択のみ。
	$target = isset( $_GET['target'] ) ? sanitize_key( wp_unslash( $_GET['target'] ) ) : '';
	if ( 'taxonomy' === $kind ) {
		$taxonomies = weblock_contents_sort_taxonomies();
		if ( ! isset( $taxonomies[ $target ] ) ) {
			$target = $taxonomies ? (string) array_key_first( $taxonomies ) : '';
		}
		return array(
			'kind'   => 'taxonomy',
			'target' => $target,
		);
	}
	$types = weblock_contents_sort_post_types();
	if ( ! isset( $types[ $target ] ) ) {
		$target = $types ? (string) array_key_first( $types ) : '';
	}
	return array(
		'kind'   => 'post',
		'target' => $target,
	);
}

/**
 * 対象を操作できる権限があるか。
 *
 * @param string $kind   'post' または 'taxonomy'。
 * @param string $target 投稿タイプ名／タクソノミー名。
 * @return bool
 */
function weblock_contents_sort_can_manage( $kind, $target ) {
	if ( 'taxonomy' === $kind ) {
		$taxonomy = get_taxonomy( $target );
		return $taxonomy && current_user_can( $taxonomy->cap->manage_terms );
	}
	$type = get_post_type_object( $target );
	return $type && current_user_can( $type->cap->edit_posts );
}

/**
 * 投稿タイプの件数（並び替え対象ステータス合計）。
 *
 * @param string $post_type 投稿タイプ名。
 * @return int
 */
function weblock_contents_sort_post_count( $post_type ) {
	$counts = wp_count_posts( $post_type );
	$total  = 0;
	foreach ( array( 'publish', 'future', 'draft', 'private', 'pending' ) as $status ) {
		$total += isset( $counts->$status ) ? (int) $counts->$status : 0;
	}
	return $total;
}

/**
 * 並び替え対象の項目をグループ（親ごと）で取得する。
 *
 * @param string $kind   'post' または 'taxonomy'。
 * @param string $target 投稿タイプ名／タクソノミー名。
 * @return array{groups:array,total:int,overflow:bool,hierarchical:bool}
 */
function weblock_contents_sort_items( $kind, $target ) {
	$max = WEBLOCK_CONTENTS_SORT_MAX_ITEMS;
	if ( 'taxonomy' === $kind ) {
		$taxonomy     = get_taxonomy( $target );
		$hierarchical = $taxonomy && $taxonomy->hierarchical;
		$terms        = get_terms(
			array(
				'taxonomy'         => $target,
				'hide_empty'       => false,
				'number'           => $max + 1,
				'orderby'          => 'name',
				'order'            => 'ASC',
				'wb_contents_sort' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}
		$overflow = count( $terms ) > $max;
		$terms    = array_slice( $terms, 0, $max );
		usort(
			$terms,
			function ( $a, $b ) {
				$order_a = get_term_meta( $a->term_id, '_wb_sort_order', true );
				$order_b = get_term_meta( $b->term_id, '_wb_sort_order', true );
				$order_a = ( '' === $order_a ) ? 999999 : (int) $order_a;
				$order_b = ( '' === $order_b ) ? 999999 : (int) $order_b;
				if ( $order_a === $order_b ) {
					return strcasecmp( $a->name, $b->name );
				}
				return $order_a < $order_b ? -1 : 1;
			}
		);
		$items = array();
		foreach ( $terms as $term ) {
			$items[] = array(
				'id'     => (int) $term->term_id,
				'parent' => $hierarchical ? (int) $term->parent : 0,
				'title'  => $term->name,
				'meta'   => '/' . $term->slug . ' ・ ' . number_format_i18n( (int) $term->count ) . '件',
				'thumb'  => '',
				'edit'   => get_edit_term_link( $term->term_id, $target ),
				'badge'  => '',
			);
		}
		$total = (int) wp_count_terms(
			array(
				'taxonomy'   => $target,
				'hide_empty' => false,
			)
		);
	} else {
		$hierarchical = is_post_type_hierarchical( $target );
		$posts        = get_posts(
			array(
				'post_type'      => $target,
				'post_status'    => array( 'publish', 'future', 'draft', 'private', 'pending' ),
				'posts_per_page' => $max + 1,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
			)
		);
		$overflow = count( $posts ) > $max;
		$posts    = array_slice( $posts, 0, $max );
		$items    = array();
		foreach ( $posts as $post ) {
			$status_object = get_post_status_object( $post->post_status );
			$items[]       = array(
				'id'     => (int) $post->ID,
				'parent' => $hierarchical ? (int) $post->post_parent : 0,
				'title'  => $post->post_title !== '' ? $post->post_title : '（タイトルなし）',
				'meta'   => '/' . $post->post_name . ' ・ ' . get_the_date( 'Y/m/d', $post ),
				'thumb'  => get_the_post_thumbnail_url( $post, 'thumbnail' ) ? get_the_post_thumbnail_url( $post, 'thumbnail' ) : '',
				'edit'   => get_edit_post_link( $post->ID, 'raw' ),
				'badge'  => ( 'publish' === $post->post_status ) ? '' : ( $status_object ? $status_object->label : $post->post_status ),
			);
		}
		$total = weblock_contents_sort_post_count( $target );
	}

	// 親ごとにグループ化（親の並び順を保つ）。
	$titles = array();
	foreach ( $items as $item ) {
		$titles[ $item['id'] ] = $item['title'];
	}
	$groups = array();
	foreach ( $items as $item ) {
		$parent = $item['parent'];
		if ( ! isset( $groups[ $parent ] ) ) {
			if ( 0 === $parent ) {
				$label = $hierarchical ? 'トップレベル' : '';
			} elseif ( isset( $titles[ $parent ] ) ) {
				$label = '「' . $titles[ $parent ] . '」の子項目';
			} elseif ( 'taxonomy' === $kind ) {
				$parent_term = get_term( $parent, $target );
				$label       = '「' . ( $parent_term && ! is_wp_error( $parent_term ) ? $parent_term->name : '#' . $parent ) . '」の子項目';
			} else {
				$parent_title = get_the_title( $parent );
				$label        = '「' . ( $parent_title !== '' ? $parent_title : '#' . $parent ) . '」の子項目';
			}
			$groups[ $parent ] = array(
				'parent' => $parent,
				'label'  => $label,
				'items'  => array(),
			);
		}
		$groups[ $parent ]['items'][] = $item;
	}
	// トップレベルを先頭に。
	if ( isset( $groups[0] ) ) {
		$top = $groups[0];
		unset( $groups[0] );
		array_unshift( $groups, $top );
	}

	return array(
		'groups'       => array_values( $groups ),
		'total'        => $total,
		'overflow'     => $overflow,
		'hierarchical' => (bool) $hierarchical,
	);
}

function weblock_contents_sort_screen() {
	$current  = weblock_contents_sort_current_target();
	$kind     = $current['kind'];
	$target   = $current['target'];
	$settings = weblock_contents_sort_settings();
	$sorted   = weblock_contents_sort_sorted_targets();
	$can      = $target !== '' && weblock_contents_sort_can_manage( $kind, $target );
	$data     = $can ? weblock_contents_sort_items( $kind, $target ) : null;
	$is_sorted = 'taxonomy' === $kind
		? in_array( $target, $sorted['taxonomies'], true )
		: in_array( $target, $sorted['post_types'], true );
	$target_label = '';
	if ( 'taxonomy' === $kind ) {
		$taxonomy     = get_taxonomy( $target );
		$target_label = $taxonomy ? $taxonomy->labels->name : $target;
	} else {
		$type         = get_post_type_object( $target );
		$target_label = $type ? $type->labels->name : $target;
	}
	?>
	<div class="wrap wb-ui">
		<div class="wb-ui-header">
			<div class="wb-ui-topbar">
				<div class="wb-ui-brand">
					<img class="wb-ui-brand__logo" src="<?php echo esc_url( WEBLOCK_CONTENTS_SORT_URL . 'assets/weblock-logo.png?v=' . WEBLOCK_CONTENTS_SORT_VERSION ); ?>" alt="WeBlock">
					<span class="wb-ui-brand__sep"></span>
					<span class="wb-ui-brand__name">Content Sort</span>
					<span class="wb-ui-brand__version">v<?php echo esc_html( WEBLOCK_CONTENTS_SORT_VERSION ); ?></span>
				</div>
				<nav class="wb-ui-nav">
					<a class="wb-ui-nav__link<?php echo 'post' === $kind ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-contents-sort&kind=post' ) ); ?>">投稿タイプ</a>
					<a class="wb-ui-nav__link<?php echo 'taxonomy' === $kind ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-contents-sort&kind=taxonomy' ) ); ?>">タクソノミー</a>
				</nav>
			</div>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1>並び替え</h1>
					<p class="wb-ui-header__desc">対象を選んで、項目をドラッグ&ドロップで入れ替えて保存してください。保存した順番がサイト上の表示順になります。</p>
				</div>
			</div>
		</div>

		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title"><?php echo 'taxonomy' === $kind ? 'タクソノミーを選ぶ' : '投稿タイプを選ぶ'; ?></h2>
			</div>
			<div class="wbcs-targets">
				<?php if ( 'taxonomy' === $kind ) : ?>
					<?php foreach ( weblock_contents_sort_taxonomies() as $slug => $taxonomy ) : ?>
						<?php $count = (int) wp_count_terms( array( 'taxonomy' => $slug, 'hide_empty' => false ) ); ?>
						<a class="wbcs-target<?php echo $slug === $target ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-contents-sort&kind=taxonomy&target=' . $slug ) ); ?>">
							<?php echo esc_html( $taxonomy->labels->name ); ?>
							<span class="wbcs-target__count"><?php echo esc_html( number_format_i18n( $count ) ); ?>件</span>
							<?php if ( in_array( $slug, $sorted['taxonomies'], true ) ) : ?><span class="wb-ui-badge wb-ui-badge--accent">並び替え済み</span><?php endif; ?>
						</a>
					<?php endforeach; ?>
				<?php else : ?>
					<?php foreach ( weblock_contents_sort_post_types() as $slug => $type ) : ?>
						<a class="wbcs-target<?php echo $slug === $target ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=weblock-contents-sort&kind=post&target=' . $slug ) ); ?>">
							<?php echo esc_html( $type->labels->name ); ?>
							<span class="wbcs-target__count"><?php echo esc_html( number_format_i18n( weblock_contents_sort_post_count( $slug ) ) ); ?>件</span>
							<?php if ( in_array( $slug, $sorted['post_types'], true ) ) : ?><span class="wb-ui-badge wb-ui-badge--accent">並び替え済み</span><?php endif; ?>
						</a>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="wb-ui-card">
			<div class="wb-ui-card__head">
				<h2 class="wb-ui-card__title">自動適用の設定</h2>
				<p class="wb-ui-card__desc">並び替えを保存した対象に、保存した順番をサイト表示へ自動で適用します。テーマやプラグイン側で並び順が明示指定されている場合はそちらが優先されます。</p>
			</div>
			<div class="wbcs-settings">
				<label class="wb-ui-toggle">
					<input type="checkbox" class="wbcs-setting" data-key="auto_posts" <?php checked( $settings['auto_posts'], 1 ); ?> <?php disabled( ! current_user_can( 'manage_options' ) ); ?>>
					投稿の並び順を自動適用
				</label>
				<label class="wb-ui-toggle">
					<input type="checkbox" class="wbcs-setting" data-key="auto_terms" <?php checked( $settings['auto_terms'], 1 ); ?> <?php disabled( ! current_user_can( 'manage_options' ) ); ?>>
					タクソノミーの並び順を自動適用
				</label>
			</div>
			<?php if ( ! current_user_can( 'manage_options' ) ) : ?>
				<p class="wb-ui-desc-text">この設定の変更には管理者権限が必要です。</p>
			<?php endif; ?>
		</div>

		<?php if ( ! $can ) : ?>
			<div class="wb-ui-empty">この対象を並び替える権限がありません。</div>
		<?php elseif ( empty( $data['groups'] ) ) : ?>
			<div class="wb-ui-empty">「<?php echo esc_html( $target_label ); ?>」にはまだ項目がありません。</div>
		<?php else : ?>
			<div class="wb-ui-card" id="wbcs-sorter" data-kind="<?php echo esc_attr( $kind ); ?>" data-target="<?php echo esc_attr( $target ); ?>">
				<div class="wb-ui-card__head wbcs-head">
					<div>
						<h2 class="wb-ui-card__title">「<?php echo esc_html( $target_label ); ?>」の並び替え（<?php echo esc_html( number_format_i18n( $data['total'] ) ); ?>件）</h2>
						<p class="wb-ui-card__desc">
							ドラッグ&ドロップ、または上下ボタンで入れ替えられます。
							<?php if ( $data['hierarchical'] ) : ?>階層があるため、同じ親の中でのみ入れ替えられます。<?php endif; ?>
							<?php if ( $data['overflow'] ) : ?>件数が多いため、先頭<?php echo esc_html( number_format_i18n( WEBLOCK_CONTENTS_SORT_MAX_ITEMS ) ); ?>件のみ表示しています。<?php endif; ?>
							<?php if ( ! $is_sorted ) : ?>まだ並び順は保存されていません。保存するとサイト表示に反映されます。<?php endif; ?>
						</p>
					</div>
					<div class="wbcs-head__actions">
						<input type="search" id="wbcs-search" placeholder="項目を検索" aria-label="項目を検索">
						<button type="button" class="wb-ui-btn wb-ui-btn--primary wbcs-save">保存</button>
					</div>
				</div>

				<div class="wbcs-notice" id="wbcs-notice" hidden></div>

				<?php foreach ( $data['groups'] as $group ) : ?>
					<?php if ( '' !== $group['label'] ) : ?>
						<h3 class="wbcs-group-label"><?php echo esc_html( $group['label'] ); ?></h3>
					<?php endif; ?>
					<ul class="wbcs-list" data-parent="<?php echo esc_attr( $group['parent'] ); ?>">
						<?php foreach ( $group['items'] as $index => $item ) : ?>
							<li class="wbcs-item" draggable="true" data-id="<?php echo esc_attr( $item['id'] ); ?>" data-title="<?php echo esc_attr( mb_strtolower( $item['title'] ) ); ?>">
								<span class="wbcs-handle" aria-hidden="true">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/><circle cx="9" cy="12" r="1.8"/><circle cx="15" cy="12" r="1.8"/><circle cx="9" cy="18" r="1.8"/><circle cx="15" cy="18" r="1.8"/></svg>
								</span>
								<span class="wbcs-number"><?php echo esc_html( $index + 1 ); ?></span>
								<?php if ( '' !== $item['thumb'] ) : ?>
									<img class="wbcs-thumb" src="<?php echo esc_url( $item['thumb'] ); ?>" alt="">
								<?php endif; ?>
								<span class="wbcs-main">
									<span class="wbcs-title"><?php echo esc_html( $item['title'] ); ?></span>
									<span class="wbcs-meta"><?php echo esc_html( $item['meta'] ); ?></span>
								</span>
								<?php if ( '' !== $item['badge'] ) : ?>
									<span class="wb-ui-badge"><?php echo esc_html( $item['badge'] ); ?></span>
								<?php endif; ?>
								<span class="wbcs-move">
									<button type="button" class="wbcs-move-btn" data-dir="-1" aria-label="上へ移動">↑</button>
									<button type="button" class="wbcs-move-btn" data-dir="1" aria-label="下へ移動">↓</button>
								</span>
								<?php if ( $item['edit'] ) : ?>
									<a class="wbcs-edit" href="<?php echo esc_url( $item['edit'] ); ?>">編集</a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>

				<div class="wbcs-footer">
					<button type="button" class="wb-ui-btn wb-ui-btn--primary wbcs-save">保存</button>
					<?php if ( $is_sorted ) : ?>
						<button type="button" class="wb-ui-btn wb-ui-btn--danger" id="wbcs-reset">並び順をリセット</button>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * AJAX共通: nonce確認と対象の取得。
 *
 * @return array{kind:string,target:string}
 */
function weblock_contents_sort_ajax_target() {
	check_ajax_referer( 'weblock_contents_sort', 'nonce' );
	$kind   = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
	$target = isset( $_POST['target'] ) ? sanitize_key( wp_unslash( $_POST['target'] ) ) : '';
	if ( ! in_array( $kind, array( 'post', 'taxonomy' ), true ) || '' === $target ) {
		wp_send_json_error( array( 'message' => '対象が不正です。' ) );
	}
	$valid = 'taxonomy' === $kind
		? isset( weblock_contents_sort_taxonomies()[ $target ] )
		: isset( weblock_contents_sort_post_types()[ $target ] );
	if ( ! $valid || ! weblock_contents_sort_can_manage( $kind, $target ) ) {
		wp_send_json_error( array( 'message' => 'この対象を並び替える権限がありません。' ) );
	}
	return array(
		'kind'   => $kind,
		'target' => $target,
	);
}

function weblock_contents_sort_ajax_save() {
	$current = weblock_contents_sort_ajax_target();
	$kind    = $current['kind'];
	$target  = $current['target'];
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSONをデコード後にIDとして検証する。
	$groups = isset( $_POST['groups'] ) ? json_decode( wp_unslash( $_POST['groups'] ), true ) : null;
	if ( ! is_array( $groups ) ) {
		wp_send_json_error( array( 'message' => '並び順データが不正です。' ) );
	}

	global $wpdb;
	$saved = 0;
	foreach ( $groups as $parent => $ids ) {
		if ( ! is_array( $ids ) ) {
			continue;
		}
		$parent = (int) $parent;
		$order  = 1;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id <= 0 ) {
				continue;
			}
			if ( 'taxonomy' === $kind ) {
				$term = get_term( $id, $target );
				if ( ! $term || is_wp_error( $term ) ) {
					continue;
				}
				if ( get_taxonomy( $target )->hierarchical && (int) $term->parent !== $parent ) {
					continue;
				}
				update_term_meta( $id, '_wb_sort_order', $order );
			} else {
				$post = get_post( $id );
				if ( ! $post || $post->post_type !== $target || ! current_user_can( 'edit_post', $id ) ) {
					continue;
				}
				if ( is_post_type_hierarchical( $target ) && (int) $post->post_parent !== $parent ) {
					continue;
				}
				// save_post の副作用を避けるため menu_order を直接更新する。
				$wpdb->update( $wpdb->posts, array( 'menu_order' => $order ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_post_cache( $id );
			}
			$order++;
			$saved++;
		}
	}
	weblock_contents_sort_mark_sorted( $kind, $target, true );
	wp_send_json_success(
		array(
			'message' => '並び順を保存しました（' . number_format_i18n( $saved ) . '件）。',
		)
	);
}
add_action( 'wp_ajax_weblock_contents_sort_save', 'weblock_contents_sort_ajax_save' );

function weblock_contents_sort_ajax_reset() {
	$current = weblock_contents_sort_ajax_target();
	$kind    = $current['kind'];
	$target  = $current['target'];
	global $wpdb;
	if ( 'taxonomy' === $kind ) {
		$term_ids = get_terms(
			array(
				'taxonomy'         => $target,
				'hide_empty'       => false,
				'fields'           => 'ids',
				'wb_contents_sort' => false,
			)
		);
		if ( ! is_wp_error( $term_ids ) ) {
			foreach ( $term_ids as $term_id ) {
				delete_term_meta( (int) $term_id, '_wb_sort_order' );
			}
		}
	} else {
		$wpdb->update( $wpdb->posts, array( 'menu_order' => 0 ), array( 'post_type' => $target ), array( '%d' ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_flush();
	}
	weblock_contents_sort_mark_sorted( $kind, $target, false );
	wp_send_json_success( array( 'message' => '並び順をリセットしました。' ) );
}
add_action( 'wp_ajax_weblock_contents_sort_reset', 'weblock_contents_sort_ajax_reset' );

function weblock_contents_sort_ajax_settings() {
	check_ajax_referer( 'weblock_contents_sort', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => '設定を変更する権限がありません。' ) );
	}
	$settings = array(
		'auto_posts' => isset( $_POST['auto_posts'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['auto_posts'] ) ) ? 1 : 0,
		'auto_terms' => isset( $_POST['auto_terms'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['auto_terms'] ) ) ? 1 : 0,
	);
	update_option( 'weblock_contents_sort_settings', $settings );
	wp_send_json_success( array( 'message' => '設定を保存しました。' ) );
}
add_action( 'wp_ajax_weblock_contents_sort_settings', 'weblock_contents_sort_ajax_settings' );
