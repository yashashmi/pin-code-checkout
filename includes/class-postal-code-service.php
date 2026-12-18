<?php
/**
 * postal code lookup business logic.
 *
 * @package PostalCodeCheckout
 */

namespace PostalCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and resolves postal codes.
 */
final class Postal_Code_Service {
	/**
	 * Repository.
	 *
	 * @var Postal_Code_Repository
	 */
	private Postal_Code_Repository $repository;

	/**
	 * Constructor.
	 *
	 * @param Postal_Code_Repository $repository Repository implementation.
	 */
	public function __construct( Postal_Code_Repository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * Look up a postal code.
	 *
	 * @param string $pin_code User-provided postal code.
	 * @return array{pin_code:string,city:string,state:string}|null
	 */
	public function lookup( string $pin_code ): ?array {
		$pin_code = preg_replace( '/\D+/', '', $pin_code );

		if ( ! is_string( $pin_code ) || 6 !== strlen( $pin_code ) ) {
			return null;
		}

		return $this->repository->find_by_pin_code( $pin_code );
	}

	/**
	 * Look up a postal code within a supported country.
	 *
	 * Postal codes remain text so country-specific formatting and leading
	 * zeroes are preserved.
	 *
	 * @param string $country_code Country code.
	 * @param string $postal_code  User-provided postal code.
	 * @return array{country_code:string,postal_code:string,city:string,state:string}|null
	 */
	public function lookup_location( string $country_code, string $postal_code ): ?array {
		$country_code = strtoupper( trim( $country_code ) );
		$postal_code  = trim( $postal_code );

		if ( ! preg_match( '/^[A-Z]{2}$/', $country_code ) || '' === $postal_code || strlen( $postal_code ) > 32 ) {
			return null;
		}

		if ( ! $this->repository->is_country_supported( $country_code ) ) {
			return null;
		}

		$location = $this->repository->find_location( $country_code, $postal_code );
		if ( null === $location ) {
			return null;
		}

		$location['state'] = $this->map_state_to_woocommerce_code( $country_code, $location['state'] );

		return $location;
	}

	/**
	 * Convert a source state name to the code expected by WooCommerce.
	 *
	 * @param string $country_code Country code.
	 * @param string $state        Source state value.
	 * @return string WooCommerce state code, or an empty value when a configured
	 *                state list does not contain the source value.
	 */
	private function map_state_to_woocommerce_code( string $country_code, string $state ): string {
		$states = array();
		$woocommerce = function_exists( 'WC' ) ? WC() : null;

		if ( $woocommerce && isset( $woocommerce->countries ) && $woocommerce->countries ) {
			$states = $woocommerce->countries->get_states( $country_code );
		}

		$states = apply_filters( 'pca_woocommerce_states', $states, $country_code );

		if ( ! is_array( $states ) || empty( $states ) ) {
			return $state;
		}

		foreach ( $states as $code => $name ) {
			if ( 0 === strcasecmp( trim( (string) $code ), trim( $state ) ) ) {
				return (string) $code;
			}
		}

		foreach ( $states as $code => $name ) {
			if ( 0 === strcasecmp( trim( (string) $name ), trim( $state ) ) ) {
				return (string) $code;
			}
		}

		return '';
	}
}
