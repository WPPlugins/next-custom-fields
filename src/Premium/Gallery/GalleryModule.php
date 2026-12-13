<?php
/**
 * Gallery module: registers the field type and its edit-screen assets.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Gallery;

use NextCF\Premium\Module;
use NextCF\Premium\Shared\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gallery module.
 */
final class GalleryModule implements Module {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'gallery';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'nextcf/include_field_types', array( $this, 'register_field_type' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
	}

	/**
	 * Registers the field type.
	 *
	 * @return void
	 */
	public function register_field_type(): void {
		nextcf_register_field_type( new GalleryField() );
	}

	/**
	 * Registers (does not enqueue) the scripts/styles. The field enqueues them while rendering.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		Assets::register_script( GalleryField::HANDLE, 'gallery.js', array( 'next-custom-fields-input', 'jquery-ui-sortable', 'media-models' ) );
		Assets::register_style( GalleryField::HANDLE, 'gallery.css', array( 'next-custom-fields-input' ) );
	}
}
