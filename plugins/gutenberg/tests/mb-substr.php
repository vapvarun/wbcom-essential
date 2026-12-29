<?php
/**
 * WordPress brings mb_substr() where PHP lacks it (wp-includes/compat.php); the tests run without WordPress.
 *
 * @package WBCOM_Essential
 */

// phpcs:disable -- test stub.
PHP_SAPI === 'cli' || exit;
if ( ! function_exists( 'mb_substr' ) ) {
	function mb_substr( $string, $start, $length = null, $encoding = null ) {
		return implode( '', array_slice( preg_split( '//u', $string, -1, PREG_SPLIT_NO_EMPTY ), $start, $length ) );
	}
}
