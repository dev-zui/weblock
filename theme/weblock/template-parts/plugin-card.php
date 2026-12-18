<?php
/**
 * Product card. Used inside the loop for wb_plugin posts (products).
 */
$wb_badge    = get_post_meta( get_the_ID(), '_wb_badge', true );
$wb_price    = get_post_meta( get_the_ID(), '_wb_price_label', true );
$wb_category = get_post_meta( get_the_ID(), '_wb_category', true );
$wb_features = get_post_meta( get_the_ID(), '_wb_features', true );
$wb_is_free  = ( '無料' === $wb_badge || '無料' === $wb_price );
?>
<article class="wb-card wb-product-card">
	<?php if ( in_array( $wb_category, array( 'テーマ', 'Webアプリ', 'HTMLテンプレート' ), true ) && has_post_thumbnail() ) : ?>
		<a class="wb-product-card__thumb" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php the_post_thumbnail( 'large' ); ?></a>
	<?php endif; ?>
	<div class="wb-card__head">
		<?php if ( ! in_array( $wb_category, array( 'テーマ', 'Webアプリ', 'HTMLテンプレート' ), true ) && has_post_thumbnail() ) : ?>
			<span class="wb-product-card__icon"><?php the_post_thumbnail( 'thumbnail' ); ?></span>
		<?php else : ?>
			<span class="wb-card__icon" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
		<?php endif; ?>
		<?php if ( $wb_badge ) : ?>
			<span class="wb-badge<?php echo $wb_is_free ? ' wb-badge--free' : ' wb-badge--pro'; ?>"><?php echo esc_html( $wb_badge ); ?></span>
		<?php endif; ?>
	</div>
	<?php if ( $wb_category ) : ?>
		<p class="wb-card__category"><?php echo esc_html( $wb_category ); ?></p>
	<?php endif; ?>
	<h3 class="wb-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
	<div class="wb-card__foot">
		<?php if ( $wb_price && $wb_price !== $wb_badge ) : ?>
			<span class="wb-card__price"><?php echo esc_html( $wb_price ); ?></span>
		<?php endif; ?>
		<a class="wb-card__link" href="<?php the_permalink(); ?>">詳細を見る →</a>
	</div>
</article>
