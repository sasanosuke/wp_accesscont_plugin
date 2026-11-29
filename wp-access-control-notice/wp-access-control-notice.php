<?php
/**
 * Plugin Name: WP Access Control Notice
 * Description: Switch public WordPress pages to a configurable notice by HTTP status and viewer group. This is display control, not authentication.
 * Version: 1.2.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Community Contributors
 * License: GPL-2.0-or-later
 * Text Domain: wp-access-control-notice
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * New installs start disabled; administrators and other signed-in users
 * can preview the original site when the notice is switched on.
 */
function wac_notice_defaults() {
    return array(
        'enabled'            => '0',
        'response_mode'      => 'maintenance',
        'audience_admin'     => '0',
        'audience_logged_in' => '0',
        'audience_guest'     => '1',
        'brand'              => '',
        'eyebrow'            => '',
        'heading'            => 'ただいま準備中です',
        'message_ja'         => "現在、ウェブサイトの準備を進めています。\n公開までしばらくお待ちください。",
        'heading_en'         => 'Website Under Preparation',
        'message_en'         => 'Our website is being prepared. Please check back later.',
        'footer'             => '',
    );
}

function wac_notice_settings() {
    $stored = get_option( 'wac_notice_settings', array() );
    return array_merge( wac_notice_defaults(), is_array( $stored ) ? $stored : array() );
}

function wac_notice_modes() {
    return array(
        'notice_200'  => 'お知らせ（すべて 200 OK）',
        'maintenance' => 'メンテナンス・開発中（503 Service Unavailable）',
        'gone'        => '公開終了（すべて 410 Gone）',
        'not_found'   => 'Not Found（すべて 404）',
        'forbidden'   => '閲覧制限（すべて 403 Forbidden）',
        'legacy'      => '旧方式（トップ 200 / その他 410）',
    );
}

function wac_notice_mode( $s ) {
    $mode = isset( $s['response_mode'] ) && is_string( $s['response_mode'] ) ? $s['response_mode'] : '';
    return array_key_exists( $mode, wac_notice_modes() ) ? $mode : 'maintenance';
}

function wac_notice_audience_key() {
    if ( current_user_can( 'manage_options' ) ) {
        return 'audience_admin';
    }
    return is_user_logged_in() ? 'audience_logged_in' : 'audience_guest';
}

function wac_notice_should_display( $s = null ) {
    if ( null === $s ) {
        $s = wac_notice_settings();
    }
    if ( '1' !== (string) $s['enabled'] ) {
        return false;
    }
    $key = wac_notice_audience_key();
    return isset( $s[ $key ] ) && '1' === (string) $s[ $key ];
}

function wac_notice_http_status( $mode, $is_home = false ) {
    switch ( $mode ) {
        case 'notice_200':
            return 200;
        case 'maintenance':
            return 503;
        case 'gone':
            return 410;
        case 'not_found':
            return 404;
        case 'forbidden':
            return 403;
        case 'legacy':
            return $is_home ? 200 : 410;
        default:
            return 503;
    }
}

/**
 * Import the older plugin's saved option, if any, without distributing
 * site-specific content or modifying the old database record.
 */
function wac_notice_activate() {
    if ( false !== get_option( 'wac_notice_settings', false ) ) {
        return;
    }
    $legacy = get_option( 'csc_notice_settings', false );
    $settings = wac_notice_defaults();
    if ( is_array( $legacy ) ) {
        foreach ( array_keys( $settings ) as $key ) {
            if ( isset( $legacy[ $key ] ) && is_string( $legacy[ $key ] ) ) {
                $settings[ $key ] = $legacy[ $key ];
            }
        }
    }
    add_option( 'wac_notice_settings', $settings );
}
register_activation_hook( __FILE__, 'wac_notice_activate' );

