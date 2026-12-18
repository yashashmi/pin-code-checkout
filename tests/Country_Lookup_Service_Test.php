<?php
/**
 * Country-aware lookup service tests.
 *
 * @package PostalCodeCheckout
 */

use PostalCodeCheckout\Postal_Code_Repository;
use PostalCodeCheckout\Postal_Code_Service;

/**
 * Tests country-scoped postal lookups.
 */
final class Country_Lookup_Service_Test extends WP_UnitTestCase {
	/**
	 * Service under test.
	 *
	 * @var Postal_Code_Service
	 */
	private Postal_Code_Service $service;

	/**
	 * Prepare clean country-aware tables and a ready dataset.
	 */
	public function set_up(): void {
		parent::set_up();
		Postal_Code_Repository::create_tables();
		$this->service = new Postal_Code_Service( new Postal_Code_Repository() );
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
	}

	/**
	 * A supported country and matching postal code return the location.
	 */
	public function test_lookup_returns_location_for_supported_country(): void {
		$this->assertSame(
			array(
				'country_code' => 'IN',
				'postal_code'  => '001234',
				'city'         => 'Example City',
				'state'        => 'AS',
			),
			$this->service->lookup_location( 'IN', '001234' )
		);
	}

	/**
	 * Country code casing and surrounding whitespace are normalized.
	 */
	public function test_lookup_normalizes_country_code(): void {
		$this->assertSame( 'Example City', $this->service->lookup_location( ' in ', '001234 ' )['city'] );
	}

	/**
	 * A source state name is converted to WooCommerce's state code.
	 */
	public function test_lookup_maps_state_name_to_woocommerce_code(): void {
		global $wpdb;
		add_filter(
			'pca_woocommerce_states',
			static function ( array $states, string $country_code ): array {
				return 'IN' === $country_code ? array( 'AS' => 'Assam' ) : $states;
			},
			10,
			2
		);
		$wpdb->insert(
			$wpdb->prefix . 'pcc_postal_codes',
			array(
				'country_code' => 'IN',
				'postal_code'  => '001235',
				'city'         => 'Example City',
				'state'        => 'Assam',
			)
		);

		$this->assertSame( 'AS', $this->service->lookup_location( 'IN', '001235' )['state'] );
		remove_all_filters( 'pca_woocommerce_states' );
	}

	/**
	 * Postal-code formatting is preserved for countries with alphanumeric codes.
	 */
	public function test_lookup_preserves_country_specific_postal_formatting(): void {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'pcc_countries',
			array(
				'country_code' => 'CA',
				'country_name' => 'Canada',
			)
		);
		$wpdb->insert(
			$wpdb->prefix . 'pcc_postal_codes',
			array(
				'country_code' => 'CA',
				'postal_code'  => 'A1A 1A1',
				'city'         => 'Example Town',
				'state'        => 'ON',
			)
		);

		$this->assertSame( 'Example Town', $this->service->lookup_location( 'CA', 'A1A 1A1' )['city'] );
	}

	/**
	 * Unsupported countries and unknown postal codes have no location.
	 */
	public function test_lookup_returns_null_for_unsupported_or_unknown_location(): void {
		$this->assertNull( $this->service->lookup_location( 'US', '001234' ) );
		$this->assertNull( $this->service->lookup_location( 'IN', '999999' ) );
	}

	/**
	 * Invalid country codes and empty postal codes are rejected.
	 */
	public function test_lookup_rejects_invalid_inputs(): void {
		$this->assertNull( $this->service->lookup_location( 'IND', '001234' ) );
		$this->assertNull( $this->service->lookup_location( 'IN', '' ) );
	}
}
