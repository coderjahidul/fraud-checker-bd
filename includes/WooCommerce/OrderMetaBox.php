<?php
/**
 * WooCommerce order meta box.
 *
 * @package Grocoder\FraudCheckerBD\WooCommerce
 */

namespace Grocoder\FraudCheckerBD\WooCommerce;

use Grocoder\FraudCheckerBD\Helpers\Functions;

defined( 'ABSPATH' ) || exit;

/**
 * Class OrderMetaBox
 */
class OrderMetaBox {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'add_meta_boxes_woocommerce_page_wc-orders', array( $this, 'add_meta_box' ) );
	}

	/**
	 * Register the meta box on classic and HPOS order screens.
	 *
	 * @return void
	 */
	public function add_meta_box() {
		$screens = array( 'shop_order', 'woocommerce_page_wc-orders' );

		foreach ( $screens as $screen ) {
			add_meta_box(
				'fraud_checker_bd_metabox',
				__( 'Fraud Checker BD', 'fraud-checker-bd' ),
				array( $this, 'render' ),
				$screen,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render meta box content.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post or order object.
	 * @return void
	 */
	public function render( $post_or_order ) {
		$order = $this->resolve_order( $post_or_order );

		if ( ! $order ) {
			echo '<p>' . esc_html__( 'Order not found.', 'fraud-checker-bd' ) . '</p>';
			return;
		}

		$phone = Functions::extract_order_phone( $order );

		include FRAUD_CHECKER_BD_PATH . 'templates/order-metabox.php';
	}

	/**
	 * Resolve WC_Order from metabox context.
	 *
	 * @param mixed $post_or_order Context object.
	 * @return \WC_Order|null
	 */
	protected function resolve_order( $post_or_order ) {
		if ( $post_or_order instanceof \WC_Order ) {
			return $post_or_order;
		}

		if ( isset( $post_or_order->ID ) && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $post_or_order->ID );
			return $order instanceof \WC_Order ? $order : null;
		}

		return null;
	}
}
