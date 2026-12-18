# WeBlock Forum

シンプルで軽いWordPressフォーラムプラグイン。WeBlockのプロダクトとして提供し、weblock.worksでも実際に使います。

- Version: 1.0.0
- Requires: WordPress 6.0+, PHP 7.4+
- License: GPL-2.0-or-later

## 機能

- フォーラム（`wb_forum`）／トピック（`wb_topic`、meta `_wbf_forum_id`）／返信（WPコメント）
- トピックmeta: `_wbf_sticky` / `_wbf_solved` / `_wbf_closed` / `_wbf_views` / `_wbf_last_activity`
- 解決済み切替（作成者・管理者）、固定・クローズ（管理者）、自分の投稿の編集・削除
- 返信メール通知（トピック作成者へ、設定でON/OFF）
- ゲスト投稿（設定、承認制）、キーワード検索、ページネーション
- ショートコード `[weblock_forum]`
- 設定: ゲスト投稿可否、返信メール通知、1ページのトピック数、アクセントカラー（`--wbf-accent`、デフォルト `#c80100`）

## URL

| URL | 内容 |
|---|---|
| `/forum/` | フォーラム一覧 |
| `/forum/{forum-slug}/` | トピック一覧 |
| `/forum/topic/{topic-slug}/` | トピック詳細 |
| `/forum/my/` | 自分の投稿（ログイン必須） |

テンプレートはプラグイン内 `templates/` を `template_include` で読み込み、テーマの `get_header()` / `get_footer()` で包みます。

## 有効化時

- リライトルールをフラッシュ
- フォーラムが1件も無ければ「不具合の報告（bug-report）」「使い方の質問（questions）」「要望・リクエスト（requests）」を作成

## 開発

ビルド不要。PHP + 素のCSS/JSのみ。

```bash
node --check assets/js/forum.js
```
