<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<aside class="l-sidebar" aria-label="<?php esc_attr_e( 'サイドバー', 'seseragi' ); ?>">
<?php /** Action: seseragi_start_sidebar */ do_action( 'seseragi_start_sidebar' ); ?>
<?php dynamic_sidebar( 'sidebar-1' ); ?>
<?php /** Action: seseragi_end_sidebar */ do_action( 'seseragi_end_sidebar' ); ?>
</aside>
