<?php
/**
 * Imports the bundled country and postal-code dataset.
 *
 * @package PostalCodeCheckout
 */

namespace PostalCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Loads bundled CSV files into the database in bounded batches.
 */
final class Dataset_Importer {
	/**
	 * Repository used for staging and activation.
	 *
	 * @var Postal_Code_Repository
	 */
	private Postal_Code_Repository $repository;

	/**
	 * Directory containing the countries.csv and postal-codes directory.
	 *
	 * @var string
	 */
	private string $data_directory;

	/**
	 * Version of the bundled postal dataset.
	 *
	 * @var string
	 */
	private string $dataset_version;

	/**
	 * Maximum postal rows held in memory before writing.
	 *
	 * @var int
	 */
	private int $batch_size;

	/**
	 * Constructor.
	 *
	 * @param Postal_Code_Repository $repository     Dataset repository.
	 * @param string              $data_directory Dataset directory.
	 * @param string              $dataset_version Bundled dataset version.
	 * @param int                 $batch_size     Maximum rows per write batch.
	 */
	public function __construct( Postal_Code_Repository $repository, string $data_directory, string $dataset_version, int $batch_size = 500 ) {
		$this->repository     = $repository;
		$this->data_directory = untrailingslashit( $data_directory );
		$this->dataset_version = $dataset_version;
		$this->batch_size      = max( 1, $batch_size );
	}

	/**
	 * Import the bundled dataset unless this version is already active.
	 *
	 * @return bool Whether the requested dataset is active.
	 */
	public function import(): bool {
		if ( $this->dataset_version === get_option( 'pcc_dataset_version' ) && $this->repository->is_dataset_ready() ) {
			return true;
		}

		$this->repository->mark_dataset_unavailable();

		if ( ! $this->repository->clear_staging_tables() ) {
			return false;
		}

		$countries = $this->read_countries();
		if ( false === $countries || ! $this->import_countries( $countries ) ) {
			return false;
		}

		foreach ( array_keys( $countries ) as $country_code ) {
			$file = $this->data_directory . '/postal-codes/' . $country_code . '.csv';
			if ( ! $this->import_postal_file( $file, $country_code ) ) {
				return false;
			}
		}

		if ( ! $this->repository->activate_staged_dataset() ) {
			return false;
		}

		update_option( 'pcc_dataset_version', $this->dataset_version );
		return true;
	}

	/**
	 * Read and validate the country registry.
	 *
	 * @return array<string, string>|false Map of country code to country name.
	 */
	private function read_countries() {
		$file = $this->data_directory . '/countries.csv';
		$rows = $this->open_csv( $file, array( 'country_code', 'country_name' ) );
		if ( false === $rows ) {
			return false;
		}

		$countries = array();
		while ( false !== ( $row = fgetcsv( $rows ) ) ) {
			if ( array( null ) === $row ) {
				continue;
			}

			if ( 2 !== count( $row ) ) {
				fclose( $rows );
				return false;
			}

			$country_code = strtoupper( trim( (string) $row[0] ) );
			$country_name = sanitize_text_field( trim( (string) $row[1] ) );
			if ( ! preg_match( '/^[A-Z]{2}$/', $country_code ) || '' === $country_name || isset( $countries[ $country_code ] ) ) {
				fclose( $rows );
				return false;
			}

			$countries[ $country_code ] = $country_name;
		}

		fclose( $rows );
		return $countries ? $countries : false;
	}

	/**
	 * Insert country records into staging.
	 *
	 * @param array<string, string> $countries Country map.
	 * @return bool
	 */
	private function import_countries( array $countries ): bool {
		foreach ( $countries as $country_code => $country_name ) {
			if ( ! $this->repository->insert_staging_country( $country_code, $country_name ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Validate one country's CSV and insert its rows in bounded batches.
	 *
	 * @param string $file         CSV path.
	 * @param string $country_code Country code supplied by the registry.
	 * @return bool
	 */
	private function import_postal_file( string $file, string $country_code ): bool {
		$handle = $this->open_csv( $file, array( 'pin_code', 'city', 'state' ) );
		if ( false === $handle ) {
			return false;
		}

		$batch     = array();
		$row_count = 0;
		while ( false !== ( $row = fgetcsv( $handle ) ) ) {
			if ( array( null ) === $row ) {
				continue;
			}

			if ( 3 !== count( $row ) ) {
				continue;
			}

			$postal_code = trim( (string) $row[0] );
			$city         = sanitize_text_field( trim( (string) $row[1] ) );
			$state        = sanitize_text_field( trim( (string) $row[2] ) );
			if ( '' === $postal_code || strlen( $postal_code ) > 32 || '' === $city || '' === $state ) {
				continue;
			}

			$batch[] = array(
				'country_code' => $country_code,
				'postal_code'  => $postal_code,
				'city'         => $city,
				'state'        => $state,
			);
			++$row_count;

			if ( count( $batch ) >= $this->batch_size ) {
				if ( ! $this->repository->insert_staging_postal_codes( $batch ) ) {
					fclose( $handle );
					return false;
				}
				$batch = array();
			}
		}

		fclose( $handle );

		if ( $batch && ! $this->repository->insert_staging_postal_codes( $batch ) ) {
			return false;
		}

		return $row_count > 0;
	}

	/**
	 * Open a CSV and verify its exact header.
	 *
	 * @param string        $file           CSV path.
	 * @param array<string> $expected_header Expected column names.
	 * @return resource|false
	 */
	private function open_csv( string $file, array $expected_header ) {
		if ( ! is_readable( $file ) ) {
			return false;
		}

		$handle = fopen( $file, 'rb' );
		if ( false === $handle ) {
			return false;
		}

		$header = fgetcsv( $handle );
		if ( ! is_array( $header ) ) {
			fclose( $handle );
			return false;
		}

		$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
		$header    = array_map( 'trim', $header );
		if ( $expected_header !== $header ) {
			fclose( $handle );
			return false;
		}

		return $handle;
	}
}
