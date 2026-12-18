<?php
/**
 * Contact page (/contact/). Form is provided by コンタクト by WeBlock
 * shortcode in the page content.
 */
get_header();
?>
<section class="wb-pagehead">
	<div class="wb-container">
		<p class="wb-section__eyebrow">Contact</p>
		<h1>お問い合わせ</h1>
		<p>不具合のご報告、使い方の質問、要望など、お気軽にどうぞ。フォーラムでも受け付けています。</p>
	</div>
</section>
<section class="wb-section">
	<div class="wb-container wb-container--narrow">
		<?php while ( have_posts() ) : the_post(); ?>
			<div class="wb-content"><?php the_content(); ?></div>
		<?php endwhile; ?>
	</div>
</section>
<?php get_footer(); ?>
