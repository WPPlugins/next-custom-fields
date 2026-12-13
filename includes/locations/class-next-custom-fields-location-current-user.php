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

if ( ! class_exists( 'NextCF_Location_Current_User' ) ) :

	class NextCF_Location_Current_User extends NextCF_Location {

		/**
		 * Initializes props.
		 *
		 * @date    5/03/2014
		 * @since   5.0.0
		 *
		 * @param   void
		 * @return  void
		 */
		public function initialize() {
			$this->name     = 'current_user';
			$this->label    = __( 'Current User', 'next-custom-fields' );
			$this->category = 'user';
		}

		/**
		 * Matches the provided rule against the screen args returning a bool result.
		 *
		 * @date    9/4/20
		 * @since   5.9.0
		 *
		 * @param   array $rule        The location rule.
		 * @param   array $screen      The screen args.
		 * @param   array $field_group The field group settings.
		 * @return  boolean
		 */
		public function match( $rule, $screen, $field_group ) {
			switch ( $rule['value'] ) {
				case 'logged_in':
					$result = is_user_logged_in();
					break;
				case 'viewing_front':
					$result = ! is_admin();
					break;
				case 'viewing_back':
					$result = is_admin();
					break;
				default:
					$result = false;
					break;
			}

			// Reverse result for "!=" operator.
			if ( $rule['operator'] === '!=' ) {
				return ! $result;
			}
			return $result;
		}

		/**
		 * Returns an array of possible values for this rule type.
		 *
		 * @date    9/4/20
		 * @since   5.9.0
		 *
		 * @param   array $rule A location rule.
		 * @return  array
		 */
		public function get_values( $rule ) {
			return array(
				'logged_in'     => __( 'Logged in', 'next-custom-fields' ),
				'viewing_front' => __( 'Viewing front end', 'next-custom-fields' ),
				'viewing_back'  => __( 'Viewing back end', 'next-custom-fields' ),
			);
		}
	}

	// Register.
	nextcf_register_location_type( 'NextCF_Location_Current_User' );
endif; // class_exists check
