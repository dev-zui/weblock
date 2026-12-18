<?php
/**
 * KISARAGI single post.
 *
 * @package KISARAGI
 */

get_header();
?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-container">
		<?php kisaragi_breadcrumb(); ?>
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
						<?php if ( $cats ) : ?>
							<?php $cat_color = kisaragi_term_color( $cats[0]->term_id ); ?>
							<a class="ksg-entry__cat" href="<?php echo esc_url( get_term_link( $cats[0] ) ); ?>"<?php echo $cat_color ? ' style="' . esc_attr( 'color:' . $cat_color ) . '"' : ''; ?>><?php echo esc_html( $cats[0]->name ); ?></a>
						<?php endif; ?>
						<?php
						$thumb_above_title = kisaragi_post_thumb_above_title( $post_id );
						if ( $thumb_above_title && kisaragi_has_entry_thumb( $post_id ) && ! kisaragi_post_thumb_hidden( $post_id ) ) :
							?>
							<?php echo kisaragi_entry_thumb_html( $post_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>
						<?php if ( ! kisaragi_post_title_hidden( $post_id ) ) : ?>
							<h1 class="ksg-entry__title"><?php the_title(); ?></h1>
						<?php endif; ?>
						<div class="ksg-entry__meta">
							<span>
								<?php esc_html_e( '投稿日', 'kisaragi' ); ?>：
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
							</span>
							<?php if ( kisaragi_mod( 'updated_date' ) && get_the_modified_date( 'Ymd' ) !== get_the_date( 'Ymd' ) ) : ?>
								<span>
									<?php esc_html_e( '更新日', 'kisaragi' ); ?>：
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
									echo esc_html( sprintf( __( '約%d分で読めます', 'kisaragi' ), kisaragi_reading_time() ) );
									?>
								</span>
							<?php endif; ?>
						</div>

						<?php if ( ! $thumb_above_title && kisaragi_has_entry_thumb( $post_id ) && ! kisaragi_post_thumb_hidden( $post_id ) ) : ?>
							<?php echo kisaragi_entry_thumb_html( $post_id ); // phpcs:ignore -- helper escapes attributes. ?>
						<?php endif; ?>

						<?php if ( ! kisaragi_setting( 'stop_pr' ) && kisaragi_post_show_override( $post_id, '_ksg_pr_mode', 'pr_show', '_ksg_show_pr' ) ) : ?>
							<span class="ksg-pr"><?php echo esc_html( kisaragi_post_pr_text( $post_id ) ); ?></span>
						<?php endif; ?>

						<?php kisaragi_widget_area( 'ksg-article-top' ); ?>
						<?php kisaragi_output_slot( 'part_article_top', 'ad_article_top' ); ?>

						<div class="ksg-entry__content">
							<?php
							the_content();
							wp_link_pages( array(
								'before' => '<nav class="ksg-pagination">',
								'after'  => '</nav>',
							) );
							?>
						</div>

						<?php kisaragi_output_slot( 'part_article_bottom', 'ad_article_bottom' ); ?>

						<?php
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

						<?php if ( kisaragi_post_show_override( $post_id, '_ksg_share_mode', 'share_show' ) ) : ?>
							<?php
							$share_url   = rawurlencode( get_permalink() );
							$share_title = rawurlencode( get_the_title() );
							?>
							<div class="ksg-share">
								<span class="ksg-share__label"><?php esc_html_e( 'シェアする', 'kisaragi' ); ?></span>
								<a href="https://twitter.com/intent/tweet?url=<?php echo esc_attr( $share_url ); ?>&text=<?php echo esc_attr( $share_title ); ?>" target="_blank" rel="noopener"><?php echo kisaragi_sns_icon( 'x' ); // phpcs:ignore -- static SVG. ?>X</a>
								<a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo esc_attr( $share_url ); ?>" target="_blank" rel="noopener"><?php echo kisaragi_sns_icon( 'facebook' ); // phpcs:ignore ?>Facebook</a>
								<a href="https://social-plugins.line.me/lineit/share?url=<?php echo esc_attr( $share_url ); ?>" target="_blank" rel="noopener"><?php echo kisaragi_sns_icon( 'line' ); // phpcs:ignore ?>LINE</a>
								<button type="button" data-ksg-copy="<?php echo esc_url( get_permalink() ); ?>"><?php echo kisaragi_sns_icon( 'link' ); // phpcs:ignore ?><?php esc_html_e( 'リンクをコピー', 'kisaragi' ); ?></button>
							</div>
						<?php endif; ?>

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
									<a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php esc_html_e( 'この著者の記事一覧 →', 'kisaragi' ); ?></a>
								</div>
							</div>
						<?php endif; ?>

						<?php
						$prev = get_previous_post();
						$next = get_next_post();
						if ( $prev || $next ) :
							?>
							<nav class="ksg-post-nav" aria-label="<?php esc_attr_e( '前後の記事', 'kisaragi' ); ?>">
								<?php if ( $prev ) : ?>
									<a href="<?php echo esc_url( get_permalink( $prev ) ); ?>">
										<span class="ksg-post-nav__label"><?php echo esc_html( $is_news ? __( '← 前のお知らせ', 'kisaragi' ) : __( '← 前の記事', 'kisaragi' ) ); ?></span>
										<?php echo esc_html( get_the_title( $prev ) ); ?>
									</a>
								<?php else : ?>
									<span></span>
								<?php endif; ?>
								<?php if ( $next ) : ?>
									<a class="ksg-post-nav__next" href="<?php echo esc_url( get_permalink( $next ) ); ?>">
										<span class="ksg-post-nav__label"><?php echo esc_html( $is_news ? __( '次のお知らせ →', 'kisaragi' ) : __( '次の記事 →', 'kisaragi' ) ); ?></span>
										<?php echo esc_html( get_the_title( $next ) ); ?>
									</a>
								<?php endif; ?>
							</nav>
						<?php endif; ?>

						<?php
						kisaragi_widget_area( 'ksg-related-before' );
						if ( kisaragi_post_show_override( $post_id, '_ksg_related_mode', 'related_show' ) ) {
							$related_count = max( 1, (int) kisaragi_mod( 'related_count' ) );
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
								$related_query = new WP_Query( $related_args );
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
									?>
									<div class="ksg-section-head">
										<h2 class="ksg-section-head__title"><?php echo esc_html( $is_news ? __( '関連するお知らせ', 'kisaragi' ) : __( '関連記事', 'kisaragi' ) ); ?></h2>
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
						if ( post_type_supports( get_post_type(), 'comments' ) && ( comments_open() || get_comments_number() ) ) {
							comments_template();
						}
						?>
					</article>
					<?php
				endwhile;
				?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
