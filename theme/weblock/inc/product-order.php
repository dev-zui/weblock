<?php
/**
 * Product ordering: drag-and-drop reorder screen for wb_plugin.
 *
 * Order is stored in menu_order (per category, starting at 1).
 * Front-end queries sort by menu_order ASC, date DESC.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Category display order on the reorder screen. */
function weblock_product_order_categories() {
	return array( 'プラグイン', 'テーマ', 'HTMLテンプレート', 'Webアプリ' );
}

/**
 * All products grouped by _wb_category, in current display order.
 * Known categories first (in fixed order), unknown ones appended.
 *
 * @return array<string, WP_Post[]> category label => posts
 */
function weblock_product_order_grouped() {
	$posts = get_posts( array(
		'post_type'      => 'wb_plugin',
		'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
		'posts_per_page' => -1,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	) );
	$groups = array();
	foreach ( weblock_product_order_categories() as $category ) {
		$groups[ $category ] = array();
	}
	foreach ( $posts as $post ) {
		$category = (string) get_post_meta( $post->ID, '_wb_category', true );
		if ( '' === $category ) {
			$category = '未分類';
		}
		if ( ! isset( $groups[ $category ] ) ) {
			$groups[ $category ] = array();
		}
		$groups[ $category ][] = $post;
	}
	// Drop empty known categories, keep order of the rest.
	foreach ( $groups as $category => $items ) {
		if ( empty( $items ) ) {
			unset( $groups[ $category ] );
		}
	}
	return $groups;
}

/* -------------------------------------------------------------------------
 * Admin screen
 * ---------------------------------------------------------------------- */
function weblock_product_order_menu() {
	$hook = add_submenu_page(
		'edit.php?post_type=wb_plugin',
		'プロダクトの並び替え',
		'並び替え',
		'edit_posts',
		'weblock-product-order',
		'weblock_product_order_page'
	);
	add_action( 'admin_enqueue_scripts', function ( $current_hook ) use ( $hook ) {
		if ( $current_hook !== $hook ) {
			return;
		}
		$version = wp_get_theme()->get( 'Version' );
		wp_enqueue_style(
			'weblock-admin-ui',
			get_template_directory_uri() . '/assets/css/admin-ui.css',
			array(),
			$version
		);
		wp_enqueue_style(
			'weblock-product-order',
			get_template_directory_uri() . '/assets/css/product-order.css',
			array( 'weblock-admin-ui' ),
			$version
		);
		wp_enqueue_script(
			'weblock-product-order',
			get_template_directory_uri() . '/assets/js/product-order.js',
			array(),
			$version,
			true
		);
		wp_localize_script( 'weblock-product-order', 'weblockProductOrder', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'weblock_product_order' ),
		) );
	} );
}
add_action( 'admin_menu', 'weblock_product_order_menu' );

function weblock_product_order_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'このページを表示する権限がありません。', 'weblock' ) );
	}
	$groups  = weblock_product_order_grouped();
	$version = wp_get_theme()->get( 'Version' );
	?>
	<div class="wrap wb-ui">
		<div class="wb-ui-header">
			<div class="wb-ui-topbar">
				<div class="wb-ui-brand">
					<img class="wb-ui-brand__logo" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/weblock-logo.png' ); ?>" alt="WeBlock">
					<span class="wb-ui-brand__sep"></span>
					<span class="wb-ui-brand__name">プロダクト</span>
					<span class="wb-ui-brand__version">v<?php echo esc_html( $version ); ?></span>
				</div>
				<nav class="wb-ui-nav" aria-label="プロダクト">
					<a class="wb-ui-nav__link" href="<?php echo esc_url( admin_url( 'edit.php?post_type=wb_plugin' ) ); ?>">一覧</a>
					<a class="wb-ui-nav__link is-active" href="<?php echo esc_url( admin_url( 'edit.php?post_type=wb_plugin&page=weblock-product-order' ) ); ?>" aria-current="page">並び替え</a>
				</nav>
			</div>
			<div class="wb-ui-header__row">
				<div class="wb-ui-header__main">
					<h1>プロダクトの並び替え</h1>
					<p class="wb-ui-header__desc">各カテゴリの中でドラッグ&amp;ドロップして順番を入れ替え、「保存」を押してください。トップページとプロダクト一覧の表示順に反映されます。</p>
				</div>
				<div class="wb-ui-header__actions">
					<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wb-order-save">保存</button>
				</div>
			</div>
		</div>

		<div id="wb-order-notice" class="wb-order-notice" role="status" aria-live="polite" hidden></div>

		<?php if ( empty( $groups ) ) : ?>
			<div class="wb-ui-card"><p class="wb-ui-empty">プロダクトがまだありません。</p></div>
		<?php endif; ?>

		<?php foreach ( $groups as $category => $items ) : ?>
			<div class="wb-ui-card">
				<div class="wb-ui-card__head">
					<h2 class="wb-ui-card__title"><?php echo esc_html( $category ); ?> <span class="wb-ui-badge"><?php echo esc_html( number_format_i18n( count( $items ) ) ); ?>件</span></h2>
				</div>
				<ul class="wb-order-list" data-category="<?php echo esc_attr( $category ); ?>">
					<?php foreach ( $items as $post ) : ?>
						<li class="wb-order-item" draggable="true" data-id="<?php echo esc_attr( $post->ID ); ?>">
							<span class="wb-order-handle" aria-hidden="true">
								<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><circle cx="5" cy="3" r="1.6"/><circle cx="11" cy="3" r="1.6"/><circle cx="5" cy="8" r="1.6"/><circle cx="11" cy="8" r="1.6"/><circle cx="5" cy="13" r="1.6"/><circle cx="11" cy="13" r="1.6"/></svg>
							</span>
							<?php if ( has_post_thumbnail( $post ) ) : ?>
								<?php echo get_the_post_thumbnail( $post, array( 64, 64 ), array( 'class' => 'wb-order-thumb', 'alt' => '' ) ); ?>
							<?php else : ?>
								<span class="wb-order-thumb wb-order-thumb--empty" aria-hidden="true"></span>
							<?php endif; ?>
							<span class="wb-order-main">
								<span class="wb-order-title"><?php echo esc_html( get_the_title( $post ) ); ?></span>
								<span class="wb-order-slug">/products/<?php echo esc_html( $post->post_name ); ?>/</span>
							</span>
							<?php if ( 'publish' !== $post->post_status ) : ?>
								<span class="wb-ui-badge"><?php echo esc_html( get_post_status_object( $post->post_status )->label ); ?></span>
							<?php endif; ?>
							<a class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>">編集</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>

		<div class="wb-ui-footer-actions">
			<button type="button" class="wb-ui-btn wb-ui-btn--primary" id="wb-order-save-bottom">保存</button>
		</div>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Save (AJAX)
 * ---------------------------------------------------------------------- */
