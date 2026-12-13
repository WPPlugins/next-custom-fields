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

if ( ! class_exists( 'nextcf_form_comment' ) ) :

	class nextcf_form_comment {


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

			// render
			add_filter( 'comment_form_field_comment', array( $this, 'comment_form_field_comment' ), 999, 1 );

			// add_action( 'comment_form_logged_in_after',       array( $this, 'add_comment') );
			// add_action( 'comment_form',                       array( $this, 'add_comment') );
			// save
			add_action( 'edit_comment', array( $this, 'save_comment' ), 10, 1 );
			add_action( 'comment_post', array( $this, 'save_comment' ), 10, 1 );
		}


		/**
		 * This function will check if the current page is for a post/page edit form
		 *
		 * @type    function
		 * @date    23/06/12
		 * @since   3.1.8
		 *
		 * @param   n/a
		 * @return  (boolean)
		 */
		function validate_page() {

			// global
			global $pagenow;

			// validate page
			if ( $pagenow == 'comment.php' ) {
				return true;
			}

			// return
			return false;
		}


		/**
		 * This action is run after post query but before any admin script / head actions.
		 * It is a good place to register all actions.
		 *
		 * @type    action (admin_enqueue_scripts)
		 * @date    26/01/13
		 * @since   3.6.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function admin_enqueue_scripts() {

			// validate page
			if ( ! $this->validate_page() ) {
				return;
			}

			// load nextcf scripts
			nextcf_enqueue_scripts();

			// actions
			add_action( 'admin_footer', array( $this, 'admin_footer' ), 10, 1 );
			add_action( 'add_meta_boxes_comment', array( $this, 'edit_comment' ), 10, 1 );
		}


		/**
		 * This function is run on the admin comment.php page and will render the Next Fields fields within custom metaboxes to look native
		 *
		 * @type    function
		 * @date    19/10/13
		 * @since   5.0.0
		 *
		 * @param   $comment (object)
		 * @return  n/a
		 */
		function edit_comment( $comment ) {

			// vars
			$post_id = "comment_{$comment->comment_ID}";

			// get field groups
			$field_groups = nextcf_get_field_groups(
				array(
					'comment' => get_post_type( $comment->comment_post_ID ),
				)
			);

			// render
			if ( ! empty( $field_groups ) ) {

				// render post data
				nextcf_form_data(
					array(
						'screen'  => 'comment',
						'post_id' => $post_id,
					)
				);

				foreach ( $field_groups as $field_group ) {

					// load fields
					$fields = nextcf_get_field_definitions( $field_group );

					// vars
					$o = array(
						'id'         => 'next-custom-fields-' . $field_group['ID'],
						'key'        => $field_group['key'],
						// 'style'           => $field_group['style'],
						'label'      => $field_group['label_placement'],
						'edit_url'   => '',
						'edit_title' => __( 'Edit field group', 'next-custom-fields' ),
						// 'visibility'  => $visibility
					);

					// edit_url
					if ( $field_group['ID'] && nextcf_current_user_can_admin() ) {
						$o['edit_url'] = admin_url( 'post.php?post=' . $field_group['ID'] . '&action=edit' );
					}

					?>
					<div id="next-custom-fields-<?php echo esc_attr( $field_group['ID'] ); ?>" class="stuffbox">
						<h3 class="hndle"><?php echo wp_kses( nextcf_get_field_group_title( $field_group ), 'nextcf' ); ?></h3>
						<div class="inside">
							<?php
							nextcf_render_fields( $fields, $post_id, 'div', $field_group['instruction_placement'] );
							wp_print_inline_script_tag( "if( typeof nextcf !== 'undefined' ) {\n\tnextcf.newPostbox(" . wp_json_encode( $o ) . ");\n}" );
							?>
						</div>
					</div>
					<?php
				}
			}
		}

		/**
		 * description
		 *
		 * @type    function
		 * @date    18/04/2016
		 * @since   5.3.8
		 *
		 * @param   $post_id (int)
		 * @return  $post_id (int)
		 */
		function comment_form_field_comment( $html ) {

			// global
			global $post;

			// vars
			$post_id = false;

			// get field groups
			$field_groups = nextcf_get_field_groups(
				array(
					'comment' => $post->post_type,
				)
			);

			// bail early if no field groups
			if ( ! $field_groups ) {
				return $html;
			}

			// enqueue scripts
			nextcf_enqueue_scripts();

			// ob
			ob_start();

				// render post data
				nextcf_form_data(
					array(
						'screen'  => 'comment',
						'post_id' => $post_id,
					)
				);

				echo '<div class="next-custom-fields-comment-fields next-custom-fields-fields -clear">';

			foreach ( $field_groups as $field_group ) {
				$fields = nextcf_get_field_definitions( $field_group );

				nextcf_render_fields( $fields, $post_id, 'p', $field_group['instruction_placement'] );
			}

				echo '</div>';

			// append
			$html .= ob_get_contents();
			ob_end_clean();

			// return
			return $html;
		}


		/**
		 * This function will save the comment data
		 *
		 * @type    function
		 * @date    19/10/13
		 * @since   5.0.0
		 *
		 * @param   comment_id (int)
		 * @return  n/a
		 */
		function save_comment( $comment_id ) {

			// bail early if not valid nonce
			if ( ! nextcf_verify_nonce( 'comment' ) ) {
				return $comment_id;
			}

			// Editing an existing comment (admin screen) requires the capability to edit it.
			// New comments (comment_post) come from the public comment form.
			if ( 'edit_comment' === current_filter() && ! current_user_can( 'edit_comment', $comment_id ) ) {
				return $comment_id;
			}

			// Only save fields of field groups shown on comments of this post type.
			$comment = get_comment( $comment_id );
			if ( ! $comment ) {
				return $comment_id;
			}
			nextcf_restrict_posted_values_to_screen( array( 'comment' => get_post_type( $comment->comment_post_ID ) ) );

			// kses
			if ( isset( $_POST['nextcf'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above by nextcf_verify_nonce().
				$_POST['nextcf'] = wp_kses_post_deep( $_POST['nextcf'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Nonce verified above by nextcf_verify_nonce(); sanitized with wp_kses_post_deep(); kept slashed because update_metadata() unslashes on save.
			}

			// validate and save
			if ( nextcf_validate_save_post( true ) ) {
				nextcf_save_post( "comment_{$comment_id}" );
			}
		}


		/**
		 * description
		 *
		 * @type    function
		 * @date    27/03/2015
		 * @since   5.1.5
		 *
		 * @param   $post_id (int)
		 * @return  $post_id (int)
		 */
		function admin_footer() {

			ob_start();
			?>
(function($) {
	
	// vars
	var $spinner = $('#publishing-action .spinner');
	
	
	// create spinner if not exists (may exist in future WP versions)
	if( !$spinner.exists() ) {
		
		// create spinner
		$spinner = $('<span class="spinner"></span>');
		
		
		// append
		$('#publishing-action').prepend( $spinner );
		
	}
	
})(jQuery);
			<?php
			wp_print_inline_script_tag( ob_get_clean() );
		}
	}

	new nextcf_form_comment();
endif;

?>
