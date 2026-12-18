<?php
/**
 * Product catalogue archive (/products/): split into plugins & themes.
 */
get_header();

$wb_sections = array(
	array(
		'eyebrow'  => 'Plugins',
		'title'    => 'WordPressプラグイン',
		'lead'     => 'インストールだけで使える、完全無料のWordPressプラグインです。',
		'category' => 'プラグイン',
		'empty'    => 'プラグインは準備中です。',
		'dark'     => false,
		'id'       => 'plugins',
	),
	array(
		'eyebrow'  => 'Themes',
		'title'    => 'WordPressテーマ',
		'lead'     => 'ブロックエディタで自由にサイトを作れるWordPressテーマです。',
		'category' => 'テーマ',
		'empty'    => 'テーマは近日公開予定です。',
		'dark'     => true,
		'id'       => 'themes',
	),
	array(
		'eyebrow'  => 'HTML Templates',
		'title'    => 'HTMLテンプレート',
		'lead'     => '業種ごとのホームページ用HTMLテンプレートです。実際の表示を見て、zipでダウンロードできます。',
		'category' => 'HTMLテンプレート',
		'empty'    => 'HTMLテンプレートは準備中です。',
		'dark'     => false,
		'id'       => 'templates',
	),
	array(
		'eyebrow'  => 'Web Apps',
		'title'    => 'Webアプリ',
		'lead'     => 'ブラウザでそのまま使える、完全無料のWebアプリです。会員登録は不要です。',
		'category' => 'Webアプリ',
		'empty'    => 'Webアプリは準備中です。',
		'dark'     => true,
		'id'       => 'tools',
	),
);
?>
<section class="wb-pagehead">
	<div class="wb-container wb-pagehead__row">
		<div>
		<p class="wb-section__eyebrow">Products</p>
		<h1>プロダクト</h1>
		<p>WordPressのプラグインとテーマ、HTMLテンプレート、Webアプリのプロダクト一覧です。各プロダクトのページで、機能の詳細と実際の表示例を紹介しています。</p>
		</div>
		<?php echo do_shortcode( '[weblock_search post_type="wb_plugin" meta_key="_wb_category" title="プロダクトを検索" display="modal"]' ); ?>
	</div>
</section>
<?php foreach ( $wb_sections as $wb_section ) : ?>
<section class="wb-section<?php echo $wb_section['dark'] ? ' wb-section--dark' : ''; ?>" id="<?php echo esc_attr( $wb_section['id'] ); ?>">
	<div class="wb-container">
		<p class="wb-section__eyebrow"><?php echo esc_html( $wb_section['eyebrow'] ); ?></p>
		<h2 class="wb-section__title"><?php echo esc_html( $wb_section['title'] ); ?></h2>
		<p class="wb-section__lead"><?php echo esc_html( $wb_section['lead'] ); ?></p>
		<?php
		$wb_products = new WP_Query( array(
			'post_type'      => 'wb_plugin',
			'posts_per_page' => -1,
			'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'meta_query'     => array( array( 'key' => '_wb_category', 'value' => $wb_section['category'] ) ),
		) );
		if ( $wb_products->have_posts() ) :
			?>
			<div class="wb-grid wb-grid--3">
				<?php
				while ( $wb_products->have_posts() ) :
					$wb_products->the_post();
					get_template_part( 'template-parts/plugin-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php
		else :
			?>
			<p class="wb-section__empty"><?php echo esc_html( $wb_section['empty'] ); ?></p>
			<?php
		endif;
		?>
	</div>
</section>
<?php endforeach; ?>
<?php get_footer(); ?>
