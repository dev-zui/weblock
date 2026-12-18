# WeBlock XML Sitemap

XMLサイトマップ（インデックス＋投稿タイプ別分割）とHTMLサイトマップ（ショートコード・ブロック）を生成する完全無料のWordPressプラグイン。

## 機能

- **XML**: `/sitemap.xml` はサイトマップインデックス。`/sitemap-main.xml`（トップ＋アーカイブ）、`/sitemap-{type}.xml`、上限超過時は `/sitemap-{type}-{n}.xml` に番号分割（初期上限1000件）
- 対象投稿タイプ選択（公開タイプ、カスタム投稿タイプ対応）、除外ID、noindex投稿の自動除外（`_wbcs_noindex` メタ尊重）
- lastmod / changefreq / priority は投稿タイプ別に設定可能
- robots.txt への Sitemap 行追加（ON/OFF）、WP標準サイトマップ無効化（ON/OFF、初期ON）
- **HTML**: `[weblock_sitemap]`（`groupby="type|category"`、`types="post,page"`）と動的ブロック `weblock/sitemap`。投稿タイプ別／カテゴリ別リンク一覧、アクセントカラー設定（初期 `#c80100`）
- 設定画面1画面（XML／HTML／詳細）。保存時に rewrite ルールをフラッシュ

## 注意

- `/sitemap.xml` はこのプラグインが所有します。他のSEOプラグインのサイトマップ機能と併用する場合はどちらか一方を無効にしてください。
- 画像・動画サイトマップ、タクソノミー（カテゴリ・タグ）アーカイブのXML出力には未対応です。

## 要件

WordPress 6.0+ / PHP 7.4+、GPL-2.0-or-later
