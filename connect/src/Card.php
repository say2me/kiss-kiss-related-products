<?php
/**
 * The Site connection card, as a plugin's screen shows it: in the Kiss Kiss design system's components.
 *
 * @package Vscm\KissKissConnect
 */

declare(strict_types = 1);

namespace Vscm\KissKissConnect;

defined( 'ABSPATH' ) || exit;

/**
 * Not connected: the plugin's consent and Connect. Connected: the site, its plan, the plugin's rows, the licence's
 * links, Refresh and Disconnect. A copy: why it does not call, and Connect as a site of its own. Connected by a key set
 * in the site's code (the developer filter, no stored site): that, and nothing to act on. Every word comes from the
 * screen's texts.
 */
final class Card {

	/** Where the last action's outcome waits for the next page, per user. */
	public const NOTICE = 'vscm_kiss_connect_notice_';

	/**
	 * The sales site, where the licence is bought and kept, unless the filter `vscm_related_sales_site` names another.
	 * One licence of a site covers every Kiss Kiss plugin on it.
	 */
	public const SALES_SITE = 'https://vasenin.com';

	/** The sales site's buy route and licence cabinet. */
	public const BUY_PATH     = 'shop/aiai/buy/';
	public const CABINET_PATH = 'shop/aiai/cabinet/';

	/** The texts the licence's part of the card needs; a screen without them, or without a capability, shows none. */
	private const LICENCE_TEXTS = array( 'plan', 'plan_free', 'plan_expired', 'plan_revoked', 'plan_licence', 'buy', 'extend', 'cabinet' );

	/**
	 * A page of the sales site: the filter's address when it is an http(s) URL, otherwise vasenin.com.
	 *
	 * @param string $path The page under the site, such as "shop/aiai/cabinet/".
	 * @return string
	 */
	public static function sales_url( string $path ): string {
		/**
		 * Filters the sales site's address: a development stack points it at a local shop. The same filter as the
		 * related products plugin's own panel reads.
		 *
		 * @param string $site The address, with no trailing slash.
		 */
		$site = apply_filters( 'vscm_related_sales_site', self::SALES_SITE );
		$site = is_string( $site ) && 1 === preg_match( '#^https?://[^/?\#\s]+(/[^?\#\s]*)?$#i', $site ) ? rtrim( $site, '/' ) : self::SALES_SITE;

		return $site . '/' . ltrim( $path, '/' );
	}

