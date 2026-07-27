<?php
/**
 * Courier service contract.
 *
 * @package Grocoder\FraudCheckerBD\Contracts
 */

namespace Grocoder\FraudCheckerBD\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Interface CourierServiceInterface
 */
interface CourierServiceInterface {

	/**
	 * Get customer delivery statistics based on their phone number.
	 *
	 * @param string $phone_number Customer phone number (01XXXXXXXXX).
	 * @return array{success?:int,cancel?:int,total?:int,success_ratio?:float,error?:string}
	 */
	public function get_delivery_stats( $phone_number );
}
