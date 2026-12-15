<?php
/**
 * WooCommerce checkout integration.
 *
 * @package PinCodeCheckout
 */

namespace PinCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Registers checkout assets and the lookup endpoint.
 */
final class Checkout_Controller {
	/**
	 * Lookup service.
	 *
	 * @var Pin_Code_Service
	 */
	private Pin_Code_Service $service;

	/**
	 * Constructor.
	 *
	 * @param Pin_Code_Service $service Lookup service.
	 */
	public function __construct( Pin_Code_Service $service ) {
		$this->service = $service;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_pcc_lookup_pin_code', array( $this, 'lookup_pin_code' ) );
		add_action( 'wp_ajax_nopriv_pcc_lookup_pin_code', array( $this, 'lookup_pin_code' ) );
	}

	/**
	 * Enqueue the checkout script only on checkout pages.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
			return;
		}

		wp_enqueue_script(
			'pcc-checkout',
			PCC_PLUGIN_URL . 'assets/js/checkout.js',
			array( 'jquery' ),
			PCC_VERSION,
			true
		);

		wp_localize_script(
			'pcc-checkout',
			'pccCheckout',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( 'pcc_lookup_pin_code' ),
			)
		);
	}

	/**
	 * Handle a PIN code lookup request.
	 *
	 * @return void
	 */
	public function lookup_pin_code(): void {
		check_ajax_referer( 'pcc_lookup_pin_code', 'nonce' );

		$pin_code = isset( $_POST['pin_code'] ) ? sanitize_text_field( wp_unslash( $_POST['pin_code'] ) ) : '';
		$result   = $this->service->lookup( $pin_code );

		if ( null === $result ) {
			wp_send_json_error(
				array( 'message' => __( 'No city and state found for this PIN code.', 'pin-code-checkout' ) ),
				6 !== strlen( preg_replace( '/\D+/', '', $pin_code ) ) ? 400 : 404
			);
		}

		$state_code = '';
		if ( function_exists( 'WC' ) && WC()->countries ) {
			$states = WC()->countries->get_states( 'IN' );
			foreach ( $states as $code => $name ) {
				if ( strtolower( $name ) === strtolower( $result['state'] ) ) {
					$state_code = $code;
					break;
				}
			}
		}

		$result['state_code'] = $state_code;
		wp_send_json_success( $result );
	}
}
