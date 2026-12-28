<?php
/**
 * KISARAGI blocks: registration (all dynamic blocks), category, block styles.
 * エディタ側の定義は assets/js/blocks.js（save は InnerBlocks系のみ InnerBlocks.Content、他は null）。
 * フロント描画はすべてこのファイルの render_callback が行うため、
 * 保存HTMLとsave出力の不一致によるブロック検証エラーは発生しない。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kisaragi_block_category( $categories ) {
	array_unshift( $categories, array(
		'slug'  => 'kisaragi',
		/**
		 * ブロックカテゴリーの表示名を変更する。
		 *
		 * @param string $title 表示名。
		 */
		'title' => apply_filters( 'kisaragi_block_category_title', __( 'KISARAGI', 'kisaragi' ) ),
		'icon'  => null,
	) );
	/**
	 * ブロックカテゴリー一覧を変更する。
	 *
	 * @param array $categories カテゴリー一覧。
	 */
	return apply_filters( 'kisaragi_block_categories', $categories );
}
add_filter( 'block_categories_all', 'kisaragi_block_category' );

function kisaragi_blocks_editor_assets() {
	wp_enqueue_style( 'kisaragi-picker', KISARAGI_URI . '/assets/css/picker.css', array(), KISARAGI_VERSION );
	// 表示設定（デバイス制限・下余白）とカスタム書式の拡張。
	// registerBlockType フィルタが先に効くよう、blocks.js の依存にする。
	wp_enqueue_script(
		'kisaragi-editor-extensions',
		KISARAGI_URI . '/assets/js/editor-extensions.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-hooks', 'wp-compose', 'wp-rich-text' ),
		KISARAGI_VERSION,
		true
	);
	$heading_styles = array();
	foreach ( kisaragi_heading_styles() as $slug => $label ) {
		$heading_styles[] = array( 'value' => $slug, 'label' => $label );
	}
	// コアボタンの左右アイコン用（editor-extensions.js のピッカー／プレビュー）。
	$icon_labels  = kisaragi_icon_labels();
	$button_icons = array();
	foreach ( kisaragi_icon_paths() as $slug => $path ) {
		$button_icons[] = array(
			'value' => $slug,
			'label' => isset( $icon_labels[ $slug ] ) ? $icon_labels[ $slug ] : $slug,
			'path'  => $path,
		);
	}
	/**
	 * エディター拡張へ渡すデータ（カスタム書式・余白・見出しデザイン・ボタンアイコン）を変更する。
	 *
	 * @param array $data データ。
	 */
	$editor_data = apply_filters( 'kisaragi_editor_data', array(
		'customFormats' => kisaragi_custom_formats(),
		'defaultMargin' => kisaragi_default_block_margin(),
		'headingStyles' => $heading_styles,
		'buttonIcons'   => $button_icons,
		'logoMark'      => KISARAGI_URI . '/assets/img/logo-mark.png',
	) );
	wp_localize_script( 'kisaragi-editor-extensions', 'kisaragiEditor', $editor_data );
	wp_enqueue_script(
		'kisaragi-blocks',
		KISARAGI_URI . '/assets/js/blocks.js',
		array( 'kisaragi-editor-extensions', 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		KISARAGI_VERSION,
		true
	);
	/**
	 * KISARAGIブロックのエディターへ渡すデータ（選択肢一覧）を変更する。
	 *
	 * @param array $data データ。
	 */
	$blocks_data = apply_filters( 'kisaragi_blocks_editor_data', array(
		'categories'     => kisaragi_category_options(),
		'newsCategories' => kisaragi_news_category_options(),
		'parts'      => kisaragi_part_options(),
		'ads'        => kisaragi_ad_options(),
		'balloons'   => kisaragi_balloon_sets(),
		'postTypes'  => kisaragi_post_type_options(),
		'gradientPresets' => kisaragi_gradient_presets(),
		'customColors'    => array_map(
			static function ( $color ) {
				return $color['color'];
			},
			kisaragi_editor_color_set()
		),
	) );
	wp_localize_script( 'kisaragi-blocks', 'kisaragiBlocks', $blocks_data );
}
add_action( 'enqueue_block_editor_assets', 'kisaragi_blocks_editor_assets' );

/**
 * エディタキャンバス（iframe）内リンクの遷移防止。
 * enqueue_block_assets はフロントとエディタキャンバスの両方で発火するが、
 * スクリプト側で .editor-styles-wrapper 内だけに限定している。
 */
function kisaragi_editor_link_guard() {
	if ( ! is_admin() ) {
		return;
	}
	wp_enqueue_script(
		'kisaragi-editor-link-guard',
		KISARAGI_URI . '/assets/js/editor-link-guard.js',
		array(),
		KISARAGI_VERSION,
		true
	);
}
add_action( 'enqueue_block_assets', 'kisaragi_editor_link_guard' );

function kisaragi_category_options() {
	$options = array( array( 'label' => __( 'すべてのカテゴリー', 'kisaragi' ), 'value' => 0 ) );
	$terms   = get_categories( array( 'hide_empty' => false ) );
	foreach ( $terms as $term ) {
		$options[] = array( 'label' => $term->name, 'value' => $term->term_id );
	}
	/**
	 * 記事リスト等のカテゴリー選択肢を変更する。
	 *
	 * @param array $options 選択肢（label / value）。
	 */
	return apply_filters( 'kisaragi_category_options', $options );
}

/** お知らせカテゴリーの選択肢（お知らせが無効な場合は「すべて」のみ）。 */
function kisaragi_news_category_options() {
	$options = array( array( 'label' => __( 'すべてのお知らせカテゴリー', 'kisaragi' ), 'value' => 0 ) );
	if ( taxonomy_exists( kisaragi_news_taxonomy() ) ) {
		$terms = get_terms( array(
			'taxonomy'   => kisaragi_news_taxonomy(),
			'hide_empty' => false,
		) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[] = array( 'label' => $term->name, 'value' => $term->term_id );
			}
		}
	}
	/**
	 * お知らせカテゴリー選択肢を変更する。
	 *
	 * @param array $options 選択肢（label / value）。
	 */
	return apply_filters( 'kisaragi_news_category_options', $options );
}

function kisaragi_part_options() {
	$options = array( array( 'label' => __( 'パーツを選択してください', 'kisaragi' ), 'value' => 0 ) );
	$parts   = get_posts( array(
		'post_type'      => 'ksg_part',
		'posts_per_page' => 100,
		'post_status'    => 'publish',
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	foreach ( $parts as $part ) {
		$options[] = array( 'label' => $part->post_title ? $part->post_title : '#' . $part->ID, 'value' => $part->ID );
	}
	/**
	 * ブロックパーツ選択肢を変更する。
	 *
	 * @param array $options 選択肢（label / value）。
	 */
	return apply_filters( 'kisaragi_part_options', $options );
}

function kisaragi_post_type_options() {
	$options = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
		if ( 'attachment' === $type->name ) {
			continue;
		}
		$options[] = array( 'label' => $type->labels->singular_name . '（' . $type->name . '）', 'value' => $type->name );
	}
	/**
	 * 投稿タイプ選択肢を変更する。
	 *
	 * @param array $options 選択肢（label / value）。
	 */
	return apply_filters( 'kisaragi_post_type_options', $options );
}

/* -------------------------------------------------------------------------
 * Dynamic blocks（全ブロック動的化）
 * 属性定義は assets/js/blocks.js と一致させること。
 * ---------------------------------------------------------------------- */
function kisaragi_block_schemas() {
	$str = function ( $default = '' ) {
		return array( 'type' => 'string', 'default' => $default );
	};
	$num = function ( $default ) {
		return array( 'type' => 'number', 'default' => $default );
	};
	$bool = function ( $default ) {
		return array( 'type' => 'boolean', 'default' => $default );
	};
	// ksgDevice / ksgMarginBottom は editor-extensions.js が全ブロックに追加する
	// 表示設定属性。PHPスキーマにも定義しないと、ServerSideRender が
	// block-renderer REST へ送った際に未定義プロパティとして 400 になり、
	// エディタ内プレビューが取得できなくなる（v1.1.1で修正）。
	$class_name = array(
		'className'       => $str(),
		'ksgDevice'       => $str( 'all' ),
		'ksgMarginBottom' => $str(),
	);
	$schemas = array(
		'kisaragi/box'       => array_merge( $class_name, array(
			'boxType'     => $str( 'point' ),
			'title'       => $str(),
			'body'        => $str(),
			'bgColor'     => $str(),
			'borderShow'  => array( 'type' => 'boolean', 'default' => true ),
			'borderColor' => $str(),
			'shadowBlur'  => $num( 20 ),
		) ),
		'kisaragi/button'    => array_merge( $class_name, array(
			'text'      => $str(),
			'url'       => $str(),
			'newTab'    => array( 'type' => 'boolean', 'default' => false ),
			'style'     => $str( 'primary' ),
			'size'      => $str( 'normal' ),
			'align'     => $str( 'left' ),
			'block'     => array( 'type' => 'boolean', 'default' => false ),
			'iconLeft'  => $str(),
			'iconRight' => $str( 'arrow-right' ),
		) ),
		'kisaragi/cta'       => array_merge( $class_name, array(
			'style'   => $str( 'box' ),
			'image'   => $str(),
			'color'   => $str( 'light' ),
			'title'   => $str(),
			'body'    => $str(),
			'btnText'   => $str(),
			'btnUrl'    => $str(),
			'iconLeft'  => $str(),
			'iconRight' => $str( 'arrow-right' ),
			'trackId'   => $str(),
		) ),
		'kisaragi/review'    => array_merge( $class_name, array(
			'rating'  => $num( 5 ),
			'btnUrl'  => $str(),
			'name'    => $str(),
			'good'    => $str(),
			'bad'     => $str(),
			'btnText' => $str(),
		) ),
		'kisaragi/step'      => array_merge( $class_name, array(
			'number' => $str( '1' ),
			'title'  => $str(),
			'body'   => $str(),
		) ),
		'kisaragi/balloon'   => array_merge( $class_name, array(
			'side'       => $str( 'left' ),
			'image'      => $str(),
			'name'       => $str(),
			'body'       => $str(),
			'balloonSet' => $str(),
			'color'      => $str(),
		) ),
		'kisaragi/hero'      => array_merge( $class_name, array(
			'layout'    => $str( 'center' ),
			'badge'     => $str(),
			'image'     => $str(),
			'frame'     => $str( 'shadow' ),
			'imageSp'    => $str(),
			'spImageMode' => $str( 'visual' ),
			'spBgPosition' => $str( 'right' ),
			'spBgSize'     => $num( 0 ),
			'spTextLayout' => $str( 'foot' ),
			'visualBottom' => $bool( false ),
			'lpMode'    => $bool( false ),
			'lpImage'   => $str(),
			'lpImageSp' => $str(),
			'lpBtnAlign' => $str( 'left' ),
			'bgStyle'   => $str( 'solid' ),
			'gradientPreset' => $str(),
			'align'     => $str( 'full' ),
			'bgImage'   => $str(),
			'bgVideo'   => $str(),
			'videoMute' => $bool( true ),
			'videoLoop' => $bool( true ),
			'bgColor'   => $str(),
			'textColor' => $str(),
			'overlay'   => $num( 35 ),
			'height'    => $str( 'medium' ),
			'textAlign' => $str( 'center' ),
			'btn1Url'   => $str(),
			'btn2Url'   => $str(),
			'eyebrow'   => $str(),
			'title'     => $str(),
			'sub'       => $str(),
			'btn1Text'      => $str(),
			'btn2Text'      => $str(),
			'btn1IconLeft'  => $str(),
			'btn1IconRight' => $str( 'arrow-right' ),
			'btn2IconLeft'  => $str(),
			'btn2IconRight' => $str( 'arrow-right' ),
			// 記事モード（source が custom 以外のとき記事をFV表示）。
			'source'         => $str( 'custom' ),
			'postId'         => $num( 0 ),
			'showCategory'   => $bool( true ),
			'showDate'       => $bool( true ),
			'showExcerpt'    => $bool( false ),
			'articleBtnText' => $str(),
			// 記事モードのスライダー表示（最新／人気／先頭固定を複数件切り替え）。
			'articleDisplay' => $str( 'single' ),
			'sliderCount'    => $num( 5 ),
			'autoplay'       => $bool( true ),
			'interval'       => $num( 5 ),
			'showArrows'     => $bool( true ),
			'showDots'       => $bool( true ),
		) ),
		'kisaragi/section'   => array_merge( $class_name, array(
			'align'   => $str( 'full' ),
			'bg'      => $str( 'none' ),
			'gradientPreset' => $str(),
			'pad'     => $str( 'medium' ),
			'bgImage' => $str(),
			'eyebrow' => $str(),
			'heading' => $str(),
			'sub'     => $str(),
			'headingAlign' => $str( 'center' ),
			'htmlId'  => $str(),
		) ),
		'kisaragi/profile'   => array_merge( $class_name, array(
			'image'        => $str(),
			'xUrl'         => $str(),
			'instagramUrl' => $str(),
			'youtubeUrl'   => $str(),
			'noteUrl'      => $str(),
			'name'         => $str(),
			'bio'          => $str(),
		) ),
		'kisaragi/post-list' => array_merge( $class_name, array(
			'align'             => $str(),
			'category'          => $num( 0 ),
			'count'             => $num( 6 ),
			'layout'            => $str( 'card' ),
			'columns'           => $num( 3 ),
			'orderBy'           => $str( 'date' ),
			'showDate'          => $bool( true ),
			'showCat'           => $bool( true ),
			'showExcerpt'       => $bool( true ),
			'showAuthor'        => $bool( false ),
			'showViews'         => $bool( false ),
			'tabMode'           => $bool( false ),
			'tabCategories'     => $str(),
			'excludeCategories' => $str(),
			'postType'          => $str( 'post' ),
			// 人気順（タブの人気パネル含む）専用のランキングデザイン。
			// 属性なし＝standard で従来の丸バッジ表示のまま（後方互換）。
			'rankDesign'        => $str( 'standard' ),
			'rankBadge'         => $str( 'auto' ),
			'rankFeature'       => $str( 'auto' ),
			'pagingMode'        => $str( 'none' ),
			'moreText'          => $str(),
			'moreUrl'           => $str(),
			// アーカイブテンプレートページ用: メインクエリの記事を表示する。
			'archiveSync'       => $bool( false ),
		) ),
		'kisaragi/post-slider' => array_merge( $class_name, array(
			'align'             => $str(),
			'category'          => $num( 0 ),
			'count'             => $num( 8 ),
			'orderBy'           => $str( 'date' ),
			'autoplay'          => $bool( true ),
			'interval'          => $num( 5 ),
			'showArrows'        => $bool( true ),
			'showDots'          => $bool( true ),
			'showDate'          => $bool( true ),
			'showCat'           => $bool( true ),
			'showExcerpt'       => $bool( false ),
			'showViews'         => $bool( false ),
			'excludeCategories' => $str(),
			'postType'          => $str( 'post' ),
			'rankDesign'        => $str( 'standard' ),
			'rankBadge'         => $str( 'auto' ),
			'rankFeature'       => $str( 'auto' ),
		) ),
		'kisaragi/ab-test'   => array_merge( $class_name, array(
			'testId'     => $str(),
			'cookieDays' => $num( 30 ),
		) ),
		'kisaragi/ab-item'   => array_merge( $class_name, array(
			'label'  => $str(),
			'weight' => $num( 1 ),
		) ),
		'kisaragi/news-list' => array_merge( $class_name, array(
			// 既存コンテンツ（属性なし）は従来通り通常投稿＋カテゴリー表示。
			// お知らせカスタム投稿を表示する場合は postType=ksg_news を明示する。
			'postType' => $str( 'post' ),
			'category' => $num( 0 ),
			'count'    => $num( 5 ),
			'showCat'  => $bool( true ),
			'showThumb' => $bool( false ),
			'moreText' => $str(),
			'moreUrl'  => $str(),
		) ),
		'kisaragi/part'      => array_merge( $class_name, array(
			'partId' => $num( 0 ),
		) ),
		'kisaragi/ad'        => array_merge( $class_name, array(
			'adId' => $num( 0 ),
		) ),
		'kisaragi/accordion' => array_merge( $class_name, array(
			'faqSchema'      => $bool( false ),
			'design'         => $str( 'simple' ),
			'titleBgColor'   => $str(),
			'titleTextColor' => $str(),
			'bodyBgColor'    => $str(),
			'bodyTextColor'  => $str(),
		) ),
		'kisaragi/accordion-item' => array_merge( $class_name, array(
			'title'            => $str(),
			'open'             => $bool( false ),
			'iconCustomize'    => $bool( false ),
			'iconMode'         => $str(),
			'titleIcon'        => $str(),
			'titleIconColor'   => $str(),
			'contentIcon'      => $str(),
			'contentIconColor' => $str(),
		) ),
		'kisaragi/tabs'      => array_merge( $class_name, array(
			'tabStyle' => $str( 'normal' ),
		) ),
		'kisaragi/tab-item'  => array_merge( $class_name, array(
			'label' => $str(),
		) ),
		'kisaragi/fullwidth' => array_merge( $class_name, array(
			'align'         => $str( 'full' ),
			'bgColor'       => $str(),
			'bgImage'       => $str(),
			'textColor'     => $str(),
			'overlay'       => $num( 0 ),
			'paddingTop'    => $num( 4 ),
			'paddingBottom' => $num( 4 ),
		) ),
		'kisaragi/banner-link' => array_merge( $class_name, array(
			'image'    => $str(),
			'url'      => $str(),
			'title'    => $str(),
			'body'     => $str(),
			'linkText' => $str(),
		) ),
		'kisaragi/rich-columns' => array_merge( $class_name, array(
			'align'         => $str(),
			'columnsPc'     => $num( 3 ),
			'columnsTablet' => $num( 2 ),
			'columnsMobile' => $num( 1 ),
			'ratio'         => $str( 'equal' ),
			'gap'           => $num( 24 ),
			'verticalAlign' => $str( 'stretch' ),
		) ),
		'kisaragi/rich-column' => array_merge( $class_name, array(
			'bgColor'     => $str(),
			'textColor'   => $str(),
			'borderShow'  => array( 'type' => 'boolean', 'default' => true ),
			'borderColor' => $str(),
			'shadowBlur'  => $num( 0 ),
			'padding'     => $num( 24 ),
			'radius'      => $num( 12 ),
		) ),
		'kisaragi/rss'       => array_merge( $class_name, array(
			'feedUrl'    => $str(),
			'count'      => $num( 5 ),
			'layout'     => $str( 'list' ),
			'showDate'   => $bool( true ),
			'showSite'   => $bool( true ),
			'showExcerpt' => $bool( false ),
			'cacheHours' => $num( 12 ),
		) ),
		'kisaragi/restricted' => array_merge( $class_name, array(
			'mode'       => $str( 'logged-in' ),
			'roles'      => $str(),
			'message'    => $str(),
			'showLogin'  => $bool( true ),
			'loginText'  => $str(),
		) ),
		/* LP・公式サイト向け（v1.8.0） */
		'kisaragi/media-text'   => array_merge( $class_name, array(
			'align'    => $str(),
			'image'    => $str(),
			'imageAlt' => $str(),
			'eyebrow'  => $str(),
			'title'    => $str(),
			'body'     => $str(),
			'btnText'   => $str(),
			'btnUrl'    => $str(),
			'btnOpenInNew' => $bool( false ),
			'iconLeft'  => $str(),
			'iconRight' => $str( 'arrow-right' ),
			'reverse'   => $bool( false ),
			'frame'    => $str( 'shadow' ),
			'bg'       => $str( 'none' ),
		) ),
		'kisaragi/feature-grid' => array_merge( $class_name, array(
			'align'   => $str(),
			'columns' => $num( 3 ),
			'style'   => $str( 'card' ),
		) ),
		'kisaragi/feature-item' => array_merge( $class_name, array(
			'icon'      => $str( 'check' ),
			'iconColor' => $str(),
			'customSvg' => $str(),
			'title'     => $str(),
			'body'      => $str(),
			'url'       => $str(),
		) ),
		'kisaragi/check-list'   => array_merge( $class_name, array(
			'title'   => $str(),
			'items'   => $str(),
			'style'   => $str( 'check' ),
			'columns' => $num( 1 ),
		) ),
		'kisaragi/stats'        => array_merge( $class_name, array(
			'align'   => $str(),
			'columns' => $num( 4 ),
		) ),
		'kisaragi/stat-item'    => array_merge( $class_name, array(
			'value' => $str(),
			'unit'  => $str(),
			'label' => $str(),
		) ),
		'kisaragi/pricing'      => array_merge( $class_name, array(
			'align'   => $str(),
			'columns' => $num( 3 ),
		) ),
		'kisaragi/pricing-item' => array_merge( $class_name, array(
			'name'      => $str(),
			'price'     => $str(),
			'period'    => $str(),
			'features'  => $str(),
			'btnText'   => $str(),
			'btnUrl'    => $str(),
			'iconLeft'  => $str(),
			'iconRight' => $str( 'arrow-right' ),
			'highlight' => $bool( false ),
			'badge'     => $str(),
		) ),
		'kisaragi/voice'        => array_merge( $class_name, array(
			'quote'  => $str(),
			'name'   => $str(),
			'role'   => $str(),
			'image'  => $str(),
			'rating' => $num( 5 ),
		) ),
		'kisaragi/timeline'     => array_merge( $class_name, array(
			'align' => $str(),
		) ),
		'kisaragi/timeline-item' => array_merge( $class_name, array(
			'date'  => $str(),
			'title' => $str(),
			'body'  => $str(),
		) ),
		'kisaragi/card-link'    => array_merge( $class_name, array(
			'image'    => $str(),
			'badge'    => $str(),
			'title'    => $str(),
			'body'     => $str(),
			'url'      => $str(),
			'linkText' => $str(),
			'openInNew' => $bool( false ),
		) ),
		'kisaragi/menu-list'    => array_merge( $class_name, array(
			'align'   => $str(),
			'columns' => $num( 1 ),
		) ),
		'kisaragi/menu-item'    => array_merge( $class_name, array(
			'name'  => $str(),
			'price' => $str(),
			'body'  => $str(),
			'image' => $str(),
			'badge' => $str(),
		) ),
		'kisaragi/icon'         => array_merge( $class_name, array(
			'icon'      => $str( 'star' ),
			'customSvg' => $str(),
			'color'     => $str(),
			'bgColor'   => $str(),
			'size'      => $num( 48 ),
			'shape'     => $str( 'none' ),
			'url'       => $str(),
			'align'     => $str( 'center' ),
		) ),
	);
	/**
	 * KISARAGIブロックの属性スキーマ一覧を変更する。
	 * JS側（blocks.js）の定義と一致しない属性はエディターで使えない点に注意。
	 *
	 * @param array $schemas ブロック名 => 属性定義。
	 */
	return apply_filters( 'kisaragi_block_schemas', $schemas );
}

function kisaragi_register_dynamic_blocks() {
	$callbacks = array(
		'kisaragi/box'       => 'kisaragi_render_box',
		'kisaragi/button'    => 'kisaragi_render_button',
		'kisaragi/cta'       => 'kisaragi_render_cta',
		'kisaragi/review'    => 'kisaragi_render_review',
		'kisaragi/step'      => 'kisaragi_render_step',
		'kisaragi/balloon'   => 'kisaragi_render_balloon',
		'kisaragi/hero'      => 'kisaragi_render_hero',
		'kisaragi/section'   => 'kisaragi_render_section',
		'kisaragi/profile'   => 'kisaragi_render_profile',
		'kisaragi/post-list' => 'kisaragi_render_post_list',
		'kisaragi/news-list' => 'kisaragi_render_news_list',
		'kisaragi/part'      => 'kisaragi_render_part_block',
		'kisaragi/ad'        => 'kisaragi_render_ad_block',
		'kisaragi/accordion' => 'kisaragi_render_accordion',
		'kisaragi/accordion-item' => 'kisaragi_render_accordion_item',
		'kisaragi/tabs'      => 'kisaragi_render_tabs',
		'kisaragi/tab-item'  => 'kisaragi_render_tab_item',
		'kisaragi/fullwidth' => 'kisaragi_render_fullwidth',
		'kisaragi/banner-link' => 'kisaragi_render_banner_link',
		'kisaragi/post-slider' => 'kisaragi_render_post_slider',
		'kisaragi/ab-test'     => 'kisaragi_render_ab_test',
		'kisaragi/ab-item'     => 'kisaragi_render_ab_item',
		'kisaragi/rich-columns' => 'kisaragi_render_rich_columns',
		'kisaragi/rich-column'  => 'kisaragi_render_rich_column',
		'kisaragi/rss'          => 'kisaragi_render_rss',
		'kisaragi/restricted'   => 'kisaragi_render_restricted',
		'kisaragi/media-text'   => 'kisaragi_render_media_text',
		'kisaragi/feature-grid' => 'kisaragi_render_feature_grid',
		'kisaragi/feature-item' => 'kisaragi_render_feature_item',
		'kisaragi/check-list'   => 'kisaragi_render_check_list',
		'kisaragi/stats'        => 'kisaragi_render_stats',
		'kisaragi/stat-item'    => 'kisaragi_render_stat_item',
		'kisaragi/pricing'      => 'kisaragi_render_pricing',
		'kisaragi/pricing-item' => 'kisaragi_render_pricing_item',
		'kisaragi/voice'        => 'kisaragi_render_voice',
		'kisaragi/timeline'     => 'kisaragi_render_timeline',
		'kisaragi/timeline-item' => 'kisaragi_render_timeline_item',
		'kisaragi/card-link'    => 'kisaragi_render_card_link',
		'kisaragi/menu-list'    => 'kisaragi_render_menu_list',
		'kisaragi/menu-item'    => 'kisaragi_render_menu_item',
		'kisaragi/icon'         => 'kisaragi_render_icon_block',
	);
	$align_blocks = array( 'kisaragi/hero', 'kisaragi/section', 'kisaragi/post-list', 'kisaragi/fullwidth', 'kisaragi/post-slider', 'kisaragi/rich-columns', 'kisaragi/media-text', 'kisaragi/feature-grid', 'kisaragi/stats', 'kisaragi/pricing', 'kisaragi/timeline', 'kisaragi/menu-list' );
	$parents      = array(
		'kisaragi/accordion-item' => array( 'kisaragi/accordion' ),
		'kisaragi/tab-item'       => array( 'kisaragi/tabs' ),
		'kisaragi/ab-item'        => array( 'kisaragi/ab-test' ),
		'kisaragi/rich-column'    => array( 'kisaragi/rich-columns' ),
		'kisaragi/feature-item'   => array( 'kisaragi/feature-grid' ),
		'kisaragi/stat-item'      => array( 'kisaragi/stats' ),
		'kisaragi/pricing-item'   => array( 'kisaragi/pricing' ),
		'kisaragi/timeline-item'  => array( 'kisaragi/timeline' ),
		'kisaragi/menu-item'      => array( 'kisaragi/menu-list' ),
	);
	/**
	 * KISARAGIブロックの描画コールバック一覧を変更する。
	 *
	 * @param array $callbacks ブロック名 => コールバック。
	 */
	$callbacks = apply_filters( 'kisaragi_block_callbacks', $callbacks );
	/**
	 * 幅広・全幅（align wide/full）に対応するブロック一覧を変更する。
	 *
	 * @param array $align_blocks ブロック名一覧。
	 */
	$align_blocks = apply_filters( 'kisaragi_align_blocks', $align_blocks );
	/**
	 * 子ブロックの親ブロック制限を変更する。
	 *
	 * @param array $parents 子ブロック名 => 親ブロック名一覧。
	 */
	$parents = apply_filters( 'kisaragi_block_parents', $parents );
	foreach ( kisaragi_block_schemas() as $name => $attributes ) {
		$supports = array( 'customClassName' => true );
		if ( in_array( $name, $align_blocks, true ) ) {
			$supports['align'] = array( 'wide', 'full' );
		}
		$args = array(
			'api_version'     => 3,
			'attributes'      => $attributes,
			'supports'        => $supports,
			'render_callback' => $callbacks[ $name ],
		);
		if ( isset( $parents[ $name ] ) ) {
			$args['parent'] = $parents[ $name ];
		}
		/**
		 * ブロック登録引数を変更する。
		 *
		 * @param array  $args 登録引数。
		 * @param string $name ブロック名。
		 */
		$args = apply_filters( 'kisaragi_block_register_args', $args, $name );
		register_block_type( $name, $args );
	}
	/**
	 * KISARAGIブロック登録完了後に実行する。
	 */
	do_action( 'kisaragi_after_register_blocks' );
}
add_action( 'init', 'kisaragi_register_dynamic_blocks' );

/* --- render helpers --- */
function kisaragi_block_str( $attributes, $key ) {
	return ( isset( $attributes[ $key ] ) && is_string( $attributes[ $key ] ) ) ? $attributes[ $key ] : '';
}
function kisaragi_block_has_text( $html ) {
	return '' !== trim( wp_strip_all_tags( (string) $html ) );
}
/** RichText由来の本文HTML。 */
function kisaragi_block_rich( $html ) {
	return wp_kses_post( (string) $html );
}
/** RichText由来の見出し・ボタン等のインラインHTML。 */
function kisaragi_block_inline( $html ) {
	return wp_kses( (string) $html, array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'span'   => array( 'class' => true, 'style' => true ),
		'mark'   => array(),
		's'      => array(),
		'u'      => array(),
	) );
}
function kisaragi_block_enum( $value, $allowed, $default ) {
	return in_array( $value, $allowed, true ) ? $value : $default;
}
/** ベースクラス＋align＋カスタムクラス名を安全に組み立てる。 */
function kisaragi_block_classes( $attributes, $base ) {
	$classes = array( $base );
	$align   = kisaragi_block_str( $attributes, 'align' );
	if ( 'full' === $align || 'wide' === $align ) {
		$classes[] = 'align' . $align;
	}
	$custom = kisaragi_block_str( $attributes, 'className' );
	if ( '' !== trim( $custom ) ) {
		foreach ( preg_split( '/\s+/', trim( $custom ) ) as $token ) {
			$token = sanitize_html_class( $token );
			if ( '' !== $token ) {
				$classes[] = $token;
			}
		}
	}
	$class = implode( ' ', $classes );
	/**
	 * ブロックのクラス名を変更する。
	 *
	 * @param string $class      クラス名。
	 * @param array  $attributes ブロック属性。
	 * @param string $base       ベースクラス。
	 */
	return apply_filters( 'kisaragi_block_classes', $class, $attributes, $base );
}
/** hex / 色名 / rgb() / hsl() のみ許可する。 */
function kisaragi_block_color( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	$hex = sanitize_hex_color( $value );
	if ( $hex ) {
		return $hex;
	}
	if ( preg_match( '/^[a-zA-Z]+$/', $value ) ) {
		return strtolower( $value );
	}
	if ( preg_match( '/^(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\)$/', $value ) ) {
		return $value;
	}
	return '';
}
function kisaragi_block_url( $value ) {
	$url = esc_url( (string) $value );
	return '' !== $url ? $url : '#';
}
/**
 * ボタンアイコン名を検証して返す。
 * 属性未設定（既存コンテンツ）なら $default、明示的に '' なら「なし」。
 * 未定義のアイコン名は「なし」に丸める。
 */
