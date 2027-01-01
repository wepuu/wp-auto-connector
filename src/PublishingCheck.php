<?php
/**
 * Verify the publication grant before local approval.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector;

use Firebase\JWT\JWT;
use WPAuto\Connector\Pairing\SiteIdentity;
use WPAuto\Connector\Pairing\SiteIdentityRepository;

defined( 'ABSPATH' ) || exit;

/** Read-only control-plane check. No tool arguments or article data leave the site. */
final class PublishingCheck {
	/**
	 * Require an active grant and the matching challenge.
	 *
	 * @param array $binding Expected site, client, subject and grant.
	 */
	public static function active( array $binding ): bool {
		try {
			$identity = ( new SiteIdentityRepository() )->load();
			$s        = $binding['site'];
			if ( ! $identity || $identity->kid() !== $s['site_key_kid'] ) {
				return false;
			}
			$url       = $s['platform_issuer'] . '/v1/publish/check';
			$challenge = SiteIdentity::base64url_encode( random_bytes( 32 ) );
			$now       = time();
			$proof     = JWT::encode(
				array(
					'iss'        => wp_parse_url( $s['resource'], PHP_URL_HOST ),
					'aud'        => $url,
					'jti'        => $challenge,
					'iat'        => $now,
					'exp'        => $now + 30,
					'resource'   => $s['resource'],
					'site_id'    => $s['site_id'],
					'tenant_id'  => $s['tenant_id'],
					'grant_id'   => $binding['grant_id'],
					'client_id'  => $binding['client_id'],
					'subject_id' => $binding['subject_id'],
				),
				SiteIdentity::base64url_encode( $identity->secret_key() ),
				'EdDSA',
				$identity->kid(),
				array( 'typ' => 'wpauto-grant-check+jwt' )
			);
			$res       = wp_safe_remote_post(
				$url,
				array(
					'timeout'             => 4,
					'redirection'         => 0,
					'limit_response_size' => 512,
					'headers'             => array(
						'Content-Type'  => 'application/x-www-form-urlencoded',
						'Cache-Control' => 'no-store',
					),
					'body'                => http_build_query( array( 'proof' => $proof ) ),
				)
			);
			if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
				return false;
			}
			$data = json_decode( wp_remote_retrieve_body( $res ), true, 4, JSON_THROW_ON_ERROR );
			return true === ( $data['active'] ?? null ) && ( $data['challenge'] ?? null ) === $challenge;
		} catch ( \Throwable $error ) {
			return false;
		}
	}
}
