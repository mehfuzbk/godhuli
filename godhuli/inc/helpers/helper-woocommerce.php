<?php
declare( strict_types=1 );

/**
 * WooCommerce Helper Functions
 *
 * Procedural utility functions for WooCommerce template output and
 * product data retrieval. Used by block patterns, hooks, and the
 * Godhuli_WooCommerce class.
 *
 * All functions guard against WooCommerce being absent via class_exists().
 * Functions are wrapped in function_exists() for child-theme overridability.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// WooCommerce availability guard
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_is_woocommerce_active' ) ) {
	/**
	 * Returns true if WooCommerce is active and its main class exists.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	function godhuli_is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}
}

// ---------------------------------------------------------------------------
// Cart helpers
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_cart_count' ) ) {
	/**
	 * Returns the current cart item count.
	 *
	 * Returns 0 when WooCommerce is inactive or cart is not yet initialised.
	 *
	 * @since 1.0.0
	 *
	 * @return int Number of items in the cart.
	 */
	function godhuli_cart_count(): int {
		if ( ! godhuli_is_woocommerce_active() ) {
			return 0;
		}

		if ( ! isset( WC()->cart ) ) {
			return 0;
		}

		return (int) WC()->cart->get_cart_contents_count();
	}
}

if ( ! function_exists( 'godhuli_cart_total' ) ) {
	/**
	 * Returns the current cart total as a formatted price string.
	 *
	 * Returns an empty string when WooCommerce is inactive.
	 *
	 * @since 1.0.0
	 *
	 * @return string Formatted cart total (e.g. '$42.00').
	 */
	function godhuli_cart_total(): string {
		if ( ! godhuli_is_woocommerce_active() ) {
			return '';
		}

		if ( ! isset( WC()->cart ) ) {
			return '';
		}

		return WC()->cart->get_cart_total();
	}
}

if ( ! function_exists( 'godhuli_cart_url' ) ) {
	/**
	 * Returns the WooCommerce cart page URL.
	 *
	 * Falls back to home_url('/') when WooCommerce is inactive.
	 *
	 * @since 1.0.0
	 *
	 * @return string Cart page URL.
	 */
	function godhuli_cart_url(): string {
		if ( ! godhuli_is_woocommerce_active() ) {
			return home_url( '/' );
		}

		return (string) wc_get_cart_url();
	}
}

if ( ! function_exists( 'godhuli_checkout_url' ) ) {
	/**
	 * Returns the WooCommerce checkout page URL.
	 *
	 * Falls back to home_url('/') when WooCommerce is inactive.
	 *
	 * @since 1.0.0
	 *
	 * @return string Checkout page URL.
	 */
	function godhuli_checkout_url(): string {
		if ( ! godhuli_is_woocommerce_active() ) {
			return home_url( '/' );
		}

		return (string) wc_get_checkout_url();
	}
}

// ---------------------------------------------------------------------------
// Product helpers
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_get_product' ) ) {
	/**
	 * Returns a WC_Product object from a post ID, WP_Post, or the global $post.
	 *
	 * @since 1.0.0
	 *
	 * @param int|\WP_Post|null $post Optional. Post ID or object. Defaults to global $post.
	 * @return \WC_Product|false WC_Product on success, false otherwise.
	 */
	function godhuli_get_product( $post = null ) {
		if ( ! godhuli_is_woocommerce_active() ) {
			return false;
		}

		$post_id = $post instanceof \WP_Post ? $post->ID : (int) ( $post ?? get_the_ID() );

		return wc_get_product( $post_id );
	}
}

if ( ! function_exists( 'godhuli_product_badge' ) ) {
	/**
	 * Outputs the product badge (sale, new, out of stock) for a product.
	 *
	 * Renders nothing if no badge condition is met.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product WooCommerce product object.
	 * @return void
	 */
	function godhuli_product_badge( \WC_Product $product ): void {
		if ( ! $product->is_in_stock() ) {
			printf(
				'<span class="godhuli-badge godhuli-badge--outofstock">%s</span>',
				esc_html__( 'Out of stock', 'godhuli' )
			);
			return;
		}

		if ( $product->is_on_sale() ) {
			// Sale badge is handled via woocommerce_sale_flash filter in hooks-woocommerce.php.
			echo wc_get_product_sale_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC function returns safe HTML.
		}
	}
}

