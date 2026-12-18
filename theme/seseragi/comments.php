<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( post_password_required() ) { return; }
?>
<section class="p-comments" id="comments">
<?php if ( have_comments() ) : ?>
<h2 class="p-comments__title"><?php
printf(
	/* translators: %s: number of comments */
	esc_html__( 'コメント (%s)', 'seseragi' ),
	esc_html( number_format_i18n( get_comments_number() ) )
);
?></h2>
<ol class="p-comments__list">
<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 48 ) ); ?>
</ol>
<?php the_comments_pagination(); ?>
<?php endif; ?>
<?php comment_form(); ?>
</section>
