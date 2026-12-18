<?php
/**
 * Per-post SEO meta box with character counters and search preview.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function weblock_seo_meta_box_register() {
	foreach ( get_post_types( array( 'public' => true ), 'names' ) as $type ) {
		if ( 'attachment' === $type ) {
			continue;
		}
		add_meta_box(
			'wbcs-seo',
			'WeBlock SEO',
			'weblock_seo_meta_box_render',
			$type,
			'normal',
			'high'
		);
	}
}
add_action( 'add_meta_boxes', 'weblock_seo_meta_box_register' );

function weblock_seo_meta_box_render( $post ) {
	wp_nonce_field( 'wbcs_meta_box', 'wbcs_meta_nonce' );
	$title       = weblock_seo_post_meta( $post->ID, 'title' );
	$description = weblock_seo_post_meta( $post->ID, 'description' );
	$og_image    = weblock_seo_post_meta( $post->ID, 'og_image' );
	$canonical   = weblock_seo_post_meta( $post->ID, 'canonical' );
	$noindex     = '1' === weblock_seo_post_meta( $post->ID, 'noindex' );
	$nofollow    = '1' === weblock_seo_post_meta( $post->ID, 'nofollow' );
	?>
	<div class="wbcs-metabox wb-ui">
		<p class="wbcs-field">
			<label for="wbcs-title"><strong>SEOタイトル</strong>
				<span class="wbcs-count" data-wbcs-count="wbcs-title"></span>
			</label>
			<input type="text" id="wbcs-title" name="wbcs_title" class="widefat"
				value="<?php echo esc_attr( $title ); ?>"
				placeholder="<?php echo esc_attr( $post->post_title ); ?>">
			<span class="description">空欄なら全体設定の形式で自動生成します。目安は32文字前後。</span>
		</p>
		<p class="wbcs-field">
			<label for="wbcs-description"><strong>メタディスクリプション</strong>
				<span class="wbcs-count" data-wbcs-count="wbcs-description"></span>
			</label>
			<textarea id="wbcs-description" name="wbcs_description" class="widefat" rows="3"
				placeholder="検索結果に表示される説明文"><?php echo esc_textarea( $description ); ?></textarea>
			<span class="description">空欄なら抜粋から自動生成します。目安は120文字前後。</span>
		</p>
		<div class="wbcs-preview" aria-label="検索結果プレビュー">
			<p class="wbcs-preview__url"><?php echo esc_html( get_permalink( $post ) ); ?></p>
			<p class="wbcs-preview__title" data-wbcs-preview-title><?php echo esc_html( $title ? $title : $post->post_title ); ?></p>
			<p class="wbcs-preview__desc" data-wbcs-preview-desc><?php echo esc_html( $description ); ?></p>
		</div>
		<p class="wbcs-field">
			<label for="wbcs-og-image"><strong>OGP画像URL</strong></label>
			<span class="wbcs-media">
				<input type="url" id="wbcs-og-image" name="wbcs_og_image" class="regular-text"
					value="<?php echo esc_attr( $og_image ); ?>" placeholder="空欄ならアイキャッチ画像">
				<button type="button" class="button" data-wbcs-media="wbcs-og-image">画像を選択</button>
			</span>
		</p>
		<p class="wbcs-field">
			<label for="wbcs-canonical"><strong>canonical URL（上書き）</strong></label>
			<input type="url" id="wbcs-canonical" name="wbcs_canonical" class="widefat"
				value="<?php echo esc_attr( $canonical ); ?>" placeholder="<?php echo esc_attr( get_permalink( $post ) ); ?>">
		</p>
		<p class="wbcs-checks">
			<label><input type="checkbox" name="wbcs_noindex" value="1" <?php checked( $noindex ); ?>> noindex（検索結果に出さない）</label>
			<label><input type="checkbox" name="wbcs_nofollow" value="1" <?php checked( $nofollow ); ?>> nofollow</label>
		</p>
	</div>
	<?php
}

function weblock_seo_meta_box_save( $post_id ) {
	if ( ! isset( $_POST['wbcs_meta_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbcs_meta_nonce'] ) ), 'wbcs_meta_box' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$fields = array(
		'title'       => 'sanitize_text_field',
		'description' => 'sanitize_textarea_field',
		'og_image'    => 'esc_url_raw',
		'canonical'   => 'esc_url_raw',
	);
	foreach ( $fields as $key => $sanitizer ) {
		$value = isset( $_POST[ 'wbcs_' . $key ] )
			? call_user_func( $sanitizer, wp_unslash( $_POST[ 'wbcs_' . $key ] ) ) : '';
		if ( '' === $value ) {
			delete_post_meta( $post_id, '_wbcs_' . $key );
		} else {
			update_post_meta( $post_id, '_wbcs_' . $key, $value );
		}
	}
	foreach ( array( 'noindex', 'nofollow' ) as $key ) {
		if ( isset( $_POST[ 'wbcs_' . $key ] ) ) {
			update_post_meta( $post_id, '_wbcs_' . $key, '1' );
		} else {
			delete_post_meta( $post_id, '_wbcs_' . $key );
		}
	}
}
add_action( 'save_post', 'weblock_seo_meta_box_save' );

/**
 * Admin assets for meta box and settings screen.
 */
function weblock_seo_admin_assets( $hook ) {
	$screen = get_current_screen();
	$is_settings = $screen && false !== strpos( (string) $screen->id, 'weblock-complete-seo' );
	$is_editor   = in_array( $hook, array( 'post.php', 'post-new.php' ), true );
	if ( ! $is_settings && ! $is_editor ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style(
		'weblock-admin-ui',
		WEBLOCK_SEO_URL . 'assets/admin-ui.css',
		array(),
		WEBLOCK_SEO_VERSION
	);
	wp_enqueue_style(
		'weblock-seo-admin',
		WEBLOCK_SEO_URL . 'assets/css/admin.css',
		array( 'weblock-admin-ui' ),
		WEBLOCK_SEO_VERSION
	);
	wp_enqueue_script(
		'weblock-seo-admin',
		WEBLOCK_SEO_URL . 'assets/js/admin.js',
		array(),
		WEBLOCK_SEO_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'weblock_seo_admin_assets' );
