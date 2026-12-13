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

// Register local stores.
nextcf_register_store( 'local-fields' );
nextcf_register_store( 'local-groups' );
nextcf_register_store( 'local-empty' );
nextcf_register_store( 'local-post-types' );
nextcf_register_store( 'local-taxonomies' );
nextcf_register_store( 'local-ui-options-pages' );

// Register filter.
nextcf_enable_filter( 'local' );

/**
 * nextcf_enable_local
 *
 * Enables the local filter.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   void
 * @return  void
 */
function nextcf_enable_local() {
	nextcf_enable_filter( 'local' );
}

/**
 * nextcf_disable_local
 *
 * Disables the local filter.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   void
 * @return  void
 */
function nextcf_disable_local() {
	nextcf_disable_filter( 'local' );
}

/**
 * nextcf_is_local_enabled
 *
 * Returns true if local fields are enabled.
 *
 * @date    23/1/19
 * @since   5.7.10
 *
 * @param   void
 * @return  boolean
 */
function nextcf_is_local_enabled() {
	return ( nextcf_is_filter_enabled( 'local' ) && nextcf_get_setting( 'local' ) );
}

/**
 * Returns either local store or a dummy store for the given name or post type.
 *
 * @date 23/1/19
 * @since 5.7.10
 *
 * @param string $name      The store name.
 * @param string $post_type The post type for the desired store.
 * @return NextCF_Data
 */
function nextcf_get_local_store( $name = '', $post_type = '' ) {
	if ( '' !== $post_type ) {
		switch ( $post_type ) {
			case 'next-fields-cpt':
				$name = 'post-types';
				break;
			case 'next-fields-taxonomy':
				$name = 'taxonomies';
				break;
			case 'next-fields-group':
				$name = 'groups';
				break;
			case 'next-fields-field':
				$name = 'fields';
				break;
			case 'next-fields-ui-page':
				$name = 'ui-options-pages';
				break;
		}
	}

	if ( nextcf_is_local_enabled() && '' !== $name ) {
		return nextcf_get_store( "local-$name" );
	} else {
		// Return dummy store if not enabled or no name provided.
		return nextcf_get_store( 'local-empty' );
	}
}

/**
 * nextcf_reset_local
 *
 * Resets the local data.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   void
 * @return  void
 */
function nextcf_reset_local() {
	nextcf_get_local_store( 'fields' )->reset();
	nextcf_get_local_store( 'groups' )->reset();
	nextcf_get_local_store( 'post-types' )->reset();
	nextcf_get_local_store( 'taxonomies' )->reset();
}

/**
 * nextcf_get_local_field_groups
 *
 * Returns all local field groups.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   void
 * @return  array
 */
function nextcf_get_local_field_groups() {
	return nextcf_get_local_store( 'groups' )->get();
}

/**
 * Returns local Next Fields posts with the provided post type.
 *
 * @since 6.1
 *
 * @param string $post_type The post type to check for.
 * @return array|mixed
 */
function nextcf_get_local_internal_posts( $post_type = 'next-fields-group' ) {
	return nextcf_get_local_store( '', $post_type )->get();
}

/**
 * nextcf_have_local_field_groups
 *
 * description
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   type $var Description. Default.
 * @return  type Description.
 */
function nextcf_have_local_field_groups() {
	return nextcf_get_local_store( 'groups' )->count() ? true : false;
}

/**
 * nextcf_count_local_field_groups
 *
 * description
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   type $var Description. Default.
 * @return  type Description.
 */
function nextcf_count_local_field_groups() {
	return nextcf_get_local_store( 'groups' )->count();
}

/**
 * nextcf_add_local_field_group
 *
 * Adds a local field group.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   array $field_group The field group array.
 * @return  boolean
 */
