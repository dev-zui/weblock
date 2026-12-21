<?php
/**
 * KISARAGI demo content importer.
 *
 * ブロックだけで構築したトップページ、サンプル記事、固定ページ、メニュー、
 * ウィジェット、カスタマイザー初期値を一括作成する。再実行時は既知のデモ
 * スラッグの本文を最新形式に更新する（v1.0.0形式コンテンツの移行用）。
 * それ以外の通常コンテンツには触らない。
 *
 * @package KISARAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Block markup builders（動的ブロックのため属性のみの形式で生成する）
 * ---------------------------------------------------------------------- */
function kisaragi_demo_block( $name, $attributes = array(), $inner = null ) {
	$json = $attributes ? ' ' . wp_json_encode( $attributes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '';
	if ( null === $inner ) {
		return '<!-- wp:' . $name . $json . ' /-->';
	}
	return '<!-- wp:' . $name . $json . ' -->' . ( is_array( $inner ) ? implode( "\n\n", $inner ) : $inner ) . '<!-- /wp:' . $name . ' -->';
}
function kisaragi_demo_p( $text ) {
	return '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->';
}
function kisaragi_demo_h( $text, $level = 2 ) {
	return '<!-- wp:heading {"level":' . $level . '} --><h' . $level . ' class="wp-block-heading">' . $text . '</h' . $level . '><!-- /wp:heading -->';
}
function kisaragi_demo_box( $type, $title, $body ) {
	return kisaragi_demo_block( 'kisaragi/box', array( 'boxType' => $type, 'title' => $title, 'body' => $body ) );
}
function kisaragi_demo_cta( $color, $title, $text, $btn, $url, $track_id = '' ) {
	$attributes = array(
		'color'   => $color,
		'title'   => $title,
		'body'    => $text,
		'btnText' => $btn,
		'btnUrl'  => $url,
	);
	if ( '' !== $track_id ) {
		$attributes['trackId'] = $track_id;
	}
	return kisaragi_demo_block( 'kisaragi/cta', $attributes );
}
function kisaragi_demo_review( $name, $rating, $good, $bad, $btn = '公式サイトを見る' ) {
	return kisaragi_demo_block( 'kisaragi/review', array(
		'rating'  => $rating,
		'btnUrl'  => '#',
		'name'    => $name,
		'good'    => $good,
		'bad'     => $bad,
		'btnText' => $btn,
	) );
}
function kisaragi_demo_faq( $q, $a ) {
	return kisaragi_demo_block( 'kisaragi/accordion', array( 'faqSchema' => true ), array(
		kisaragi_demo_block( 'kisaragi/accordion-item', array( 'title' => $q, 'titleIcon' => 'question', 'contentIcon' => 'check' ), array( kisaragi_demo_p( $a ) ) ),
	) );
}
function kisaragi_demo_step( $num, $title, $body ) {
	return kisaragi_demo_block( 'kisaragi/step', array( 'number' => (string) $num, 'title' => $title, 'body' => $body ) );
}
function kisaragi_demo_balloon( $side, $name, $body ) {
	return kisaragi_demo_block( 'kisaragi/balloon', array( 'side' => $side, 'name' => $name, 'body' => $body ) );
}
function kisaragi_demo_section( $bg, $eyebrow, $heading, $inner_blocks ) {
	return kisaragi_demo_block( 'kisaragi/section', array(
		'align'   => 'full',
		'bg'      => $bg,
		'pad'     => 'medium',
		'eyebrow' => $eyebrow,
		'heading' => $heading,
	), $inner_blocks );
}
function kisaragi_demo_table( $head, $rows ) {
	$html = '<!-- wp:table {"className":"is-style-ksg-table-main"} --><figure class="wp-block-table is-style-ksg-table-main"><table><thead><tr>';
	foreach ( $head as $cell ) {
		$html .= '<th>' . $cell . '</th>';
	}
	$html .= '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$html .= '<tr>';
		foreach ( $row as $cell ) {
			$html .= '<td>' . $cell . '</td>';
		}
		$html .= '</tr>';
	}
	$html .= '</tbody></table></figure><!-- /wp:table -->';
	return $html;
}

/* -------------------------------------------------------------------------
 * Sample posts
 * ---------------------------------------------------------------------- */
