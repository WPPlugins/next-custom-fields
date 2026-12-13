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

/**
 * Get a Next Fields CPT as an array
 *
 * @param integer|string $id The post ID being queried.
 * @return array|false The post type object.
 */
function nextcf_get_post_type( $id ) {
	return nextcf_get_internal_post_type( $id, 'next-fields-cpt' );
}

/**
 * Retrieves a raw Next Fields CPT.
 *
 * @since   6.1
 *
 * @param   integer|string $id The post ID.
 * @return  array|false The internal post type array.
 */
function nextcf_get_raw_post_type( $id ) {
	return nextcf_get_raw_internal_post_type( $id, 'next-fields-cpt' );
}

/**
 * Gets a post object for a Next Fields CPT.
 *
 * @since 6.1
 *
 * @param integer|string $id The post ID, key, or name.
 * @return object|boolean The post object, or false on failure.
 */
function nextcf_get_post_type_post( $id ) {
	return nextcf_get_internal_post_type_post( $id, 'next-fields-cpt' );
}

/**
 * Returns true if the given identifier is a Next Fields CPT key.
 *
 * @since 6.1
 *
 * @param string $id The identifier.
 * @return boolean
 */
function nextcf_is_post_type_key( $id ) {
	return nextcf_is_internal_post_type_key( $id, 'next-fields-cpt' );
}

/**
 * Validates a Next Fields CPT.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return array|boolean
 */
function nextcf_validate_post_type( array $post_type = array() ) {
	return nextcf_validate_internal_post_type( $post_type, 'next-fields-cpt' );
}

/**
 * Translates the settings for a Next Fields internal post type.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return array
 */
function nextcf_translate_post_type( array $post_type ) {
	return nextcf_translate_internal_post_type( $post_type, 'next-fields-cpt' );
}

/**
 * Returns and array of Next Fields post types for the given $filter.
 *
 * @since 6.1
 *
 * @param array $filter An array of args to filter results by.
 * @return array
 */
function nextcf_get_nextcf_post_types( array $filter = array() ) {
	return nextcf_get_internal_post_type_posts( 'next-fields-cpt', $filter );
}

/**
 * Returns an array of raw Next Fields post types.
 *
 * @since 6.1
 *
 * @return array
 */
function nextcf_get_raw_post_types() {
	return nextcf_get_raw_internal_post_type_posts( 'next-fields-cpt' );
}

/**
 * Returns a filtered array of Next Fields post types based on the given $args.
 *
 * @since 6.1
 *
 * @param array $post_types An array of Next Fields posts.
 * @param array $args       An array of args to filter by.
 * @return array
 */
function nextcf_filter_post_types( array $post_types, array $args = array() ) {
	return nextcf_filter_internal_post_type_posts( $post_types, $args, 'next-fields-cpt' );
}

/**
 * Updates a Next Fields post type in the database.
 *
 * @since   6.1
 *
 * @param array $post_type The main Next Fields post type array.
 * @return array
 */
function nextcf_update_post_type( array $post_type ) {
	return nextcf_update_internal_post_type( $post_type, 'next-fields-cpt' );
}

/**
 * Deletes all caches for the provided Next Fields post type.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return void
 */
function nextcf_flush_post_type_cache( array $post_type ) {
	nextcf_flush_internal_post_type_cache( $post_type, 'next-fields-cpt' );
}

/**
 * Deletes a Next Fields post type from the database.
 *
 * @since 6.1
 *
 * @param integer|string $id The Next Fields post type ID, key or name.
 * @return boolean True if post type was deleted.
 */
function nextcf_delete_post_type( $id = 0 ) {
	return nextcf_delete_internal_post_type( $id, 'next-fields-cpt' );
}

/**
 * Trashes a Next Fields post type.
 *
 * @since 6.1
 *
 * @param integer|string $id The post type ID, key, or name.
 * @return boolean True if post was trashed.
 */
function nextcf_trash_post_type( $id = 0 ) {
	return nextcf_trash_internal_post_type( $id, 'next-fields-cpt' );
}

