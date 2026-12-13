<?php
/**
 * Next branding.
 *
 * Replaces the original product name in the plugin's translatable strings (the
 * 'next-custom-fields' text domain) and hides links that point to the original
 * vendor's website. Loaded on every request (cheap: only strings of this plugin's text
 * domain are inspected).
 *
 * @package NextCF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'NextCF_Branding' ) ) :

	/**
	 * Branding.
	 */
	class NextCF_Branding {

		/**
		 * Text domain of this plugin.
		 */
		const DOMAIN = 'next-custom-fields';

		/**
		 * Default names (the bundled translations already use them).
		 */
		const DEFAULT_NAME       = 'Next Custom Fields';
		const DEFAULT_SHORT_NAME = 'Next Fields';

		/**
		 * Search => replace pairs, longest first.
		 *
		 * @var array|null
		 */
		private static $replacements = null;

		/**
		 * Registers hooks.
		 */
		public static function init() {
			add_filter( 'gettext_' . self::DOMAIN, array( __CLASS__, 'filter_text' ), 20 );
			add_filter( 'gettext_with_context_' . self::DOMAIN, array( __CLASS__, 'filter_text' ), 20 );
			add_filter( 'ngettext_' . self::DOMAIN, array( __CLASS__, 'filter_text' ), 20 );
			add_filter( 'ngettext_with_context_' . self::DOMAIN, array( __CLASS__, 'filter_text' ), 20 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_css' ) );
		}

		/**
		 * Builds the replacement map.
		 *
		 * @return array
		 */
		private static function replacements() {
			if ( null === self::$replacements ) {
				$name  = nextcf_branding_name();
				$short = nextcf_branding_short_name();

				// ASCII boundaries: in CJK text the short name is directly followed by letters (e.g. "Next Fieldsショートコード").
				self::$replacements = array(
					'/Advanced Custom Fields(?:&#174;|®)? PRO/u'                                             => $name,
					'/Advanced Custom Fields(?:&#174;|®)?/u'                                                 => $name,
					'/(?<![A-Za-z0-9_])' . self::DEFAULT_SHORT_NAME . '(?:&#174;|®)? PRO(?![A-Za-z0-9_])/u' => self::DEFAULT_SHORT_NAME,
				);

				// Custom names (branding filters): also replace the default names baked into the translations.
				if ( self::DEFAULT_NAME !== $name ) {
					self::$replacements[ '/' . preg_quote( self::DEFAULT_NAME, '/' ) . '/u' ] = $name;
				}
				if ( self::DEFAULT_SHORT_NAME !== $short ) {
					self::$replacements[ '/(?<![A-Za-z0-9_])' . preg_quote( self::DEFAULT_SHORT_NAME, '/' ) . '(?![A-Za-z0-9_])/u' ] = $short;
				}
			}

			return self::$replacements;
		}

		/**
		 * Forgets the cached replacement map (after the branding filters change).
		 */
		public static function reset() {
			self::$replacements = null;
		}

		/**
		 * Replaces the original product name (and the default names, when customised) in a translated string.
		 *
		 * @param string $translation Translated text.
		 * @return string
		 */
		public static function filter_text( $translation ) {
			if ( ! is_string( $translation )
				|| ( false === strpos( $translation, 'Advanced Custom Fields' )
					&& false === strpos( $translation, self::DEFAULT_SHORT_NAME )
					&& false === strpos( $translation, self::DEFAULT_NAME ) ) ) {
				return $translation;
			}

			$map = self::replacements();

			return (string) preg_replace( array_keys( $map ), array_values( $map ), $translation );
		}

		/**
		 * Safety net: links to the original vendor are already dropped at the source
		 * (see nextcf_external_url()), this hides any that a third-party add-on prints
		 * on this plugin's own screens. Other admin screens are left untouched.
		 */
		public static function admin_css() {
			wp_register_style( 'next-custom-fields-branding', false, array(), NEXTCF_PLUGIN_VERSION );
			wp_enqueue_style( 'next-custom-fields-branding' );
			wp_add_inline_style(
				'next-custom-fields-branding',
				'body.ncf-ui a[href*="advancedcustomfields.com"], body.ncf-ui a[href*="wpengine.com"] { display: none !important; }'
			);
		}
	}

	NextCF_Branding::init();

endif;
