<?php
/**
 * Local M4 provider boundary.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Seo;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Yoast SEO 28.4 free edition. Never store an array as a single focus phrase. */
final class YoastSeoProvider extends M4SeoProvider {
	private const KEYS  = array(
		'title'          => 'title',
		'description'    => 'metadesc',
		'canonical_url'  => 'canonical',
		'focus_keywords' => 'focuskw',
	);
	private const INDEX = array( 'default', 'noindex', 'index' );

	/**
	 * Private provider identity.
	 */
	public function key(): string {
		return 'yoast';
	}

	/**
	 * Installed version, or empty when inactive.
	 */
	public function runtime_version(): string {
		return defined( 'WPSEO_VERSION' ) ? (string) WPSEO_VERSION : '';
	}

	/**
	 * Require the exact supported runtime.
	 */
	public function is_available(): bool {
		return '28.4' === $this->runtime_version() && defined( 'WPSEO_FILE' ) && ! defined( 'WPSEO_PREMIUM_FILE' )
			&& class_exists( 'WPSEO_Meta' ) && class_exists( 'WPSEO_Capability_Utils' );
	}

	/**
	 * Require access to all mapped fields.
	 */
	public function can_read(): bool {
		return $this->is_available() && \WPSEO_Capability_Utils::current_user_can( 'wpseo_edit_advanced_metadata' );
	}

	/**
	 * Check for unrepresentable combinations.
	 *
	 * @param array $state Complete validated state.
	 */
	public function supports( array $state ): bool {
		return count( $state['focus_keywords'] ) <= 1 && 'follow' !== $state['robots']['follow'];
	}

	/**
	 * Load bounded native values.
	 *
	 * @param int $post_id WordPress object ID.
	 */
	public function read_state( int $post_id ) {
		try {
			$state = array();
			foreach ( self::KEYS as $field => $key ) {
				$state[ $field ] = get_post_meta( $post_id, '_yoast_wpseo_' . $key, true );
			}
			$phrase                  = $state['focus_keywords'];
			$state['focus_keywords'] = '' === $phrase ? array() : array( $phrase );
			$index                   = get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true );
			$follow                  = get_post_meta( $post_id, '_yoast_wpseo_meta-robots-nofollow', true );
			$advanced                = get_post_meta( $post_id, '_yoast_wpseo_meta-robots-adv', true );
			$extra                   = get_post_meta( $post_id, '_yoast_wpseo_focuskeywords', true );
			if ( ! in_array( $extra, array( '', '[]' ), true ) || ! is_string( $advanced ) || strlen( $advanced ) > 2048
				|| ! in_array( $index, array( '', '0', '1', '2' ), true ) || ! in_array( $follow, array( '', '0', '1' ), true ) ) {
				return $this->unsupported();
			}
			$state['robots']    = array(
				'index'  => self::INDEX[ (int) $index ],
				'follow' => '1' === $follow ? 'nofollow' : 'default',
			);
			$state['protected'] = array( 'raw_robots' => array( 'advanced:' . $advanced ) );
			return $this->valid( $state ) ? $state : $this->unsupported();
		} catch ( \Throwable ) {
			return $this->unsupported();
		}
	}

	/**
	 * Persist only changed fields.
	 *
	 * @param int   $post_id WordPress object ID.
	 * @param array $state   Validated target state.
	 * @param array $fields  Changed fields.
	 */
	public function write_state( int $post_id, array $state, array $fields = array() ) {
		if ( ! $this->can_write() || array_diff( $fields, self::FIELDS ) || ! $this->valid( $state ) ) {
			return $this->unsupported();
		}
		$patch = array();
		foreach ( $fields as $field ) {
			if ( 'robots' === $field ) {
				$patch['meta-robots-noindex']  = 'default' === $state['robots']['index'] ? '' : (string) array_search( $state['robots']['index'], self::INDEX, true );
				$patch['meta-robots-nofollow'] = 'nofollow' === $state['robots']['follow'] ? '1' : '';
			} else {
				$patch[ self::KEYS[ $field ] ] = 'focus_keywords' === $field ? ( $state[ $field ][0] ?? '' ) : $state[ $field ];
			}
		}
		foreach ( $patch as $key => $value ) {
			if ( get_post_meta( $post_id, '_yoast_wpseo_' . $key, true ) === $value ) {
				continue;
			}
			$ok = '' === $value ? \WPSEO_Meta::delete( $key, $post_id ) : \WPSEO_Meta::set_value( $key, $value, $post_id );
			if ( ! $ok ) {
				return $this->unsupported();
			}
		}
		return true;
	}
}
