<?php
/**
 * お知らせ一覧（/news/ とお知らせカテゴリーアーカイブ共通）。
 *
 * 日付＋カテゴリピル＋タイトルのニュースリスト形式で表示する
 * （記事リストの「ニュースリスト」レイアウトと見た目を揃える）。
 *
 * @package KISARAGI
 *
 * @var array $args title / description の上書き。
 */

$ksg_news_title = isset( $args['title'] ) && $args['title'] ? $args['title'] : __( 'お知らせ', 'kisaragi' );
/**
 * お知らせ一覧ページの見出し文言を変更する。
 *
 * @param string $ksg_news_title 文言。
 */
$ksg_news_title = apply_filters( 'kisaragi_news_archive_title', $ksg_news_title );
$ksg_news_desc  = isset( $args['description'] ) ? $args['description'] : '';
$ksg_news_terms = get_terms( array(
	'taxonomy'   => kisaragi_news_taxonomy(),
	'hide_empty' => true,
) );
$ksg_current_term = is_tax( kisaragi_news_taxonomy() ) ? get_queried_object() : null;
?>
<?php
/**
 * メインコンテンツの直前に出力する。
 */
do_action( 'kisaragi_before_main' );
?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-container">
		<?php kisaragi_breadcrumb(); ?>
		<div class="<?php echo esc_attr( kisaragi_layout_class() ); ?>">
			<div class="ksg-content">
								<?php
				/**
				 * お知らせ一覧見出しの直前に出力する。
				 */
				do_action( 'kisaragi_before_news_archive_head' );
				?>
<div class="ksg-page-head">
					<h1 class="ksg-page-head__title"><?php echo esc_html( $ksg_news_title ); ?></h1>
					<?php if ( $ksg_news_desc ) : ?>
						<div class="ksg-page-head__desc"><?php echo $ksg_news_desc; // phpcs:ignore -- term description (filtered). ?></div>
					<?php endif; ?>
				</div>
								<?php
				/**
				 * お知らせ一覧見出しの直後、カテゴリー絞り込みの前に出力する。
				 */
				do_action( 'kisaragi_after_news_archive_head' );
				?>
<?php if ( $ksg_news_terms && ! is_wp_error( $ksg_news_terms ) ) : ?>
					<nav class="ksg-news-cats" aria-label="<?php esc_attr_e( 'お知らせカテゴリー', 'kisaragi' ); ?>">
						<a class="ksg-news-cats__item<?php echo $ksg_current_term ? '' : ' is-current'; ?>" href="<?php echo esc_url( get_post_type_archive_link( kisaragi_news_post_type() ) ); ?>"><?php
/**
 * お知らせカテゴリー絞り込みの「すべて」文言を変更する。
 *
 * @param string $label 文言。
 */
echo esc_html( apply_filters( 'kisaragi_news_all_label', __( 'すべて', 'kisaragi' ) ) );
?></a>
						<?php foreach ( $ksg_news_terms as $ksg_news_term ) : ?>
							<?php $ksg_is_current = $ksg_current_term && (int) $ksg_current_term->term_id === (int) $ksg_news_term->term_id; ?>
							<a class="ksg-news-cats__item<?php echo $ksg_is_current ? ' is-current' : ''; ?>" href="<?php echo esc_url( get_term_link( $ksg_news_term ) ); ?>"<?php echo $ksg_is_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $ksg_news_term->name ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
				<?php get_template_part( 'template-parts/post-loop', null, array( 'layout' => 'news', 'show_thumb' => false ) ); ?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
<?php
/**
 * メインコンテンツの直後に出力する。
 */
do_action( 'kisaragi_after_main' );
?>
</main>
