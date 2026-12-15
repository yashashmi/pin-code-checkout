<?php
/**
 * Plugin orchestration.
 *
 * @package PinCodeCheckout
 */

namespace PinCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components together.
 */
final class Plugin {
	/**
	 * Register runtime hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		self::maybe_upgrade_schema();

		$repository = new Pin_Code_Repository();
		$service    = new Pin_Code_Service( $repository );
		$controller = new Checkout_Controller( $service );
		$admin      = new Pin_Code_Admin( $repository );

		$controller->register();
		$admin->register();
	}

	/**
	 * Plugin activation callback.
	 *
	 * @return void
	 */
	public static function activate(): void {
		Pin_Code_Repository::create_tables();
		update_option( 'pcc_schema_version', Pin_Code_Repository::SCHEMA_VERSION );
	}

	/**
	 * Apply database schema changes after a plugin update.
	 *
	 * Activation hooks do not run during normal plugin updates, so the schema
	 * version is checked when the plugin registers its runtime hooks.
	 *
	 * @return void
	 */
	private static function maybe_upgrade_schema(): void {
		if ( Pin_Code_Repository::SCHEMA_VERSION === get_option( 'pcc_schema_version' ) ) {
			return;
		}

		Pin_Code_Repository::create_tables();
		update_option( 'pcc_schema_version', Pin_Code_Repository::SCHEMA_VERSION );
	}

	/**
	 * Plugin deactivation callback.
	 *
	 * Data is intentionally retained so deactivation is reversible.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		// Intentionally empty.
	}
}
