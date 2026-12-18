# WeBlock Custom Fields

ACFのようなカスタムフィールドを簡単に作れるWordPressプラグイン。ACF Proで有料の機能（リピーター、フレキシブルコンテンツ、ギャラリー、オプションページ、クローン、関係フィールド）も全て無料。

## 使い方

1. 管理画面「カスタムフィールド」→「新規追加」でフィールドグループを作成
2. フィールドを追加し、表示条件（投稿タイプ・固定ページ・テンプレート・ロール・オプションページ）を設定
3. テンプレートで取得:

```php
<?php $value = get_field( 'field_name' ); ?>
<?php the_field( 'field_name' ); ?>
<?php $option = get_field( 'site_tel', 'option' ); ?>

<?php if ( have_rows( 'repeater_name' ) ) : ?>
  <?php while ( have_rows( 'repeater_name' ) ) : the_row(); ?>
    <p><?php the_sub_field( 'sub_name' ); ?></p>
  <?php endwhile; ?>
<?php endif; ?>
```

ショートコード: `[weblock_field name="field_name"]`

## ACFからの移行

管理画面「カスタムフィールド」→「インポート / 移行」から、DB内のACFフィールドグループをワンクリック移行、またはACFのJSONエクスポートファイルをインポートできます。値は同じフィールド名の投稿メタに保存されているため、移行後もそのまま取得できます。ACFが有効な間は互換関数は定義されず競合しません。

## 制限（v1.0.0）

- 条件分岐（フィールドの表示/非表示ロジック）は未対応
- 関係フィールドの選択UIはセレクトボックス（検索付きUIは今後）
- ACFクローンの移行は、クローン元キーを説明欄に記録（管理画面でクローン元グループを再指定）
- フレキシブルコンテンツのDB移行では、レイアウトへのサブフィールド振り分けが不完全な場合あり（JSONインポート推奨）
