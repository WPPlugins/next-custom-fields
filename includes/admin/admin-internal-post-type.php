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

if ( ! class_exists( 'NextCF_Admin_Internal_Post_Type' ) ) :

	/**
	 * Next Fields Internal Post Type class.
	 *
	 * Adds logic to the edit page for Next Fields internal post types.
	 */
	class NextCF_Admin_Internal_Post_Type {

		/**
		 * The slug for the internal post type.
		 *
		 * @since 6.1
		 * @var string
		 */
		public $post_type = '';

		/**
		 * The admin body class used for the post type.
		 *
		 * @since 6.1
		 * @var string
		 */
		public $admin_body_class = '';

		/**
		 * Constructs the class.
		 */
		public function __construct() {
			add_action( 'current_screen', array( $this, 'current_screen' ) );
			add_action( 'save_post_' . $this->post_type, array( $this, 'save_post' ), 10, 2 );
			add_action( 'wp_ajax_nextcf/link_field_groups', array( $this, 'ajax_link_field_groups' ) );
			add_filter( 'use_block_editor_for_post_type', array( $this, 'use_block_editor_for_post_type' ), 10, 2 );
		}

		/**
		 * Prevents the block editor from loading when editing a Next Fields field group.
		 *
		 * @since   5.8.0
		 *
		 * @param boolean $use_block_editor Whether the post type can be edited or not. Default true.
		 * @param string  $post_type        The post type being checked.
		 * @return boolean
		 */
		public function use_block_editor_for_post_type( $use_block_editor, $post_type ) {
			if ( $post_type === $this->post_type ) {
				return false;
			}

			return $use_block_editor;
		}

		/**
		 * This function will customize the message shown when editing a field group
		 *
		 * @since 5.0.0
		 *
		 * @param array $messages Post type messages.
		 * @return array
		 */
		public function post_updated_messages( $messages ) {
			return $messages;
		}

		/**
		 * This function is fired when loading the admin page before HTML has been rendered.
		 *
		 * @since 5.0.0
		 */
		public function current_screen() {
			if ( ! nextcf_is_screen( $this->post_type ) ) {
				return;
			}

			nextcf_disable_filters();
			nextcf_enqueue_scripts();

			add_action( 'admin_body_class', array( $this, 'admin_body_class' ) );
			add_filter( 'post_updated_messages', array( $this, 'post_updated_messages' ) );
			add_action( 'nextcf/input/admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
			add_action( 'nextcf/input/admin_head', array( $this, 'admin_head' ) );
			add_action( 'nextcf/input/form_data', array( $this, 'form_data' ) );
			add_action( 'nextcf/input/admin_footer', array( $this, 'admin_footer' ) );

			add_filter( 'nextcf/input/admin_l10n', array( $this, 'admin_l10n' ) );

			do_action( 'nextcf/internal_post_type/current_screen', $this->post_type );
		}

		/**
		 * Modifies the admin body class.
		 *
		 * @since 6.0.0
		 *
		 * @param string $classes Space-separated list of CSS classes.
		 * @return string
		 */
		public function admin_body_class( $classes ) {
			$classes .= ' next-custom-fields-admin-page next-custom-fields-internal-post-type ' . esc_attr( $this->admin_body_class );
			return apply_filters( 'nextcf/internal_post_type/admin_body_classes', $classes, $this->post_type );
		}

		/**
		 * Enqueues any scripts necessary for internal post type.
		 *
		 * @since 5.0.0
		 */
		public function admin_enqueue_scripts() {
			wp_enqueue_script( 'next-custom-fields-internal-post-type' );

			wp_dequeue_script( 'autosave' );
			// Screen assets are registered under the post type's name (if any).
			wp_enqueue_style( $this->post_type );
			wp_enqueue_script( $this->post_type );
		}

		/**
		 * Set up functionality for the field group edit page.
		 *
		 * @since 3.1.8
		 */
		public function admin_head() {
			// Override as necessary.
		}

		/**
		 * Adds extra HTML to the nextcf form data element.
		 *
		 * @since 5.3.8
		 *
		 * @param array $args Arguments array to pass through to action.
		 * @return void
		 */
		public function form_data( $args ) {
			// Override as necessary.
		}

		/**
		 * Admin footer third party hook support
		 *
		 * @since 5.3.2
		 */
		public function admin_footer() {
			// Override as necessary.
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
			// Override as necessary.
		}

		/**
		 * Nonce action of the edit screen of a plugin post type (the "screen" passed to
		 * nextcf_form_data() on that screen).
		 *
		 * @param string $post_type Post type.
		 * @return string
		 */
		public static function nonce_action( $post_type ) {
			// The post type names no longer match the screen names (e.g. "next-fields-group" vs
			// "field_group"), so the nonce action is mapped explicitly.
			$actions = array(
				'next-fields-group'    => 'field_group',
				'next-fields-cpt'      => 'post_type',
				'next-fields-taxonomy' => 'taxonomy',
				'next-fields-ui-page'  => 'ui_options_page',
			);

			if ( isset( $actions[ $post_type ] ) ) {
				return $actions[ $post_type ];
			}

			return str_replace( array( 'next-fields-', '-' ), array( '', '_' ), (string) $post_type );
		}

		/**
		 * Ran during the `save_post` hook to verify that the post should be saved.
		 *
		 * @since 6.1
		 *
		 * @param integer $post_id The ID of the post being saved.
		 * @param WP_Post $post    The post object.
		 * @return boolean
		 */
		public function verify_save_post( $post_id, $post ) {
			// Do not save if this is an auto save routine.
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return false;
			}

			// Bail early if not a Next Fields internal post type.
			if ( $post->post_type !== $this->post_type ) {
				return false;
			}

			// Only save once! WordPress saves a revision as well.
			if ( wp_is_post_revision( $post_id ) ) {
				return false;
			}

			// Verify nonce: created by nextcf_form_data() with the edit screen's "screen" name.
			if ( ! nextcf_verify_nonce( self::nonce_action( $this->post_type ) ) ) {
				return false;
			}

			// Bail early if request came from an unauthorised user.
			if ( ! current_user_can( nextcf_get_setting( 'capability' ) ) ) {
				return false;
			}

			return true;
		}

		/**
		 * Returns a settings array submitted with the edit form, unslashed and sanitized.
		 *
		 * Strings go through nextcf_sanitize_request_args() (wp_kses() with the post HTML
		 * allowlist, so labels and descriptions keep simple formatting), array keys through
		 * sanitize_text_field(). Only call after verify_save_post() has checked the nonce and
		 * the user's capability.
		 *
		 * @since 1.0.0
		 *
		 * @param string $key The $_POST key, e.g. "nextcf_post_type".
		 * @return array
		 */
		protected function get_posted_settings( $key ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce and capability checked by verify_save_post() before this is called.
			if ( empty( $_POST[ $key ] ) || ! is_array( $_POST[ $key ] ) ) {
				return array();
			}

			$settings = nextcf_sanitize_request_args( wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized recursively by nextcf_sanitize_request_args().
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			return is_array( $settings ) ? $settings : array();
		}

		/**
		 * Powers the modal for linking field groups to newly-created CPTs/taxonomies.
		 *
		 * @since 6.1
		 */
		public function ajax_link_field_groups() {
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
				'post_id'      => isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0,
				'field_groups' => isset( $_POST['field_groups'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['field_groups'] ) ) ) : array(),
			);

			if ( ! $args['post_id'] ) {
				die();
			}

			// Only post types, taxonomies and options pages created with the plugin can be linked.
			$post_type = get_post_type( $args['post_id'] );
			if ( ! in_array( $post_type, array( 'next-fields-cpt', 'next-fields-taxonomy', 'next-fields-ui-page' ), true ) ) {
				die();
			}

			$saved_post = nextcf_get_internal_post_type( $args['post_id'], $post_type );

			// Link the selected field groups.
			if ( is_array( $args['field_groups'] ) && ! empty( $args['field_groups'] ) && $saved_post ) {
				foreach ( $args['field_groups'] as $field_group_id ) {
					$field_group = nextcf_get_field_group( $field_group_id );

					if ( ! is_array( $field_group ) ) {
						continue;
					}

					if ( 'next-fields-cpt' === $post_type ) {
						$param = 'post_type';
						$value = $saved_post['post_type'];
					} elseif ( 'next-fields-taxonomy' === $post_type ) {
						$param = 'taxonomy';
						$value = $saved_post['taxonomy'];
					} else {
						$param = 'options_page';
						$value = isset( $saved_post['menu_slug'] ) ? $saved_post['menu_slug'] : '';
					}

					$field_group['location'][] = array(
						array(
							'param'    => $param,
							'operator' => '==',
							'value'    => $value,
						),
					);

					// The function expects slashed data.
					nextcf_update_field_group( wp_slash( $field_group ) );
				}

				ob_start();
				?>
				<p class="next-custom-fields-link-successful">
					<?php
					$link_successful_text = _n(
						'Field group linked successfully.',
						'Field groups linked successfully.',
						count( $args['field_groups'] ),
						'next-custom-fields'
					);
					echo esc_html( $link_successful_text );
					?>
				</p>
				<div class="next-custom-fields-actions">
					<button type="button" class="next-custom-fields-btn next-custom-fields-btn-secondary next-custom-fields-close-popup"><?php esc_html_e( 'Close Modal', 'next-custom-fields' ); ?></button>
				</div>
				<?php
				$content = ob_get_clean();
				wp_send_json_success( array( 'content' => $content ) );
			}

			// Render the field group select.
			$field_groups = nextcf_get_field_groups();
			$choices      = array();

			if ( ! empty( $field_groups ) ) {
				foreach ( $field_groups as $field_group ) {
					if ( ! $field_group['ID'] ) {
						continue;
					}

					$choices[ $field_group['ID'] ] = $field_group['title'];
				}
			}

			$instructions = sprintf(
				/* translators: %s - either "post type" or "taxonomy" */
				__( 'Add this %s to the location rules of the selected field groups.', 'next-custom-fields' ),
				'next-fields-cpt' === $post_type ? __( 'post type', 'next-custom-fields' ) : __( 'taxonomy', 'next-custom-fields' )
			);

			$field = nextcf_get_valid_field(
				array(
					'type'         => 'select',
					'name'         => 'nextcf_field_groups',
					'choices'      => $choices,
					'aria-label'   => __( 'Please select the field groups to link.', 'next-custom-fields' ),
					'placeholder'  => __( 'Select one or many field groups...', 'next-custom-fields' ),
					'label'        => __( 'Field Group(s)', 'next-custom-fields' ),
					'instructions' => $instructions,
					'ui'           => true,
					'multiple'     => true,
					'allow_null'   => true,
				)
			);

			ob_start();
			?>
			<form id="next-custom-fields-link-field-groups-form">
				<?php nextcf_render_field_wrap( $field, 'div', 'field' ); ?>
				<div class="next-custom-fields-actions">
					<button type="button" class="next-custom-fields-btn next-custom-fields-btn-secondary next-custom-fields-close-popup"><?php esc_html_e( 'Cancel', 'next-custom-fields' ); ?></button>
					<button type="submit" class="next-custom-fields-btn next-custom-fields-btn-primary"><?php esc_html_e( 'Done', 'next-custom-fields' ); ?></button>
				</div>
			</form>
			<?php
			$content = ob_get_clean();

			wp_send_json_success(
				array(
					'content' => $content,
					'title'   => esc_html__( 'Link Existing Field Groups', 'next-custom-fields' ),
				)
			);
		}
	}

endif; // Class exists check.