function nextcf_add_local_field_group( $field_group ) {
	// Apply default properties needed for import.
	$field_group = wp_parse_args(
		$field_group,
		array(
			'key'    => '',
			'title'  => '',
			'fields' => array(),
			'local'  => 'php',
		)
	);

	// Generate key if only name is provided.
	if ( ! $field_group['key'] ) {
		$field_group_key = 'group_' . nextcf_slugify( $field_group['title'], '_' );
		if ( $field_group_key === 'group_' ) {
			$field_group_key = 'group_' . md5( $field_group['title'] );
		}
		$field_group['key'] = $field_group_key;
	}

	// Bail early if field group already exists.
	if ( nextcf_is_local_field_group( $field_group['key'] ) ) {
		return false;
	}

	// Prepare field group for import (adds menu_order and parent properties to fields).
	$field_group = nextcf_prepare_field_group_for_import( $field_group );

	// Extract fields from group.
	$fields = nextcf_extract_var( $field_group, 'fields' );

	// Add to store
	nextcf_get_local_store( 'groups' )->set( $field_group['key'], $field_group );

	// Add fields
	if ( $fields ) {
		nextcf_add_local_fields( $fields );
	}

	// Return true on success.
	return true;
}

/**
 * Adds a local Next Fields internal post type.
 *
 * @since 6.1
 *
 * @param array  $post      The main Next Fields post array.
 * @param string $post_type The post type being added.
 * @return boolean
 */
function nextcf_add_local_internal_post_type( $post, $post_type ) {
	// Apply default properties needed for import.
	$post = wp_parse_args(
		$post,
		array(
			'key'   => '',
			'title' => '',
			'local' => 'json',
		)
	);

	// Bail early if field group already exists.
	if ( nextcf_is_local_internal_post_type( $post['key'], $post_type ) ) {
		return false;
	}

	// Prepare field group for import (adds menu_order and parent properties to fields).
	$post = nextcf_prepare_internal_post_type_for_import( $post, $post_type );

	// Add to store.
	nextcf_get_local_store( '', $post_type )->set( $post['key'], $post );

	return true;
}

/**
 * nextcf_remove_local_field_group
 *
 * Removes a field group for the given key.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field group key.
 * @return  boolean
 */
function nextcf_remove_local_field_group( $key = '' ) {
	return nextcf_remove_local_internal_post_type( $key, 'next-fields-group' );
}

/**
 * Removes a local Next Fields post with the given key and post type.
 *
 * @since 6.1
 *
 * @param string $key       The Next Fields key.
 * @param string $post_type The Next Fields post type.
 * @return boolean
 */
function nextcf_remove_local_internal_post_type( $key = '', $post_type = 'next-fields-group' ) {
	return nextcf_get_local_store( '', $post_type )->remove( $key );
}

/**
 * nextcf_is_local_field_group
 *
 * Returns true if a field group exists for the given key.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field group key.
 * @return  boolean
 */
function nextcf_is_local_field_group( $key = '' ) {
	return nextcf_get_local_store( 'groups' )->has( $key );
}


/**
 * Returns true if a Next Fields post exists for the given key.
 *
 * @since 6.1
 *
 * @param string $key       The Next Fields key.
 * @param string $post_type The Next Fields post type.
 * @return  boolean
 */
function nextcf_is_local_internal_post_type( $key = '', $post_type = 'next-fields-group' ) {
	return nextcf_get_local_store( '', $post_type )->has( $key );
}

/**
 * nextcf_is_local_field_group_key
 *
 * Returns true if a field group exists for the given key.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field group key.
 * @return  boolean
 */
function nextcf_is_local_field_group_key( $key = '' ) {
	return nextcf_is_local_internal_post_type_key( $key, 'next-fields-group' );
}

/**
 * Returns true if a local Next Fields post exists for the given key.
 *
 * @since 6.1
 *
 * @param string $key       The Next Fields post key.
 * @param string $post_type The post type to check.
 * @return boolean
 */
function nextcf_is_local_internal_post_type_key( $key = '', $post_type = '' ) {
	return nextcf_get_local_store( '', $post_type )->is( $key );
}

/**
 * nextcf_get_local_field_group
 *
 * Returns a field group for the given key.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field group key.
 * @return  (array|null)
 */
function nextcf_get_local_field_group( $key = '' ) {
	return nextcf_get_local_store( 'groups' )->get( $key );
}

/**
 * Returns a Next Fields post for the given key.
 *
 * @since 6.1
 *
 * @param string $key       The field group key.
 * @param string $post_type The Next Fields post type.
 * @return array|null
 */
function nextcf_get_local_internal_post_type( $key = '', $post_type = 'next-fields-group' ) {
	return nextcf_get_local_store( '', $post_type )->get( $key );
}

