<?php
/**
 * WooCommerce Checkout Block integration.
 *
 * @package PostalCodeCheckout
 */

namespace PostalCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the Checkout Block postal lookup script.
 */
final class Block_Checkout_Integration {
	/**
	 * Register frontend hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
	}

	/**
	 * Enqueue the Blocks integration only when its store is available.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! $this->is_checkout_page() || is_order_received_page() || ! $this->has_checkout_block() ) {
			return;
		}

		if ( ! wp_script_is( 'wc-blocks-data-store', 'registered' ) ) {
			return;
		}

		$script_path = PCA_PLUGIN_DIR . 'assets/js/checkout-blocks.js';
		wp_enqueue_script(
			'pca-checkout-blocks',
			PCA_PLUGIN_URL . 'assets/js/checkout-blocks.js',
			array( 'wp-data', 'wc-blocks-data-store' ),
			(string) filemtime( $script_path ),
			true
		);

		wp_localize_script(
			'pca-checkout-blocks',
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
		$current_page     = get_post( get_queried_object_id() );

		return ( function_exists( 'is_checkout' ) && is_checkout() ) ||
			( $checkout_page_id > 0 && is_page( $checkout_page_id ) ) ||
			( $current_page instanceof \WP_Post && has_block( 'woocommerce/checkout', $current_page ) );
	}
}
