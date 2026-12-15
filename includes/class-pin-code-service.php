<?php
/**
 * PIN code lookup business logic.
 *
 * @package PinCodeCheckout
 */

namespace PinCodeCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and resolves PIN codes.
 */
final class Pin_Code_Service {
	/**
	 * Repository.
	 *
	 * @var Pin_Code_Repository
	 */
	private Pin_Code_Repository $repository;

	/**
	 * Constructor.
	 *
	 * @param Pin_Code_Repository $repository Repository implementation.
	 */
	public function __construct( Pin_Code_Repository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * Look up a PIN code.
	 *
	 * @param string $pin_code User-provided PIN code.
	 * @return array{pin_code:string,city:string,state:string}|null
	 */
	public function lookup( string $pin_code ): ?array {
		$pin_code = preg_replace( '/\D+/', '', $pin_code );

		if ( ! is_string( $pin_code ) || 6 !== strlen( $pin_code ) ) {
			return null;
		}

		return $this->repository->find_by_pin_code( $pin_code );
	}
}
