<?php
/**
 * KISARAGI author archive.
 *
 * @package KISARAGI
 */

get_header();
$author = get_queried_object();
?>
<?php
/**
 * メインコンテンツの直前に出力する。
 */
do_action( 'kisaragi_before_main' );
?>
<main id="ksg-main" class="ksg-main">
	<div class="ksg-container">
		<?php kisaragi_breadcrumb(); ?>
		<div class="<?php echo esc_attr( kisaragi_layout_class() ); ?>">
			<div class="ksg-content">
								<?php
				/**
				 * 著者ページのプロフィール欄の直前に出力する。
				 *
				 * @param int $author_id 著者ID。
				 */
				do_action( 'kisaragi_before_author_profile', (int) $author->ID );
				?>
<div class="ksg-author" style="margin-top:0">
					<?php echo get_avatar( $author->ID, 96 ); ?>
					<div>
						<h1 class="ksg-author__name"><?php echo esc_html( kisaragi_author_name( $author->ID ) ); ?></h1>
						<?php $ksg_author_job_title = kisaragi_author_job_title( $author->ID ); ?>
						<?php if ( $ksg_author_job_title ) : ?>
							<p class="ksg-author__title"><?php echo esc_html( $ksg_author_job_title ); ?></p>
						<?php endif; ?>
						<?php if ( $author->description ) : ?>
							<p class="ksg-author__bio"><?php echo esc_html( $author->description ); ?></p>
						<?php endif; ?>
						<?php echo kisaragi_author_sns_html( $author->ID ); // phpcs:ignore -- helper escapes URLs and labels. ?>
					</div>
				</div>
								<?php
				/**
				 * 著者ページのプロフィール欄の直後、記事一覧の前に出力する。
				 *
				 * @param int $author_id 著者ID。
				 */
				do_action( 'kisaragi_after_author_profile', (int) $author->ID );
				?>
<?php get_template_part( 'template-parts/post-loop' ); ?>
			</div>
			<?php get_sidebar(); ?>
		</div>
	</div>
<?php
/**
 * メインコンテンツの直後に出力する。
 */
do_action( 'kisaragi_after_main' );
?>
</main>
<?php
get_footer();