function kisaragi_btn_icon_name( $attributes, $key, $default = '' ) {
	if ( ! is_array( $attributes ) || ! array_key_exists( $key, $attributes ) ) {
		return $default;
	}
	$name = is_string( $attributes[ $key ] ) ? trim( $attributes[ $key ] ) : '';
	$name = isset( kisaragi_icon_paths()[ $name ] ) ? $name : '';
	/**
	 * ボタンアイコン名を変更する。空文字でアイコンなし。
	 *
	 * @param string $name       アイコン名。
	 * @param array  $attributes ブロック属性。
	 * @param string $key        属性キー。
	 * @param string $default    未設定時の既定アイコン名。
	 */
	return apply_filters( 'kisaragi_btn_icon_name', $name, $attributes, $key, $default );
}
/** ボタン内アイコンHTML（空なら空文字）。 */
function kisaragi_btn_icon_html( $name, $side ) {
	$html = '';
	if ( '' !== $name ) {
		$html = '<span class="ksg-btn__icon is-' . ( 'left' === $side ? 'left' : 'right' ) . '" aria-hidden="true">'
			. kisaragi_icon_svg( $name ) . '</span>';
	}
	/**
	 * ボタン内アイコンHTMLを変更する。
	 *
	 * @param string $html HTML。
	 * @param string $name アイコン名。
	 * @param string $side left / right。
	 */
	return apply_filters( 'kisaragi_btn_icon_html', $html, $name, $side );
}
/**
 * ボタン内側HTML（左アイコン＋テキスト＋右アイコン）。
 * 右アイコンの既定は従来の「→」相当の arrow-right。'' 明示でテキストのみ。
 */
function kisaragi_btn_inner( $attributes, $left_key, $right_key, $text_html, $right_default = 'arrow-right' ) {
	$html = kisaragi_btn_icon_html( kisaragi_btn_icon_name( $attributes, $left_key, '' ), 'left' )
		. $text_html
		. kisaragi_btn_icon_html( kisaragi_btn_icon_name( $attributes, $right_key, $right_default ), 'right' );
	/**
	 * ボタン内側HTML（左アイコン＋テキスト＋右アイコン）を変更する。
	 *
	 * @param string $html       HTML。
	 * @param array  $attributes ブロック属性。
	 * @param string $text_html  ボタンテキストHTML。
	 */
	return apply_filters( 'kisaragi_btn_inner_html', $html, $attributes, $text_html );
}

/* --- render callbacks --- */
/**
 * ボックス系ブロック共通の装飾スタイル（背景色・枠線・シャドウ）を返す。
 * 未設定の項目はCSS側の初期値（タイプ別プリセット等）に任せる。
 */
function kisaragi_box_decoration_style( $attributes, $default_blur = 20 ) {
	$styles = array();
	$bg     = kisaragi_block_color( kisaragi_block_str( $attributes, 'bgColor' ) );
	if ( $bg ) {
		$styles[] = 'background-color:' . $bg;
	}
	$border_show = ! isset( $attributes['borderShow'] ) || ! empty( $attributes['borderShow'] );
	$bd          = kisaragi_block_color( kisaragi_block_str( $attributes, 'borderColor' ) );
	if ( ! $border_show ) {
		$styles[] = 'border:none';
	} elseif ( $bd ) {
		$styles[] = 'border:1px solid ' . $bd;
	}
	$blur = isset( $attributes['shadowBlur'] ) ? max( 0, min( 60, (int) $attributes['shadowBlur'] ) ) : $default_blur;
	if ( 0 === $blur ) {
		$styles[] = 'box-shadow:none';
	} elseif ( $blur !== $default_blur ) {
		$styles[] = 'box-shadow:0 6px ' . $blur . 'px rgba(0,0,0,.06)';
	}
	return $styles ? implode( ';', $styles ) : '';
}

function kisaragi_render_box( $attributes ) {
	$type  = kisaragi_block_enum( kisaragi_block_str( $attributes, 'boxType' ), array( 'point', 'info', 'warn', 'ng' ), 'point' );
	$title = kisaragi_block_str( $attributes, 'title' );
	$body  = kisaragi_block_str( $attributes, 'body' );
	$deco  = kisaragi_box_decoration_style( $attributes, 20 );
	$html  = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-box ksg-box--' . $type ) ) . '"'
		. ( $deco ? ' style="' . esc_attr( $deco ) . '"' : '' ) . '>';
	if ( kisaragi_block_has_text( $title ) ) {
		$box_icons = array( 'info' => 'info', 'warn' => 'warning', 'ng' => 'cross' );
		$box_icon  = isset( $box_icons[ $type ] ) ? '<span class="ksg-box__icon">' . kisaragi_icon_svg( $box_icons[ $type ] ) . '</span>' : '';
		$html .= '<div class="ksg-box__title">' . $box_icon . kisaragi_block_inline( $title ) . '</div>';
	}
	$html .= '<div class="ksg-box__body">' . kisaragi_block_rich( $body ) . '</div></div>';
	return $html;
}

function kisaragi_render_button( $attributes ) {
	$text = kisaragi_block_str( $attributes, 'text' );
	if ( ! kisaragi_block_has_text( $text ) ) {
		return '';
	}
	$style = kisaragi_block_enum( kisaragi_block_str( $attributes, 'style' ), array( 'primary', 'sub', 'outline', 'white', 'outline-white' ), 'primary' );
	$size  = kisaragi_block_enum( kisaragi_block_str( $attributes, 'size' ), array( 'normal', 'lg', 'sm' ), 'normal' );
	$align = kisaragi_block_enum( kisaragi_block_str( $attributes, 'align' ), array( 'left', 'center', 'right' ), 'left' );
	$cls   = 'ksg-btn';
	if ( 'primary' !== $style ) {
		$cls .= ' ksg-btn--' . $style;
	}
	if ( 'normal' !== $size ) {
		$cls .= ' ksg-btn--' . $size;
	}
	if ( ! empty( $attributes['block'] ) ) {
		$cls .= ' ksg-btn--block';
	}
	$target = ! empty( $attributes['newTab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
	$btn    = '<a class="' . $cls . '" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'url' ) ) . '"' . $target . '>'
		. kisaragi_btn_inner( $attributes, 'iconLeft', 'iconRight', kisaragi_block_inline( $text ) ) . '</a>';
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-button ksg-button--' . $align ) ) . '">' . $btn . '</div>';
}

function kisaragi_render_cta( $attributes ) {
	$color    = kisaragi_block_enum( kisaragi_block_str( $attributes, 'color' ), array( 'light', 'main', 'dark' ), 'light' );
	$style    = kisaragi_block_enum( kisaragi_block_str( $attributes, 'style' ), array( 'box', 'banner', 'split' ), 'box' );
	$image    = esc_url( kisaragi_block_str( $attributes, 'image' ) );
	$base     = 'ksg-cta-block is-style-' . $style . ( 'light' === $color ? '' : ' is-' . $color );
	$title    = kisaragi_block_str( $attributes, 'title' );
	$body     = kisaragi_block_str( $attributes, 'body' );
	$btn      = kisaragi_block_str( $attributes, 'btnText' );
	$track_id = substr( sanitize_key( kisaragi_block_str( $attributes, 'trackId' ) ), 0, 64 );
	$track    = ( '' !== $track_id ) ? kisaragi_track_attrs( 'cta', $track_id ) : '';
	$button   = '';
	if ( kisaragi_block_has_text( $btn ) ) {
		$button = '<a class="ksg-btn ksg-btn--primary" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btnUrl' ) ) . '">'
			. kisaragi_btn_inner( $attributes, 'iconLeft', 'iconRight', kisaragi_block_inline( $btn ) ) . '</a>';
	}
	$text = '';
	if ( kisaragi_block_has_text( $title ) ) {
		$text .= '<div class="ksg-cta-block__title">' . kisaragi_block_inline( $title ) . '</div>';
	}
	if ( kisaragi_block_has_text( $body ) ) {
		$text .= '<div class="ksg-cta-block__text">' . kisaragi_block_rich( $body ) . '</div>';
	}
	$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, $base ) ) . '"' . $track . '>';
	if ( 'box' === $style ) {
		// 従来表示（中央揃えボックス）を維持する。
		return $html . $text . $button . '</div>';
	}
	if ( 'banner' === $style ) {
		return $html . '<div class="ksg-cta-block__main">' . $text . '</div>'
			. ( '' !== $button ? '<div class="ksg-cta-block__action">' . $button . '</div>' : '' ) . '</div>';
	}
	// split: テキスト＋（画像 or ボタン）の横並び。
	$side = '';
	if ( $image ) {
		$side = '<div class="ksg-cta-block__media"><img src="' . $image . '" alt="" loading="lazy" decoding="async"></div>';
	}
	return $html . '<div class="ksg-cta-block__main">' . $text . $button . '</div>' . $side . '</div>';
}

function kisaragi_render_review( $attributes ) {
	$rating = isset( $attributes['rating'] ) ? (int) $attributes['rating'] : 5;
	$rating = max( 1, min( 5, $rating ) );
	$stars  = str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating );
	$btn    = kisaragi_block_str( $attributes, 'btnText' );
	$html   = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-review' ) ) . '">';
	$html  .= '<div class="ksg-review__name">' . kisaragi_block_inline( kisaragi_block_str( $attributes, 'name' ) ) . '</div>';
	$html  .= '<div class="ksg-review__stars">' . esc_html( $stars ) . '<span class="ksg-review__score">' . esc_html( number_format_i18n( $rating, 1 ) ) . '</span></div>';
	$html  .= '<div class="ksg-review__cols">'
		. '<div class="ksg-review__col ksg-review__col--good"><div class="ksg-review__col-title">' . esc_html__( '良い点', 'kisaragi' ) . '</div>'
		. '<div class="ksg-review__col-body">' . kisaragi_block_rich( kisaragi_block_str( $attributes, 'good' ) ) . '</div></div>'
		. '<div class="ksg-review__col ksg-review__col--bad"><div class="ksg-review__col-title">' . esc_html__( '気になる点', 'kisaragi' ) . '</div>'
		. '<div class="ksg-review__col-body">' . kisaragi_block_rich( kisaragi_block_str( $attributes, 'bad' ) ) . '</div></div></div>';
	if ( kisaragi_block_has_text( $btn ) ) {
		$html .= '<a class="ksg-btn ksg-btn--block" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btnUrl' ) ) . '" rel="nofollow sponsored noopener" target="_blank">' . kisaragi_block_inline( $btn ) . '</a>';
	}
	return $html . '</div>';
}

function kisaragi_render_step( $attributes ) {
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-step' ) ) . '">'
		. '<div class="ksg-step__num">' . kisaragi_block_inline( kisaragi_block_str( $attributes, 'number' ) ) . '</div>'
		. '<div><div class="ksg-step__title">' . kisaragi_block_inline( kisaragi_block_str( $attributes, 'title' ) ) . '</div>'
		. '<div class="ksg-step__body">' . kisaragi_block_rich( kisaragi_block_str( $attributes, 'body' ) ) . '</div></div></div>';
}

function kisaragi_render_balloon( $attributes ) {
	$side    = kisaragi_block_enum( kisaragi_block_str( $attributes, 'side' ), array( 'left', 'right' ), 'left' );
	$name    = kisaragi_block_str( $attributes, 'name' );
	$image   = esc_url( kisaragi_block_str( $attributes, 'image' ) );
	$initial = kisaragi_block_has_text( $name ) ? mb_substr( wp_strip_all_tags( $name ), 0, 1 ) : 'K';
	$base    = 'ksg-balloon' . ( 'right' === $side ? ' ksg-balloon--right' : '' );
	$avatar  = $image ? '<img src="' . $image . '" alt="">' : esc_html( $initial );
	$color   = kisaragi_block_color( kisaragi_block_str( $attributes, 'color' ) );
	$style   = $color ? ' style="' . esc_attr( 'background:' . $color ) . '"' : '';
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, $base ) ) . '">'
		. '<div class="ksg-balloon__avatar"' . $style . '>' . $avatar . '</div>'
		. '<div class="ksg-balloon__main"><div class="ksg-balloon__name">' . kisaragi_block_inline( $name ) . '</div>'
		. '<div class="ksg-balloon__body">' . kisaragi_block_rich( kisaragi_block_str( $attributes, 'body' ) ) . '</div></div></div>';
}

