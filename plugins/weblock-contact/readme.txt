=== WeBlock Contact ===
Contributors: weblock
Tags: contact form, form, turnstile, recaptcha, mail
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

確認画面・自動返信・送信履歴・Turnstile / reCAPTCHA対応のお問い合わせフォームプラグインです。全機能を無料で使えます。

== Description ==

管理画面「コンタクト」でフォームを作成し、ショートコード `[weblock_contact id=""]` で表示します。有効化時にサンプルフォームを1件作成します。

主な機能:

* フィールド: テキスト / メール / 電話 / テキストエリア / 選択 / チェックボックス / ラジオ / 日付 / ファイル添付 / 同意チェック。必須・プレースホルダー設定、追加・削除・並び替え（ドラッグ＆ドロップ）
* 確認画面 → 送信完了画面の2ステップ（フォームごとに切替可）
* 管理者宛通知メール（宛先・件名・本文テンプレート、{フィールド名} / {all_fields} 置換、Reply-Toに送信者メール、添付ファイル対応）
* 送信者への自動返信メール（ON/OFF、件名・本文テンプレート）
* 送信履歴をDB保存（一覧・詳細・CSVエクスポート・削除）
* URLパラメータによる初期値指定（?wbc_フィールド名=値。選択項目は選択肢にある値のみ有効、複数は & で連結）
* 条件分岐表示（指定フィールドが特定の値のときだけ表示。非表示の間は必須チェック・送信対象外）
* スパム対策: ハニーポット、送信間隔制限、Cloudflare Turnstile、Google reCAPTCHA v2 / v3（キー設定＋フォームごとに有効化、サーバー側検証）

== Installation ==

1. プラグインをアップロードして有効化します。
2. 管理画面「コンタクト」でフォームを作成します。
3. ショートコードを固定ページ等に貼り付けます。
4. Turnstile / reCAPTCHAを使う場合は「コンタクト → 設定」にキーを登録し、各フォームで有効化します。

== Changelog ==

= 0.0.6 =
* URLパラメータによる初期値指定と、条件分岐表示を追加。
* フォーム一覧画面の列幅崩れを修正。

= 0.0.3 =
* 管理画面をWeBlock共通UIデザイン（黒ヘッダーバー＋白カード）に刷新。

= 1.0.0 =
* 初回リリース。