/**
 * nextcf_add_local_fields
 *
 * Adds an array of local fields.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   array $fields An array of un prepared fields.
 * @return  array
 */
function nextcf_add_local_fields( $fields = array() ) {

	// Prepare for import (allows parent fields to offer up children).
	$fields = nextcf_prepare_fields_for_import( $fields );

	// Add each field.
	foreach ( $fields as $field ) {
		nextcf_add_local_field( $field, true );
	}
}

/**
 * nextcf_get_local_fields
 *
 * Returns all local fields for the given parent.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $parent The parent key.
 * @return  array
 */
function nextcf_get_local_fields( $parent = '' ) {

	// Return children
	if ( $parent ) {
		return nextcf_get_local_store( 'fields' )->query(
			array(
				'parent' => $parent,
			)
		);

		// Return all.
	} else {
		return nextcf_get_local_store( 'fields' )->get();
	}
}

/**
 * nextcf_have_local_fields
 *
 * Returns true if local fields exist.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $parent The parent key.
 * @return  boolean
 */
function nextcf_have_local_fields( $parent = '' ) {
	return nextcf_get_local_fields( $parent ) ? true : false;
}

/**
 * nextcf_count_local_fields
 *
 * Returns the number of local fields for the given parent.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $parent The parent key.
 * @return  integer
 */
function nextcf_count_local_fields( $parent = '' ) {
	return count( nextcf_get_local_fields( $parent ) );
}

/**
 * nextcf_add_local_field
 *
 * Adds a local field.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   array   $field    The field array.
 * @param   boolean $prepared Whether or not the field has already been prepared for import.
 * @return  void
 */
function nextcf_add_local_field( $field, $prepared = false ) {

	// Apply default properties needed for import.
	$field = wp_parse_args(
		$field,
		array(
			'key'    => '',
			'name'   => '',
			'type'   => '',
			'parent' => '',
		)
	);

	// Generate key if only name is provided.
	if ( ! $field['key'] ) {
		$field['key'] = 'field_' . $field['name'];
	}

	// If called directly, allow sub fields to be correctly prepared.
	if ( ! $prepared ) {
		return nextcf_add_local_fields( array( $field ) );
	}

	// Extract attributes.
	$key  = $field['key'];
	$name = $field['name'];

	// Allow sub field to be added multipel times to different parents.
	$store = nextcf_get_local_store( 'fields' );
	if ( $store->is( $key ) ) {
		$old_key = _nextcf_generate_local_key( $store->get( $key ) );
		$new_key = _nextcf_generate_local_key( $field );
		if ( $old_key !== $new_key ) {
			$key = $new_key;
		}
	}

	// Add field.
	$store->set( $key, $field )->alias( $key, $name );
}

/**
 * _nextcf_generate_local_key
 *
 * Generates a unique key based on the field's parent.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field key.
 * @return  boolean
 */
function _nextcf_generate_local_key( $field ) {
	return "{$field['key']}:{$field['parent']}";
}

/**
 * nextcf_remove_local_field
 *
 * Removes a field for the given key.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field key.
 * @return  boolean
 */
function nextcf_remove_local_field( $key = '' ) {
	return nextcf_get_local_store( 'fields' )->remove( $key );
}

/**
 * nextcf_is_local_field
 *
 * Returns true if a field exists for the given key or name.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field group key.
 * @return  boolean
 */
function nextcf_is_local_field( $key = '' ) {
	return nextcf_get_local_store( 'fields' )->has( $key );
}

/**
 * nextcf_is_local_field_key
 *
 * Returns true if a field exists for the given key.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field group key.
 * @return  boolean
 */
function nextcf_is_local_field_key( $key = '' ) {
	return nextcf_get_local_store( 'fields' )->is( $key );
}

/**
 * nextcf_get_local_field
 *
 * Returns a field for the given key.
 *
 * @date    22/1/19
 * @since   5.7.10
 *
 * @param   string $key The field group key.
 * @return  (array|null)
 */
function nextcf_get_local_field( $key = '' ) {
	return nextcf_get_local_store( 'fields' )->get( $key );
}

/**
 * _nextcf_apply_get_local_field_groups
 *
 * Appends local field groups to the provided array.
 *
 * @date    23/1/19
 * @since   5.7.10
 *
 * @param   array $field_groups An array of field groups.
 * @return  array
 */