function kisaragi_demo_posts() {
	return array(
		array(
			'slug'  => 'demo-ranking',
			'cat'   => 'おすすめ商品',
			'title' => '【2026年版】ブログ収益化におすすめのサービス3選｜徹底比較ランキング',
			'views' => 1280,
			'sticky' => true,
			'content' => array(
				kisaragi_demo_p( 'ブログで収益化を目指すなら、使うサービスの選び方が成果を大きく左右します。この記事では、実際に使って良かったサービスを3つ厳選し、料金・機能・サポートの観点から徹底比較しました。' ),
				kisaragi_demo_box( 'point', 'この記事で分かること', 'おすすめサービス3選の特徴と、あなたに合った選び方が分かります。結論を急ぐ方は、まず第1位をチェックしてください。' ),
				kisaragi_demo_h( 'おすすめランキング' ),
				kisaragi_demo_h( '第1位：サービスA', 3 ),
				kisaragi_demo_review( 'サービスA', 5, '機能・価格・サポートのバランスが最も良く、初心者から上級者まで幅広くおすすめできます。無料体験も30日間と長めです。', '無料プランでは一部機能が制限されます。本格運用には有料プランがおすすめです。' ),
				kisaragi_demo_h( '第2位：サービスB', 3 ),
				kisaragi_demo_review( 'サービスB', 4, '月額料金が安く、コストを抑えて始めたい方に最適です。管理画面もシンプルで迷いません。', 'サポート対応が平日のみのため、週末に困ったときは少し待ち時間があります。' ),
				kisaragi_demo_h( '第3位：サービスC', 3 ),
				kisaragi_demo_review( 'サービスC', 4, '上級者向けの高度な機能が充実しており、細かいカスタマイズが可能です。', '機能が多い分、初心者には少し難しく感じるかもしれません。' ),
				kisaragi_demo_h( '3サービスの比較表' ),
				kisaragi_demo_table(
					array( '項目', 'サービスA', 'サービスB', 'サービスC' ),
					array(
						array( '月額料金', '980円', '680円', '1,980円' ),
						array( '無料体験', '30日間', '14日間', 'なし' ),
						array( 'サポート', '24時間', '平日のみ', '平日のみ' ),
						array( '総合評価', '★★★★★', '★★★★☆', '★★★★☆' ),
					)
				),
				kisaragi_demo_h( 'よくある質問' ),
				kisaragi_demo_faq( '初心者にはどれがおすすめですか？', '迷ったら第1位のサービスAがおすすめです。無料体験が長く、サポートも手厚いため、つまずいてもすぐに解決できます。' ),
				kisaragi_demo_faq( '途中で乗り換えることはできますか？', 'はい、データの移行サポートがあるサービスを選べば、乗り換えもスムーズです。まずは無料体験から始めてみてください。' ),
				kisaragi_demo_cta( 'dark', 'まずは無料体験から', '30日間の無料体験で、すべての機能をお試しいただけます。', '無料ではじめる', '#' ),
			),
		),
		array(
			'slug'  => 'demo-review',
			'cat'   => '比較・レビュー',
			'title' => 'サービスAを半年使った本音レビュー｜メリット・デメリットを正直に公開',
			'views' => 940,
			'content' => array(
				kisaragi_demo_p( 'サービスAを使い始めて半年が経ちました。良いところも、気になるところも、正直にレビューします。導入を検討している方の参考になれば嬉しいです。' ),
				kisaragi_demo_review( 'サービスA', 5, '表示速度が速く、管理画面も直感的。サポートの返信も早くて安心感があります。', '料金プランの種類が多く、最初はどれを選べばいいか迷いました。' ),
				kisaragi_demo_h( 'メリット' ),
				kisaragi_demo_p( '一番のメリットは、やはり使いやすさです。専門知識がなくても、ブロックエディタで直感的にページを作れます。表示速度も速く、読者の離脱が減りました。' ),
				kisaragi_demo_box( 'info', '実際の数値', '導入前と比べて、ページの表示速度は約1.8倍、記事の平均滞在時間は約25%改善しました。' ),
				kisaragi_demo_h( 'デメリット' ),
				kisaragi_demo_p( 'デメリットは、高度なカスタマイズをしようとすると少し学習コストがかかる点です。ただし、通常のブログ運営であれば困ることはありませんでした。' ),
				kisaragi_demo_balloon( 'left', '編集部', '半年使ってみて、結局どうだった？' ),
				kisaragi_demo_balloon( 'right', '筆者', '結論、乗り換えて正解でした。特にサポートの速さは他と比べても頭一つ抜けています。' ),
				kisaragi_demo_h( 'まとめ' ),
				kisaragi_demo_p( 'サービスAは、ブログ運営を本気で考えている方に自信を持っておすすめできるサービスです。まずは無料体験で触ってみてください。' ),
			),
		),
		array(
			'slug'  => 'demo-howto',
			'cat'   => 'ノウハウ',
			'title' => 'ブログ初心者が月1万円を稼ぐまでのロードマップ【完全ガイド】',
			'views' => 760,
			'content' => array(
				kisaragi_demo_p( '「ブログで月1万円稼ぎたい」——多くの初心者が最初に目指す目標です。この記事では、ゼロから月1万円を達成するまでの具体的なステップを解説します。' ),
				kisaragi_demo_h( '月1万円までの5ステップ' ),
				kisaragi_demo_step( '1', 'ジャンルを決める', '自分が詳しい分野、または興味を持って続けられる分野を選びましょう。収益化しやすいジャンルかどうかも重要です。' ),
				kisaragi_demo_step( '2', 'サイトを開設する', 'WordPressでサイトを開設し、テーマを設定します。KISARAGIなら、ブロックエディタでトップページまで自由に作れます。' ),
				kisaragi_demo_step( '3', '記事を30本書く', 'まずは読者の悩みを解決する記事を30本。質も大事ですが、最初は量をこなして型を身につけることが近道です。' ),
				kisaragi_demo_step( '4', '収益化の仕組みを作る', 'アフィリエイトリンクやCTAを記事に設置します。レビューブロックやランキングパターンを使うと、見栄え良く配置できます。' ),
				kisaragi_demo_step( '5', '分析して改善する', 'アクセス解析を見て、伸びている記事をリライトしたり、関連記事を増やしたりして改善を続けましょう。' ),
				kisaragi_demo_box( 'warn', '注意点', '収益化には時間がかかります。最初の3ヶ月は成果が出なくて当たり前。焦らず継続することが最大のコツです。' ),
				kisaragi_demo_h( 'まとめ' ),
				kisaragi_demo_p( '月1万円は、正しい手順で継続すれば決して遠い目標ではありません。今日から一歩ずつ進めていきましょう。' ),
			),
		),
		array(
			'slug'  => 'demo-gadget',
			'cat'   => 'おすすめ商品',
			'title' => '在宅ワークが捗る！買って良かったデスク周りガジェット5選',
			'views' => 520,
			'content' => array(
				kisaragi_demo_p( '在宅ワークの快適さは、デスク周りの環境で決まります。実際に買って「これは良かった」と感じたガジェットを5つ紹介します。' ),
				kisaragi_demo_h( 'おすすめガジェット' ),
				kisaragi_demo_review( 'モニターアーム', 5, 'デスクが広くなり、姿勢も改善。肩こりが明らかに減りました。', '取り付けに少し力が必要です。' ),
				kisaragi_demo_review( 'ワイヤレスキーボード', 4, '打鍵感が良く、複数デバイスの切り替えもスムーズです。', '電池持ちはもう少し欲しいところ。' ),
				kisaragi_demo_review( 'デスクライト', 4, '目に優しい光で、夜の作業でも疲れにくくなりました。', 'デザインは好みが分かれるかもしれません。' ),
				kisaragi_demo_box( 'point', '選び方のコツ', '毎日触るものほど、少し良いものを選ぶのがおすすめです。使用頻度が高いものへの投資は、満足度が高くなります。' ),
				kisaragi_demo_cta( 'main', 'デスク環境を整えよう', '紹介したガジェットは、どれも長く使える定番アイテムです。', '商品一覧を見る', '#' ),
			),
		),
		array(
			'slug'  => 'demo-seo',
			'cat'   => 'ノウハウ',
			'title' => '記事を書く前に確認したいSEOチェックリスト【保存版】',
			'views' => 430,
			'content' => array(
				kisaragi_demo_p( '検索で読まれる記事には、共通する型があります。公開前に確認したいチェックリストをまとめました。' ),
				kisaragi_demo_h( '公開前チェックリスト' ),
				'<!-- wp:list {"className":"is-style-ksg-list-check"} --><ul class="wp-block-list is-style-ksg-list-check"><li>タイトルにキーワードが含まれている</li><li>見出し（H2/H3）で構成が整理されている</li><li>冒頭で読者の悩みと結論が示されている</li><li>内部リンクが適切に設置されている</li><li>アイキャッチ画像が設定されている</li></ul><!-- /wp:list -->',
				kisaragi_demo_h( '見出しの作り方' ),
				kisaragi_demo_p( '見出しは、読者が目次だけ見ても内容が分かるように作るのがコツです。KISARAGIでは目次が自動生成されるため、見出し構成がそのまま読者の道しるべになります。' ),
				kisaragi_demo_box( 'ng', 'NG例', 'キーワードの詰め込みすぎは逆効果です。読者にとって自然な文章を心がけましょう。' ),
				kisaragi_demo_faq( '文字数はどれくらい必要ですか？', 'テーマによりますが、読者の疑問に答え切れる分量が目安です。無理に長くする必要はありません。' ),
			),
		),
		array(
			'slug'     => 'demo-news',
			'type'     => 'ksg_news',
			'news_cat' => 'お知らせ',
			'title' => 'サイトをリニューアルしました',
			'views' => 210,
			'content' => array(
				kisaragi_demo_p( 'いつもご覧いただきありがとうございます。このたび、サイトをリニューアルしました。' ),
				kisaragi_demo_p( '新しいテーマ「KISARAGI」を導入し、トップページから記事ページまで、ブロックエディタで自由にレイアウトできるようになりました。表示速度も改善し、より読みやすくなっています。' ),
				kisaragi_demo_box( 'info', 'リニューアルのポイント', 'デザインの刷新、目次の自動生成、人気記事ランキングの追加など、読者のみなさまにとって使いやすいサイトを目指しました。' ),
				kisaragi_demo_p( '今後ともよろしくお願いいたします。' ),
			),
		),
	);
}

