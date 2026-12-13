<?php
/**
 * Next Custom Fields admin theme: design tokens, scoping body classes and the
 * stylesheets / script that restyle the plugin screens and field inputs.
 *
 * The original (minified) stylesheets stay untouched; the theme loads after them
 * and only applies under the body classes added here.
 *
 * @package NextCF
 */

namespace NextCF\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin theme bootstrap.
 */
final class Theme {

	/**
	 * Body class on the plugin's own admin screens.
	 */
	const SCREEN_CLASS = 'ncf-ui';

	/**
	 * Body class on screens that show field inputs (post, term, user, options page...).
	 */
	const INPUTS_CLASS = 'ncf-inputs';

	/**
	 * Plugin admin pages that are not internal post type screens.
	 */
	const PLUGIN_PAGES = array( 'next-custom-fields-tools', 'next-custom-fields-settings-updates' );

	/**
	 * Whether field inputs were enqueued on this request.
	 *
	 * @var bool
	 */
	private static $inputs = false;

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public static function boot(): void {
		add_filter( 'admin_body_class', array( __CLASS__, 'admin_body_class' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ), 30 );
		add_action( 'nextcf/input/admin_enqueue_scripts', array( __CLASS__, 'enqueue_inputs' ) );
	}

	/**
	 * Default design tokens (CSS custom properties without the "--ncf-" prefix).
	 *
	 * @return array<string, string>
	 */
	public static function default_tokens(): array {
		return array(
			'accent'        => '#5b4cdb',
			'accent-600'    => '#4a3cc4',
			'accent-700'    => '#3c2fa6',
			'accent-50'     => '#f3f1ff',
			'accent-100'    => '#e7e3ff',
			'accent-200'    => '#cfc8fb',
			'accent-2'      => '#a855f7',
			'bg'            => '#f5f6fb',
			'card'          => '#ffffff',
			'surface-2'     => '#f8f9fc',
			'surface-3'     => '#f0f2f7',
			'border'        => '#e6e8f0',
			'border-strong' => '#d5d9e4',
			'heading'       => '#151a30',
			'text'          => '#2b3046',
			'text-2'        => '#454b66',
			'muted'         => '#6b7088',
			'muted-2'       => '#9aa0b5',
			'success'       => '#12a26b',
			'warning'       => '#d98a00',
			'danger'        => '#d92d4f',
			'radius'        => '12px',
			'radius-sm'     => '8px',
			'shadow'        => '0 1px 2px rgba(21, 26, 48, 0.05), 0 4px 16px rgba(21, 26, 48, 0.06)',
			'shadow-lg'     => '0 12px 40px rgba(21, 26, 48, 0.16)',
		);
	}

