=== WeBlock Table of Contents ===
Contributors: weblock
Tags: table of contents, toc, headings, anchor, 目次
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

投稿・固定ページの見出しから目次を自動生成。自動挿入・ショートコード・ブロック対応、開閉トグルとスクロール追従ハイライト付き。完全無料。

== Description ==

管理画面「目次（TOC）」から1画面で設定できます。

主な機能:

* 見出し（h2〜h6、対象レベル選択可）から目次を自動生成。IDが無い見出しにはアンカーを自動付与（日本語見出し対応、重複回避）
* 表示方法は3通り: 最初の見出しの前に自動挿入（投稿タイプ別ON/OFF）、ショートコード [weblock_toc]、ブロック「目次（WeBlock Table of Contents）」（サーバーサイドレンダリング）
* デザイン設定: タイトル文言、番号表示（階層番号 1. 1-1. / 通し番号 / なし）、開閉トグル（初期状態 開/閉、スムーズ開閉）、枠・背景色・アクセントカラー・角丸・文字サイズ・階層インデント
* スクロール追従ハイライト（現在位置の見出しをアクティブ表示）
* スムーズスクロール（固定ヘッダー分のオフセット設定）
* 投稿ごとの表示/非表示（編集画面のメタボックス）
* 最小見出し数（満たない記事では非表示）、除外見出し（部分一致、1行1つ）
* フロントのCSS/JSは目次があるページでのみ読み込み

== Installation ==

1. プラグインをアップロードして有効化します。
2. 管理画面「目次（TOC）」で表示・デザインを設定します。
3. 任意の位置に置く場合は [weblock_toc] か目次ブロックを使ってください。

== Changelog ==

= 0.0.3 =
* プラグイン表示名を「WeBlock TOC」から「WeBlock Table of Contents」に変更（フォルダ名・内部slugは変更なし）。

= 0.0.2 =
* 管理画面をWeBlock共通UIデザイン（黒ヘッダーバー＋白カード）に刷新。ベータ版としてバージョンを0.0.2に統一。

= 1.0.0 =
* 初回リリース。
