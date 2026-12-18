<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="p-topArea p-topArea--singular">
<div class="l-container">
<?php if ( Seseragi::is_show_breadcrumbs() && 'top' === apply_filters( 'seseragi_breadcrumbs_position', Seseragi::get_setting( 'breadcrumbs_pos' ) ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
</div>
</div>
