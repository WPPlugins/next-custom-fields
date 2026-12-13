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
 * Get a Next Fields taxonomy as an array
 *
 * @param integer|string $id The post ID being queried.
 * @return array|false The taxonomy object.
 */
function nextcf_get_taxonomy( $id ) {
	return nextcf_get_internal_post_type( $id, 'next-fields-taxonomy' );
}

/**
 * Retrieves a raw Next Fields taxonomy.
 *
 * @since   6.1
 *
 * @param   integer|string $id The post ID.
 * @return  array|false The taxonomy array.
 */
function nextcf_get_raw_taxonomy( $id ) {
	return nextcf_get_raw_internal_post_type( $id, 'next-fields-taxonomy' );
}

/**
 * Gets a post object for a Next Fields taxonomy.
 *
 * @since 6.1
 *
 * @param integer|string $id The post ID, key, or name.
 * @return object|boolean The post object, or false on failure.
 */
function nextcf_get_taxonomy_post( $id ) {
	return nextcf_get_internal_post_type_post( $id, 'next-fields-taxonomy' );
}

/**
 * Returns true if the given identifier is a Next Fields taxonomy key.
 *
 * @since 6.1
 *
 * @param string $id The identifier.
 * @return boolean
 */
function nextcf_is_taxonomy_key( $id ) {
	return nextcf_is_internal_post_type_key( $id, 'next-fields-taxonomy' );
}

/**
 * Validates a Next Fields taxonomy.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return array|boolean
 */
function nextcf_validate_taxonomy( array $taxonomy = array() ) {
	return nextcf_validate_internal_post_type( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Translates the settings for a Next Fields taxonomy.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return array
 */
function nextcf_translate_taxonomy( array $taxonomy ) {
	return nextcf_translate_internal_post_type( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Returns an array of Next Fields taxonomies for the given $filter.
 *
 * @since 6.1
 *
 * @param array $filter An array of args to filter results by.
 * @return array
 */
function nextcf_get_nextcf_taxonomies( array $filter = array() ) {
	return nextcf_get_internal_post_type_posts( 'next-fields-taxonomy', $filter );
}

/**
 * Returns an array of raw Next Fields taxonomies.
 *
 * @since 6.1
 *
 * @return array
 */
function nextcf_get_raw_taxonomies() {
	return nextcf_get_raw_internal_post_type_posts( 'next-fields-taxonomy' );
}

/**
 * Returns a filtered array of Next Fields taxonomies based on the given $args.
 *
 * @since 6.1
 *
 * @param array $taxonomies An array of Next Fields taxonomies.
 * @param array $args       An array of args to filter by.
 * @return array
 */
function nextcf_filter_taxonomies( array $taxonomies, array $args = array() ) {
	return nextcf_filter_internal_post_type_posts( $taxonomies, $args, 'next-fields-taxonomy' );
}

/**
 * Updates a Next Fields taxonomy in the database.
 *
 * @since   6.1
 *
 * @param array $taxonomy The main Next Fields taxonomy array.
 * @return array
 */
function nextcf_update_taxonomy( array $taxonomy ) {
	return nextcf_update_internal_post_type( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Deletes all caches for the provided Next Fields taxonomy.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return void
 */
function nextcf_flush_taxonomy_cache( array $taxonomy ) {
	nextcf_flush_internal_post_type_cache( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Deletes a Next Fields taxonomy from the database.
 *
 * @since 6.1
 *
 * @param integer|string $id The Next Fields taxonomy ID, key or name.
 * @return boolean True if taxonomy was deleted.
 */
function nextcf_delete_taxonomy( $id = 0 ) {
	return nextcf_delete_internal_post_type( $id, 'next-fields-taxonomy' );
}

/**
 * Trashes a Next Fields taxonomy.
 *
 * @since 6.1
 *
 * @param integer|string $id The taxonomy ID, key, or name.
 * @return boolean True if taxonomy was trashed.
 */
function nextcf_trash_taxonomy( $id = 0 ) {
	return nextcf_trash_internal_post_type( $id, 'next-fields-taxonomy' );
}

/**
 * Restores a Next Fields taxonomy from the trash.
 *
 * @since 6.1
 *
 * @param integer|string $id The taxonomy ID, key, or name.
 * @return boolean True if taxonomy was untrashed.
 */
function nextcf_untrash_taxonomy( $id = 0 ) {
	return nextcf_untrash_internal_post_type( $id, 'next-fields-taxonomy' );
}

/**
 * Returns true if the given params match a Next Fields taxonomy.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return boolean
 */
function nextcf_is_taxonomy( $taxonomy ) {
	return nextcf_is_internal_post_type( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Duplicates a Next Fields taxonomy.
 *
 * @since 6.1
 *
 * @param integer|string $id          The Next Fields taxonomy ID, key or name.
 * @param integer        $new_post_id Optional ID to override.
 * @return array|boolean The new Next Fields taxonomy, or false on failure.
 */
function nextcf_duplicate_taxonomy( $id = 0, $new_post_id = 0 ) {
	return nextcf_duplicate_internal_post_type( $id, $new_post_id, 'next-fields-taxonomy' );
}

/**
 * Activates or deactivates a Next Fields taxonomy.
 *
 * @param integer|string $id       The Next Fields taxonomy ID, key or name.
 * @param boolean        $activate True if the taxonomy should be activated.
 * @return boolean
 */
function nextcf_update_taxonomy_active_status( $id, $activate = true ) {
	return nextcf_update_internal_post_type_active_status( $id, $activate, 'next-fields-taxonomy' );
}

/**
 * Checks if the current user can edit the taxonomy and returns the edit url.
 *
 * @since 6.1
 *
 * @param integer $post_id The Next Fields taxonomy ID.
 * @return string
 */
function nextcf_get_taxonomy_edit_link( $post_id ) {
	return nextcf_get_internal_post_type_edit_link( $post_id, 'next-fields-taxonomy' );
}

/**
 * Returns a modified Next Fields taxonomy ready for export.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return array
 */
function nextcf_prepare_taxonomy_for_export( array $taxonomy = array() ) {
	return nextcf_prepare_internal_post_type_for_export( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Exports a Next Fields taxonomy as PHP.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return string|boolean
 */
function nextcf_export_taxonomy_as_php( array $taxonomy ) {
	return nextcf_export_internal_post_type_as_php( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Prepares a Next Fields taxonomy for the import process.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return array
 */
function nextcf_prepare_taxonomy_for_import( array $taxonomy = array() ) {
	return nextcf_prepare_internal_post_type_for_import( $taxonomy, 'next-fields-taxonomy' );
}

/**
 * Imports a Next Fields taxonomy into the database.
 *
 * @since 6.1
 *
 * @param array $taxonomy The Next Fields taxonomy array.
 * @return array The imported taxonomy.
 */
function nextcf_import_taxonomy( array $taxonomy ) {
	return nextcf_import_internal_post_type( $taxonomy, 'next-fields-taxonomy' );
}
