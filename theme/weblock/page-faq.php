<?php
/**
 * FAQ page (/faq/).
 */
get_header();
?>
<section class="wb-pagehead">
	<div class="wb-container">
		<p class="wb-section__eyebrow">FAQ</p>
		<h1>よくある質問</h1>
		<p>解決しない場合は<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">お問い合わせ</a>からご連絡ください。</p>
	</div>
</section>
<section class="wb-section">
	<div class="wb-container wb-container--narrow">
		<?php foreach ( weblock_faqs() as $wb_faq ) : ?>
			<details class="wb-faq">
				<summary><?php echo esc_html( $wb_faq['q'] ); ?></summary>
				<p><?php echo esc_html( $wb_faq['a'] ); ?></p>
			</details>
		<?php endforeach; ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<div class="wb-content wb-mt"><?php the_content(); ?></div>
		<?php endwhile; ?>
	</div>
</section>
<?php get_footer(); ?>
