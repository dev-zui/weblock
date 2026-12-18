<?php get_header(); ?>
<section class="wb-pagehead">
	<div class="wb-container">
		<h1><?php echo esc_html( is_home() ? 'お知らせ' : get_the_archive_title() ); ?></h1>
	</div>
</section>
<section class="wb-section">
	<div class="wb-container wb-container--narrow">
		<?php if ( have_posts() ) : ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<article class="wb-post">
					<p class="wb-post__date"><?php echo esc_html( get_the_date() ); ?></p>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
				</article>
			<?php endwhile; ?>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p>記事はまだありません。</p>
		<?php endif; ?>
	</div>
</section>
<?php get_footer(); ?>
