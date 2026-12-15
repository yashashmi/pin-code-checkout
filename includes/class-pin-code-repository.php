<?php
/**
 * PIN code persistence.
 *
 * @package PinCodeCheckout
 */

namespace PinCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Provides database access for PIN code records.
 */
final class Pin_Code_Repository {
	/**
	 * Current database schema version.
	 */
	public const SCHEMA_VERSION = '1';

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
	 * Constructor.
	 *
	 * @param \wpdb|null $wpdb WordPress database object. Injected for testing.
	 */
	public function __construct( ?\wpdb $wpdb = null ) {
		$database = $wpdb ?? $GLOBALS['wpdb'];
		$this->table_name              = $database->prefix . 'pcc_pin_codes';
		$this->countries_table_name    = $database->prefix . 'pcc_countries';
		$this->postal_codes_table_name = $database->prefix . 'pcc_postal_codes';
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
	 * Find a record by PIN code.
	 *
	 * @param string $pin_code Six-digit PIN code.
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
	 * Insert or update a PIN code record.
	 *
	 * @param string $pin_code PIN code.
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
