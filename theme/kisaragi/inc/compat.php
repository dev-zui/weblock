<?php
/**
 * KISARAGI migration compatibility shortcodes.
 *
 * 他テーマ（SWELL / Cocoon / JIN 等）から乗り換えた際、既存記事に残った
 * ショートコードがそのまま文字列表示されないよう、代表的なものを
 * KISARAGIの見た目で描画するか、安全に非表示化する。
 *
 * 注意:
 * - 他テーマの完全再現ではない。移行前のID（広告タグ・ブログパーツ等）は
 *   KISARAGI側に同じIDのオブジェクトがある場合のみ描画し、無ければ非表示。
 * - 既に同名ショートコードが登録されている場合（プラグイン等）は登録せず、
 *   既存の実装を優先する（init の遅い優先度で確認する）。
 * - 有効化は管理画面「KISARAGI設定 > その他 > 乗り換えサポート」。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 互換対象の一覧（管理画面表示と登録で共用）。 */
function kisaragi_compat_shortcodes() {
	$shortcodes = array(
		'swell'   => array(
			'label' => __( 'SWELL系', 'kisaragi' ),
			'codes' => array(
				'swell_toc'      => __( '目次（見出しから生成）', 'kisaragi' ),
				'ad_tag'         => __( '広告タグ（同IDのKISARAGI広告タグがあれば描画、無ければ非表示）', 'kisaragi' ),
				'blog_parts'     => __( 'ブログパーツ（同IDのブロックパーツがあれば描画、無ければ非表示）', 'kisaragi' ),
				'speech_balloon' => __( 'ふきだし（囲んだ文章を吹き出し表示）', 'kisaragi' ),
				'swell_button'   => __( 'ボタンリンク', 'kisaragi' ),
				'post_link'      => __( '記事リンクカード（投稿が存在する場合のみ）', 'kisaragi' ),
				'swell_post_list' => __( '記事リスト', 'kisaragi' ),
			),
		),
		'cocoon'  => array(
			'label' => __( 'Cocoon系', 'kisaragi' ),
			'codes' => array(
				'amazon'       => __( 'Amazon商品リンク（プレースホルダ表示。アフィリエイトリンクは再設定が必要）', 'kisaragi' ),
				'rakuten'      => __( '楽天商品リンク（プレースホルダ表示）', 'kisaragi' ),
				'yahoo'        => __( 'Yahoo!ショッピング商品リンク（プレースホルダ表示）', 'kisaragi' ),
				'new_list'     => __( '新着記事リスト', 'kisaragi' ),
				'popular_list' => __( '人気記事リスト', 'kisaragi' ),
			),
		),
		'generic' => array(
			'label' => __( '汎用・その他', 'kisaragi' ),
			'codes' => array(
				'pr'         => __( 'PR表記', 'kisaragi' ),
				'toc'        => __( '目次（見出しから生成）', 'kisaragi' ),
				'button'     => __( 'ボタンリンク', 'kisaragi' ),
				'jin_button' => __( 'ボタンリンク（JIN系）', 'kisaragi' ),
				'box'        => __( '囲みボックス', 'kisaragi' ),
				'note'       => __( '補足ボックス', 'kisaragi' ),
				'info'       => __( '情報ボックス', 'kisaragi' ),
				'warning'    => __( '注意ボックス', 'kisaragi' ),
				'alert'      => __( '警告ボックス', 'kisaragi' ),
				'success'    => __( '成功ボックス', 'kisaragi' ),
			),
		),
	);
	/**
	 * 乗り換え互換ショートコード一覧を変更する。
	 *
	 * @param array $shortcodes グループ => array( 'label','codes' )。
	 */
	return apply_filters( 'kisaragi_compat_shortcodes', $shortcodes );
}

