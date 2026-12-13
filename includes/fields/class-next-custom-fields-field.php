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

if ( ! class_exists( 'nextcf_field' ) ) :
	class nextcf_field {

		// field information properties.
		public $name          = '';
		public $label         = '';
		public $category      = 'basic';
		public $description   = '';
		public $doc_url       = false;
		public $tutorial_url  = false;
		public $preview_image = false;
		public $pro           = false;
		public $defaults      = array();
		public $l10n          = array();
		public $public        = true;
		public $show_in_rest  = true;
		public $supports      = array(
			'escaping_html' => false, // Set true when a field handles its own HTML escaping in format_value
			'required'      => true,
		);

		// Additional properties used by field types
		public $default_values = array();
		public $have_rows      = '';
		public $width          = '';
		public $height         = '';

		/**
		 * Initializes the `nextcf_field` class. To initialize a field type that is
		 * extending this class, use the `initialize()` method in the child class instead.
		 *
		 * @since 5.0.0
		 */
		public function __construct() {
			// Initialize the field type.
			$this->initialize();

			// Register info about the field type.
			nextcf_register_field_type_info(
				array(
					'label'         => $this->label,
					'name'          => $this->name,
					'category'      => $this->category,
					'description'   => $this->description,
					'doc_url'       => $this->doc_url,
					'tutorial_url'  => $this->tutorial_url,
					'preview_image' => $this->preview_image,
					'pro'           => $this->pro,
					'public'        => $this->public,
				)
			);

			// value
			$this->add_field_filter( 'nextcf/load_value', array( $this, 'load_value' ), 10, 3 );
			$this->add_field_filter( 'nextcf/update_value', array( $this, 'update_value' ), 10, 3 );
			$this->add_field_filter( 'nextcf/format_value', array( $this, 'format_value' ), 10, 4 );
			$this->add_field_filter( 'nextcf/validate_value', array( $this, 'validate_value' ), 10, 4 );
			$this->add_field_action( 'nextcf/delete_value', array( $this, 'delete_value' ), 10, 3 );

			// field
			$this->add_field_filter( 'nextcf/validate_rest_value', array( $this, 'validate_rest_value' ), 10, 3 );
			$this->add_field_filter( 'nextcf/validate_field', array( $this, 'validate_field' ), 10, 1 );
			$this->add_field_filter( 'nextcf/load_field', array( $this, 'load_field' ), 10, 1 );
			$this->add_field_filter( 'nextcf/update_field', array( $this, 'update_field' ), 10, 1 );
			$this->add_field_filter( 'nextcf/duplicate_field', array( $this, 'duplicate_field' ), 10, 1 );
			$this->add_field_action( 'nextcf/delete_field', array( $this, 'delete_field' ), 10, 1 );
			$this->add_field_action( 'nextcf/render_field', array( $this, 'render_field' ), 9, 1 );
			$this->add_field_action( 'nextcf/render_field_settings', array( $this, 'render_field_settings' ), 9, 1 );
			$this->add_field_filter( 'nextcf/prepare_field', array( $this, 'prepare_field' ), 10, 1 );
			$this->add_field_filter( 'nextcf/translate_field', array( $this, 'translate_field' ), 10, 1 );

			// input actions
			$this->add_action( 'nextcf/input/admin_enqueue_scripts', array( $this, 'input_admin_enqueue_scripts' ), 10, 0 );
			$this->add_action( 'nextcf/input/admin_head', array( $this, 'input_admin_head' ), 10, 0 );
			$this->add_action( 'nextcf/input/form_data', array( $this, 'input_form_data' ), 10, 1 );
			$this->add_filter( 'nextcf/input/admin_l10n', array( $this, 'input_admin_l10n' ), 10, 1 );
			$this->add_action( 'nextcf/input/admin_footer', array( $this, 'input_admin_footer' ), 10, 1 );

			// field group actions
			$this->add_action( 'nextcf/field_group/admin_enqueue_scripts', array( $this, 'field_group_admin_enqueue_scripts' ), 10, 0 );
			$this->add_action( 'nextcf/field_group/admin_head', array( $this, 'field_group_admin_head' ), 10, 0 );
			$this->add_action( 'nextcf/field_group/admin_footer', array( $this, 'field_group_admin_footer' ), 10, 0 );

			// Add field global settings configurable by supports on specific field types.
			$this->add_field_action( 'nextcf/field_group/render_field_settings_tab/validation', array( $this, 'render_required_setting' ), 5 );
			$this->add_field_action( 'nextcf/field_group/render_field_settings_tab/presentation', array( $this, 'render_bindings_setting' ), 5 );

			foreach ( nextcf_get_combined_field_type_settings_tabs() as $tab_key => $tab_label ) {
				$this->add_field_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}", array( $this, "render_field_{$tab_key}_settings" ), 9, 1 );
			}
		}

		/**
		 * Initializes the field type. Overridden in child classes.
		 *
		 * @since 5.6.0
		 */
		public function initialize() {
			/* do nothing */
		}

		/**
		 * Checks a function `is_callable()` before adding the filter, since
		 * classes that extend `nextcf_field` might not implement all filters.
		 *
		 * @since 5.0.0
		 *
		 * @param string  $tag             The name of the filter to add the callback to.
		 * @param string  $function_to_add The callback to be run when the filter is applied.
		 * @param integer $priority        The priority to add the filter on.
		 * @param integer $accepted_args   The number of args to pass to the function.
		 * @return void
		 */
		public function add_filter( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) {
			// Bail early if not callable.
			if ( ! is_callable( $function_to_add ) ) {
				return;
			}

			add_filter( $tag, $function_to_add, $priority, $accepted_args );
		}

		/**
		 * Adds a filter specific to the current field type.
		 *
		 * @since 5.4.0
		 *
		 * @param string  $tag             The name of the filter to add the callback to.
		 * @param string  $function_to_add The callback to be run when the filter is applied.
		 * @param integer $priority        The priority to add the filter on.
		 * @param integer $accepted_args   The number of args to pass to the function.
		 * @return void
		 */
		public function add_field_filter( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) {
			// Append the field type name to the tag before adding the filter.
			$tag .= '/type=' . $this->name;
			$this->add_filter( $tag, $function_to_add, $priority, $accepted_args );
		}

		/**
		 * Checks a function `is_callable()` before adding the action, since
		 * classes that extend `nextcf_field` might not implement all actions.
		 *
		 * @since 5.0.0
		 *
		 * @param string  $tag             The name of the action to add the callback to.
		 * @param string  $function_to_add The callback to be run when the action is ran.
		 * @param integer $priority        The priority to add the action on.
		 * @param integer $accepted_args   The number of args to pass to the function.
		 * @return void
		 */
		public function add_action( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) {
			// Bail early if not callable
			if ( ! is_callable( $function_to_add ) ) {
				return;
			}

			add_action( $tag, $function_to_add, $priority, $accepted_args );
		}

		/**
		 * Adds an action specific to the current field type.
		 *
		 * @since 5.4.0
		 *
		 * @param string  $tag             The name of the action to add the callback to.
		 * @param string  $function_to_add The callback to be run when the action is ran.
		 * @param integer $priority        The priority to add the action on.
		 * @param integer $accepted_args   The number of args to pass to the function.
		 * @return void
		 */
		public function add_field_action( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) {
			// Append the field type name to the tag before adding the action.
			$tag .= '/type=' . $this->name;
			$this->add_action( $tag, $function_to_add, $priority, $accepted_args );
		}

		/**
		 * Appends default settings to a field.
		 * Runs on `nextcf/validate_field/type={$this->name}`.
		 *
		 * @since 3.6
		 *
		 * @param array $field The field array.
		 * @return array $field
		 */
		public function validate_field( $field ) {
			// Bail early if no defaults.
			if ( ! is_array( $this->defaults ) ) {
				return $field;
			}

			// Merge in defaults but keep order of $field keys.
			foreach ( $this->defaults as $k => $v ) {
				if ( ! isset( $field[ $k ] ) ) {
					$field[ $k ] = $v;
				}
			}

			return $field;
		}

		/**
		 * Append l10n text translations to an array which is later passed to JS.
		 * Runs on `nextcf/input/admin_l10n`.
		 *
		 * @since 3.6
		 *
		 * @param array $l10n
		 * @return array $l10n
		 */
		public function input_admin_l10n( $l10n ) {
			// Bail early if no defaults.
			if ( empty( $this->l10n ) ) {
				return $l10n;
			}

			// Append.
			$l10n[ $this->name ] = $this->l10n;

			return $l10n;
		}

		/**
		 * Add additional validation for fields being updated via the REST API.
		 *
		 * @param  boolean $valid The current validity booleean
		 * @param  integer $value The value of the field
		 * @param  array   $field The field array
		 * @return boolean|WP_Error
		 */
		public function validate_rest_value( $valid, $value, $field ) {
			return $valid;
		}

		/**
		 * Return the schema array for the REST API.
		 *
		 * @param array $field
		 * @return array
		 */
		public function get_rest_schema( array $field ) {
			$schema = array(
				'type'     => array( 'string', 'null' ),
				'required' => ! empty( $field['required'] ),
			);

			if ( isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
				$schema['default'] = $field['default_value'];
			}

			return $schema;
		}

		/**
		 * Return an array of links for addition to the REST API response. Each link is an array and must have both `rel` and
		 * `href` keys. The `href` key must be a REST API resource URL. If a link is marked as `embeddable`, the `_embed` URL
		 * parameter will trigger WordPress to dispatch an internal sub request and load the object within the same request
		 * under the `_embedded` response property.
		 *
		 * e.g;
		 *   [
		 *       [
		 *           'rel' => 'nextcf:post',
		 *           'href' => 'https://example.com/wp-json/wp/v2/posts/497',
		 *           'embeddable' => true,
		 *       ],
		 *       [
		 *           'rel' => 'nextcf:user',
		 *           'href' => 'https://example.com/wp-json/wp/v2/users/2',
		 *           'embeddable' => true,
		 *       ],
		 *   ]
		 *
		 * @param mixed          $value   The raw (unformatted) field value.
		 * @param string|integer $post_id
		 * @param array          $field
		 * @return array
		 */
		public function get_rest_links( $value, $post_id, array $field ) {
			return array();
		}

		/**
		 * Apply basic formatting to prepare the value for default REST output.
		 *
		 * @param mixed          $value
		 * @param string|integer $post_id
		 * @param array          $field
		 * @return mixed
		 */
		public function format_value_for_rest( $value, $post_id, array $field ) {
			return $value;
		}

		/**
		 * Renders the "Required" setting on the field type "Validation" settings tab.
		 *
		 * @since 6.2.5
		 *
		 * @param array $field The field type being rendered.
		 * @return void
		 */
		public function render_required_setting( $field ) {
			$supports_required = nextcf_field_type_supports( $field['type'], 'required', true );

			// Only prevent rendering if explicitly disabled.
			if ( ! $supports_required ) {
				return;
			}

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Required', 'next-custom-fields' ),
					'instructions' => '',
					'type'         => 'true_false',
					'name'         => 'required',
					'ui'           => 1,
					'class'        => 'field-required',
				),
				true
			);
		}

		/**
		 * Renders the "Allow in Bindings" setting on the field type "Presentation" settings tab.
		 *
		 * @since 6.3.6
		 *
		 * @param array $field The field type being rendered.
		 * @return void
		 */
		public function render_bindings_setting( $field ) {
			$supports_bindings = nextcf_field_type_supports( $field['type'], 'bindings', true );

			// Only prevent rendering if explicitly disabled.
			if ( ! $supports_bindings ) {
				return;
			}

			/* translators: %s A "Learn More" link to documentation explaining the setting further. */
			$binding_string       = esc_html__( 'Allow content editors to access and display the field value in the editor UI using Block Bindings or the Next Fields Shortcode. %s', 'next-custom-fields' );
			$binding_url          = '<a target="_blank" href="' . nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/bindings-security/', 'docs', 'field-settings' ) . '">' . esc_html__( 'Learn more.', 'next-custom-fields' ) . '</a>';
			$binding_instructions = trim(
				nextcf_unlink(
					sprintf(
						$binding_string,
						$binding_url
					)
				)
			);

			// This field setting has unique behavior. If the value isn't defined on the field object, it defaults to true, but for new fields or when changing field types, it defaults to off.
			if ( ! isset( $field['allow_in_bindings'] ) ) {
				if ( empty( $field['ID'] ) || doing_action( 'wp_ajax_nextcf/field_group/render_field_settings' ) ) {
					$field['allow_in_bindings'] = false;
				} else {
					$field['allow_in_bindings'] = true;
				}
			}

			nextcf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Allow Access to Value in Editor UI', 'next-custom-fields' ),
					'instructions' => $binding_instructions,
					'type'         => 'true_false',
					'name'         => 'allow_in_bindings',
					'ui'           => 1,
					'class'        => 'field-show-in-bindings',
				),
				true
			);
		}

		/**
		 * Reads the arguments of a field AJAX query (Select2 search, oEmbed lookup...) from the
		 * request and sanitizes each one for its use. Only the keys in $defaults are read.
		 * Call it after the request's nonce has been verified.
		 *
		 * @param array $defaults Keys to read and their default values.
		 * @return array Sanitized, unslashed arguments.
		 */
		public function get_sanitized_ajax_args( array $defaults ) {
			$args = $defaults;

			foreach ( array_keys( $defaults ) as $key ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Callers verify the nonce first (nextcf_verify_ajax()).
				if ( ! isset( $_REQUEST[ $key ] ) ) {
					continue;
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized right below by sanitize_ajax_arg().
				$args[ $key ] = $this->sanitize_ajax_arg( $key, wp_unslash( $_REQUEST[ $key ] ) );
			}

			return $args;
		}

		/**
		 * Sanitizes one AJAX query argument according to its name.
		 *
		 * @param string $key   Argument name.
		 * @param mixed  $value Unslashed raw value.
		 * @return mixed
		 */
		public function sanitize_ajax_arg( $key, $value ) {
			switch ( $key ) {
				case 'paged':
					return max( 1, absint( $value ) );

				case 'include':
				case 'term_id':
				case 'term_parent':
					// A single post, term or user ID.
					return is_scalar( $value ) && absint( $value ) ? absint( $value ) : '';

				case 'post_id':
					// A post ID, or an object ID such as "options", "term_5" or "user_1".
					if ( ! is_scalar( $value ) ) {
						return 0;
					}
					return is_numeric( $value ) ? absint( $value ) : sanitize_text_field( (string) $value );

				case 'post_type':
				case 'post_status':
					// One or more post type / status names.
					if ( is_array( $value ) ) {
						return array_values( array_filter( array_map( 'sanitize_key', array_filter( $value, 'is_scalar' ) ) ) );
					}
					return is_scalar( $value ) ? sanitize_key( (string) $value ) : '';

				case 'conditional_logic':
					return is_scalar( $value ) && rest_sanitize_boolean( $value );

				case 's':
					// Searches may be URLs (oEmbed): keep the text, drop tags and line breaks.
					return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';

				default:
					// nonce, field_key, taxonomy ("category:news"), term_name...
					return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
			}
		}

		/**
		 * Final permission limits for the WP_Query args of a field AJAX query, applied after the
		 * developer filters so no request can list content its user may not read.
		 *
		 * - Post types: only viewable (public) ones, or ones the user can edit.
		 * - Logged-out visitors (front-end forms) only get published content (and attachments).
		 * - Logged-in users also get private content they may read ("perm" => "readable"), and
		 *   draft, pending or scheduled content only if they can edit other users' posts of
		 *   every queried post type.
		 *
		 * @param array $args WP_Query args.
		 * @return array
		 */
		public function restrict_ajax_post_query_args( array $args ) {
			$post_types = isset( $args['post_type'] ) ? (array) $args['post_type'] : array( 'post' );
			if ( in_array( 'any', $post_types, true ) ) {
				$post_types = get_post_types( array( 'exclude_from_search' => false ) );
			}

			$post_types = array_values(
				array_filter(
					$post_types,
					static function ( $post_type ) {
						$object = get_post_type_object( $post_type );
						return $object && ( is_post_type_viewable( $object ) || current_user_can( $object->cap->edit_posts ) );
					}
				)
			);

			if ( ! $post_types ) {
				// Nothing the user may list: return no results.
				$args['post__in'] = array( 0 );
				return $args;
			}

			$args['post_type'] = $post_types;
			$has_attachments   = in_array( 'attachment', $post_types, true );

			if ( ! is_user_logged_in() ) {
				$args['post_status'] = $has_attachments ? array( 'publish', 'inherit' ) : array( 'publish' );
				$args['perm']        = 'readable';
				return $args;
			}

			// Expand "any" (or no status) into the real statuses, then drop the ones the user may not list.
			$statuses = isset( $args['post_status'] ) ? array_filter( (array) $args['post_status'] ) : array();
			if ( ! $statuses || in_array( 'any', $statuses, true ) ) {
				$statuses = array( 'publish', 'private', 'draft', 'pending', 'future' );
			}
			if ( $has_attachments ) {
				$statuses[] = 'inherit';
			}

			$can_edit_others = true;
			foreach ( $post_types as $post_type ) {
				$object = get_post_type_object( $post_type );
				if ( 'attachment' !== $post_type && ! current_user_can( $object->cap->edit_others_posts ) ) {
					$can_edit_others = false;
					break;
				}
			}

			$allowed = $can_edit_others ? array( 'publish', 'inherit', 'private', 'draft', 'pending', 'future' ) : array( 'publish', 'inherit', 'private' );
			$statuses = array_values( array_intersect( array_unique( $statuses ), $allowed ) );

			$args['post_status'] = $statuses ? $statuses : array( 'publish' );
			$args['perm']        = 'readable';

			return $args;
		}

		/**
		 * Keeps only requested post types that the field itself allows.
		 *
		 * @param string|array $requested Requested post type(s), sanitized.
		 * @param array        $field     The field.
		 * @return array Allowed post types (empty when none of the requested ones is allowed).
		 */
		public function filter_requested_post_types( $requested, $field ) {
			$allowed = ! empty( $field['post_type'] ) ? nextcf_get_array( $field['post_type'] ) : nextcf_get_post_types();

			return array_values( array_intersect( nextcf_get_array( $requested ), $allowed ) );
		}
	}

endif; // class_exists check
