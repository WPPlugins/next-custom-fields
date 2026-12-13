<?php
/**
 * Field group location rule "Block is / is not ...".
 *
 * @package NextCF
 */

namespace NextCF\Premium\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block location rule.
 */
class BlockLocation extends \NextCF_Location {

	/**
	 * Sets up the rule.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->name        = 'block';
		$this->label       = __( 'Block', 'next-custom-fields' );
		$this->category    = 'forms';
		$this->object_type = 'block';
	}

	/**
	 * Matches when fields are requested for the given block ("all" = any field-powered block).
	 *
	 * @param array $rule        Rule.
	 * @param array $screen      Screen args (block => name).
	 * @param array $field_group Field group.
	 * @return boolean
	 */
	public function match( $rule, $screen, $field_group ) {
		if ( empty( $screen['block'] ) ) {
			return false;
		}

		if ( 'all' === $rule['value'] ) {
			return '==' === $rule['operator'];
		}

		return $this->compare_to_rule( (string) $screen['block'], $rule );
	}

	/**
	 * Every field-powered block.
	 *
	 * @param array $rule Rule.
	 * @return array
	 */
	public function get_values( $rule ) {
		$values = array( 'all' => __( 'All', 'next-custom-fields' ) );
		foreach ( BlockRegistry::all() as $name => $block ) {
			$values[ $name ] = $block['title'];
		}
		return $values;
	}
}