	/**
	 * Design tokens after the `nextcf/theme/tokens` filter.
	 *
	 * Example: add_filter( 'nextcf/theme/tokens', fn( $t ) => array_merge( $t, array( 'accent' => '#e11d48' ) ) );
	 *
	 * @return array<string, string>
	 */
	public static function tokens(): array {
		$tokens = apply_filters( 'nextcf/theme/tokens', self::default_tokens() );
		$clean  = array();

		foreach ( (array) $tokens as $name => $value ) {
			$name  = preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) $name ) );
			$value = trim( wp_strip_all_tags( (string) $value ) );
			if ( '' !== $name && '' !== $value && false === strpbrk( $value, '{};<>' ) ) {
				$clean[ $name ] = $value;
			}
		}

		return $clean;
	}

	/**
	 * Tokens as a CSS rule for both scopes.
	 *
	 * @return string
	 */
	public static function tokens_css(): string {
		$lines = array();
		foreach ( self::tokens() as $name => $value ) {
			$lines[] = "--ncf-{$name}:{$value};";
		}

		return 'body.' . self::SCREEN_CLASS . ',body.' . self::INPUTS_CLASS . '{' . implode( '', $lines ) . '}';
	}

	/**
	 * Whether the current admin screen belongs to the plugin.
	 *
	 * @return bool
	 */
	public static function is_plugin_screen(): bool {
		if ( ! is_admin() ) {
			return false;
		}

		if ( function_exists( 'nextcf_is_nextcf_admin_screen' ) && nextcf_is_nextcf_admin_screen() ) {
			return true;
		}

		global $plugin_page;
		$page = is_string( $plugin_page ) ? $plugin_page : '';

		return in_array( $page, self::PLUGIN_PAGES, true );
	}

	/**
	 * Adds the scoping body classes.
	 *
	 * @param string $classes Space separated classes.
	 * @return string
	 */
	public static function admin_body_class( $classes ): string {
		$classes = (string) $classes;

		if ( self::is_plugin_screen() ) {
			$classes .= ' ' . self::SCREEN_CLASS;
		}
		if ( self::$inputs || self::is_plugin_screen() ) {
			$classes .= ' ' . self::INPUTS_CLASS;

			/**
			 * Whether to use the dark variant of the theme tokens (see assets/theme/tokens.css).
			 *
			 * @param bool $dark Default false.
			 */
			if ( apply_filters( 'nextcf/theme/dark', false ) ) {
				$classes .= ' ncf-dark';
			}
		}

		return $classes;
	}

	/**
	 * URL + version of a theme asset.
	 *
	 * @param string $file File inside assets/theme/.
	 * @return array{0: string, 1: string}
	 */
	private static function asset( string $file ): array {
		$path    = NEXTCF_PATH . 'assets/theme/' . $file;
		$version = NEXTCF_VERSION . '-' . ( is_readable( $path ) ? (string) filemtime( $path ) : '0' );

		return array( nextcf_get_url( 'assets/theme/' . $file ), $version );
	}

	/**
	 * Enqueues a theme stylesheet after the given (registered) handles.
	 *
	 * @param string   $handle Handle.
	 * @param string   $file   File in assets/theme/.
	 * @param string[] $after  Handles it must load after (unregistered ones are ignored).
	 * @return void
	 */
	private static function style( string $handle, string $file, array $after ): void {
		// Only handles already on the page: a registered-but-unused dependency would load it.
		$deps = array_values( array_filter( $after, static fn( $dep ) => wp_style_is( $dep, 'enqueued' ) ) );
		list( $url, $ver ) = self::asset( $file );
		wp_enqueue_style( $handle, $url, $deps, $ver );
	}

	/**
	 * Enqueues the colour layer of an original stylesheet, only when that stylesheet is used.
	 *
	 * @param string   $handle   Handle.
	 * @param string   $file     File in assets/theme/.
	 * @param string   $original Original stylesheet handle.
	 * @param string[] $after    Handles it must load after.
	 * @return bool Whether it was enqueued.
	 */
	private static function color_layer( string $handle, string $file, string $original, array $after ): bool {
		if ( ! wp_style_is( $original, 'enqueued' ) && ! wp_style_is( $original, 'done' ) ) {
			return false;
		}
		self::style( $handle, $file, array_merge( array( $original ), $after ) );
		return true;
	}

	/**
	 * Plugin screens: tokens, colour layers (in the original global -> input -> group
	 * order), the theme and the UX script.
	 *
	 * @return void
	 */
	public static function enqueue_admin(): void {
		if ( ! self::is_plugin_screen() ) {
			return;
		}

		self::$inputs = true;

		// Tokens first, then the colour layers in the original global -> input -> group order.
		$originals = array( 'next-custom-fields-global', 'next-custom-fields-input', 'next-custom-fields-group' );
		self::style( 'next-custom-fields-tokens', 'tokens.css', $originals );
		wp_add_inline_style( 'next-custom-fields-tokens', self::tokens_css() );

		$last = array( 'next-custom-fields-tokens' );
		foreach ( array( 'global', 'input', 'group' ) as $part ) {
			$handle = "next-custom-fields-colors-{$part}";
			if ( self::color_layer( $handle, "colors-{$part}.css", "next-custom-fields-{$part}", $last ) ) {
				$last = array( $handle );
			}
		}

		self::style( 'next-custom-fields-theme-input', 'theme-input.css', $last );
		self::style( 'next-custom-fields-theme', 'theme.css', array( 'next-custom-fields-theme-input' ) );

		self::enqueue_ux();
	}

	/**
	 * The UX script (also used on options pages for the "Code" dialog).
	 *
	 * @return void
	 */
	public static function enqueue_ux(): void {
		if ( wp_script_is( 'next-custom-fields-theme-ux', 'enqueued' ) ) {
			return;
		}
		list( $url, $ver ) = self::asset( 'ux.js' );
		wp_enqueue_script( 'next-custom-fields-theme-ux', $url, array( 'jquery' ), $ver, true );
		wp_localize_script( 'next-custom-fields-theme-ux', 'nextcfUx', UX::script_data() );
	}

	/**
	 * Screens that show field inputs (post, term, user, options page...).
	 * Plugin screens are handled by enqueue_admin().
	 *
	 * @return void
	 */
	public static function enqueue_inputs(): void {
		self::$inputs = true;

		if ( self::is_plugin_screen() || wp_style_is( 'next-custom-fields-theme-input', 'enqueued' ) ) {
			return;
		}

		self::style( 'next-custom-fields-tokens', 'tokens.css', array( 'next-custom-fields-input' ) );
		wp_add_inline_style( 'next-custom-fields-tokens', self::tokens_css() );
		$last = array( 'next-custom-fields-tokens' );
		if ( self::color_layer( 'next-custom-fields-colors-input', 'colors-input.css', 'next-custom-fields-input', $last ) ) {
			$last = array( 'next-custom-fields-colors-input' );
		}
		self::style( 'next-custom-fields-theme-input', 'theme-input.css', $last );
	}
}
