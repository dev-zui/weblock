<?php
/**
 * KISARAGI アーカイブテンプレートページ表示。
 *
 * カスタマイザー／ターム編集画面で固定ページが紐付けられた
 * アーカイブでのみ使われる（inc/archive-template.php）。
 * ヘッダー／フッターは通常通り、本文は固定ページ側で作る。
 *
 * @package KISARAGI
 */

get_header();
do_action( 'kisaragi_before_main' );
kisaragi_render_archive_template_page();
do_action( 'kisaragi_after_main' );
get_footer();