/**
 * ヒーロー記事モードの対象記事を取得する。
 * 公開済み・パスワードなしの通常投稿のみ。見つからなければ null。
 */
function kisaragi_hero_article_post( $source, $post_id ) {
	if ( 'article' === $source ) {
		$post = $post_id ? get_post( $post_id ) : null;
		if ( $post && 'post' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password ) {
			return $post;
		}
		return null;
	}
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 1,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'has_password'        => false,
		'orderby'             => 'date',
		'order'               => 'DESC',
	);
	if ( 'sticky' === $source ) {
		$sticky = get_option( 'sticky_posts' );
		if ( empty( $sticky ) || ! is_array( $sticky ) ) {
			return null;
		}
		$args['post__in'] = array_map( 'absint', $sticky );
	} elseif ( 'popular' === $source ) {
		// 人気順はランキングと同じ閲覧数メタ（_ksg_views）で並べる。
		$args['meta_key'] = '_ksg_views'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- 人気順に必要。
		$args['orderby']  = 'meta_value_num';
	}
	/**
	 * ヒーロー記事モードの対象記事クエリ引数を変更する。
	 *
	 * @param array  $args   クエリ引数。
	 * @param string $source 取得元（latest / popular / sticky）。
	 */
	$args  = apply_filters( 'kisaragi_hero_article_query_args', $args, $source );
	$posts = get_posts( $args );
	if ( ! $posts && 'popular' === $source ) {
		// 閲覧数メタがまだ無いサイトでは最新記事にフォールバック（ランキングと同じ挙動）。
		unset( $args['meta_key'] );
		$args['orderby'] = 'date';
		$posts = get_posts( $args );
	}
	$post = $posts ? $posts[0] : null;
	/**
	 * ヒーロー記事モードの対象記事を変更する。nullで記事なし扱い。
	 *
	 * @param WP_Post|null $post    対象記事。
	 * @param string       $source  取得元。
	 * @param int          $post_id 指定記事ID。
	 */
	return apply_filters( 'kisaragi_hero_article_post', $post, $source, $post_id );
}

/**
 * ヒーロー記事モード（スライダー表示）用に複数記事を取得する。
 * 取得条件は kisaragi_hero_article_post() と同じ（latest / popular / sticky）。
 *
 * @param string $source 取得元。
 * @param int    $count  件数。
 * @return WP_Post[] 記事の配列（無ければ空）。
 */
function kisaragi_hero_article_posts( $source, $count ) {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, (int) $count ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'has_password'        => false,
		'orderby'             => 'date',
		'order'               => 'DESC',
	);
	if ( 'sticky' === $source ) {
		$sticky = get_option( 'sticky_posts' );
		if ( empty( $sticky ) || ! is_array( $sticky ) ) {
			return array();
		}
		$args['post__in'] = array_map( 'absint', $sticky );
	} elseif ( 'popular' === $source ) {
		$args['meta_key'] = '_ksg_views'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- 人気順に必要。
		$args['orderby']  = 'meta_value_num';
	}
	$args  = apply_filters( 'kisaragi_hero_article_query_args', $args, $source );
	$posts = get_posts( $args );
	if ( ! $posts && 'popular' === $source ) {
		unset( $args['meta_key'] );
		$args['orderby'] = 'date';
		$posts = get_posts( $args );
	}
	return $posts ? $posts : array();
}

function kisaragi_render_hero( $attributes ) {
	$height   = kisaragi_block_enum( kisaragi_block_str( $attributes, 'height' ), array( 'small', 'medium', 'large', 'full' ), 'medium' );
	$align    = kisaragi_block_enum( kisaragi_block_str( $attributes, 'textAlign' ), array( 'center', 'left' ), 'center' );
	$layout   = kisaragi_block_enum( kisaragi_block_str( $attributes, 'layout' ), array( 'center', 'split' ), 'center' );
	$bg_style = kisaragi_block_enum( kisaragi_block_str( $attributes, 'bgStyle' ), array( 'solid', 'gradient' ), 'solid' );
	$source   = kisaragi_block_enum( kisaragi_block_str( $attributes, 'source' ), array( 'custom', 'article', 'latest', 'popular', 'sticky' ), 'custom' );
	$overlay  = isset( $attributes['overlay'] ) ? (float) $attributes['overlay'] : 35;
	$overlay  = max( 0, min( 90, $overlay ) ) / 100;
	$bg_image = esc_url( kisaragi_block_str( $attributes, 'bgImage' ) );
	$bg_video = esc_url( kisaragi_block_str( $attributes, 'bgVideo' ) );
	if ( 'split' === $layout ) {
		$bg_video = '';
	}
	$video_mute = ! isset( $attributes['videoMute'] ) || ! empty( $attributes['videoMute'] );
	$video_loop = ! isset( $attributes['videoLoop'] ) || ! empty( $attributes['videoLoop'] );
	$bg_color = kisaragi_block_color( kisaragi_block_str( $attributes, 'bgColor' ) );
	$tx_color = kisaragi_block_color( kisaragi_block_str( $attributes, 'textColor' ) );
	$gradient = null;
	if ( 'gradient' === $bg_style ) {
		$gradient = kisaragi_gradient_preset( kisaragi_block_str( $attributes, 'gradientPreset' ) );
	}
	$styles   = array();
	if ( $bg_color && 'gradient' !== $bg_style ) {
		$styles[] = 'background-color:' . $bg_color;
	}
	if ( $gradient && ! $bg_image ) {
		$styles[] = 'background:' . $gradient['css'];
	}
	if ( $bg_image && ! $bg_video ) {
		$styles[] = 'background-image:url(' . $bg_image . ')';
	}
	if ( $tx_color ) {
		$styles[] = 'color:' . $tx_color;
	}
	$badge   = kisaragi_block_str( $attributes, 'badge' );
	$eyebrow = kisaragi_block_str( $attributes, 'eyebrow' );
	$title   = kisaragi_block_str( $attributes, 'title' );
	$sub     = kisaragi_block_str( $attributes, 'sub' );
	$btn1    = kisaragi_block_str( $attributes, 'btn1Text' );
	$btn2    = kisaragi_block_str( $attributes, 'btn2Text' );
	$base    = 'ksg-hero is-height-' . $height . ' align-' . ( 'split' === $layout ? 'left' : $align )
		. ' is-layout-' . $layout . ( 'gradient' === $bg_style ? ' is-bg-gradient' : '' )
		. ( 'split' === $layout && ! empty( $attributes['visualBottom'] ) ? ' is-visual-bottom' : '' )
		. ( 'split' === $layout && '' !== kisaragi_block_str( $attributes, 'imageSp' ) && 'background' === kisaragi_block_str( $attributes, 'spImageMode' ) ? ' has-sp-bg is-sp-pos-' . kisaragi_block_str( $attributes, 'spBgPosition' ) . ' is-sp-text-' . kisaragi_block_str( $attributes, 'spTextLayout' ) : '' );

	/* --- LP画像モード: ボタン以外はすべて画像で表示（カスタムモード専用） --- */
	if ( 'custom' === $source && ! empty( $attributes['lpMode'] ) ) {
		$lp_image = esc_url( kisaragi_block_str( $attributes, 'lpImage' ) );
		if ( '' !== $lp_image ) {
			$lp_image_sp = esc_url( kisaragi_block_str( $attributes, 'lpImageSp' ) );
			$lp_align    = kisaragi_block_enum( kisaragi_block_str( $attributes, 'lpBtnAlign' ), array( 'left', 'center' ), 'left' );
			$lp_buttons  = '';
			if ( kisaragi_block_has_text( $btn1 ) ) {
				$lp_buttons .= '<a class="ksg-btn ksg-btn--primary ksg-hero__btn1" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btn1Url' ) ) . '">'
					. kisaragi_btn_inner( $attributes, 'btn1IconLeft', 'btn1IconRight', kisaragi_block_inline( $btn1 ) ) . '</a>';
			}
			if ( kisaragi_block_has_text( $btn2 ) ) {
				$lp_buttons .= '<a class="ksg-btn ksg-btn--outline-white ksg-hero__btn2" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btn2Url' ) ) . '">'
					. kisaragi_btn_inner( $attributes, 'btn2IconLeft', 'btn2IconRight', kisaragi_block_inline( $btn2 ) ) . '</a>';
			}
			$lp_alt   = esc_attr( wp_strip_all_tags( $title ) );
			$lp_html  = '<section class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-hero is-lp-image is-lp-align-' . $lp_align . ( 'gradient' === $bg_style ? ' is-bg-gradient' : '' ) . ( '' !== $lp_image_sp ? ' has-lp-sp' : '' ) ) ) . '"'
				. ( $styles ? ' style="' . esc_attr( implode( ';', $styles ) ) . '"' : '' ) . '>'
				. '<img class="ksg-hero__lp-img" src="' . $lp_image . '" alt="' . $lp_alt . '">';
			if ( '' !== $lp_image_sp ) {
				$lp_html .= '<img class="ksg-hero__lp-img-sp" src="' . $lp_image_sp . '" alt="' . $lp_alt . '">';
			}
			if ( '' !== $lp_buttons ) {
				$lp_html .= '<div class="ksg-hero__lp-buttons"><div class="ksg-hero__buttons">' . $lp_buttons . '</div></div>';
			}
			return $lp_html . '</section>';
		}
	}

	/* --- 記事モード: 記事のアイキャッチ＋カテゴリ／タイトル／日付をFV表示 --- */
	if ( 'custom' !== $source ) {
		/* --- 記事モード（スライダー表示）: 複数記事をメインビジュアルとして切り替える --- */
		$article_display = kisaragi_block_enum( kisaragi_block_str( $attributes, 'articleDisplay' ), array( 'single', 'slider' ), 'single' );
		if ( 'slider' === $article_display && 'article' !== $source ) {
			$slider_count = isset( $attributes['sliderCount'] ) ? (int) $attributes['sliderCount'] : 5;
			$slider_count = max( 2, min( 10, $slider_count ) );
			$posts        = kisaragi_hero_article_posts( $source, $slider_count );
			if ( ! $posts ) {
				if ( ! current_user_can( 'edit_posts' ) ) {
					return '';
				}
				return '<section class="' . esc_attr( kisaragi_block_classes( $attributes, $base . ' is-article is-article-empty' ) ) . '">'
					. '<div class="ksg-hero__inner"><p class="ksg-hero__empty-note">'
					. esc_html__( 'ヒーロー（記事スライダー）: 表示する記事が見つかりません。表示タイプの設定を確認してください。', 'kisaragi' )
					. '</p></div></section>';
			}
			$show_cat  = ! isset( $attributes['showCategory'] ) || ! empty( $attributes['showCategory'] );
			$show_date = ! isset( $attributes['showDate'] ) || ! empty( $attributes['showDate'] );
			$autoplay  = ! isset( $attributes['autoplay'] ) || ! empty( $attributes['autoplay'] );
			$interval  = isset( $attributes['interval'] ) ? (int) $attributes['interval'] : 5;
			$interval  = max( 2, min( 10, $interval ) );
			$slider_attrs = ' data-ksg-slider data-per-view="1"';
			if ( $autoplay ) {
				$slider_attrs .= ' data-autoplay="1" data-interval="' . esc_attr( $interval * 1000 ) . '"';
			}
			$slides = '';
			foreach ( $posts as $slide_post ) {
				$permalink    = esc_url( get_permalink( $slide_post ) );
				$thumb        = esc_url( kisaragi_post_thumb_url( $slide_post, 'full', 'maxresdefault' ) );
				$slide_styles = array();
				if ( $bg_color && 'gradient' !== $bg_style ) {
					$slide_styles[] = 'background-color:' . $bg_color;
				}
				if ( $thumb ) {
					$slide_styles[] = 'background-image:url(' . $thumb . ')';
				} elseif ( $bg_image ) {
					$slide_styles[] = 'background-image:url(' . $bg_image . ')';
				}
				$meta = '';
				if ( $show_cat ) {
					$cats = get_the_category( $slide_post->ID );
					if ( $cats ) {
						$cat_color = function_exists( 'kisaragi_term_color' ) ? kisaragi_term_color( $cats[0]->term_id ) : '';
						$meta .= '<span class="ksg-hero__badge ksg-hero__cat"'
							. ( $cat_color ? ' style="' . esc_attr( 'background:' . $cat_color . ';border-color:transparent' ) . '"' : '' )
							. '>' . esc_html( $cats[0]->name ) . '</span>';
					}
				}
				if ( $show_date ) {
					$meta .= '<time class="ksg-hero__date" datetime="' . esc_attr( get_the_date( 'c', $slide_post ) ) . '">'
						. esc_html( get_the_date( '', $slide_post ) ) . '</time>';
				}
				$slides .= '<article class="ksg-slider__slide ksg-hero__slide"'
					. ( $slide_styles ? ' style="' . esc_attr( implode( ';', $slide_styles ) ) . '"' : '' ) . '>'
					. '<div class="ksg-hero__overlay" style="opacity:' . esc_attr( rtrim( rtrim( number_format( $overlay, 2, '.', '' ), '0' ), '.' ) ) . '"></div>'
					. '<a class="ksg-hero__stretched" href="' . $permalink . '" aria-label="'
					. esc_attr( sprintf( __( '記事「%s」を読む', 'kisaragi' ), get_the_title( $slide_post ) ) ) . '"></a>'
					. '<div class="ksg-hero__inner">'
					. ( '' !== $meta ? '<p class="ksg-hero__meta">' . $meta . '</p>' : '' )
					. '<p class="ksg-hero__title"><a class="ksg-hero__article-link" href="' . $permalink . '">'
					. esc_html( get_the_title( $slide_post ) ) . '</a></p>'
					. '</div></article>';
			}
			$html = '<section class="' . esc_attr( kisaragi_block_classes( $attributes, $base . ' is-article is-slider' ) ) . '"'
				. ( $tx_color ? ' style="' . esc_attr( 'color:' . $tx_color ) . '"' : '' ) . $slider_attrs . '>'
				. '<div class="ksg-slider__viewport"><div class="ksg-slider__track">' . $slides . '</div></div>';
			if ( ! isset( $attributes['showArrows'] ) || ! empty( $attributes['showArrows'] ) ) {
				$html .= '<button type="button" class="ksg-slider__arrow is-prev" data-ksg-slider-prev aria-label="' . esc_attr__( '前へ', 'kisaragi' ) . '">‹</button>'
					. '<button type="button" class="ksg-slider__arrow is-next" data-ksg-slider-next aria-label="' . esc_attr__( '次へ', 'kisaragi' ) . '">›</button>';
			}
			if ( ! isset( $attributes['showDots'] ) || ! empty( $attributes['showDots'] ) ) {
				$html .= '<div class="ksg-slider__dots" data-ksg-slider-dots></div>';
			}
			return $html . '</section>';
		}
		$post_id = isset( $attributes['postId'] ) ? absint( $attributes['postId'] ) : 0;
		$post    = kisaragi_hero_article_post( $source, $post_id );
		if ( ! $post ) {
			// 訪問者には何も出さず、編集できるユーザーにだけ控えめに知らせる。
			if ( ! current_user_can( 'edit_posts' ) ) {
				return '';
			}
			return '<section class="' . esc_attr( kisaragi_block_classes( $attributes, $base . ' is-article is-article-empty' ) ) . '">'
				. '<div class="ksg-hero__inner"><p class="ksg-hero__empty-note">'
				. esc_html__( 'ヒーロー（記事モード）: 表示する記事が見つかりません。表示タイプ・記事ID・先頭固定の設定を確認してください。', 'kisaragi' )
				. '</p></div></section>';
		}
		$permalink = esc_url( get_permalink( $post ) );
		$thumb     = esc_url( kisaragi_post_thumb_url( $post, 'full', 'maxresdefault' ) );
		$show_cat  = ! isset( $attributes['showCategory'] ) || ! empty( $attributes['showCategory'] );
		$show_date = ! isset( $attributes['showDate'] ) || ! empty( $attributes['showDate'] );
		$show_exc  = ! empty( $attributes['showExcerpt'] );
		$btn_text  = kisaragi_block_str( $attributes, 'articleBtnText' );
		$styles = array();
		if ( $bg_color && 'gradient' !== $bg_style ) {
			$styles[] = 'background-color:' . $bg_color;
		}
		if ( 'split' !== $layout ) {
			// アイキャッチ全面背景。無ければ設定背景画像、それも無ければグラデーション。
			if ( $thumb ) {
				$styles[] = 'background-image:url(' . $thumb . ')';
			} elseif ( $bg_image ) {
				$styles[] = 'background-image:url(' . $bg_image . ')';
			} elseif ( 'gradient' === $bg_style && $gradient ) {
				$styles[] = 'background:' . $gradient['css'];
			} elseif ( 'gradient' !== $bg_style ) {
				$base .= ' is-bg-gradient';
			}
		}
		if ( $tx_color ) {
			$styles[] = 'color:' . $tx_color;
		}
		$html = '<section class="' . esc_attr( kisaragi_block_classes( $attributes, $base . ' is-article' ) ) . '"'
			. ( $styles ? ' style="' . esc_attr( implode( ';', $styles ) ) . '"' : '' ) . '>';
		if ( 'split' !== $layout ) {
			// 下部グラデーションオーバーレイ（濃さは overlay 設定で調整）。
			$html .= '<div class="ksg-hero__overlay" style="opacity:' . esc_attr( rtrim( rtrim( number_format( $overlay, 2, '.', '' ), '0' ), '.' ) ) . '"></div>';
		}
		// 全体クリック用ストレッチリンク（ボタンは前面で通常リンクとして効く）。
		$html .= '<a class="ksg-hero__stretched" href="' . $permalink . '" aria-label="'
			. esc_attr( sprintf( __( '記事「%s」を読む', 'kisaragi' ), get_the_title( $post ) ) ) . '"></a>';
		$text = '';
		$meta = '';
		if ( $show_cat ) {
			$cats = get_the_category( $post->ID );
			if ( $cats ) {
				$cat_color = function_exists( 'kisaragi_term_color' ) ? kisaragi_term_color( $cats[0]->term_id ) : '';
				$meta .= '<span class="ksg-hero__badge ksg-hero__cat"'
					. ( $cat_color ? ' style="' . esc_attr( 'background:' . $cat_color . ';border-color:transparent' ) . '"' : '' )
					. '>' . esc_html( $cats[0]->name ) . '</span>';
			}
		}
		if ( $show_date ) {
			$meta .= '<time class="ksg-hero__date" datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">'
				. esc_html( get_the_date( '', $post ) ) . '</time>';
		}
		if ( '' !== $meta ) {
			$text .= '<p class="ksg-hero__meta">' . $meta . '</p>';
		}
		// 全体クリックはストレッチリンク、タイトルとボタンも通常リンク。
		$text .= '<h2 class="ksg-hero__title"><a class="ksg-hero__article-link" href="' . $permalink . '">'
			. esc_html( get_the_title( $post ) ) . '</a></h2>';
		if ( $show_exc ) {
			$manual  = trim( (string) $post->post_excerpt );
			$excerpt = $manual
				? wp_strip_all_tags( strip_shortcodes( $manual ) )
				: wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
			$excerpt = trim( preg_replace( '/\s+/u', ' ', $excerpt ) );
			if ( ! $manual && mb_strlen( $excerpt ) > 40 ) {
				$excerpt = mb_substr( $excerpt, 0, 40 ) . '…';
			}
			if ( '' !== $excerpt ) {
				$text .= '<p class="ksg-hero__sub">' . esc_html( $excerpt ) . '</p>';
			}
		}
		// 記事モードのボタンは、ボタン文言が入っている時だけ出す（空なら非表示）。
		if ( kisaragi_block_has_text( $btn_text ) ) {
			$text .= '<div class="ksg-hero__buttons"><a class="ksg-btn ksg-btn--primary ksg-hero__btn1" href="'
				. $permalink . '">' . kisaragi_block_inline( $btn_text ) . kisaragi_btn_icon_html( 'arrow-right', 'right' ) . '</a></div>';
		}
		if ( 'split' === $layout ) {
			$html .= '<div class="ksg-hero__inner ksg-hero__inner--split"><div class="ksg-hero__text">' . $text . '</div>'
				. '<div class="ksg-hero__visual">'
				. kisaragi_media_frame( $thumb, get_the_title( $post ), kisaragi_block_str( $attributes, 'frame' ), '' )
				. '</div></div></section>';
			return $html;
		}
		return $html . '<div class="ksg-hero__inner">' . $text . '</div></section>';
	}

	$html    = '<section class="' . esc_attr( kisaragi_block_classes( $attributes, $base ) ) . '"'
		. ( $styles ? ' style="' . esc_attr( implode( ';', $styles ) ) . '"' : '' ) . '>';
	if ( $bg_video ) {
		$html .= '<video class="ksg-hero__video" src="' . $bg_video . '" autoplay playsinline muted preload="metadata"'
			. ( $video_loop ? ' loop' : '' )
			. ( $bg_image ? ' poster="' . $bg_image . '"' : '' )
			. ' aria-hidden="true"></video>';
	}
	$html   .= '<div class="ksg-hero__overlay" style="opacity:' . esc_attr( rtrim( rtrim( number_format( $overlay, 2, '.', '' ), '0' ), '.' ) ) . '"></div>';
	$image_sp  = kisaragi_block_str( $attributes, 'imageSp' );
	$sp_bg     = ( 'split' === $layout && '' !== $image_sp && 'background' === kisaragi_block_str( $attributes, 'spImageMode' ) );
	$sp_size    = (int) ( $attributes['spBgSize'] ?? 0 );
	$sp_bg_html = $sp_bg ? '<span class="ksg-hero__sp-bg" style="background-image:url(' . esc_url( $image_sp ) . ')' . ( $sp_size > 0 ? ';height:' . $sp_size . '%' : '' ) . '" aria-hidden="true"></span>' : '';
	if ( $bg_video && ! $video_mute ) {
		$sound_off = '<svg class="ksg-hero__sound-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><line x1="16" y1="9.5" x2="21" y2="14.5"/><line x1="21" y1="9.5" x2="16" y2="14.5"/></svg>';
		$sound_on  = '<svg class="ksg-hero__sound-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9.4 9.4 0 0 1 0 13"/></svg>';
		$html .= '<button type="button" class="ksg-hero__sound" data-ksg-video-sound aria-label="音声をオンにする" aria-pressed="false">' . $sound_off . $sound_on . '</button>';
	}
	// badge/eyebrow/title は head、sub/buttons は foot に分ける。
	// SP背景モードでは人物画像を foot の中だけに閉じ込めるため、タイトルが何行でも被らない。
	$head = '';
	if ( kisaragi_block_has_text( $badge ) ) {
		$head .= '<p class="ksg-hero__badge">' . kisaragi_block_inline( $badge ) . '</p>';
	}
	if ( kisaragi_block_has_text( $eyebrow ) ) {
		$head .= '<p class="ksg-hero__eyebrow">' . kisaragi_block_inline( $eyebrow ) . '</p>';
	}
	$head .= '<h2 class="ksg-hero__title">' . kisaragi_block_inline( $title ) . '</h2>';
	// SP背景モードで「ボタンだけ下部」のときは、説明文も上（head）へ。
	$sub_top = ( $sp_bg && 'buttons' === kisaragi_block_str( $attributes, 'spTextLayout' ) );
	if ( $sub_top && kisaragi_block_has_text( $sub ) ) {
		$head .= '<p class="ksg-hero__sub">' . kisaragi_block_inline( $sub ) . '</p>';
	}
	$foot = $sp_bg_html;
	if ( ! $sub_top && kisaragi_block_has_text( $sub ) ) {
		$foot .= '<p class="ksg-hero__sub">' . kisaragi_block_inline( $sub ) . '</p>';
	}
	$buttons = '';
	if ( kisaragi_block_has_text( $btn1 ) ) {
		$buttons .= '<a class="ksg-btn ksg-btn--primary ksg-hero__btn1" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btn1Url' ) ) . '">'
			. kisaragi_btn_inner( $attributes, 'btn1IconLeft', 'btn1IconRight', kisaragi_block_inline( $btn1 ) ) . '</a>';
	}
	if ( kisaragi_block_has_text( $btn2 ) ) {
		$buttons .= '<a class="ksg-btn ksg-btn--outline-white ksg-hero__btn2" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btn2Url' ) ) . '">'
			. kisaragi_btn_inner( $attributes, 'btn2IconLeft', 'btn2IconRight', kisaragi_block_inline( $btn2 ) ) . '</a>';
	}
	if ( '' !== $buttons ) {
		$foot .= '<div class="ksg-hero__buttons">' . $buttons . '</div>';
	}
	$text = '<div class="ksg-hero__head">' . $head . '</div><div class="ksg-hero__foot">' . $foot . '</div>';
	if ( 'split' === $layout ) {
		$html .= '<div class="ksg-hero__inner ksg-hero__inner--split"><div class="ksg-hero__text">' . $text . '</div>'
			. '<div class="ksg-hero__visual">'
			. kisaragi_hero_visual( $attributes, $eyebrow )
			. '</div></div></section>';
		return $html;
	}
	return $html . '<div class="ksg-hero__inner">' . $text . '</div></section>';
}