if ( ! function_exists( 'godhuli_product_image' ) ) {
	/**
	 * Outputs the product image with Godhuli lazy-load attributes.
	 *
	 * Uses the godhuli_product_card_image_size filter to resolve size.
	 * Falls back to the WooCommerce placeholder image when no image is set.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product   WooCommerce product object.
	 * @param string      $size      Image size slug (default: godhuli-product-card-600x600).
	 * @param string[]    $attr_html Additional HTML attributes for the <img> tag.
	 * @return void
	 */
	function godhuli_product_image( \WC_Product $product, string $size = '', array $attr_html = array() ): void {
		if ( '' === $size ) {
			/**
			 * Filters the image size used for product card thumbnails.
			 *
			 * @since 1.0.0
			 *
			 * @param string      $size    Image size slug.
			 * @param \WC_Product $product Current product.
			 */
			$size = (string) apply_filters( 'godhuli_product_card_image_size', 'godhuli-product-card-600x600', $product );
		}

		$image_id = $product->get_image_id();

		if ( $image_id ) {
			$default_attr = array(
				'class'   => 'godhuli-product-card__image',
				'loading' => 'lazy',
				'alt'     => wp_strip_all_tags( $product->get_name() ),
			);
			echo wp_get_attachment_image( (int) $image_id, $size, false, array_merge( $default_attr, $attr_html ) );
		} else {
			printf(
				'<img src="%s" alt="%s" class="godhuli-product-card__image godhuli-product-card__image--placeholder" loading="lazy" />',
				esc_url( wc_placeholder_img_src( $size ) ),
				esc_attr( wp_strip_all_tags( $product->get_name() ) )
			);
		}
	}
}

if ( ! function_exists( 'godhuli_product_price_html' ) ) {
	/**
	 * Returns the product price HTML with Godhuli wrapper.
	 *
	 * Wraps WooCommerce's get_price_html() in a <span> for consistent
	 * styling without overriding the WooCommerce price filter chain.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product WooCommerce product object.
	 * @return string Price HTML string.
	 */
	function godhuli_product_price_html( \WC_Product $product ): string {
		$price_html = $product->get_price_html();

		if ( '' === $price_html ) {
			return '';
		}

		return sprintf(
			'<span class="godhuli-product-card__price">%s</span>',
			$price_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC function returns safe HTML.
		);
	}
}

// ---------------------------------------------------------------------------
// Stock status helper
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_stock_status_label' ) ) {
	/**
	 * Returns a translated stock status label for a product.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product WooCommerce product object.
	 * @return string Translated stock status string.
	 */
	function godhuli_stock_status_label( \WC_Product $product ): string {
		if ( $product->is_in_stock() ) {
			$availability = $product->get_availability();
			return $availability['availability'] ?: esc_html__( 'In stock', 'godhuli' );
		}

		return esc_html__( 'Out of stock', 'godhuli' );
	}
}

// ---------------------------------------------------------------------------
// WooCommerce page detection
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_is_wc_page' ) ) {
	/**
	 * Returns true on any WooCommerce storefront page.
	 *
	 * Combines all WC page checks in one call for use in conditionals
	 * and asset enqueue guards.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if the current page is a WooCommerce page.
	 */
	function godhuli_is_wc_page(): bool {
		if ( ! godhuli_is_woocommerce_active() ) {
			return false;
		}

		return is_woocommerce()
			|| is_cart()
			|| is_checkout()
			|| is_account_page()
			|| is_wc_endpoint_url();
	}
}

// ---------------------------------------------------------------------------
// Mini-cart HTML
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_mini_cart_html' ) ) {
	/**
	 * Returns the WooCommerce mini-cart HTML fragment.
	 *
	 * Used by the cart-sidebar Interactivity API block to render the
	 * cart contents inside the slide-over panel.
	 *
	 * @since 1.0.0
	 *
	 * @return string Mini-cart HTML or empty string if WooCommerce inactive.
	 */
	function godhuli_mini_cart_html(): string {
		if ( ! godhuli_is_woocommerce_active() ) {
			return '';
		}

		ob_start();
		woocommerce_mini_cart();
		return (string) ob_get_clean();
	}
}
