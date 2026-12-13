<?php
/**
 * Boots the Next Custom Fields premium modules.
 *
 * @package NextCF
 */

namespace NextCF\Premium;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Module registry.
 */
final class Modules {

	/**
	 * Module classes, in load order. Each entry is added when its feature is complete.
	 *
	 * @var string[]
	 */
	const MODULES = array(
		Repeater\RepeaterModule::class,
		Gallery\GalleryModule::class,
		FlexibleContent\FlexibleContentModule::class,
		CloneField\CloneModule::class,
		OptionsPages\OptionsPagesModule::class,
		Blocks\BlocksModule::class,
	);

	/**
	 * Booted module instances keyed by slug.
	 *
	 * @var Module[]
	 */
	private static $booted = array();

	/**
	 * Instantiates and registers every enabled module. Safe to call more than once.
	 *
	 * @return void
	 */
	public static function boot(): void {
		if ( ! has_action( 'init', array( Shared\Assets::class, 'register_common' ) ) ) {
			add_action( 'init', array( Shared\Assets::class, 'register_common' ), 9 );
		}

		foreach ( self::MODULES as $class ) {
			$module = new $class();
			$slug   = $module->slug();

			if ( isset( self::$booted[ $slug ] ) ) {
				continue;
			}

			/**
			 * Filters whether a premium module is enabled.
			 *
			 * @param bool   $enabled Default true.
			 * @param string $slug    Module slug, e.g. "repeater".
			 */
			if ( ! apply_filters( 'nextcf/module_enabled', true, $slug ) ) {
				continue;
			}

			$module->register();
			self::$booted[ $slug ] = $module;
		}
	}

	/**
	 * Returns a booted module, or null when it is disabled / unknown.
	 *
	 * @param string $slug Module slug.
	 * @return Module|null
	 */
	public static function get( string $slug ): ?Module {
		return self::$booted[ $slug ] ?? null;
	}
}
