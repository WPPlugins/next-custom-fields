<?php
/**
 * Field group location rule "Options Page is / is not ...".
 *
 * @package NextCF
 */

namespace NextCF\Premium\OptionsPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options page location rule.
 */
class OptionsPageLocation extends \NextCF_Location {

	/**
	 * Sets up the rule.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->name        = 'options_page';
		$this->label       = __( 'Options Page', 'next-custom-fields' );
		$this->category    = 'forms';
		$this->object_type = 'option';
	}

	/**
	 * Matches when the screen being rendered is the given options page.
	 *
	 * @param array $rule        Rule.
	 * @param array $screen      Screen args (options_page => slug).
	 * @param array $field_group Field group.
	 * @return boolean
	 */
	public function match( $rule, $screen, $field_group ) {
		if ( empty( $screen['options_page'] ) ) {
			return false;
		}
		return $this->compare_to_rule( (string) $screen['options_page'], $rule );
	}

	/**
	 * Every registered options page.
	 *
	 * @param array $rule Rule.
	 * @return array
	 */
	public function get_values( $rule ) {
		$values = array();
		foreach ( PageRegistry::all() as $slug => $page ) {
			$values[ $slug ] = $page['menu_title'];
		}

		return $values ? $values : array( '' => __( 'No options pages exist yet', 'next-custom-fields' ) );
	}
}
