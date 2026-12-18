<?php
/**
 * KISARAGI footer.
 *
 * @package KISARAGI
 */

/** フッター直上スロットの直前に出力する。 */
do_action( 'kisaragi_before_footer_top' );
kisaragi_output_slot( 'part_footer_top' );
if ( is_active_sidebar( 'ksg-footer-top' ) ) {
	echo '<div class="ksg-container">';
	dynamic_sidebar( 'ksg-footer-top' );
	echo '</div>';
}
/**
 * フッター直上スロットの直後に出力する。
 */
do_action( 'kisaragi_after_footer_top' );
/**
 * フッターの直前に出力する。
 */
do_action( 'kisaragi_before_footer' );
?>
<footer class="ksg-footer">
	<div class="ksg-container">
		<?php
		/**
		 * フッター内側の先頭に出力する。
		 */
		do_action( 'kisaragi_footer_start' );
		?>
		<?php
		// 出力が空のエリア（SNS未設定時のSNSウィジェット等）はカラム自体を作らない。
		$ksg_footer_columns = array();
		foreach ( array( 'ksg-footer-1', 'ksg-footer-2', 'ksg-footer-3' ) as $ksg_footer_area ) {
			if ( ! is_active_sidebar( $ksg_footer_area ) ) {
				continue;
			}
			ob_start();
			dynamic_sidebar( $ksg_footer_area );
			$ksg_footer_html = trim( ob_get_clean() );
			if ( '' !== $ksg_footer_html ) {
				$ksg_footer_columns[] = $ksg_footer_html;
			}
		}
		?>
		<?php
		/**
		 * フッター会社情報の直前に出力する。
		 */
		do_action( 'kisaragi_before_footer_company' );
		?>
		<?php if ( kisaragi_mod( 'company_show' ) ) : ?>
			<?php $ksg_company_phone = trim( (string) kisaragi_mod( 'company_phone' ) ); ?>
			<div class="ksg-footer__company">
				<p class="ksg-footer__company-name"><?php echo esc_html( kisaragi_mod( 'company_name' ) ? kisaragi_mod( 'company_name' ) : get_bloginfo( 'name' ) ); ?></p>
				<?php if ( kisaragi_mod( 'company_address' ) ) : ?>
					<p class="ksg-footer__company-address"><?php echo nl2br( esc_html( kisaragi_mod( 'company_address' ) ) ); ?></p>
				<?php endif; ?>
				<?php if ( $ksg_company_phone || kisaragi_mod( 'company_hours' ) ) : ?>
					<p class="ksg-footer__company-meta">
						<?php if ( $ksg_company_phone ) : ?>
							<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $ksg_company_phone ) ); ?>"><?php echo esc_html( $ksg_company_phone ); ?></a>
						<?php endif; ?>
						<?php if ( kisaragi_mod( 'company_hours' ) ) : ?>
							<span><?php echo esc_html( kisaragi_mod( 'company_hours' ) ); ?></span>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php
		/**
		 * フッター会社情報の直後に出力する。
		 */
		do_action( 'kisaragi_after_footer_company' );
		?>
		<?php
		/**
		 * フッターウィジェット列の直前に出力する。
		 */
		do_action( 'kisaragi_before_footer_widgets' );
		?>
		<?php if ( $ksg_footer_columns ) : ?>
			<div class="ksg-footer__widgets is-cols-<?php echo esc_attr( count( $ksg_footer_columns ) ); ?>">
				<?php foreach ( $ksg_footer_columns as $ksg_footer_column ) : ?>
					<div><?php echo $ksg_footer_column; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- widget output. ?></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php
		/**
		 * フッターウィジェット列の直後に出力する。
		 */
		do_action( 'kisaragi_after_footer_widgets' );
		?>
		<div class="ksg-footer__bottom">
			<div>
				<?php
				/**
				 * コピーライトの直前に出力する。
				 */
				do_action( 'kisaragi_before_copyright' );
				$copyright = kisaragi_mod( 'copyright' );
				if ( ! $copyright ) {
					/* translators: 1: year, 2: site name */
					$copyright = sprintf( __( '© %1$s %2$s', 'kisaragi' ), gmdate( 'Y' ), get_bloginfo( 'name' ) );
				}
				/**
				 * コピーライト文言を変更する。
				 *
				 * @param string $copyright 文言。
				 */
				echo esc_html( apply_filters( 'kisaragi_copyright_text', $copyright ) );
				/**
				 * コピーライトの直後に出力する。
				 */
				do_action( 'kisaragi_after_copyright' );
				?>
			</div>
			<?php
			/**
			 * フッターメニューの直前に出力する。
			 */
			do_action( 'kisaragi_before_footer_menu' );
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'ksg-footer__menu',
					'depth'          => 1,
				) );
			}
			/**
			 * フッターメニューの直後、SNSリンクの前に出力する。
			 */
			do_action( 'kisaragi_after_footer_menu' );
			kisaragi_sns_links();
			?>
		</div>
		<?php
		/**
		 * フッター内側の末尾に出力する。
		 */
		do_action( 'kisaragi_footer_end' );
		?>
	</div>
</footer>
<?php
/**
 * フッターの直後に出力する。
 */
do_action( 'kisaragi_after_footer' );
?>


<?php
/**
 * スマホ固定フッターの直前に出力する。
 */
do_action( 'kisaragi_before_mobile_fixed' );
kisaragi_render_mobile_fixed();
/**
 * スマホ固定フッターの直後に出力する。
 */
do_action( 'kisaragi_after_mobile_fixed' );
?>

<?php
/**
 * 「トップへ戻る」ボタンの直前に出力する。
 */
do_action( 'kisaragi_before_backtotop' );
?>
<?php if ( kisaragi_mod( 'backtotop' ) ) : ?>
	<button type="button" class="ksg-backtotop" data-ksg-backtotop aria-label="<?php esc_attr_e( 'トップへ戻る', 'kisaragi' ); ?>">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 19V5m-7 7 7-7 7 7"/></svg>
	</button>
<?php endif; ?>
<?php
/**
 * 「トップへ戻る」ボタンの直後に出力する。
 */
do_action( 'kisaragi_after_backtotop' );
?>

<?php wp_footer(); ?>
</body>
</html>
