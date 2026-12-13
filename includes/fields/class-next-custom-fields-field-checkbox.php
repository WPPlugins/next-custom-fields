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

if ( ! class_exists( 'nextcf_field_checkbox' ) ) :

	class nextcf_field_checkbox extends nextcf_field {

		/**
		 * A local store of all values for de-duplication.
		 *
		 * @var array
		 */
		private array $_values; //phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore -- backwards compatibility.

		/**
		 * An internal boolean tracking if all checkboxes are checked.
		 *
		 * @var boolean
		 */
		private bool $_all_checked; //phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore -- backwards compatibility.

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
			$this->name          = 'checkbox';
			$this->label         = __( 'Checkbox', 'next-custom-fields' );
			$this->category      = 'choice';
			$this->description   = __( 'A group of checkbox inputs that allow the user to select one, or multiple values that you specify.', 'next-custom-fields' );
			$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-checkbox.png';
			$this->doc_url       = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/checkbox/', 'docs', 'field-type-selection' );
			$this->defaults      = array(
				'layout'                    => 'vertical',
				'choices'                   => array(),
				'default_value'             => '',
				'allow_custom'              => 0,
				'save_custom'               => 0,
				'toggle'                    => 0,
				'return_format'             => 'value',
				'custom_choice_button_text' => __( 'Add new choice', 'next-custom-fields' ),
			);
		}


		/**
		 * Create the HTML interface for your field
		 *
		 * @param   $field (array) the $field being rendered
		 *
		 * @type    action
		 * @since   3.6
		 * @date    23/01/13
		 *
		 * @param   $field (array) the $field being edited
		 * @return  n/a
		 */
		function render_field( $field ) {

			// reset vars
			$this->_values      = array();
			$this->_all_checked = true;

			// ensure array
			$field['value']   = nextcf_get_array( $field['value'] );
			$field['choices'] = nextcf_get_array( $field['choices'] );

			// hiden input
			nextcf_hidden_input( array( 'name' => $field['name'] ) );

			// vars
			$li = '';
			$ul = array(
				'class' => 'next-custom-fields-checkbox-list',
				'role'  => 'group',
			);

			// Add aria-labelledby if field has an ID for proper screen reader announcement
			if ( ! empty( $field['id'] ) ) {
				$ul['aria-labelledby'] = $field['id'] . '-label';
			}

			// append to class
			$ul['class'] .= ' ' . ( $field['layout'] == 'horizontal' ? 'next-custom-fields-hl' : 'next-custom-fields-bl' );
			$ul['class'] .= ' ' . $field['class'];

			// checkbox saves an array
			$field['name'] .= '[]';

			// choices
			if ( ! empty( $field['choices'] ) ) {

				// choices
				$li .= $this->render_field_choices( $field );

				// toggle
				if ( $field['toggle'] ) {
					$li = $this->render_field_toggle( $field ) . $li;
				}
			}

			// custom
			if ( $field['allow_custom'] ) {
				$li .= $this->render_field_custom( $field );
			}

			// return
			echo '<ul ' . nextcf_esc_attrs( $ul ) . '>' . "\n" . $li . '</ul>' . "\n"; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by specific render methods above.
		}


		/**
		 * description
		 *
		 * @type    function
		 * @date    15/7/17
		 * @since   5.6.0
		 *
		 * @param   $post_id (int)
		 * @return  $post_id (int)
		 */
		function render_field_choices( $field ) {

			// walk
			return $this->walk( $field['choices'], $field );
		}

		/**
		 * Validates values for the checkbox field
		 *
		 * @since 6.0.0
		 *
		 * @param  boolean $valid If the field is valid.
		 * @param  mixed   $value The value to validate.
		 * @param  array   $field The main field array.
		 * @param  string  $input The input element's name attribute.
		 * @return boolean
		 */
		public function validate_value( $valid, $value, $field, $input ) {
			if ( ! is_array( $value ) || empty( $field['allow_custom'] ) ) {
				return $valid;
			}

			foreach ( $value as $value ) {
				if ( empty( $value ) && $value !== '0' ) {
					return __( 'Checkbox custom values cannot be empty. Uncheck any empty values.', 'next-custom-fields' );
				}
			}

			return $valid;
		}

		/**
		 * description
		 *
		 * @type    function
		 * @date    15/7/17
		 * @since   5.6.0
		 *
		 * @param   $post_id (int)
		 * @return  $post_id (int)
		 */
		function render_field_toggle( $field ) {

			// vars
			$atts = array(
				'type'  => 'checkbox',
				'class' => 'next-custom-fields-checkbox-toggle',
				'label' => __( 'Toggle All', 'next-custom-fields' ),
			);

			// custom label
			if ( is_string( $field['toggle'] ) ) {
				$atts['label'] = $field['toggle'];
			}

			// checked
			if ( $this->_all_checked ) {
				$atts['checked'] = 'checked';
			}

			// return
			return '<li>' . nextcf_get_checkbox_input( $atts ) . '</li>' . "\n";
		}


		/**
		 * description
		 *
		 * @type    function
		 * @date    15/7/17
		 * @since   5.6.0
		 *
		 * @param   $post_id (int)
		 * @return  $post_id (int)
		 */
		function render_field_custom( $field ) {

			// vars
			$html = '';

			// loop
			foreach ( $field['value'] as $value ) {

				// ignore if already eixsts
				if ( isset( $field['choices'][ $value ] ) ) {
					continue;
				}

				// vars
				$esc_value  = esc_attr( $value );
				$text_input = array(
					'name'  => $field['name'],
					'value' => $value,
				);

				// bail early if choice already exists
				if ( in_array( $esc_value, $this->_values ) ) {
					continue;
				}

				// append
				$html .= '<li><input class="next-custom-fields-checkbox-custom" type="checkbox" checked="checked" />' . nextcf_get_text_input( $text_input ) . '</li>' . "\n";
			}

			// append button
			$html .= '<li><a href="#" class="button next-custom-fields-add-checkbox">' . esc_attr( $field['custom_choice_button_text'] ) . '</a></li>' . "\n";

			// return
			return $html;
		}


		function walk( $choices = array(), $args = array(), $depth = 0 ) {

			// bail early if no choices
			if ( empty( $choices ) ) {
				return '';
			}

			// defaults
			$args = wp_parse_args(
				$args,
				array(
					'id'       => '',
					'type'     => 'checkbox',
					'name'     => '',
					'value'    => array(),
					'disabled' => array(),
				)
			);

			// vars
			$html = '';

			// sanitize values for 'selected' matching
			if ( $depth == 0 ) {
				$args['value']    = array_map( 'esc_attr', $args['value'] );
				$args['disabled'] = array_map( 'esc_attr', $args['disabled'] );
			}

			// loop
			foreach ( $choices as $value => $label ) {

				// open
				$html .= '<li>';

				// optgroup
				if ( is_array( $label ) ) {
					$html .= '<ul>' . "\n";
					$html .= $this->walk( $label, $args, $depth + 1 );
					$html .= '</ul>';

					// option
				} else {

					// vars
					$esc_value = esc_attr( $value );
					$atts      = array(
						'id'    => $args['id'] . '-' . str_replace( ' ', '-', $value ),
						'type'  => $args['type'],
						'name'  => $args['name'],
						'value' => $value,
						'label' => $label,
					);

					// selected
					if ( in_array( $esc_value, $args['value'] ) ) {
						$atts['checked'] = 'checked';
					} else {
						$this->_all_checked = false;
					}

					// disabled
					if ( in_array( $esc_value, $args['disabled'] ) ) {
						$atts['disabled'] = 'disabled';
					}

					// store value added
					$this->_values[] = $esc_value;

					// append
					$html .= nextcf_get_checkbox_input( $atts );
				}

				// close
				$html .= '</li>' . "\n";
			}

			// return
			return $html;
		}



		/**
		 * Create extra options for your field. This is rendered when editing a field.
		 * The value of $field['name'] can be used (like bellow) to save extra data to the $field
		 *
		 * @type    action
		 * @since   3.6
		 * @date    23/01/13
		 *
		 * @param   $field  - an array holding all the field's data
		 */
		function render_field_settings( $field ) {
			// Encode choices (convert from array).
			$field['choices']       = nextcf_encode_choices( $field['choices'] );
			$field['default_value'] = nextcf_encode_choices( $field['default_value'], false );

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Choices', 'next-custom-fields' ),
					'instructions' => __( 'Enter each choice on a new line.', 'next-custom-fields' ) . '<br />' . __( 'For more control, you may specify both a value and label like this:', 'next-custom-fields' ) . '<br /><span class="next-custom-fields-field-setting-example">' . __( 'red : Red', 'next-custom-fields' ) . '</span>',
					'type'         => 'textarea',
					'name'         => 'choices',
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Default Value', 'next-custom-fields' ),
					'instructions' => __( 'Enter each default value on a new line', 'next-custom-fields' ),
					'type'         => 'textarea',
					'name'         => 'default_value',
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Return Value', 'next-custom-fields' ),
					'instructions' => __( 'Specify the returned value on front end', 'next-custom-fields' ),
					'type'         => 'radio',
					'name'         => 'return_format',
					'layout'       => 'horizontal',
					'choices'      => array(
						'value' => __( 'Value', 'next-custom-fields' ),
						'label' => __( 'Label', 'next-custom-fields' ),
						'array' => __( 'Both (Array)', 'next-custom-fields' ),
					),
				)
			);
		}

		/**
		 * Renders the field settings used in the "Validation" tab.
		 *
		 * @since 6.0
		 *
		 * @param array $field The field settings array.
		 * @return void
		 */
		function render_field_validation_settings( $field ) {
			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Allow Custom Values', 'next-custom-fields' ),
					'name'         => 'allow_custom',
					'type'         => 'true_false',
					'ui'           => 1,
					'instructions' => __( "Allow 'custom' values to be added", 'next-custom-fields' ),
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Save Custom Values', 'next-custom-fields' ),
					'name'         => 'save_custom',
					'type'         => 'true_false',
					'ui'           => 1,
					'instructions' => __( "Save 'custom' values to the field's choices", 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'allow_custom',
						'operator' => '==',
						'value'    => 1,
					),
				)
			);
		}

		/**
		 * Renders the field settings used in the "Presentation" tab.
		 *
		 * @since 6.0
		 *
		 * @param array $field The field settings array.
		 * @return void
		 */
		function render_field_presentation_settings( $field ) {
			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Layout', 'next-custom-fields' ),
					'instructions' => '',
					'type'         => 'radio',
					'name'         => 'layout',
					'layout'       => 'horizontal',
					'choices'      => array(
						'vertical'   => __( 'Vertical', 'next-custom-fields' ),
						'horizontal' => __( 'Horizontal', 'next-custom-fields' ),
					),
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Add Toggle All', 'next-custom-fields' ),
					'instructions' => __( 'Prepend an extra checkbox to toggle all choices', 'next-custom-fields' ),
					'name'         => 'toggle',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);
		}

		/**
		 * This filter is appied to the $field before it is saved to the database
		 *
		 * @type    filter
		 * @since   3.6
		 * @date    23/01/13
		 *
		 * @param   $field - the field array holding all the field options
		 * @param   $post_id - the field group ID (post_type = nextcf)
		 *
		 * @return  $field - the modified field
		 */
		function update_field( $field ) {

			// Decode choices (convert to array).
			$field['choices']       = nextcf_decode_choices( $field['choices'] );
			$field['default_value'] = nextcf_decode_choices( $field['default_value'], true );
			return $field;
		}


		/**
		 * This filter is appied to the $value before it is updated in the db
		 *
		 * @type    filter
		 * @since   3.6
		 * @date    23/01/13
		 *
		 * @param   $value - the value which will be saved in the database
		 * @param   $post_id - the post_id of which the value will be saved
		 * @param   $field - the field array holding all the field options
		 *
		 * @return  $value - the modified value
		 */
		function update_value( $value, $post_id, $field ) {

			// bail early if is empty
			if ( empty( $value ) ) {
				return $value;
			}

			// select -> update_value()
			$value = nextcf_get_field_type( 'select' )->update_value( $value, $post_id, $field );

			// save_other_choice
			if ( $field['save_custom'] ) {

				// get raw $field (may have been changed via repeater field)
				// if field is local, it won't have an ID
				$selector = $field['ID'] ? $field['ID'] : $field['key'];
				$field    = nextcf_get_field_definition( $selector );
				if ( ! $field ) {
					return false;
				}

				// bail early if no ID (JSON only)
				if ( ! $field['ID'] ) {
					return $value;
				}

				// loop
				foreach ( $value as $v ) {

					// ignore if already eixsts
					if ( isset( $field['choices'][ $v ] ) ) {
						continue;
					}

					// unslash (fixes serialize single quote issue)
					$v = wp_unslash( $v );

					// sanitize (remove tags)
					$v = sanitize_text_field( $v );

					// append
					$field['choices'][ $v ] = $v;
				}

				// save
				nextcf_update_field_definition( $field );
			}

			// return
			return $value;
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

			return nextcf_get_field_type( 'select' )->translate_field( $field );
		}


		/**
		 * This filter is appied to the $value after it is loaded from the db and before it is returned to the template
		 *
		 * @type    filter
		 * @since   3.6
		 * @date    23/01/13
		 *
		 * @param   $value (mixed) the value which was loaded from the database
		 * @param   $post_id (mixed) the post_id from which the value was loaded
		 * @param   $field (array) the field array holding all the field options
		 *
		 * @return  $value (mixed) the modified value
		 */
		function format_value( $value, $post_id, $field ) {

			// Bail early if is empty.
			if ( nextcf_is_empty( $value ) ) {
				return array();
			}

			// Always convert to array of items.
			$value = nextcf_array( $value );

			// Return.
			return nextcf_get_field_type( 'select' )->format_value( $value, $post_id, $field );
		}

		/**
		 * Return the schema array for the REST API.
		 *
		 * @param array $field
		 * @return array
		 */
		public function get_rest_schema( array $field ) {
			$schema = array(
				'type'     => array( 'integer', 'string', 'array', 'null' ),
				'required' => isset( $field['required'] ) && $field['required'],
				'items'    => array(
					'type' => array( 'string', 'integer' ),
				),
			);

			if ( isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
				$schema['default'] = $field['default_value'];
			}

			// If we allow custom values, nothing else to do here.
			if ( ! empty( $field['allow_custom'] ) ) {
				return $schema;
			}

			$schema['items']['enum'] = nextcf_get_field_type( 'select' )->format_rest_choices( $field['choices'] );

			return $schema;
		}
	}


	// initialize
	nextcf_register_field_type( 'nextcf_field_checkbox' );
endif; // class_exists check
