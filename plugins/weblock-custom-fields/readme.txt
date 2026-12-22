=== WeBlock Custom Fields ===
Contributors: weblock
Tags: custom fields, acf, repeater, flexible content, options page
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.0.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

ACFのようなカスタムフィールドを簡単に作れるプラグインです。リピーター・フレキシブルコンテンツ・ギャラリー・設定ページ・クローン・関係フィールドまで全て無料で使えます。

== Description ==

フィールドタイプ:
テキスト / テキストエリア / 数値 / メール / URL / パスワード / WYSIWYG / 画像 / ファイル / ギャラリー / 選択 / チェックボックス / ラジオ / 真偽 / 日付 / カラーピッカー / リンク / 投稿オブジェクト / 関係 / リピーター / フレキシブルコンテンツ / グループ / クローン / タブ / メッセージ

主な機能:

* フィールドグループ管理画面（追加・削除・並び替え・複製、サブフィールド、レイアウト）
* 表示条件（投稿タイプ / 固定ページ / ページテンプレート / ユーザーロール / 設定ページ）
* 設定ページ作成（サイト全体の設定など）
* ACF互換関数: get_field() / the_field() / have_rows() / the_row() / get_sub_field() / the_sub_field() / get_row_layout() / get_field_object() / update_field()（ACF有効時は競合しません）
* ACFからの移行（DB内のACFグループをワンクリック移行、ACF JSONインポート）
* ショートコード [weblock_field name="フィールド名"]
* JSONエクスポート

== Installation ==

1. プラグインをアップロードして有効化します。
2. 管理画面「カスタムフィールド」からフィールドグループを作成してください。

== Changelog ==

= 0.0.7 =
* 投稿タイプとタクソノミーの作成・編集を、一覧とは別のページで行うように変更しました（一覧の「新規追加」ボタンから移動）。
* オプションページを「設定ページ」に名称変更し、フィールドグループ画面内のセクションから独立した管理ページにしました。作成・編集も一覧とは別のページで行います。
* プラグイン自体の「設定」画面を追加しました。投稿タイプ／タクソノミーUIのON/OFF、設定ページUIのON/OFF、WP標準「カスタムフィールド」パネルの非表示、REST APIレスポンスへのフィールド値の追加（weblock_fields）を切り替えられます。
* メニュー構成を変更しました。トップレベルは「フィールドグループ／投稿タイプ／タクソノミー／その他」とし、「設定ページ」「インポート・移行」「設定」は「その他」の中に入れました。

= 0.0.5 =
* プラグイン名を「WeBlock Custom Fields」に変更。

= 1.0.0 =
* 初回リリース。
