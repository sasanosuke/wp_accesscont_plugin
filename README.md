# WP Access Control Notice

WordPressの公開画面を、用途に合わせた案内ページへ切り替える軽量プラグインです。**サイトのデータは変更せず**、設定をOFFにすると通常表示に戻せます。

> **重要:** 本プラグインは「表示制御」です。認証・機密情報の保護・WAF・ベーシック認証の代わりにはなりません。アップロードファイルや独自APIは公開されたままの可能性があります。

## 主な機能

- HTTP応答モード: お知らせ（200）、メンテナンス（503）、公開終了（410）、Not Found（404）、閲覧制限（403）、旧方式（トップ200・その他410）
- 閲覧者別の表示: 管理者（`manage_options`権限あり）／それ以外のログイン者／未ログイン者
- 日英併記の案内メッセージを設定画面から編集
- WordPress管理画面とログイン画面は遮断しない
- 案内対象ユーザーに対してWordPress REST APIを制限し、未ログイン者に案内を出す場合は標準サイトマップを無効化
- 既存の投稿・固定ページ・テーマ・メディアは保持

## 初期設定

**新規インストールは無効（OFF）** が初期値です。案内を使う場合は「設定 → サイト公開制御」でONにします。初期モードは503、管理者・ログインユーザーは通常サイト、未ログインユーザーは案内画面です。

| モード | HTTP応答 | 推奨用途 |
| --- | --- | --- |
| お知らせ | 200 | 一般的な告知（全URL同一内容になるので短期向け） |
| メンテナンス | 503 + Retry-After: 3600 | 一時的な工事・開発中 |
| 公開終了 | 410 | 恒久的な公開終了 |
| Not Found | 404 | URLを存在しない扱いにする |
| 閲覧制限 | 403 | 表示上の制限 |
| 旧方式 | トップ200、その他410 | 既存運用との互換用 |

503の案内にはnoindexを付けず、それ以外の案内ページにはnoindexを付けます。503は長期利用を想定していません。

## インストール

1. [インストール用ZIP](dist/wp-access-control-notice-1.2.0.zip) をダウンロードし、WordPressの「プラグイン → 新規追加 → アップロード」から導入します。または `wp-access-control-notice/` フォルダを `wp-content/plugins/` に配置します。
2. WordPressの「プラグイン」で **WP Access Control Notice** を有効化します。
3. 「設定 → サイト公開制御」でモード、表示対象、メッセージを設定します。
4. 未ログイン者の表示はシークレットウィンドウで、HTTPステータスは開発者ツールなどで確認します。

通常サイトへの復旧は、`/wp-admin/` にログインして設定をOFFにするか、プラグインを無効化します。

### 旧版からの移行

過去のプラグインに保存された `csc_notice_settings` があり、新しい `wac_notice_settings` が未作成の場合、有効化時に設定を引き継ぎます。既存運用中の案内表示、文章、閲覧者区分、モードを保つための互換処理です。

**旧プラグインを無効化してから** 新版を有効化してください。両方を同時に有効化すると表示制御が競合する可能性があります。作業前にファイルとDBのバックアップを取り、移行後に動作を確認してください。移行元データは削除しません。旧プラグインの再有効化は避けてください。

## 制限事項・安全性

- ログイン状態に応じて表示が変わるため、Cloudflare、CDN、フルページキャッシュを適切に除外し、切り替え時にキャッシュを消去してください。PHPのコードより前にキャッシュが応答した場合、プラグインからは制御できません。
- `wp-content/uploads/` の静的ファイル、独自API、キャッシュ済みページ、外部検索エンジンの保存情報を保護する機能はありません。
- 他のプラグインがREST APIや独自サイトマップを提供する場合は、別途その公開範囲を管理してください。
- 本プラグインは認証境界を提供しません。秘密情報や開発中の機密ページには別途適切なアクセス制御を使用してください。
- WordPress本体とプラグインの更新は引き続き必要です。

## 開発・テスト

PHP 7.4以上、WordPress 5.8以上を想定しています。

```bash
php -l wp-access-control-notice/wp-access-control-notice.php
php tests/smoke.php
```

テストはPHP単体によるスモークテストです。実際のWordPress・CDN・キャッシュとの統合動作は環境ごとに検証が必要です。

## English quick start

Download the [installable ZIP](dist/wp-access-control-notice-1.2.0.zip) and upload it under **Plugins → Add New → Upload Plugin**. New installations are disabled by default. Configure visibility and HTTP status under **Settings → サイト公開制御**. This is a display notice, **not a secure authentication layer**. Deactivate older versions before migrating; existing saved options are automatically imported where available.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
