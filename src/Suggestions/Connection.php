<?php
/**
 * The site's connection to the suggestion service: the stored site, the copy check and the pause (C-063 R2–R5, R10),
 * kept by the shared Connect module; this class is its face in this plugin, with the same names and constants.
 *
 * @package Vscm\WooRelatedProducts
 */

declare(strict_types = 1);

namespace Vscm\WooRelatedProducts\Suggestions;

use Vscm\KissKissConnect\ConnectError;
use Vscm\KissKissConnect\Connection as Shared;

defined( 'ABSPATH' ) || exit;

/**
 * One place answers "may the plugin call the service now, with which key, and if not, why".
 */
final class Connection {

	/**
	 * The stored site: site_id, key, home, environment, consent_version, connected_at; and, under `pause`, why the
	 * service is not called now and until when ({reason, until, home?}). One option for every plugin of the family.
	 */
	public const SITE_OPTION = 'vscm_related_service_site';

	/**
	 * The version of the consent text the merchant agrees to by connecting here (R8.3).
	 */
	public const CONSENT_VERSION = '1';

	/**
	 * Reasons a pause carries.
	 */
	public const PAUSE_REASONS = array( 'quota', 'busy', 'down', 'refused', 'revoked', 'copy' );

	/**
	 * This plugin's slug, as the service knows it.
	 */
	public const PLUGIN = 'kiss-kiss-related-products';

	/**
	 * The shared connection.
	 *
	 * @var Shared
	 */
	private Shared $shared;

	/**
	 * Make one.
	 */
	public function __construct() {
		$this->shared = new Shared();
	}

	/**
	 * The stored site, or null when the merchant has not connected.
	 *
	 * @return array<string, mixed>|null
	 */
	public function site(): ?array {
		return $this->shared->site();
	}

	/**
	 * The key to call with: the stored site key wins over the developer filter's (R4).
	 *
	 * @param string $filter_key The key the developer filter supplies, if any.
	 * @return string
	 */
	public function key( string $filter_key = '' ): string {
		return $this->shared->key( $filter_key );
	}

	/**
	 * Where the key comes from: `site`, `filter` or an empty string.
	 *
	 * @return string
	 */
	public function key_source(): string {
		return $this->shared->key_source();
	}

	/**
	 * Whether there is an address and a key to call with (a copy has both, but does not call).
	 *
	 * @return bool
	 */
	public function linked(): bool {
		return $this->shared->linked();
	}

	/**
	 * Whether the plugin may call the service: linked, and not a copy.
	 *
	 * @return bool
	 */
	public function connected(): bool {
		return $this->shared->connected();
	}

	/**
	 * A copy (R5): the home or the environment type differs from what was stored at connect, or the service said
	 * `site_mismatch` on this very home.
	 *
	 * @return bool
	 */
	public function is_copy(): bool {
		return $this->shared->is_copy();
	}

	/**
	 * The current pause, or null.
	 *
	 * @return array{reason: string, until: int|null, home?: string}|null
	 */
	public function pause(): ?array {
		return $this->shared->pause();
	}

	/**
	 * Whether a pause holds now.
	 *
	 * @return bool
	 */
	public function paused(): bool {
		return $this->shared->paused();
	}

	/**
	 * Pause the calls, and drop the cached status so the page reads it again.
	 *
	 * @param string   $reason One of PAUSE_REASONS.
	 * @param int|null $until  When it ends; null until the merchant or the service changes something.
	 * @return void
	 */
	public function set_pause( string $reason, ?int $until ): void {
		$this->shared->set_pause( $reason, $until );
	}

	/**
	 * End the pause.
	 *
	 * @return void
	 */
	public function clear_pause(): void {
		$this->shared->clear_pause();
	}

	/**
	 * Connect (R2), through the shared module, with this plugin's consent.
	 *
	 * @param string $plugin_version This plugin's version.
	 * @return array<string, mixed> The stored site.
	 * @throws ServiceError When the service refuses, with its reason.
	 */
	public function connect( string $plugin_version ): array {
		try {
			return $this->shared->connect( self::PLUGIN, $plugin_version, self::CONSENT_VERSION );
		} catch ( ConnectError $error ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- internal error message, not rendered to a browser.
			throw new ServiceError( $error->getMessage(), $error->error_code, $error->http_status, null, $error->retry_after, $error->reason );
		}
	}

	/**
	 * Disconnect (R3): forget the site, its pause and its cached status; no further call.
	 *
	 * @return void
	 */
	public function disconnect(): void {
		$this->shared->disconnect();
	}

	/**
	 * The site a home URL names, as the service stores it (C-059 R3).
	 *
	 * @param string $url A home URL.
	 * @return string
	 */
	public static function normalise_home( string $url ): string {
		return Shared::normalise_home( $url );
	}
}
