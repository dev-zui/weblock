<?php
/**
 * KISARAGI widget areas & widgets.
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kisaragi_widgets_init() {
	$areas = array(
		'ksg-sidebar'        => __( 'サイドバー', 'kisaragi' ),
		'ksg-sidebar-sticky' => __( 'サイドバー追従', 'kisaragi' ),
		'ksg-footer-1'       => __( 'フッター1', 'kisaragi' ),
		'ksg-footer-2'       => __( 'フッター2', 'kisaragi' ),
		'ksg-footer-3'       => __( 'フッター3', 'kisaragi' ),
		'ksg-header-under'   => __( 'ヘッダー下', 'kisaragi' ),
		'ksg-top'            => __( 'トップページ（コンテンツ下）', 'kisaragi' ),
		'ksg-article-under'  => __( '記事下', 'kisaragi' ),
		'ksg-drawer'         => __( 'ドロワーメニュー内', 'kisaragi' ),
		'ksg-article-top'    => __( '記事上部', 'kisaragi' ),
		'ksg-toc-before'     => __( '目次上', 'kisaragi' ),
		'ksg-toc-after'      => __( '目次下', 'kisaragi' ),
		'ksg-related-before' => __( '関連記事上', 'kisaragi' ),
		'ksg-related-after'  => __( '関連記事下', 'kisaragi' ),
		'ksg-top-top'        => __( 'トップページ上部', 'kisaragi' ),
		'ksg-blog-top'       => __( 'ブログ一覧上部', 'kisaragi' ),
		'ksg-category-top'   => __( 'カテゴリーアーカイブ上部', 'kisaragi' ),
		'ksg-search-top'     => __( '検索結果上部', 'kisaragi' ),
		'ksg-notfound'       => __( '404ページ', 'kisaragi' ),
		'ksg-footer-top'     => __( 'フッター直上', 'kisaragi' ),
		'ksg-page-under'     => __( '固定ページ下部', 'kisaragi' ),
	);
	/**
	 * ウィジェットエリア一覧（ID => 名前）を変更する。
	 *
	 * @param array $areas エリア一覧。
	 */
	$areas = apply_filters( 'kisaragi_widget_areas', $areas );
	foreach ( $areas as $id => $name ) {
		$area_args = array(
			'name'          => $name,
			'id'            => $id,
			'before_widget' => '<section id="%1$s" class="ksg-widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="ksg-widget__title">',
			'after_title'   => '</h2>',
		);
		/**
		 * ウィジェットエリアの登録引数を変更する。
		 *
		 * @param array  $area_args register_sidebar引数。
		 * @param string $id        エリアID。
		 */
		register_sidebar( apply_filters( 'kisaragi_widget_area_args', $area_args, $id ) );
	}

	$widget_classes = array(
		'Kisaragi_Popular_Widget',
		'Kisaragi_Recent_Widget',
		'Kisaragi_Ranking_Widget',
		'Kisaragi_Profile_Widget',
		'Kisaragi_Category_Widget',
		'Kisaragi_CTA_Widget',
		'Kisaragi_Ad_Widget',
		'Kisaragi_SNS_Widget',
		'Kisaragi_TOC_Widget',
		'Kisaragi_Slider_Widget',
		'Kisaragi_Ad_Tag_Widget',
		'Kisaragi_Part_Widget',
	);
	/**
	 * 登録するKISARAGIウィジェットのクラス一覧を変更する。
	 *
	 * @param array $widget_classes クラス名一覧。
	 */
	foreach ( apply_filters( 'kisaragi_widget_classes', $widget_classes ) as $widget_class ) {
		register_widget( $widget_class );
	}
}
add_action( 'widgets_init', 'kisaragi_widgets_init' );

