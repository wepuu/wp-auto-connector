<?php
/** Local M3 candidate. No public publishing endpoint. */
namespace WPAuto\Connector;

use WPAuto\Connector\OAuth\BearerRequestContext;
use WPAuto\Connector\Pairing\ConnectionSettings;
use WPAuto\Connector\Grants\LocalGrantRepository;

defined( 'ABSPATH' ) || exit;

final class Publishing {
	public const TOOLS = array( 'wp-auto/publish-prepare', 'wp-auto/publish-status', 'wp-auto/publish-cancel', 'wp-auto/publish-confirm' );
	public const SCOPES = array( 'mcp:read', 'mcp:publish' );
	private const HOOK = 'wp_auto_connector_publish_due';
	private const ROUTE = 'wp_auto_connector_review';
	private string $table;
	private array $card = array();

	public function __construct( private BearerRequestContext $context ) {
		global $wpdb;
		$this->table = $wpdb->prefix . 'wp_auto_connector_intents';
	}

	public static function enabled(): bool {
		return defined( 'WP_AUTO_CONNECTOR_M3_CLIENT' ) && function_exists( 'wp_get_environment_type' )
			&& 'local' === wp_get_environment_type()
			&& is_string( WP_AUTO_CONNECTOR_M3_CLIENT )
			&& 1 === preg_match( '/^wpauto-chatgpt-publish-[a-z0-9-]{1,64}$/D', WP_AUTO_CONNECTOR_M3_CLIENT );
	}

	public static function check_client( string $client, array $scopes ): void {
		if ( in_array( 'mcp:publish', $scopes, true ) || str_starts_with( $client, 'wpauto-chatgpt-publish-' ) ) {
			if ( ! self::enabled() || WP_AUTO_CONNECTOR_M3_CLIENT !== $client || self::SCOPES !== $scopes ) {
				throw new \RuntimeException( 'invalid_publish_profile' );
			}
		}
	}

	/** Explicit opt-in only. Never create tables at service startup. */
	public function install(): void {
		global $wpdb;
		if ( ! self::enabled() || ! current_user_can( 'manage_options' ) ) {
			throw new \RuntimeException( 'disabled' );
		}
		$wpdb->query( "CREATE TABLE IF NOT EXISTS {$this->table} (
			ref char(36) PRIMARY KEY, article bigint unsigned NOT NULL,
			state varchar(20) NOT NULL, payload longtext NOT NULL, KEY article_state (article,state)
		) ENGINE=InnoDB " . $wpdb->get_charset_collate() );
		if ( $wpdb->last_error ) {
			throw new \RuntimeException( 'intent_schema' );
		}
		update_option( 'wp_auto_connector_intents_ready', 1, false );
	}

