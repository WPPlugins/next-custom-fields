<?php
/**
 * @package NextCF
 * @author  WP Engine
 *
 * Copyright (c) 2025 WP Engine (Advanced Custom Fields).
 * Modified by Next (Next Custom Fields).
 * Licensed under the GNU General Public License v2 or later.
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace NextCF\Blocks;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * The core Next Fields Blocks binding class.
 */
class Bindings {
	/**
	 * Block Bindings constructor.
	 */
	public function __construct() {
		// Final check we're on WP 6.5 or newer.
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}

		add_action( 'nextcf/init', array( $this, 'register_binding_sources' ) );
	}

	/**
	 * Hooked to nextcf/init, register our binding sources.
	 */
	public function register_binding_sources() {
		if ( nextcf_get_setting( 'enable_block_bindings' ) ) {
			register_block_bindings_source(
				'next-custom-fields/field',
				array(
					'label'              => _x( 'Next Fields', 'The core Next Fields block binding source name for fields on the current page', 'next-custom-fields' ),
					'get_value_callback' => array( $this, 'get_value' ),
				)
			);
		}
	}

	/**
	 * Handle returing the block binding value for a Next Fields meta value.
	 *
	 * @since 6.2.8
	 *
	 * @param array     $source_attrs   An array of the source attributes requested.
	 * @param \WP_Block $block_instance The block instance.
	 * @param string    $attribute_name The block's bound attribute name.
	 * @return string|null The block binding value or an empty string on failure.
	 */
	public function get_value( array $source_attrs, \WP_Block $block_instance, string $attribute_name ) {
		if ( ! isset( $source_attrs['key'] ) || ! is_string( $source_attrs['key'] ) ) {
			$value = '';
		} else {
			$field = nextcf_get_field_object( $source_attrs['key'], false, true, true, true );

			if ( ! $field ) {
				return '';
			}

			if ( ! nextcf_field_type_supports( $field['type'], 'bindings', true ) ) {
				if ( is_preview() ) {
					return apply_filters( 'nextcf/bindings/field_not_supported_message', '[' . esc_html__( 'The requested Next Fields field type does not support output in Block Bindings or the Next Fields shortcode.', 'next-custom-fields' ) . ']' );
				} else {
					return '';
				}
			}

			if ( isset( $field['allow_in_bindings'] ) && ! $field['allow_in_bindings'] ) {
				if ( is_preview() ) {
					return apply_filters( 'nextcf/bindings/field_not_allowed_message', '[' . esc_html__( 'The requested Next Fields field is not allowed to be output in bindings or the Next Fields Shortcode.', 'next-custom-fields' ) . ']' );
				} else {
					return '';
				}
			}

			$value = $field['value'];

			if ( is_array( $value ) ) {
				$value = implode( ', ', $value );
			}

			// If we're not a scalar we'd throw an error, so return early for safety.
			if ( ! is_scalar( $value ) ) {
				$value = null;
			}
		}

		return apply_filters( 'nextcf/blocks/binding_value', $value, $source_attrs, $block_instance, $attribute_name );
	}
}
