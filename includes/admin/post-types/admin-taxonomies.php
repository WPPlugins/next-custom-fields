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

if ( ! class_exists( 'NextCF_Admin_Taxonomies' ) ) :

	/**
	 * The Next Fields Post Types admin controller class
	 */
	class NextCF_Admin_Taxonomies extends NextCF_Admin_Internal_Post_Type_List {

		/**
		 * The slug for the internal post type.
		 *
		 * @var string
		 */
		public $post_type = 'next-fields-taxonomy';

		/**
		 * The admin body class used for the post type.
		 *
		 * @var string
		 */
		public $admin_body_class = 'next-custom-fields-admin-taxonomies';

		/**
		 * The name of the store used for the post type.
		 *
		 * @var string
		 */
		public $store = 'taxonomies';

		/**
		 * Constructor.
		 * @since 6.2
		 */
		public function __construct() {
			add_action( 'admin_menu', array( $this, 'admin_menu' ), 9 );
			parent::__construct();
		}

		/**
		 * Current screen actions for the taxonomies list admin page.
		 *
		 * @since 6.1
		 */
		public function current_screen() {
			// Bail early if not post types admin page.
			if ( ! nextcf_is_screen( "edit-{$this->post_type}" ) ) {
				return;
			}

			parent::current_screen();

			// Run a first-run routine to set some defaults which are stored in user preferences.
			if ( ! nextcf_get_user_setting( 'taxonomies-first-run', false ) ) {
				$option_key   = 'manageedit-' . $this->post_type . 'columnshidden';
				$hidden_items = get_user_option( $option_key );

				if ( ! is_array( $hidden_items ) ) {
					$hidden_items = array();
				}

				if ( ! in_array( 'next-custom-fields-key', $hidden_items ) ) {
					$hidden_items[] = 'next-custom-fields-key';
				}
				update_user_option( get_current_user_id(), $option_key, $hidden_items, true );

				nextcf_update_user_setting( 'taxonomies-first-run', true );
			}
		}

		/**
		 * Add any menu items required for taxonomies.
		 *
		 * @since 6.1
		 */
		public function admin_menu() {
			$parent_slug = 'edit.php?post_type=next-fields-group';
			$cap         = nextcf_get_setting( 'capability' );
			add_submenu_page( $parent_slug, __( 'Taxonomies', 'next-custom-fields' ), __( 'Taxonomies', 'next-custom-fields' ), $cap, 'edit.php?post_type=next-fields-taxonomy' );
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
				$wp_post_types[ $this->post_type ]->labels->not_found = $this->get_not_found_html();
			}

			$columns = array(
				'cb'               => $_columns['cb'],
				'title'            => $_columns['title'],
				'next-custom-fields-description'  => __( 'Description', 'next-custom-fields' ),
				'next-custom-fields-key'          => __( 'Key', 'next-custom-fields' ),
				'next-custom-fields-post-types'   => __( 'Post Types', 'next-custom-fields' ),
				'next-custom-fields-field-groups' => __( 'Field Groups', 'next-custom-fields' ),
				'next-custom-fields-count'        => __( 'Terms', 'next-custom-fields' ),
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

				case 'next-custom-fields-field-groups':
					$this->render_admin_table_column_field_groups( $post );
					break;

				case 'next-custom-fields-post-types':
					$this->render_admin_table_column_post_types( $post );
					break;

				case 'next-custom-fields-count':
					$this->render_admin_table_column_num_terms( $post );
					break;

				// Local JSON.
				case 'next-custom-fields-json':
					$this->render_admin_table_column_local_status( $post );
					break;
			}
		}

		/**
		 * Renders the field groups attached to the taxonomy in the list table.
		 *
		 * @since 6.1
		 *
		 * @param array $taxonomy The main taxonomy array.
		 * @return void
		 */
		public function render_admin_table_column_field_groups( $taxonomy ) {
			$field_groups = nextcf_get_field_groups( array( 'taxonomy' => $taxonomy['taxonomy'] ) );

			if ( empty( $field_groups ) ) {
				echo '<span class="next-custom-fields-emdash" aria-hidden="true">—</span>';
				echo '<span class="screen-reader-text">' . esc_html__( 'No field groups', 'next-custom-fields' ) . '</span>';
				return;
			}

			$labels        = wp_list_pluck( $field_groups, 'title' );
			$limit         = 3;
			$shown_labels  = array_slice( $labels, 0, $limit );
			$hidden_labels = array_slice( $labels, $limit );
			$text          = implode( ', ', $shown_labels );

			if ( ! empty( $hidden_labels ) ) {
				$text .= ', <span class="next-custom-fields-more-items next-custom-fields-js-tooltip" title="' . implode( ', ', $hidden_labels ) . '">+' . count( $hidden_labels ) . '</span>';
			}

			echo wp_kses( $text, 'nextcf' );
		}

		/**
		 * Renders the post types attached to the taxonomy in the list table.
		 *
		 * @since 6.1
		 *
		 * @param array $taxonomy The main taxonomy array.
		 * @return void
		 */
		public function render_admin_table_column_post_types( $taxonomy ) {
			$post_types   = get_post_types( array(), 'objects' );
			$labels       = array();
			$object_types = array();

			if ( ! empty( $taxonomy['object_type'] ) ) {
				$object_types = (array) $taxonomy['object_type'];
			}

			foreach ( $object_types as $post_type_slug ) {
				if ( ! isset( $post_types[ $post_type_slug ] ) ) {
					continue;
				}

				$post_type = $post_types[ $post_type_slug ];

				if ( empty( $post_type->label ) ) {
					continue;
				}

				$labels[] = $post_type->label;
			}

			$nextcf_post_types = nextcf_get_internal_post_type_posts( 'next-fields-cpt' );

			foreach ( $nextcf_post_types as $nextcf_post_type ) {
				if ( is_array( $nextcf_post_type['taxonomies'] ) && in_array( $taxonomy['taxonomy'], $nextcf_post_type['taxonomies'], true ) ) {
					$labels[] = $nextcf_post_type['title'];
				}
			}

			if ( empty( $labels ) ) {
				echo '<span class="next-custom-fields-emdash" aria-hidden="true">—</span>';
				echo '<span class="screen-reader-text">' . esc_html__( 'No post types', 'next-custom-fields' ) . '</span>';
				return;
			}

			$labels        = array_unique( $labels );
			$limit         = 3;
			$shown_labels  = array_slice( $labels, 0, $limit );
			$hidden_labels = array_slice( $labels, $limit );
			$text          = implode( ', ', $shown_labels );

			if ( ! empty( $hidden_labels ) ) {
				$text .= ', <span class="next-custom-fields-more-items next-custom-fields-js-tooltip" title="' . implode( ', ', $hidden_labels ) . '">+' . count( $hidden_labels ) . '</span>';
			}

			echo wp_kses( $text, 'nextcf' );
		}

		/**
		 * Renders the number of terms created for the taxonomy in the list table.
		 *
		 * @since 6.1
		 *
		 * @param array $taxonomy The main taxonomy array.
		 * @return void
		 */
		public function render_admin_table_column_num_terms( $taxonomy ) {
			$no_terms  = '<span class="next-custom-fields-emdash" aria-hidden="true">—</span>';
			$no_terms .= '<span class="screen-reader-text">' . esc_html__( 'No terms', 'next-custom-fields' ) . '</span>';

			// WP doesn't count terms for taxonomies that don't exist and instead returns WP_Error.
			if ( empty( $taxonomy['active'] ) || 'trash' === get_post_status( $taxonomy['ID'] ) ) {
				echo wp_kses( $no_terms, 'nextcf' );
				return;
			}

			$num_terms = wp_count_terms(
				array(
					'taxonomy'   => $taxonomy['taxonomy'],
					'hide_empty' => false,
					'parent'     => 0,
				)
			);

			if ( ! $num_terms || ! is_numeric( $num_terms ) ) {
				echo wp_kses( $no_terms, 'nextcf' );
				return;
			}

			printf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'edit-tags.php?taxonomy=' . $taxonomy['taxonomy'] ) ),
				esc_html( number_format_i18n( $num_terms ) )
			);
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
						/* translators: %s number of taxonomies activated */
						_n( '%s taxonomy activated.', '%s taxonomies activated.', $count, 'next-custom-fields' ),
						$count
					);
					break;
				case 'nextcfdeactivatecomplete':
					$text = sprintf(
						/* translators: %s number of taxonomies deactivated */
						_n( '%s taxonomy deactivated.', '%s taxonomies deactivated.', $count, 'next-custom-fields' ),
						$count
					);
					break;
				case 'nextcfduplicatecomplete':
					$text = sprintf(
						/* translators: %s number of taxonomies duplicated */
						_n( '%s taxonomy duplicated.', '%s taxonomies duplicated.', $count, 'next-custom-fields' ),
						$count
					);
					break;
				case 'nextcfsynccomplete':
					$text = sprintf(
						/* translators: %s number of taxonomies synchronized */
						_n( '%s taxonomy synchronized.', '%s taxonomies synchronized.', $count, 'next-custom-fields' ),
						$count
					);
					break;
			}

			return $text;
		}

		/**
		 * Returns the registration error state.
		 *
		 * @since 6.1
		 *
		 * @return string
		 */
		public function get_registration_error_state() {
			return '<span class="next-custom-fields-js-tooltip dashicons dashicons-warning" title="' .
			__( 'This taxonomy could not be registered because its key is in use by another taxonomy registered by another plugin or theme.', 'next-custom-fields' ) .
			'"></span> ' . _x( 'Registration Failed', 'post status', 'next-custom-fields' );
		}
	}

	// Instantiate.
	nextcf_new_instance( 'NextCF_Admin_Taxonomies' );
endif; // Class exists check.
