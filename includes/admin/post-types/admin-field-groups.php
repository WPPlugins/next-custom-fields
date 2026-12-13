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

if ( ! class_exists( 'NextCF_Admin_Field_Groups' ) ) :
	class NextCF_Admin_Field_Groups extends NextCF_Admin_Internal_Post_Type_List {

		/**
		 * The slug for the internal post type.
		 *
		 * @var string
		 */
		public $post_type = 'next-fields-group';

		/**
		 * The admin body class used for the post type.
		 *
		 * @var string
		 */
		public $admin_body_class = 'next-custom-fields-admin-field-groups';

		/**
		 * The name of the store used for the post type.
		 *
		 * @var string
		 */
		public $store = 'field-groups';

		/**
		 * Constructor.
		 *
		 * @since   5.0.0
		 */
		public function __construct() {
			add_action( 'admin_menu', array( $this, 'admin_menu' ), 7 );
			add_action( 'load-edit.php', array( $this, 'handle_redirection' ) );
			add_action( 'post_class', array( $this, 'get_admin_table_post_classes' ), 10, 3 );

			parent::__construct();
		}

		/**
		 * Add any menu items required for field groups.
		 *
		 * @since 6.1
		 */
		public function admin_menu() {
			$parent_slug = 'edit.php?post_type=next-fields-group';
			$cap         = nextcf_get_setting( 'capability' );
			add_submenu_page( $parent_slug, __( 'Field Groups', 'next-custom-fields' ), __( 'Field Groups', 'next-custom-fields' ), $cap, $parent_slug );
		}

		/**
		 * Redirects users from Next Fields 4.0 admin page.
		 *
		 * @since 5.7.6
		 */
		public function handle_redirection() {
			// Read-only redirect of an old screen URL; no data is changed.
			if ( isset( $_GET['post_type'] ) && 'nextcf' === sanitize_key( wp_unslash( $_GET['post_type'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_safe_redirect( $this->get_admin_url() );
				exit;
			}
		}

		/**
		 * Customizes the admin table columns.
		 *
		 * @date    1/4/20
		 * @since   5.9.0
		 *
		 * @param array $_columns The columns array.
		 * @return array
		 */
		public function admin_table_columns( $_columns ) {
			// Set the "no found" label to be our custom HTML for no results.
			if ( empty( nextcf_request_arg( 's' ) ) ) {
				global $wp_post_types;
				$wp_post_types['next-fields-group']->labels->not_found = $this->get_not_found_html();
			}

			$columns = array(
				'cb'              => $_columns['cb'],
				'title'           => $_columns['title'],
				'next-custom-fields-description' => __( 'Description', 'next-custom-fields' ),
				'next-custom-fields-key'         => __( 'Key', 'next-custom-fields' ),
				'next-custom-fields-location'    => __( 'Location', 'next-custom-fields' ),
				'next-custom-fields-count'       => __( 'Fields', 'next-custom-fields' ),
			);

			if ( nextcf_get_local_json_files( $this->post_type ) ) {
				$columns['next-custom-fields-json'] = __( 'Local JSON', 'next-custom-fields' );
			}

			return $columns;
		}

		/**
		 * Renders a specific admin table column.
		 *
		 * @date    17/4/20
		 * @since   5.9.0
		 *
		 * @param string $column_name The name of the column to display.
		 * @param array  $post        The main Next Fields post array.
		 * @return void
		 */
		public function render_admin_table_column( $column_name, $post ) {
			switch ( $column_name ) {

				// Key.
				case 'next-custom-fields-key':
					echo '<i class="next-custom-fields-icon next-custom-fields-icon-key-solid"></i>';
					echo esc_html( $post['key'] );
					break;

				// Description.
				case 'next-custom-fields-description':
					if ( ( is_string( $post['description'] ) || is_numeric( $post['description'] ) ) && ! empty( $post['description'] ) ) {
						echo '<span class="next-custom-fields-description">' . wp_kses( $post['description'], 'nextcf' ) . '</span>';
					} else {
						echo '<span class="next-custom-fields-emdash" aria-hidden="true">—</span>';
						echo '<span class="screen-reader-text">' . esc_html__( 'No description', 'next-custom-fields' ) . '</span>';
					}
					break;

				// Location.
				case 'next-custom-fields-location':
					$this->render_admin_table_column_locations( $post );
					break;

				// Count.
				case 'next-custom-fields-count':
					$this->render_admin_table_column_num_fields( $post );
					break;

				// Local JSON.
				case 'next-custom-fields-json':
					$this->render_admin_table_column_local_status( $post );
					break;
			}
		}

		/**
		 * Displays a visual representation of the field group's locations.
		 *
		 * @date    1/4/20
		 * @since   5.9.0
		 *
		 * @param array $field_group The field group.
		 * @return void
		 */
		public function render_admin_table_column_locations( $field_group ) {
			$objects = array();

			// Loop over location rules and determine connected object types.
			if ( $field_group['location'] ) {
				foreach ( $field_group['location'] as $i => $rules ) {

					// Determine object types for each rule.
					foreach ( $rules as $j => $rule ) {

						// Get location type and subtype for the current rule.
						$location                = nextcf_get_location_rule( $rule['param'] );
						$location_object_type    = '';
						$location_object_subtype = '';
						if ( $location ) {
							$location_object_type    = $location->get_object_type( $rule );
							$location_object_subtype = $location->get_object_subtype( $rule );
						}
						$rules[ $j ]['object_type']    = $location_object_type;
						$rules[ $j ]['object_subtype'] = $location_object_subtype;
					}

					// Now that each $rule conains object type data...
					$object_types = array_column( $rules, 'object_type' );
					$object_types = array_filter( $object_types );
					$object_types = array_values( $object_types );
					if ( $object_types ) {
						$object_type = $object_types[0];
					} else {
						continue;
					}

					$object_subtypes = array_column( $rules, 'object_subtype' );
					$object_subtypes = array_filter( $object_subtypes );
					$object_subtypes = array_values( $object_subtypes );
					$object_subtypes = array_map( 'nextcf_array', $object_subtypes );
					if ( count( $object_subtypes ) > 1 ) {
						$object_subtypes = call_user_func_array( 'array_intersect', $object_subtypes );
						$object_subtypes = array_values( $object_subtypes );
					} elseif ( $object_subtypes ) {
						$object_subtypes = $object_subtypes[0];
					} else {
						$object_subtypes = array( '' );
					}

					// Append to objects.
					foreach ( $object_subtypes as $object_subtype ) {
						$object = nextcf_get_object_type( $object_type, $object_subtype );
						if ( $object ) {
							$objects[ $object->name ] = $object;
						}
					}
				}
			}

			// Reset keys.
			$objects = array_values( $objects );

			// Display.
			$html = '';
			if ( $objects ) {
				$limit = 3;
				$total = count( $objects );

				// Icon.
				$html .= '<span class="dashicons ' . $objects[0]->icon . ( $total > 1 ? ' next-custom-fields-multi-dashicon' : '' ) . '"></span>';

				// Labels.
				$labels = array_column( $objects, 'label' );
				$labels = array_slice( $labels, 0, 3 );
				$html  .= implode( ', ', $labels );

				// More.
				if ( $total > $limit ) {
					$html .= ', ...';
				}
			} else {
				$html = '<span class="dashicons dashicons-businesswoman"></span> ' . __( 'Various', 'next-custom-fields' );
			}

			// Filter.
			echo wp_kses( $html, 'nextcf' );
		}

		/**
		 * Renders the number of fields created for the field group in the list table.
		 *
		 * @since 6.1.5
		 *
		 * @param array $field_group The main field group array.
		 * @return void
		 */
		public function render_admin_table_column_num_fields( $field_group ) {
			$field_count = nextcf_get_field_count( $field_group );

			if ( ! $field_count || ! is_numeric( $field_count ) ) {
				echo '<span class="next-custom-fields-emdash" aria-hidden="true">—</span>';
				echo '<span class="screen-reader-text">' . esc_html__( 'No fields', 'next-custom-fields' ) . '</span>';
				return;
			}

			// If in JSON but not synced or in trash, the link won't work.
			if ( empty( $field_group['ID'] ) || 'trash' === get_post_status( $field_group['ID'] ) ) {
				echo '<span class="ncf-pill">' . esc_html( number_format_i18n( $field_count ) ) . '</span>';
				return;
			}

			printf(
				'<a class="ncf-pill is-accent" href="%s">%s</a>',
				esc_url( admin_url( 'post.php?action=edit&post=' . $field_group['ID'] ) ),
				esc_html( number_format_i18n( $field_count ) )
			);
		}

		/**
		 * Gets the class(es) to be used by field groups in the list table.
		 *
		 * @since 6.2.8
		 *
		 * @param array   $classes   An array of the classes used by the field group.
		 * @param array   $css_class An array of additional classes added to the field group.
		 * @param integer $post_id   The ID of the field group.
		 * @return array
		 */
		public function get_admin_table_post_classes( $classes, $css_class, $post_id ) {
			// Bail early if not in the field group list table.
			if ( ! is_admin() || $this->post_type !== get_post_type( $post_id ) ) {
				return $classes;
			}

			return apply_filters( 'nextcf/field_group/list_table_classes', $classes, $css_class, $post_id );
		}

		/**
		 * Fires when trashing a field group.
		 *
		 * @date    8/01/2014
		 * @since   5.0.0
		 *
		 * @param   integer $post_id The post ID.
		 * @return  void
		 */
		public function trashed_post( $post_id ) {
			if ( get_post_type( $post_id ) === $this->post_type ) {
				nextcf_trash_field_group( $post_id );
			}
		}

		/**
		 * Fires when untrashing a field group.
		 *
		 * @date    8/01/2014
		 * @since   5.0.0
		 *
		 * @param   integer $post_id The post ID.
		 * @return  void
		 */
		public function untrashed_post( $post_id ) {
			if ( get_post_type( $post_id ) === $this->post_type ) {
				nextcf_untrash_field_group( $post_id );
			}
		}

		/**
		 * Fires when deleting a field group.
		 *
		 * @date    8/01/2014
		 * @since   5.0.0
		 *
		 * @param   integer $post_id The post ID.
		 * @return  void
		 */
		public function deleted_post( $post_id ) {
			if ( get_post_type( $post_id ) === $this->post_type ) {
				nextcf_delete_field_group( $post_id );
			}
		}

		/**
		 * Gets the translated action notice text for list table actions (activate, deactivate, sync, etc.).
		 *
		 * @since 6.1
		 *
		 * @param string  $action The action being performed.
		 * @param integer $count  The number of items the action was performed on.
		 * @return string
		 */
		public function get_action_notice_text( $action, $count = 1 ) {
			$text  = '';
			$count = (int) $count;

			switch ( $action ) {
				case 'nextcfactivatecomplete':
					$text = sprintf(
						/* translators: %s number of field groups activated */
						_n( '%s field group activated.', '%s field groups activated.', $count, 'next-custom-fields' ),
						$count
					);
					break;
				case 'nextcfdeactivatecomplete':
					$text = sprintf(
						/* translators: %s number of field groups deactivated */
						_n( '%s field group deactivated.', '%s field groups deactivated.', $count, 'next-custom-fields' ),
						$count
					);
					break;
				case 'nextcfduplicatecomplete':
					$text = sprintf(
						/* translators: %s number of field groups duplicated */
						_n( '%s field group duplicated.', '%s field groups duplicated.', $count, 'next-custom-fields' ),
						$count
					);
					break;
				case 'nextcfsynccomplete':
					$text = sprintf(
						/* translators: %s number of field groups synchronized */
						_n( '%s field group synchronized.', '%s field groups synchronized.', $count, 'next-custom-fields' ),
						$count
					);
					break;
			}

			return $text;
		}
	}

	// Instantiate.
	nextcf_new_instance( 'NextCF_Admin_Field_Groups' );
endif; // Class exists check.
