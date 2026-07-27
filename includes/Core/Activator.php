<?php
/**
 * Plugin activation routines.
 *
 * @package Grocoder\FraudCheckerBD\Core
 */

namespace Grocoder\FraudCheckerBD\Core;

use Grocoder\FraudCheckerBD\Database\Migrator;

defined( 'ABSPATH' ) || exit;

/**
 * Class Activator
 */
class Activator {

	/**
	 * Run on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		Migrator::migrate();

		$defaults = array(
			'steadfast'         => array(
				'enabled'  => '1',
				'user'     => '',
				'password' => '',
			),
			'pathao'            => array(
				'enabled'  => '1',
				'user'     => '',
				'password' => '',
			),
			'redx'              => array(
				'enabled'  => '1',
				'phone'    => '',
				'password' => '',
			),
			'paperfly'          => array(
				'enabled'  => '1',
				'user'     => '',
				'password' => '',
			),
			'carrybee'          => array(
				'enabled'  => '1',
				'phone'    => '',
				'password' => '',
			),
			'cache_duration'    => 3600,
			'rest_api_enabled'  => '1',
		);

		if ( false === get_option( 'fraud_checker_bd_settings' ) ) {
			add_option( 'fraud_checker_bd_settings', $defaults );
		}

		flush_rewrite_rules();
	}
}
