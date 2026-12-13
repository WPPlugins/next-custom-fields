<?php
/**
 * Registers premium-module scripts/styles. Modules enqueue them only while
 * rendering a field that needs them, so unrelated screens never load them.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asset helper.
 */
final class Assets {

	/**
	 * Handle of the shared helper script (window.nextcfPremium).
	 */
	const COMMON = 'next-custom-fields-premium-common';

	/**
	 * Registers the shared helper script used by several field scripts.
	 *
	 * @return void
	 */
	public static function register_common(): void {
		self::register_script( self::COMMON, 'common.js', array( 'next-custom-fields-input' ) );
	}

	/**
	 * Registers a script from assets/premium/.
	 *
	 * @param string   $handle Script handle.
	 * @param string   $file   File name inside assets/premium/.
	 * @param string[] $deps   Dependencies.
	 * @return void
	 */
	public static function register_script( string $handle, string $file, array $deps ): void {
		wp_register_script( $handle, self::url( $file ), $deps, self::version( $file ), true );
	}

	/**
	 * Registers a stylesheet from assets/premium/.
	 *
	 * @param string   $handle Style handle.
	 * @param string   $file   File name inside assets/premium/.
	 * @param string[] $deps   Dependencies.
	 * @return void
	 */
	public static function register_style( string $handle, string $file, array $deps = array() ): void {
		wp_register_style( $handle, self::url( $file ), $deps, self::version( $file ) );
	}

	/**
	 * Public URL of a premium asset.
	 *
	 * @param string $file File name.
	 * @return string
	 */
	private static function url( string $file ): string {
		return nextcf_get_url( 'assets/premium/' . $file );
	}

	/**
	 * Cache-busting version: plugin version + file modification time.
	 *
	 * @param string $file File name.
	 * @return string
	 */
	private static function version( string $file ): string {
		$path  = NEXTCF_PATH . 'assets/premium/' . $file;
		$mtime = file_exists( $path ) ? (string) filemtime( $path ) : '0';
		return NEXTCF_PLUGIN_VERSION . '.' . $mtime;
	}
}
