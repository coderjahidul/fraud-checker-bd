<?php
/**
 * Main plugin orchestrator.
 *
 * @package Grocoder\FraudCheckerBD\Core
 */

namespace Grocoder\FraudCheckerBD\Core;

use Grocoder\FraudCheckerBD\Admin\SettingsPage;
use Grocoder\FraudCheckerBD\Ajax\FraudCheckHandler;
use Grocoder\FraudCheckerBD\Api\RestController;
use Grocoder\FraudCheckerBD\WooCommerce\OrderListColumn;
use Grocoder\FraudCheckerBD\WooCommerce\OrderMetaBox;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Boot hooks.
	 *
	 * @return void
	 */
	public function run() {
		load_plugin_textdomain(
			'fraud-checker-bd',
			false,
			dirname( FRAUD_CHECKER_BD_BASENAME ) . '/languages'
		);

		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );

		if ( is_admin() ) {
			( new SettingsPage() )->register();
			( new OrderMetaBox() )->register();
			( new OrderListColumn() )->register();
		}

		( new FraudCheckHandler() )->register();
		( new RestController() )->register();

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Declare WooCommerce High-Performance Order Storage compatibility.
	 *
	 * @return void
	 */
	public function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				FRAUD_CHECKER_BD_FILE,
				true
			);
		}
	}

	/**
	 * Enqueue admin CSS/JS on relevant screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		$is_settings = ( false !== strpos( $hook, 'fraud-checker-bd' ) );
		$is_order    = false;

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php', 'woocommerce_page_wc-orders' ), true ) ) {
			if ( $screen ) {
				$is_order = (
					'shop_order' === $screen->id
					|| 'edit-shop_order' === $screen->id
					|| 'woocommerce_page_wc-orders' === $screen->id
					|| ( isset( $screen->post_type ) && 'shop_order' === $screen->post_type )
				);
			} else {
				$is_order = ( 'woocommerce_page_wc-orders' === $hook );
			}
		}

		if ( ! $is_settings && ! $is_order ) {
			return;
		}

		wp_enqueue_style(
			'fraud-checker-bd-admin',
			FRAUD_CHECKER_BD_URL . 'assets/css/admin.css',
			array( 'dashicons' ),
			FRAUD_CHECKER_BD_VERSION
		);

		wp_enqueue_script(
			'fraud-checker-bd-admin',
			FRAUD_CHECKER_BD_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			FRAUD_CHECKER_BD_VERSION,
			true
		);

		wp_localize_script(
			'fraud-checker-bd-admin',
			'fraudCheckerBd',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'fraud_checker_bd_nonce' ),
				'i18n'    => array(
					'checking'      => __( 'Checking history…', 'fraud-checker-bd' ),
					'error'         => __( 'Something went wrong. Please try again.', 'fraud-checker-bd' ),
					'invalidPhone'  => __( 'Invalid Bangladeshi mobile number.', 'fraud-checker-bd' ),
					'checkHistory'  => __( 'Check History', 'fraud-checker-bd' ),
					'refresh'       => __( 'Refresh History', 'fraud-checker-bd' ),
					'totalOrders'   => __( 'Total Orders', 'fraud-checker-bd' ),
					'delivered'     => __( 'Delivered', 'fraud-checker-bd' ),
					'cancelled'     => __( 'Cancelled', 'fraud-checker-bd' ),
					'successRate'   => __( 'Success Rate', 'fraud-checker-bd' ),
					'cancelRate'    => __( 'Cancellation Rate', 'fraud-checker-bd' ),
					'courierBreak'       => __( 'Courier Breakdown', 'fraud-checker-bd' ),
					'noData'             => __( 'No data returned.', 'fraud-checker-bd' ),
					'phoneLabel'         => __( 'Phone', 'fraud-checker-bd' ),
					'noPhone'            => __( 'No valid phone number on this order.', 'fraud-checker-bd' ),
					'successRatio'       => __( 'Success Ratio', 'fraud-checker-bd' ),
					'cancelRatio'        => __( 'Cancel Ratio', 'fraud-checker-bd' ),
					'canceled'           => __( 'Canceled', 'fraud-checker-bd' ),
					'courier'            => __( 'Courier', 'fraud-checker-bd' ),
					'success'            => __( 'Success', 'fraud-checker-bd' ),
					'cancel'             => __( 'Cancel', 'fraud-checker-bd' ),
					'total'              => __( 'Total', 'fraud-checker-bd' ),
					'notConfigured'      => __( 'Courier not configured.', 'fraud-checker-bd' ),
					'na'                 => __( '—', 'fraud-checker-bd' ),
				),
			)
		);
	}
}
