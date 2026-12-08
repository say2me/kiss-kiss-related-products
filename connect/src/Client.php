<?php
/**
 * The service's connection routes: connect and the site's status.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

defined( 'ABSPATH' ) || exit;

/**
 * Calls `POST /v1/sites/connect` and `GET /v1/sites/me`, at the address the filter `vscm_related_service` gives.
 */
class Client {

	/** The service's address in production. */
	public const DEFAULT_URL = 'https://api.vasenin.com';

	/** Seconds per call. */
	public const DEFAULT_TIMEOUT = 30;

	/** The sales site, where the Terms of Use and the Privacy Policy are. */
	public const SALES_SITE = 'https://vasenin.com';

	/**
	 * An address on the sales site; the filter `vscm_related_sales_site` points a development stack at a local shop.
	 *
	 * @param string $path The path, such as `shop/terms/`.
	 * @return string
	 */
	public static function sales_url( string $path ): string {
		/**
		 * The sales site's address, with no trailing slash.
		 *
		 * @param string $site The address.
		 */
		$site = apply_filters( 'vscm_related_sales_site', self::SALES_SITE );
		$site = is_string( $site ) && 1 === preg_match( '#^https?://[^/?\#\s]+(/[^?\#\s]*)?$#i', $site ) ? rtrim( $site, '/' ) : self::SALES_SITE;

		return $site . '/' . ltrim( $path, '/' );
	}

	/**
	 * Whether an http(s) address is set.
	 *
	 * @return bool
	 */
	public function is_configured(): bool {
		return 1 === preg_match( '#^https?://#i', $this->config()['url'] );
	}

	/**
	 * The key the developer filter supplies, if any: a code-level seam, never offered to a merchant.
	 *
	 * @return string
	 */
	public function filter_key(): string {
		return (string) $this->config()['key'];
	}

	/**
	 * The address.
	 *
	 * @return string
	 */
	public function url(): string {
		return rtrim( $this->config()['url'], '/' );
	}

	/**
	 * Connect this site.
	 *
	 * @param string $challenge       The value the service fetches back from the verify route.
	 * @param string $consent_version The consent the merchant agreed to.
	 * @param string $plugin          The connecting plugin's slug.
	 * @param string $plugin_version  Its version.
	 * @return array{site_id: string, site_key: string}
	 * @throws ConnectError When the service refuses or cannot be reached.
	 */
	public function connect( string $challenge, string $consent_version, string $plugin, string $plugin_version ): array {
		$data = $this->call(
			'POST',
			'/v1/sites/connect',
			array(
				'home'            => home_url(),
				'challenge'       => $challenge,
				'consent_version' => $consent_version,
				'plugin'          => $plugin,
				'plugin_version'  => $plugin_version,
			),
			''
		);
		if ( ! isset( $data['site_id'], $data['site_key'] ) || ! is_string( $data['site_id'] ) || ! is_string( $data['site_key'] ) ) {
			throw new ConnectError( 'bad_response: malformed service response body', 'bad_response', 200 );
		}

		return array(
			'site_id'  => $data['site_id'],
			'site_key' => $data['site_key'],
		);
	}

	/**
	 * The site's entitlements and allowances.
	 *
	 * @param string $key The site key.
	 * @return array<string, mixed>
	 * @throws ConnectError When the service refuses or cannot be reached.
	 */
	public function me( string $key ): array {
		return $this->call( 'GET', '/v1/sites/me', null, $key );
	}

	/**
	 * One call.
	 *
	 * @param string                    $method GET or POST.
	 * @param string                    $path   The route.
	 * @param array<string, mixed>|null $body   JSON body.
	 * @param string                    $key    The site key, or '' for none.
	 * @return array<string, mixed>
	 * @throws ConnectError When the service refuses or cannot be reached.
	 */
	private function call( string $method, string $path, ?array $body, string $key ): array {
		if ( ! $this->is_configured() ) {
			throw new ConnectError( 'config: service URL is not configured', 'config' );
		}
		$headers = array( 'Content-Type' => 'application/json' );
		if ( '' !== $key ) {
			$headers['Authorization'] = 'Bearer ' . $key;
			$headers['X-Aiai-Home']   = home_url();
		}
		$args = array(
			'method'  => $method,
			'timeout' => (int) $this->config()['timeout'],
			'headers' => $headers,
		);
		if ( null !== $body ) {
			$args['body'] = (string) wp_json_encode( $body );
		}
		$response = wp_remote_request( $this->url() . $path, $args );
		if ( is_wp_error( $response ) ) {
			throw new ConnectError( 'transport: ' . esc_html( $response->get_error_message() ), 'transport' );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $status ) {
			$error = is_array( $data ) && isset( $data['error'] ) && is_array( $data['error'] ) ? $data['error'] : array();
			$code  = isset( $error['code'] ) ? (string) $error['code'] : (string) $status;
			$retry = isset( $error['retry_after'] ) ? (int) $error['retry_after'] : (int) wp_remote_retrieve_header( $response, 'retry-after' );
			throw new ConnectError(
				esc_html( $code . ': ' . ( isset( $error['message'] ) ? (string) $error['message'] : 'HTTP ' . $status ) ),
				esc_html( $code ),
				(int) $status,
				$retry > 0 ? (int) $retry : null,
				esc_html( isset( $error['reason'] ) ? (string) $error['reason'] : '' )
			);
		}
		if ( ! is_array( $data ) ) {
			throw new ConnectError( 'bad_response: malformed service response body', 'bad_response', 200 );
		}

		return $data;
	}

	/**
	 * The built-in address, then the filter `vscm_related_service`.
	 *
	 * @return array{url: string, key: string, timeout: int}
	 */
	private function config(): array {
		$defaults = array(
			'url'     => self::DEFAULT_URL,
			'key'     => '',
			'timeout' => self::DEFAULT_TIMEOUT,
		);
		/**
		 * The service's address, a developer key and the timeout.
		 *
		 * @param array{url: string, key: string, timeout: int} $defaults The defaults.
		 */
		/**
		 * A filter can return anything.
		 *
		 * @var mixed $config
		 */
		$config = apply_filters( 'vscm_related_service', $defaults );
		$config = is_array( $config ) ? array_merge( $defaults, $config ) : $defaults;

		return array(
			'url'     => (string) $config['url'],
			'key'     => (string) $config['key'],
			'timeout' => (int) $config['timeout'],
		);
	}
}
