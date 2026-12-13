<?php
/**
 * Blocks module: field-powered Gutenberg blocks defined with block.json and rendered by PHP.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Blocks;

use NextCF\Premium\Module;
use NextCF\Premium\Shared\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks module.
 */
final class BlocksModule implements Module {

	/**
	 * Editor script / style handle.
	 */
	const HANDLE = 'next-custom-fields-blocks-editor';

	/**
	 * Field scripts/styles the editor form may need (forms are loaded after the page, so the
	 * fields cannot enqueue them while rendering).
	 */
	const FIELD_HANDLES = array( 'next-custom-fields-repeater', 'next-custom-fields-gallery', 'next-custom-fields-flexible', 'next-custom-fields-clone' );

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'blocks';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_blocks' ), 20 );
		add_action( 'init', array( $this, 'register_assets' ) );
		add_filter( 'block_categories_all', array( BlockRegistry::class, 'block_categories' ) );
		add_action( 'rest_api_init', array( new BlockRestController(), 'register_routes' ) );
		add_action( 'nextcf/include_location_rules', array( $this, 'register_location_rule' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor' ) );
	}

	/**
	 * Registers every field-powered block.
	 *
	 * @return void
	 */
	public function register_blocks(): void {
		BlockRegistry::register_all( array( BlockRenderer::class, 'render' ) );
	}

	/**
	 * Registers the "Block" location rule.
	 *
	 * @return void
	 */
	public function register_location_rule(): void {
		nextcf_register_location_type( BlockLocation::class );
	}

	/**
	 * Registers (does not enqueue) the editor assets.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		Assets::register_script(
			self::HANDLE,
			'blocks-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-api-fetch', 'wp-data', 'wp-i18n', 'next-custom-fields-input', 'jquery' )
		);
		Assets::register_style( self::HANDLE, 'blocks-editor.css', array( 'next-custom-fields-input' ) );
	}

	/**
	 * Block editor: field framework assets + the editor script (only when such blocks exist).
	 *
	 * @return void
	 */
	public function enqueue_editor(): void {
		$blocks = BlockRegistry::all();
		if ( ! $blocks ) {
			return;
		}

		nextcf_enqueue_scripts();
		nextcf_enqueue_uploader();

		foreach ( self::FIELD_HANDLES as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_enqueue_script( $handle );
			}
			if ( wp_style_is( $handle, 'registered' ) ) {
				wp_enqueue_style( $handle );
			}
		}

		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		wp_add_inline_script(
			self::HANDLE,
			'window.nextcfBlocks = ' . wp_json_encode(
				array(
					'blocks' => array_keys( $blocks ),
					'i18n'   => array(
						'fields'      => __( 'Fields', 'next-custom-fields' ),
						'loading'     => __( 'Loading fields…', 'next-custom-fields' ),
						'noFields'    => __( 'No fields are assigned to this block yet. Create a field group with the location rule "Block is" this block.', 'next-custom-fields' ),
						'loadError'   => __( 'The fields could not be loaded.', 'next-custom-fields' ),
						'fixErrors'   => __( 'Please fix the highlighted fields in this block.', 'next-custom-fields' ),
						'emptyRender' => __( 'Fill in the block fields in the sidebar to see a preview.', 'next-custom-fields' ),
					),
				)
			) . ';',
			'before'
		);
	}
}
