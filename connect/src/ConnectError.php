<?php
/**
 * A refusal from the service, or no answer.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

use RuntimeException;

defined( 'ABSPATH' ) || exit;

/**
 * The service's error code, the HTTP status and the reason it gave.
 */
final class ConnectError extends RuntimeException {

	/**
	 * The error code: the service's (`verification_failed`, `rate_limited`, `site_revoked`, …) or the module's
	 * (`config`, `transport`, `bad_response`, `already_connected`).
	 *
	 * @var string
	 */
	public string $error_code;

	/**
	 * The HTTP status, 0 when no answer came.
	 *
	 * @var int
	 */
	public int $http_status;

	/**
	 * Seconds to wait, when the service says.
	 *
	 * @var int|null
	 */
	public ?int $retry_after;

	/**
	 * The service's reason, for a failed verification.
	 *
	 * @var string
	 */
	public string $reason;

	/**
	 * Make one.
	 *
	 * @param string   $message     For the log.
	 * @param string   $error_code  The code.
	 * @param int      $http_status The status.
	 * @param int|null $retry_after Seconds to wait.
	 * @param string   $reason      The reason.
	 */
	public function __construct( string $message, string $error_code, int $http_status = 0, ?int $retry_after = null, string $reason = '' ) {
		parent::__construct( $message );
		$this->error_code  = $error_code;
		$this->http_status = $http_status;
		$this->retry_after = $retry_after;
		$this->reason      = $reason;
	}
}