	/**
	 * Print the card for a registered screen.
	 *
	 * @param string $slug The plugin's slug.
	 * @return void
	 */
	public static function render( string $slug ): void {
		$screen = Screens::get( $slug );
		if ( null === $screen ) {
			return;
		}
		$t          = (array) $screen['texts'];
		$connection = new Connection();
		$site       = $connection->site();
		$pause      = $connection->pause();
		if ( null === $site ) {
			// A key from the developer filter is a connection the plugins call with (C-25ded3c); a screen without the
			// words for it keeps the card of a site that is not connected.
			$state = isset( $t['connected_code'] ) && $connection->connected() ? 'code' : 'none';
		} elseif ( $connection->is_copy() ) {
			$state = 'copy';
		} elseif ( null !== $pause && in_array( $pause['reason'], array( 'revoked', 'refused' ), true ) ) {
			$state = 'refused';
		} else {
			$state = 'connected';
		}
		$badges = array(
			'none'      => array( 'badge_none', 'warning' ),
			'copy'      => array( 'badge_copy', 'warning' ),
			'refused'   => array( 'badge_refused', 'danger' ),
			'connected' => array( 'badge_connected', 'success' ),
			'code'      => array( 'badge_connected', 'success' ),
		);
		echo '<div class="kk-card vscm-kiss-connect" id="vscm-kiss-connect"><div class="kk-card__head"><h2 class="kk-row__title">' . esc_html( (string) $t['title'] ) . '</h2>';
		echo '<span class="kk-badge kk-badge--' . esc_attr( $badges[ $state ][1] ) . '">' . esc_html( (string) $t[ $badges[ $state ][0] ] ) . '</span></div>';
		self::notice( $t );
		if ( 'code' === $state ) {
			// Connect, Refresh, Disconnect, the rows and the licence all need a stored connection.
			echo '<p class="kk-row__help">' . esc_html( (string) $t['connected_code'] ) . '</p></div>';

			return;
		}
		if ( 'none' === $state || 'copy' === $state ) {
			if ( 'copy' === $state ) {
				echo '<p class="kk-row__help">' . esc_html( (string) $t['copy'] ) . '</p>';
			}
			echo '<div class="kk-consent vscm-kiss-connect__consent">' . wp_kses_post( (string) $screen['consent'] ) . '</div><div class="kk-actions">';
			$configured = ( new Client() )->is_configured();
			self::form( 'vscm-connect-form', 'vscm_kiss_connect', $slug, (string) $t[ 'copy' === $state ? 'connect_copy' : 'connect' ], '', ! $configured );
			if ( ! $configured ) {
				echo '<span class="kk-note">' . esc_html( (string) $t['not_configured'] ) . '</span>';
			}
			echo '</div></div>';

			return;
		}
		echo '<p class="kk-row__help">' . esc_html( sprintf( (string) $t['connected_home'], (string) $site['home'] ) ) . '</p>';
		if ( 'refused' === $state ) {
			echo '<p class="kk-row__help">' . esc_html( (string) $t['refused'] ) . '</p>';
		}
		$status  = new Status( $connection );
		$licence = self::licence( $screen, $status );
		$rows    = is_callable( $screen['rows'] ?? null ) ? (array) call_user_func( $screen['rows'], $status ) : array();
		if ( array() !== $rows || null !== ( $licence['plan'] ?? null ) ) {
			echo '<dl class="vscm-kiss-connect__facts">';
			if ( null !== ( $licence['plan'] ?? null ) ) {
				echo '<dt>' . esc_html( (string) $t['plan'] ) . '</dt><dd id="vscm-kiss-plan">' . esc_html( $licence['plan'] ) . '</dd>';
			}
			foreach ( $rows as $row ) {
				echo '<dt>' . esc_html( (string) ( $row[0] ?? '' ) ) . '</dt><dd>' . esc_html( (string) ( $row[1] ?? '' ) ) . '</dd>';
			}
			echo '</dl>';
		}
		echo '<div class="kk-actions">';
		if ( null !== $licence ) {
			self::links( $t, (string) $screen['capability'], (string) $site['site_id'], (string) ( $screen['url'] ?? '' ), $licence );
		}
		self::form( 'vscm-refresh-form', 'vscm_kiss_refresh', $slug, (string) $t['refresh'], 'kk-button--secondary' );
		self::form( 'vscm-disconnect-form', 'vscm_kiss_disconnect', $slug, (string) $t['disconnect'], 'kk-button--secondary' );
		echo '</div></div>';
	}

	/**
	 * The licence's part of the card, for a screen that names its capability and has the texts: the plan's words
	 * (null while the service does not answer) and whether a licence is live.
	 *
	 * @param array<string, mixed> $screen The screen.
	 * @param Status               $status The site's status.
	 * @return array{plan: string|null, live: bool}|null
	 */
	private static function licence( array $screen, Status $status ): ?array {
		$t = (array) $screen['texts'];
		if ( ! is_string( $screen['capability'] ?? null ) || '' === $screen['capability'] || array() !== array_diff( self::LICENCE_TEXTS, array_keys( $t ) ) ) {
			return null;
		}
		$part = $status->part( $screen['capability'] );
		if ( null === $part ) {
			return array(
				'plan' => null,
				'live' => false,
			);
		}
		if ( 'free' !== $part['tier'] ) {
			$ends = null !== $part['ends_at'] ? strtotime( $part['ends_at'] ) : false;

			return array(
				'plan' => sprintf( (string) $t['plan_licence'], false !== $ends ? (string) wp_date( (string) get_option( 'date_format' ), $ends ) : '' ),
				'live' => true,
			);
		}
		$plans = array(
			'expired' => 'plan_expired',
			'revoked' => 'plan_revoked',
		);

		return array(
			'plan' => (string) $t[ $plans[ $part['status'] ] ?? 'plan_free' ],
			'live' => false,
		);
	}