/** Helps compatible cache plugins avoid sharing different viewer responses. */
function wac_notice_cache_policy() {
    $s = wac_notice_settings();
    if ( '1' === (string) $s['enabled'] && ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
}
add_action( 'init', 'wac_notice_cache_policy', 0 );

function wac_notice_add_settings_page() {
    add_options_page(
        'サイト公開制御',
        'サイト公開制御',
        'manage_options',
        'wac-visibility-notice',
        'wac_notice_render_admin'
    );
}
add_action( 'admin_menu', 'wac_notice_add_settings_page' );

function wac_notice_render_admin() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'この設定を変更する権限がありません。', '', array( 'response' => 403 ) );
    }
    $s = wac_notice_settings();
    $mode = wac_notice_mode( $s );
    $updated = isset( $_GET['updated'] ) && is_string( $_GET['updated'] ) && '1' === $_GET['updated']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
    ?>
    <div class="wrap">
        <h1>サイト公開制御</h1>
        <?php if ( $updated ) : ?>
            <div class="notice notice-success is-dismissible"><p>設定を保存しました。</p></div>
        <?php endif; ?>
        <p>公開ページの表示を切り替えます。<strong>これはアクセス認証ではありません。</strong> 管理画面とログイン画面は通常どおり利用できます。</p>
        <p><strong>現在：</strong>
            <?php echo '1' === (string) $s['enabled'] ? '機能 ON / ' . esc_html( wac_notice_modes()[ $mode ] ) : '機能 OFF / 通常サイト'; ?>
        </p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="wac_notice_save">
            <?php wp_nonce_field( 'wac_notice_save', 'wac_notice_nonce' ); ?>

            <h2>公開状態とHTTPモード</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">案内機能</th>
                    <td><fieldset>
                        <label><input type="radio" name="enabled" value="1" <?php checked( $s['enabled'], '1' ); ?>> ON：選択した閲覧者に案内を表示</label><br>
                        <label><input type="radio" name="enabled" value="0" <?php checked( $s['enabled'], '0' ); ?>> OFF：全員に通常サイトを表示</label>
                        <p class="description">OFFにするかプラグインを無効化すると通常表示に復旧します。</p>
                    </fieldset></td>
                </tr>
                <tr>
                    <th scope="row"><label for="wac-response-mode">HTTP応答モード</label></th>
                    <td>
                        <select id="wac-response-mode" name="response_mode">
                            <?php foreach ( wac_notice_modes() as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $mode, $key ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">503は一時停止向け（Retry-After: 3600秒、noindexなし）。それ以外の案内はnoindexです。200ではすべての対象URLが同じ案内になり、長期間の利用は非推奨です。</p>
                    </td>
                </tr>
            </table>

            <h2>閲覧者ごとの表示</h2>
            <p>「管理者」は <code>manage_options</code> 権限で判定します。表示しない閲覧者には通常サイトが表示されます。</p>
            <table class="form-table" role="presentation">
                <?php
                $audiences = array(
                    'audience_admin'     => '管理者',
                    'audience_logged_in' => '管理者以外のログイン者',
                    'audience_guest'     => '未ログイン者',
                );
                foreach ( $audiences as $key => $label ) :
                    ?>
                    <tr>
                        <th scope="row"><?php echo esc_html( $label ); ?></th>
                        <td><fieldset>
                            <label><input type="radio" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( $s[ $key ], '1' ); ?>> 案内画面</label>&nbsp;&nbsp;
                            <label><input type="radio" name="<?php echo esc_attr( $key ); ?>" value="0" <?php checked( $s[ $key ], '0' ); ?>> 通常サイト</label>
                        </fieldset></td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <h2>案内画面の文章</h2>
            <p class="description">サイト名が空欄の場合はWordPressのサイトタイトルを使用します。見出しや本文はモード変更時に自動で書き換えられません。</p>
            <table class="form-table" role="presentation">
                <?php
                $fields = array(
                    'brand'      => array( 'サイト名（任意）', false ),
                    'eyebrow'    => array( '上部の小見出し（任意）', false ),
                    'heading'    => array( '日本語見出し', false ),
                    'message_ja' => array( '日本語本文', true ),
                    'heading_en' => array( '英語見出し（任意）', false ),
                    'message_en' => array( '英語本文（任意）', true ),
                    'footer'     => array( 'フッター署名（任意）', false ),
                );
                foreach ( $fields as $key => $field ) :
                    ?>
                    <tr>
                        <th scope="row"><label for="wac-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
                        <td>
                            <?php if ( $field[1] ) : ?>
                                <textarea class="large-text" rows="3" id="wac-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>"><?php echo esc_textarea( $s[ $key ] ); ?></textarea>
                            <?php else : ?>
                                <input class="regular-text" type="text" id="wac-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>">
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button( '設定を保存する' ); ?>
        </form>
        <p><a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer">サイトを新しいタブで開く</a></p>
        <p class="description">重要：CDN・ページキャッシュを除外し、設定変更後にキャッシュを削除してください。静的ファイルや独自APIに対する厳密なアクセス制限ではありません。</p>
    </div>
    <?php
}

