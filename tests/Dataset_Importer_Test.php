<?php
/**
 * Bundled dataset importer tests.
 *
 * @package PostalCodeCheckout
 */

use PostalCodeCheckout\Dataset_Importer;
use PostalCodeCheckout\Postal_Code_Repository;

/**
 * Tests importing bundled country and postal-code CSV files.
 */
final class Dataset_Importer_Test extends WP_UnitTestCase {
	/**
	 * Temporary dataset directory.
	 *
	 * @var string
	 */
	private string $data_dir;

	/**
	 * Repository under test.
	 *
	 * @var Postal_Code_Repository
	 */
	private Postal_Code_Repository $repository;

	/**
	 * Prepare empty dataset tables and temporary CSV files.
	 */
	public function set_up(): void {
		parent::set_up();
		Postal_Code_Repository::create_tables();
		$this->repository = new Postal_Code_Repository();
		$this->data_dir   = sys_get_temp_dir() . '/pca-dataset-' . wp_generate_uuid4();
		wp_mkdir_p( $this->data_dir . '/postal-codes' );
		update_option( 'pcc_dataset_version', '' );
		update_option( 'pcc_dataset_ready', false );
	}

	/**
	 * Remove temporary files and reset the dataset tables.
	 */
	public function tear_down(): void {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_countries' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_postal_codes' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_countries_staging' );
		$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pcc_postal_codes_staging' );
		$this->remove_directory( $this->data_dir );
		parent::tear_down();
	}

	/**
	 * A valid dataset populates the country and country-scoped postal tables.
	 */
	public function test_import_loads_country_and_postal_rows(): void {
		$this->write_dataset(
			"country_code,country_name\nIN,India\n",
			"pin_code,city,state\n001234,Example City,AS\n"
		);

		$importer = new Dataset_Importer( $this->repository, $this->data_dir, 'test-1', 1 );

		$this->assertTrue( $importer->import() );
		$this->assertTrue( $this->repository->is_country_supported( 'IN' ) );
		$this->assertSame(
			array(
				'country_code' => 'IN',
				'postal_code'  => '001234',
				'city'         => 'Example City',
				'state'        => 'AS',
			),
			$this->repository->find_location( 'IN', '001234' )
		);
		$this->assertSame( 'test-1', get_option( 'pcc_dataset_version' ) );
	}

	/**
	 * The bundled India dataset imports as a complete country-aware dataset.
	 */
	public function test_imports_bundled_india_dataset(): void {
		global $wpdb;
		$importer = new Dataset_Importer(
			$this->repository,
			dirname( __DIR__ ) . '/data',
			PCA_DATASET_VERSION
		);

		$this->assertTrue( $importer->import() );
		$this->assertTrue( $this->repository->is_country_supported( 'IN' ) );
		$this->assertSame( 18688, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}pcc_postal_codes" ) );
		$this->assertSame( 'Jorhat', $this->repository->find_location( 'IN', '785101' )['city'] );
	}

	/**
	 * The first row for a duplicate country and postal code remains authoritative.
	 */
	public function test_import_keeps_first_duplicate_row(): void {
		$this->write_dataset(
			"country_code,country_name\nIN,India\n",
			"pin_code,city,state\n123456,First City,AS\n123456,Second City,KA\n"
		);
		$importer = new Dataset_Importer( $this->repository, $this->data_dir, 'test-1', 1 );

		$this->assertTrue( $importer->import() );
		$this->assertSame( 'First City', $this->repository->find_location( 'IN', '123456' )['city'] );
	}

	/**
	 * A dataset-version change replaces records omitted from the new source.
	 */
	public function test_new_version_replaces_the_previous_dataset(): void {
		$this->write_dataset(
			"country_code,country_name\nIN,India\n",
			"pin_code,city,state\n111111,Old City,AS\n"
		);
		$first_importer = new Dataset_Importer( $this->repository, $this->data_dir, 'test-1', 1 );
		$this->assertTrue( $first_importer->import() );

		$this->write_dataset(
			"country_code,country_name\nIN,India\n",
			"pin_code,city,state\n222222,New City,KA\n"
		);
		$second_importer = new Dataset_Importer( $this->repository, $this->data_dir, 'test-2', 1 );
		$this->assertTrue( $second_importer->import() );

		$this->assertNull( $this->repository->find_location( 'IN', '111111' ) );
		$this->assertSame( 'New City', $this->repository->find_location( 'IN', '222222' )['city'] );
	}

	/**
	 * Invalid postal rows are skipped while valid rows are imported.
	 */
	public function test_malformed_row_does_not_replace_active_dataset(): void {
		global $wpdb;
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
				'postal_code'  => '111111',
				'city'         => 'Existing City',
				'state'        => 'AS',
			)
		);
		update_option( 'pcc_dataset_version', 'old-version' );
		update_option( 'pcc_dataset_ready', true );
		$this->write_dataset(
			"country_code,country_name\nIN,India\n",
			"pin_code,city,state\n123456,Valid City,AS\n123457,,AS\n"
		);
		$importer = new Dataset_Importer( $this->repository, $this->data_dir, 'new-version', 1 );

		$this->assertTrue( $importer->import() );
		$this->assertNull( $this->repository->find_location( 'IN', '111111' ) );
		$this->assertSame( 'Valid City', $this->repository->find_location( 'IN', '123456' )['city'] );
		$this->assertSame( 'new-version', get_option( 'pcc_dataset_version' ) );
		$this->assertTrue( $this->repository->is_dataset_ready() );
	}

	/**
	 * Importing an unchanged dataset version does not rebuild existing records.
	 */
	public function test_matching_version_skips_import(): void {
		$this->write_dataset( "country_code,country_name\nIN,India\n", "pin_code,city,state\n" );
		update_option( 'pcc_dataset_version', 'test-1' );
		update_option( 'pcc_dataset_ready', true );
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'pcc_countries',
			array(
				'country_code' => 'US',
				'country_name' => 'United States',
			)
		);
		$importer = new Dataset_Importer( $this->repository, $this->data_dir, 'test-1', 1 );

		$this->assertTrue( $importer->import() );
		$this->assertTrue( $this->repository->is_country_supported( 'US' ) );
	}

	/**
	 * Write both CSV files into the temporary dataset directory.
	 *
	 * @param string $countries_csv Country registry CSV.
	 * @param string $postal_csv    Postal-code CSV.
	 * @return void
	 */
	private function write_dataset( string $countries_csv, string $postal_csv ): void {
		file_put_contents( $this->data_dir . '/countries.csv', $countries_csv );
		file_put_contents( $this->data_dir . '/postal-codes/IN.csv', $postal_csv );
	}

	/**
	 * Recursively remove a temporary test directory.
	 *
	 * @param string $directory Directory to remove.
	 * @return void
	 */
	private function remove_directory( string $directory ): void {
		if ( ! is_dir( $directory ) ) {
			return;
		}

		foreach ( scandir( $directory ) as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}

			$path = $directory . '/' . $entry;
			if ( is_dir( $path ) ) {
				$this->remove_directory( $path );
			} else {
				unlink( $path );
			}
		}

		rmdir( $directory );
	}
}
