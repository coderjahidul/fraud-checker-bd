<?php
/**
 * REST API controller.
 *
 * @package Grocoder\FraudCheckerBD\Api
 */

namespace Grocoder\FraudCheckerBD\Api;

use Exception;
use Grocoder\FraudCheckerBD\Helpers\PhoneValidator;
use Grocoder\FraudCheckerBD\Helpers\Settings;
use Grocoder\FraudCheckerBD\Services\FraudCheckerManager;
use InvalidArgumentException;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Class RestController
 */
class RestController {

	const REST_NAMESPACE = 'fraud-checker/v1';

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/check',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'check' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'phone'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'description'       => __( 'Bangladeshi mobile number (01XXXXXXXXX).', 'fraud-checker-bd' ),
					),
					'refresh' => array(
						'required' => false,
						'type'     => 'boolean',
						'default'  => false,
					),
				),
			)
		);
	}

	/**
	 * Permission callback.
	 *
	 * @return bool|WP_Error
	 */
	public function permissions_check() {
		if ( '1' !== (string) Settings::get( 'rest_api_enabled', '1' ) ) {
			return new WP_Error(
				'rest_disabled',
				__( 'Fraud Checker REST API is disabled.', 'fraud-checker-bd' ),
				array( 'status' => 403 )
			);
		}

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'edit_shop_orders' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Sorry, you are not allowed to check fraud history.', 'fraud-checker-bd' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * GET /wp-json/fraud-checker/v1/check?phone=01XXXXXXXXX
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function check( WP_REST_Request $request ) {
		$phone   = PhoneValidator::normalize( (string) $request->get_param( 'phone' ) );
		$refresh = (bool) $request->get_param( 'refresh' );

		if ( ! PhoneValidator::is_valid( $phone ) ) {
			return new WP_Error(
				'invalid_phone',
				__( 'Invalid Bangladeshi mobile number.', 'fraud-checker-bd' ),
				array( 'status' => 400 )
			);
		}

		try {
			$manager = new FraudCheckerManager();
			$result  = $manager->check( $phone, $refresh );

			return new WP_REST_Response( $result, 200 );
		} catch ( InvalidArgumentException $e ) {
			return new WP_Error( 'invalid_phone', $e->getMessage(), array( 'status' => 400 ) );
		} catch ( Exception $e ) {
			return new WP_Error(
				'check_failed',
				__( 'Unable to fetch fraud history.', 'fraud-checker-bd' ),
				array( 'status' => 500 )
			);
		}
	}
}