/** 共通フォーム部品。 */
abstract class Kisaragi_Widget_Base extends WP_Widget {
	protected function field_text( $instance, $key, $label, $default = '' ) {
		$value = isset( $instance[ $key ] ) ? $instance[ $key ] : $default;
		echo '<p><label for="' . esc_attr( $this->get_field_id( $key ) ) . '">' . esc_html( $label ) . '</label>'
			. '<input class="widefat" id="' . esc_attr( $this->get_field_id( $key ) ) . '" name="' . esc_attr( $this->get_field_name( $key ) ) . '" type="text" value="' . esc_attr( $value ) . '"></p>';
	}
	protected function field_number( $instance, $key, $label, $default = 5 ) {
		$value = isset( $instance[ $key ] ) ? (int) $instance[ $key ] : $default;
		echo '<p><label for="' . esc_attr( $this->get_field_id( $key ) ) . '">' . esc_html( $label ) . '</label>'
			. '<input class="tiny-text" id="' . esc_attr( $this->get_field_id( $key ) ) . '" name="' . esc_attr( $this->get_field_name( $key ) ) . '" type="number" min="1" max="30" value="' . esc_attr( $value ) . '"></p>';
	}
	protected function field_textarea( $instance, $key, $label ) {
		$value = isset( $instance[ $key ] ) ? $instance[ $key ] : '';
		echo '<p><label for="' . esc_attr( $this->get_field_id( $key ) ) . '">' . esc_html( $label ) . '</label>'
			. '<textarea class="widefat" rows="5" id="' . esc_attr( $this->get_field_id( $key ) ) . '" name="' . esc_attr( $this->get_field_name( $key ) ) . '">' . esc_textarea( $value ) . '</textarea></p>';
	}
	protected function field_category( $instance ) {
		$value = isset( $instance['cat'] ) ? (int) $instance['cat'] : 0;
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'cat' ) ) . '">' . esc_html__( 'カテゴリー', 'kisaragi' ) . '</label>'
			. '<select class="widefat" id="' . esc_attr( $this->get_field_id( 'cat' ) ) . '" name="' . esc_attr( $this->get_field_name( 'cat' ) ) . '">'
			. '<option value="0">' . esc_html__( 'すべて', 'kisaragi' ) . '</option>';
		foreach ( get_categories( array( 'hide_empty' => false ) ) as $term ) {
			echo '<option value="' . esc_attr( $term->term_id ) . '"' . selected( $value, $term->term_id, false ) . '>' . esc_html( $term->name ) . '</option>';
		}
		echo '</select></p>';
	}
	protected function field_select( $instance, $key, $label, $options, $default = '' ) {
		$value = isset( $instance[ $key ] ) ? $instance[ $key ] : $default;
		echo '<p><label for="' . esc_attr( $this->get_field_id( $key ) ) . '">' . esc_html( $label ) . '</label>'
			. '<select class="widefat" id="' . esc_attr( $this->get_field_id( $key ) ) . '" name="' . esc_attr( $this->get_field_name( $key ) ) . '">';
		foreach ( $options as $option_value => $option_label ) {
			echo '<option value="' . esc_attr( $option_value ) . '"' . selected( $value, $option_value, false ) . '>' . esc_html( $option_label ) . '</option>';
		}
		echo '</select></p>';
	}
	/** ランキングデザイン選択肢（記事リストブロックと共通）。 */
	protected function field_rank_design( $instance ) {
		/**
		 * ウィジェットのランキングデザイン選択肢を変更する。
		 *
		 * @param array $options 値 => ラベル。
		 */
		$options = apply_filters( 'kisaragi_rank_designs', array(
			'standard' => __( '標準（丸バッジ）', 'kisaragi' ),
			'podium'   => __( '表彰台（1位フィーチャー＋メダル）', 'kisaragi' ),
			'medal'    => __( 'メダル（金・銀・銅）', 'kisaragi' ),
			'magazine' => __( 'マガジン（特大数字）', 'kisaragi' ),
			'bar'      => __( 'バー（閲覧数バー付き）', 'kisaragi' ),
			'dark'     => __( 'ダーク（黒背景＋金）', 'kisaragi' ),
			'editorial' => __( 'エディトリアル（特大アウトライン数字＋リスト行）', 'kisaragi' ),
		) );
		$this->field_select( $instance, 'design', __( 'ランキングデザイン', 'kisaragi' ), $options, 'standard' );
	}
	protected function field_select_posts( $instance, $key, $label, $post_type ) {
		$value = isset( $instance[ $key ] ) ? (int) $instance[ $key ] : 0;
		echo '<p><label for="' . esc_attr( $this->get_field_id( $key ) ) . '">' . esc_html( $label ) . '</label>'
			. '<select class="widefat" id="' . esc_attr( $this->get_field_id( $key ) ) . '" name="' . esc_attr( $this->get_field_name( $key ) ) . '">'
			. '<option value="0">' . esc_html__( '選択してください', 'kisaragi' ) . '</option>';
		foreach ( get_posts( array( 'post_type' => $post_type, 'posts_per_page' => 200, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) ) as $item ) {
			echo '<option value="' . esc_attr( $item->ID ) . '"' . selected( $value, $item->ID, false ) . '>' . esc_html( $item->post_title ? $item->post_title : '#' . $item->ID ) . '</option>';
		}
		echo '</select></p>';
	}
	protected function field_checkbox( $instance, $key, $label, $default = 1 ) {
		$value = isset( $instance[ $key ] ) ? (int) $instance[ $key ] : $default;
		echo '<p><label><input type="checkbox" id="' . esc_attr( $this->get_field_id( $key ) ) . '" name="' . esc_attr( $this->get_field_name( $key ) ) . '" value="1"' . checked( $value, 1, false ) . '> ' . esc_html( $label ) . '</label></p>';
	}
	protected function widget_title( $args, $instance, $default ) {
		$title = ! empty( $instance['title'] ) ? $instance['title'] : $default;
		/**
		 * KISARAGIウィジェットのタイトル文言を変更する。空文字で非表示。
		 *
		 * @param string $title    文言。
		 * @param array  $instance ウィジェット設定。
		 * @param string $default  初期値。
		 * @param string $id_base  ウィジェットID。
		 */
		$title = apply_filters( 'kisaragi_widget_title', $title, $instance, $default, $this->id_base );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore -- theme-registered wrappers.
		}
	}
	public function update( $new_instance, $old_instance ) {
		$instance = array();
		foreach ( $new_instance as $key => $value ) {
			if ( in_array( $key, array( 'count', 'cat', 'ad_id', 'part_id' ), true ) ) {
				$instance[ $key ] = absint( $value );
			} elseif ( 'html' === $key ) {
				$instance[ $key ] = current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value );
			} elseif ( 'autoplay' === $key ) {
				$instance[ $key ] = $value ? 1 : 0;
			} elseif ( 'bio' === $key || 'text' === $key ) {
				$instance[ $key ] = sanitize_textarea_field( $value );
			} elseif ( false !== strpos( $key, 'url' ) || 'image' === $key ) {
				$instance[ $key ] = esc_url_raw( $value );
			} else {
				$instance[ $key ] = sanitize_text_field( $value );
			}
		}
		/**
		 * KISARAGIウィジェットの保存設定を変更する。
		 *
		 * @param array  $instance     保存する設定。
		 * @param array  $new_instance 入力設定。
		 * @param array  $old_instance 旧設定。
		 * @param string $id_base      ウィジェットID。
		 */
		return apply_filters( 'kisaragi_widget_instance', $instance, $new_instance, $old_instance, $this->id_base );
	}
}

