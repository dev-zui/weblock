<?php
/**
 * KISARAGI ad tags (ksg_ad) + view/click tracking.
 *
 * 広告タグを一元管理し、ブロック／ショートコードで使い回す。
 * 表示回数・クリック数はフロントJSから admin-ajax へ送信して記録する。
 * CTAブロックの計測IDも同じ基盤（option: ksg_cta_stats）を使う。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * CPT: 広告タグ
 * ---------------------------------------------------------------------- */
function kisaragi_register_ad_type() {
	// 機能停止タブで停止中は登録しない（データはDBに残る）。
	if ( kisaragi_setting( 'stop_ad_cpt' ) ) {
		return;
	}
	$args = array(
		'labels'          => array(
			'name'          => __( '広告タグ', 'kisaragi' ),
			'singular_name' => __( '広告タグ', 'kisaragi' ),
			'add_new_item'  => __( '広告タグを追加', 'kisaragi' ),
			'edit_item'     => __( '広告タグを編集', 'kisaragi' ),
			'new_item'      => __( '新しい広告タグ', 'kisaragi' ),
			'search_items'  => __( '広告タグを検索', 'kisaragi' ),
			'not_found'     => __( '広告タグが見つかりません', 'kisaragi' ),
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'show_in_rest'    => false,
		'menu_position'   => 62,
		'menu_icon'       => 'dashicons-megaphone',
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
	);
	/**
	 * 広告タグ投稿タイプの登録引数を変更する。
	 *
	 * @param array $args register_post_type引数。
	 */
	register_post_type( 'ksg_ad', apply_filters( 'kisaragi_ad_post_type_args', $args ) );
}
add_action( 'init', 'kisaragi_register_ad_type' );

function kisaragi_ad_types() {
	$types = array(
		'text'   => __( 'テキストリンク（ボタン）', 'kisaragi' ),
		'banner' => __( 'バナー画像', 'kisaragi' ),
		'html'   => __( 'アフィリエイトHTMLコード', 'kisaragi' ),
	);
	/**
	 * 広告タグのタイプ一覧（キー => ラベル）を変更する。
	 *
	 * @param array $types タイプ一覧。
	 */
	return apply_filters( 'kisaragi_ad_types', $types );
}

function kisaragi_ad_type( $post_id ) {
	$type = get_post_meta( $post_id, '_ksg_ad_type', true );
	$type = isset( kisaragi_ad_types()[ $type ] ) ? $type : 'text';
	/**
	 * 広告タグのタイプを変更する。
	 *
	 * @param string $type    タイプ名。
	 * @param int    $post_id 広告タグID。
	 */
	return apply_filters( 'kisaragi_ad_type', $type, $post_id );
}

/* --- メタボックス --- */
function kisaragi_ad_add_metabox() {
	add_meta_box(
		'kisaragi-ad-settings',
		__( '広告タグ設定', 'kisaragi' ),
		'kisaragi_ad_metabox_html',
		'ksg_ad',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'kisaragi_ad_add_metabox' );

function kisaragi_ad_metabox_html( $post ) {
	wp_nonce_field( 'kisaragi_ad_metabox', 'kisaragi_ad_metabox_nonce' );
	$type     = kisaragi_ad_type( $post->ID );
	$url      = get_post_meta( $post->ID, '_ksg_ad_url', true );
	$btn_text = get_post_meta( $post->ID, '_ksg_ad_btn_text', true );
	$image    = get_post_meta( $post->ID, '_ksg_ad_image', true );
	$html     = get_post_meta( $post->ID, '_ksg_ad_html', true );
	$show_pr  = get_post_meta( $post->ID, '_ksg_ad_show_pr', true );
	$views    = (int) get_post_meta( $post->ID, '_ksg_ad_views', true );
	$clicks   = (int) get_post_meta( $post->ID, '_ksg_ad_clicks', true );
	?>
	<div class="ksg-admin-form">
		<p>
			<label for="ksg_ad_type"><strong><?php esc_html_e( 'タイプ', 'kisaragi' ); ?></strong></label><br>
			<select id="ksg_ad_type" name="ksg_ad_type">
				<?php foreach ( kisaragi_ad_types() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $type, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="ksg_ad_url"><strong><?php esc_html_e( 'リンクURL（テキスト／バナー用）', 'kisaragi' ); ?></strong></label><br>
			<input type="url" id="ksg_ad_url" name="ksg_ad_url" class="large-text" value="<?php echo esc_url( $url ); ?>" placeholder="https://">
			<span class="description"><?php esc_html_e( 'rel="nofollow sponsored noopener" と target="_blank" が自動で付きます。', 'kisaragi' ); ?></span>
		</p>
		<p>
			<label for="ksg_ad_btn_text"><strong><?php esc_html_e( 'ボタン文言（テキスト用・空欄でタイトル）', 'kisaragi' ); ?></strong></label><br>
			<input type="text" id="ksg_ad_btn_text" name="ksg_ad_btn_text" class="large-text" value="<?php echo esc_attr( $btn_text ); ?>">
		</p>
		<p>
			<label for="ksg_ad_image"><strong><?php esc_html_e( 'バナー画像URL（バナー用）', 'kisaragi' ); ?></strong></label><br>
			<input type="url" id="ksg_ad_image" name="ksg_ad_image" class="large-text" value="<?php echo esc_url( $image ); ?>" placeholder="https://">
			<button type="button" class="button" data-ksg-media-target="ksg_ad_image"><?php esc_html_e( 'メディアから選択', 'kisaragi' ); ?></button>
		</p>
		<p>
			<label for="ksg_ad_html"><strong><?php esc_html_e( 'HTMLコード（アフィリエイトコード用）', 'kisaragi' ); ?></strong></label><br>
			<textarea id="ksg_ad_html" name="ksg_ad_html" class="large-text" rows="6"><?php echo esc_textarea( $html ); ?></textarea>
			<span class="description">
				<?php esc_html_e( 'ASPの広告タグをそのまま貼り付けられます。scriptを含むコードは unfiltered_html 権限（通常は管理者）のみ保存でき、それ以外のユーザーは wp_kses_post 相当でサニタイズされます。', 'kisaragi' ); ?>
			</span>
		</p>
		<p>
			<label><input type="checkbox" name="ksg_ad_show_pr" value="1"<?php checked( $show_pr ); ?>> <?php esc_html_e( 'PR表記を表示する', 'kisaragi' ); ?></label>
		</p>
		<hr>
		<p>
			<strong><?php esc_html_e( '計測', 'kisaragi' ); ?>:</strong>
			<?php
			/* translators: 1: views, 2: clicks, 3: CTR */
			echo esc_html( sprintf( __( '表示 %1$s 回／クリック %2$s 回／CTR %3$s', 'kisaragi' ), number_format_i18n( $views ), number_format_i18n( $clicks ), kisaragi_ctr_text( $views, $clicks ) ) );
			?>
		</p>
		<p>
			<label><input type="checkbox" name="ksg_ad_reset_stats" value="1"> <?php esc_html_e( '保存時に計測数値をリセットする', 'kisaragi' ); ?></label>
		</p>
		<p class="description">
			<?php esc_html_e( '挿入方法: ブロック「広告タグ」またはショートコード', 'kisaragi' ); ?>
			<code>[kisaragi_ad id="<?php echo esc_html( $post->ID ); ?>"]</code>
		</p>
	</div>
	<?php
}

function kisaragi_ad_save_metabox( $post_id ) {
	if ( ! isset( $_POST['kisaragi_ad_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kisaragi_ad_metabox_nonce'] ) ), 'kisaragi_ad_metabox' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( 'ksg_ad' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$type = isset( $_POST['ksg_ad_type'] ) ? sanitize_key( wp_unslash( $_POST['ksg_ad_type'] ) ) : 'text';
	if ( ! isset( kisaragi_ad_types()[ $type ] ) ) {
		$type = 'text';
	}
	update_post_meta( $post_id, '_ksg_ad_type', $type );
	update_post_meta( $post_id, '_ksg_ad_url', isset( $_POST['ksg_ad_url'] ) ? esc_url_raw( wp_unslash( $_POST['ksg_ad_url'] ) ) : '' );
	update_post_meta( $post_id, '_ksg_ad_btn_text', isset( $_POST['ksg_ad_btn_text'] ) ? sanitize_text_field( wp_unslash( $_POST['ksg_ad_btn_text'] ) ) : '' );
	update_post_meta( $post_id, '_ksg_ad_image', isset( $_POST['ksg_ad_image'] ) ? esc_url_raw( wp_unslash( $_POST['ksg_ad_image'] ) ) : '' );
	// HTMLコード: script含むアフィリエイトタグのため、unfiltered_html権限者のみ生保存。
	// それ以外は wp_kses_post 相当（script等は除去）で保存する。
	$html_code = isset( $_POST['ksg_ad_html'] ) ? wp_unslash( $_POST['ksg_ad_html'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- 下で権限別に処理。
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$html_code = wp_kses_post( $html_code );
	}
	update_post_meta( $post_id, '_ksg_ad_html', $html_code );
	if ( isset( $_POST['ksg_ad_show_pr'] ) ) {
		update_post_meta( $post_id, '_ksg_ad_show_pr', 1 );
	} else {
		delete_post_meta( $post_id, '_ksg_ad_show_pr' );
	}
	if ( isset( $_POST['ksg_ad_reset_stats'] ) ) {
		delete_post_meta( $post_id, '_ksg_ad_views' );
		delete_post_meta( $post_id, '_ksg_ad_clicks' );
	}
}
add_action( 'save_post_ksg_ad', 'kisaragi_ad_save_metabox' );

/* --- 一覧カラム --- */
function kisaragi_ctr_text( $views, $clicks ) {
	$text = $views ? number_format_i18n( $clicks / $views * 100, 2 ) . '%' : '—';
	/**
	 * CTRの表示文言を変更する。
	 *
	 * @param string $text   文言。
	 * @param int    $views  表示回数。
	 * @param int    $clicks クリック数。
	 */
	return apply_filters( 'kisaragi_ctr_text', $text, $views, $clicks );
}

function kisaragi_ad_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['ksg_ad_type']      = __( 'タイプ', 'kisaragi' );
			$new['ksg_ad_views']     = __( '表示回数', 'kisaragi' );
			$new['ksg_ad_clicks']    = __( 'クリック数', 'kisaragi' );
			$new['ksg_ad_ctr']       = __( 'CTR', 'kisaragi' );
			$new['ksg_ad_shortcode'] = __( 'ショートコード', 'kisaragi' );
		}
	}
	return $new;
}
add_filter( 'manage_ksg_ad_posts_columns', 'kisaragi_ad_columns' );

function kisaragi_ad_column_content( $column, $post_id ) {
	$views  = (int) get_post_meta( $post_id, '_ksg_ad_views', true );
	$clicks = (int) get_post_meta( $post_id, '_ksg_ad_clicks', true );
	switch ( $column ) {
		case 'ksg_ad_type':
			$types = kisaragi_ad_types();
			echo esc_html( $types[ kisaragi_ad_type( $post_id ) ] );
			break;
		case 'ksg_ad_views':
			echo esc_html( number_format_i18n( $views ) );
			break;
		case 'ksg_ad_clicks':
			echo esc_html( number_format_i18n( $clicks ) );
			break;
		case 'ksg_ad_ctr':
			echo esc_html( kisaragi_ctr_text( $views, $clicks ) );
			break;
		case 'ksg_ad_shortcode':
			echo '<code>[kisaragi_ad id="' . esc_html( $post_id ) . '"]</code>';
			break;
	}
}
add_action( 'manage_ksg_ad_posts_custom_column', 'kisaragi_ad_column_content', 10, 2 );

function kisaragi_ad_sortable_columns( $columns ) {
	$columns['ksg_ad_views']  = 'ksg_ad_views';
	$columns['ksg_ad_clicks'] = 'ksg_ad_clicks';
	return $columns;
}
add_filter( 'manage_edit-ksg_ad_sortable_columns', 'kisaragi_ad_sortable_columns' );

function kisaragi_ad_sort_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'ksg_ad' !== $query->get( 'post_type' ) ) {
		return;
	}
	$orderby = $query->get( 'orderby' );
	if ( 'ksg_ad_views' === $orderby || 'ksg_ad_clicks' === $orderby ) {
		$query->set( 'meta_key', '_ksg_ad_' . str_replace( 'ksg_ad_', '', $orderby ) );
		$query->set( 'orderby', 'meta_value_num' );
	}
}
add_action( 'pre_get_posts', 'kisaragi_ad_sort_query' );

