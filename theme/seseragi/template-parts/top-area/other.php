<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="p-topArea p-topArea--other">
<div class="l-container">
<?php if ( Seseragi::is_show_breadcrumbs() && 'top' === apply_filters( 'seseragi_breadcrumbs_position', Seseragi::get_setting( 'breadcrumbs_pos' ) ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
<?php if ( ! is_404() ) : // 404 has its own heading in 404.php; breadcrumb only here. ?>
<h1 class="p-topArea__title"><?php echo esc_html( seseragi_archive_title() ); ?></h1>
<?php endif; ?>
</div>
</div>
