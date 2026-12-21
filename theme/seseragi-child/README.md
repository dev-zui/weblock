# SESERAGI Child（v1.0.0）

SESERAGI（親テーマ）の子テーマです。カスタマイズはこの子テーマに書くことで、
親テーマのアップデートで消えません。

## カスタマイズの3つの方法

1. **CSS変数の上書き**（`style.css`）
   `:root{ --ssr-color-main:#0f766e; }` のように書くだけで全体に反映されます。
   変数一覧は親テーマのドキュメントを参照してください。

2. **フックで差し込む**（`functions.php`、推奨）
   `add_action( 'seseragi_header_bar_content', ... )` のように、
   ファイルをコピーせず任意の場所に出力を追加・変更できます。
   例は `functions.php` のコメントにあります。

3. **テンプレート部品の上書き**（`template-parts/`）
   親テーマの `template-parts/` と同じパスにファイルを置くと子テーマ側が優先されます。
   例: `template-parts/header/logo.php`

## 設定の読み書き

```php
$main = Seseragi::get_setting( 'color_main' );       // 設定を読む
Seseragi::overwrite_setting( 'show_sidebar_post', false ); // この表示だけ上書き（保存されない）
```


## 公式サイト用カスタマイズ例（v0.2.0〜）

SESERAGI公式サイト（https://weblock.works/seseragi/）自体が、
この子テーマで作り込んだ実例です。親テーマは素のまま、以下はすべて子テーマ側です。

- `style.css` 後半「公式サイト用カスタマイズ例」: ヒーローの波モチーフ背景、
  数値スタッツのカード化、特徴カードのホバー、FAQの開閉マーカー、黒CTA、
  ヘッダーのぼかしとメニュー下線アニメーションなど（トップ固有分は `body.home` にスコープ）
- `functions.php` 後半: フッターへの一文差し込み（`seseragi_before_copyright` フック）と
  スクロール表示アニメーション用JSの読み込み
- `assets/js/official.js`: ふわっと表示する控えめなアニメーション
  （`prefers-reduced-motion` 配慮、JS無効でも表示は壊れません）

自分のサイトで使うときは、不要な部分を消してから使ってください。
