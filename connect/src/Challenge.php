<?php
/**
 * The one-time value the service fetches back to prove the site answers at its address.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

defined( 'ABSPATH' ) || exit;

/**
 * Issued at connect, valid ten minutes, cleared after.
 */
class Challenge {

	public const OPTION = 'vscm_aiai_challenge';

	public const TTL = 600;

	/**
	 * The clock.
	 *
	 * @var callable
	 */
	private $now;

	/**
	 * Make one.
	 *
	 * @param callable|null $now The clock; `time` when null.
	 */
	public function __construct( ?callable $now = null ) {
		$this->now = $now ?? 'time';
	}

	/**
	 * Issue a new value.
	 *
	 * @return string
	 */
	public function issue(): string {
		$value = wp_generate_password( 32, false, false );
		update_option(
			self::OPTION,
			array(
				'value'     => $value,
				'issued_at' => ( $this->now )(),
			),
			false
		);

		return $value;
	}

	/**
	 * Whether a value is the one issued, within its ten minutes.
	 *
	 * @param string $value The value.
	 * @return bool
	 */
	public function matches( string $value ): bool {
		$stored = get_option( self::OPTION );
		if ( ! is_array( $stored ) || ! isset( $stored['value'], $stored['issued_at'] ) || '' === $value ) {
			return false;
		}

		return ( $this->now )() - (int) $stored['issued_at'] < self::TTL && hash_equals( (string) $stored['value'], $value );
	}

	/**
	 * Forget it.
	 *
	 * @return void
	 */
	public function clear(): void {
		delete_option( self::OPTION );
	}
}
