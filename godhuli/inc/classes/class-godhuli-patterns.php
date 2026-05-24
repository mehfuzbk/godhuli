<?php
declare( strict_types=1 );

/**
 * Godhuli_Patterns
 *
 * Registers all block pattern categories and block patterns.
 *
 * Patterns are organised into five categories matching the patterns/
 * directory structure: homepage, shop, blog, cta, general.
 *
 * Each pattern file is a PHP file that contains a register_block_pattern()
 * call with the pattern content defined as a heredoc block markup string.
 * Pattern files are auto-loaded from their category subdirectory.
 *
 * Pattern slug convention: godhuli/{category}-{descriptor} (§27)
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_Patterns
 *
 * @since 1.0.0
 */
class Godhuli_Patterns {

	/**
	 * Pattern categories and their human-readable labels.
	 *
	 * Keys are category slugs; values are translated labels.
	 * These map to the subdirectory structure under patterns/.
	 *
	 * @since 1.0.0
	 * @var array<string, string>
	 */
	private array $categories = array(
		'godhuli-homepage' => '',  // Populated in __construct after textdomain loads.
		'godhuli-shop'     => '',
		'godhuli-blog'     => '',
		'godhuli-cta'      => '',
		'godhuli-general'  => '',
	);

	/**
	 * Constructor — registers pattern hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_pattern_categories' ) );
		add_action( 'init', array( $this, 'load_patterns' ) );
	}

	// -----------------------------------------------------------------------
	// Public methods
	// -----------------------------------------------------------------------

	/**
	 * Registers custom pattern categories visible in the block inserter.
	 *
	 * Hooked to: init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_pattern_categories(): void {
		$categories = array(
			'godhuli-homepage' => esc_html__( 'Godhuli — Homepage', 'godhuli' ),
			'godhuli-shop'     => esc_html__( 'Godhuli — Shop', 'godhuli' ),
			'godhuli-blog'     => esc_html__( 'Godhuli — Blog', 'godhuli' ),
			'godhuli-cta'      => esc_html__( 'Godhuli — Call to Action', 'godhuli' ),
			'godhuli-general'  => esc_html__( 'Godhuli — General', 'godhuli' ),
		);

		foreach ( $categories as $slug => $label ) {
			register_block_pattern_category(
				$slug,
				array( 'label' => $label )
			);
		}
	}

	/**
	 * Auto-loads all pattern PHP files from the patterns/ subdirectories.
	 *
	 * Each pattern file contains its own register_block_pattern() call.
	 * Files that do not exist yet (future phases) are silently skipped.
	 *
	 * Hooked to: init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function load_patterns(): void {
		$pattern_dirs = array(
			'homepage',
			'shop',
			'blog',
			'cta',
			'general',
		);

		foreach ( $pattern_dirs as $dir ) {
			$dir_path = GODHULI_DIR . '/patterns/' . $dir;

			if ( ! is_dir( $dir_path ) ) {
				continue;
			}

			$pattern_files = glob( $dir_path . '/*.php' );

			if ( ! is_array( $pattern_files ) ) {
				continue;
			}

			foreach ( $pattern_files as $pattern_file ) {
				// Validate: path must be within the theme directory.
				if ( ! str_starts_with( realpath( $pattern_file ) ?: '', GODHULI_DIR ) ) {
					continue;
				}

				require_once $pattern_file;
			}
		}
	}
}