function kisaragi_render_section( $attributes, $content ) {
	$bg            = kisaragi_block_enum( kisaragi_block_str( $attributes, 'bg' ), array( 'none', 'gray', 'dark', 'main', 'gradient' ), 'none' );
	$pad           = kisaragi_block_enum( kisaragi_block_str( $attributes, 'pad' ), array( 'small', 'medium', 'large' ), 'medium' );
	$heading_align = kisaragi_block_enum( kisaragi_block_str( $attributes, 'headingAlign' ), array( 'center', 'left' ), 'center' );
	$bg_image      = esc_url( kisaragi_block_str( $attributes, 'bgImage' ) );
	$eyebrow       = kisaragi_block_str( $attributes, 'eyebrow' );
	$heading       = kisaragi_block_str( $attributes, 'heading' );
	$sub           = kisaragi_block_str( $attributes, 'sub' );
	$base          = 'ksg-section is-pad-' . $pad . ( 'none' === $bg ? '' : ' is-bg-' . $bg )
		. ( 'left' === $heading_align ? ' is-heading-left' : '' );
	$section_styles = array();
	if ( 'gradient' === $bg ) {
		$gradient = kisaragi_gradient_preset( kisaragi_block_str( $attributes, 'gradientPreset' ) );
		if ( $gradient ) {
			$section_styles[] = 'background:' . $gradient['css'];
		}
	}
	if ( $bg_image ) {
		$section_styles[] = 'background-image:url(' . $bg_image . ')';
		$section_styles[] = 'background-size:cover';
		$section_styles[] = 'background-position:center';
	}
	$html_id       = sanitize_html_class( kisaragi_block_str( $attributes, 'htmlId' ) );
	$html          = '<section class="' . esc_attr( kisaragi_block_classes( $attributes, $base ) ) . '"'
		. ( '' !== $html_id ? ' id="' . esc_attr( $html_id ) . '"' : '' )
		. ( $section_styles ? ' style="' . esc_attr( implode( ';', $section_styles ) ) . '"' : '' ) . '>';
	$html         .= '<div class="ksg-section__inner">';
	if ( kisaragi_block_has_text( $eyebrow ) || kisaragi_block_has_text( $heading ) || kisaragi_block_has_text( $sub ) ) {
		$html .= '<div class="ksg-section__head">';
		if ( kisaragi_block_has_text( $eyebrow ) ) {
			$html .= '<p class="ksg-section__eyebrow">' . kisaragi_block_inline( $eyebrow ) . '</p>';
		}
		if ( kisaragi_block_has_text( $heading ) ) {
			$html .= '<h2 class="ksg-section__title">' . kisaragi_block_inline( $heading ) . '</h2>';
		}
		if ( kisaragi_block_has_text( $sub ) ) {
			$html .= '<p class="ksg-section__sub">' . kisaragi_block_inline( $sub ) . '</p>';
		}
		$html .= '</div>';
	}
	$html .= $content . '</div></section>';
	return $html;
}

function kisaragi_render_profile( $attributes ) {
	$image = esc_url( kisaragi_block_str( $attributes, 'image' ) );
	$links = array(
		'X'         => kisaragi_block_str( $attributes, 'xUrl' ),
		'Instagram' => kisaragi_block_str( $attributes, 'instagramUrl' ),
		'YouTube'   => kisaragi_block_str( $attributes, 'youtubeUrl' ),
		'note'      => kisaragi_block_str( $attributes, 'noteUrl' ),
	);
	$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-profile-block' ) ) . '">';
	if ( $image ) {
		$html .= '<img class="ksg-profile-block__img" src="' . $image . '" alt="">';
	}
	$html .= '<div class="ksg-profile-block__name">' . kisaragi_block_inline( kisaragi_block_str( $attributes, 'name' ) ) . '</div>';
	$html .= '<div class="ksg-profile-block__bio">' . kisaragi_block_rich( kisaragi_block_str( $attributes, 'bio' ) ) . '</div>';
	$link_html = '';
	foreach ( $links as $label => $url ) {
		$url = esc_url( $url );
		if ( $url ) {
			$link_html .= '<a href="' . $url . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
		}
	}
	if ( '' !== $link_html ) {
		$html .= '<div class="ksg-sns">' . $link_html . '</div>';
	}
	return $html . '</div>';
}

/** 記事リスト／スライダー共通のクエリ。$overrides で並び順・カテゴリーを上書きできる。 */
function kisaragi_post_list_query( $attributes, $overrides = array() ) {
	$post_type = isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'post';
	// お知らせ指定で機能がオフ（未登録）の場合は、通常投稿で代替せず空にする。
	if ( kisaragi_news_post_type() === $post_type && ! post_type_exists( $post_type ) ) {
		return new WP_Query( array( 'post__in' => array( 0 ), 'no_found_rows' => true ) );
	}
	if ( ! post_type_exists( $post_type ) || 'attachment' === $post_type ) {
		$post_type = 'post';
	}
	$order_by = isset( $overrides['orderBy'] ) ? $overrides['orderBy'] : ( isset( $attributes['orderBy'] ) ? $attributes['orderBy'] : 'date' );
	$category = array_key_exists( 'category', $overrides ) ? (int) $overrides['category'] : ( isset( $attributes['category'] ) ? (int) $attributes['category'] : 0 );
	$paged    = isset( $overrides['paged'] ) ? max( 1, (int) $overrides['paged'] ) : 1;
	$args     = array(
		'post_type'           => $post_type,
		'posts_per_page'      => max( 1, min( 24, isset( $attributes['count'] ) ? (int) $attributes['count'] : 6 ) ),
		'paged'               => $paged,
		'ignore_sticky_posts' => true,
		// ページ送り時は総ページ数が必要なため found_rows を数える。
		'no_found_rows'       => empty( $overrides['paged'] ),
	);
	// カテゴリー絞り込み。通常投稿は category、お知らせは
	// お知らせカテゴリー（ksg_news_cat）のタームIDとして扱う。
	if ( kisaragi_news_post_type() === $post_type && taxonomy_exists( kisaragi_news_taxonomy() ) ) {
		$tax_query = array();
		if ( $category ) {
			$tax_query[] = array(
				'taxonomy' => kisaragi_news_taxonomy(),
				'field'    => 'term_id',
				'terms'    => array( $category ),
			);
		}
		$exclude = kisaragi_parse_id_list( isset( $attributes['excludeCategories'] ) ? $attributes['excludeCategories'] : '' );
		if ( $exclude ) {
			$tax_query[] = array(
				'taxonomy' => kisaragi_news_taxonomy(),
				'field'    => 'term_id',
				'terms'    => $exclude,
				'operator' => 'NOT IN',
			);
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- カテゴリー絞り込みに必要。
		}
	} elseif ( is_object_in_taxonomy( $post_type, 'category' ) ) {
		if ( $category ) {
			$args['cat'] = $category;
		}
		$exclude = kisaragi_parse_id_list( isset( $attributes['excludeCategories'] ) ? $attributes['excludeCategories'] : '' );
		if ( $exclude ) {
			$args['category__not_in'] = $exclude;
		}
	}
	if ( 'popular' === $order_by ) {
		$args['meta_key'] = '_ksg_views';
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'DESC';
	} elseif ( 'random' === $order_by ) {
		$args['orderby'] = 'rand';
	} elseif ( 'modified' === $order_by ) {
		$args['orderby'] = 'modified';
		$args['order']   = 'DESC';
	} else {
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
	}
	/**
	 * 記事リスト／スライダーのクエリ引数を変更する。
	 *
	 * @param array $args       クエリ引数。
	 * @param array $attributes ブロック属性。
	 * @param array $overrides  上書き指定。
	 */
	$args  = apply_filters( 'kisaragi_post_list_query_args', $args, $attributes, $overrides );
	$query = new WP_Query( $args );
	if ( ! $query->have_posts() && 'popular' === $order_by ) {
		unset( $args['meta_key'] );
		$args['orderby'] = 'date';
		$query = new WP_Query( $args );
	}
	return $query;
}

/**
 * ランキングデザイン設定（人気順のときだけ有効）。
 *
 * rankDesign: standard（従来の丸バッジ）/ podium（表彰台）/ medal（金銀銅メダル）
 *             / magazine（特大アウトライン数字）/ bar（閲覧数バー付きリスト）
 *             / dark（ダーク背景カード）/ editorial（特大アウトライン数字＋横並びリスト行）
 * rankBadge:  auto（デザイン標準）/ circle / square / medal / number / outline / none
 * rankFeature: auto（表彰台のみ大）/ none / medium / large（1位フィーチャー）
 *
 * 既存ブロック（属性なし）は standard/auto/auto となり、従来表示のまま。
 * 明示バッジ要素を描画するのは standard 以外、またはバッジ形を
 * 上書きした場合だけ（standard は従来通り CSS カウンターの ::before）。
 *
 * @return array|null 人気順でなければ null。
 */
function kisaragi_rank_settings( $attributes, $effective_order ) {
	if ( 'popular' !== $effective_order ) {
		return null;
	}
	$design  = kisaragi_block_enum(
		isset( $attributes['rankDesign'] ) ? $attributes['rankDesign'] : 'standard',
		array( 'standard', 'podium', 'medal', 'magazine', 'bar', 'dark', 'editorial' ),
		'standard'
	);
	$badge   = kisaragi_block_enum(
		isset( $attributes['rankBadge'] ) ? $attributes['rankBadge'] : 'auto',
		array( 'auto', 'circle', 'square', 'medal', 'number', 'outline', 'none' ),
		'auto'
	);
	$feature = kisaragi_block_enum(
		isset( $attributes['rankFeature'] ) ? $attributes['rankFeature'] : 'auto',
		array( 'auto', 'none', 'medium', 'large' ),
		'auto'
	);
	if ( 'auto' === $feature ) {
		$feature = ( 'podium' === $design ) ? 'large' : 'none';
	}
	// エディトリアルは横並びリスト行そのものがデザインのため、
	// 1位フィーチャー（カード拡大）は適用しない。
	if ( 'editorial' === $design ) {
		$feature = 'none';
	}
	// バッジ形の解決（auto はデザインごとの標準形）。
	$badge_shape = $badge;
	if ( 'auto' === $badge_shape ) {
		$defaults    = array(
			'standard' => 'circle',
			'podium'   => 'medal',
			'medal'    => 'medal',
			'magazine' => 'number',
			'bar'      => 'number',
			'dark'     => 'square',
			'editorial' => 'outline',
		);
		$badge_shape = $defaults[ $design ];
	}
	$settings = array(
		'design'   => $design,
		'badge'    => $badge_shape,
		'feature'  => $feature,
		// 明示バッジ要素を出すか（standard＋auto は従来の ::before のまま）。
		'explicit' => ( 'standard' !== $design || 'auto' !== $badge ),
	);
	/**
	 * ランキングデザイン設定を変更する。
	 *
	 * @param array $settings   設定（design / badge / feature / explicit）。
	 * @param array $attributes ブロック属性。
	 */
	return apply_filters( 'kisaragi_rank_settings', $settings, $attributes );
}

/** ランキング用クラス群（既定値のときは空＝従来のクラス文字列のまま）。 */
function kisaragi_rank_classes( $rank ) {
	if ( ! $rank ) {
		return '';
	}
	$classes = '';
	if ( 'standard' !== $rank['design'] ) {
		$classes .= ' ksg-rank--' . $rank['design'];
	}
	if ( $rank['explicit'] ) {
		$classes .= ' ksg-rank--explicit';
	}
	if ( 'none' !== $rank['feature'] ) {
		$classes .= ' ksg-rank-feature--' . $rank['feature'];
	}
	/**
	 * ランキング用クラス名を変更する。
	 *
	 * @param string $classes クラス名。
	 * @param array  $rank    ランキング設定。
	 */
	return apply_filters( 'kisaragi_rank_classes', $classes, $rank );
}

/** 記事カード群のHTML。 */
function kisaragi_post_cards_html( $query, $attributes, $order_by = null, $rank_offset = 0 ) {
	$layout  = kisaragi_block_enum( isset( $attributes['layout'] ) ? $attributes['layout'] : 'card', array( 'card', 'simple', 'list', 'blog', 'thumb-large', 'text', 'news' ), 'card' );
	$columns = isset( $attributes['columns'] ) && 2 === (int) $attributes['columns'] ? 2 : 3;
	$class   = 'ksg-posts ksg-posts--' . $layout;
	// 人気順は順位バッジ表示（style.css の .ksg-posts--popular）用にクラスで示す。
	// style.css はエディタにも読み込まれるためフロント／エディタ共通で表示される。
	$effective_order = null !== $order_by ? $order_by : ( isset( $attributes['orderBy'] ) ? $attributes['orderBy'] : 'date' );
	if ( 'popular' === $effective_order ) {
		$class .= ' ksg-posts--popular';
	}
	// ランキングデザイン（人気順のみ。既定値はクラスを足さず従来表示）。
	$rank = kisaragi_rank_settings( $attributes, $effective_order );
	if ( $rank ) {
		$class .= kisaragi_rank_classes( $rank );
		// 表彰台／フィーチャーはカード系レイアウト専用のグリッド。
		// リスト／テキスト／ニュースではバッジのみ反映する。
		if ( ! in_array( $layout, array( 'card', 'thumb-large' ), true ) && 'bar' !== $rank['design'] ) {
			$class = str_replace( ' ksg-rank-feature--' . $rank['feature'], '', $class );
		}
	}
	if ( in_array( $layout, array( 'card', 'simple', 'thumb-large' ), true ) ) {
		$class .= ' ksg-posts--cols-' . $columns;
	}
	// バー型の閲覧数バー割合用に最大閲覧数を先に取る。
	$max_views = 0;
	if ( $rank && 'bar' === $rank['design'] ) {
		foreach ( $query->posts as $rank_post ) {
			$max_views = max( $max_views, (int) get_post_meta( $rank_post->ID, '_ksg_views', true ) );
		}
	}
	ob_start();
	echo '<div class="' . esc_attr( $class ) . '">';
	$rank_num = max( 0, (int) $rank_offset );
	while ( $query->have_posts() ) {
		$query->the_post();
		$rank_num++;
		$views = (int) get_post_meta( get_the_ID(), '_ksg_views', true );
		get_template_part( 'template-parts/post-card', null, array(
			'show_date'    => ! isset( $attributes['showDate'] ) || ! empty( $attributes['showDate'] ),
			'show_cat'     => ! isset( $attributes['showCat'] ) || ! empty( $attributes['showCat'] ),
			'show_excerpt' => ! isset( $attributes['showExcerpt'] ) || ! empty( $attributes['showExcerpt'] ),
			'show_author'  => ! empty( $attributes['showAuthor'] ),
			'show_views'   => ! empty( $attributes['showViews'] ),
			'show_thumb'   => 'text' !== $layout || ( $rank && in_array( $rank['design'], array( 'bar', 'editorial' ), true ) ),
			'layout'       => $layout,
			// ランキング明示バッジ（standard＋auto のときは 0＝従来の ::before）。
			'rank'         => ( $rank && $rank['explicit'] ) ? $rank_num : 0,
			'rank_badge'   => $rank ? $rank['badge'] : '',
			'rank_design'  => $rank ? $rank['design'] : '',
			'rank_ratio'   => $max_views > 0 ? round( $views / $max_views * 100 ) : 0,
		) );
	}
	echo '</div>';
	wp_reset_postdata();
	$html = ob_get_clean();
	/**
	 * 記事カード群HTMLを変更する。
	 *
	 * @param string   $html       HTML。
	 * @param WP_Query $query      クエリ。
	 * @param array    $attributes ブロック属性。
	 * @param string   $layout     レイアウト。
	 */
	return apply_filters( 'kisaragi_post_cards_html', $html, $query, $attributes, $layout );
}


/**
 * 現在のアーカイブ文脈（記事リスト「アーカイブ連動」の非同期読み込み用）。
 * アーカイブ以外は null。
 *
 * @return array|null 文脈（type ほか）。
 */
function kisaragi_archive_sync_context() {
	$context = null;
	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && isset( $term->term_id ) ) {
			$context = array( 'type' => 'term', 'taxonomy' => $term->taxonomy, 'term_id' => (int) $term->term_id );
		}
	} elseif ( is_post_type_archive() ) {
		$post_type = get_query_var( 'post_type' );
		if ( is_array( $post_type ) ) {
			$post_type = reset( $post_type );
		}
		if ( $post_type ) {
			$context = array( 'type' => 'post_type_archive', 'post_type' => $post_type );
		}
	} elseif ( is_author() ) {
		$context = array( 'type' => 'author', 'author' => (int) get_query_var( 'author' ) );
	} elseif ( is_date() ) {
		$context = array(
			'type'     => 'date',
			'year'     => (int) get_query_var( 'year' ),
			'monthnum' => (int) get_query_var( 'monthnum' ),
			'day'      => (int) get_query_var( 'day' ),
		);
	} elseif ( is_home() && ! is_front_page() ) {
		$context = array( 'type' => 'home', 'post_type' => 'post' );
	}
	/**
	 * 記事リスト「アーカイブ連動」の文脈を変更する。
	 *
	 * @param array|null $context 文脈（アーカイブ以外はnull）。
	 */
	return apply_filters( 'kisaragi_archive_sync_context', $context );
}

