<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
$items = seseragi_breadcrumbs_data();
if ( count( $items ) < 2 ) { return; }
?>
<nav class="p-breadcrumb" aria-label="<?php esc_attr_e( 'パンくずリスト', 'seseragi' ); ?>">
<ol class="p-breadcrumb__list">
<?php foreach ( $items as $i => $item ) : ?>
<li class="p-breadcrumb__item">
<?php if ( $item[1] && $i < count( $items ) - 1 ) : ?>
<a href="<?php echo esc_url( $item[1] ); ?>"><?php echo esc_html( $item[0] ); ?></a>
<?php else : ?>
<span aria-current="page"><?php echo esc_html( $item[0] ); ?></span>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ol>
</nav>