/** 一覧の行アクションから計測をリセットする。 */
function kisaragi_ad_row_actions( $actions, $post ) {
	if ( 'ksg_ad' === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
		$url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kisaragi_ad_reset&id=' . $post->ID ),
			'kisaragi_ad_reset_' . $post->ID
		);
		$actions['ksg_ad_reset'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( '計測リセット', 'kisaragi' ) . '</a>';
	}
	return $actions;
}
add_filter( 'post_row_actions', 'kisaragi_ad_row_actions', 10, 2 );

function kisaragi_ad_reset_handler() {
	$post_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	if ( ! $post_id || 'ksg_ad' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( '権限がありません。', 'kisaragi' ) );
	}
	check_admin_referer( 'kisaragi_ad_reset_' . $post_id );
	delete_post_meta( $post_id, '_ksg_ad_views' );
	delete_post_meta( $post_id, '_ksg_ad_clicks' );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=ksg_ad' ) );
	exit;
}
add_action( 'admin_post_kisaragi_ad_reset', 'kisaragi_ad_reset_handler' );

/* -------------------------------------------------------------------------
 * 描画（ブロック／ショートコード共用）
 * ---------------------------------------------------------------------- */
function kisaragi_tracking_enabled() {
	// 機能停止タブの stop_tracking と同期するが、不整合時も停止を優先する。
	$enabled = (bool) kisaragi_setting( 'tracking_enabled' ) && ! kisaragi_setting( 'stop_tracking' );
	/**
	 * 広告・CTA・ABテスト計測が有効か変更する。
	 *
	 * @param bool $enabled 有効な場合はtrue。
	 */
	return (bool) apply_filters( 'kisaragi_tracking_enabled', $enabled );
}

