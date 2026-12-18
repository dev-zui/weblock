<?php
/**
 * Post card (card / list / thumb-large / text layouts share this markup).
 *
 * @package KISARAGI
 *
 * @var array $args show_date / show_cat / show_excerpt / show_author /
 *                  show_views / show_thumb (default true except author/views)
 */

$show_date    = ! isset( $args['show_date'] ) || $args['show_date'];
$show_cat     = ! isset( $args['show_cat'] ) || $args['show_cat'];
$show_excerpt = ! isset( $args['show_excerpt'] ) || $args['show_excerpt'];
$show_author  = ! empty( $args['show_author'] );
$show_views   = ! empty( $args['show_views'] );
$show_thumb   = ! isset( $args['show_thumb'] ) || $args['show_thumb'];
$layout       = isset( $args['layout'] ) ? $args['layout'] : 'card';
// ランキング明示バッジ（記事リスト／スライダーの人気順デザイン用）。
// rank が 0 のときは描画しない（標準デザインは CSS カウンターの ::before）。
$rank         = isset( $args['rank'] ) ? (int) $args['rank'] : 0;
$rank_badge   = isset( $args['rank_badge'] ) ? $args['rank_badge'] : '';
$rank_design  = isset( $args['rank_design'] ) ? $args['rank_design'] : '';
$rank_ratio   = isset( $args['rank_ratio'] ) ? max( 0, min( 100, (int) $args['rank_ratio'] ) ) : 0;
// 通常投稿はカテゴリー、お知らせはお知らせカテゴリーを表示する。
$cats         = kisaragi_post_display_terms();
$cat_color    = $cats ? kisaragi_term_color( $cats[0]->term_id ) : '';
/**
 * 記事カードの表示オプション（日付・カテゴリー・抜粋・著者・閲覧数・サムネイル）を変更する。
 *
 * @param array  $options array( 'show_date'=>bool, 'show_cat'=>bool, 'show_excerpt'=>bool, 'show_author'=>bool, 'show_views'=>bool, 'show_thumb'=>bool )。
 * @param int    $post_id 投稿ID。
 * @param string $layout  レイアウト名。
 */
$card_options = apply_filters( 'kisaragi_post_card_options', array(
	'show_date'    => $show_date,
	'show_cat'     => $show_cat,
	'show_excerpt' => $show_excerpt,
	'show_author'  => $show_author,
	'show_views'   => $show_views,
	'show_thumb'   => $show_thumb,
), get_the_ID(), $layout );
$show_date    = ! empty( $card_options['show_date'] );
$show_cat     = ! empty( $card_options['show_cat'] );
$show_excerpt = ! empty( $card_options['show_excerpt'] );
$show_author  = ! empty( $card_options['show_author'] );
$show_views   = ! empty( $card_options['show_views'] );
$show_thumb   = ! empty( $card_options['show_thumb'] );
/**
 * 記事カードのクラスを変更する。
 *
 * @param string $card_class クラス文字列。
 * @param int    $post_id    投稿ID。
 * @param string $layout     レイアウト名。
 */
$card_class = apply_filters( 'kisaragi_post_card_class', 'ksg-card' . ( $rank ? ' ksg-card--ranked ksg-card--rank-' . $rank : '' ), get_the_ID(), $layout );
?>
<?php
/**
 * 記事カードの直前に出力する。
 *
 * @param int    $post_id 投稿ID。
 * @param string $layout  レイアウト名。
 */
