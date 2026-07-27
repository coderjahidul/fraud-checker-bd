<?php
/**
 * Shared helper functions.
 *
 * @package Grocoder\FraudCheckerBD\Helpers
 */

namespace Grocoder\FraudCheckerBD\Helpers;

use Grocoder\FraudCheckerBD\Services\FraudCheckerManager;

defined( 'ABSPATH' ) || exit;

/**
 * Class Functions
 */
class Functions {

	/**
	 * Convenience wrapper for fraud check.
	 *
	 * @param string $phone         Phone number.
	 * @param bool   $force_refresh Bypass cache.
	 * @return array
	 */
	public static function check( $phone, $force_refresh = false ) {
		$manager = new FraudCheckerManager();
		return $manager->check( $phone, $force_refresh );
	}

	/**
	 * List supported courier slugs.
	 *
	 * @return string[]
	 */
	public static function supported_couriers() {
		return array( 'steadfast', 'pathao', 'redx', 'paperfly', 'carrybee' );
	}

	/**
	 * Extract a usable phone number from a WooCommerce order.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function extract_order_phone( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return '';
		}

		$candidates = array(
			$order->get_billing_phone(),
			$order->get_shipping_phone(),
			$order->get_meta( '_billing_phone' ),
		);

		foreach ( $candidates as $candidate ) {
			$candidate = is_string( $candidate ) ? trim( $candidate ) : '';
			if ( '' !== $candidate ) {
				return $candidate;
			}
		}

		return '';
	}
}
