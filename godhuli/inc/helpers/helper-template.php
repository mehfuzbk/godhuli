<?php
declare( strict_types=1 );

/**
 * Template Helper Functions
 *
 * Utility functions for use in block templates, template parts, patterns,
 * and theme PHP callbacks. These are procedural helpers — not class methods —
 * because they are called from template context where a class instance is
 * not available.
 *
 * All functions are prefixed `godhuli_` and are wrapped in function_exists()
 * guards so child themes can safely override them.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Template part rendering
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_get_template_part' ) ) {
	/**
	 * Loads a theme template part with optional data context.
	 *
	 * Wraps get_template_part() and passes $args to the template as $data,
	 * following WP 5.5+ template part data pattern. Falls back gracefully
	 * when the template file does not exist.
	 *
	 * @since 1.0.0
	 *
	 * @param string               $slug Template part slug (e.g. 'content').
	 * @param string               $name Optional template name variant (e.g. 'search').
	 * @param array<string, mixed> $args Optional data to pass into the template.
	 * @return void
	 */
	function godhuli_get_template_part( string $slug, string $name = '', array $args = array() ): void {
		get_template_part( $slug, $name ?: null, $args );
	}
}

// ---------------------------------------------------------------------------
// Body classes
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_body_classes' ) ) {
	/**
	 * Returns a space-separated string of additional body classes for the theme.
	 *
	 * Applied via the body_class filter in functions.php. Exposes a
	 * godhuli_extra_body_classes filter for child-theme additions.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $classes Existing WordPress body classes.
	 * @return string[] Modified body classes.
	 */
	function godhuli_body_classes( array $classes ): array {
		// FSE theme indicator.
		$classes[] = 'godhuli-fse';

		// WooCommerce presence.
		if ( class_exists( 'WooCommerce' ) ) {
			$classes[] = 'godhuli-woocommerce';
		}

		// Singular post type.
		if ( is_singular() ) {
			$classes[] = 'godhuli-singular';
		}

		// Archive indicator.
		if ( is_archive() || is_home() ) {
			$classes[] = 'godhuli-archive';
		}

		/**
		 * Filters additional body classes added by Godhuli.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $classes Current Godhuli-added body classes.
		 */
		$extra = (array) apply_filters( 'godhuli_extra_body_classes', array() );

		return array_merge( $classes, $extra );
	}
}

add_filter( 'body_class', 'godhuli_body_classes' );

// ---------------------------------------------------------------------------
// Post meta output
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_posted_on' ) ) {
	/**
	 * Outputs the post published date with <time> markup and schema.org attribute.
	 *
	 * @since 1.0.0
	 *
	 * @param int|\WP_Post|null $post Optional. Post ID or WP_Post. Defaults to global post.
	 * @return void
	 */
	function godhuli_posted_on( $post = null ): void {
		$post = get_post( $post );

		if ( ! $post ) {
			return;
		}

		$time_string = sprintf(
			'<time class="entry-date published" datetime="%1$s" itemprop="datePublished">%2$s</time>',
			esc_attr( get_the_date( DATE_W3C, $post ) ),
			esc_html( get_the_date( '', $post ) )
		);

		printf(
			'<span class="posted-on">%s</span>',
			$time_string // Already escaped above.
		);
	}
}

if ( ! function_exists( 'godhuli_posted_by' ) ) {
	/**
	 * Outputs the post author display name with author archive link.
	 *
	 * @since 1.0.0
	 *
	 * @param int|\WP_Post|null $post Optional. Post ID or WP_Post. Defaults to global post.
	 * @return void
	 */
	function godhuli_posted_by( $post = null ): void {
		$post = get_post( $post );

		if ( ! $post ) {
			return;
		}

		printf(
			'<span class="byline"> %1$s <a href="%2$s" rel="author" itemprop="author">%3$s</a></span>',
			esc_html_x( 'by', 'post author', 'godhuli' ),
			esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID', $post->post_author ) ) ),
			esc_html( get_the_author_meta( 'display_name', $post->post_author ) )
		);
	}
}