do_action( 'kisaragi_before_post_card', get_the_ID(), $layout );
?>
<article <?php post_class( $card_class ); ?>>
	<?php
	/**
	 * 記事カード内側の先頭に出力する。
	 *
	 * @param int    $post_id 投稿ID。
	 * @param string $layout  レイアウト名。
	 */
	do_action( 'kisaragi_post_card_start', get_the_ID(), $layout );
	?>

	<?php if ( $rank && 'none' !== $rank_badge ) : ?>
		<span class="ksg-rank-badge ksg-rank-badge--<?php echo esc_attr( $rank_badge ); ?>" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: rank number */ __( '%d位', 'kisaragi' ), $rank ) ); ?>"><span class="ksg-rank-badge__num"><?php echo esc_html( $rank ); ?></span><span class="ksg-rank-badge__label"><?php esc_html_e( '位', 'kisaragi' ); ?></span></span>
	<?php endif; ?>
	<?php
	/**
	 * 記事カードのサムネイルの直前に出力する。
	 *
	 * @param int    $post_id 投稿ID。
	 * @param string $layout  レイアウト名。
	 */
	do_action( 'kisaragi_before_card_thumb', get_the_ID(), $layout );
	?>
	<?php if ( $show_thumb ) : ?>
		<a class="ksg-card__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php echo kisaragi_thumb_html( 'kisaragi-card' ); // phpcs:ignore -- helper escapes fallback label. ?>
		</a>
	<?php endif; ?>
	<?php
	/**
	 * 記事カードのサムネイルの直後、本文エリアの前に出力する。
	 *
	 * @param int    $post_id 投稿ID。
	 * @param string $layout  レイアウト名。
	 */
	do_action( 'kisaragi_after_card_thumb', get_the_ID(), $layout );
	?>
	<div class="ksg-card__body">
		<?php
		/**
		 * 記事カード本文エリアの先頭に出力する。
		 *
		 * @param int    $post_id 投稿ID。
		 * @param string $layout  レイアウト名。
		 */
		do_action( 'kisaragi_card_body_start', get_the_ID(), $layout );
		?>

		<?php if ( 'news' === $layout && ( $show_date || ( $show_cat && $cats ) ) ) : ?>
			<div class="ksg-card__news-meta">
				<?php if ( $show_date ) : ?>
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d' ) ); ?></time>
				<?php endif; ?>
				<?php if ( $show_cat && $cats ) : ?>
					<a class="ksg-card__news-cat" href="<?php echo esc_url( get_term_link( $cats[0] ) ); ?>"<?php echo $cat_color ? ' style="' . esc_attr( 'background-color:' . $cat_color ) . '"' : ''; ?>><?php echo esc_html( $cats[0]->name ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( 'news' !== $layout && $show_cat && $cats ) : ?>
			<a class="ksg-card__cat" href="<?php echo esc_url( get_term_link( $cats[0] ) ); ?>"<?php echo $cat_color ? ' style="' . esc_attr( 'color:' . $cat_color ) . '"' : ''; ?>><?php echo esc_html( $cats[0]->name ); ?></a>
		<?php endif; ?>
				<?php
		/**
		 * 記事カードのタイトルの直前に出力する。
		 *
		 * @param int    $post_id 投稿ID。
		 * @param string $layout  レイアウト名。
		 */
		do_action( 'kisaragi_before_card_title', get_the_ID(), $layout );
		?>
<h2 class="ksg-card__title"><a href="<?php the_permalink(); ?>"><?php
/**
 * 記事カードのタイトル文言を変更する。
 *
 * @param string $title   文言。
 * @param int    $post_id 投稿ID。
 * @param string $layout  レイアウト名。
 */
echo esc_html( apply_filters( 'kisaragi_post_card_title', get_the_title(), get_the_ID(), $layout ) );
?></a></h2>
		<?php
		/**
		 * 記事カードのタイトルの直後に出力する。
		 *
		 * @param int    $post_id 投稿ID。
		 * @param string $layout  レイアウト名。
		 */
		do_action( 'kisaragi_after_card_title', get_the_ID(), $layout );
		?>

		<?php if ( $show_excerpt ) : ?>
			<p class="ksg-card__excerpt"><?php
/**
 * 記事カードの抜粋文言を変更する。
 *
 * @param string $excerpt 文言。
 * @param int    $post_id 投稿ID。
 * @param string $layout  レイアウト名。
 */
echo esc_html( apply_filters( 'kisaragi_post_card_excerpt', wp_trim_words( get_the_excerpt(), 42, '…' ), get_the_ID(), $layout ) );
?></p>
		<?php endif; ?>
		<?php
		/**
		 * 記事カードのメタ情報（日付・著者・閲覧数）の直前に出力する。
		 *
		 * @param int    $post_id 投稿ID。
		 * @param string $layout  レイアウト名。
		 */
		do_action( 'kisaragi_before_card_meta', get_the_ID(), $layout );
		?>
		<?php if ( ( $show_date && 'news' !== $layout ) || $show_author || $show_views ) : ?>
			<div class="ksg-card__meta">
				<?php if ( $show_date && 'news' !== $layout ) : ?>
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<?php endif; ?>
				<?php if ( $show_author ) : ?>
					<span><?php echo esc_html( kisaragi_author_name() ); ?></span>
				<?php endif; ?>
				<?php if ( $show_views ) : ?>
					<span>
						<?php
						/* translators: %s: view count */
						$views_text = sprintf( __( '%s回閲覧', 'kisaragi' ), number_format_i18n( (int) get_post_meta( get_the_ID(), '_ksg_views', true ) ) );
/**
 * 記事カードの閲覧数文言を変更する。
 *
 * @param string $views_text 文言。
 * @param int    $post_id    投稿ID。
 */
echo esc_html( apply_filters( 'kisaragi_post_card_views_text', $views_text, get_the_ID() ) );
						?>
					</span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php
		/**
		 * 記事カードのメタ情報の直後に出力する。
		 *
		 * @param int    $post_id 投稿ID。
		 * @param string $layout  レイアウト名。
		 */
		do_action( 'kisaragi_after_card_meta', get_the_ID(), $layout );
		?>
		<?php if ( 'blog' === $layout ) : ?>
			<a class="ksg-card__more" href="<?php the_permalink(); ?>"><?php
/**
 * 記事カード（ブログレイアウト）の「続きを読む」文言を変更する。
 *
 * @param string $label   文言。
 * @param int    $post_id 投稿ID。
 */
echo esc_html( apply_filters( 'kisaragi_post_card_more_label', __( '続きを読む', 'kisaragi' ), get_the_ID() ) );
?> <span aria-hidden="true">→</span></a>
		<?php endif; ?>
		<?php if ( $rank && 'bar' === $rank_design ) : ?>
			<span class="ksg-rank-bar" aria-hidden="true"><span class="ksg-rank-bar__fill" style="width:<?php echo esc_attr( $rank_ratio ); ?>%"></span></span>
		<?php endif; ?>
		<?php
		/**
		 * 記事カード本文エリアの末尾に出力する。
		 *
		 * @param int    $post_id 投稿ID。
		 * @param string $layout  レイアウト名。
		 */
		do_action( 'kisaragi_card_body_end', get_the_ID(), $layout );
		?>
	</div>
	<?php
	/**
	 * 記事カード内側の末尾に出力する。
	 *
	 * @param int    $post_id 投稿ID。
	 * @param string $layout  レイアウト名。
	 */
	do_action( 'kisaragi_post_card_end', get_the_ID(), $layout );
	?>
</article>
<?php
/**
 * 記事カードの直後に出力する。
 *
 * @param int    $post_id 投稿ID。
 * @param string $layout  レイアウト名。
 */
do_action( 'kisaragi_after_post_card', get_the_ID(), $layout );
?>

