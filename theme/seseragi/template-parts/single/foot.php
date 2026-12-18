<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<footer class="p-entry__foot">
<?php /** Action: seseragi_start_entry_foot */ do_action( 'seseragi_start_entry_foot' ); ?>
<?php Seseragi::get_part( 'single/foot-terms' ); ?>
<?php Seseragi::get_part( 'other/share' ); ?>
<?php Seseragi::get_part( 'single/foot-author' ); ?>
<?php Seseragi::get_part( 'single/foot-prev-next' ); ?>
<?php Seseragi::get_part( 'single/foot-related' ); ?>
<?php /** Action: seseragi_end_entry_foot */ do_action( 'seseragi_end_entry_foot' ); ?>
</footer>
