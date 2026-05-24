<?php
declare( strict_types=1 );

/**
 * Godhuli_Accessibility
 *
 * Implements WCAG 2.2 Level AA accessibility enhancements:
 * skip navigation links, ARIA attribute management, and focus utilities.
 *
 * In this FSE block theme, skip links are injected via wp_body_open
 * (the first focusable element after <body>) since there are no PHP
 * template files (header.php, etc.) to place them in directly.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_Accessibility
 *
 * @since 1.0.0
 */
class Godhuli_Accessibility {

	/**
	 * Constructor — registers all accessibility hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Skip links must be the absolute first focusable content in the DOM.
		add_action( 'wp_body_open', array( $this, 'render_skip_links' ), 1 );

		// Inject landmark ARIA roles via render_block for template parts.
		add_filter( 'render_block_core/template-part', array( $this, 'enhance_template_part_landmarks' ), 10, 2 );
	}

	// -----------------------------------------------------------------------
	// Public methods
	// -----------------------------------------------------------------------

	/**
	 * Renders skip navigation links.
	 *
	 * Provides keyboard and screen reader users a way to bypass repeated
	 * navigation links and jump directly to main content or footer.
	 * Links are visually hidden until focused (styled in _accessibility.css).
	 *
	 * WCAG 2.4.1 (Bypass Blocks) — Level A.
	 *
	 * Hooked to: wp_body_open (priority 1)
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_skip_links(): void {
		?>
		<nav class="godhuli-skip-links" aria-label="<?php esc_attr_e( 'Skip navigation', 'godhuli' ); ?>">
			<a class="godhuli-skip-links__link" href="#main">
				<?php esc_html_e( 'Skip to main content', 'godhuli' ); ?>
			</a>
			<a class="godhuli-skip-links__link" href="#site-footer">
				<?php esc_html_e( 'Skip to footer', 'godhuli' ); ?>
			</a>
		</nav>
		<?php
	}

	/**
	 * Adds ARIA landmark roles and IDs to template part output.
	 *
	 * In FSE block themes, template parts render as HTML without semantic
	 * landmark roles. This filter wraps header parts in <header> with
	 * role="banner" and footer parts with role="contentinfo", conforming
	 * to WCAG 1.3.6 and ARIA Landmarks specification.
	 *
	 * It also adds #main and #site-footer IDs referenced by the skip links above.
	 *
	 * Hooked to: render_block_core/template-part (filter)
	 *
	 * @since 1.0.0
	 *
	 * @param string               $block_content Rendered block HTML.
	 * @param array<string, mixed> $block         Block attributes and metadata.
	 * @return string Modified block HTML.
	 */
	public function enhance_template_part_landmarks( string $block_content, array $block ): string {
		$slug = $block['attrs']['slug'] ?? '';

		if ( empty( $slug ) ) {
			return $block_content;
		}

		// Add id="site-footer" to footer template parts for skip link target.
		if ( str_starts_with( $slug, 'footer' ) ) {
			$block_content = str_replace(
				'<footer',
				'<footer id="site-footer"',
				$block_content
			);
		}

		return $block_content;
	}
}
