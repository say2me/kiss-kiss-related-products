<?php
/**
 * The site's status from the service (`GET /v1/sites/me`), one cache for every Kiss Kiss plugin.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

defined( 'ABSPATH' ) || exit;

/**
 * Cached for an hour, five minutes after a failure; a refusal pauses the connection as the plugins expect.
 */
class Status {

	/** The cache, shared with every plugin that reads the status. */
	public const TRANSIENT = 'vscm_related_service_status';

	/** Seconds a status is kept. */
	public const TTL = HOUR_IN_SECONDS;

	/** Seconds a failure is kept. */
	public const FAILED_TTL = 5 * MINUTE_IN_SECONDS;

	/**
	 * The connection.
	 *
	 * @var Connection
	 */
	private Connection $connection;

	/**
	 * The client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Make one.
	 *
	 * @param Connection|null $connection The connection.
	 * @param Client|null     $client     The client.
	 */
	public function __construct( ?Connection $connection = null, ?Client $client = null ) {
		$this->connection = $connection ?? new Connection();
		$this->client     = $client ?? new Client();
	}

	/**
	 * The status, or null when not connected or the service did not answer.
	 *
	 * @param bool $refresh Ask the service even when a status is cached.
	 * @return array<string, mixed>|null
	 */
	public function get( bool $refresh = false ): ?array {
		$site = $this->connection->site();
		if ( null === $site || ! $this->connection->connected() ) {
			return null;
		}
		$cached = get_transient( self::TRANSIENT );
		if ( ! $refresh && is_array( $cached ) ) {
			return isset( $cached['failed'] ) ? null : $cached;
		}
		try {
			$status = $this->client->me( (string) $site['key'] );
		} catch ( ConnectError $error ) {
			$pauses = array(
				'unauthorized'  => 'refused',
				'site_revoked'  => 'revoked',
				'site_mismatch' => 'copy',
			);
			if ( isset( $pauses[ $error->error_code ] ) ) {
				$this->connection->set_pause( $pauses[ $error->error_code ], null );
			}
			set_transient(
				self::TRANSIENT,
				array(
					'failed' => $error->error_code,
					'status' => $error->http_status,
				),
				self::FAILED_TTL
			);

			return null;
		}
		$pause = $this->connection->pause();
		if ( null !== $pause && 'revoked' === $pause['reason'] ) {
			$this->connection->clear_pause();
		}
		set_transient( self::TRANSIENT, $status, self::TTL );

		return $status;
	}

	/**
	 * One plugin's entitlement and allowance: tier, status, the licence's end, used, limit. The site's one licence
	 * gives every plugin the same tier, status and end; the allowance is each plugin's own.
	 *
	 * @param string $capability The plugin's capability, such as `related` or `search`.
	 * @param bool   $refresh    Ask the service again.
	 * @return array{tier: string, status: string, ends_at: string|null, used: int, limit: int}|null
	 */
	public function part( string $capability, bool $refresh = false ): ?array {
		$status = $this->get( $refresh );
		if ( null === $status ) {
			return null;
		}
		$entitlement = (array) ( $status['entitlements'][ $capability ] ?? array() );
		$quota       = (array) ( $status['quota'][ $capability ] ?? array() );

		return array(
			'tier'    => (string) ( $entitlement['tier'] ?? 'free' ),
			'status'  => (string) ( $entitlement['status'] ?? 'free' ),
			'ends_at' => is_string( $entitlement['ends_at'] ?? null ) ? $entitlement['ends_at'] : null,
			'used'    => (int) ( $quota['used'] ?? 0 ),
			'limit'   => (int) ( $quota['limit'] ?? 0 ),
		);
	}
}
