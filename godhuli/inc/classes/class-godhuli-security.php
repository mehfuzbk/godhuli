<?php
declare( strict_types=1 );

/**
 * Godhuli_Security
 *
 * Implements all security hardening for the theme per §14 and §26.
 * Adds HTTP security headers, cleans up WordPress information leakage,
 * and provides static nonce and escaping utility methods.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_Security
 *
 * @since 1.0.0
 */
class Godhuli_Security {

	/**
	 * Constructor — registers all security hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// HTTP response headers.
		add_action( 'send_headers', array( $this, 'add_security_headers' ) );

		// WordPress information hardening.
		add_action( 'init',         array( $this, 'harden_wordpress' ) );
		add_filter( 'the_generator', '__return_empty_string' );

		// Remove version from scripts and styles in production.
		if ( ! ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ) {
			add_filter( 'style_loader_src',  array( $this, 'remove_version_query_string' ), 9999 );
			add_filter( 'script_loader_src', array( $this, 'remove_version_query_string' ), 9999 );
		}
	}

	// -----------------------------------------------------------------------
	// Public methods — hooked callbacks
	// -----------------------------------------------------------------------

	/**
	 * Adds HTTP security response headers.
	 *
	 * CSP is NOT set here — it requires server-environment awareness
	 * and is documented as a deployment requirement (§14).
	 *
	 * Hooked to: send_headers
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_security_headers(): void {
		if ( headers_sent() ) {
			return;
		}

		/**
		 * Filters the security headers sent by the theme.
		 *
		 * @since 1.0.0
		 * @param array<string,string> $headers Associative array of header name => header value.
		 */
		$headers = apply_filters(
			'godhuli_security_headers',
			array(
				'X-Content-Type-Options' => 'nosniff',
				'X-Frame-Options'        => 'SAMEORIGIN',
				'Referrer-Policy'        => 'strict-origin-when-cross-origin',
			)
		);

		foreach ( $headers as $name => $value ) {
			header( esc_attr( $name ) . ': ' . esc_attr( $value ) );
		}
	}

	/**
	 * Removes WordPress information that may aid reconnaissance.
	 *
	 * - Removes the WP generator meta tag from <head> and RSS feeds.
	 * - Removes the wlwmanifest link (Windows Live Writer — rarely used).
	 * - Removes the EditURI / RSD link.
	 * - Disables the REST API user endpoint for unauthenticated requests.
	 *
	 * Hooked to: init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function harden_wordpress(): void {
		// Remove generator meta tag.
		remove_action( 'wp_head', 'wp_generator' );

		// Remove Windows Live Writer manifest link.
		remove_action( 'wp_head', 'wlwmanifest_link' );

		// Remove RSD (Really Simple Discovery) link.
		remove_action( 'wp_head', 'rsd_link' );

		// Remove shortlink from <head>.
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );

		// Remove feed links from <head> (added back selectively via theme support).
		// Note: automatic-feed-links theme support re-adds these correctly.

		// Disable the REST API user enumeration for non-authenticated requests.
		add_filter( 'rest_endpoints', array( $this, 'restrict_rest_user_endpoint' ) );
	}

	/**
	 * Removes version query strings from asset URLs in production.
	 *
	 * Prevents WordPress version disclosure through asset URLs.
	 * Only active when WP_DEBUG is false.
	 *
	 * Hooked to: style_loader_src, script_loader_src
	 *
	 * @since 1.0.0
	 *
	 * @param string $src Asset URL.
	 * @return string Asset URL with ?ver= query string removed.
	 */
	public function remove_version_query_string( string $src ): string {
		if ( strpos( $src, 'ver=' ) !== false ) {
			$src = remove_query_arg( 'ver', $src );
		}

		return $src;
	}

	/**
	 * Restricts the /wp/v2/users REST endpoint to authenticated requests.
	 *
	 * Prevents username enumeration via the REST API.
	 *
	 * Hooked to: rest_endpoints (filter)
	 *
	 * @since 1.0.0
	 *
	 * @param array<string,mixed> $endpoints Registered REST endpoints.
	 * @return array<string,mixed> Modified endpoints.
	 */
	public function restrict_rest_user_endpoint( array $endpoints ): array {
		if ( ! is_user_logged_in() ) {
			// Remove user collection endpoint.
			if ( isset( $endpoints['/wp/v2/users'] ) ) {
				unset( $endpoints['/wp/v2/users'] );
			}

			// Remove user single endpoint.
			if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
				unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
			}
		}

		return $endpoints;
	}

	// -----------------------------------------------------------------------
	// Public static utility methods — escaping and nonce helpers
	// -----------------------------------------------------------------------

	/**
	 * Verifies a nonce value and dies on failure.
	 *
	 * Use for AJAX handlers that require nonce verification (§26-S3).
	 *
	 * @since 1.0.0
	 *
	 * @param string $nonce  Nonce value from the request.
	 * @param string $action Nonce action string.
	 * @return void Dies with -1 if nonce is invalid.
	 */
	public static function verify_nonce( string $nonce, string $action ): void {
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die( -1, 403 );
		}
	}

	/**
	 * Checks user capability and dies on failure.
	 *
	 * Use before any privileged operation (§26-S4).
	 *
	 * @since 1.0.0
	 *
	 * @param string $capability WordPress capability string.
	 * @return void Dies with -1 if user lacks the capability.
	 */
	public static function require_capability( string $capability ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_die( -1, 403 );
		}
	}

	/**
	 * Returns a sanitized and escaped string for safe HTML attribute output.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Raw value.
	 * @return string Sanitized and escaped value.
	 */
	public static function esc_attribute( mixed $value ): string {
		return esc_attr( sanitize_text_field( (string) $value ) );
	}

	/**
	 * Returns a sanitized and escaped URL for safe href/src output.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $url Raw URL.
	 * @return string Escaped URL.
	 */
	public static function esc_url( mixed $url ): string {
		return esc_url( (string) $url );
	}

	/**
	 * Returns sanitized integer from arbitrary input.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Raw value.
	 * @return int Sanitized integer.
	 */
	public static function sanitize_int( mixed $value ): int {
		return absint( $value );
	}
}
