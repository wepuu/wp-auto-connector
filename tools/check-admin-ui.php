<?php
/**
 * Isolated CLI rendering tests, with the existing in-memory WordPress doubles.
 * Run with php tools/check-admin-ui.php. Never bootstrap a site or send a request.
 */

use WPAuto\Connector\Admin\AdminPage;
use WPAuto\Connector\Admin\Screen;
use WPAuto\Connector\Grants\ConsentController;
use WPAuto\Connector\Grants\PendingConsentRepository;
use WPAuto\Connector\Pairing\ConnectionSettings;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
require_once dirname( __DIR__ ) . '/tests/bootstrap.php';
foreach ( array( 'Admin/AdminPage', 'Pairing/AdminPairingController', 'Publishing' ) as $source ) {
	require_once WP_AUTO_CONNECTOR_DIR . 'src/' . $source . '.php';
}

function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function __( $text ) { return $text; }
function esc_html__( $text ) { return esc_html( $text ); }
function sanitize_text_field( $value ) { return trim( $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_-]/', '', $value ); }
function checked( $value, $current = true ) { if ( $value === $current ) { echo 'checked'; } }
function disabled( $value ) { if ( $value ) { echo 'disabled'; } }
function get_user_locale() { return $GLOBALS['ui_locale']; }
function is_user_logged_in() { return $GLOBALS['wp_auto_test_logged_in']; }
function current_user_can( $cap ) { return in_array( $cap, $GLOBALS['ui_caps'], true ); }
function rest_url( $path ) { return $GLOBALS['wp_auto_test_rest_url'] . $path; }
function admin_url( $path ) { return '/wp-admin/' . $path; }
function wp_die( $text ) { throw new RuntimeException( 'access-stopped' ); }
function wp_nonce_field( $action ) {
	$GLOBALS['ui_actions'][] = $action;
	echo '<input type="hidden" name="_wpnonce" value="">';
}
function add_action( $hook, $callback ) { $GLOBALS['ui_hooks'][ $hook ] = $callback; }
function add_options_page() { return 'settings_page_wepuu-auto-connector'; }
function add_submenu_page( $parent, $title, $menu, $capability, $slug ) {
	ui_check( 'admin.php' === $parent && 'read' === $capability && 'wp-auto-connector-consent' === $slug, 'hidden consent page with string parent' );
	return 'admin_page_wp-auto-connector-consent';
}
function nocache_headers() {}
function wp_is_uuid( $ref ) { return '11111111-1111-4111-8111-111111111111' === $ref; }

function ui_check( bool $pass, string $name ): void {
	if ( ! $pass ) {
		throw new RuntimeException( 'UI assertion: ' . $name );
	}
}
function ui_render( callable $callback ): string {
	$GLOBALS['ui_actions'] = array();
	ob_start();
	try {
		$callback();
		return ob_get_contents();
	} finally {
		ob_end_clean();
	}
}
function ui_denied( callable $callback ): void {
	try {
		ui_render( $callback );
	} catch ( RuntimeException $error ) {
		ui_check( 'access-stopped' === $error->getMessage(), 'expected denial' );
		return;
	}
	throw new RuntimeException( 'Expected access denial' );
}

$GLOBALS['ui_caps']   = array();
$GLOBALS['ui_locale'] = 'en_US';
$header = file_get_contents( dirname( __DIR__ ) . '/wepuu-auto-connector.php' );
$readme = file_get_contents( dirname( __DIR__ ) . '/readme.txt' );
$api    = json_decode( file_get_contents( __DIR__ . '/wp-auto-shared/api.json' ), true );
ui_check( 1 === preg_match( '/^ \* Version:\s+(\d+\.\d+\.\d+)\r?$/m', $header, $matches ), 'plugin release header' );
ui_check( $api['connector'] === $matches[1] && str_contains( $header, "define( 'WP_AUTO_CONNECTOR_VERSION', '" . $matches[1] . "' );" ), 'contract and runtime release' );
ui_check( in_array( 'Stable tag: ' . $matches[1], file( dirname( __DIR__ ) . '/readme.txt', FILE_IGNORE_NEW_LINES ), true ) && str_contains( $readme, '= ' . $matches[1] . ' =' ), 'stable tag and changelog' );
$admin                = new AdminPage();
$consent              = new ConsentController();
$settings             = new ConnectionSettings();
$pages                = array();

$admin->add_menu_page();
$consent->register_page();
ui_check( ! isset( $GLOBALS['ui_hooks']['admin_enqueue_scripts'] ), 'assets not global' );
$GLOBALS['ui_hooks']['load-settings_page_wepuu-auto-connector']();
ui_check( isset( $GLOBALS['ui_hooks']['admin_enqueue_scripts'] ), 'enqueue on settings' );
ui_check( '' === ui_render( array( $admin, 'render' ) ), 'settings hidden without capability' );
ui_denied( array( $consent, 'render_page' ) );

$GLOBALS['ui_caps'] = array( 'manage_options' );
$pages['settings']  = ui_render( array( $admin, 'render' ) );
ui_check( array( 'wp_auto_connector_enable_platform' ) === $GLOBALS['ui_actions'], 'enable only' );
ui_check( str_contains( $pages['settings'], 'WordPress 连接器' ) && str_contains( $pages['settings'], 'WordPress connector' ), 'bilingual headings' );
ui_check( ! str_contains( $pages['settings'], 'wp_auto_connector_seo_policy' ), 'no production SEO settings' );
$GLOBALS['wp_auto_test_is_ssl'] = false;
$_GET['platform_status'] = 'invalid';
$pages['error'] = ui_render( array( $admin, 'render' ) );
ui_check( str_contains( $pages['error'], '远程 MCP' ) && str_contains( $pages['error'], 'Could not save' ), 'warnings' );
unset( $_GET['platform_status'] );
$GLOBALS['wp_auto_test_is_ssl'] = true;
ui_check( ! class_exists( 'WPAuto\\Connector\\Admin\\SeoSettings' ), 'no extra policy controller' );
$settings->enable( 'https://console.example.test', 'https://auth.example.test', '11111111-1111-4111-8111-111111111111' );
$GLOBALS['ui_locale'] = 'zh_CN';
$pages['unpaired'] = ui_render( array( $admin, 'render' ) );
ui_check( array( 'wp_auto_connector_connect_platform', 'wp_auto_connector_disconnect_platform' ) === $GLOBALS['ui_actions'], 'separate connect and disconnect' );
ui_check( str_contains( $pages['unpaired'], 'value="zh-CN" checked' ), 'locale default' );
foreach ( array( 'pending', 'suspended' ) as $state ) {
	$GLOBALS['wp_auto_test_options'][ ConnectionSettings::OPTION_NAME ]['status'] = $state;
	$pages[ $state ] = ui_render( array( $admin, 'render' ) );
	ui_check( array( 'wp_auto_connector_disconnect_platform' ) === $GLOBALS['ui_actions'], 'no duplicate connection' );
}

$GLOBALS['ui_caps'] = array( 'read' );
wp_set_current_user( 11 );
$pending = new PendingConsentRepository();
$_GET['consent'] = $pending->create(
	array( 'expires_at' => time() + 60, 'client_id' => 'demo-client', 'scopes' => array( 'mcp:read', 'mcp:content.write' ) ),
	11
);
$load_consent = $GLOBALS['wp_auto_test_hooks']['load-admin_page_wp-auto-connector-consent'];
ui_check( '' === ui_render( $load_consent ), 'valid request accepted before header' );
$pages['consent'] = ui_render( array( $consent, 'render_page' ) );
ui_check( str_contains( $pages['consent'], '创建和编辑文章及页面草稿' ), 'scope explanation' );
ui_check( array( 'wp_auto_connector_consent_approve', 'wp_auto_connector_consent_deny' ) === $GLOBALS['ui_actions'], 'separate decision nonces' );
ui_check( str_contains( $pages['consent'], 'mcp:content.write' ) && str_contains( $pages['consent'], '允许' ), 'raw scope and labels' );
$pages['consent'] = str_replace( $_GET['consent'], '', $pages['consent'] );
wp_set_current_user( 12 );
ui_denied( $load_consent );
ui_denied( array( $consent, 'render_page' ) );
unset( $_GET['consent'] );

$GLOBALS['ui_caps'] = array( 'manage_options' );
$GLOBALS['wpdb'] = (object) array( 'prefix' => 'test_' );
ui_check( '&lt;example&gt;' === ui_render( static fn() => Screen::state( '<example>' ) ), 'unknown state escaped' );

if ( ! defined( 'WP_AUTO_UI_PREVIEW' ) ) {
	echo "Admin screen checks passed.\n";
}
