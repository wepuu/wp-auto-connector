<?php
/**
 * Development hook only. A standalone PHP checkout needs no Node installation.
 *
 * @package WPAutoConnector
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}

$platform = getenv( 'WP_AUTO_PLATFORM_DIR' );
if ( ! $platform && ! is_dir( dirname( __DIR__, 2 ) . '/wp-platform' ) ) {
	// The independent snapshot check is a separate CI step.
	exit( 0 );
}

$process = proc_open(
	array( 'node', __DIR__ . '/wp-auto-shared/sync.mjs', 'auto' ),
	array( STDIN, STDOUT, STDERR ),
	$pipes
);
exit( is_resource( $process ) ? proc_close( $process ) : 1 );
