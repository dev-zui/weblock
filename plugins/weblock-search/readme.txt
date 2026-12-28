=== WeBlock Site Search ===
Contributors: weblock
Tags: search, filter, form, block
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

キーワード・タクソノミー・カスタムフィールド・期間で絞り込める検索フォームをブロック／ショートコードで設置できます。

== Description ==

WeBlock Site Search は、絞り込み検索フォームを簡単に設置できる無料プラグインです。

* ブロック「検索フォーム（WeBlock Site Search）」とショートコード [weblock_search] に対応
* キーワード検索
* タクソノミー絞り込み（チェックボックス／ラジオボタン／セレクト）
* カスタムフィールド絞り込み（選択肢は登録済みの値から自動取得）
* 期間（開始日〜終了日）絞り込み
* 結果はサムネイル付きグリッドで同一ページに表示、件数・0件メッセージ・条件クリア付き
* 入力フォームは16px以上でスマホでもズームしません

== Installation ==

1. zipファイルをダウンロードします
2. 管理画面「プラグイン > 新規追加 > プラグインのアップロード」からzipを選択してインストール
3. 有効化すると、ブロック追加画面に「検索フォーム」が追加されます

== Frequently Asked Questions ==

= ショートコードの使い方は？ =

[weblock_search post_type="wb_plugin" meta_key="_wb_category"] のように書きます。
post_type（投稿タイプ）、taxonomy（タクソノミー）、meta_key（カスタムフィールドキー）、
control（checkbox / radio / select）、show_keyword / show_date / show_taxonomy / show_meta / show_all（true / false）、
per_page（表示件数）、title（見出し）が指定できます。

== Changelog ==


= 1.0.0 =
* リリースしました。
= 0.0.5 =
* 設定画面ヘッダーのロゴを白バージョンに変更しました。

= 0.0.3 =
* プラグイン名を「WeBlock Site Search」に変更しました（フォルダ名・ブロック名・ショートコード名に変更はありません）。

= 0.0.2 =
* 管理画面にWeBlock共通UIデザインを適用（ベータ版）

= 0.0.1 =
* ベータ版