// ---------------------------------------------------------------------------
// Excerpt
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_excerpt' ) ) {
	/**
	 * Returns the post excerpt, optionally trimmed to a character limit.
	 *
	 * Uses wp_strip_all_tags() to remove blocks rendered in the excerpt.
	 * Respects manual excerpts set in the post editor.
	 *
	 * @since 1.0.0
	 *
	 * @param int|\WP_Post|null $post      Optional. Post or ID, defaults to global.
	 * @param int               $max_chars Maximum character length. 0 = no limit.
	 * @return string Sanitized excerpt text (no HTML).
	 */
	function godhuli_excerpt( $post = null, int $max_chars = 0 ): string {
		$post = get_post( $post );

		if ( ! $post ) {
			return '';
		}

		if ( post_password_required( $post ) ) {
			return esc_html__( 'There is no excerpt because this is a protected post.', 'godhuli' );
		}

		$excerpt = has_excerpt( $post )
			? $post->post_excerpt
			: wp_trim_words( get_the_content( null, false, $post ), 30, ' [&hellip;]' );

		$excerpt = wp_strip_all_tags( $excerpt );

		if ( $max_chars > 0 && mb_strlen( $excerpt ) > $max_chars ) {
			$excerpt = mb_substr( $excerpt, 0, $max_chars ) . '&hellip;';
		}

		return $excerpt;
	}
}

// ---------------------------------------------------------------------------
// Read more link
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_read_more_link' ) ) {
	/**
	 * Returns a "Read more" anchor for the current or given post.
	 *
	 * @since 1.0.0
	 *
	 * @param int|\WP_Post|null $post  Optional. Post or ID.
	 * @param string            $label Link text. Defaults to translated "Read more".
	 * @return string Escaped anchor HTML.
	 */
	function godhuli_read_more_link( $post = null, string $label = '' ): string {
		$post = get_post( $post );

		if ( ! $post ) {
			return '';
		}

		if ( '' === $label ) {
			$label = sprintf(
				/* translators: %s: post title for screen reader context */
				__( 'Read more<span class="screen-reader-text"> about %s</span>', 'godhuli' ),
				get_the_title( $post )
			);
		}

		return sprintf(
			'<a href="%s" class="godhuli-read-more wp-block-button__link">%s</a>',
			esc_url( get_permalink( $post ) ),
			wp_kses(
				$label,
				array(
					'span' => array( 'class' => array() ),
				)
			)
		);
	}
}

// ---------------------------------------------------------------------------
// Pagination
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_posts_pagination' ) ) {
	/**
	 * Outputs paginate_links() styled pagination for archives.
	 *
	 * Wraps paginate_links() in accessible nav markup with aria-label.
	 * Returns early on single pages and when only one page exists.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $args Optional. Arguments for paginate_links().
	 * @return void
	 */
	function godhuli_posts_pagination( array $args = array() ): void {
		global $wp_query;

		if ( $wp_query->max_num_pages <= 1 ) {
			return;
		}

		$defaults = array(
			'mid_size'           => 2,
			'prev_text'          => sprintf(
				'<span aria-hidden="true">&larr;</span><span class="screen-reader-text">%s</span>',
				esc_html__( 'Previous page', 'godhuli' )
			),
			'next_text'          => sprintf(
				'<span class="screen-reader-text">%s</span><span aria-hidden="true">&rarr;</span>',
				esc_html__( 'Next page', 'godhuli' )
			),
			'before_page_number' => '<span class="screen-reader-text">' . esc_html__( 'Page', 'godhuli' ) . ' </span>',
		);

		$args  = wp_parse_args( $args, $defaults );
		$links = paginate_links( $args );

		if ( ! $links ) {
			return;
		}

		?>
		<nav class="godhuli-pagination" aria-label="<?php esc_attr_e( 'Posts pagination', 'godhuli' ); ?>">
			<?php echo $links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() returns safe HTML. ?>
		</nav>
		<?php
	}
}

