<?php
/**
 * AJAX handlers for fraud checking.
 *
 * @package Grocoder\FraudCheckerBD\Ajax
 */

namespace Grocoder\FraudCheckerBD\Ajax;

use Exception;
use Grocoder\FraudCheckerBD\Helpers\PhoneValidator;
use Grocoder\FraudCheckerBD\Services\CacheManager;
use Grocoder\FraudCheckerBD\Services\FraudCheckerManager;
use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Class FraudCheckHandler
 */
class FraudCheckHandler {

	/**
	 * Register AJAX actions.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_ajax_fraud_checker_bd_check', array( $this, 'check_history' ) );
		add_action( 'wp_ajax_fraud_checker_bd_refresh', array( $this, 'refresh_history' ) );

		// Authenticated-only; nopriv intentionally returns capability error if hit.
		add_action( 'wp_ajax_nopriv_fraud_checker_bd_check', array( $this, 'deny_guest' ) );
		add_action( 'wp_ajax_nopriv_fraud_checker_bd_refresh', array( $this, 'deny_guest' ) );
	}

	/**
	 * Reject unauthenticated requests.
	 *
	 * @return void
	 */
	public function deny_guest() {
		wp_send_json_error(
			array( 'message' => __( 'Authentication required.', 'fraud-checker-bd' ) ),
			401
		);
	}

	/**
	 * Check fraud history (uses cache when available).
	 *
	 * @return void
	 */
	public function check_history() {
		$this->handle( false );
	}

	/**
	 * Refresh fraud history (bypass cache).
	 *
	 * @return void
	 */
	public function refresh_history() {
		$this->handle( true );
	}

	/**
	 * Shared handler.
	 *
	 * @param bool $force_refresh Bypass cache.
	 * @return void
	 */
	protected function handle( $force_refresh ) {
		check_ajax_referer( 'fraud_checker_bd_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to check fraud history.', 'fraud-checker-bd' ) ),
				403
			);
		}

		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$phone = PhoneValidator::normalize( $phone );

		if ( ! PhoneValidator::is_valid( $phone ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid Bangladeshi mobile number.', 'fraud-checker-bd' ) ),
				400
			);
		}

		try {
			if ( $force_refresh ) {
				( new CacheManager() )->clear_phone( $phone );
			}

			$manager = new FraudCheckerManager();
			$result  = $manager->check( $phone, $force_refresh );

			wp_send_json_success( $result );
		} catch ( InvalidArgumentException $e ) {
			wp_send_json_error(
				array( 'message' => $e->getMessage() ),
				400
			);
		} catch ( Exception $e ) {
			wp_send_json_error(
				array( 'message' => __( 'Unable to fetch fraud history.', 'fraud-checker-bd' ) ),
				500
			);
		}
	}
}