function kisaragi_register_compat_shortcodes() {
	if ( ! kisaragi_setting( 'compat_enabled' ) || is_admin() ) {
		return;
	}
	$callbacks = array(
		'swell_toc'       => 'kisaragi_compat_toc',
		'ad_tag'          => 'kisaragi_compat_ad_tag',
		'blog_parts'      => 'kisaragi_compat_blog_parts',
		'speech_balloon'  => 'kisaragi_compat_balloon',
		'swell_button'    => 'kisaragi_compat_button',
		'post_link'       => 'kisaragi_compat_post_link',
		'swell_post_list' => 'kisaragi_compat_post_list',
		'amazon'          => 'kisaragi_compat_product',
		'rakuten'         => 'kisaragi_compat_product',
		'yahoo'           => 'kisaragi_compat_product',
		'new_list'        => 'kisaragi_compat_post_list',
		'popular_list'    => 'kisaragi_compat_popular_list',
		'pr'              => 'kisaragi_compat_pr',
		'toc'             => 'kisaragi_compat_toc',
		'button'          => 'kisaragi_compat_button',
		'jin_button'      => 'kisaragi_compat_button',
		'box'             => 'kisaragi_compat_box',
		'note'            => 'kisaragi_compat_box',
		'info'            => 'kisaragi_compat_box',
		'warning'         => 'kisaragi_compat_box',
		'alert'           => 'kisaragi_compat_box',
		'success'         => 'kisaragi_compat_box',
	);
	/**
	 * 乗り換え互換ショートコードのコールバック一覧を変更する。
	 *
	 * @param array $callbacks タグ名 => コールバック。
	 */
	$callbacks = apply_filters( 'kisaragi_compat_callbacks', $callbacks );
	foreach ( kisaragi_compat_shortcodes() as $group => $data ) {
		if ( ! kisaragi_setting( 'compat_' . $group ) ) {
			continue;
		}
		foreach ( array_keys( $data['codes'] ) as $tag ) {
			// プラグイン等が既に登録している場合はそちらを優先し、衝突させない。
			if ( shortcode_exists( $tag ) || ! isset( $callbacks[ $tag ] ) ) {
				continue;
			}
			add_shortcode( $tag, $callbacks[ $tag ] );
		}
	}
}
add_action( 'init', 'kisaragi_register_compat_shortcodes', 99 );

/** 囲みコンテンツを安全に展開する。 */
function kisaragi_compat_content( $content ) {
	if ( null === $content || '' === trim( (string) $content ) ) {
		return '';
	}
	return wp_kses_post( do_shortcode( (string) $content ) );
}

/** 現在の投稿の見出し（H2/H3）から目次を生成する。 */
function kisaragi_compat_toc( $atts ) {
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	$content = do_blocks( $post->post_content );
	if ( ! preg_match_all( '/<h([23])([^>]*)>(.*?)<\/h\1>/is', $content, $matches, PREG_SET_ORDER ) || count( $matches ) < 2 ) {
		return '';
	}
	$items = '';
	$index = 0;
	foreach ( $matches as $match ) {
		$index++;
		$text = wp_strip_all_tags( $match[3] );
		if ( '' === trim( $text ) ) {
			continue;
		}
		// KISARAGIの目次自動生成が付けるID（ksg-heading-N）と揃える。
		$id = 'ksg-heading-' . $index;
		if ( preg_match( '/\sid=["\']([^"\']+)["\']/', $match[2], $id_match ) ) {
			$id = $id_match[1];
		}
		$class  = ( '3' === $match[1] ) ? ' class="ksg-toc__h3"' : '';
		$items .= '<li' . $class . '><a href="#' . esc_attr( $id ) . '">' . esc_html( $text ) . '</a></li>';
	}
	if ( '' === $items ) {
		return '';
	}
	return '<div class="ksg-toc"><p class="ksg-toc__title">' . esc_html__( '目次', 'kisaragi' ) . '</p><ol>' . $items . '</ol></div>';
}

function kisaragi_compat_ad_tag( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), is_array( $atts ) ? $atts : array() );
	$id   = absint( $atts['id'] );
	// 同じIDのKISARAGI広告タグが存在する場合のみ描画。無ければ文字列を残さず非表示。
	if ( $id && 'ksg_ad' === get_post_type( $id ) ) {
		return kisaragi_render_ad( $id );
	}
	return '';
}

