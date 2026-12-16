<?php
/**
 * Checkout lookup endpoint tests.
 *
 * @package PinCodeCheckout
 */

use PinCodeCheckout\Checkout_Controller;
use PinCodeCheckout\Pin_Code_Repository;
use PinCodeCheckout\Pin_Code_Service;

/**
 * Tests the country-aware checkout AJAX response.
 */
final class Checkout_Controller_Test extends WP_Ajax_UnitTestCase {
	/**
	 * Prepare a location and register the AJAX endpoint.
	 */
	public function set_up(): void {
		parent::set_up();
		Pin_Code_Repository::create_tables();
		update_option( 'pcc_dataset_ready', true );

		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_countries' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_postal_codes' );
		$wpdb->insert(
			$wpdb->prefix . 'pcc_countries',
			array(
				'country_code' => 'IN',
				'country_name' => 'India',
			)
		);
		$wpdb->insert(
			$wpdb->prefix . 'pcc_postal_codes',
			array(
				'country_code' => 'IN',
				'postal_code'  => '001234',
				'city'         => 'Example City',
				'state'        => 'AS',
			)
		);

		$controller = new Checkout_Controller( new Pin_Code_Service( new Pin_Code_Repository() ) );
		$controller->register();
	}

	/**
	 * A valid request returns the country-aware location data.
	 */
	public function test_ajax_returns_matching_location(): void {
		$_POST = array(
			'nonce'        => wp_create_nonce( 'pcc_lookup_postal_code' ),
			'country_code' => 'IN',
			'postal_code'  => '001234',
		);

		try {
			$this->_handleAjax( 'pcc_lookup_postal_code' );
		} catch ( WPAjaxDieContinueException $exception ) {
			// Expected: wp_send_json_success() terminates the AJAX request.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertTrue( $response['success'] );
		$this->assertSame( 'Example City', $response['data']['location']['city'] );
		$this->assertSame( 'AS', $response['data']['location']['state'] );
	}

	/**
	 * A missing location returns no result without an error response.
	 */
	public function test_ajax_silently_returns_null_for_missing_location(): void {
		$_POST = array(
			'nonce'        => wp_create_nonce( 'pcc_lookup_postal_code' ),
			'country_code' => 'US',
			'postal_code'  => '001234',
		);

		try {
			$this->_handleAjax( 'pcc_lookup_postal_code' );
		} catch ( WPAjaxDieContinueException $exception ) {
			// Expected: wp_send_json_success() terminates the AJAX request.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertTrue( $response['success'] );
		$this->assertNull( $response['data']['location'] );
	}
}
