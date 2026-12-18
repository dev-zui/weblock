<?php
/**
 * Column card: thumbnail + category + title (SEO-article style).
 */
$wb_cats = get_the_category();
?>
<article class="wb-column-card">
	<a class="wb-column-card__thumb" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'medium_large' ); ?>
		<?php else : ?>
			<span class="wb-column-card__placeholder"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/weblock-favicon.png' ); ?>" alt=""></span>
		<?php endif; ?>
	</a>
	<div class="wb-column-card__body">
		<p class="wb-column-card__meta">
			<?php if ( $wb_cats ) : ?><span class="wb-column-card__cat"><?php echo esc_html( $wb_cats[0]->name ); ?></span><?php endif; ?>
			<time><?php echo esc_html( get_the_date() ); ?></time>
		</p>
		<h3 class="wb-column-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
	</div>
</article>
