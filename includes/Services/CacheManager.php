<?php
/**
 * Transient-based cache manager.
 *
 * @package Grocoder\FraudCheckerBD\Services
 */

namespace Grocoder\FraudCheckerBD\Services;

use Grocoder\FraudCheckerBD\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class CacheManager
 */
class CacheManager {

	const PREFIX = 'fcbd_';

	/**
	 * Get a cached value.
	 *
	 * @param string $key Cache key (without prefix).
	 * @return mixed|false
	 */
	public function get( $key ) {
		return get_transient( self::PREFIX . $key );
	}

	/**
	 * Store a value in cache.
	 *
	 * @param string $key        Cache key.
	 * @param mixed  $value      Value.
	 * @param int    $expiration Seconds; 0 uses settings default.
	 * @return bool
	 */
	public function set( $key, $value, $expiration = 0 ) {
		if ( $expiration <= 0 ) {
			$expiration = Settings::cache_duration();
		}

		if ( $expiration <= 0 ) {
			return false;
		}

		return set_transient( self::PREFIX . $key, $value, $expiration );
	}

	/**
	 * Delete a cached value.
	 *
	 * @param string $key Cache key.
	 * @return bool
	 */
	public function delete( $key ) {
		return delete_transient( self::PREFIX . $key );
	}

	/**
	 * Remember a value — return cached or compute and store.
	 *
	 * @param string   $key        Cache key.
	 * @param callable $callback   Producer.
	 * @param int      $expiration Seconds.
	 * @return mixed
	 */
	public function remember( $key, $callback, $expiration = 0 ) {
		$cached = $this->get( $key );

		if ( false !== $cached ) {
			return $cached;
		}

		$value = call_user_func( $callback );
		$this->set( $key, $value, $expiration );

		return $value;
	}

	/**
	 * Build a phone-based fraud check cache key.
	 *
	 * @param string $phone Phone number.
	 * @return string
	 */
	public function phone_key( $phone ) {
		return 'check_' . md5( $phone );
	}

	/**
	 * Clear fraud check result for a phone.
	 *
	 * @param string $phone Phone number.
	 * @return bool
	 */
	public function clear_phone( $phone ) {
		return $this->delete( $this->phone_key( $phone ) );
	}
}
