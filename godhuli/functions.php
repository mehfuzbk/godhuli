<?php
declare( strict_types=1 );

/**
 * Godhuli Theme — Bootstrap
 *
 * This file is the theme entry point. It defines constants, performs
 * environment checks, requires class files, helper files, and hook files,
 * then instantiates each class. No business logic belongs here.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------

define( 'GODHULI_VERSION',     '1.0.0' );
define( 'GODHULI_MIN_PHP',     '8.2' );
define( 'GODHULI_MIN_WP',      '7.0' );
define( 'GODHULI_MIN_WC',      '10.7.0' );
define( 'GODHULI_TEXT_DOMAIN', 'godhuli' );
define( 'GODHULI_DIR',         get_template_directory() );
define( 'GODHULI_URI',         get_template_directory_uri() );
define( 'GODHULI_ASSETS_DIR',  GODHULI_DIR . '/assets' );
define( 'GODHULI_ASSETS_URI',  GODHULI_URI . '/assets' );
define( 'GODHULI_INC_DIR',     GODHULI_DIR . '/inc' );
define( 'GODHULI_BLOCKS_DIR',  GODHULI_DIR . '/blocks' );

// ---------------------------------------------------------------------------
// PHP version gate
// ---------------------------------------------------------------------------

if ( version_compare( PHP_VERSION, GODHULI_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: minimum PHP version, 2: current PHP version. */
						__( 'Godhuli requires PHP %1$s or higher. Your server is running PHP %2$s. Please upgrade PHP or contact your host.', 'godhuli' ),
						GODHULI_MIN_PHP,
						PHP_VERSION
					)
				)
			);
		}
	);
	return;
}

// ---------------------------------------------------------------------------
// WordPress version gate
// ---------------------------------------------------------------------------

if ( version_compare( $GLOBALS['wp_version'], GODHULI_MIN_WP, '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: minimum WordPress version, 2: current WordPress version. */
						__( 'Godhuli requires WordPress %1$s or higher. You are running WordPress %2$s.', 'godhuli' ),
						GODHULI_MIN_WP,
						$GLOBALS['wp_version']
					)
				)
			);
		}
	);
	return;
}

// ---------------------------------------------------------------------------
// Core classes
// ---------------------------------------------------------------------------

require_once GODHULI_INC_DIR . '/classes/class-godhuli-setup.php';
require_once GODHULI_INC_DIR . '/classes/class-godhuli-enqueue.php';
require_once GODHULI_INC_DIR . '/classes/class-godhuli-security.php';
require_once GODHULI_INC_DIR . '/classes/class-godhuli-accessibility.php';
require_once GODHULI_INC_DIR . '/classes/class-godhuli-performance.php';
require_once GODHULI_INC_DIR . '/classes/class-godhuli-blocks.php';
require_once GODHULI_INC_DIR . '/classes/class-godhuli-patterns.php';

// WooCommerce class is always required; instantiation is gated on plugins_loaded.
require_once GODHULI_INC_DIR . '/classes/class-godhuli-woocommerce.php';

// ---------------------------------------------------------------------------
// Helper files (side-effect-free function libraries)
// ---------------------------------------------------------------------------

require_once GODHULI_INC_DIR . '/helpers/helper-template.php';
require_once GODHULI_INC_DIR . '/helpers/helper-woocommerce.php';
require_once GODHULI_INC_DIR . '/helpers/helper-schema.php';

// ---------------------------------------------------------------------------
// Hook registration files
// ---------------------------------------------------------------------------

require_once GODHULI_INC_DIR . '/hooks/hooks-header.php';
require_once GODHULI_INC_DIR . '/hooks/hooks-footer.php';
require_once GODHULI_INC_DIR . '/hooks/hooks-admin.php';

// ---------------------------------------------------------------------------
// Class instantiation — each constructor self-registers its own hooks
// ---------------------------------------------------------------------------

new Godhuli_Setup();
new Godhuli_Enqueue();
new Godhuli_Security();
new Godhuli_Accessibility();
new Godhuli_Performance();
new Godhuli_Blocks();
new Godhuli_Patterns();

/**
 * Instantiate WooCommerce-dependent classes after all plugins have loaded.
 * This ensures class_exists('WooCommerce') is reliable.
 *
 * @since 1.0.0
 */
add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		new Godhuli_WooCommerce();

		require_once GODHULI_INC_DIR . '/hooks/hooks-woocommerce.php';
	},
	10
);
