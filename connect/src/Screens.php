<?php
/**
 * The plugins' screens that show the card: each one's consent, words and rows.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

defined( 'ABSPATH' ) || exit;

/**
 * A plugin registers its screen once; the actions look it up by slug.
 */
final class Screens {

	/**
	 * Slug => screen.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $screens = array();

	/**
	 * Register a plugin's screen. Keys: `version` (the plugin's), `consent_version`, `consent` (HTML: what the
	 * plugin sends and when, with the Terms and Privacy links), `url` (where actions return), `capability` (the
	 * plugin's name in the service's status, such as `search`: the card shows the site's plan and the licence's links
	 * for it), `texts` (every label and message the card shows, in the plugin's text domain; the licence's are `plan`,
	 * `plan_free`, `plan_expired`, `plan_revoked`, `plan_licence` with %s for its end, `buy`, `extend` and `cabinet`)
	 * and `rows` (a callable given the Status, returning `array( array( label, value ) )`).
	 *
	 * @param string               $slug   The plugin's slug.
	 * @param array<string, mixed> $screen The screen.
	 * @return void
	 */
	public static function register( string $slug, array $screen ): void {
		self::$screens[ $slug ] = $screen;
	}

	/**
	 * A screen, or null.
	 *
	 * @param string $slug The plugin's slug.
	 * @return array<string, mixed>|null
	 */
	public static function get( string $slug ): ?array {
		return self::$screens[ $slug ] ?? null;
	}
}
