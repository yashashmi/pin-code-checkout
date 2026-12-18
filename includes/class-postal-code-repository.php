<?php
/**
 * postal code persistence.
 *
 * @package PostalCodeCheckout
 */

namespace PostalCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Provides database access for postal code records.
 */
final class Postal_Code_Repository {
	/**
	 * Maximum postal rows per SQL insert, keeping SQLite bind counts below 999.
	 */
	private const MAX_POSTAL_ROWS_PER_INSERT = 200;

	/**
	 * Current database schema version.
	 */
	public const SCHEMA_VERSION = '2';

	/**
	 * Database table name.
	 *
	 * @var string
	 */
	private string $table_name;

	/**
	 * Supported countries table name.
	 *
	 * @var string
	 */
	private string $countries_table_name;

	/**
	 * Country-aware postal codes table name.
	 *
	 * @var string
	 */
	private string $postal_codes_table_name;

	/**
	 * Country staging table name.
	 *
	 * @var string
	 */
	private string $countries_staging_table_name;

	/**
	 * Postal-code staging table name.
	 *
	 * @var string
	 */
	private string $postal_codes_staging_table_name;

	/**
	 * Constructor.
	 *
	 * @param \wpdb|null $wpdb WordPress database object. Injected for testing.
	 */
	public function __construct( ?\wpdb $wpdb = null ) {
		$database = $wpdb ?? $GLOBALS['wpdb'];
		$this->table_name              = $database->prefix . 'pcc_pin_codes';
		$this->countries_table_name    = $database->prefix . 'pcc_countries';
		$this->postal_codes_table_name = $database->prefix . 'pcc_postal_codes';
		$this->countries_staging_table_name    = $database->prefix . 'pcc_countries_staging';
		$this->postal_codes_staging_table_name = $database->prefix . 'pcc_postal_codes_staging';
	}

	/**
	 * Create or update all plugin tables.
	 *
	 * The legacy PIN table remains in place while checkout is migrated in a later module.
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		self::create_table();

		$charset_collate = $wpdb->get_charset_collate();
		$countries_table = $wpdb->prefix . 'pcc_countries';
		$postal_table    = $wpdb->prefix . 'pcc_postal_codes';
		$countries_staging_table = $wpdb->prefix . 'pcc_countries_staging';
		$postal_staging_table    = $wpdb->prefix . 'pcc_postal_codes_staging';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(
			"CREATE TABLE {$countries_table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				country_code varchar(2) NOT NULL,
				country_name varchar(191) NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY country_code (country_code)
			) {$charset_collate};"
		);

		dbDelta(
			"CREATE TABLE {$postal_table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				country_code varchar(2) NOT NULL,
				postal_code varchar(32) NOT NULL,
				city varchar(191) NOT NULL,
				state varchar(191) NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY country_postal (country_code, postal_code)
			) {$charset_collate};"
		);

		dbDelta(
			"CREATE TABLE {$countries_staging_table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				country_code varchar(2) NOT NULL,
				country_name varchar(191) NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY country_code (country_code)
			) {$charset_collate};"
		);

		dbDelta(
			"CREATE TABLE {$postal_staging_table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				country_code varchar(2) NOT NULL,
				postal_code varchar(32) NOT NULL,
				city varchar(191) NOT NULL,
				state varchar(191) NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY country_postal (country_code, postal_code)
			) {$charset_collate};"
		);
	}

	/**
	 * Create the lookup table.
	 *
	 * @return void
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'pcc_pin_codes';
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(
			"CREATE TABLE {$table_name} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				pin_code varchar(6) NOT NULL,
				city varchar(191) NOT NULL,
				state varchar(191) NOT NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY pin_code (pin_code),
				KEY state (state),
				KEY city (city)
			) {$charset_collate};"
		);
	}

	/**
	 * Find a record by postal code.
	 *
	 * @param string $pin_code Six-digit postal code.
	 * @return array{pin_code:string,city:string,state:string}|null
	 */
	public function find_by_pin_code( string $pin_code ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT pin_code, city, state FROM {$this->table_name} WHERE pin_code = %s LIMIT 1",
				$pin_code
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Check whether a country is present in the bundled country dataset.
	 *
	 * @param string $country_code Two-character country code.
	 * @return bool
	 */
	public function is_country_supported( string $country_code ): bool {
		if ( ! $this->is_dataset_ready() ) {
			return false;
		}

		global $wpdb;

		$country = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT country_code FROM {$this->countries_table_name} WHERE country_code = %s LIMIT 1",
				$country_code
			)
		);