class Kisaragi_Popular_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_popular', __( 'KISARAGI 人気記事', 'kisaragi' ), array( 'description' => __( '閲覧数順の人気記事を表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, __( '人気記事', 'kisaragi' ) );
		echo kisaragi_ranking_html( isset( $instance['count'] ) ? $instance['count'] : 5, isset( $instance['cat'] ) ? $instance['cat'] : 0, true, isset( $instance['design'] ) ? $instance['design'] : 'standard' ); // phpcs:ignore -- escaped in helper.
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ), __( '人気記事', 'kisaragi' ) );
		$this->field_number( $instance, 'count', __( '件数', 'kisaragi' ) );
		$this->field_category( $instance );
		$this->field_rank_design( $instance );
	}
}

class Kisaragi_Ranking_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_ranking', __( 'KISARAGI ランキング', 'kisaragi' ), array( 'description' => __( '順位付きの人気記事ランキングを表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, __( 'ランキング', 'kisaragi' ) );
		echo kisaragi_ranking_html( isset( $instance['count'] ) ? $instance['count'] : 5, isset( $instance['cat'] ) ? $instance['cat'] : 0, false, isset( $instance['design'] ) ? $instance['design'] : 'standard' ); // phpcs:ignore
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ), __( 'ランキング', 'kisaragi' ) );
		$this->field_number( $instance, 'count', __( '件数', 'kisaragi' ) );
		$this->field_category( $instance );
		$this->field_rank_design( $instance );
	}
}

