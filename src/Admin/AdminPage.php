<?php
/**
 * Admin screen for WePuu Auto Connector.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Admin;

use WPAuto\Connector\Diagnostics\EnvironmentDiagnostics;
use WPAuto\Connector\Mcp\McpAdapterLoader;
use WPAuto\Connector\Mcp\McpServerRegistrar;
use WPAuto\Connector\Pairing\AdminPairingController;
use WPAuto\Connector\Pairing\ConnectionSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/Screen.php';

/**
 * Displays connector settings and diagnostics.
 */
final class AdminPage {
	/**
	 * Register admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
	}

	/**
	 * Add the connector settings page.
	 */
	public function add_menu_page(): void {
		$hook = add_options_page(
			esc_html__( 'WePuu Auto Connector', 'wepuu-auto-connector' ),
			esc_html__( 'WePuu Auto Connector', 'wepuu-auto-connector' ),
			'manage_options',
			'wepuu-auto-connector',
			array( $this, 'render' )
		);
		Screen::attach( $hook );
	}

	/**
	 * Render connector diagnostics for administrators.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$diagnostics = EnvironmentDiagnostics::site_health();
		$compatible  = McpAdapterLoader::is_compatible();
		$mcp_ready   = $diagnostics['abilities_api_available']
			&& $diagnostics['mcp_adapter_available']
			&& $diagnostics['rest_api_available']
			&& $compatible;
		$endpoint    = rest_url( McpServerRegistrar::ROUTE_NAMESPACE . '/' . McpServerRegistrar::ROUTE );
		$warnings    = $this->warnings( $diagnostics, $compatible );
		$connection  = ( new ConnectionSettings() )->load();
		?>
		<div class="wrap wpa-console">
			<?php Screen::bar(); ?>
			<div class="wpa-main">
				<section class="wpa-hero">
					<div>
						<h1><?php Screen::text( ...Vocabulary::pair( 'wordpress_connector' ) ); ?></h1>
						<p><?php Screen::text( ...Vocabulary::pair( 'connect_ai_clients_directly_to_this_site' ) ); ?></p>
						<div class="wpa-tags">
							<?php self::availability( $mcp_ready, 'MCP' ); ?>
							<span class="wpa-version">WordPress <?php echo esc_html( $diagnostics['wordpress_version'] ); ?> · PHP <?php echo esc_html( $diagnostics['php_version'] ); ?></span>
						</div>
					</div>
				</section>
				<?php foreach ( $warnings as $warning ) : ?>
					<p class="wpa-warning" role="alert"><?php Screen::text( ...$warning ); ?></p>
				<?php endforeach; ?>
				<div class="wpa-grid">
					<section class="wpa-panel wpa-direct">
						<h2><span class="wpa-icon wpa-icon-mcp" aria-hidden="true"></span><?php Screen::text( ...Vocabulary::pair( 'direct_mcp_access' ) ); ?></h2>
						<p><?php Screen::text( ...Vocabulary::pair( 'use_this_endpoint_in_your_mcp_client' ) ); ?></p>
						<div class="wpa-endpoint">
							<code dir="ltr" id="wp-auto-endpoint"><?php echo esc_html( $endpoint ); ?></code>
							<button type="button" hidden class="wpa-copy" aria-label="Copy endpoint / 复制端点"><span aria-hidden="true" class="wpa-icon wpa-icon-copy"></span></button>
						</div>
						<div role="status" class="wpa-feedback">
							<span hidden data-copy="ok"><?php Screen::text( ...Vocabulary::pair( 'endpoint_copied' ) ); ?></span>
							<span hidden data-copy="fail"><?php Screen::text( ...Vocabulary::pair( 'select_the_address_above_and_copy_it' ) ); ?></span>
						</div>
						<h3><?php Screen::text( ...Vocabulary::pair( 'environment_checks' ) ); ?></h3>
						<dl class="wpa-list">
							<?php
							foreach ( array(
								'Abilities API' => 'abilities_api_available',
								'MCP Adapter'   => 'mcp_adapter_available',
								'REST API'      => 'rest_api_available',
								'HTTPS'         => 'https',
							) as $name => $key ) :
								?>
								<div>
									<dt><?php echo esc_html( $name ); ?>
									<?php
									if ( 'MCP Adapter' === $name && $diagnostics['mcp_adapter_version'] ) :
										?>
										<small><?php echo esc_html( $diagnostics['mcp_adapter_version'] ); ?></small><?php endif; ?></dt>
									<dd><?php self::availability( $diagnostics[ $key ] ); ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					</section>
					<section class="wpa-panel wpa-pair">
						<h2><span class="wpa-icon wpa-icon-link" aria-hidden="true"></span><?php Screen::text( ...Vocabulary::pair( 'platform_pairing' ) ); ?></h2>
						<?php
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only failure hint. The actual status always comes from saved settings.
						$notice = isset( $_GET['platform_status'] ) && is_string( $_GET['platform_status'] ) ? sanitize_key( wp_unslash( $_GET['platform_status'] ) ) : '';
						?>
						<?php if ( 'invalid' === $notice && null === $connection ) : ?>
							<p class="wpa-warning" role="alert"><?php Screen::text( ...Vocabulary::pair( 'could_not_save_settings_check_both_https' ) ); ?></p>
						<?php elseif ( 'pairing_failed' === $notice ) : ?>
							<p class="wpa-warning" role="alert"><?php Screen::text( ...Vocabulary::pair( 'could_not_start_pairing_check_the_connection' ) ); ?></p>
						<?php endif; ?>
						<?php if ( null === $connection ) : ?>
							<p><?php Screen::text( ...Vocabulary::pair( 'saving_enables_pairing_on_this_site_wordpress' ) ); ?></p>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="<?php echo esc_attr( AdminPairingController::ENABLE_ACTION ); ?>" />
								<?php wp_nonce_field( AdminPairingController::ENABLE_ACTION ); ?>
								<label for="wp-auto-control-origin"><?php Screen::text( ...Vocabulary::pair( 'control_plane_origin' ) ); ?></label>
								<input id="wp-auto-control-origin" name="control_origin" type="url" required placeholder="https://platform.example.com" />
								<label for="wp-auto-platform-issuer"><?php Screen::text( ...Vocabulary::pair( 'authorization_issuer' ) ); ?></label>
								<input id="wp-auto-platform-issuer" name="platform_issuer" type="url" required placeholder="https://auth.example.com" />
								<label for="wp-auto-tenant-id"><?php Screen::text( ...Vocabulary::pair( 'tenant_id' ) ); ?></label>
								<input id="wp-auto-tenant-id" name="tenant_id" type="text" required maxlength="36" />
								<button class="wpa-primary" type="submit"><?php Screen::text( ...Vocabulary::pair( 'enable_pairing_locally' ) ); ?></button>
							</form>
						<?php else : ?>
							<?php
							$states = array(
								'unpaired'  => Vocabulary::pair( 'ready_to_connect' ),
								'pending'   => Vocabulary::pair( 'pairing_pending' ),
								'active'    => Vocabulary::pair( 'connected' ),
								'suspended' => Vocabulary::pair( 'suspended' ),
							);
							?>
							<dl class="wpa-list wpa-record">
								<div><dt><?php Screen::text( ...Vocabulary::pair( 'status' ) ); ?></dt><dd><span class="wpa-pill <?php echo 'active' === $connection['status'] ? 'wpa-ok' : ''; ?>"><?php Screen::text( ...$states[ $connection['status'] ] ); ?></span></dd></div>
								<div><dt><?php Screen::text( ...Vocabulary::pair( 'control_plane' ) ); ?></dt><dd><code><?php echo esc_html( $connection['control_origin'] ); ?></code></dd></div>
								<div><dt><?php Screen::text( ...Vocabulary::pair( 'issuer' ) ); ?></dt><dd><code><?php echo esc_html( $connection['platform_issuer'] ); ?></code></dd></div>
								<div><dt><?php Screen::text( ...Vocabulary::pair( 'resource' ) ); ?></dt><dd><code><?php echo esc_html( $connection['resource'] ); ?></code></dd></div>
							</dl>
							<?php if ( 'unpaired' === $connection['status'] ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="<?php echo esc_attr( AdminPairingController::CONNECT_ACTION ); ?>" />
									<?php wp_nonce_field( AdminPairingController::CONNECT_ACTION ); ?>
									<button class="wpa-primary" type="submit"><?php Screen::text( ...Vocabulary::pair( 'connect_to_wepuu_platform' ) ); ?></button>
								</form>
							<?php elseif ( 'pending' === $connection['status'] ) : ?>
								<p><?php Screen::text( ...Vocabulary::pair( 'finish_pairing_in_the_platform_window_or' ) ); ?></p>
							<?php elseif ( 'suspended' === $connection['status'] ) : ?>
								<p class="wpa-warning"><?php Screen::text( ...Vocabulary::pair( 'verify_the_site_address_then_disconnect_and' ) ); ?></p>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="<?php echo esc_attr( AdminPairingController::DISCONNECT_ACTION ); ?>" />
								<?php wp_nonce_field( AdminPairingController::DISCONNECT_ACTION ); ?>
								<button type="submit" class="wpa-danger"><?php Screen::text( ...Vocabulary::pair( 'disconnect_and_remove_local_trust' ) ); ?></button>
							</form>
						<?php endif; ?>
					</section>
				</div>
				<section class="wpa-panel wpa-privacy">
					<h2><span class="wpa-icon wpa-icon-shield" aria-hidden="true"></span><?php Screen::text( ...Vocabulary::pair( 'data_and_access' ) ); ?></h2>
					<p><?php Screen::text( ...Vocabulary::pair( 'wepuu_platform_manages_connection_and_consent_metadata' ) ); ?></p>
					<p><?php Screen::text( ...Vocabulary::pair( 'pairing_authorization_and_revocation_use_the_public' ) ); ?></p>
					<p><?php Screen::text( ...Vocabulary::pair( 'revoke_access_on_the_platform_and_disconnect' ) ); ?></p>
					<a href="https://auth.wpauto.cc/terms" rel="noreferrer"><?php Screen::text( ...Vocabulary::pair( 'wepuu_terms_of_service' ) ); ?></a>
					<a href="https://auth.wpauto.cc/privacy" rel="noreferrer"><?php Screen::text( ...Vocabulary::pair( 'privacy_policy' ) ); ?></a>
				</section>
			</div>
		</div>
		<?php
	}

	/**
	 * Display availability separately from platform pairing.
	 *
	 * @param bool   $available Whether available.
	 * @param string $prefix    Optional component name.
	 */
	private static function availability( bool $available, string $prefix = '' ): void {
		echo '<span class="wpa-pill ' . ( $available ? 'wpa-ok' : '' ) . '">' . esc_html( $prefix );
		if ( $available ) {
			Screen::text( ...Vocabulary::pair( 'available' ) );
		} else {
			Screen::text( ...Vocabulary::pair( 'unavailable' ) );
		}
		echo '</span>';
	}

	/**
	 * Return configuration warnings.
	 *
	 * @param array<string, bool|string> $diagnostics Runtime diagnostics.
	 * @param bool                       $compatible Whether the adapter version is compatible.
	 * @return list<array{string,string}>
	 */
	private function warnings( array $diagnostics, bool $compatible ): array {
		$warnings = array();

		if ( ! $diagnostics['abilities_api_available'] ) {
			$warnings[] = Vocabulary::pair( 'the_wordpress_abilities_api_is_unavailable_wordpress' );
		}

		if ( ! $diagnostics['mcp_adapter_available'] ) {
			$warnings[] = Vocabulary::pair( 'the_official_wordpress_mcp_adapter_is_unavailable' );
		} elseif ( ! $compatible ) {
			$warnings[] = Vocabulary::pair( 'the_loaded_mcp_adapter_version_is_incompatible' );
		}

		if ( ! $diagnostics['rest_api_available'] ) {
			$warnings[] = Vocabulary::pair( 'the_wordpress_rest_api_is_unavailable_so' );
		}

		if ( ! $diagnostics['https'] ) {
			$warnings[] = Vocabulary::pair( 'https_is_required_for_remote_mcp_connections' );
		}

		return $warnings;
	}
}