function wac_notice_save_admin() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'この設定を変更する権限がありません。', '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'wac_notice_save', 'wac_notice_nonce' );

    $old = wac_notice_settings();
    $new = $old;
    $new['enabled'] = isset( $_POST['enabled'] ) && is_string( $_POST['enabled'] ) && '1' === wp_unslash( $_POST['enabled'] ) ? '1' : '0';

    $submitted_mode = isset( $_POST['response_mode'] ) && is_string( $_POST['response_mode'] )
        ? wp_unslash( $_POST['response_mode'] ) : wac_notice_mode( $old );
    $new['response_mode'] = array_key_exists( $submitted_mode, wac_notice_modes() ) ? $submitted_mode : wac_notice_mode( $old );

    foreach ( array( 'audience_admin', 'audience_logged_in', 'audience_guest' ) as $key ) {
        $new[ $key ] = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) && '1' === wp_unslash( $_POST[ $key ] ) ? '1' : '0';
    }
    foreach ( array( 'brand', 'eyebrow', 'heading', 'heading_en', 'footer' ) as $key ) {
        if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
            $new[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
        }
    }
    foreach ( array( 'message_ja', 'message_en' ) as $key ) {
        if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
            $new[ $key ] = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
        }
    }

    update_option( 'wac_notice_settings', $new );
    wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'options-general.php?page=wac-visibility-notice' ) ) );
    exit;
}
add_action( 'admin_post_wac_notice_save', 'wac_notice_save_admin' );

