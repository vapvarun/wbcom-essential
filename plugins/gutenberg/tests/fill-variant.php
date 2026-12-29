<?php
/**
 * Fills a variant template with wbcom_essential_ai_fill_variant(), without WordPress, for ai-catalog.test.js.
 *
 * Reads { variant, sets } as JSON on stdin and prints [ { attrs, markup, notes } ] for each content set.
 *
 * @package WBCOM_Essential
 */

// phpcs:disable -- test stubs for the few WordPress functions the fill uses.
PHP_SAPI === 'cli' || exit;
define( 'ABSPATH', '/' );
function add_action() {}
function __( $s ) { return $s; }
function wp_check_invalid_utf8( $s ) { return $s; }
function esc_url_raw( $s ) { return $s; }
function wp_generate_uuid4() { return 'a1b2c3d4-0000-4000-8000-000000000000'; }
function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }
function serialize_block( $block ) { return json_encode( array( 'attrs' => (object) $block['attrs'], 'markup' => $block['innerHTML'] ), JSON_THROW_ON_ERROR ); }

require __DIR__ . '/mb-substr.php';
require dirname( __DIR__, 3 ) . '/includes/abilities.php';

$in  = json_decode( stream_get_contents( STDIN ), true, 512, JSON_THROW_ON_ERROR );
$out = array();
foreach ( $in['sets'] as $content ) {
	$notes  = array();
	$filled = wbcom_essential_ai_fill_variant( 'x', $in['variant'], $content, $notes );
	$out[]  = ( '' === $filled ? array( 'markup' => '' ) : json_decode( $filled ) );
	$out[ count( $out ) - 1 ] = (array) end( $out ) + array( 'notes' => $notes );
}
echo json_encode( $out, JSON_THROW_ON_ERROR );
