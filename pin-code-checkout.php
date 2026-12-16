<?php
/**
 * Plugin Name:       Pin Code Checkout
 * Plugin URI:        https://example.com/
 * Description:       Looks up city and state from an Indian PIN code during WooCommerce checkout.
 * Version:           0.1.1
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Taajir Ecom Services
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pin-code-checkout
 * Domain Path:       /languages
 *
 * @package PinCodeCheckout
 */

defined( 'ABSPATH' ) || exit;

define( 'PCC_VERSION', '0.1.1' );
define( 'PCC_DATASET_VERSION', '1' );
define( 'PCC_PLUGIN_FILE', __FILE__ );
define( 'PCC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PCC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once PCC_PLUGIN_DIR . 'includes/class-pin-code-repository.php';
require_once PCC_PLUGIN_DIR . 'includes/class-dataset-importer.php';
require_once PCC_PLUGIN_DIR . 'includes/class-pin-code-service.php';
require_once PCC_PLUGIN_DIR . 'includes/class-checkout-controller.php';
require_once PCC_PLUGIN_DIR . 'includes/class-classic-checkout-integration.php';
require_once PCC_PLUGIN_DIR . 'includes/class-block-checkout-integration.php';
require_once PCC_PLUGIN_DIR . 'includes/class-pin-code-admin.php';
require_once PCC_PLUGIN_DIR . 'includes/class-plugin.php';

register_activation_hook( PCC_PLUGIN_FILE, array( 'PinCodeCheckout\Plugin', 'activate' ) );
register_deactivation_hook( PCC_PLUGIN_FILE, array( 'PinCodeCheckout\Plugin', 'deactivate' ) );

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
						esc_html__( 'Pin Code Checkout requires WooCommerce to be active.', 'pin-code-checkout' )
					);
				}
			);
			return;
		}

		( new PinCodeCheckout\Plugin() )->register();
	}
);
