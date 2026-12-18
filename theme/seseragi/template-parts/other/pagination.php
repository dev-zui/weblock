<?php
/** @package SESERAGI */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
$pagination = paginate_links( array( 'type' => 'list', 'prev_text' => Seseragi::get_svg( 'arrow-l' ), 'next_text' => Seseragi::get_svg( 'arrow-r' ) ) );
/** Filter: seseragi_pagination */
$pagination = apply_filters( 'seseragi_pagination', $pagination );
if ( $pagination ) : ?>
<nav class="p-pagination" aria-label="<?php esc_attr_e( 'ページナビゲーション', 'seseragi' ); ?>"><?php echo $pagination; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></nav>
<?php endif; ?>
