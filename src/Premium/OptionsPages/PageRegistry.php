<?php
/**
 * Collects and normalises options page definitions.
 *
 * Sources:
 *  - pages created on the "Options Pages" screen (published posts of SettingsScreen::POST_TYPE);
 *  - pages added in code through the `nextcf/options_pages` filter.
 *
 * Each page stores its values in wp_options under its own storage ID ("post_id"), e.g.
 * storage ID "nextcf_site_settings" -> option "nextcf_site_settings_footer_text", so pages never overwrite
 * each other unless they are deliberately given the same storage ID (e.g. the shared "options").
 *
 * @package NextCF
 */

namespace NextCF\Premium\OptionsPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options page registry.
 */
final class PageRegistry {

	/**
	 * Built-in admin menus a page may be placed under.
	 */
	const CORE_PARENTS = array(
		'index.php',
		'edit.php',
		'upload.php',
		'edit.php?post_type=page',
		'edit-comments.php',
		'themes.php',
		'plugins.php',
		'users.php',
		'tools.php',
		'options-general.php',
	);

	/**
	 * Capabilities offered on the settings screen.
	 */
	const CAPABILITIES = array( 'manage_options', 'edit_theme_options', 'edit_others_posts', 'publish_posts', 'edit_posts' );

	/**
	 * Storage ID prefix used before 1.0 ("next_fields_site_settings"); still accepted as is.
	 */
	const LEGACY_PREFIX = 'next_fields_';

	/**
	 * Memoised pages (keyed by slug), null when not built yet.
	 *
	 * @var array|null
	 */
	private static $pages = null;

	/**
	 * Forgets the memoised list (after a page is saved / deleted).
	 *
	 * @return void
	 */
	public static function flush(): void {
		self::$pages = null;
	}

	/**
	 * Defaults of one page.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'slug'        => '',
			'page_title'  => '',
			'menu_title'  => '',
			'parent'      => '',
			'capability'  => 'manage_options',
			'icon'        => 'dashicons-admin-generic',
			'position'    => null,
			'post_id'     => '',
			'autoload'    => false,
			'description' => '',
			'source'      => 'code',
			'ui_id'       => 0,
		);
	}

	/**
	 * All pages keyed by slug, in menu order (top-level pages first).
	 *
	 * @return array<string, array>
	 */
	public static function all(): array {
		if ( null !== self::$pages ) {
			return self::$pages;
		}

		$raw = self::ui_pages();

		/**
		 * Adds or changes options pages from code.
		 *
		 * @param array[] $pages Page definitions (slug, page_title, menu_title, parent, capability,
		 *                       icon, position, post_id, autoload, description).
		 */
		$raw = (array) apply_filters( 'nextcf/options_pages', $raw );

		$pages = array();
		foreach ( $raw as $page ) {
			$page = self::normalize( is_array( $page ) ? $page : array() );
			if ( '' === $page['slug'] || isset( $pages[ $page['slug'] ] ) ) {
				continue; // Invalid, or a later duplicate of an existing slug.
			}
			$pages[ $page['slug'] ] = $page;
		}

		self::$pages = self::resolve_parents( $pages );
		return self::$pages;
	}

	/**
	 * One page by slug.
	 *
	 * @param string $slug Page slug.
	 * @return array|null
	 */
	public static function get( string $slug ): ?array {
		$pages = self::all();
		return $pages[ $slug ] ?? null;
	}

