<?php
/**
 * Parcel Ratio column on WooCommerce orders list.
 *
 * @package Grocoder\FraudCheckerBD\WooCommerce
 */

namespace Grocoder\FraudCheckerBD\WooCommerce;

use Grocoder\FraudCheckerBD\Helpers\Functions;
use Grocoder\FraudCheckerBD\Helpers\PhoneValidator;
use Grocoder\FraudCheckerBD\Services\CacheManager;

defined( 'ABSPATH' ) || exit;

/**
 * Class OrderListColumn
 */
class OrderListColumn {

	const COLUMN_KEY = 'fcbd_parcel_ratio';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		// Classic (CPT) orders list.
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_classic_column' ), 20, 2 );

		// HPOS orders list.
		add_filter( 'woocommerce_shop_order_list_table_columns', array( $this, 'add_column' ), 20 );
		add_action( 'woocommerce_shop_order_list_table_custom_column', array( $this, 'render_hpos_column' ), 20, 2 );

		add_action( 'admin_footer', array( $this, 'render_modal' ) );
	}

	/**
	 * Insert Parcel Ratio column before Actions.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		$new = array();

		foreach ( $columns as $key => $label ) {
			if ( in_array( $key, array( 'wc_actions', 'order_actions' ), true ) ) {
				$new[ self::COLUMN_KEY ] = __( 'Parcel Ratio', 'fraud-checker-bd' );
			}
			$new[ $key ] = $label;
		}

		if ( ! isset( $new[ self::COLUMN_KEY ] ) ) {
			$new[ self::COLUMN_KEY ] = __( 'Parcel Ratio', 'fraud-checker-bd' );
		}

		return $new;
	}

	/**
	 * Render column for classic orders list.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Order post ID.
	 * @return void
	 */
	public function render_classic_column( $column, $post_id ) {
		if ( self::COLUMN_KEY !== $column ) {
			return;
		}

		$order = wc_get_order( $post_id );
		$this->render_cell( $order instanceof \WC_Order ? $order : null );
	}

	/**
	 * Render column for HPOS orders list.
	 *
	 * @param string    $column Column key.
	 * @param \WC_Order $order  Order object.
	 * @return void
	 */
	public function render_hpos_column( $column, $order ) {
		if ( self::COLUMN_KEY !== $column ) {
			return;
		}

		$this->render_cell( $order instanceof \WC_Order ? $order : null );
	}

	/**
	 * Output Ratio button (and cached badge when available).
	 *
	 * @param \WC_Order|null $order Order.
	 * @return void
	 */
	protected function render_cell( $order ) {
		if ( ! $order ) {
			echo '&mdash;';
			return;
		}

		$phone     = Functions::extract_order_phone( $order );
		$normalized = PhoneValidator::normalize( $phone );
		$valid     = PhoneValidator::is_valid( $normalized );
		$cached    = null;

		if ( $valid ) {
			$cache  = new CacheManager();
			$cached = $cache->get( $cache->phone_key( $normalized ) );
		}

		$success_ratio = ( is_array( $cached ) && isset( $cached['aggregate']['success_ratio'] ) )
			? (float) $cached['aggregate']['success_ratio']
			: null;

		$order_number = $order->get_order_number();
		$customer     = trim( $order->get_formatted_billing_full_name() );
		if ( '' === $customer ) {
			$customer = $order->get_billing_company();
		}

		printf(
			'<div class="fcbd-list-ratio" data-order-id="%s" data-order-number="%s" data-customer="%s" data-phone="%s">',
			esc_attr( (string) $order->get_id() ),
			esc_attr( (string) $order_number ),
			esc_attr( (string) $customer ),
			esc_attr( $valid ? $normalized : '' )
		);

		if ( null !== $success_ratio ) {
			$level = $this->ratio_level( $success_ratio );
			printf(
				'<span class="fcbd-ratio-badge fcbd-ratio-%s" title="%s">%s</span>',
				esc_attr( $level ),
				esc_attr__( 'Cached success ratio — click Ratio to refresh', 'fraud-checker-bd' ),
				esc_html( number_format_i18n( $success_ratio, 1 ) . '%' )
			);
		}

		printf(
			'<button type="button" class="fcbd-ratio-btn" %s title="%s"><span class="dashicons dashicons-shield" aria-hidden="true"></span> %s</button>',
			$valid ? '' : 'disabled',
			$valid
				? esc_attr__( 'Check parcel delivery ratio', 'fraud-checker-bd' )
				: esc_attr__( 'No valid phone number on this order', 'fraud-checker-bd' ),
			esc_html__( 'Ratio', 'fraud-checker-bd' )
		);

		echo '</div>';
	}

	/**
	 * Map success ratio to a CSS level class.
	 *
	 * @param float $ratio Success percentage.
	 * @return string
	 */
	protected function ratio_level( $ratio ) {
		if ( $ratio >= 70 ) {
			return 'good';
		}
		if ( $ratio >= 40 ) {
			return 'warn';
		}
		return 'bad';
	}

	/**
	 * Print shared modal once on orders list screens.
	 *
	 * @return void
	 */
	public function render_modal() {
		if ( ! $this->is_orders_list_screen() ) {
			return;
		}
		?>
		<div id="fcbd-ratio-modal" class="fcbd-ratio-modal" style="display:none;" aria-hidden="true">
			<div class="fcbd-ratio-modal__backdrop"></div>
			<div class="fcbd-ratio-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="fcbd-ratio-modal-title">
				<div class="fcbd-ratio-modal__header">
					<h2 id="fcbd-ratio-modal-title"><?php esc_html_e( 'Customer Parcel Ratio', 'fraud-checker-bd' ); ?></h2>
					<button type="button" class="fcbd-ratio-modal__close" aria-label="<?php esc_attr_e( 'Close', 'fraud-checker-bd' ); ?>">&times;</button>
				</div>
				<div class="fcbd-ratio-modal__body">
					<div class="fcbd-ratio-modal__meta">
						<p><strong><?php esc_html_e( 'Order:', 'fraud-checker-bd' ); ?></strong> <span class="fcbd-meta-order"></span></p>
						<p><strong><?php esc_html_e( 'Customer:', 'fraud-checker-bd' ); ?></strong> <span class="fcbd-meta-customer"></span></p>
						<p><strong><?php esc_html_e( 'Phone:', 'fraud-checker-bd' ); ?></strong> <span class="fcbd-meta-phone"></span></p>
					</div>
					<div class="fcbd-status" aria-live="polite"></div>
					<div class="fcbd-results" style="display:none;"></div>
				</div>
				<div class="fcbd-ratio-modal__footer">
					<button type="button" class="button button-primary fcbd-ratio-modal__close-btn"><?php esc_html_e( 'Close', 'fraud-checker-bd' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Whether current admin screen is an orders list.
	 *
	 * @return bool
	 */
	protected function is_orders_list_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return false;
		}

		if ( 'edit-shop_order' === $screen->id ) {
			return true;
		}

		if ( 'woocommerce_page_wc-orders' === $screen->id ) {
			// Exclude order edit screen (action=edit).
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '';
			return 'edit' !== $action;
		}

		return false;
	}
}
