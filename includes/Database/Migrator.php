<?php
/**
 * Database migration for fraud checker logs.
 *
 * @package Grocoder\FraudCheckerBD\Database
 */

namespace Grocoder\FraudCheckerBD\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migrator
 */
class Migrator {

	const DB_VERSION = '1.0.0';

	/**
	 * Create or update custom tables.
	 *
	 * @return void
	 */
	public static function migrate() {
		global $wpdb;

		$installed = get_option( 'fraud_checker_bd_db_version', '' );

		if ( $installed === self::DB_VERSION ) {
			return;
		}

		$table           = $wpdb->prefix . 'fraud_checker_logs';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			phone varchar(20) NOT NULL,
			response_data longtext NOT NULL,
			success_count int(11) NOT NULL DEFAULT 0,
			cancel_count int(11) NOT NULL DEFAULT 0,
			total_count int(11) NOT NULL DEFAULT 0,
			success_ratio decimal(5,2) NOT NULL DEFAULT 0.00,
			cancel_ratio decimal(5,2) NOT NULL DEFAULT 0.00,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY phone (phone),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'fraud_checker_bd_db_version', self::DB_VERSION );
	}
}
