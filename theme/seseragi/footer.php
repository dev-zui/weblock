<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php /** Action: seseragi_end_content */ do_action( 'seseragi_end_content' ); ?>
<?php /** Action: seseragi_before_footer */ do_action( 'seseragi_before_footer' ); ?>
<?php Seseragi::get_part( 'footer/footer' ); ?>
<?php /** Action: seseragi_after_footer */ do_action( 'seseragi_after_footer' ); ?>
<?php wp_footer(); ?>
</body>
</html>