/* -------------------------------------------------------------------------
 * Importer
 * ---------------------------------------------------------------------- */
function kisaragi_demo_find_post( $slug, $type ) {
	$posts = get_posts( array(
		'name'           => $slug,
		'post_type'      => $type,
		'post_status'    => 'any',
		'posts_per_page' => 1,
	) );
	return $posts ? $posts[0]->ID : 0;
}

/**
 * デモ用投稿を作成する。既知のデモスラッグが既に存在する場合は、
 * 本文を最新形式に更新して _ksg_demo メタを付与する（旧形式の移行）。
 * タイトル・ステータス・日付・カテゴリは既存のものを維持する。
 */
function kisaragi_demo_create_post( $slug, $type, $title, $content, $extra = array() ) {
	$content = is_array( $content ) ? implode( "\n\n", $content ) : $content;
	$existing = kisaragi_demo_find_post( $slug, $type );
	if ( $existing ) {
		$update = array(
			'ID'           => $existing,
			'post_content' => $content,
		);
		$existing_post = get_post( $existing );
		if ( $existing_post && ! $existing_post->post_author ) {
			$update['post_author'] = get_current_user_id() ? get_current_user_id() : 1;
		}
		wp_update_post( wp_slash( $update ) );
		update_post_meta( $existing, '_ksg_demo', 1 );
		return $existing;
	}
	$args = array_merge( array(
		'post_type'    => $type,
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_author'  => get_current_user_id() ? get_current_user_id() : 1,
	), $extra );
	$post_id = wp_insert_post( wp_slash( $args ) );
	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_ksg_demo', 1 );
	}
	return $post_id;
}

/** パーマリンクを postname にしてリライトルールを確実に再生成する。 */
function kisaragi_demo_set_permalink() {
	global $wp_rewrite;
	if ( $wp_rewrite ) {
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$wp_rewrite->flush_rules( true );
	} else {
		update_option( 'permalink_structure', '/%postname%/' );
		flush_rewrite_rules( true );
	}
}

/** 初期投稿「Hello world!」が初期本文のままなら下書きにする（編集済みは触らない）。 */
function kisaragi_demo_draft_hello_world() {
	$post_id = kisaragi_demo_find_post( 'hello-world', 'post' );
	if ( ! $post_id ) {
		return;
	}
	$post = get_post( $post_id );
	if ( ! $post || 'publish' !== $post->post_status || get_post_meta( $post_id, '_ksg_demo', true ) ) {
		return;
	}
	$text = trim( wp_strip_all_tags( $post->post_content ) );
	$is_default = ( false !== strpos( $text, 'WordPress へようこそ' ) && false !== strpos( $text, '最初の投稿です' ) )
		|| ( false !== strpos( $text, 'Welcome to WordPress' ) && false !== strpos( $text, 'first post' ) );
	if ( $is_default && mb_strlen( $text ) < 300 ) {
		wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
	}
}

function kisaragi_demo_import_media( $file, $title ) {
	$existing = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 1,
		'meta_key'       => '_ksg_demo_file',
		'meta_value'     => basename( $file ),
	) );
	if ( $existing ) {
		return $existing[0]->ID;
	}
	if ( ! file_exists( $file ) ) {
		return 0;
	}
	$upload = wp_upload_bits( basename( $file ), null, file_get_contents( $file ) ); // phpcs:ignore -- theme-bundled image.
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$attachment_id = wp_insert_attachment( array(
		'post_mime_type' => $upload['type'],
		'post_title'     => $title,
		'post_status'    => 'inherit',
	), $upload['file'] );
	if ( ! $attachment_id ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
	update_post_meta( $attachment_id, '_ksg_demo_file', basename( $file ) );
	return $attachment_id;
}