/**
 * アーカイブ文脈からクエリを再構築する（非同期読み込み用）。
 * 文脈が不正な場合は空クエリを返す。
 *
 * @param array $context  kisaragi_archive_sync_context() の文脈。
 * @param int   $per_page 1ページあたり件数。
 * @param int   $paged    ページ番号。
 * @return WP_Query
 */
function kisaragi_archive_sync_query( $context, $per_page, $paged ) {
	$args = array(
		'posts_per_page'      => max( 1, min( 50, (int) $per_page ) ),
		'paged'               => max( 1, (int) $paged ),
		'ignore_sticky_posts' => true,
	);
	$type = isset( $context['type'] ) ? $context['type'] : '';
	if ( 'term' === $type && isset( $context['taxonomy'], $context['term_id'] ) && taxonomy_exists( $context['taxonomy'] ) ) {
		$taxonomy = get_taxonomy( $context['taxonomy'] );
		$args['post_type'] = $taxonomy && $taxonomy->object_type ? $taxonomy->object_type : 'post';
		$args['tax_query'] = array( array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- ターム絞り込みに必要。
			'taxonomy' => $context['taxonomy'],
			'field'    => 'term_id',
			'terms'    => array( (int) $context['term_id'] ),
		) );
	} elseif ( 'post_type_archive' === $type && isset( $context['post_type'] ) && post_type_exists( $context['post_type'] ) ) {
		$args['post_type'] = $context['post_type'];
	} elseif ( 'author' === $type && ! empty( $context['author'] ) ) {
		$args['author'] = (int) $context['author'];
	} elseif ( 'date' === $type ) {
		foreach ( array( 'year', 'monthnum', 'day' ) as $key ) {
			if ( ! empty( $context[ $key ] ) ) {
				$args[ $key ] = (int) $context[ $key ];
			}
		}
	} elseif ( 'home' === $type ) {
		$args['post_type'] = 'post';
	} else {
		return new WP_Query( array( 'post__in' => array( 0 ), 'no_found_rows' => true ) );
	}
	/**
	 * アーカイブ連動クエリ引数を変更する。
	 *
	 * @param array $args    クエリ引数。
	 * @param array $context アーカイブ文脈。
	 */
	$args = apply_filters( 'kisaragi_archive_sync_query_args', $args, $context );
	return new WP_Query( $args );
}

/**
 * 記事リスト「アーカイブ連動」描画。
 * メインクエリの現在ページの記事を、ブロックのレイアウト設定で表示する。
 * 件数・並び順・投稿タイプ・カテゴリー指定はメインクエリに従う。
 * ページ送りは通常ページネーション、非同期指定時は「もっと見る」。
 */
function kisaragi_render_post_list_archive_sync( $attributes, $paging ) {
	global $wp_query;
	$query = clone $wp_query;
	$query->rewind_posts();
	if ( ! $query->have_posts() ) {
		return '<div class="ksg-empty">' . esc_html( apply_filters( 'kisaragi_post_list_empty_message', __( '記事がまだありません。', 'kisaragi' ) ) ) . '</div>';
	}
	$html        = kisaragi_post_cards_html( $query, $attributes, 'date' );
	$current     = max( 1, (int) get_query_var( 'paged' ) );
	$total_pages = max( 1, (int) $wp_query->max_num_pages );
	$is_async    = ( 'async-button' === $paging || 'async-infinite' === $paging );
	if ( $is_async && $current < $total_pages ) {
		$attrs = kisaragi_post_list_public_attrs( $attributes );
		$attrs['archiveSync']    = true;
		$attrs['archiveContext'] = kisaragi_archive_sync_context();
		$attrs['count']          = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
		$html .= '<div class="ksg-load-more"><button type="button" class="ksg-load-more__btn"'
			. ' data-ksg-post-list-more data-ksg-paging-mode="' . esc_attr( $paging ) . '"'
			. ' data-ksg-page="' . esc_attr( $current ) . '" data-ksg-total-pages="' . esc_attr( $total_pages ) . '"'
			. ' data-ksg-attrs="' . esc_attr( wp_json_encode( $attrs ) ) . '">'
			. esc_html( apply_filters( 'kisaragi_post_list_load_more_label', __( 'もっと見る', 'kisaragi' ) ) )
			. '</button></div>';
	} elseif ( ! $is_async && $total_pages > 1 ) {
		$pagination = paginate_links( apply_filters( 'kisaragi_pagination_args', array(
			'mid_size'  => 2,
			'prev_text' => __( '前へ', 'kisaragi' ),
			'next_text' => __( '次へ', 'kisaragi' ),
			'current'   => $current,
			'total'     => $total_pages,
		) ) );
		$pagination = apply_filters( 'kisaragi_pagination_html', $pagination );
		if ( $pagination ) {
			$html .= '<nav class="ksg-pagination" aria-label="' . esc_attr__( 'ページネーション', 'kisaragi' ) . '">' . $pagination . '</nav>'; // phpcs:ignore -- paginate_links output.
		}
	}
	$wrapper = kisaragi_block_classes( $attributes, 'ksg-post-list-block' );
	if ( 'ksg-post-list-block' !== $wrapper || $total_pages > 1 ) {
		$html = '<div class="' . esc_attr( $wrapper ) . '">' . $html . '</div>';
	}
	return $html;
}

/**
 * 記事リストブロック描画。
 * 空表示文言は kisaragi_post_list_empty_message フィルターで変更できる。
 *
 * @param string $message 空表示文言。
 */
function kisaragi_render_post_list( $attributes ) {
	// タブ切替モード: 新着／人気／カテゴリー別タブ（JSで切替、無効時は全表示）。
	if ( ! empty( $attributes['tabMode'] ) ) {
		$tabs = array(
			array( 'label' => __( '新着', 'kisaragi' ), 'orderBy' => 'date', 'category' => isset( $attributes['category'] ) ? (int) $attributes['category'] : 0 ),
			array( 'label' => __( '人気', 'kisaragi' ), 'orderBy' => 'popular', 'category' => isset( $attributes['category'] ) ? (int) $attributes['category'] : 0 ),
		);
		foreach ( array_slice( kisaragi_parse_id_list( isset( $attributes['tabCategories'] ) ? $attributes['tabCategories'] : '' ), 0, 4 ) as $cat_id ) {
			// お知らせ表示時はお知らせカテゴリー、それ以外は通常カテゴリーのターム。
			$term = ( isset( $attributes['postType'] ) && kisaragi_news_post_type() === $attributes['postType'] )
				? get_term( $cat_id, kisaragi_news_taxonomy() )
				: get_category( $cat_id );
			if ( $term && ! is_wp_error( $term ) ) {
				$tabs[] = array( 'label' => $term->name, 'orderBy' => 'date', 'category' => $cat_id );
			}
		}
		/**
		 * 記事リストのタブ一覧を変更する。
		 *
		 * @param array $tabs       タブ（label / orderBy / category）。
		 * @param array $attributes ブロック属性。
		 */
		$tabs = apply_filters( 'kisaragi_post_list_tabs', $tabs, $attributes );
		$uid  = 'ksg-post-tabs-' . substr( md5( wp_json_encode( $attributes ) . wp_unique_id() ), 0, 8 );
		$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-post-tabs' ) ) . '" data-ksg-post-tabs>';
		$html .= '<div class="ksg-tabs__nav" role="tablist">';
		foreach ( $tabs as $i => $tab ) {
			$html .= '<button type="button" class="ksg-tabs__tab' . ( 0 === $i ? ' is-active' : '' ) . '" role="tab"'
				. ' aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $uid . '-' . $i ) . '"'
				. ' data-ksg-post-tab="' . $i . '">' . esc_html( $tab['label'] ) . '</button>';
		}
		$html .= '</div>';
		foreach ( $tabs as $i => $tab ) {
			$query = kisaragi_post_list_query( $attributes, $tab );
			// エディタプレビュー（REST）ではフロント初期表示と同じく先頭パネルだけ見せる。
			$panel_hidden = ( $i > 0 && defined( 'REST_REQUEST' ) && REST_REQUEST ) ? ' hidden' : '';
			$html .= '<div class="ksg-post-tabs__panel" id="' . esc_attr( $uid . '-' . $i ) . '" role="tabpanel" data-ksg-post-panel="' . $i . '"' . $panel_hidden . '>';
			$html .= $query->have_posts()
				? kisaragi_post_cards_html( $query, $attributes, $tab['orderBy'] )
				: '<div class="ksg-empty">' . esc_html( apply_filters( 'kisaragi_post_list_empty_message', __( '記事がまだありません。', 'kisaragi' ) ) ) . '</div>';
			$html .= '</div>';
		}
		return $html . '</div>';
	}
	// 続きの見せ方（タブモード時は無効）。none は従来通り先頭のみ。
	// 未知値（旧 pagination 等）は none 扱いにして既存コンテンツを壊さない。
	$paging = kisaragi_block_enum(
		isset( $attributes['pagingMode'] ) ? $attributes['pagingMode'] : 'none',
		array( 'none', 'link', 'async-button', 'async-infinite' ),
		'none'
	);
	$is_async = ( 'async-button' === $paging || 'async-infinite' === $paging );
	// アーカイブ連動: アーカイブ表示中はメインクエリの記事を表示する。
	// 通常ページ・エディタプレビューでは通常の記事リストとして表示する。
	if ( ! empty( $attributes['archiveSync'] ) && kisaragi_archive_sync_context() ) {
		return kisaragi_render_post_list_archive_sync( $attributes, $paging );
	}
	$query    = kisaragi_post_list_query( $attributes, $is_async ? array( 'paged' => 1 ) : array() );
	if ( ! $query->have_posts() ) {
		return '<div class="ksg-empty">' . esc_html( apply_filters( 'kisaragi_post_list_empty_message', __( '記事がまだありません。', 'kisaragi' ) ) ) . '</div>';
	}
	$html        = kisaragi_post_cards_html( $query, $attributes );
	$total_pages = max( 1, (int) $query->max_num_pages );
	if ( 'link' === $paging ) {
		$more_text = isset( $attributes['moreText'] ) ? trim( (string) $attributes['moreText'] ) : '記事一覧へ';
		if ( '' !== $more_text ) {
			$more_url = isset( $attributes['moreUrl'] ) ? trim( (string) $attributes['moreUrl'] ) : '';
			if ( '' === $more_url ) {
				$category  = isset( $attributes['category'] ) ? (int) $attributes['category'] : 0;
				$post_type = isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'post';
				if ( $category && kisaragi_news_post_type() === $post_type && taxonomy_exists( kisaragi_news_taxonomy() ) ) {
					$term_link = get_term_link( $category, kisaragi_news_taxonomy() );
					$more_url  = ( $term_link && ! is_wp_error( $term_link ) ) ? $term_link : '';
				} elseif ( $category ) {
					$more_url = get_category_link( $category );
				}
				if ( '' === $more_url ) {
					$posts_page = (int) get_option( 'page_for_posts' );
					$more_url   = $posts_page ? get_permalink( $posts_page ) : home_url( '/' );
				}
			}
			if ( $more_url ) {
				$is_text    = 'text' === kisaragi_mod( 'more_link_style' );
				$more_class = $is_text ? 'ksg-post-list__more-link is-text' : 'ksg-btn ksg-btn--outline';
				// 固定ボタン。ボタン表示のときだけ従来通り右矢印（SVG）を出す。
				$more_icon  = $is_text ? '' : kisaragi_btn_icon_html( 'arrow-right', 'right' );
				$html .= '<div class="ksg-post-list__more"><a class="' . esc_attr( $more_class ) . '" href="' . esc_url( $more_url ) . '">' . esc_html( $more_text ) . $more_icon . '</a></div>';
			}
		}
	} elseif ( $is_async && $total_pages > 1 ) {
		$html .= '<div class="ksg-load-more"><button type="button" class="ksg-load-more__btn"'
			. ' data-ksg-post-list-more data-ksg-paging-mode="' . esc_attr( $paging ) . '"'
			. ' data-ksg-page="1" data-ksg-total-pages="' . esc_attr( $total_pages ) . '"'
			. ' data-ksg-attrs="' . esc_attr( wp_json_encode( kisaragi_post_list_public_attrs( $attributes ) ) ) . '">'
			. esc_html(
				/**
				 * 記事リスト「もっと見る」ボタン文言を変更する。
				 *
				 * @param string $label 文言。
				 */
				apply_filters( 'kisaragi_post_list_load_more_label', __( 'もっと見る', 'kisaragi' ) )
			) . '</button></div>';
	}
	// align／カスタムクラスは外側ラッパーで受ける（カード群のクラスは固定）。
	$wrapper = kisaragi_block_classes( $attributes, 'ksg-post-list-block' );
	if ( 'none' !== $paging || 'ksg-post-list-block' !== $wrapper ) {
		$html = '<div class="' . esc_attr( $wrapper ) . '">' . $html . '</div>';
	}
	return $html;
}


/** アーカイブ連動の文脈をホワイトリスト検証する（AJAX側でも再検証）。 */
function kisaragi_sanitize_archive_context( $context ) {
	if ( ! is_array( $context ) || ! isset( $context['type'] ) ) {
		return null;
	}
	switch ( $context['type'] ) {
		case 'term':
			if ( isset( $context['taxonomy'], $context['term_id'] ) && taxonomy_exists( $context['taxonomy'] ) ) {
				return array( 'type' => 'term', 'taxonomy' => sanitize_key( $context['taxonomy'] ), 'term_id' => (int) $context['term_id'] );
			}
			return null;
		case 'post_type_archive':
			if ( isset( $context['post_type'] ) && post_type_exists( $context['post_type'] ) ) {
				return array( 'type' => 'post_type_archive', 'post_type' => sanitize_key( $context['post_type'] ) );
			}
			return null;
		case 'author':
			return ! empty( $context['author'] ) ? array( 'type' => 'author', 'author' => (int) $context['author'] ) : null;
		case 'date':
			return array(
				'type'     => 'date',
				'year'     => isset( $context['year'] ) ? (int) $context['year'] : 0,
				'monthnum' => isset( $context['monthnum'] ) ? (int) $context['monthnum'] : 0,
				'day'      => isset( $context['day'] ) ? (int) $context['day'] : 0,
			);
		case 'home':
			return array( 'type' => 'home', 'post_type' => 'post' );
	}
	return null;
}

/**
 * 非同期読み込みへ渡してよい属性だけを正規化する（ホワイトリスト）。
 * AJAX 側でも同じ関数で再検証するため、改変されても安全な値に丸まる。
 */
function kisaragi_post_list_public_attrs( $attributes ) {
	// 戻り値は kisaragi_post_list_public_attrs フィルターで変更できる（下部参照）。
	$bool = function ( $key, $default ) use ( $attributes ) {
		if ( ! isset( $attributes[ $key ] ) ) {
			return $default;
		}
		return filter_var( $attributes[ $key ], FILTER_VALIDATE_BOOLEAN );
	};
	$public = array(
		'category'          => isset( $attributes['category'] ) ? max( 0, (int) $attributes['category'] ) : 0,
		'count'             => max( 1, min( 50, isset( $attributes['count'] ) ? (int) $attributes['count'] : 6 ) ), // アーカイブ連動では表示設定の件数が入るため上限50。
		'layout'            => kisaragi_block_enum( isset( $attributes['layout'] ) ? $attributes['layout'] : 'card', array( 'card', 'simple', 'list', 'blog', 'thumb-large', 'text', 'news' ), 'card' ),
		'columns'           => isset( $attributes['columns'] ) && 2 === (int) $attributes['columns'] ? 2 : 3,
		'orderBy'           => kisaragi_block_enum( isset( $attributes['orderBy'] ) ? $attributes['orderBy'] : 'date', array( 'date', 'popular', 'random', 'modified' ), 'date' ),
		'showDate'          => $bool( 'showDate', true ),
		'showCat'           => $bool( 'showCat', true ),
		'showExcerpt'       => $bool( 'showExcerpt', true ),
		'showAuthor'        => $bool( 'showAuthor', false ),
		'showViews'         => $bool( 'showViews', false ),
		'excludeCategories' => isset( $attributes['excludeCategories'] ) ? implode( ',', kisaragi_parse_id_list( $attributes['excludeCategories'] ) ) : '',
		'postType'          => isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'post',
		'rankDesign'        => kisaragi_block_enum( isset( $attributes['rankDesign'] ) ? $attributes['rankDesign'] : 'standard', array( 'standard', 'podium', 'medal', 'magazine', 'bar', 'dark', 'editorial' ), 'standard' ),
		'rankBadge'         => kisaragi_block_enum( isset( $attributes['rankBadge'] ) ? $attributes['rankBadge'] : 'auto', array( 'auto', 'circle', 'square', 'medal', 'number', 'outline', 'none' ), 'auto' ),
		'rankFeature'       => kisaragi_block_enum( isset( $attributes['rankFeature'] ) ? $attributes['rankFeature'] : 'auto', array( 'auto', 'none', 'medium', 'large' ), 'auto' ),
		'archiveSync'       => $bool( 'archiveSync', false ),
		'archiveContext'    => kisaragi_sanitize_archive_context( isset( $attributes['archiveContext'] ) ? $attributes['archiveContext'] : null ),
	);
	/**
	 * 非同期読み込みへ渡す記事リスト属性を変更する。
	 * AJAX側でも同じ検証を通るため、許可外の値は丸められる。
	 *
	 * @param array $public     正規化済み属性。
	 * @param array $attributes 元の属性。
	 */
	return apply_filters( 'kisaragi_post_list_public_attrs', $public, $attributes );
}

