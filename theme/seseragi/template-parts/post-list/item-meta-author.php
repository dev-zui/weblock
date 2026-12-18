<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php if ( Seseragi::get_setting( 'show_list_author' ) ) : ?>
<span class="p-meta__author"><?php Seseragi::the_svg( 'user' ); ?><?php the_author(); ?></span>
<?php endif; ?>
