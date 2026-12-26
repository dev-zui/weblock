<?php
/**
 * KISARAGI theme handover: double-output guard, admin guidance and
 * migration of the theme's SEO settings into this plugin.
 *
 * KISARAGI is moving SEO output to this plugin (the theme keeps design
 * features only, like SWELL + SEO SIMPLE PACK). Until the theme side
 * is removed, both may be active on the same site, so this plugin must
 * never duplicate the theme's OGP / structured-data output.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Is the KISARAGI theme (or its child theme) the active theme? */
function weblock_seo_kisaragi_theme_active() {
	return 'kisaragi' === get_template();
}

/** KISARAGI theme settings stored in the ksg_settings option. */
function weblock_seo_kisaragi_settings() {
	$saved = get_option( 'ksg_settings', array() );
	return is_array( $saved ) ? $saved : array();
}

/** Any KISARAGI SEO data present (theme settings or per-post meta)? */
function weblock_seo_kisaragi_data_exists() {
	if ( false !== get_option( 'ksg_settings', false ) ) {
		return true;
	}
	global $wpdb;
	$found = $wpdb->get_var( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key IN ('_ksg_noindex','_ksg_canonical_url') LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	return '1' === (string) $found;
}

/**
 * Is the theme itself currently outputting SEO meta?
 * Mirrors kisaragi_head_meta(): gated by stop_seo (ksg_settings,
 * default off) and the ogp_show theme mod (default on).
 */
function weblock_seo_kisaragi_theme_seo_active() {
	if ( ! weblock_seo_kisaragi_theme_active() ) {
		return false;
	}
	$settings = weblock_seo_kisaragi_settings();
	if ( ! empty( $settings['stop_seo'] ) ) {
		return false;
	}
	return (bool) get_theme_mod( 'ksg_ogp_show', 1 );
}

/**
 * Copy KISARAGI's SEO settings into this plugin. Only empty targets
 * are filled, so running it more than once is safe.
 *
 * @return array{posts:int,og_image:bool} What was copied.
 */
function weblock_seo_migrate_from_kisaragi() {
	$result = array(
		'posts'    => 0,
		'og_image' => false,
	);
	$ids    = get_posts(
		array(
			'post_type'      => get_post_types( array( 'public' => true ) ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'OR',
				array(
					'key'     => '_ksg_noindex',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_ksg_canonical_url',
					'compare' => 'EXISTS',
				),
			),
		)
	);
	foreach ( $ids as $post_id ) {
		$changed = false;
		if ( get_post_meta( $post_id, '_ksg_noindex', true ) && '' === weblock_seo_post_meta( $post_id, 'noindex' ) ) {
			update_post_meta( $post_id, '_wbcs_noindex', '1' );
			$changed = true;
		}
		$canonical = (string) get_post_meta( $post_id, '_ksg_canonical_url', true );
		if ( '' !== $canonical && '' === weblock_seo_post_meta( $post_id, 'canonical' ) ) {
			update_post_meta( $post_id, '_wbcs_canonical', esc_url_raw( $canonical ) );
			$changed = true;
		}
		if ( $changed ) {
			$result['posts']++;
		}
	}

	$settings = weblock_seo_kisaragi_settings();
	$og       = isset( $settings['ogp_default_image'] ) ? (string) $settings['ogp_default_image'] : '';
	if ( '' !== $og && '' === (string) weblock_seo_setting( 'og_image' ) ) {
		if ( is_numeric( $og ) ) {
			$url = wp_get_attachment_url( (int) $og );
			$og  = $url ? $url : '';
		}
		if ( '' !== $og ) {
			$all = get_option( 'wbcs_settings', array() );
			if ( ! is_array( $all ) ) {
				$all = array();
			}
			$all['og_image'] = esc_url_raw( $og );
			update_option( 'wbcs_settings', $all );
			$result['og_image'] = true;
		}
	}

	update_option(
		'wbcs_kisaragi_migrated',
		array(
			'time'     => time(),
			'posts'    => $result['posts'],
			'og_image' => $result['og_image'],
		)
	);
	return $result;
}

/**
 * One-time automatic migration. Skipped when the theme's SEO output
 * was deliberately switched off (stop_seo): such sites may run a
 * different SEO plugin, so nothing is pulled without the user asking
 * via the settings-page button.
 */
function weblock_seo_kisaragi_auto_migrate() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( get_option( 'wbcs_kisaragi_migrated' ) ) {
		return;
	}
	if ( ! weblock_seo_kisaragi_data_exists() ) {
		return;
	}
	$settings = weblock_seo_kisaragi_settings();
	if ( ! empty( $settings['stop_seo'] ) ) {
		return;
	}
	$result = weblock_seo_migrate_from_kisaragi();
	if ( $result['posts'] > 0 || $result['og_image'] ) {
		set_transient( 'wbcs_kisaragi_migrated_notice', $result, 120 );
	}
}
add_action( 'admin_init', 'weblock_seo_kisaragi_auto_migrate' );

