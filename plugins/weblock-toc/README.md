# WeBlock Table of Contents

投稿・固定ページの見出しから目次を自動生成する WordPress プラグイン。完全無料。

- バージョン: 0.0.3（ベータ）
- 必要環境: WordPress 6.0+ / PHP 7.4+
- ライセンス: GPL-2.0-or-later

## 機能

- 見出し（h2〜h6、対象レベル選択可）から目次を自動生成。ID が無い見出しにはアンカーを自動付与（日本語対応・重複回避）
- 表示方法: 最初の見出しの前に自動挿入（投稿タイプ別 ON/OFF）/ ショートコード `[weblock_toc]` / ブロック「目次（WeBlock Table of Contents）」（dynamic block）
- デザイン: タイトル文言、番号（階層 `1. 1-1.` / 通し / なし）、開閉トグル（初期状態・スムーズ開閉）、枠・背景色・アクセントカラー（既定 `#c80100`）・角丸・文字サイズ・階層インデント
- スクロール追従ハイライト（IntersectionObserver）、スムーズスクロール＋ヘッダーオフセット
- 投稿ごとの表示/非表示メタボックス（設定に従う / 表示 / 非表示）
- 最小見出し数、除外見出し（部分一致リスト）
- フロント CSS/JS は目次が描画されるページでのみ enqueue

## 構成

- `weblock-toc.php` — 本体、アセット登録、ブロック登録
- `block.json` — ブロック定義（`weblock/toc`）
- `includes/settings.php` — 設定の既定値・取得・サニタイズ
- `includes/toc.php` — 見出し抽出・アンカー付与・番号付け・ツリー描画・自動挿入・ショートコード・ブロック描画
- `includes/admin.php` — 設定画面（1画面）と投稿メタボックス
- `assets/css/toc.css` / `assets/js/toc.js` / `assets/js/block.js`（フロント・ブロック）
- `assets/admin-ui.css` / `assets/weblock-logo.png` / `assets/weblock-mark.png`（WeBlock共通管理画面UI）/ `assets/css/admin.css`（設定画面の微調整）

## 注意・制限

- 見出しの解析は `the_content` フィルター（優先度8、ブロック展開前）で行うため、ショートコードや再利用ブロックの内部で生成される見出しは目次に含まれません。
- 自動挿入は singular のメインクエリ内のみ。アーカイブ一覧では表示されません。
- ショートコード／ブロックがある記事では自動挿入しません（二重表示防止）。投稿メタボックスで「非表示」にすると手動配置でも表示されません。
- エディター上のブロックプレビューは保存済み本文の見出しから生成します（未保存の見出しは反映されません）。
