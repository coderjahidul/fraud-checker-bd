<?php
/**
 * Aggregates fraud stats across all enabled couriers.
 *
 * Maps from: Azmolla\FraudCheckerBdCourier\FraudCheckerBdCourierManager
 *
 * @package Grocoder\FraudCheckerBD\Services
 */

namespace Grocoder\FraudCheckerBD\Services;

use Exception;
use Grocoder\FraudCheckerBD\Database\LogRepository;
use Grocoder\FraudCheckerBD\Helpers\PhoneValidator;
use Grocoder\FraudCheckerBD\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class FraudCheckerManager
 */
class FraudCheckerManager {

	/**
	 * Cache manager.
	 *
	 * @var CacheManager
	 */
	protected $cache;

	/**
	 * Constructor.
	 *
	 * @param CacheManager|null $cache Optional cache.
	 */
	public function __construct( CacheManager $cache = null ) {
		$this->cache = $cache ? $cache : new CacheManager();
	}

	/**
	 * Run fraud check for a phone number.
	 *
	 * @param string $phone_number BD mobile number.
	 * @param bool   $force_refresh Bypass cache.
	 * @return array
	 */
	public function check( $phone_number, $force_refresh = false ) {
		$phone_number = PhoneValidator::normalize( $phone_number );
		PhoneValidator::check_bd_mobile( $phone_number );

		$cache_key = $this->cache->phone_key( $phone_number );

		if ( ! $force_refresh ) {
			$cached = $this->cache->get( $cache_key );
			if ( false !== $cached && is_array( $cached ) ) {
				$cached['from_cache'] = true;
				return $cached;
			}
		}

		$payload = array(
			'steadfast'  => null,
			'pathao'     => null,
			'redx'       => null,
			'paperfly'   => null,
			'carrybee'   => null,
			'aggregate'  => array(
				'total_success'    => 0,
				'total_cancel'     => 0,
				'total_deliveries' => 0,
				'success_ratio'    => 0,
				'cancel_ratio'     => 0,
			),
			'phone'      => $phone_number,
			'from_cache' => false,
			'checked_at' => current_time( 'mysql' ),
		);

		$services = $this->build_services();

		$total_success = 0;
		$total_cancel  = 0;

		foreach ( $services as $key => $service ) {
			if ( null === $service ) {
				$payload[ $key ] = array(
					'skipped' => true,
					'message' => __( 'Courier disabled or credentials missing.', 'fraud-checker-bd' ),
				);
				continue;
			}

			try {
				$stats           = $service->get_delivery_stats( $phone_number );
				$payload[ $key ] = $stats;

				if (
					isset( $stats['success'], $stats['cancel'] )
					&& is_numeric( $stats['success'] )
					&& is_numeric( $stats['cancel'] )
				) {
					$total_success += (int) $stats['success'];
					$total_cancel  += (int) $stats['cancel'];
				}
			} catch ( Exception $e ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( sprintf( 'FraudCheckerBD: %s service failed: %s', $key, $e->getMessage() ) );

				$payload[ $key ] = array(
					'error'   => 'Service unavailable or failed to process',
					'message' => $e->getMessage(),
				);
			}
		}

		$overall_total = $total_success + $total_cancel;

		$payload['aggregate']['total_success']    = $total_success;
		$payload['aggregate']['total_cancel']     = $total_cancel;
		$payload['aggregate']['total_deliveries'] = $overall_total;

		if ( $overall_total > 0 ) {
			$payload['aggregate']['success_ratio'] = round( ( $total_success / $overall_total ) * 100, 2 );
			$payload['aggregate']['cancel_ratio']  = round( ( $total_cancel / $overall_total ) * 100, 2 );
		}

		$this->cache->set( $cache_key, $payload );
		LogRepository::insert( $phone_number, $payload );

		return $payload;
	}

	/**
	 * Instantiate enabled courier services.
	 *
	 * @return array<string,\Grocoder\FraudCheckerBD\Contracts\CourierServiceInterface|null>
	 */
	protected function build_services() {
		$map = array(
			'steadfast' => SteadfastService::class,
			'pathao'    => PathaoService::class,
			'redx'      => RedxService::class,
			'paperfly'  => PaperflyService::class,
			'carrybee'  => CarryBeeService::class,
		);

		$services = array();

		foreach ( $map as $key => $class ) {
			if ( ! Settings::is_courier_enabled( $key ) ) {
				$services[ $key ] = null;
				continue;
			}

			if ( in_array( $key, array( 'redx', 'paperfly', 'carrybee' ), true ) ) {
				$services[ $key ] = new $class( $this->cache );
			} else {
				$services[ $key ] = new $class();
			}
		}

		return $services;
	}
}