function kisaragi_compat_blog_parts( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), is_array( $atts ) ? $atts : array() );
	$id   = absint( $atts['id'] );
	if ( $id && 'ksg_part' === get_post_type( $id ) ) {
		return kisaragi_render_part( $id );
	}
	return '';
}

function kisaragi_compat_balloon( $atts, $content = null ) {
	$atts = shortcode_atts(
		array(
			'id'    => 0,
			'name'  => '',
			'icon'  => '',
			'image' => '',
			'side'  => 'left',
		),
		is_array( $atts ) ? $atts : array()
	);
	$body = kisaragi_compat_content( $content );
	if ( '' === $body ) {
		return '';
	}
	$name  = sanitize_text_field( $atts['name'] );
	$image = esc_url( $atts['image'] ? $atts['image'] : $atts['icon'] );
	$side  = ( 'right' === $atts['side'] ) ? ' ksg-balloon--right' : '';
	$avatar = $image
		? '<img src="' . $image . '" alt="">'
		: esc_html( $name ? mb_substr( $name, 0, 1 ) : 'K' );
	return '<div class="ksg-balloon' . $side . '">'
		. '<div class="ksg-balloon__avatar">' . $avatar . '</div>'
		. '<div>'
		. ( $name ? '<div class="ksg-balloon__name">' . esc_html( $name ) . '</div>' : '' )
		. '<div class="ksg-balloon__body">' . $body . '</div>'
		. '</div></div>';
}

function kisaragi_compat_button( $atts, $content = null ) {
	$atts = shortcode_atts(
		array(
			'url'    => '',
			'href'   => '',
			'link'   => '',
			'text'   => '',
			'target' => '',
		),
		is_array( $atts ) ? $atts : array()
	);
	$url   = esc_url( $atts['url'] ? $atts['url'] : ( $atts['href'] ? $atts['href'] : $atts['link'] ) );
	$label = kisaragi_compat_content( $content );
	if ( '' === trim( wp_strip_all_tags( $label ) ) ) {
		$label = esc_html( sanitize_text_field( $atts['text'] ) );
	}
	if ( '' === $url || '' === trim( wp_strip_all_tags( $label ) ) ) {
		return $label;
	}
	$target = ( '_blank' === $atts['target'] ) ? ' target="_blank" rel="noopener"' : '';
	return '<p class="ksg-compat-button"><a class="ksg-btn" href="' . $url . '"' . $target . '>' . $label . '</a></p>';
}

function kisaragi_compat_post_link( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'  => 0,
			'url' => '',
		),
		is_array( $atts ) ? $atts : array()
	);
	$post_id = absint( $atts['id'] );
	if ( ! $post_id && $atts['url'] ) {
		$post_id = url_to_postid( esc_url_raw( $atts['url'] ) );
	}
	$post = $post_id ? get_post( $post_id ) : null;
	if ( ! $post || 'publish' !== $post->post_status ) {
		return '';
	}
	$thumb = kisaragi_thumb_html( 'thumbnail', $post );
	return '<a class="ksg-banner-link ksg-compat-post-link" href="' . esc_url( get_permalink( $post ) ) . '">'
		. ( $thumb ? '<span class="ksg-banner-link__img">' . $thumb . '</span>' : '' )
		. '<span class="ksg-banner-link__body">'
		. '<span class="ksg-banner-link__title">' . esc_html( get_the_title( $post ) ) . '</span>'
		. '<span class="ksg-banner-link__more">' . esc_html__( '記事を読む', 'kisaragi' ) . ' →</span>'
		. '</span></a>';
}

