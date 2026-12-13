<?php
/**
 * Next Custom Fields
 *
 * @package NextCF
 * @author  Next
 *
 * @wordpress-plugin
 * Plugin Name:       Next Custom Fields
 * Description:       Add custom fields, field groups, custom post types and taxonomies to WordPress with a visual builder and a simple template API.
 * Version:           1.0.3
 * Author:            Next
 * Text Domain:       next-custom-fields
 * Domain Path:       /lang
 * Requires PHP:      7.4
 * Requires at least: 6.2
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

/**
 * This plugin is a modified version of Advanced Custom Fields 6.7.0.
 * Original work © 2025 WP Engine, licensed under the GNU General Public License v2 or later.
 * Modifications © Next, also licensed under the GPL v2 or later.
 * https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Theme API: nextcf_get_field(), nextcf_the_field(), nextcf_have_rows(), ... Extension API: nextcf_* functions,
 * nextcf/* hooks, the Next Fields class and the NextCF\ namespace. Field values are stored the same way
 * as in the original plugin; sites and themes built for it can use the separate
 * compatibility add-on, which also migrates the field group post types.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'NEXTCF_PLUGIN_FILE', __FILE__ );
define( 'NEXTCF_PLUGIN_VERSION', '1.0.3' );

if ( ! function_exists( 'nextcf_branding_name' ) ) {
	/**
	 * Full product name shown in the admin.
	 *
	 * @return string
	 */
	function nextcf_branding_name() {
		return (string) apply_filters( 'nextcf/branding/name', 'Next Custom Fields' );
	}
}

if ( ! function_exists( 'nextcf_branding_short_name' ) ) {
	/**
	 * Short product name (admin menu, footer, etc).
	 *
	 * @return string
	 */
	function nextcf_branding_short_name() {
		return (string) apply_filters( 'nextcf/branding/short_name', 'Next Custom Fields' );
	}
}

if ( ! function_exists( 'nextcf_branding_menu_icon' ) ) {
	/**
	 * Admin menu icon: a dashicons class, an image URL or a base64 SVG data URI.
	 *
	 * @return string
	 */
	function nextcf_branding_menu_icon() {
		$icon = '';
		$file = __DIR__ . '/assets/images/next-custom-fields-menu-icon.svg';
		if ( is_readable( $file ) ) {
			$icon = 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local SVG for the admin menu.
		}

		return (string) apply_filters( 'nextcf/branding/menu_icon', '' !== $icon ? $icon : 'dashicons-welcome-widgets-menus' );
	}
}

if ( ! function_exists( 'nextcf_external_url' ) ) {
	/**
	 * Rewrites a link that points to the original vendor's website.
	 *
	 * Links to advancedcustomfields.com / wpengine.com are dropped (returns '') unless a
	 * replacement is supplied with the `nextcf/external_url` filter, e.g. to point them
	 * to your own documentation. Any other URL is returned unchanged.
	 *
	 * @param string $url URL.
	 * @return string URL, or '' for "no link".
	 */
	function nextcf_external_url( $url ) {
		$url  = (string) $url;
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$host = preg_replace( '/^www\./', '', $host );

		if ( ! in_array( $host, array( 'advancedcustomfields.com', 'wpengine.com' ), true ) ) {
			return $url;
		}

		/**
		 * Replacement for a link to the original vendor's website.
		 *
		 * @param string $replacement Replacement URL ('' = no link).
		 * @param string $url         Original URL, e.g. https://www.advancedcustomfields.com/resources/repeater/.
		 */
		return (string) apply_filters( 'nextcf/external_url', '', $url );
	}
}

