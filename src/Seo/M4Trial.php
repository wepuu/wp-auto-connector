<?php
/**
 * Optional isolated M4 staging profile.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Seo;

use WPAuto\Connector\Pairing\CanonicalResource;
use WPAuto\Connector\OAuth\BearerRequestContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Restrict the dedicated staging instance even when the M2 grant has more scopes. */
final class M4Trial {
	/** Validate the deployment binding without inferring it from the request host. */
	public static function matches(): bool {
		try {
			return defined( 'WP_AUTO_M4_RESOURCE' ) && 'staging' === wp_get_environment_type()
				&& is_string( WP_AUTO_M4_RESOURCE ) && CanonicalResource::current() === WP_AUTO_M4_RESOURCE
				&& defined( 'WP_AUTO_M4_CLIENT' ) && is_string( WP_AUTO_M4_CLIENT )
				&& 1 === preg_match( '/^wpauto-chatgpt-create-m4-[a-z0-9-]{1,48}$/D', WP_AUTO_M4_CLIENT );
		} catch ( \Throwable ) {
			return false;
		}
	}

	/**
	 * Apply an extra ceiling before the normal scope and WordPress checks.
	 *
	 * @param BearerRequestContext $context Verified Bearer identity.
	 * @param string               $name    Ability name.
	 * @param mixed                $input   Ability input.
	 */
	public static function allows( BearerRequestContext $context, string $name, $input ): bool {
		$actor = get_current_user_id();
		if ( ! self::matches() || ! $actor || $actor !== $context->user_id()
			|| WP_AUTO_M4_CLIENT !== ( $context->identity()['client_id'] ?? null )
			|| ! $context->allows( 'mcp:read' ) || current_user_can( 'publish_posts' )
			|| current_user_can( 'publish_pages' ) || current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( 'wp-auto/site-health' === $name ) {
			return true;
		}
		if ( ! in_array( $name, array( 'wp-auto/seo-get', 'wp-auto/seo-update' ), true )
			|| ! is_array( $input ) || ! is_int( $input['id'] ?? null ) || $input['id'] < 1
			|| (string) get_option( 'wp_auto_m4_target', '' ) !== (string) $input['id'] ) {
			return false;
		}
		$post = get_post( $input['id'] );
		return $post instanceof \WP_Post && 'post' === $post->post_type && 'draft' === $post->post_status
			&& (int) $post->post_author === $actor && current_user_can( 'edit_post', $post->ID );
	}
}