/** 計測対象要素に付けるdata属性文字列。計測OFF時は空。 */
function kisaragi_track_attrs( $type, $id ) {
	$attrs = kisaragi_tracking_enabled()
		? ' data-ksg-track-type="' . esc_attr( $type ) . '" data-ksg-track-id="' . esc_attr( $id ) . '"'
		: '';
	/**
	 * 計測用data属性文字列を変更する。
	 *
	 * @param string $attrs 属性文字列（計測OFF時は空文字）。
	 * @param string $type  計測種別（ad / cta / ab）。
	 * @param mixed  $id    計測ID。
	 */
	return apply_filters( 'kisaragi_track_attrs', $attrs, $type, $id );
}

function kisaragi_render_ad( $ad_id ) {
	$ad_id = (int) $ad_id;
	// 停止中は既存ブロック／ショートコードが残っていても何も出さない。
	if ( ! $ad_id || kisaragi_setting( 'stop_ad_cpt' ) ) {
		return '';
	}
	$post = get_post( $ad_id );
	if ( ! $post || 'ksg_ad' !== $post->post_type || 'publish' !== $post->post_status ) {
		return '';
	}
	$type = kisaragi_ad_type( $ad_id );
	$url  = esc_url( get_post_meta( $ad_id, '_ksg_ad_url', true ) );
	if ( '' === $url ) {
		$url = '#';
	}
	$html = '<div class="ksg-ad-tag ksg-ad-tag--' . esc_attr( $type ) . '"' . kisaragi_track_attrs( 'ad', $ad_id ) . '>';
	if ( get_post_meta( $ad_id, '_ksg_ad_show_pr', true ) ) {
		$html .= '<span class="ksg-ad-tag__pr">' . esc_html( kisaragi_mod( 'pr_text' ) ) . '</span>';
	}
	if ( 'html' === $type ) {
		// 管理者（unfiltered_html権限者）が登録した広告コードをそのまま出力。
		$html .= get_post_meta( $ad_id, '_ksg_ad_html', true );
	} elseif ( 'banner' === $type ) {
		$image = esc_url( get_post_meta( $ad_id, '_ksg_ad_image', true ) );
		if ( $image ) {
			$html .= '<a class="ksg-ad-tag__banner" href="' . $url . '" rel="nofollow sponsored noopener" target="_blank">'
				. '<img src="' . $image . '" alt="' . esc_attr( get_the_title( $post ) ) . '" loading="lazy" decoding="async"></a>';
		} else {
			$html .= '<a class="ksg-btn ksg-ad-tag__btn" href="' . $url . '" rel="nofollow sponsored noopener" target="_blank">'
				. esc_html( get_the_title( $post ) ) . '</a>';
		}
	} else {
		$btn_text = get_post_meta( $ad_id, '_ksg_ad_btn_text', true );
		if ( '' === trim( (string) $btn_text ) ) {
			$btn_text = get_the_title( $post );
		}
		$html .= '<a class="ksg-btn ksg-ad-tag__btn" href="' . $url . '" rel="nofollow sponsored noopener" target="_blank">'
			. esc_html( $btn_text ) . '</a>';
	}
	$html .= '</div>';
	/**
	 * 広告タグの出力HTMLを変更する。
	 *
	 * @param string $html  HTML。
	 * @param int    $ad_id 広告タグID。
	 * @param string $type  タイプ名。
	 */
	return apply_filters( 'kisaragi_ad_html', $html, $ad_id, $type );
}