/** 記事リスト非同期読み込み: 次ページのカードHTMLを返す。 */
function kisaragi_post_list_more_handler() {
	check_ajax_referer( 'kisaragi_post_list_more', 'nonce' );
	$raw   = isset( $_POST['attrs'] ) ? wp_unslash( $_POST['attrs'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSONをデコード後ホワイトリスト検証する。
	$attrs = is_string( $raw ) ? json_decode( $raw, true ) : null;
	if ( ! is_array( $attrs ) ) {
		wp_send_json_error( array( 'message' => 'invalid attrs' ), 400 );
	}
	$attrs = kisaragi_post_list_public_attrs( $attrs );
	$paged = isset( $_POST['page'] ) ? max( 2, (int) $_POST['page'] ) : 2;
	$query = ( ! empty( $attrs['archiveSync'] ) && ! empty( $attrs['archiveContext'] ) )
		? kisaragi_archive_sync_query( $attrs['archiveContext'], $attrs['count'], $paged )
		: kisaragi_post_list_query( $attrs, array( 'paged' => $paged ) );
	if ( ! $query->have_posts() ) {
		wp_send_json_success( array( 'html' => '', 'page' => $paged, 'totalPages' => max( 1, (int) $query->max_num_pages ), 'hasMore' => false ) );
	}
	$html = kisaragi_post_cards_html( $query, $attrs, ! empty( $attrs['archiveSync'] ) ? 'date' : null, ( $paged - 1 ) * $attrs['count'] );
	wp_send_json_success( array(
		'html'       => $html,
		'page'       => $paged,
		'totalPages' => max( 1, (int) $query->max_num_pages ),
		'hasMore'    => $paged < (int) $query->max_num_pages,
	) );
}
add_action( 'wp_ajax_kisaragi_post_list_more', 'kisaragi_post_list_more_handler' );
add_action( 'wp_ajax_nopriv_kisaragi_post_list_more', 'kisaragi_post_list_more_handler' );

/**
 * 記事スライダーブロック描画。
 * 矢印の aria-label は kisaragi_slider_prev_label / kisaragi_slider_next_label
 * フィルターで変更できる。
 *
 * @param string $label aria-label。
 */
function kisaragi_render_post_slider( $attributes ) {
	$query = kisaragi_post_list_query( $attributes );
	if ( ! $query->have_posts() ) {
		return '<div class="ksg-empty">' . esc_html( apply_filters( 'kisaragi_post_list_empty_message', __( '記事がまだありません。', 'kisaragi' ) ) ) . '</div>';
	}
	$autoplay = ! isset( $attributes['autoplay'] ) || ! empty( $attributes['autoplay'] );
	$interval = isset( $attributes['interval'] ) ? max( 2, min( 30, (int) $attributes['interval'] ) ) : 5;
	// ランキングデザイン（人気順のみ）。スライダーはスライド幅を変えると
	// 送り量計算がずれるため、表彰台／フィーチャーは幅変更なしの
	// メダル強調表示に読み替える（style.css の .ksg-slider 側で対応）。
	$rank      = kisaragi_rank_settings( $attributes, isset( $attributes['orderBy'] ) ? $attributes['orderBy'] : 'date' );
	$max_views = 0;
	if ( $rank && 'bar' === $rank['design'] ) {
		foreach ( $query->posts as $rank_post ) {
			$max_views = max( $max_views, (int) get_post_meta( $rank_post->ID, '_ksg_views', true ) );
		}
	}
	$slides   = array();
	$rank_num = 0;
	while ( $query->have_posts() ) {
		$query->the_post();
		$rank_num++;
		$views = (int) get_post_meta( get_the_ID(), '_ksg_views', true );
		ob_start();
		get_template_part( 'template-parts/post-card', null, array(
			'show_date'    => ! isset( $attributes['showDate'] ) || ! empty( $attributes['showDate'] ),
			'show_cat'     => ! isset( $attributes['showCat'] ) || ! empty( $attributes['showCat'] ),
			'show_excerpt' => ! empty( $attributes['showExcerpt'] ),
			'show_author'  => false,
			'show_views'   => ! empty( $attributes['showViews'] ),
			'show_thumb'   => true,
			'rank'         => ( $rank && $rank['explicit'] ) ? $rank_num : 0,
			'rank_badge'   => $rank ? $rank['badge'] : '',
			'rank_design'  => $rank ? $rank['design'] : '',
			'rank_ratio'   => $max_views > 0 ? round( $views / $max_views * 100 ) : 0,
		) );
		$slides[] = '<div class="ksg-slider__slide">' . ob_get_clean() . '</div>';
	}
	wp_reset_postdata();
	$slider_class = kisaragi_block_classes( $attributes, 'ksg-slider' );
	if ( $rank && 'standard' !== $rank['design'] ) {
		$slider_class .= ' ksg-rank--' . $rank['design'];
	}
	if ( $rank && $rank['explicit'] ) {
		$slider_class .= ' ksg-rank--explicit';
	}
	$html = '<div class="' . esc_attr( $slider_class ) . '" data-ksg-slider'
		. ' data-autoplay="' . ( $autoplay ? '1' : '0' ) . '" data-interval="' . esc_attr( $interval * 1000 ) . '"'. '>'
		. '<div class="ksg-slider__viewport"><div class="ksg-slider__track">' . implode( '', $slides ) . '</div></div>';
	if ( count( $slides ) > 1 && ( ! isset( $attributes['showArrows'] ) || ! empty( $attributes['showArrows'] ) ) ) {
		$html .= '<button type="button" class="ksg-slider__arrow is-prev" data-ksg-slider-prev aria-label="' . esc_attr( apply_filters( 'kisaragi_slider_prev_label', __( '前の記事', 'kisaragi' ) ) ) . '">‹</button>'
			. '<button type="button" class="ksg-slider__arrow is-next" data-ksg-slider-next aria-label="' . esc_attr( apply_filters( 'kisaragi_slider_next_label', __( '次の記事', 'kisaragi' ) ) ) . '">›</button>';
	}
	if ( count( $slides ) > 1 && ( ! isset( $attributes['showDots'] ) || ! empty( $attributes['showDots'] ) ) ) {
		$html .= '<div class="ksg-slider__dots" data-ksg-slider-dots>';
		// フロントではJSがドットを生成する。エディタプレビュー（REST）では
		// JSが動かないため、PC表示（3枚見せ）想定の静的ドットを出す。
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$dot_count = max( 1, count( $slides ) - 2 );
			for ( $d = 0; $d < $dot_count; $d++ ) {
				$html .= '<span class="ksg-slider__dot' . ( 0 === $d ? ' is-active' : '' ) . '"></span>';
			}
		}
		$html .= '</div>';
	}
	return $html . '</div>';
}

/**
 * ABテスト: 全パターンを描画し、フロントJSがCookie＋表示割合で1つだけ表示する。
 * キャッシュ環境でも振り分けが効くようJS方式。表示計測もJSから送る。
 */
function kisaragi_render_ab_test( $attributes, $content ) {
	$test_id = substr( sanitize_key( kisaragi_block_str( $attributes, 'testId' ) ), 0, 64 );
	if ( '' === $test_id ) {
		$test_id = 'ab-' . substr( md5( $content ), 0, 8 );
	}
	$days = isset( $attributes['cookieDays'] ) ? max( 0, min( 365, (int) $attributes['cookieDays'] ) ) : 30;
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-ab-test' ) ) . '"'
		. ' data-ksg-ab-test="' . esc_attr( $test_id ) . '" data-ksg-ab-days="' . esc_attr( $days ) . '">'
		. $content . '</div>';
}

function kisaragi_render_ab_item( $attributes, $content ) {
	$label  = sanitize_text_field( wp_strip_all_tags( kisaragi_block_str( $attributes, 'label' ) ) );
	$weight = isset( $attributes['weight'] ) ? max( 1, min( 100, (int) $attributes['weight'] ) ) : 1;
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-ab-item' ) ) . '"'
		. ' data-ksg-ab-label="' . esc_attr( $label ) . '" data-ksg-ab-weight="' . esc_attr( $weight ) . '">'
		. $content . '</div>';
}

/**
 * お知らせリストブロック描画。
 * 空表示文言は kisaragi_news_list_empty_message フィルターで変更できる。
 *
 * @param string $message 空表示文言。
 */
function kisaragi_render_news_list( $attributes ) {
	// postType 属性が無い既存ブロックは従来通り通常投稿＋カテゴリー表示
	// （後方互換）。ksg_news 指定時はお知らせカスタム投稿を表示する。
	$post_type = isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'post';
	// お知らせ指定で機能がオフ（未登録）の場合は、通常投稿で代替せず空表示。
	if ( kisaragi_news_post_type() === $post_type && ! post_type_exists( $post_type ) ) {
		return '<div class="ksg-empty">' . esc_html( apply_filters( 'kisaragi_news_list_empty_message', __( 'お知らせがまだありません。', 'kisaragi' ) ) ) . '</div>';
	}
	if ( ! post_type_exists( $post_type ) || 'attachment' === $post_type ) {
		$post_type = 'post';
	}
	$is_news = kisaragi_news_post_type() === $post_type;
	$args    = array(
		'post_type'           => $post_type,
		'posts_per_page'      => max( 1, min( 30, isset( $attributes['count'] ) ? (int) $attributes['count'] : 5 ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( ! empty( $attributes['category'] ) ) {
		if ( $is_news && taxonomy_exists( kisaragi_news_taxonomy() ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- カテゴリー絞り込みに必要。
				array(
					'taxonomy' => kisaragi_news_taxonomy(),
					'field'    => 'term_id',
					'terms'    => array( (int) $attributes['category'] ),
				),
			);
		} elseif ( is_object_in_taxonomy( $post_type, 'category' ) ) {
			$args['cat'] = (int) $attributes['category'];
		}
	}
	/**
	 * お知らせリストのクエリ引数を変更する。
	 *
	 * @param array $args       クエリ引数。
	 * @param array $attributes ブロック属性。
	 */
	$args  = apply_filters( 'kisaragi_news_list_query_args', $args, $attributes );
	$query = new WP_Query( $args );
	if ( ! $query->have_posts() ) {
		return '<div class="ksg-empty">' . esc_html( apply_filters( 'kisaragi_news_list_empty_message', __( 'お知らせがまだありません。', 'kisaragi' ) ) ) . '</div>';
	}
	$show_thumb = ! empty( $attributes['showThumb'] );
	$show_cat   = ! empty( $attributes['showCat'] );
	$html       = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-news-list-wrap' ) ) . '">';
	$html      .= '<ul class="ksg-news-list' . ( $show_thumb ? '' : ' is-no-thumb' ) . ( $show_cat ? '' : ' is-no-cat' ) . '">';
	while ( $query->have_posts() ) {
		$query->the_post();
		$html .= '<li class="ksg-news-list__item">';
		if ( $show_thumb ) {
			$html .= '<span class="ksg-news-list__thumb" aria-hidden="true">' . kisaragi_thumb_html( 'kisaragi-card' ) . '</span>'; // phpcs:ignore -- helper escapes fallback label.
		}
		$html .= '<time class="ksg-news-list__date" datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date( 'Y.m.d' ) ) . '</time>';
		if ( $show_cat ) {
			$terms = kisaragi_post_display_terms();
			if ( $terms ) {
				if ( $is_news ) {
					$html .= '<a class="ksg-news-list__cat" href="' . esc_url( get_term_link( $terms[0] ) ) . '">' . esc_html( $terms[0]->name ) . '</a>';
				} else {
					$html .= '<span class="ksg-news-list__cat">' . esc_html( $terms[0]->name ) . '</span>';
				}
			} else {
				$html .= '<span class="ksg-news-list__cat is-empty" aria-hidden="true"></span>';
			}
		}
		$html .= '<a class="ksg-news-list__title" href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a>';
		$html .= '<span class="ksg-news-list__arrow" aria-hidden="true">›</span></li>';
	}
	$html .= '</ul>';
	wp_reset_postdata();
	$more_text = isset( $attributes['moreText'] ) ? trim( (string) $attributes['moreText'] ) : 'お知らせ一覧へ';
	if ( '' !== $more_text ) {
		$more_url = isset( $attributes['moreUrl'] ) ? trim( (string) $attributes['moreUrl'] ) : '';
		if ( '' === $more_url ) {
			if ( 'post' === $post_type ) {
				$posts_page = (int) get_option( 'page_for_posts' );
				$more_url   = $posts_page ? get_permalink( $posts_page ) : home_url( '/' );
			} else {
				$more_url = get_post_type_archive_link( $post_type );
			}
		}
		if ( $more_url ) {
			$is_text    = 'text' === kisaragi_mod( 'more_link_style' );
			$more_class = $is_text ? 'ksg-news-list__more-link is-text' : 'ksg-btn ksg-btn--outline';
			// 固定ボタン。ボタン表示のときだけ従来通り右矢印（SVG）を出す。
			$more_icon  = $is_text ? '' : kisaragi_btn_icon_html( 'arrow-right', 'right' );
			$html .= '<div class="ksg-news-list__more"><a class="' . esc_attr( $more_class ) . '" href="' . esc_url( $more_url ) . '">' . esc_html( $more_text ) . $more_icon . '</a></div>';
		}
	}
	$html .= '</div>';
	return $html;
}

function kisaragi_render_part_block( $attributes ) {
	$html = kisaragi_render_part( isset( $attributes['partId'] ) ? $attributes['partId'] : 0 );
	$custom = kisaragi_block_str( $attributes, 'className' );
	if ( '' !== $html && '' !== trim( $custom ) ) {
		$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-part-block' ) ) . '">' . $html . '</div>';
	}
	if ( '' === $html && current_user_can( 'edit_posts' ) ) {
		return '<div class="ksg-editor-note">' . esc_html__( 'ブロックパーツが選択されていません（右側の設定から選んでください）。', 'kisaragi' ) . '</div>';
	}
	return $html;
}

function kisaragi_render_ad_block( $attributes ) {
	$html = kisaragi_render_ad( isset( $attributes['adId'] ) ? $attributes['adId'] : 0 );
	$custom = kisaragi_block_str( $attributes, 'className' );
	if ( '' !== $html && '' !== trim( $custom ) ) {
		$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-ad-block' ) ) . '">' . $html . '</div>';
	}
	if ( '' === $html && current_user_can( 'edit_posts' ) ) {
		return '<div class="ksg-editor-note">' . esc_html__( '広告タグが選択されていません（右側の設定から選んでください）。広告タグは管理画面「広告タグ」で作成できます。', 'kisaragi' ) . '</div>';
	}
	return $html;
}

/**
 * アコーディオンのデザイン一覧（キー => ラベル）。
 * simple=シンプル / card=カード / line=ライン / filled=見出し塗り / soft=やわらか。
 *
 * @return array<string,string>
 */
function kisaragi_accordion_designs() {
	$designs = array(
		'simple' => __( 'シンプル', 'kisaragi' ),
		'card'   => __( 'カード', 'kisaragi' ),
		'line'   => __( 'ライン', 'kisaragi' ),
		'filled' => __( '見出し塗り', 'kisaragi' ),
		'soft'   => __( 'やわらか', 'kisaragi' ),
	);
	/**
	 * アコーディオンのデザイン一覧を変更する。
	 * 追加したキーには .ksg-accordion--{キー} のCSSを用意すること。
	 *
	 * @param array $designs キー => ラベル。
	 */
	$designs = apply_filters( 'kisaragi_accordion_designs', $designs );
	return is_array( $designs ) && $designs ? $designs : array( 'simple' => __( 'シンプル', 'kisaragi' ) );
}

function kisaragi_render_accordion( $attributes, $content, $block = null ) {
	$faq = '';
	if ( ! empty( $attributes['faqSchema'] ) && function_exists( 'kisaragi_schema_faq_jsonld' ) ) {
		$faq = kisaragi_schema_faq_jsonld( $block );
	}
	$designs = kisaragi_accordion_designs();
	$design  = kisaragi_block_str( $attributes, 'design' );
	if ( ! isset( $designs[ $design ] ) ) {
		$design = isset( $designs['simple'] ) ? 'simple' : (string) array_key_first( $designs );
	}
	// 見出し／内容の色はCSS変数で渡す（未指定はデザイン既定色）。
	$vars = array(
		'--ksg-acc-title-bg'   => 'titleBgColor',
		'--ksg-acc-title-text' => 'titleTextColor',
		'--ksg-acc-body-bg'    => 'bodyBgColor',
		'--ksg-acc-body-text'  => 'bodyTextColor',
	);
	$styles = array();
	foreach ( $vars as $var => $key ) {
		$color = kisaragi_block_color( kisaragi_block_str( $attributes, $key ) );
		if ( $color ) {
			$styles[] = $var . ':' . $color;
		}
	}
	$style = $styles ? ' style="' . esc_attr( implode( ';', $styles ) ) . '"' : '';
	$class = kisaragi_block_classes( $attributes, 'ksg-accordion ksg-accordion--' . sanitize_html_class( $design ) );
	return '<div class="' . esc_attr( $class ) . '"' . $style . '>' . $content . '</div>' . $faq;
}

/**
 * アコーディオン項目のアイコン表示モードを解決する。
 * - 'custom': 見出し・内容アイコンを個別設定（iconCustomize=true、または
 *   iconMode未設定の既存コンテンツでアイコン設定済みの場合の互換）
 * - 'qa': FAQ用Q/Aバッジ
 * - 'none': アイコンなし（iconMode='none' 明示、または未設定でアイコンも未設定）
 *
 * @param array $attributes ブロック属性。
 * @return string 'custom'|'qa'|'none'
 */
function kisaragi_accordion_icon_mode( $attributes ) {
	if ( ! empty( $attributes['iconCustomize'] ) ) {
		return 'custom';
	}
	$mode = kisaragi_block_str( $attributes, 'iconMode' );
	if ( 'qa' === $mode || 'none' === $mode ) {
		return $mode;
	}
	// 既存コンテンツ互換: モード未設定でもアイコンが入っていれば従来表示。
	if ( '' !== kisaragi_block_str( $attributes, 'titleIcon' ) || '' !== kisaragi_block_str( $attributes, 'contentIcon' ) ) {
		return 'custom';
	}
	return 'none';
}

function kisaragi_render_accordion_item( $attributes, $content ) {
	$open = ! empty( $attributes['open'] ) ? ' open' : '';
	$mode = kisaragi_accordion_icon_mode( $attributes );
	if ( 'qa' === $mode ) {
		$title_icon   = kisaragi_accordion_qa_html( $attributes, 'Q' );
		$content_icon = kisaragi_accordion_qa_html( $attributes, 'A' );
	} elseif ( 'custom' === $mode ) {
		$title_icon   = kisaragi_accordion_icon_html( $attributes, 'titleIcon', 'titleIconColor' );
		$content_icon = kisaragi_accordion_icon_html( $attributes, 'contentIcon', 'contentIconColor' );
	} else {
		$title_icon   = '';
		$content_icon = '';
	}
	$title_class = 'ksg-accordion__title' . ( '' !== $title_icon ? ' has-icon' : '' );
	$body_class  = 'ksg-accordion__body' . ( '' !== $content_icon ? ' has-icon' : '' );
	$body        = '' !== $content_icon
		? $content_icon . '<div class="ksg-accordion__body-inner">' . $content . '</div>'
		: $content;
	return '<details class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-accordion__item' ) ) . '"' . $open . '>'
		. '<summary class="' . esc_attr( $title_class ) . '">' . $title_icon
		. '<span class="ksg-accordion__title-text">' . kisaragi_block_inline( kisaragi_block_str( $attributes, 'title' ) ) . '</span></summary>'
		. '<div class="' . esc_attr( $body_class ) . '">' . $body . '</div></details>';
}

/** アコーディオン見出し・内容アイコンHTML（未設定・未定義名は空文字。色未設定はテーマカラー追随）。 */
function kisaragi_accordion_icon_html( $attributes, $icon_key, $color_key ) {
	$name = kisaragi_btn_icon_name( $attributes, $icon_key, '' );
	if ( '' === $name ) {
		return '';
	}
	$color = sanitize_hex_color( kisaragi_block_str( $attributes, $color_key ) );
	$style = $color ? ' style="' . esc_attr( 'color:' . $color ) . '"' : '';
	$html  = '<span class="ksg-accordion__icon" aria-hidden="true"' . $style . '>'
		. kisaragi_icon_svg( $name ) . '</span>';
	/**
	 * アコーディオンアイコンHTMLを変更する。
	 *
	 * @param string $html       HTML。
	 * @param array  $attributes ブロック属性。
	 * @param string $icon_key   アイコン属性キー（Q/Aバッジは 'qaQ' / 'qaA'）。
	 */
	return apply_filters( 'kisaragi_accordion_icon_html', $html, $attributes, $icon_key );
}

/** FAQ用Q/AバッジHTML（円形バッジ。見出し=Q、内容=A）。 */
function kisaragi_accordion_qa_html( $attributes, $letter ) {
	$letter = 'A' === $letter ? 'A' : 'Q';
	$html   = '<span class="ksg-accordion__qa ksg-accordion__qa--' . strtolower( $letter ) . '" aria-hidden="true">'
		. $letter . '</span>';
	/** This filter is documented in kisaragi_accordion_icon_html(). */
	return apply_filters( 'kisaragi_accordion_icon_html', $html, $attributes, 'qa' . $letter );
}

function kisaragi_render_tabs( $attributes, $content ) {
	$style = kisaragi_block_enum( kisaragi_block_str( $attributes, 'tabStyle' ), array( 'normal', 'block', 'underline' ), 'normal' );
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-tabs is-style-' . $style ) ) . '" data-ksg-tabs>' . $content . '</div>';
}

function kisaragi_render_tab_item( $attributes, $content ) {
	$label = kisaragi_block_str( $attributes, 'label' );
	// JS無効時は見出し付きで縦並び表示。JS有効時はタブUIに変換される。
	return '<section class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-tab-item' ) ) . '" data-ksg-tab-label="' . esc_attr( wp_strip_all_tags( $label ) ) . '">'
		. '<h3 class="ksg-tab-item__title">' . kisaragi_block_inline( $label ) . '</h3>'
		. '<div class="ksg-tab-item__body">' . $content . '</div></section>';
}

function kisaragi_render_fullwidth( $attributes, $content ) {
	$bg_color = kisaragi_block_color( kisaragi_block_str( $attributes, 'bgColor' ) );
	$bg_image = esc_url( kisaragi_block_str( $attributes, 'bgImage' ) );
	$tx_color = kisaragi_block_color( kisaragi_block_str( $attributes, 'textColor' ) );
	$overlay  = isset( $attributes['overlay'] ) ? (float) $attributes['overlay'] : 0;
	$overlay  = max( 0, min( 90, $overlay ) ) / 100;
	$pad_top  = isset( $attributes['paddingTop'] ) ? max( 0, min( 10, (float) $attributes['paddingTop'] ) ) : 4;
	$pad_bot  = isset( $attributes['paddingBottom'] ) ? max( 0, min( 10, (float) $attributes['paddingBottom'] ) ) : 4;
	$styles   = array(
		'padding-top:' . rtrim( rtrim( number_format( $pad_top, 1, '.', '' ), '0' ), '.' ) . 'em',
		'padding-bottom:' . rtrim( rtrim( number_format( $pad_bot, 1, '.', '' ), '0' ), '.' ) . 'em',
	);
	if ( $bg_color ) {
		$styles[] = 'background-color:' . $bg_color;
	}
	if ( $bg_image ) {
		$styles[] = 'background-image:url(' . $bg_image . ')';
	}
	if ( $tx_color ) {
		$styles[] = 'color:' . $tx_color;
	}
	$html  = '<section class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-fullwidth' ) ) . '" style="' . esc_attr( implode( ';', $styles ) ) . '">';
	if ( $overlay > 0 ) {
		$html .= '<div class="ksg-fullwidth__overlay" style="opacity:' . esc_attr( rtrim( rtrim( number_format( $overlay, 2, '.', '' ), '0' ), '.' ) ) . '"></div>';
	}
	$html .= '<div class="ksg-fullwidth__inner">' . $content . '</div></section>';
	return $html;
}

function kisaragi_render_banner_link( $attributes ) {
	$image = esc_url( kisaragi_block_str( $attributes, 'image' ) );
	$title = kisaragi_block_str( $attributes, 'title' );
	$body  = kisaragi_block_str( $attributes, 'body' );
	$link  = kisaragi_block_str( $attributes, 'linkText' );
	$html  = '<a class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-banner-link' ) ) . '" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'url' ) ) . '">';
	if ( $image ) {
		$html .= '<span class="ksg-banner-link__img"><img src="' . $image . '" alt="" loading="lazy" decoding="async"></span>';
	}
	$html .= '<span class="ksg-banner-link__body">';
	if ( kisaragi_block_has_text( $title ) ) {
		$html .= '<span class="ksg-banner-link__title">' . kisaragi_block_inline( $title ) . '</span>';
	}
	if ( kisaragi_block_has_text( $body ) ) {
		$html .= '<span class="ksg-banner-link__text">' . kisaragi_block_inline( $body ) . '</span>';
	}
	if ( kisaragi_block_has_text( $link ) ) {
		$html .= '<span class="ksg-banner-link__more">' . kisaragi_block_inline( $link ) . ' →</span>';
	}
	$html .= '</span></a>';
	return $html;
}


