<?php
/**
 * postal code service tests.
 *
 * @package PostalCodeCheckout
 */

use PostalCodeCheckout\Postal_Code_Repository;
use PostalCodeCheckout\Postal_Code_Service;

/**
 * Tests the postal code lookup behavior against the WordPress database.
 */
final class Postal_Code_Service_Test extends WP_UnitTestCase {
	/**
	 * Service under test.
	 *
	 * @var Postal_Code_Service
	 */
	private Postal_Code_Service $service;

	/**
	 * Set up the lookup table and service.
	 */
	public function set_up(): void {
		parent::set_up();
		Postal_Code_Repository::create_table();
		$this->service = new Postal_Code_Service( new Postal_Code_Repository() );
	}

	/**
	 * A valid PIN returns its city and state.
	 */
	public function test_valid_pin_returns_location(): void {
		$repository = new Postal_Code_Repository();
		$repository->upsert( '110001', 'New Delhi', 'Delhi' );

		$this->assertSame(
			array(
				'pin_code' => '110001',
				'city'     => 'New Delhi',
				'state'    => 'Delhi',
			),
			$this->service->lookup( '110001' )
		);
	}

	/**
	 * Formatting characters are ignored when looking up a PIN.
	 */
	public function test_pin_is_normalized_before_lookup(): void {
		$repository = new Postal_Code_Repository();
		$repository->upsert( '400001', 'Mumbai', 'Maharashtra' );

		$this->assertSame( 'Mumbai', $this->service->lookup( '400 001' )['city'] );
	}

	/**
	 * Invalid PIN lengths do not query for a location.
	 */
	public function test_invalid_pin_returns_null(): void {
		$this->assertNull( $this->service->lookup( '12345' ) );
		$this->assertNull( $this->service->lookup( 'abcdef' ) );
	}

	/**
	 * Unknown but valid PINs return null.
	 */
	public function test_unknown_pin_returns_null(): void {
		$this->assertNull( $this->service->lookup( '999999' ) );
	}
}
