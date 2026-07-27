<?php
/**
 * Phone number and settings helpers.
 *
 * @package Grocoder\FraudCheckerBD\Helpers
 */

namespace Grocoder\FraudCheckerBD\Helpers;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Class PhoneValidator
 */
class PhoneValidator {

	/**
	 * Validate a Bangladeshi mobile number.
	 *
	 * @param string $mobile_number Phone number.
	 * @throws InvalidArgumentException When invalid.
	 * @return void
	 */
	public static function check_bd_mobile( $mobile_number ) {
		if ( ! preg_match( '/^01[3-9][0-9]{8}$/', $mobile_number ) ) {
			throw new InvalidArgumentException(
				__( 'The provided phone number is invalid. Please format it locally (e.g., 01*********) without +88.', 'fraud-checker-bd' )
			);
		}
	}

	/**
	 * Normalize common BD phone formats to 01XXXXXXXXX.
	 *
	 * @param string $phone Raw phone input.
	 * @return string
	 */
	public static function normalize( $phone ) {
		$phone = preg_replace( '/[\s\-\(\)]+/', '', (string) $phone );
		$phone = preg_replace( '/^\+?88/', '', $phone );

		if ( preg_match( '/^1[3-9]\d{8}$/', $phone ) ) {
			$phone = '0' . $phone;
		}

		return $phone;
	}

	/**
	 * Check whether a number is a valid BD mobile after normalization.
	 *
	 * @param string $phone Phone number.
	 * @return bool
	 */
	public static function is_valid( $phone ) {
		$normalized = self::normalize( $phone );
		return (bool) preg_match( '/^01[3-9][0-9]{8}$/', $normalized );
	}
}
