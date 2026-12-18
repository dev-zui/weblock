<?php
/**
 * Front page: product catalogue (plugins & themes), about.
 */
get_header();
?>

<section class="wb-hero">
	<div class="wb-container wb-hero__inner wb-hero__inner--center">
		<div class="wb-hero__copy">
			<p class="wb-hero__eyebrow">WeBlock Products</p>
			<h1>プラグインとテーマで、<br><span class="wb-nowrap">サイト制作を</span><span class="wb-accent wb-nowrap">もっと自由に</span></h1>
			<p class="wb-hero__lead">WordPressのプラグインとテーマのプロダクトを届けるブランドです。</p>
			<div class="wb-hero__actions">
				<a class="wb-btn wb-btn--primary wb-btn--lg" href="<?php echo esc_url( home_url( '/products/' ) ); ?>">プロダクトを見る</a>
				<a class="wb-btn wb-btn--ghost wb-btn--lg" href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">フォーラム</a>
			</div>
			<ul class="wb-hero__points">
				<li>テーマ不問のプラグイン</li>
				<li>ブロック内直接編集</li>
				<li>完全無料</li>
			</ul>
		</div>
		</div>
</section>


<section class="wb-news-strip">
	<div class="wb-container">
		<div class="wb-news-strip__head">
			<h2>お知らせ</h2>
			<a href="<?php echo esc_url( home_url( '/news/' ) ); ?>">一覧を見る →</a>
		</div>
		<?php
		$wb_news = new WP_Query( array( 'post_type' => 'wb_news', 'posts_per_page' => 3 ) );
		if ( $wb_news->have_posts() ) :
			?>
			<ul class="wb-news-list">
				<?php while ( $wb_news->have_posts() ) : $wb_news->the_post(); ?>
					<li>
						<time><?php echo esc_html( get_the_date() ); ?></time>
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</li>
				<?php endwhile; wp_reset_postdata(); ?>
			</ul>
			<?php
		endif;
		?>
	</div>
</section>

<section class="wb-section" id="plugins">
	<div class="wb-container">
		<p class="wb-section__eyebrow">Plugins</p>
		<h2 class="wb-section__title">WordPressプラグイン</h2>
		<p class="wb-section__lead">インストールだけで使える、完全無料のWordPressプラグインです。各プロダクトのページで、機能の詳細と実際の表示例を紹介しています。</p>
		<div class="wb-grid wb-grid--3">
			<?php
			$wb_products = new WP_Query( array(
				'post_type'      => 'wb_plugin',
				'posts_per_page' => 3,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'meta_query'     => array( array( 'key' => '_wb_category', 'value' => 'プラグイン' ) ),
			) );
			if ( $wb_products->have_posts() ) :
				while ( $wb_products->have_posts() ) :
					$wb_products->the_post();
					get_template_part( 'template-parts/plugin-card' );
				endwhile;
				wp_reset_postdata();
			else :
				?>
				<p class="wb-section__empty">プラグインは準備中です。</p>
				<?php
			endif;
			?>
		</div>
		<p class="wb-section__more"><a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/products/#plugins' ) ); ?>">WordPressプラグインをすべて見る</a></p>
	</div>
</section>

<section class="wb-section wb-section--dark" id="themes">
	<div class="wb-container">
		<p class="wb-section__eyebrow">Themes</p>
		<h2 class="wb-section__title">WordPressテーマ</h2>
		<p class="wb-section__lead">ブロックエディタで自由にサイトを作れるWordPressテーマです。</p>
		<div class="wb-grid wb-grid--3">
			<?php
			$wb_products = new WP_Query( array(
				'post_type'      => 'wb_plugin',
				'posts_per_page' => 3,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'meta_query'     => array( array( 'key' => '_wb_category', 'value' => 'テーマ' ) ),
			) );
			if ( $wb_products->have_posts() ) :
				while ( $wb_products->have_posts() ) :
					$wb_products->the_post();
					get_template_part( 'template-parts/plugin-card' );
				endwhile;
				wp_reset_postdata();
			else :
				?>
				<p class="wb-section__empty">テーマは近日公開予定です。</p>
				<?php
			endif;
			?>
		</div>
		<p class="wb-section__more"><a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/products/#themes' ) ); ?>">WordPressテーマをすべて見る</a></p>
	</div>
