<?php
declare( strict_types=1 );

/**
 * Header Hook Registrations
 *
 * Fires all godhuli_header_* and godhuli_topbar_* action hooks at the
 * correct points in the FSE rendering pipeline.
 *
 * In this Full Site Editing block theme there are no PHP template files
 * (no header.php). Hook firing points are:
 *
 *   1. wp_body_open         → godhuli_body_open, godhuli_before_header
 *   2. render_block filter  → godhuli_header_start, godhuli_header_end,
 *                             godhuli_after_header (injected around the
 *                             header template part block)
 *
 * Default callbacks in this file provide no output; they exist as
 * documented extension points for child themes and plugins.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// wp_body_open — fires first action hooks after <body>
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_body_open and godhuli_before_header on wp_body_open.
 *
 * godhuli_body_open (priority 1):
 *   Intended for GTM / analytics head snippets (§13).
 *   Fires before skip links and before the header.
 *
 * godhuli_before_header (priority 10):
 *   Fires after skip links (rendered at wp_body_open priority 1
 *   by Godhuli_Accessibility) and before the header template part.
 */
add_action(
	'wp_body_open',
	static function (): void {
		/**
		 * Fires immediately after the opening <body> tag.
		 *
		 * Use this hook for analytics or GTM snippets (§13).
		 * Fires before the skip links and before the site header.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_body_open' );
	},
	1
);

add_action(
	'wp_body_open',
	static function (): void {
		/**
		 * Fires just before the site header template part renders.
		 *
		 * Use to inject content immediately before the <header> element
		 * without modifying theme templates.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_before_header' );
	},
	10
);

// ---------------------------------------------------------------------------
// render_block_core/template-part — injects hooks around header template parts
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_header_start, godhuli_header_end, and godhuli_after_header
 * by wrapping rendered header template part blocks.
 *
 * The filter is scoped to 'core/template-part' blocks only. It detects
 * the slug attribute to target header variants specifically.
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Block attributes and metadata.
 * @return string Modified block HTML with hook output injected.
 */
add_filter(
	'render_block_core/template-part',
	static function ( string $block_content, array $block ): string {
		$slug = $block['attrs']['slug'] ?? '';

		if ( ! str_starts_with( $slug, 'header' ) ) {
			return $block_content;
		}

		// --- godhuli_header_start ---
		ob_start();

		/**
		 * Fires at the very start of the header template part output.
		 *
		 * Use to prepend content to the header (e.g., announcement bars,
		 * admin-bar notice strips).
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_header_start' );

		/**
		 * Fires at the start of the topbar zone within the header.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_topbar_start' );

		$before_inner = ob_get_clean();

		// --- godhuli_topbar_end / godhuli_header_actions / godhuli_header_end ---
		ob_start();

		/**
		 * Fires at the end of the topbar zone within the header.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_topbar_end' );

		/**
		 * Fires before the primary navigation block within the header.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_before_navigation' );

		/**
		 * Fires after the primary navigation block within the header.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_after_navigation' );

		/**
		 * Fires at the header icon action area (search, cart, account).
		 *
		 * Use to inject additional header icon buttons.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_header_actions' );

		/**
		 * Fires at the end of the header template part output.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_header_end' );

		$after_inner = ob_get_clean();

		// --- godhuli_after_header ---
		ob_start();

		/**
		 * Fires immediately after the header template part has rendered.
		 *
		 * Use to inject content between the header and the main content area
		 * (e.g., a breadcrumb bar, a notification strip).
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_after_header' );

		$after_block = ob_get_clean();

		return $before_inner . $block_content . $after_inner . $after_block;
	},
	10,
	2
);

// ---------------------------------------------------------------------------
// Default callbacks for header action hooks
// (no output by default — extension points for child themes / plugins)
// ---------------------------------------------------------------------------

/**
 * Default: godhuli_body_open
 * No default output. Analytics snippets added by child theme / plugins.
 */

/**
 * Default: godhuli_header_actions
 * No default output. Header icons rendered via block template part.
 */