/** Standalone HTML prevents the active theme from leaking its usual navigation. */
function wac_notice_html( $s, $noindex = true ) {
    $brand_value = '' !== trim( (string) $s['brand'] ) ? $s['brand'] : get_bloginfo( 'name' );
    $brand = esc_html( $brand_value );
    $eyebrow = esc_html( $s['eyebrow'] );
    $heading = esc_html( $s['heading'] );
    $message_ja = nl2br( esc_html( $s['message_ja'] ) );
    $heading_en = esc_html( $s['heading_en'] );
    $message_en = nl2br( esc_html( $s['message_en'] ) );
    $footer = esc_html( $s['footer'] );
    $title = esc_html( $s['heading'] . ' | ' . $brand_value );
    $robots = $noindex ? '<meta name="robots" content="noindex,nofollow,noarchive">' : '';
    $eyebrow_html = '' !== trim( (string) $s['eyebrow'] ) ? '<p class="eyebrow">' . $eyebrow . '</p>' : '';
    $en_html = ( '' !== trim( (string) $s['heading_en'] ) || '' !== trim( (string) $s['message_en'] ) )
        ? '<div class="en" lang="en"><p class="en-title">' . $heading_en . '</p><p class="en-message">' . $message_en . '</p></div>' : '';
    $footer_html = '' !== trim( (string) $s['footer'] ) ? '<p class="footer">' . $footer . '</p>' : '';

    return <<<HTML
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  {$robots}
  <meta name="color-scheme" content="light">
  <title>{$title}</title>
  <style>
    :root { color-scheme: light; }
    * { box-sizing: border-box; }
    html { min-height: 100%; }
    body {
      min-height: 100vh; margin: 0; padding: 40px 20px;
      display: grid; place-items: center;
      background: #f1eee9; color: #343330;
      font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Hiragino Sans", "Yu Gothic", Meiryo, sans-serif;
      line-height: 1.85; -webkit-font-smoothing: antialiased;
    }
    main {
      width: min(100%, 760px); min-height: 510px; padding: clamp(42px, 8vw, 84px) 28px 52px;
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      background: #faf9f6; border: 1px solid #e7e2d9; text-align: center;
    }
    .eyebrow { margin: 0 0 12px; color: #8b847b; font-size: 11px; font-weight: 600; letter-spacing: .23em; }
    .brand { margin: 0; font-family: Georgia, "Times New Roman", serif; font-weight: 400; font-size: clamp(31px, 5.1vw, 44px); line-height: 1.2; }
    .rule { width: 46px; height: 1px; margin: 32px 0 34px; background: #b6aea2; }
    h1 { margin: 0 0 20px; font-size: clamp(18px, 3vw, 23px); line-height: 1.5; font-weight: 600; }
    .message { margin: 0; color: #625e57; font-size: 14px; line-height: 2.15; }
    .en { margin-top: 32px; color: #817b73; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif; }
    .en-title { margin: 0 0 5px; font-size: 12px; font-weight: 600; }
    .en-message { margin: 0; font-size: 12px; line-height: 1.95; }
    .footer { width: 100%; margin: 42px 0 0; border-top: 1px solid #e7e2d9; padding-top: 20px; color: #9a938b; font-size: 11px; }
    @media (max-width: 560px) {
      body { padding: 14px; }
      main { min-height: min(640px, calc(100vh - 28px)); padding: 55px 20px 32px; }
      .rule { margin-top: 28px; margin-bottom: 28px; }
      .message { font-size: 13px; }
      .en { margin-top: 28px; }
      .footer { margin-top: 37px; }
    }
  </style>
</head>
<body>
  <main aria-labelledby="notice-title">
    {$eyebrow_html}
    <p class="brand">{$brand}</p>
    <div class="rule" aria-hidden="true"></div>
    <h1 id="notice-title">{$heading}</h1>
    <p class="message">{$message_ja}</p>
    {$en_html}
    {$footer_html}
  </main>
</body>
</html>
HTML;
}

function wac_notice_intercept_frontend() {
    if ( is_admin() ) {
        return;
    }
    $s = wac_notice_settings();
    if ( ! wac_notice_should_display( $s ) ) {
        if ( '1' === (string) $s['enabled'] ) {
            nocache_headers();
        }
        return;
    }

    $is_home = is_front_page() && ! is_feed() && ! is_search() && ! is_404();
    $status = wac_notice_http_status( wac_notice_mode( $s ), $is_home );
    status_header( $status );
    nocache_headers();
    header( 'Content-Type: text/html; charset=UTF-8', true );
    if ( 503 === $status ) {
        header( 'Retry-After: 3600', true );
    } else {
        header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
    }
    echo wac_notice_html( $s, 503 !== $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in renderer.
    exit;
}
add_action( 'template_redirect', 'wac_notice_intercept_frontend', -100 );

/** Non-admin REST responses are restricted only for notice-targeted viewers. */
function wac_notice_restrict_rest( $result ) {
    if ( is_wp_error( $result ) || current_user_can( 'manage_options' ) ) {
        return $result;
    }
    $s = wac_notice_settings();
    if ( ! wac_notice_should_display( $s ) ) {
        return $result;
    }
    $status = wac_notice_http_status( wac_notice_mode( $s ), false );
    return new WP_Error(
        'wac_visibility_notice',
        'This content is not currently publicly available.',
        array( 'status' => 200 === $status ? 403 : $status )
    );
}
add_filter( 'rest_authentication_errors', 'wac_notice_restrict_rest', 99 );

function wac_notice_disable_sitemaps( $enabled ) {
    $s = wac_notice_settings();
    return '1' === (string) $s['enabled'] && '1' === (string) $s['audience_guest'] ? false : $enabled;
}
add_filter( 'wp_sitemaps_enabled', 'wac_notice_disable_sitemaps' );
