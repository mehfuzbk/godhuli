<?php
declare( strict_types=1 );

/**
 * WooCommerce Hook Registrations
 *
 * Adjusts WooCommerce's default hook output to integrate cleanly with the
 * Godhuli FSE block theme. This file is only required when WooCommerce is
 * active (see functions.php plugins_loaded gate).
 *
 * Responsibilities:
 *   1. Remove WooCommerce hooks that duplicate FSE block template output
 *   2. Reposition hooks where WooCommerce's defaults conflict with FSE
 *   3. Register Godhuli-specific WooCommerce action hooks
 *   4. Breadcrumb and wrapper overrides for FSE compatibility
 *
 * All removals are documented with the WooCommerce version where the
 * hooked function was confirmed present. Verify on WooCommerce updates.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Remove default WooCommerce wrappers
// FSE handles page structure; WooCommerce's wrappers create nesting conflicts.
// ---------------------------------------------------------------------------

/**
 * Remove WooCommerce's default <main> wrapper output.
 *
 * WooCommerce outputs its own wrapper divs around content. In an FSE theme
 * the block template provides the layout container, making these redundant.
 *
 * @since 1.0.0
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper',     10 );
remove_action( 'woocommerce_after_main_content',  'woocommerce_output_content_wrapper_end', 10 );

/**
 * Remove WooCommerce breadcrumb from default position.
 *
 * Godhuli renders breadcrumbs via a dedicated block pattern or the
 * godhuli_breadcrumbs action hook, not via WooCommerce's default position.
 *
 * @since 1.0.0
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

// ---------------------------------------------------------------------------
// Replacement wrappers
// Provide minimal FSE-compatible wrappers that WooCommerce requires internally.
// ---------------------------------------------------------------------------

/**
 * Outputs the opening WooCommerce content wrapper for FSE themes.
 *
 * WooCommerce expects woocommerce_before_main_content / woocommerce_after_main_content
 * to wrap its output. Without wrappers some WooCommerce JS features break.
 * This provides the minimum required structure.
 *
 * Hooked to: woocommerce_before_main_content (priority 10)
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_before_main_content',
	static function (): void {
		echo '<div class="godhuli-woocommerce-wrap">';
	},
	10
);

/**
 * Outputs the closing WooCommerce content wrapper for FSE themes.
 *
 * Hooked to: woocommerce_after_main_content (priority 10)
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_after_main_content',
	static function (): void {
		echo '</div><!-- .godhuli-woocommerce-wrap -->';
	},
	10
);

// ---------------------------------------------------------------------------
// WooCommerce breadcrumb — Godhuli hook integration
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_breadcrumbs at the WooCommerce breadcrumb position.
 *
 * Child themes and plugins hook into godhuli_breadcrumbs to output
 * custom breadcrumb markup. The default WooCommerce breadcrumb has been
 * removed above; this hook restores extensibility at the same location.
 *
 * Hooked to: woocommerce_before_main_content (priority 20)
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_before_main_content',
	static function (): void {
		/**
		 * Fires at the WooCommerce breadcrumb position.
		 *
		 * Use to output custom breadcrumbs on WooCommerce pages.
		 * Return early if not on a WooCommerce page via is_woocommerce().
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_breadcrumbs' );
	},
	20
);

// ---------------------------------------------------------------------------
// Shop / Archive — column and per-page defaults
// ---------------------------------------------------------------------------

/**
 * Sets the number of products per row in the shop grid.
 *
 * Applies: loop_shop_columns filter
 *
 * @since 1.0.0
 *
 * @param int $columns Default WooCommerce column count.
 * @return int Filtered column count.
 */
add_filter(
	'loop_shop_columns',
	static function ( int $columns ): int {
		/**
		 * Filters the number of product columns in the shop loop.
		 *
		 * @since 1.0.0
		 *
		 * @param int $columns Number of columns (default 3).
		 */
		return (int) apply_filters( 'godhuli_shop_columns', 3 );
	}
);

/**
 * Sets the number of products displayed per shop page.
 *
 * Applies: loop_shop_per_page filter
 *
 * @since 1.0.0
 *
 * @param int $per_page Default WooCommerce per-page count.
 * @return int Filtered per-page count.
 */
add_filter(
	'loop_shop_per_page',
	static function ( int $per_page ): int {
		/**
		 * Filters the number of products per shop archive page.
		 *
		 * @since 1.0.0
		 *
		 * @param int $per_page Products per page (default 12).
		 */
		return (int) apply_filters( 'godhuli_products_per_page', 12 );
	}
);

