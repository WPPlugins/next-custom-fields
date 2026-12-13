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

if ( ! class_exists( 'nextcf_field_oembed' ) ) :
	class nextcf_field_oembed extends nextcf_field {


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
			$this->name          = 'oembed';
			$this->label         = __( 'oEmbed', 'next-custom-fields' );
			$this->category      = 'content';
			$this->description   = __( 'An interactive component for embedding videos, images, tweets, audio and other content by making use of the native WordPress oEmbed functionality.', 'next-custom-fields' );
			$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-oembed.png';
			$this->doc_url       = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/oembed/', 'docs', 'field-type-selection' );
			$this->defaults      = array(
				'width'  => '',
				'height' => '',
			);
			$this->width         = 640;
			$this->height        = 390;
			$this->supports      = array(
				'escaping_html' => true, // The OEmbed field only produces html safe content from format_value.
			);

			// extra
			add_action( 'wp_ajax_nextcf/fields/oembed/search', array( $this, 'ajax_query' ) );
			add_action( 'wp_ajax_nopriv_nextcf/fields/oembed/search', array( $this, 'ajax_query' ) );
		}


		/**
		 * This function will prepare the field for input
		 *
		 * @type    function
		 * @date    14/2/17
		 * @since   5.5.8
		 *
		 * @param   $field (array)
		 * @return  (int)
		 */
		function prepare_field( $field ) {

			// defaults
			if ( ! $field['width'] ) {
				$field['width'] = $this->width;
			}
			if ( ! $field['height'] ) {
				$field['height'] = $this->height;
			}

			// return
			return $field;
		}

		/**
		 * Attempts to fetch the HTML for the provided URL using oEmbed.
		 *
		 * @date    24/01/2014
		 * @since   5.0.0
		 *
		 * @param string         $url    The URL that should be embedded.
		 * @param integer|string $width  Optional maxwidth value passed to the provider URL.
		 * @param integer|string $height Optional maxheight value passed to the provider URL.
		 * @param boolean        $trusted False for requests from users who cannot edit posts: only
		 *                                known oEmbed providers are used (no discovery of other
		 *                                sites, no embed cache entries).
		 * @return string|false The embedded HTML on success, false on failure.
		 */
		function wp_oembed_get( $url = '', $width = 0, $height = 0, $trusted = true ) {
			$embed = false;
			$res   = array(
				'width'  => $width,
				'height' => $height,
			);

			if ( ! $trusted ) {
				$res['discover'] = false;
			}

			if ( function_exists( 'wp_oembed_get' ) ) {
				$embed = wp_oembed_get( $url, $res );
			}

			// try shortcode
			if ( ! $embed && $trusted ) {
				global $wp_embed;
				$embed = $wp_embed->shortcode( $res, $url );
			}

			// Provider HTML is filtered: post content HTML and iframes only, no scripts.
			return is_string( $embed ) ? wp_kses( $embed, 'nextcf' ) : $embed;
		}

		/**
		 * Returns AJAX results for the oEmbed field.
		 *
		 * @since 5.0.0
		 *
		 * @return void
		 */
		public function ajax_query() {
			$args = $this->get_sanitized_ajax_args(
				array(
					'nonce'     => '',
					'field_key' => '',
					's'         => '',
				)
			);

			if ( ! nextcf_verify_ajax( $args['nonce'], $args['field_key'], true ) ) {
				die();
			}

			wp_send_json( $this->get_ajax_query( $args ) );
		}

		/**
		 * This function will return an array of data formatted for use in a select2 AJAX response
		 *
		 * @type    function
		 * @date    15/10/2014
		 * @since   5.0.9
		 *
		 * @param   $options (array)
		 * @return  (array)
		 */
		function get_ajax_query( $args = array() ) {

			// defaults
			$args = nextcf_parse_args(
				$args,
				array(
					's'         => '',
					'field_key' => '',
				)
			);

			// load field (must be an oEmbed field)
			$field = nextcf_get_field_definition( $args['field_key'] );
			if ( ! $field || 'oembed' !== $field['type'] ) {
				return false;
			}

			// prepare field to correct width and height
			$field = $this->prepare_field( $field );

			// The search is a URL to embed.
			$url = esc_url_raw( (string) $args['s'] );

			// vars
			$response = array(
				'url'  => $url,
				'html' => $url ? $this->wp_oembed_get( $url, $field['width'], $field['height'], current_user_can( 'edit_posts' ) ) : '',
			);

			// return
			return $response;
		}


		/**
		 * Renders the oEmbed field.
		 *
		 * @since 3.6
		 *
		 * @param array $field The field settings array.
		 * @return void
		 */
		public function render_field( $field ) {
			$atts = array(
				'class'      => 'next-custom-fields-oembed',
				'data-nonce' => wp_create_nonce( 'nextcf_field_' . $this->name . '_' . $field['key'] ),
			);

			if ( $field['value'] ) {
				$atts['class'] .= ' has-value';
			}

			?>
<div <?php echo nextcf_esc_attrs( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() outputs only valid attribute names and escapes every value (esc_url() for URLs, esc_attr() otherwise). ?>>

			<?php
			nextcf_hidden_input(
				array(
					'class' => 'input-value',
					'name'  => $field['name'],
					'value' => $field['value'],
				)
			);
			?>

	<div class="title">
			<?php
			nextcf_text_input(
				array(
					'class'        => 'input-search',
					'value'        => $field['value'],
					'placeholder'  => __( 'Enter URL', 'next-custom-fields' ),
					'autocomplete' => 'off',
				)
			);
			?>
		<div class="next-custom-fields-actions -hover">
			<a data-name="clear-button" href="#" class="next-custom-fields-icon -cancel grey"></a>
		</div>
	</div>

	<div class="canvas">
		<div class="canvas-media">
			<?php
			if ( $field['value'] ) {
				echo wp_kses( (string) $this->wp_oembed_get( $field['value'], $field['width'], $field['height'] ), 'nextcf' );
			}
			?>
		</div>
		<i class="next-custom-fields-icon -picture hide-if-value"></i>
	</div>

</div>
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
					'label'       => __( 'Embed Size', 'next-custom-fields' ),
					'type'        => 'text',
					'name'        => 'width',
					'prepend'     => __( 'Width', 'next-custom-fields' ),
					'append'      => 'px',
					'placeholder' => $this->width,
				)
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'       => __( 'Embed Size', 'next-custom-fields' ),
					'type'        => 'text',
					'name'        => 'height',
					'prepend'     => __( 'Height', 'next-custom-fields' ),
					'append'      => 'px',
					'placeholder' => $this->height,
					'_append'     => 'width',
				)
			);
		}

		/**
		 * This filter is appied to the $value after it is loaded from the db and before it is returned to the template.
		 *
		 * @type    filter
		 * @since   3.6
		 *
		 * @param  mixed $value   The value which was loaded from the database.
		 * @param  mixed $post_id The $post_id from which the value was loaded.
		 * @param  array $field   The field array holding all the field options.
		 * @return mixed the modified value
		 */
		public function format_value( $value, $post_id, $field ) {
			// bail early if no value
			if ( empty( $value ) ) {
				return $value;
			}

			// prepare field to correct width and height
			$field = $this->prepare_field( $field );

			// get oembed
			$value = $this->wp_oembed_get( $value, $field['width'], $field['height'] );

			// return
			return $value;
		}

		/**
		 * Return the schema array for the REST API.
		 *
		 * @param array $field
		 * @return array
		 */
		public function get_rest_schema( array $field ) {
			$schema           = parent::get_rest_schema( $field );
			$schema['format'] = 'uri';

			return $schema;
		}
	}


	// initialize
	nextcf_register_field_type( 'nextcf_field_oembed' );
endif; // class_exists check

?>
