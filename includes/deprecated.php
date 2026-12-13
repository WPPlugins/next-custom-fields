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

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Register deprecated filters ( $deprecated, $version, $replacement ).
nextcf_add_deprecated_filter( 'nextcf/settings/export_textdomain', '5.3.3', 'nextcf/settings/l10n_textdomain' );
nextcf_add_deprecated_filter( 'nextcf/settings/export_translate', '5.3.3', 'nextcf/settings/l10n_field' );
nextcf_add_deprecated_filter( 'nextcf/settings/export_translate', '5.3.3', 'nextcf/settings/l10n_field_group' );
nextcf_add_deprecated_filter( 'nextcf/settings/dir', '5.6.8', 'nextcf/settings/url' );
nextcf_add_deprecated_filter( 'nextcf/get_valid_field', '5.5.6', 'nextcf/validate_field' );
nextcf_add_deprecated_filter( 'nextcf/get_valid_field_group', '5.5.6', 'nextcf/validate_field_group' );
nextcf_add_deprecated_filter( 'nextcf/get_valid_post_id', '5.5.6', 'nextcf/validate_post_id' );
nextcf_add_deprecated_filter( 'nextcf/get_field_reference', '5.6.5', 'nextcf/load_reference' );
nextcf_add_deprecated_filter( 'nextcf/get_field_group', '5.7.11', 'nextcf/load_field_group' );
nextcf_add_deprecated_filter( 'nextcf/get_field_groups', '5.7.11', 'nextcf/load_field_groups' );
nextcf_add_deprecated_filter( 'nextcf/get_fields', '5.7.11', 'nextcf/load_fields' );

// Register variations for deprecated filters.
nextcf_add_filter_variations( 'nextcf/get_valid_field', array( 'type' ), 0 );

/**
 * nextcf_render_field_wrap_label
 *
 * Renders the field's label.
 *
 * @date    19/9/17
 * @since   5.6.3
 * @deprecated 5.6.5
 *
 * @param   array $field The field array.
 * @return  void
 */
function nextcf_render_field_wrap_label( $field ) {

	// Warning.
	_deprecated_function( __FUNCTION__, '5.7.11', 'nextcf_render_field_label()' );

	// Render.
	nextcf_render_field_label( $field );
}

/**
 * nextcf_render_field_wrap_description
 *
 * Renders the field's instructions.
 *
 * @date    19/9/17
 * @since   5.6.3
 * @deprecated 5.6.5
 *
 * @param   array $field The field array.
 * @return  void
 */
function nextcf_render_field_wrap_description( $field ) {

	// Warning.
	_deprecated_function( __FUNCTION__, '5.7.11', 'nextcf_render_field_instructions()' );

	// Render.
	nextcf_render_field_instructions( $field );
}

/**
 * Returns and array of fields for the given $parent_id.
 *
 * @date    27/02/2014
 * @since   5.0.0.
 * @deprecated  5.7.11
 *
 * @param   integer $parent_id The parent ID.
 * @return  array
 */
function nextcf_get_fields_by_id( $parent_id = 0 ) {

	// Warning.
	_deprecated_function( __FUNCTION__, '5.7.11', 'nextcf_get_field_definitions()' );

	// Return fields.
	return nextcf_get_field_definitions(
		array(
			'ID'  => $parent_id,
			'key' => "group_$parent_id",
		)
	);
}

/**
 * nextcf_update_option
 *
 * A wrapper for the WP update_option but provides logic for a 'no' autoload
 *
 * @date    4/01/2014
 * @since   5.0.0
 * @deprecated  5.7.11
 *
 * @param   string $option   The option name.
 * @param   string $value    The option value.
 * @param   string $autoload An optional autoload value.
 * @return  boolean
 */
function nextcf_update_option( $option = '', $value = '', $autoload = null ) {

	// Warning.
	_deprecated_function( __FUNCTION__, '5.7.11', 'update_option()' );

	// Update.
	if ( $autoload === null ) {
		$autoload = (bool) nextcf_get_setting( 'autoload' );
	}
	return update_option( $option, $value, $autoload );
}

/**
 * nextcf_get_field_reference
 *
 * Finds the field key for a given field name and post_id.
 *
 * @date    26/1/18
 * @since   5.6.5
 * @deprecated  5.6.8
 *
 * @param   string $field_name The name of the field. eg 'sub_heading'
 * @param   mixed  $post_id    The post_id of which the value is saved against
 * @return  string  $reference  The field key
 */
function nextcf_get_field_reference( $field_name, $post_id ) {

	// Warning.
	_deprecated_function( __FUNCTION__, '5.6.8', 'nextcf_get_reference()' );

	// Return reference.
	return nextcf_get_reference( $field_name, $post_id );
}

/**
 * nextcf_get_dir
 *
 * Returns the plugin url to a specified file.
 *
 * @date    28/09/13
 * @since   5.0.0
 * @deprecated  5.6.8
 *
 * @param   string $filename The specified file.
 * @return  string
 */
function nextcf_get_dir( $filename = '' ) {

	// Warning.
	_deprecated_function( __FUNCTION__, '5.6.8', 'nextcf_get_url()' );

	// Return.
	return nextcf_get_url( $filename );
}