function kisaragi_demo_top_content( $news_term_id ) {
	$hero = kisaragi_demo_block( 'kisaragi/hero', array(
		'align'     => 'full',
		'bgColor'   => '#111111',
		'overlay'   => 0,
		'height'    => 'medium',
		'textAlign' => 'center',
		'btn1Url'   => home_url( '/features/' ),
		'btn2Url'   => home_url( '/guide/' ),
		'eyebrow'   => 'KISARAGI',
		'title'     => 'ブロックエディタで、自由に作る。',
		'sub'       => 'アフィリエイト・ブログ・コーポレートサイト対応のWordPressテーマ。専用ブロックとパターンで、トップページも記事も思い通りに組み立てられます。',
		'btn1Text'  => '機能を見る',
		'btn2Text'  => '使い方',
	) );

	$feature_col = function ( $num, $title, $text ) {
		return '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"ksg-feature"} --><div class="wp-block-group ksg-feature">'
			. '<!-- wp:paragraph {"className":"ksg-feature__num","align":"center"} --><p class="has-text-align-center ksg-feature__num">' . $num . '</p><!-- /wp:paragraph -->'
			. '<!-- wp:heading {"textAlign":"center","level":3} --><h3 class="wp-block-heading has-text-align-center">' . $title . '</h3><!-- /wp:heading -->'
			. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . $text . '</p><!-- /wp:paragraph -->'
			. '</div><!-- /wp:group --></div><!-- /wp:column -->';
	};
	$features = kisaragi_demo_section( 'none', 'FEATURES', 'KISARAGIの特徴', array(
		'<!-- wp:columns --><div class="wp-block-columns">'
			. $feature_col( '01', '全てブロックで構築', 'トップページも固定ページも、ブロックエディタで自由に組み立てられます。' )
			. $feature_col( '02', '収益化に強い', 'レビュー・ランキング・CTAなど、アフィリエイト向けブロックを標準装備。' )
			. $feature_col( '03', 'カスタマイズ自在', 'テーマカラー・フォント・ヘッダー・フッターをカスタマイザーで変更できます。' )
			. '</div><!-- /wp:columns -->',
	) );

	$latest = kisaragi_demo_section( 'gray', 'NEW', '新着記事', array(
		'<!-- wp:kisaragi/post-list {"count":6,"layout":"card","columns":3,"orderBy":"date"} /-->',
	) );
	$popular = kisaragi_demo_section( 'none', 'POPULAR', '人気記事ランキング', array(
		'<!-- wp:kisaragi/post-list {"count":5,"layout":"card","columns":3,"orderBy":"popular","showViews":true,"showExcerpt":false,"rankDesign":"editorial"} /-->',
	) );
	$news = kisaragi_demo_section( 'gray', 'NEWS', 'お知らせ', array(
		'<!-- wp:kisaragi/news-list {"postType":"ksg_news","category":' . (int) $news_term_id . ',"count":5,"showCat":true} /-->',
	) );
	$slider = kisaragi_demo_section( 'none', 'PICK UP', 'おすすめ記事スライダー', array(
		kisaragi_demo_block( 'kisaragi/post-slider', array( 'count' => 8, 'orderBy' => 'popular', 'autoplay' => true, 'interval' => 5 ) ),
	) );
	$tab_list = kisaragi_demo_section( 'gray', 'ARTICLES', 'タブ付き記事リスト', array(
		kisaragi_demo_block( 'kisaragi/post-list', array( 'count' => 6, 'layout' => 'card', 'columns' => 3, 'tabMode' => true ) ),
	) );
	$cta = kisaragi_demo_section( 'none', 'START', '今すぐはじめよう', array(
		kisaragi_demo_cta( 'dark', 'あなたのサイトを、もっと自由に', 'ブロックパーツとパターンを使えば、更新もラクラク。まずはデモコンテンツを編集してみてください。', '使い方を見る', home_url( '/guide/' ), 'demo-top-cta' ),
	) );

	return implode( "\n\n", array( $hero, $features, $slider, $latest, $tab_list, $popular, $news, $cta ) );
}