	public function register(): void {
		add_action( 'wp_abilities_api_init', array( $this, 'abilities' ) );
		add_filter( 'rest_post_dispatch', function ( $response, $server, $request ) {
			$card = $this->card;
			$this->card = array();
			return $this->binding() ? ReviewCard::decorate( $response, $server, $request, $card ) : $response;
		}, 50, 3 );
		add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
			return $this->binding() ? ReviewCard::template( $result, $server, $request ) : $result;
		}, 20, 3 );
		add_action( 'admin_post_' . self::ROUTE, array( $this, 'review' ) );
		add_action( 'admin_post_nopriv_' . self::ROUTE, array( $this, 'login' ) );
		add_action( self::HOOK, array( $this, 'due' ) );
		add_action( 'post_updated', array( $this, 'invalidate' ) );
		add_action( 'set_object_terms', array( $this, 'invalidate' ) );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( $this, 'meta_changed' ), 10, 3 );
		}
	}

	public function meta_changed( $meta_id, int $id, string $key ): void {
		if ( in_array( $key, array( '_thumbnail_id', 'rank_math_title', 'rank_math_description' ), true ) ) {
			$this->invalidate( $id );
		}
	}

	/** A changed version cannot become valid again by restoring its previous text. */
	public function invalidate( int $id ): void {
		global $wpdb;
		if ( ! get_option( 'wp_auto_connector_intents_ready' ) || 'post' !== get_post_type( $id ) ) {
			return;
		}
		$wpdb->query( $wpdb->prepare(
			"UPDATE {$this->table} SET state='paused' WHERE article=%d AND state IN ('pending','scheduled')", $id
		) );
	}

	public function abilities(): void {
		$ref = array( 'type' => 'string', 'format' => 'uuid' );
		$schema = array(
			'id' => array( 'type' => 'integer', 'minimum' => 1 ),
			'operation' => array( 'type' => 'string', 'enum' => array( 'publish', 'schedule', 'update' ) ),
			'utc' => array( 'type' => 'integer', 'minimum' => 1 ),
			'title' => array( 'type' => 'string', 'maxLength' => 250 ),
			'content' => array( 'type' => 'string', 'maxLength' => 50000 ),
		);
		$labels = array(
			__( 'Prepare a publication preview for owner review', 'wepuu-auto-connector' ),
			__( 'Read publication request status', 'wepuu-auto-connector' ),
			__( 'Cancel an unconfirmed request', 'wepuu-auto-connector' ),
			__( 'Confirm the exact publication shown in the review card', 'wepuu-auto-connector' ),
		);
		foreach ( self::TOOLS as $i => $name ) {
			wp_register_ability( $name, array(
				'label' => $labels[ $i ], 'description' => $labels[ $i ], 'category' => 'wp-auto-content',
				'input_schema' => array(
					'type' => 'object', 'additionalProperties' => false,
					'properties' => 3 === $i ? array( 'ref'=>$ref, 'proof'=>array( 'type'=>'string', 'pattern'=>'^[A-Za-z0-9]{48}$' ) ) : ( $i ? array( 'ref' => $ref ) : $schema ),
					'required' => 3 === $i ? array( 'ref', 'proof' ) : ( $i ? array( 'ref' ) : array( 'id', 'operation' ) ),
				),
				'permission_callback' => fn() => null !== $this->binding(),
				'execute_callback' => function ( $input ) use ( $i ) {
					try {
						return $this->tool( $i, $input );
					} catch ( \Throwable $e ) {
						return new \WP_Error( 'wp_auto_connector_review_denied', __( 'Publication request unavailable.', 'wepuu-auto-connector' ) );
					}
				},
				'meta' => array( 'annotations' => array( 'readonly' => 1 === $i, 'destructive' => $i >= 2, 'idempotent' => 0 !== $i ) ),
			) );
		}
	}

	private function binding(): ?array {
		$b = $this->context->identity();
		if ( ! self::enabled() || ! get_option( 'wp_auto_connector_intents_ready' ) || ! $b || WP_AUTO_CONNECTOR_M3_CLIENT !== $b['client_id']
			|| self::SCOPES !== $b['scopes'] || get_current_user_id() !== $b['user_id'] ) {
			return null;
		}
		unset( $b['jti'] );
		$site = ( new ConnectionSettings() )->load();
		if ( ! $site ) {
			return null;
		}
		$b['site'] = array_intersect_key( $site, array_flip( array( 'tenant_id','site_id','resource','site_key_kid','platform_issuer' ) ) );
		return $this->active( $b ) ? $b : null;
	}

	private function active( array $b ): bool {
		$settings = new ConnectionSettings();
		$grant = ( new LocalGrantRepository() )->find_active( $b['grant_id'], $settings );
		$site = $settings->load();
		return self::enabled() && $grant && $site && $b['site'] === array_intersect_key( $site, $b['site'] )
			&& $grant['user_id'] === $b['user_id'] && $grant['client_id'] === $b['client_id']
			&& WP_AUTO_CONNECTOR_M3_CLIENT === $b['client_id'] && self::SCOPES === $grant['scopes'];
	}

	private function snapshot( int $id, int $actor ): array {
		clean_post_cache( $id );
		$p = get_post( $id );
		if ( ! $p || 'post' !== $p->post_type || $p->post_password || ! user_can( $actor, 'publish_posts' )
			|| ! user_can( $actor, 'edit_post', $id ) || ! get_userdata( $actor ) ) {
			throw new \RuntimeException( 'denied' );
		}
		$terms = wp_get_object_terms( $id, array( 'category','post_tag' ), array( 'fields' => 'tt_ids' ) );
		if ( is_wp_error( $terms ) ) {
			throw new \RuntimeException( 'terms' );
		}
		sort( $terms );
		return array(
			'site' => home_url(), 'blog' => get_current_blog_id(), 'id' => $id, 'status' => $p->post_status,
			'author' => $p->post_author, 'slug' => $p->post_name, 'title' => $p->post_title,
			'content' => $p->post_content, 'excerpt' => $p->post_excerpt, 'modified' => $p->post_modified_gmt,
			'terms' => $terms, 'image' => get_post_thumbnail_id( $id ), 'timezone' => wp_timezone_string(),
			'seo_title' => get_post_meta( $id, 'rank_math_title', true ),
			'seo_description' => get_post_meta( $id, 'rank_math_description', true ),
		);
	}

	private function read( string $ref ): array {
		global $wpdb;
		if ( ! wp_is_uuid( $ref, 4 ) ) {
			throw new \RuntimeException( 'ref' );
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE ref=%s", $ref ), ARRAY_A );
		if ( ! $row ) {
			throw new \RuntimeException( 'missing' );
		}
		return json_decode( $row['payload'], true, 32, JSON_THROW_ON_ERROR ) + array( 'ref' => $ref, 'state' => $row['state'] );
	}

	private function move( array $r, string $state ): bool {
		global $wpdb;
		return 1 === $wpdb->update( $this->table, array( 'state' => $state ), array( 'ref' => $r['ref'], 'state' => $r['state'] ) );
	}

	private function card_digest( string $ref, array $intent, string $proof ): string {
		unset( $intent['ref'], $intent['state'], $intent['card_digest'] );
		return wp_hash( $ref . '|' . json_encode( $intent, JSON_THROW_ON_ERROR ) . '|' . $proof, 'nonce' );
	}

	private function tool( int $i, array $args ): array {
		global $wpdb;
		$b = $this->binding();
		if ( ! $b ) {
			throw new \RuntimeException( 'denied' );
		}
		if ( 0 === $i ) {
			$id = $args['id'];
			$before = $this->snapshot( $id, $b['user_id'] );
			$op = $args['operation'];
			$at = $args['utc'] ?? 0;
			$changes = array_intersect_key( $args, array( 'title'=>1, 'content'=>1 ) );
			if ( ( 'update' === $op ? 'publish' : 'draft' ) !== $before['status']
				|| ( 'update' === $op ) !== (bool) $changes
				|| ( 'schedule' === $op ? $at <= time() : 0 !== $at ) ) {
				throw new \RuntimeException( 'invalid_operation' );
			}
			foreach ( $changes as $key => $text ) {
				$text = 'title' === $key ? sanitize_text_field( $text ) : wp_kses_post( $text );
				if ( '' === trim( $text ) ) {
					throw new \RuntimeException( 'empty' );
				}
				$changes[ $key ] = $text;
			}
			$ref = wp_generate_uuid4();
			$payload = compact( 'before','op','at','changes','b' ) + array( 'expires' => time() + 300 );
			$proof = wp_generate_password( 48, false );
			$payload['card_digest'] = $this->card_digest( $ref, $payload, $proof );
			if ( 1 !== $wpdb->insert( $this->table, array( 'ref'=>$ref, 'article'=>$id, 'state'=>'pending', 'payload'=>wp_json_encode( $payload ) ) ) ) {
				throw new \RuntimeException( 'storage' );
			}
			$this->card = array(
				'ref'=>$ref, 'proof'=>$proof, 'before'=>$before, 'changes'=>$changes, 'operation'=>$op,
				'when'=>$at ? wp_date( DATE_ATOM, $at, new \DateTimeZone( $before['timezone'] ) ) : '',
				'expires'=>$payload['expires'],
			);
		} else {
			$ref = $args['ref'];
		}
		$r = $this->read( $ref );
		if ( $r['b'] !== $b ) {
			throw new \RuntimeException( 'binding' );
		}
		if ( 'pending' === $r['state'] && ( 2 === $i || $r['expires'] <= time() ) ) {
			$this->move( $r, 2 === $i ? 'cancelled' : 'expired' );
			$r = $this->read( $ref );
		}
		if ( 3 === $i ) {
			if ( 'pending' !== $r['state'] || ! isset( $r['card_digest'] )
				|| ! is_string( $args['proof'] ?? null ) || ! preg_match( '/^[A-Za-z0-9]{48}$/D', $args['proof'] )
				|| ! hash_equals( $r['card_digest'], $this->card_digest( $ref, $r, $args['proof'] ) ) ) {
				throw new \RuntimeException( 'invalid_review' );
			}
			$this->execute( $ref, false );
			$r = $this->read( $ref );
		}
		$result = array( 'ref'=>$ref, 'status'=>$r['state'], 'utc'=>$r['at'] );
		if ( in_array( $r['state'], array( 'pending', 'scheduled' ), true ) ) {
			$result['review_url'] = add_query_arg( array( 'action'=>self::ROUTE, 'ref'=>$ref ), admin_url( 'admin-post.php' ) );
		} elseif ( 'published' === $r['state'] && 'publish' === get_post_status( $r['before']['id'] ) ) {
			$result['link'] = get_permalink( $r['before']['id'] );
		}
		return $result;
	}

	/**
	 * Only fixed local assets may run in the site-owned frame.
	 *
	 * @param bool   $frame  Allow the approved frame ancestors.
	 * @param string $script Fixed session helper for signed-out visitors only.
	 */
	private function review_headers( bool $frame, string $script = '' ): void {
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		$ancestors = $frame ? 'https://chatgpt.com https://*.web-sandbox.oaiusercontent.com' : "'none'";
		$css       = str_replace( "\r\n", "\n", (string) file_get_contents( __DIR__ . '/review.css' ) );
		$policy    = "default-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors " . $ancestors;
		$policy .= "; style-src 'sha256-" . base64_encode( hash( 'sha256', $css, true ) ) . "'";
		if ( $script ) {
			$policy .= "; script-src 'sha256-" . base64_encode( hash( 'sha256', $script, true ) ) . "'";
		}
		header( 'Content-Security-Policy: ' . $policy );
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
		echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed local stylesheet, byte-matched by CSP.
	}

	/** Rebuild the public return path even when a proxy stripped the site prefix. */
	public function login(): void {
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		$ref = isset( $_GET['ref'] ) && is_string( $_GET['ref'] ) ? wp_unslash( $_GET['ref'] ) : '';
		if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! wp_is_uuid( $ref, 4 ) ) {
			wp_die( esc_html__( 'Request unavailable.', 'wepuu-auto-connector' ), '', array( 'response' => 403 ) );
		}
		if ( isset( $_GET['embedded'] ) || 'iframe' === ( $_SERVER['HTTP_SEC_FETCH_DEST'] ?? '' ) ) {
			$script = str_replace( "\r\n", "\n", (string) file_get_contents( __DIR__ . '/review-session.js' ) );
			$this->review_headers( true, $script );
			echo '<p id="message">' . esc_html__( '请在 WordPress 专页登录，再返回此卡片检查登录状态。也可以直接在专页确认。', 'wepuu-auto-connector' ) . '</p>';
			echo '<button type="button" id="session">' . esc_html__( '检查登录状态', 'wepuu-auto-connector' ) . '</button>';
			echo '<script>' . $script . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed local script, byte-matched by CSP.
			exit;
		}
		$return = add_query_arg( array( 'action' => self::ROUTE, 'ref' => $ref ), admin_url( 'admin-post.php' ) );
		wp_safe_redirect( wp_login_url( $return ), 302 );
		exit;
	}

	/** Only an authenticated site form can take a pending request to execution. */
	public function review(): void {
		$frame = isset( $_GET['embedded'] ) && '1' === $_GET['embedded'];
		$ref = sanitize_text_field( wp_unslash( $_GET['ref'] ?? '' ) );
		try {
			$r = $this->read( $ref );
			if ( ! is_user_logged_in() || get_current_user_id() !== $r['b']['user_id']
				|| ! current_user_can( 'edit_post', $r['before']['id'] )
				|| ( 'scheduled' !== $r['state'] && ! $this->active( $r['b'] ) ) ) {
				throw new \RuntimeException( 'identity' );
			}
			if ( 'pending' === $r['state'] && time() >= $r['expires'] ) {
				$this->move( $r, 'expired' );
				$r = $this->read( $ref );
			}
			if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
				check_admin_referer( self::ROUTE . $ref );
				$choice = sanitize_key( $_POST['choice'] ?? '' );
				if ( 'cancel' === $choice && in_array( $r['state'], array( 'pending','scheduled' ), true ) ) {
					$this->move( $r, 'cancelled' );
				} elseif ( 'approve' === $choice ) {
					$this->execute( $ref, false );
				}
				$r = $this->read( $ref );
			}
			$this->review_headers( $frame );
			echo '<h1>' . esc_html( $r['state'] ) . '</h1>';
			if ( ! in_array( $r['state'], array( 'pending','scheduled' ), true ) ) {
				exit;
			}
			$before = $r['before'];
			$labels = array(
				'publish' => __( 'Publish now', 'wepuu-auto-connector' ),
				'update' => __( 'Update published post', 'wepuu-auto-connector' ),
				'schedule' => __( 'Schedule publication', 'wepuu-auto-connector' ),
			);
			echo '<h2>' . esc_html( $labels[ $r['op'] ] ) . '</h2>';
			echo '<p>' . esc_html( $before['site'] . ' · #' . $before['id'] . ' · ' . $before['modified'] . ' UTC' ) . '</p>';
			if ( $r['at'] ) {
				$zone = new \DateTimeZone( $before['timezone'] );
				echo '<p>' . esc_html( wp_date( DATE_ATOM, $r['at'], $zone ) . ' · ' . $before['timezone'] ) . '</p>';
			}
			foreach ( array(
				'title' => __( 'Title', 'wepuu-auto-connector' ),
				'content' => __( 'Content', 'wepuu-auto-connector' ),
				'excerpt' => __( 'Excerpt', 'wepuu-auto-connector' ),
				'image' => __( 'Featured image ID', 'wepuu-auto-connector' ),
				'seo_title' => __( 'SEO title', 'wepuu-auto-connector' ),
				'seo_description' => __( 'SEO description', 'wepuu-auto-connector' ),
				'terms' => __( 'Category and tag IDs', 'wepuu-auto-connector' ),
			) as $field => $label ) {
				$old = $before[ $field ];
				echo '<h3>' . esc_html( $label ) . '</h3>';
				echo '<div>' . nl2br( esc_html( is_array( $old ) ? implode( ', ', $old ) : (string) $old ) ) . '</div>';
				if ( isset( $r['changes'][ $field ] ) ) {
					echo '<h4>' . esc_html__( 'Proposed replacement', 'wepuu-auto-connector' ) . '</h4>';
					echo '<div>' . nl2br( esc_html( $r['changes'][ $field ] ) ) . '</div>';
				}
			}
			echo '<form method="post">';
			wp_nonce_field( self::ROUTE . $ref );
			if ( 'pending' === $r['state'] ) {
				echo '<button name="choice" value="approve">' . esc_html__( 'Confirm this public change', 'wepuu-auto-connector' ) . '</button>';
			}
			echo '<button name="choice" value="cancel">' . esc_html__( 'Cancel', 'wepuu-auto-connector' ) . '</button></form>';
			exit;
		} catch ( \Throwable $e ) {
			wp_die( esc_html__( 'Request unavailable.', 'wepuu-auto-connector' ), '', array( 'response'=>403 ) );
		}
	}

	public function due( string $ref ): void {
		$this->execute( $ref, true );
	}

	private function execute( string $ref, bool $due ): void {
		global $wpdb;
		$r = $this->read( $ref );
		$id = $r['before']['id'];
		$actor = $r['b']['user_id'];
		if ( ( $due ? 'scheduled' : 'pending' ) !== $r['state'] || ( $due && $r['at'] > time() ) ) {
			return;
		}
		if ( ! $due && ( time() >= $r['expires'] || ! $this->active( $r['b'] ) || $actor !== get_current_user_id() ) ) {
			$this->move( $r, 'expired' );
			return;
		}
		if ( ! $due && ( ! PublishingCheck::active( $r['b'] ) || time() >= $r['expires'] ) ) {
			$this->move( $r, 'blocked' );
			return;
		}
		if ( ! $this->move( $r, 'executing' ) ) {
			return;
		}
		$r['state'] = 'executing';
		$next = 'paused';
		$previous = get_current_user_id();
		$started = false;
		try {
			wp_set_current_user( $actor );
			if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
				throw new \RuntimeException( 'transaction' );
			}
			$started = true;
			$locked = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE ID=%d FOR UPDATE", $id ) );
			if ( (int) $locked !== $id || ( ! $due && ! $this->active( $r['b'] ) ) || $r['before'] !== $this->snapshot( $id, $actor ) ) {
				return;
			}
			if ( ! $due && 'schedule' === $r['op'] ) {
				if ( $r['at'] > time() && true === wp_schedule_single_event( $r['at'], self::HOOK, array( $ref ), true ) ) {
					$next = 'scheduled';
				}
			} else {
				$fields = array( 'ID'=>$id, 'post_status'=>'publish' );
				foreach ( $r['changes'] as $key => $value ) {
					$fields[ 'post_' . $key ] = $value;
				}
				$next = 'unknown';
				$result = wp_update_post( wp_slash( $fields ), true );
				if ( is_wp_error( $result ) || $result !== $id ) {
					return;
				}
				$after = $this->snapshot( $id, $actor );
				if ( 'publish' !== $after['status'] ) {
					return;
				}
				foreach ( array( 'title','content','excerpt','terms','image','seo_title','seo_description' ) as $field ) {
					if ( $after[ $field ] !== ( $r['changes'][ $field ] ?? $r['before'][ $field ] ) ) {
						return;
					}
				}
				$next = 'published';
			}
			if ( ! $this->move( $r, $next ) || false === $wpdb->query( 'COMMIT' ) ) {
				$next = 'unknown';
				return;
			}
			$started = false;
		} catch ( \Throwable $e ) {
			$next = 'unknown' === $next ? 'unknown' : 'paused';
		} finally {
			if ( $started ) {
				$wpdb->query( 'ROLLBACK' );
				clean_post_cache( $id );
				wp_cache_delete( 'cron', 'options' );
				wp_cache_delete( 'alloptions', 'options' );
			}
			if ( in_array( $next, array( 'paused','unknown' ), true ) ) {
				$this->move( $r, $next );
			}
			wp_set_current_user( $previous );
		}
	}
}
