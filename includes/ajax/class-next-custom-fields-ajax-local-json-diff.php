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

if ( ! class_exists( 'NextCF_Ajax_Local_JSON_Diff' ) ) :

	class NextCF_Ajax_Local_JSON_Diff extends NextCF_Ajax {

		/**
		 * The AJAX action name.
		 *
		 * @var string
		 */
		public $action = 'nextcf/ajax/local_json_diff';

		/**
		 * Prevents access for non-logged in users.
		 *
		 * @var boolean
		 */
		public $public = false;

		/**
		 * Returns the response data to sent back.
		 *
		 * @date    31/7/18
		 * @since   5.7.2
		 *
		 * @param array $request The request args.
		 * @return array|WP_Error The response data or WP_Error.
		 */
		public function get_response( $request ) {
			// Bail early if the current user can't access the Next Fields admin.
			if ( ! nextcf_current_user_can_admin() ) {
				return new WP_Error( 'nextcf_not_allowed', __( 'Sorry, you do not have permission to do that.', 'next-custom-fields' ), array( 'status' => 403 ) );
			}

			$json = array();

			// Extract props.
			$id = isset( $request['id'] ) ? intval( $request['id'] ) : 0;

			// Bail early if missing props.
			if ( ! $id ) {
				return new WP_Error( 'nextcf_invalid_param', __( 'Invalid field group parameter(s).', 'next-custom-fields' ), array( 'status' => 404 ) );
			}

			$post_type = get_post_type( $id );
			if ( ! in_array( $post_type, nextcf_get_internal_post_types(), true ) ) {
				return new WP_Error( 'nextcf_invalid_post_type', __( 'Invalid post type selected for review.', 'next-custom-fields' ), array( 'status' => 404 ) );
			}

			// Disable filters and load the post directly from database.
			nextcf_disable_filters();

			$post = nextcf_get_internal_post_type( $id, $post_type );
			if ( ! $post ) {
				return new WP_Error( 'nextcf_invalid_id', __( 'Invalid post ID.', 'next-custom-fields' ), array( 'status' => 404 ) );
			}

			// Field groups also load in fields.
			if ( 'next-fields-group' === $post_type ) {
				$post['fields'] = nextcf_get_field_definitions( $post );
			}

			$post['modified'] = get_post_modified_time( 'U', true, $post['ID'] );
			$post             = nextcf_prepare_internal_post_type_for_export( $post, $post_type );

			// Load local field group file.
			$files = nextcf_get_local_json_files( $post_type );
			$key   = $post['key'];
			if ( ! isset( $files[ $key ] ) ) {
				return new WP_Error( 'nextcf_cannot_compare', __( 'Sorry, this post is unavailable for diff comparison.', 'next-custom-fields' ), array( 'status' => 404 ) );
			}
			$local_post = json_decode( file_get_contents( $files[ $key ] ), true );

			// Render diff HTML.
			$date_format   = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
			/* translators: %s: date and time the field group was last updated */
			$date_template = __( 'Last updated: %s', 'next-custom-fields' );
			$json['html']  = '
		<div class="next-custom-fields-diff">
			<div class="next-custom-fields-diff-title">
				<div class="next-custom-fields-diff-title-left">
					<strong>' . __( 'Original', 'next-custom-fields' ) . '</strong>
					<span>' . sprintf( $date_template, wp_date( $date_format, $post['modified'] ) ) . '</span>
				</div>
				<div class="next-custom-fields-diff-title-right">
					<strong>' . __( 'JSON (newer)', 'next-custom-fields' ) . '</strong>
					<span>' . sprintf( $date_template, wp_date( $date_format, $local_post['modified'] ) ) . '</span>
				</div>
			</div>
			<div class="next-custom-fields-diff-content">
				' . wp_text_diff( nextcf_json_encode( $post ), nextcf_json_encode( $local_post ) ) . '
			</div>
		</div>';
			return $json;
		}
	}

	nextcf_new_instance( 'NextCF_Ajax_Local_JSON_Diff' );
endif; // class_exists check
