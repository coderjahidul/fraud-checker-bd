<?php
/**
 * Admin settings page.
 *
 * @package Grocoder\FraudCheckerBD\Admin
 */

namespace Grocoder\FraudCheckerBD\Admin;

use Grocoder\FraudCheckerBD\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class SettingsPage
 */
class SettingsPage {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add top-level admin menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Fraud Checker BD', 'fraud-checker-bd' ),
			__( 'Fraud Checker BD', 'fraud-checker-bd' ),
			'manage_options',
			'fraud-checker-bd',
			array( $this, 'render_page' ),
			'dashicons-shield',
			56
		);
	}

	/**
	 * Register Settings API fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'fraud_checker_bd_settings_group',
			Settings::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'fcbd_general',
			__( 'General Settings', 'fraud-checker-bd' ),
			static function () {
				echo '<p>' . esc_html__( 'Configure cache duration and API access.', 'fraud-checker-bd' ) . '</p>';
			},
			'fraud-checker-bd'
		);

		add_settings_field(
			'cache_duration',
			__( 'Cache Duration (seconds)', 'fraud-checker-bd' ),
			array( $this, 'render_cache_field' ),
			'fraud-checker-bd',
			'fcbd_general'
		);

		add_settings_field(
			'rest_api_enabled',
			__( 'Enable REST API', 'fraud-checker-bd' ),
			array( $this, 'render_rest_api_field' ),
			'fraud-checker-bd',
			'fcbd_general'
		);

		$couriers = array(
			'steadfast' => __( 'Steadfast Credentials', 'fraud-checker-bd' ),
			'pathao'    => __( 'Pathao Credentials', 'fraud-checker-bd' ),
			'redx'      => __( 'RedX Credentials', 'fraud-checker-bd' ),
			'paperfly'  => __( 'Paperfly Credentials', 'fraud-checker-bd' ),
			'carrybee'  => __( 'CarryBee Credentials', 'fraud-checker-bd' ),
		);

		foreach ( $couriers as $slug => $title ) {
			add_settings_section(
				'fcbd_' . $slug,
				$title,
				static function () use ( $slug ) {
					/* translators: %s: courier name */
					printf(
						'<p>%s</p>',
						esc_html(
							sprintf(
								/* translators: %s: courier slug */
								__( 'Enable/disable and enter credentials for %s.', 'fraud-checker-bd' ),
								ucfirst( $slug )
							)
						)
					);
				},
				'fraud-checker-bd'
			);

			add_settings_field(
				$slug . '_fields',
				ucfirst( $slug ),
				array( $this, 'render_courier_fields' ),
				'fraud-checker-bd',
				'fcbd_' . $slug,
				array( 'courier' => $slug )
			);
		}
	}

	/**
	 * Sanitize settings before save.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$existing = Settings::all();
		$output   = $existing;

		$output['cache_duration']   = isset( $input['cache_duration'] ) ? absint( $input['cache_duration'] ) : 3600;
		$output['rest_api_enabled'] = ! empty( $input['rest_api_enabled'] ) ? '1' : '0';

		$user_pass_couriers = array( 'steadfast', 'pathao', 'paperfly' );
		$phone_pass_couriers = array( 'redx', 'carrybee' );

		foreach ( $user_pass_couriers as $courier ) {
			$block = isset( $input[ $courier ] ) && is_array( $input[ $courier ] ) ? $input[ $courier ] : array();
			$output[ $courier ]['enabled']  = ! empty( $block['enabled'] ) ? '1' : '0';
			$output[ $courier ]['user']     = isset( $block['user'] ) ? sanitize_text_field( $block['user'] ) : '';
			if ( isset( $block['password'] ) && '' !== $block['password'] ) {
				$output[ $courier ]['password'] = $this->sanitize_secret( $block['password'] );
			}
		}

		foreach ( $phone_pass_couriers as $courier ) {
			$block = isset( $input[ $courier ] ) && is_array( $input[ $courier ] ) ? $input[ $courier ] : array();
			$output[ $courier ]['enabled'] = ! empty( $block['enabled'] ) ? '1' : '0';
			$output[ $courier ]['phone']   = isset( $block['phone'] ) ? sanitize_text_field( $block['phone'] ) : '';
			if ( isset( $block['password'] ) && '' !== $block['password'] ) {
				$output[ $courier ]['password'] = $this->sanitize_secret( $block['password'] );
			}
		}

		return $output;
	}

	/**
	 * Sanitize a credential secret without stripping special characters.
	 *
	 * @param mixed $value Raw password.
	 * @return string
	 */
	protected function sanitize_secret( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		return str_replace( array( "\0", "\r", "\n" ), '', $value );
	}

	/**
	 * Render cache duration field.
	 *
	 * @return void
	 */
	public function render_cache_field() {
		$settings = Settings::all();
		$value    = isset( $settings['cache_duration'] ) ? (int) $settings['cache_duration'] : 3600;
		printf(
			'<input type="number" min="0" step="60" name="%1$s[cache_duration]" value="%2$d" class="regular-text" />
			<p class="description">%3$s</p>',
			esc_attr( Settings::OPTION_KEY ),
			$value,
			esc_html__( 'How long to cache fraud check results. Set 0 to disable caching.', 'fraud-checker-bd' )
		);
	}

	/**
	 * Render REST API toggle.
	 *
	 * @return void
	 */
	public function render_rest_api_field() {
		$settings = Settings::all();
		$checked  = ! empty( $settings['rest_api_enabled'] ) && '1' === (string) $settings['rest_api_enabled'];
		printf(
			'<label><input type="checkbox" name="%1$s[rest_api_enabled]" value="1" %2$s /> %3$s</label>
			<p class="description"><code>%4$s</code></p>',
			esc_attr( Settings::OPTION_KEY ),
			checked( $checked, true, false ),
			esc_html__( 'Allow authenticated users with manage_woocommerce to use the REST endpoint.', 'fraud-checker-bd' ),
			esc_html( rest_url( 'fraud-checker/v1/check?phone=01XXXXXXXXX' ) )
		);
	}

	/**
	 * Render courier credential fields.
	 *
	 * @param array $args Field args.
	 * @return void
	 */
	public function render_courier_fields( $args ) {
		$courier  = $args['courier'];
		$settings = Settings::all();
		$cfg      = isset( $settings[ $courier ] ) ? $settings[ $courier ] : array();
		$option   = Settings::OPTION_KEY;
		$enabled  = ! empty( $cfg['enabled'] ) && '1' === (string) $cfg['enabled'];

		echo '<fieldset class="fcbd-courier-fields">';
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s][enabled]" value="1" %3$s /> %4$s</label><br/><br/>',
			esc_attr( $option ),
			esc_attr( $courier ),
			checked( $enabled, true, false ),
			esc_html__( 'Enable this courier', 'fraud-checker-bd' )
		);

		if ( in_array( $courier, array( 'redx', 'carrybee' ), true ) ) {
			printf(
				'<label>%1$s<br/><input type="text" class="regular-text" name="%2$s[%3$s][phone]" value="%4$s" autocomplete="off" /></label><br/><br/>',
				esc_html__( 'Phone', 'fraud-checker-bd' ),
				esc_attr( $option ),
				esc_attr( $courier ),
				esc_attr( $cfg['phone'] ?? '' )
			);
		} else {
			printf(
				'<label>%1$s<br/><input type="text" class="regular-text" name="%2$s[%3$s][user]" value="%4$s" autocomplete="off" /></label><br/><br/>',
				esc_html__( 'Username / Email', 'fraud-checker-bd' ),
				esc_attr( $option ),
				esc_attr( $courier ),
				esc_attr( $cfg['user'] ?? '' )
			);
		}

		$has_password = ! empty( $cfg['password'] );
		printf(
			'<label>%1$s<br/><input type="password" class="regular-text" name="%2$s[%3$s][password]" value="%4$s" placeholder="%5$s" autocomplete="new-password" /></label>',
			esc_html__( 'Password', 'fraud-checker-bd' ),
			esc_attr( $option ),
			esc_attr( $courier ),
			esc_attr( $cfg['password'] ?? '' ),
			esc_attr__( 'Enter password', 'fraud-checker-bd' )
		);

		if ( $has_password ) {
			printf(
				'<p class="description">%s</p>',
				esc_html__( 'Password is saved. Re-enter only if you want to change it.', 'fraud-checker-bd' )
			);
		}

		echo '</fieldset>';
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		include FRAUD_CHECKER_BD_PATH . 'templates/admin-settings.php';
	}
}
