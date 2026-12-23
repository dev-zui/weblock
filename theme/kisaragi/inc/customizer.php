<?php
/**
 * KISARAGI Customizer: panel「KISARAGI設定」.
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kisaragi_sanitize_checkbox( $value ) {
	return $value ? 1 : 0;
}

function kisaragi_sanitize_select( $value, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	if ( $control && isset( $control->choices ) && array_key_exists( $value, $control->choices ) ) {
		return $value;
	}
	return $setting->default;
}

function kisaragi_sanitize_range( $value, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	$value   = (int) $value;
	if ( $control && isset( $control->input_attrs['min'] ) ) {
		$value = max( (int) $control->input_attrs['min'], $value );
	}
	if ( $control && isset( $control->input_attrs['max'] ) ) {
		$value = min( (int) $control->input_attrs['max'], $value );
	}
	return $value;
}

/**
 * 設定を1件登録するヘルパー。
 * $args: label, type(text|textarea|checkbox|select|color|image|range|number|url|page),
 *        choices, min, max, step, description
 *        page は固定ページ選択（dropdown-pages、未指定=0）
 */

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'Kisaragi_Range_Control' ) ) {
	/**
	 * スライダー＋数値入力つきレンジコントロール。
	 * スライダーだけでは現在値が分からないため、右側に数値入力欄と単位を表示する。
	 */
	class Kisaragi_Range_Control extends WP_Customize_Control {
		/** @var string $type コントロール種別。 */
		public $type = 'ksg-range';
		/** @var string $unit 単位（px / % など）。 */
		public $unit = '';

		/** コントロールを表示する。 */
		public function render_content() {
			$attrs = $this->input_attrs;
			$min   = isset( $attrs['min'] ) ? $attrs['min'] : 0;
			$max   = isset( $attrs['max'] ) ? $attrs['max'] : 100;
			$step  = isset( $attrs['step'] ) ? $attrs['step'] : 1;
			?>
			<?php if ( ! empty( $this->label ) ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $this->description ) ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="ksg-range-wrap" style="display:flex;align-items:center;gap:10px">
				<input type="range" style="flex:1" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( $this->value() ); ?>" <?php $this->link(); ?> />
				<span style="display:inline-flex;align-items:center;gap:4px">
					<input type="number" class="ksg-range-num" style="width:64px" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( $this->value() ); ?>" />
					<?php if ( '' !== $this->unit ) : ?><span class="ksg-range-unit"><?php echo esc_html( $this->unit ); ?></span><?php endif; ?>
				</span>
			</div>
			<?php
		}
	}
}

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'Kisaragi_Heading_Control' ) ) {
	/**
	 * カスタマイザーのグループ見出しコントロール。
	 * 設定値を持たない表示専用の帯見出し（値は変更されないため保存対象にならない）。
	 */
	class Kisaragi_Heading_Control extends WP_Customize_Control {
		/** @var string $type コントロール種別。 */
		public $type = 'ksg-heading';

		/** コントロールを表示する。 */
		public function render_content() {
			if ( ! empty( $this->label ) ) :
				?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
				<?php
			endif;
		}
	}
}

/**
 * カスタマイザーにグループ見出しを1つ追加する（表示専用・保存対象外）。
 *
 * @param WP_Customize_Manager $wp_customize カスタマイザー。
 * @param string               $section      セクションID。
 * @param string               $id           見出しID（セクション内で一意）。
 * @param string               $label        見出し文言。
 */
function kisaragi_add_heading( $wp_customize, $section, $id, $label ) {
	$wp_customize->add_setting( 'ksg_heading_' . $id, array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( new Kisaragi_Heading_Control( $wp_customize, 'ksg_heading_' . $id, array(
		'label'   => $label,
		'section' => $section,
	) ) );
}

function kisaragi_add_setting( $wp_customize, $section, $key, $args ) {
	/**
	 * カスタマイザー設定項目の定義（ラベル・タイプ・選択肢等）を変更する。
	 *
	 * @param array  $args    設定定義。
	 * @param string $key     設定キー（ksg_接頭辞なし）。
	 * @param string $section セクションID。
	 */
	$args     = apply_filters( 'kisaragi_customizer_setting_args', $args, $key, $section );
	$defaults = kisaragi_defaults();
	$type     = isset( $args['type'] ) ? $args['type'] : 'text';
	$sanitize = array(
		'checkbox' => 'kisaragi_sanitize_checkbox',
		'select'   => 'kisaragi_sanitize_select',
		'color'    => 'sanitize_hex_color',
		'image'    => 'esc_url_raw',
		'url'      => 'esc_url_raw',
		'range'    => 'kisaragi_sanitize_range',
		'number'   => 'absint',
		'textarea' => 'sanitize_textarea_field',
		'raw'      => 'kisaragi_sanitize_raw',
		'fontcss'  => 'kisaragi_sanitize_font_family',
		'tel'      => 'kisaragi_sanitize_phone',
		'icon'     => 'kisaragi_sanitize_icon_name',
		'iconcustom' => 'kisaragi_sanitize_icon_custom',
		'page'     => 'absint',
	);
	$wp_customize->add_setting( 'ksg_' . $key, array(
		'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
		'sanitize_callback' => isset( $sanitize[ $type ] ) ? $sanitize[ $type ] : 'sanitize_text_field',
		'transport'         => isset( $args['transport'] ) ? $args['transport'] : 'refresh',
	) );
	$control_args = array(
		'label'       => $args['label'],
		'section'     => $section,
		'description' => isset( $args['description'] ) ? $args['description'] : '',
	);
	if ( 'color' === $type ) {
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'ksg_' . $key, $control_args ) );
		return;
	}
	if ( 'image' === $type ) {
		$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'ksg_' . $key, $control_args ) );
		return;
	}
	if ( 'icon' === $type && class_exists( 'Kisaragi_Icon_Picker_Control' ) ) {
		$wp_customize->add_control( new Kisaragi_Icon_Picker_Control( $wp_customize, 'ksg_' . $key, $control_args ) );
		return;
	}
	if ( 'page' === $type ) {
		$control_args['type'] = 'dropdown-pages';
	} else {
		$control_args['type'] = in_array( $type, array( 'raw', 'fontcss', 'iconcustom' ), true ) ? 'textarea' : $type;
	}
	if ( isset( $args['choices'] ) ) {
		$control_args['choices'] = $args['choices'];
	}
	if ( 'range' === $type || 'number' === $type ) {
		$control_args['input_attrs'] = array(
			'min'  => isset( $args['min'] ) ? $args['min'] : 0,
			'max'  => isset( $args['max'] ) ? $args['max'] : 100,
			'step' => isset( $args['step'] ) ? $args['step'] : 1,
		);
	}
	if ( 'range' === $type && class_exists( 'Kisaragi_Range_Control' ) ) {
		$unit = isset( $args['unit'] ) ? $args['unit'] : '';
		if ( '' === $unit ) {
			if ( false !== strpos( $args['label'], 'px' ) ) {
				$unit = 'px';
			} elseif ( false !== strpos( $args['label'], '%' ) || false !== strpos( $args['label'], '％' ) ) {
				$unit = '%';
			}
		}
		$range_control       = new Kisaragi_Range_Control( $wp_customize, 'ksg_' . $key, $control_args );
		$range_control->unit = $unit;
		$wp_customize->add_control( $range_control );
		return;
	}
	$wp_customize->add_control( 'ksg_' . $key, $control_args );
}

