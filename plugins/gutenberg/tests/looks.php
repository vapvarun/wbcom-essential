<?php
/**
 * Runs wbcom_essential_ai_variants() without WordPress, for ai-catalog.test.js: a developer's look added with
 * get_block_type_variations reaches the AI tools, and a removed one does not.
 *
 * With { url } instead it prints that image address as it goes into the page.
 *
 * Reads { entry, looks } as JSON on stdin (the registered variations after the filter) and prints the variants.
 *
 * @package WBCOM_Essential
 */

// phpcs:disable -- test stubs for the few WordPress functions this uses.
PHP_SAPI === 'cli' || exit;
define( 'ABSPATH', '/' );
function add_action() {}
function sanitize_html_class( $s ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', $s ); }
function wp_check_invalid_utf8( $s ) { return $s; }
function esc_url_raw( $s ) { return $s; }
class WP_Block_Type_Registry {
	public static $looks;
	static function get_instance() { return new self(); }
	function get_registered() { return new class() { function get_variations() { return WP_Block_Type_Registry::$looks; } }; }
}
require dirname( __DIR__, 3 ) . '/includes/abilities.php';
$in = json_decode( stream_get_contents( STDIN ), true, 512, JSON_THROW_ON_ERROR );
if ( isset( $in['url'] ) ) {
	$notes = array();
	exit( wbcom_essential_ai_given_content( array( 'slots' => array( 'photo' => array( 'kind' => 'url' ) ) ), array( 'photo' => $in['url'] ), $notes )[0]['photo'] );
}
WP_Block_Type_Registry::$looks = $in['looks'];
echo json_encode( wbcom_essential_ai_variants( 'wbcom-essential/' . $in['slug'], $in['entry'] ), JSON_THROW_ON_ERROR );