function kisaragi_render_rich_columns( $attributes, $content ) {
	$pc     = isset( $attributes['columnsPc'] ) ? max( 1, min( 6, (int) $attributes['columnsPc'] ) ) : 3;
	$tablet = isset( $attributes['columnsTablet'] ) ? max( 1, min( 6, (int) $attributes['columnsTablet'] ) ) : 2;
	$mobile = isset( $attributes['columnsMobile'] ) ? max( 1, min( 4, (int) $attributes['columnsMobile'] ) ) : 1;
	$ratio  = kisaragi_block_enum( kisaragi_block_str( $attributes, 'ratio' ), array( 'equal', '2-1', '1-2', '3-1', '1-3', '2-1-1', '1-2-1', '1-1-2' ), 'equal' );
	$gap    = isset( $attributes['gap'] ) ? max( 0, min( 80, (int) $attributes['gap'] ) ) : 24;
	$valign = kisaragi_block_enum( kisaragi_block_str( $attributes, 'verticalAlign' ), array( 'stretch', 'start', 'center', 'end' ), 'stretch' );
	$style  = '--ksg-rc-pc:' . $pc . ';--ksg-rc-tablet:' . $tablet . ';--ksg-rc-mobile:' . $mobile
		. ';--ksg-rc-gap:' . $gap . 'px;align-items:' . $valign;
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-rich-columns is-ratio-' . $ratio ) ) . '" style="' . esc_attr( $style ) . '">'
		. $content . '</div>';
}

function kisaragi_render_rich_column( $attributes, $content ) {
	$bg      = kisaragi_block_color( kisaragi_block_str( $attributes, 'bgColor' ) );
	$tx      = kisaragi_block_color( kisaragi_block_str( $attributes, 'textColor' ) );
	$bd      = kisaragi_block_color( kisaragi_block_str( $attributes, 'borderColor' ) );
	$padding = isset( $attributes['padding'] ) ? max( 0, min( 80, (int) $attributes['padding'] ) ) : 24;
	$radius  = isset( $attributes['radius'] ) ? max( 0, min( 48, (int) $attributes['radius'] ) ) : 12;
	$styles  = array();
	// 背景色も枠線もシャドウも無いカラムは余白・角丸を付けず、素のカラムとして扱う。
	$deco = kisaragi_box_decoration_style( $attributes, 0 );
	if ( $bg || $bd || $deco ) {
		$styles[] = 'padding:' . $padding . 'px';
		$styles[] = 'border-radius:' . $radius . 'px';
		if ( $deco ) {
			$styles[] = $deco;
		}
	}
	if ( $tx ) {
		$styles[] = 'color:' . $tx;
	}
	$base = 'ksg-rich-column' . ( $tx ? ' has-text-color' : '' );
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, $base ) ) . '"'
		. ( $styles ? ' style="' . esc_attr( implode( ';', $styles ) ) . '"' : '' ) . '>'
		. $content . '</div>';
}

/**
 * RSSブロック: 外部フィードを取得して一覧表示する。
 * 取得結果は transient にキャッシュし、失敗時はフォールバック文言を出す。
 */
function kisaragi_render_rss( $attributes ) {
	$url = esc_url_raw( kisaragi_block_str( $attributes, 'feedUrl' ) );
	$scheme = $url ? wp_parse_url( $url, PHP_URL_SCHEME ) : '';
	if ( ! $url || ! in_array( $scheme, array( 'http', 'https' ), true ) || ! wp_http_validate_url( $url ) ) {
		if ( current_user_can( 'edit_posts' ) ) {
			return '<div class="ksg-editor-note">' . esc_html__( 'RSSフィードのURLが未設定か、正しくありません（右側の設定で http/https のフィードURLを入力してください）。', 'kisaragi' ) . '</div>';
		}
		return '';
	}
	$count       = isset( $attributes['count'] ) ? max( 1, min( 30, (int) $attributes['count'] ) ) : 5;
	$cache_hours = isset( $attributes['cacheHours'] ) ? max( 0, min( 168, (int) $attributes['cacheHours'] ) ) : 12;
	$layout      = kisaragi_block_enum( kisaragi_block_str( $attributes, 'layout' ), array( 'list', 'card' ), 'list' );
	$show_date   = ! isset( $attributes['showDate'] ) || ! empty( $attributes['showDate'] );
	$show_site   = ! isset( $attributes['showSite'] ) || ! empty( $attributes['showSite'] );
	$show_excerpt = ! empty( $attributes['showExcerpt'] );

	$cache_key = 'ksg_rss_' . md5( $url . '|' . $count );
	$items     = $cache_hours > 0 ? get_transient( $cache_key ) : false;
	if ( ! is_array( $items ) ) {
		$items = array();
		if ( ! function_exists( 'fetch_feed' ) ) {
			include_once ABSPATH . WPINC . '/feed.php';
		}
		$feed = fetch_feed( $url );
		if ( ! is_wp_error( $feed ) ) {
			$site_name = (string) $feed->get_title();
			foreach ( $feed->get_items( 0, $count ) as $item ) {
				$date = $item->get_date( 'U' );
				$items[] = array(
					'title'   => (string) $item->get_title(),
					'link'    => (string) $item->get_permalink(),
					'date'    => $date ? (int) $date : 0,
					'site'    => $site_name,
					'excerpt' => wp_trim_words( wp_strip_all_tags( (string) $item->get_description() ), 40, '…' ),
				);
			}
		}
		if ( $items && $cache_hours > 0 ) {
			set_transient( $cache_key, $items, $cache_hours * HOUR_IN_SECONDS );
		}
	}

	/**
	 * RSSブロックの取得項目を変更する。
	 *
	 * @param array  $items      項目（title / link / date / site / excerpt）。
	 * @param string $url        フィードURL。
	 * @param array  $attributes ブロック属性。
	 */
	$items = apply_filters( 'kisaragi_rss_items', $items, $url, $attributes );
	if ( ! $items ) {
		return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-rss ksg-rss--empty' ) ) . '">'
			. '<p>' . esc_html(
			/**
			 * RSS取得失敗時の文言を変更する。
			 *
			 * @param string $message 文言。
			 * @param string $url     フィードURL。
			 */
			apply_filters( 'kisaragi_rss_empty_message', __( 'フィードを取得できませんでした。時間をおいて再度お試しください。', 'kisaragi' ), $url )
		) . '</p></div>';
	}

	$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-rss ksg-rss--' . $layout ) ) . '"><ul class="ksg-rss__list">';
	foreach ( $items as $item ) {
		$link = esc_url( $item['link'] );
		$html .= '<li class="ksg-rss__item">';
		$html .= $link
			? '<a class="ksg-rss__title" href="' . $link . '" target="_blank" rel="noopener">' . esc_html( $item['title'] ) . '</a>'
			: '<span class="ksg-rss__title">' . esc_html( $item['title'] ) . '</span>';
		$meta = array();
		if ( $show_date && ! empty( $item['date'] ) ) {
			$meta[] = '<time datetime="' . esc_attr( gmdate( 'c', $item['date'] ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $item['date'] ) ) . '</time>';
		}
		if ( $show_site && ! empty( $item['site'] ) ) {
			$meta[] = '<span class="ksg-rss__site">' . esc_html( $item['site'] ) . '</span>';
		}
		if ( $meta ) {
			$html .= '<span class="ksg-rss__meta">' . implode( '<span class="ksg-rss__sep">·</span>', $meta ) . '</span>';
		}
		if ( $show_excerpt && ! empty( $item['excerpt'] ) ) {
			$html .= '<span class="ksg-rss__excerpt">' . esc_html( $item['excerpt'] ) . '</span>';
		}
		$html .= '</li>';
	}
	return $html . '</ul></div>';
}

/**
 * 制限エリア: 表示条件をサーバー側で判定する。
 * 管理者（manage_options）は確認のため常に表示する。
 */
function kisaragi_render_restricted( $attributes, $content ) {
	$mode = kisaragi_block_enum( kisaragi_block_str( $attributes, 'mode' ), array( 'logged-in', 'roles', 'logged-out' ), 'logged-in' );
	$allowed = false;
	if ( current_user_can( 'manage_options' ) ) {
		$allowed = true;
	} elseif ( 'logged-in' === $mode ) {
		$allowed = is_user_logged_in();
	} elseif ( 'logged-out' === $mode ) {
		$allowed = ! is_user_logged_in();
	} elseif ( 'roles' === $mode && is_user_logged_in() ) {
		$roles = array_filter( array_map( 'sanitize_key', preg_split( '/[,\s]+/', kisaragi_block_str( $attributes, 'roles' ) ) ) );
		$user  = wp_get_current_user();
		$allowed = $roles && array_intersect( $roles, (array) $user->roles );
	}
	/**
	 * 制限エリアの表示可否を変更する。
	 *
	 * @param bool   $allowed    表示してよいか。
	 * @param string $mode       表示条件モード。
	 * @param array  $attributes ブロック属性。
	 */
	$allowed = apply_filters( 'kisaragi_restricted_allowed', $allowed, $mode, $attributes );
	if ( $allowed ) {
		return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-restricted' ) ) . '">' . $content . '</div>';
	}
	$message = kisaragi_block_str( $attributes, 'message' );
	/**
	 * 制限エリアの未許可時メッセージを変更する。空なら既定文言。
	 *
	 * @param string $message    メッセージ。
	 * @param string $mode       表示条件モード。
	 * @param array  $attributes ブロック属性。
	 */
	$message = apply_filters( 'kisaragi_restricted_message', $message, $mode, $attributes );
	if ( ! kisaragi_block_has_text( $message ) ) {
		$message = ( 'logged-out' === $mode )
			? __( 'このコンテンツは、ログインしていない方だけに表示しています。', 'kisaragi' )
			: __( 'このコンテンツは会員限定です。ログインするとご覧いただけます。', 'kisaragi' );
	}
	$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-restricted ksg-restricted--locked' ) ) . '">'
		. '<p class="ksg-restricted__message">' . kisaragi_block_rich( $message ) . '</p>';
	if ( 'logged-out' !== $mode && ( ! isset( $attributes['showLogin'] ) || ! empty( $attributes['showLogin'] ) ) ) {
		$redirect = get_permalink() ? get_permalink() : home_url( '/' );
		$label    = kisaragi_block_str( $attributes, 'loginText' );
		if ( kisaragi_block_has_text( $label ) ) {
			$html .= '<a class="ksg-btn" href="' . esc_url( wp_login_url( $redirect ) ) . '">'
				. kisaragi_block_inline( $label ) . '</a>';
		}
	}
	return $html . '</div>';
}

/* -------------------------------------------------------------------------
 * LP・公式サイト向けブロック（v1.8.0）
 * セクションごとに「器」を変えられるよう、画像＋テキスト／アイコン
 * グリッド／チェックリスト／数字／料金／声／タイムライン／カード
 * リンク／メニューを用意する。強調は背景・影・バッジ・タイポグラフィ
 * で行い、片側だけの太い色線は使わない。
 * ---------------------------------------------------------------------- */

/* アイコン定義・描画は inc/icons.php（kisaragi_icon_paths / kisaragi_icon_svg / kisaragi_icon_html）。 */

/** 改行区切りテキストを項目配列にする（空行除去）。 */
function kisaragi_block_lines( $text ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	$out   = array();
	foreach ( (array) $lines as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$out[] = $line;
		}
	}
	return $out;
}

function kisaragi_block_stars( $rating ) {
	$rating = max( 0, min( 5, (int) $rating ) );
	if ( 0 === $rating ) {
		return '';
	}
	return '<span class="ksg-stars" aria-label="' . esc_attr( sprintf( __( '5段階中%d', 'kisaragi' ), $rating ) ) . '">'
		. esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) ) . '</span>';
}

/**
 * 画像フレーム。frame: none / shadow / browser（信号機ドット付き）。
 * 画像が無い場合はグラデーションのプレースホルダで成立させる。
 */
/**
 * ヒーロー（split）のビジュアル。スマホ用画像（imageSp）があれば
 * 860px以下で出し分けるラッパー付きで返す。
 */
function kisaragi_hero_visual( $attributes, $label = '' ) {
	$frame   = kisaragi_block_str( $attributes, 'frame' );
	$image   = kisaragi_block_str( $attributes, 'image' );
	$image_sp = kisaragi_block_str( $attributes, 'imageSp' );
	if ( 'background' === kisaragi_block_str( $attributes, 'spImageMode' ) ) {
		// 背景モードではSP画像はセクションの背面レイヤーで出す（kisaragi_render_hero 側）。
		return kisaragi_media_frame( $image, '', $frame, $label );
	}
	if ( '' === $image_sp || $image_sp === $image ) {
		return kisaragi_media_frame( $image, '', $frame, $label );
	}
	return '<div class="ksg-hero__visual-pc">' . kisaragi_media_frame( $image, '', $frame, $label ) . '</div>'
		. '<div class="ksg-hero__visual-sp">' . kisaragi_media_frame( $image_sp, '', $frame, $label ) . '</div>';
}

function kisaragi_media_frame( $image, $alt, $frame, $label = '' ) {
	$frame = kisaragi_block_enum( (string) $frame, array( 'none', 'shadow', 'browser', 'transparent' ), 'shadow' );
	$image = esc_url( (string) $image );
	if ( $image ) {
		$media = '<img src="' . $image . '" alt="' . esc_attr( (string) $alt ) . '" loading="lazy" decoding="async">';
	} else {
		$media = '<span class="ksg-media-placeholder" aria-hidden="true">'
			. kisaragi_icon_svg( 'layout', 'ksg-media-placeholder__icon' )
			. ( kisaragi_block_has_text( $label ) ? '<span class="ksg-media-placeholder__label">' . kisaragi_block_inline( $label ) . '</span>' : '' )
			. '</span>';
	}
	if ( 'browser' === $frame ) {
		return '<figure class="ksg-frame ksg-frame--browser"><span class="ksg-frame__bar" aria-hidden="true">'
			. '<span class="ksg-frame__dot is-red"></span><span class="ksg-frame__dot is-yellow"></span><span class="ksg-frame__dot is-green"></span>'
			. '<span class="ksg-frame__url"></span></span><span class="ksg-frame__body">' . $media . '</span></figure>';
	}
	return '<figure class="ksg-frame ksg-frame--' . $frame . '">' . $media . '</figure>';
}

function kisaragi_render_media_text( $attributes ) {
	$bg      = kisaragi_block_enum( kisaragi_block_str( $attributes, 'bg' ), array( 'none', 'gray', 'dark' ), 'none' );
	$reverse = ! empty( $attributes['reverse'] );
	$eyebrow = kisaragi_block_str( $attributes, 'eyebrow' );
	$title   = kisaragi_block_str( $attributes, 'title' );
	$body    = kisaragi_block_str( $attributes, 'body' );
	$btn     = kisaragi_block_str( $attributes, 'btnText' );
	$base    = 'ksg-media-text' . ( 'none' === $bg ? '' : ' is-bg-' . $bg ) . ( $reverse ? ' is-reverse' : '' );
	$html    = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, $base ) ) . '"><div class="ksg-media-text__inner">';
	$html   .= '<div class="ksg-media-text__media">'
		. kisaragi_media_frame( kisaragi_block_str( $attributes, 'image' ), kisaragi_block_str( $attributes, 'imageAlt' ), kisaragi_block_str( $attributes, 'frame' ), $eyebrow )
		. '</div>';
	$html   .= '<div class="ksg-media-text__body">';
	if ( kisaragi_block_has_text( $eyebrow ) ) {
		$html .= '<p class="ksg-media-text__eyebrow">' . kisaragi_block_inline( $eyebrow ) . '</p>';
	}
	if ( kisaragi_block_has_text( $title ) ) {
		$html .= '<h2 class="ksg-media-text__title">' . kisaragi_block_inline( $title ) . '</h2>';
	}
	if ( kisaragi_block_has_text( $body ) ) {
		$html .= '<div class="ksg-media-text__text">' . kisaragi_block_rich( $body ) . '</div>';
	}
	if ( kisaragi_block_has_text( $btn ) ) {
		$html .= '<a class="ksg-btn ksg-btn--primary" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btnUrl' ) ) . '"'
			. ( ! empty( $attributes['btnOpenInNew'] ) ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>'
			. kisaragi_btn_inner( $attributes, 'iconLeft', 'iconRight', kisaragi_block_inline( $btn ) ) . '</a>';
	}
	return $html . '</div></div></div>';
}

function kisaragi_render_feature_grid( $attributes, $content ) {
	$columns = isset( $attributes['columns'] ) ? max( 2, min( 4, (int) $attributes['columns'] ) ) : 3;
	$style   = kisaragi_block_enum( kisaragi_block_str( $attributes, 'style' ), array( 'card', 'plain' ), 'card' );
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-feature-grid is-cols-' . $columns . ' is-style-' . $style ) ) . '">'
		. $content . '</div>';
}

function kisaragi_render_feature_item( $attributes ) {
	$icon  = kisaragi_block_str( $attributes, 'icon' );
	$title = kisaragi_block_str( $attributes, 'title' );
	$body  = kisaragi_block_str( $attributes, 'body' );
	$url   = esc_url( kisaragi_block_str( $attributes, 'url' ) );
	$icon_html = kisaragi_icon_html( $icon, kisaragi_block_str( $attributes, 'customSvg' ), kisaragi_block_str( $attributes, 'iconColor' ) );
	$inner = $icon_html ? '<span class="ksg-feature-item__icon">' . $icon_html . '</span>' : '';
	if ( kisaragi_block_has_text( $title ) ) {
		$inner .= '<h3 class="ksg-feature-item__title">' . kisaragi_block_inline( $title ) . '</h3>';
	}
	if ( kisaragi_block_has_text( $body ) ) {
		$inner .= '<div class="ksg-feature-item__body">' . kisaragi_block_rich( $body ) . '</div>';
	}
	if ( $url ) {
		$inner .= '<span class="ksg-feature-item__more">' . esc_html__( '詳しく見る', 'kisaragi' ) . ' <span aria-hidden="true">→</span></span>';
		return '<a class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-feature-item is-link' ) ) . '" href="' . $url . '">' . $inner . '</a>';
	}
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-feature-item' ) ) . '">' . $inner . '</div>';
}

function kisaragi_render_check_list( $attributes ) {
	$items   = kisaragi_block_lines( kisaragi_block_str( $attributes, 'items' ) );
	$title   = kisaragi_block_str( $attributes, 'title' );
	$style   = kisaragi_block_enum( kisaragi_block_str( $attributes, 'style' ), array( 'check', 'cross' ), 'check' );
	$columns = isset( $attributes['columns'] ) && 2 === (int) $attributes['columns'] ? 2 : 1;
	if ( ! $items && ! kisaragi_block_has_text( $title ) ) {
		return '';
	}
	$html = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-check-list is-style-' . $style ) ) . '">';
	if ( kisaragi_block_has_text( $title ) ) {
		$html .= '<div class="ksg-check-list__title">' . kisaragi_block_inline( $title ) . '</div>';
	}
	$html .= '<ul class="ksg-check-list__items is-cols-' . $columns . '">';
	foreach ( $items as $item ) {
		$html .= '<li><span class="ksg-check-list__mark">' . kisaragi_icon_svg( 'cross' === $style ? 'cross' : 'check' ) . '</span>'
			. '<span>' . kisaragi_block_inline( $item ) . '</span></li>';
	}
	return $html . '</ul></div>';
}

function kisaragi_render_stats( $attributes, $content ) {
	$columns = isset( $attributes['columns'] ) ? max( 2, min( 4, (int) $attributes['columns'] ) ) : 4;
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-stats is-cols-' . $columns ) ) . '">' . $content . '</div>';
}

function kisaragi_render_stat_item( $attributes ) {
	$value = kisaragi_block_str( $attributes, 'value' );
	$unit  = kisaragi_block_str( $attributes, 'unit' );
	$label = kisaragi_block_str( $attributes, 'label' );
	$html  = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-stat-item' ) ) . '">';
	$html .= '<div class="ksg-stat-item__value">' . kisaragi_block_inline( $value );
	if ( kisaragi_block_has_text( $unit ) ) {
		$html .= '<span class="ksg-stat-item__unit">' . kisaragi_block_inline( $unit ) . '</span>';
	}
	$html .= '</div>';
	if ( kisaragi_block_has_text( $label ) ) {
		$html .= '<div class="ksg-stat-item__label">' . kisaragi_block_inline( $label ) . '</div>';
	}
	return $html . '</div>';
}

function kisaragi_render_pricing( $attributes, $content ) {
	$columns = isset( $attributes['columns'] ) ? max( 2, min( 4, (int) $attributes['columns'] ) ) : 3;
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-pricing is-cols-' . $columns ) ) . '">' . $content . '</div>';
}