/** Admin notices: double-output warning and migration result. */
function weblock_seo_kisaragi_notices() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = get_current_screen();
	$on     = $screen && ( false !== strpos( (string) $screen->id, 'weblock-complete-seo' ) || in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) );

	$migrated = get_transient( 'wbcs_kisaragi_migrated_notice' );
	if ( $migrated ) {
		delete_transient( 'wbcs_kisaragi_migrated_notice' );
		$parts = array();
		if ( ! empty( $migrated['posts'] ) ) {
			$parts[] = '投稿 ' . (int) $migrated['posts'] . ' 件の noindex / canonical 設定';
		}
		if ( ! empty( $migrated['og_image'] ) ) {
			$parts[] = 'OGPデフォルト画像';
		}
		if ( $parts ) {
			echo '<div class="notice notice-success is-dismissible"><p>WeBlock SEO: KISARAGIテーマから ' . esc_html( implode( ' と ', $parts ) ) . ' を引き継ぎました。</p></div>';
		}
	}

	if ( $on && weblock_seo_kisaragi_theme_seo_active() ) {
		echo '<div class="notice notice-warning"><p>WeBlock SEO: KISARAGIテーマのSEO出力がオンになっているため、二重出力を避けて WeBlock SEO の OGP・構造化データ出力を止めています。切り替える場合は、KISARAGI設定「基本設定 ＞ 便利機能」で「SEO/OGP・構造化データの出力」をオフにしてください。</p></div>';
	}
}
add_action( 'admin_notices', 'weblock_seo_kisaragi_notices' );

/** Settings-page block (basic tab): manual migration. */
function weblock_seo_kisaragi_migration_block() {
	if ( ! weblock_seo_kisaragi_data_exists() ) {
		return;
	}
	$migrated = get_option( 'wbcs_kisaragi_migrated' );
	?>
	<div class="wb-ui-card" style="margin-top:20px;">
		<h2 style="margin-top:0;">KISARAGIテーマからの設定引き継ぎ</h2>
		<p>KISARAGIテーマのSEO設定（投稿ごとの noindex / canonical、OGPデフォルト画像）を、このプラグインに引き継げます。プラグイン側が空欄の項目だけをコピーするので、何度実行しても安全です。</p>
		<?php if ( is_array( $migrated ) && ! empty( $migrated['time'] ) ) : ?>
			<p class="description">引き継ぎ済み：<?php echo esc_html( date_i18n( 'Y年n月j日 H:i', (int) $migrated['time'] ) ); ?>（投稿 <?php echo esc_html( (string) (int) ( $migrated['posts'] ?? 0 ) ); ?> 件<?php echo ! empty( $migrated['og_image'] ) ? '・OGPデフォルト画像' : ''; ?>）</p>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'wbcs_admin' ); ?>
			<input type="hidden" name="wbcs_action" value="migrate_kisaragi">
			<input type="hidden" name="wbcs_tab" value="basic">
			<?php submit_button( 'KISARAGIから引き継ぐ', 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
