<?php
/**
 * Plugin Name:       Fraud Checker BD
 * Plugin URI:        https://github.com/coderjahidul/fraud-checker-bd
 * Description:       Analyze customer delivery history across Steadfast, Pathao, RedX, Paperfly, and CarryBee couriers. WooCommerce order fraud checking for Bangladesh.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Grocoder
 * Author URI:        https://grocoder.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fraud-checker-bd
 * Domain Path:       /languages
 * WC requires at least: 5.0
 * WC tested up to:   9.0
 *
 * @package Grocoder\FraudCheckerBD
 */

defined( 'ABSPATH' ) || exit;

define( 'FRAUD_CHECKER_BD_VERSION', '1.0.0' );
define( 'FRAUD_CHECKER_BD_FILE', __FILE__ );
define( 'FRAUD_CHECKER_BD_PATH', plugin_dir_path( __FILE__ ) );
define( 'FRAUD_CHECKER_BD_URL', plugin_dir_url( __FILE__ ) );
define( 'FRAUD_CHECKER_BD_BASENAME', plugin_basename( __FILE__ ) );

$fraud_checker_bd_autoload = FRAUD_CHECKER_BD_PATH . 'vendor/autoload.php';

if ( file_exists( $fraud_checker_bd_autoload ) ) {
	require_once $fraud_checker_bd_autoload;
} else {
	/**
	 * Fallback PSR-4 autoloader when Composer is not installed.
	 *
	 * @param string $class Fully qualified class name.
	 */
	spl_autoload_register(
		static function ( $class ) {
			$prefix = 'Grocoder\\FraudCheckerBD\\';
			$len    = strlen( $prefix );

			if ( strncmp( $prefix, $class, $len ) !== 0 ) {
				return;
			}

			$relative = str_replace( '\\', '/', substr( $class, $len ) );
			$file     = FRAUD_CHECKER_BD_PATH . 'includes/' . $relative . '.php';

			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	);
}

register_activation_hook( __FILE__, array( 'Grocoder\\FraudCheckerBD\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Grocoder\\FraudCheckerBD\\Core\\Deactivator', 'deactivate' ) );

/**
 * Begin plugin execution.
 */
function fraud_checker_bd_run() {
	$plugin = \Grocoder\FraudCheckerBD\Core\Plugin::instance();
	$plugin->run();
}

add_action( 'plugins_loaded', 'fraud_checker_bd_run', 10 );
