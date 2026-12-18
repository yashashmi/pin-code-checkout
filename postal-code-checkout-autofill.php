<?php
/**
 * Plugin Name:       Postal Code Checkout Autofill
 * Description:       Automatically fills city and state during WooCommerce checkout from a country-aware postal-code dataset.
 * Version:           0.1.1
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Taajir Ecom Services
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       postal-code-checkout-autofill
 * Domain Path:       /languages
 *
 * @package PostalCodeCheckout
 */

defined( 'ABSPATH' ) || exit;

define( 'PCA_VERSION', '0.1.1' );
define( 'PCA_DATASET_VERSION', '1' );
define( 'PCA_PLUGIN_FILE', __FILE__ );
define( 'PCA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PCA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once PCA_PLUGIN_DIR . 'includes/class-postal-code-repository.php';
require_once PCA_PLUGIN_DIR . 'includes/class-dataset-importer.php';
require_once PCA_PLUGIN_DIR . 'includes/class-postal-code-service.php';
require_once PCA_PLUGIN_DIR . 'includes/class-checkout-controller.php';
require_once PCA_PLUGIN_DIR . 'includes/class-classic-checkout-integration.php';
require_once PCA_PLUGIN_DIR . 'includes/class-block-checkout-integration.php';
require_once PCA_PLUGIN_DIR . 'includes/class-plugin.php';

register_activation_hook( PCA_PLUGIN_FILE, array( 'PostalCodeCheckout\Plugin', 'activate' ) );
register_deactivation_hook( PCA_PLUGIN_FILE, array( 'PostalCodeCheckout\Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}

					printf(
						'<div class="notice notice-warning"><p>%s</p></div>',
						esc_html__( 'Postal Code Checkout Autofill requires WooCommerce to be active.', 'postal-code-checkout-autofill' )
					);
				}
			);
			return;
		}

		( new PostalCodeCheckout\Plugin() )->register();
	}
);
