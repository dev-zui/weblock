=== WeBlock Update Server ===
Contributors: weblock
Tags: update, auto-update
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WeBlockプロダクトの自前自動更新サーバー（内部用）。

== Description ==

weblock.works に設置し、WeBlockプラグイン・テーマへ自動更新を配信するための内部用プラグインです。プロダクトとして公開するものではありません。

管理画面「更新サーバー」で、プロダクトごとに最新バージョン・zip・対応WPバージョン・検証済みバージョン・PHP要件・変更履歴を登録します。zipは uploads/weblock-updates/ に保存されます。

クライアント側は GET /wp-json/weblock-updates/v1/{slug} で更新情報を取得します。クライアント用共通ファイルは client/weblock-update-checker.php を参照してください。

== Changelog ==

= 1.0.0 =
* 初版。
