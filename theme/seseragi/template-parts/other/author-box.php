<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$seseragi_author_id = isset( $args['author_id'] ) ? (int) $args['author_id'] : 0;
if ( ! $seseragi_author_id && is_author() ) {
	$seseragi_author_id = (int) get_queried_object_id();
}
if ( ! $seseragi_author_id ) {
	$seseragi_author_id = (int) get_the_author_meta( 'ID' );
}
$seseragi_author = get_userdata( $seseragi_author_id );
if ( ! $seseragi_author ) {
	return;
}
$seseragi_job_title = (string) get_user_meta( $seseragi_author_id, 'seseragi_job_title', true );
$seseragi_sns_links = seseragi_author_sns_links( $seseragi_author_id );
?>
<section class="p-authorBox">
<div class="p-authorBox__avatar"><?php echo seseragi_author_avatar_html( $seseragi_author_id, 96 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></div>
<div class="p-authorBox__body">
<p class="p-authorBox__label"><?php echo esc_html( apply_filters( 'seseragi_author_box_label', __( 'この記事を書いた人', 'seseragi' ) ) ); ?></p>
<p class="p-authorBox__name"><a href="<?php echo esc_url( get_author_posts_url( $seseragi_author_id ) ); ?>"><?php echo esc_html( $seseragi_author->display_name ); ?></a></p>
<?php if ( '' !== $seseragi_job_title ) : ?>
<p class="p-authorBox__job"><?php echo esc_html( $seseragi_job_title ); ?></p>
<?php endif; ?>
<?php if ( $seseragi_author->description ) : ?>
<p class="p-authorBox__desc"><?php echo esc_html( $seseragi_author->description ); ?></p>
<?php endif; ?>
<?php if ( ! empty( $seseragi_sns_links ) ) : ?>
<ul class="p-authorBox__links">
<?php foreach ( $seseragi_sns_links as $seseragi_link ) : ?>
<li><a href="<?php echo esc_url( $seseragi_link['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $seseragi_link['label'] ); ?>"><?php echo Seseragi::get_svg( $seseragi_link['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme SVG. ?><span><?php echo esc_html( str_replace( ' URL', '', $seseragi_link['label'] ) ); ?></span></a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php /** Action: seseragi_author_links */ do_action( 'seseragi_author_links', $seseragi_author_id ); ?>
</div>
</section>
