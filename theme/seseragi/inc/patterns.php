<?php
/**
 * Block patterns built from core blocks only (no plugin dependency).
 *
 * @package SESERAGI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function seseragi_register_patterns() {
	register_block_pattern_category( 'seseragi', array( 'label' => __( 'SESERAGI', 'seseragi' ) ) );

	$placeholder = get_template_directory_uri() . '/assets/img/placeholder.svg';

	$patterns = array(
		'hero' => array(
			__( 'ヒーロー（中央寄せ）', 'seseragi' ),
			'<!-- wp:group {"align":"full","className":"p-pattern-hero","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull p-pattern-hero"><!-- wp:heading {"textAlign":"center","level":1} --><h1 class="wp-block-heading has-text-align-center">キャッチコピーを入力</h1><!-- /wp:heading --><!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">サブテキストを入力してください。サービスの価値を一文で伝えます。</p><!-- /wp:paragraph --><!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">詳しく見る</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->',
		),
		'hero-left' => array(
			__( 'ヒーロー（左寄せ）', 'seseragi' ),
			'<!-- wp:group {"align":"full","className":"p-pattern-hero p-pattern-hero--left","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull p-pattern-hero p-pattern-hero--left"><!-- wp:paragraph {"className":"p-pattern-eyebrow"} --><p class="p-pattern-eyebrow">SERVICE</p><!-- /wp:paragraph --><!-- wp:heading {"level":1} --><h1 class="wp-block-heading">キャッチコピーを入力</h1><!-- /wp:heading --><!-- wp:paragraph --><p>サブテキストを入力してください。</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">お問い合わせ</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->',
		),
		'section-heading' => array(
			__( 'セクション見出し', 'seseragi' ),
			'<!-- wp:group {"className":"p-pattern-heading","layout":{"type":"constrained"}} --><div class="wp-block-group p-pattern-heading"><!-- wp:paragraph {"align":"center","className":"p-pattern-eyebrow"} --><p class="has-text-align-center p-pattern-eyebrow">ABOUT</p><!-- /wp:paragraph --><!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">セクションタイトル</h2><!-- /wp:heading --><!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">セクションの説明文を入力してください。</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
		),
		'cta' => array(
			__( 'CTAバナー', 'seseragi' ),
			'<!-- wp:group {"align":"full","className":"p-pattern-cta","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull p-pattern-cta"><!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">まずはお気軽にご相談ください</h2><!-- /wp:heading --><!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">東京都千代田区サンプル町1-1-1 ／ 03-0000-0000</p><!-- /wp:paragraph --><!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">お問い合わせフォームへ</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->',
		),
		'two-column' => array(
			__( '2カラム紹介（画像＋テキスト）', 'seseragi' ),
			'<!-- wp:columns {"className":"p-pattern-two"} --><div class="wp-block-columns p-pattern-two"><!-- wp:column --><div class="wp-block-column"><!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . esc_url( $placeholder ) . '" alt=""/></figure><!-- /wp:image --></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:heading --><h2 class="wp-block-heading">見出しを入力</h2><!-- /wp:heading --><!-- wp:paragraph --><p>本文を入力してください。画像とテキストを並べる基本レイアウトです。</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#">詳しく見る</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:column --></div><!-- /wp:columns -->',
		),
		'three-cards' => array(
			__( '3カラムカード', 'seseragi' ),
			'<!-- wp:columns {"className":"p-pattern-cards"} --><div class="wp-block-columns p-pattern-cards"><!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"p-pattern-card","layout":{"type":"constrained"}} --><div class="wp-block-group p-pattern-card"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">特長1</h3><!-- /wp:heading --><!-- wp:paragraph --><p>説明文を入力してください。</p><!-- /wp:paragraph --></div><!-- /wp:group --></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"p-pattern-card","layout":{"type":"constrained"}} --><div class="wp-block-group p-pattern-card"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">特長2</h3><!-- /wp:heading --><!-- wp:paragraph --><p>説明文を入力してください。</p><!-- /wp:paragraph --></div><!-- /wp:group --></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"p-pattern-card","layout":{"type":"constrained"}} --><div class="wp-block-group p-pattern-card"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">特長3</h3><!-- /wp:heading --><!-- wp:paragraph --><p>説明文を入力してください。</p><!-- /wp:paragraph --></div><!-- /wp:group --></div><!-- /wp:column --></div><!-- /wp:columns -->',
		),
		'news-list' => array(
			__( 'お知らせリスト', 'seseragi' ),
			'<!-- wp:group {"className":"p-pattern-news","layout":{"type":"constrained"}} --><div class="wp-block-group p-pattern-news"><!-- wp:heading --><h2 class="wp-block-heading">お知らせ</h2><!-- /wp:heading --><!-- wp:latest-posts {"postsToShow":5,"displayPostDate":true} /--></div><!-- /wp:group -->',
		),
		'faq' => array(
			__( 'よくある質問', 'seseragi' ),
			'<!-- wp:group {"className":"p-pattern-faq","layout":{"type":"constrained"}} --><div class="wp-block-group p-pattern-faq"><!-- wp:heading --><h2 class="wp-block-heading">よくある質問</h2><!-- /wp:heading --><!-- wp:details --><details class="wp-block-details"><summary>質問を入力してください</summary><!-- wp:paragraph --><p>回答を入力してください。</p><!-- /wp:paragraph --></details><!-- /wp:details --><!-- wp:details --><details class="wp-block-details"><summary>質問を入力してください</summary><!-- wp:paragraph --><p>回答を入力してください。</p><!-- /wp:paragraph --></details><!-- /wp:details --></div><!-- /wp:group -->',
		),
		'steps' => array(
			__( 'ステップ（流れ）', 'seseragi' ),
			'<!-- wp:group {"className":"p-pattern-steps","layout":{"type":"constrained"}} --><div class="wp-block-group p-pattern-steps"><!-- wp:heading --><h2 class="wp-block-heading">ご利用の流れ</h2><!-- /wp:heading --><!-- wp:list {"ordered":true} --><ol class="wp-block-list"><!-- wp:list-item --><li><strong>お問い合わせ</strong><br>フォームからご連絡ください。</li><!-- /wp:list-item --><!-- wp:list-item --><li><strong>ヒアリング</strong><br>内容を確認します。</li><!-- /wp:list-item --><!-- wp:list-item --><li><strong>ご提案・開始</strong><br>条件をすり合わせて開始します。</li><!-- /wp:list-item --></ol><!-- /wp:list --></div><!-- /wp:group -->',
		),
		'price-table' => array(
			__( '料金表', 'seseragi' ),
			'<!-- wp:table {"className":"p-pattern-price"} --><figure class="wp-block-table p-pattern-price"><table><thead><tr><th>プラン</th><th>料金</th><th>内容</th></tr></thead><tbody><tr><td>ライト</td><td>¥10,000</td><td>基本機能</td></tr><tr><td>スタンダード</td><td>¥30,000</td><td>基本機能＋サポート</td></tr></tbody></table></figure><!-- /wp:table -->',
		),
		'company' => array(
			__( '会社概要表', 'seseragi' ),
			'<!-- wp:table {"className":"p-pattern-company"} --><figure class="wp-block-table p-pattern-company"><table><tbody><tr><th>会社名</th><td>株式会社サンプル</td></tr><tr><th>所在地</th><td>東京都千代田区サンプル町1-1-1</td></tr><tr><th>電話番号</th><td>03-0000-0000</td></tr><tr><th>事業内容</th><td>Webサイト制作</td></tr></tbody></table></figure><!-- /wp:table -->',
		),
		'message' => array(
			__( '代表メッセージ', 'seseragi' ),
			'<!-- wp:media-text {"mediaAlt":"","mediaType":"image","mediaUrl":"' . esc_url( $placeholder ) . '","className":"p-pattern-message"} --><div class="wp-block-media-text is-stacked-on-mobile p-pattern-message"><figure class="wp-block-media-text__media"><img src="' . esc_url( $placeholder ) . '" alt=""/></figure><div class="wp-block-media-text__content"><!-- wp:heading --><h2 class="wp-block-heading">代表メッセージ</h2><!-- /wp:heading --><!-- wp:paragraph --><p>メッセージ本文を入力してください。</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>代表取締役　山田 太郎</p><!-- /wp:paragraph --></div></div><!-- /wp:media-text -->',
		),
	);

	/** Filter: seseragi_patterns */
	$patterns = apply_filters( 'seseragi_patterns', $patterns );
	foreach ( $patterns as $slug => $pattern ) {
		register_block_pattern(
			'seseragi/' . $slug,
			array(
				'title'      => $pattern[0],
				'categories' => array( 'seseragi' ),
				'content'    => $pattern[1],
			)
		);
	}
}
add_action( 'init', 'seseragi_register_patterns' );
