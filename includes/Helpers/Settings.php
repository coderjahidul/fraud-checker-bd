<?php
/**
 * Settings helper.
 *
 * @package Grocoder\FraudCheckerBD\Helpers
 */

namespace Grocoder\FraudCheckerBD\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings
 */
class Settings {

	const OPTION_KEY = 'fraud_checker_bd_settings';

	/**
	 * Get all settings with defaults merged.
	 *
	 * @return array
	 */
	public static function all() {
		$defaults = array(
			'steadfast'        => array(
				'enabled'  => '1',
				'user'     => '',
				'password' => '',
			),
			'pathao'           => array(
				'enabled'  => '1',
				'user'     => '',
				'password' => '',
			),
			'redx'             => array(
				'enabled'  => '1',
				'phone'    => '',
				'password' => '',
			),
			'paperfly'         => array(
				'enabled'  => '1',
				'user'     => '',
				'password' => '',
			),
			'carrybee'         => array(
				'enabled'  => '1',
				'phone'    => '',
				'password' => '',
			),
			'cache_duration'   => 3600,
			'rest_api_enabled' => '1',
		);

		$stored = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return array_replace_recursive( $defaults, $stored );
	}

	/**
	 * Get a single setting by dot path (e.g. steadfast.user).
	 *
	 * @param string $key     Dot-notation key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$settings = self::all();
		$parts    = explode( '.', $key );
		$value    = $settings;

		foreach ( $parts as $part ) {
			if ( ! is_array( $value ) || ! array_key_exists( $part, $value ) ) {
				return $default;
			}
			$value = $value[ $part ];
		}

		return $value;
	}

	/**
	 * Whether a courier is enabled and has credentials.
	 *
	 * @param string $courier Courier slug.
	 * @return bool
	 */
	public static function is_courier_enabled( $courier ) {
		$cfg = self::get( $courier, array() );

		if ( empty( $cfg['enabled'] ) || '1' !== (string) $cfg['enabled'] ) {
			return false;
		}

		switch ( $courier ) {
			case 'steadfast':
			case 'pathao':
			case 'paperfly':
				return ! empty( $cfg['user'] ) && ! empty( $cfg['password'] );
			case 'redx':
			case 'carrybee':
				return ! empty( $cfg['phone'] ) && ! empty( $cfg['password'] );
			default:
				return false;
		}
	}

	/**
	 * Cache duration in seconds.
	 *
	 * @return int
	 */
	public static function cache_duration() {
		return max( 0, (int) self::get( 'cache_duration', 3600 ) );
	}
}
