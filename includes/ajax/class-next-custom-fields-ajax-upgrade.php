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

if ( ! class_exists( 'NextCF_Ajax_Upgrade' ) ) :

	class NextCF_Ajax_Upgrade extends NextCF_Ajax {

		/** @var string The AJAX action name */
		var $action = 'nextcf/ajax/upgrade';

		/**
		 * Returns the response data to sent back.
		 *
		 * @since 5.7.2
		 *
		 * @param array $request The request args.
		 * @return boolean|WP_Error True if successful, or WP_Error on failure.
		 */
		public function get_response( $request ) {
			if ( ! current_user_can( nextcf_get_setting( 'capability' ) ) ) {
				return new WP_Error( 'upgrade_error', __( 'Sorry, you do not have permission to do that.', 'next-custom-fields' ) );
			}

			// Switch blog (network upgrade screen only: needs network admin rights).
			if ( isset( $request['blog_id'] ) ) {
				if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) ) {
					return new WP_Error( 'upgrade_error', __( 'Sorry, you do not have permission to do that.', 'next-custom-fields' ) );
				}
				switch_to_blog( absint( $request['blog_id'] ) );
			}

			// Bail early if no upgrade avaiable.
			if ( ! nextcf_has_upgrade() ) {
				return new WP_Error( 'upgrade_error', __( 'No updates available.', 'next-custom-fields' ) );
			}

			// Listen for output.
			ob_start();

			// Run upgrades.
			nextcf_upgrade_all();

			// Store output.
			$error = ob_get_clean();

			// Return error or success.
			if ( $error ) {
				return new WP_Error( 'upgrade_error', $error );
			}

			return true;
		}
	}

	nextcf_new_instance( 'NextCF_Ajax_Upgrade' );
endif; // class_exists check
