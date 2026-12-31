<?php
/**
 * M4 adapter admission and lossless mapping tests.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Tests;

use PHPUnit\Framework\TestCase;
use WPAuto\Connector\Seo\AioseoProvider;
use WPAuto\Connector\Seo\YoastSeoProvider;

/** Native fields must never be emulated with private overrides. */
final class M4SeoProviderTest extends TestCase {
	/** No plugin bootstrap means no read or write access. */
	public function test_inactive_adapters_cannot_write(): void {
		foreach ( array( new YoastSeoProvider(), new AioseoProvider() ) as $provider ) {
			self::assertFalse( $provider->is_available() );
			self::assertFalse( $provider->can_write() );
			self::assertFalse( $provider->can_read() );
		}
	}

	/** Check every pair of directives and every allowed keyword count. */
	public function test_lossless_subset(): void {
		$yoast = new YoastSeoProvider();
		$aio   = new AioseoProvider();
		foreach ( array( 'index', 'noindex', 'default' ) as $index ) {
			foreach ( array( 'follow', 'nofollow', 'default' ) as $follow ) {
				foreach ( range( 0, 5 ) as $count ) {
					$state = array(
						'robots'         => array(
							'index'  => $index,
							'follow' => $follow,
						),
						'focus_keywords' => array_slice( array( 'a', 'b', 'c', 'd', 'e' ), 0, $count ),
					);
					self::assertSame( $count <= 1 && 'follow' !== $follow, $yoast->supports( $state ) );
					self::assertSame( ( 'default' === $index ) === ( 'default' === $follow ), $aio->supports( $state ) );
				}
			}
		}
	}

	/** Reject unexpected extra phrases, damaged fields and unsupported directives. */
	public function test_invalid_native_data_fails_closed(): void {
		$provider = new YoastSeoProvider();
		$previous = $GLOBALS['wp_auto_test_post_meta'] ?? array();
		try {
			foreach ( array(
				'focuskeywords'       => '[{}]',
				'canonical'           => 'relative',
				'meta-robots-noindex' => '3',
				'focuskw'             => 'one,two',
				'title'               => '<b>bad</b>',
			) as $field => $value ) {
				$GLOBALS['wp_auto_test_post_meta'][7] = array( '_yoast_wpseo_' . $field => $value );
				$result                               = $provider->read_state( 7 );
				self::assertInstanceOf( \WP_Error::class, $result );
				self::assertSame( 'wp_auto_seo_state_unsupported', $result->get_error_code() );
			}
		} finally {
			$GLOBALS['wp_auto_test_post_meta'] = $previous;
		}
	}
}
