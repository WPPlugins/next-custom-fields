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

if ( ! class_exists( 'nextcf_form_widget' ) ) :
	class nextcf_form_widget {

		/**
		 * Preview values.
		 * @var array
		 */
		public $preview_values = array();

		/**
		 * Preview reference.
		 * @var array
		 */
		public $preview_reference = array();

		/**
		 * Preview errors.
		 * @var array
		 */
		public $preview_errors = array();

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

			// actions
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
			add_action( 'in_widget_form', array( $this, 'edit_widget' ), 10, 3 );
			add_action( 'nextcf/validate_save_post', array( $this, 'nextcf_validate_save_post' ), 5 );

			// filters
			add_filter( 'widget_update_callback', array( $this, 'save_widget' ), 10, 4 );
		}


		/**
		 * This action is run after post query but before any admin script / head actions.
		 * It is a good place to register all actions.
		 *
		 * @type    action (admin_enqueue_scripts)
		 * @date    26/01/13
		 * @since   3.6.0
		 *
		 * @param   N/A
		 * @return  N/A
		 */
		function admin_enqueue_scripts() {

			// validate screen
			if ( nextcf_is_screen( 'widgets' ) || nextcf_is_screen( 'customize' ) ) {

				// valid
			} else {
				return;
			}

			// load nextcf scripts
			nextcf_enqueue_scripts();

			// actions
			add_action( 'nextcf/input/admin_footer', array( $this, 'admin_footer' ), 1 );
		}


		/**
		 * This function will loop over $_POST data and validate
		 *
		 * @type  action 'nextcf/validate_save_post' 5
		 * @since 5.4.0
		 */
		public function nextcf_validate_save_post() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified elsewhere.
			// bail early if not widget
			if ( ! isset( $_POST['_nextcf_widget_id'] ) ) {
				return;
			}

			// vars
			$id     = sanitize_text_field( wp_unslash( $_POST['_nextcf_widget_id'] ) );
			$number = nextcf_maybe_get_POST( '_nextcf_widget_number' );
			$prefix = nextcf_maybe_get_POST( '_nextcf_widget_prefix' );
			$values = ! empty( $_POST[ $id ][ $number ]['nextcf'] ) ? nextcf_sanitize_request_args( $_POST[ $id ][ $number ]['nextcf'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by nextcf_sanitize_request_args(); only validated here, slashed like the data that is saved.

			// validate
			nextcf_validate_values( $values, $prefix );
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}


		/**
		 * This function will render the fields for a widget form
		 *
		 * @type    function
		 * @date    11/06/2014
		 * @since   5.0.0
		 *
		 * @param   $widget (object)
		 * @param   $return (null)
		 * @param   $instance (object)
		 * @return  $post_id (int)
		 */
		function edit_widget( $widget, $return, $instance ) {

			// vars
			$post_id = 0;
			$prefix  = 'widget-' . $widget->id_base . '[' . $widget->number . '][nextcf]';

			// get id
			if ( $widget->number !== '__i__' ) {
				$post_id = "widget_{$widget->id}";
			}

			// get field groups
			$field_groups = nextcf_get_field_groups(
				array(
					'widget' => $widget->id_base,
				)
			);

			// render
			if ( ! empty( $field_groups ) ) {

				// render post data
				nextcf_form_data(
					array(
						'screen'        => 'widget',
						'post_id'       => $post_id,
						'widget_id'     => 'widget-' . $widget->id_base,
						'widget_number' => $widget->number,
						'widget_prefix' => $prefix,
					)
				);

				// wrap
				echo '<div class="next-custom-fields-widget-fields next-custom-fields-fields -clear">';

				// loop
				foreach ( $field_groups as $field_group ) {

						// load fields
						$fields = nextcf_get_field_definitions( $field_group );

						// bail if not fields
					if ( empty( $fields ) ) {
						continue;
					}

						// change prefix
						nextcf_prefix_fields( $fields, $prefix );

						// render
						nextcf_render_fields( $fields, $post_id, 'div', $field_group['instruction_placement'] );
				}

				// wrap
				echo '</div>';

				// jQuery selector looks odd, but is necessary due to WP adding an incremental number into the ID
				// - not possible to find number via PHP parameters
				if ( $widget->updated ) {
					wp_print_inline_script_tag(
						"(function($) {\n\tnextcf.doAction('append', $('[id^=\"widget\"][id$=\"" . esc_js( $widget->id ) . "\"]') );\n})(jQuery);"
					);
				}
			}
		}


		/**
		 * This function will hook into the widget update filter and save Next Fields data
		 *
		 * @type    function
		 * @date    27/05/2015
		 * @since   5.2.3
		 *
		 * @param   $instance (array) widget settings
		 * @param   $new_instance (array) widget settings
		 * @param   $old_instance (array) widget settings
		 * @param   $widget (object) widget info
		 * @return  $instance
		 */
		function save_widget( $instance, $new_instance, $old_instance, $widget ) {

			// Validate the nonce unless this is a REST API request (the REST API checks its own
			// cookie nonce; the $_POST object is not available to us there). A JSON "Accept"
			// header alone does not skip the check.
			if ( ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				if ( ! nextcf_verify_nonce( 'widget' ) ) {
					return $instance;
				}
			}

			// bail early if not valid (!customize + nextcf values + nonce + capability).
			if ( isset( $_POST['wp_customize'] ) || ! isset( $new_instance['nextcf'] ) || ! current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only checks for a Customizer request; the nonce is verified above.
				return $instance;
			}

			// save (only fields of field groups shown for this widget)
			nextcf_save_post( "widget_{$widget->id}", nextcf_filter_values_for_screen( $new_instance['nextcf'], array( 'widget' => $widget->id_base ) ) );

			// return
			return $instance;
		}


		/**
		 * This function will add some custom HTML to the footer of the edit page
		 *
		 * @type    function
		 * @date    11/06/2014
		 * @since   5.0.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function admin_footer() {
			ob_start();
			?>
(function($) {

	// vars
	nextcf.set('post_id', 'widgets');

	// Only initialize visible fields.
	nextcf.addFilter('find_fields', function( $fields ){

		// not templates
		$fields = $fields.not('#available-widgets .next-custom-fields-field');

		// not widget dragging in
		$fields = $fields.not('.widget.ui-draggable-dragging .next-custom-fields-field');

		// return
		return $fields;
	});

	// on publish
	$('#widgets-right').on('click', '.widget-control-save', function( e ){

		// vars
		var $button = $(this);
		var $form = $button.closest('form');

		// validate
		var valid = nextcf.validateForm({
			form: $form,
			event: e,
			reset: true
		});

		// if not valid, stop event and allow validation to continue
		if( !valid ) {
			e.preventDefault();
			e.stopImmediatePropagation();
		}
	});

	// show
	$('#widgets-right').on('click', '.widget-top', function(){
		var $widget = $(this).parent();
		if( $widget.hasClass('open') ) {
			nextcf.doAction('hide', $widget);
		} else {
			nextcf.doAction('show', $widget);
		}
	});

	$(document).on('widget-added', function( e, $widget ){

		// - use delay to avoid rendering issues with customizer (ensures div is visible)
		setTimeout(function(){
			nextcf.doAction('append', $widget );
		}, 100);
	});

})(jQuery);
			<?php
			wp_print_inline_script_tag( ob_get_clean() );
		}
	}

	new nextcf_form_widget();
endif;

?>
