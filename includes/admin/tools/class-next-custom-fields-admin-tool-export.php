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

if ( ! class_exists( 'NextCF_Admin_Tool_Export' ) ) :

	class NextCF_Admin_Tool_Export extends NextCF_Admin_Tool {

		/** @var string View context */
		var $view = '';


		/** @var array Export data */
		var $json = '';


		/**
		 * initialize
		 *
		 * This function will initialize the admin tool
		 *
		 * @date    10/10/17
		 * @since   5.6.3
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function initialize() {

			// vars
			$this->name  = 'export';
			$this->title = __( 'Export Field Groups', 'next-custom-fields' );

			// active
			if ( $this->is_active() ) {
				$this->title .= ' - ' . __( 'Generate PHP', 'next-custom-fields' );
			}
		}


		/**
		 * submit
		 *
		 * This function will run when the tool's form has been submit
		 *
		 * @date    10/10/17
		 * @since   5.6.3
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function submit() {

			// vars
			$action = nextcf_maybe_get_POST( 'action' );

			// download
			if ( $action === 'download' ) {
				$this->submit_download();

				// generate
			} elseif ( $action === 'generate' ) {
				$this->submit_generate();
			}
		}


		/**
		 * submit_download
		 *
		 * description
		 *
		 * @date    17/10/17
		 * @since   5.6.3
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function submit_download() {

			// vars
			$json = $this->get_selected();

			// validate
			if ( $json === false ) {
				return nextcf_add_admin_notice( __( 'No field groups selected', 'next-custom-fields' ), 'warning' );
			}

			// headers
			$file_name = 'next-custom-fields-export-' . wp_date( 'Y-m-d' ) . '.json';
			header( 'Content-Description: File Transfer' );
			header( "Content-Disposition: attachment; filename={$file_name}" );
			header( 'Content-Type: application/json; charset=utf-8' );

			// return
			echo nextcf_json_encode( $json ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download (Content-Type: application/json, attachment), not HTML.
			die;
		}


		/**
		 * submit_generate
		 *
		 * description
		 *
		 * @date    17/10/17
		 * @since   5.6.3
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function submit_generate() {

			// vars
			$keys = $this->get_selected_keys();

			// validate
			if ( ! $keys ) {
				return nextcf_add_admin_notice( __( 'No field groups selected', 'next-custom-fields' ), 'warning' );
			}

			// url
			$url = add_query_arg( 'keys', implode( '+', $keys ), $this->get_url() );

			// redirect
			wp_safe_redirect( $url );
			exit;
		}


		/**
		 * load
		 *
		 * description
		 *
		 * @date    21/10/17
		 * @since   5.6.3
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function load() {

			// active
			if ( $this->is_active() ) {

				// get selected keys
				$selected = $this->get_selected_keys();

				// add notice
				if ( $selected ) {
					$count = count( $selected );
					/* translators: %s: number of exported items */
					$text = sprintf( _n( 'Exported %s item.', 'Exported %s items.', $count, 'next-custom-fields' ), number_format_i18n( $count ) );
					nextcf_add_admin_notice( $text, 'success' );
				}
			}
		}


		/**
		 * html
		 *
		 * This function will output the metabox HTML
		 *
		 * @date    10/10/17
		 * @since   5.6.3
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function html() {

			// single (generate PHP)
			if ( $this->is_active() ) {
				$this->html_single();

				// archive
			} else {
				$this->html_archive();
			}
		}


		/**
		 * Renders the checkboxes to select items to export.
		 *
		 * @since 5.6.3
		 */
		public function html_field_selection() {
			// Ensure `l10n_var_export` is always false at the point we're outputting the options.
			nextcf_update_setting( 'l10n_var_export', false );
			// Reset the field-groups store which may have been corrupted by export.
			$store = nextcf_get_store( 'field-groups' );
			if ( $store ) {
				$store->reset();
			}

			$choices      = array();
			$selected     = $this->get_selected_keys();
			$field_groups = array_filter(
				nextcf_get_internal_post_type_posts( 'next-fields-group' ),
				'nextcf_internal_post_object_contains_valid_key'
			);

			if ( $field_groups ) {
				foreach ( $field_groups as $field_group ) {
					$choices[ $field_group['key'] ] = esc_html( $field_group['title'] );
				}
			}

			nextcf_render_field_wrap(
				array(
					'label'   => __( 'Select Field Groups', 'next-custom-fields' ),
					'type'    => 'checkbox',
					'name'    => 'keys',
					'prefix'  => false,
					'value'   => $selected,
					'toggle'  => true,
					'choices' => $choices,
				)
			);

			$choices    = array();
			$selected   = $this->get_selected_keys();
			$post_types = array_filter(
				nextcf_get_internal_post_type_posts( 'next-fields-cpt' ),
				'nextcf_internal_post_object_contains_valid_key'
			);

			if ( $post_types ) {
				foreach ( $post_types as $post_type ) {
					$choices[ $post_type['key'] ] = esc_html( $post_type['title'] );
				}

				nextcf_render_field_wrap(
					array(
						'label'   => __( 'Select Post Types', 'next-custom-fields' ),
						'type'    => 'checkbox',
						'name'    => 'post_type_keys',
						'prefix'  => false,
						'value'   => $selected,
						'toggle'  => true,
						'choices' => $choices,
					)
				);
			}

			$choices    = array();
			$selected   = $this->get_selected_keys();
			$taxonomies = array_filter(
				nextcf_get_internal_post_type_posts( 'next-fields-taxonomy' ),
				'nextcf_internal_post_object_contains_valid_key'
			);

			if ( $taxonomies ) {
				foreach ( $taxonomies as $taxonomy ) {
					$choices[ $taxonomy['key'] ] = esc_html( $taxonomy['title'] );
				}

				nextcf_render_field_wrap(
					array(
						'label'   => __( 'Select Taxonomies', 'next-custom-fields' ),
						'type'    => 'checkbox',
						'name'    => 'taxonomy_keys',
						'prefix'  => false,
						'value'   => $selected,
						'toggle'  => true,
						'choices' => $choices,
					)
				);
			}

			$choices       = array();
			$selected      = $this->get_selected_keys();
			$options_pages = array_filter(
				nextcf_get_internal_post_type_posts( 'next-fields-ui-page' ),
				'nextcf_internal_post_object_contains_valid_key'
			);

			if ( $options_pages ) {
				foreach ( $options_pages as $options_page ) {
					$choices[ $options_page['key'] ] = esc_html( $options_page['title'] );
				}

				nextcf_render_field_wrap(
					array(
						'label'   => __( 'Select Options Pages', 'next-custom-fields' ),
						'type'    => 'checkbox',
						'name'    => 'ui_options_page_keys',
						'prefix'  => false,
						'value'   => $selected,
						'toggle'  => true,
						'choices' => $choices,
					)
				);
			}
		}

		/**
		 * Renders the side panel for selecting Next Fields items to export via PHP.
		 *
		 * @since 5.6.3
		 */
		public function html_panel_selection() {
			?>
			<div class="next-custom-fields-panel next-custom-fields-panel-selection">
				<?php $this->html_field_selection(); ?>
			</div>
			<?php
		}


		/**
		 * html_archive
		 *
		 * description
		 *
		 * @date    20/10/17
		 * @since   5.6.3
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function html_archive() {

			?>
		<div class="next-custom-fields-postbox-header">
			<h2 class="next-custom-fields-postbox-title"><?php esc_html_e( 'Export', 'next-custom-fields' ); ?></h2>
			<div class="next-custom-fields-tip"><i tabindex="0" class="next-custom-fields-icon next-custom-fields-icon-help next-custom-fields-js-tooltip" title="<?php esc_attr_e( 'Select the items you would like to export and then select your export method. Export As JSON to export to a .json file which you can then import to another Next Fields installation. Generate PHP to export to PHP code which you can place in your theme.', 'next-custom-fields' ); ?>">?</i></div>
		</div>
		<div class="next-custom-fields-postbox-inner">
			<div class="next-custom-fields-fields">
				<?php $this->html_field_selection(); ?>
			</div>
			<p class="next-custom-fields-submit next-custom-fields-actions-strip">
				<button type="submit" name="action" class="next-custom-fields-btn next-custom-fields-button-primary" value="download"><?php esc_html_e( 'Export As JSON', 'next-custom-fields' ); ?></button>
				<button type="submit" name="action" class="next-custom-fields-btn next-custom-fields-btn-secondary" value="generate"><?php esc_html_e( 'Generate PHP', 'next-custom-fields' ); ?></button>
			</p>
		</div>
			<?php
		}

		/**
		 * Renders the PHP export screen.
		 *
		 * @since 5.6.3
		 */
		public function html_single() {
			?>
			<div class="next-custom-fields-postbox-header">
				<h2 class="next-custom-fields-postbox-title"><?php esc_html_e( 'Export - Generate PHP', 'next-custom-fields' ); ?></h2>
				<i tabindex="0" class="next-custom-fields-icon next-custom-fields-icon-help next-custom-fields-js-tooltip" title="<?php esc_attr_e( "The following code can be used to register a local version of the selected items. Storing field groups, post types, or taxonomies locally can provide many benefits such as faster load times, version control & dynamic fields/settings. Simply copy and paste the following code to your theme's functions.php file or include it within an external file, then deactivate or delete the items from the Next Fields admin.", 'next-custom-fields' ); ?>">?</i>
			</div>
			<div class="next-custom-fields-postbox-columns">
				<div class="next-custom-fields-postbox-main">
					<?php $this->html_generate(); ?>
				</div>
				<div class="next-custom-fields-postbox-side">
					<?php $this->html_panel_selection(); ?>
					<p class="next-custom-fields-submit">
						<button type="submit" name="action" class="next-custom-fields-btn" value="generate"><?php esc_html_e( 'Generate PHP', 'next-custom-fields' ); ?></button>
					</p>
				</div>
			</div>
			<?php
		}

		/**
		 * Generates the HTML for the PHP export functionality.
		 *
		 * @since   5.6.3
		 */
		public function html_generate() {
			// Prevent default translation and fake __() within string.
			nextcf_update_setting( 'l10n_var_export', true );

			$json      = $this->get_selected();
			$to_export = array();

			// Sort by Next Fields post type first so we can wrap them in related functions.
			foreach ( $json as $post ) {
				$post_type = nextcf_determine_internal_post_type( $post['key'] );

				if ( $post_type ) {
					$to_export[ $post_type ][] = $post;
				}
			}

			echo '<textarea id="next-custom-fields-export-textarea" readonly="readonly">';

			foreach ( $to_export as $post_type => $posts ) {
				if ( 'next-fields-group' === $post_type ) {
					echo "add_action( 'nextcf/include_fields', function() {\r\n";
					echo "\tif ( ! function_exists( 'nextcf_add_local_field_group' ) ) {\r\n\t\treturn;\r\n\t}\r\n\r\n";
				} elseif ( 'next-fields-cpt' === $post_type || 'next-fields-taxonomy' === $post_type ) {
					echo "add_action( 'init', function() {\r\n";
				} elseif ( 'next-fields-ui-page' === $post_type ) {
					echo "add_action( 'nextcf/init', function() {\r\n";
				}

				$count = 0;
				foreach ( $posts as $post ) {
					if ( $count !== 0 ) {
						echo "\r\n";
					}

					echo "\t" . nextcf_export_internal_post_type_as_php( $post, $post_type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each export_post_as_php() implementation returns esc_textarea()'d code.
					++$count;
				}

				if ( in_array( $post_type, array( 'next-fields-cpt', 'next-fields-taxonomy', 'next-fields-group', 'next-fields-ui-page' ), true ) ) {
					echo "} );\r\n\r\n";
				}

				if ( 'next-fields-cpt' === $post_type ) {
					echo esc_textarea( nextcf_export_enter_title_here( $posts ) );
				}
			}

			echo '</textarea>';
			?>
			<p class="next-custom-fields-submit">
				<a class="button" id="next-custom-fields-export-copy"><?php esc_html_e( 'Copy to clipboard', 'next-custom-fields' ); ?></a>
			</p>
			<?php ob_start(); ?>
			(function($){
				const $a = $('#next-custom-fields-export-copy');
				const $textarea = $('#next-custom-fields-export-textarea');

				// Remove $a if 'copy' is not supported.
				if( !document.queryCommandSupported('copy') ) {
					return $a.remove();
				}

				$a.on('click', function( e ){
					e.preventDefault();

					$textarea.get(0).select();

					try {
						var copy = document.execCommand('copy');
						if ( ! copy ) {
							return;
						}

						nextcf.newTooltip({
							text: 		"<?php esc_html_e( 'Copied', 'next-custom-fields' ); ?>",
							timeout:	250,
							target: 	$(this),
						});
					} catch (err) {
						// Do nothing.
					}
				});
			})(jQuery);
			<?php wp_print_inline_script_tag( ob_get_clean() ); ?>
			<?php
		}

		/**
		 * Return an array of keys that have been selected in the export tool.
		 *
		 * @since 5.6.3
		 *
		 * @return array|boolean
		 */
		public function get_selected_keys() {
			$key_names = array( 'keys', 'taxonomy_keys', 'post_type_keys', 'ui_options_page_keys' );
			$all_keys  = array();

			foreach ( $key_names as $key_name ) {
				if ( $keys = nextcf_maybe_get_POST( $key_name ) ) {
					$all_keys = array_merge( $all_keys, (array) $keys );
				} elseif ( $keys = nextcf_maybe_get_GET( $key_name ) ) {
					$keys     = str_replace( ' ', '+', $keys );
					$keys     = explode( '+', $keys );
					$all_keys = array_merge( $all_keys, (array) $keys );
				}
			}

			if ( ! empty( $all_keys ) ) {
				return $all_keys;
			}

			return false;
		}

		/**
		 * Returns the JSON data for given $_POST args.
		 *
		 * @since 5.6.3
		 *
		 * @return array|boolean
		 */
		public function get_selected() {
			$selected = $this->get_selected_keys();
			$json     = array();

			if ( ! $selected ) {
				return false;
			}

			foreach ( $selected as $key ) {
				$post_type = nextcf_determine_internal_post_type( $key );
				$post      = nextcf_get_internal_post_type( $key, $post_type );

				if ( empty( $post ) ) {
					continue;
				}

				if ( 'next-fields-group' === $post_type ) {
					$post['fields'] = nextcf_get_field_definitions( $post );
				}

				$post   = nextcf_prepare_internal_post_type_for_export( $post, $post_type );
				$json[] = $post;
			}

			return $json;
		}
	}

	// initialize
	nextcf_register_admin_tool( 'NextCF_Admin_Tool_Export' );
endif; // class_exists check

?>
