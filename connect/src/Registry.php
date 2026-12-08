<?php
/**
 * The copies of the module the active plugins carry, and which one runs. Its API stays the same in every version:
 * the first copy to load defines this class, and the newest copy's own files are loaded.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

defined( 'ABSPATH' ) || exit;

/**
 * Picks the newest copy and loads it once.
 */
final class Registry {

	/**
	 * Version => folder of each copy registered.
	 *
	 * @var array<string, string>
	 */
	private static array $copies = array();

	/**
	 * The version loaded, or ''.
	 *
	 * @var string
	 */
	private static string $loaded = '';

	/**
	 * Register a copy; the first registration hooks the loading in, before any plugin starts on `plugins_loaded`.
	 *
	 * @param string $version The copy's version.
	 * @param string $dir     Its folder.
	 * @return void
	 */
	public static function register( string $version, string $dir ): void {
		if ( '' === $version || isset( self::$copies[ $version ] ) ) {
			return;
		}
		self::$copies[ $version ] = $dir;
		if ( false === has_action( 'plugins_loaded', array( self::class, 'load' ) ) ) {
			add_action( 'plugins_loaded', array( self::class, 'load' ), 1 );
		}
	}

	/**
	 * Load the newest copy registered, once.
	 *
	 * @return void
	 */
	public static function load(): void {
		if ( '' !== self::$loaded || array() === self::$copies ) {
			return;
		}
		$versions = array_keys( self::$copies );
		usort( $versions, 'version_compare' );
		$version      = (string) end( $versions );
		self::$loaded = $version;
		require_once self::$copies[ $version ] . '/src/bootstrap.php';
		/**
		 * The module is loaded.
		 *
		 * @param string $version The version that runs.
		 */
		do_action( 'vscm_kiss_connect_loaded', $version );
	}

	/**
	 * The version that runs, or '' before `plugins_loaded`.
	 *
	 * @return string
	 */
	public static function loaded(): string {
		return self::$loaded;
	}

	/**
	 * The copies registered: version => folder.
	 *
	 * @return array<string, string>
	 */
	public static function copies(): array {
		return self::$copies;
	}
}
