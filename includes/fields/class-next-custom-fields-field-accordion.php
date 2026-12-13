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

if ( ! class_exists( 'nextcf_field__accordion' ) ) :

	class nextcf_field__accordion extends nextcf_field {

		public $show_in_rest = false;

		/**
		 * initialize
		 *
		 * This function will setup the field type data
		 *
		 * @date  30/10/17
		 * @since 5.6.3
		 *
		 * @param  n/a
		 * @return n/a
		 */
		function initialize() {

			// vars
			$this->name          = 'accordion';
			$this->label         = __( 'Accordion', 'next-custom-fields' );
			$this->category      = 'layout';
			$this->description   = __( 'Allows you to group and organize custom fields into collapsable panels that are shown while editing content. Useful for keeping large datasets tidy.', 'next-custom-fields' );
			$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-accordion.png';
			$this->doc_url       = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/accordion/', 'docs', 'field-type-selection' );
			$this->supports      = array(
				'required' => false,
				'bindings' => false,
			);
			$this->defaults      = array(
				'open'         => 0,
				'multi_expand' => 0,
				'endpoint'     => 0,
			);
		}


		/**
		 * render_field
		 *
		 * Create the HTML interface for your field
		 *
		 * @date  30/10/17
		 * @since 5.6.3
		 *
		 * @param  array $field
		 * @return n/a
		 */
		function render_field( $field ) {

			// vars
			$atts = array(
				'class'             => 'next-custom-fields-fields',
				'data-open'         => $field['open'],
				'data-multi_expand' => $field['multi_expand'],
				'data-endpoint'     => $field['endpoint'],
			);

			?>
		<div <?php echo nextcf_esc_attrs( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() outputs only valid attribute names and escapes every value (esc_url() for URLs, esc_attr() otherwise). ?>></div>
			<?php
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
					'label'        => __( 'Open', 'next-custom-fields' ),
					'instructions' => __( 'Display this accordion as open on page load.', 'next-custom-fields' ),
					'name'         => 'open',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Multi-Expand', 'next-custom-fields' ),
					'instructions' => __( 'Allow this accordion to open without closing others.', 'next-custom-fields' ),
					'name'         => 'multi_expand',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Endpoint', 'next-custom-fields' ),
					'instructions' => __( 'Define an endpoint for the previous accordion to stop. This accordion will not be visible.', 'next-custom-fields' ),
					'name'         => 'endpoint',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);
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

			// remove required to avoid JS issues
			$field['required'] = 0;

			// set value other than 'null' to avoid Next Fields loading / caching issue
			$field['value'] = false;

			// return
			return $field;
		}
	}


	// initialize
	nextcf_register_field_type( 'nextcf_field__accordion' );
endif; // class_exists check

?>
