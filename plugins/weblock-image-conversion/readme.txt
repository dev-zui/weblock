=== WeBlock Image Conversion ===
Contributors: weblock
Tags: webp, avif, image optimization, 画像圧縮, 高速化
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

アップロードした画像をWebP / AVIFに自動変換してサイトを高速化。既存画像の一括変換とブロックエディタからの変換にも対応。完全無料。

== Description ==

管理画面「Image Conversion」から設定できます。

主な機能:

* アップロード時の自動変換（WebP / AVIF / 両方 / 変換しないを選択可能）
* 画質（1〜100）と最大幅・最大高さ（リサイズ）の設定
* 変換対象の元フォーマット選択（JPEG / PNG / GIF）。透過PNGの透過は保持、アニメーションGIFは自動で対象外
* 元の画像ファイルを残す／削除するの選択
* 既存画像の一括変換（進捗表示付き、少しずつ処理）
* メディアライブラリの各画像から1件ずつ「WebPに変換」「AVIFに変換」
* ブロックエディタの画像ブロック（core/image）のツールバー・サイドバーから変換し、その場で差し替え
* サーバーのWebP / AVIF対応を自動判定し、非対応のフォーマットは無効化して表示
* 変換エンジンはImagick優先、無ければGD。変換に失敗した場合は元の画像をそのまま使います

変換すると添付画像自体が変換後のファイルに差し替わります（添付IDは変わりません）。「両方」設定ではWebPとAVIFの両方を生成し、添付画像はAVIF（非対応時はWebP）になります。

== Installation ==

1. プラグインをアップロードして有効化します。
2. 管理画面「Image Conversion」で変換先フォーマットや画質を設定します。
3. 既存画像は同画面の「既存画像の一括変換」からまとめて変換できます。

== Changelog ==

= 0.0.1 =
* ベータ版リリースです。
