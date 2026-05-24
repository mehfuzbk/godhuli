<?php
declare( strict_types=1 );

/**
 * Footer Hook Registrations
 *
 * Fires all godhuli_footer_* action hooks at the correct points in
 * the FSE rendering pipeline.
 *
 * Hook firing points:
 *   1. render_block filter  → godhuli_before_footer, godhuli_after_footer
 *                             (injected around the footer template part)
 *   2. wp_footer            → godhuli_after_footer (late fallback, priority 99)
 *
 * The back-to-top button target and newsletter form hook are also
 * registered here.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// render_block_core/template-part — injects hooks around footer template parts
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_before_footer and godhuli_after_footer by wrapping
 * rendered footer template part blocks.
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Block attributes and metadata.
 * @return string Modified block HTML with hook output injected.
 */
add_filter(
	'render_block_core/template-part',
	static function ( string $block_content, array $block ): string {
		$slug = $block['attrs']['slug'] ?? '';

		if ( ! str_starts_with( $slug, 'footer' ) ) {
			return $block_content;
		}

		// --- godhuli_before_footer ---
		ob_start();

		/**
		 * Fires immediately before the footer template part renders.
		 *
		 * Use to inject content between the main content area and the footer
		 * (e.g., a pre-footer CTA strip, a cookie consent bar).
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_before_footer' );

		$before_block = ob_get_clean();

		// --- godhuli_after_footer ---
		ob_start();

		/**
		 * Fires immediately after the footer template part has rendered.
		 *
		 * Use to inject sticky footer bars, cookie banners, or chat widgets
		 * that must appear below the site footer.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_after_footer' );

		$after_block = ob_get_clean();

		return $before_block . $block_content . $after_block;
	},
	10,
	2
);

// ---------------------------------------------------------------------------
// wp_footer — late fallback for godhuli_after_footer
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_after_main_content before wp_footer closes.
 *
 * Priority 1 ensures it fires before most plugin wp_footer callbacks.
 */
add_action(
	'wp_footer',
	static function (): void {
		/**
		 * Fires after the main content area and before wp_footer completes.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_after_main_content' );
	},
	1
);

// ---------------------------------------------------------------------------
// Newsletter form hook
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_newsletter_form when the newsletter signup pattern is rendered.
 *
 * Child themes and plugins hook into this action to render a custom
 * email subscription form. The pattern provides the container; this
 * hook provides the form markup.
 *
 * @since 1.0.0
 */
add_action(
	'godhuli_newsletter_form',
	static function (): void {
		/**
		 * Default: outputs a standard HTML5 email form.
		 *
		 * Child themes may remove this callback and replace it with
		 * a Mailchimp, Klaviyo, or other provider form.
		 *
		 * @since 1.0.0
		 */
		?>
		<form
			class="godhuli-newsletter-form"
			method="post"
			action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
			aria-label="<?php esc_attr_e( 'Newsletter signup', 'godhuli' ); ?>"
		>
			<input type="hidden" name="action" value="godhuli_newsletter_subscribe" />
			<?php wp_nonce_field( 'godhuli_newsletter', 'godhuli_newsletter_nonce' ); ?>

			<div class="godhuli-newsletter-form__fields">
				<label for="godhuli-newsletter-email" class="screen-reader-text">
					<?php esc_html_e( 'Email address', 'godhuli' ); ?>
				</label>
				<input
					type="email"
					id="godhuli-newsletter-email"
					name="godhuli_newsletter_email"
					class="godhuli-newsletter-form__input"
					placeholder="<?php esc_attr_e( 'Your email address', 'godhuli' ); ?>"
					required
					autocomplete="email"
				/>
				<button type="submit" class="godhuli-newsletter-form__submit wp-block-button__link">
					<?php esc_html_e( 'Subscribe', 'godhuli' ); ?>
				</button>
			</div>
		</form>
		<?php
	},
	10
);
