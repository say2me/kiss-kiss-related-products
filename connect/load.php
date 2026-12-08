<?php
/**
 * Kiss Kiss Connect: the site's connection to the Kiss Kiss service, shared by every Kiss Kiss plugin. Each plugin
 * ships this folder and requires this file when it loads; the registry then loads the newest copy among the active
 * plugins, once, on `plugins_loaded`.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

use Vscm\KissKissConnect\Registry;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( Registry::class, false ) ) {
	require_once __DIR__ . '/src/Registry.php';
}
Registry::register( trim( (string) file_get_contents( __DIR__ . '/version.txt' ) ), __DIR__ ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- this folder's own file, not a URL.
