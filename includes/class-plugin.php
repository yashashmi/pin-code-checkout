<?php
/**
 * Plugin orchestration.
 *
 * @package PostalCodeCheckout
 */

namespace PostalCodeCheckout;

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
		self::maybe_import_dataset();

		$repository = new Postal_Code_Repository();
		$service    = new Postal_Code_Service( $repository );
		$controller = new Checkout_Controller( $service );
		$classic_checkout = new Classic_Checkout_Integration();
		$block_checkout   = new Block_Checkout_Integration();

		$controller->register();
		$classic_checkout->register();
		$block_checkout->register();
	}

	/**
	 * Plugin activation callback.
	 *
	 * @return void
	 */
	public static function activate(): void {
		Postal_Code_Repository::create_tables();
		update_option( 'pcc_schema_version', Postal_Code_Repository::SCHEMA_VERSION );
		self::maybe_import_dataset();
	}

	/**
	 * Import bundled postal data only when its version is not already active.
	 *
	 * This check also handles data-only plugin releases without rebuilding the
	 * dataset on code-only releases.
	 *
	 * @return void
	 */
	public static function maybe_import_dataset(): void {
		$repository = new Postal_Code_Repository();
		$importer   = new Dataset_Importer(
			$repository,
			PCA_PLUGIN_DIR . 'data',
			PCA_DATASET_VERSION
		);

		if ( ! $importer->import() ) {
			error_log( 'Postal Code Checkout Autofill: bundled postal dataset import failed; country-aware lookups remain unavailable until a successful import.' );
		}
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
		if ( Postal_Code_Repository::SCHEMA_VERSION === get_option( 'pcc_schema_version' ) ) {
			return;
		}

		Postal_Code_Repository::create_tables();
		update_option( 'pcc_schema_version', Postal_Code_Repository::SCHEMA_VERSION );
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
