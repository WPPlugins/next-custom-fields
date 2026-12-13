<?php
/**
 * Options Pages module: settings screen, location rule and the generated admin pages.
 *
 * @package NextCF
 */

namespace NextCF\Premium\OptionsPages;

use NextCF\Premium\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options Pages module.
 */
final class OptionsPagesModule implements Module {

	/**
	 * Settings screen.
	 *
	 * @var SettingsScreen
	 */
	private $settings;

	/**
	 * Generated pages.
	 *
	 * @var AdminPages
	 */
	private $pages;

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'options_pages';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		$this->settings = new SettingsScreen();
		$this->settings->register();

		$this->pages = new AdminPages();
		$this->pages->register();

		add_action( 'nextcf/include_location_rules', array( $this, 'register_location_rule' ) );
	}

	/**
	 * Registers the "Options Page" location rule.
	 *
	 * @return void
	 */
	public function register_location_rule(): void {
		nextcf_register_location_type( OptionsPageLocation::class );
	}

	/**
	 * Settings screen instance.
	 *
	 * @return SettingsScreen
	 */
	public function settings(): SettingsScreen {
		return $this->settings;
	}

	/**
	 * Generated pages instance.
	 *
	 * @return AdminPages
	 */
	public function pages(): AdminPages {
		return $this->pages;
	}
}