class Kisaragi_Recent_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_recent', __( 'KISARAGI 新着記事', 'kisaragi' ), array( 'description' => __( '新着記事をサムネイル付きで表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		$query_args = array(
			'post_type'           => 'post',
			'posts_per_page'      => isset( $instance['count'] ) ? (int) $instance['count'] : 5,
			'cat'                 => isset( $instance['cat'] ) ? (int) $instance['cat'] : 0,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		/**
		 * 新着記事ウィジェットのクエリ引数を変更する。
		 *
		 * @param array $query_args WP_Query引数。
		 * @param array $instance   ウィジェット設定。
		 */
		$query = new WP_Query( apply_filters( 'kisaragi_recent_widget_query_args', $query_args, $instance ) );
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, __( '新着記事', 'kisaragi' ) );
		if ( $query->have_posts() ) {
			echo '<ol class="ksg-ranking">';
			while ( $query->have_posts() ) {
				$query->the_post();
				echo '<li><a class="ksg-ranking__thumb" href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . kisaragi_thumb_html( 'thumbnail' ) . '</a>'; // phpcs:ignore -- thumb helper escapes label.
				echo '<div><div class="ksg-ranking__title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></div>'
					. '<div class="ksg-ranking__meta">' . esc_html( get_the_date() ) . '</div></div></li>';
			}
			echo '</ol>';
			wp_reset_postdata();
		}
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ), __( '新着記事', 'kisaragi' ) );
		$this->field_number( $instance, 'count', __( '件数', 'kisaragi' ) );
		$this->field_category( $instance );
	}
}

class Kisaragi_Profile_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_profile', __( 'KISARAGI プロフィール', 'kisaragi' ), array( 'description' => __( '画像・名前・紹介文・SNSを表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, '' );
		echo '<div class="ksg-widget-profile">';
		if ( ! empty( $instance['image'] ) ) {
			echo '<img src="' . esc_url( $instance['image'] ) . '" alt="">';
		}
		if ( ! empty( $instance['name'] ) ) {
			echo '<div class="ksg-widget-profile__name">' . esc_html( $instance['name'] ) . '</div>';
		}
		if ( ! empty( $instance['bio'] ) ) {
			echo '<p class="ksg-widget-profile__bio">' . esc_html( $instance['bio'] ) . '</p>';
		}
		kisaragi_sns_links();
		echo '</div>';
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ) );
		$this->field_text( $instance, 'image', __( '画像URL', 'kisaragi' ) );
		$this->field_text( $instance, 'name', __( '名前', 'kisaragi' ) );
		$this->field_textarea( $instance, 'bio', __( '紹介文', 'kisaragi' ) );
		echo '<p>' . esc_html__( 'SNSリンクはカスタマイザー「SNSリンク」の設定が使われます。', 'kisaragi' ) . '</p>';
	}
}

