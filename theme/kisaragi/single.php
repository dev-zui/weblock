<?php
/**
 * KISARAGI single post.
 *
 * @package KISARAGI
 */

get_header();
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
			<?php
			/**
			 * 記事・固定ページ全体（article要素）の直前に出力する。
			 */
			do_action( 'kisaragi_before_entry' );
			?>

		<div class="<?php echo esc_attr( kisaragi_layout_class() ); ?>">
			<div class="ksg-content">
				<?php
				while ( have_posts() ) :
					the_post();
					$post_id = get_the_ID();
					// お知らせ（ksg_news）もこのテンプレートで表示する。
					// カテゴリーは投稿タイプに応じたタクソノミーから取る。
					$is_news = kisaragi_news_post_type() === get_post_type();
					$cats    = kisaragi_post_display_terms();
					?>
					<article <?php post_class( 'ksg-entry' ); ?>>
						<?php
						/**
						 * 記事内側の先頭に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_entry_start', $post_id );
						?>

												<?php
						/**
						 * 記事カテゴリー表示の直前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_post_category', $post_id );
						?>
<?php if ( $cats ) : ?>
							<?php $cat_color = kisaragi_term_color( $cats[0]->term_id ); ?>
							<a class="ksg-entry__cat" href="<?php echo esc_url( get_term_link( $cats[0] ) ); ?>"<?php echo $cat_color ? ' style="' . esc_attr( 'color:' . $cat_color ) . '"' : ''; ?>><?php echo esc_html( $cats[0]->name ); ?></a>
						<?php endif; ?>
						<?php
						/**
						 * 記事カテゴリー表示の直後に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_post_category', $post_id );
						?>
						<?php
						$thumb_above_title = kisaragi_post_thumb_above_title( $post_id );
						if ( $thumb_above_title && kisaragi_has_entry_thumb( $post_id ) && ! kisaragi_post_thumb_hidden( $post_id ) ) :
							?>
							<?php echo kisaragi_entry_thumb_html( $post_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>
												<?php
						/**
						 * 記事タイトルの直前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_post_title', $post_id );
						?>
<?php if ( ! kisaragi_post_title_hidden( $post_id ) ) : ?>
							<h1 class="ksg-entry__title"><?php the_title(); ?></h1>
						<?php endif; ?>
												<?php
						/**
						 * 記事タイトルの直後、メタ情報の前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_post_title', $post_id );
						?>
						<?php
						/**
						 * 記事メタ情報（投稿日・更新日・著者・読了時間）の直前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_post_meta', $post_id );
						?>
<div class="ksg-entry__meta">
							<span>
								<?php
/**
 * 「投稿日」ラベル文言を変更する。
 *
 * @param string $label 文言。
 */
echo esc_html( apply_filters( 'kisaragi_posted_date_label', __( '投稿日', 'kisaragi' ) ) );
?>：
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
							</span>
							<?php if ( kisaragi_mod( 'updated_date' ) && get_the_modified_date( 'Ymd' ) !== get_the_date( 'Ymd' ) ) : ?>
								<span>
									<?php
/**
 * 「更新日」ラベル文言を変更する。
 *
 * @param string $label 文言。
 */
echo esc_html( apply_filters( 'kisaragi_updated_date_label', __( '更新日', 'kisaragi' ) ) );
?>：
									<time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>"><?php echo esc_html( get_the_modified_date() ); ?></time>
								</span>
							<?php endif; ?>
							<?php if ( ! $is_news ) : ?>
								<a class="ksg-entry__author" href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php echo get_avatar( get_the_author_meta( 'ID' ), 24 ); ?><span><?php echo esc_html( kisaragi_author_name() ); ?></span></a>
							<?php endif; ?>
							<?php if ( ! $is_news && kisaragi_mod( 'reading_time' ) ) : ?>
								<span>
									<?php
									/* translators: %d: minutes */
									$reading_text = sprintf( __( '約%d分で読めます', 'kisaragi' ), kisaragi_reading_time() );
/**
 * 読了時間の表示文言を変更する。
 *
 * @param string $reading_text 文言。
 * @param int    $post_id      投稿ID。
 */
