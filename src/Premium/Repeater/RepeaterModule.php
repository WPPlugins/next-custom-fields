<?php
/**
 * Repeater module: registers the field type and its edit-screen assets.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Repeater;

use NextCF\Premium\Module;
use NextCF\Premium\Shared\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repeater module.
 */
final class RepeaterModule implements Module {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'repeater';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'nextcf/include_field_types', array( $this, 'register_field_type' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
	}

	/**
	 * Registers the field type with the field framework.
	 *
	 * @return void
	 */
	public function register_field_type(): void {
		nextcf_register_field_type( new RepeaterField() );
	}

	/**
	 * Registers (does not enqueue) the scripts/styles. The field enqueues them while rendering.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		Assets::register_script( RepeaterField::HANDLE, 'repeater.js', array( 'next-custom-fields-input', 'jquery-ui-sortable', Assets::COMMON ) );
		Assets::register_style( RepeaterField::HANDLE, 'repeater.css', array( 'next-custom-fields-input' ) );
	}
}