/**
 * Restores a Next Fields post type from the trash.
 *
 * @since 6.1
 *
 * @param integer|string $id The post type ID, key, or name.
 * @return boolean True if post was untrashed.
 */
function nextcf_untrash_post_type( $id = 0 ) {
	return nextcf_untrash_internal_post_type( $id, 'next-fields-cpt' );
}

/**
 * Returns true if the given params match a Next Fields post type.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return boolean
 */
function nextcf_is_post_type( $post_type ) {
	return nextcf_is_internal_post_type( $post_type, 'next-fields-cpt' );
}

/**
 * Duplicates a Next Fields post type.
 *
 * @since 6.1
 *
 * @param integer|string $id          The Next Fields post type ID, key or name.
 * @param integer        $new_post_id Optional ID to override.
 * @return array|boolean The new Next Fields post type, or false on failure.
 */
function nextcf_duplicate_post_type( $id = 0, $new_post_id = 0 ) {
	return nextcf_duplicate_internal_post_type( $id, $new_post_id, 'next-fields-cpt' );
}

/**
 * Activates or deactivates a Next Fields post type.
 *
 * @param integer|string $id       The Next Fields post type ID, key or name.
 * @param boolean        $activate True if the post type should be activated.
 * @return boolean
 */
function nextcf_update_post_type_active_status( $id, $activate = true ) {
	return nextcf_update_internal_post_type_active_status( $id, $activate, 'next-fields-cpt' );
}

/**
 * Checks if the current user can edit the post type and returns the edit url.
 *
 * @since 6.1
 *
 * @param integer $post_id The Next Fields post type ID.
 * @return string
 */
function nextcf_get_post_type_edit_link( $post_id ) {
	return nextcf_get_internal_post_type_edit_link( $post_id, 'next-fields-cpt' );
}

/**
 * Returns a modified Next Fields post type ready for export.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return array
 */
function nextcf_prepare_post_type_for_export( array $post_type = array() ) {
	return nextcf_prepare_internal_post_type_for_export( $post_type, 'next-fields-cpt' );
}

/**
 * Exports a Next Fields post type as PHP.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return string|boolean
 */
function nextcf_export_post_type_as_php( array $post_type ) {
	return nextcf_export_internal_post_type_as_php( $post_type, 'next-fields-cpt' );
}

/**
 * Prepares a Next Fields post type for the import process.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return array
 */
function nextcf_prepare_post_type_for_import( array $post_type = array() ) {
	return nextcf_prepare_internal_post_type_for_import( $post_type, 'next-fields-cpt' );
}

/**
 * Imports a Next Fields post type into the database.
 *
 * @since 6.1
 *
 * @param array $post_type The Next Fields post type array.
 * @return array The imported post type.
 */
function nextcf_import_post_type( array $post_type ) {
	return nextcf_import_internal_post_type( $post_type, 'next-fields-cpt' );
}

/**
 * Exports the "Enter Title Here" text for the provided Next Fields post types.
 *
 * @since 6.2.1
 *
 * @param array $post_types The post types being exported.
 * @return string
 */
function nextcf_export_enter_title_here( array $post_types ) {
	$to_export = array();
	$export    = '';

	foreach ( $post_types as $post_type ) {
		if ( ! empty( $post_type['enter_title_here'] ) ) {
			$to_export[ $post_type['post_type'] ] = $post_type['enter_title_here'];
		}
	}

	if ( ! empty( $to_export ) ) {
		$export .= "\r\nadd_filter( 'enter_title_here', function( \$default, \$post ) {\r\n";
		$export .= "\tswitch ( \$post->post_type ) {\r\n";

		foreach ( $to_export as $post_type => $enter_title_here ) {
			$export .= "\t\tcase '$post_type':\r\n\t\t\treturn '$enter_title_here';\r\n";
		}

		$export .= "\t}\r\n\r\n\treturn \$default;\r\n}, 10, 2 );\r\n\r\n";
	}

	return esc_textarea( $export );
}
