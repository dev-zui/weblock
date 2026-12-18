<?php
/**
 * Single column article.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$wb_cats = get_the_category();
	?>
	<section class="wb-pagehead">
		<div class="wb-container wb-container--narrow">
			<p class="wb-breadcrumb"><a href="<?php echo esc_url( home_url( '/column/' ) ); ?>">コラム</a><?php if ( $wb_cats ) : ?> ／ <?php echo esc_html( $wb_cats[0]->name ); ?><?php endif; ?></p>
			<p class="wb-column-card__meta">
				<?php if ( $wb_cats ) : ?><span class="wb-column-card__cat"><?php echo esc_html( $wb_cats[0]->name ); ?></span><?php endif; ?>
				<time><?php echo esc_html( get_the_date() ); ?></time>
			</p>
			<h1><?php the_title(); ?></h1>
		</div>
	</section>
	<section class="wb-section">
		<div class="wb-container wb-container--narrow">
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="wb-article-thumb"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>
			<div class="wb-content"><?php the_content(); ?></div>
			<p class="wb-section__more"><a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/column/' ) ); ?>">コラム一覧へ</a></p>
		</div>
	</section>
	<?php
endwhile;
get_footer();
