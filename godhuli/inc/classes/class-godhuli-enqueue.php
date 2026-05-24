<?php
declare( strict_types=1 );

/**
 * Godhuli_Enqueue
 *
 * Handles all frontend and editor asset registration and enqueueing.
 * Implements conditional loading for WooCommerce styles (Rule P-3),
 * defer/async strategies per §25-P2, and content-hash versioning.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_Enqueue
 *
 * @since 1.0.0
 */
class Godhuli_Enqueue {

	/**
	 * Constructor — registers all enqueue hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts',      array( $this, 'enqueue_frontend_styles' ) );
		add_action( 'wp_enqueue_scripts',      array( $this, 'enqueue_frontend_scripts' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
	}

	// -----------------------------------------------------------------------
	// Public methods
	// -----------------------------------------------------------------------

	/**
	 * Enqueues all frontend stylesheets.
	 *
	 * Loading order:
	 *   1. wp-block-library  (WordPress core — always present)
	 *   2. godhuli-style     (main theme CSS — all pages)
	 *   3. godhuli-woocommerce (WC CSS — WooCommerce pages only, Rule P-3)
	 *
	 * Hooked to: wp_enqueue_scripts
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_frontend_styles(): void {

		// Main theme stylesheet.
		$this->enqueue_style(
			'godhuli-style',
			'/css/build/main.min.css',
			array( 'wp-block-library' )
		);

		// WooCommerce stylesheet — loaded only on WooCommerce pages (Rule P-3).
		if ( $this->is_woocommerce_page() ) {
			$this->enqueue_style(
				'godhuli-woocommerce',
				'/css/build/woocommerce.min.css',
				array( 'godhuli-style' )
			);
		}
	}

	/**
	 * Enqueues all frontend JavaScript modules.
	 *
	 * Strategy per §13 / §25-P2:
	 *   - navigation.js → async  (critical UX, must not wait for other scripts)
	 *   - all others    → defer  (non-critical, deferred execution)
	 *
	 * Scripts using the WordPress Interactivity API declare wp-interactivity
	 * as a dependency. The Interactivity API is assumed stable in WP 7.x (§A7).
	 *
	 * Hooked to: wp_enqueue_scripts
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_frontend_scripts(): void {

		// Navigation — async (critical mobile nav and keyboard traps).
		$this->enqueue_script(
			'godhuli-navigation',
			'/js/build/navigation.min.js',
			array( 'wp-interactivity' ),
			'async'
		);

		// Mini cart drawer — defer (all pages, WC-ready).
		$this->enqueue_script(
			'godhuli-cart-sidebar',
			'/js/build/cart-sidebar.min.js',
			array( 'wp-interactivity' ),
			'defer'
		);

		// Search modal — defer (all pages).
		$this->enqueue_script(
			'godhuli-search',
			'/js/build/search.min.js',
			array( 'wp-interactivity' ),
			'defer'
		);

		// Sticky header scroll enhancement — defer (all pages).
		$this->enqueue_script(
			'godhuli-sticky-header',
			'/js/build/sticky-header.min.js',
			array(),
			'defer'
		);

		// Back to top — defer (all pages).
		$this->enqueue_script(
			'godhuli-back-to-top',
			'/js/build/back-to-top.min.js',
			array( 'wp-interactivity' ),
			'defer'
		);

		// Product gallery — defer, single product pages only.
		if ( function_exists( 'is_product' ) && is_product() ) {
			$this->enqueue_script(
				'godhuli-product-gallery',
				'/js/build/product-gallery.min.js',
				array(),
				'defer'
			);
		}

		// Pass localised data required by JS modules.
		$this->localize_scripts();
	}

	/**
	 * Enqueues assets loaded exclusively in the block editor.
	 *
	 * The block editor stylesheet (editor.min.css) mirrors frontend design
	 * tokens so the editing viewport closely matches the rendered output.
	 * This is separate from add_editor_style() in Godhuli_Setup, which
	 * targets the editor canvas. This hook targets the editor UI itself.
	 *
	 * Hooked to: enqueue_block_editor_assets
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_editor_assets(): void {
		$this->enqueue_style(
			'godhuli-editor',
			'/css/build/editor.min.css',
			array( 'wp-block-editor' )
		);
	}

	// -----------------------------------------------------------------------
	// Private helpers
	// -----------------------------------------------------------------------

	/**
	 * Enqueues a theme stylesheet if the build file exists.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $handle       Script handle name.
	 * @param string   $asset_path   Path relative to GODHULI_ASSETS_DIR / GODHULI_ASSETS_URI.
	 * @param string[] $dependencies Dependency handle array.
	 * @return void
	 */
	private function enqueue_style( string $handle, string $asset_path, array $dependencies = array() ): void {
		$file_path = GODHULI_ASSETS_DIR . $asset_path;
		$file_uri  = GODHULI_ASSETS_URI . $asset_path;

		if ( ! file_exists( $file_path ) ) {
			return;
		}

		wp_enqueue_style(
			$handle,
			$file_uri,
			$dependencies,
			$this->get_asset_version( $file_path )
		);
	}

