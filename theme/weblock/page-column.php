<?php
/**
 * Column archive (/column/).
 */
get_header();

$wb_paged = max( 1, get_query_var( 'paged' ) );
$wb_query = new WP_Query( array(
	'post_type'      => 'post',
	'posts_per_page' => 12,
	'paged'          => $wb_paged,
) );
?>
<section class="wb-pagehead">
	<div class="wb-container">
		<p class="wb-section__eyebrow">Column</p>
		<h1>コラム</h1>
		<p>WordPressのプラグイン・テーマ開発や、サイト制作に役立つ話を書いていきます。</p>
	</div>
</section>
<section class="wb-section">
	<div class="wb-container">
		<?php if ( $wb_query->have_posts() ) : ?>
			<div class="wb-grid wb-grid--3">
				<?php
				while ( $wb_query->have_posts() ) :
					$wb_query->the_post();
					get_template_part( 'template-parts/column-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php
			echo '<nav class="wb-pagination">' . paginate_links( array(
				'total'   => $wb_query->max_num_pages,
				'current' => $wb_paged,
			) ) . '</nav>';
			?>
		<?php else : ?>
			<p>記事はまだありません。</p>
		<?php endif; ?>
	</div>
</section>
<?php get_footer(); ?>
