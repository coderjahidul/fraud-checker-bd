<?php
/**
 * Admin settings page template.
 *
 * @package Grocoder\FraudCheckerBD
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap fcbd-settings-wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<?php settings_errors(); ?>

	<form method="post" action="options.php" class="fcbd-settings-form">
		<?php
		settings_fields( 'fraud_checker_bd_settings_group' );
		do_settings_sections( 'fraud-checker-bd' );
		submit_button( __( 'Save Settings', 'fraud-checker-bd' ) );
		?>
	</form>
</div>
