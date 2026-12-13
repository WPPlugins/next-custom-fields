<?php
/**
 * Contract for a Next Custom Fields premium module.
 *
 * @package NextCF
 */

namespace NextCF\Premium;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A self-contained premium feature (field type, admin screen, block system...).
 */
interface Module {

	/**
	 * Unique module slug, used for the enable/disable filter.
	 *
	 * @return string
	 */
	public function slug(): string;

	/**
	 * Registers the module's WordPress / field-framework hooks.
	 * Called once, while the plugin is loading (before `init`).
	 *
	 * @return void
	 */
	public function register(): void;
}
