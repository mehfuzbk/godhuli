<?php
declare( strict_types=1 );

/**
 * Godhuli_WooCommerce
 *
 * Manages all WooCommerce integration for the Godhuli theme:
 * template variant selection, hook bridge for block-incompatible features,
 * HPOS compatibility enforcement, and mini cart behaviour.
 *
 * This class is only instantiated when WooCommerce is active (see functions.php).
 * All methods guard against WooCommerce being absent.
 *
 * WooCommerce theme supports are declared in Godhuli_Setup::add_theme_supports()
 * on after_setup_theme per §23-WC2, not here.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_WooCommerce
 *
 * @since 1.0.0
 */
class Godhuli_WooCommerce {

	/**
	 * Constructor — registers all WooCommerce hooks.
	 *
	 * Only runs when WooCommerce is confirmed active (plugins_loaded guard
	 * in functions.php ensures class_exists('WooCommerce') is true here).
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Header/footer variant selection for WooCommerce pages.
		add_filter( 'godhuli_header_variant', array( $this, 'set_checkout_header_variant' ), 10, 2 );
		add_filter( 'godhuli_footer_variant', array( $this, 'set_checkout_footer_variant' ), 10, 2 );

		// Declare HPOS (High Performance Order Storage) compatibility.
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );

		// Declare Cart and Checkout Blocks compatibility.
		add_action( 'before_woocommerce_init', array( $this, 'declare_cart_checkout_blocks_compatibility' ) );

		// Add theme-specific WooCommerce image sizes.
		add_filter( 'woocommerce_get_image_size_single',     array( $this, 'set_single_product_image_size' ) );
		add_filter( 'woocommerce_get_image_size_gallery_thumbnail', array( $this, 'set_gallery_thumbnail_size' ) );
		add_filter( 'woocommerce_get_image_size_thumbnail',  array( $this, 'set_product_thumbnail_size' ) );

		// Product card image size filter.
		add_filter( 'godhuli_product_card_image_size', array( $this, 'default_product_card_image_size' ), 10, 2 );

		// Add product schema markup via the godhuli_schema_markup filter.
		add_filter( 'godhuli_schema_markup', array( $this, 'add_product_schema' ), 10, 2 );
	}

	// -----------------------------------------------------------------------
	// Public methods — filters
	// -----------------------------------------------------------------------

	/**
	 * Forces the minimal header variant on checkout and cart pages.
	 *
	 * Per Rule H-3: checkout and cart must always use header-minimal.html.
	 * This is enforced by filter, not by the Site Editor, ensuring it
	 * cannot be accidentally overridden by users.
	 *
	 * Filters: godhuli_header_variant
	 *
	 * @since 1.0.0
	 *
	 * @param string $variant Current header variant slug.
	 * @param string $context Context identifier.
	 * @return string Modified variant slug.
	 */
	public function set_checkout_header_variant( string $variant, string $context ): string {
		if ( is_checkout() || is_cart() || is_wc_endpoint_url( 'order-received' ) ) {
			return 'header-minimal';
		}

		return $variant;
	}

	/**
	 * Forces the minimal footer variant on checkout and order confirmation pages.
	 *
	 * Per Rule F-6.
	 *
	 * Filters: godhuli_footer_variant
	 *
	 * @since 1.0.0
	 *
	 * @param string $variant Current footer variant slug.
	 * @param string $context Context identifier.
	 * @return string Modified variant slug.
	 */
	public function set_checkout_footer_variant( string $variant, string $context ): string {
		if ( is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
			return 'footer-minimal';
		}

		return $variant;
	}

	/**
	 * Declares compatibility with WooCommerce HPOS.
	 *
	 * HPOS (High Performance Order Storage) is assumed default in
	 * WooCommerce 10.7.0 (§A6). This declaration prevents admin warnings.
	 *
	 * Hooked to: before_woocommerce_init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function declare_hpos_compatibility(): void {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			GODHULI_DIR . '/functions.php',
			true
		);
	}

	/**
	 * Declares compatibility with Cart and Checkout Blocks.
	 *
	 * Required for WooCommerce to enable block-based cart/checkout
	 * without showing compatibility notices (§A10, Rule WC-6).
	 *
	 * Hooked to: before_woocommerce_init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function declare_cart_checkout_blocks_compatibility(): void {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'cart_checkout_blocks',
			GODHULI_DIR . '/functions.php',
			true
		);
	}

	/**
	 * Sets the WooCommerce single product main image size to the theme size.
	 *
	 * Maps to godhuli-product-gallery-1200x1200 (§27 image sizes).
	 *
	 * Filters: woocommerce_get_image_size_single
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, int|bool> $size WooCommerce image size array.
	 * @return array<string, int|bool> Modified size.
	 */
	public function set_single_product_image_size( array $size ): array {
		$size['width']  = 1200;
		$size['height'] = 1200;
		$size['crop']   = 1;

		return $size;
	}

	/**
	 * Sets the WooCommerce gallery thumbnail size.
	 *
	 * Maps to godhuli-product-card-600x600 for gallery thumbnail strips.
	 *
	 * Filters: woocommerce_get_image_size_gallery_thumbnail
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, int|bool> $size WooCommerce image size array.
	 * @return array<string, int|bool> Modified size.
	 */
	public function set_gallery_thumbnail_size( array $size ): array {
		$size['width']  = 120;
		$size['height'] = 120;
		$size['crop']   = 1;

		return $size;
	}

	/**
	 * Sets the WooCommerce catalog thumbnail size.
	 *
	 * Maps to godhuli-product-card-600x600 for grid cards.
	 *
	 * Filters: woocommerce_get_image_size_thumbnail
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, int|bool> $size WooCommerce image size array.
	 * @return array<string, int|bool> Modified size.
	 */
	public function set_product_thumbnail_size( array $size ): array {
		$size['width']  = 600;
		$size['height'] = 600;
		$size['crop']   = 1;

		return $size;
	}

	/**
	 * Default image size for product cards.
	 *
	 * Returns the godhuli product card image size slug.
	 *
	 * Filters: godhuli_product_card_image_size
	 *
	 * @since 1.0.0
	 *
	 * @param string      $size    Current size slug.
	 * @param \WC_Product $product Current product object.
	 * @return string Image size slug.
	 */
	public function default_product_card_image_size( string $size, \WC_Product $product ): string {
		return 'godhuli-product-card-600x600';
	}

	/**
	 * Adds product Schema.org markup via the godhuli_schema_markup filter.
	 *
	 * Filters: godhuli_schema_markup
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $schema  Existing schema data.
	 * @param string               $context Schema context identifier.
	 * @return array<string, mixed> Modified schema.
	 */
	public function add_product_schema( array $schema, string $context ): array {
		if ( 'product' !== $context || ! is_product() ) {
			return $schema;
		}

		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return $schema;
		}

		$schema['@type']       = 'Product';
		$schema['name']        = wp_strip_all_tags( $product->get_name() );
		$schema['description'] = wp_strip_all_tags( $product->get_short_description() );
		$schema['sku']         = $product->get_sku();

		if ( $product->get_image_id() ) {
			$schema['image'] = wp_get_attachment_url( $product->get_image_id() );
		}

		if ( $product->get_price() ) {
			$schema['offers'] = array(
				'@type'         => 'Offer',
				'price'         => $product->get_price(),
				'priceCurrency' => get_woocommerce_currency(),
				'availability'  => $product->is_in_stock()
					? 'https://schema.org/InStock'
					: 'https://schema.org/OutOfStock',
				'url'           => esc_url( get_permalink( $product->get_id() ) ),
			);
		}

		return $schema;
	}
}
