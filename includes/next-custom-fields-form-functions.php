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

// Register store for form data.
nextcf_register_store( 'form' );

/**
 * nextcf_set_form_data
 *
 * Sets data about the current form.
 *
 * @date    6/10/13
 * @since   5.0.0
 *
 * @param   string $name The store name.
 * @param   array  $data Array of data to start the store with.
 * @return  NextCF_Data
 */
function nextcf_set_form_data( $name = '', $data = false ) {
	return nextcf_get_store( 'form' )->set( $name, $data );
}

/**
 * nextcf_get_form_data
 *
 * Gets data about the current form.
 *
 * @date    6/10/13
 * @since   5.0.0
 *
 * @param   string $name The store name.
 * @return  mixed
 */
function nextcf_get_form_data( $name = '' ) {
	return nextcf_get_store( 'form' )->get( $name );
}

/**
 * nextcf_form_data
 *
 * Called within a form to set important information and render hidden inputs.
 *
 * @date    15/10/13
 * @since   5.0.0
 *
 * @param   void
 * @return  void
 */
function nextcf_form_data( $data = array() ) {

	// Apply defaults.
	$data = wp_parse_args(
		$data,
		array(

			/** @type string The current screen (post, user, taxonomy, etc). */
			'screen'     => 'post',

			/** @type int|string The ID of current post being edited. */
			'post_id'    => 0,

			/** @type bool Enables AJAX validation. */
			'validation' => true,
		)
	);

	// Create nonce using screen.
	$data['nonce'] = wp_create_nonce( $data['screen'] );

	// Append "changed" input used within "_wp_post_revision_fields" action.
	$data['changed'] = 0;

	// Set data.
	nextcf_set_form_data( $data );

	// Render HTML.
	?>
	<div id="next-custom-fields-form-data" class="next-custom-fields-hidden">
		<?php

		// Create hidden inputs from $data
		foreach ( $data as $name => $value ) {
			nextcf_hidden_input(
				array(
					'id'    => '_nextcf_' . $name,
					'name'  => '_nextcf_' . $name,
					'value' => $value,
				)
			);
		}

		/**
		 * Fires within the #next-custom-fields-form-data element to add extra HTML.
		 *
		 * @date    15/10/13
		 * @since   5.0.0
		 *
		 * @param   array $data The form data.
		 */
		do_action( 'nextcf/form_data', $data );
		do_action( 'nextcf/input/form_data', $data );

		?>
	</div>
	<?php
}


/**
 * Returns the keys of the fields shown on a screen: the fields of the field groups whose
 * location rules match the screen (the same lookup the screen uses to render them).
 *
 * @since 1.0.2
 *
 * @param array $screen Screen args for nextcf_get_field_groups(), e.g. array( 'post_id' => 12, 'post_type' => 'post' ).
 * @return string[]
 */
function nextcf_get_screen_field_keys( $screen ) {
	$keys = array();

	foreach ( nextcf_get_field_groups( $screen ) as $field_group ) {
		foreach ( (array) nextcf_get_field_definitions( $field_group ) as $field ) {
			if ( is_array( $field ) && ! empty( $field['key'] ) ) {
				$keys[] = $field['key'];
			}
		}
	}

	/**
	 * Filters the field keys that may be saved from a screen.
	 *
	 * @since 1.0.2
	 *
	 * @param string[] $keys   Field keys.
	 * @param array    $screen Screen args.
	 */
	return array_values( array_unique( (array) apply_filters( 'nextcf/screen_field_keys', $keys, $screen ) ) );
}

/**
 * Keeps only the values of fields shown on a screen. A request cannot save fields of field
 * groups that are not shown there (another location, user role, post type...).
 *
 * @since 1.0.2
 *
 * @param array $values Submitted values keyed by field key.
 * @param array $screen Screen args for nextcf_get_field_groups().
 * @return array
 */
function nextcf_filter_values_for_screen( $values, $screen ) {
	if ( ! is_array( $values ) ) {
		return array();
	}

	return array_intersect_key( $values, array_flip( nextcf_get_screen_field_keys( $screen ) ) );
}

/**
 * Limits $_POST['nextcf'] to the fields shown on a screen. Call it after the nonce and
 * capability checks and before validating and saving.
 *
 * @since 1.0.2
 *
 * @param array $screen Screen args for nextcf_get_field_groups().
 * @return void
 */
function nextcf_restrict_posted_values_to_screen( $screen ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Callers verify the nonce and capability first.
	if ( ! isset( $_POST['nextcf'] ) ) {
		return;
	}

	$_POST['nextcf'] = nextcf_filter_values_for_screen( $_POST['nextcf'], $screen ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Only removes keys; the values are sanitized in nextcf_save_post() and each field's update_value().
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}

/**
 * nextcf_save_post
 *
 * Saves the $_POST data.
 *
 * @date    15/10/13
 * @since   5.0.0
 *
 * @param   integer|string $post_id The post id.
 * @param   array          $values  An array of values to override $_POST.
 * @return  boolean True if save was successful.
 */
function nextcf_save_post( $post_id = 0, $values = null ) {

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified elsewhere.
	// Override $_POST data with $values.
	if ( $values !== null ) {
		$_POST['nextcf'] = $values;
	}

	// Files in $_FILES belong to the submitted form only. A save with values passed in
	// (widgets, menu items, the Customizer) never takes files from the request.
	nextcf_set_form_data( 'upload_files', null === $values );

	// Bail early if no data to save.
	if ( empty( $_POST['nextcf'] ) ) {
		return false;
	}

	// Set form data (useful in various filters/actions).
	nextcf_set_form_data( 'post_id', $post_id );

	// Filter the submitted values for every user, including those with the 'unfiltered_html'
	// capability: field values never store scripts or other HTML outside the post allowlist.
	$_POST['nextcf'] = wp_kses_post_deep( $_POST['nextcf'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by wp_kses_post_deep(); kept slashed on purpose: the values go to update_metadata(), which unslashes them.
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	// Do generic action.
	do_action( 'nextcf/save_post', $post_id );

	// Return true.
	return true;
}

/**
 * _nextcf_do_save_post
 *
 * Private function hooked into 'nextcf/save_post' to actually save the $_POST data.
 * This allows developers to hook in before and after Next Fields has actually saved the data.
 *
 * @date    11/1/19
 * @since   5.7.10
 *
 * @param   integer|string $post_id The post id.
 * @return  void
 */
function _nextcf_do_save_post( $post_id = 0 ) {

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified elsewhere.
	if ( ! empty( $_POST['nextcf'] ) ) {
		nextcf_update_values( $_POST['nextcf'], $post_id ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Each field type sanitizes its value in update_value(); kept slashed because update_metadata() unslashes.
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}

// Run during generic action.
add_action( 'nextcf/save_post', '_nextcf_do_save_post' );
