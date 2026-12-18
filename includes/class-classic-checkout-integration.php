<?php
/**
 * Classic WooCommerce checkout integration.
 *
 * @package PostalCodeCheckout
 */

namespace PostalCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the classic checkout postal lookup script.
 */
final class Classic_Checkout_Integration {
	/**
	 * Register frontend hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue the classic script only on classic checkout pages.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! $this->is_checkout_page() || is_order_received_page() || $this->has_checkout_block() ) {
			return;
		}

		$script_path = PCA_PLUGIN_DIR . 'assets/js/checkout.js';
		wp_enqueue_script(
			'pca-checkout',
			PCA_PLUGIN_URL . 'assets/js/checkout.js',
			array( 'jquery' ),
			(string) filemtime( $script_path ),
			true
		);

		wp_localize_script(
			'pca-checkout',
			'pcaCheckout',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'pca_lookup_postal_code' ),
			)
		);
	}

	/**
	 * Check whether the assigned checkout page contains the Checkout Block.
	 *
	 * @return bool
	 */
	private function has_checkout_block(): bool {
		$checkout_page = get_post( wc_get_page_id( 'checkout' ) );

		return $checkout_page instanceof \WP_Post && has_block( 'woocommerce/checkout', $checkout_page );
	}

	/**
	 * Check whether the current request is the configured checkout page.
	 *
	 * @return bool
	 */
	private function is_checkout_page(): bool {
		$checkout_page_id = wc_get_page_id( 'checkout' );

		return $checkout_page_id > 0 && is_page( $checkout_page_id );
	}
}
