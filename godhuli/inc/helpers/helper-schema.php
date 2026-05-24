<?php
declare( strict_types=1 );

/**
 * Schema.org Helper Functions
 *
 * Builds and outputs Schema.org structured data (JSON-LD) for the
 * Godhuli theme. Structured data improves search engine understanding
 * of page content and enables rich results.
 *
 * Architecture:
 *   - godhuli_output_schema()     → called on wp_head, dispatches by context
 *   - godhuli_build_schema()      → assembles the schema array for a context
 *   - Individual build functions  → one per schema type (WebSite, WebPage, etc.)
 *   - godhuli_schema_markup filter → allows Godhuli_WooCommerce (and child themes)
 *                                    to extend the schema array
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Schema output — wp_head hook
// ---------------------------------------------------------------------------

/**
 * Outputs JSON-LD structured data in the document <head>.
 *
 * Hooked to: wp_head (priority 1 — before other head output)
 *
 * @since 1.0.0
 */
add_action(
	'wp_head',
	static function (): void {
		$schema = godhuli_build_schema();

		if ( empty( $schema ) ) {
			return;
		}

		$json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );

		if ( false === $json ) {
			return;
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			$json // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded, not HTML.
		);
	},
	1
);

// ---------------------------------------------------------------------------
// Schema builder — dispatches by page context
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_build_schema' ) ) {
	/**
	 * Builds the schema array for the current page context.
	 *
	 * Determines the schema type from WordPress conditional tags, assembles
	 * the base array, then applies the godhuli_schema_markup filter to allow
	 * extensions (e.g. Godhuli_WooCommerce adds Product schema).
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> Schema.org data array (ready for json_encode).
	 */
	function godhuli_build_schema(): array {
		$context = godhuli_schema_context();

		if ( '' === $context ) {
			return array();
		}

		switch ( $context ) {
			case 'website':
				$schema = godhuli_schema_website();
				break;

			case 'article':
				$schema = godhuli_schema_article();
				break;

			case 'product':
				$schema = godhuli_schema_product_stub();
				break;

			case 'breadcrumb':
				$schema = godhuli_schema_breadcrumb();
				break;

			default:
				$schema = godhuli_schema_webpage();
				break;
		}

		/**
		 * Filters the assembled schema array before JSON encoding.
		 *
		 * Use this filter to extend or modify schema data. Godhuli_WooCommerce
		 * uses this hook to add WC_Product data to Product pages.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed> $schema  Schema data array.
		 * @param string               $context Schema context identifier.
		 */
		$schema = (array) apply_filters( 'godhuli_schema_markup', $schema, $context );

		return $schema;
	}
}

// ---------------------------------------------------------------------------
// Context detection
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_schema_context' ) ) {
	/**
	 * Returns a string identifier for the current page schema context.
	 *
	 * @since 1.0.0
	 *
	 * @return string Context slug: 'website', 'article', 'product', 'breadcrumb', 'webpage', or ''.
	 */
	function godhuli_schema_context(): string {
		if ( is_front_page() ) {
			return 'website';
		}

		if ( is_singular( 'post' ) ) {
			return 'article';
		}

		if ( class_exists( 'WooCommerce' ) && is_product() ) {
			return 'product';
		}

		if ( is_archive() || is_category() || is_tag() || is_tax() ) {
			return 'breadcrumb';
		}

		if ( is_singular() || is_page() ) {
			return 'webpage';
		}

		return '';
	}
}