function kisaragi_compat_post_list( $atts ) {
	$atts = shortcode_atts(
		array(
			'count' => 5,
			'num'   => 0,
			'cat'   => 0,
			'cats'  => '',
		),
		is_array( $atts ) ? $atts : array()
	);
	$count = absint( $atts['num'] ? $atts['num'] : $atts['count'] );
	$cat   = absint( $atts['cat'] );
	if ( ! $cat && $atts['cats'] ) {
		$ids = kisaragi_parse_id_list( $atts['cats'] );
		$cat = $ids ? (int) $ids[0] : 0;
	}
	return kisaragi_render_post_list( array(
		'count'       => $count ? $count : 5,
		'category'    => $cat,
		'layout'      => 'list',
		'columns'     => 3,
		'orderBy'     => 'date',
		'showDate'    => true,
		'showCat'     => true,
		'showExcerpt' => false,
	) );
}

function kisaragi_compat_popular_list( $atts ) {
	$atts = shortcode_atts(
		array(
			'count' => 5,
			'num'   => 0,
			'cat'   => 0,
		),
		is_array( $atts ) ? $atts : array()
	);
	$count = absint( $atts['num'] ? $atts['num'] : $atts['count'] );
	return kisaragi_ranking_html( $count ? $count : 5, absint( $atts['cat'] ), true );
}

/**
 * Cocoon系商品リンクのプレースホルダ。
 * 移行前のアフィリエイトID等から正しいリンクは作れないため、
 * 商品名だけをカード表示し、リンクは付けない（誤ったリンクを出さない）。
 */
function kisaragi_compat_product( $atts, $content = null, $tag = '' ) {
	$atts = shortcode_atts(
		array(
			'asin'  => '',
			'id'    => '',
			'title' => '',
			'name'  => '',
		),
		is_array( $atts ) ? $atts : array()
	);
	$shops = array(
		'amazon'  => 'Amazon',
		'rakuten' => __( '楽天市場', 'kisaragi' ),
		'yahoo'   => 'Yahoo!ショッピング',
	);
	$shop  = isset( $shops[ $tag ] ) ? $shops[ $tag ] : __( '商品リンク', 'kisaragi' );
	$title = sanitize_text_field( $atts['title'] ? $atts['title'] : $atts['name'] );
	if ( '' === $title ) {
		$title = trim( wp_strip_all_tags( kisaragi_compat_content( $content ) ) );
	}
	$code = sanitize_text_field( $atts['asin'] ? $atts['asin'] : $atts['id'] );
	if ( '' === $title && '' === $code ) {
		return '';
	}
	return '<div class="ksg-compat-product">'
		. '<span class="ksg-compat-product__shop">' . esc_html( $shop ) . '</span>'
		. '<span class="ksg-compat-product__title">' . esc_html( $title ? $title : $code ) . '</span>'
		. ( $code && $title ? '<span class="ksg-compat-product__code">' . esc_html( $code ) . '</span>' : '' )
		. '</div>';
}

function kisaragi_compat_pr( $atts, $content = null ) {
	$text = trim( wp_strip_all_tags( kisaragi_compat_content( $content ) ) );
	if ( '' === $text ) {
		$text = kisaragi_mod( 'pr_text' );
	}
	return '<p class="ksg-pr">' . esc_html( $text ) . '</p>';
}

function kisaragi_compat_box( $atts, $content = null, $tag = '' ) {
	$atts = shortcode_atts(
		array(
			'title' => '',
			'label' => '',
		),
		is_array( $atts ) ? $atts : array()
	);
	$types = array(
		'box'     => 'point',
		'note'    => 'info',
		'info'    => 'info',
		'warning' => 'warn',
		'alert'   => 'ng',
		'success' => 'point',
	);
	$type  = isset( $types[ $tag ] ) ? $types[ $tag ] : 'point';
	$title = sanitize_text_field( $atts['title'] ? $atts['title'] : $atts['label'] );
	$body  = kisaragi_compat_content( $content );
	if ( '' === $body && '' === $title ) {
		return '';
	}
	return '<div class="ksg-box ksg-box--' . esc_attr( $type ) . '">'
		. ( $title ? '<div class="ksg-box__title">' . esc_html( $title ) . '</div>' : '' )
		. '<div class="ksg-box__body">' . $body . '</div></div>';
}
