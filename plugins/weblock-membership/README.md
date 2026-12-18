# WeBlock Membership

会員登録・ログイン・マイページ・会員限定コンテンツをショートコードで追加できる WordPress プラグイン。WeBlock（weblock.works）のプロダクト。

## ショートコード

| ショートコード | 内容 |
| --- | --- |
| `[weblock_login]` | ログインフォーム |
| `[weblock_register]` | 会員登録フォーム |
| `[weblock_mypage]` | マイページ（プロフィール編集・アバター・ログアウト） |
| `[weblock_member_only]…[/weblock_member_only]` | 会員限定コンテンツ（未ログイン時はログイン案内） |

有効化時に `/login/` `/register/` `/mypage/` の固定ページを自動作成する（既存ページは上書きしない）。

## 機能

- 会員登録: ユーザー名 / メール / パスワード（8文字以上）、nonce・バリデーション・日本語エラー、登録後自動ログイン
- メール認証（任意・デフォルトOFF）: 認証リンクをクリックするまでログイン不可（wp-login 経由もブロック）
- ログイン: ユーザー名 or メール、ログイン保持、失敗時エラー、パスワード再発行リンク。ログイン済みでログイン/登録ページを開くとマイページへ
- マイページ: 表示名・メール・登録日・アバター、プロフィール編集（メール/パスワード変更は現在のパスワード確認必須）、アバターアップロード（2MB以下）、ログアウト
- WeBlock Forum が有効なら「フォーラム」「自分の投稿（/forum/my/）」リンクを表示
- 購読者は wp-admin（profile.php 含む）に入れずマイページへ、管理バー非表示（設定で変更可）
- 設定（管理画面「メンバーシップ」）: 登録受付、新規会員権限、メール認証、ログイン後移動先、アクセントカラー（`--wbm-accent`、デフォルト `#c80100`）

## 構成

```
weblock-membership/
├── weblock-membership.php   # 本体・有効化処理
├── includes/
│   ├── settings.php         # 設定画面
│   ├── handlers.php         # 登録/ログイン/プロフィール/アバター/メール認証
│   ├── shortcodes.php       # ショートコード描画
│   └── access.php           # 管理画面制限・管理バー
└── assets/
    ├── css/membership.css
    └── js/membership.js     # パスワード表示切替
```

## 要件

WordPress 6.0+ / PHP 7.4+、GPL-2.0-or-later
