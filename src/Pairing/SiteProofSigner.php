<?php
/**
 * Site proof signing through the reviewed JOSE library.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Pairing;

use Firebase\JWT\JWT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Produces short-lived EdDSA pairing and consent proofs. */
final class SiteProofSigner {
	private const PROOF_TTL_SECONDS = 60;

	/**
	 * Sign a pairing proof with the site-local key.
	 *
	 * @param SiteIdentity                                                                                                                                                                         $identity Site-local identity.
	 * @param array{tenant_id:string,pairing_attempt_id:string,site_id:string,challenge:string,platform_issuer:string,platform_signing_key_pem:string,platform_signing_kid:string,resource:string} $request  Validated request.
	 * @param \DateTimeImmutable|null                                                                                                                                                              $now      Optional clock for tests.
	 */
	public function sign_pairing( SiteIdentity $identity, array $request, ?\DateTimeImmutable $now = null ): string {
		$issued_at = ( $now ?? new \DateTimeImmutable() )->getTimestamp();
		return JWT::encode(
			array(
				'kind'                        => 'pairing',
				'protocol_version'            => '1',
				'iss'                         => CanonicalResource::hostname( $request['resource'] ),
				'platform_issuer'             => $request['platform_issuer'],
				'tenant_id'                   => $request['tenant_id'],
				'pairing_attempt_id'          => $request['pairing_attempt_id'],
				'site_id'                     => $request['site_id'],
				'platform_signing_key_sha256' => SiteIdentity::base64url_encode( hash( 'sha256', $request['platform_signing_key_pem'], true ) ),
				'platform_signing_kid'        => $request['platform_signing_kid'],
				'resource'                    => $request['resource'],
				'challenge'                   => $request['challenge'],
				'iat'                         => $issued_at,
				'exp'                         => $issued_at + self::PROOF_TTL_SECONDS,
			),
			SiteIdentity::base64url_encode( $identity->secret_key() ),
			'EdDSA',
			$identity->kid(),
			array( 'typ' => 'wepuu-site-proof+jwt' )
		);
	}

	/**
	 * Sign a local-user consent proof without exposing the WordPress user ID.
	 *
	 * @param SiteIdentity                                                                                                                                                                          $identity Site-local identity.
	 * @param array{tenant_id:string,site_id:string,grant_id:string,subject_id:string,client_id:string,scopes:list<string>,challenge:string,platform_issuer:string,resource:string,decision:string} $request  Validated consent request.
	 * @param \DateTimeImmutable|null                                                                                                                                                               $now      Optional clock for tests.
	 */
	public function sign_consent( SiteIdentity $identity, array $request, ?\DateTimeImmutable $now = null ): string {
		$issued_at = ( $now ?? new \DateTimeImmutable() )->getTimestamp();
		return JWT::encode(
			array(
				'kind'             => 'consent',
				'protocol_version' => '1',
				'iss'              => CanonicalResource::hostname( $request['resource'] ),
				'platform_issuer'  => $request['platform_issuer'],
				'tenant_id'        => $request['tenant_id'],
				'site_id'          => $request['site_id'],
				'grant_id'         => $request['grant_id'],
				'subject_id'       => $request['subject_id'],
				'client_id'        => $request['client_id'],
				'aud'              => $request['resource'],
				'scope'            => $request['scopes'],
				'decision'         => $request['decision'],
				'resource'         => $request['resource'],
				'challenge'        => $request['challenge'],
				'iat'              => $issued_at,
				'exp'              => $issued_at + self::PROOF_TTL_SECONDS,
			),
			SiteIdentity::base64url_encode( $identity->secret_key() ),
			'EdDSA',
			$identity->kid(),
			array( 'typ' => 'wepuu-site-proof+jwt' )
		);
	}
}
