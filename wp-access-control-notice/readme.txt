=== WP Access Control Notice ===
Contributors: sasanosuke
Tags: maintenance, coming soon, visibility, closing notice, reversible
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPressサイトの表示をHTTPステータスと閲覧者区分ごとに切り替える、復旧可能な案内表示プラグインです。認証・機密情報保護のためのプラグインではありません。

== Description ==

管理者、その他のログイン者、未ログイン者ごとに「通常サイト」または「案内画面」を選択できます。

HTTPモード：200 OK / 503 Service Unavailable / 410 Gone / 404 Not Found / 403 Forbidden / 旧方式（トップ200・その他410）。

管理画面とログイン画面はそのまま利用できます。固定ページ・投稿・メディア・テーマのデータは変更しません。

== Installation ==

1. wp-access-control-notice.zip をWordPress管理画面の「プラグイン → 新規追加 → アップロード」から導入します。
2. 有効化したら「設定 → サイト公開制御」を開きます。
3. 新規インストールでは初期状態OFFです。設定を確認してONに切り替えます。
4. 別のブラウザやシークレットモードで未ログイン者の表示を確認してください。

== Upgrade Notice ==

以前の版で利用していた設定（csc_notice_settings）が残っており、新しい設定がまだない場合、有効化時に自動移行します。旧プラグインは先に無効化してください。同時有効化は避けてください。

== Frequently Asked Questions ==

= WordPress管理画面へアクセスできますか？ =
はい。/wp-admin/ と /wp-login.php は閉じません。設定をOFFにすると通常サイトに戻ります。

= 本当に非公開になりますか？ =
いいえ。画面の表示制御に限ります。静的ファイル、独自のAPI、CDNキャッシュまで保護するものではありません。機密情報には別途認証制御を導入してください。

= キャッシュを使用できますか？ =
閲覧者ごとに異なる応答を返すため、対象ページのフルページキャッシュやCDNキャッシュを適切に除外し、切り替え後にキャッシュを削除してください。

== Changelog ==

= 1.2.0 =
* 汎用名称、初期文面、設定画面、メタデータへの変更。
* 新規導入は機能OFF。メンテナンス503と未ログイン者向け案内を初期値に設定。
* 以前の設定を引き継ぐ互換処理。
* HTTPモードと閲覧者別の表示制御。