	/**
	 * Pages created on the settings screen.
	 *
	 * @return array[]
	 */
	private static function ui_pages(): array {
		if ( ! post_type_exists( SettingsScreen::POST_TYPE ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'              => SettingsScreen::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$pages = array();
		foreach ( $posts as $post ) {
			$config               = (array) get_post_meta( $post->ID, SettingsScreen::META_KEY, true );
			$config['page_title'] = $post->post_title;
			$config['source']     = 'ui';
			$config['ui_id']      = $post->ID;
			$pages[]              = $config;
		}

		return $pages;
	}

	/**
	 * Normalises one definition.
	 *
	 * @param array $page Raw definition.
	 * @return array
	 */
	public static function normalize( array $page ): array {
		$page = array_merge( self::defaults(), $page );

		$page['page_title'] = trim( wp_strip_all_tags( (string) $page['page_title'] ) );
		$page['menu_title'] = trim( wp_strip_all_tags( (string) $page['menu_title'] ) );
		$page['slug']       = self::sanitize_slug( '' !== (string) $page['slug'] ? (string) $page['slug'] : $page['menu_title'] . ' ' . $page['page_title'] );

		if ( '' === $page['page_title'] ) {
			$page['page_title'] = '' !== $page['menu_title'] ? $page['menu_title'] : __( 'Options', 'next-custom-fields' );
		}
		if ( '' === $page['menu_title'] ) {
			$page['menu_title'] = $page['page_title'];
		}

		$page['parent']      = sanitize_text_field( (string) $page['parent'] );
		$page['capability']  = self::sanitize_capability( (string) $page['capability'] );
		$page['icon']        = self::sanitize_icon( (string) $page['icon'] );
		$page['position']    = is_numeric( $page['position'] ) ? (float) $page['position'] : null;
		$page['autoload']    = ! empty( $page['autoload'] );
		$page['description'] = trim( wp_strip_all_tags( (string) $page['description'] ) );
		$page['ui_id']       = (int) $page['ui_id'];
		$page['source']      = 'ui' === $page['source'] ? 'ui' : 'code';
		$page['post_id']     = self::storage_id( (string) $page['post_id'], $page['slug'] );

		return $page;
	}

	/**
	 * Lowercase letters, digits, dashes and underscores.
	 *
	 * @param string $slug Raw slug or title.
	 * @return string
	 */
	public static function sanitize_slug( string $slug ): string {
		$slug = strtolower( remove_accents( trim( $slug ) ) );
		$slug = (string) preg_replace( '/[^a-z0-9_\-]+/', '-', $slug );
		return trim( $slug, '-_' );
	}

	/**
	 * A capability name (letters, digits, underscores); falls back to manage_options.
	 *
	 * @param string $capability Raw capability.
	 * @return string
	 */
	public static function sanitize_capability( string $capability ): string {
		$capability = strtolower( trim( $capability ) );
		return preg_match( '/^[a-z0-9_]+$/', $capability ) ? $capability : 'manage_options';
	}

	/**
	 * A dashicons class, an http(s) / data:image URL, or "none".
	 *
	 * @param string $icon Raw icon.
	 * @return string
	 */
	public static function sanitize_icon( string $icon ): string {
		$icon = trim( $icon );
		if ( preg_match( '/^dashicons-[a-z0-9\-]+$/', $icon ) || 'none' === $icon ) {
			return $icon;
		}
		if ( 0 === strpos( $icon, 'data:image/svg+xml;base64,' ) ) {
			return $icon;
		}
		// Only real http(s) URLs: esc_url_raw() alone would turn any text into "http://text".
		if ( preg_match( '#^https?://[^\s<>"\']+$#i', $icon ) ) {
			$url = esc_url_raw( $icon, array( 'http', 'https' ) );
			if ( '' !== $url ) {
				return $url;
			}
		}
		return 'dashicons-admin-generic';
	}

	/**
	 * Storage ID for a page: the requested one (or one derived from the slug), adjusted until
	 * the field framework reads it as an option prefix of its own. Some shapes are claimed by
	 * other object types ("block_x", "site_2", "category_5", "post_12"...).
	 *
	 * @param string $requested Requested storage ID ('' = derive from slug).
	 * @param string $slug      Page slug.
	 * @return string
	 */
	public static function storage_id( string $requested, string $slug ): string {
		$requested = strtolower( trim( $requested ) );
		if ( in_array( $requested, array( 'option', 'options' ), true ) ) {
			return 'options';
		}

		// Every ID except the shared "options" is namespaced ("nextcf_site_settings"), so option names
		// can never land on WordPress core or other plugins' options (e.g. "wp" + "user_roles").
		$base = '' !== $requested ? $requested : str_replace( '-', '_', $slug );
		$base = trim( (string) preg_replace( '/[^a-z0-9_]+/', '_', $base ), '_' );
		// IDs saved before the prefix became "nextcf_" keep their "next_fields_" prefix (their values live there).
		if ( 0 !== strpos( $base, 'nextcf_' ) && 0 !== strpos( $base, self::LEGACY_PREFIX ) ) {
			$base = 'nextcf_' . $base;
		}
		if ( 'nextcf_' === $base || 'nextcf' === trim( $base, '_' ) ) {
			$base = 'nextcf_options_page';
		}

		foreach ( array( $base, $base . '_options', 'nextcf_' . $base . '_options' ) as $candidate ) {
			if ( self::is_own_option_prefix( $candidate ) ) {
				return $candidate;
			}
		}

		return 'nextcf_page_' . substr( md5( $base ), 0, 10 ) . '_options';
	}

	/**
	 * Whether the framework decodes $id as an option whose prefix is exactly $id.
	 *
	 * @param string $id Candidate storage ID.
	 * @return boolean
	 */
	public static function is_own_option_prefix( string $id ): bool {
		$decoded = nextcf_decode_post_id( $id );
		return 'option' === $decoded['type'] && $id === (string) $decoded['id'];
	}

	/**
	 * Validates parents: built-in menus, or another (top-level) options page. A page whose
	 * parent is itself a sub page is attached to that page's parent (WordPress menus have
	 * two levels); unknown or self parents make the page top-level. Top-level pages first.
	 *
	 * @param array<string, array> $pages Pages keyed by slug.
	 * @return array<string, array>
	 */
	private static function resolve_parents( array $pages ): array {
		foreach ( $pages as $slug => $page ) {
			$parent = $page['parent'];

			if ( '' === $parent || $parent === $slug ) {
				$pages[ $slug ]['parent'] = '';
				continue;
			}

			if ( in_array( $parent, self::CORE_PARENTS, true ) || 0 === strpos( $parent, 'edit.php?post_type=' ) ) {
				continue;
			}

			if ( isset( $pages[ $parent ] ) ) {
				$grand = $pages[ $parent ]['parent'];
				if ( '' !== $grand && $grand !== $slug ) {
					$pages[ $slug ]['parent'] = isset( $pages[ $grand ] ) || in_array( $grand, self::CORE_PARENTS, true ) ? $grand : '';
				}
				continue;
			}

			$pages[ $slug ]['parent'] = '';
		}

		// Final pass: a parent that ended up being a sub page itself (cycles) -> top-level.
		foreach ( $pages as $slug => $page ) {
			$parent = $page['parent'];
			if ( isset( $pages[ $parent ] ) && '' !== $pages[ $parent ]['parent'] ) {
				$pages[ $slug ]['parent'] = '';
			}
		}

		uasort(
			$pages,
			static function ( $a, $b ) {
				return (int) ( '' !== $a['parent'] ) <=> (int) ( '' !== $b['parent'] );
			}
		);

		return $pages;
	}

	/**
	 * Parent choices for the settings screen.
	 *
	 * @param string $exclude Slug of the page being edited.
	 * @return array<string, string>
	 */
	public static function parent_choices( string $exclude = '' ): array {
		$choices = array(
			''                        => __( 'Top-level menu item', 'next-custom-fields' ),
			'index.php'               => __( 'Dashboard', 'next-custom-fields' ),
			'edit.php'                => __( 'Posts', 'next-custom-fields' ),
			'upload.php'              => __( 'Media', 'next-custom-fields' ),
			'edit.php?post_type=page' => __( 'Pages', 'next-custom-fields' ),
			'themes.php'              => __( 'Appearance', 'next-custom-fields' ),
			'plugins.php'             => __( 'Plugins', 'next-custom-fields' ),
			'users.php'               => __( 'Users', 'next-custom-fields' ),
			'tools.php'               => __( 'Tools', 'next-custom-fields' ),
			'options-general.php'     => __( 'Settings', 'next-custom-fields' ),
		);

		foreach ( self::all() as $slug => $page ) {
			if ( $slug !== $exclude && '' === $page['parent'] ) {
				/* translators: %s: options page title */
				$choices[ $slug ] = sprintf( __( 'Options page: %s', 'next-custom-fields' ), $page['menu_title'] );
			}
		}

		return $choices;
	}
}
