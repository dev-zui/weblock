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
?>
<article <?php post_class( 'ksg-card' . ( $rank ? ' ksg-card--ranked ksg-card--rank-' . $rank : '' ) ); ?>>
	<?php if ( $rank && 'none' !== $rank_badge ) : ?>
		<span class="ksg-rank-badge ksg-rank-badge--<?php echo esc_attr( $rank_badge ); ?>" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: rank number */ __( '%d位', 'kisaragi' ), $rank ) ); ?>"><span class="ksg-rank-badge__num"><?php echo esc_html( $rank ); ?></span><span class="ksg-rank-badge__label"><?php esc_html_e( '位', 'kisaragi' ); ?></span></span>
	<?php endif; ?>
	<?php if ( $show_thumb ) : ?>
		<a class="ksg-card__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php echo kisaragi_thumb_html( 'kisaragi-card' ); // phpcs:ignore -- helper escapes fallback label. ?>
		</a>
	<?php endif; ?>
	<div class="ksg-card__body">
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
		<h2 class="ksg-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php if ( $show_excerpt ) : ?>
			<p class="ksg-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 42, '…' ) ); ?></p>
		<?php endif; ?>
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
						echo esc_html( sprintf( __( '%s回閲覧', 'kisaragi' ), number_format_i18n( (int) get_post_meta( get_the_ID(), '_ksg_views', true ) ) ) );
						?>
					</span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( 'blog' === $layout ) : ?>
			<a class="ksg-card__more" href="<?php the_permalink(); ?>"><?php esc_html_e( '続きを読む', 'kisaragi' ); ?> <span aria-hidden="true">→</span></a>
		<?php endif; ?>
		<?php if ( $rank && 'bar' === $rank_design ) : ?>
			<span class="ksg-rank-bar" aria-hidden="true"><span class="ksg-rank-bar__fill" style="width:<?php echo esc_attr( $rank_ratio ); ?>%"></span></span>
		<?php endif; ?>
	</div>
</article>
