<?php
/**
 * Steadfast courier integration.
 *
 * Maps from: Azmolla\FraudCheckerBdCourier\Services\SteadfastService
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
 * Class SteadfastService
 */
class SteadfastService implements CourierServiceInterface {

	/**
	 * Steadfast login email.
	 *
	 * @var string
	 */
	protected $email;

	/**
	 * Steadfast login password.
	 *
	 * @var string
	 */
	protected $password;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->email    = (string) Settings::get( 'steadfast.user', '' );
		$this->password = (string) Settings::get( 'steadfast.password', '' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_delivery_stats( $phone_number ) {
		try {
			PhoneValidator::check_bd_mobile( $phone_number );

			if ( '' === $this->email || '' === $this->password ) {
				return array( 'error' => 'Steadfast credentials are not configured' );
			}

			$login_page = HttpClient::get( 'https://steadfast.com.bd/login' );

			if ( ! empty( $login_page['error'] ) ) {
				return array(
					'error'   => 'Failed to reach Steadfast login page',
					'message' => $login_page['error'],
				);
			}

			$token = null;
			if ( preg_match( '/<input type="hidden" name="_token" value="(.*?)"/', $login_page['body'], $matches ) ) {
				$token = $matches[1];
			}

			if ( ! $token ) {
				return array( 'error' => 'CSRF token not found for Steadfast login' );
			}

			$cookies = $login_page['cookies'];

			$login_response = HttpClient::post(
				'https://steadfast.com.bd/login',
				array(
					'headers' => array(
						'Cookie'       => HttpClient::cookie_header( $cookies ),
						'Content-Type' => 'application/x-www-form-urlencoded',
					),
					'body'    => array(
						'_token'   => $token,
						'email'    => $this->email,
						'password' => $this->password,
					),
					'redirection' => 0,
				)
			);

			if ( ! $login_response['success'] && $login_response['status'] < 300 ) {
				return array(
					'error'  => 'Login to Steadfast failed',
					'status' => $login_response['status'],
				);
			}

			$login_cookies = HttpClient::merge_cookies( $cookies, $login_response['cookies'] );

			$auth_response = HttpClient::get(
				'https://steadfast.com.bd/user/frauds/check/' . rawurlencode( $phone_number ),
				array(
					'headers' => array(
						'Cookie' => HttpClient::cookie_header( $login_cookies ),
						'Accept' => 'application/json',
					),
				)
			);

			if ( ! $auth_response['success'] || ! is_array( $auth_response['json'] ) ) {
				return array(
					'error'  => 'Failed to fetch fraud data from Steadfast',
					'status' => $auth_response['status'],
				);
			}

			$object        = $auth_response['json'];
			$success       = (int) ( $object['total_delivered'] ?? 0 );
			$cancel        = (int) ( $object['total_cancelled'] ?? 0 );
			$total         = $success + $cancel;
			$success_ratio = $total > 0 ? round( ( $success / $total ) * 100, 2 ) : 0;

			$result = array(
				'success'       => $success,
				'cancel'        => $cancel,
				'total'         => $total,
				'success_ratio' => $success_ratio,
			);

			$logout_page = HttpClient::get(
				'https://steadfast.com.bd/user/frauds/check',
				array(
					'headers' => array(
						'Cookie' => HttpClient::cookie_header( $login_cookies ),
					),
				)
			);

			if ( $logout_page['success'] && preg_match( '/<meta name="csrf-token" content="(.*?)"/', $logout_page['body'], $csrf_matches ) ) {
				HttpClient::post(
					'https://steadfast.com.bd/logout',
					array(
						'headers' => array(
							'Cookie'       => HttpClient::cookie_header( $login_cookies ),
							'Content-Type' => 'application/x-www-form-urlencoded',
						),
						'body'    => array(
							'_token' => $csrf_matches[1],
						),
					)
				);
			}

			return $result;
		} catch ( Exception $e ) {
			return array(
				'error'   => 'An error occurred while processing Steadfast request',
				'message' => $e->getMessage(),
			);
		}
	}
}