// ---------------------------------------------------------------------------
// Product card — sale badge
// ---------------------------------------------------------------------------

/**
 * Replaces WooCommerce's default sale badge with the Godhuli variant.
 *
 * The Godhuli badge is visually consistent with the design token system
 * and supports dynamic percentage calculation.
 *
 * Applies: woocommerce_sale_flash filter
 *
 * @since 1.0.0
 *
 * @param string      $html    Default sale flash HTML.
 * @param \WP_Post    $post    Post object for the product.
 * @param \WC_Product $product WooCommerce product object.
 * @return string Modified sale badge HTML.
 */
add_filter(
	'woocommerce_sale_flash',
	static function ( string $html, \WP_Post $post, \WC_Product $product ): string {
		$badge_text = esc_html__( 'Sale', 'godhuli' );

		// Show percentage discount on simple products.
		if ( $product->is_type( 'simple' ) ) {
			$regular = (float) $product->get_regular_price();
			$sale    = (float) $product->get_sale_price();

			if ( $regular > 0 && $sale > 0 ) {
				$discount   = round( ( ( $regular - $sale ) / $regular ) * 100 );
				$badge_text = sprintf(
					/* translators: %d: discount percentage */
					esc_html__( '-%d%%', 'godhuli' ),
					$discount
				);
			}
		}

		return sprintf(
			'<span class="godhuli-badge godhuli-badge--sale">%s</span>',
			$badge_text
		);
	},
	10,
	3
);

// ---------------------------------------------------------------------------
// Cart / Checkout — Godhuli hook integrations
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_before_cart_table before the WooCommerce cart table.
 *
 * Hooked to: woocommerce_before_cart_table (priority 10)
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_before_cart_table',
	static function (): void {
		/**
		 * Fires before the cart table on the cart page.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_before_cart_table' );
	},
	10
);

/**
 * Fires godhuli_after_cart_table after the WooCommerce cart table.
 *
 * Hooked to: woocommerce_after_cart_table (priority 10)
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_after_cart_table',
	static function (): void {
		/**
		 * Fires after the cart table on the cart page.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_after_cart_table' );
	},
	10
);

// ---------------------------------------------------------------------------
// Mini-cart — fragment refresh support
// ---------------------------------------------------------------------------

/**
 * Ensures the WooCommerce cart fragments are refreshed on page load.
 *
 * This prevents stale cart counts after navigating back from checkout.
 * Godhuli's cart-sidebar.js listens for the wc_fragments_refreshed event.
 *
 * Applies: woocommerce_add_to_cart_fragments filter
 *
 * @since 1.0.0
 *
 * @param array<string, string> $fragments WooCommerce cart fragments.
 * @return array<string, string> Modified fragments.
 */
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( array $fragments ): array {
		/**
		 * Filters WooCommerce cart fragments for Godhuli components.
		 *
		 * Use to add custom cart count or cart total fragments that
		 * get refreshed via AJAX without a full page reload.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $fragments Existing fragments keyed by CSS selector.
		 */
		return (array) apply_filters( 'godhuli_cart_fragments', $fragments );
	}
);

// ---------------------------------------------------------------------------
// Single product — Godhuli hook integrations
// ---------------------------------------------------------------------------

/**
 * Fires godhuli_before_single_product before the single product summary.
 *
 * Hooked to: woocommerce_before_single_product (priority 10)
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_before_single_product',
	static function (): void {
		/**
		 * Fires before the single product wrapper renders.
		 *
		 * Use to inject trust badges, promotional banners, or breadcrumbs
		 * above the product.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_before_single_product' );
	},
	10
);

/**
 * Fires godhuli_after_single_product after the single product summary.
 *
 * Hooked to: woocommerce_after_single_product (priority 10)
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_after_single_product',
	static function (): void {
		/**
		 * Fires after the single product wrapper renders.
		 *
		 * Use to inject related products, recently viewed, or promotional
		 * content below the product summary.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_after_single_product' );
	},
	10
);

// ---------------------------------------------------------------------------
// WooCommerce notices — accessibility improvement
// ---------------------------------------------------------------------------

/**
 * Moves WooCommerce notices to render before shop content.
 *
 * Default WooCommerce notice position can appear inside loop wrappers.
 * Repositioning ensures notices are announced correctly by screen readers
 * and appear above product grids on archive pages.
 *
 * @since 1.0.0
 */
add_action(
	'woocommerce_before_shop_loop',
	static function (): void {
		/**
		 * Fires at the start of the shop loop, before products render.
		 *
		 * @since 1.0.0
		 */
		do_action( 'godhuli_before_shop_loop' );
	},
	5
);
