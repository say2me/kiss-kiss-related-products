<?php
/**
 * The module's hooks: the verification route and the card's three actions, registered once by the copy that runs.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Connect, Disconnect and Refresh from any plugin's screen, and the route the service fetches the challenge from.
 */
final class Module {

	/** The verification route's namespace, which the service fetches. */
	public const NAMESPACE = 'aiai/v1';

	/**
	 * Ends the request after a redirect: exit, or a test's stand-in.
	 *
	 * @var callable|null
	 */
	public static $stop = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function boot(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		add_action( 'admin_post_vscm_kiss_connect', array( self::class, 'connect' ) );
		add_action( 'admin_post_vscm_kiss_disconnect', array( self::class, 'disconnect' ) );
		add_action( 'admin_post_vscm_kiss_refresh', array( self::class, 'refresh' ) );
	}

	/**
	 * The verification route.
	 *
	 * @return void
	 */
	public static function routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/verify/(?P<challenge>[A-Za-z0-9]{32})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'verify' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Answer the challenge while it is the one issued.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function verify( WP_REST_Request $request ) {
		$value = (string) $request->get_param( 'challenge' );
		if ( ! ( new Challenge() )->matches( $value ) ) {
			return new WP_Error( 'aiai_unknown_challenge', 'No such challenge.', array( 'status' => 404 ) );
		}

		return new WP_REST_Response( array( 'challenge' => $value ) );
	}

	/**
	 * Connect, from a registered screen.
	 *
	 * @return void
	 */
	public static function connect(): void {
		list( $slug, $screen ) = self::guard( 'vscm_kiss_connect' );
		try {
			( new Connection() )->connect( $slug, (string) $screen['version'], (string) $screen['consent_version'] );
			self::remember( 'success', 'connected' );
		} catch ( ConnectError $error ) {
			self::remember( 'danger', $error->error_code, '' !== $error->reason ? $error->reason : $error->getMessage(), $error->retry_after );
		}
		self::back( $screen );
	}

	/**
	 * Disconnect.
	 *
	 * @return void
	 */
	public static function disconnect(): void {
		list( , $screen ) = self::guard( 'vscm_kiss_disconnect' );
		( new Connection() )->disconnect();
		self::remember( 'success', 'disconnected' );
		self::back( $screen );
	}

	/**
	 * Read the status again.
	 *
	 * @return void
	 */
	public static function refresh(): void {
		list( , $screen ) = self::guard( 'vscm_kiss_refresh' );
		$status           = ( new Status() )->get( true );
		self::remember( null === $status ? 'danger' : 'success', null === $status ? 'unreachable' : 'refreshed' );
		self::back( $screen );
	}

	/**
	 * The capability, the nonce and the screen; anything else ends the request.
	 *
	 * @param string $action The action.
	 * @return array{0: string, 1: array<string, mixed>}
	 */
	private static function guard( string $action ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Forbidden.' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
		$slug   = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : '';
		$screen = Screens::get( $slug );
		if ( null === $screen ) {
			wp_die( esc_html( 'Unknown screen.' ), '', array( 'response' => 400 ) );
		}

		return array( $slug, $screen );
	}

	/**
	 * Keep the outcome for the next page.
	 *
	 * @param string   $tone   success or danger.
	 * @param string   $code   What happened.
	 * @param string   $detail The service's reason or message.
	 * @param int|null $retry  Seconds to wait.
	 * @return void
	 */
	private static function remember( string $tone, string $code, string $detail = '', ?int $retry = null ): void {
		set_transient(
			Card::NOTICE . get_current_user_id(),
			array(
				'tone'   => $tone,
				'code'   => $code,
				'detail' => $detail,
				'retry'  => $retry,
			),
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Return to the screen.
	 *
	 * @param array<string, mixed> $screen The screen.
	 * @return void
	 */
	private static function back( array $screen ): void {
		wp_safe_redirect( (string) $screen['url'] );
		if ( null !== self::$stop ) {
			( self::$stop )();

			return;
		}
		exit;
	}
}
