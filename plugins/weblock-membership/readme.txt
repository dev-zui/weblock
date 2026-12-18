=== WeBlock Membership ===
Contributors: weblock
Tags: membership, login, register, mypage, member
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

会員登録・ログイン・マイページ・会員限定コンテンツをショートコードで追加できる、シンプルな会員機能プラグインです。

== Description ==

有効化すると、ログイン（/login/）・会員登録（/register/）・マイページ（/mypage/）の固定ページを自動で作成します（既存ページは上書きしません）。

ショートコード:

* `[weblock_login]` — ログインフォーム
* `[weblock_register]` — 会員登録フォーム
* `[weblock_mypage]` — マイページ（プロフィール編集・アバター・ログアウト）
* `[weblock_member_only]…[/weblock_member_only]` — 会員限定コンテンツ

主な機能:

* 会員登録（ユーザー名 / メール / パスワード8文字以上）、登録後自動ログイン
* メール認証（任意）— 認証リンクをクリックするまでログイン不可
* ログイン（ユーザー名またはメール、ログイン保持、パスワード再発行リンク）
* マイページ — 表示名・メール・パスワード変更（現在のパスワード確認必須）、アバター画像アップロード
* 購読者は管理画面に入れずマイページへ戻し、管理バーを非表示（設定で変更可）
* 設定 — 登録受付ON/OFF、新規会員の権限、メール認証、ログイン後の移動先、アクセントカラー
* WeBlock Forum が有効な場合、マイページにフォーラムへのリンクを表示

== Installation ==

1. プラグインをアップロードして有効化します。
2. ログイン / 会員登録 / マイページの固定ページが自動で作成されます。
3. 管理画面「メンバーシップ」で設定を調整してください。

== Changelog ==

= 0.0.2 =
* 管理画面を WeBlock 共通UIデザイン（黒ヘッダーバー＋白カード）に刷新。

= 1.0.0 =
* 初回リリース。
