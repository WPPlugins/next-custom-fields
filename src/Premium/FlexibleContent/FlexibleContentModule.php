<?php
/**
 * Flexible Content module: field type, edit-screen assets and the field-group layouts builder.
 *
 * @package NextCF
 */

namespace NextCF\Premium\FlexibleContent;

use NextCF\Premium\Module;
use NextCF\Premium\Shared\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flexible Content module.
 */
final class FlexibleContentModule implements Module {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'flexible_content';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'nextcf/include_field_types', array( $this, 'register_field_type' ) );
		add_action( 'init', array( $this, 'register_assets' ) );

		// The builder must be available even before any Flexible Content field exists
		// (a field's type can be switched to Flexible Content after the page loads).
		add_action( 'nextcf/field_group/admin_enqueue_scripts', array( $this, 'enqueue_builder' ) );
	}

	/**
	 * Registers the field type.
	 *
	 * @return void
	 */
	public function register_field_type(): void {
		nextcf_register_field_type( new FlexibleContentField() );
	}

	/**
	 * Registers (does not enqueue) scripts/styles.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		Assets::register_script( FlexibleContentField::HANDLE, 'flexible.js', array( 'next-custom-fields-input', 'jquery-ui-sortable', Assets::COMMON ) );
		Assets::register_style( FlexibleContentField::HANDLE, 'flexible.css', array( 'next-custom-fields-input' ) );
		Assets::register_script( FlexibleContentField::BUILDER_HANDLE, 'flexible-builder.js', array( 'next-custom-fields-group', 'jquery-ui-sortable' ) );
		Assets::register_style( FlexibleContentField::BUILDER_HANDLE, 'flexible-builder.css', array( 'next-custom-fields-group' ) );
	}

	/**
	 * Field group screen: load the layouts builder.
	 *
	 * @return void
	 */
	public function enqueue_builder(): void {
		wp_enqueue_script( FlexibleContentField::BUILDER_HANDLE );
		wp_enqueue_style( FlexibleContentField::BUILDER_HANDLE );
	}
}
