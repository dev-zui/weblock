# WeBlock Site Search

キーワード・タクソノミー・カスタムフィールド・期間で絞り込める検索フォームを、ブロック／ショートコードで設置できる無料WordPressプラグインです。

## 使い方

### ブロック
ブロック追加画面で「検索フォーム（WeBlock Site Search）」を追加し、右側パネルで投稿タイプ・タクソノミー・カスタムフィールドキーなどを設定します。

### ショートコード

```
[weblock_search post_type="wb_plugin" meta_key="_wb_category"]
```

| 属性 | 既定値 | 説明 |
| --- | --- | --- |
| post_type | post | 検索対象の投稿タイプ |
| taxonomy | （なし） | 絞り込みに使うタクソノミー（例: category） |
| meta_key | （なし） | 絞り込みに使うカスタムフィールドキー。選択肢は登録済みの値から自動取得 |
| control | checkbox | 絞り込みの表示形式（checkbox / radio / select） |
| show_keyword | true | キーワード欄の表示 |
| show_date | false | 期間（開始日〜終了日）の表示 |
| show_taxonomy | true | タクソノミー絞り込みの表示 |
| show_meta | true | カスタムフィールド絞り込みの表示 |
| show_all | false | 未検索時も全件表示する |
| per_page | 12 | 結果の表示件数 |
| title | （なし） | フォームの見出し |

検索はGET送信で同一ページに結果グリッド（サムネイル16:9・タイトル・抜粋）を表示します。管理画面設定はありません。

## 動作環境
WordPress 6.0以上 / PHP 7.4以上

## ライセンス
GPL-2.0-or-later
