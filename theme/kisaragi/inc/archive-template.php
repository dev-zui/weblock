<?php
/**
 * KISARAGI アーカイブテンプレートページ（JIN:R方式）。
 *
 * ブロックエディタで作った固定ページを、投稿タイプアーカイブ／
 * カテゴリー・タグ・タクソノミーのタームアーカイブのテンプレート
 * として紐付けられる。指定時は通常のアーカイブ一覧の代わりに
 * その固定ページの本文を全幅表示する（見出しはページ側で作る前提。
 * パンくずは通常設定に従って表示する）。
 * 未指定・非公開・削除済みの場合は従来表示にフォールバックする。
 *
 * 設定場所:
 * - 投稿タイプ: カスタマイザー「アーカイブテンプレート」
 *   （theme_mod: ksg_archive_template_{投稿タイプ}）
 * - ターム: 各ターム編集画面（term meta: _ksg_archive_template_page）
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * アーカイブテンプレートを設定できる投稿タイプ一覧。
 * アーカイブを持つ公開投稿タイプ＋通常投稿（ブログトップ）。
 *
 * @return WP_Post_Type[] 投稿タイプ名 => オブジェクト。
 */
function kisaragi_archive_template_post_types() {
	$types = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
		if ( 'post' === $type->name || ! empty( $type->has_archive ) ) {
			$types[ $type->name ] = $type;
		}
	}
	/**
	 * アーカイブテンプレートを設定できる投稿タイプ一覧を変更する。
	 *
	 * @param WP_Post_Type[] $types 投稿タイプ名 => オブジェクト。
	 */
	return apply_filters( 'kisaragi_archive_template_post_types', $types );
}

/**
 * 現在のアーカイブに対応するテンプレートページID。
 * タームアーカイブはターム個別設定、投稿タイプアーカイブ／
 * ブログトップはカスタマイザー設定を見る。未指定は0。
 * 著者・日付アーカイブには指定UIがないため常に0（従来表示）。
 *
 * @return int 固定ページID（未指定は0）。
 */
function kisaragi_archive_template_page_id() {
	$page_id = 0;
	$context = array( 'type' => '' );
	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && isset( $term->term_id ) ) {
			$page_id = (int) get_term_meta( $term->term_id, '_ksg_archive_template_page', true );
			$context = array(
				'type'     => 'term',
				'taxonomy' => $term->taxonomy,
				'term_id'  => (int) $term->term_id,
			);
		}
	} elseif ( is_post_type_archive() ) {
		$post_type = get_query_var( 'post_type' );
		if ( is_array( $post_type ) ) {
			$post_type = reset( $post_type );
		}
		if ( $post_type ) {
			$page_id = (int) kisaragi_mod( 'archive_template_' . $post_type );
			$context = array(
				'type'      => 'post_type_archive',
				'post_type' => $post_type,
			);
		}
	} elseif ( is_home() && ! is_front_page() ) {
		$page_id = (int) kisaragi_mod( 'archive_template_post' );
		$context = array(
			'type'      => 'home',
			'post_type' => 'post',
		);
	}
	/**
	 * アーカイブテンプレートページIDを変更する。
	 *
	 * @param int   $page_id 固定ページID（未指定は0）。
	 * @param array $context アーカイブ種別（type / taxonomy / term_id / post_type）。
	 */
	return (int) apply_filters( 'kisaragi_archive_template_page_id', $page_id, $context );
}

/**
 * 現在のアーカイブのテンプレート固定ページ（公開済みのみ）。
 * 未指定・非公開・削除済み・固定ページ以外は null（従来表示）。
 *
 * @return WP_Post|null
 */
function kisaragi_archive_template_page() {
	$page_id = kisaragi_archive_template_page_id();
	$page    = $page_id ? get_post( $page_id ) : null;
	if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status ) {
		$page = null;
	}
	/**
	 * アーカイブテンプレート固定ページを変更する。
	 *
	 * @param WP_Post|null $page 固定ページ（未指定・非公開はnull）。
	 */
	return apply_filters( 'kisaragi_archive_template_page', $page );
}

