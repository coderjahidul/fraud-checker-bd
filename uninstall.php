<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Grocoder\FraudCheckerBD
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$option_keys = array(
	'fraud_checker_bd_settings',
	'fraud_checker_bd_db_version',
	'fraud_checker_bd_cache_duration',
);

foreach ( $option_keys as $key ) {
	delete_option( $key );
}

$transients = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_fcbd_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_fcbd_' ) . '%'
	)
);

foreach ( $transients as $transient ) {
	$key = str_replace( array( '_transient_timeout_', '_transient_' ), '', $transient );
	delete_transient( $key );
}

$table = $wpdb->prefix . 'fraud_checker_logs';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
