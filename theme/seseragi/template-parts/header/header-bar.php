<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( has_action( 'seseragi_header_bar_content' ) ) : ?>
<div class="l-headerBar"><div class="l-container l-headerBar__inner">
<?php /** Action: seseragi_header_bar_content */ do_action( 'seseragi_header_bar_content' ); ?>
</div></div>
<?php endif; ?>
