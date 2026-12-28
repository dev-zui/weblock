=== WeBlock SEO ===
Contributors: weblock
Tags: seo, ogp, sitemap, schema, gtm
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

タイトル・メタ・OGP・サイトマップ・パンくず・構造化データ・計測タグ・リダイレクト・404モニターまで、SEOに必要な設定をこれ1つで。完全無料。

== Description ==

管理画面「コンプリートSEO」からタブ分けで設定できます（基本 / OGP・SNS / サイトマップ / 計測・認証 / リダイレクト / 404モニター）。

主な機能:

* タイトル形式（%title% %site_name% %sep% %tagline%）、区切り文字、トップページタイトル
* メタディスクリプション初期値・形式（%excerpt% 等）
* OGP（デフォルト画像、og:site_name、Facebook App ID）、Twitterカード（種類、@アカウント）
* canonical自動出力、robotsメタ（検索結果・アーカイブ・投稿者・日付・添付ファイル・404のnoindex）
* XMLサイトマップ（/sitemap.xml、投稿タイプ別、除外ID、robots.txtへの追記）
* パンくずリスト ショートコード [weblock_breadcrumb]（BreadcrumbList構造化データ付き）
* 構造化データ JSON-LD（WebSite / Organization / Article）
* 投稿・固定ページごとのSEOメタボックス（タイトル・ディスクリプション・OGP画像・noindex/nofollow・canonical上書き、文字数カウンタと検索結果プレビュー）
* GTMコンテナID（head/bodyスニペット自動出力）、GA4測定ID（gtag.js、二重計測の注意表示）
* Google Search Console / Bing 所有権確認コード
* head / body / footer カスタムコード挿入（管理者のみ）
* リダイレクト管理（301/302、一覧・追加・削除）
* 404モニター（URLと回数を記録、一覧表示、ON/OFF可）

== Installation ==

1. プラグインをアップロードして有効化します。
2. 管理画面「コンプリートSEO」で各タブを設定します。
3. パンくずを表示したい場所に [weblock_breadcrumb] を置きます（テーマのテンプレートでは do_shortcode でも可）。

== Changelog ==

= 1.0.1 =
* トップページのタイトルが「サイト名 ｜ キャッチフレーズ」にならない不具合を修正しました。

= 1.0.0 =
* リリースしました。

= 0.0.6 =
* KISARAGIテーマのSEO設定（投稿ごとのnoindex / canonical、OGPデフォルト画像）を引き継ぐ機能を追加しました。
* KISARAGIテーマのSEO出力がオンの間は、OGP・構造化データの二重出力を自動で防ぎます。
* og:image:width / og:image:height を出力するようにしました。
* 構造化データにBreadcrumbListとWebPage（固定ページ）を追加しました。

= 0.0.5 =
* 設定画面ヘッダーのロゴを白バージョンに変更しました。

= 0.0.2 =
* 管理画面にWeBlock共通UIデザイン（黒ヘッダーバー＋白カード）を適用。

= 1.0.0 =
* 初回リリース。