</section>


<?php foreach ( array(
	array( 'templates', 'HTML Templates', 'HTMLテンプレート', '業種ごとのホームページ用HTMLテンプレートです。実際の表示を見て、zipでダウンロードできます。', 'HTMLテンプレート', 'HTMLテンプレートをすべて見る', false ),
	array( 'tools', 'Web Apps', 'Webアプリ', 'ブラウザでそのまま使える、完全無料のWebアプリです。会員登録は不要です。', 'Webアプリ', 'Webアプリをすべて見る', true ),
) as $wb_sec ) : ?>
<section class="wb-section<?php echo $wb_sec[6] ? ' wb-section--dark' : ''; ?>" id="<?php echo esc_attr( $wb_sec[0] ); ?>">
	<div class="wb-container">
		<p class="wb-section__eyebrow"><?php echo esc_html( $wb_sec[1] ); ?></p>
		<h2 class="wb-section__title"><?php echo esc_html( $wb_sec[2] ); ?></h2>
		<p class="wb-section__lead"><?php echo esc_html( $wb_sec[3] ); ?></p>
		<div class="wb-grid wb-grid--3">
			<?php
			$wb_products = new WP_Query( array(
				'post_type'      => 'wb_plugin',
				'posts_per_page' => 3,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'meta_query'     => array( array( 'key' => '_wb_category', 'value' => $wb_sec[4] ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			) );
			if ( $wb_products->have_posts() ) :
				while ( $wb_products->have_posts() ) :
					$wb_products->the_post();
					get_template_part( 'template-parts/plugin-card' );
				endwhile;
				wp_reset_postdata();
			endif;
			?>
		</div>
		<p class="wb-section__more"><a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/products/#' . $wb_sec[0] ) ); ?>"><?php echo esc_html( $wb_sec[5] ); ?></a></p>
	</div>
</section>
<?php endforeach; ?>

<section class="wb-section" id="column">
	<div class="wb-container">
		<p class="wb-section__eyebrow">Column</p>
		<h2 class="wb-section__title">コラム</h2>
		<?php
		$wb_columns = new WP_Query( array(
			'post_type'      => 'post',
			'posts_per_page' => 3,
		) );
		if ( $wb_columns->have_posts() ) :
			?>
			<div class="wb-grid wb-grid--3">
				<?php
				while ( $wb_columns->have_posts() ) :
					$wb_columns->the_post();
					get_template_part( 'template-parts/column-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php
		endif;
		?>
		<p class="wb-section__more"><a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/column/' ) ); ?>">コラム一覧を見る</a></p>
	</div>
</section>

<section class="wb-section" id="forum">
	<div class="wb-container">
		<p class="wb-section__eyebrow">Forum</p>
		<h2 class="wb-section__title">フォーラム</h2>
		<p class="wb-section__lead">プロダクトの不具合報告、使い方の質問、要望を受け付けています。投稿には会員登録（無料）が必要です。</p>
		<div class="wb-grid wb-grid--3">
			<div class="wb-feature">
				<h3>不具合の報告</h3>
				<p>動かない・表示が崩れるなど、プロダクトの不具合はこちらへ。環境もあわせて教えてください。</p>
				<p class="wb-product__link"><a href="<?php echo esc_url( home_url( '/forum/bug-report/' ) ); ?>">フォーラムへ →</a></p>
			</div>
			<div class="wb-feature">
				<h3>使い方の質問</h3>
				<p>設定方法や使い方で困ったら、まずこちらで質問してください。</p>
				<p class="wb-product__link"><a href="<?php echo esc_url( home_url( '/forum/questions/' ) ); ?>">フォーラムへ →</a></p>
			</div>
			<div class="wb-feature">
				<h3>要望・リクエスト</h3>
				<p>こんな機能がほしい、こんなブロックがほしい、という声を聞かせてください。</p>
				<p class="wb-product__link"><a href="<?php echo esc_url( home_url( '/forum/requests/' ) ); ?>">フォーラムへ →</a></p>
			</div>
		</div>
	</div>
</section>

<?php get_footer(); ?>
