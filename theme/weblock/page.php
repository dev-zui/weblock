<?php get_header(); ?>
<section class="wb-pagehead">
	<div class="wb-container">
		<h1><?php the_title(); ?></h1>
	</div>
</section>
<section class="wb-section">
	<div class="wb-container wb-container--narrow">
		<div class="wb-content">
			<?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
		</div>
	</div>
</section>
<?php get_footer(); ?>
