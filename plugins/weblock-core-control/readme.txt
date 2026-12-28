=== WeBlock Core Control ===
Contributors: weblock
Tags: permalink, performance, disable, core, url
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPressコア機能の停止と、投稿タイプごとのパーマリンク自由化ができる完全無料プラグイン。初期状態では何も変更しません。

== Description ==

WeBlock Core Control は、WordPressの不要なコア機能を止めて高速化したり、投稿タイプごとにURL構造を自由に設定したりできるプラグインです。全機能が完全無料で、初期状態では何も変更しません（すべてオフ）。

**コア機能の停止**
* 絵文字スクリプト / CSS、oEmbed、REST APIリンク、RSD、wlwmanifest、generatorタグ、フィードリンクの削除
* jQuery Migrate、ブロックライブラリCSS、グローバルスタイル、Duotone SVGフィルターの停止
* XML-RPC無効化、セルフピンバック停止
* リビジョン数の制限、自動保存間隔、ハートビート制御
* 日付 / 著者 / 検索結果 / 添付ファイル / カテゴリー / タグ アーカイブの404化
* カテゴリーベース（/category/）の除去

**パーマリンク自由化**
* 投稿タイプごとにURL構造を設定（例: news/%category%/%postname%/）。使えるタグは %postname% %post_id% %category% %year% %monthnum% %day%
* タクソノミーのURLベースを変更（空欄にすれば /update/ のようなターム名だけのURLに）
* アーカイブ /news/、カテゴリー /update/、記事 /news/update/sample/ のような階層URLが作れます
* 変更前のURLからは301リダイレクト。複数カテゴリーの記事はメインカテゴリーのURLに一本化され、他カテゴリー経由のURLは301リダイレクトされます
* カテゴリー名と投稿・固定ページのスラッグが同じ階層で衝突する場合は、アラートが出て保存・公開できません

== Installation ==

1. プラグインをアップロードして有効化します。
2. 管理画面の「Core Control」から設定します。初期状態では何も変更されません。
3. パーマリンクを変更する場合は、設定画面のプレビューでURLを確認してから保存してください。

== Frequently Asked Questions ==

= 有効化しただけでURLや表示が変わりますか？ =

いいえ。すべての設定が初期状態ではオフのため、有効化しただけでは何も変わりません。

= パーマリンクを元に戻せますか？ =

はい。URL構造を空欄にして保存するとWordPress標準のURLに戻ります。変更前のURLからは301リダイレクトされます。

= 固定ページのURLも変更できますか？ =

固定ページは階層URLのままです（対象外）。投稿とカスタム投稿タイプが対象です。

== Changelog ==


= 1.0.0 =
* リリースしました。
= 0.0.3 =
* 設定画面ヘッダーのロゴを白バージョンに変更しました。

= 0.0.2 =
* パーマリンク自由化で、タクソノミーのベースと記事URL構造の先頭が同じ場合（例: ベース news、構造 news/%category%/%postname%/）に記事ページが404になる不具合を修正しました。リライトルールの登録順を修正し、アップデート時にルールを自動再生成します。

= 0.0.1 =
* ベータ版リリースです。
