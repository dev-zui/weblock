<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$seseragi_show_crumb = Seseragi::is_show_breadcrumbs() && 'top' === apply_filters( 'seseragi_breadcrumbs_position', Seseragi::get_setting( 'breadcrumbs_pos' ) );
// 404 has its own heading in 404.php: breadcrumb only, and no empty band.
if ( is_404() && ! $seseragi_show_crumb ) { return; }
?>
<div class="p-topArea p-topArea--other">
<div class="l-container">
<?php if ( $seseragi_show_crumb ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
<?php if ( ! is_404() ) : ?>
<h1 class="p-topArea__title"><?php echo esc_html( seseragi_archive_title() ); ?></h1>
<?php endif; ?>
</div>
</div>
