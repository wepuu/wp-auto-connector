<?php
/**
 * Local publication review boundaries.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Tests;

use PHPUnit\Framework\TestCase;
use WPAuto\Connector\OAuth\BearerRequestContext;
use WPAuto\Connector\Pairing\SiteIdentity;
use WPAuto\Connector\Pairing\SiteIdentityRepository;
use WPAuto\Connector\Publishing;
use WPAuto\Connector\PublishingCheck;

/** Verify publication gates without contacting a site or the platform. */
final class PublishingTest extends TestCase {
	/** Ordinary read-only clients remain independent of the publishing profile. */
	public function test_ordinary_client_does_not_gain_publish_access(): void {
		Publishing::check_client( 'reader', array( 'mcp:read' ) );
		$this->expectException( \RuntimeException::class );
		$this->expectExceptionMessage( 'invalid_publish_profile' );
		Publishing::check_client( 'reader', Publishing::SCOPES );
	}

	/** A publishing client cannot substitute a partial scope set. */
	public function test_rejects_partial_scope_set(): void {
		$this->expectException( \RuntimeException::class );
		$this->expectExceptionMessage( 'invalid_publish_profile' );
		Publishing::check_client( 'wpauto-chatgpt-publish-local', array( 'mcp:read' ) );
	}

	/** Missing local identity cannot authorize an approval. */
	public function test_unpaired_site_denies_approval(): void {
		$options = $GLOBALS['wp_auto_test_options'];
		try {
			$GLOBALS['wp_auto_test_options'] = array();
			self::assertFalse( PublishingCheck::active( array( 'site' => array( 'site_key_kid' => 'unpaired' ) ) ) );
		} finally {
			$GLOBALS['wp_auto_test_options'] = $options;
		}
	}

	/** Verify the outbound proof independently and require a fresh matching reply. */
	public function test_publish_check_sends_only_bound_control_metadata(): void {
		$options  = $GLOBALS['wp_auto_test_options'];
		$autoload = $GLOBALS['wp_auto_test_option_autoload'];
		try {
			$GLOBALS['wp_auto_test_options']      = array();
			$identity                             = ( new SiteIdentityRepository() )->get_or_create();
			$site                                 = array(
				'site_key_kid'    => $identity->kid(),
				'platform_issuer' => 'https://auth.example.test',
				'resource'        => 'https://example.test/wp-json/wp-auto/mcp',
				'site_id'         => 'site_00000001',
				'tenant_id'       => '11111111-1111-4111-8111-111111111111',
			);
			$binding                              = array(
				'site'       => $site,
				'grant_id'   => 'grant_00000001',
				'client_id'  => 'client_00000001',
				'subject_id' => 'subject_00000001',
				'user_id'    => 42,
			);
			$reply                                = 'active';
			$GLOBALS['wp_auto_test_publish_post'] = static function ( $url, $args ) use ( $identity, $site, $binding, &$reply ) {
				parse_str( $args['body'], $body );
				$parts  = explode( '.', $body['proof'] );
				$header = json_decode( SiteIdentity::base64url_decode( $parts[0] ), true, 8, JSON_THROW_ON_ERROR );
				$claims = json_decode( SiteIdentity::base64url_decode( $parts[1] ), true, 8, JSON_THROW_ON_ERROR );
				if ( ! sodium_crypto_sign_verify_detached( SiteIdentity::base64url_decode( $parts[2] ), $parts[0] . '.' . $parts[1], $identity->public_key() )
					|| array( 'proof' ) !== array_keys( $body ) || 0 !== $args['redirection']
					|| 'wpauto-grant-check+jwt' !== $header['typ'] || 'EdDSA' !== $header['alg'] || $identity->kid() !== $header['kid']
					|| $site['platform_issuer'] . '/v1/publish/check' !== $url || $claims['aud'] !== $url || 'example.test' !== $claims['iss']
					|| 30 !== $claims['exp'] - $claims['iat'] || 43 !== strlen( $claims['jti'] ) || 11 !== count( $claims ) ) {
					return array( 'status' => 403 );
				}
				foreach ( array( 'tenant_id', 'site_id', 'resource', 'grant_id', 'client_id', 'subject_id' ) as $key ) {
					if ( ( $site[ $key ] ?? $binding[ $key ] ) !== $claims[ $key ] ) {
						return array( 'status' => 403 );
					}
				}
				return array(
					'status' => 200,
					'body'   => wp_json_encode(
						array(
							'active'    => 'inactive' !== $reply,
							'challenge' => 'mismatch' === $reply ? 'wrong' : $claims['jti'],
						)
					),
				);
			};
			self::assertTrue( PublishingCheck::active( $binding ) );
			$reply = 'inactive';
			self::assertFalse( PublishingCheck::active( $binding ) );
			$reply = 'mismatch';
			self::assertFalse( PublishingCheck::active( $binding ) );
		} finally {
			unset( $GLOBALS['wp_auto_test_publish_post'] );
			$GLOBALS['wp_auto_test_options']         = $options;
			$GLOBALS['wp_auto_test_option_autoload'] = $autoload;
		}
	}

	/** Metadata changes only pause live intents in the current site's table. */
	public function test_invalidation_binds_site_and_post_separately(): void {
		global $wpdb;
		$original = array( $wpdb->prefix, $wpdb->rows_affected, $wpdb->last_error );
		$saved    = array();
		foreach ( array( 'options', 'posts', 'db_prepared_queries', 'db_query_calls', 'db_return_override', 'get_post_calls' ) as $key ) {
			$saved[ $key ] = $GLOBALS[ 'wp_auto_test_' . $key ];
		}
		try {
			$wpdb->prefix                                = 'wp_42_';
			$GLOBALS['wp_auto_test_options']             = array( 'wp_auto_connector_intents_ready' => 1 );
			$GLOBALS['wp_auto_test_posts']               = array(
				(object) array(
					'ID'        => 17,
					'post_type' => 'post',
				),
			);
			$GLOBALS['wp_auto_test_db_prepared_queries'] = array();
			$GLOBALS['wp_auto_test_db_return_override']  = 1;
			$publishing                                  = new Publishing( new BearerRequestContext() );
			$publishing->meta_changed( 1, 17, 'other' );
			$publishing->invalidate( 18 );
			self::assertSame( array(), $GLOBALS['wp_auto_test_db_prepared_queries'] );
			$publishing->meta_changed( 1, 17, '_thumbnail_id' );
			$queries = $GLOBALS['wp_auto_test_db_prepared_queries'];
			self::assertCount( 1, $queries );
			self::assertSame( array( 'wp_42_wp_auto_connector_intents', 17 ), $queries[0]['args'] );
			self::assertSame( "UPDATE %i SET state='paused' WHERE article=%d AND state IN ('pending','scheduled')", $queries[0]['query'] );
		} finally {
			$wpdb->prefix        = $original[0];
			$wpdb->rows_affected = $original[1];
			$wpdb->last_error    = $original[2];
			foreach ( $saved as $key => $value ) {
				$GLOBALS[ 'wp_auto_test_' . $key ] = $value;
			}
		}
	}
}
