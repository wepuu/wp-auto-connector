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

/** Shared guard for native, explicit overrides in the isolated M4 profile. */
abstract class M4SeoProvider implements SeoProviderInterface {
	protected const FIELDS = array( 'title', 'description', 'canonical_url', 'focus_keywords', 'robots' );

	/** Provider mapping revision participates in the existing concurrency check. */
	final public function adapter_version(): string {
		return '1';
	}

	/** Require the same effective access for all five groups on both paths. */
	final public function can_write(): bool {
		return $this->can_read();
	}

	/**
	 * Check that the entire state can be represented.
	 *
	 * @param array $state Validated target state.
	 */
	abstract public function supports( array $state ): bool;

	/**
	 * Validate provider state before exposing or storing values.
	 *
	 * @param array $state Candidate record.
	 */
	final protected function valid( array $state ): bool {
		foreach ( array(
			'title'         => 500,
			'description'   => 2000,
			'canonical_url' => 2048,
		) as $field => $limit ) {
			if ( ! $this->text( $state[ $field ] ?? null, $limit ) ) {
				return false;
			}
		}
		if ( '' !== $state['canonical_url'] ) {
			$url = wp_parse_url( $state['canonical_url'] );
			if ( ! isset( $url['scheme'], $url['host'] ) || '' === $url['host'] || ! in_array( strtolower( $url['scheme'] ), array( 'http', 'https' ), true ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['fragment'] ) ) {
				return false;
			}
		}
		$words = $state['focus_keywords'] ?? null;
		if ( ! is_array( $words ) || ! array_is_list( $words ) || count( $words ) > 5 ) {
			return false;
		}
		foreach ( $words as $word ) {
			if ( ! $this->text( $word, 200 ) || '' === $word || trim( $word ) !== $word || str_contains( $word, ',' ) ) {
				return false;
			}
		}
		$robots = $state['robots'] ?? null;
		return array_unique( $words ) === $words && is_array( $robots ) && 2 === count( $robots )
			&& in_array( $robots['index'] ?? null, array( 'index', 'noindex', 'default' ), true )
			&& in_array( $robots['follow'] ?? null, array( 'follow', 'nofollow', 'default' ), true )
			&& $this->supports( $state );
	}

	/**
	 * Reject non-plain text without silently changing it.
	 *
	 * @param mixed $text  Candidate text.
	 * @param int   $limit Character limit.
	 */
	private function text( $text, int $limit ): bool {
		return is_string( $text ) && strlen( $text ) <= 4 * $limit
			&& 0 === preg_match( '/[\x00-\x1F\x7F]|<[^>]*>/u', $text )
			&& ( function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text ) ) <= $limit;
	}

	/** Hide provider-specific failure details. */
	final protected function unsupported(): WP_Error {
		return new WP_Error( 'wp_auto_seo_state_unsupported', __( 'The SEO state is not supported.', 'wepuu-auto-connector' ), array( 'status' => 409 ) );
	}
}