if ( ! function_exists( 'nextcf_unlink' ) ) {
	/**
	 * Removes links that have no URL from a piece of HTML.
	 *
	 * Used where a sentence embeds a documentation link that was dropped by
	 * nextcf_external_url(): a bare "Learn more" link is removed (with a period
	 * right after it), any other link keeps its text.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	function nextcf_unlink( $html ) {
		return (string) preg_replace_callback(
			'#(\s*)<a\b[^>]*\bhref=(["\'])\s*\2[^>]*>(.*?)</a>(\.?)#is',
			static function ( $m ) {
				$text = trim( str_replace( array( '&nbsp;', "\xC2\xA0" ), ' ', wp_strip_all_tags( $m[3] ) ) );
				if ( preg_match( '/^learn\s+more\.?$/i', $text ) ) {
					return '';
				}
				return $m[1] . $m[3] . $m[4];
			},
			(string) $html
		);
	}
}

/**
 * Admin notice shown when Advanced Custom Fields is active, so this plugin did not start.
 *
 * Other plugins are never deactivated automatically; the site owner decides which one to keep.
 */
function nextcf_conflict_notices() {
	if ( empty( $GLOBALS['nextcf_blocked'] ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: 1: this plugin's name, 2: Advanced Custom Fields plugin name */
				__( '%1$s is not running because %2$s is also active. Deactivate one of the two plugins on the Plugins screen.', 'next-custom-fields' ),
				nextcf_branding_name(),
				'Advanced Custom Fields'
			)
		)
	);
}
add_action( 'admin_notices', 'nextcf_conflict_notices' );
add_action( 'network_admin_notices', 'nextcf_conflict_notices' );

// nextcf_get_field() & co. already exist: the original plugin (or a copy of it) loaded first.
$GLOBALS['nextcf_blocked'] = function_exists( 'get_field' ) && ! function_exists( 'nextcf_get_setting' );

