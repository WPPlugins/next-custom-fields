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

if ( ! class_exists( 'NextCF_Admin_Tool_Import' ) ) :

	class NextCF_Admin_Tool_Import extends NextCF_Admin_Tool {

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
			$this->name  = 'import';
			$this->title = __( 'Import Field Groups', 'next-custom-fields' );
			$this->icon  = 'dashicons-upload';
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

			?>
		<div class="next-custom-fields-postbox-header">
			<h2 class="next-custom-fields-postbox-title"><?php esc_html_e( 'Import', 'next-custom-fields' ); ?></h2>
			<div class="next-custom-fields-tip"><i tabindex="0" class="next-custom-fields-icon next-custom-fields-icon-help next-custom-fields-js-tooltip" title="<?php esc_attr_e( 'Choose a Next Fields JSON file to import. Use only files from trusted sources, then click Import.', 'next-custom-fields' ); ?>">?</i></div>
		</div>
		<div class="next-custom-fields-postbox-inner">
			<div class="next-custom-fields-fields">
				<?php

				nextcf_render_field_wrap(
					array(
						'label'        => __( 'Select JSON File', 'next-custom-fields' ),
						'type'         => 'file',
						'name'         => 'nextcf_import_file',
						'value'        => false,
						'uploader'     => 'basic',
						'mime_types'   => 'application/json,application/x-json,application/x-javascript,text/javascript,text/x-javascript,text/json',
						'instructions' => __( 'Import JSON containing field groups, post types, or taxonomies (trusted sources only)', 'next-custom-fields' ),
					)
				);

				?>
			</div>
			<p class="next-custom-fields-submit">
				<button type="submit" class="next-custom-fields-btn" name="import_type" value="json">
					<?php esc_html_e( 'Import JSON', 'next-custom-fields' ); ?>
				</button>
			</p>

			<?php
			if ( is_plugin_active( 'custom-post-type-ui/custom-post-type-ui.php' ) && nextcf_get_setting( 'enable_post_types' ) ) {
				$cptui_post_types  = get_option( 'cptui_post_types' );
				$cptui_taxonomies  = get_option( 'cptui_taxonomies' );
				$choices           = array();
				$overwrite_warning = false;

				if ( $cptui_post_types ) {
					$choices['post_types'] = __( 'Post Types', 'next-custom-fields' );
					$existing_post_types   = nextcf_get_nextcf_post_types();

					foreach ( $existing_post_types as $existing_post_type ) {
						if ( isset( $cptui_post_types[ $existing_post_type['post_type'] ] ) ) {
							$overwrite_warning = true;
						}
					}
				}

				if ( $cptui_taxonomies ) {
					$choices['taxonomies'] = __( 'Taxonomies', 'next-custom-fields' );

					if ( ! $overwrite_warning ) {
						$existing_taxonomies = nextcf_get_nextcf_taxonomies();
						foreach ( $existing_taxonomies as $existing_taxonomy ) {
							if ( isset( $cptui_taxonomies[ $existing_taxonomy['taxonomy'] ] ) ) {
								$overwrite_warning = true;
							}
						}
					}
				}

				if ( ! empty( $choices ) ) :
					?>
					<div class="next-custom-fields-fields import-cptui">
						<?php
						nextcf_render_field_wrap(
							array(
								'label'   => __( 'Import from Custom Post Type UI', 'next-custom-fields' ),
								'type'    => 'checkbox',
								'name'    => 'nextcf_import_cptui',
								'choices' => $choices,
								'toggle'  => true,
							)
						);
						?>
					</div>
					<?php
					if ( $overwrite_warning ) {
						echo '<p class="next-custom-fields-inline-notice notice notice-info">' . esc_html__( 'Importing a Post Type or Taxonomy with the same key as one that already exists will overwrite the settings for the existing Post Type or Taxonomy with those of the import.', 'next-custom-fields' ) . '</p>';
					}
					?>
					<p class="next-custom-fields-submit">
						<button type="submit" class="next-custom-fields-btn" name="import_type" value="cptui">
							<?php esc_html_e( 'Import from Custom Post Type UI', 'next-custom-fields' ); ?>
						</button>
					</p>
					<?php
				endif;
			}
			?>
		</div>
			<?php
		}

		/**
		 * Imports the selected Next Fields posts and returns an admin notice on completion.
		 *
		 * @since 5.6.3
		 *
		 * @return NextCF_Admin_Notice
		 */
		public function submit() {
			//phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce verified before this function is called.
			if ( 'cptui' === nextcf_request_arg( 'import_type', '' ) && ! empty( $_POST['nextcf_import_cptui'] ) ) {
				$import = nextcf_sanitize_request_args( $_POST['nextcf_import_cptui'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by nextcf_sanitize_request_args(); values are slashed like the data the import saves.
				return $this->import_cpt_ui( $import );
			}

			// Check file size.
			if ( empty( $_FILES['nextcf_import_file']['size'] ) ) {
				return nextcf_add_admin_notice( __( 'No file selected', 'next-custom-fields' ), 'warning' );
			}

			$file = nextcf_sanitize_files_array( $_FILES['nextcf_import_file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nextcf_sanitize_files_array() sanitizes each key of the upload array.

			// Check errors.
			if ( $file['error'] ) {
				return nextcf_add_admin_notice( __( 'Error uploading file. Please try again', 'next-custom-fields' ), 'warning' );
			}

			// Check file type.
			if ( pathinfo( $file['name'], PATHINFO_EXTENSION ) !== 'json' ) {
				return nextcf_add_admin_notice( __( 'Incorrect file type', 'next-custom-fields' ), 'warning' );
			}

			// Only read the file PHP received with this request.
			if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
				return nextcf_add_admin_notice( __( 'No file selected', 'next-custom-fields' ), 'warning' );
			}

			// Read JSON.
			$json = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local uploaded temp file, checked with is_uploaded_file().

			$json = json_decode( $json, true );

			// Check if empty.
			if ( ! $json || ! is_array( $json ) ) {
				return nextcf_add_admin_notice( __( 'Import file empty', 'next-custom-fields' ), 'warning' );
			}

			// Ensure $json is an array of posts.
			if ( isset( $json['key'] ) ) {
				$json = array( $json );
			}

			// Remember imported post ids.
			$ids = array();

			// Loop over json.
			foreach ( $json as $to_import ) {
				// Skip malformed entries; sanitize the rest (keys and strings, recursively).
				if ( ! is_array( $to_import ) || empty( $to_import['key'] ) ) {
					continue;
				}
				$to_import = nextcf_sanitize_request_args( $to_import );

				// Search database for existing post.
				$post_type = nextcf_determine_internal_post_type( $to_import['key'] );
				$post      = nextcf_get_internal_post_type_post( $to_import['key'], $post_type );

				if ( $post ) {
					$to_import['ID'] = $post->ID;
				}

				// Import the post.
				$to_import = nextcf_import_internal_post_type( $to_import, $post_type );

				// Append message.
				$ids[] = $to_import['ID'];
			}

			// Count number of imported posts.
			$total = count( $ids );

			// Generate text.
			/* translators: %s: number of imported items */
			$text = sprintf( _n( 'Imported %s item', 'Imported %s items', $total, 'next-custom-fields' ), number_format_i18n( $total ) );

			// Add links to text.
			$links = array();
			foreach ( $ids as $id ) {
				$links[] = '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
			}
			$text .= ' ' . implode( ', ', $links );

			// Add notice.
			return nextcf_add_admin_notice( $text, 'success' );
			//phpcs:enable WordPress.Security.NonceVerification.Missing
		}

		/**
		 * Handles the import of CPTUI post types and taxonomies.
		 *
		 * @since 6.1
		 *
		 * @param array $import_args What to import.
		 * @return NextCF_Admin_Notice
		 */
		public function import_cpt_ui( $import_args ) {
			if ( ! is_array( $import_args ) ) {
				return nextcf_add_admin_notice( __( 'Nothing from Custom Post Type UI plugin selected for import.', 'next-custom-fields' ), 'warning' );
			}

			$imported = array();

			// Import any post types.
			if ( in_array( 'post_types', $import_args, true ) ) {
				$cptui_post_types = get_option( 'cptui_post_types' );
				$instance         = nextcf_get_internal_post_type_instance( 'next-fields-cpt' );

				if ( ! is_array( $cptui_post_types ) || ! $instance ) {
					return nextcf_add_admin_notice( __( 'Failed to import post types.', 'next-custom-fields' ), 'warning' );
				}

				foreach ( $cptui_post_types as $post_type ) {
					$result = $instance->import_cptui_post_type( $post_type );

					if ( is_array( $result ) && isset( $result['ID'] ) ) {
						$imported[] = (int) $result['ID'];
					}
				}
			}

			// Import any taxonomies.
			if ( in_array( 'taxonomies', $import_args, true ) ) {
				$cptui_taxonomies = get_option( 'cptui_taxonomies' );
				$instance         = nextcf_get_internal_post_type_instance( 'next-fields-taxonomy' );

				if ( ! is_array( $cptui_taxonomies ) || ! $instance ) {
					return nextcf_add_admin_notice( __( 'Failed to import taxonomies.', 'next-custom-fields' ), 'warning' );
				}

				foreach ( $cptui_taxonomies as $taxonomy ) {
					$result = $instance->import_cptui_taxonomy( $taxonomy );

					if ( is_array( $result ) && isset( $result['ID'] ) ) {
						$imported[] = (int) $result['ID'];
					}
				}
			}

			if ( ! empty( $imported ) ) {
				// Generate text.
				$total = count( $imported );
				/* translators: %d - number of items imported from CPTUI */
				$text = sprintf( _n( 'Imported %d item from Custom Post Type UI -', 'Imported %d items from Custom Post Type UI -', $total, 'next-custom-fields' ), $total );

				// Add links to text.
				$links = array();
				foreach ( $imported as $id ) {
					$links[] = '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
				}

				$text .= ' ' . implode( ', ', $links );
				$text .= __( '. The Custom Post Type UI plugin can be deactivated.', 'next-custom-fields' );

				return nextcf_add_admin_notice( $text, 'success' );
			}

			return nextcf_add_admin_notice( __( 'Nothing to import', 'next-custom-fields' ), 'warning' );
		}
	}

	// Initialize.
	nextcf_register_admin_tool( 'NextCF_Admin_Tool_Import' );
endif; // class_exists check.

?>
