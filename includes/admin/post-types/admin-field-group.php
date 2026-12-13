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

if ( ! class_exists( 'nextcf_admin_field_group' ) ) :

	/**
	 * Next Fields Admin Field Group Class
	 *
	 * All the logic for editing a field group
	 */
	class nextcf_admin_field_group extends NextCF_Admin_Internal_Post_Type {

		/**
		 * The slug for the internal post type.
		 *
		 * @since 6.1
		 * @var string
		 */
		public $post_type = 'next-fields-group';

		/**
		 * The admin body class used for the post type.
		 *
		 * @since 6.1
		 * @var string
		 */
		public $admin_body_class = 'next-custom-fields-admin-single-field-group';

		/**
		 * Constructs the class.
		 *
		 * @since 5.0.0
		 */
		public function __construct() {
			parent::__construct();

			add_action( 'wp_ajax_nextcf/field_group/render_field_settings', array( $this, 'ajax_render_field_settings' ) );
			add_action( 'wp_ajax_nextcf/field_group/render_location_rule', array( $this, 'ajax_render_location_rule' ) );
			add_action( 'wp_ajax_nextcf/field_group/move_field', array( $this, 'ajax_move_field' ) );
		}

		/**
		 * Customizes the messages shown when editing a field group.
		 *
		 * @since 5.0.0
		 *
		 * @param array $messages Post type messages.
		 * @return array
		 */
		public function post_updated_messages( $messages ) {
			$messages['next-fields-group'] = array(
				0  => '', // Unused. Messages start at index 1.
				1  => __( 'Field group updated.', 'next-custom-fields' ),
				2  => __( 'Field group updated.', 'next-custom-fields' ),
				3  => __( 'Field group deleted.', 'next-custom-fields' ),
				4  => __( 'Field group updated.', 'next-custom-fields' ),
				5  => false, // field group does not support revisions.
				6  => __( 'Field group published.', 'next-custom-fields' ),
				7  => __( 'Field group saved.', 'next-custom-fields' ),
				8  => __( 'Field group submitted.', 'next-custom-fields' ),
				9  => __( 'Field group scheduled for.', 'next-custom-fields' ),
				10 => __( 'Field group draft updated.', 'next-custom-fields' ),
			);

			return $messages;
		}

		/**
		 * Enqueues any scripts necessary for internal post type.
		 *
		 * @since 5.0.0
		 */
		public function admin_enqueue_scripts() {
			parent::admin_enqueue_scripts();

			nextcf_localize_text(
				array(
					'The string "field_" may not be used at the start of a field name' => esc_html__( 'The string "field_" may not be used at the start of a field name', 'next-custom-fields' ),
					'This field cannot be moved until its changes have been saved' => esc_html__( 'This field cannot be moved until its changes have been saved', 'next-custom-fields' ),
					'Field group title is required'     => esc_html__( 'Field group title is required', 'next-custom-fields' ),
					'Move field group to trash?'        => esc_html__( 'Move field group to trash?', 'next-custom-fields' ),
					'No toggle fields available'        => esc_html__( 'No toggle fields available', 'next-custom-fields' ),
					'Move Custom Field'                 => esc_html__( 'Move Custom Field', 'next-custom-fields' ),
					'Field moved to other group'        => esc_html__( 'Field moved to other group', 'next-custom-fields' ),
					'Field groups linked successfully.' => esc_html__( 'Field groups linked successfully.', 'next-custom-fields' ),
					'Checked'                           => esc_html__( 'Checked', 'next-custom-fields' ),
					'(no label)'                        => esc_html__( '(no label)', 'next-custom-fields' ),
					'(this field)'                      => esc_html__( '(this field)', 'next-custom-fields' ),
					'copy'                              => esc_html__( 'copy', 'next-custom-fields' ),
					'or'                                => esc_html__( 'or', 'next-custom-fields' ),
					'Show this field group if'          => esc_html__( 'Show this field group if', 'next-custom-fields' ),
					'Null'                              => esc_html__( 'Null', 'next-custom-fields' ),
					'PRO Only'                          => esc_html__( 'PRO Only', 'next-custom-fields' ),

					// Conditions.
					'Has any value'                     => esc_html__( 'Has any value', 'next-custom-fields' ),
					'Has no value'                      => esc_html__( 'Has no value', 'next-custom-fields' ),
					'Value is equal to'                 => esc_html__( 'Value is equal to', 'next-custom-fields' ),
					'Value is not equal to'             => esc_html__( 'Value is not equal to', 'next-custom-fields' ),
					'Value matches pattern'             => esc_html__( 'Value matches pattern', 'next-custom-fields' ),
					'Value contains'                    => esc_html__( 'Value contains', 'next-custom-fields' ),
					'Value is greater than'             => esc_html__( 'Value is greater than', 'next-custom-fields' ),
					'Value is less than'                => esc_html__( 'Value is less than', 'next-custom-fields' ),
					'Selection is greater than'         => esc_html__( 'Selection is greater than', 'next-custom-fields' ),
					'Selection is less than'            => esc_html__( 'Selection is less than', 'next-custom-fields' ),
					'Relationship is equal to'          => esc_html__( 'Relationship is equal to', 'next-custom-fields' ),
					'Relationship is not equal to'      => esc_html__( 'Relationship is not equal to', 'next-custom-fields' ),
					'Relationships contain'             => esc_html__( 'Relationships contain', 'next-custom-fields' ),
					'Relationships do not contain'      => esc_html__( 'Relationships do not contain', 'next-custom-fields' ),
					'Post is equal to'                  => esc_html__( 'Post is equal to', 'next-custom-fields' ),
					'Post is not equal to'              => esc_html__( 'Post is not equal to', 'next-custom-fields' ),
					'Posts contain'                     => esc_html__( 'Posts contain', 'next-custom-fields' ),
					'Posts do not contain'              => esc_html__( 'Posts do not contain', 'next-custom-fields' ),
					'Has any post selected'             => esc_html__( 'Has any post selected', 'next-custom-fields' ),
					'Has no post selected'              => esc_html__( 'Has no post selected', 'next-custom-fields' ),
					'Has any relationship selected'     => esc_html__( 'Has any relationship selected', 'next-custom-fields' ),
					'Has no relationship selected'      => esc_html__( 'Has no relationship selected', 'next-custom-fields' ),
					'Page is equal to'                  => esc_html__( 'Page is equal to', 'next-custom-fields' ),
					'Page is not equal to'              => esc_html__( 'Page is not equal to', 'next-custom-fields' ),
					'Pages contain'                     => esc_html__( 'Pages contain', 'next-custom-fields' ),
					'Pages do not contain'              => esc_html__( 'Pages do not contain', 'next-custom-fields' ),
					'Has any page selected'             => esc_html__( 'Has any page selected', 'next-custom-fields' ),
					'Has no page selected'              => esc_html__( 'Has no page selected', 'next-custom-fields' ),
					'User is equal to'                  => esc_html__( 'User is equal to', 'next-custom-fields' ),
					'User is not equal to'              => esc_html__( 'User is not equal to', 'next-custom-fields' ),
					'Users contain'                     => esc_html__( 'Users contain', 'next-custom-fields' ),
					'Users do not contain'              => esc_html__( 'Users do not contain', 'next-custom-fields' ),
					'Has any user selected'             => esc_html__( 'Has any user selected', 'next-custom-fields' ),
					'Has no user selected'              => esc_html__( 'Has no user selected', 'next-custom-fields' ),
					'Term is equal to'                  => esc_html__( 'Term is equal to', 'next-custom-fields' ),
					'Term is not equal to'              => esc_html__( 'Term is not equal to', 'next-custom-fields' ),
					'Terms contain'                     => esc_html__( 'Terms contain', 'next-custom-fields' ),
					'Terms do not contain'              => esc_html__( 'Terms do not contain', 'next-custom-fields' ),
					'Has any term selected'             => esc_html__( 'Has any term selected', 'next-custom-fields' ),
					'Has no term selected'              => esc_html__( 'Has no term selected', 'next-custom-fields' ),

					// Custom Select2 templates.
					'Type to search...'                 => esc_html__( 'Type to search...', 'next-custom-fields' ),
					'This Field'                        => esc_html__( 'This Field', 'next-custom-fields' ),
				)
			);

			nextcf_localize_data(
				array(
					'fieldTypes'          => nextcf_get_field_types_info(),
					'fieldCategoriesL10n' => nextcf_get_field_categories_i18n(),
					'PROUpgradeURL'       => '',
					'PROFieldTypes'       => (object) array(), // PRO upsell removed in Next build.
					'PROLocationTypes'    => (object) array(),
				)
			);

			do_action( 'nextcf/field_group/admin_enqueue_scripts' );
		}

		/**
		 * Set up functionality for the field group edit page.
		 *
		 * @since 3.1.8
		 */
		public function admin_head() {
			global $post, $nextcf_field_group;

			// Set global var.
			$nextcf_field_group = nextcf_get_field_group( $post->ID );
			$field_group      = $nextcf_field_group;

			// metaboxes.
			add_meta_box( 'next-custom-fields-field-group-fields', __( 'Fields', 'next-custom-fields' ), array( $this, 'mb_fields' ), 'next-fields-group', 'normal', 'high' );
			add_meta_box( 'next-custom-fields-field-group-options', __( 'Settings', 'next-custom-fields' ), array( $this, 'mb_options' ), 'next-fields-group', 'normal', 'high' );

			// actions.
			add_action( 'post_submitbox_misc_actions', array( $this, 'post_submitbox_misc_actions' ), 10, 0 );
			add_action( 'edit_form_after_title', array( $this, 'edit_form_after_title' ), 10, 0 );

			// filters.
			add_filter( 'screen_settings', array( $this, 'screen_settings' ), 10, 1 );
			add_filter( 'get_user_option_screen_layout_next-fields-group', array( $this, 'screen_layout' ), 10, 1 );

			// 3rd party hook.
			do_action( 'nextcf/field_group/admin_head' );
		}

		/**
		 * This action will allow Next Fields to render metaboxes after the title.
		 */
		public function edit_form_after_title() {
			global $post;

			// Render post data.
			nextcf_form_data(
				array(
					'screen'        => 'field_group',
					'post_id'       => $post->ID,
					'delete_fields' => 0,
					'validation'    => 0,
				)
			);
		}

		/**
		 * This function will add extra HTML to the nextcf form data element
		 *
		 * @since   5.3.8
		 *
		 * @param array $args Arguments array to pass through to action.
		 * @return void
		 */
		public function form_data( $args ) {
			do_action( 'nextcf/field_group/form_data', $args );
		}

		/**
		 * This function will append extra l10n strings to the nextcf JS object
		 *
		 * @since   5.3.8
		 *
		 * @param array $l10n The array of translated strings.
		 * @return array $l10n
		 */
		public function admin_l10n( $l10n ) {
			return apply_filters( 'nextcf/field_group/admin_l10n', $l10n );
		}

		/**
		 * Admin footer third party hook support
		 *
		 * @since 5.3.2
		 */
		public function admin_footer() {
			do_action( 'nextcf/field_group/admin_footer' );
		}

		/**
		 * Screen settings html output
		 *
		 * @since   3.6.0
		 *
		 * @param string $html Current screen settings HTML.
		 * @return string $html
		 */
		public function screen_settings( $html ) {
			$show_field_keys          = nextcf_get_user_setting( 'show_field_keys' ) ? 'checked="checked"' : '';
			$show_field_settings_tabs = nextcf_get_user_setting( 'show_field_settings_tabs', true ) ? 'checked="checked"' : '';
			$hide_field_settings_tabs = apply_filters( 'nextcf/field_group/disable_field_settings_tabs', false );

			$html .= '<div id="next-custom-fields-append-show-on-screen" class="next-custom-fields-hidden">';
			$html .= '<label for="next-custom-fields-field-key-hide"><input id="next-custom-fields-field-key-hide" type="checkbox" value="1" name="show_field_keys" ' . $show_field_keys . ' /> ' . __( 'Field Keys', 'next-custom-fields' ) . '</label>';

			if ( ! $hide_field_settings_tabs ) {
				$html .= '<label for="next-custom-fields-field-settings-tabs"><input id="next-custom-fields-field-settings-tabs" type="checkbox" value="1" name="show_field_settings_tabs" ' . $show_field_settings_tabs . ' />' . __( 'Field Settings Tabs', 'next-custom-fields' ) . '</label>';
			}

			$html .= '</div>';

			return $html;
		}

		/**
		 * Sets the "Edit Field Group" screen to use a one-column layout.
		 *
		 * @param  integer $columns Number of columns for layout.
		 * @return integer
		 */
		public function screen_layout( $columns = 0 ) {
			return 1;
		}

		/**
		 * This function will customize the publish metabox
		 *
		 * @since   5.2.9
		 */
		public function post_submitbox_misc_actions() {
			global $nextcf_field_group;
			$field_group = &$nextcf_field_group;
			$status_label = $field_group['active'] ? _x( 'Active', 'post status', 'next-custom-fields' ) : _x( 'Inactive', 'post status', 'next-custom-fields' );

			?>
			<?php ob_start(); ?>
			(function($) {
				$('#post-status-display').html( '<?php echo esc_html( $status_label ); ?>' );
			})(jQuery);
			<?php wp_print_inline_script_tag( ob_get_clean() ); ?>
			<?php
		}

		/**
		 * Saves field group data.
		 *
		 * @since 1.0.0
		 *
		 * @param integer $post_id The post ID.
		 * @param WP_Post $post    The post object.
		 * @return integer $post_id
		 */
		public function save_post( $post_id, $post ) {
			if ( ! $this->verify_save_post( $post_id, $post ) ) {
				return $post_id;
			}

			// disable filters to ensure Next Fields loads raw data from DB.
			nextcf_disable_filters();

			// save fields: each field's settings are unslashed and sanitized by get_posted_settings()
			// (nonce and capability verified above).
			$fields = $this->get_posted_settings( 'nextcf_fields' );
			if ( $fields ) {

				// loop.
				foreach ( $fields as $field ) {

					if ( ! is_array( $field ) || ! isset( $field['key'] ) ) {
						continue;
					}

					// vars.
					$specific = false;
					$save     = nextcf_extract_var( $field, 'save' );

					// only saved field if has changed.
					if ( $save == 'meta' ) {
						$specific = array(
							'menu_order',
							'post_parent',
						);
					}

					// An existing field must belong to this field group.
					if ( ! empty( $field['ID'] ) && ! nextcf_is_field_of_group( (int) $field['ID'], $post_id ) ) {
						continue;
					}

					// set parent: this field group or one of its fields (a key is resolved to its ID).
					if ( empty( $field['parent'] ) ) {
						$field['parent'] = $post_id;
					} elseif ( ! is_numeric( $field['parent'] ) ) {
						$parent_post     = nextcf_get_field_post( $field['parent'] );
						$field['parent'] = $parent_post ? $parent_post->ID : $post_id;
					}
					if ( (int) $field['parent'] !== (int) $post_id && ! nextcf_is_field_of_group( (int) $field['parent'], $post_id ) ) {
						$field['parent'] = $post_id;
					}

					// save field. nextcf_update_field_definition() expects slashed data and unslashes it.
					nextcf_update_field_definition( wp_slash( $field ), $specific );
				}
			}

			// delete fields.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce and capability verified in $this->verify_save_post() above.
			$delete_ids = isset( $_POST['_nextcf_delete_fields'] ) ? sanitize_text_field( wp_unslash( $_POST['_nextcf_delete_fields'] ) ) : '';
			if ( $delete_ids ) {

				// clean.
				$ids = array_map( 'absint', explode( '|', $delete_ids ) );

				// loop.
				foreach ( $ids as $id ) {

					// Only delete fields of this field group.
					if ( ! nextcf_is_field_of_group( $id, $post_id ) ) {
						continue;
					}

					// delete.
					nextcf_delete_field_definition( $id );
				}
			}

			// Field group settings, unslashed and sanitized.
			$field_group       = $this->get_posted_settings( 'nextcf_field_group' );
			$field_group['ID'] = $post_id;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce and capability verified in $this->verify_save_post() above.
			$field_group['title'] = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : '';

			// save field group. nextcf_update_field_group() expects slashed data and unslashes it.
			nextcf_update_field_group( wp_slash( $field_group ) );

			return $post_id;
		}

		/**
		 * This function will render the HTML for the metabox 'next-custom-fields-field-group-fields'
		 *
		 * @since  5.0.0
		 */
		public function mb_fields() {
			global $nextcf_field_group;
			$field_group = &$nextcf_field_group;

			$view = array(
				'fields' => nextcf_get_field_definitions( $field_group ),
				'parent' => 0,
			);

			nextcf_get_view( $this->post_type . '/fields', $view );
		}

		/**
		 * This function will render the HTML for the metabox 'next-custom-fields-field-group-options'
		 *
		 * @since 5.0.0
		 */
		public function mb_options() {
			global $nextcf_field_group;
			$field_group = &$nextcf_field_group;

			// Field group key (leave in for compatibility).
			if ( ! nextcf_is_field_group_key( $field_group['key'] ) ) {
				$field_group['key'] = uniqid( 'group_' );
			}

			nextcf_get_view( $this->post_type . '/options' );
		}

		/**
		 * This function can be accessed via an AJAX action and will return the result from the render_location_value function
		 *
		 * @since 5.0.0
		 */
		public function ajax_render_location_rule() {
			// validate.
			if ( ! nextcf_verify_ajax() ) {
				die();
			}

			// verify user capability.
			if ( ! nextcf_current_user_can_admin() ) {
				die();
			}

			// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce verified by nextcf_verify_ajax() above; sanitized by nextcf_sanitize_request_args().
			if ( empty( $_POST['rule'] ) ) {
				die();
			}

			// validate rule.
			$rule = nextcf_validate_location_rule( nextcf_sanitize_request_args( wp_unslash( $_POST['rule'] ) ) );
			// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput

			nextcf_get_view(
				'next-fields-group/location-rule',
				array(
					'rule' => $rule,
				)
			);

			die();
		}

		/**
		 * This function will return HTML containing the field's settings based on it's new type
		 *
		 * @since 5.0.0
		 */
		public function ajax_render_field_settings() {
			// Verify the nonce first.
			if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nextcf_nonce' ) ) {
				wp_send_json_error();
			}

			// Then check the user capability.
			if ( ! nextcf_current_user_can_admin() ) {
				wp_send_json_error();
			}

			// Make sure we have a field.
			$field = nextcf_maybe_get_POST( 'field' );
			if ( ! $field ) {
				wp_send_json_error();
			}

			$field['prefix'] = nextcf_maybe_get_POST( 'prefix' );
			$field           = nextcf_get_valid_field( $field );
			$tabs            = nextcf_get_combined_field_type_settings_tabs();
			$tab_keys        = array_keys( $tabs );
			$sections        = array();

			foreach ( $tab_keys as $tab ) {
				ob_start();

				if ( 'general' === $tab ) {
					// Back-compat for fields not using tab-specific hooks.
					do_action( "nextcf/render_field_settings/type={$field['type']}", $field );
				}

				do_action( "nextcf/field_group/render_field_settings_tab/{$tab}/type={$field['type']}", $field );
				do_action( "nextcf/render_field_{$tab}_settings/type={$field['type']}", $field );

				$sections[ $tab ] = ob_get_clean();
			}

			wp_send_json_success( $sections );
		}

		/**
		 * Moves fields between field groups via AJAX.
		 *
		 * @since 5.0.0
		 *
		 * @return void
		 */
		public function ajax_move_field() {
			// Disable filters to ensure Next Fields loads raw data from DB.
			nextcf_disable_filters();

			// Verify the nonce first and stop if it is missing or invalid.
			if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nextcf_nonce' ) ) {
				wp_die( esc_html__( 'Invalid request.', 'next-custom-fields' ), '', array( 'response' => 403 ) );
			}

			// Then check the user capability.
			if ( ! nextcf_current_user_can_admin() ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'next-custom-fields' ), '', array( 'response' => 403 ) );
			}

			$args = array(
				'post_id'        => isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0,
				'field_id'       => isset( $_POST['field_id'] ) ? absint( $_POST['field_id'] ) : 0,
				'field_group_id' => isset( $_POST['field_group_id'] ) ? absint( $_POST['field_group_id'] ) : 0,
			);

			// Move the field if the user has confirmed.
			if ( $args['field_id'] && $args['field_group_id'] ) {
				$field           = nextcf_get_field_definition( $args['field_id'] );
				$old_field_group = nextcf_get_field_group( $args['post_id'] );
				$new_field_group = nextcf_get_field_group( $args['field_group_id'] );

				// Only move an existing top-level field of the current field group into another existing field group.
				if ( empty( $field['ID'] ) || empty( $old_field_group['ID'] ) || empty( $new_field_group['ID'] ) || (int) $field['parent'] !== (int) $old_field_group['ID'] ) {
					wp_die( esc_html__( 'Invalid request.', 'next-custom-fields' ), '', array( 'response' => 400 ) );
				}

				// Update the field parent and remove conditional logic.
				$field['parent']            = $new_field_group['ID'];
				$field['conditional_logic'] = 0;

				// Update the field in the database (the function expects slashed data).
				nextcf_update_field_definition( wp_slash( $field ) );

				// Fire `nextcf/update_field_group` action hook so JSON can sync if necessary.
				do_action( 'nextcf/update_field_group', $old_field_group );
				do_action( 'nextcf/update_field_group', $new_field_group );

				// Output HTML.
				$link = '<a href="' . esc_url( admin_url( 'post.php?post=' . $new_field_group['ID'] . '&action=edit' ) ) . '" target="_blank">' . esc_html( $new_field_group['title'] ) . '</a>';

				echo wp_kses(
					'<p><strong>' . esc_html__( 'Move Complete.', 'next-custom-fields' ) . '</strong></p>' .
					'<p>' . sprintf(
						esc_html(
							nextcf_punctify(
								/* translators: Confirmation once a field has been moved. 1: field label, 2: link to the destination field group. */
								__( 'The %1$s field can now be found in the %2$s field group', 'next-custom-fields' )
							)
						),
						esc_html( $field['label'] ),
						$link
					) . '</p>' .
					'<a href="#" class="button button-primary next-custom-fields-close-popup">' . esc_html__( 'Close Modal', 'next-custom-fields' ) . '</a>',
					array(
						'p'      => array(),
						'strong' => array(),
						'a'      => array(
							'href'   => true,
							'target' => true,
							'class'  => true,
						),
					)
				);
				die();
			}

			// Get all field groups.
			$field_groups = nextcf_get_field_groups();
			$choices      = array();

			if ( ! empty( $field_groups ) ) {
				foreach ( $field_groups as $field_group ) {
					// Bail early if no ID.
					if ( ! $field_group['ID'] ) {
						continue;
					}

					// Bail early if is current.
					if ( $field_group['ID'] == $args['post_id'] ) {
						continue;
					}

					$choices[ $field_group['ID'] ] = $field_group['title'];
				}
			}

			// Render options.
			$field = nextcf_get_valid_field(
				array(
					'type'       => 'select',
					'name'       => 'nextcf_field_group',
					'choices'    => $choices,
					'aria-label' => __( 'Please select the destination for this field', 'next-custom-fields' ),
				)
			);

			echo '<p>' . esc_html__( 'Please select the destination for this field', 'next-custom-fields' ) . '</p>';
			echo '<form id="next-custom-fields-move-field-form">';
				nextcf_render_field_wrap( $field );
				echo '<button type="submit" class="next-custom-fields-btn">' . esc_html__( 'Move Field', 'next-custom-fields' ) . '</button>';
			echo '</form>';

			die();
		}
	}

	// initialize.
	new nextcf_admin_field_group();
endif; // Class exists check.

?>