function kisaragi_ad_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'kisaragi_ad' );
	return kisaragi_render_ad( $atts['id'] );
}
add_shortcode( 'kisaragi_ad', 'kisaragi_ad_shortcode' );

/** エディタの広告タグ選択肢。 */
function kisaragi_ad_options() {
	$options = array( array( 'label' => __( '広告タグを選択してください', 'kisaragi' ), 'value' => 0 ) );
	$ads     = get_posts( array(
		'post_type'      => 'ksg_ad',
		'posts_per_page' => 200,
		'post_status'    => 'publish',
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	foreach ( $ads as $ad ) {
		$options[] = array( 'label' => $ad->post_title ? $ad->post_title : '#' . $ad->ID, 'value' => $ad->ID );
	}
	/**
	 * エディタの広告タグ選択肢一覧を変更する。
	 *
	 * @param array $options array( array( 'label','value' ) )。
	 */
	return apply_filters( 'kisaragi_ad_options', $options );
}

/* -------------------------------------------------------------------------
 * 計測エンドポイント（admin-ajax、ログイン不要）
 * 入力は type/event のホワイトリスト＋IDの厳密サニタイズのみ受け付ける。
 * ボットUA・管理者ログイン中は除外する。nonceは使わない（公開ページからの
 * 計測であり、キャッシュ環境でも動かすため。改ざんで増えるのは件数のみ）。
 * ---------------------------------------------------------------------- */
function kisaragi_track_is_bot() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	/**
	 * 計測除外するボットUA判定パターンを変更する。
	 *
	 * @param string $pattern 正規表現パターン。
	 */
	$pattern = apply_filters( 'kisaragi_track_bot_pattern', '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|headless|lighthouse|pingdom|uptimerobot|semrush|ahrefs/i' );
	$is_bot  = '' === $ua || (bool) preg_match( $pattern, $ua );
	/**
	 * 計測リクエストをボットとして除外するか変更する。
	 *
	 * @param bool   $is_bot ボットの場合はtrue。
	 * @param string $ua     User-Agent。
	 */
	return (bool) apply_filters( 'kisaragi_track_is_bot', $is_bot, $ua );
}

function kisaragi_track_handler() {
	$done = function () {
		status_header( 204 );
		wp_die();
	};
	if ( ! kisaragi_tracking_enabled() ) {
		$done();
	}
	$type  = isset( $_POST['track_type'] ) && is_scalar( $_POST['track_type'] ) ? sanitize_key( wp_unslash( $_POST['track_type'] ) ) : '';
	$event = isset( $_POST['track_event'] ) && is_scalar( $_POST['track_event'] ) ? sanitize_key( wp_unslash( $_POST['track_event'] ) ) : '';
	if ( ! in_array( $type, array( 'ad', 'cta', 'ab' ), true ) || ! in_array( $event, array( 'view', 'click' ), true ) ) {
		$done();
	}
	// ABテスト計測だけ停止（ブロック表示・出し分け自体は残る）。
	if ( 'ab' === $type && kisaragi_setting( 'stop_ab_tracking' ) ) {
		$done();
	}
	// 管理者の自己アクセスとボットは数えない。
	if ( current_user_can( 'manage_options' ) || kisaragi_track_is_bot() ) {
		$done();
	}
	/**
	 * 計測イベントを記録するか変更する。falseで記録しない。
	 *
	 * @param bool   $should_count 記録する場合はtrue。
	 * @param string $type         計測種別（ad / cta / ab）。
	 * @param string $event        イベント（view / click）。
	 */
	if ( ! apply_filters( 'kisaragi_track_should_count', true, $type, $event ) ) {
		$done();
	}
	// Refererがある場合は自サイトからの送信のみ受け付ける。
	if ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
		$referer_host = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST );
		$home_host    = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( $referer_host && $home_host && strtolower( $referer_host ) !== strtolower( $home_host ) ) {
			$done();
		}
	}
	if ( 'ad' === $type ) {
		$ad_id = isset( $_POST['track_id'] ) && is_scalar( $_POST['track_id'] ) ? absint( $_POST['track_id'] ) : 0;
		$post  = $ad_id ? get_post( $ad_id ) : null;
		if ( ! $post || 'ksg_ad' !== $post->post_type || 'publish' !== $post->post_status ) {
			$done();
		}
		$meta_key = ( 'view' === $event ) ? '_ksg_ad_views' : '_ksg_ad_clicks';
		update_post_meta( $ad_id, $meta_key, (int) get_post_meta( $ad_id, $meta_key, true ) + 1 );
	} elseif ( 'ab' === $type ) {
		// ABテスト: テストID＋パターン名で記録（option: ksg_ab_stats）。
		$test_id = isset( $_POST['track_id'] ) && is_scalar( $_POST['track_id'] ) ? substr( sanitize_key( wp_unslash( $_POST['track_id'] ) ), 0, 64 ) : '';
		$pattern = isset( $_POST['track_pattern'] ) && is_scalar( $_POST['track_pattern'] ) ? sanitize_text_field( wp_unslash( $_POST['track_pattern'] ) ) : '';
		$pattern = mb_substr( $pattern, 0, 64 );
		if ( '' === $test_id || '' === $pattern ) {
			$done();
		}
		$stats = get_option( 'ksg_ab_stats', array() );
		if ( ! is_array( $stats ) ) {
			$stats = array();
		}
		if ( ! isset( $stats[ $test_id ] ) ) {
			if ( count( $stats ) >= 100 ) {
				$done();
			}
			$stats[ $test_id ] = array();
		}
		if ( ! isset( $stats[ $test_id ][ $pattern ] ) ) {
			if ( count( $stats[ $test_id ] ) >= 10 ) {
				$done();
			}
			$stats[ $test_id ][ $pattern ] = array( 'views' => 0, 'clicks' => 0 );
		}
		$key = ( 'view' === $event ) ? 'views' : 'clicks';
		$stats[ $test_id ][ $pattern ][ $key ] = isset( $stats[ $test_id ][ $pattern ][ $key ] ) ? (int) $stats[ $test_id ][ $pattern ][ $key ] + 1 : 1;
		update_option( 'ksg_ab_stats', $stats, false );
	} else {
		$cta_id = isset( $_POST['track_id'] ) && is_scalar( $_POST['track_id'] ) ? substr( sanitize_key( wp_unslash( $_POST['track_id'] ) ), 0, 64 ) : '';
		if ( '' === $cta_id ) {
			$done();
		}
		$stats = get_option( 'ksg_cta_stats', array() );
		if ( ! is_array( $stats ) ) {
			$stats = array();
		}
		if ( ! isset( $stats[ $cta_id ] ) ) {
			// 計測IDの無制限な増殖を防ぐ（上限200件）。
			if ( count( $stats ) >= 200 ) {
				$done();
			}
			$stats[ $cta_id ] = array( 'views' => 0, 'clicks' => 0 );
		}
		$key = ( 'view' === $event ) ? 'views' : 'clicks';
		$stats[ $cta_id ][ $key ] = isset( $stats[ $cta_id ][ $key ] ) ? (int) $stats[ $cta_id ][ $key ] + 1 : 1;
		update_option( 'ksg_cta_stats', $stats, false );
	}
	/**
	 * 計測イベント記録後に実行する。
	 *
	 * @param string $type  計測種別（ad / cta / ab）。
	 * @param string $event イベント（view / click）。
	 */
	do_action( 'kisaragi_after_track', $type, $event );
	$done();
}
add_action( 'wp_ajax_kisaragi_track', 'kisaragi_track_handler' );
add_action( 'wp_ajax_nopriv_kisaragi_track', 'kisaragi_track_handler' );
