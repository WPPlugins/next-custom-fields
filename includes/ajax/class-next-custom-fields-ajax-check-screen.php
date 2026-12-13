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

if ( ! class_exists( 'NextCF_Ajax_Check_Screen' ) ) :

	class NextCF_Ajax_Check_Screen extends NextCF_Ajax {

		/** @var string The AJAX action name. */
		var $action = 'nextcf/ajax/check_screen';

		/** @var boolean Prevents access for non-logged in users. */
		var $public = false;

		/**
		 * Returns the response data to sent back.
		 *
		 * @since 5.7.2
		 *
		 * @param array $request The request args.
		 * @return array|WP_Error The response data or WP_Error.
		 */
		public function get_response( $request ) {
			// Only the post screen values the editor sends; other location keys (user, taxonomy,
			// menu, widget...) are ignored, so no field groups of other screens are returned.
			$allowed_keys = array( 'screen', 'post_id', 'post_type', 'page_template', 'page_parent', 'page_type', 'post_format', 'post_terms', 'exists' );
			$args         = wp_parse_args(
				array_intersect_key( (array) $this->request, array_flip( $allowed_keys ) ),
				array(
					'screen'  => '',
					'post_id' => 0,
					'ajax'    => true,
					'exists'  => array(),
				)
			);

			// The request was sanitized in NextCF_Ajax::request(); narrow the main args to their types.
			$args['screen']  = is_scalar( $args['screen'] ) ? sanitize_key( (string) $args['screen'] ) : '';
			$args['post_id'] = absint( $args['post_id'] );
			$args['exists']  = array_map( 'sanitize_text_field', array_filter( (array) $args['exists'], 'is_scalar' ) );

			if ( ! nextcf_current_user_can_edit_post( $args['post_id'] ) ) {
				return new WP_Error( 'nextcf_invalid_permissions', __( 'Sorry, you do not have permission to do that.', 'next-custom-fields' ) );
			}

			// The post type is always the edited post's own.
			if ( $args['post_id'] ) {
				$args['post_type'] = get_post_type( $args['post_id'] );
			}

			$response = array(
				'results' => array(),
				'style'   => '',
			);

			// get field groups
			$field_groups = nextcf_get_field_groups( $args );

			// loop through field groups
			if ( $field_groups ) {
				foreach ( $field_groups as $i => $field_group ) {

					// vars
					$item = array(
						'id'       => esc_attr( 'next-custom-fields-' . $field_group['key'] ),
						'key'      => esc_attr( $field_group['key'] ),
						'title'    => nextcf_esc_html( nextcf_get_field_group_title( $field_group ) ),
						'position' => esc_attr( $field_group['position'] ),
						'classes'  => postbox_classes( 'next-custom-fields-' . $field_group['key'], $args['screen'] ),
						'style'    => esc_attr( $field_group['style'] ),
						'label'    => esc_attr( $field_group['label_placement'] ),
						'edit'     => esc_url( nextcf_get_field_group_edit_link( $field_group['ID'] ) ),
						'html'     => '',
					);

					$hidden_metaboxes = get_hidden_meta_boxes( $args['screen'] );

					if ( is_array( $hidden_metaboxes ) && in_array( $item['id'], $hidden_metaboxes ) ) {
						$item['classes'] = trim( $item['classes'] . ' hide-if-js' );
					}

					$item['classes'] = esc_attr( $item['classes'] );

					// append html if doesnt already exist on page
					if ( ! in_array( $field_group['key'], $args['exists'] ) ) {

						// load fields
						$fields = nextcf_get_field_definitions( $field_group );

						// get field HTML
						ob_start();

						// render
						nextcf_render_fields( $fields, $args['post_id'], 'div', $field_group['instruction_placement'] );

						$item['html'] = ob_get_clean();
					}

					// append
					$response['results'][] = $item;
				}

				// Get style from first field group.
				$response['style'] = nextcf_get_field_group_style( $field_groups[0] );
			}

			// Custom metabox order.
			if ( $this->get( 'screen' ) == 'post' ) {
				$response['sorted'] = get_user_option( 'meta-box-order_' . $this->get( 'post_type' ) );
			}

			// return
			return $response;
		}
	}

	nextcf_new_instance( 'NextCF_Ajax_Check_Screen' );
endif; // class_exists check
