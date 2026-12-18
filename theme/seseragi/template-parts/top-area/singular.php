<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// Singular top area only carries the breadcrumb: output nothing when it
// will not show (e.g. front page), so no empty padded band remains.
$seseragi_show_crumb = Seseragi::is_show_breadcrumbs() && 'top' === apply_filters( 'seseragi_breadcrumbs_position', Seseragi::get_setting( 'breadcrumbs_pos' ) );
if ( ! $seseragi_show_crumb ) { return; }
?>
<div class="p-topArea p-topArea--singular">
<div class="l-container">
<?php Seseragi::get_part( 'other/breadcrumb' ); ?>
</div>
</div>
