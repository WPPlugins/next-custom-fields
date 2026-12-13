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

if ( ! class_exists( 'nextcf_form_nav_menu' ) ) :

	class nextcf_form_nav_menu {

		/**
		 * This function will setup the class functionality
		 *
		 * @type    function
		 * @date    5/03/2014
		 * @since   5.0.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function __construct() {

			// actions
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
			add_action( 'wp_update_nav_menu', array( $this, 'update_nav_menu' ) );
			add_action( 'nextcf/validate_save_post', array( $this, 'nextcf_validate_save_post' ), 5 );
			add_action( 'wp_nav_menu_item_custom_fields', array( $this, 'wp_nav_menu_item_custom_fields' ), 10, 5 );

			// filters
			add_filter( 'wp_get_nav_menu_items', array( $this, 'wp_get_nav_menu_items' ), 10, 3 );
			add_filter( 'wp_edit_nav_menu_walker', array( $this, 'wp_edit_nav_menu_walker' ), 10, 2 );
		}


		/**
		 * This action is run after post query but before any admin script / head actions.
		 * It is a good place to register all actions.
		 *
		 * @type    action (admin_enqueue_scripts)
		 * @date    26/01/13
		 * @since   3.6.0
		 *
		 * @param   N/A
		 * @return  N/A
		 */
		function admin_enqueue_scripts() {

			// validate screen
			if ( ! nextcf_is_screen( 'nav-menus' ) ) {
				return;
			}

			// load nextcf scripts
			nextcf_enqueue_scripts();

			// actions
			add_action( 'admin_footer', array( $this, 'admin_footer' ), 1 );
		}


		/**
		 * wp_nav_menu_item_custom_fields
		 *
		 * description
		 *
		 * @date    30/7/18
		 * @since   5.6.9
		 *
		 * @param   type $var Description. Default.
		 * @return  type Description.
		 */
		function wp_nav_menu_item_custom_fields( $item_id, $item, $depth, $args, $id = '' ) {

			// vars
			$prefix = "menu-item-next-custom-fields[$item_id]";

			// get field groups
			$field_groups = nextcf_get_field_groups(
				array(
					'nav_menu_item'       => $item->type,
					'nav_menu_item_id'    => $item_id,
					'nav_menu_item_depth' => $depth,
				)
			);

			// render
			if ( ! empty( $field_groups ) ) {

				// open
				echo '<div class="next-custom-fields-menu-item-fields next-custom-fields-fields -clear">';

				// loop
				foreach ( $field_groups as $field_group ) {

					// load fields
					$fields = nextcf_get_field_definitions( $field_group );

					// bail if not fields
					if ( empty( $fields ) ) {
						continue;
					}

					// change prefix
					nextcf_prefix_fields( $fields, $prefix );

					// render
					nextcf_render_fields( $fields, $item_id, 'div', $field_group['instruction_placement'] );
				}

				// close
				echo '</div>';

				// Trigger append for newly created menu item (via AJAX)
				if ( nextcf_is_ajax( 'add-menu-item' ) ) {
					wp_print_inline_script_tag(
						"(function($) {\n\tnextcf.doAction('append', $('#menu-item-settings-" . esc_js( (string) $item_id ) . "') );\n})(jQuery);"
					);
				}
			}
		}


		/**
		 * description
		 *
		 * @type    function
		 * @date    26/5/17
		 * @since   5.6.0
		 *
		 * @param   $post_id (int)
		 * @return  $post_id (int)
		 */
		function update_nav_menu( $menu_id ) {

			// vars
			$post_id = 'term_' . $menu_id;

			// Verify the nonce first and fail early.
			if ( ! isset( $_POST['_nextcf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_nextcf_nonce'] ) ), 'nav_menu' ) ) {
				return $menu_id;
			}

			// Remove the nonce so the values are saved only once per request.
			$_POST['_nextcf_nonce'] = false;

			// verify user capability (the same one WordPress requires to edit menus)
			if ( ! current_user_can( 'edit_theme_options' ) ) {
				return $menu_id;
			}

			// Only save fields of field groups shown for this menu.
			nextcf_restrict_posted_values_to_screen( array( 'nav_menu' => $menu_id ) );

			// validate and show errors
			nextcf_validate_save_post( true );

			// save
			nextcf_save_post( $post_id );

			// save nav menu items
			$this->update_nav_menu_items( $menu_id );
		}


		/**
		 * description
		 *
		 * @type    function
		 * @date    26/5/17
		 * @since   5.6.0
		 *
		 * @param   $post_id (int)
		 * @return  $post_id (int)
		 */
		function update_nav_menu_items( $menu_id ) {

			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Only called from update_nav_menu(), which verifies the nonce with wp_verify_nonce() and checks edit_theme_options.
			if ( empty( $_POST['menu-item-next-custom-fields'] ) || ! is_array( $_POST['menu-item-next-custom-fields'] ) ) {
				return;
			}

			$posted_values = nextcf_sanitize_request_args( $_POST['menu-item-next-custom-fields'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by nextcf_sanitize_request_args(); kept slashed because update_metadata() unslashes on save.
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			foreach ( $posted_values as $item_id => $values ) {
				$item_id = absint( $item_id );
				if ( ! $this->can_save_menu_item( $item_id, $menu_id ) ) {
					continue;
				}
				nextcf_save_post( $item_id, $values );
			}
		}

		/**
		 * Checks that a submitted ID is a menu item of the menu being saved (or a new, not yet
		 * assigned item) and that the current user may edit it.
		 *
		 * @since 1.0.2
		 *
		 * @param integer $item_id The submitted menu item ID.
		 * @param integer $menu_id The ID of the menu being saved.
		 * @return boolean
		 */
		public function can_save_menu_item( $item_id, $menu_id ) {
			if ( ! $item_id || ! is_nav_menu_item( $item_id ) ) {
				return false;
			}

			if ( ! current_user_can( 'edit_post', $item_id ) ) {
				return false;
			}

			$menus = wp_get_object_terms( $item_id, 'nav_menu', array( 'fields' => 'ids' ) );
			if ( is_wp_error( $menus ) ) {
				return false;
			}

			// Items added in the menu screen are saved before they are assigned to a menu.
			if ( empty( $menus ) ) {
				return true;
			}

			return in_array( (int) $menu_id, array_map( 'intval', $menus ), true );
		}


		/**
		 * wp_get_nav_menu_items
		 *
		 * WordPress does not provide an easy way to find the current menu being edited.
		 * This function listens to when a menu's items are loaded and stores the menu.
		 * Needed on nav-menus.php page for new menu with no items
		 *
		 * @date    23/2/18
		 * @since   5.6.9
		 *
		 * @param   type $var Description. Default.
		 * @return  type Description.
		 */
		function wp_get_nav_menu_items( $items, $menu, $args ) {
			nextcf_set_data( 'nav_menu_id', $menu->term_id );
			return $items;
		}

		/**
		 * Called when WP renders a menu edit form.
		 * Used to set global data and customize the Walker class.
		 *
		 * @date    26/5/17
		 * @since   5.6.0
		 *
		 * @param   string  $class   The walker class to use. Default 'Walker_Nav_Menu_Edit'.
		 * @param   integer $menu_id ID of the menu being rendered.
		 * @return  string
		 */
		function wp_edit_nav_menu_walker( $class, $menu_id = 0 ) {

			// update data (needed for ajax location rules to work)
			nextcf_set_data( 'nav_menu_id', $menu_id );

			// Return class.
			return $class;
		}


		/**
		 * This function will loop over $_POST data and validate
		 *
		 * @type    action 'nextcf/validate_save_post' 5
		 * @date    7/09/2016
		 * @since   5.4.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function nextcf_validate_save_post() {

			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified elsewhere.
			if ( empty( $_POST['menu-item-next-custom-fields'] ) ) {
				return;
			}

			$posted_values = nextcf_sanitize_request_args( $_POST['menu-item-next-custom-fields'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by nextcf_sanitize_request_args(); kept slashed because update_metadata() unslashes on save.

			foreach ( $posted_values as $post_id => $values ) {

				// vars
				$prefix = 'menu-item-next-custom-fields[' . $post_id . ']';

				// validate
				nextcf_validate_values( $values, $prefix );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}

		/**
		 * This function will add some custom HTML to the footer of the edit page
		 *
		 * @type    function
		 * @date    11/06/2014
		 * @since   5.0.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function admin_footer() {

			// vars
			$nav_menu_id = nextcf_get_data( 'nav_menu_id' );
			$post_id     = 'term_' . $nav_menu_id;

			// get field groups
			$field_groups = nextcf_get_field_groups(
				array(
					'nav_menu' => $nav_menu_id,
				)
			);

			?>
<div id="tmpl-next-custom-fields-menu-settings" style="display: none;">
			<?php

			// data (always needed to save nav menu items)
			nextcf_form_data(
				array(
					'screen'  => 'nav_menu',
					'post_id' => $post_id,
					'ajax'    => 1,
				)
			);

			// render
			if ( ! empty( $field_groups ) ) {

				// loop
				foreach ( $field_groups as $field_group ) {
					$fields = nextcf_get_field_definitions( $field_group );

					echo '<div class="next-custom-fields-menu-settings -' . esc_attr( $field_group['style'] ) . '">';

					echo '<h2>' . wp_kses( nextcf_get_field_group_title( $field_group ), 'nextcf' ) . '</h2>';

					echo '<div class="next-custom-fields-fields -left -clear">';

					nextcf_render_fields( $fields, $post_id, 'div', $field_group['instruction_placement'] );

					echo '</div>';

					echo '</div>';
				}
			}

			?>
</div>
			<?php
			ob_start();
			?>
(function($) {
	
	// append html
	var html = $('#tmpl-next-custom-fields-menu-settings').html();
	$('#tmpl-next-custom-fields-menu-settings').remove();
	$('#post-body-content').append( html );
	
	
	// avoid WP over-writing $_POST data
	// - https://core.trac.wordpress.org/ticket/41502#ticket
	$(document).on('submit', '#update-nav-menu', function() {

		// vars
		var $form = $(this);
		var $input = $('input[name="nav-menu-data"]');
		
		
		// decode json
		var json = $form.serializeArray();
		var json2 = [];
		
		
		// loop
		$.each( json, function( i, pair ) {
			
			// avoid nesting (unlike WP)
			if( pair.name === 'nav-menu-data' ) return;
			
			
			// bail early if is 'nextcf[' input
			if( pair.name.indexOf('nextcf[') > -1 ) return;
						
			
			// append
			json2.push( pair );
			
		});
		
		
		// update
		$input.val( JSON.stringify(json2) );
		
	});
		
		
})(jQuery);
			<?php
			wp_print_inline_script_tag( ob_get_clean() );
		}
	}

	nextcf_new_instance( 'nextcf_form_nav_menu' );
endif;
?>
