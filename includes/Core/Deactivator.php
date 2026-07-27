<?php
/**
 * Plugin deactivation routines.
 *
 * @package Grocoder\FraudCheckerBD\Core
 */

namespace Grocoder\FraudCheckerBD\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deactivator
 */
class Deactivator {

	/**
	 * Run on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
