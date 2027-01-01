<?php
/**
 * Shared controls for WordPress-owned connector screens.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Admin;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/Vocabulary.php';

/** Keep translations out of form values, site content and protocol identifiers. */
final class Screen {
	/**
	 * Schedule assets only for the registered page.
	 *
	 * @param string|false $hook Page hook returned by WordPress.
	 */
	public static function attach( $hook ): void {
		if ( $hook ) {
			add_action( 'load-' . $hook, array( self::class, 'prepare' ) );
		}
	}

	/** Register the enqueue callback after the screen is selected. */
	public static function prepare(): void {
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/** Use only packaged, local assets. */
	public static function assets(): void {
		$base = WP_AUTO_CONNECTOR_URL . 'src/Admin/assets/';
		wp_enqueue_style( 'wepuu-auto-connector-screen', $base . 'connector.css', array(), WP_AUTO_CONNECTOR_VERSION );
		wp_enqueue_script( 'wepuu-auto-connector-screen', $base . 'connector.js', array(), WP_AUTO_CONNECTOR_VERSION, true );
	}

	/**
	 * Print a localizable label and its built-in Chinese alternative.
	 *
	 * @param string $english English label.
	 * @param string $chinese Simplified Chinese label.
	 */
	public static function text( string $english, string $chinese ): void {
		echo '<span class="wpa-en" lang="en">' . esc_html( $english ) . '</span><span class="wpa-zh" lang="zh-CN">' . esc_html( $chinese ) . '</span>';
	}

	/** Radio controls work even in the script-free owner review frame. */
	public static function bar(): void {
		$chinese = str_starts_with( get_user_locale(), 'zh' );
		?>
		<header class="wpa-bar">
			<strong class="wpa-brand">WP-Auto</strong>
			<div role="group" aria-label="Language / 语言" class="wpa-language">
				<label lang="en"><input type="radio" name="wp_auto_language" value="en" <?php checked( ! $chinese ); ?> />English</label>
				<label lang="zh-CN"><input type="radio" name="wp_auto_language" value="zh-CN" <?php checked( $chinese ); ?> />简体中文</label>
			</div>
		</header>
		<?php
	}

	/**
	 * Render known publication states without interpreting an unknown state as success.
	 *
	 * @param string $state Stored status.
	 */
	public static function state( string $state ): void {
		$labels = array(
			'pending'   => Vocabulary::pair( 'awaiting_review' ),
			'executing' => Vocabulary::pair( 'in_progress' ),
			'unknown'   => Vocabulary::pair( 'outcome_unknown' ),
			'scheduled' => Vocabulary::pair( 'scheduled' ),
			'published' => Vocabulary::pair( 'published' ),
			'paused'    => Vocabulary::pair( 'paused' ),
			'blocked'   => Vocabulary::pair( 'blocked' ),
			'expired'   => Vocabulary::pair( 'expired' ),
			'cancelled' => Vocabulary::pair( 'cancelled' ),
		);
		if ( isset( $labels[ $state ] ) ) {
			self::text( ...$labels[ $state ] );
		} else {
			echo esc_html( $state );
		}
	}
}
