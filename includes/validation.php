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
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'nextcf_validation' ) ) :
	class nextcf_validation {

		/**
		 * An array of validation errors.
		 * @var array
		 */
		public $errors = array();

		/**
		 * This function will setup the class functionality
		 *
		 * @type    function
		 * @date    5/03/2014
		 * @since   5.0.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function __construct() {

			// ajax
			add_action( 'wp_ajax_nextcf/validate_save_post', array( $this, 'ajax_validate_save_post' ) );
			add_action( 'wp_ajax_nopriv_nextcf/validate_save_post', array( $this, 'ajax_validate_save_post' ) );
			add_action( 'nextcf/validate_save_post', array( $this, 'nextcf_validate_save_post' ), 5 );
		}


		/**
		 * This function will add an error message for a field
		 *
		 * @type    function
		 * @date    25/11/2013
		 * @since   5.0.0
		 *
		 * @param   $input (string) name attribute of DOM elmenet
		 * @param   $message (string) error message
		 * @return  $post_id (int)
		 */
		function add_error( $input, $message ) {

			// add to array
			$this->errors[] = array(
				'input'   => $input,
				'message' => $message,
			);
		}


		/**
		 * This function will return an error for a given input
		 *
		 * @type    function
		 * @date    5/03/2016
		 * @since   5.3.2
		 *
		 * @param   $input (string) name attribute of DOM elmenet
		 * @return  (mixed)
		 */
		function get_error( $input ) {

			// bail early if no errors
			if ( empty( $this->errors ) ) {
				return false;
			}

			// loop
			foreach ( $this->errors as $error ) {
				if ( $error['input'] === $input ) {
					return $error;
				}
			}

			// return
			return false;
		}


		/**
		 * This function will return validation errors
		 *
		 * @type    function
		 * @date    25/11/2013
		 * @since   5.0.0
		 *
		 * @param   n/a
		 * @return  (array|boolean)
		 */
		function get_errors() {

			// bail early if no errors
			if ( empty( $this->errors ) ) {
				return false;
			}

			// return
			return $this->errors;
		}


		/**
		 * This function will remove all errors
		 *
		 * @type    function
		 * @date    4/03/2016
		 * @since   5.3.2
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function reset_errors() {

			$this->errors = array();
		}

		/**
		 * Validates $_POST data via AJAX prior to save.
		 *
		 * @since   5.0.9
		 *
		 * @return void
		 */
		public function ajax_validate_save_post() {
			if ( ! nextcf_verify_ajax() ) {
				if ( empty( $_REQUEST['nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks whether a nonce was sent, to pick the error message after verification failed.
					$nonce_error = __( 'Next Fields was unable to perform validation because no nonce was received by the server.', 'next-custom-fields' );
				} else {
					$nonce_error = __( 'Next Fields was unable to perform validation because the provided nonce failed verification.', 'next-custom-fields' );
				}

				$nonce_error_data = array(
					'input'   => false,
					'message' => $nonce_error,
				);

				$nonce_help_url = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/validation-nonce-errors/', 'docs', 'validation-nonce' );
				if ( '' !== $nonce_help_url ) {
					$nonce_error_data['action'] = array(
						'label' => __( 'Learn more', 'next-custom-fields' ),
						'url'   => $nonce_help_url,
					);
				}

				wp_send_json_success(
					array(
						'valid'  => 0,
						'errors' => array( $nonce_error_data ),
					)
				);
			}

			$json = array(
				'valid'  => 1,
				'errors' => 0,
			);

			if ( nextcf_validate_save_post() ) {
				wp_send_json_success( $json );
			}

			$json['valid']  = 0;
			$json['errors'] = nextcf_get_validation_errors();

			wp_send_json_success( $json );
		}

		/**
		 * Loops over $_POST data and validates Next Fields values.
		 *
		 * @since   5.4.0
		 */
		public function nextcf_validate_save_post() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified elsewhere.
			$post_type = nextcf_request_arg( 'post_type', false );
			$screen    = nextcf_request_arg( '_nextcf_screen', false );

			$is_internal = in_array( $screen, array( 'post_type', 'taxonomy', 'ui_options_page' ), true ) && in_array( $post_type, array( 'next-fields-cpt', 'next-fields-taxonomy', 'next-fields-ui-page' ), true );

			// Post type, taxonomy and options page settings are validated only for the plugin's admins.
			if ( ( $is_internal || nextcf_request_arg( 'nextcf_ui_options_page' ) ) && ! nextcf_current_user_can_admin() ) {
				return;
			}

			if ( $is_internal ) {
				nextcf_validate_internal_post_type_values( $post_type );
			} elseif ( nextcf_request_arg( 'nextcf_ui_options_page' ) ) {
				nextcf_validate_internal_post_type_values( 'next-fields-ui-page' );
			} else {
				// Bail early if no matching $_POST.
				if ( empty( $_POST['nextcf'] ) ) {
					return;
				}

				// Sanitized exactly like nextcf_save_post() does before saving (post HTML allowlist), so
				// validation checks the values that will be stored. Kept slashed like the saved data;
				// nothing is saved here.
				$values = wp_kses_post_deep( $_POST['nextcf'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanitized by wp_kses_post_deep(); see above.

				nextcf_validate_values( $values, 'nextcf' );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}
	}

	// initialize
	nextcf()->validation = new nextcf_validation();
endif; // class_exists check


/**
 * Public functions
 *
 * alias of nextcf()->validation->function()
 *
 * @type    function
 * @date    6/10/13
 * @since   5.0.0
 *
 * @param   n/a
 * @return  n/a
 */
function nextcf_add_validation_error( $input, $message = '' ) {

	return nextcf()->validation->add_error( $input, $message );
}

function nextcf_get_validation_errors() {

	return nextcf()->validation->get_errors();
}

function nextcf_get_validation_error() {

	return nextcf()->validation->get_error( $input );
}

function nextcf_reset_validation_errors() {

	return nextcf()->validation->reset_errors();
}


/**
 * This function will validate $_POST data and add errors
 *
 * @type    function
 * @date    25/11/2013
 * @since   5.0.0
 *
 * @param   $show_errors (boolean) if true, errors will be shown via a wp_die screen
 * @return  (boolean)
 */
function nextcf_validate_save_post( $show_errors = false ) {

	// action
	do_action( 'nextcf/validate_save_post' );

	// vars
	$errors = nextcf_get_validation_errors();

	// bail early if no errors
	if ( ! $errors ) {
		return true;
	}

	// show errors
	if ( $show_errors ) {
		$message  = '<h2>' . __( 'Validation failed', 'next-custom-fields' ) . '</h2>';
		$message .= '<ul>';
		foreach ( $errors as $error ) {
			$message .= '<li>' . $error['message'] . '</li>';
		}
		$message .= '</ul>';

		// die
		wp_die( wp_kses( (string) $message, 'nextcf' ), esc_html__( 'Validation failed', 'next-custom-fields' ) );
	}

	// return
	return false;
}


/**
 * This function will validate an array of field values
 *
 * @type    function
 * @date    6/10/13
 * @since   5.0.0
 *
 * @param   values (array)
 * @param   $input_prefix (string)
 * @return  n/a
 */
function nextcf_validate_values( $values, $input_prefix = '' ) {

	// bail early if empty
	if ( empty( $values ) ) {
		return;
	}

	// loop
	foreach ( $values as $key => $value ) {

		// vars
		$field = nextcf_get_field_definition( $key );
		$input = $input_prefix . '[' . $key . ']';

		// bail early if not found
		if ( ! $field ) {
			continue;
		}

		// validate
		nextcf_validate_value( $value, $field, $input );
	}
}


/**
 * This function will validate a field's value
 *
 * @type    function
 * @date    6/10/13
 * @since   5.0.0
 *
 * @param   n/a
 * @return  n/a
 */
function nextcf_validate_value( $value, $field, $input ) {

	// vars
	$valid   = true;
	/* translators: %s: field label */
	$message = sprintf( __( '%s value is required', 'next-custom-fields' ), $field['label'] );

	// valid
	if ( $field['required'] ) {

		// valid is set to false if the value is empty, but allow 0 as a valid value
		if ( empty( $value ) && ! is_numeric( $value ) ) {
			$valid = false;
		}
	}

	/**
	* Filters whether the value is valid.
	*
	* @date    28/09/13
	* @since   5.0.0
	*
	* @param   bool $valid The valid status. Return a string to display a custom error message.
	* @param   mixed $value The value.
	* @param   array $field The field array.
	* @param   string $input The input element's name attribute.
	*/
	$valid = apply_filters( "nextcf/validate_value/type={$field['type']}", $valid, $value, $field, $input );
	$valid = apply_filters( "nextcf/validate_value/name={$field['_name']}", $valid, $value, $field, $input );
	$valid = apply_filters( "nextcf/validate_value/key={$field['key']}", $valid, $value, $field, $input );
	$valid = apply_filters( 'nextcf/validate_value', $valid, $value, $field, $input );

	// allow $valid to be a custom error message
	if ( ! empty( $valid ) && is_string( $valid ) ) {
		$message = $valid;
		$valid   = false;
	}

	if ( ! $valid ) {
		nextcf_add_validation_error( $input, $message );
		return false;
	}

	// return
	return true;
}
