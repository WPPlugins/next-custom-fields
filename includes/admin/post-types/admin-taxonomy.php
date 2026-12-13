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

if ( ! class_exists( 'NextCF_Admin_Taxonomy' ) ) :

	/**
	 * Next Fields Admin Field Group Class
	 *
	 * All the logic for editing a taxonomy.
	 */
	class NextCF_Admin_Taxonomy extends NextCF_Admin_Internal_Post_Type {

		/**
		 * The slug for the internal post type.
		 *
		 * @since 6.1
		 * @var string
		 */
		public $post_type = 'next-fields-taxonomy';

		/**
		 * The admin body class used for the post type.
		 *
		 * @since 6.1
		 * @var string
		 */
		public $admin_body_class = 'next-custom-fields-admin-single-taxonomy';

		/**
		 * This function will customize the message shown when editing a field group
		 *
		 * @since   5.0.0
		 *
		 * @param array $messages Post type messages.
		 * @return array
		 */
		public function post_updated_messages( $messages ) {
			$messages['next-fields-taxonomy'] = array(
				0  => '', // Unused. Messages start at index 1.
				1  => $this->taxonomy_saved_message(),
				2  => __( 'Taxonomy updated.', 'next-custom-fields' ),
				3  => __( 'Taxonomy deleted.', 'next-custom-fields' ),
				4  => $this->taxonomy_saved_message(),
				5  => false, // taxonomy does not support revisions.
				6  => $this->taxonomy_saved_message( true ),
				7  => __( 'Taxonomy saved.', 'next-custom-fields' ),
				8  => __( 'Taxonomy submitted.', 'next-custom-fields' ),
				9  => __( 'Taxonomy scheduled for.', 'next-custom-fields' ),
				10 => __( 'Taxonomy draft updated.', 'next-custom-fields' ),
			);

			return $messages;
		}

		/**
		 * Renders the post type created message.
		 *
		 * @since 6.1
		 *
		 * @param boolean $created True if the post was just created.
		 * @return string
		 */
		public function taxonomy_saved_message( $created = false ) {
			global $post_id;

			$title = get_the_title( $post_id );

			/* translators: %s taxonomy name */
			$item_saved_text = sprintf( __( '%s taxonomy updated', 'next-custom-fields' ), $title );
			/* translators: %s taxonomy name */
			$add_fields_text = sprintf( __( 'Add fields to %s', 'next-custom-fields' ), $title );

			if ( $created ) {
				/* translators: %s taxonomy name */
				$item_saved_text = sprintf( __( '%s taxonomy created', 'next-custom-fields' ), $title );
			}

			$add_fields_link = wp_nonce_url(
				admin_url( 'post-new.php?post_type=next-fields-group&use_taxonomy=' . $post_id ),
				'add-fields-' . $post_id
			);

			$create_taxonomy_link    = admin_url( 'post-new.php?post_type=next-fields-taxonomy' );
			$duplicate_taxonomy_link = wp_nonce_url(
				admin_url( 'post-new.php?post_type=next-fields-taxonomy&use_taxonomy=' . $post_id ),
				'nextcfduplicate-' . $post_id
			);

			$create_post_type_link = wp_nonce_url(
				admin_url( 'post-new.php?post_type=next-fields-cpt&use_taxonomy=' . $post_id ),
				'create-post-type-' . $post_id
			);

			ob_start(); ?>
			<p class="next-custom-fields-item-saved-text"><?php echo esc_html( $item_saved_text ); ?></p>
			<div class="next-custom-fields-item-saved-links">
				<a href="<?php echo esc_url( $add_fields_link ); ?>"><?php esc_html_e( 'Add fields', 'next-custom-fields' ); ?></a>
				<a class="next-custom-fields-link-field-groups" href="#"><?php esc_html_e( 'Link field groups', 'next-custom-fields' ); ?></a>
				<a href="<?php echo esc_url( $create_taxonomy_link ); ?>"><?php esc_html_e( 'Create taxonomy', 'next-custom-fields' ); ?></a>
				<a href="<?php echo esc_url( $duplicate_taxonomy_link ); ?>"><?php esc_html_e( 'Duplicate taxonomy', 'next-custom-fields' ); ?></a>
				<a href="<?php echo esc_url( $create_post_type_link ); ?>"><?php esc_html_e( 'Create post type', 'next-custom-fields' ); ?></a>
			</div>
			<?php
			return ob_get_clean();
		}

		/**
		 * Enqueues any scripts necessary for internal post type.
		 *
		 * @since 5.0.0
		 */
		public function admin_enqueue_scripts() {

			wp_enqueue_style( 'next-custom-fields-group' );

			nextcf_localize_text(
				array(
					'Tag'        => __( 'Tag', 'next-custom-fields' ),
					'Tags'       => __( 'Tags', 'next-custom-fields' ),
					'Category'   => __( 'Category', 'next-custom-fields' ),
					'Categories' => __( 'Categories', 'next-custom-fields' ),
					'Default'    => __( 'Default', 'next-custom-fields' ),
				)
			);

			parent::admin_enqueue_scripts();

			do_action( 'nextcf/taxonomy/admin_enqueue_scripts' );
		}

		/**
		 * Sets up all functionality for the taxonomy edit page to work.
		 *
		 * @since   3.1.8
		 */
		public function admin_head() {

			// global.
			global $post, $nextcf_taxonomy;

			// set global var.
			$nextcf_taxonomy = nextcf_get_internal_post_type( $post->ID, $this->post_type );

			if ( ! empty( $nextcf_taxonomy['not_registered'] ) ) {
				nextcf_add_admin_notice(
					__( 'This taxonomy could not be registered because its key is in use by another taxonomy registered by another plugin or theme.', 'next-custom-fields' ),
					'error'
				);
			}

			// metaboxes.
			add_meta_box( 'next-custom-fields-basic-settings', __( 'Basic Settings', 'next-custom-fields' ), array( $this, 'mb_basic_settings' ), 'next-fields-taxonomy', 'normal', 'high' );
			add_meta_box( 'next-custom-fields-advanced-settings', __( 'Advanced Settings', 'next-custom-fields' ), array( $this, 'mb_advanced_settings' ), 'next-fields-taxonomy', 'normal', 'high' );

			// actions.
			add_action( 'post_submitbox_misc_actions', array( $this, 'post_submitbox_misc_actions' ), 10, 0 );
			add_action( 'edit_form_after_title', array( $this, 'edit_form_after_title' ), 10, 0 );

			// filters.
			add_filter( 'screen_settings', array( $this, 'screen_settings' ), 10, 1 );
			add_filter( 'get_user_option_screen_layout_next-fields-taxonomy', array( $this, 'screen_layout' ), 10, 1 );
			add_filter( 'get_user_option_metaboxhidden_next-fields-taxonomy', array( $this, 'force_basic_settings' ), 10, 1 );
			add_filter( 'get_user_option_closedpostboxes_next-fields-taxonomy', array( $this, 'force_basic_settings' ), 10, 1 );
			add_filter( 'get_user_option_closedpostboxes_next-fields-taxonomy', array( $this, 'force_advanced_settings' ), 10, 1 );

			// 3rd party hook.
			do_action( 'nextcf/taxonomy/admin_head' );
		}

		/**
		 * This action will allow Next Fields to render metaboxes after the title.
		 */
		public function edit_form_after_title() {

			// globals.
			global $post;

			// render post data.
			nextcf_form_data(
				array(
					'screen'        => 'taxonomy',
					'post_id'       => $post->ID,
					'delete_fields' => 0,
					'validation'    => 1,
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
			do_action( 'nextcf/taxonomy/form_data', $args );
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
			return apply_filters( 'nextcf/taxonomy/admin_l10n', $l10n );
		}

		/**
		 * Admin footer third party hook support
		 *
		 * @since 5.3.2
		 */
		public function admin_footer() {
			do_action( 'nextcf/taxonomy/admin_footer' );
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
			return $html;
		}

		/**
		 * Sets the "Edit Field Group" screen to use a one-column layout.
		 *
		 * @param integer $columns Number of columns for layout.
		 * @return integer
		 */
		public function screen_layout( $columns = 0 ) {
			return 1;
		}

		/**
		 * Force basic settings to always be visible
		 *
		 * @param  array $hidden_metaboxes The metaboxes hidden on this page.
		 * @return array
		 */
		public function force_basic_settings( $hidden_metaboxes ) {
			if ( ! is_array( $hidden_metaboxes ) ) {
				return $hidden_metaboxes;
			}
			return array_diff( $hidden_metaboxes, array( 'next-custom-fields-basic-settings' ) );
		}

		/**
		 * Force advanced settings to be visible
		 *
		 * @param  array $hidden_metaboxes The metaboxes hidden on this page.
		 * @return array
		 */
		public function force_advanced_settings( $hidden_metaboxes ) {
			if ( ! is_array( $hidden_metaboxes ) ) {
				return $hidden_metaboxes;
			}
			return array_diff( $hidden_metaboxes, array( 'next-custom-fields-advanced-settings' ) );
		}

		/**
		 * This function will customize the publish metabox
		 *
		 * @since 5.2.9
		 */
		public function post_submitbox_misc_actions() {
			global $nextcf_taxonomy;
			$status_label = $nextcf_taxonomy['active'] ? _x( 'Active', 'post status', 'next-custom-fields' ) : _x( 'Inactive', 'post status', 'next-custom-fields' );

			?>
			<?php ob_start(); ?>
			(function($) {
				$('#post-status-display').html( '<?php echo esc_html( $status_label ); ?>' );
			})(jQuery);
			<?php wp_print_inline_script_tag( ob_get_clean() ); ?>
			<?php
		}

		/**
		 * Saves taxonomy data.
		 *
		 * @since 1.0.0
		 *
		 * @param  integer $post_id The post ID.
		 * @param  WP_Post $post    The post object.
		 * @return integer $post_id
		 */
		public function save_post( $post_id, $post ) {
			if ( ! $this->verify_save_post( $post_id, $post ) ) {
				return $post_id;
			}

			// Disable filters to ensure Next Fields loads raw data from DB.
			nextcf_disable_filters();

			// Submitted settings, unslashed and sanitized (nonce and capability verified above).
			$settings          = $this->get_posted_settings( 'nextcf_taxonomy' );
			$settings['ID']    = $post_id;
			$settings['title'] = isset( $settings['labels']['name'] ) ? sanitize_text_field( $settings['labels']['name'] ) : '';

			if ( ! nextcf_get_setting( 'enable_meta_box_cb_edit' ) ) {
				$settings['meta_box_cb']          = '';
				$settings['meta_box_sanitize_cb'] = '';

				if ( ! empty( $settings['meta_box'] ) && 'custom' === $settings['meta_box'] ) {
					$settings['meta_box'] = 'default';
				}

				$existing_post = nextcf_maybe_unserialize( $post->post_content );

				if ( ! empty( $existing_post['meta_box'] ) ) {
					$settings['meta_box'] = $existing_post['meta_box'];
				}

				if ( ! empty( $existing_post['meta_box_cb'] ) ) {
					$settings['meta_box_cb'] = $existing_post['meta_box_cb'];
				}

				if ( ! empty( $existing_post['meta_box_sanitize_cb'] ) ) {
					$settings['meta_box_sanitize_cb'] = $existing_post['meta_box_sanitize_cb'];
				}
			}

			// Save the taxonomy. nextcf_update_internal_post_type() expects slashed data and unslashes it.
			nextcf_update_internal_post_type( wp_slash( $settings ), $this->post_type );

			return $post_id;
		}

		/**
		 * Renders HTML for the 'next-custom-fields-taxonomy-fields' metabox.
		 *
		 * @since 5.0.0
		 */
		public function mb_basic_settings() {
			global $nextcf_taxonomy;

			if ( ! nextcf_is_internal_post_type_key( $nextcf_taxonomy['key'], 'next-fields-taxonomy' ) ) {
				$nextcf_taxonomy['key'] = uniqid( 'taxonomy_' );
			}

			nextcf_get_view( $this->post_type . '/basic-settings' );
		}


		/**
		 * Renders the HTML for the 'next-custom-fields-taxonomy-options' metabox.
		 *
		 * @since 5.0.0
		 */
		public function mb_advanced_settings() {
			nextcf_get_view( $this->post_type . '/advanced-settings' );
		}
	}

	new NextCF_Admin_Taxonomy();
endif; // Class exists check.

?>
