<?php
/**
 * Standalone smoke tests. No WordPress installation required.
 * These assert pure logic and the shape of the existing-settings migration.
 */
error_reporting( E_ALL );
define( 'ABSPATH', __DIR__ );
$GLOBALS['test_options'] = array();
$GLOBALS['test_is_admin'] = false;
$GLOBALS['test_logged_in'] = false;

function get_option( $key, $default = false ) {
    return array_key_exists( $key, $GLOBALS['test_options'] ) ? $GLOBALS['test_options'][ $key ] : $default;
}
function add_option( $key, $value ) {
    if ( array_key_exists( $key, $GLOBALS['test_options'] ) ) {
        return false;
    }
    $GLOBALS['test_options'][ $key ] = $value;
    return true;
}
function register_activation_hook( $filename, $function ) {}
function add_action( $name, $function, $priority = 10 ) {}
function add_filter( $name, $function, $priority = 10 ) {}
function current_user_can( $cap ) { return 'manage_options' === $cap && $GLOBALS['test_is_admin']; }
function is_user_logged_in() { return $GLOBALS['test_logged_in']; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_bloginfo( $field ) { return 'Generic Test Site'; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
class WP_Error {
    public $code;
    public $message;
    public $data;
    public function __construct( $code, $message, $data ) {
        $this->code = $code;
        $this->message = $message;
        $this->data = $data;
    }
}

require __DIR__ . '/../wp-access-control-notice/wp-access-control-notice.php';

$checks = 0;
function check( $condition, $message ) {
    global $checks;
    ++$checks;
    if ( ! $condition ) {
        fwrite( STDERR, "FAIL: {$message}\n" );
        exit( 1 );
    }
}

$defaults = wac_notice_defaults();
check( '0' === $defaults['enabled'], 'New installation defaults OFF' );
check( 'maintenance' === $defaults['response_mode'], 'New installation defaults to temporary 503' );
check( '0' === $defaults['audience_admin'], 'Admin receives normal page by default' );
check( '0' === $defaults['audience_logged_in'], 'Signed-in non-admin receives normal page by default' );
check( '1' === $defaults['audience_guest'], 'Guest gets notice when turned on' );
check( '' === $defaults['brand'], 'No specific brand hardcoded' );

$expected = array( 'notice_200' => 200, 'maintenance' => 503, 'gone' => 410, 'not_found' => 404, 'forbidden' => 403 );
foreach ( $expected as $mode => $status ) {
    check( $status === wac_notice_http_status( $mode, true ), "Status for {$mode} homepage" );
    check( $status === wac_notice_http_status( $mode, false ), "Status for {$mode} non-home" );
}
check( 200 === wac_notice_http_status( 'legacy', true ), 'Legacy homepage stays 200' );
check( 410 === wac_notice_http_status( 'legacy', false ), 'Legacy other URL stays 410' );
check( 503 === wac_notice_http_status( 'unexpected', true ), 'Unknown status is 503' );
check( 'maintenance' === wac_notice_mode( array( 'response_mode' => 'bad' ) ), 'Unknown mode fallback' );

$on = array_merge( $defaults, array( 'enabled' => '1' ) );
$GLOBALS['test_is_admin'] = false;
$GLOBALS['test_logged_in'] = false;
check( wac_notice_should_display( $on ), 'Guest sees notice' );
$GLOBALS['test_logged_in'] = true;
check( ! wac_notice_should_display( $on ), 'Logged-in member sees site' );
$GLOBALS['test_is_admin'] = true;
check( ! wac_notice_should_display( $on ), 'Admin sees site' );
$all = array_merge( $on, array( 'audience_admin' => '1', 'audience_logged_in' => '1' ) );
check( wac_notice_should_display( $all ), 'Admin can be assigned notice' );
$GLOBALS['test_is_admin'] = false;
check( wac_notice_should_display( $all ), 'Signed-in member can be assigned notice' );
check( ! wac_notice_should_display( $defaults ), 'Disabled plugin never shows notice' );

$s = $defaults;
$s['heading'] = '<script>alert(1)</script>';
$s['message_ja'] = "<img src=x onerror=alert(1)>\nSecond line";
$s['brand'] = '';
$s['heading_en'] = '';
$s['message_en'] = '';
$html = wac_notice_html( $s, true );
check( false === strpos( $html, '<script>alert' ), 'Escapes script in title and heading' );
check( false === strpos( $html, '<img src=x' ), 'Escapes HTML in body' );
check( false !== strpos( $html, '&lt;script&gt;' ), 'Escaped heading is present' );
check( false !== strpos( $html, 'Generic Test Site' ), 'Uses dynamic WordPress site title' );
check( false !== strpos( $html, 'noindex,nofollow' ), 'Non-503 notice is noindex' );
check( false === strpos( wac_notice_html( $s, false ), 'noindex,nofollow' ), '503 notice omits noindex' );
check( false === strpos( $html, 'class="en"' ), 'Empty English translation is hidden' );

$GLOBALS['test_options'] = array();
wac_notice_activate();
check( isset( $GLOBALS['test_options']['wac_notice_settings'] ), 'Activation creates current option' );
check( '0' === $GLOBALS['test_options']['wac_notice_settings']['enabled'], 'Fresh activation keeps site public' );

$GLOBALS['test_options'] = array( 'csc_notice_settings' => array(
    'enabled' => '1',
    'response_mode' => 'legacy',
    'brand' => 'Existing custom title',
    'message_ja' => 'Existing custom notice',
    'audience_admin' => '1',
    'audience_logged_in' => '1',
    'audience_guest' => '1',
) );
wac_notice_activate();
$imported = $GLOBALS['test_options']['wac_notice_settings'];
check( '1' === $imported['enabled'], 'Migrates old enabled state' );
check( 'legacy' === $imported['response_mode'], 'Migrates old mode' );
check( 'Existing custom title' === $imported['brand'], 'Migrates custom text' );
check( 'Existing custom notice' === $imported['message_ja'], 'Migrates notice body' );
check( '1' === $imported['audience_admin'], 'Migrates viewer settings' );
check( isset( $GLOBALS['test_options']['csc_notice_settings'] ), 'Preserves old option record' );
$before = $GLOBALS['test_options']['wac_notice_settings'];
wac_notice_activate();
check( $before === $GLOBALS['test_options']['wac_notice_settings'], 'Activation does not overwrite current settings' );

$GLOBALS['test_options']['wac_notice_settings'] = $on;
$GLOBALS['test_logged_in'] = false;
$GLOBALS['test_is_admin'] = false;
$rest = wac_notice_restrict_rest( null );
check( $rest instanceof WP_Error && 503 === $rest->data['status'], 'Guest REST returns 503 during maintenance' );
$GLOBALS['test_logged_in'] = true;
check( null === wac_notice_restrict_rest( null ), 'Logged-in bypass REST remains available' );
$GLOBALS['test_logged_in'] = false;
$GLOBALS['test_options']['wac_notice_settings']['response_mode'] = 'notice_200';
$rest = wac_notice_restrict_rest( null );
check( 403 === $rest->data['status'], 'HTTP 200 notice blocks REST with 403' );
check( false === wac_notice_disable_sitemaps( true ), 'Guest notice disables standard sitemap' );
$GLOBALS['test_options']['wac_notice_settings']['audience_guest'] = '0';
check( true === wac_notice_disable_sitemaps( true ), 'Publicly visible site keeps standard sitemap' );

echo "PASS: {$checks} smoke checks\n";
