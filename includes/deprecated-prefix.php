<?php
/**
 * Template functions under their former "next_fields_" names.
 *
 * The plugin's prefix is now "nextcf_" (nextcf_get_field(), nextcf_have_rows()...). These aliases
 * keep theme code written for the old names working; each logs a deprecation notice when WP_DEBUG
 * is on. Remove them from your theme by replacing "next_fields_" with "nextcf_".
 *
 * @package NextCF
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Deprecated aliases of the former prefix.

if ( ! function_exists( 'next_fields_get_field' ) ) {
	/**
	 * Deprecated alias of nextcf_get_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_field().
	 * @return mixed
	 */
	function next_fields_get_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_field()' );
		return nextcf_get_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_the_field' ) ) {
	/**
	 * Deprecated alias of nextcf_the_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_the_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_the_field().
	 * @return mixed
	 */
	function next_fields_the_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_the_field()' );
		return nextcf_the_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_field_object' ) ) {
	/**
	 * Deprecated alias of nextcf_get_field_object().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_field_object().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_field_object().
	 * @return mixed
	 */
	function next_fields_get_field_object( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_field_object()' );
		return nextcf_get_field_object( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_fields' ) ) {
	/**
	 * Deprecated alias of nextcf_get_fields().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_fields().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_fields().
	 * @return mixed
	 */
	function next_fields_get_fields( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_fields()' );
		return nextcf_get_fields( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_field_objects' ) ) {
	/**
	 * Deprecated alias of nextcf_get_field_objects().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_field_objects().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_field_objects().
	 * @return mixed
	 */
	function next_fields_get_field_objects( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_field_objects()' );
		return nextcf_get_field_objects( ...$args );
	}
}

if ( ! function_exists( 'next_fields_have_rows' ) ) {
	/**
	 * Deprecated alias of nextcf_have_rows().
	 *
	 * @deprecated 1.0.0 Use nextcf_have_rows().
	 *
	 * @param mixed ...$args Arguments of nextcf_have_rows().
	 * @return mixed
	 */
	function next_fields_have_rows( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_have_rows()' );
		return nextcf_have_rows( ...$args );
	}
}

if ( ! function_exists( 'next_fields_the_row' ) ) {
	/**
	 * Deprecated alias of nextcf_the_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_the_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_the_row().
	 * @return mixed
	 */
	function next_fields_the_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_the_row()' );
		return nextcf_the_row( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_row' ) ) {
	/**
	 * Deprecated alias of nextcf_get_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_row().
	 * @return mixed
	 */
	function next_fields_get_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_row()' );
		return nextcf_get_row( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_row_index' ) ) {
	/**
	 * Deprecated alias of nextcf_get_row_index().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_row_index().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_row_index().
	 * @return mixed
	 */
	function next_fields_get_row_index( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_row_index()' );
		return nextcf_get_row_index( ...$args );
	}
}

if ( ! function_exists( 'next_fields_the_row_index' ) ) {
	/**
	 * Deprecated alias of nextcf_the_row_index().
	 *
	 * @deprecated 1.0.0 Use nextcf_the_row_index().
	 *
	 * @param mixed ...$args Arguments of nextcf_the_row_index().
	 * @return mixed
	 */
	function next_fields_the_row_index( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_the_row_index()' );
		return nextcf_the_row_index( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_row_sub_field' ) ) {
	/**
	 * Deprecated alias of nextcf_get_row_sub_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_row_sub_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_row_sub_field().
	 * @return mixed
	 */
	function next_fields_get_row_sub_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_row_sub_field()' );
		return nextcf_get_row_sub_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_row_sub_value' ) ) {
	/**
	 * Deprecated alias of nextcf_get_row_sub_value().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_row_sub_value().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_row_sub_value().
	 * @return mixed
	 */
	function next_fields_get_row_sub_value( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_row_sub_value()' );
		return nextcf_get_row_sub_value( ...$args );
	}
}

if ( ! function_exists( 'next_fields_reset_rows' ) ) {
	/**
	 * Deprecated alias of nextcf_reset_rows().
	 *
	 * @deprecated 1.0.0 Use nextcf_reset_rows().
	 *
	 * @param mixed ...$args Arguments of nextcf_reset_rows().
	 * @return mixed
	 */
	function next_fields_reset_rows( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_reset_rows()' );
		return nextcf_reset_rows( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_sub_field' ) ) {
	/**
	 * Deprecated alias of nextcf_get_sub_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_sub_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_sub_field().
	 * @return mixed
	 */
	function next_fields_get_sub_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_sub_field()' );
		return nextcf_get_sub_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_the_sub_field' ) ) {
	/**
	 * Deprecated alias of nextcf_the_sub_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_the_sub_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_the_sub_field().
	 * @return mixed
	 */
	function next_fields_the_sub_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_the_sub_field()' );
		return nextcf_the_sub_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_sub_field_object' ) ) {
	/**
	 * Deprecated alias of nextcf_get_sub_field_object().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_sub_field_object().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_sub_field_object().
	 * @return mixed
	 */
	function next_fields_get_sub_field_object( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_sub_field_object()' );
		return nextcf_get_sub_field_object( ...$args );
	}
}

if ( ! function_exists( 'next_fields_get_row_layout' ) ) {
	/**
	 * Deprecated alias of nextcf_get_row_layout().
	 *
	 * @deprecated 1.0.0 Use nextcf_get_row_layout().
	 *
	 * @param mixed ...$args Arguments of nextcf_get_row_layout().
	 * @return mixed
	 */
	function next_fields_get_row_layout( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_get_row_layout()' );
		return nextcf_get_row_layout( ...$args );
	}
}

if ( ! function_exists( 'next_fields_update_field' ) ) {
	/**
	 * Deprecated alias of nextcf_update_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_update_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_update_field().
	 * @return mixed
	 */
	function next_fields_update_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_update_field()' );
		return nextcf_update_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_update_sub_field' ) ) {
	/**
	 * Deprecated alias of nextcf_update_sub_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_update_sub_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_update_sub_field().
	 * @return mixed
	 */
	function next_fields_update_sub_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_update_sub_field()' );
		return nextcf_update_sub_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_delete_field' ) ) {
	/**
	 * Deprecated alias of nextcf_delete_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_delete_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_delete_field().
	 * @return mixed
	 */
	function next_fields_delete_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_delete_field()' );
		return nextcf_delete_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_delete_sub_field' ) ) {
	/**
	 * Deprecated alias of nextcf_delete_sub_field().
	 *
	 * @deprecated 1.0.0 Use nextcf_delete_sub_field().
	 *
	 * @param mixed ...$args Arguments of nextcf_delete_sub_field().
	 * @return mixed
	 */
	function next_fields_delete_sub_field( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_delete_sub_field()' );
		return nextcf_delete_sub_field( ...$args );
	}
}

if ( ! function_exists( 'next_fields_add_row' ) ) {
	/**
	 * Deprecated alias of nextcf_add_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_add_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_add_row().
	 * @return mixed
	 */
	function next_fields_add_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_add_row()' );
		return nextcf_add_row( ...$args );
	}
}

if ( ! function_exists( 'next_fields_add_sub_row' ) ) {
	/**
	 * Deprecated alias of nextcf_add_sub_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_add_sub_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_add_sub_row().
	 * @return mixed
	 */
	function next_fields_add_sub_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_add_sub_row()' );
		return nextcf_add_sub_row( ...$args );
	}
}

if ( ! function_exists( 'next_fields_update_row' ) ) {
	/**
	 * Deprecated alias of nextcf_update_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_update_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_update_row().
	 * @return mixed
	 */
	function next_fields_update_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_update_row()' );
		return nextcf_update_row( ...$args );
	}
}

if ( ! function_exists( 'next_fields_update_sub_row' ) ) {
	/**
	 * Deprecated alias of nextcf_update_sub_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_update_sub_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_update_sub_row().
	 * @return mixed
	 */
	function next_fields_update_sub_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_update_sub_row()' );
		return nextcf_update_sub_row( ...$args );
	}
}

if ( ! function_exists( 'next_fields_delete_row' ) ) {
	/**
	 * Deprecated alias of nextcf_delete_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_delete_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_delete_row().
	 * @return mixed
	 */
	function next_fields_delete_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_delete_row()' );
		return nextcf_delete_row( ...$args );
	}
}

if ( ! function_exists( 'next_fields_delete_sub_row' ) ) {
	/**
	 * Deprecated alias of nextcf_delete_sub_row().
	 *
	 * @deprecated 1.0.0 Use nextcf_delete_sub_row().
	 *
	 * @param mixed ...$args Arguments of nextcf_delete_sub_row().
	 * @return mixed
	 */
	function next_fields_delete_sub_row( ...$args ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'nextcf_delete_sub_row()' );
		return nextcf_delete_sub_row( ...$args );
	}
}

// The former shortcode tag: [next_fields field="price"].
if ( ! shortcode_exists( 'next_fields' ) ) {
	add_shortcode( 'next_fields', 'nextcf_shortcode' );
}
