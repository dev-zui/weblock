<?php
/**
 * KISARAGI front page.
 *
 * 固定ページをフロントページに設定した場合: そのページのブロックコンテンツを
 * 全幅で表示し、下に新着／人気セクション（カスタマイザーでON/OFF）を追加。
 * 最新投稿表示の場合: カスタマイザーのメインビジュアル＋記事セクション。
 *
 * @package KISARAGI
 */

// フロントページにLPテンプレートが指定されている場合はそちらを優先する
// （front-page.php はページテンプレートより優先されるため）。
if ( is_page() && 'page-templates/lp.php' === get_page_template_slug( get_queried_object_id() ) ) {
	include get_theme_file_path( 'page-templates/lp.php' );
	return;
}

get_header();
?>

<?php
/**
 * メインコンテンツの直前に出力する。
 */
do_action( 'kisaragi_before_main' );
?>
<main id="ksg-main" class="ksg-main ksg-main--front">
	<?php
	if ( is_active_sidebar( 'ksg-top-top' ) ) {
		echo '<div class="ksg-container">';
		dynamic_sidebar( 'ksg-top-top' );
		echo '</div>';
	}
	?>
	<?php if ( is_page() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
						<?php
			/**
			 * トップページ固定ページ本文の直前に出力する。
			 *
			 * @param int $post_id 投稿ID。
			 */
			do_action( 'kisaragi_before_front_content', get_the_ID() );
			?>
<div class="ksg-entry__content ksg-front-content">
				<?php the_content(); ?>
			</div>
			<?php
			/**
			 * トップページ固定ページ本文の直後に出力する。
			 *
			 * @param int $post_id 投稿ID。
			 */
			do_action( 'kisaragi_after_front_content', get_the_ID() );
			?>
			<?php
		endwhile;
		?>
	<?php elseif ( kisaragi_mod( 'hero_show' ) ) : ?>
		<?php
		$hero_image = kisaragi_mod( 'hero_image' );
		$hero_style = $hero_image ? ' style="background-image:url(' . esc_url( $hero_image ) . ')"' : '';
		?>
		<?php
		/**
		 * トップページヒーロー（メインビジュアル）の直前に出力する。
		 */
		do_action( 'kisaragi_before_hero' );
		?>
		<section class="ksg-hero is-height-<?php echo esc_attr( kisaragi_mod( 'hero_height' ) ); ?> align-<?php echo esc_attr( kisaragi_mod( 'hero_align' ) ); ?>"<?php echo $hero_style; // phpcs:ignore -- esc_url applied above. ?>>
			<div class="ksg-hero__overlay" style="opacity:<?php echo esc_attr( (int) kisaragi_mod( 'hero_overlay' ) / 100 ); ?>"></div>
			<div class="ksg-hero__inner">
				<?php
				/**
				 * トップページヒーロー内側の先頭に出力する。
				 */
				do_action( 'kisaragi_hero_start' );
				?>

				<?php if ( kisaragi_mod( 'hero_eyebrow' ) ) : ?>
					<p class="ksg-hero__eyebrow"><?php echo esc_html( kisaragi_mod( 'hero_eyebrow' ) ); ?></p>
				<?php endif; ?>
								<?php
				/**
				 * トップページヒーロータイトルの直前に出力する。
				 */
				do_action( 'kisaragi_before_hero_title' );
				?>
<h1 class="ksg-hero__title"><?php echo esc_html( kisaragi_mod( 'hero_title' ) ); ?></h1>
				<?php
				/**
				 * トップページヒーロータイトルの直後に出力する。
				 */
				do_action( 'kisaragi_after_hero_title' );
				?>

				<?php if ( kisaragi_mod( 'hero_sub' ) ) : ?>
					<p class="ksg-hero__sub"><?php echo esc_html( kisaragi_mod( 'hero_sub' ) ); ?></p>
				<?php endif; ?>
				<?php
				/**
				 * トップページヒーローボタンの直前に出力する。
				 */
				do_action( 'kisaragi_before_hero_buttons' );
				?>
				<?php if ( kisaragi_mod( 'hero_btn_text' ) || kisaragi_mod( 'hero_btn2_text' ) ) : ?>
					<div class="ksg-hero__buttons">
						<?php if ( kisaragi_mod( 'hero_btn_text' ) ) : ?>
							<a class="ksg-btn" href="<?php echo esc_url( kisaragi_mod( 'hero_btn_url' ) ? kisaragi_mod( 'hero_btn_url' ) : '#' ); ?>"><?php echo esc_html( kisaragi_mod( 'hero_btn_text' ) ); ?></a>
						<?php endif; ?>
						<?php if ( kisaragi_mod( 'hero_btn2_text' ) ) : ?>
							<a class="ksg-btn ksg-btn--outline-white" href="<?php echo esc_url( kisaragi_mod( 'hero_btn2_url' ) ? kisaragi_mod( 'hero_btn2_url' ) : '#' ); ?>"><?php echo esc_html( kisaragi_mod( 'hero_btn2_text' ) ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php
				/**
				 * トップページヒーローボタンの直後に出力する。
				 */
				do_action( 'kisaragi_after_hero_buttons' );
				?>
				<?php
				/**
				 * トップページヒーロー内側の末尾に出力する。
				 */
				do_action( 'kisaragi_hero_end' );
				?>
			</div>
		</section>
		<?php
		/**
		 * トップページヒーローの直後に出力する。
		 */
		do_action( 'kisaragi_after_hero' );
		?>

	<?php endif; ?>

	<?php kisaragi_pickup_banner(); ?>

	<?php
	$layout  = kisaragi_mod( 'top_layout' );
	$columns = (int) kisaragi_mod( 'top_columns' );
	$layout  = in_array( $layout, array( 'card', 'simple', 'list', 'blog', 'thumb-large', 'text', 'news' ), true ) ? $layout : 'card';
	$class   = 'ksg-posts ksg-posts--' . $layout . ( in_array( $layout, array( 'card', 'simple', 'thumb-large' ), true ) ? ' ksg-posts--cols-' . $columns : '' );

	/**
	 * トップページ記事セクション（ピックアップ・新着・人気）の直前に出力する。
	 */
	do_action( 'kisaragi_before_top_sections' );
	// ピックアップ（先頭固定記事）。
	if ( kisaragi_mod( 'top_pickup_show' ) ) {
		$sticky = get_option( 'sticky_posts' );
		if ( ! empty( $sticky ) ) {
			$pickup_args = array(
				'post_type'           => 'post',
				'post__in'            => $sticky,
				'posts_per_page'      => 3,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			);
			/**
			 * トップページ「ピックアップ」クエリの引数を変更する。
			 *
			 * @param array $pickup_args WP_Query引数。
			 */
			$pickup = new WP_Query( apply_filters( 'kisaragi_top_pickup_query_args', $pickup_args ) );
			if ( $pickup->have_posts() ) :
				?>
				<div class="ksg-container">
					<div class="ksg-section-head">
						<h2 class="ksg-section-head__title"><?php
/**
 * トップページ「ピックアップ」見出し文言を変更する。
 *
 * @param string $title 文言。
 */
echo esc_html( apply_filters( 'kisaragi_top_pickup_title', __( 'ピックアップ', 'kisaragi' ) ) );
?></h2>
					</div>
					<div class="<?php echo esc_attr( $class ); ?>">
						<?php
						while ( $pickup->have_posts() ) :
							$pickup->the_post();
							get_template_part( 'template-parts/post-card', null, array( 'layout' => $layout, 'show_thumb' => ! in_array( $layout, array( 'text', 'news' ), true ) ) );
						endwhile;
						?>
					</div>
				</div>
				<?php
				wp_reset_postdata();
			endif;
		}
	}

	// 新着記事。
	if ( kisaragi_mod( 'top_latest_show' ) ) {
		$latest_args = array(
			'post_type'           => 'post',
			'posts_per_page'      => (int) kisaragi_mod( 'top_latest_count' ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		/**
		 * トップページ「新着記事」クエリの引数を変更する。
		 *
		 * @param array $latest_args WP_Query引数。
		 */
		$latest = new WP_Query( apply_filters( 'kisaragi_top_latest_query_args', $latest_args ) );
		if ( $latest->have_posts() ) :
			$posts_page = get_option( 'page_for_posts' );
			?>
			<div class="ksg-container">
				<div class="ksg-section-head">
					<h2 class="ksg-section-head__title"><?php
/**
 * トップページ「新着記事」見出し文言を変更する。
 *
 * @param string $title 文言。
 */
echo esc_html( apply_filters( 'kisaragi_top_latest_title', __( '新着記事', 'kisaragi' ) ) );
?></h2>
					<?php if ( $posts_page ) : ?>
						<a class="ksg-section-head__more<?php echo 'text' === kisaragi_mod( 'more_link_style' ) ? ' is-text' : ''; ?>" href="<?php echo esc_url( get_permalink( $posts_page ) ); ?>"><?php
/**
 * トップページ「記事一覧へ」リンク文言を変更する。
 *
 * @param string $label 文言。
 */
echo esc_html( apply_filters( 'kisaragi_top_latest_more_label', __( '記事一覧へ →', 'kisaragi' ) ) );
?></a>
					<?php endif; ?>
				</div>
				<div class="<?php echo esc_attr( $class ); ?>">
					<?php
					while ( $latest->have_posts() ) :
						$latest->the_post();
						get_template_part( 'template-parts/post-card', null, array( 'layout' => $layout, 'show_thumb' => ! in_array( $layout, array( 'text', 'news' ), true ) ) );
					endwhile;
					?>
				</div>
			</div>
			<?php
			wp_reset_postdata();
		endif;
	}

	// 人気記事。
	if ( kisaragi_mod( 'top_popular_show' ) ) {
		$popular = kisaragi_popular_query( (int) kisaragi_mod( 'top_popular_count' ) );
		if ( $popular->have_posts() ) :
			?>
			<div class="ksg-container">
				<div class="ksg-section-head">
					<h2 class="ksg-section-head__title"><?php
/**
 * トップページ「人気記事」見出し文言を変更する。
 *
 * @param string $title 文言。
 */
echo esc_html( apply_filters( 'kisaragi_top_popular_title', __( '人気記事', 'kisaragi' ) ) );
?></h2>
				</div>
				<div class="<?php echo esc_attr( $class ); ?>">
					<?php
					while ( $popular->have_posts() ) :
						$popular->the_post();
						get_template_part( 'template-parts/post-card', null, array( 'layout' => $layout, 'show_thumb' => ! in_array( $layout, array( 'text', 'news' ), true ) ) );
					endwhile;
					?>
				</div>
			</div>
			<?php
			wp_reset_postdata();
		endif;
	}

	if ( is_active_sidebar( 'ksg-top' ) ) {
		echo '<div class="ksg-container" style="margin-top:56px">';
		dynamic_sidebar( 'ksg-top' );
		echo '</div>';
	}

	/**
	 * トップページ記事セクションの直後、トップ下部スロットの前に出力する。
	 */
	do_action( 'kisaragi_after_top_sections' );
	kisaragi_output_slot( 'part_top_bottom' );
	?>
<?php
/**
 * メインコンテンツの直後に出力する。
 */
do_action( 'kisaragi_after_main' );
?>
</main>

<?php
get_footer();
