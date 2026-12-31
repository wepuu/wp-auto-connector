<?php
/**
 * Local MCP publication review card.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector;

defined( 'ABSPATH' ) || exit;

/** Attach review metadata and serve the static card template. */
final class ReviewCard {
	private const URI = 'ui://wpauto/m3-review-v4.html';

	/**
	 * Preserve adapter authentication, session checks and tool output.
	 *
	 * @param \WP_REST_Response $response Adapter response.
	 * @param \WP_REST_Server   $server  WordPress REST server.
	 * @param \WP_REST_Request  $request Incoming request.
	 * @param array             $card Request-specific review metadata.
	 * @return \WP_REST_Response
	 */
	public static function decorate( $response, $server, $request, array $card = array() ) {
		if ( '/wp-auto/mcp' !== $request->get_route() || 200 !== $response->get_status() ) {
			return $response;
		}
		$data = $response->get_data();
		$json = $request->get_json_params();
		if ( ! is_array( $data ) || ! is_array( $json ) || ! isset( $data['result'] ) ) {
			return $response;
		}
		$result = (array) $data['result'];
		$info   = array(
			'uri'      => self::URI,
			'name'     => 'WordPress review',
			'mimeType' => 'text/html;profile=mcp-app',
		);
		switch ( $json['method'] ?? '' ) {
			case 'tools/list':
				foreach ( $result['tools'] ?? array() as $i => $item ) {
					$t       = (array) $item;
					$name    = $t['name'] ?? '';
					$ability = preg_replace( '/^wp-auto-/', 'wp-auto/', $name );
					$scope   = ( new OAuth\ScopePolicy() )->required_scope( $ability );
					if ( in_array( $scope, Publishing::SCOPES, true ) ) {
						// This dedicated client accepts exactly the paired scope set, including on renewal.
						$t['securitySchemes']          = array(
							array(
								'type'   => 'oauth2',
								'scopes' => Publishing::SCOPES,
							),
						);
						$t['_meta']                    = (array) ( $t['_meta'] ?? array() );
						$t['_meta']['securitySchemes'] = $t['securitySchemes'];
						$result['tools'][ $i ]         = $t;
					}
					if ( 'wp-auto-publish-cancel' === $name ) {
						$t['_meta']['ui']                      = array( 'visibility' => array( 'app', 'model' ) );
						$t['_meta']['openai/widgetAccessible'] = true;
						$result['tools'][ $i ]                 = $t;
					}
					if ( 'wp-auto-publish-confirm' === $name ) {
						$t['_meta']['ui']                      = array( 'visibility' => array( 'app' ) );
						$t['_meta']['openai/visibility']       = 'private';
						$t['_meta']['openai/widgetAccessible'] = true;
						$result['tools'][ $i ]                 = $t;
					}
					if ( 'wp-auto-publish-prepare' === ( $t['name'] ?? '' ) ) {
						$t['_meta']            = array_replace(
							(array) ( $t['_meta'] ?? array() ),
							array(
								'ui'                    => array( 'resourceUri' => self::URI ),
								'openai/outputTemplate' => self::URI,
							)
						);
						$result['tools'][ $i ] = $t;
					}
				}
				break;
			case 'resources/list':
				$result['resources'][] = $info;
				break;
			case 'tools/call':
				if ( 'wp-auto-publish-prepare' === ( $json['params']['name'] ?? '' ) && empty( $result['isError'] ) ) {
					$output = (array) ( $result['structuredContent'] ?? array() );
					if ( ! $output ) {
						$first  = (array) ( $result['content'][0] ?? array() );
						$output = json_decode( $first['text'] ?? '', true );
					}
					if ( isset( $output['ref'] ) && wp_is_uuid( $output['ref'], 4 ) ) {
						$result['_meta'] = array_replace( (array) ( $result['_meta'] ?? array() ), ( $card['ref'] ?? null ) === $output['ref'] ? $card : array( 'ref' => $output['ref'] ) );
					}
				}
				break;
		}
		$response->header( 'Cache-Control', 'private, no-store' );
		$data['result'] = $result;
		$response->set_data( $data );
		return $response;
	}

	/**
	 * Serve only the static template without login data or confirmation authority.
	 *
	 * @param mixed            $result Previous dispatch result.
	 * @param \WP_REST_Server  $server  WordPress REST server.
	 * @param \WP_REST_Request $request Incoming request.
	 * @return mixed
	 */
	public static function template( $result, $server, $request ) {
		if ( null !== $result || '/wp-auto/mcp' !== $request->get_route() || 'POST' !== $request->get_method() ) {
			return $result;
		}
		$m = $request->get_json_params();
		if ( 'resources/read' !== ( $m['method'] ?? '' ) || self::URI !== ( $m['params']['uri'] ?? '' )
			|| ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
			return $result;
		}
		$base = admin_url( 'admin-post.php?action=wp_auto_connector_review&ref=' );
		$host = wp_parse_url( $base, PHP_URL_SCHEME ) . '://' . wp_parse_url( $base, PHP_URL_HOST );
		$port = wp_parse_url( $base, PHP_URL_PORT );
		if ( $port ) {
			$host .= ':' . $port;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the bundled HTML template from a fixed local path.
		$card = str_replace( '__BASE__', wp_json_encode( $base, JSON_HEX_TAG ), file_get_contents( __DIR__ . '/review.html' ) );
		$meta = array(
			'ui'               => array(
				'csp' => array(
					'frameDomains'    => array( $host ),
					'connectDomains'  => array(),
					'resourceDomains' => array(),
				),
			),
			'openai/widgetCSP' => array(
				'frame_domains'    => array( $host ),
				'redirect_domains' => array( $host ),
			),
		);
		return new \WP_REST_Response(
			array(
				'jsonrpc' => '2.0',
				'id'      => $m['id'] ?? null,
				'result'  => array(
					'contents' => array(
						array(
							'uri'      => self::URI,
							'mimeType' => 'text/html;profile=mcp-app',
							'text'     => $card,
							'_meta'    => $meta,
						),
					),
				),
			)
		);
	}
}