class Kisaragi_Category_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_category', __( 'KISARAGI カテゴリー', 'kisaragi' ), array( 'description' => __( '記事数付きカテゴリー一覧を表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		$category_args = array( 'hide_empty' => true );
		/**
		 * カテゴリーウィジェットの取得引数を変更する。
		 *
		 * @param array $category_args get_categories引数。
		 * @param array $instance      ウィジェット設定。
		 */
		$terms = get_categories( apply_filters( 'kisaragi_category_widget_args', $category_args, $instance ) );
		if ( ! $terms ) {
			return; // 投稿のあるカテゴリーが無ければウィジェット自体を表示しない。
		}
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, __( 'カテゴリー', 'kisaragi' ) );
		echo '<ul>';
		foreach ( $terms as $term ) {
			echo '<li><a href="' . esc_url( get_category_link( $term->term_id ) ) . '">' . esc_html( $term->name ) . '</a><span class="ksg-count">(' . esc_html( $term->count ) . ')</span></li>';
		}
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ), __( 'カテゴリー', 'kisaragi' ) );
	}
}

class Kisaragi_CTA_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_cta', __( 'KISARAGI CTA', 'kisaragi' ), array( 'description' => __( 'ボタン付きの誘導ボックスを表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore
		echo '<div class="ksg-widget-cta">';
		if ( ! empty( $instance['title'] ) ) {
			echo '<div class="ksg-widget-cta__title">' . esc_html( $instance['title'] ) . '</div>';
		}
		if ( ! empty( $instance['text'] ) ) {
			echo '<p class="ksg-widget-cta__text">' . esc_html( $instance['text'] ) . '</p>';
		}
		if ( ! empty( $instance['btn_text'] ) ) {
			echo '<a class="ksg-btn ksg-btn--block" href="' . esc_url( isset( $instance['btn_url'] ) ? $instance['btn_url'] : '#' ) . '">' . esc_html( $instance['btn_text'] ) . '</a>';
		}
		echo '</div>';
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ) );
		$this->field_textarea( $instance, 'text', __( '説明文', 'kisaragi' ) );
		$this->field_text( $instance, 'btn_text', __( 'ボタンのテキスト', 'kisaragi' ) );
		$this->field_text( $instance, 'btn_url', __( 'ボタンのURL', 'kisaragi' ) );
	}
}

class Kisaragi_Ad_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_ad', __( 'KISARAGI 広告', 'kisaragi' ), array( 'description' => __( '広告コード（HTML）を表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, '' );
		if ( ! empty( $instance['html'] ) ) {
			echo '<div class="ksg-ad">' . $instance['html'] . '</div>'; // phpcs:ignore -- sanitized on save by capability.
		}
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ) );
		$this->field_textarea( $instance, 'html', __( '広告コード（HTML）', 'kisaragi' ) );
	}
}

class Kisaragi_SNS_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_sns', __( 'KISARAGI SNSフォロー', 'kisaragi' ), array( 'description' => __( 'SNSフォローアイコンを表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		if ( ! kisaragi_has_sns_links() ) {
			return; // URL未設定時はタイトル含め表示しない。
		}
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, __( 'フォローする', 'kisaragi' ) );
		kisaragi_sns_links();
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ), __( 'フォローする', 'kisaragi' ) );
		echo '<p>' . esc_html__( 'リンク先はカスタマイザー「SNSリンク」で設定します。', 'kisaragi' ) . '</p>';
	}
}

