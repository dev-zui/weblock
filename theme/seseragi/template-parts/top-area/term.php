<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="p-topArea p-topArea--term">
<div class="l-container">
<?php if ( Seseragi::is_show_breadcrumbs() && 'top' === apply_filters( 'seseragi_breadcrumbs_position', Seseragi::get_setting( 'breadcrumbs_pos' ) ) ) { Seseragi::get_part( 'other/breadcrumb' ); } ?>
<h1 class="p-topArea__title"><?php echo esc_html( seseragi_archive_title() ); ?></h1>
<?php if ( term_description() ) : ?>
<div class="p-topArea__desc"><?php echo wp_kses_post( term_description() ); ?></div>
<?php endif; ?>
</div>
</div>
