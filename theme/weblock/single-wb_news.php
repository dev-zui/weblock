<?php
/**
 * Single news post.
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<section class="wb-pagehead">
		<div class="wb-container wb-container--narrow">
			<p class="wb-breadcrumb"><a href="<?php echo esc_url( home_url( '/news/' ) ); ?>">お知らせ</a> ／ <?php the_title(); ?></p>
			<p class="wb-post__date"><?php echo esc_html( get_the_date() ); ?></p>
			<h1><?php the_title(); ?></h1>
		</div>
	</section>
	<section class="wb-section">
		<div class="wb-container wb-container--narrow">
			<div class="wb-content"><?php the_content(); ?></div>
			<p class="wb-section__more"><a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/news/' ) ); ?>">お知らせ一覧へ</a></p>
		</div>
	</section>
	<?php
endwhile;
get_footer();
