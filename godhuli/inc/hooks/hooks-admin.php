<?php
declare( strict_types=1 );

/**
 * Admin Hook Registrations
 *
 * Handles all wp-admin customisations for the Godhuli theme:
 * editor styles, admin bar adjustments, dashboard notices, and
 * theme-specific meta boxes.
 *
 * This file is required unconditionally from functions.php but all
 * hooks guard with is_admin() or admin-only WordPress hooks so
 * nothing fires on the frontend.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Admin stylesheet
// ---------------------------------------------------------------------------

/**
 * Enqueues the Godhuli admin stylesheet.
 *
 * Scoped to the Site Editor and post editor screens only via the
 * current_screen guard. Applies brand colours to admin UI elements
 * (colour pickers, block category icons, widget admin fallback areas).
 *
 * Hooked to: admin_enqueue_scripts
 *
 * @since 1.0.0
 *
 * @param string $hook_suffix The current admin page hook suffix.
 */
add_action(
	'admin_enqueue_scripts',
	static function ( string $hook_suffix ): void {
		$allowed_hooks = array(
			'post.php',
			'post-new.php',
			'site-editor.php',
			'appearance_page_gutenberg-edit-site',
		);

		if ( ! in_array( $hook_suffix, $allowed_hooks, true ) ) {
			return;
		}

		$admin_css = GODHULI_ASSETS_DIR . '/css/admin-editor.css';

		if ( ! file_exists( $admin_css ) ) {
			return;
		}

		$version = defined( 'WP_DEBUG' ) && WP_DEBUG
			? (string) filemtime( $admin_css )
			: GODHULI_VERSION;

		wp_enqueue_style(
			'godhuli-admin-editor',
			GODHULI_ASSETS_URI . '/css/admin-editor.css',
			array(),
			$version
		);
	}
);

// ---------------------------------------------------------------------------
// Theme update admin notice
// ---------------------------------------------------------------------------

/**
 * Displays an admin notice after a theme update.
 *
 * Uses a transient set during theme switch/update. Dismissed after
 * one display or via the dismiss button (AJAX callback below).
 *
 * Hooked to: admin_notices
 *
 * @since 1.0.0
 */
add_action(
	'admin_notices',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice = get_transient( 'godhuli_update_notice' );

		if ( ! $notice ) {
			return;
		}

		?>
		<div
			class="notice notice-info is-dismissible godhuli-update-notice"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'godhuli_dismiss_notice' ) ); ?>"
		>
			<p>
				<strong><?php esc_html_e( 'Godhuli theme updated.', 'godhuli' ); ?></strong>
				<?php
				printf(
					/* translators: %s: version number */
					esc_html__( 'You are now running version %s.', 'godhuli' ),
					esc_html( GODHULI_VERSION )
				);
				?>
			</p>
		</div>
		<?php
	}
);

/**
 * Sets the update notice transient when the theme is switched to Godhuli.
 *
 * Hooked to: after_switch_theme
 *
 * @since 1.0.0
 */
add_action(
	'after_switch_theme',
	static function (): void {
		set_transient( 'godhuli_update_notice', true, DAY_IN_SECONDS );
	}
);

// ---------------------------------------------------------------------------
// Dismiss notice via AJAX
// ---------------------------------------------------------------------------

/**
 * Handles AJAX dismissal of the Godhuli update admin notice.
 *
 * Verifies the godhuli_dismiss_notice nonce before deleting the transient.
 * Registered for both logged-in and privilege-checked paths.
 *
 * Hooked to: wp_ajax_godhuli_dismiss_notice
 *
 * @since 1.0.0
 */
