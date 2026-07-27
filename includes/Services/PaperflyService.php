<?php
/**
 * Paperfly courier integration.
 *
 * Maps from: Azmolla\FraudCheckerBdCourier\Services\PaperflyService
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
 * Class PaperflyService
 */
class PaperflyService implements CourierServiceInterface {

	/**
	 * Paperfly merchant API base URL.
	 *
	 * @var string
	 */
	protected $base_url = 'https://go-app.paperfly.com.bd/merchant/api/react';

	/**
	 * Username.
	 *
	 * @var string
	 */
	protected $username;

	/**
	 * Password.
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
		$this->username = (string) Settings::get( 'paperfly.user', '' );
		$this->password = (string) Settings::get( 'paperfly.password', '' );
	}

	/**
	 * Get authentication token (cached ~55 minutes).
	 *
	 * @return string
	 * @throws Exception When login fails.
	 */
	public function get_token() {
		$cached = $this->cache->get( 'paperfly_token' );
		if ( $cached ) {
			return $cached;
		}

		$response = HttpClient::post(
			$this->base_url . '/authentication/login_using_password.php',
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'username' => $this->username,
						'password' => $this->password,
					)
				),
			)
		);

		$token = is_array( $response['json'] ) ? ( $response['json']['token'] ?? '' ) : '';

		if ( ! $response['success'] || '' === $token ) {
			throw new Exception( 'Paperfly Login Failed: ' . $response['body'] );
		}

		$this->cache->set( 'paperfly_token', $token, 3300 );

		return $token;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_delivery_stats( $phone_number ) {
		try {
			PhoneValidator::check_bd_mobile( $phone_number );

			if ( '' === $this->username || '' === $this->password ) {
				return array( 'error' => 'Paperfly credentials are not configured' );
			}

			$token = $this->get_token();

			$response = HttpClient::post(
				$this->base_url . '/smart-check/list.php',
				array(
					'headers' => array(
						'Accept'        => 'application/json, text/plain, */*',
						'Content-Type'  => 'application/json',
						'Authorization' => 'Bearer ' . $token,
					),
					'body'    => wp_json_encode(
						array(
							'search_text' => $phone_number,
							'limit'       => 50,
							'page'        => 1,
						)
					),
				)
			);

			if ( ! $response['success'] || ! is_array( $response['json'] ) ) {
				return array(
					'error'  => 'Failed to fetch fraud data from Paperfly',
					'status' => $response['status'],
				);
			}

			$data    = $response['json'];
			$total   = (int) ( $data['totalRecords'] ?? 0 );
			$records = $data['records'] ?? array();
			$success = 0;
			$cancel  = 0;

			if ( is_array( $records ) && count( $records ) > 0 ) {
				foreach ( $records as $record ) {
					$status = strtolower( (string) ( $record['status'] ?? '' ) );
					if ( false !== strpos( $status, 'delivered' ) || false !== strpos( $status, 'success' ) ) {
						++$success;
					} elseif (
						false !== strpos( $status, 'return' )
						|| false !== strpos( $status, 'cancel' )
						|| false !== strpos( $status, 'fail' )
					) {
						++$cancel;
					}
				}
			}

			$success_ratio = 0;
			if ( ( $success + $cancel ) > 0 ) {
				$total_parsed  = $success + $cancel;
				$success_ratio = round( ( $success / $total_parsed ) * 100, 2 );
			}

			return array(
				'success'       => $success,
				'cancel'        => $cancel,
				'total'         => $total,
				'success_ratio' => $success_ratio,
			);
		} catch ( Exception $e ) {
			return array(
				'error'   => 'An error occurred while processing Paperfly request',
				'message' => $e->getMessage(),
			);
		}
	}
}
