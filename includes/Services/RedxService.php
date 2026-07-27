<?php
/**
 * RedX courier integration.
 *
 * Maps from: Azmolla\FraudCheckerBdCourier\Services\RedxService
 *
 * @package Grocoder\FraudCheckerBD\Services
 */

namespace Grocoder\FraudCheckerBD\Services;

use Exception;
use Grocoder\FraudCheckerBD\Contracts\CourierServiceInterface;
use Grocoder\FraudCheckerBD\Helpers\HttpClient;
use Grocoder\FraudCheckerBD\Helpers\PhoneValidator;
use Grocoder\FraudCheckerBD\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class RedxService
 */
class RedxService implements CourierServiceInterface {

	/**
	 * Token cache key.
	 *
	 * @var string
	 */
	protected $cache_key = 'redx_access_token';

	/**
	 * Token TTL in seconds (50 minutes).
	 *
	 * @var int
	 */
	protected $cache_seconds = 3000;

	/**
	 * RedX login phone.
	 *
	 * @var string
	 */
	protected $phone;

	/**
	 * RedX password.
	 *
	 * @var string
	 */
	protected $password;

	/**
	 * Cache manager.
	 *
	 * @var CacheManager
	 */
	protected $cache;

	/**
	 * Constructor.
	 *
	 * @param CacheManager|null $cache Optional cache manager.
	 */
	public function __construct( CacheManager $cache = null ) {
		$this->cache    = $cache ? $cache : new CacheManager();
		$this->phone    = (string) Settings::get( 'redx.phone', '' );
		$this->password = (string) Settings::get( 'redx.password', '' );
	}

	/**
	 * Retrieve a valid RedX access token.
	 *
	 * @return string|null
	 */
	protected function get_access_token() {
		$token = $this->cache->get( $this->cache_key );
		if ( $token ) {
			return $token;
		}

		$response = HttpClient::post(
			'https://api.redx.com.bd/v4/auth/login',
			array(
				'headers' => array(
					'User-Agent'   => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
					'Accept'       => 'application/json, text/plain, */*',
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'phone'    => '88' . $this->phone,
						'password' => $this->password,
					)
				),
			)
		);

		if ( ! $response['success'] || ! is_array( $response['json'] ) ) {
			return null;
		}

		$token = $response['json']['data']['accessToken'] ?? null;

		if ( $token ) {
			$this->cache->set( $this->cache_key, $token, $this->cache_seconds );
		}

		return $token;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_delivery_stats( $phone_number ) {
		try {
			PhoneValidator::check_bd_mobile( $phone_number );

			if ( '' === $this->phone || '' === $this->password ) {
				return array( 'error' => 'RedX credentials are not configured' );
			}

			$access_token = $this->get_access_token();

			if ( ! $access_token ) {
				return array( 'error' => 'Login failed or unable to get access token from Redx' );
			}

			$response = HttpClient::get(
				'https://redx.com.bd/api/redx_se/admin/parcel/customer-success-return-rate?phoneNumber=88' . rawurlencode( $phone_number ),
				array(
					'headers' => array(
						'User-Agent'    => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
						'Accept'        => 'application/json, text/plain, */*',
						'Content-Type'  => 'application/json',
						'Authorization' => 'Bearer ' . $access_token,
					),
				)
			);

			if ( $response['success'] && is_array( $response['json'] ) ) {
				$data          = $response['json']['data'] ?? array();
				$success       = (int) ( $data['deliveredParcels'] ?? 0 );
				$total         = (int) ( $data['totalParcels'] ?? 0 );
				$cancel        = max( 0, $total - $success );
				$success_ratio = $total > 0 ? round( ( $success / $total ) * 100, 2 ) : 0;

				return array(
					'success'       => $success,
					'cancel'        => $cancel,
					'total'         => $total,
					'success_ratio' => $success_ratio,
				);
			}

			if ( 401 === $response['status'] ) {
				$this->cache->delete( $this->cache_key );
				return array(
					'error'  => 'Access token expired or invalid for Redx. Please retry.',
					'status' => 401,
				);
			}

			return array(
				'success'       => 0,
				'cancel'        => 0,
				'total'         => 0,
				'success_ratio' => 0,
				'error'         => 'Threshold hit, wait a minute for Redx',
				'status'        => $response['status'],
			);
		} catch ( Exception $e ) {
			return array(
				'error'   => 'An error occurred while processing Redx request',
				'message' => $e->getMessage(),
			);
		}
	}
}
