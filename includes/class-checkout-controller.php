<?php
/**
 * WooCommerce checkout integration.
 *
 * @package PostalCodeCheckout
 */

namespace PostalCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the shared country-aware lookup endpoint.
 */
final class Checkout_Controller {
	/**
	 * Lookup service.
	 *
	 * @var Postal_Code_Service
	 */
	private Postal_Code_Service $service;

	/**
	 * Constructor.
	 *
	 * @param Postal_Code_Service $service Lookup service.
	 */
	public function __construct( Postal_Code_Service $service ) {
		$this->service = $service;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_ajax_pca_lookup_postal_code', array( $this, 'lookup_postal_code' ) );
		add_action( 'wp_ajax_nopriv_pca_lookup_postal_code', array( $this, 'lookup_postal_code' ) );
	}

	/**
	 * Handle a country-aware postal-code lookup request.
	 *
	 * @return void
	 */
	public function lookup_postal_code(): void {
		check_ajax_referer( 'pca_lookup_postal_code', 'nonce' );

		$country_code = isset( $_POST['country_code'] ) && is_string( $_POST['country_code'] )
			? sanitize_text_field( wp_unslash( $_POST['country_code'] ) )
			: '';
		$postal_code = isset( $_POST['postal_code'] ) && is_string( $_POST['postal_code'] )
			? sanitize_text_field( wp_unslash( $_POST['postal_code'] ) )
			: '';

		wp_send_json_success(
			array(
				'location' => $this->service->lookup_location( $country_code, $postal_code ),
			)
		);
	}
}
