<?php
/**
 * Fraud check log repository.
 *
 * @package Grocoder\FraudCheckerBD\Database
 */

namespace Grocoder\FraudCheckerBD\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Class LogRepository
 */
class LogRepository {

	/**
	 * Table name with prefix.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'fraud_checker_logs';
	}

	/**
	 * Insert a fraud check log row.
	 *
	 * @param string $phone    Phone number.
	 * @param array  $payload  Full check response.
	 * @return int|false Insert ID or false.
	 */
	public static function insert( $phone, array $payload ) {
		global $wpdb;

		$aggregate = isset( $payload['aggregate'] ) && is_array( $payload['aggregate'] )
			? $payload['aggregate']
			: array();

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'phone'         => sanitize_text_field( $phone ),
				'response_data' => wp_json_encode( $payload ),
				'success_count' => (int) ( $aggregate['total_success'] ?? 0 ),
				'cancel_count'  => (int) ( $aggregate['total_cancel'] ?? 0 ),
				'total_count'   => (int) ( $aggregate['total_deliveries'] ?? 0 ),
				'success_ratio' => (float) ( $aggregate['success_ratio'] ?? 0 ),
				'cancel_ratio'  => (float) ( $aggregate['cancel_ratio'] ?? 0 ),
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%d', '%d', '%d', '%f', '%f', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Get the latest log for a phone.
	 *
	 * @param string $phone Phone number.
	 * @return object|null
	 */
	public static function latest_for_phone( $phone ) {
		global $wpdb;

		$table = self::table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE phone = %s ORDER BY id DESC LIMIT 1",
				$phone
			)
		);
	}
}
