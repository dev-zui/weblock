<?php
/**
 * KISARAGI お知らせカテゴリーアーカイブ（/news-cat/カテゴリー/）。
 *
 * @package KISARAGI
 */

get_header();
get_template_part( 'template-parts/news-archive', null, array(
	'title'       => single_term_title( '', false ),
	'description' => get_the_archive_description(),
) );
get_footer();