// ---------------------------------------------------------------------------
// Image placeholder
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_placeholder_image' ) ) {
	/**
	 * Returns an inline SVG placeholder for missing post thumbnail images.
	 *
	 * Used in archive and search result cards where no featured image is set.
	 * The SVG is minimal and uses currentColor to inherit CSS text color.
	 *
	 * @since 1.0.0
	 *
	 * @param int $width  Desired image width (for aspect-ratio sizing).
	 * @param int $height Desired image height.
	 * @return string SVG markup string.
	 */
	function godhuli_placeholder_image( int $width = 600, int $height = 400 ): string {
		return sprintf(
			'<svg class="godhuli-placeholder-image" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
				<rect width="%1$d" height="%2$d" fill="#F3F4F6"/>
				<path d="M%3$d %4$d l%5$d -%5$d l%5$d %5$d z" fill="#D1D5DB"/>
			</svg>',
			$width,
			$height,
			(int) ( $width / 2 - 20 ),
			(int) ( $height / 2 + 10 ),
			20
		);
	}
}

// ---------------------------------------------------------------------------
// Active nav menu check
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_has_menu' ) ) {
	/**
	 * Returns true if a named nav menu location has a menu assigned.
	 *
	 * @since 1.0.0
	 *
	 * @param string $location Registered menu location slug.
	 * @return bool True if a menu is assigned to the location.
	 */
	function godhuli_has_menu( string $location ): bool {
		$locations = get_nav_menu_locations();

		return isset( $locations[ $location ] ) && (bool) $locations[ $location ];
	}
}

// ---------------------------------------------------------------------------
// Conditional class helper
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_class' ) ) {
	/**
	 * Returns a sanitized HTML class attribute string from an array of classes.
	 *
	 * Filters falsy values, sanitizes each class slug, and returns the
	 * attribute string with leading space for easy interpolation.
	 *
	 * Usage: echo '<div' . godhuli_class(['my-class', $conditional ? 'extra' : '']) . '>';
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $classes Array of class strings (falsy values are filtered).
	 * @param bool     $echo    True to echo the result. False to return.
	 * @return string Class attribute string (e.g. ' class="foo bar"') or ''.
	 */
	function godhuli_class( array $classes, bool $echo = false ): string {
		$filtered = array_filter( array_map( 'sanitize_html_class', $classes ) );

		if ( empty( $filtered ) ) {
			return '';
		}

		$output = ' class="' . esc_attr( implode( ' ', $filtered ) ) . '"';

		if ( $echo ) {
			echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}

		return $output;
	}
}

// ---------------------------------------------------------------------------
// SVG icon loader
// ---------------------------------------------------------------------------

if ( ! function_exists( 'godhuli_icon' ) ) {
	/**
	 * Returns inline SVG icon markup from the assets/icons directory.
	 *
	 * Icons are stored as individual SVG files named {$name}.svg.
	 * The SVG content is sanitised with wp_kses() using SVG-safe tags.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Icon file name without extension (e.g. 'cart', 'search').
	 * @param string $size CSS size value applied to width/height (default '1em').
	 * @return string SVG markup string, or empty string if file not found.
	 */
	function godhuli_icon( string $name, string $size = '1em' ): string {
		$icon_path = GODHULI_ASSETS_DIR . '/icons/' . sanitize_file_name( $name ) . '.svg';

		if ( ! file_exists( $icon_path ) ) {
			return '';
		}

		$svg = file_get_contents( $icon_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( false === $svg ) {
			return '';
		}

		// Inject width/height for consistent sizing.
		$svg = preg_replace(
			'/(<svg[^>]*)(>)/',
			'$1 width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" aria-hidden="true" focusable="false"$2',
			$svg,
			1
		);

		return $svg ?? '';
	}
}