// ---------------------------------------------------------------------------
// Schema type builders
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_schema_website' ) ) {
	/**
	 * Builds the WebSite schema for the front page.
	 *
	 * Includes SearchAction for site search rich results.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> WebSite schema array.
	 */
	function godhuli_schema_website(): array {
		return array(
			'@context' => 'https://schema.org',
			'@type'    => 'WebSite',
			'name'     => wp_strip_all_tags( get_bloginfo( 'name' ) ),
			'url'      => esc_url( home_url( '/' ) ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => esc_url( home_url( '/' ) ) . '?s={search_term_string}',
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}
}

if ( ! function_exists( 'godhuli_schema_webpage' ) ) {
	/**
	 * Builds the WebPage schema for generic singular pages.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> WebPage schema array.
	 */
	function godhuli_schema_webpage(): array {
		return array(
			'@context'    => 'https://schema.org',
			'@type'       => 'WebPage',
			'name'        => wp_strip_all_tags( get_the_title() ),
			'url'         => esc_url( get_permalink() ),
			'description' => wp_strip_all_tags( get_the_excerpt() ),
		);
	}
}

if ( ! function_exists( 'godhuli_schema_article' ) ) {
	/**
	 * Builds the Article schema for single blog posts.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> Article schema array.
	 */
	function godhuli_schema_article(): array {
		global $post;

		if ( ! $post instanceof \WP_Post ) {
			return godhuli_schema_webpage();
		}

		$schema = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'url'              => esc_url( get_permalink( $post ) ),
			'datePublished'    => esc_attr( get_the_date( DATE_W3C, $post ) ),
			'dateModified'     => esc_attr( get_the_modified_date( DATE_W3C, $post ) ),
			'description'      => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => esc_html( get_the_author_meta( 'display_name', $post->post_author ) ),
				'url'   => esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID', $post->post_author ) ) ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => wp_strip_all_tags( get_bloginfo( 'name' ) ),
				'url'   => esc_url( home_url( '/' ) ),
			),
		);

		// Add featured image if present.
		$thumbnail_id = get_post_thumbnail_id( $post );
		if ( $thumbnail_id ) {
			$thumbnail_url = wp_get_attachment_image_url( $thumbnail_id, 'full' );
			if ( $thumbnail_url ) {
				$schema['image'] = esc_url( $thumbnail_url );
			}
		}

		// Add organization logo if custom logo is set.
		$logo_id = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$logo_url = wp_get_attachment_image_url( $logo_id, 'full' );
			if ( $logo_url ) {
				$schema['publisher']['logo'] = array(
					'@type' => 'ImageObject',
					'url'   => esc_url( $logo_url ),
				);
			}
		}

		return $schema;
	}
}

if ( ! function_exists( 'godhuli_schema_product_stub' ) ) {
	/**
	 * Returns a stub Product schema array.
	 *
	 * The full product schema is assembled by Godhuli_WooCommerce::add_product_schema()
	 * via the godhuli_schema_markup filter. This stub provides the @context
	 * and @type so the filter has a base array to extend.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> Stub Product schema array.
	 */
	function godhuli_schema_product_stub(): array {
		return array(
			'@context' => 'https://schema.org',
			'@type'    => 'Product',
		);
	}
}

if ( ! function_exists( 'godhuli_schema_breadcrumb' ) ) {
	/**
	 * Builds a BreadcrumbList schema for archive and taxonomy pages.
	 *
	 * Constructs a minimal breadcrumb trail: Home → Current Archive.
	 * Can be extended via the godhuli_schema_markup filter for deeper trails.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> BreadcrumbList schema array.
	 */
	function godhuli_schema_breadcrumb(): array {
		$items = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => wp_strip_all_tags( get_bloginfo( 'name' ) ),
				'item'     => esc_url( home_url( '/' ) ),
			),
		);

		// Current archive page.
		$archive_title = wp_strip_all_tags( (string) get_the_archive_title() );
		$archive_url   = esc_url( (string) get_term_link( get_queried_object() ) );

		if ( $archive_title && $archive_url && ! is_wp_error( get_term_link( get_queried_object() ) ) ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => $archive_title,
				'item'     => $archive_url,
			);
		}

		return array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}
}

// ---------------------------------------------------------------------------
// Organization schema fragment (reusable)
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_schema_organization' ) ) {
	/**
	 * Returns the Organization schema fragment for embedding in other schemas.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed> Organization schema fragment.
	 */
	function godhuli_schema_organization(): array {
		$org = array(
			'@type' => 'Organization',
			'name'  => wp_strip_all_tags( get_bloginfo( 'name' ) ),
			'url'   => esc_url( home_url( '/' ) ),
		);

		$logo_id = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$logo_url = wp_get_attachment_image_url( (int) $logo_id, 'full' );
			if ( $logo_url ) {
				$org['logo'] = array(
					'@type' => 'ImageObject',
					'url'   => esc_url( $logo_url ),
				);
			}
		}

		/**
		 * Filters the Organization schema fragment.
		 *
		 * Use to add contact details, social profiles, or founding date
		 * to the Organization schema used across all schema types.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed> $org Organization schema fragment.
		 */
		return (array) apply_filters( 'godhuli_schema_organization', $org );
	}
}
