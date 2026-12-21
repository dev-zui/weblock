<?php
/**
 * KISARAGI archive（カテゴリー個別設定に対応）。
 *
 * @package KISARAGI
 */

get_header();

$ksg_term        = get_queried_object();
$ksg_term_id     = ( $ksg_term && isset( $ksg_term->term_id ) ) ? (int) $ksg_term->term_id : 0;
$ksg_is_category = is_category() && $ksg_term_id;
$ksg_term_color  = $ksg_term_id ? kisaragi_term_color( $ksg_term_id ) : '';
$ksg_term_image  = $ksg_is_category ? esc_url( get_term_meta( $ksg_term_id, '_ksg_term_image', true ) ) : '';
$ksg_desc_pos    = $ksg_is_category ? get_term_meta( $ksg_term_id, '_ksg_term_desc_position', true ) : '';
$ksg_desc_html   = get_the_archive_description();
$ksg_loop_args   = array();
if ( $ksg_is_category ) {
	$ksg_layout = get_term_meta( $ksg_term_id, '_ksg_term_layout', true );
	if ( $ksg_layout ) {
		$ksg_loop_args['layout'] = $ksg_layout;
	}
}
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
				<?php if ( $ksg_is_category ) : ?>
					<?php kisaragi_widget_area( 'ksg-category-top' ); ?>
					<?php
					$ksg_part_top = (int) get_term_meta( $ksg_term_id, '_ksg_term_part_top', true );
					if ( $ksg_part_top ) {
						echo kisaragi_render_part( $ksg_part_top ); // phpcs:ignore -- block content.
					}
					?>
				<?php endif; ?>
								<?php
				/**
				 * アーカイブ見出し（タイトル・説明）の直前に出力する。
				 *
				 * @param int $term_id タームID（ターム以外は0）。
				 */
				do_action( 'kisaragi_before_archive_head', $ksg_term_id );
				?>
<div class="ksg-page-head">
					<?php if ( $ksg_term_image ) : ?>
						<figure class="ksg-page-head__image"><img src="<?php echo esc_url( $ksg_term_image ); ?>" alt="" loading="lazy" decoding="async"></figure>
					<?php endif; ?>
					<h1 class="ksg-page-head__title"<?php echo $ksg_term_color ? ' style="' . esc_attr( 'color:' . $ksg_term_color ) . '"' : ''; ?>><?php
/**
 * アーカイブタイトル文言を変更する。
 *
 * @param string $title   文言。
 * @param int    $term_id タームID。
 */
$ksg_archive_title = wp_strip_all_tags( get_the_archive_title() );
if ( is_category() || is_tag() || is_tax() || is_author() || is_date() ) {
	$ksg_archive_title = preg_replace( '/^[^:：]+[:：]\s*/u', '', $ksg_archive_title );
}
echo esc_html( apply_filters( 'kisaragi_archive_title', $ksg_archive_title, $ksg_term_id ) );
?></h1>
					<?php if ( $ksg_desc_html && 'below' !== $ksg_desc_pos && 'hide' !== $ksg_desc_pos ) : ?>
						<div class="ksg-page-head__desc"><?php echo $ksg_desc_html; // phpcs:ignore -- archive description (term description, filtered). ?></div>
					<?php endif; ?>
				</div>
								<?php
				/**
				 * アーカイブ見出しの直後、記事一覧の前に出力する。
				 *
				 * @param int $term_id タームID（ターム以外は0）。
				 */
				do_action( 'kisaragi_after_archive_head', $ksg_term_id );
				?>
<?php get_template_part( 'template-parts/post-loop', null, $ksg_loop_args ); ?>
				<?php if ( $ksg_desc_html && 'below' === $ksg_desc_pos ) : ?>
					<div class="ksg-page-head__desc ksg-page-head__desc--below"><?php echo $ksg_desc_html; // phpcs:ignore ?></div>
				<?php endif; ?>
				<?php
				if ( $ksg_is_category ) {
					$ksg_part_bottom = (int) get_term_meta( $ksg_term_id, '_ksg_term_part_bottom', true );
					if ( $ksg_part_bottom ) {
						echo kisaragi_render_part( $ksg_part_bottom ); // phpcs:ignore -- block content.
					}
				}
				?>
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
