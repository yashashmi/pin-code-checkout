<?php
/**
 * postal code repository tests.
 *
 * @package PostalCodeCheckout
 */

use PostalCodeCheckout\Postal_Code_Repository;

/**
 * Tests country and postal-code persistence.
 */
final class Postal_Code_Repository_Test extends WP_UnitTestCase {
	/**
	 * Repository under test.
	 *
	 * @var Postal_Code_Repository
	 */
	private Postal_Code_Repository $repository;

	/**
	 * Set up tables and repository.
	 */
	public function set_up(): void {
		parent::set_up();
		Postal_Code_Repository::create_tables();
		$this->repository = new Postal_Code_Repository();
		update_option( 'pcc_dataset_ready', true );

		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_countries' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_postal_codes' );
	}

	/**
	 * A country is supported only when it has a country record.
	 */
	public function test_country_support_is_data_driven(): void {
		$this->assertFalse( $this->repository->is_country_supported( 'IN' ) );

		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'pcc_countries',
			array(
				'country_code' => 'IN',
				'country_name' => 'India',
			)
		);

		$this->assertTrue( $this->repository->is_country_supported( 'IN' ) );
	}

	/**
	 * Setup creates both country-aware tables.
	 */
	public function test_create_tables_creates_country_and_postal_tables(): void {
		global $wpdb;

		Postal_Code_Repository::create_tables();

		$countries_table = $wpdb->prefix . 'pcc_countries';
		$postal_table    = $wpdb->prefix . 'pcc_postal_codes';
		$country_columns = $wpdb->get_col( "DESCRIBE {$countries_table}" );
		$postal_columns  = $wpdb->get_col( "DESCRIBE {$postal_table}" );

		$this->assertContains( 'country_code', $country_columns );
		$this->assertContains( 'country_name', $country_columns );
		$this->assertContains( 'country_code', $postal_columns );
		$this->assertContains( 'postal_code', $postal_columns );
	}

	/**
	 * Postal-code lookup is scoped to its country.
	 */
	public function test_find_location_uses_country_and_postal_code(): void {
		global $wpdb;
		$table_name = $wpdb->prefix . 'pcc_postal_codes';
		$wpdb->insert(
			$table_name,
			array(
				'country_code' => 'IN',
				'postal_code'  => '100001',
				'city'         => 'Delhi',
				'state'        => 'DL',
			)
		);
		$wpdb->insert(
			$table_name,
			array(
				'country_code' => 'US',
				'postal_code'  => '100001',
				'city'         => 'New York',
				'state'        => 'NY',
			)
		);

		$this->assertSame(
			array(
				'country_code' => 'US',
				'postal_code'  => '100001',
				'city'         => 'New York',
				'state'        => 'NY',
			),
			$this->repository->find_location( 'US', '100001' )
		);
	}

	/**
	 * An unknown country and postal-code combination returns no location.
	 */
	public function test_find_location_returns_null_when_not_found(): void {
		$this->assertNull( $this->repository->find_location( 'IN', '999999' ) );
	}

	/**
	 * A country and postal-code pair is unique, so the first row remains authoritative.
	 */
	public function test_duplicate_country_postal_code_is_rejected(): void {
		global $wpdb;
		$table_name    = $wpdb->prefix . 'pcc_postal_codes';
		$first_insert = $wpdb->insert(
			$table_name,
			array(
				'country_code' => 'IN',
				'postal_code'  => '100001',
				'city'         => 'Delhi',
				'state'        => 'DL',
			)
		);
		$duplicate_insert = $wpdb->insert(
			$table_name,
			array(
				'country_code' => 'IN',
				'postal_code'  => '100001',
				'city'         => 'Different City',
				'state'        => 'XX',
			)
		);

		$this->assertNotFalse( $first_insert );
		$this->assertFalse( $duplicate_insert );
		$this->assertSame( 'Delhi', $this->repository->find_location( 'IN', '100001' )['city'] );
	}
}