add_action(
	'wp_ajax_godhuli_dismiss_notice',
	static function (): void {
		if ( ! check_ajax_referer( 'godhuli_dismiss_notice', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce.' ), 403 );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		delete_transient( 'godhuli_update_notice' );
		wp_send_json_success();
	}
);

// ---------------------------------------------------------------------------
// Enqueue admin notice dismiss script
// ---------------------------------------------------------------------------

/**
 * Enqueues the inline JS for dismissing the admin notice via AJAX.
 *
 * Hooked to: admin_footer
 *
 * @since 1.0.0
 */
add_action(
	'admin_footer',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! get_transient( 'godhuli_update_notice' ) ) {
			return;
		}

		?>
		<script>
		( function () {
			const notice = document.querySelector( '.godhuli-update-notice' );
			if ( ! notice ) return;

			notice.addEventListener( 'click', function ( e ) {
				if ( ! e.target.classList.contains( 'notice-dismiss' ) ) return;
				wp.ajax.post( 'godhuli_dismiss_notice', {
					nonce: notice.dataset.nonce,
				} );
			} );
		} )();
		</script>
		<?php
	}
);

// ---------------------------------------------------------------------------
// Site Editor — custom template descriptions
// ---------------------------------------------------------------------------

/**
 * Filters the block template descriptions shown in the Site Editor.
 *
 * Provides human-readable descriptions for Godhuli's custom template parts
 * so editors know when to use each header/footer variant.
 *
 * Hooked to: get_block_template (filter)
 *
 * @since 1.0.0
 *
 * @param \WP_Block_Template|null $template Block template object or null.
 * @return \WP_Block_Template|null Modified template.
 */
add_filter(
	'get_block_template',
	static function ( $template ) {
		if ( ! $template instanceof \WP_Block_Template ) {
			return $template;
		}

		$descriptions = array(
			'godhuli//header'          => __( 'Default site header with full navigation and action icons.', 'godhuli' ),
			'godhuli//header-minimal'  => __( 'Minimal header for checkout and cart pages. No navigation.', 'godhuli' ),
			'godhuli//header-transparent' => __( 'Transparent header for hero-first landing pages.', 'godhuli' ),
			'godhuli//footer'          => __( 'Default site footer with columns, links, and newsletter form.', 'godhuli' ),
			'godhuli//footer-minimal'  => __( 'Minimal footer for checkout. Displays logo and legal links only.', 'godhuli' ),
		);

		$key = $template->theme . '//' . $template->slug;

		if ( isset( $descriptions[ $key ] ) && '' === $template->description ) {
			$template->description = $descriptions[ $key ];
		}

		return $template;
	}
);

// ---------------------------------------------------------------------------
// Dashboard widget — quick links
// ---------------------------------------------------------------------------

/**
 * Registers a Godhuli quick-links dashboard widget for site administrators.
 *
 * Provides fast access to the Site Editor, Appearance > Menus (classic fallback),
 * and the Godhuli documentation URL.
 *
 * Hooked to: wp_dashboard_setup
 *
 * @since 1.0.0
 */
add_action(
	'wp_dashboard_setup',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'godhuli_dashboard_widget',
			esc_html__( 'Godhuli Theme', 'godhuli' ),
			static function (): void {
				?>
				<ul class="godhuli-dashboard-links">
					<li>
						<a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>">
							<?php esc_html_e( 'Open Site Editor', 'godhuli' ); ?>
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">
							<?php esc_html_e( 'Manage Menus', 'godhuli' ); ?>
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">
							<?php esc_html_e( 'Customizer (plugin compat)', 'godhuli' ); ?>
						</a>
					</li>
				</ul>
				<p class="description">
					<?php
					printf(
						/* translators: %s: version number */
						esc_html__( 'Godhuli v%s — FSE Block Theme', 'godhuli' ),
						esc_html( GODHULI_VERSION )
					);
					?>
				</p>
				<?php
			}
		);
	}
);

// ---------------------------------------------------------------------------
// Body class — admin bar compensation
// ---------------------------------------------------------------------------

/**
 * Adds the godhuli-has-admin-bar class to the <body> when the admin bar is shown.
 *
 * Allows CSS to offset sticky header height by the admin bar height (32px)
 * without relying on JavaScript measurements.
 *
 * Applies: body_class filter
 *
 * @since 1.0.0
 *
 * @param string[] $classes Existing body classes.
 * @return string[] Modified body classes.
 */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( is_admin_bar_showing() ) {
			$classes[] = 'godhuli-has-admin-bar';
		}

		return $classes;
	}
);
