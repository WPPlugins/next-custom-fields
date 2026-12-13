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

if ( ! class_exists( 'NextCF_Ajax_User_Setting' ) ) :

	class NextCF_Ajax_User_Setting extends NextCF_Ajax {

		/**
		 * The AJAX action name.
		 *
		 * @var string
		 */
		public $action = 'nextcf/ajax/user_setting';

		/**
		 * Prevents access for non-logged in users.
		 *
		 * @var boolean
		 */
		public $public = false;

		/**
		 * get_response
		 *
		 * Returns the response data to sent back.
		 *
		 * @date    31/7/18
		 * @since   5.7.2
		 *
		 * @param   array $request The request args.
		 * @return  mixed The response data or WP_Error.
		 */
		public function get_response( $request ) {
			if ( ! nextcf_current_user_can_admin() ) {
				return new WP_Error( 'nextcf_invalid_permissions', __( 'Sorry, you do not have permission to do that.', 'next-custom-fields' ) );
			}

			// The setting name is a key (e.g. "show_field_keys"); the value is plain text.
			$name = sanitize_key( (string) $this->get( 'name' ) );
			if ( '' === $name ) {
				return new WP_Error( 'nextcf_invalid_param', __( 'Invalid request args.', 'next-custom-fields' ), array( 'status' => 400 ) );
			}

			// update
			if ( $this->has( 'value' ) ) {
				return nextcf_update_user_setting( $name, map_deep( $this->get( 'value' ), 'sanitize_text_field' ) );

				// get
			} else {
				return nextcf_get_user_setting( $name );
			}
		}
	}

	nextcf_new_instance( 'NextCF_Ajax_User_Setting' );
endif; // class_exists check
