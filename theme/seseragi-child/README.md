# SESERAGI Child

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
