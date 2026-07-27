<?php
/**
 * WooCommerce order meta box template.
 *
 * @var string $phone Customer phone.
 *
 * @package Grocoder\FraudCheckerBD
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="fcbd-metabox" id="fcbd-metabox" data-phone="<?php echo esc_attr( $phone ); ?>">
	<div class="fcbd-field">
		<label for="fcbd-phone"><strong><?php esc_html_e( 'Customer Phone Number', 'fraud-checker-bd' ); ?></strong></label>
		<input
			type="text"
			id="fcbd-phone"
			class="widefat fcbd-phone-input"
			value="<?php echo esc_attr( $phone ); ?>"
			placeholder="01XXXXXXXXX"
			autocomplete="off"
		/>
	</div>

	<div class="fcbd-actions">
		<button type="button" class="button button-primary fcbd-check-btn" id="fcbd-check-btn">
			<?php esc_html_e( 'Check History', 'fraud-checker-bd' ); ?>
		</button>
		<button type="button" class="button fcbd-refresh-btn" id="fcbd-refresh-btn" style="display:none;">
			<?php esc_html_e( 'Refresh History', 'fraud-checker-bd' ); ?>
		</button>
	</div>

	<div class="fcbd-status" id="fcbd-status" aria-live="polite"></div>
	<div class="fcbd-results" id="fcbd-results" style="display:none;"></div>
</div>
