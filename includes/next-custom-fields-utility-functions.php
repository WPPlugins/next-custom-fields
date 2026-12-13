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

// Globals.
global $nextcf_stores, $nextcf_instances;

// Initialize plaeholders.
$nextcf_stores    = array();
$nextcf_instances = array();

/**
 * nextcf_new_instance
 *
 * Creates a new instance of the given class and stores it in the instances data store.
 *
 * @date    9/1/19
 * @since   5.7.10
 *
 * @param   string $class The class name.
 * @return  object The instance.
 */
function nextcf_new_instance( $class = '' ) {
	global $nextcf_instances;
	return $nextcf_instances[ $class ] = new $class();
}

/**
 * Returns an instance for the given class.
 *
 * @date  9/1/19
 * @since 5.7.10
 *
 * @param string $class The class name.
 * @return object The instance.
 */
function nextcf_get_instance( $class = '' ) {
	global $nextcf_instances;
	if ( ! isset( $nextcf_instances[ $class ] ) ) {
		$nextcf_instances[ $class ] = new $class();
	}
	return $nextcf_instances[ $class ];
}

/**
 * nextcf_register_store
 *
 * Registers a data store.
 *
 * @date    9/1/19
 * @since   5.7.10
 *
 * @param   string $name The store name.
 * @param   array  $data Array of data to start the store with.
 * @return  NextCF_Data
 */
function nextcf_register_store( $name = '', $data = false ) {

	// Create store.
	$store = new NextCF_Data( $data );

	// Register store.
	global $nextcf_stores;
	$nextcf_stores[ $name ] = $store;

	// Return store.
	return $store;
}

/**
 * nextcf_get_store
 *
 * Returns a data store.
 *
 * @date    9/1/19
 * @since   5.7.10
 *
 * @param   string $name The store name.
 * @return  NextCF_Data
 */
function nextcf_get_store( $name = '' ) {
	global $nextcf_stores;
	return isset( $nextcf_stores[ $name ] ) ? $nextcf_stores[ $name ] : false;
}

/**
 * nextcf_switch_stores
 *
 * Triggered when switching between sites on a multisite installation.
 *
 * @date    13/2/19
 * @since   5.7.11
 *
 * @param   integer                       $site_id New blog ID.
 * @param   int prev_blog_id Prev blog ID.
 * @return  void
 */
function nextcf_switch_stores( $site_id, $prev_site_id ) {

	// Loop over stores and call switch_site().
	global $nextcf_stores;
	foreach ( $nextcf_stores as $store ) {
		$store->switch_site( $site_id, $prev_site_id );
	}
}
add_action( 'switch_blog', 'nextcf_switch_stores', 10, 2 );

/**
 * nextcf_get_path
 *
 * Returns the plugin path to a specified file.
 *
 * @date    28/9/13
 * @since   5.0.0
 *
 * @param   string $filename The specified file.
 * @return  string
 */
function nextcf_get_path( $filename = '' ) {
	return NEXTCF_PATH . ltrim( $filename, '/' );
}

/**
 * nextcf_get_url
 *
 * Returns the plugin url to a specified file.
 * This function also defines the NEXTCF_URL constant.
 *
 * @date    12/12/17
 * @since   5.6.8
 *
 * @param   string $filename The specified file.
 * @return  string
 */
function nextcf_get_url( $filename = '' ) {
	if ( ! defined( 'NEXTCF_URL' ) ) {
		define( 'NEXTCF_URL', nextcf_get_setting( 'url' ) );
	}
	return NEXTCF_URL . ltrim( $filename, '/' );
}

/**
 * Includes a file within the Next Fields plugin.
 *
 * @date    10/3/14
 * @since   5.0.0
 *
 * @param   string $filename The specified file.
 * @return  void
 */
function nextcf_include( $filename = '' ) {
	$file_path = nextcf_get_path( $filename );
	if ( file_exists( $file_path ) ) {
		include_once $file_path;
	}
}