/** 電話番号用：数字・+・ハイフン・括弧・空白のみ保持する。 */
function kisaragi_sanitize_icon_name( $value ) {
	$paths = kisaragi_icon_paths();
	return isset( $paths[ $value ] ) ? $value : '';
}

function kisaragi_sanitize_phone( $value ) {
	$value = preg_replace( '/[^0-9+\-() ]/', '', (string) $value );
	return substr( trim( preg_replace( '/\s+/', ' ', $value ) ), 0, 32 );
}

/** 広告コード／headコード用：管理者入力をそのまま保持（出力側で権限前提）。 */
function kisaragi_sanitize_raw( $value ) {
	return current_user_can( 'edit_theme_options' ) ? $value : '';
}

function kisaragi_part_choices() {
	$choices = array( 0 => __( '表示しない', 'kisaragi' ) );
	$parts   = get_posts( array(
		'post_type'      => 'ksg_part',
		'posts_per_page' => 100,
		'post_status'    => 'publish',
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	foreach ( $parts as $part ) {
		$choices[ $part->ID ] = $part->post_title ? $part->post_title : sprintf( '#%d', $part->ID );
	}
	/**
	 * カスタマイザーのブロックパーツ選択肢一覧を変更する。
	 *
	 * @param array $choices ID => 名前。
	 */
	return apply_filters( 'kisaragi_part_choices', $choices );
}

function kisaragi_category_choices() {
	$choices = array( 0 => __( 'すべてのカテゴリー（新着）', 'kisaragi' ) );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $term ) {
		$choices[ $term->term_id ] = $term->name;
	}
	/**
	 * カスタマイザーのカテゴリー選択肢一覧を変更する。
	 *
	 * @param array $choices カテゴリーID => 名前。
	 */
	return apply_filters( 'kisaragi_category_choices', $choices );
}

function kisaragi_customize_register( $wp_customize ) {
	// KISARAGI独自の分類: パネルにまとめず、用途ごとのセクションを最上位に並べる。
	$sections = array(
		'ksg_design'  => __( 'サイト全体デザイン', 'kisaragi' ),
		'ksg_header'  => __( 'ヘッダー', 'kisaragi' ),
		'ksg_drawer'  => __( 'ハンバーガーメニュー', 'kisaragi' ),
		'ksg_search'  => __( '検索', 'kisaragi' ),
		'ksg_footer'  => __( 'フッター・スマホ固定メニュー', 'kisaragi' ),
		'ksg_top'     => __( 'トップページ・記事一覧', 'kisaragi' ),
		'ksg_archive_template' => __( 'アーカイブテンプレート', 'kisaragi' ),
		'ksg_single'  => __( '記事ページ', 'kisaragi' ),
		'ksg_corporate' => __( '会社情報', 'kisaragi' ),
		'ksg_sns'     => __( 'SNSリンク', 'kisaragi' ),
		'ksg_ads'     => __( '広告枠', 'kisaragi' ),
		'ksg_parts'   => __( 'ブロックパーツ配置', 'kisaragi' ),
		'ksg_side_buttons' => __( 'PC追従ボタン', 'kisaragi' ),
		'ksg_maintenance' => __( 'メンテナンス・404', 'kisaragi' ),
		'ksg_advanced' => __( '高度な設定', 'kisaragi' ),
	);
	/**
	 * カスタマイザーセクション一覧（ID => タイトル）を変更する。
	 *
	 * @param array $sections セクション一覧。
	 */
	$sections = apply_filters( 'kisaragi_customizer_sections', $sections );
	$priority = 26;
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section( $id, array(
			'title'    => $title,
			'priority' => $priority,
		) );
		$priority += 1;
	}

	$font_choices = array(
		'system'      => __( 'システムゴシック', 'kisaragi' ),
		'noto-sans'   => 'Noto Sans JP',
		'zen-kaku'    => 'Zen Kaku Gothic New',
		'mplus-round' => 'M PLUS Rounded 1c',
		'shippori'    => __( 'しっぽり明朝', 'kisaragi' ),
		'noto-serif'  => 'Noto Serif JP',
		'mincho'      => __( 'システム明朝', 'kisaragi' ),
		'google-custom' => __( 'Google Fonts（カスタムコード）', 'kisaragi' ),
	);
	/**
	 * カスタマイザーのフォント選択肢一覧を変更する。
	 *
	 * @param array $font_choices フォントキー => ラベル。
	 */
	$font_choices = apply_filters( 'kisaragi_font_choices', $font_choices );

	/* 基本デザイン */
	$design_presets = array(
		'standard'  => __( 'スタンダード（ブログ／アフィリエイト）', 'kisaragi' ),
		'corporate' => __( 'コーポレート・オウンドメディア', 'kisaragi' ),
		'minimal'   => __( 'ミニマル', 'kisaragi' ),
		'magazine'  => __( 'マガジン', 'kisaragi' ),
		'landing'   => __( 'ランディングページ', 'kisaragi' ),
	);
	/**
	 * デザインプリセット選択肢一覧を変更する。
	 *
	 * @param array $design_presets プリセットキー => ラベル。
	 */
	$design_presets = apply_filters( 'kisaragi_design_presets', $design_presets );
	kisaragi_add_heading( $wp_customize, 'ksg_design', 'design_preset', __( 'デザインプリセット', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'design_preset', array(
		'label'       => __( 'デザインプリセット', 'kisaragi' ),
		'type'        => 'select',
		'choices'     => $design_presets,
		'description' => __( '選ぶとカラー・フォント・ヘッダー・サイドバー・記事一覧などの推奨値が一括で切り替わります。その後、各設定で個別に微調整できます（個別設定が優先されます）。', 'kisaragi' ),
	) );
	$color_presets = array(
		'red'    => __( 'レッド（KISARAGI）', 'kisaragi' ),
		'black'  => __( 'ブラック', 'kisaragi' ),
		'blue'   => __( 'ブルー', 'kisaragi' ),
		'green'  => __( 'グリーン', 'kisaragi' ),
		'orange' => __( 'オレンジ', 'kisaragi' ),
		'pink'   => __( 'ピンク', 'kisaragi' ),
		'custom' => __( 'カスタム（下のピッカーで個別指定）', 'kisaragi' ),
	);
	/**
	 * テーマカラー・プリセット選択肢一覧を変更する。
	 *
	 * @param array $color_presets プリセットキー => ラベル。
	 */
	$color_presets = apply_filters( 'kisaragi_color_presets', $color_presets );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'color_preset', array(
		'label'   => __( 'テーマカラー・プリセット', 'kisaragi' ),
		'type'    => 'select',
		'choices' => $color_presets,
		'description' => __( '選ぶとメイン／サブ／リンク色に反映されます。その後ピッカーで微調整もできます。', 'kisaragi' ),
	) );
	kisaragi_add_heading( $wp_customize, 'ksg_design', 'design_color', __( 'カラー設定', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'main_color', array( 'label' => __( 'メインカラー', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'sub_color', array( 'label' => __( 'サブカラー（見出し等）', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'text_color', array( 'label' => __( 'テキスト色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'bg_color', array( 'label' => __( '背景色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'link_color', array( 'label' => __( 'リンク色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_design', 'design_font', __( 'フォント設定', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'body_font', array( 'label' => __( '本文フォント', 'kisaragi' ), 'type' => 'select', 'choices' => $font_choices, 'description' => __( 'Google Fontsは選択したものだけ読み込みます。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'heading_font', array( 'label' => __( '見出しフォント', 'kisaragi' ), 'type' => 'select', 'choices' => $font_choices ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'google_font_code', array(
		'label'       => __( 'Google Fonts 埋め込みコード', 'kisaragi' ),
		'type'        => 'raw',
		'description' => __( '本文／見出しフォントで「Google Fonts（カスタムコード）」を選んだときに使います。Google Fontsサイトで発行される埋め込みコード（<link href="https://fonts.googleapis.com/css2?family=...">形式）や <style>@import url(...)</style> 形式、CSSのURL直貼りのいずれでも貼り付けできます。fonts.googleapis.com のURLだけを抽出して読み込みます。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'google_font_css', array(
		'label'       => __( 'Google Fonts 適用CSS（font-family）', 'kisaragi' ),
		'type'        => 'fontcss',
		'description' => __( '全体に適用するfont-familyを指定します。例: "Kaisei Decol", serif ／ font-family: "Kaisei Decol", serif; の形式でも入力できます。未入力の場合はシステムフォントで表示されます。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'heading_weight', array(
		'label'   => __( '見出しの太さ', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( '500' => __( '標準（500）', 'kisaragi' ), '700' => __( '太字（700）', 'kisaragi' ), '900' => __( '極太（900）', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'font_size', array( 'label' => __( '基本文字サイズ（px）', 'kisaragi' ), 'type' => 'range', 'min' => 14, 'max' => 20 ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'line_height', array(
		'label'   => __( '行間', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( '1.6' => '1.6', '1.75' => '1.75', '1.85' => '1.85', '2.0' => '2.0' ),
	) );
	kisaragi_add_heading( $wp_customize, 'ksg_design', 'design_layout', __( 'レイアウト', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'content_width', array( 'label' => __( 'コンテンツ幅（px）', 'kisaragi' ), 'type' => 'range', 'min' => 640, 'max' => 1000, 'step' => 20 ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'sidebar_position', array(
		'label'   => __( 'サイドバー位置', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'right' => __( '右', 'kisaragi' ), 'left' => __( '左', 'kisaragi' ), 'none' => __( 'なし', 'kisaragi' ) ),
	) );
	kisaragi_add_heading( $wp_customize, 'ksg_design', 'design_heading', __( '見出しデザイン', 'kisaragi' ) );
	// 見出しデザイン初期値（H1〜H6）。見出しブロックごとの設定で個別に変更できる。
	$heading_choices = kisaragi_heading_styles();
	for ( $level = 1; $level <= 6; $level++ ) {
		kisaragi_add_setting( $wp_customize, 'ksg_design', 'h' . $level . '_style', array(
			'label'       => sprintf( __( '記事内H%d見出しデザイン（初期値）', 'kisaragi' ), $level ),
			'type'        => 'select',
			'choices'     => $heading_choices,
			'description' => 1 === $level ? __( '見出しブロックごとの設定（見出しデザイン）で、ブロック単位に個別変更できます。', 'kisaragi' ) : '',
		) );
	}
	kisaragi_add_heading( $wp_customize, 'ksg_design', 'design_radius', __( '角丸・サムネイル', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'radius', array( 'label' => __( 'ボタン・カードの角丸（px）', 'kisaragi' ), 'type' => 'range', 'min' => 0, 'max' => 30 ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'thumb_ratio', array(
		'label'       => __( 'サムネイル比率', 'kisaragi' ),
		'type'        => 'select',
		'choices'     => array(
			'16-9'   => __( '16:9（標準）', 'kisaragi' ),
			'4-3'    => '4:3',
			'3-2'    => '3:2',
			'1-1'    => __( '1:1（正方形）', 'kisaragi' ),
			'21-9'   => __( '21:9（横長）', 'kisaragi' ),
			'custom' => __( 'カスタム（下の横:縦で指定）', 'kisaragi' ),
		),
		'description' => __( '記事カード／リスト／スライダー／ランキング／ウィジェット／関連記事など、一覧系サムネイルの枠比率です。画像は歪ませず、枠に合わせてトリミング表示されます。記事詳細のアイキャッチ画像には適用されません（元の比率のまま表示されます）。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'thumb_ratio_w', array( 'label' => __( 'サムネイル比率（カスタム・横）', 'kisaragi' ), 'type' => 'number', 'min' => 1, 'max' => 32, 'description' => __( '「カスタム」を選んだときだけ使います。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_design', 'thumb_ratio_h', array( 'label' => __( 'サムネイル比率（カスタム・縦）', 'kisaragi' ), 'type' => 'number', 'min' => 1, 'max' => 32 ) );

	/* ヘッダー */
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_layout', __( 'レイアウト', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_layout', array(
		'label'   => __( 'レイアウト', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array(
			'left'      => __( 'ロゴ左＋ナビ右', 'kisaragi' ),
			'center'    => __( '中央ロゴ', 'kisaragi' ),
			'nav-below' => __( 'ロゴ左＋ナビ下', 'kisaragi' ),
			'corporate' => __( 'コーポレート（ロゴ左＋ナビ右＋CTA強調）', 'kisaragi' ),
		),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'nav_align', array(
		'label'   => __( 'グローバルナビの位置', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'left' => __( '左寄せ', 'kisaragi' ), 'center' => __( '中央寄せ', 'kisaragi' ), 'right' => __( '右寄せ', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_sticky', array( 'label' => __( 'スクロール追従', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_height_pc', array( 'label' => __( 'ヘッダーの高さ（PC・px）', 'kisaragi' ), 'type' => 'range', 'min' => 40, 'max' => 160, 'description' => __( 'コーポレートレイアウトではこの値に12px足した高さになります。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_height_sp', array( 'label' => __( 'ヘッダーの高さ（スマホ・px）', 'kisaragi' ), 'type' => 'range', 'min' => 40, 'max' => 160, 'description' => __( '画面幅860px以下で適用されます。コーポレートレイアウトではこの値から8px引いた高さになります。', 'kisaragi' ) ) );
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_logo', __( 'ロゴの設定', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_logo_width_pc', array( 'label' => __( 'ロゴ画像の幅（PC・px）', 'kisaragi' ), 'type' => 'range', 'min' => 60, 'max' => 400, 'step' => 2 ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_logo_width_sp', array( 'label' => __( 'ロゴ画像の幅（スマホ・px）', 'kisaragi' ), 'type' => 'range', 'min' => 60, 'max' => 300, 'step' => 2, 'description' => __( '画面幅の55%を超える場合は55%に収まります。', 'kisaragi' ) ) );
	/* ハンバーガーメニュー（ドロワー） */
	kisaragi_add_heading( $wp_customize, 'ksg_drawer', 'drawer_basic', __( '基本設定', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'header_hamburger_pc', array( 'label' => __( 'PCでもハンバーガーメニューを表示', 'kisaragi' ), 'type' => 'checkbox', 'description' => __( 'PCのナビゲーションはそのまま残し、ハンバーガーボタンを追加で表示します。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_direction', array( 'label' => __( '開く方向', 'kisaragi' ), 'type' => 'select', 'choices' => array( 'right' => __( '右から', 'kisaragi' ), 'left' => __( '左から', 'kisaragi' ) ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_width_pc', array( 'label' => __( '幅（PC・画面幅の%）', 'kisaragi' ), 'type' => 'range', 'min' => 15, 'max' => 60 ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_width_sp', array( 'label' => __( '幅（スマホ・画面幅の%）', 'kisaragi' ), 'type' => 'range', 'min' => 50, 'max' => 100 ) );
	kisaragi_add_heading( $wp_customize, 'ksg_drawer', 'drawer_items', __( '表示項目', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_title_show', array( 'label' => __( '上部にロゴ／サイト名を表示', 'kisaragi' ), 'type' => 'checkbox', 'description' => __( 'ロゴ画像が設定されている場合はロゴ画像、なければサイト名を表示します。サイト名が長い場合は折り返して収まります。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_search_show', array( 'label' => __( 'メニュー内に検索ボックスを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_drawer', 'drawer_color', __( 'カラー設定', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_bg', array( 'label' => __( '背景色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_text', array( 'label' => __( '文字色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_overlay_opacity', array( 'label' => __( 'オーバーレイの濃さ（%）', 'kisaragi' ), 'type' => 'range', 'min' => 0, 'max' => 90, 'description' => __( 'メニューを開いたときに背景を暗くする半透明レイヤーの濃さです。0で透明になります。', 'kisaragi' ) ) );
	kisaragi_add_heading( $wp_customize, 'ksg_drawer', 'drawer_other', __( 'その他', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_drawer', 'drawer_z_index', array( 'label' => __( '重なり順（z-index）', 'kisaragi' ), 'type' => 'number', 'min' => 0, 'max' => 2147483647, 'description' => __( '本文内の固定バナー等より前に出したい場合は、その要素より大きい値にしてください。オーバーレイは自動でこの値の1つ下、検索画面は1つ上になります。', 'kisaragi' ) ) );
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_color', __( 'カラー設定', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_bg', array( 'label' => __( '背景色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_text', array( 'label' => __( '文字色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_topbar', __( '上部お知らせバー', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_show', array( 'label' => __( '上部お知らせバーを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_text', array( 'label' => __( 'お知らせバーのテキスト', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_link_text', array( 'label' => __( 'お知らせバーのリンク文言', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_link_url', array( 'label' => __( 'お知らせバーのリンクURL', 'kisaragi' ), 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_bg', array( 'label' => __( 'お知らせバーの背景色（空欄でサブカラー）', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_text_color', array( 'label' => __( 'お知らせバーの文字色（空欄で白）', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_link_button', array( 'label' => __( 'お知らせバーのリンクをボタンにする', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_btn_bg', array( 'label' => __( 'お知らせバーボタンの背景色（空欄でメインカラー）', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'topbar_btn_text', array( 'label' => __( 'お知らせバーボタンの文字色（空欄で白）', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_search', __( '検索・SNS', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_search', array( 'label' => __( '検索ボタンを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_sns', array( 'label' => __( 'SNSアイコンを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_cta', __( 'CTAボタン', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_text', array( 'label' => __( 'CTAボタンのテキスト（空欄で非表示）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_url', array( 'label' => __( 'CTAボタンのURL', 'kisaragi' ), 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_bg', array( 'label' => __( 'CTAボタンの背景色（空欄でボタンの色）', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_text_color', array( 'label' => __( 'CTAボタンの文字色（空欄でボタンの文字色）', 'kisaragi' ), 'type' => 'color' ) );
	$cta_gradient_choices = array( '' => __( '使わない（単色）', 'kisaragi' ) );
	foreach ( kisaragi_gradient_presets() as $ksg_grad ) {
		$cta_gradient_choices[ $ksg_grad['slug'] ] = $ksg_grad['name'];
	}
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_gradient', array( 'label' => __( 'CTAボタンの背景グラデーション', 'kisaragi' ), 'type' => 'select', 'choices' => $cta_gradient_choices, 'description' => __( 'KISARAGI設定「アセット」で登録したグラデーションから選べます。選ぶと背景色より優先されます。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_new_tab', array( 'label' => __( 'CTAボタンを新しいタブで開く', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_icon_left', array( 'label' => __( 'CTAボタンの左アイコン', 'kisaragi' ), 'type' => 'icon' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_cta_icon_right', array( 'label' => __( 'CTAボタンの右アイコン', 'kisaragi' ), 'type' => 'icon' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_phone', __( '電話番号', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_phone_color', array( 'label' => __( '電話番号の色（空欄でメインカラー）', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_phone', array(
		'label'       => __( '電話番号リンク（空欄で非表示）', 'kisaragi' ),
		'type'        => 'tel',
		'description' => __( 'ヘッダー右側に電話アイコン付きで表示し、タップで発信できます。スマホでは非表示になります。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_phone_note', array(
		'label'       => __( '電話番号の下の補足テキスト', 'kisaragi' ),
		'type'        => 'text',
		'description' => __( '例: 【受付時間】9:00〜18:00　土日祝日除く', 'kisaragi' ),
	) );
	kisaragi_add_heading( $wp_customize, 'ksg_header', 'header_under', __( 'ヘッダー下ウィジェット', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_header', 'header_under_widget_scope', array(
		'label'   => __( '「ヘッダー下」ウィジェットの表示範囲', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'top' => __( 'トップページのみ', 'kisaragi' ), 'all' => __( '全ページ', 'kisaragi' ) ),
	) );

	/* コーポレート（会社情報） */
	kisaragi_add_heading( $wp_customize, 'ksg_corporate', 'corp_bar', __( 'コーポレートバー', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'corp_topbar_show', array(
		'label'       => __( 'ヘッダー上部バー（会社情報）を表示', 'kisaragi' ),
		'type'        => 'checkbox',
		'description' => __( 'キャッチフレーズ・営業時間・電話番号・お問い合わせボタンをヘッダー上部に表示します（入力がある項目だけ表示されます）。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'corp_catchphrase', array( 'label' => __( 'キャッチフレーズ', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'corp_phone', array( 'label' => __( '電話番号（上部バー）', 'kisaragi' ), 'type' => 'tel' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'corp_hours', array( 'label' => __( '営業時間（上部バー）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'corp_contact_text', array( 'label' => __( 'お問い合わせボタンの文言（空欄で非表示）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'corp_contact_url', array( 'label' => __( 'お問い合わせボタンのURL', 'kisaragi' ), 'type' => 'url' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_corporate', 'corp_company', __( '会社情報', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'company_show', array(
		'label'       => __( 'フッターに会社情報を表示', 'kisaragi' ),
		'type'        => 'checkbox',
		'description' => __( '会社名・住所・電話番号・営業時間をフッターに表示します。会社名が空欄の場合はサイト名を表示します。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'company_name', array( 'label' => __( '会社名', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'company_address', array( 'label' => __( '住所', 'kisaragi' ), 'type' => 'textarea' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'company_phone', array( 'label' => __( '電話番号（フッター）', 'kisaragi' ), 'type' => 'tel' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_corporate', 'company_hours', array( 'label' => __( '営業時間（フッター）', 'kisaragi' ), 'type' => 'text' ) );

	/* フッター */
	kisaragi_add_heading( $wp_customize, 'ksg_footer', 'footer_main', __( 'フッター', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'footer_bg', array( 'label' => __( '背景色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'footer_text', array( 'label' => __( '文字色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'copyright', array( 'label' => __( 'コピーライト文（空欄で自動生成）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'backtotop', array( 'label' => __( 'トップへ戻るボタンを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_footer', 'footer_mobile', __( 'スマホ固定メニュー', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_show', array(
		'label'       => __( 'スマホ固定フッターを表示', 'kisaragi' ),
		'type'        => 'checkbox',
		'transport'   => 'postMessage',
		'description' => __( '下の項目1〜5を設定するとスマホ幅で画面下部に固定表示されます（LPテンプレートでも表示）。項目が未設定の場合は、メニュー位置「スマホ固定フッターメニュー」の割当メニューを表示します。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_scroll', array(
		'label'       => __( 'スマホ固定フッターをスクロールで表示', 'kisaragi' ),
		'type'        => 'checkbox',
		'description' => __( 'ONにすると、ページの一番上では固定フッターを隠し、下にスクロールすると表示します。記事設定でページごとに上書きできます。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_type', array(
		'label'       => __( 'スマホ固定フッターの表示タイプ', 'kisaragi' ),
		'type'        => 'select',
		'transport'   => 'postMessage',
		'description' => __( 'ボタン型はLP向けです。項目1（と項目2）のラベル・URL・アイコンとボタン背景色・文字色を使います。', 'kisaragi' ),
		'choices'     => array(
			'menu'       => __( 'メニュー型（アイコン＋ラベル）', 'kisaragi' ),
			'button1'    => __( 'ボタン1個（全幅）', 'kisaragi' ),
			'button2-50' => __( 'ボタン2個（50% / 50%）', 'kisaragi' ),
			'button2-70' => __( 'ボタン2個（70% / 30%）', 'kisaragi' ),
			'button2-30' => __( 'ボタン2個（30% / 70%）', 'kisaragi' ),
		),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_bg', array( 'label' => __( 'スマホ固定フッターの背景色', 'kisaragi' ), 'type' => 'color' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_text', array( 'label' => __( 'スマホ固定フッターの文字色', 'kisaragi' ), 'type' => 'color' ) );
	for ( $ksg_i = 1; $ksg_i <= 5; $ksg_i++ ) {
		/* translators: %d: 項目番号 */
		$ksg_prefix = sprintf( __( 'スマホ固定フッター 項目%d', 'kisaragi' ), $ksg_i );
		kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_item' . $ksg_i . '_label', array( 'label' => $ksg_prefix . __( ' ラベル（空欄で非表示）', 'kisaragi' ), 'type' => 'text', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_item' . $ksg_i . '_url', array( 'label' => $ksg_prefix . __( ' URL', 'kisaragi' ), 'type' => 'url', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_item' . $ksg_i . '_icon', array( 'label' => $ksg_prefix . __( ' アイコン', 'kisaragi' ), 'type' => 'icon', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_item' . $ksg_i . '_icon_color', array( 'label' => $ksg_prefix . __( ' アイコン色', 'kisaragi' ), 'type' => 'color', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_item' . $ksg_i . '_icon_custom', array(
			'label'       => $ksg_prefix . __( ' 外部アイコン（カスタムSVG / 画像URL）', 'kisaragi' ),
			'type'        => 'iconcustom',
			'transport'   => 'postMessage',
			'description' => __( '設定すると上のアイコンより優先されます。SVGコードを貼り付けるか、画像URLを入力してください。', 'kisaragi' ),
		) );
		if ( $ksg_i <= 2 ) {
			kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_item' . $ksg_i . '_bg', array( 'label' => $ksg_prefix . __( ' ボタン背景色（ボタン型）', 'kisaragi' ), 'type' => 'color', 'transport' => 'postMessage' ) );
			kisaragi_add_setting( $wp_customize, 'ksg_footer', 'mobile_fixed_item' . $ksg_i . '_text', array( 'label' => $ksg_prefix . __( ' ボタン文字色（ボタン型）', 'kisaragi' ), 'type' => 'color', 'transport' => 'postMessage' ) );
		}
	}
	// スマホ固定フッターの部分更新（postMessageプレビュー）。
	if ( isset( $wp_customize->selective_refresh ) ) {
		$ksg_partial_settings = array( 'ksg_mobile_fixed_show', 'ksg_mobile_fixed_type' );
		for ( $ksg_i = 1; $ksg_i <= 5; $ksg_i++ ) {
			foreach ( array( 'label', 'url', 'icon', 'icon_color', 'icon_custom' ) as $ksg_k ) {
				$ksg_partial_settings[] = 'ksg_mobile_fixed_item' . $ksg_i . '_' . $ksg_k;
			}
			if ( $ksg_i <= 2 ) {
				$ksg_partial_settings[] = 'ksg_mobile_fixed_item' . $ksg_i . '_bg';
				$ksg_partial_settings[] = 'ksg_mobile_fixed_item' . $ksg_i . '_text';
			}
		}
		$wp_customize->selective_refresh->add_partial( 'ksg_mobile_fixed', array(
			'selector'            => '.ksg-mobile-fixed',
			'settings'            => $ksg_partial_settings,
			'render_callback'     => 'kisaragi_render_mobile_fixed',
			'container_inclusive' => true,
			'fallback_refresh'    => true,
		) );
	}

	/* PC追従ボタン（画面端の縦型タブ、最大3個、PC幅のみ） */
	kisaragi_add_heading( $wp_customize, 'ksg_side_buttons', 'side_basic', __( '基本設定', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_show', array(
		'label'       => __( 'PC追従ボタンを表示', 'kisaragi' ),
		'type'        => 'checkbox',
		'transport'   => 'postMessage',
		'description' => __( 'PC幅（1025px以上）でのみ画面端に縦型タブボタンを固定表示します。スマホでは表示されません。LPテンプレートでも表示されます。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_position', array(
		'label'     => __( '位置', 'kisaragi' ),
		'type'      => 'select',
		'transport' => 'postMessage',
		'choices'   => array( 'right' => __( '右端', 'kisaragi' ), 'left' => __( '左端', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_trigger', array(
		'label'     => __( '表示開始', 'kisaragi' ),
		'type'      => 'select',
		'transport' => 'postMessage',
		'choices'   => array( 'always' => __( '常時表示', 'kisaragi' ), 'scroll' => __( 'スクロール後に表示', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_offset', array(
		'label'       => __( '表示開始スクロール量（px）', 'kisaragi' ),
		'type'        => 'range',
		'min'         => 0,
		'max'         => 2000,
		'step'        => 50,
		'transport'   => 'postMessage',
		'description' => __( '「スクロール後に表示」のとき、この量スクロールしたら表示します。', 'kisaragi' ),
	) );
	kisaragi_add_heading( $wp_customize, 'ksg_side_buttons', 'side_items', __( 'ボタン項目', 'kisaragi' ) );
	for ( $ksg_i = 1; $ksg_i <= 3; $ksg_i++ ) {
		/* translators: %d: ボタン番号 */
		$ksg_prefix = sprintf( __( 'ボタン%d', 'kisaragi' ), $ksg_i );
		kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_item' . $ksg_i . '_label', array( 'label' => $ksg_prefix . __( ' ラベル（縦書き、空欄で非表示）', 'kisaragi' ), 'type' => 'text', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_item' . $ksg_i . '_url', array( 'label' => $ksg_prefix . __( ' URL', 'kisaragi' ), 'type' => 'url', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_item' . $ksg_i . '_icon', array( 'label' => $ksg_prefix . __( ' アイコン', 'kisaragi' ), 'type' => 'icon', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_item' . $ksg_i . '_icon_color', array( 'label' => $ksg_prefix . __( ' アイコン色', 'kisaragi' ), 'type' => 'color', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_item' . $ksg_i . '_icon_custom', array(
			'label'       => $ksg_prefix . __( ' 外部アイコン（カスタムSVG / 画像URL）', 'kisaragi' ),
			'type'        => 'iconcustom',
			'transport'   => 'postMessage',
			'description' => __( '設定すると上のアイコンより優先されます。', 'kisaragi' ),
		) );
		kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_item' . $ksg_i . '_bg', array( 'label' => $ksg_prefix . __( ' 背景色', 'kisaragi' ), 'type' => 'color', 'transport' => 'postMessage' ) );
		kisaragi_add_setting( $wp_customize, 'ksg_side_buttons', 'side_button_item' . $ksg_i . '_text', array( 'label' => $ksg_prefix . __( ' 文字色', 'kisaragi' ), 'type' => 'color', 'transport' => 'postMessage' ) );
	}
	if ( isset( $wp_customize->selective_refresh ) ) {
		$ksg_side_settings = array( 'ksg_side_button_show', 'ksg_side_button_position', 'ksg_side_button_trigger', 'ksg_side_button_offset' );
		for ( $ksg_i = 1; $ksg_i <= 3; $ksg_i++ ) {
			foreach ( array( 'label', 'url', 'icon', 'icon_color', 'icon_custom', 'bg', 'text' ) as $ksg_k ) {
				$ksg_side_settings[] = 'ksg_side_button_item' . $ksg_i . '_' . $ksg_k;
			}
		}
		$wp_customize->selective_refresh->add_partial( 'ksg_side_buttons', array(
			'selector'            => '.ksg-side-buttons',
			'settings'            => $ksg_side_settings,
			'render_callback'     => 'kisaragi_render_side_buttons',
			'container_inclusive' => true,
			'fallback_refresh'    => true,
		) );
	}

	/* トップページ */
	kisaragi_add_heading( $wp_customize, 'ksg_top', 'top_hero', __( 'メインビジュアル', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_show', array( 'label' => __( 'メインビジュアルを表示（最新投稿表示時）', 'kisaragi' ), 'type' => 'checkbox', 'description' => __( '固定ページをフロントページにした場合は、そのページのブロックで自由に作れます（KISARAGIヒーローブロック推奨）。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_eyebrow', array( 'label' => __( '小見出し（英字等）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_title', array( 'label' => __( 'タイトル', 'kisaragi' ), 'type' => 'textarea' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_sub', array( 'label' => __( 'サブテキスト', 'kisaragi' ), 'type' => 'textarea' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_btn_text', array( 'label' => __( 'ボタン1のテキスト', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_btn_url', array( 'label' => __( 'ボタン1のURL', 'kisaragi' ), 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_btn2_text', array( 'label' => __( 'ボタン2のテキスト（空欄で非表示）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_btn2_url', array( 'label' => __( 'ボタン2のURL', 'kisaragi' ), 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_image', array( 'label' => __( '背景画像', 'kisaragi' ), 'type' => 'image' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_overlay', array( 'label' => __( 'オーバーレイの濃さ（%）', 'kisaragi' ), 'type' => 'range', 'min' => 0, 'max' => 90 ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_height', array(
		'label'   => __( '高さ', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'small' => __( '小', 'kisaragi' ), 'medium' => __( '中', 'kisaragi' ), 'large' => __( '大', 'kisaragi' ), 'full' => __( '全画面', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'hero_align', array(
		'label'   => __( '文字揃え', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'center' => __( '中央', 'kisaragi' ), 'left' => __( '左', 'kisaragi' ) ),
	) );
	kisaragi_add_heading( $wp_customize, 'ksg_top', 'top_list', __( '記事一覧', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'top_pickup_show', array( 'label' => __( 'ピックアップ記事セクションを表示（先頭固定記事）', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'top_latest_show', array( 'label' => __( '新着記事セクションを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'top_latest_count', array( 'label' => __( '新着記事の件数', 'kisaragi' ), 'type' => 'range', 'min' => 2, 'max' => 24 ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'top_layout', array(
		'label'   => __( '記事一覧レイアウト', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'card' => __( 'カード', 'kisaragi' ), 'simple' => __( 'シンプル型', 'kisaragi' ), 'list' => __( 'リスト', 'kisaragi' ), 'blog' => __( 'ブログ型', 'kisaragi' ), 'thumb-large' => __( 'サムネイル大', 'kisaragi' ), 'text' => __( 'テキストのみ', 'kisaragi' ), 'news' => __( 'ニュースリスト（日付＋カテゴリー）', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'top_columns', array(
		'label'   => __( 'カードのカラム数', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 2 => __( '2カラム', 'kisaragi' ), 3 => __( '3カラム', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'archive_paging', array(
		'label'       => __( '記事一覧のページ送り', 'kisaragi' ),
		'type'        => 'select',
		'description' => __( 'カテゴリー・タグ・検索結果などの記事一覧ページのページ送り方式です。非同期読み込みでは、次ページの記事をその場で追加表示します。', 'kisaragi' ),
		'choices'     => array(
			'pagination'     => __( 'ページネーション', 'kisaragi' ),
			'async-button'   => __( '非同期読み込み（もっと見るボタン）', 'kisaragi' ),
			'async-infinite' => __( '非同期読み込み（スクロールで自動）', 'kisaragi' ),
		),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'more_link_style', array(
		'label'       => __( '「一覧へ」リンクの表示', 'kisaragi' ),
		'type'        => 'select',
		'description' => __( 'トップページの「記事一覧へ」やニュースリストの「一覧へ」リンクの見た目です。', 'kisaragi' ),
		'choices'     => array(
			'button' => __( 'ボタン', 'kisaragi' ),
			'text'   => __( 'テキストリンク', 'kisaragi' ),
		),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'top_popular_show', array( 'label' => __( '人気記事セクションを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'top_popular_count', array( 'label' => __( '人気記事の件数', 'kisaragi' ), 'type' => 'range', 'min' => 2, 'max' => 24 ) );
	kisaragi_add_heading( $wp_customize, 'ksg_top', 'top_banner', __( 'ピックアップバナー', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'pickup_banner_show', array( 'label' => __( 'ピックアップバナーを表示', 'kisaragi' ), 'type' => 'checkbox', 'description' => __( 'メインビジュアル／トップコンテンツの下に、画像付きリンクのバナー列を表示します。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'pickup_banner_source', array(
		'label'   => __( 'ピックアップバナーの取得元', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'menu' => __( 'メニュー（ピックアップバナー）', 'kisaragi' ), 'category' => __( 'カテゴリーの新着記事', 'kisaragi' ), 'pages' => __( '固定ページID指定', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'pickup_banner_category', array( 'label' => __( 'ピックアップバナーのカテゴリー', 'kisaragi' ), 'type' => 'select', 'choices' => kisaragi_category_choices() ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'pickup_banner_pages', array( 'label' => __( 'ピックアップバナーの固定ページID（カンマ区切り）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_top', 'pickup_banner_count', array( 'label' => __( 'ピックアップバナーの枚数', 'kisaragi' ), 'type' => 'range', 'min' => 2, 'max' => 8 ) );

	/* 記事ページ */
	kisaragi_add_heading( $wp_customize, 'ksg_single', 'single_entry', __( '記事の表示', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'entry_thumb_show', array( 'label' => __( '記事のアイキャッチ画像を表示', 'kisaragi' ), 'type' => 'checkbox', 'description' => __( '投稿・お知らせ・固定ページの詳細ページに適用されます。記事ごとの設定が優先されます。一覧のサムネイルやSNSシェア画像には影響しません。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'entry_thumb_position', array(
		'label'   => __( 'アイキャッチ画像の表示位置', 'kisaragi' ),
		'type'    => 'select',
		'choices' => array( 'below_title' => __( 'タイトルの下（標準）', 'kisaragi' ), 'above_title' => __( 'タイトルの上', 'kisaragi' ) ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'toc_show', array( 'label' => __( '目次を自動生成（H2/H3）', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_single', 'single_author', __( '著者・関連記事', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'author_box', array( 'label' => __( '著者ボックスを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'related_show', array( 'label' => __( '関連記事を表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'related_count', array( 'label' => __( '関連記事の件数', 'kisaragi' ), 'type' => 'range', 'min' => 2, 'max' => 6 ) );
	kisaragi_add_heading( $wp_customize, 'ksg_single', 'single_share', __( 'シェア・その他', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'share_show', array( 'label' => __( 'SNSシェアボタンを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'reading_time', array( 'label' => __( '読了時間を表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'updated_date', array( 'label' => __( '更新日を表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'breadcrumb_show', array( 'label' => __( 'パンくずリストを表示', 'kisaragi' ), 'type' => 'checkbox' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_single', 'single_pr', __( 'PR表記', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'pr_show', array( 'label' => __( 'PR表記（広告表記）を自動表示', 'kisaragi' ), 'type' => 'checkbox', 'description' => __( '記事ごとの設定でも個別に表示できます。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_single', 'pr_text', array( 'label' => __( 'PR表記の文言', 'kisaragi' ), 'type' => 'text' ) );

	/* SNS */
	kisaragi_add_setting( $wp_customize, 'ksg_sns', 'sns_x', array( 'label' => 'X URL', 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_sns', 'sns_instagram', array( 'label' => 'Instagram URL', 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_sns', 'sns_tiktok', array( 'label' => 'TikTok URL', 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_sns', 'sns_youtube', array( 'label' => 'YouTube URL', 'type' => 'url' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_sns', 'sns_note', array( 'label' => 'note URL', 'type' => 'url' ) );

	/* ブロックパーツ配置 */
	$part_choices = kisaragi_part_choices();
	$part_slots   = array(
		'part_header_under'   => __( 'ヘッダー下に表示するパーツ', 'kisaragi' ),
		'part_footer_top'     => __( 'フッター上に表示するパーツ', 'kisaragi' ),
		'part_article_top'    => __( '記事上に表示するパーツ', 'kisaragi' ),
		'part_article_bottom' => __( '記事下に表示するパーツ', 'kisaragi' ),
		'part_top_bottom'     => __( 'トップページ下部に表示するパーツ', 'kisaragi' ),
	);
	foreach ( $part_slots as $key => $label ) {
		kisaragi_add_setting( $wp_customize, 'ksg_parts', $key, array( 'label' => $label, 'type' => 'select', 'choices' => $part_choices ) );
	}

	/* 広告枠 */
	$ad_slots = array(
		'ad_header_under'   => __( 'ヘッダー下', 'kisaragi' ),
		'ad_article_top'    => __( '記事上', 'kisaragi' ),
		'ad_article_bottom' => __( '記事下', 'kisaragi' ),
		'ad_sidebar'        => __( 'サイドバー上部', 'kisaragi' ),
	);
	foreach ( $ad_slots as $key => $label ) {
		kisaragi_add_setting( $wp_customize, 'ksg_ads', $key, array(
			'label'       => $label,
			'type'        => 'raw',
			'description' => __( '広告コード（HTML）をそのまま貼り付けられます。', 'kisaragi' ),
		) );
	}

	/* アーカイブテンプレート（投稿タイプごと。ターム個別はターム編集画面） */
	$ksg_archive_template_first = true;
	foreach ( kisaragi_archive_template_post_types() as $ksg_archive_type ) {
		kisaragi_add_setting( $wp_customize, 'ksg_archive_template', 'archive_template_' . $ksg_archive_type->name, array(
			'label'       => sprintf(
				/* translators: %s: 投稿タイプ名 */
				__( '%sアーカイブのテンプレートページ', 'kisaragi' ),
				$ksg_archive_type->labels->singular_name ? $ksg_archive_type->labels->singular_name : $ksg_archive_type->label
			),
			'type'        => 'page',
			'description' => $ksg_archive_template_first
				? __( 'ブロックエディタで作った固定ページを指定すると、そのアーカイブは通常の一覧の代わりに固定ページの内容で表示されます。記事一覧は「記事リスト」ブロックの「アーカイブ連動」をONにして置いてください。未指定の場合は従来表示です。カテゴリー・タグ・タクソノミーごとの指定は各タームの編集画面で行えます。', 'kisaragi' )
				: '',
		) );
		$ksg_archive_template_first = false;
	}

	/* 高度な設定 */
	kisaragi_add_heading( $wp_customize, 'ksg_advanced', 'adv_code', __( '追加コード', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_advanced', 'head_code', array( 'label' => __( 'head内コード（解析タグ等）', 'kisaragi' ), 'type' => 'raw' ) );
	kisaragi_add_heading( $wp_customize, 'ksg_advanced', 'adv_ogp', __( 'OGP・構造化データ', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_advanced', 'ogp_show', array( 'label' => __( 'OGP / Twitterカードを出力', 'kisaragi' ), 'type' => 'checkbox', 'description' => __( 'SEOプラグインを使う場合はOFFにしてください。', 'kisaragi' ) ) );
	kisaragi_add_setting( $wp_customize, 'ksg_advanced', 'schema_show', array( 'label' => __( 'Article構造化データを出力', 'kisaragi' ), 'type' => 'checkbox' ) );

	/* メンテナンス・404 */
	kisaragi_add_heading( $wp_customize, 'ksg_maintenance', 'main_mode', __( 'メンテナンスモード', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_maintenance', 'maintenance_enabled', array(
		'label'       => __( 'メンテナンスモード', 'kisaragi' ),
		'type'        => 'checkbox',
		'description' => __( 'ONにすると管理者以外は全ページでメンテナンス画面が表示され、検索エンジンには503＋Retry-Afterを返します（インデックスは維持されます）。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_maintenance', 'maintenance_page', array(
		'label'       => __( 'メンテナンス画面の固定ページ', 'kisaragi' ),
		'type'        => 'page',
		'description' => __( 'ブロックエディタで作った固定ページを指定できます。未指定の場合は下のタイトル・メッセージの標準画面が表示されます。', 'kisaragi' ),
	) );
	kisaragi_add_setting( $wp_customize, 'ksg_maintenance', 'maintenance_title', array( 'label' => __( 'メンテナンス画面のタイトル（標準画面）', 'kisaragi' ), 'type' => 'text' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_maintenance', 'maintenance_message', array( 'label' => __( 'メンテナンス画面のメッセージ（標準画面）', 'kisaragi' ), 'type' => 'textarea' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_maintenance', 'maintenance_retry_after', array(
		'label'       => __( '検索エンジンへの再試行間隔', 'kisaragi' ),
		'type'        => 'select',
		'description' => __( 'メンテナンス中に検索エンジンへ返すRetry-Afterです。終了見込みに近い値を選んでください。', 'kisaragi' ),
		'choices'     => array(
			3600  => __( '1時間', 'kisaragi' ),
			10800 => __( '3時間', 'kisaragi' ),
			21600 => __( '6時間', 'kisaragi' ),
			43200 => __( '12時間', 'kisaragi' ),
			86400 => __( '24時間', 'kisaragi' ),
		),
	) );
	kisaragi_add_heading( $wp_customize, 'ksg_maintenance', 'main_404', __( '404ページ', 'kisaragi' ) );
	kisaragi_add_setting( $wp_customize, 'ksg_maintenance', 'notfound_page', array(
		'label'       => __( '404ページの固定ページ', 'kisaragi' ),
		'type'        => 'page',
		'description' => __( '指定すると404時にその固定ページの内容を表示します（ステータスは404のまま）。未指定の場合は標準の404ページが表示されます。', 'kisaragi' ),
	) );
	/**
	 * KISARAGIのカスタマイザー登録完了後に実行する。
	 * 独自セクション・設定の追加に使える。
	 *
	 * @param WP_Customize_Manager $wp_customize カスタマイザー。
	 */
	do_action( 'kisaragi_after_customize_register', $wp_customize );
}
add_action( 'customize_register', 'kisaragi_customize_register' );

/** 検索口ごとの個別設定チェックボックスを表示するか（個別設定モードのときだけ表示）。 */
function kisaragi_search_ctx_active( $control ) {
	if ( ! preg_match( '/^ksg_search_(header|drawer|widget)_type_/', (string) $control->id, $m ) ) {
		return true;
	}
	$setting = $control->manager->get_setting( 'ksg_search_ctx_' . $m[1] );
	return $setting && 'custom' === (string) $setting->value();
}

/** 「検索」セクションの設定（検索対象は投稿タイプごとに動的登録する）。 */
function kisaragi_customize_search_settings( $wp_customize ) {
	if ( ! $wp_customize->get_section( 'ksg_search' ) ) {
		return;
	}
	$types = kisaragi_searchable_post_types();
	kisaragi_add_heading( $wp_customize, 'ksg_search', 'search_global', __( '全体の検索対象', 'kisaragi' ) );
	foreach ( $types as $type => $label ) {
		$wp_customize->add_setting( 'ksg_search_type_' . $type, array(
			'default'           => 1,
			'sanitize_callback' => 'kisaragi_sanitize_checkbox',
		) );
		$wp_customize->add_control( 'ksg_search_type_' . $type, array(
			/* translators: %s: 投稿タイプ名 */
			'label'   => sprintf( __( '%sを検索対象にする', 'kisaragi' ), $label ),
			'section' => 'ksg_search',
			'type'    => 'checkbox',
		) );
	}
	$contexts = array(
		'header' => __( 'ヘッダー検索', 'kisaragi' ),
		'drawer' => __( 'ドロワーの検索ボックス', 'kisaragi' ),
		'widget' => __( 'ウィジェット・その他', 'kisaragi' ),
	);
	foreach ( $contexts as $context => $context_label ) {
		kisaragi_add_heading( $wp_customize, 'ksg_search', 'search_ctx_' . $context, $context_label );
		kisaragi_add_setting( $wp_customize, 'ksg_search', 'search_ctx_' . $context, array(
			'label'   => __( '検索対象の設定', 'kisaragi' ),
			'type'    => 'select',
			'choices' => array(
				''       => __( '全体の設定を使う', 'kisaragi' ),
				'custom' => __( 'この検索口だけ個別に設定する', 'kisaragi' ),
			),
		) );
		foreach ( $types as $type => $label ) {
			$wp_customize->add_setting( 'ksg_search_' . $context . '_type_' . $type, array(
				'default'           => 0,
				'sanitize_callback' => 'kisaragi_sanitize_checkbox',
			) );
			$wp_customize->add_control( 'ksg_search_' . $context . '_type_' . $type, array(
				/* translators: %s: 投稿タイプ名 */
				'label'         => sprintf( __( '%sを検索対象にする', 'kisaragi' ), $label ),
				'section'       => 'ksg_search',
				'type'          => 'checkbox',
				'active_callback' => 'kisaragi_search_ctx_active',
			) );
		}
	}
}
add_action( 'kisaragi_after_customize_register', 'kisaragi_customize_search_settings' );

/**
 * WordPress標準セクションを「WordPress設定」パネルにまとめる（SWELL方式）。
 * サイト基本設定（title_tagline：サイト名・キャッチフレーズ・ロゴ・アイコン）と
 * ホームページ設定（static_front_page：最新の投稿／固定ページ、ホームページ・投稿ページ選択）。
 */
function kisaragi_customize_wordpress_panel( $wp_customize ) {
	$wp_customize->add_panel( 'ksg_wordpress_panel', array(
		'title'       => __( 'WordPress設定', 'kisaragi' ),
		'description' => __( 'サイト名やホームページの表示など、WordPress標準の設定です。', 'kisaragi' ),
		'priority'    => 25,
	) );
	$basic = $wp_customize->get_section( 'title_tagline' );
	if ( $basic ) {
		$basic->panel    = 'ksg_wordpress_panel';
		$basic->title    = __( 'サイト基本設定', 'kisaragi' );
		$basic->priority = 10;
	}
	// ヘッダーロゴは「サイト基本設定」ではなく「ヘッダー」セクションで設定できるように移す
	$logo_control = $wp_customize->get_control( 'custom_logo' );
	if ( $logo_control ) {
		$logo_control->section  = 'ksg_header';
		$logo_control->priority = 5;
	}
	$home = $wp_customize->get_section( 'static_front_page' );
	if ( $home ) {
		$home->panel    = 'ksg_wordpress_panel';
		$home->title    = __( 'ホームページ設定', 'kisaragi' );
		$home->priority = 20;
	}
}
add_action( 'customize_register', 'kisaragi_customize_wordpress_panel', 100 );

/** プリセット選択でカラーピッカーへ反映するJS。 */
function kisaragi_customizer_controls_js() {
	wp_enqueue_script( 'kisaragi-customizer', KISARAGI_URI . '/assets/js/customizer.js', array( 'customize-controls' ), KISARAGI_VERSION, true );
	wp_enqueue_style( 'kisaragi-customizer', KISARAGI_URI . '/assets/css/picker.css', array(), KISARAGI_VERSION );
}
add_action( 'customize_controls_enqueue_scripts', 'kisaragi_customizer_controls_js' );