	/**
	 * The licence's links: Get a licence, primary unless the service does not answer; with a live licence, Extend the
	 * licence (the same link: buying again adds its term) and Your licence. Both open the sales site in a new tab, and
	 * nothing is sent to it before a click.
	 *
	 * @param array<string, mixed>                 $t          The texts.
	 * @param string                               $capability The plugin's capability.
	 * @param string                               $site_id    The site's id.
	 * @param string                               $back       Where the sales site sends the buyer back.
	 * @param array{plan: string|null, live: bool} $licence    The licence's part.
	 * @return void
	 */
	private static function links( array $t, string $capability, string $site_id, string $back, array $licence ): void {
		$buy     = add_query_arg(
			array(
				'capability' => rawurlencode( $capability ),
				'site_id'    => rawurlencode( $site_id ),
				'return'     => rawurlencode( $back ),
			),
			self::sales_url( self::BUY_PATH )
		);
		$primary = ! $licence['live'] && null !== $licence['plan'];
		echo '<a class="kk-button' . ( $primary ? '' : ' kk-button--secondary' ) . '" id="vscm-kiss-buy" href="' . esc_url( $buy ) . '" target="_blank" rel="noopener">' . esc_html( (string) $t[ $licence['live'] ? 'extend' : 'buy' ] ) . '</a>';
		if ( $licence['live'] ) {
			echo '<a class="kk-button kk-button--secondary" id="vscm-kiss-cabinet" href="' . esc_url( self::sales_url( self::CABINET_PATH ) ) . '" target="_blank" rel="noopener">' . esc_html( (string) $t['cabinet'] ) . '</a>';
		}
	}

	/**
	 * The last action's outcome, once.
	 *
	 * @param array<string, mixed> $t The texts.
	 * @return void
	 */
	private static function notice( array $t ): void {
		$key    = self::NOTICE . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		$code   = (string) ( $notice['code'] ?? '' );
		$detail = (string) ( $notice['detail'] ?? '' );
		$text   = isset( $t[ 'notice_' . $code ] ) ? (string) $t[ 'notice_' . $code ] : sprintf( (string) $t['notice_error'], '' !== $detail ? $detail : $code );
		if ( 'verification_failed' === $code ) {
			$text = sprintf( (string) $t['notice_verification_failed'], $detail );
		} elseif ( 'rate_limited' === $code ) {
			$text = sprintf( (string) $t['notice_rate_limited'], (int) ( $notice['retry'] ?? 60 ) );
		}
		$tone = 'success' === ( $notice['tone'] ?? '' ) ? 'success' : 'danger';
		echo '<div class="kk-notice kk-notice--' . esc_attr( $tone ) . ( 'danger' === $tone ? ' notice-error' : '' ) . '" role="' . ( 'danger' === $tone ? 'alert' : 'status' ) . '"><div class="kk-notice__body"><p class="kk-notice__title">' . esc_html( $text ) . '</p></div></div>';
	}

	/**
	 * One action's form.
	 *
	 * @param string $id       The form's id.
	 * @param string $action   The admin-post action.
	 * @param string $slug     The plugin's slug.
	 * @param string $label    The button.
	 * @param string $variant  A button variant class.
	 * @param bool   $disabled Whether the button is off.
	 * @return void
	 */
	private static function form( string $id, string $action, string $slug, string $label, string $variant = '', bool $disabled = false ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="' . esc_attr( $id ) . '" class="vscm-kiss-connect__form">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
		echo '<input type="hidden" name="plugin" value="' . esc_attr( $slug ) . '" />';
		wp_nonce_field( $action );
		echo '<button type="submit" class="kk-button' . ( '' === $variant ? '' : ' ' . esc_attr( $variant ) ) . '"' . ( $disabled ? ' disabled' : '' ) . '>' . esc_html( $label ) . '</button></form>';
	}
}