		return is_string( $country ) && '' !== $country;
	}

	/**
	 * Find a location using both country and postal code.
	 *
	 * @param string $country_code Two-character country code.
	 * @param string $postal_code Postal code, preserved as text.
	 * @return array{country_code:string,postal_code:string,city:string,state:string}|null
	 */
	public function find_location( string $country_code, string $postal_code ): ?array {
		if ( ! $this->is_dataset_ready() ) {
			return null;
		}

		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT country_code, postal_code, city, state FROM {$this->postal_codes_table_name} WHERE country_code = %s AND postal_code = %s LIMIT 1",
				$country_code,
				$postal_code
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Check whether a complete bundled dataset is available to lookups.
	 *
	 * @return bool
	 */
	public function is_dataset_ready(): bool {
		return (bool) get_option( 'pcc_dataset_ready', false );
	}

	/**
	 * Make country-aware lookups unavailable while a rebuild is in progress.
	 *
	 * @return void
	 */
	public function mark_dataset_unavailable(): void {
		update_option( 'pcc_dataset_ready', false );
	}

	/**
	 * Clear the staging tables before a fresh import.
	 *
	 * @return bool
	 */
	public function clear_staging_tables(): bool {
		global $wpdb;
		$countries_result = $wpdb->query( "DELETE FROM {$this->countries_staging_table_name}" );
		$postal_result    = $wpdb->query( "DELETE FROM {$this->postal_codes_staging_table_name}" );

		return false !== $countries_result && false !== $postal_result;
	}

	/**
	 * Insert one country into the staging table.
	 *
	 * @param string $country_code Country code.
	 * @param string $country_name Country name.
	 * @return bool
	 */
	public function insert_staging_country( string $country_code, string $country_name ): bool {
		global $wpdb;
		$result = $wpdb->insert(
			$this->countries_staging_table_name,
			array(
				'country_code' => $country_code,
				'country_name' => $country_name,
			),
			array( '%s', '%s' )
		);

		return false !== $result;
	}

	/**
	 * Insert a batch of postal rows, preserving the first duplicate row.
	 *
	 * @param array<int, array{country_code:string,postal_code:string,city:string,state:string}> $rows Postal rows.
	 * @return bool
	 */
	public function insert_staging_postal_codes( array $rows ): bool {
		global $wpdb;
		if ( ! $rows ) {
			return true;
		}

		// Keep the query in WordPress's MySQL dialect; Studio's SQLite adapter translates it.
		$insert_keyword = 'INSERT IGNORE';
		foreach ( array_chunk( $rows, self::MAX_POSTAL_ROWS_PER_INSERT ) as $insert_rows ) {
			$placeholders = array_fill( 0, count( $insert_rows ), '(%s, %s, %s, %s)' );
			$values       = array();
			foreach ( $insert_rows as $row ) {
				$values[] = $row['country_code'];
				$values[] = $row['postal_code'];
				$values[] = $row['city'];
				$values[] = $row['state'];
			}

			$query = $wpdb->prepare(
				"{$insert_keyword} INTO {$this->postal_codes_staging_table_name} (country_code, postal_code, city, state) VALUES " . implode( ', ', $placeholders ),
				$values
			);

			if ( false === $wpdb->query( $query ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Replace active data from the validated staging tables.
	 *
	 * Dataset lookups remain unavailable until both table copies complete.
	 *
	 * @return bool
	 */
	public function activate_staged_dataset(): bool {
		global $wpdb;
		$this->mark_dataset_unavailable();

		$countries_deleted = $wpdb->query( "DELETE FROM {$this->countries_table_name}" );
		$postal_deleted    = $wpdb->query( "DELETE FROM {$this->postal_codes_table_name}" );
		if ( false === $countries_deleted || false === $postal_deleted ) {
			return false;
		}

		$countries_copied = $wpdb->query(
			"INSERT INTO {$this->countries_table_name} (country_code, country_name)
			SELECT country_code, country_name FROM {$this->countries_staging_table_name}"
		);
		$postal_copied = $wpdb->query(
			"INSERT INTO {$this->postal_codes_table_name} (country_code, postal_code, city, state)
			SELECT country_code, postal_code, city, state FROM {$this->postal_codes_staging_table_name}"
		);

		if ( false === $countries_copied || false === $postal_copied ) {
			return false;
		}

		update_option( 'pcc_dataset_ready', true );
		return true;
	}

	/**
	 * Insert or update a postal code record.
	 *
	 * @param string $pin_code postal code.
	 * @param string $city City name.
	 * @param string $state State name.
	 * @return bool
	 */
	public function upsert( string $pin_code, string $city, string $state ): bool {
		global $wpdb;

		$now = current_time( 'mysql', true );
		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$this->table_name} (pin_code, city, state, created_at, updated_at)
				VALUES (%s, %s, %s, %s, %s)
				ON DUPLICATE KEY UPDATE city = VALUES(city), state = VALUES(state), updated_at = VALUES(updated_at)",
				$pin_code,
				$city,
				$state,
				$now,
				$now
			)
		);

		return false !== $result;
	}
}
