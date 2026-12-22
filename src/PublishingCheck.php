<?php
namespace WPAuto\Connector;

use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Eddsa;
use Lcobucci\JWT\Signer\Key\InMemory;
use WPAuto\Connector\Pairing\SiteIdentity;
use WPAuto\Connector\Pairing\SiteIdentityRepository;

defined( 'ABSPATH' ) || exit;

/** Read-only control-plane check. No tool arguments or article data leave the site. */
final class PublishingCheck {
	public static function active( array $binding ): bool {
		try {
			$identity = ( new SiteIdentityRepository() )->load();
			$s = $binding['site'];
			if ( ! $identity || $identity->kid() !== $s['site_key_kid'] ) {
				return false;
			}
			$url = $s['platform_issuer'] . '/v1/publish/check';
			$challenge = SiteIdentity::base64url_encode( random_bytes( 32 ) );
			$now = new \DateTimeImmutable( '@' . time() );
			$config = Configuration::forAsymmetricSigner(
				new Eddsa(), InMemory::plainText( $identity->secret_key() ), InMemory::plainText( $identity->public_key() )
			);
			$proof = $config->builder()->withHeader( 'typ', 'wpauto-grant-check+jwt' )
				->withHeader( 'kid', $identity->kid() )
				->issuedBy( wp_parse_url( $s['resource'], PHP_URL_HOST ) )
				->permittedFor( $url )->identifiedBy( $challenge )->issuedAt( $now )
				->expiresAt( $now->modify( '+30 seconds' ) )
				->withClaim( 'resource', $s['resource'] )->withClaim( 'site_id', $s['site_id'] )
				->withClaim( 'tenant_id', $s['tenant_id'] )->withClaim( 'grant_id', $binding['grant_id'] )
				->withClaim( 'client_id', $binding['client_id'] )->withClaim( 'subject_id', $binding['subject_id'] )
				->getToken( $config->signer(), $config->signingKey() )->toString();
			$res = wp_safe_remote_post( $url, array(
				'timeout' => 4, 'redirection' => 0, 'limit_response_size' => 512,
				'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded', 'Cache-Control' => 'no-store' ),
				'body' => http_build_query( array( 'proof' => $proof ) ),
			) );
			if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
				return false;
			}
			$data = json_decode( wp_remote_retrieve_body( $res ), true, 4, JSON_THROW_ON_ERROR );
			return true === ( $data['active'] ?? null ) && $challenge === ( $data['challenge'] ?? null );
		} catch ( \Throwable $error ) {
			return false;
		}
	}
}