function kisaragi_render_pricing_item( $attributes ) {
	$highlight = ! empty( $attributes['highlight'] );
	$badge     = kisaragi_block_str( $attributes, 'badge' );
	$name      = kisaragi_block_str( $attributes, 'name' );
	$price     = kisaragi_block_str( $attributes, 'price' );
	$period    = kisaragi_block_str( $attributes, 'period' );
	$features  = kisaragi_block_lines( kisaragi_block_str( $attributes, 'features' ) );
	$btn       = kisaragi_block_str( $attributes, 'btnText' );
	$html      = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-pricing-item' . ( $highlight ? ' is-highlight' : '' ) ) ) . '">';
	if ( kisaragi_block_has_text( $badge ) ) {
		$html .= '<span class="ksg-pricing-item__badge">' . kisaragi_block_inline( $badge ) . '</span>';
	}
	if ( kisaragi_block_has_text( $name ) ) {
		$html .= '<h3 class="ksg-pricing-item__name">' . kisaragi_block_inline( $name ) . '</h3>';
	}
	if ( kisaragi_block_has_text( $price ) ) {
		$html .= '<div class="ksg-pricing-item__price">' . kisaragi_block_inline( $price );
		if ( kisaragi_block_has_text( $period ) ) {
			$html .= '<span class="ksg-pricing-item__period">' . kisaragi_block_inline( $period ) . '</span>';
		}
		$html .= '</div>';
	}
	if ( $features ) {
		$html .= '<ul class="ksg-pricing-item__features">';
		foreach ( $features as $feature ) {
			$html .= '<li><span class="ksg-pricing-item__check">' . kisaragi_icon_svg( 'check' ) . '</span><span>' . kisaragi_block_inline( $feature ) . '</span></li>';
		}
		$html .= '</ul>';
	}
	if ( kisaragi_block_has_text( $btn ) ) {
		$btn_class = $highlight ? 'ksg-btn ksg-btn--primary ksg-btn--block' : 'ksg-btn ksg-btn--outline ksg-btn--block';
		$html .= '<a class="' . $btn_class . '" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'btnUrl' ) ) . '">'
			. kisaragi_btn_inner( $attributes, 'iconLeft', 'iconRight', kisaragi_block_inline( $btn ) ) . '</a>';
	}
	return $html . '</div>';
}

function kisaragi_render_voice( $attributes ) {
	$quote  = kisaragi_block_str( $attributes, 'quote' );
	$name   = kisaragi_block_str( $attributes, 'name' );
	$role   = kisaragi_block_str( $attributes, 'role' );
	$image  = esc_url( kisaragi_block_str( $attributes, 'image' ) );
	$rating = isset( $attributes['rating'] ) ? (int) $attributes['rating'] : 5;
	$initial = kisaragi_block_has_text( $name ) ? mb_substr( wp_strip_all_tags( $name ), 0, 1 ) : 'K';
	$html = '<figure class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-voice-card' ) ) . '">';
	$stars = kisaragi_block_stars( $rating );
	if ( '' !== $stars ) {
		$html .= '<div class="ksg-voice-card__stars">' . $stars . '</div>';
	}
	if ( kisaragi_block_has_text( $quote ) ) {
		$html .= '<blockquote class="ksg-voice-card__quote">' . kisaragi_block_rich( $quote ) . '</blockquote>';
	}
	$html .= '<figcaption class="ksg-voice-card__person">';
	$html .= '<span class="ksg-voice-card__avatar">' . ( $image ? '<img src="' . $image . '" alt="" loading="lazy" decoding="async">' : esc_html( $initial ) ) . '</span>';
	$html .= '<span class="ksg-voice-card__meta">';
	if ( kisaragi_block_has_text( $name ) ) {
		$html .= '<span class="ksg-voice-card__name">' . kisaragi_block_inline( $name ) . '</span>';
	}
	if ( kisaragi_block_has_text( $role ) ) {
		$html .= '<span class="ksg-voice-card__role">' . kisaragi_block_inline( $role ) . '</span>';
	}
	return $html . '</span></figcaption></figure>';
}

function kisaragi_render_timeline( $attributes, $content ) {
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-timeline' ) ) . '">' . $content . '</div>';
}

function kisaragi_render_timeline_item( $attributes ) {
	$date  = kisaragi_block_str( $attributes, 'date' );
	$title = kisaragi_block_str( $attributes, 'title' );
	$body  = kisaragi_block_str( $attributes, 'body' );
	$html  = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-timeline-item' ) ) . '">';
	$html .= '<span class="ksg-timeline-item__dot" aria-hidden="true"></span>';
	if ( kisaragi_block_has_text( $date ) ) {
		$html .= '<div class="ksg-timeline-item__date">' . kisaragi_block_inline( $date ) . '</div>';
	}
	if ( kisaragi_block_has_text( $title ) ) {
		$html .= '<h3 class="ksg-timeline-item__title">' . kisaragi_block_inline( $title ) . '</h3>';
	}
	if ( kisaragi_block_has_text( $body ) ) {
		$html .= '<div class="ksg-timeline-item__body">' . kisaragi_block_rich( $body ) . '</div>';
	}
	return $html . '</div>';
}

function kisaragi_render_card_link( $attributes ) {
	$image = esc_url( kisaragi_block_str( $attributes, 'image' ) );
	$badge = kisaragi_block_str( $attributes, 'badge' );
	$title = kisaragi_block_str( $attributes, 'title' );
	$body  = kisaragi_block_str( $attributes, 'body' );
	$link  = kisaragi_block_str( $attributes, 'linkText' );
	$html  = '<a class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-card-link' ) ) . '" href="' . kisaragi_block_url( kisaragi_block_str( $attributes, 'url' ) ) . '"'
		. ( ! empty( $attributes['openInNew'] ) ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>';
	$html .= '<span class="ksg-card-link__media">';
	if ( $image ) {
		$html .= '<img src="' . $image . '" alt="" loading="lazy" decoding="async">';
	} else {
		$html .= '<span class="ksg-media-placeholder" aria-hidden="true">' . kisaragi_icon_svg( 'layout', 'ksg-media-placeholder__icon' ) . '</span>';
	}
	if ( kisaragi_block_has_text( $badge ) ) {
		$html .= '<span class="ksg-card-link__badge">' . kisaragi_block_inline( $badge ) . '</span>';
	}
	$html .= '</span><span class="ksg-card-link__body">';
	if ( kisaragi_block_has_text( $title ) ) {
		$html .= '<span class="ksg-card-link__title">' . kisaragi_block_inline( $title ) . '</span>';
	}
	if ( kisaragi_block_has_text( $body ) ) {
		$html .= '<span class="ksg-card-link__text">' . kisaragi_block_inline( $body ) . '</span>';
	}
	if ( kisaragi_block_has_text( $link ) ) {
		$html .= '<span class="ksg-card-link__more">' . kisaragi_block_inline( $link ) . ' <span aria-hidden="true">→</span></span>';
	}
	return $html . '</span></a>';
}

function kisaragi_render_menu_list( $attributes, $content ) {
	$columns = isset( $attributes['columns'] ) && 2 === (int) $attributes['columns'] ? 2 : 1;
	return '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-menu-list is-cols-' . $columns ) ) . '">' . $content . '</div>';
}

function kisaragi_render_menu_item( $attributes ) {
	$name  = kisaragi_block_str( $attributes, 'name' );
	$price = kisaragi_block_str( $attributes, 'price' );
	$body  = kisaragi_block_str( $attributes, 'body' );
	$image = esc_url( kisaragi_block_str( $attributes, 'image' ) );
	$badge = kisaragi_block_str( $attributes, 'badge' );
	$html  = '<div class="' . esc_attr( kisaragi_block_classes( $attributes, 'ksg-menu-item' ) ) . '">';
	if ( $image ) {
		$html .= '<span class="ksg-menu-item__thumb"><img src="' . $image . '" alt="" loading="lazy" decoding="async"></span>';
	}
	$html .= '<div class="ksg-menu-item__main">';
	$html .= '<div class="ksg-menu-item__head">';
	if ( kisaragi_block_has_text( $name ) ) {
		$html .= '<h3 class="ksg-menu-item__name">' . kisaragi_block_inline( $name ) . '</h3>';
	}
	if ( kisaragi_block_has_text( $badge ) ) {
		$html .= '<span class="ksg-menu-item__badge">' . kisaragi_block_inline( $badge ) . '</span>';
	}
	$html .= '<span class="ksg-menu-item__leader" aria-hidden="true"></span>';
	if ( kisaragi_block_has_text( $price ) ) {
		$html .= '<span class="ksg-menu-item__price">' . kisaragi_block_inline( $price ) . '</span>';
	}
	$html .= '</div>';
	if ( kisaragi_block_has_text( $body ) ) {
		$html .= '<div class="ksg-menu-item__body">' . kisaragi_block_rich( $body ) . '</div>';
	}
	return $html . '</div></div>';
}

/* -------------------------------------------------------------------------
 * 全ブロック共通: デバイス表示制限＋下余白
 * 属性は assets/js/editor-extensions.js が全ブロックに追加する。
 * 保存HTMLは変えず、描画時にクラス／styleを注入する（既存コンテンツ安全）。
 * ---------------------------------------------------------------------- */
/**
 * ブロック描画結果へ汎用フィルターを適用する。
 *
 * kisaragi_block_render: 全ブロック共通。
 * kisaragi_block_render_{ブロック名のスラッシュをアンダースコア化}:
 *   例 kisaragi_block_render_kisaragi_hero / kisaragi_block_render_core_button。
 * エディター内プレビュー（REST）でも適用される。
 *
 * @param string $html  ブロックHTML。
 * @param array  $block ブロック情報（blockName / attrs 等）。
 * @return string 変更後のHTML。
 */
function kisaragi_apply_block_render_filters( $html, $block ) {
	/**
	 * 全ブロックの描画結果HTMLを変更する。
	 *
	 * @param string $html  HTML。
	 * @param array  $block ブロック情報。
	 */
	$html = apply_filters( 'kisaragi_block_render', $html, $block );
	$name = isset( $block['blockName'] ) && is_string( $block['blockName'] ) ? $block['blockName'] : '';
	if ( '' !== $name ) {
		$slug = str_replace( array( '/', '-' ), '_', $name );
		/**
		 * ブロック種別ごとの描画結果HTMLを変更する（動的フック名）。
		 *
		 * @param string $html  HTML。
		 * @param array  $block ブロック情報。
		 */
		$html = apply_filters( 'kisaragi_block_render_' . $slug, $html, $block );
	}
	return $html;
}

function kisaragi_block_display_filter( $block_content, $block ) {
	if ( '' === trim( (string) $block_content ) ) {
		return $block_content;
	}
	if ( empty( $block['attrs'] ) || ! is_array( $block['attrs'] ) ) {
		$block['attrs'] = array();
	}
	// コアボタンの左右アイコン（属性 ksgIconLeft / ksgIconRight、既定は両方なし）。
	// 保存HTMLは変えず、描画時にリンク内テキストの前後へSVGを注入する。
	if ( isset( $block['blockName'] ) && 'core/button' === $block['blockName'] ) {
		$icon_left  = kisaragi_btn_icon_name( $block['attrs'], 'ksgIconLeft', '' );
		$icon_right = kisaragi_btn_icon_name( $block['attrs'], 'ksgIconRight', '' );
		if ( '' !== $icon_left || '' !== $icon_right ) {
			$left_html  = kisaragi_btn_icon_html( $icon_left, 'left' );
			$right_html = kisaragi_btn_icon_html( $icon_right, 'right' );
			$injected   = preg_replace_callback(
				'#(<(a|button)\\b[^>]*\\bclass="[^"]*\\bwp-block-button__link\\b[^"]*"[^>]*>)(.*?)(</\\2>)#s',
				function ( $match ) use ( $left_html, $right_html ) {
					$open = preg_replace( '/\\bclass="([^"]*)"/', 'class="$1 ksg-has-btn-icon"', $match[1], 1 );
					return $open . $left_html . $match[3] . $right_html . $match[4];
				},
				$block_content,
				1
			);
			if ( is_string( $injected ) ) {
				$block_content = $injected;
			}
		}
	}
	// block-renderer REST（エディタ内プレビュー）では適用しない。
	// デバイス制限クラスが付くとプレビューが消えて見えるため。
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return kisaragi_apply_block_render_filters( $block_content, $block );
	}
	$device = isset( $block['attrs']['ksgDevice'] ) ? $block['attrs']['ksgDevice'] : 'all';
	$margin = isset( $block['attrs']['ksgMarginBottom'] ) ? (string) $block['attrs']['ksgMarginBottom'] : '';
	if ( '' === $margin ) {
		// 管理画面「エディター」で設定したデフォルト下余白（対象ブロックのみ）。
		$default_margin = kisaragi_default_block_margin();
		$block_name     = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		$margin_targets = array( 'core/paragraph', 'core/heading', 'core/list', 'core/quote', 'core/table', 'core/image', 'core/group', 'core/columns', 'core/buttons' );
		/**
		 * デフォルト下余白の対象になるコアブロック一覧を変更する。
		 * KISARAGIブロックは常に対象（子ブロック除く）。
		 *
		 * @param array $margin_targets ブロック名一覧。
		 */
		$margin_targets = apply_filters( 'kisaragi_default_margin_targets', $margin_targets );
		if ( '' !== $default_margin && ( 0 === strpos( $block_name, 'kisaragi/' ) || in_array( $block_name, $margin_targets, true ) )
			&& ! in_array( $block_name, array( 'kisaragi/accordion-item', 'kisaragi/tab-item', 'kisaragi/ab-item', 'kisaragi/rich-column', 'kisaragi/feature-item', 'kisaragi/stat-item', 'kisaragi/pricing-item', 'kisaragi/timeline-item', 'kisaragi/menu-item' ), true ) ) {
			$margin = $default_margin;
		}
	}
	$class  = '';
	// 見出しブロック個別デザイン（属性 ksgHeadingStyle）。
	if ( isset( $block['blockName'] ) && 'core/heading' === $block['blockName']
		&& isset( $block['attrs']['ksgHeadingStyle'] )
		&& isset( kisaragi_heading_styles()[ $block['attrs']['ksgHeadingStyle'] ] ) ) {
		$class = 'ksg-hstyle-' . $block['attrs']['ksgHeadingStyle'];
	}
	if ( 'pc' === $device ) {
		$class = trim( $class . ' ksg-only-pc' );
	} elseif ( 'sp' === $device ) {
		$class = trim( $class . ' ksg-only-sp' );
	}
	$style = '';
	if ( in_array( $margin, array( '0', '0.5', '1', '1.5', '2', '3', '4', '6' ), true ) ) {
		$style = 'margin-bottom:' . $margin . 'em';
	}
	if ( '' === $class && '' === $style ) {
		return kisaragi_apply_block_render_filters( $block_content, $block );
	}
	// 再利用ブロックは中身が複数要素のため、全体をdivで包んで適用する。
	if ( isset( $block['blockName'] ) && 'core/block' === $block['blockName'] ) {
		return kisaragi_apply_block_render_filters(
			'<div class="' . esc_attr( $class ) . '"'
				. ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . $block_content . '</div>',
			$block
		);
	}
	// 先頭の開始タグに注入する。タグが無ければdivで包む。
	if ( ! preg_match( '/^(\s*)<([a-zA-Z][a-zA-Z0-9-]*)((?:\s+[^<>]*?)?)(\/?)>/s', $block_content, $match ) ) {
		return kisaragi_apply_block_render_filters(
			'<div class="' . esc_attr( $class ) . '"'
				. ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . $block_content . '</div>',
			$block
		);
	}
	$attrs = $match[3];
	if ( '' !== $class ) {
		if ( preg_match( '/\sclass\s*=\s*"([^"]*)"/', $attrs ) ) {
			$attrs = preg_replace( '/(\sclass\s*=\s*")([^"]*)(")/', '$1$2 ' . $class . '$3', $attrs, 1 );
		} elseif ( preg_match( "/\\sclass\\s*=\\s*'([^']*)'/", $attrs ) ) {
			$attrs = preg_replace( "/(\\sclass\\s*=\\s*')([^']*)(')/", '$1$2 ' . $class . '$3', $attrs, 1 );
		} else {
			$attrs .= ' class="' . $class . '"';
		}
	}
	if ( '' !== $style ) {
		if ( preg_match( '/\sstyle\s*=\s*"([^"]*)"/', $attrs, $style_match ) ) {
			$separator = ( '' !== trim( $style_match[1] ) && ';' !== substr( trim( $style_match[1] ), -1 ) ) ? ';' : '';
			$attrs = preg_replace( '/(\sstyle\s*=\s*")([^"]*)(")/', '$1$2' . $separator . $style . '$3', $attrs, 1 );
		} else {
			$attrs .= ' style="' . $style . '"';
		}
	}
	$rebuilt = $match[1] . '<' . $match[2] . $attrs . $match[4] . '>';
	return kisaragi_apply_block_render_filters( $rebuilt . substr( $block_content, strlen( $match[0] ) ), $block );
}
add_filter( 'render_block', 'kisaragi_block_display_filter', 20, 2 );

/**
 * 何も書かれていない段落ブロックは、空のpタグを出力せず自動で取り除く。
 * KISARAGI設定「基本設定」の「空の段落（pタグ）を自動削除」がオフのときは止まる。
 */
function kisaragi_remove_empty_paragraph( $block_content, $block ) {
	if ( ! is_array( $block ) || 'core/paragraph' !== ( isset( $block['blockName'] ) ? $block['blockName'] : '' ) ) {
		return $block_content;
	}
	if ( ! kisaragi_setting( 'remove_empty_p_enabled' ) ) {
		return $block_content;
	}
	// 画像・埋め込み等を含む段落は対象外。
	if ( preg_match( '/<(img|svg|iframe|video|audio|embed|object|hr)\b/i', (string) $block_content ) ) {
		return $block_content;
	}
	$text = str_replace( array( '&nbsp;', "\xc2\xa0" ), '', wp_strip_all_tags( (string) $block_content ) );
	if ( '' !== trim( $text ) ) {
		return $block_content;
	}
	/**
	 * 空の段落を取り除くかどうかを変更する。
	 *
	 * @param bool $remove 取り除く場合はtrue。
	 */
	return apply_filters( 'kisaragi_remove_empty_paragraph', true ) ? '' : $block_content;
}
add_filter( 'render_block', 'kisaragi_remove_empty_paragraph', 15, 2 );


/* -------------------------------------------------------------------------
 * Block styles
 * ---------------------------------------------------------------------- */
function kisaragi_block_styles() {
	$styles = array(
		array( 'core/button', 'ksg-shadow', __( '影付き', 'kisaragi' ) ),
		array( 'core/button', 'ksg-outline', __( 'アウトライン', 'kisaragi' ) ),
		array( 'core/heading', 'ksg-heading-underline', __( '下線', 'kisaragi' ) ),
		array( 'core/heading', 'ksg-heading-border', __( '左ボーダー', 'kisaragi' ) ),
		array( 'core/quote', 'ksg-quote', __( 'グレー背景', 'kisaragi' ) ),
		array( 'core/table', 'ksg-table-stripe', __( 'ストライプ', 'kisaragi' ) ),
		array( 'core/table', 'ksg-table-main', __( 'メインカラー見出し', 'kisaragi' ) ),
		array( 'core/list', 'ksg-list-check', __( 'チェックリスト', 'kisaragi' ) ),
		array( 'core/image', 'ksg-shadow', __( '影付き', 'kisaragi' ) ),
	);
	/**
	 * ブロックスタイル一覧を変更する。各要素は [ブロック名, スタイル名, ラベル]。
	 *
	 * @param array $styles スタイル一覧。
	 */
	$styles = apply_filters( 'kisaragi_block_styles', $styles );
	foreach ( $styles as $style ) {
		if ( is_array( $style ) && isset( $style[0], $style[1], $style[2] ) ) {
			register_block_style( $style[0], array( 'name' => $style[1], 'label' => $style[2] ) );
		}
	}
	// 管理画面「アセット」で登録したボーダーボックス／アイコンボックス。
	foreach ( array( 'border', 'icon' ) as $kind ) {
		foreach ( kisaragi_editor_box_styles( $kind ) as $box ) {
			register_block_style( 'kisaragi/box', array( 'name' => $box['slug'], 'label' => $box['name'] ) );
		}
	}
	// 管理画面「アセット」で登録したボタンプリセット（最大10件）。
	foreach ( kisaragi_button_presets() as $preset ) {
		register_block_style( 'core/button', array( 'name' => $preset['slug'], 'label' => $preset['name'] ) );
	}
}
add_action( 'init', 'kisaragi_block_styles' );


/** アイコン単体ブロック（ライブラリ／カスタムSVG・画像、色・サイズ・背景形状・リンク）。 */
function kisaragi_render_icon_block( $attributes ) {
	$icon   = kisaragi_block_str( $attributes, 'icon' );
	$custom = kisaragi_block_str( $attributes, 'customSvg' );
	$color  = kisaragi_block_str( $attributes, 'color' );
	$bg     = kisaragi_block_str( $attributes, 'bgColor' );
	$size   = isset( $attributes['size'] ) ? max( 16, min( 160, (int) $attributes['size'] ) ) : 48;
	$shape  = kisaragi_block_enum( kisaragi_block_str( $attributes, 'shape' ), array( 'none', 'circle', 'square' ), 'none' );
	$align  = kisaragi_block_enum( kisaragi_block_str( $attributes, 'align' ), array( 'left', 'center', 'right' ), 'center' );
	$url    = esc_url( kisaragi_block_str( $attributes, 'url' ) );
	$html   = kisaragi_icon_html( $icon, $custom, $color );
	if ( '' === $html ) {
		return '';
	}
	$box = 'none' === $shape ? $size : (int) round( $size * 1.9 );
	$style = 'width:' . $box . 'px;height:' . $box . 'px;--ksg-icon-size:' . $size . 'px;';
	$bg_color = kisaragi_block_color( $bg );
	if ( 'none' !== $shape && $bg_color ) {
		$style .= 'background:' . $bg_color . ';';
	}
	$inner = '<span class="ksg-icon-block__box is-shape-' . esc_attr( $shape ) . '" style="' . esc_attr( $style ) . '">' . $html . '</span>';
	$class = kisaragi_block_classes( $attributes, 'ksg-icon-block is-align-' . $align );
	if ( $url ) {
		return '<div class="' . esc_attr( $class ) . '"><a class="ksg-icon-block__link" href="' . $url . '">' . $inner . '</a></div>';
	}
	return '<div class="' . esc_attr( $class ) . '">' . $inner . '</div>';
}
