# WeBlock Core Control

WordPressコア機能の停止（絵文字・oEmbed・不要タグ・アーカイブ無効化など）と、投稿タイプごとのパーマリンク自由化（衝突チェック・旧URL 301リダイレクト付き）ができる完全無料プラグイン。

- 初期状態では何も変更しない（全トグルOFF・URL構造未設定）
- 投稿タイプごとにURL構造を設定可能（`news/%category%/%postname%/` など。タグ: `%postname%` `%post_id%` `%category%` `%year%` `%monthnum%` `%day%`）
- タクソノミーのURLベース変更（空欄で `/update/` 形式）
- 複数カテゴリーはメインカテゴリーURLに一本化（他は301、canonicalも正規URL）
- カテゴリー名と投稿・固定ページのスラッグ衝突は保存・公開・ターム作成時にブロック

## 開発メモ

- 設定は `weblock_core_control_settings` オプション。保存は独自ハンドラ（`admin_post_wbcc_save_settings`）で、衝突時は保存不可。
- 過去のURL設定は `weblock_core_control_permalink_history`（最大10件）、スラッグ変更前のパスは `weblock_core_control_old_paths`（最大500件）に保持して301。
- リライトルールは設定保存・無効化時に `rewrite_rules` オプションを削除して次リクエストで再生成。バージョン変更時も一度だけ削除して再生成する。
- `add_rewrite_rule(..., 'top')` は先頭挿入ではなく登録順に並ぶ。貪欲なタクソノミーベースルール（`^news/(.+?)/?$`）は記事ルールより後に登録すること（0.0.1では逆順で記事が404になった）。順序は「タクソノミーのfeed/page → 記事 → タクソノミーベース」。
- 更新チェッカーの slug は `core-control`。アイコンはテーマ内 `assets/img/products/core-control.png` を参照。

License: GPL-2.0-or-later
