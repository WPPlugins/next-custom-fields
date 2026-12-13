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

if ( ! class_exists( 'nextcf_field_icon_picker' ) ) :

	/**
	 * Class nextcf_field_icon_picker.
	 */
	class nextcf_field_icon_picker extends nextcf_field {
		/**
		 * Initialize icon picker field
		 *
		 * @since 6.3
		 *
		 * @return void
		 */
		public function initialize() {
			$this->name          = 'icon_picker';
			$this->label         = __( 'Icon Picker', 'next-custom-fields' );
			$this->public        = true;
			$this->category      = 'advanced';
			$this->description   = __( 'An interactive UI for selecting an icon. Select from Dashicons, the media library, or a standalone URL input.', 'next-custom-fields' );
			$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-icon-picker.png';
			$this->doc_url       = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/icon-picker/', 'docs', 'field-type-selection' );
			$this->defaults      = array(
				'library'       => 'all',
				'tabs'          => array_keys( $this->get_tabs() ),
				'return_format' => 'string',
				'default_value' => array(
					'type'  => null,
					'value' => null,
				),
			);
		}

		/**
		 * Gets the available tabs for the icon picker field.
		 *
		 * @since 6.3
		 *
		 * @return array
		 */
		public function get_tabs() {
			$tabs = array(
				'dashicons' => esc_html__( 'Dashicons', 'next-custom-fields' ),
			);

			if ( current_user_can( 'upload_files' ) ) {
				$tabs['media_library'] = esc_html__( 'Media Library', 'next-custom-fields' );
			}

			$tabs['url'] = esc_html__( 'URL', 'next-custom-fields' );

			/**
			 * Allows filtering the tabs used by the icon picker.
			 *
			 * @since 6.3
			 *
			 * @param array $tabs An associative array of tabs in key => label format.
			 * @return array
			 */
			return apply_filters( 'nextcf/fields/icon_picker/tabs', $tabs );
		}

		/**
		 * Renders an icon list tab (i.e. dashicons, custom icons).
		 *
		 * @since 6.4
		 *
		 * @param string $tab_name The name of the tab being rendered.
		 * @param array  $field    The Icon Picker field being rendered.
		 * @return void
		 */
		public function render_icon_list_tab( $tab_name, $field ) {
			$custom_icons = '';

			if ( 'dashicons' !== $tab_name ) {
				$custom_icons = apply_filters( 'nextcf/fields/icon_picker/' . $tab_name . '/icons', array(), $field );

				// Bail if this is a custom tab and no icons are provided.
				if ( ! is_array( $custom_icons ) || empty( $custom_icons ) ) {
					return;
				}
			}
			?>
			<div class="next-custom-fields-icon-list-search-wrap">
				<?php
				nextcf_text_input(
					array(
						'class'       => 'next-custom-fields-icon-list-search-input',
						'placeholder' => esc_html__( 'Search icons...', 'next-custom-fields' ),
						'type'        => 'search',
					)
				);
				?>
			</div>
			<div
				class="next-custom-fields-icon-list"
				role="radiogroup"
				data-parent-tab="<?php echo esc_attr( $tab_name ); ?>"
				<?php if ( ! empty( $custom_icons ) ) : ?>
					<?php printf( 'data-icons="%s"', esc_attr( wp_json_encode( $custom_icons ) ) ); ?>
				<?php endif; ?>
			></div>
			<div class="next-custom-fields-icon-list-empty">
				<img src="<?php echo esc_url( nextcf_get_url( 'assets/images/face-sad.svg' ) ); ?>" />
				<p class="next-custom-fields-no-results-text">
					<?php
					printf(
						/* translators: %s: The invalid search term */
						esc_html__( "No search results for '%s'", 'next-custom-fields' ),
						'<span class="next-custom-fields-invalid-icon-list-search-term"></span>'
					);
					?>
				</p>
			</div>
			<?php
		}

		/**
		 * Renders icon picker field
		 *
		 * @since 6.3
		 *
		 * @param object $field The Next Fields Field
		 * @return void
		 */
		public function render_field( $field ) {
			$uploader = nextcf_get_setting( 'uploader' );

			// Enqueue uploader scripts
			if ( $uploader === 'wp' ) {
				nextcf_enqueue_uploader();
			}

			$div = array(
				'id'    => $field['id'],
				'class' => $field['class'] . ' next-custom-fields-icon-picker',
			);

			echo '<div ' . nextcf_esc_attrs( $div ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() outputs only valid attribute names and escapes every value (esc_url() for URLs, esc_attr() otherwise).

			nextcf_hidden_input(
				array(
					'name'             => $field['name'] . '[type]',
					'value'            => $field['value']['type'],
					'data-hidden-type' => 'type',
				)
			);
			nextcf_hidden_input(
				array(
					'name'             => $field['name'] . '[value]',
					'value'            => $field['value']['value'],
					'data-hidden-type' => 'value',
				)
			);

			if ( ! is_array( $field['tabs'] ) ) {
				$field['tabs'] = array();
			}

			$tabs  = $this->get_tabs();
			$shown = array_filter(
				$tabs,
				function ( $tab ) use ( $field ) {
					return in_array( $tab, $field['tabs'], true );
				},
				ARRAY_FILTER_USE_KEY
			);

			foreach ( $shown as $name => $label ) {
				if ( count( $shown ) > 1 ) {
					nextcf_render_field_wrap(
						array(
							'type'           => 'tab',
							'label'          => $label,
							'key'            => 'nextcf_icon_picker_tabs',
							'selected'       => $name === $field['value']['type'],
							'unique_tab_key' => $name,
						)
					);
				}

				$wrapper_class = str_replace( '_', '-', $name );
				echo '<div class="next-custom-fields-icon-picker-tabs next-custom-fields-icon-picker-' . esc_attr( $wrapper_class ) . '-tabs" data-tab="' . esc_attr( $name ) . '">';

				switch ( $name ) {
					case 'dashicons':
						$this->render_icon_list_tab( $name, $field );
						break;
					case 'media_library':
						?>
						<div class="next-custom-fields-icon-picker-tab" data-category="<?php echo esc_attr( $name ); ?>">
							<div class="next-custom-fields-icon-picker-media-library">
								<?php
								$button_style = 'display: none;';

								if ( in_array( $field['value']['type'], array( 'media_library', 'dashicons' ), true ) && ! empty( $field['value']['value'] ) ) {
									$button_style = '';
								}
								?>
								<button
									aria-label="<?php esc_attr_e( 'Click to change the icon in the Media Library', 'next-custom-fields' ); ?>"
									class="next-custom-fields-icon-picker-media-library-preview"
									style="<?php echo esc_attr( $button_style ); ?>"
								>
									<div class="next-custom-fields-icon-picker-media-library-preview-img" style="<?php echo esc_attr( 'media_library' !== $field['value']['type'] ? 'display: none;' : '' ); ?>">
										<?php
											$img_url = wp_get_attachment_image_url( $field['value']['value'], 'thumbnail' );
											// If the type is media_library, then we need to show the media library preview.
										?>
											<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php esc_attr_e( 'The currently selected image preview', 'next-custom-fields' ); ?>" />
									</div>
									<div class="next-custom-fields-icon-picker-media-library-preview-dashicon" style="<?php echo esc_attr( 'dashicons' !== $field['value']['type'] ? 'display: none;' : '' ); ?>">
										<div class="dashicons <?php echo esc_attr( $field['value']['value'] ); ?>">
										</div>
									</div>
								</button>
								<button class="next-custom-fields-icon-picker-media-library-button">
									<div class="next-custom-fields-icon-picker-media-library-button-icon dashicons dashicons-admin-media"></div>
									<span><?php esc_html_e( 'Browse Media Library', 'next-custom-fields' ); ?></span>
								</button>
							</div>
						</div>
						<?php
						break;
					case 'url':
						echo '<div class="next-custom-fields-icon-picker-url">';
						nextcf_text_input(
							array(
								'class' => 'next-custom-fields-icon_url',
								'value' => $field['value']['type'] === 'url' ? $field['value']['value'] : '',
							)
						);

						// Helper Text
						?>
						<p class="description"><?php esc_html_e( 'The URL to the icon you\'d like to use, or svg as Data URI', 'next-custom-fields' ); ?></p>
						<?php
						echo '</div>';
						break;
					default:
						do_action( 'nextcf/fields/icon_picker/tab/' . $name, $field );
						$this->render_icon_list_tab( $name, $field );
				}

				echo '</div>';
			}

			echo '</div>';
		}

		/**
		 * Renders field settings for the icon picker field.
		 *
		 * @since 6.3
		 *
		 * @param array $field The icon picker field object.
		 * @return void
		 */
		public function render_field_settings( $field ) {
			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Tabs', 'next-custom-fields' ),
					'instructions' => __( 'Select where content editors can choose the icon from.', 'next-custom-fields' ),
					'type'         => 'checkbox',
					'name'         => 'tabs',
					'choices'      => $this->get_tabs(),
				)
			);

			$return_format_doc = sprintf(
				'<a href="%s" target="_blank">%s</a>',
				nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/icon-picker/', 'docs', 'icon-picker-return-format' ),
				__( 'Learn More', 'next-custom-fields' )
			);

			$return_format_instructions = sprintf(
				/* translators: %s - link to documentation */
				__( 'Specify the return format for the icon. %s', 'next-custom-fields' ),
				$return_format_doc
			);

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Return Format', 'next-custom-fields' ),
					'instructions' => $return_format_instructions,
					'type'         => 'radio',
					'name'         => 'return_format',
					'choices'      => array(
						'string' => __( 'String', 'next-custom-fields' ),
						'array'  => __( 'Array', 'next-custom-fields' ),
					),
					'layout'       => 'horizontal',
				)
			);
		}

		/**
		 * Localizes text for Icon Picker
		 *
		 * @since 6.3
		 *
		 * @return void
		 */
		public function input_admin_enqueue_scripts() {
			nextcf_localize_data(
				array(
					'iconPickerA11yStrings' => array(
						'noResultsForSearchTerm'       => esc_html__( 'No results found for that search term', 'next-custom-fields' ),
						'newResultsFoundForSearchTerm' => esc_html__( 'The available icons matching your search query have been updated in the icon picker below.', 'next-custom-fields' ),
					),
					'iconPickeri10n'        => $this->get_dashicons(),
				)
			);
		}

		/**
		 * Validates the field value before it is saved into the database.
		 *
		 * @since 6.3
		 *
		 * @param  integer $valid The current validation status.
		 * @param  mixed   $value The value of the field.
		 * @param  array   $field The field array holding all the field options.
		 * @param  string  $input The corresponding input name for $_POST value.
		 * @return boolean true If the value is valid, false if not.
		 */
		public function validate_value( $valid, $value, $field, $input ) {
			// If the value is empty and it's not required, return true. You're allowed to save nothing.
			if ( empty( $value ) && empty( $field['required'] ) ) {
				return true;
			}

			// Validate required.
			if ( $field['required'] && ( empty( $value ) || empty( $value['value'] ) ) ) {
				return false;
			}

			// If the value is not an array, return $valid status.
			if ( ! is_array( $value ) ) {
				return $valid;
			}

			// If the value is an array, but the type is not set, fail validation.
			if ( ! isset( $value['type'] ) ) {
				return __( 'Icon picker requires an icon type.', 'next-custom-fields' );
			}

			// If the value is an array, but the value is not set, fail validation.
			if ( ! isset( $value['value'] ) ) {
				return __( 'Icon picker requires a value.', 'next-custom-fields' );
			}

			return true;
		}

		/**
		 * format_value()
		 *
		 * This filter is appied to the $value after it is loaded from the db and before it is returned to the template
		 *
		 * @since 6.3
		 *
		 * @param  mixed   $value   The value which was loaded from the database.
		 * @param  integer $post_id The $post_id from which the value was loaded.
		 * @param  array   $field   The field array holding all the field options.
		 * @return mixed   $value   The modified value.
		 */
		public function format_value( $value, $post_id, $field ) {
			// Handle empty values.
			if ( empty( $value ) ) {
				// Return the default value if there is one.
				if ( isset( $field['default_value'] ) ) {
					return $field['default_value'];
				} else {
					// Otherwise return false.
					return false;
				}
			}

			// If media_library, behave the same as an image field.
			if ( $value['type'] === 'media_library' ) {
				// convert to int
				$value['value'] = intval( $value['value'] );

				// format
				if ( $field['return_format'] === 'string' ) {
					return wp_get_attachment_url( $value['value'] );
				} elseif ( $field['return_format'] === 'array' ) {
					$value['value'] = nextcf_get_attachment( $value['value'] );
					return $value;
				}
			}

			// If the desired return format is a string
			if ( $field['return_format'] === 'string' ) {
				return $value['value'];
			}

			// If nothing specific matched the return format, just return the value.
			return $value;
		}

		/**
		 * get_dashicons()
		 *
		 * This function will return an array of dashicons.
		 *
		 * @since 6.3
		 *
		 * @return  array $dashicons an array of dashicons.
		 */
		public function get_dashicons() {
			$dashicons = array(
				'dashicons-admin-appearance'          => esc_html__( 'Appearance Icon', 'next-custom-fields' ),
				'dashicons-admin-collapse'            => esc_html__( 'Collapse Icon', 'next-custom-fields' ),
				'dashicons-admin-comments'            => esc_html__( 'Comments Icon', 'next-custom-fields' ),
				'dashicons-admin-customizer'          => esc_html__( 'Customizer Icon', 'next-custom-fields' ),
				'dashicons-admin-generic'             => esc_html__( 'Generic Icon', 'next-custom-fields' ),
				'dashicons-admin-home'                => esc_html__( 'Home Icon', 'next-custom-fields' ),
				'dashicons-admin-links'               => esc_html__( 'Links Icon', 'next-custom-fields' ),
				'dashicons-admin-media'               => esc_html__( 'Media Icon', 'next-custom-fields' ),
				'dashicons-admin-multisite'           => esc_html__( 'Multisite Icon', 'next-custom-fields' ),
				'dashicons-admin-network'             => esc_html__( 'Network Icon', 'next-custom-fields' ),
				'dashicons-admin-page'                => esc_html__( 'Page Icon', 'next-custom-fields' ),
				'dashicons-admin-plugins'             => esc_html__( 'Plugins Icon', 'next-custom-fields' ),
				'dashicons-admin-post'                => esc_html__( 'Post Icon', 'next-custom-fields' ),
				'dashicons-admin-settings'            => esc_html__( 'Settings Icon', 'next-custom-fields' ),
				'dashicons-admin-site'                => esc_html__( 'Site Icon', 'next-custom-fields' ),
				'dashicons-admin-site-alt'            => esc_html__( 'Site (alt) Icon', 'next-custom-fields' ),
				'dashicons-admin-site-alt2'           => esc_html__( 'Site (alt2) Icon', 'next-custom-fields' ),
				'dashicons-admin-site-alt3'           => esc_html__( 'Site (alt3) Icon', 'next-custom-fields' ),
				'dashicons-admin-tools'               => esc_html__( 'Tools Icon', 'next-custom-fields' ),
				'dashicons-admin-users'               => esc_html__( 'Users Icon', 'next-custom-fields' ),
				'dashicons-airplane'                  => esc_html__( 'Airplane Icon', 'next-custom-fields' ),
				'dashicons-album'                     => esc_html__( 'Album Icon', 'next-custom-fields' ),
				'dashicons-align-center'              => esc_html__( 'Align Center Icon', 'next-custom-fields' ),
				'dashicons-align-full-width'          => esc_html__( 'Align Full Width Icon', 'next-custom-fields' ),
				'dashicons-align-left'                => esc_html__( 'Align Left Icon', 'next-custom-fields' ),
				'dashicons-align-none'                => esc_html__( 'Align None Icon', 'next-custom-fields' ),
				'dashicons-align-pull-left'           => esc_html__( 'Align Pull Left Icon', 'next-custom-fields' ),
				'dashicons-align-pull-right'          => esc_html__( 'Align Pull Right Icon', 'next-custom-fields' ),
				'dashicons-align-right'               => esc_html__( 'Align Right Icon', 'next-custom-fields' ),
				'dashicons-align-wide'                => esc_html__( 'Align Wide Icon', 'next-custom-fields' ),
				'dashicons-amazon'                    => esc_html__( 'Amazon Icon', 'next-custom-fields' ),
				'dashicons-analytics'                 => esc_html__( 'Analytics Icon', 'next-custom-fields' ),
				'dashicons-archive'                   => esc_html__( 'Archive Icon', 'next-custom-fields' ),
				'dashicons-arrow-down'                => esc_html__( 'Arrow Down Icon', 'next-custom-fields' ),
				'dashicons-arrow-down-alt'            => esc_html__( 'Arrow Down (alt) Icon', 'next-custom-fields' ),
				'dashicons-arrow-down-alt2'           => esc_html__( 'Arrow Down (alt2) Icon', 'next-custom-fields' ),
				'dashicons-arrow-left'                => esc_html__( 'Arrow Left Icon', 'next-custom-fields' ),
				'dashicons-arrow-left-alt'            => esc_html__( 'Arrow Left (alt) Icon', 'next-custom-fields' ),
				'dashicons-arrow-left-alt2'           => esc_html__( 'Arrow Left (alt2) Icon', 'next-custom-fields' ),
				'dashicons-arrow-right'               => esc_html__( 'Arrow Right Icon', 'next-custom-fields' ),
				'dashicons-arrow-right-alt'           => esc_html__( 'Arrow Right (alt) Icon', 'next-custom-fields' ),
				'dashicons-arrow-right-alt2'          => esc_html__( 'Arrow Right (alt2) Icon', 'next-custom-fields' ),
				'dashicons-arrow-up'                  => esc_html__( 'Arrow Up Icon', 'next-custom-fields' ),
				'dashicons-arrow-up-alt'              => esc_html__( 'Arrow Up (alt) Icon', 'next-custom-fields' ),
				'dashicons-arrow-up-alt2'             => esc_html__( 'Arrow Up (alt2) Icon', 'next-custom-fields' ),
				'dashicons-art'                       => esc_html__( 'Art Icon', 'next-custom-fields' ),
				'dashicons-awards'                    => esc_html__( 'Awards Icon', 'next-custom-fields' ),
				'dashicons-backup'                    => esc_html__( 'Backup Icon', 'next-custom-fields' ),
				'dashicons-bank'                      => esc_html__( 'Bank Icon', 'next-custom-fields' ),
				'dashicons-beer'                      => esc_html__( 'Beer Icon', 'next-custom-fields' ),
				'dashicons-bell'                      => esc_html__( 'Bell Icon', 'next-custom-fields' ),
				'dashicons-block-default'             => esc_html__( 'Block Default Icon', 'next-custom-fields' ),
				'dashicons-book'                      => esc_html__( 'Book Icon', 'next-custom-fields' ),
				'dashicons-book-alt'                  => esc_html__( 'Book (alt) Icon', 'next-custom-fields' ),
				'dashicons-buddicons-activity'        => esc_html__( 'Activity Icon', 'next-custom-fields' ),
				'dashicons-buddicons-bbpress-logo'    => esc_html__( 'bbPress Icon', 'next-custom-fields' ),
				'dashicons-buddicons-buddypress-logo' => esc_html__( 'BuddyPress Icon', 'next-custom-fields' ),
				'dashicons-buddicons-community'       => esc_html__( 'Community Icon', 'next-custom-fields' ),
				'dashicons-buddicons-forums'          => esc_html__( 'Forums Icon', 'next-custom-fields' ),
				'dashicons-buddicons-friends'         => esc_html__( 'Friends Icon', 'next-custom-fields' ),
				'dashicons-buddicons-groups'          => esc_html__( 'Groups Icon', 'next-custom-fields' ),
				'dashicons-buddicons-pm'              => esc_html__( 'PM Icon', 'next-custom-fields' ),
				'dashicons-buddicons-replies'         => esc_html__( 'Replies Icon', 'next-custom-fields' ),
				'dashicons-buddicons-topics'          => esc_html__( 'Topics Icon', 'next-custom-fields' ),
				'dashicons-buddicons-tracking'        => esc_html__( 'Tracking Icon', 'next-custom-fields' ),
				'dashicons-building'                  => esc_html__( 'Building Icon', 'next-custom-fields' ),
				'dashicons-businessman'               => esc_html__( 'Businessman Icon', 'next-custom-fields' ),
				'dashicons-businessperson'            => esc_html__( 'Businessperson Icon', 'next-custom-fields' ),
				'dashicons-businesswoman'             => esc_html__( 'Businesswoman Icon', 'next-custom-fields' ),
				'dashicons-button'                    => esc_html__( 'Button Icon', 'next-custom-fields' ),
				'dashicons-calculator'                => esc_html__( 'Calculator Icon', 'next-custom-fields' ),
				'dashicons-calendar'                  => esc_html__( 'Calendar Icon', 'next-custom-fields' ),
				'dashicons-calendar-alt'              => esc_html__( 'Calendar (alt) Icon', 'next-custom-fields' ),
				'dashicons-camera'                    => esc_html__( 'Camera Icon', 'next-custom-fields' ),
				'dashicons-camera-alt'                => esc_html__( 'Camera (alt) Icon', 'next-custom-fields' ),
				'dashicons-car'                       => esc_html__( 'Car Icon', 'next-custom-fields' ),
				'dashicons-carrot'                    => esc_html__( 'Carrot Icon', 'next-custom-fields' ),
				'dashicons-cart'                      => esc_html__( 'Cart Icon', 'next-custom-fields' ),
				'dashicons-category'                  => esc_html__( 'Category Icon', 'next-custom-fields' ),
				'dashicons-chart-area'                => esc_html__( 'Chart Area Icon', 'next-custom-fields' ),
				'dashicons-chart-bar'                 => esc_html__( 'Chart Bar Icon', 'next-custom-fields' ),
				'dashicons-chart-line'                => esc_html__( 'Chart Line Icon', 'next-custom-fields' ),
				'dashicons-chart-pie'                 => esc_html__( 'Chart Pie Icon', 'next-custom-fields' ),
				'dashicons-clipboard'                 => esc_html__( 'Clipboard Icon', 'next-custom-fields' ),
				'dashicons-clock'                     => esc_html__( 'Clock Icon', 'next-custom-fields' ),
				'dashicons-cloud'                     => esc_html__( 'Cloud Icon', 'next-custom-fields' ),
				'dashicons-cloud-saved'               => esc_html__( 'Cloud Saved Icon', 'next-custom-fields' ),
				'dashicons-cloud-upload'              => esc_html__( 'Cloud Upload Icon', 'next-custom-fields' ),
				'dashicons-code-standards'            => esc_html__( 'Code Standards Icon', 'next-custom-fields' ),
				'dashicons-coffee'                    => esc_html__( 'Coffee Icon', 'next-custom-fields' ),
				'dashicons-color-picker'              => esc_html__( 'Color Picker Icon', 'next-custom-fields' ),
				'dashicons-columns'                   => esc_html__( 'Columns Icon', 'next-custom-fields' ),
				'dashicons-controls-back'             => esc_html__( 'Back Icon', 'next-custom-fields' ),
				'dashicons-controls-forward'          => esc_html__( 'Forward Icon', 'next-custom-fields' ),
				'dashicons-controls-pause'            => esc_html__( 'Pause Icon', 'next-custom-fields' ),
				'dashicons-controls-play'             => esc_html__( 'Play Icon', 'next-custom-fields' ),
				'dashicons-controls-repeat'           => esc_html__( 'Repeat Icon', 'next-custom-fields' ),
				'dashicons-controls-skipback'         => esc_html__( 'Skip Back Icon', 'next-custom-fields' ),
				'dashicons-controls-skipforward'      => esc_html__( 'Skip Forward Icon', 'next-custom-fields' ),
				'dashicons-controls-volumeoff'        => esc_html__( 'Volume Off Icon', 'next-custom-fields' ),
				'dashicons-controls-volumeon'         => esc_html__( 'Volume On Icon', 'next-custom-fields' ),
				'dashicons-cover-image'               => esc_html__( 'Cover Image Icon', 'next-custom-fields' ),
				'dashicons-dashboard'                 => esc_html__( 'Dashboard Icon', 'next-custom-fields' ),
				'dashicons-database'                  => esc_html__( 'Database Icon', 'next-custom-fields' ),
				'dashicons-database-add'              => esc_html__( 'Database Add Icon', 'next-custom-fields' ),
				'dashicons-database-export'           => esc_html__( 'Database Export Icon', 'next-custom-fields' ),
				'dashicons-database-import'           => esc_html__( 'Database Import Icon', 'next-custom-fields' ),
				'dashicons-database-remove'           => esc_html__( 'Database Remove Icon', 'next-custom-fields' ),
				'dashicons-database-view'             => esc_html__( 'Database View Icon', 'next-custom-fields' ),
				'dashicons-desktop'                   => esc_html__( 'Desktop Icon', 'next-custom-fields' ),
				'dashicons-dismiss'                   => esc_html__( 'Dismiss Icon', 'next-custom-fields' ),
				'dashicons-download'                  => esc_html__( 'Download Icon', 'next-custom-fields' ),
				'dashicons-drumstick'                 => esc_html__( 'Drumstick Icon', 'next-custom-fields' ),
				'dashicons-edit'                      => esc_html__( 'Edit Icon', 'next-custom-fields' ),
				'dashicons-edit-large'                => esc_html__( 'Edit Large Icon', 'next-custom-fields' ),
				'dashicons-edit-page'                 => esc_html__( 'Edit Page Icon', 'next-custom-fields' ),
				'dashicons-editor-aligncenter'        => esc_html__( 'Align Center Icon', 'next-custom-fields' ),
				'dashicons-editor-alignleft'          => esc_html__( 'Align Left Icon', 'next-custom-fields' ),
				'dashicons-editor-alignright'         => esc_html__( 'Align Right Icon', 'next-custom-fields' ),
				'dashicons-editor-bold'               => esc_html__( 'Bold Icon', 'next-custom-fields' ),
				'dashicons-editor-break'              => esc_html__( 'Break Icon', 'next-custom-fields' ),
				'dashicons-editor-code'               => esc_html__( 'Code Icon', 'next-custom-fields' ),
				'dashicons-editor-contract'           => esc_html__( 'Contract Icon', 'next-custom-fields' ),
				'dashicons-editor-customchar'         => esc_html__( 'Custom Character Icon', 'next-custom-fields' ),
				'dashicons-editor-expand'             => esc_html__( 'Expand Icon', 'next-custom-fields' ),
				'dashicons-editor-help'               => esc_html__( 'Help Icon', 'next-custom-fields' ),
				'dashicons-editor-indent'             => esc_html__( 'Indent Icon', 'next-custom-fields' ),
				'dashicons-editor-insertmore'         => esc_html__( 'Insert More Icon', 'next-custom-fields' ),
				'dashicons-editor-italic'             => esc_html__( 'Italic Icon', 'next-custom-fields' ),
				'dashicons-editor-justify'            => esc_html__( 'Justify Icon', 'next-custom-fields' ),
				'dashicons-editor-kitchensink'        => esc_html__( 'Kitchen Sink Icon', 'next-custom-fields' ),
				'dashicons-editor-ltr'                => esc_html__( 'LTR Icon', 'next-custom-fields' ),
				'dashicons-editor-ol'                 => esc_html__( 'Ordered List Icon', 'next-custom-fields' ),
				'dashicons-editor-ol-rtl'             => esc_html__( 'Ordered List RTL Icon', 'next-custom-fields' ),
				'dashicons-editor-outdent'            => esc_html__( 'Outdent Icon', 'next-custom-fields' ),
				'dashicons-editor-paragraph'          => esc_html__( 'Paragraph Icon', 'next-custom-fields' ),
				'dashicons-editor-paste-text'         => esc_html__( 'Paste Text Icon', 'next-custom-fields' ),
				'dashicons-editor-paste-word'         => esc_html__( 'Paste Word Icon', 'next-custom-fields' ),
				'dashicons-editor-quote'              => esc_html__( 'Quote Icon', 'next-custom-fields' ),
				'dashicons-editor-removeformatting'   => esc_html__( 'Remove Formatting Icon', 'next-custom-fields' ),
				'dashicons-editor-rtl'                => esc_html__( 'RTL Icon', 'next-custom-fields' ),
				'dashicons-editor-spellcheck'         => esc_html__( 'Spellcheck Icon', 'next-custom-fields' ),
				'dashicons-editor-strikethrough'      => esc_html__( 'Strikethrough Icon', 'next-custom-fields' ),
				'dashicons-editor-table'              => esc_html__( 'Table Icon', 'next-custom-fields' ),
				'dashicons-editor-textcolor'          => esc_html__( 'Text Color Icon', 'next-custom-fields' ),
				'dashicons-editor-ul'                 => esc_html__( 'Unordered List Icon', 'next-custom-fields' ),
				'dashicons-editor-underline'          => esc_html__( 'Underline Icon', 'next-custom-fields' ),
				'dashicons-editor-unlink'             => esc_html__( 'Unlink Icon', 'next-custom-fields' ),
				'dashicons-editor-video'              => esc_html__( 'Video Icon', 'next-custom-fields' ),
				'dashicons-ellipsis'                  => esc_html__( 'Ellipsis Icon', 'next-custom-fields' ),
				'dashicons-email'                     => esc_html__( 'Email Icon', 'next-custom-fields' ),
				'dashicons-email-alt'                 => esc_html__( 'Email (alt) Icon', 'next-custom-fields' ),
				'dashicons-email-alt2'                => esc_html__( 'Email (alt2) Icon', 'next-custom-fields' ),
				'dashicons-embed-audio'               => esc_html__( 'Embed Audio Icon', 'next-custom-fields' ),
				'dashicons-embed-generic'             => esc_html__( 'Embed Generic Icon', 'next-custom-fields' ),
				'dashicons-embed-photo'               => esc_html__( 'Embed Photo Icon', 'next-custom-fields' ),
				'dashicons-embed-post'                => esc_html__( 'Embed Post Icon', 'next-custom-fields' ),
				'dashicons-embed-video'               => esc_html__( 'Embed Video Icon', 'next-custom-fields' ),
				'dashicons-excerpt-view'              => esc_html__( 'Excerpt View Icon', 'next-custom-fields' ),
				'dashicons-exit'                      => esc_html__( 'Exit Icon', 'next-custom-fields' ),
				'dashicons-external'                  => esc_html__( 'External Icon', 'next-custom-fields' ),
				'dashicons-facebook'                  => esc_html__( 'Facebook Icon', 'next-custom-fields' ),
				'dashicons-facebook-alt'              => esc_html__( 'Facebook (alt) Icon', 'next-custom-fields' ),
				'dashicons-feedback'                  => esc_html__( 'Feedback Icon', 'next-custom-fields' ),
				'dashicons-filter'                    => esc_html__( 'Filter Icon', 'next-custom-fields' ),
				'dashicons-flag'                      => esc_html__( 'Flag Icon', 'next-custom-fields' ),
				'dashicons-food'                      => esc_html__( 'Food Icon', 'next-custom-fields' ),
				'dashicons-format-aside'              => esc_html__( 'Aside Icon', 'next-custom-fields' ),
				'dashicons-format-audio'              => esc_html__( 'Audio Icon', 'next-custom-fields' ),
				'dashicons-format-chat'               => esc_html__( 'Chat Icon', 'next-custom-fields' ),
				'dashicons-format-gallery'            => esc_html__( 'Gallery Icon', 'next-custom-fields' ),
				'dashicons-format-image'              => esc_html__( 'Image Icon', 'next-custom-fields' ),
				'dashicons-format-quote'              => esc_html__( 'Quote Icon', 'next-custom-fields' ),
				'dashicons-format-status'             => esc_html__( 'Status Icon', 'next-custom-fields' ),
				'dashicons-format-video'              => esc_html__( 'Video Icon', 'next-custom-fields' ),
				'dashicons-forms'                     => esc_html__( 'Forms Icon', 'next-custom-fields' ),
				'dashicons-fullscreen-alt'            => esc_html__( 'Fullscreen (alt) Icon', 'next-custom-fields' ),
				'dashicons-fullscreen-exit-alt'       => esc_html__( 'Fullscreen Exit (alt) Icon', 'next-custom-fields' ),
				'dashicons-games'                     => esc_html__( 'Games Icon', 'next-custom-fields' ),
				'dashicons-google'                    => esc_html__( 'Google Icon', 'next-custom-fields' ),
				'dashicons-grid-view'                 => esc_html__( 'Grid View Icon', 'next-custom-fields' ),
				'dashicons-groups'                    => esc_html__( 'Groups Icon', 'next-custom-fields' ),
				'dashicons-hammer'                    => esc_html__( 'Hammer Icon', 'next-custom-fields' ),
				'dashicons-heading'                   => esc_html__( 'Heading Icon', 'next-custom-fields' ),
				'dashicons-heart'                     => esc_html__( 'Heart Icon', 'next-custom-fields' ),
				'dashicons-hidden'                    => esc_html__( 'Hidden Icon', 'next-custom-fields' ),
				'dashicons-hourglass'                 => esc_html__( 'Hourglass Icon', 'next-custom-fields' ),
				'dashicons-html'                      => esc_html__( 'HTML Icon', 'next-custom-fields' ),
				'dashicons-id'                        => esc_html__( 'ID Icon', 'next-custom-fields' ),
				'dashicons-id-alt'                    => esc_html__( 'ID (alt) Icon', 'next-custom-fields' ),
				'dashicons-image-crop'                => esc_html__( 'Crop Icon', 'next-custom-fields' ),
				'dashicons-image-filter'              => esc_html__( 'Filter Icon', 'next-custom-fields' ),
				'dashicons-image-flip-horizontal'     => esc_html__( 'Flip Horizontal Icon', 'next-custom-fields' ),
				'dashicons-image-flip-vertical'       => esc_html__( 'Flip Vertical Icon', 'next-custom-fields' ),
				'dashicons-image-rotate'              => esc_html__( 'Rotate Icon', 'next-custom-fields' ),
				'dashicons-image-rotate-left'         => esc_html__( 'Rotate Left Icon', 'next-custom-fields' ),
				'dashicons-image-rotate-right'        => esc_html__( 'Rotate Right Icon', 'next-custom-fields' ),
				'dashicons-images-alt'                => esc_html__( 'Images (alt) Icon', 'next-custom-fields' ),
				'dashicons-images-alt2'               => esc_html__( 'Images (alt2) Icon', 'next-custom-fields' ),
				'dashicons-index-card'                => esc_html__( 'Index Card Icon', 'next-custom-fields' ),
				'dashicons-info'                      => esc_html__( 'Info Icon', 'next-custom-fields' ),
				'dashicons-info-outline'              => esc_html__( 'Info Outline Icon', 'next-custom-fields' ),
				'dashicons-insert'                    => esc_html__( 'Insert Icon', 'next-custom-fields' ),
				'dashicons-insert-after'              => esc_html__( 'Insert After Icon', 'next-custom-fields' ),
				'dashicons-insert-before'             => esc_html__( 'Insert Before Icon', 'next-custom-fields' ),
				'dashicons-instagram'                 => esc_html__( 'Instagram Icon', 'next-custom-fields' ),
				'dashicons-laptop'                    => esc_html__( 'Laptop Icon', 'next-custom-fields' ),
				'dashicons-layout'                    => esc_html__( 'Layout Icon', 'next-custom-fields' ),
				'dashicons-leftright'                 => esc_html__( 'Left Right Icon', 'next-custom-fields' ),
				'dashicons-lightbulb'                 => esc_html__( 'Lightbulb Icon', 'next-custom-fields' ),
				'dashicons-linkedin'                  => esc_html__( 'LinkedIn Icon', 'next-custom-fields' ),
				'dashicons-list-view'                 => esc_html__( 'List View Icon', 'next-custom-fields' ),
				'dashicons-location'                  => esc_html__( 'Location Icon', 'next-custom-fields' ),
				'dashicons-location-alt'              => esc_html__( 'Location (alt) Icon', 'next-custom-fields' ),
				'dashicons-lock'                      => esc_html__( 'Lock Icon', 'next-custom-fields' ),
				'dashicons-marker'                    => esc_html__( 'Marker Icon', 'next-custom-fields' ),
				'dashicons-media-archive'             => esc_html__( 'Archive Icon', 'next-custom-fields' ),
				'dashicons-media-audio'               => esc_html__( 'Audio Icon', 'next-custom-fields' ),
				'dashicons-media-code'                => esc_html__( 'Code Icon', 'next-custom-fields' ),
				'dashicons-media-default'             => esc_html__( 'Default Icon', 'next-custom-fields' ),
				'dashicons-media-document'            => esc_html__( 'Document Icon', 'next-custom-fields' ),
				'dashicons-media-interactive'         => esc_html__( 'Interactive Icon', 'next-custom-fields' ),
				'dashicons-media-spreadsheet'         => esc_html__( 'Spreadsheet Icon', 'next-custom-fields' ),
				'dashicons-media-text'                => esc_html__( 'Text Icon', 'next-custom-fields' ),
				'dashicons-media-video'               => esc_html__( 'Video Icon', 'next-custom-fields' ),
				'dashicons-megaphone'                 => esc_html__( 'Megaphone Icon', 'next-custom-fields' ),
				'dashicons-menu'                      => esc_html__( 'Menu Icon', 'next-custom-fields' ),
				'dashicons-menu-alt'                  => esc_html__( 'Menu (alt) Icon', 'next-custom-fields' ),
				'dashicons-menu-alt2'                 => esc_html__( 'Menu (alt2) Icon', 'next-custom-fields' ),
				'dashicons-menu-alt3'                 => esc_html__( 'Menu (alt3) Icon', 'next-custom-fields' ),
				'dashicons-microphone'                => esc_html__( 'Microphone Icon', 'next-custom-fields' ),
				'dashicons-migrate'                   => esc_html__( 'Migrate Icon', 'next-custom-fields' ),
				'dashicons-minus'                     => esc_html__( 'Minus Icon', 'next-custom-fields' ),
				'dashicons-money'                     => esc_html__( 'Money Icon', 'next-custom-fields' ),
				'dashicons-money-alt'                 => esc_html__( 'Money (alt) Icon', 'next-custom-fields' ),
				'dashicons-move'                      => esc_html__( 'Move Icon', 'next-custom-fields' ),
				'dashicons-nametag'                   => esc_html__( 'Nametag Icon', 'next-custom-fields' ),
				'dashicons-networking'                => esc_html__( 'Networking Icon', 'next-custom-fields' ),
				'dashicons-no'                        => esc_html__( 'No Icon', 'next-custom-fields' ),
				'dashicons-no-alt'                    => esc_html__( 'No (alt) Icon', 'next-custom-fields' ),
				'dashicons-open-folder'               => esc_html__( 'Open Folder Icon', 'next-custom-fields' ),
				'dashicons-palmtree'                  => esc_html__( 'Palm Tree Icon', 'next-custom-fields' ),
				'dashicons-paperclip'                 => esc_html__( 'Paperclip Icon', 'next-custom-fields' ),
				'dashicons-pdf'                       => esc_html__( 'PDF Icon', 'next-custom-fields' ),
				'dashicons-performance'               => esc_html__( 'Performance Icon', 'next-custom-fields' ),
				'dashicons-pets'                      => esc_html__( 'Pets Icon', 'next-custom-fields' ),
				'dashicons-phone'                     => esc_html__( 'Phone Icon', 'next-custom-fields' ),
				'dashicons-pinterest'                 => esc_html__( 'Pinterest Icon', 'next-custom-fields' ),
				'dashicons-playlist-audio'            => esc_html__( 'Playlist Audio Icon', 'next-custom-fields' ),
				'dashicons-playlist-video'            => esc_html__( 'Playlist Video Icon', 'next-custom-fields' ),
				'dashicons-plugins-checked'           => esc_html__( 'Plugins Checked Icon', 'next-custom-fields' ),
				'dashicons-plus'                      => esc_html__( 'Plus Icon', 'next-custom-fields' ),
				'dashicons-plus-alt'                  => esc_html__( 'Plus (alt) Icon', 'next-custom-fields' ),
				'dashicons-plus-alt2'                 => esc_html__( 'Plus (alt2) Icon', 'next-custom-fields' ),
				'dashicons-podio'                     => esc_html__( 'Podio Icon', 'next-custom-fields' ),
				'dashicons-portfolio'                 => esc_html__( 'Portfolio Icon', 'next-custom-fields' ),
				'dashicons-post-status'               => esc_html__( 'Post Status Icon', 'next-custom-fields' ),
				'dashicons-pressthis'                 => esc_html__( 'Pressthis Icon', 'next-custom-fields' ),
				'dashicons-printer'                   => esc_html__( 'Printer Icon', 'next-custom-fields' ),
				'dashicons-privacy'                   => esc_html__( 'Privacy Icon', 'next-custom-fields' ),
				'dashicons-products'                  => esc_html__( 'Products Icon', 'next-custom-fields' ),
				'dashicons-randomize'                 => esc_html__( 'Randomize Icon', 'next-custom-fields' ),
				'dashicons-reddit'                    => esc_html__( 'Reddit Icon', 'next-custom-fields' ),
				'dashicons-redo'                      => esc_html__( 'Redo Icon', 'next-custom-fields' ),
				'dashicons-remove'                    => esc_html__( 'Remove Icon', 'next-custom-fields' ),
				'dashicons-rest-api'                  => esc_html__( 'REST API Icon', 'next-custom-fields' ),
				'dashicons-rss'                       => esc_html__( 'RSS Icon', 'next-custom-fields' ),
				'dashicons-saved'                     => esc_html__( 'Saved Icon', 'next-custom-fields' ),
				'dashicons-schedule'                  => esc_html__( 'Schedule Icon', 'next-custom-fields' ),
				'dashicons-screenoptions'             => esc_html__( 'Screen Options Icon', 'next-custom-fields' ),
				'dashicons-search'                    => esc_html__( 'Search Icon', 'next-custom-fields' ),
				'dashicons-share'                     => esc_html__( 'Share Icon', 'next-custom-fields' ),
				'dashicons-share-alt'                 => esc_html__( 'Share (alt) Icon', 'next-custom-fields' ),
				'dashicons-share-alt2'                => esc_html__( 'Share (alt2) Icon', 'next-custom-fields' ),
				'dashicons-shield'                    => esc_html__( 'Shield Icon', 'next-custom-fields' ),
				'dashicons-shield-alt'                => esc_html__( 'Shield (alt) Icon', 'next-custom-fields' ),
				'dashicons-shortcode'                 => esc_html__( 'Shortcode Icon', 'next-custom-fields' ),
				'dashicons-slides'                    => esc_html__( 'Slides Icon', 'next-custom-fields' ),
				'dashicons-smartphone'                => esc_html__( 'Smartphone Icon', 'next-custom-fields' ),
				'dashicons-smiley'                    => esc_html__( 'Smiley Icon', 'next-custom-fields' ),
				'dashicons-sort'                      => esc_html__( 'Sort Icon', 'next-custom-fields' ),
				'dashicons-sos'                       => esc_html__( 'Sos Icon', 'next-custom-fields' ),
				'dashicons-spotify'                   => esc_html__( 'Spotify Icon', 'next-custom-fields' ),
				'dashicons-star-empty'                => esc_html__( 'Star Empty Icon', 'next-custom-fields' ),
				'dashicons-star-filled'               => esc_html__( 'Star Filled Icon', 'next-custom-fields' ),
				'dashicons-star-half'                 => esc_html__( 'Star Half Icon', 'next-custom-fields' ),
				'dashicons-sticky'                    => esc_html__( 'Sticky Icon', 'next-custom-fields' ),
				'dashicons-store'                     => esc_html__( 'Store Icon', 'next-custom-fields' ),
				'dashicons-superhero'                 => esc_html__( 'Superhero Icon', 'next-custom-fields' ),
				'dashicons-superhero-alt'             => esc_html__( 'Superhero (alt) Icon', 'next-custom-fields' ),
				'dashicons-table-col-after'           => esc_html__( 'Table Col After Icon', 'next-custom-fields' ),
				'dashicons-table-col-before'          => esc_html__( 'Table Col Before Icon', 'next-custom-fields' ),
				'dashicons-table-col-delete'          => esc_html__( 'Table Col Delete Icon', 'next-custom-fields' ),
				'dashicons-table-row-after'           => esc_html__( 'Table Row After Icon', 'next-custom-fields' ),
				'dashicons-table-row-before'          => esc_html__( 'Table Row Before Icon', 'next-custom-fields' ),
				'dashicons-table-row-delete'          => esc_html__( 'Table Row Delete Icon', 'next-custom-fields' ),
				'dashicons-tablet'                    => esc_html__( 'Tablet Icon', 'next-custom-fields' ),
				'dashicons-tag'                       => esc_html__( 'Tag Icon', 'next-custom-fields' ),
				'dashicons-tagcloud'                  => esc_html__( 'Tagcloud Icon', 'next-custom-fields' ),
				'dashicons-testimonial'               => esc_html__( 'Testimonial Icon', 'next-custom-fields' ),
				'dashicons-text'                      => esc_html__( 'Text Icon', 'next-custom-fields' ),
				'dashicons-text-page'                 => esc_html__( 'Text Page Icon', 'next-custom-fields' ),
				'dashicons-thumbs-down'               => esc_html__( 'Thumbs Down Icon', 'next-custom-fields' ),
				'dashicons-thumbs-up'                 => esc_html__( 'Thumbs Up Icon', 'next-custom-fields' ),
				'dashicons-tickets'                   => esc_html__( 'Tickets Icon', 'next-custom-fields' ),
				'dashicons-tickets-alt'               => esc_html__( 'Tickets (alt) Icon', 'next-custom-fields' ),
				'dashicons-tide'                      => esc_html__( 'Tide Icon', 'next-custom-fields' ),
				'dashicons-translation'               => esc_html__( 'Translation Icon', 'next-custom-fields' ),
				'dashicons-trash'                     => esc_html__( 'Trash Icon', 'next-custom-fields' ),
				'dashicons-twitch'                    => esc_html__( 'Twitch Icon', 'next-custom-fields' ),
				'dashicons-twitter'                   => esc_html__( 'Twitter Icon', 'next-custom-fields' ),
				'dashicons-twitter-alt'               => esc_html__( 'Twitter (alt) Icon', 'next-custom-fields' ),
				'dashicons-undo'                      => esc_html__( 'Undo Icon', 'next-custom-fields' ),
				'dashicons-universal-access'          => esc_html__( 'Universal Access Icon', 'next-custom-fields' ),
				'dashicons-universal-access-alt'      => esc_html__( 'Universal Access (alt) Icon', 'next-custom-fields' ),
				'dashicons-unlock'                    => esc_html__( 'Unlock Icon', 'next-custom-fields' ),
				'dashicons-update'                    => esc_html__( 'Update Icon', 'next-custom-fields' ),
				'dashicons-update-alt'                => esc_html__( 'Update (alt) Icon', 'next-custom-fields' ),
				'dashicons-upload'                    => esc_html__( 'Upload Icon', 'next-custom-fields' ),
				'dashicons-vault'                     => esc_html__( 'Vault Icon', 'next-custom-fields' ),
				'dashicons-video-alt'                 => esc_html__( 'Video (alt) Icon', 'next-custom-fields' ),
				'dashicons-video-alt2'                => esc_html__( 'Video (alt2) Icon', 'next-custom-fields' ),
				'dashicons-video-alt3'                => esc_html__( 'Video (alt3) Icon', 'next-custom-fields' ),
				'dashicons-visibility'                => esc_html__( 'Visibility Icon', 'next-custom-fields' ),
				'dashicons-warning'                   => esc_html__( 'Warning Icon', 'next-custom-fields' ),
				'dashicons-welcome-add-page'          => esc_html__( 'Add Page Icon', 'next-custom-fields' ),
				'dashicons-welcome-comments'          => esc_html__( 'Comments Icon', 'next-custom-fields' ),
				'dashicons-welcome-learn-more'        => esc_html__( 'Learn More Icon', 'next-custom-fields' ),
				'dashicons-welcome-view-site'         => esc_html__( 'View Site Icon', 'next-custom-fields' ),
				'dashicons-welcome-widgets-menus'     => esc_html__( 'Widgets Menus Icon', 'next-custom-fields' ),
				'dashicons-welcome-write-blog'        => esc_html__( 'Write Blog Icon', 'next-custom-fields' ),
				'dashicons-whatsapp'                  => esc_html__( 'WhatsApp Icon', 'next-custom-fields' ),
				'dashicons-wordpress'                 => esc_html__( 'WordPress Icon', 'next-custom-fields' ),
				'dashicons-wordpress-alt'             => esc_html__( 'WordPress (alt) Icon', 'next-custom-fields' ),
				'dashicons-xing'                      => esc_html__( 'Xing Icon', 'next-custom-fields' ),
				'dashicons-yes'                       => esc_html__( 'Yes Icon', 'next-custom-fields' ),
				'dashicons-yes-alt'                   => esc_html__( 'Yes (alt) Icon', 'next-custom-fields' ),
				'dashicons-youtube'                   => esc_html__( 'YouTube Icon', 'next-custom-fields' ),
			);

			return apply_filters( 'nextcf/fields/icon_picker/dashicons', $dashicons );
		}

		/**
		 * Returns the schema used by the REST API.
		 *
		 * @since 6.3
		 *
		 * @param array $field The main field array.
		 * @return array
		 */
		public function get_rest_schema( array $field ): array {
			return array(
				'type'       => array( 'object', 'null' ),
				'required'   => ! empty( $field['required'] ),
				'properties' => array(
					'type'  => array(
						'description' => esc_html__( 'The type of icon to save.', 'next-custom-fields' ),
						'type'        => array( 'string' ),
						'required'    => true,
						'enum'        => array_keys( $this->get_tabs() ),
					),
					'value' => array(
						'description' => esc_html__( 'The value of icon to save.', 'next-custom-fields' ),
						'type'        => array( 'string', 'int' ),
						'required'    => true,
					),
				),
			);
		}

		/**
		 * Validates a value sent via the REST API.
		 *
		 * @since 6.3
		 *
		 * @param boolean    $valid The current validity boolean.
		 * @param array|null $value The value of the field.
		 * @param array      $field The main field array.
		 * @return boolean|WP_Error
		 */
		public function validate_rest_value( $valid, $value, $field ) {
			if ( is_null( $value ) ) {
				if ( ! empty( $field['required'] ) ) {
					return new WP_Error(
						'rest_property_required',
						/* translators: %s - field name */
						sprintf( __( '%s is a required property of nextcf.', 'next-custom-fields' ), $field['name'] )
					);
				} else {
					return $valid;
				}
			}

			if ( ! empty( $value['type'] ) && 'media_library' === $value['type'] ) {
				$param = sprintf( '%s[%s][value]', $field['prefix'], $field['name'] );
				$data  = array(
					'param' => $param,
					'value' => (int) $value['value'],
				);

				if ( ! is_int( $value['value'] ) || 'attachment' !== get_post_type( $value['value'] ) ) {
					/* translators: %s - field/param name */
					$error = sprintf( __( '%s requires a valid attachment ID when type is set to media_library.', 'next-custom-fields' ), $param );
					return new WP_Error( 'rest_invalid_param', $error, $data );
				}
			}

			return $valid;
		}
	}

	nextcf_register_field_type( 'nextcf_field_icon_picker' );
endif;
