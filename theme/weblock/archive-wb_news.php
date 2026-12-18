<?php
/**
 * News archive (/news/).
 */
get_header();
?>
<section class="wb-pagehead">
	<div class="wb-container">
		<p class="wb-section__eyebrow">News</p>
		<h1>お知らせ</h1>
		<p>プロダクトの公開・アップデートなどのお知らせです。</p>
	</div>
</section>
<section class="wb-section">
	<div class="wb-container wb-container--narrow">
		<?php if ( have_posts() ) : ?>
			<ul class="wb-news-list wb-news-list--archive">
				<?php while ( have_posts() ) : the_post(); ?>
					<li>
						<time><?php echo esc_html( get_the_date() ); ?></time>
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</li>
				<?php endwhile; ?>
			</ul>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p>お知らせはまだありません。</p>
		<?php endif; ?>
	</div>
</section>
<?php get_footer(); ?>