	/**
	 * Enqueues a theme script if the build file exists.
	 *
	 * All scripts are loaded in the footer with either defer or async strategy.
	 * Per §25-P2, no render-blocking scripts are permitted.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $handle       Script handle name.
	 * @param string   $asset_path   Path relative to GODHULI_ASSETS_DIR / GODHULI_ASSETS_URI.
	 * @param string[] $dependencies Dependency handle array.
	 * @param string   $strategy     Loading strategy: 'defer' or 'async'.
	 * @return void
	 */
	private function enqueue_script(
		string $handle,
		string $asset_path,
		array $dependencies = array(),
		string $strategy = 'defer'
	): void {
		$file_path = GODHULI_ASSETS_DIR . $asset_path;
		$file_uri  = GODHULI_ASSETS_URI . $asset_path;

		if ( ! file_exists( $file_path ) ) {
			return;
		}

		$allowed_strategies = array( 'defer', 'async' );
		$strategy           = in_array( $strategy, $allowed_strategies, true ) ? $strategy : 'defer';

		wp_enqueue_script(
			$handle,
			$file_uri,
			$dependencies,
			$this->get_asset_version( $file_path ),
			array(
				'strategy'  => $strategy,
				'in_footer' => true,
			)
		);
	}

	/**
	 * Passes PHP data to JavaScript via wp_localize_script.
	 *
	 * All JS modules read from the `godhuli` global object.
	 * Nonces are generated per-request to prevent CSRF. (§26-S3)
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function localize_scripts(): void {
		if ( ! wp_script_is( 'godhuli-navigation', 'enqueued' ) &&
			 ! wp_script_is( 'godhuli-cart-sidebar', 'enqueued' ) ) {
			return;
		}

		$localize_handle = wp_script_is( 'godhuli-navigation', 'enqueued' )
			? 'godhuli-navigation'
			: 'godhuli-cart-sidebar';

		wp_localize_script(
			$localize_handle,
			'godhuliData',
			array(
				'ajaxUrl'   => esc_url( admin_url( 'admin-ajax.php' ) ),
				'restUrl'   => esc_url( rest_url( 'godhuli/v1/' ) ),
				'nonce'     => wp_create_nonce( 'godhuli_frontend' ),
				'cartNonce' => wp_create_nonce( 'woocommerce-cart' ),
				'isRtl'     => is_rtl(),
				'strings'   => array(
					'openMenu'    => esc_html__( 'Open menu', 'godhuli' ),
					'closeMenu'   => esc_html__( 'Close menu', 'godhuli' ),
					'openCart'    => esc_html__( 'Open shopping cart', 'godhuli' ),
					'closeCart'   => esc_html__( 'Close shopping cart', 'godhuli' ),
					'openSearch'  => esc_html__( 'Open search', 'godhuli' ),
					'closeSearch' => esc_html__( 'Close search', 'godhuli' ),
					'backToTop'   => esc_html__( 'Back to top', 'godhuli' ),
				),
			)
		);
	}

	/**
	 * Returns the version string for a given asset file.
	 *
	 * In WP_DEBUG mode, uses the file modification timestamp for immediate
	 * cache busting during development. In production, uses GODHULI_VERSION.
	 * The build pipeline may replace GODHULI_VERSION with a content hash.
	 *
	 * @since 1.0.0
	 *
	 * @param string $file_path Absolute filesystem path to the asset.
	 * @return string Version string.
	 */
	private function get_asset_version( string $file_path ): string {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( $file_path ) ) {
			return (string) filemtime( $file_path );
		}

		return GODHULI_VERSION;
	}

	/**
	 * Determines whether the current request is a WooCommerce page.
	 *
	 * Covers shop archive, product archive, single product, cart, checkout,
	 * and My Account pages. WooCommerce functions may not exist if the plugin
	 * is not active — all calls are guarded with function_exists().
	 *
	 * Used by enqueue_frontend_styles() to conditionally load WC CSS (Rule P-3).
	 *
	 * @since 1.0.0
	 * @return bool True if on a WooCommerce-related page.
	 */
	private function is_woocommerce_page(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}

		return is_woocommerce()
			|| is_cart()
			|| is_checkout()
			|| is_account_page()
			|| is_wc_endpoint_url();
	}
}
