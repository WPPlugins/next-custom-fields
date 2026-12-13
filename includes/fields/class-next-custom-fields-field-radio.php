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

if ( ! class_exists( 'nextcf_field_radio' ) ) :

	class nextcf_field_radio extends nextcf_field {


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
			$this->name          = 'radio';
			$this->label         = __( 'Radio Button', 'next-custom-fields' );
			$this->category      = 'choice';
			$this->description   = __( 'A group of radio button inputs that allows the user to make a single selection from values that you specify.', 'next-custom-fields' );
			$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-radio-button.png';
			$this->doc_url       = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/radio-button/', 'docs', 'field-type-selection' );
			$this->defaults      = array(
				'layout'            => 'vertical',
				'choices'           => array(),
				'default_value'     => '',
				'other_choice'      => 0,
				'save_other_choice' => 0,
				'allow_null'        => 0,
				'return_format'     => 'value',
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

			// vars
			$e  = '';
			$ul = array(
				'class'             => 'next-custom-fields-radio-list',
				'data-allow_null'   => $field['allow_null'],
				'data-other_choice' => $field['other_choice'],
				'role'              => 'radiogroup',
			);

			// Add aria-labelledby if field has an ID for proper screen reader announcement
			if ( ! empty( $field['id'] ) ) {
				$ul['aria-labelledby'] = $field['id'] . '-label';
			}

			// append to class
			$ul['class'] .= ' ' . ( $field['layout'] == 'horizontal' ? 'next-custom-fields-hl' : 'next-custom-fields-bl' );
			$ul['class'] .= ' ' . $field['class'];

			// Determine selected value.
			$value = (string) $field['value'];

			// 1. Selected choice.
			if ( isset( $field['choices'][ $value ] ) ) {
				$checked = (string) $value;

				// 2. Custom choice.
			} elseif ( $field['other_choice'] && $value !== '' ) {
				$checked = 'other';

				// 3. Empty choice.
			} elseif ( $field['allow_null'] ) {
				$checked = '';

				// 4. Default to first choice.
			} else {
				$checked = (string) key( $field['choices'] );
			}

			// other choice
			$other_input = false;
			if ( $field['other_choice'] ) {

				// Define other input attrs.
				$other_input = array(
					'type'     => 'text',
					'name'     => $field['name'],
					'value'    => '',
					'disabled' => 'disabled',
					'class'    => 'next-custom-fields-disabled',
				);

				// Select other choice if value is not a valid choice.
				if ( $checked === 'other' ) {
					unset( $other_input['disabled'] );
					$other_input['value'] = $field['value'];
				}

				// Ensure an 'other' choice is defined.
				if ( ! isset( $field['choices']['other'] ) ) {
					$field['choices']['other'] = '';
				}
			}

			// Bail early if no choices.
			if ( empty( $field['choices'] ) ) {
				return;
			}

			// Hiden input.
			$e .= nextcf_get_hidden_input( array( 'name' => $field['name'] ) );

			// Open <ul>.
			$e .= '<ul ' . nextcf_esc_attrs( $ul ) . '>';

			// Loop through choices.
			foreach ( $field['choices'] as $value => $label ) {
				$is_selected = false;

				// Ensure value is a string.
				$value = (string) $value;

				// Define input attrs.
				$attrs = array(
					'type'  => 'radio',
					'id'    => sanitize_title( $field['id'] . '-' . $value ),
					'name'  => $field['name'],
					'value' => $value,
				);

				// Check if selected.
				if ( esc_attr( $value ) === esc_attr( $checked ) ) {
					$attrs['checked'] = 'checked';
					$is_selected      = true;
				}

				// Check if is disabled.
				if ( isset( $field['disabled'] ) && nextcf_in_array( $value, $field['disabled'] ) ) {
					$attrs['disabled'] = 'disabled';
				}

				// Additional HTML (the "Other" input).
				$additional_html = '';
				if ( $value === 'other' && $other_input ) {
					$additional_html = ' ' . nextcf_get_text_input( $other_input );
				}

				// append
				$e .= '<li><label' . ( $is_selected ? ' class="selected"' : '' ) . '><input ' . nextcf_esc_attrs( $attrs ) . '/>' . nextcf_esc_html( $label ) . '</label>' . $additional_html . '</li>';
			}

			// Close <ul>.
			$e .= '</ul>';

			// Output HTML.
			echo $e; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per attribute above.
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
			$field['choices'] = nextcf_encode_choices( $field['choices'] );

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
					'instructions' => __( 'Appears when creating a new post', 'next-custom-fields' ),
					'type'         => 'text',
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
					'label'        => __( 'Allow Null', 'next-custom-fields' ),
					'instructions' => '',
					'name'         => 'allow_null',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Allow Other Choice', 'next-custom-fields' ),
					'name'         => 'other_choice',
					'type'         => 'true_false',
					'ui'           => 1,
					'instructions' => __( "Add 'other' choice to allow for custom values", 'next-custom-fields' ),
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Save Other Choice', 'next-custom-fields' ),
					'name'         => 'save_other_choice',
					'type'         => 'true_false',
					'ui'           => 1,
					'instructions' => __( "Save 'other' values to the field's choices", 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'other_choice',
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

			// decode choices (convert to array)
			$field['choices'] = nextcf_decode_choices( $field['choices'] );

			// return
			return $field;
		}


		/**
		 * This filter is appied to the $value before it is updated in the db
		 *
		 * @type    filter
		 * @since   3.6
		 * @date    23/01/13
		 * @todo    Fix bug where $field was found via json and has no ID
		 *
		 * @param   $value - the value which will be saved in the database
		 * @param   $post_id - the post_id of which the value will be saved
		 * @param   $field - the field array holding all the field options
		 *
		 * @return  $value - the modified value
		 */
		function update_value( $value, $post_id, $field ) {

			// bail early if no value (allow 0 to be saved)
			if ( ! $value && ! is_numeric( $value ) ) {
				return $value;
			}

			// save_other_choice
			if ( $field['save_other_choice'] ) {

				// value isn't in choices yet
				if ( ! isset( $field['choices'][ $value ] ) ) {

					// get raw $field (may have been changed via repeater field)
					// if field is local, it won't have an ID
					$selector = $field['ID'] ? $field['ID'] : $field['key'];
					$field    = nextcf_get_field_definition( $selector );

					// bail early if no ID (JSON only)
					if ( ! $field['ID'] ) {
						return $value;
					}

					// unslash (fixes serialize single quote issue)
					$value = wp_unslash( $value );

					// sanitize (remove tags)
					$value = sanitize_text_field( $value );

					// update $field
					$field['choices'][ $value ] = $value;

					// save
					nextcf_update_field_definition( $field );
				}
			}

			// return
			return $value;
		}


		/**
		 * This filter is appied to the $value after it is loaded from the db
		 *
		 * @type    filter
		 * @since   5.2.9
		 * @date    23/01/13
		 *
		 * @param   $value - the value found in the database
		 * @param   $post_id - the post_id from which the value was loaded from
		 * @param   $field - the field array holding all the field options
		 *
		 * @return  $value - the value to be saved in te database
		 */
		function load_value( $value, $post_id, $field ) {

			// must be single value
			if ( is_array( $value ) ) {
				$value = array_pop( $value );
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

			return nextcf_get_field_type( 'select' )->format_value( $value, $post_id, $field );
		}

		/**
		 * Return the schema array for the REST API.
		 *
		 * @param array $field
		 * @return array
		 */
		function get_rest_schema( array $field ) {
			$schema = parent::get_rest_schema( $field );

			if ( isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
				$schema['default'] = $field['default_value'];
			}

			// If other/custom choices are allowed, nothing else to do here.
			if ( ! empty( $field['other_choice'] ) ) {
				return $schema;
			}

			$schema['enum'] = nextcf_get_field_type( 'select' )->format_rest_choices( $field['choices'] );

			if ( ! empty( $field['allow_null'] ) ) {
				$schema['enum'][] = null;
			}

			return $schema;
		}
	}


	// initialize
	nextcf_register_field_type( 'nextcf_field_radio' );
endif; // class_exists check