/**
 * テンプレートページが指定されたアーカイブでは、テーマの
 * archive-template.php を使う（CPT専用テンプレートや
 * プラグイン側テンプレートより優先する）。
 *
 * @param string $template テンプレートファイルパス。
 * @return string
 */
function kisaragi_archive_template_include( $template ) {
	if ( ! ( is_archive() || ( is_home() && ! is_front_page() ) ) ) {
		return $template;
	}
	if ( ! kisaragi_archive_template_page() ) {
		return $template;
	}
	$file = KISARAGI_DIR . '/archive-template.php';
	/**
	 * アーカイブテンプレート表示に使うテンプレートファイルを変更する。
	 *
	 * @param string $file テンプレートファイルパス。
	 */
	$file = apply_filters( 'kisaragi_archive_template_file', $file );
	return file_exists( $file ) ? $file : $template;
}
add_filter( 'template_include', 'kisaragi_archive_template_include', 20 );

/**
 * テンプレート適用中のアーカイブでは、アドミンバーに
 * テンプレート固定ページの編集リンクを出す。
 * WordPress標準ではタームアーカイブで「カテゴリーを編集」等しか
 * 出ず、表示中の見た目を作っている固定ページへ辿れないため。
 *
 * @param WP_Admin_Bar $wp_admin_bar アドミンバー。
 */
function kisaragi_archive_template_admin_bar_menu( $wp_admin_bar ) {
	if ( is_admin() || ! ( is_archive() || ( is_home() && ! is_front_page() ) ) ) {
		return;
	}
	$page = kisaragi_archive_template_page();
	if ( ! $page || ! current_user_can( 'edit_post', $page->ID ) ) {
		return;
	}
	$edit_url = get_edit_post_link( $page->ID, 'raw' );
	if ( ! $edit_url ) {
		return;
	}
	$wp_admin_bar->add_node( array(
		'id'    => 'ksg-edit-archive-template',
		'title' => esc_html__( 'テンプレート固定ページを編集', 'kisaragi' ),
		'href'  => $edit_url,
		'meta'  => array(
			'title' => sprintf(
				/* translators: %s: テンプレート固定ページのタイトル。 */
				__( 'アーカイブテンプレート「%s」を編集', 'kisaragi' ),
				get_the_title( $page )
			),
		),
	) );
}
add_action( 'admin_bar_menu', 'kisaragi_archive_template_admin_bar_menu', 81 );

/**
 * テンプレートページ本文を出力する（archive-template.php から呼ぶ）。
 * パンくずは通常設定（表示ON/OFF・機能停止）に従って表示する。
 */
function kisaragi_render_archive_template_page() {
	$page = kisaragi_archive_template_page();
	if ( ! $page ) {
		return;
	}
	/**
	 * アーカイブテンプレート本文の直前に出力する。
	 *
	 * @param WP_Post $page テンプレート固定ページ。
	 */
	do_action( 'kisaragi_before_archive_template', $page );
	?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-container">
		<?php kisaragi_breadcrumb(); ?>
	</div>
	<div class="ksg-archive-template-page ksg-entry__content">
		<?php
		// ブロック側が固定ページ文脈で描画できるよう一時的に差し替える。
		// メインクエリ（アーカイブの記事）は変更しないため、
		// 記事リストブロックの「アーカイブ連動」はそのまま効く。
		$GLOBALS['post'] = $page; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- 描画後に復元する。
		setup_postdata( $page );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content フィルタ適用済みの本文。
		echo apply_filters( 'the_content', $page->post_content );
		wp_reset_postdata();
		?>
	</div>
</main>
	<?php
	/**
	 * アーカイブテンプレート本文の直後に出力する。
	 *
	 * @param WP_Post $page テンプレート固定ページ。
	 */
	do_action( 'kisaragi_after_archive_template', $page );
}