function _nextcf_apply_get_local_field_groups( $groups = array() ) {
	return _nextcf_apply_get_local_internal_posts( $groups, 'next-fields-group' );
}

/**
 * Appends local Next Fields internal post types to the provided array.
 *
 * @since 6.1
 *
 * @param array  $posts     An array of Next Fields posts.
 * @param string $post_type The Next Fields internal post type being loaded.
 * @return array
 */
function _nextcf_apply_get_local_internal_posts( $posts = array(), $post_type = 'next-fields-group' ) {
	// Get local posts.
	$local_posts = nextcf_get_local_internal_posts( $post_type );

	if ( ! $local_posts ) {
		return $posts;
	}

	// Generate map of "index" => "key" data.
	$map = wp_list_pluck( $posts, 'key' );

	// Loop over local posts and update/append local.
	foreach ( $local_posts as $post ) {
		$i = array_search( $post['key'], $map, true );
		if ( $i !== false ) {
			unset( $post['ID'] );
			$posts[ $i ] = array_merge( $posts[ $i ], $post );
		} else {
			$posts[] = nextcf_get_internal_post_type( $post['key'], $post_type );
		}
	}

	// Sort list via menu_order and title.
	return wp_list_sort(
		$posts,
		array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		)
	);
}
add_filter( 'nextcf/load_field_groups', '_nextcf_apply_get_local_internal_posts', 20, 2 );
add_filter( 'nextcf/load_post_types', '_nextcf_apply_get_local_internal_posts', 20, 2 );
add_filter( 'nextcf/load_taxonomies', '_nextcf_apply_get_local_internal_posts', 20, 2 );
add_filter( 'nextcf/load_ui_options_pages', '_nextcf_apply_get_local_internal_posts', 20, 2 );

/**
 * _nextcf_apply_is_local_field_key
 *
 * Returns true if is a local key.
 *
 * @date    23/1/19
 * @since   5.7.10
 *
 * @param   boolean $bool The result.
 * @param   string  $id   The identifier.
 * @return  boolean
 */
function _nextcf_apply_is_local_field_key( $bool, $id ) {
	return nextcf_is_local_field_key( $id );
}

// Hook into filter.
add_filter( 'nextcf/is_field_key', '_nextcf_apply_is_local_field_key', 20, 2 );

/**
 * _nextcf_apply_is_local_field_group_key
 *
 * Returns true if is a local key.
 *
 * @date    23/1/19
 * @since   5.7.10
 *
 * @param   boolean $bool The result.
 * @param   string  $id   The identifier.
 * @return  boolean
 */
function _nextcf_apply_is_local_field_group_key( $bool, $id ) {
	return nextcf_is_local_field_group_key( $id );
}

/**
 * Returns true if is a local key.
 *
 * @since 6.1
 *
 * @param boolean $bool      The result.
 * @param string  $id        The identifier.
 * @param string  $post_type The post type.
 * @return boolean
 */
function _nextcf_apply_is_local_internal_post_type_key( $bool, $id, $post_type = 'next-fields-group' ) {
	return nextcf_is_local_internal_post_type_key( $id, $post_type );
}

// Hook into filter.
add_filter( 'nextcf/is_field_group_key', '_nextcf_apply_is_local_internal_post_type_key', 20, 3 );
add_filter( 'nextcf/is_post_type_key', '_nextcf_apply_is_local_internal_post_type_key', 20, 3 );
add_filter( 'nextcf/is_taxonomy_key', '_nextcf_apply_is_local_internal_post_type_key', 20, 3 );

/**
 * _nextcf_do_prepare_local_fields
 *
 * Local fields that are added too early will not be correctly prepared by the field type class.
 *
 * @date    23/1/19
 * @since   5.7.10
 *
 * @param   void
 * @return  void
 */
function _nextcf_do_prepare_local_fields() {

	// Get fields.
	$fields = nextcf_get_local_fields();

	// If fields have been registered early, re-add to correctly prepare them.
	if ( $fields ) {
		nextcf_add_local_fields( $fields );
	}
}

// Hook into action.
add_action( 'nextcf/include_fields', '_nextcf_do_prepare_local_fields', 0, 1 );
