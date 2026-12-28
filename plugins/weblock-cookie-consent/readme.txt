=== WeBlock Cookie Consent ===
Contributors: weblock
Tags: cookie, consent, gdpr, ccpa, privacy
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

電気通信事業法の外部送信規律・GDPR/ePrivacy・CCPA/CPRA（GPC対応）に配慮したCookie同意バナー。同意前スクリプト遮断、カテゴリ別同意、同意ログ、Google Consent Mode対応。完全無料。

== Description ==

WeBlock Cookie Consent は、Cookie同意バナーを表示し、訪問者の同意状態に応じてスクリプトの実行を制御するプラグインです。

* **同意前スクリプト遮断** - 解析・広告スクリプトを `type="text/plain" data-wbcookie="analytics"` 形式で書くと、同意するまで実行されません
* **カテゴリ別同意** - 必須／機能／解析／広告の4カテゴリごとに同意・拒否を選択できます
* **同意ログ** - 同意ID・選択内容・モード・GPC信号をデータベースに記録します
* **法規制対応** - オプトイン（GDPR/ePrivacy）／オプトアウト（CCPA/CPRA）モード切替、GPC（Global Privacy Control）信号の尊重、Google Consent Mode v2 連携
* **撤回導線** - 「Cookie設定」ボタンの常時表示、またはショートコード `[wbcookie_settings]` で再設定できます

== 旧バージョンからの引き継ぎ ==

このプラグインは、旧フォルダ名で配布していた旧バージョン（0.0.5まで）の後継です。
設定（option `wbcookie_settings` / `wbcookie_db_version`）と同意ログ（テーブル `{prefix}wbcookie_log`）は
旧バージョンと同一の保存先を使うため、有効化するだけで自動的に引き継がれます。
旧バージョンが有効化されている環境でこのプラグインを有効化すると、旧バージョンは自動的に無効化されます。

== Changelog ==


= 1.0.0 =
* リリースしました。
= 0.1.1 =
* 管理画面のサイドバーメニューを1つに統一し、ページ移動はヘッダーのタブで行うようにしました。
* 設定画面ヘッダーのロゴを白バージョンに変更しました。

= 0.1.0 =
* 後継プラグインとして新規リリース。フォルダ名・テキストドメインをプロダクト名に合わせました。設定と同意ログは旧バージョンから自動で引き継がれます。
