<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes every option and post meta key the plugin writes to the
 * database. Runs only when the user clicks "Delete" on the plugin
 * screen — not on a simple deactivate.
 *
 * @package Wbcom_Essential
 * @since   4.5.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Options owned by the plugin (register_setting + explicit update_option).
 */
$wbcom_essential_options = array(
	'wbcom_essential_blog_index_layout',
	'wbcom_essential_blog_posts_per_page',
	'wbcom_essential_blog_show_ticker',
	'wbcom_essential_blog_show_category_nav',
	'wbcom_essential_blog_show_slider',
	'wbcom_essential_blog_sections',
	'wbcom_essential_blog_post_meta',
	'wbcom_essential_single_post_template',
	'wbcom_essential_disabled_blocks',
	'wbcom_essential_disabled_widgets',
	'wbcom_essential_elementor_notice_dismissed',
	'wbcom_essential_license_key',
	// EDD SL SDK: licence status and the usage-tracking choice, stored next to the key.
	'wbcom_essential_license_key_license',
	'wbcom_essential_license_key_allow_tracking',
	'wbcom_essential_preset_activated',
	'wbcom_essential_preset_activation_attempts',
	'wbcom_essential_preset_activation_gave_up',
	'wbcom_essential_preset_activation_refused',
	'wbcom_essential_version',
	'wbcom_essential_activated_at',
	// Elementor widget defaults written through wbcom_get_option().
	'wbcom_style_tabs',
	'wbcom_others_tabs',
);

/**
 * Template-list cache left by the Elementor template library removed in 4.7.1.
 */
require_once __DIR__ . '/includes/upgrades.php';
$wbcom_essential_transients = wbcom_essential_template_library_transients();

/**
 * Post meta written by the per-post single-post template control.
 */
$wbcom_essential_post_meta_keys = array(
	'_wbcom_single_post_template',
);

if ( is_multisite() ) {
	$wbcom_essential_sites = get_sites( array( 'number' => 0 ) );

	foreach ( $wbcom_essential_sites as $wbcom_essential_site ) {
		switch_to_blog( (int) $wbcom_essential_site->blog_id );

		foreach ( $wbcom_essential_options as $wbcom_essential_option ) {
			delete_option( $wbcom_essential_option );
		}

		foreach ( $wbcom_essential_post_meta_keys as $wbcom_essential_meta_key ) {
			delete_post_meta_by_key( $wbcom_essential_meta_key );
		}

		foreach ( $wbcom_essential_transients as $wbcom_essential_transient ) {
			delete_transient( $wbcom_essential_transient );
		}

		wp_clear_scheduled_hook( 'wbcom_essential_activate_preset_key' );
		wp_clear_scheduled_hook( 'puc_cron_check_updates-wbcom-essential' );

		restore_current_blog();
	}
} else {
	foreach ( $wbcom_essential_options as $wbcom_essential_option ) {
		delete_option( $wbcom_essential_option );
	}

	foreach ( $wbcom_essential_post_meta_keys as $wbcom_essential_meta_key ) {
		delete_post_meta_by_key( $wbcom_essential_meta_key );
	}

	foreach ( $wbcom_essential_transients as $wbcom_essential_transient ) {
		delete_transient( $wbcom_essential_transient );
	}

	wp_clear_scheduled_hook( 'wbcom_essential_activate_preset_key' );
	wp_clear_scheduled_hook( 'puc_cron_check_updates-wbcom-essential' );
}
