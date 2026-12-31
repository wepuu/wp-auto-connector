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

/** AIOSEO 5.0.1.1. Read the native row without triggering getPost migrations. */
final class AioseoProvider extends M4SeoProvider {
	private const MODEL  = \AIOSEO\Plugin\Common\Models\Post::class;
	private const EXTRAS = array(
		'robots_noarchive',
		'robots_nosnippet',
		'robots_noimageindex',
		'robots_noodp',
		'robots_notranslate',
		'robots_max_snippet',
		'robots_max_videopreview',
		'robots_max_imagepreview',
	);

	/**
	 * Private provider identity.
	 */
	public function key(): string {
		return 'aioseo';
	}

	/**
	 * Installed version, or empty when inactive.
	 */
	public function runtime_version(): string {
		return defined( 'AIOSEO_FILE' ) && function_exists( 'aioseo' ) ? (string) ( aioseo()->version ?? '' ) : '';
	}

	/**
	 * Require the exact supported runtime.
	 */
	public function is_available(): bool {
		return '5.0.1.1' === $this->runtime_version() && class_exists( self::MODEL ) && isset( aioseo()->core->db, aioseo()->access );
	}

	/**
	 * Require access to all mapped fields.
	 */
	public function can_read(): bool {
		if ( ! $this->is_available() ) {
			return false;
		}
		foreach ( array( 'aioseo_page_general_settings', 'aioseo_page_analysis', 'aioseo_page_advanced_settings' ) as $cap ) {
			if ( ! aioseo()->access->hasAccess( $cap ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Check for unrepresentable combinations.
	 *
	 * @param array $state Complete validated state.
	 */
	public function supports( array $state ): bool {
		$robots = $state['robots'];
		return ( 'default' === $robots['index'] ) === ( 'default' === $robots['follow'] );
	}

	/**
	 * Fetch at most two rows without triggering provider migrations.
	 *
	 * @param int $post_id WordPress object ID.
	 */
	private function load( int $post_id ) {
		$query = aioseo()->core->db->start( 'aioseo_posts' )->where( 'post_id', $post_id )->limit( 2 )->resetCache()->run();
		if ( $query->lastError() || $query->numRows() > 1 ) {
			return null;
		}
		$post = $query->model( self::MODEL );
		if ( $post->exists() && (int) $post->post_id !== $post_id ) {
			return null;
		}
		return $post;
	}

	/**
	 * Load bounded native values.
	 *
	 * @param int $post_id WordPress object ID.
	 */
	public function read_state( int $post_id ) {
		try {
			$post = $this->load( $post_id );
			if ( ! $post ) {
				return $this->unsupported();
			}
			$words = array();
			if ( '' !== ( $post->focus_keyword ?? '' ) ) {
				$words[] = $post->focus_keyword;
			}
			$additional = $post->additional_keywords ?? array();
			if ( ! is_array( $additional ) || count( $additional ) > 4 || ( $additional && ! $words ) ) {
				return $this->unsupported();
			}
			foreach ( $additional as $entry ) {
				$words[] = $entry->word ?? null;
			}
			if ( ! empty( $post->keyphrases ) ) {
				$legacy = \AIOSEO\Plugin\Common\Models\Post::getKeywordColumnsFromKeyphrases( $post->keyphrases );
				$prior  = array_merge( array( $legacy['focus_keyword'] ?? '' ), array_column( $legacy['additional_keywords'] ?? array(), 'word' ) );
				if ( array( '' ) !== $prior && $words !== $prior ) {
					return $this->unsupported();
				}
			}
			$extras = array();
			foreach ( self::EXTRAS as $field ) {
				$extras[] = $field . ':' . (string) ( $post->$field ?? '' );
			}
			$default = $post->robots_default ?? true;
			$state   = array(
				'title'          => $post->title ?? '',
				'description'    => $post->description ?? '',
				'canonical_url'  => $post->canonical_url ?? '',
				'focus_keywords' => $words,
				'robots'         => array(
					'index'  => $default ? 'default' : ( $post->robots_noindex ? 'noindex' : 'index' ),
					'follow' => $default ? 'default' : ( $post->robots_nofollow ? 'nofollow' : 'follow' ),
				),
				'protected'      => array( 'raw_robots' => $extras ),
			);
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
		$post = $this->load( $post_id );
		if ( ! $post ) {
			return $this->unsupported();
		}
		$post->post_id = $post_id;
		$mirror        = array();
		foreach ( $fields as $field ) {
			if ( 'robots' === $field ) {
				$post->robots_default  = 'default' === $state['robots']['index'];
				$post->robots_noindex  = 'noindex' === $state['robots']['index'];
				$post->robots_nofollow = 'nofollow' === $state['robots']['follow'];
			} elseif ( 'focus_keywords' === $field ) {
				$words                     = $state['focus_keywords'];
				$post->focus_keyword       = array_shift( $words );
				$post->additional_keywords = array_map(
					static fn( $word ) => array(
						'word'  => $word,
						'score' => 0,
					),
					$words
				);
				$post->keyphrases          = \AIOSEO\Plugin\Common\Models\Post::getKeyphrasesFromKeywordColumns(
					$post->focus_keyword,
					$post->additional_keywords,
					$post->keyphrases ?? null
				);
			} else {
				$post->$field = '' === $state[ $field ] ? null : $state[ $field ];
				if ( 'canonical_url' !== $field ) {
					$mirror[ $field ] = wp_slash( $state[ $field ] );
				}
			}
		}
		$post->save();
		if ( ! empty( $post->lastError ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native AIOSEO model property.
			return $this->unsupported();
		}
		if ( $mirror ) {
			\AIOSEO\Plugin\Common\Models\Post::updatePostMeta( $post_id, $mirror );
		}
		return true;
	}
}