function kisaragi_run_demo_import() {
	/**
	 * デモコンテンツのインポート開始前に実行する。
	 */
	do_action( 'kisaragi_before_demo_import' );
	// 先にパーマリンクを確定させる（メニューURL等が正しい形式になるように）。
	kisaragi_demo_set_permalink();
	kisaragi_demo_draft_hello_world();

	// カテゴリー
	$cat_ids = array();
	foreach ( array( 'おすすめ商品', '比較・レビュー', 'ノウハウ' ) as $name ) {
		$term = get_term_by( 'name', $name, 'category' );
		if ( $term ) {
			$cat_ids[ $name ] = $term->term_id;
		} else {
			$created = wp_insert_term( $name, 'category' );
			$cat_ids[ $name ] = is_wp_error( $created ) ? 0 : $created['term_id'];
		}
	}

	// ブロックパーツ（CTA／プロフィール）
	$cta_part_id = kisaragi_demo_create_post( 'demo-cta-part', 'ksg_part', 'CTAパーツ', array(
		kisaragi_demo_cta( 'main', '気になる方は、まず無料体験から', '30日間、すべての機能を無料でお試しいただけます。', '無料ではじめる', '#', 'demo-article-cta' ),
	) );
	$profile_part_id = kisaragi_demo_create_post( 'demo-profile-part', 'ksg_part', 'プロフィールパーツ', array(
		kisaragi_demo_block( 'kisaragi/profile', array(
			'name' => 'あなたの名前',
			'bio'  => 'プロフィール文をここに入力します。ブロックパーツを編集すれば、全ページに反映されます。',
		) ),
	) );

	// サンプル広告タグ2件（テキスト／バナー）。計測数値は触らない。
	$demo_ad_text_id = kisaragi_demo_create_post( 'demo-ad-text', 'ksg_ad', 'サンプル広告（テキスト）', '' );
	if ( $demo_ad_text_id ) {
		update_post_meta( $demo_ad_text_id, '_ksg_ad_type', 'text' );
		update_post_meta( $demo_ad_text_id, '_ksg_ad_url', '#' );
		update_post_meta( $demo_ad_text_id, '_ksg_ad_btn_text', '無料ではじめる' );
		update_post_meta( $demo_ad_text_id, '_ksg_ad_show_pr', 1 );
	}
	$demo_ad_banner_id = kisaragi_demo_create_post( 'demo-ad-banner', 'ksg_ad', 'サンプル広告（バナー）', '' );
	if ( $demo_ad_banner_id ) {
		update_post_meta( $demo_ad_banner_id, '_ksg_ad_type', 'banner' );
		update_post_meta( $demo_ad_banner_id, '_ksg_ad_url', '#' );
		update_post_meta( $demo_ad_banner_id, '_ksg_ad_image', KISARAGI_URI . '/assets/img/logo.png' );
		update_post_meta( $demo_ad_banner_id, '_ksg_ad_show_pr', 1 );
	}

	// サンプル記事（お知らせはカスタム投稿タイプで別途作成する）
	$demo_news_post = null;
	foreach ( kisaragi_demo_posts() as $i => $post ) {
		if ( isset( $post['type'] ) && kisaragi_news_post_type() === $post['type'] ) {
			$demo_news_post = array( 'index' => $i, 'data' => $post );
			continue;
		}
		$post_id = kisaragi_demo_create_post( $post['slug'], 'post', $post['title'], $post['content'], array(
			'post_category' => array( $cat_ids[ $post['cat'] ] ),
			'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( $i + 1 ) * DAY_IN_SECONDS ),
		) );
		if ( $post_id ) {
			update_post_meta( $post_id, '_ksg_views', $post['views'] );
			if ( ! empty( $post['sticky'] ) ) {
				stick_post( $post_id );
			}
		}
	}

	// お知らせサンプル（カスタム投稿タイプ ksg_news）。
	// 旧形式（通常投稿＋カテゴリー「お知らせ」、スラッグ demo-news）が
	// 残っている場合は、同じ投稿を ksg_news へ移行して二重に残さない
	// （ID・日付・閲覧数はそのまま、本文は最新形式に更新される）。
	$news_term_id = 0;
	if ( $demo_news_post && kisaragi_news_enabled() ) {
		$news_data = $demo_news_post['data'];
		$news_term = get_term_by( 'name', $news_data['news_cat'], kisaragi_news_taxonomy() );
		if ( $news_term ) {
			$news_term_id = (int) $news_term->term_id;
		} else {
			$created_term = wp_insert_term( $news_data['news_cat'], kisaragi_news_taxonomy() );
			$news_term_id = is_wp_error( $created_term ) ? 0 : (int) $created_term['term_id'];
		}
		$legacy_news_id = kisaragi_demo_find_post( $news_data['slug'], 'post' );
		if ( $legacy_news_id ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- 既知デモ投稿の投稿タイプ移行。
			$wpdb->update( $wpdb->posts, array( 'post_type' => kisaragi_news_post_type() ), array( 'ID' => $legacy_news_id ) );
			clean_post_cache( $legacy_news_id );
			// 旧カテゴリー「お知らせ」との紐付けは外す（カテゴリー自体は残す）。
			wp_remove_object_terms( $legacy_news_id, get_terms( array( 'taxonomy' => 'category', 'fields' => 'ids', 'hide_empty' => false ) ), 'category' );
		}
		$news_id = kisaragi_demo_create_post( $news_data['slug'], kisaragi_news_post_type(), $news_data['title'], $news_data['content'], array(
			'post_date' => gmdate( 'Y-m-d H:i:s', time() - ( $demo_news_post['index'] + 1 ) * DAY_IN_SECONDS ),
		) );
		if ( $news_id ) {
			update_post_meta( $news_id, '_ksg_views', $news_data['views'] );
			if ( $news_term_id ) {
				wp_set_object_terms( $news_id, array( $news_term_id ), kisaragi_news_taxonomy() );
			}
		}
	}

	// 固定ページ
	$top_id = kisaragi_demo_create_post( 'top', 'page', 'トップページ', kisaragi_demo_top_content( $news_term_id ) );
	if ( $top_id ) {
		update_post_meta( $top_id, '_wp_page_template', 'page-templates/block-fullwidth.php' );
	}
	$about_id = kisaragi_demo_create_post( 'about', 'page', 'このテーマについて', array(
		kisaragi_demo_p( 'KISARAGIは、ブロックエディタで自由にサイトを作れるWordPressテーマです。アフィリエイト・ブログサイトをメインターゲットに、コーポレートサイトでも使えるカスタマイズ性を備えています。' ),
		kisaragi_demo_h( '設計思想' ),
		kisaragi_demo_p( 'サイト全体の土台（テーマカラー・フォント・ヘッダー・フッター・サイドバー）はカスタマイザーとウィジェットでしっかり構築し、トップページを含む各ページの中身はブロックエディタで自由に組める——それがKISARAGIの設計です。' ),
		kisaragi_demo_box( 'point', 'ポイント', '固定テンプレートに文章を埋め込む形ではないため、デザインの自由度が高く、更新も簡単です。' ),
		kisaragi_demo_h( '会社概要（サンプル）' ),
		kisaragi_demo_table(
			array( '項目', '内容' ),
			array(
				array( 'テーマ名', 'KISARAGI' ),
				array( '開発', 'WeBlock' ),
				array( '対応', 'WordPress 6.3以上 / PHP 7.4以上' ),
			)
		),
	) );
	$features_id = kisaragi_demo_create_post( 'features', 'page', '機能一覧', array(
		kisaragi_demo_p( 'KISARAGIの主な機能を紹介します。' ),
		kisaragi_demo_h( '専用ブロック31種' ),
		kisaragi_demo_p( 'ヒーロー、セクション、記事リスト、記事スライダー、ABテスト、お知らせリスト、ボックス、CTA、レビュー、ステップ、吹き出し、プロフィール、ブロックパーツ、広告タグ、アコーディオン、タブ、フルワイド、バナーリンク、リッチカラム、RSS、制限エリアに加え、LP・公式サイト向けにメディア＋テキスト、機能グリッド、チェックリスト、数字スタッツ、料金表、お客様の声カード、タイムライン、カードリンク、メニューリスト、アイコンを追加した31種を標準装備しています。全ブロック共通で、PC／スマホ表示制限と下余白も設定できます。' ),
		kisaragi_demo_h( 'LP・公式サイト向けブロック' ),
		kisaragi_demo_p( 'セクションごとに背景（白／グレー／グラデーション／ブラック）と器を変えられるよう、画像＋テキストの交互レイアウト（ブラウザ風フレーム付き）、アイコン付き機能グリッド、悩みチェックリスト、大きな数字スタッツ、強調プラン付き料金表、お客様の声カード、沿革タイムライン、デモ・事例カードリンク、飲食店メニューリストを用意しています。ヒーローは左テキスト＋右ビジュアルのスプリット表示とグラデーション背景、CTAは横長バナー／スプリット表示にも対応し、主要ボタンはピル型グラデーション、副次ボタンはアウトライン＋矢印で格付けしています。LP・飲食店・事例紹介のパターンも追加しました。' ),
		kisaragi_demo_p( 'ヒーローブロックには「記事モード」もあり、記事を指定／最新記事／人気記事／先頭固定記事のアイキャッチ・カテゴリ・タイトル・日付をそのままメインビジュアル（FV）として表示できます。ブログやオウンドメディアのトップページに最適で、パターン「FV：注目記事ヒーロー」からすぐ挿入できます。' ),
		kisaragi_demo_h( 'アコーディオンの例' ),
		kisaragi_demo_block( 'kisaragi/accordion', array(), array(
			kisaragi_demo_block( 'kisaragi/accordion-item', array( 'title' => 'アコーディオンとは？', 'open' => true ), array(
				kisaragi_demo_p( 'クリックで開閉できる項目です。FAQや詳細説明をコンパクトにまとめられます。' ),
			) ),
			kisaragi_demo_block( 'kisaragi/accordion-item', array( 'title' => '中身は自由に作れますか？' ), array(
				kisaragi_demo_p( 'はい。中身は通常のブロックで自由に組めます。' ),
			) ),
		) ),
		kisaragi_demo_h( 'タブの例' ),
		kisaragi_demo_block( 'kisaragi/tabs', array(), array(
			kisaragi_demo_block( 'kisaragi/tab-item', array( 'label' => 'ライト' ), array(
				kisaragi_demo_p( '月額980円。まずは試したい方向けの基本プランです。' ),
			) ),
			kisaragi_demo_block( 'kisaragi/tab-item', array( 'label' => 'スタンダード' ), array(
				kisaragi_demo_p( '月額1,980円。一番人気のプランで、全機能が使えます。' ),
			) ),
		) ),
		kisaragi_demo_h( 'ABテストの例' ),
		kisaragi_demo_p( '下のCTAはABテストブロックです。訪問者ごとにA／Bどちらか一方だけが表示され（Cookieで30日固定）、表示回数とクリック数が管理画面「KISARAGI > 広告・計測」に記録されます。' ),
		kisaragi_demo_block( 'kisaragi/ab-test', array( 'testId' => 'demo-features-cta', 'cookieDays' => 30 ), array(
			kisaragi_demo_block( 'kisaragi/ab-item', array( 'label' => 'A', 'weight' => 1 ), array(
				kisaragi_demo_cta( 'light', 'まずは無料でお試しください', 'A案: 落ち着いた訴求です。', '詳しく見る', '#' ),
			) ),
			kisaragi_demo_block( 'kisaragi/ab-item', array( 'label' => 'B', 'weight' => 1 ), array(
				kisaragi_demo_cta( 'dark', '今だけ無料キャンペーン中', 'B案: 期間限定を強調した訴求です。', '無料ではじめる', '#' ),
			) ),
		) ),
		kisaragi_demo_h( '記事スライダーとタブ付きリスト' ),
		kisaragi_demo_p( 'トップページに記事スライダー（自動再生・スワイプ対応）と、新着／人気を切り替えられるタブ付き記事リストを配置しています。記事リストはレイアウト（カード／リスト／サムネイル大／テキストのみ）、著者・閲覧数表示、除外カテゴリー、投稿タイプも選べます。' ),
		kisaragi_demo_h( '投稿・カテゴリーごとの設定' ),
		kisaragi_demo_p( '記事ごとに目次・PR表記・サイドバー位置・コンテンツ幅・タイトル位置・シェア／関連記事の表示、ヘッダー／フッター非表示、カスタムCSS、リダイレクトURLを上書きできます。カテゴリーごとにカラー・アイキャッチ・上部／下部コンテンツ・一覧レイアウト・サイドバーも設定できます。' ),
		kisaragi_demo_h( 'リッチカラムの例' ),
		kisaragi_demo_p( '列数・比率・デバイス別列数・間隔・縦揃えを設定でき、カラムごとに背景色・余白・角丸も付けられます。' ),
		kisaragi_demo_block( 'kisaragi/rich-columns', array( 'columnsPc' => 3, 'columnsTablet' => 3, 'columnsMobile' => 1 ), array(
			kisaragi_demo_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ), array(
				kisaragi_demo_h( 'カラム1', 3 ),
				kisaragi_demo_p( '背景色付きカラムの例です。中身は通常のブロックで自由に組めます。' ),
			) ),
			kisaragi_demo_block( 'kisaragi/rich-column', array( 'bgColor' => '#111111', 'textColor' => '#ffffff' ), array(
				kisaragi_demo_h( 'カラム2', 3 ),
				kisaragi_demo_p( '背景色と文字色をカラムごとに変えられます。' ),
			) ),
			kisaragi_demo_block( 'kisaragi/rich-column', array( 'bgColor' => '#f7f7f7' ), array(
				kisaragi_demo_h( 'カラム3', 3 ),
				kisaragi_demo_p( 'スマホでは1列、タブレットでは3列、という具合にデバイス別に列数を変えられます。' ),
			) ),
		) ),
		kisaragi_demo_h( 'RSSの例' ),
		kisaragi_demo_p( '外部サイトのRSS/Atomフィードを一覧表示できます。下はこのサイト自身のフィードを表示した例です（キャッシュ付き）。' ),
		kisaragi_demo_block( 'kisaragi/rss', array(
			'feedUrl' => home_url( '/feed/' ), 'count' => 3, 'layout' => 'list',
			'showDate' => true, 'showSite' => true, 'cacheHours' => 12,
		) ),
		kisaragi_demo_h( '制限エリアの例' ),
		kisaragi_demo_p( 'ログイン状態やロールで表示を切り替えるエリアです。下はログインユーザーだけに見える内容の例です（管理者には確認のため常に表示されます）。' ),
		kisaragi_demo_block( 'kisaragi/restricted', array(
			'mode' => 'logged-in', 'message' => 'この内容は会員限定です。ログインするとご覧いただけます。',
			'showLogin' => true, 'loginText' => 'ログインする',
		), array(
			kisaragi_demo_box( 'point', '会員限定コンテンツ', 'ログイン中のユーザーにだけ表示される内容です。特定ロールのみ／非ログインユーザーのみの条件も選べます。' ),
		) ),
		kisaragi_demo_h( 'ランキングデザイン' ),
		kisaragi_demo_p( '記事リスト／記事スライダーの人気順（タブ切替時は人気パネル）では、ランキングデザインを選べます。標準（丸バッジ）のほか、1位を大きくフィーチャーする表彰台、金・銀・銅のメダル、特大アウトライン数字のマガジン、閲覧数バー付きのバー、黒カード＋金のダーク、特大アウトライン数字＋横並びリスト行のエディトリアルを用意しています。順位バッジの形（丸／四角／メダル／大きな数字／アウトライン数字／なし）と1位フィーチャーの大きさ（なし／中／大）も個別に設定でき、閲覧数・カテゴリー・日付表示と組み合わせられます。トップページのPOPULARセクションはエディトリアルデザインの実例です。下はバー型の実例です。人気記事／ランキングウィジェットとショートコード [kisaragi_ranking design="medal"] でも同じデザインを使えます。' ),
		kisaragi_demo_block( 'kisaragi/post-list', array( 'count' => 5, 'layout' => 'card', 'columns' => 3, 'orderBy' => 'popular', 'showViews' => true, 'showExcerpt' => false, 'rankDesign' => 'bar' ) ),
		kisaragi_demo_h( 'お知らせ（カスタム投稿）' ),
		kisaragi_demo_p( 'お知らせは通常投稿のカテゴリーではなく、テーマ標準のカスタム投稿タイプ「お知らせ」で管理できます。一覧ページ（/news/）と専用カテゴリー、お知らせリストブロックへの表示に対応しています。使わない場合は管理画面「KISARAGI設定 > 基本設定」でオフにできます。' ),
		kisaragi_demo_h( 'コーポレート・オウンドメディア対応' ),
		kisaragi_demo_p( 'カスタマイザー「サイト全体デザイン」の「デザインプリセット」で「コーポレート・オウンドメディア」を選ぶと、カラー・フォント・ヘッダー・記事一覧（ニュースリスト型）などの推奨値が一括で切り替わります。ヘッダー上部バー（キャッチフレーズ・営業時間・電話番号・お問い合わせボタン）とフッター会社情報は、カスタマイザーの「会社情報」で設定できます。会社概要・事業紹介・代表挨拶・事例紹介・採用CTA・お問い合わせ誘導のコーポレート向けパターンも用意しています。' ),
		kisaragi_demo_h( 'LP・Pjax・乗り換え互換' ),
		kisaragi_demo_p( 'ヘッダー・フッターなしのLP用ページテンプレートと、セールスLP／申込LP／ウェビナーLPのパターンを用意しています。Pjax（ページ遷移の高速化）は管理画面「KISARAGI設定 > 高速化」で有効化できます（初期値OFF）。他テーマからの乗り換え時は「その他 > 乗り換えサポート」で、既存記事のショートコード互換表示を有効化できます。' ),
		kisaragi_demo_h( '広告タグと計測' ),
		kisaragi_demo_p( '管理画面「広告タグ」で登録した広告を、ブロックやショートコードで使い回せます。表示回数・クリック数・CTRは管理画面「KISARAGI > 広告・計測」で確認できます。CTAブロックにも計測IDを設定できます。' ),
		kisaragi_demo_h( 'ブロックパーツ' ),
		kisaragi_demo_p( '使い回すブロックのまとまりを「ブロックパーツ」として作成し、記事上・記事下・ヘッダー下・フッター上など好きな場所に表示できます。' ),
		kisaragi_demo_h( 'カスタマイザー' ),
		kisaragi_demo_table(
			array( '設定', '内容' ),
			array(
				array( 'デザインプリセット', 'スタンダード／コーポレート・オウンドメディア／ミニマル／マガジン' ),
				array( 'テーマカラー', 'プリセット＋カラーピッカー（エディタにも反映）' ),
				array( 'フォント', '本文／見出しを個別選択（Google Fonts対応）' ),
				array( 'ヘッダー', 'レイアウト・追従・お知らせバー・CTAボタン' ),
				array( '記事ページ', '目次・著者ボックス・関連記事・シェア・PR表記' ),
			)
		),
		kisaragi_demo_h( 'よくある質問' ),
		kisaragi_demo_faq( 'コーポレートサイトにも使えますか？', 'はい。デザインプリセット「コーポレート・オウンドメディア」、ヘッダー上部バー、フッター会社情報、ニュースリスト型の記事一覧、会社概要・代表挨拶・採用CTAなどのパターンを用意しています。' ),
		kisaragi_demo_faq( 'ブロックエディタが初めてでも大丈夫ですか？', 'パターンを挿入して文字を書き換えるだけでも、見栄えの良いページが作れます。' ),
	) );
	$guide_id = kisaragi_demo_create_post( 'guide', 'page', '使い方', array(
		kisaragi_demo_p( 'KISARAGIの基本的な使い方を解説します。' ),
		kisaragi_demo_step( '1', 'カスタマイザーで土台を設定', '管理画面「KISARAGI」から、テーマカラーやフォント、ヘッダー・フッターを設定します。' ),
		kisaragi_demo_step( '2', 'トップページをブロックで編集', '「トップページ」固定ページを開き、ヒーローやセクションを自由に編集してください。' ),
		kisaragi_demo_step( '3', 'パターンでページを量産', 'ブロック挿入画面の「パターン」タブから、KISARAGIのパターンを挿入できます。' ),
		kisaragi_demo_step( '4', 'ブロックパーツで使い回す', 'CTAやプロフィールはブロックパーツ化しておくと、一括で更新できます。下はパーツの挿入例です。' ),
		'<!-- wp:kisaragi/part {"partId":' . (int) $cta_part_id . '} /-->',
		kisaragi_demo_step( '5', '広告タグを挿入する', '管理画面「広告タグ」で登録した広告は、広告タグブロックで挿入できます。表示・クリックが自動で計測されます。下はサンプル広告の挿入例です。' ),
		'<!-- wp:kisaragi/ad {"adId":' . (int) $demo_ad_text_id . '} /-->',
		kisaragi_demo_balloon( 'left', '編集部', '難しそうに見えるけど、実際どう？' ),
		kisaragi_demo_balloon( 'right', '筆者', 'パターンを入れて文字を変えるだけでも、かなり形になりますよ。' ),
	) );
	$contact_id = kisaragi_demo_create_post( 'contact', 'page', 'お問い合わせ', array(
		kisaragi_demo_p( 'お問い合わせは、下記のフォームからお願いいたします。' ),
		kisaragi_demo_box( 'info', 'フォームについて', '無料フォームプラグイン「WeBlock Contact」（確認画面・スパム対策・送信履歴付き）のショートコードを、このページに貼り付けてください。<a href="https://weblock.works/products/contact/">WeBlock Contactの詳細・ダウンロードはこちら</a>' ),
		kisaragi_demo_p( '通常2営業日以内に返信いたします。' ),
	) );
	$blog_id = kisaragi_demo_create_post( 'blog', 'page', 'ブログ', array(
		kisaragi_demo_p( '記事一覧ページです。' ),
	) );

	// メニュー
	kisaragi_demo_create_menu( 'KISARAGIヘッダーメニュー', 'header', array(
		array( 'title' => 'ホーム', 'url' => home_url( '/' ) ),
		array( 'title' => 'おすすめ商品', 'url' => get_category_link( $cat_ids['おすすめ商品'] ) ),
		array( 'title' => '比較・レビュー', 'url' => get_category_link( $cat_ids['比較・レビュー'] ) ),
		array( 'title' => 'ノウハウ', 'url' => get_category_link( $cat_ids['ノウハウ'] ) ),
		array( 'title' => 'このテーマについて', 'url' => get_permalink( $about_id ) ),
	) );
	kisaragi_demo_create_menu( 'KISARAGIフッターメニュー', 'footer', array(
		array( 'title' => 'お知らせ', 'url' => kisaragi_news_enabled() ? get_post_type_archive_link( kisaragi_news_post_type() ) : home_url( '/news/' ) ),
		array( 'title' => 'このテーマについて', 'url' => get_permalink( $about_id ) ),
		array( 'title' => '機能一覧', 'url' => get_permalink( $features_id ) ),
		array( 'title' => '使い方', 'url' => get_permalink( $guide_id ) ),
		array( 'title' => 'お問い合わせ', 'url' => get_permalink( $contact_id ) ),
	) );
	kisaragi_demo_create_menu( 'KISARAGIピックアップバナー', 'pickup', array(
		array( 'title' => '機能一覧', 'url' => get_permalink( $features_id ) ),
		array( 'title' => '使い方', 'url' => get_permalink( $guide_id ) ),
		array( 'title' => 'このテーマについて', 'url' => get_permalink( $about_id ) ),
		array( 'title' => 'お問い合わせ', 'url' => get_permalink( $contact_id ) ),
	) );
	kisaragi_demo_create_menu( 'KISARAGIスマホ固定メニュー', 'mobile-fixed', array(
		array( 'title' => 'ホーム', 'url' => home_url( '/' ) ),
		array( 'title' => '機能一覧', 'url' => get_permalink( $features_id ) ),
		array( 'title' => '使い方', 'url' => get_permalink( $guide_id ) ),
		array( 'title' => 'お問い合わせ', 'url' => get_permalink( $contact_id ) ),
	) );

	// カテゴリーカラーのサンプル（未設定の場合のみ）。
	if ( ! empty( $cat_ids['おすすめ商品'] ) && ! get_term_meta( $cat_ids['おすすめ商品'], '_ksg_term_color', true ) ) {
		update_term_meta( $cat_ids['おすすめ商品'], '_ksg_term_color', '#c80100' );
	}

	// ウィジェット
	kisaragi_demo_widgets();

	// カスタマイザー初期値
	// まずデザイン関連の theme_mod を全てデモ初期値（スタンダード）へ
	// リセットする。デザインプリセットを切り替えるとカラー・フォント等の
	// 個別設定が書き換わるため、プリセット名だけ戻しても見た目が戻らない。
	// SNSリンク・広告枠コード・headコード・OGP／構造化データのON/OFFは
	// サイト固有の運用設定として保持し、計測数値にも触らない。
	$keep_mods = array(
		'sns_x', 'sns_instagram', 'sns_tiktok', 'sns_youtube', 'sns_note',
		'ad_header_under', 'ad_article_top', 'ad_article_bottom', 'ad_sidebar',
		'head_code', 'ogp_show', 'schema_show',
	);
	foreach ( kisaragi_defaults() as $key => $value ) {
		if ( in_array( $key, $keep_mods, true ) ) {
			continue;
		}
		set_theme_mod( 'ksg_' . $key, $value );
	}
	$mods = array(
		'ksg_design_preset'      => 'standard',
		'ksg_corp_topbar_show'   => 0,
		'ksg_company_show'       => 0,
		'ksg_topbar_show'         => 1,
		'ksg_topbar_text'         => 'KISARAGIデモサイトへようこそ',
		'ksg_topbar_link_text'    => '機能一覧を見る',
		'ksg_topbar_link_url'     => get_permalink( $features_id ),
		'ksg_header_cta_text'     => 'お問い合わせ',
		'ksg_header_cta_url'      => get_permalink( $contact_id ),
		'ksg_hero_btn_url'        => get_permalink( $features_id ),
		'ksg_hero_btn2_text'      => '使い方を見る',
		'ksg_hero_btn2_url'       => get_permalink( $guide_id ),
		'ksg_pr_show'             => 1,
		'ksg_mobile_fixed_show'   => 1,
		'ksg_part_article_bottom' => $cta_part_id,
		// トップはブロックで構築済みのため、追加セクションはOFF（重複防止）。
		'ksg_top_pickup_show'     => 0,
		'ksg_top_latest_show'     => 0,
		'ksg_top_popular_show'    => 0,
		'ksg_pickup_banner_show'   => 1,
		'ksg_pickup_banner_source' => 'menu',
		'ksg_pickup_banner_count'  => 4,
	);
	foreach ( $mods as $key => $value ) {
		set_theme_mod( $key, $value );
	}

	// ロゴ／サイトアイコン
	$logo_id = kisaragi_demo_import_media( KISARAGI_DIR . '/assets/img/logo.png', 'KISARAGIロゴ' );
	if ( $logo_id ) {
		set_theme_mod( 'custom_logo', $logo_id );
	}
	$favicon_id = kisaragi_demo_import_media( KISARAGI_DIR . '/assets/img/favicon.png', 'KISARAGIアイコン' );
	if ( $favicon_id ) {
		update_option( 'site_icon', $favicon_id );
	}

	// フロントページ／パーマリンク（サイトタイトル・キャッチフレーズは触らない）
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $top_id );
	update_option( 'page_for_posts', $blog_id );
	// インポート直後から記事URLが200になるよう、最後にもう一度flushする。
	kisaragi_demo_set_permalink();

	update_option( 'kisaragi_demo_imported', time() );
	/**
	 * デモコンテンツのインポート完了後に実行する。
	 */
	do_action( 'kisaragi_after_demo_import' );
}

