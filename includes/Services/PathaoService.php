<?php
/**
 * Pathao courier integration.
 *
 * Maps from: Azmolla\FraudCheckerBdCourier\Services\PathaoService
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
 * Class PathaoService
 */
class PathaoService implements CourierServiceInterface {

	/**
	 * Pathao username.
	 *
	 * @var string
	 */
	protected $username;

	/**
	 * Pathao password.
	 *
	 * @var string
	 */
	protected $password;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->username = (string) Settings::get( 'pathao.user', '' );
		$this->password = (string) Settings::get( 'pathao.password', '' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_delivery_stats( $phone_number ) {
		try {
			PhoneValidator::check_bd_mobile( $phone_number );

			if ( '' === $this->username || '' === $this->password ) {
				return array( 'error' => 'Pathao credentials are not configured' );
			}

			$login = HttpClient::post(
				'https://merchant.pathao.com/api/v1/login',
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

			if ( ! $login['success'] ) {
				return array(
					'error'  => 'Failed to authenticate with Pathao',
					'status' => $login['status'],
				);
			}

			$access_token = trim( (string) ( $login['json']['access_token'] ?? '' ) );

			if ( '' === $access_token ) {
				return array( 'error' => 'No access token received from Pathao' );
			}

			$stats = HttpClient::post(
				'https://merchant.pathao.com/api/v1/user/success',
				array(
					'headers' => array(
						'Content-Type'  => 'application/json',
						'Authorization' => 'Bearer ' . $access_token,
					),
					'body'    => wp_json_encode(
						array(
							'phone' => $phone_number,
						)
					),
				)
			);

			if ( ! $stats['success'] || ! is_array( $stats['json'] ) ) {
				return array(
					'error'  => 'Failed to retrieve customer data from Pathao',
					'status' => $stats['status'],
				);
			}

			$customer      = $stats['json']['data']['customer'] ?? array();
			$success       = (int) ( $customer['successful_delivery'] ?? 0 );
			$total         = (int) ( $customer['total_delivery'] ?? 0 );
			$cancel        = max( 0, $total - $success );
			$success_ratio = $total > 0 ? round( ( $success / $total ) * 100, 2 ) : 0;

			return array(
				'success'       => $success,
				'cancel'        => $cancel,
				'total'         => $total,
				'success_ratio' => $success_ratio,
			);
		} catch ( Exception $e ) {
			return array(
				'error'   => 'An error occurred while processing Pathao request',
				'message' => $e->getMessage(),
			);
		}
	}
}
