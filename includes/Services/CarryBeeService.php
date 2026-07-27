<?php
/**
 * CarryBee courier integration.
 *
 * Maps from: Azmolla\FraudCheckerBdCourier\Services\CarrybeeService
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
 * Class CarryBeeService
 */
class CarryBeeService implements CourierServiceInterface {

	/**
	 * Token cache key.
	 *
	 * @var string
	 */
	protected $cache_key = 'carrybee_access_token';

	/**
	 * Token TTL in seconds (~55 minutes).
	 *
	 * @var int
	 */
	protected $cache_seconds = 3300;

	/**
	 * CarryBee login phone.
	 *
	 * @var string
	 */
	protected $phone;

	/**
	 * CarryBee password.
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
	 * @param CacheManager|null $cache Optional cache.
	 */
	public function __construct( CacheManager $cache = null ) {
		$this->cache    = $cache ? $cache : new CacheManager();
		$this->phone    = (string) Settings::get( 'carrybee.phone', '' );
		$this->password = (string) Settings::get( 'carrybee.password', '' );
	}

	/**
	 * Retrieve access token and business ID.
	 *
	 * @return array{accessToken:string,businessId:string}|null
	 */
	protected function get_access_token_and_business_id() {
		$token_data = $this->cache->get( $this->cache_key );

		if ( is_array( $token_data ) && isset( $token_data['accessToken'], $token_data['businessId'] ) ) {
			return $token_data;
		}

		$headers = array(
			'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
			'Accept'     => 'application/json',
			'Referer'    => 'https://merchant.carrybee.com/login',
		);

		$csrf_response = HttpClient::get(
			'https://merchant.carrybee.com/api/auth/csrf',
			array( 'headers' => $headers )
		);

		$csrf_token = is_array( $csrf_response['json'] ) ? ( $csrf_response['json']['csrfToken'] ?? '' ) : '';

		if ( ! $csrf_response['success'] || '' === $csrf_token ) {
			return null;
		}

		$cookies = $csrf_response['cookies'];
		$phone   = '+88' . ltrim( $this->phone, '+88' );

		$login_response = HttpClient::post(
			'https://merchant.carrybee.com/api/auth/callback/login?',
			array(
				'headers' => array_merge(
					$headers,
					array(
						'Cookie'       => HttpClient::cookie_header( $cookies ),
						'Content-Type' => 'application/x-www-form-urlencoded',
					)
				),
				'body'    => array(
					'phone'       => $phone,
					'password'    => $this->password,
					'csrfToken'   => $csrf_token,
					'callbackUrl' => 'https://merchant.carrybee.com/login',
				),
				'redirection' => 0,
			)
		);

		if ( ! $login_response['success'] && $login_response['status'] < 300 ) {
			return null;
		}

		$cookies = HttpClient::merge_cookies( $cookies, $login_response['cookies'] );

		$session_response = HttpClient::get(
			'https://merchant.carrybee.com/api/auth/session',
			array(
				'headers' => array_merge(
					$headers,
					array(
						'Cookie' => HttpClient::cookie_header( $cookies ),
					)
				),
			)
		);

		if ( ! $session_response['success'] || ! is_array( $session_response['json'] ) ) {
			return null;
		}

		$access_token = $session_response['json']['accessToken'] ?? '';
		$business_id  = $session_response['json']['user']['selectedBusinessId']
			?? ( $session_response['json']['user.selectedBusinessId'] ?? '' );

		// NextAuth may nest user object.
		if ( empty( $business_id ) && isset( $session_response['json']['user'] ) && is_array( $session_response['json']['user'] ) ) {
			$business_id = $session_response['json']['user']['selectedBusinessId'] ?? '';
		}

		if ( '' === $access_token || '' === $business_id ) {
			return null;
		}

		$token_data = array(
			'accessToken' => $access_token,
			'businessId'  => $business_id,
		);

		$this->cache->set( $this->cache_key, $token_data, $this->cache_seconds );

		return $token_data;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_delivery_stats( $phone_number ) {
		try {
			PhoneValidator::check_bd_mobile( $phone_number );

			if ( '' === $this->phone || '' === $this->password ) {
				return array( 'error' => 'CarryBee credentials are not configured' );
			}

			$auth_data = $this->get_access_token_and_business_id();

			if ( ! $auth_data ) {
				return array( 'error' => 'Login failed or unable to get access token from Carrybee' );
			}

			$clean_phone = preg_replace( '/^(?:\+?88)?(01[3-9]\d{8})$/', '$1', $phone_number );
			if ( empty( $clean_phone ) || 11 !== strlen( $clean_phone ) ) {
				$clean_phone = $phone_number;
			}

			$response = HttpClient::get(
				'https://api-merchant.carrybee.com/api/v2/businesses/' . rawurlencode( $auth_data['businessId'] ) . '/fraud-check/' . rawurlencode( $clean_phone ),
				array(
					'headers' => array(
						'User-Agent'    => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
						'Accept'        => 'application/json',
						'Authorization' => 'Bearer ' . $auth_data['accessToken'],
					),
				)
			);

			$has_error = is_array( $response['json'] ) && ! empty( $response['json']['error'] );

			if ( $response['success'] && ! $has_error && is_array( $response['json'] ) ) {
				$data          = $response['json']['data'] ?? array();
				$total         = (int) ( $data['total_order'] ?? 0 );
				$cancel        = (int) ( $data['cancelled_order'] ?? 0 );
				$success       = max( 0, $total - $cancel );
				$success_ratio = (float) ( $data['success_rate'] ?? 0 );

				if ( $total > 0 && empty( $data['success_rate'] ) ) {
					$success_ratio = round( ( $success / $total ) * 100, 2 );
				}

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
					'error'  => 'Access token expired or invalid for Carrybee. Please retry.',
					'status' => 401,
				);
			}

			return array(
				'success'       => 0,
				'cancel'        => 0,
				'total'         => 0,
				'success_ratio' => 0,
				'error'         => 'Failed to fetch from Carrybee',
				'status'        => $response['status'],
			);
		} catch ( Exception $e ) {
			return array(
				'error'   => 'An error occurred while processing Carrybee request',
				'message' => $e->getMessage(),
			);
		}
	}
}
