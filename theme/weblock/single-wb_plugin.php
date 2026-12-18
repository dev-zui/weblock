<?php
/**
 * Single product LP (/products/{slug}/).
 *
 * The post content holds the product story and live examples
 * (actual blocks inserted in the editor render here as-is).
 */
get_header();

while ( have_posts() ) :
	the_post();
	$wb_badge    = get_post_meta( get_the_ID(), '_wb_badge', true );
	$wb_price    = get_post_meta( get_the_ID(), '_wb_price_label', true );
	$wb_category = get_post_meta( get_the_ID(), '_wb_category', true );
	$wb_features = get_post_meta( get_the_ID(), '_wb_features', true );
	$wb_purchase = weblock_plugin_url( get_the_ID(), 'purchase' );
	$wb_download = weblock_plugin_url( get_the_ID(), 'download' );
	$wb_is_free  = ( '無料' === $wb_badge || '無料' === $wb_price );
	$wb_demo     = get_post_meta( get_the_ID(), '_wb_demo_url', true );
	$wb_is_theme = ( 'テーマ' === $wb_category );
	$wb_is_tool  = in_array( $wb_category, array( 'Webアプリ', 'HTMLテンプレート' ), true );
	$wb_slug     = get_post_field( 'post_name', get_the_ID() );
	$wb_child_download = '';
	$wb_version = '';
	$wb_updated = '';
	$wb_history = array();
	if ( ! $wb_download ) {
		$wb_us = get_option( 'weblock_update_server_products', array() );
		$wb_slug = get_post_field( 'post_name', get_the_ID() );
		$wb_us_slug = in_array( $wb_slug, array( 'kisaragi', 'seseragi' ), true ) ? $wb_slug . '-theme' : $wb_slug;
		if ( isset( $wb_us[ $wb_us_slug ]['download_url'] ) ) {
			$wb_download = set_url_scheme( $wb_us[ $wb_us_slug ]['download_url'], 'https' );
		}
		if ( isset( $wb_us[ $wb_us_slug ] ) ) {
			$wb_version = $wb_us[ $wb_us_slug ]['version'] ?? '';
			$wb_updated = $wb_us[ $wb_us_slug ]['updated_at'] ?? '';
			$wb_history = $wb_us[ $wb_us_slug ]['history'] ?? array();
			if ( ! $wb_history && $wb_version ) {
				$wb_history = array( array( 'version' => $wb_version, 'date' => $wb_updated, 'changelog' => $wb_us[ $wb_us_slug ]['changelog'] ?? '' ) );
			}
		}
		if ( isset( $wb_us[ $wb_slug . '-child' ]['download_url'] ) ) {
			$wb_child_download = set_url_scheme( $wb_us[ $wb_slug . '-child' ]['download_url'], 'https' );
		}
	}
	?>
	<section class="wb-product-hero">
		<div class="wb-container">
			<p class="wb-breadcrumb"><a href="<?php echo esc_url( home_url( '/products/' ) ); ?>">プロダクト</a> ／ <?php the_title(); ?></p>
			<?php if ( $wb_category ) : ?><p class="wb-section__eyebrow"><?php echo esc_html( $wb_category ); ?></p><?php endif; ?>
			<h1 class="wb-product-hero__title"><?php if ( ! $wb_is_theme && ! $wb_is_tool && has_post_thumbnail() ) : ?><span class="wb-product-hero__icon"><?php the_post_thumbnail( 'thumbnail' ); ?></span><?php endif; ?><?php the_title(); ?>
				<?php if ( $wb_badge ) : ?><span class="wb-badge<?php echo $wb_is_free ? ' wb-badge--free' : ' wb-badge--pro'; ?>"><?php echo esc_html( $wb_badge ); ?></span><?php endif; ?>
			</h1>
			<p class="wb-product-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<div class="wb-hero__actions">
				<?php if ( $wb_is_tool && $wb_demo ) : ?>
					<a class="wb-btn wb-btn--primary wb-btn--lg" href="<?php echo esc_url( $wb_demo ); ?>"<?php echo ( 'ephemeral-studio' === $wb_slug ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo ( 'HTMLテンプレート' === $wb_category ) ? 'サイトを見る' : ( ( 'ephemeral-studio' === $wb_slug ) ? 'ゲームで遊ぶ' : 'Webアプリを開く' ); ?></a>
				<?php elseif ( $wb_download ) : ?>
					<a class="wb-btn wb-btn--primary wb-btn--lg" href="<?php echo esc_url( $wb_download ); ?>">無料ダウンロード</a>
				<?php elseif ( $wb_demo ) : ?>
					<a class="wb-btn wb-btn--primary wb-btn--lg" href="<?php echo esc_url( $wb_demo ); ?>" target="_blank" rel="noopener">デモを見る</a>
				<?php else : ?>
					<a class="wb-btn wb-btn--primary wb-btn--lg" href="#examples">表示例を見る</a>
				<?php endif; ?>
				<?php if ( 'HTMLテンプレート' === $wb_category ) : ?>
					<a class="wb-btn wb-btn--ghost wb-btn--lg" href="<?php echo esc_url( get_template_directory_uri() . '/assets/downloads/weblock-template-' . str_replace( 'demo-', '', $wb_slug ) . '.zip' ); ?>" download>zipでダウンロード</a>
				<?php endif; ?>
				<?php if ( in_array( $wb_slug, array( 'kisaragi', 'seseragi' ), true ) ) : ?>
					<a class="wb-btn wb-btn--ghost wb-btn--lg" href="<?php echo esc_url( home_url( '/' . $wb_slug . '/' ) ); ?>" target="_blank" rel="noopener">公式サイトへ</a>
				<?php endif; ?>
				<?php if ( $wb_is_theme && $wb_child_download ) : ?>
					<a class="wb-btn wb-btn--ghost wb-btn--lg" href="<?php echo esc_url( $wb_child_download ); ?>">子テーマをダウンロード</a>
				<?php endif; ?>
			</div>
			<?php if ( $wb_features ) : ?>
				<ul class="wb-hero__points">
					<?php foreach ( array_filter( array_map( 'trim', explode( "\n", $wb_features ) ) ) as $wb_feature ) : ?>
						<li><?php echo esc_html( $wb_feature ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</section>

	<section class="wb-section" id="examples">
		<div class="wb-container wb-container--narrow">
			<div class="wb-content wb-product-content">
				<?php if ( ( $wb_is_theme || $wb_is_tool ) && has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'large', array( 'class' => 'wb-detail__thumb' ) ); ?>
				<?php endif; ?>
				<h2 class="wb-section__title">プロダクト概要</h2>
				<?php
				$wb_body = get_the_content();
				if ( false !== strpos( $wb_body, '## ' ) ) {
					$wb_lines = explode( "\n", $wb_body );
					$wb_out = array();
					$wb_in_list = false;
					foreach ( $wb_lines as $wb_line ) {
						$wb_line = rtrim( $wb_line );
						if ( 0 === strpos( $wb_line, '## ' ) ) {
							if ( $wb_in_list ) { $wb_out[] = '</ul>'; $wb_in_list = false; }
							$wb_out[] = '<h3>' . esc_html( substr( $wb_line, 3 ) ) . '</h3>';
						} elseif ( 0 === strpos( $wb_line, '- ' ) ) {
							if ( ! $wb_in_list ) { $wb_out[] = '<ul>'; $wb_in_list = true; }
							$wb_out[] = '<li>' . esc_html( substr( $wb_line, 2 ) ) . '</li>';
						} elseif ( '' === trim( $wb_line ) ) {
							if ( $wb_in_list ) { $wb_out[] = '</ul>'; $wb_in_list = false; }
						} else {
							if ( $wb_in_list ) { $wb_out[] = '</ul>'; $wb_in_list = false; }
							$wb_out[] = '<p>' . esc_html( $wb_line ) . '</p>';
						}
					}
					if ( $wb_in_list ) { $wb_out[] = '</ul>'; }
					$wb_body = implode( "\n", $wb_out );
					$wb_body = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $wb_body );
					echo $wb_body; // phpcs:ignore
				} else {
					the_content();
				}
				?>
			</div>
		</div>
	</section>

	<section class="wb-section wb-section--gray" id="spec">
		<div class="wb-container wb-container--narrow">
			<h2 class="wb-section__title">仕様・料金</h2>
			<div class="wb-table-wrap">
				<table class="wb-table wb-spec-table">
					<tbody>
						<tr><th>プロダクト名</th><td><?php the_title(); ?></td></tr>
						<?php if ( $wb_category ) : ?><tr><th>カテゴリ</th><td><?php echo esc_html( $wb_category ); ?></td></tr><?php endif; ?>
						<?php if ( $wb_price ) : ?><tr><th>料金</th><td><?php echo esc_html( $wb_price ); ?><?php echo $wb_is_free ? '（全機能を無料で使えます）' : ''; ?></td></tr><?php endif; ?>
						<?php if ( 'HTMLテンプレート' === $wb_category ) : ?>
							<tr><th>形式</th><td>HTMLテンプレート（index.html＋画像、zip配布）</td></tr>
							<tr><th>利用範囲</th><td>商用利用可（再配布・転売は不可）</td></tr>
						<?php elseif ( $wb_is_tool ) : ?>
							<tr><th>利用方法</th><td>ブラウザでそのまま使えます（インストール不要）</td></tr>
							<tr><th>会員登録</th><td>不要</td></tr>
						<?php elseif ( $wb_is_theme ) : ?>
							<tr><th>動作環境</th><td>WordPress 6.3以上／PHP 7.4以上</td></tr>
							<tr><th>対応エディタ</th><td>ブロックエディター完全対応（トップページもブロックで構築）</td></tr>
							<?php if ( $wb_demo ) : ?><tr><th>デモ</th><td><a href="<?php echo esc_url( $wb_demo ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $wb_demo ); ?></a></td></tr><?php endif; ?>
						<?php else : ?>
							<?php
							$wb_env = 'WordPress 6.0以上／PHP 7.4以上';
							$wb_theme_note = 'テーマ不問';
							if ( 'afiblock' === $wb_slug ) { $wb_env .= '、ブロックエディター（Gutenberg）専用'; $wb_theme_note = 'テーマ不問（どのテーマでも同じ見た目で使えます）'; }
							if ( 'custom-fields' === $wb_slug ) { $wb_theme_note = 'テーマ不問（表示はテーマのテンプレート側で実装します）'; }
							?>
							<tr><th>動作環境</th><td><?php echo esc_html( $wb_env ); ?></td></tr>
							<tr><th>対応テーマ</th><td><?php echo esc_html( $wb_theme_note ); ?></td></tr>
						<?php endif; ?>
						<?php if ( $wb_version ) : ?><tr><th>現在のバージョン</th><td><?php echo esc_html( $wb_version ); ?></td></tr><?php endif; ?>
						<?php if ( $wb_updated ) : ?><tr><th>更新日</th><td><?php echo esc_html( date_i18n( 'Y年n月j日', strtotime( $wb_updated ) ) ); ?></td></tr><?php endif; ?>
						<?php if ( 'HTMLテンプレート' !== $wb_category ) : ?><tr><th>利用範囲</th><td>ご自身のサイトであれば複数サイトで利用可</td></tr><?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="wb-content wb-mt">
				<h2><?php echo $wb_is_tool ? '使い方' : 'インストール方法'; ?></h2>
				<?php if ( $wb_is_theme ) : ?>
					<ol>
						<li>zipファイルをダウンロードします</li>
						<li>管理画面「外観 ＞ テーマ ＞ 新規追加 ＞ テーマのアップロード」からzipを選択してインストールし、有効化します</li>
						<?php if ( 'kisaragi' === $wb_slug ) : ?><li>管理画面「KISARAGI」メニューからデモコンテンツをインポートすると、トップページ・サンプル記事・メニュー・ウィジェットが設定されます</li><?php else : ?><li>子テーマも合わせてインストールし、子テーマを有効化してください（カスタマイズは子テーマ側で行います）</li><?php endif; ?>
						<li>テーマカラーやフォント、ヘッダー・フッターはカスタマイザーで、ページの中身はブロックエディタで自由に編集できます</li>
					</ol>
				<?php elseif ( 'HTMLテンプレート' === $wb_category ) : ?>
					<ol>
						<li>「サイトを見る」で実際の表示を確認します</li>
						<li>「zipでダウンロード」からテンプレート一式（index.html・画像・README）を取得します</li>
						<li>zipを解凍し、index.html のテキストや画像を差し替えて使います</li>
						<li>サーバーにアップロードすれば、そのままホームページとして公開できます。商用利用可（再配布・転売は不可）</li>
					</ol>
				<?php elseif ( 'Webアプリ' === $wb_category ) : ?>
					<?php
					$wb_app_steps = array(
						'schedule' => array( '「Webアプリを開く」から日程調整ページを開きます', 'タイトルと候補期間・時間帯を設定して作成すると、専用URLが発行されます', 'URLを参加者に共有すると、誰でも匿名で希望日時を登録できます（リンクは30日間有効）' ),
						'poll' => array( '「Webアプリを開く」から投票ページを開きます', 'タイトルと選択肢（2〜20個）を入力して作成すると、専用URLが発行されます', 'URLを共有すると、誰でも匿名で投票できます（リンクは30日間有効）' ),
						'css-animations' => array( '「Webアプリを開く」からCSSアニメーション集を開きます', '検索・カテゴリで目的のアニメーションを探し、プレビューで動きを確認します', 'ソースコードをコピーして、自分のサイトに貼り付けて使えます' ),
						'ephemeral-studio' => array( '「ゲームで遊ぶ」からEphemeral Studioを開きます', 'ガチャやタイピング道場など、好きなゲームを選んでそのまま遊べます', '会員登録すると、図鑑や記録が保存され、ポイントやトロフィーが集まります' ),
					);
					$wb_app_step = $wb_app_steps[ $wb_slug ] ?? array( '「Webアプリを開く」からそのまま使えます。インストールや会員登録は不要です' );
					?>
					<ol>
						<?php foreach ( $wb_app_step as $wb_line ) : ?><li><?php echo esc_html( $wb_line ); ?></li><?php endforeach; ?>
					</ol>
				<?php else : ?>
					<ol>
						<li>zipファイルをダウンロードします</li>
						<li>管理画面「プラグイン ＞ 新規追加 ＞ プラグインのアップロード」からzipを選択してインストール</li>
						<?php
						$wb_steps = array(
								'afiblock' => array( '有効化すると、ブロック追加画面にWeBlock Blocksのブロックが追加されます', 'ブロックを追加して、表示されているブロックに直接文字を入力すれば完成です。色や文字サイズは右側パネルで調整できます' ),
								'forum' => array( '有効化すると、管理画面に「フォーラム」メニューが追加されます', 'フォーラムを作成し、固定ページにショートコード [weblock_forum] を貼ると掲示板が表示されます' ),
								'membership' => array( '有効化すると、管理画面に「メンバーシップ」メニューが追加されます', 'ログイン・会員登録・マイページのショートコードを固定ページに貼って使います' ),
								'custom-fields' => array( '有効化すると、管理画面に「カスタムフィールド」メニューが追加されます', 'フィールドグループを作成し、表示条件（投稿タイプなど）を指定すると、投稿編集画面に入力欄が表示されます。値はテーマのテンプレートから get_field() などで表示できます' ),
								'contact' => array( '有効化すると、管理画面に「コンタクト」メニューが追加されます', 'フォームを作成し、ショートコードを固定ページに貼るとフォームが表示されます' ),
								'complete-seo' => array( '有効化すると、管理画面に「WeBlock SEO」メニューが追加されます', 'タイトル形式やOGP、GTM・GA4などを設定します。記事ごとのSEO設定は投稿編集画面から行えます' ),
								'toc' => array( '有効化すると、管理画面に「TOC」メニューが追加されます', '設定で自動挿入を有効にすると、見出しのある記事に目次が自動で表示されます' ),
								'search' => array( '有効化すると、ブロック追加画面に「サーチ」ブロックが追加されます', 'ブロックまたはショートコード [weblock_search] を設置し、対象の投稿タイプや絞り込み項目を設定します' ),
								'sitemap' => array( '有効化すると、管理画面に「サイトマップ」メニューが追加されます', '対象の投稿タイプを選ぶと、/sitemap.xml が自動で生成されます' ),
							);
						$wb_step = $wb_steps[ $wb_slug ] ?? array( '有効化すると、管理画面に機能が追加されます', '管理画面の設定から使い始められます' );
						?>
						<li><?php echo esc_html( $wb_step[0] ); ?></li>
						<li><?php echo esc_html( $wb_step[1] ); ?></li>
					</ol>
				<?php endif; ?>
				<p class="wb-btn-row">
					<?php if ( $wb_download ) : ?>
						<a class="wb-btn wb-btn--primary" href="<?php echo esc_url( $wb_download ); ?>">無料ダウンロード</a>
					<?php elseif ( 'HTMLテンプレート' === $wb_category ) : ?>
						<a class="wb-btn wb-btn--primary" href="<?php echo esc_url( get_template_directory_uri() . '/assets/downloads/weblock-template-' . str_replace( 'demo-', '', $wb_slug ) . '.zip' ); ?>" download>zipでダウンロード</a>
					<?php elseif ( $wb_demo ) : ?>
						<a class="wb-btn wb-btn--primary" href="<?php echo esc_url( $wb_demo ); ?>" target="_blank" rel="noopener">デモを見る</a>
					<?php endif; ?>
					<a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/faq/' ) ); ?>">よくある質問</a>
					<a class="wb-btn wb-btn--ghost" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">お問い合わせ</a>
				</p>
			</div>
		</div>
	</section>

	<?php if ( $wb_history ) : ?>
	<section class="wb-section" id="history">
		<div class="wb-container wb-container--narrow">
			<h2 class="wb-section__title">バージョン履歴</h2>
			<ul class="wb-history">
				<?php foreach ( $wb_history as $wb_h ) : ?>
					<li>
						<p class="wb-history__meta"><strong>v<?php echo esc_html( $wb_h['version'] ); ?></strong><?php if ( ! empty( $wb_h['date'] ) ) : ?> <time><?php echo esc_html( date_i18n( 'Y年n月j日', strtotime( $wb_h['date'] ) ) ); ?></time><?php endif; ?></p>
						<?php if ( ! empty( $wb_h['changelog'] ) ) : ?><div class="wb-history__body"><?php echo wp_kses_post( wpautop( $wb_h['changelog'] ) ); ?></div><?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<?php foreach ( array( 'プラグイン' => '他のWordPressプラグイン', 'テーマ' => '他のWordPressテーマ', 'Webアプリ' => '他のWebアプリ', 'HTMLテンプレート' => '他のHTMLテンプレート' ) as $wb_cat => $wb_cat_title ) :
		$wb_others = new WP_Query( array(
			'post_type'      => 'wb_plugin',
			'posts_per_page' => 3,
			'post__not_in'   => array( get_the_ID() ),
			'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'meta_query'     => array( array( 'key' => '_wb_category', 'value' => $wb_cat ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		) );
		if ( $wb_others->have_posts() ) :
			?>
			<section class="wb-section">
				<div class="wb-container">
					<h2 class="wb-section__title"><?php echo esc_html( $wb_cat_title ); ?></h2>
					<div class="wb-grid wb-grid--3">
						<?php
						while ( $wb_others->have_posts() ) :
							$wb_others->the_post();
							get_template_part( 'template-parts/plugin-card' );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
			<?php
		endif;
	endforeach;
endwhile;

get_footer();
