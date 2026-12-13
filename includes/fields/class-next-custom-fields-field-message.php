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

if ( ! class_exists( 'nextcf_field_message' ) ) :

	class nextcf_field_message extends nextcf_field {

		public $show_in_rest = false;

		/**
		 * This function will setup the field type data
		 *
		 * @type    function
		 * @date    5/03/2014
		 * @since   5.0.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function initialize() {

			// vars
			$this->name          = 'message';
			$this->label         = __( 'Message', 'next-custom-fields' );
			$this->category      = 'layout';
			$this->description   = __( 'Used to display a message to editors alongside other fields. Useful for providing additional context or instructions around your fields.', 'next-custom-fields' );
			$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-message.png';
			$this->supports      = array(
				'required' => false,
				'bindings' => false,
			);
			$this->defaults      = array(
				'message'   => '',
				'esc_html'  => 0,
				'new_lines' => 'wpautop',
			);
		}


		/**
		 * Create the HTML interface for your field
		 *
		 * @param   $field - an array holding all the field's data
		 *
		 * @type    action
		 * @since   3.6
		 * @date    23/01/13
		 */
		function render_field( $field ) {

			// vars
			$m = $field['message'];

			// wptexturize (improves "quotes")
			$m = wptexturize( $m );

			// esc_html
			if ( $field['esc_html'] ) {
				$m = esc_html( $m );
			}

			// new lines
			if ( $field['new_lines'] == 'wpautop' ) {
				$m = wpautop( $m );
			} elseif ( $field['new_lines'] == 'br' ) {
				$m = nl2br( $m );
			}

			// return
			echo wp_kses( (string) $m, 'nextcf' );
		}


		/**
		 * Create extra options for your field. This is rendered when editing a field.
		 * The value of $field['name'] can be used (like bellow) to save extra data to the $field
		 *
		 * @param   $field  - an array holding all the field's data
		 *
		 * @type    action
		 * @since   3.6
		 * @date    23/01/13
		 */
		function render_field_settings( $field ) {
			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Message', 'next-custom-fields' ),
					'instructions' => '',
					'type'         => 'textarea',
					'name'         => 'message',
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'New Lines', 'next-custom-fields' ),
					'instructions' => __( 'Controls how new lines are rendered', 'next-custom-fields' ),
					'type'         => 'select',
					'name'         => 'new_lines',
					'choices'      => array(
						'wpautop' => __( 'Automatically add paragraphs', 'next-custom-fields' ),
						'br'      => __( 'Automatically add &lt;br&gt;', 'next-custom-fields' ),
						''        => __( 'No Formatting', 'next-custom-fields' ),
					),
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Escape HTML', 'next-custom-fields' ),
					'instructions' => __( 'Allow HTML markup to display as visible text instead of rendering', 'next-custom-fields' ),
					'name'         => 'esc_html',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);
		}

		/**
		 * This function will translate field settings
		 *
		 * @type    function
		 * @date    8/03/2016
		 * @since   5.3.2
		 *
		 * @param   $field (array)
		 * @return  $field
		 */
		function translate_field( $field ) {

			// translate
			$field['message'] = nextcf_translate( $field['message'] );

			// return
			return $field;
		}


		/**
		 * This filter is appied to the $field after it is loaded from the database
		 *
		 * @type    filter
		 * @since   3.6
		 * @date    23/01/13
		 *
		 * @param   $field - the field array holding all the field options
		 *
		 * @return  $field - the field array holding all the field options
		 */
		function load_field( $field ) {

			// remove name to avoid caching issue
			$field['name'] = '';

			// remove instructions
			$field['instructions'] = '';

			// remove required to avoid JS issues
			$field['required'] = 0;

			// set value other than 'null' to avoid Next Fields loading / caching issue
			$field['value'] = false;

			// return
			return $field;
		}
	}


	// initialize
	nextcf_register_field_type( 'nextcf_field_message' );
endif; // class_exists check
