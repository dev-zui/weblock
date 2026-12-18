<?php
/**
 * Post loop with pagination (main query).
 *
 * @package KISARAGI
 *
 * @var array $args layout / columns の上書き（カテゴリー個別設定等）。
 */

$layout  = isset( $args['layout'] ) && $args['layout'] ? $args['layout'] : kisaragi_mod( 'top_layout' );
$layout  = in_array( $layout, array( 'card', 'simple', 'list', 'blog', 'thumb-large', 'text', 'news' ), true ) ? $layout : 'card';
/**
 * 記事一覧のレイアウトを変更する。
 *
 * @param string $layout レイアウト名。
 */
$layout = apply_filters( 'kisaragi_post_list_layout', $layout );
$columns = isset( $args['columns'] ) && $args['columns'] ? (int) $args['columns'] : (int) kisaragi_mod( 'top_columns' );
$columns = 2 === $columns ? 2 : 3;
/**
 * 記事一覧の列数を変更する。
 *
 * @param int    $columns 列数。
 * @param string $layout  レイアウト名。
 */
$columns = (int) apply_filters( 'kisaragi_post_list_columns', $columns, $layout );
$class   = 'ksg-posts ksg-posts--' . $layout;
/**
 * 記事一覧コンテナのクラスを変更する。
 *
 * @param string $class  クラス文字列。
 * @param string $layout レイアウト名。
 */
$class = apply_filters( 'kisaragi_post_list_class', $class, $layout );
if ( in_array( $layout, array( 'card', 'simple', 'thumb-large' ), true ) ) {
	$class .= ' ksg-posts--cols-' . $columns;
}
// ページ送り方式（カスタマイザー「トップページ > 記事一覧のページ送り」）。
$paging = kisaragi_mod( 'archive_paging' );
$paging = in_array( $paging, array( 'pagination', 'async-button', 'async-infinite' ), true ) ? $paging : 'pagination';
$is_async = 'pagination' !== $paging;
if ( have_posts() ) {
	/**
	 * 記事一覧の直前に出力する。
	 *
	 * @param string $layout レイアウト名。
	 */
	do_action( 'kisaragi_before_post_list', $layout );
	?>
	<div class="<?php echo esc_attr( $class ); ?>"<?php echo $is_async ? ' data-ksg-archive-list' : ''; ?>>
		<?php
		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/post-card', null, array(
				'show_thumb' => isset( $args['show_thumb'] ) ? (bool) $args['show_thumb'] : 'text' !== $layout,
				'layout'     => $layout,
			) );
		}
		?>
	</div>
	<?php
	/**
	 * 記事一覧の直後、ページネーションの前に出力する。
	 *
	 * @param string $layout レイアウト名。
	 */
	do_action( 'kisaragi_after_post_list', $layout );
	if ( $is_async ) {
		// 非同期読み込み: 次ページへの通常リンクとして出力し、JSがその場で追加読み込みする。
		// JS無効・読み込み失敗時は通常のページ遷移として機能する。
		global $wp_query;
		$current_page = max( 1, (int) get_query_var( 'paged' ) );
		$max_pages    = max( 1, (int) $wp_query->max_num_pages );
		$next_url     = $current_page < $max_pages ? get_next_posts_page_link( $max_pages ) : '';
		if ( $next_url ) {
			?>
			<div class="ksg-load-more">
				<a class="ksg-load-more__btn" href="<?php echo esc_url( $next_url ); ?>" data-ksg-load-more data-ksg-paging-mode="<?php echo esc_attr( $paging ); ?>" data-ksg-current-page="<?php echo esc_attr( $current_page ); ?>" data-ksg-max-pages="<?php echo esc_attr( $max_pages ); ?>" data-ksg-no-pjax><?php
/**
 * 非同期読み込みボタンの文言を変更する。
 *
 * @param string $label 文言。
 */
echo esc_html( apply_filters( 'kisaragi_load_more_label', __( 'もっと見る', 'kisaragi' ) ) );
?></a>
			</div>
			<?php
		}
	} else {
		$pagination_args = array(
			'mid_size'  => 2,
			'prev_text' => __( '前へ', 'kisaragi' ),
			'next_text' => __( '次へ', 'kisaragi' ),
		);
		/**
		 * ページネーション（paginate_links）の引数を変更する。前へ／次へ文言もここで変更できる。
		 *
		 * @param array $pagination_args 引数。
		 */
		$pagination = paginate_links( apply_filters( 'kisaragi_pagination_args', $pagination_args ) );
		/**
		 * ページネーションHTMLを変更する。
		 *
		 * @param string $pagination HTML。
		 */
		$pagination = apply_filters( 'kisaragi_pagination_html', $pagination );
		if ( $pagination ) {
			echo '<nav class="ksg-pagination" aria-label="' . esc_attr__( 'ページネーション', 'kisaragi' ) . '">' . $pagination . '</nav>'; // phpcs:ignore -- paginate_links output.
		}
	}
} else {
	?>
	<div class="ksg-empty">
		<?php
/**
 * 記事が0件のときの文言を変更する。
 *
 * @param string $message 文言。
 */
?>
		<p><?php echo esc_html( apply_filters( 'kisaragi_empty_message', __( '記事が見つかりませんでした。', 'kisaragi' ) ) ); ?></p>
		<?php get_search_form(); ?>
	</div>
	<?php
}
