=== WeBlock XML Sitemap ===
Contributors: weblock
Tags: sitemap, xml sitemap, html sitemap, seo
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

XMLサイトマップ（インデックス＋投稿タイプ別分割）とHTMLサイトマップを生成する完全無料プラグイン。

== Description ==

WeBlock XML Sitemap は、検索エンジン向けのXMLサイトマップと、訪問者向けのHTMLサイトマップの両方を作れる完全無料プラグインです。

**XMLサイトマップ**

* /sitemap.xml をサイトマップインデックスとして出力（このプラグインが所有）
* 投稿タイプ別に /sitemap-post.xml、/sitemap-page.xml のように分割（カスタム投稿タイプ対応）
* 1ファイルあたりの上限（初期1000件）を超えたら番号分割
* lastmod・changefreq・priority（投稿タイプ別に設定可能）
* トップページと投稿タイプアーカイブURL（/sitemap-main.xml）
* 除外ID指定、noindex投稿の自動除外
* robots.txt への Sitemap 行追加、WP標準サイトマップの無効化

**HTMLサイトマップ**

* ショートコード `[weblock_sitemap]` とブロックで表示
* 投稿タイプ別／カテゴリ別のグループ表示、アクセントカラー設定

他のSEOプラグインのサイトマップ機能と併用する場合は、どちらか一方を無効にしてください。

== Installation ==

1. プラグインをアップロードして有効化します。
2. 設定 → サイトマップ で対象投稿タイプなどを設定します。
3. /sitemap.xml を Search Console に登録します。

== Changelog ==

= 0.0.2 =
* 管理画面にWeBlock共通UIデザインを適用（ベータ版）。

= 1.0.0 =
* 初回リリース。