echo esc_html( apply_filters( 'kisaragi_reading_time_text', $reading_text, $post_id ) );
									?>
								</span>
							<?php endif; ?>
						</div>

												<?php
						/**
						 * 記事メタ情報の直後に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_post_meta', $post_id );
						?>
						<?php
						/**
						 * 記事アイキャッチ（タイトル下表示時）の直前に出力する。タイトル上表示時は kisaragi_before_post_title が目安。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_post_thumb', $post_id );
						?>
<?php if ( ! $thumb_above_title && kisaragi_has_entry_thumb( $post_id ) && ! kisaragi_post_thumb_hidden( $post_id ) ) : ?>
							<?php echo kisaragi_entry_thumb_html( $post_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>

												<?php
						/**
						 * 記事アイキャッチの直後、PR表記の前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_post_thumb', $post_id );
						?>
						<?php
						/**
						 * PR表記の直前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_pr_label', $post_id );
						?>
<?php if ( ! kisaragi_setting( 'stop_pr' ) && kisaragi_post_show_override( $post_id, '_ksg_pr_mode', 'pr_show', '_ksg_show_pr' ) ) : ?>
							<span class="ksg-pr"><?php echo esc_html( kisaragi_post_pr_text( $post_id ) ); ?></span>
						<?php endif; ?>

												<?php
						/**
						 * PR表記の直後、本文上部エリアの前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_pr_label', $post_id );
						?>
<?php kisaragi_widget_area( 'ksg-article-top' ); ?>
						<?php kisaragi_output_slot( 'part_article_top', 'ad_article_top' ); ?>

												<?php
						/**
						 * 記事本文の直前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_before_content', $post_id );
						?>
<div class="ksg-entry__content">
							<?php
							the_content();
							wp_link_pages( array(
								'before' => '<nav class="ksg-pagination">',
								'after'  => '</nav>',
							) );
							?>
						</div>

												<?php
						/**
						 * 記事本文の直後、本文下部スロットの前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_content', $post_id );
						?>
<?php kisaragi_output_slot( 'part_article_bottom', 'ad_article_bottom' ); ?>

						<?php
						/** 記事タグ一覧の直前に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_before_post_tags', $post_id );
$tags = get_the_tags();
						if ( $tags ) :
							?>
							<div class="ksg-tags">
								<?php foreach ( $tags as $tag ) : ?>
									<?php $tag_color = kisaragi_term_color( $tag->term_id ); ?>
									<a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>"<?php echo $tag_color ? ' style="' . esc_attr( 'color:' . $tag_color . ';border-color:' . $tag_color ) . '"' : ''; ?>>#<?php echo esc_html( $tag->name ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

												<?php
						/**
						 * 記事タグ一覧の直後、シェアエリアの前に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_post_tags', $post_id );
						?>
<?php if ( kisaragi_post_show_override( $post_id, '_ksg_share_mode', 'share_show' ) ) : ?>
							<?php
							/**
							 * シェアエリアの直前に出力する。
							 *
							 * @param int $post_id 投稿ID。
							 */
							do_action( 'kisaragi_before_share', $post_id );
							$share_url   = rawurlencode( get_permalink() );
							$share_title = rawurlencode( get_the_title() );
							$share_items = array(
								'x'        => array( 'label' => 'X', 'icon' => 'x', 'url' => 'https://twitter.com/intent/tweet?url=' . $share_url . '&text=' . $share_title ),
								'facebook' => array( 'label' => 'Facebook', 'icon' => 'facebook', 'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . $share_url ),
								'line'     => array( 'label' => 'LINE', 'icon' => 'line', 'url' => 'https://social-plugins.line.me/lineit/share?url=' . $share_url ),
								'copy'     => array( 'label' => __( 'リンクをコピー', 'kisaragi' ), 'icon' => 'link', 'url' => get_permalink() ),
							);
							/**
							 * シェアボタン一覧を変更する（追加・削除・順序変更）。copyキーはコピーボタンになる。
							 *
							 * @param array $share_items キー => array( 'label'=>ラベル, 'icon'=>SNSアイコン名, 'url'=>URL )。
							 * @param int   $post_id     投稿ID。
							 */
							$share_items = apply_filters( 'kisaragi_share_buttons', $share_items, $post_id );
							/**
							 * シェアエリアの見出し文言を変更する。空文字で非表示。
							 *
							 * @param string $label   文言。
							 * @param int    $post_id 投稿ID。
							 */
							$share_label = apply_filters( 'kisaragi_share_label', __( 'シェアする', 'kisaragi' ), $post_id );
							?>
							<div class="ksg-share">
								<?php if ( $share_label ) : ?>
									<span class="ksg-share__label"><?php echo esc_html( $share_label ); ?></span>
								<?php endif; ?>
								<?php foreach ( $share_items as $share_key => $share_item ) : ?>
									<?php if ( 'copy' === $share_key ) : ?>
										<button type="button" data-ksg-copy="<?php echo esc_url( $share_item['url'] ); ?>"><?php echo kisaragi_sns_icon( $share_item['icon'] ); // phpcs:ignore -- static SVG. ?><?php echo esc_html( $share_item['label'] ); ?></button>
									<?php else : ?>
										<a href="<?php echo esc_url( $share_item['url'] ); ?>" target="_blank" rel="noopener"><?php echo kisaragi_sns_icon( $share_item['icon'] ); // phpcs:ignore -- static SVG. ?><?php echo esc_html( $share_item['label'] ); ?></a>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
							<?php
							/**
							 * シェアエリアの直後に出力する。
							 *
							 * @param int $post_id 投稿ID。
							 */
							do_action( 'kisaragi_after_share', $post_id );
							?>
						<?php endif; ?>

												<?php
						/**
						 * 著者ボックスの直前に出力する。
						 *
						 * @param int $post_id   投稿ID。
						 * @param int $author_id 著者ID。
						 */
						do_action( 'kisaragi_before_author_box', $post_id, (int) get_the_author_meta( 'ID' ) );
						?>
<?php if ( ! $is_news && kisaragi_mod( 'author_box' ) ) : ?>
							<div class="ksg-author">
								<?php echo get_avatar( get_the_author_meta( 'ID' ), 88 ); ?>
								<div>
									<p class="ksg-author__name"><?php echo esc_html( kisaragi_author_name() ); ?></p>
									<?php $ksg_author_job_title = kisaragi_author_job_title( get_the_author_meta( 'ID' ) ); ?>
									<?php if ( $ksg_author_job_title ) : ?>
										<p class="ksg-author__title"><?php echo esc_html( $ksg_author_job_title ); ?></p>
									<?php endif; ?>
									<?php if ( get_the_author_meta( 'description' ) ) : ?>
										<p class="ksg-author__bio"><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
									<?php endif; ?>
									<?php echo kisaragi_author_sns_html( get_the_author_meta( 'ID' ) ); // phpcs:ignore -- helper escapes URLs and labels. ?>
									<a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php
/**
 * 著者ボックスの「この著者の記事一覧」リンク文言を変更する。
 *
 * @param string $label     文言。
 * @param int    $author_id 著者ID。
 */
echo esc_html( apply_filters( 'kisaragi_author_archive_link_label', __( 'この著者の記事一覧 →', 'kisaragi' ), (int) get_the_author_meta( 'ID' ) ) );
?></a>
								</div>
							</div>
						<?php endif; ?>

						<?php
						/** 著者ボックスの直後、前後記事ナビの前に出力する。
 *
 * @param int $post_id   投稿ID。
 * @param int $author_id 著者ID。
 */
do_action( 'kisaragi_after_author_box', $post_id, (int) get_the_author_meta( 'ID' ) );
/** 前後記事ナビの直前に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_before_prev_next', $post_id );
$prev = get_previous_post();
						$next = get_next_post();
						if ( $prev || $next ) :
							?>
							<nav class="ksg-post-nav" aria-label="<?php esc_attr_e( '前後の記事', 'kisaragi' ); ?>">
								<?php if ( $prev ) : ?>
									<a href="<?php echo esc_url( get_permalink( $prev ) ); ?>">
										<span class="ksg-post-nav__label"><?php
/**
 * 「前の記事」ラベル文言を変更する。
 *
 * @param string $label   文言。
 * @param bool   $is_news お知らせかどうか。
 */
echo esc_html( apply_filters( 'kisaragi_prev_post_label', $is_news ? __( '← 前のお知らせ', 'kisaragi' ) : __( '← 前の記事', 'kisaragi' ), $is_news ) );
?></span>
										<?php echo esc_html( get_the_title( $prev ) ); ?>
									</a>
								<?php else : ?>
									<span></span>
								<?php endif; ?>
								<?php if ( $next ) : ?>
									<a class="ksg-post-nav__next" href="<?php echo esc_url( get_permalink( $next ) ); ?>">
										<span class="ksg-post-nav__label"><?php
/**
 * 「次の記事」ラベル文言を変更する。
 *
 * @param string $label   文言。
 * @param bool   $is_news お知らせかどうか。
 */
echo esc_html( apply_filters( 'kisaragi_next_post_label', $is_news ? __( '次のお知らせ →', 'kisaragi' ) : __( '次の記事 →', 'kisaragi' ), $is_news ) );
?></span>
										<?php echo esc_html( get_the_title( $next ) ); ?>
									</a>
								<?php endif; ?>
							</nav>
						<?php endif; ?>

						<?php
						/** 前後記事ナビの直後、関連記事エリアの前に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_after_prev_next', $post_id );
kisaragi_widget_area( 'ksg-related-before' );
						if ( kisaragi_post_show_override( $post_id, '_ksg_related_mode', 'related_show' ) ) {
							$related_count = max( 1, (int) kisaragi_mod( 'related_count' ) );
/**
 * 関連記事の表示件数を変更する。
 *
 * @param int $related_count 件数。
 * @param int $post_id       投稿ID。
 */
$related_count = max( 1, (int) apply_filters( 'kisaragi_related_count', $related_count, $post_id ) );
							$cat_ids       = $cats ? wp_list_pluck( $cats, 'term_id' ) : array();
							$related_ids   = array();
							$related_type  = $is_news ? kisaragi_news_post_type() : 'post';
							if ( $cat_ids ) {
								$related_args = array(
									'post_type'           => $related_type,
									'posts_per_page'      => $related_count,
									'post__not_in'        => array( $post_id ),
									'ignore_sticky_posts' => true,
									'no_found_rows'       => true,
									'fields'              => 'ids',
								);
								if ( $is_news ) {
									$related_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- 同カテゴリーの関連表示に必要。
										array(
											'taxonomy' => kisaragi_news_taxonomy(),
											'field'    => 'term_id',
											'terms'    => $cat_ids,
										),
									);
								} else {
									$related_args['category__in'] = $cat_ids;
								}
								/**
								 * 関連記事クエリ（同カテゴリー）の引数を変更する。
								 *
								 * @param array $related_args WP_Query引数。
								 * @param int   $post_id      投稿ID。
								 */
								$related_query = new WP_Query( apply_filters( 'kisaragi_related_query_args', $related_args, $post_id ) );
								$related_ids   = $related_query->posts;
							}
							// 同カテゴリで不足する分は新着記事で補う（セクションが空にならないように）。
							if ( count( $related_ids ) < $related_count ) {
								$fill_query = new WP_Query( array(
									'post_type'           => $related_type,
									'posts_per_page'      => $related_count - count( $related_ids ),
									'post__not_in'        => array_merge( array( $post_id ), $related_ids ),
									'ignore_sticky_posts' => true,
									'no_found_rows'       => true,
									'fields'              => 'ids',
								) );
								$related_ids = array_merge( $related_ids, $fill_query->posts );
							}
							if ( $related_ids ) {
								$related = new WP_Query( array(
									'post_type'           => $related_type,
									'posts_per_page'      => $related_count,
									'post__in'            => $related_ids,
									'orderby'             => 'post__in',
									'ignore_sticky_posts' => true,
									'no_found_rows'       => true,
								) );
								if ( $related->have_posts() ) :
/** 関連記事セクションの直前に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_before_related', $post_id );
/** 関連記事セクションの見出し文言を変更する。
 *
 * @param string $title   文言。
 * @param int    $post_id 投稿ID。
 */
$related_title = apply_filters( 'kisaragi_related_title', $is_news ? __( '関連するお知らせ', 'kisaragi' ) : __( '関連記事', 'kisaragi' ), $post_id );
									?>
									<div class="ksg-section-head">
										<h2 class="ksg-section-head__title"><?php echo esc_html( $related_title ); ?></h2>
									</div>
									<div class="ksg-posts ksg-posts--card ksg-posts--cols-3">
										<?php
										while ( $related->have_posts() ) :
											$related->the_post();
											get_template_part( 'template-parts/post-card' );
										endwhile;
										?>
									</div>
									<?php
									wp_reset_postdata();
/** 関連記事セクションの直後に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_after_related', $post_id );
								endif;
							}
						}
						kisaragi_widget_area( 'ksg-related-after' );
						?>

						<?php
						if ( is_active_sidebar( 'ksg-article-under' ) ) {
							echo '<div style="margin-top:48px">';
							dynamic_sidebar( 'ksg-article-under' );
							echo '</div>';
						}
						?>

						<?php
						/** コメントエリアの直前に出力する。
 *
 * @param int $post_id 投稿ID。
 */
do_action( 'kisaragi_before_comments', $post_id );
if ( post_type_supports( get_post_type(), 'comments' ) && ( comments_open() || get_comments_number() ) ) {
							comments_template();
						}
						/** コメントエリアの直後に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_after_comments', $post_id );
						?>
						<?php
						/**
						 * 記事・固定ページ内側の末尾に出力する。
						 *
						 * @param int $post_id 投稿ID。
						 */
						do_action( 'kisaragi_entry_end', $post_id );
						?>
					</article>
					<?php
					/**
					 * 記事・固定ページ全体（article要素）の直後に出力する。
					 *
					 * @param int $post_id 投稿ID。
					 */
					do_action( 'kisaragi_after_entry', $post_id );
					?>

					<?php
				endwhile;
				?>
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
<?php
get_footer();