class Kisaragi_TOC_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_toc', __( 'KISARAGI 目次', 'kisaragi' ), array( 'description' => __( '記事ページで見出し（H2/H3）の目次を表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		if ( ! is_single() ) {
			return;
		}
		$content = get_post_field( 'post_content', get_queried_object_id() );
		$blocks  = parse_blocks( $content );
		$items   = '';
		$index   = 0;
		$walk    = function ( $blocks ) use ( &$walk, &$items, &$index ) {
			foreach ( $blocks as $block ) {
				if ( 'core/heading' === $block['blockName'] ) {
					$level = isset( $block['attrs']['level'] ) ? (int) $block['attrs']['level'] : 2;
					if ( 2 === $level || 3 === $level ) {
						$index++;
						$text   = wp_strip_all_tags( $block['innerHTML'] );
						$class  = ( 3 === $level ) ? ' class="ksg-toc__h3"' : '';
						$items .= '<li' . $class . '><a href="#ksg-heading-' . $index . '">' . esc_html( $text ) . '</a></li>';
					}
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'] );
				}
			}
		};
		$walk( $blocks );
		/**
		 * 目次ウィジェットを表示する最小見出し数を変更する。
		 *
		 * @param int   $min_headings 最小見出し数。
		 * @param array $instance     ウィジェット設定。
		 */
		if ( $index < max( 1, (int) apply_filters( 'kisaragi_toc_widget_min_headings', 2, $instance ) ) ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, __( '目次', 'kisaragi' ) );
		echo '<div class="ksg-toc" style="margin:0"><ol>' . $items . '</ol></div>'; // phpcs:ignore -- items escaped above.
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ), __( '目次', 'kisaragi' ) );
	}
}


class Kisaragi_Slider_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_slider', __( 'KISARAGI 記事スライダー', 'kisaragi' ), array( 'description' => __( '記事をスライダー形式で表示します。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, '' );
		echo kisaragi_render_post_slider( array( // phpcs:ignore -- escaped in render callback.
			'category'    => isset( $instance['cat'] ) ? (int) $instance['cat'] : 0,
			'count'       => isset( $instance['count'] ) ? (int) $instance['count'] : 6,
			'orderBy'     => 'date',
			'autoplay'    => ! isset( $instance['autoplay'] ) || ! empty( $instance['autoplay'] ),
			'interval'    => 5,
			'showArrows'  => true,
			'showDots'    => true,
			'showDate'    => true,
			'showCat'     => true,
			'showExcerpt' => false,
		) );
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ) );
		$this->field_number( $instance, 'count', __( '件数', 'kisaragi' ), 6 );
		$this->field_category( $instance );
		$this->field_checkbox( $instance, 'autoplay', __( '自動再生', 'kisaragi' ) );
	}
}

class Kisaragi_Ad_Tag_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_ad_tag', __( 'KISARAGI 広告タグ', 'kisaragi' ), array( 'description' => __( '登録済み広告タグを表示します（表示・クリック計測付き）。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		$html = kisaragi_render_ad( isset( $instance['ad_id'] ) ? $instance['ad_id'] : 0 );
		if ( '' === $html ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, '' );
		echo $html; // phpcs:ignore -- escaped in render helper.
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ) );
		$this->field_select_posts( $instance, 'ad_id', __( '広告タグ', 'kisaragi' ), 'ksg_ad' );
	}
}

class Kisaragi_Part_Widget extends Kisaragi_Widget_Base {
	public function __construct() {
		parent::__construct( 'ksg_part_widget', __( 'KISARAGI ブロックパーツ', 'kisaragi' ), array( 'description' => __( 'ブロックパーツを表示します。ABテストブロックを含むパーツも配置できます。', 'kisaragi' ) ) );
	}
	public function widget( $args, $instance ) {
		$html = kisaragi_render_part( isset( $instance['part_id'] ) ? $instance['part_id'] : 0 );
		if ( '' === $html ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore
		$this->widget_title( $args, $instance, '' );
		echo $html; // phpcs:ignore -- block content.
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $instance ) {
		$this->field_text( $instance, 'title', __( 'タイトル', 'kisaragi' ) );
		$this->field_select_posts( $instance, 'part_id', __( 'ブロックパーツ', 'kisaragi' ), 'ksg_part' );
	}
}
