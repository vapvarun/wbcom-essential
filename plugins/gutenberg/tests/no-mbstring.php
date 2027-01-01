<?php
/**
 * Prints what the letter and excerpt cuts give, without WordPress, for no-mbstring.test.js.
 *
 * @package WBCOM_Essential
 */

// phpcs:disable -- test stubs for the few WordPress functions the two files use.
PHP_SAPI === 'cli' || exit;
define( 'ABSPATH', '/' );
function add_action() {}
function add_filter() {}
function absint( $n ) { return abs( (int) $n ); }
function wp_strip_all_tags( $t ) { return strip_tags( $t ); }
function wp_trim_words( $t, $n ) { return implode( ' ', array_slice( explode( ' ', $t ), 0, $n ) ); }
function get_the_excerpt() { return 'aé日😀'; }

require __DIR__ . '/mb-substr.php';
require dirname( __DIR__, 3 ) . '/includes/abilities.php';
require dirname( __DIR__, 3 ) . '/includes/wbcom-essential-function.php';

$cuts = array();
for ( $i = 1; $i <= 11; $i++ ) {
	$cuts[] = wbcom_essential_posts_revolution_elementor_excerpt( $i );
}
echo json_encode(
	array(
		'mbstring' => function_exists( 'mb_strtoupper' ) || function_exists( 'mb_strcut' ),
		'initials' => array_map( static fn( $name ) => wbcom_essential_ai_escape( 'initial', $name ), array( 'Élodie', '日本', 'anna', 'élodie', 'ωmega' ) ),
		'cuts'     => $cuts,
		'trim'     => array( wbcom_essential_trim_words( 'one two three', 2 ), mb_substr( wbcom_essential_trim_words( str_repeat( '日', 90 ), 5 ), 0, 99, 'UTF-8' ) ),
	),
	JSON_THROW_ON_ERROR
);
