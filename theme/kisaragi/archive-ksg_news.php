<?php
/**
 * KISARAGI お知らせ一覧（/news/）。
 *
 * @package KISARAGI
 */

get_header();
get_template_part( 'template-parts/news-archive', null, array(
	'title' => __( 'お知らせ', 'kisaragi' ),
) );
get_footer();
