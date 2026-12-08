<?php
/**
 * The one-time value the service fetches back to prove the shop answers at its address (C-059), kept by the shared
 * Connect module; this class is its face in this plugin, with the same names.
 *
 * @package Vscm\WooRelatedProducts
 */

declare(strict_types = 1);

namespace Vscm\WooRelatedProducts\Identity;

use Vscm\KissKissConnect\Challenge as Shared;

defined( 'ABSPATH' ) || exit;

/**
 * Issued at connect, valid ten minutes, cleared after.
 */
class Challenge {

	public const OPTION = 'vscm_aiai_challenge';

	public const TTL = 600;

	/**
	 * The shared challenge.
	 *
	 * @var Shared
	 */
	private Shared $shared;

	/**
	 * Make one.
	 *
	 * @param callable|null $now The clock; `time` when null.
	 */
	public function __construct( ?callable $now = null ) {
		$this->shared = new Shared( $now );
	}

	/**
	 * Issue a new value.
	 *
	 * @return string
	 */
	public function issue(): string {
		return $this->shared->issue();
	}

	/**
	 * Whether a value is the one issued, within its ten minutes.
	 *
	 * @param string $value The value.
	 * @return bool
	 */
	public function matches( string $value ): bool {
		return $this->shared->matches( $value );
	}

	/**
	 * Forget it.
	 *
	 * @return void
	 */
	public function clear(): void {
		$this->shared->clear();
	}
}
