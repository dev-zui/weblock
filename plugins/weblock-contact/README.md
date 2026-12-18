# WeBlock Contact

確認画面・自動返信・送信履歴・Cloudflare Turnstile / Google reCAPTCHA 対応のお問い合わせフォームプラグイン。全機能無料。

## 使い方

1. 有効化するとサンプルフォーム「お問い合わせ」が作成されます。
2. 管理画面「コンタクト」でフォームを作成・編集（フィールド追加・削除・並び替え、必須、プレースホルダー）。
3. `[weblock_contact id="フォームID"]` をページに貼り付け。
4. 「コンタクト → 設定」で送信元、Turnstile / reCAPTCHA キー、アクセントカラー等を設定。各フォームで CAPTCHA の種類を選択。

## 機能

- フィールド: テキスト / メール / 電話 / テキストエリア / 選択 / チェックボックス / ラジオ / 日付 / ファイル添付（拡張子・サイズ制限）/ 同意チェック
- 確認画面 → 完了画面（切替可）、JS＋サーバー両方のバリデーション（日本語エラー）
- 管理者通知メール（テンプレート置換 `{フィールド名}` `{all_fields}` `{form_title}` `{site_name}` `{date}`、Reply-To、添付）＋自動返信メール
- 送信履歴: 一覧・詳細・CSVエクスポート（UTF-8 BOM付き）・削除
- スパム対策: ハニーポット、送信間隔制限、Turnstile / reCAPTCHA v2・v3 サーバー側検証

## 構成

- `weblock-contact.php` — メイン
- `includes/core.php` — CPT・設定・フィールド定義
- `includes/admin.php` — フォームビルダー・設定画面
- `includes/entries.php` — 送信履歴・CSV
- `includes/frontend.php` — ショートコード・検証・CAPTCHA・メール送信
- `assets/` — CSS / JS

## 制限

- 添付ファイルはメール添付後に一時ファイルを削除します（履歴にはファイル名のみ保存）。
- reCAPTCHA のキーは v2 / v3 で別々のため、使うバージョンのキーを登録してください。
- CAPTCHA キーが未設定のフォームでは認証をスキップします（送信を止めないため）。