if ( ! class_exists( 'NextCF' ) && empty( $GLOBALS['nextcf_blocked'] ) ) {

	/**
	 * The main Next Fields class
	 */
	class NextCF {

		/**
		 * The plugin version number.
		 *
		 * @var string
		 */
		public $version = '6.7.0';

		/**
		 * The plugin settings array.
		 *
		 * @var array
		 */
		public $settings = array();

		/**
		 * The plugin data array.
		 *
		 * @var array
		 */
		public $data = array();

		/**
		 * Storage for class instances.
		 *
		 * @var array
		 */
		public $instances = array();

		/**
		 * The loop instance.
		 *
		 * @var nextcf_loop
		 */
		public $loop;

		/**
		 * The revisions instance.
		 *
		 * @var nextcf_revisions
		 */
		public $revisions;

		/**
		 * The fields instance.
		 *
		 * @var nextcf_fields
		 */
		public $fields;

		/**
		 * The form front instance.
		 *
		 * @var nextcf_form_front
		 */
		public $form_front;

		/**
		 * The validation instance.
		 *
		 * @var nextcf_validation
		 */
		public $validation;

		/**
		 * The admin tools instance.
		 *
		 * @var nextcf_admin_tools
		 */
		public $admin_tools;

		/**
		 * A dummy constructor to ensure Next Fields is only setup once.
		 *
		 * @date    23/06/12
		 * @since   5.0.0
		 */
		public function __construct() {
			// Do nothing.
		}

		/**
		 * Sets up the Next Fields plugin.
		 *
		 * @date    28/09/13
		 * @since   5.0.0
		 */
		public function initialize() {

			// Define constants.
			$this->define( 'NEXTCF', true );
			$this->define( 'NEXTCF_PATH', plugin_dir_path( __FILE__ ) );
			$this->define( 'NEXTCF_BASENAME', plugin_basename( __FILE__ ) );
			$this->define( 'NEXTCF_VERSION', $this->version );
			$this->define( 'NEXTCF_MAJOR_VERSION', 6 );
			$this->define( 'NEXTCF_FIELD_API_VERSION', 5 );
			$this->define( 'NEXTCF_UPGRADE_VERSION', '5.5.0' ); // Highest version with an upgrade routine. See upgrades.php.

			// Register activation hook.
			register_activation_hook( __FILE__, array( $this, 'nextcf_plugin_activated' ) );

			// Define settings.
			$this->settings = array(
				'name'                    => nextcf_branding_name(),
				'slug'                    => dirname( NEXTCF_BASENAME ),
				'version'                 => NEXTCF_VERSION,
				'basename'                => NEXTCF_BASENAME,
				'path'                    => NEXTCF_PATH,
				'file'                    => __FILE__,
				'url'                     => plugin_dir_url( __FILE__ ),
				'show_admin'              => true,
				'show_updates'            => true,
				'enable_post_types'       => true,
				'enable_options_pages_ui' => true,
				'stripslashes'            => false,
				'local'                   => true,
				'json'                    => true,
				'save_json'               => '',
				'load_json'               => array(),
				'default_language'        => '',
				'current_language'        => '',
				'capability'              => 'manage_options',
				'uploader'                => 'wp',
				'autoload'                => false,
				'l10n'                    => true,
				'l10n_textdomain'         => '',
				'google_api_key'          => '',
				'google_api_client'       => '',
				'enqueue_google_maps'     => true,
				'enqueue_select2'         => true,
				'enqueue_datepicker'      => true,
				'enqueue_datetimepicker'  => true,
				'row_index_offset'        => 1,
				'remove_wp_meta_box'      => true,
				'rest_api_enabled'        => true,
				'rest_api_format'         => 'light',
				'rest_api_embed_links'    => true,
				'preload_blocks'          => true,
				'enable_shortcode'        => true,
				'enable_bidirection'      => true,
				'enable_block_bindings'   => true,
				'enable_meta_box_cb_edit' => true,
			);

			// Include autoloader.
			include_once __DIR__ . '/vendor/autoload.php';

			// Include utility functions.
			include_once NEXTCF_PATH . 'includes/next-custom-fields-utility-functions.php';

			// Include previous API functions.
			nextcf_include( 'includes/api/api-helpers.php' );
			nextcf_include( 'includes/api/api-template.php' );
			nextcf_include( 'includes/api/api-term.php' );

			// Include classes.
			nextcf_include( 'includes/class-next-custom-fields-data.php' );
			nextcf_include( 'includes/class-next-custom-fields-internal-post-type.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field.php' );
			nextcf_include( 'includes/locations/abstract-next-custom-fields-legacy-location.php' );
			nextcf_include( 'includes/locations/abstract-next-custom-fields-location.php' );

			// Initialise autoloaded classes.
			new NextCF\Site_Health\Site_Health();

			// Include functions.
			nextcf_include( 'includes/next-custom-fields-helper-functions.php' );

			nextcf_new_instance( 'NextCF\Meta\Comment' );
			nextcf_new_instance( 'NextCF\Meta\Post' );
			nextcf_new_instance( 'NextCF\Meta\Term' );
			nextcf_new_instance( 'NextCF\Meta\User' );
			nextcf_new_instance( 'NextCF\Meta\Option' );

			nextcf_include( 'includes/next-custom-fields-hook-functions.php' );
			nextcf_include( 'includes/next-custom-fields-field-functions.php' );
			nextcf_include( 'includes/next-custom-fields-bidirectional-functions.php' );
			nextcf_include( 'includes/next-custom-fields-internal-post-type-functions.php' );
			nextcf_include( 'includes/next-custom-fields-post-type-functions.php' );
			nextcf_include( 'includes/next-custom-fields-taxonomy-functions.php' );
			nextcf_include( 'includes/next-custom-fields-field-group-functions.php' );
			nextcf_include( 'includes/next-custom-fields-form-functions.php' );
			nextcf_include( 'includes/next-custom-fields-meta-functions.php' );
			nextcf_include( 'includes/next-custom-fields-post-functions.php' );
			nextcf_include( 'includes/next-custom-fields-user-functions.php' );
			nextcf_include( 'includes/next-custom-fields-value-functions.php' );
			nextcf_include( 'includes/next-custom-fields-input-functions.php' );
			nextcf_include( 'includes/next-custom-fields-wp-functions.php' );

			// Override the shortcode default value based on the version when installed.
			$first_activated_version = nextcf_get_version_when_first_activated();

			// Only enable shortcode by default for versions prior to 6.3
			if ( $first_activated_version && version_compare( $first_activated_version, '6.3', '>=' ) ) {
				$this->settings['enable_shortcode'] = false;
			}

			// Include core.
			nextcf_include( 'includes/fields.php' );
			nextcf_include( 'includes/locations.php' );
			nextcf_include( 'includes/assets.php' );
			nextcf_include( 'includes/compatibility.php' );
			nextcf_include( 'includes/deprecated.php' );
			nextcf_include( 'includes/deprecated-prefix.php' );
			nextcf_include( 'includes/l10n.php' );
			nextcf_include( 'includes/local-fields.php' );
			nextcf_include( 'includes/local-meta.php' );
			nextcf_include( 'includes/local-json.php' );
			nextcf_include( 'includes/loop.php' );
			nextcf_include( 'includes/media.php' );
			nextcf_include( 'includes/revisions.php' );
			nextcf_include( 'includes/upgrades.php' );
			nextcf_include( 'includes/validation.php' );
			nextcf_include( 'includes/rest-api.php' );

			// Include field group class.
			nextcf_include( 'includes/post-types/class-next-custom-fields-group.php' );

			// Include ajax.
			nextcf_include( 'includes/ajax/class-next-custom-fields-ajax.php' );
			nextcf_include( 'includes/ajax/class-next-custom-fields-ajax-check-screen.php' );
			nextcf_include( 'includes/ajax/class-next-custom-fields-ajax-user-setting.php' );
			nextcf_include( 'includes/ajax/class-next-custom-fields-ajax-upgrade.php' );
			nextcf_include( 'includes/ajax/class-next-custom-fields-ajax-query.php' );
			nextcf_include( 'includes/ajax/class-next-custom-fields-ajax-query-users.php' );
			nextcf_include( 'includes/ajax/class-next-custom-fields-ajax-local-json-diff.php' );

			// Include forms.
			nextcf_include( 'includes/forms/form-attachment.php' );
			nextcf_include( 'includes/forms/form-comment.php' );
			nextcf_include( 'includes/forms/form-customizer.php' );
			nextcf_include( 'includes/forms/form-front.php' );
			nextcf_include( 'includes/forms/form-nav-menu.php' );
			nextcf_include( 'includes/forms/form-post.php' );
			nextcf_include( 'includes/forms/form-gutenberg.php' );
			nextcf_include( 'includes/forms/form-taxonomy.php' );
			nextcf_include( 'includes/forms/form-user.php' );
			nextcf_include( 'includes/forms/form-widget.php' );

			// Include admin.
			if ( is_admin() ) {
				nextcf_include( 'includes/admin/admin.php' );
				nextcf_include( 'includes/admin/admin-internal-post-type-list.php' );
				nextcf_include( 'includes/admin/admin-internal-post-type.php' );
				nextcf_include( 'includes/admin/admin-notices.php' );
				nextcf_include( 'includes/admin/admin-tools.php' );
				nextcf_include( 'includes/admin/admin-upgrade.php' );
			}

			// Include legacy.
			nextcf_include( 'includes/legacy/legacy-locations.php' );

			// Include updater if included with this build.
			nextcf_include( 'includes/Updater/init.php' );


			// Next branding. Loaded everywhere (not only wp-admin): editor forms are also
			// rendered over REST (block sidebar) and on the front end (nextcf_form()). The text filter only
			// touches strings of this plugin's own text domain; the CSS part runs in wp-admin only.
			nextcf_include( 'includes/next-custom-fields-branding.php' );

			// Next Custom Fields premium modules (Repeater, Gallery, ...).
			NextCF\Premium\Modules::boot();

			// Admin theme, starter templates and ease-of-use helpers.
			NextCF\Theme\Theme::boot();
			NextCF\Theme\UX::boot();
			NextCF\Theme\Templates::boot();
			NextCF\Theme\OptionsPageCode::boot();

			// Add actions.
			add_action( 'init', array( $this, 'register_post_status' ), 4 );
			add_action( 'init', array( $this, 'init' ), 5 );
			add_action( 'init', array( $this, 'register_post_types' ), 5 );

			// Add filters.
			add_filter( 'posts_where', array( $this, 'posts_where' ), 10, 2 );
		}

		/**
		 * Completes the setup process on "init" of earlier.
		 *
		 * @date    28/09/13
		 * @since   5.0.0
		 */
		public function init() {

			// Bail early if called directly from functions.php or plugin file.
			if ( ! did_action( 'plugins_loaded' ) ) {
				return;
			}

			// This function may be called directly from template functions. Bail early if already did this.
			if ( nextcf_did( 'init' ) ) {
				return;
			}

			// Update url setting. Allows other plugins to modify the URL (force SSL).
			nextcf_update_setting( 'url', plugin_dir_url( __FILE__ ) );

			// Load textdomain file.
			nextcf_load_textdomain();

			// Make plugin name translatable.
			nextcf_update_setting( 'name', nextcf_branding_name() );

			// Include 3rd party compatiblity.
			nextcf_include( 'includes/third-party.php' );

			// Include wpml support.
			if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
				nextcf_include( 'includes/wpml.php' );
			}

			// Add post types and taxonomies.
			if ( nextcf_get_setting( 'enable_post_types' ) ) {
				nextcf_include( 'includes/post-types/class-next-custom-fields-taxonomy.php' );
				nextcf_include( 'includes/post-types/class-next-custom-fields-cpt.php' );
			}

			// Add other Next Fields internal post types.
			do_action( 'nextcf/init_internal_post_types' );

			// Include fields.
			nextcf_include( 'includes/fields/class-next-custom-fields-field-text.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-textarea.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-number.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-range.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-email.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-url.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-password.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-image.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-file.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-wysiwyg.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-oembed.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-select.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-checkbox.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-radio.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-button-group.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-true_false.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-link.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-post_object.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-page_link.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-relationship.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-taxonomy.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-user.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-google-map.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-date_picker.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-date_time_picker.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-time_picker.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-color_picker.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-icon_picker.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-message.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-accordion.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-field-tab.php' );
			nextcf_include( 'includes/fields/class-next-custom-fields-group.php' );

			/**
			 * Fires after field types have been included.
			 *
			 * @date    28/09/13
			 * @since   5.0.0
			 *
			 * @param   int NEXTCF_FIELD_API_VERSION The field API version.
			 */
			do_action( 'nextcf/include_field_types', NEXTCF_FIELD_API_VERSION );

			// Include locations.
			nextcf_include( 'includes/locations/class-next-custom-fields-location-post-type.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-post-template.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-post-status.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-post-format.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-post-category.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-post-taxonomy.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-post.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-page-template.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-page-type.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-page-parent.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-page.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-current-user.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-current-user-role.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-user-form.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-user-role.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-taxonomy.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-attachment.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-comment.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-widget.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-nav-menu.php' );
			nextcf_include( 'includes/locations/class-next-custom-fields-location-nav-menu-item.php' );

			/**
			 * Fires after location types have been included.
			 *
			 * @date    28/09/13
			 * @since   5.0.0
			 *
			 * @param   int NEXTCF_FIELD_API_VERSION The field API version.
			 */
			do_action( 'nextcf/include_location_rules', NEXTCF_FIELD_API_VERSION );

			/**
			 * Fires during initialization. Used to add local fields.
			 *
			 * @date    28/09/13
			 * @since   5.0.0
			 *
			 * @param   int NEXTCF_FIELD_API_VERSION The field API version.
			 */
			do_action( 'nextcf/include_fields', NEXTCF_FIELD_API_VERSION );

			/**
			 * Fires during initialization. Used to add local post types.
			 *
			 * @since 6.1
			 *
			 * @param int NEXTCF_MAJOR_VERSION The major version of Next Fields.
			 */
			do_action( 'nextcf/include_post_types', NEXTCF_MAJOR_VERSION );

			/**
			 * Fires during initialization. Used to add local taxonomies.
			 *
			 * @since 6.1
			 *
			 * @param int NEXTCF_MAJOR_VERSION The major version of Next Fields.
			 */
			do_action( 'nextcf/include_taxonomies', NEXTCF_MAJOR_VERSION );

			// If we're on 6.5 or newer, load block bindings.
			if ( version_compare( get_bloginfo( 'version' ), '6.5', '>=' ) ) {
				new NextCF\Blocks\Bindings();
			}

			/**
			 * Fires after Next Fields is completely "initialized".
			 *
			 * @date    28/09/13
			 * @since   5.0.0
			 *
			 * @param   int NEXTCF_MAJOR_VERSION The major version of Next Fields.
			 */
			do_action( 'nextcf/init', NEXTCF_MAJOR_VERSION );
		}

		/**
		 * Registers the Next Fields post types.
		 *
		 * @date    22/10/2015
		 * @since   5.3.2
		 */
		public function register_post_types() {
			$cap = nextcf_get_setting( 'capability' );

			// Register the Field Group post type.
			register_post_type(
				'next-fields-group',
				array(
					'labels'          => array(
						'name'               => __( 'Field Groups', 'next-custom-fields' ),
						'singular_name'      => __( 'Field Group', 'next-custom-fields' ),
						'add_new'            => __( 'Add New', 'next-custom-fields' ),
						'add_new_item'       => __( 'Add New Field Group', 'next-custom-fields' ),
						'edit_item'          => __( 'Edit Field Group', 'next-custom-fields' ),
						'new_item'           => __( 'New Field Group', 'next-custom-fields' ),
						'view_item'          => __( 'View Field Group', 'next-custom-fields' ),
						'search_items'       => __( 'Search Field Groups', 'next-custom-fields' ),
						'not_found'          => __( 'No Field Groups found', 'next-custom-fields' ),
						'not_found_in_trash' => __( 'No Field Groups found in Trash', 'next-custom-fields' ),
					),
					'public'          => false,
					'hierarchical'    => true,
					'show_ui'         => true,
					'show_in_menu'    => false,
					'_builtin'        => false,
					'capability_type' => 'post',
					'capabilities'    => array(
						'edit_post'    => $cap,
						'delete_post'  => $cap,
						'edit_posts'   => $cap,
						'delete_posts' => $cap,
					),
					'supports'        => false,
					'rewrite'         => false,
					'query_var'       => false,
				)
			);

			// Register the Field post type.
			register_post_type(
				'next-fields-field',
				array(
					'labels'          => array(
						'name'               => __( 'Fields', 'next-custom-fields' ),
						'singular_name'      => __( 'Field', 'next-custom-fields' ),
						'add_new'            => __( 'Add New', 'next-custom-fields' ),
						'add_new_item'       => __( 'Add New Field', 'next-custom-fields' ),
						'edit_item'          => __( 'Edit Field', 'next-custom-fields' ),
						'new_item'           => __( 'New Field', 'next-custom-fields' ),
						'view_item'          => __( 'View Field', 'next-custom-fields' ),
						'search_items'       => __( 'Search Fields', 'next-custom-fields' ),
						'not_found'          => __( 'No Fields found', 'next-custom-fields' ),
						'not_found_in_trash' => __( 'No Fields found in Trash', 'next-custom-fields' ),
					),
					'public'          => false,
					'hierarchical'    => true,
					'show_ui'         => false,
					'show_in_menu'    => false,
					'_builtin'        => false,
					'capability_type' => 'post',
					'capabilities'    => array(
						'edit_post'    => $cap,
						'delete_post'  => $cap,
						'edit_posts'   => $cap,
						'delete_posts' => $cap,
					),
					'supports'        => array( 'title' ),
					'rewrite'         => false,
					'query_var'       => false,
				)
			);
		}

		/**
		 * Registers the Next Fields post statuses.
		 *
		 * @date    22/10/2015
		 * @since   5.3.2
		 */
		public function register_post_status() {

			// Register the Inactive post status.
			register_post_status(
				'next-fields-disabled',
				array(
					'label'                     => _x( 'Inactive', 'post status', 'next-custom-fields' ),
					'public'                    => true,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: counts for inactive field groups */
					'label_count'               => _n_noop( 'Inactive <span class="count">(%s)</span>', 'Inactive <span class="count">(%s)</span>', 'next-custom-fields' ),
				)
			);
		}

		/**
		 * Filters the $where clause allowing for custom WP_Query args.
		 *
		 * @date    31/8/19
		 * @since   5.8.1
		 *
		 * @param  string   $where    The WHERE clause.
		 * @param  WP_Query $wp_query The query object.
		 * @return string
		 */
		public function posts_where( $where, $wp_query ) {
			global $wpdb;

			$field_key     = $wp_query->get( 'nextcf_field_key' );
			$field_name    = $wp_query->get( 'nextcf_field_name' );
			$group_key     = $wp_query->get( 'nextcf_group_key' );
			$post_type_key = $wp_query->get( 'nextcf_post_type_key' );
			$taxonomy_key  = $wp_query->get( 'nextcf_taxonomy_key' );

			// Add custom "nextcf_field_key" arg.
			if ( $field_key ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_name = %s", $field_key );
			}

			// Add custom "nextcf_field_name" arg.
			if ( $field_name ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_excerpt = %s", $field_name );
			}

			// Add custom "nextcf_group_key" arg.
			if ( $group_key ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_name = %s", $group_key );
			}

			// Add custom "nextcf_post_type_key" arg.
			if ( $post_type_key ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_name = %s", $post_type_key );
			}

			// Add custom "nextcf_taxonomy_key" arg.
			if ( $taxonomy_key ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_name = %s", $taxonomy_key );
			}

			return $where;
		}

		/**
		 * Defines a constant if doesnt already exist.
		 *
		 * @date    3/5/17
		 * @since   5.5.13
		 *
		 * @param   string $name  The constant name.
		 * @param   mixed  $value The constant value.
		 * @return  void
		 */
		public function define( $name, $value = true ) {
			if ( ! defined( $name ) ) {
				define( $name, $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- Only called with NEXTCF_* names (see initialize()).
			}
		}

		/**
		 * Returns true if a setting exists for this name.
		 *
		 * @date    2/2/18
		 * @since   5.6.5
		 *
		 * @param   string $name The setting name.
		 * @return  boolean
		 */
		public function has_setting( $name ) {
			return isset( $this->settings[ $name ] );
		}

		/**
		 * Returns a setting or null if doesn't exist.
		 *
		 * @date    28/09/13
		 * @since   5.0.0
		 *
		 * @param   string $name The setting name.
		 * @return  mixed
		 */
		public function get_setting( $name ) {
			return isset( $this->settings[ $name ] ) ? $this->settings[ $name ] : null;
		}

		/**
		 * Updates a setting for the given name and value.
		 *
		 * @date    28/09/13
		 * @since   5.0.0
		 *
		 * @param   string $name  The setting name.
		 * @param   mixed  $value The setting value.
		 * @return  true
		 */
		public function update_setting( $name, $value ) {
			$this->settings[ $name ] = $value;
			return true;
		}

		/**
		 * Returns data or null if doesn't exist.
		 *
		 * @date    28/09/13
		 * @since   5.0.0
		 *
		 * @param   string $name The data name.
		 * @return  mixed
		 */
		public function get_data( $name ) {
			return isset( $this->data[ $name ] ) ? $this->data[ $name ] : null;
		}

		/**
		 * Sets data for the given name and value.
		 *
		 * @date    28/09/13
		 * @since   5.0.0
		 *
		 * @param   string $name  The data name.
		 * @param   mixed  $value The data value.
		 * @return  void
		 */
		public function set_data( $name, $value ) {
			$this->data[ $name ] = $value;
		}

		/**
		 * Returns an instance or null if doesn't exist.
		 *
		 * @date    13/2/18
		 * @since   5.6.9
		 *
		 * @param   string $class The instance class name.
		 * @return  object
		 */
		public function get_instance( $class ) {
			$name = strtolower( $class );
			return isset( $this->instances[ $name ] ) ? $this->instances[ $name ] : null;
		}

		/**
		 * Creates and stores an instance of the given class.
		 *
		 * @date    13/2/18
		 * @since   5.6.9
		 *
		 * @param   string $class The instance class name.
		 * @return  object
		 */
		public function new_instance( $class ) {
			$instance                 = new $class();
			$name                     = strtolower( $class );
			$this->instances[ $name ] = $instance;
			return $instance;
		}

		/**
		 * Magic __isset method for backwards compatibility.
		 *
		 * @date    24/4/20
		 * @since   5.9.0
		 *
		 * @param   string $key Key name.
		 * @return  boolean
		 */
		public function __isset( $key ) {
			return in_array( $key, array( 'locations', 'json' ), true );
		}

		/**
		 * Magic __get method for backwards compatibility.
		 *
		 * @date    24/4/20
		 * @since   5.9.0
		 *
		 * @param   string $key Key name.
		 * @return  mixed
		 */
		public function __get( $key ) {
			switch ( $key ) {
				case 'locations':
					return nextcf_get_instance( 'NextCF_Legacy_Locations' );
				case 'json':
					return nextcf_get_instance( 'NextCF_Local_JSON' );
			}
			return null;
		}

		/**
		 * Plugin Activation Hook
		 *
		 * @since 6.2.6
		 */
		public function nextcf_plugin_activated() {
			// Set the first activated version of Next Fields.
			if ( null === get_option( 'next_fields_first_activated_version', null ) ) {
				// If next_fields_version is set, this isn't the first activated version, so leave it unset so it's legacy.
				if ( null === get_option( 'next_fields_version', null ) ) {
					update_option( 'next_fields_first_activated_version', NEXTCF_VERSION, true );

					do_action( 'nextcf/first_activated' );
				}
			}

			if ( nextcf_is_pro() ) {
				do_action( 'nextcf/activated_pro' );
			}
		}
	}

	/**
	 * A Next Fields specific getter to replace `home_url` in our license checks to ensure we can avoid third party filters.
	 *
	 * @since 6.0.1
	 * @since 6.2.8 - Renamed to nextcf_pro_get_home_url to match pro exclusive function naming.
	 * @since 6.3.10 - Renamed to nextcf_get_home_url now updater logic applies to free.
	 *
	 * @return string $home_url The output from home_url, sans known third party filters which cause license activation issues.
	 */
	function nextcf_get_home_url() {
		if ( nextcf_is_pro() ) {
			// Disable WPML and TranslatePress's home url overrides for our license check.
			add_filter( 'wpml_get_home_url', 'nextcf_pro_license_ml_intercept', 99, 2 );
			add_filter( 'trp_home_url', 'nextcf_pro_license_ml_intercept', 99, 2 );

			if ( nextcf_pro_is_legacy_multisite() && nextcf_is_multisite_sub_site() ) {
				$home_url = get_home_url( get_main_site_id() );
			} else {
				$home_url = home_url();
			}

			// Re-enable WPML and TranslatePress's home url overrides.
			remove_filter( 'wpml_get_home_url', 'nextcf_pro_license_ml_intercept', 99 );
			remove_filter( 'trp_home_url', 'nextcf_pro_license_ml_intercept', 99 );
		} else {
			$home_url = home_url();
		}

		return $home_url;
	}

	/**
	 * The main function responsible for returning the one true nextcf Instance to functions everywhere.
	 * Use this function like you would a global variable, except without needing to declare the global.
	 *
	 * Example: <?php $nextcf = nextcf(); ?>
	 *
	 * @date    4/09/13
	 * @since   4.3.0
	 *
	 * @return  NextCF
	 */
	function nextcf() {
		global $nextcf;

		// Instantiate only once.
		if ( ! isset( $nextcf ) ) {
			$nextcf = new NextCF();
			$nextcf->initialize();
		}
		return $nextcf;
	}

	// Instantiate.
	nextcf();
} // class_exists check