function weblock_product_order_save() {
	check_ajax_referer( 'weblock_product_order', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => '権限がありません。' ), 403 );
	}
	$raw = isset( $_POST['order'] ) ? wp_unslash( $_POST['order'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON decoded and validated below.
	$order = json_decode( (string) $raw, true );
	if ( ! is_array( $order ) ) {
		wp_send_json_error( array( 'message' => 'データが不正です。' ), 400 );
	}

	global $wpdb;
	$updated = 0;
	foreach ( $order as $ids ) {
		if ( ! is_array( $ids ) ) {
			continue;
		}
		$position = 1;
		foreach ( $ids as $id ) {
			$id   = absint( $id );
			$post = $id ? get_post( $id ) : null;
			if ( ! $post || 'wb_plugin' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( (int) $post->menu_order !== $position ) {
				// Direct update avoids save_post side effects (revisions, meta boxes).
				$wpdb->update( $wpdb->posts, array( 'menu_order' => $position ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_post_cache( $id );
				$updated++;
			}
			$position++;
		}
	}
	wp_send_json_success( array(
		'message' => '並び順を保存しました。',
		'updated' => $updated,
	) );
}
add_action( 'wp_ajax_weblock_product_order_save', 'weblock_product_order_save' );

/* -------------------------------------------------------------------------
 * Initial order seed (one-time)
 *
 * Fills menu_order from the current display order (date DESC) for
 * categories that have no order set yet, with KISARAGI first among
 * themes. Categories already ordered by hand are left untouched,
 * except that KISARAGI is guaranteed to lead the theme category.
 * ---------------------------------------------------------------------- */
function weblock_product_order_seed() {
	if ( get_option( 'wb_product_order_seed_20261218' ) || ! current_user_can( 'publish_posts' ) ) {
		return;
	}
	global $wpdb;
	foreach ( weblock_product_order_grouped() as $category => $items ) {
		// Current display order within the group is menu_order ASC, date DESC;
		// re-sort by date DESC for the seed baseline.
		$by_date = $items;
		usort( $by_date, function ( $a, $b ) {
			return strtotime( $b->post_date ) <=> strtotime( $a->post_date );
		} );
		if ( 'テーマ' === $category ) {
			// KISARAGI first.
			usort( $by_date, function ( $a, $b ) {
				$a_first = ( 'kisaragi' === $a->post_name ) ? 0 : 1;
				$b_first = ( 'kisaragi' === $b->post_name ) ? 0 : 1;
				return $a_first <=> $b_first;
			} );
		}

		$has_order = false;
		foreach ( $items as $post ) {
			if ( 0 !== (int) $post->menu_order ) {
				$has_order = true;
				break;
			}
		}

		if ( ! $has_order ) {
			$position = 1;
			foreach ( $by_date as $post ) {
				$wpdb->update( $wpdb->posts, array( 'menu_order' => $position ), array( 'ID' => $post->ID ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_post_cache( $post->ID );
				$position++;
			}
		} elseif ( 'テーマ' === $category ) {
			// Hand-ordered already: only guarantee KISARAGI leads.
			$first = $items[0];
			if ( 'kisaragi' !== $first->post_name ) {
				foreach ( $items as $post ) {
					if ( 'kisaragi' === $post->post_name ) {
						$wpdb->update( $wpdb->posts, array( 'menu_order' => (int) $first->menu_order - 1 ), array( 'ID' => $post->ID ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						clean_post_cache( $post->ID );
						break;
					}
				}
			}
		}
	}
	update_option( 'wb_product_order_seed_20261218', 1 );
}
add_action( 'admin_init', 'weblock_product_order_seed' );

/* ベータ版バッジのプロダクトに価格ラベル「無料」が無ければ補う（カード表記統一） */
add_action( 'admin_init', function () {
	if ( get_option( 'wb_beta_price_label_20261218' ) || ! current_user_can( 'publish_posts' ) ) { return; }
	$posts = get_posts( array( 'post_type' => 'wb_plugin', 'posts_per_page' => -1, 'post_status' => 'any' ) );
	foreach ( $posts as $post ) {
		if ( 'ベータ版' === get_post_meta( $post->ID, '_wb_badge', true ) && ! get_post_meta( $post->ID, '_wb_price_label', true ) ) {
			update_post_meta( $post->ID, '_wb_price_label', '無料' );
		}
	}
	update_option( 'wb_beta_price_label_20261218', 1 );
} );
