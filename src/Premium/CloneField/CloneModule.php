<?php
/**
 * Clone module: registers the field type, its stylesheet and cache invalidation.
 *
 * @package NextCF
 */

namespace NextCF\Premium\CloneField;

use NextCF\Premium\Module;
use NextCF\Premium\Shared\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clone module.
 */
final class CloneModule implements Module {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'clone';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'nextcf/include_field_types', array( $this, 'register_field_type' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		CloneResolver::register_invalidation();
	}

	/**
	 * Registers the field type.
	 *
	 * @return void
	 */
	public function register_field_type(): void {
		nextcf_register_field_type( new CloneField() );
	}

	/**
	 * Registers (does not enqueue) the stylesheet.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		Assets::register_style( CloneField::HANDLE, 'clone.css', array( 'next-custom-fields-input' ) );
	}
}
