<?php
declare( strict_types=1 );

/**
 * Godhuli_Blocks
 *
 * Registers all custom Gutenberg blocks, block categories, and block
 * style variations for the Godhuli theme.
 *
 * Custom blocks are located in the blocks/ directory. Each block
 * is self-contained with its own block.json, scripts, and styles.
 * Registration uses register_block_type() pointing at each block's
 * block.json to leverage automatic asset enqueueing.
 *
 * @package Godhuli
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Godhuli_Blocks
 *
 * @since 1.0.0
 */
class Godhuli_Blocks {

	/**
	 * Registered custom block slugs.
	 *
	 * Matches the directory names under blocks/ and the block.json
	 * name field: godhuli/{slug}.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	private array $blocks = array(
		'icon-box',
		'mega-menu',
		'product-countdown',
		'product-slider',
		'testimonial',
	);

	/**
	 * Constructor — registers all block hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'init',                          array( $this, 'register_block_category' ) );
		add_action( 'init',                          array( $this, 'register_blocks' ) );
		add_action( 'init',                          array( $this, 'register_block_styles' ) );
		add_filter( 'block_categories_all',          array( $this, 'add_block_category' ), 10, 2 );
	}

	// -----------------------------------------------------------------------
	// Public methods
	// -----------------------------------------------------------------------

	/**
	 * Registers the Godhuli custom block category in the block inserter.
	 *
	 * Hooked to: init (kept for legacy compat; primary registration via filter)
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_block_category(): void {
		// Category is registered via add_block_category filter below.
		// This method is retained as an extension point.
	}

	/**
	 * Adds the Godhuli block category to the block inserter category list.
	 *
	 * Hooked to: block_categories_all (filter)
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, array<string, string>> $categories Existing block categories.
	 * @param \WP_Block_Editor_Context          $context    Block editor context.
	 * @return array<int, array<string, string>> Modified categories.
	 */
	public function add_block_category( array $categories, \WP_Block_Editor_Context $context ): array {
		// Prepend the Godhuli category so it appears first in the inserter.
		return array_merge(
			array(
				array(
					'slug'  => 'godhuli',
					'title' => esc_html__( 'Godhuli', 'godhuli' ),
					'icon'  => 'store',
				),
			),
			$categories
		);
	}

	/**
	 * Registers all custom blocks from the blocks/ directory.
	 *
	 * Uses the block.json file in each block directory for automatic
	 * script/style registration (WordPress handles this natively).
	 *
	 * Hooked to: init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_blocks(): void {
		foreach ( $this->blocks as $block_slug ) {
			$block_dir = GODHULI_BLOCKS_DIR . '/' . $block_slug;

			if ( ! is_dir( $block_dir ) ) {
				// Block directory does not exist yet (Phase 3–5 work).
				continue;
			}

			register_block_type( $block_dir );
		}
	}

	/**
	 * Registers block style variations for core blocks.
	 *
	 * Block styles allow users to choose alternate visual treatments
	 * for core blocks in the block editor sidebar.
	 *
	 * Hooked to: init
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_block_styles(): void {
		// Button — outline style variant.
		register_block_style(
			'core/button',
			array(
				'name'  => 'godhuli-outline',
				'label' => esc_html__( 'Outline', 'godhuli' ),
			)
		);

		// Button — ghost (text only) style variant.
		register_block_style(
			'core/button',
			array(
				'name'  => 'godhuli-ghost',
				'label' => esc_html__( 'Ghost', 'godhuli' ),
			)
		);

		// Image — rounded style variant.
		register_block_style(
			'core/image',
			array(
				'name'  => 'godhuli-rounded',
				'label' => esc_html__( 'Rounded', 'godhuli' ),
			)
		);

		// Group — card style variant.
		register_block_style(
			'core/group',
			array(
				'name'  => 'godhuli-card',
				'label' => esc_html__( 'Card', 'godhuli' ),
			)
		);

		// Separator — thick variant.
		register_block_style(
			'core/separator',
			array(
				'name'  => 'godhuli-thick',
				'label' => esc_html__( 'Thick', 'godhuli' ),
			)
		);
	}
}
