<?php
declare( strict_types=1 );

/**
 * Godhuli_Performance
 *
 * Implements frontend performance optimisations per §13 and §25:
 * resource hints, emoji removal, image loading defaults, and
 * Core Web Vitals-aware markup enhancements.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_Performance
 *
 * @since 1.0.0
 */
class Godhuli_Performance {

	/**
	 * Constructor — registers all performance hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Emoji removal — saves ~11KB of unnecessary JS/CSS per page load.
		add_action( 'init', array( $this, 'disable_emojis' ) );

		// Resource hints for faster third-party connections.
		add_filter( 'wp_resource_hints', array( $this, 'add_resource_hints' ), 10, 2 );

		// Defer Gutenberg block library styles that are unused on this theme.
		add_filter( 'should_load_separate_core_block_assets', '__return_true' );

		// Remove capital_P_dangit (minor cleanup, saves processing).
		remove_filter( 'the_content',   'capital_P_dangit', 11 );
		remove_filter( 'the_title',     'capital_P_dangit', 11 );
		remove_filter( 'comment_text',  'capital_P_dangit', 31 );

		// Remove unnecessary <link rel="dns-prefetch"> for wp.org assets.
		add_filter( 'wp_resource_hints', array( $this, 'remove_unnecessary_dns_prefetch' ), 10, 2 );
	}

	// -----------------------------------------------------------------------
	// Public methods
	// -----------------------------------------------------------------------

	/**
	 * Removes all WordPress emoji-related scripts, styles, and DNS prefetch.
	 *
	 * Core Web Vitals impact: reduces render-blocking requests and
	 * eliminates a DNS lookup to s.w.org.
	 *
	 * Hooked to: init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function disable_emojis(): void {
		remove_action( 'wp_head',             'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles',     'print_emoji_styles' );
		remove_action( 'admin_print_styles',  'print_emoji_styles' );
		remove_filter( 'the_content_feed',    'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss',    'wp_staticize_emoji' );
		remove_filter( 'wp_mail',             'wp_staticize_emoji_for_email' );

		// Remove emoji from TinyMCE editor.
		add_filter( 'tiny_mce_plugins', array( $this, 'remove_tinymce_emojis' ) );

		// Remove emoji DNS prefetch.
		add_filter( 'emoji_svg_url', '__return_false' );
	}

	/**
	 * Adds resource hints for external origins the theme connects to.
	 *
	 * Hooked to: wp_resource_hints (filter)
	 *
	 * @since 1.0.0
	 *
	 * @param array<int|string, mixed> $hints  Existing resource hints.
	 * @param string                   $relation_type Type of resource hint (dns-prefetch, preconnect, etc.).
	 * @return array<int|string, mixed> Modified hints.
	 */
	public function add_resource_hints( array $hints, string $relation_type ): array {
		if ( 'preconnect' === $relation_type ) {
			/**
			 * Filters the list of preconnect origins added by the theme.
			 *
			 * Add origins here when integrating third-party services.
			 * Per §13, no third-party scripts are loaded unconditionally —
			 * only add preconnect hints for services that are actually in use.
			 *
			 * @since 1.0.0
			 * @param array<string> $origins Array of origin URLs to preconnect.
			 */
			$origins = apply_filters( 'godhuli_preconnect_origins', array() );

			foreach ( $origins as $origin ) {
				$hints[] = array(
					'href'        => esc_url( $origin ),
					'crossorigin' => '',
				);
			}
		}

		return $hints;
	}

	/**
	 * Removes WordPress.org DNS prefetch hints that are not relevant for this theme.
	 *
	 * Hooked to: wp_resource_hints (filter)
	 *
	 * @since 1.0.0
	 *
	 * @param array<int|string, mixed> $hints         Current hints.
	 * @param string                   $relation_type Hint type.
	 * @return array<int|string, mixed> Filtered hints.
	 */
	public function remove_unnecessary_dns_prefetch( array $hints, string $relation_type ): array {
		if ( 'dns-prefetch' !== $relation_type ) {
			return $hints;
		}

		// Remove s.w.org (used only for emojis, which are disabled).
		$remove = array( '//s.w.org' );

		foreach ( $hints as $key => $hint ) {
			$href = is_array( $hint ) ? ( $hint['href'] ?? '' ) : $hint;
			if ( in_array( $href, $remove, true ) ) {
				unset( $hints[ $key ] );
			}
		}

		return array_values( $hints );
	}

	/**
	 * Removes the emoji plugin from TinyMCE.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string> $plugins TinyMCE plugin list.
	 * @return array<string> Filtered plugin list.
	 */
	public function remove_tinymce_emojis( array $plugins ): array {
		return array_diff( $plugins, array( 'wpemoji' ) );
	}
}
