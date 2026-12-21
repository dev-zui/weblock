<?php
/**
 * KISARAGI block patterns.
 * 専用ブロックは属性のみの動的ブロック形式で記述する（検証エラー防止）。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 属性のみのブロックコメントを生成する。$inner があれば囲み形式。 */
function kisaragi_pattern_block( $name, $attributes = array(), $inner = null ) {
	$json = $attributes ? ' ' . wp_json_encode( $attributes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '';
	if ( null === $inner ) {
		return '<!-- wp:' . $name . $json . ' /-->';
	}
	return '<!-- wp:' . $name . $json . ' -->' . $inner . '<!-- /wp:' . $name . ' -->';
}

/** FAQアコーディオン（faqSchema有効、質問／チェックアイコン付き）。$items は [質問, 回答] の配列。 */
function kisaragi_pattern_faq_accordion( $items ) {
	$inner = '';
	foreach ( $items as $i => $item ) {
		$inner .= kisaragi_pattern_block( 'kisaragi/accordion-item', array(
			'title'       => $item[0],
			'open'        => 0 === $i,
			'titleIcon'   => 'question',
			'contentIcon' => 'check',
		), kisaragi_pattern_p( $item[1] ) );
	}
	return kisaragi_pattern_block( 'kisaragi/accordion', array( 'faqSchema' => true ), $inner );
}

function kisaragi_pattern_section( $bg, $eyebrow, $heading, $inner ) {
	return kisaragi_pattern_block( 'kisaragi/section', array(
		'align'   => 'full',
		'bg'      => $bg,
		'pad'     => 'medium',
		'eyebrow' => $eyebrow,
		'heading' => $heading,
	), $inner );
}

function kisaragi_pattern_column( $inner ) {
	return '<!-- wp:column --><div class="wp-block-column">' . $inner . '</div><!-- /wp:column -->';
}

function kisaragi_pattern_columns( $columns ) {
	return '<!-- wp:columns --><div class="wp-block-columns">' . implode( '', $columns ) . '</div><!-- /wp:columns -->';
}

function kisaragi_pattern_group( $class, $inner ) {
	return '<!-- wp:group {"className":"' . $class . '"} --><div class="wp-block-group ' . $class . '">' . $inner . '</div><!-- /wp:group -->';
}

function kisaragi_pattern_p( $text, $class = '', $align = '' ) {
	$attrs   = array();
	$classes = array();
	if ( $class ) {
		$attrs['className'] = $class;
		$classes[]          = $class;
	}
	if ( $align ) {
		$attrs['align'] = $align;
		$classes[]      = 'has-text-align-' . $align;
	}
	$json = $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '';
	$cls  = $classes ? ' class="' . implode( ' ', $classes ) . '"' : '';
	return '<!-- wp:paragraph' . $json . ' --><p' . $cls . '>' . $text . '</p><!-- /wp:paragraph -->';
}

function kisaragi_pattern_h( $text, $level = 2, $align = '' ) {
	$attrs = array();
	if ( $align ) {
		$attrs['textAlign'] = $align;
	}
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	$json = $attrs ? ' ' . wp_json_encode( $attrs ) : '';
	$cls  = 'wp-block-heading' . ( $align ? ' has-text-align-' . $align : '' );
	return '<!-- wp:heading' . $json . ' --><h' . $level . ' class="' . $cls . '">' . $text . '</h' . $level . '><!-- /wp:heading -->';
}

function kisaragi_pattern_review( $name, $rating, $good, $bad ) {
	return kisaragi_pattern_block( 'kisaragi/review', array(
		'rating' => $rating,
		'btnUrl' => '#',
		'name'   => $name,
		'good'   => $good,
		'bad'    => $bad,
	) );
}

function kisaragi_register_patterns() {
	// 機能停止タブで停止中はカテゴリ含め登録しない（挿入済みパターンは通常ブロックとして残る）。
	if ( kisaragi_setting( 'stop_patterns' ) ) {
		return;
	}
	$category_label = __( 'KISARAGI', 'kisaragi' );
	/**
	 * ブロックパターンカテゴリーのラベルを変更する。
	 *
	 * @param string $category_label ラベル。
	 */
	register_block_pattern_category( 'kisaragi', array(
		'label' => apply_filters( 'kisaragi_pattern_category_label', $category_label ),
	) );

	$feature = function ( $num, $title, $text ) {
		return kisaragi_pattern_column( kisaragi_pattern_group( 'ksg-feature',
			kisaragi_pattern_p( $num, 'ksg-feature__num', 'center' )
			. kisaragi_pattern_h( $title, 3, 'center' )
			. kisaragi_pattern_p( $text, '', 'center' )
		) );
	};
	$service = function ( $title, $text ) {
		return kisaragi_pattern_column( kisaragi_pattern_h( $title, 3 ) . kisaragi_pattern_p( $text ) );
	};
	$price = function ( $name, $amount, $text, $featured = false ) {
		return kisaragi_pattern_column( kisaragi_pattern_group( 'ksg-price' . ( $featured ? ' is-featured' : '' ),
			kisaragi_pattern_h( $name, 3, 'center' )
			. kisaragi_pattern_p( $amount, 'ksg-price__amount', 'center' )
			. kisaragi_pattern_p( $text, '', 'center' )
		) );
	};
	$voice = function ( $stars, $text, $who ) {
		return kisaragi_pattern_column( kisaragi_pattern_group( 'ksg-voice',
			kisaragi_pattern_p( $stars, 'ksg-voice__stars' )
			. kisaragi_pattern_p( $text )
			. kisaragi_pattern_p( '<strong>' . $who . '</strong>' )
		) );
	};
	$table = function ( $head, $rows, $main_style = false ) {
		$html = $main_style
			? '<!-- wp:table {"className":"is-style-ksg-table-main"} --><figure class="wp-block-table is-style-ksg-table-main"><table>'
			: '<!-- wp:table --><figure class="wp-block-table"><table>';
		if ( $head ) {
			$html .= '<thead><tr>';
			foreach ( $head as $cell ) {
				$html .= '<th>' . $cell . '</th>';
			}
			$html .= '</tr></thead>';
		}
		$html .= '<tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr>';
			foreach ( $row as $i => $cell ) {
				$tag   = ( ! $head && 0 === $i ) ? 'th' : 'td';
				$html .= '<' . $tag . '>' . $cell . '</' . $tag . '>';
			}
			$html .= '</tr>';
		}
		return $html . '</tbody></table></figure><!-- /wp:table -->';
	};

	$patterns = array(
		'hero'          => array(
			'title'   => __( 'ヒーロー（画像なし）', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/hero', array(
				'align'     => 'full',
				'bgColor'   => '#111111',
				'overlay'   => 0,
				'height'    => 'medium',
				'textAlign' => 'center',
				'btn1Url'   => '#',
				'eyebrow'   => 'KISARAGI',
				'title'     => 'ブロックエディタで、自由に作る。',
				'sub'       => 'アフィリエイト・ブログ・コーポレートサイト対応のWordPressテーマです。',
				'btn1Text'  => '機能を見る',
			) ),
		),
		'hero-image'    => array(
			'title'   => __( 'ヒーロー（背景画像あり）', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/hero', array(
				'align'     => 'full',
				'overlay'   => 45,
				'height'    => 'large',
				'textAlign' => 'left',
				'btn1Url'   => '#',
				'btn2Url'   => '#',
				'eyebrow'   => 'WELCOME',
				'title'     => 'あなたのサイトを、もっと自由に。',
				'sub'       => '右側の設定から背景画像を選んでください。オーバーレイの濃さや高さも調整できます。',
				'btn1Text'  => 'はじめる',
				'btn2Text'  => '詳しく見る',
			) ),
		),
		'features'      => array(
			'title'   => __( '特徴3カラム', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'FEATURES', '選ばれる3つの理由',
				kisaragi_pattern_columns( array(
					$feature( '01', '圧倒的な自由度', 'トップページも記事も、ブロックエディタで思い通りに組み立てられます。' ),
					$feature( '02', '収益化に強い', 'レビュー・ランキング・CTAなど、アフィリエイト向けブロックを標準装備。' ),
					$feature( '03', 'シンプルで高速', '余計な装飾を排したデザインと、軽量なコードで表示も速く。' ),
				) )
			),
		),
		'service'       => array(
			'title'   => __( 'サービス紹介3カラム', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gray', 'SERVICE', 'サービス紹介',
				kisaragi_pattern_columns( array(
					$service( 'Webサイト制作', 'コーポレートサイトからブログまで、目的に合わせたサイトを構築します。' ),
					$service( '運用サポート', '更新・改善・アクセス解析まで、公開後の運用もお任せください。' ),
					$service( 'コンサルティング', '集客・収益化の課題を一緒に整理し、具体的な施策に落とし込みます。' ),
				) )
			),
		),
		'ranking'       => array(
			'title'   => __( 'ランキング（1〜3位）', 'kisaragi' ),
			'content' => kisaragi_pattern_h( 'おすすめランキング' )
				. kisaragi_pattern_h( '第1位', 3 )
				. kisaragi_pattern_review( 'サービスA', 5, '機能・価格・サポートのバランスが最も良く、初心者にもおすすめです。', '無料プランでは一部機能が制限されます。' )
				. kisaragi_pattern_h( '第2位', 3 )
				. kisaragi_pattern_review( 'サービスB', 4, '価格が安く、コスパ重視の方に最適です。', 'サポート対応が平日のみです。' )
				. kisaragi_pattern_h( '第3位', 3 )
				. kisaragi_pattern_review( 'サービスC', 4, '上級者向けの高度な機能が充実しています。', '初心者には少し難しく感じるかもしれません。' ),
		),
		'comparison'    => array(
			'title'   => __( '比較表', 'kisaragi' ),
			'content' => kisaragi_pattern_h( '比較表' )
				. $table(
					array( '項目', 'サービスA', 'サービスB', 'サービスC' ),
					array(
						array( '月額料金', '980円', '1,480円', '2,980円' ),
						array( '無料体験', '30日間', '14日間', 'なし' ),
						array( 'サポート', '24時間', '平日のみ', '平日のみ' ),
						array( '総合評価', '★★★★★', '★★★★☆', '★★★☆☆' ),
					),
					true
				),
		),
		'merit-demerit' => array(
			'title'   => __( 'メリット・デメリット', 'kisaragi' ),
			'content' => kisaragi_pattern_columns( array(
				kisaragi_pattern_column( kisaragi_pattern_block( 'kisaragi/box', array(
					'boxType' => 'point',
					'title'   => 'メリット',
					'body'    => '導入が簡単で、すぐに使い始められます。料金も手頃です。',
				) ) ),
				kisaragi_pattern_column( kisaragi_pattern_block( 'kisaragi/box', array(
					'boxType' => 'ng',
					'title'   => 'デメリット',
					'body'    => '高度なカスタマイズには制限があります。',
				) ) ),
			) ),
		),
		'pricing'       => array(
			'title'   => __( '料金表', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'PRICE', '料金プラン',
				kisaragi_pattern_columns( array(
					$price( 'ライト', '980円', 'まずは試したい方に' ),
					$price( 'スタンダード', '1,980円', '一番人気のプラン', true ),
					$price( 'プレミアム', '3,980円', '全機能を使いたい方に' ),
				) )
			),
		),
		'voice'         => array(
			'title'   => __( 'お客様の声', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gray', 'VOICE', 'お客様の声',
				kisaragi_pattern_columns( array(
					$voice( '★★★★★', '導入してから問い合わせが2倍になりました。サポートも丁寧で安心です。', '30代・会社経営' ),
					$voice( '★★★★★', '初心者でも迷わず使えました。デザインもシンプルで気に入っています。', '20代・ブロガー' ),
					$voice( '★★★★☆', 'コスパが良く、長く使えるサービスだと感じています。', '40代・フリーランス' ),
				) )
			),
		),
		'faq'           => array(
			'title'   => __( 'FAQセクション', 'kisaragi' ),
			'content' => kisaragi_pattern_h( 'よくある質問' )
				. kisaragi_pattern_faq_accordion( array(
					array( '無料で試せますか？', 'はい、30日間の無料体験をご用意しています。クレジットカードの登録も不要です。' ),
					array( '解約はいつでもできますか？', 'いつでも解約できます。違約金もありません。' ),
					array( 'サポート体制を教えてください。', 'メール・チャットで平日9時〜18時に対応しています。' ),
				) ),
		),
		'cta'           => array(
			'title'   => __( 'CTAセクション', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/cta', array(
				'color'   => 'dark',
				'btnUrl'  => '#',
				'title'   => 'まずは無料でお試しください',
				'body'    => '30日間の無料体験で、すべての機能をお使いいただけます。',
				'btnText' => '無料ではじめる',
			) ),
		),
		'profile'       => array(
			'title'   => __( 'プロフィール', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/profile', array(
				'name' => 'あなたの名前',
				'bio'  => 'プロフィール文をここに入力します。右側の設定から画像とSNSリンクを設定できます。',
			) ),
		),
		'company'       => array(
			'title'   => __( '会社概要（表）', 'kisaragi' ),
			'content' => kisaragi_pattern_h( '会社概要' )
				. $table( null, array(
					array( '会社名', '株式会社サンプル' ),
					array( '所在地', '〒000-0000 東京都千代田区1-1-1' ),
					array( '設立', '2020年4月' ),
					array( '代表者', '代表取締役 山田太郎' ),
					array( '事業内容', 'Webサイト制作・運用支援' ),
				) ),
		),
		'access'        => array(
			'title'   => __( 'アクセス', 'kisaragi' ),
			'content' => kisaragi_pattern_h( 'アクセス' )
				. kisaragi_pattern_p( '〒000-0000 東京都千代田区1-1-1 サンプルビル3F' )
				. kisaragi_pattern_p( 'JR「東京駅」から徒歩5分／営業時間：平日9:00〜18:00' )
				. kisaragi_pattern_block( 'kisaragi/box', array(
					'boxType' => 'info',
					'title'   => '地図について',
					'body'    => 'Googleマップの埋め込みコードを「カスタムHTML」ブロックで貼り付けてください。',
				) ),
		),
		'accordion-faq' => array(
			'title'   => __( 'アコーディオンFAQ', 'kisaragi' ),
			'content' => kisaragi_pattern_h( 'よくある質問' )
				. kisaragi_pattern_block( 'kisaragi/accordion', array(),
					kisaragi_pattern_block( 'kisaragi/accordion-item', array( 'title' => '無料で試せますか？', 'open' => true ),
						kisaragi_pattern_p( 'はい、30日間の無料体験をご用意しています。クレジットカードの登録も不要です。' ) )
					. kisaragi_pattern_block( 'kisaragi/accordion-item', array( 'title' => '解約はいつでもできますか？' ),
						kisaragi_pattern_p( 'いつでも解約できます。違約金もありません。' ) )
					. kisaragi_pattern_block( 'kisaragi/accordion-item', array( 'title' => 'サポート体制を教えてください。' ),
						kisaragi_pattern_p( 'メール・チャットで平日9時〜18時に対応しています。' ) )
				),
		),
		'tabs-compare'  => array(
			'title'   => __( 'タブ比較', 'kisaragi' ),
			'content' => kisaragi_pattern_h( 'プラン比較' )
				. kisaragi_pattern_block( 'kisaragi/tabs', array(),
					kisaragi_pattern_block( 'kisaragi/tab-item', array( 'label' => 'ライト' ),
						kisaragi_pattern_p( '月額980円。まずは試したい方向けの基本プランです。' ) )
					. kisaragi_pattern_block( 'kisaragi/tab-item', array( 'label' => 'スタンダード' ),
						kisaragi_pattern_p( '月額1,980円。一番人気のプランで、全機能が使えます。' ) )
					. kisaragi_pattern_block( 'kisaragi/tab-item', array( 'label' => 'プレミアム' ),
						kisaragi_pattern_p( '月額3,980円。優先サポート付きの最上位プランです。' ) )
				),
		),
		'banner-link'   => array(
			'title'   => __( 'バナーリンク', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/banner-link', array(
				'url'      => '#',
				'title'    => 'おすすめサービスはこちら',
				'body'     => '画像は右側の設定から選べます。タイトルと説明文を書き換えてお使いください。',
				'linkText' => '詳しく見る',
			) ),
		),
		'ab-cta'        => array(
			'title'   => __( 'ABテストCTA', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/ab-test', array( 'testId' => 'cta-ab', 'cookieDays' => 30 ),
				kisaragi_pattern_block( 'kisaragi/ab-item', array( 'label' => 'A', 'weight' => 1 ),
					kisaragi_pattern_block( 'kisaragi/cta', array( 'color' => 'light', 'btnUrl' => '#', 'title' => 'まずは無料でお試しください', 'body' => 'A案: 落ち着いた訴求です。', 'btnText' => '詳しく見る' ) ) )
				. kisaragi_pattern_block( 'kisaragi/ab-item', array( 'label' => 'B', 'weight' => 1 ),
					kisaragi_pattern_block( 'kisaragi/cta', array( 'color' => 'dark', 'btnUrl' => '#', 'title' => '今だけ無料キャンペーン中', 'body' => 'B案: 期間限定を強調した訴求です。', 'btnText' => '無料ではじめる' ) ) )
			),
		),
		'slider-top'    => array(
			'title'   => __( '記事スライダー付きトップ', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'PICK UP', 'おすすめ記事',
				kisaragi_pattern_block( 'kisaragi/post-slider', array( 'count' => 8, 'orderBy' => 'popular', 'autoplay' => true, 'interval' => 5 ) )
			),
		),
		'post-tabs'     => array(
			'title'   => __( 'タブ付き記事リスト', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gray', 'ARTICLES', '記事一覧',
				kisaragi_pattern_block( 'kisaragi/post-list', array( 'count' => 6, 'layout' => 'card', 'columns' => 3, 'tabMode' => true ) )
			),
		),
		'lp-sales'      => array(
			'title'   => __( 'LP: セールスLP', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/hero', array(
					'align' => 'full', 'bgColor' => '#111111', 'overlay' => 0, 'height' => 'large', 'textAlign' => 'center',
					'btn1Url' => '#apply', 'eyebrow' => 'LIMITED', 'title' => 'あなたの課題を、30日で解決する。',
					'sub' => 'まずは無料体験から。クレジットカードの登録は不要です。', 'btn1Text' => '無料ではじめる',
				) )
				. kisaragi_pattern_section( 'none', 'FEATURES', '選ばれる3つの理由',
					kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 3, 'columnsTablet' => 3, 'columnsMobile' => 1 ),
						kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ), kisaragi_pattern_h( '理由1: 簡単', 3, 'center' ) . kisaragi_pattern_p( '登録から利用開始まで5分。難しい設定はありません。', '', 'center' ) )
						. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ), kisaragi_pattern_h( '理由2: 安心', 3, 'center' ) . kisaragi_pattern_p( '30日間の返金保証付き。合わなければいつでも解約できます。', '', 'center' ) )
						. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ), kisaragi_pattern_h( '理由3: サポート', 3, 'center' ) . kisaragi_pattern_p( '専門スタッフがチャットで丁寧にサポートします。', '', 'center' ) )
					)
				)
				. kisaragi_pattern_section( 'gray', 'VOICE', 'お客様の声',
					kisaragi_pattern_columns( array(
						$voice( '★★★★★', '導入してから問い合わせが2倍になりました。', '30代・会社経営' ),
						$voice( '★★★★★', '初心者でも迷わず使えました。', '20代・ブロガー' ),
						$voice( '★★★★☆', 'コスパが良く、長く使えるサービスです。', '40代・フリーランス' ),
					) )
				)
				. kisaragi_pattern_h( 'よくある質問' )
				. kisaragi_pattern_faq_accordion( array(
					array( '無料で試せますか？', 'はい、30日間の無料体験をご用意しています。' ),
					array( '解約はいつでもできますか？', 'いつでも解約できます。違約金もありません。' ),
				) )
				. kisaragi_pattern_block( 'kisaragi/cta', array(
					'color' => 'dark', 'btnUrl' => '#apply', 'title' => 'まずは無料でお試しください',
					'body' => '30日間の無料体験で、すべての機能をお使いいただけます。', 'btnText' => '無料ではじめる',
				) ),
		),
		'lp-apply'      => array(
			'title'   => __( 'LP: 申込LP', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/hero', array(
					'align' => 'full', 'bgColor' => '#111111', 'overlay' => 0, 'height' => 'medium', 'textAlign' => 'center',
					'btn1Url' => '#form', 'eyebrow' => 'APPLY', 'title' => '無料相談のお申し込み',
					'sub' => '入力は1分で完了します。担当者より2営業日以内にご連絡します。', 'btn1Text' => '申し込む',
				) )
				. kisaragi_pattern_h( 'お申し込みの流れ' )
				. kisaragi_pattern_block( 'kisaragi/step', array( 'number' => '1', 'title' => 'フォーム入力', 'body' => '下記のフォームに必要事項を入力してください。' ) )
				. kisaragi_pattern_block( 'kisaragi/step', array( 'number' => '2', 'title' => '担当者から連絡', 'body' => '2営業日以内に、担当者よりメールまたはお電話でご連絡します。' ) )
				. kisaragi_pattern_block( 'kisaragi/step', array( 'number' => '3', 'title' => '無料相談', 'body' => 'オンラインまたは対面で、課題を一緒に整理します。' ) )
				. kisaragi_pattern_block( 'kisaragi/box', array(
					'boxType' => 'info', 'title' => '申込フォームについて',
					'body' => 'ここに、お好みのフォームプラグイン（Contact Form 7など）のショートコードを貼り付けてください。このLPはページテンプレート「LP（ヘッダー・フッターなし）」で使うのがおすすめです。',
				) )
				. kisaragi_pattern_block( 'kisaragi/cta', array(
					'color' => 'light', 'btnUrl' => '#form', 'title' => 'まずはお気軽にご相談ください',
					'body' => '相談だけでも大歓迎です。しつこい営業はいたしません。', 'btnText' => '無料相談を申し込む',
				) ),
		),
		'lp-webinar'    => array(
			'title'   => __( 'LP: ウェビナーLP', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/hero', array(
					'align' => 'full', 'bgColor' => '#111111', 'overlay' => 0, 'height' => 'medium', 'textAlign' => 'center',
					'btn1Url' => '#entry', 'eyebrow' => 'WEBINAR', 'title' => '無料ウェビナー開催',
					'sub' => '開催日時・参加方法は下記をご確認ください。アーカイブ配信もあります。', 'btn1Text' => '参加を申し込む',
				) )
				. kisaragi_pattern_section( 'none', 'CONTENTS', 'ウェビナー内容',
					kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 2, 'columnsTablet' => 2, 'columnsMobile' => 1, 'ratio' => '2-1' ),
						kisaragi_pattern_block( 'kisaragi/rich-column', array(),
							kisaragi_pattern_h( 'こんな方におすすめ', 3 )
							. kisaragi_pattern_p( '・これから始める方<br>・成果が伸び悩んでいる方<br>・効率化のヒントが欲しい方' )
							. kisaragi_pattern_h( 'プログラム', 3 )
							. kisaragi_pattern_p( '1. 基礎と全体像（20分）<br>2. 実践事例の紹介（20分）<br>3. 質疑応答（10分）' )
						)
						. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ),
							kisaragi_pattern_h( '開催概要', 3 )
							. kisaragi_pattern_p( '日時: 〇月〇日（〇）14:00〜15:00<br>形式: オンライン（Zoom）<br>参加費: 無料<br>定員: 100名' )
						)
					)
				)
				. kisaragi_pattern_h( '登壇者' )
				. kisaragi_pattern_block( 'kisaragi/profile', array(
					'name' => '登壇者の名前',
					'bio' => '登壇者のプロフィールをここに入力します。右側の設定から画像とSNSリンクを設定できます。',
				) )
				. kisaragi_pattern_block( 'kisaragi/cta', array(
					'color' => 'dark', 'btnUrl' => '#entry', 'title' => '参加申し込みはこちら',
					'body' => '申し込み後に参加URLをメールでお送りします。', 'btnText' => '無料で申し込む',
				) ),
		),
		'corp-company'  => array(
			'title'   => __( 'コーポレート: 会社概要', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'COMPANY', '会社概要',
				$table( null, array(
					array( '会社名', '株式会社サンプル' ),
					array( '所在地', '〒000-0000 東京都千代田区1-1-1 サンプルビル3F' ),
					array( '設立', '2020年4月1日' ),
					array( '代表者', '代表取締役 山田太郎' ),
					array( '資本金', '1,000万円' ),
					array( '事業内容', 'Webサイト制作・運用支援／オウンドメディア構築' ),
					array( '電話番号', '03-0000-0000（平日9:00〜18:00）' ),
				) )
				. kisaragi_pattern_p( 'アクセス: JR「東京駅」から徒歩5分。お越しの際は事前にご連絡ください。' )
			),
		),
		'corp-service'  => array(
			'title'   => __( 'コーポレート: 事業・サービス紹介', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gray', 'SERVICE', '事業・サービス紹介',
				kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 3, 'columnsTablet' => 3, 'columnsMobile' => 1 ),
					kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#ffffff' ),
						kisaragi_pattern_p( '01', 'ksg-feature__num' )
						. kisaragi_pattern_h( 'Webサイト制作', 3 )
						. kisaragi_pattern_p( 'コーポレートサイトからオウンドメディアまで、目的と運用体制に合わせたサイトを構築します。' )
					)
					. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#ffffff' ),
						kisaragi_pattern_p( '02', 'ksg-feature__num' )
						. kisaragi_pattern_h( 'コンテンツ運用支援', 3 )
						. kisaragi_pattern_p( '記事企画・制作・改善まで、オウンドメディアの運用を伴走支援します。' )
					)
					. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#ffffff' ),
						kisaragi_pattern_p( '03', 'ksg-feature__num' )
						. kisaragi_pattern_h( '集客コンサルティング', 3 )
						. kisaragi_pattern_p( 'アクセス解析をもとに、問い合わせ・採用につながる改善施策を提案します。' )
					)
				)
			),
		),
		'corp-message'  => array(
			'title'   => __( 'コーポレート: 代表挨拶', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'MESSAGE', '代表挨拶',
				kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 2, 'columnsTablet' => 2, 'columnsMobile' => 1, 'ratio' => '1-2' ),
					kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ),
						kisaragi_pattern_h( '代表写真', 3, 'center' )
						. kisaragi_pattern_p( 'ここに代表者の写真を画像ブロックで挿入してください。', '', 'center' )
						. kisaragi_pattern_p( '<strong>代表取締役 山田太郎</strong>', '', 'center' )
					)
					. kisaragi_pattern_block( 'kisaragi/rich-column', array(),
						kisaragi_pattern_h( '「伝わる」発信で、企業の価値を届ける。', 3 )
						. kisaragi_pattern_p( '私たちは、企業が自らの言葉で価値を伝えるための発信基盤づくりを支援しています。オウンドメディアは、採用・営業・ブランディングのすべてに効く資産です。' )
						. kisaragi_pattern_p( 'この文章はサンプルです。創業の想いや、これから目指す姿を、代表者自身の言葉で書き換えてください。' )
					)
				)
			),
		),
		'corp-case'     => array(
			'title'   => __( 'コーポレート: 事例・実績紹介', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'CASE', '事例・実績紹介',
				kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 3, 'columnsTablet' => 3, 'columnsMobile' => 1 ),
					kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ),
						kisaragi_pattern_p( '製造業 A社様', 'ksg-feature__num' )
						. kisaragi_pattern_h( '問い合わせ数が3倍に', 3 )
						. kisaragi_pattern_p( 'オウンドメディアの立ち上げから記事運用まで支援し、半年で月間問い合わせ数が3倍になりました。' )
					)
					. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ),
						kisaragi_pattern_p( 'IT企業 B社様', 'ksg-feature__num' )
						. kisaragi_pattern_h( '採用応募が月10件超に', 3 )
						. kisaragi_pattern_p( '社員インタビュー記事を軸にした発信で、エンジニア採用の応募数が安定して増えています。' )
					)
					. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ),
						kisaragi_pattern_p( '小売業 C社様', 'ksg-feature__num' )
						. kisaragi_pattern_h( '検索流入が2.5倍に', 3 )
						. kisaragi_pattern_p( '既存記事のリライトと内部リンク改善により、検索経由の流入が2.5倍になりました。' )
					)
				)
			),
		),
		'corp-recruit'  => array(
			'title'   => __( 'コーポレート: 採用情報CTA', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gray', 'RECRUIT', '採用情報',
				kisaragi_pattern_p( '私たちと一緒に、企業の発信を変えていく仲間を募集しています。募集職種・応募方法は採用ページをご覧ください。', '', 'center' )
				. kisaragi_pattern_block( 'kisaragi/cta', array(
					'color' => 'dark', 'btnUrl' => '#', 'title' => '一緒に働きませんか？',
					'body' => 'まずはカジュアル面談から。仕事内容や働き方について、気軽にお話ししましょう。',
					'btnText' => '採用情報を見る',
				) )
			),
		),
		'corp-contact'  => array(
			'title'   => __( 'コーポレート: お問い合わせ誘導', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'CONTACT', 'お問い合わせ',
				kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 2, 'columnsTablet' => 2, 'columnsMobile' => 1 ),
					kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ),
						kisaragi_pattern_h( 'お電話でのお問い合わせ', 3, 'center' )
						. kisaragi_pattern_p( '<strong>03-0000-0000</strong>', '', 'center' )
						. kisaragi_pattern_p( '受付時間: 平日9:00〜18:00', '', 'center' )
					)
					. kisaragi_pattern_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ),
						kisaragi_pattern_h( 'フォームでのお問い合わせ', 3, 'center' )
						. kisaragi_pattern_p( '24時間受付中。通常2営業日以内に返信いたします。', '', 'center' )
					)
				)
				. kisaragi_pattern_block( 'kisaragi/cta', array(
					'color' => 'light', 'btnUrl' => '#', 'title' => 'まずはお気軽にご相談ください',
					'body' => 'ご相談・お見積もりは無料です。', 'btnText' => 'お問い合わせフォームへ',
				) )
			),
		),
		'lp-problem'    => array(
			'title'   => __( 'LP: 悩みチェックリスト→解決', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gradient', 'PROBLEM', 'こんなお悩みありませんか？',
					kisaragi_pattern_block( 'kisaragi/check-list', array(
						'title'   => 'ひとつでも当てはまったら、見直しのサインです',
						'style'   => 'cross',
						'columns' => 2,
						'items'   => "サイトを作ったのに問い合わせが増えない\n更新のたびに業者へ依頼していて時間がかかる\nスマホで見るとデザインが崩れている\n何から改善すればいいか分からない",
					) )
				)
				. kisaragi_pattern_block( 'kisaragi/media-text', array(
					'align'   => 'full',
					'bg'      => 'dark',
					'frame'   => 'browser',
					'eyebrow' => 'SOLUTION',
					'title'   => 'ブロックを組み立てるだけで、伝わるサイトに。',
					'body'    => '専用ブロックとパターンを使えば、専門知識がなくても見栄えの良いページを自分で更新できます。まずは無料でお試しください。',
					'btnText' => '無料ではじめる',
					'btnUrl'  => '#apply',
				) ),
		),
		'lp-pricing'    => array(
			'title'   => __( 'LP: 料金表（3プラン）', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'PRICE', '料金プラン',
				kisaragi_pattern_block( 'kisaragi/pricing', array( 'columns' => 3 ),
					kisaragi_pattern_block( 'kisaragi/pricing-item', array(
						'name' => 'ライト', 'price' => '980円', 'period' => '/月',
						'features' => "基本機能\nメールサポート\n1サイトまで",
						'btnText' => 'ライトで申し込む', 'btnUrl' => '#apply',
					) )
					. kisaragi_pattern_block( 'kisaragi/pricing-item', array(
						'name' => 'スタンダード', 'price' => '1,980円', 'period' => '/月',
						'features' => "全機能\n優先サポート\n無料アップデート\n3サイトまで",
						'btnText' => 'スタンダードで申し込む', 'btnUrl' => '#apply',
						'highlight' => true, 'badge' => 'おすすめ',
					) )
					. kisaragi_pattern_block( 'kisaragi/pricing-item', array(
						'name' => 'プレミアム', 'price' => '3,980円', 'period' => '/月',
						'features' => "全機能\n専任サポート\nカスタマイズ相談\nサイト数無制限",
						'btnText' => 'プレミアムで申し込む', 'btnUrl' => '#apply',
					) )
				)
			),
		),
		'lp-voice'      => array(
			'title'   => __( 'LP: お客様の声（カード）', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gray', 'VOICE', 'お客様の声',
				kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 3, 'columnsTablet' => 3, 'columnsMobile' => 1 ),
					kisaragi_pattern_block( 'kisaragi/rich-column', array(),
						kisaragi_pattern_block( 'kisaragi/voice', array(
							'rating' => 5, 'name' => '田中 美咲さん', 'role' => '30代・会社経営',
							'quote'  => '導入してから問い合わせが2倍になりました。サポートも丁寧で、安心して任せられます。',
						) ) )
					. kisaragi_pattern_block( 'kisaragi/rich-column', array(),
						kisaragi_pattern_block( 'kisaragi/voice', array(
							'rating' => 5, 'name' => '佐藤 健さん', 'role' => '20代・ブロガー',
							'quote'  => '初心者でも迷わず使えました。デザインもシンプルで、記事を書くのが楽しくなります。',
						) ) )
					. kisaragi_pattern_block( 'kisaragi/rich-column', array(),
						kisaragi_pattern_block( 'kisaragi/voice', array(
							'rating' => 4, 'name' => '鈴木 隆さん', 'role' => '40代・フリーランス',
							'quote'  => 'コスパが良く、長く使えるサービスだと感じています。更新も自分でできるのが助かります。',
						) ) )
				)
			),
		),
		'lp-stats'      => array(
			'title'   => __( 'LP: 数字で見る実績', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'dark', 'NUMBERS', '数字で見る実績',
				kisaragi_pattern_block( 'kisaragi/stats', array( 'columns' => 4 ),
					kisaragi_pattern_block( 'kisaragi/stat-item', array( 'value' => '98', 'unit' => '%', 'label' => '顧客満足度' ) )
					. kisaragi_pattern_block( 'kisaragi/stat-item', array( 'value' => '1,200', 'unit' => '社', 'label' => '導入実績' ) )
					. kisaragi_pattern_block( 'kisaragi/stat-item', array( 'value' => '24', 'unit' => '時間', 'label' => 'サポート対応' ) )
					. kisaragi_pattern_block( 'kisaragi/stat-item', array( 'value' => '30', 'unit' => '日', 'label' => '無料体験期間' ) )
				)
			),
		),
		'lp-flow'       => array(
			'title'   => __( 'LP: 導入の流れ', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'FLOW', '導入の流れ',
				kisaragi_pattern_block( 'kisaragi/timeline', array(),
					kisaragi_pattern_block( 'kisaragi/timeline-item', array(
						'date' => 'STEP 1', 'title' => '無料で申し込む',
						'body' => 'フォームからお申し込みください。クレジットカードの登録は不要です。',
					) )
					. kisaragi_pattern_block( 'kisaragi/timeline-item', array(
						'date' => 'STEP 2', 'title' => '初期設定をする',
						'body' => '案内メールに沿って設定するだけ。分からない点はチャットで相談できます。',
					) )
					. kisaragi_pattern_block( 'kisaragi/timeline-item', array(
						'date' => 'STEP 3', 'title' => '運用を開始する',
						'body' => '最短で当日から利用開始。成果レポートで改善点も確認できます。',
					) )
				)
			),
		),
		'food-menu'     => array(
			'title'   => __( '飲食店: メニュー一覧', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'MENU', 'おすすめメニュー',
				kisaragi_pattern_block( 'kisaragi/menu-list', array( 'columns' => 2 ),
					kisaragi_pattern_block( 'kisaragi/menu-item', array(
						'name' => '特製ビーフシチュー', 'price' => '1,680円', 'badge' => '人気No.1',
						'body' => '赤ワインでじっくり煮込んだ、開店以来の看板メニューです。',
					) )
					. kisaragi_pattern_block( 'kisaragi/menu-item', array(
						'name' => '季節野菜のグリル', 'price' => '980円',
						'body' => '旬の野菜を岩塩とオリーブオイルでシンプルに焼き上げました。',
					) )
					. kisaragi_pattern_block( 'kisaragi/menu-item', array(
						'name' => '自家製パスタ', 'price' => '1,280円',
						'body' => '毎朝仕込む生パスタに、季節のソースを合わせます。',
					) )
					. kisaragi_pattern_block( 'kisaragi/menu-item', array(
						'name' => '本日のデザート', 'price' => '580円',
						'body' => '内容は日替わりです。スタッフにお気軽にお尋ねください。',
					) )
				)
			),
		),
		'food-access'   => array(
			'title'   => __( '飲食店: 店舗情報＋アクセス', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/media-text', array(
					'align'   => 'full',
					'bg'      => 'gray',
					'frame'   => 'shadow',
					'eyebrow' => 'ACCESS',
					'title'   => '店舗情報・アクセス',
					'body'    => '駅から徒歩5分。落ち着いた店内で、ゆっくりとお食事をお楽しみいただけます。ご予約はお電話またはWebからどうぞ。',
					'btnText' => 'Webで予約する',
					'btnUrl'  => '#reserve',
				) )
				. $table( null, array(
					array( '店名', 'サンプル食堂' ),
					array( '住所', '〒000-0000 東京都千代田区1-1-1' ),
					array( '営業時間', '11:30〜14:30 / 17:30〜22:00（定休日: 月曜）' ),
					array( '電話番号', '03-0000-0000' ),
					array( 'アクセス', 'JR「東京駅」から徒歩5分' ),
				) ),
		),
		'case-cards'    => array(
			'title'   => __( '公式・事例: デモ／事例カードグリッド', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'gradient', 'DEMO & CASE', 'デモサイト・導入事例',
				kisaragi_pattern_block( 'kisaragi/rich-columns', array( 'columnsPc' => 3, 'columnsTablet' => 3, 'columnsMobile' => 1 ),
					kisaragi_pattern_block( 'kisaragi/rich-column', array(),
						kisaragi_pattern_block( 'kisaragi/card-link', array(
							'badge' => 'DEMO 01', 'title' => 'ブログ・アフィリエイト',
							'body'  => 'ランキングやレビューで収益化しやすい、ブログ向けの構成です。',
							'url'   => '#', 'linkText' => 'デモを見る',
						) ) )
					. kisaragi_pattern_block( 'kisaragi/rich-column', array(),
						kisaragi_pattern_block( 'kisaragi/card-link', array(
							'badge' => 'DEMO 02', 'title' => 'コーポレートサイト',
							'body'  => '会社概要・事業紹介・採用まで、企業サイトに必要なページを一式用意。',
							'url'   => '#', 'linkText' => 'デモを見る',
						) ) )
					. kisaragi_pattern_block( 'kisaragi/rich-column', array(),
						kisaragi_pattern_block( 'kisaragi/card-link', array(
							'badge' => 'DEMO 03', 'title' => 'オウンドメディア',
							'body'  => '記事一覧とランキングで読み物を届ける、メディア向けの構成です。',
							'url'   => '#', 'linkText' => 'デモを見る',
						) ) )
				)
			),
		),
		'fv-article-hero' => array(
			'title'   => __( 'FV：注目記事ヒーロー', 'kisaragi' ),
			'content' => kisaragi_pattern_block( 'kisaragi/hero', array(
				'align'          => 'full',
				'source'         => 'latest',
				'height'         => 'large',
				'textAlign'      => 'left',
				'overlay'        => 90,
				'showCategory'   => true,
				'showDate'       => true,
				'showExcerpt'    => true,
				'articleBtnText' => '記事を読む',
			) ),
		),
		'blog-top'      => array(
			'title'   => __( 'ブログトップ（新着＋人気）', 'kisaragi' ),
			'content' => kisaragi_pattern_section( 'none', 'NEW', '新着記事',
					kisaragi_pattern_block( 'kisaragi/post-list', array( 'count' => 6, 'layout' => 'card', 'columns' => 3, 'orderBy' => 'date' ) )
				)
				. kisaragi_pattern_section( 'gray', 'POPULAR', '人気記事',
					kisaragi_pattern_block( 'kisaragi/post-list', array( 'count' => 6, 'layout' => 'card', 'columns' => 3, 'orderBy' => 'popular', 'showViews' => true, 'rankDesign' => 'podium' ) )
				),
		),
	);

	/**
	 * 登録するブロックパターン一覧を変更する（追加・削除・内容変更）。
	 *
	 * @param array $patterns slug => array( 'title' => 名前, 'content' => ブロックHTML )。
	 */
	$patterns = apply_filters( 'kisaragi_patterns', $patterns );
	foreach ( $patterns as $slug => $pattern ) {
		register_block_pattern( 'kisaragi/' . $slug, array(
			'title'      => $pattern['title'],
			'categories' => array( 'kisaragi' ),
			'content'    => $pattern['content'],
		) );
	}
}
add_action( 'init', 'kisaragi_register_patterns' );