function kisaragi_demo_create_menu( $name, $location, $items ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) ) {
			return;
		}
		foreach ( $items as $item ) {
			wp_update_nav_menu_item( $menu_id, 0, array(
				'menu-item-title'  => $item['title'],
				'menu-item-url'    => $item['url'],
				'menu-item-status' => 'publish',
			) );
		}
	} else {
		$menu_id = $menu->term_id;
	}
	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

function kisaragi_demo_widgets() {
	update_option( 'widget_ksg_profile', array(
		2 => array( 'title' => 'プロフィール', 'image' => '', 'name' => 'あなたの名前', 'bio' => 'プロフィール文をここに入力します。ウィジェット設定から変更できます。' ),
		'_multiwidget' => 1,
	) );
	update_option( 'widget_ksg_popular', array(
		2 => array( 'title' => '人気記事', 'count' => 5, 'cat' => 0 ),
		'_multiwidget' => 1,
	) );
	update_option( 'widget_ksg_category', array(
		2 => array( 'title' => 'カテゴリー' ),
		3 => array( 'title' => 'カテゴリー' ),
		'_multiwidget' => 1,
	) );
	update_option( 'widget_ksg_recent', array(
		2 => array( 'title' => '新着記事', 'count' => 3, 'cat' => 0 ),
		'_multiwidget' => 1,
	) );
	update_option( 'widget_ksg_sns', array(
		2 => array( 'title' => 'フォローする' ),
		3 => array( 'title' => 'フォローする' ),
		'_multiwidget' => 1,
	) );
	update_option( 'widget_ksg_cta', array(
		2 => array( 'title' => 'まずは無料体験から', 'text' => '30日間、すべての機能を無料でお試しいただけます。', 'btn_text' => '無料ではじめる', 'btn_url' => '#' ),
		3 => array( 'title' => 'まずは無料体験から', 'text' => '30日間、すべての機能を無料でお試しいただけます。', 'btn_text' => '無料ではじめる', 'btn_url' => '#' ),
		'_multiwidget' => 1,
	) );
	update_option( 'widget_search', array(
		2 => array( 'title' => '検索' ),
		'_multiwidget' => 1,
	) );
	update_option( 'widget_text', array(
		2 => array( 'title' => 'KISARAGI', 'text' => 'ブロックエディタで自由に作れるWordPressテーマ。アフィリエイト・ブログ・コーポレートサイト対応。', 'filter' => true ),
		'_multiwidget' => 1,
	) );

	$sidebars = get_option( 'sidebars_widgets', array() );
	$sidebars['ksg-sidebar']        = array( 'ksg_profile-2', 'ksg_popular-2', 'ksg_category-2', 'search-2' );
	$sidebars['ksg-sidebar-sticky'] = array( 'ksg_cta-3' );
	$sidebars['ksg-footer-1']       = array( 'text-2' );
	$sidebars['ksg-footer-2']       = array( 'ksg_category-3' );
	$sidebars['ksg-footer-3']       = array( 'ksg_recent-2' );
	$sidebars['ksg-article-under']  = array( 'ksg_cta-2' );
	$sidebars['ksg-drawer']         = array( 'ksg_sns-3' );
	update_option( 'sidebars_widgets', $sidebars );
}

function kisaragi_demo_import_handler() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( '権限がありません。', 'kisaragi' ) );
	}
	check_admin_referer( 'kisaragi_demo_import' );
	kisaragi_run_demo_import();
	wp_safe_redirect( admin_url( 'admin.php?page=kisaragi&ksg_demo=done' ) );
	exit;
}
add_action( 'admin_post_kisaragi_demo_import', 'kisaragi_demo_import_handler' );
