<?php
declare( strict_types=1 );

/**
 * Godhuli_Setup
 *
 * Handles all after_setup_theme registrations: theme supports, navigation menus,
 * image sizes, widget areas, and translation loading.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_Setup
 *
 * Single-responsibility: theme bootstrap declarations only.
 * No enqueue logic, no business logic.
 *
 * @since 1.0.0
 */
class Godhuli_Setup {

	/**
	 * Constructor — registers all hooks for this class.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_action( 'after_setup_theme', array( $this, 'register_image_sizes' ) );
		add_action( 'widgets_init',      array( $this, 'register_widget_areas' ) );
	}

	// -----------------------------------------------------------------------
	// Public methods
	// -----------------------------------------------------------------------

	/**
	 * Registers all theme supports, nav menus, editor styles, and translation.
	 *
	 * Hooked to: after_setup_theme
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function setup(): void {
		$this->load_textdomain();
		$this->set_content_width();
		$this->add_theme_supports();
		$this->register_nav_menus();
		$this->add_editor_styles();
	}

	/**
	 * Registers custom image sizes used across templates and WooCommerce.
	 *
	 * Size names follow the godhuli-{context}-{width}x{height} convention (§27).
	 *
	 * Hooked to: after_setup_theme
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_image_sizes(): void {
		// Product card thumbnail — square crop for consistent grid display.
		add_image_size( 'godhuli-product-card-600x600', 600, 600, true );

		// Single product gallery — large square, supports zoom.
		add_image_size( 'godhuli-product-gallery-1200x1200', 1200, 1200, true );

		// Blog post thumbnail — 4:3 landscape crop.
		add_image_size( 'godhuli-blog-thumbnail-800x600', 800, 600, true );

		// Hero / full-width banner — widescreen crop.
		add_image_size( 'godhuli-hero-1920x800', 1920, 800, true );
	}

	/**
	 * Registers widget areas for plugin compatibility.
	 *
	 * NOTE: Godhuli is a Full Site Editing (FSE) block theme. Sidebars are
	 * implemented as block template parts (sidebar-shop.html, sidebar-blog.html),
	 * NOT as PHP widget areas. These registrations exist solely for plugins that
	 * check for registered sidebar slugs before injecting content.
	 *
	 * Hooked to: widgets_init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_widget_areas(): void {
		register_sidebar(
			array(
				'id'            => 'godhuli-sidebar-shop',
				'name'          => esc_html__( 'Shop Sidebar (Plugin Compatibility)', 'godhuli' ),
				'description'   => esc_html__( 'Plugin compatibility sidebar for the shop. Not rendered by the block theme directly — use the Shop Sidebar block template part instead.', 'godhuli' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="widget-title">',
				'after_title'   => '</h3>',
			)
		);

		register_sidebar(
			array(
				'id'            => 'godhuli-sidebar-blog',
				'name'          => esc_html__( 'Blog Sidebar (Plugin Compatibility)', 'godhuli' ),
				'description'   => esc_html__( 'Plugin compatibility sidebar for the blog. Not rendered by the block theme directly — use the Blog Sidebar block template part instead.', 'godhuli' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="widget-title">',
				'after_title'   => '</h3>',
			)
		);
	}

	// -----------------------------------------------------------------------
	// Private methods
	// -----------------------------------------------------------------------

	/**
	 * Loads the theme text domain for translation.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function load_textdomain(): void {
		load_theme_textdomain(
			GODHULI_TEXT_DOMAIN,
			GODHULI_DIR . '/languages'
		);
	}

	/**
	 * Sets the global $content_width variable.
	 *
	 * Matches the Content Width design token (1200px) defined in §18.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function set_content_width(): void {
		if ( ! isset( $GLOBALS['content_width'] ) ) {
			// 1200px — Content Width token from §18 Layout System.
			$GLOBALS['content_width'] = 1200;
		}
	}

	/**
	 * Registers all theme supports for this FSE block theme.
	 *
	 * WooCommerce theme supports are registered here unconditionally.
	 * They are harmless if WooCommerce is not active. Per §23-WC2, these
	 * must be declared on after_setup_theme before WooCommerce initialises.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function add_theme_supports(): void {

		// -------------------------------------------------------------------
		// Standard WordPress supports
		// -------------------------------------------------------------------

		// Automatically add feed links to <head>.
		add_theme_support( 'automatic-feed-links' );

		// Allow the theme to manage the <title> tag via wp_title().
		add_theme_support( 'title-tag' );

		// Enable post thumbnail support.
		add_theme_support( 'post-thumbnails' );

		// Enable responsive embeds (adds max-width: 100% wrapper).
		add_theme_support( 'responsive-embeds' );

		// Enable wide and full-width block alignment.
		add_theme_support( 'align-wide' );

		// Allow blocks to use default WP block styles.
		add_theme_support( 'wp-block-styles' );

		// Enable block editor support — required for add_editor_style().
		add_theme_support( 'editor-styles' );

		// Enable Site Editor appearance tools (border, padding, margin in UI).
		add_theme_support( 'appearance-tools' );

		// Enable custom logo with brand-appropriate dimensions.
		add_theme_support(
			'custom-logo',
			array(
				'height'               => 80,   // matches desktop header height token.
				'width'                => 240,
				'flex-height'          => true,
				'flex-width'           => true,
				'unlink-homepage-logo' => false,
			)
		);

		// HTML5 markup for search forms, comment forms, galleries, captions.
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);

		// AVIF image format support (WordPress 6.5+, assumed stable in WP 7.x).
		add_theme_support( 'avif' );

		// -------------------------------------------------------------------
		// WooCommerce theme supports (§23-WC2, §10)
		// Registered unconditionally; harmless without WooCommerce active.
		// -------------------------------------------------------------------

		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
	}

	/**
	 * Registers navigation menu locations.
	 *
	 * In FSE block themes, navigation is managed via the Navigation block in
	 * the Site Editor. These locations are registered for:
	 *   - Legacy Appearance > Menus screen compatibility
	 *   - Plugin access via wp_nav_menu() / wp_get_nav_menu_items()
	 *   - REST API nav menu endpoint access
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function register_nav_menus(): void {
		register_nav_menus(
			array(
				'primary'          => esc_html__( 'Primary Navigation', 'godhuli' ),
				'footer-primary'   => esc_html__( 'Footer Primary Links', 'godhuli' ),
				'footer-secondary' => esc_html__( 'Footer Secondary Links', 'godhuli' ),
				'mobile'           => esc_html__( 'Mobile Navigation', 'godhuli' ),
			)
		);
	}

	/**
	 * Registers editor stylesheets applied in the block editor viewport.
	 *
	 * Uses a relative path from the theme root (WordPress resolves this).
	 * The editor.min.css build artifact mirrors frontend token values so
	 * the editor closely matches the rendered frontend.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function add_editor_styles(): void {
		$editor_css = 'assets/css/build/editor.min.css';

		// Only register if the build artifact exists.
		if ( file_exists( GODHULI_DIR . '/' . $editor_css ) ) {
			add_editor_style( $editor_css );
		}
	}
}
