<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main style="max-width:1100px;margin:auto;padding:48px 20px 80px">
	<h1>求人一覧</h1>
	<?php echo wbr_render_list(); // phpcs:ignore ?>
</main>
<?php
get_footer();
