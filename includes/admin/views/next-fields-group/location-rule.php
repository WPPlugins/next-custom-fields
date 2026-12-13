<?php
/**
 * @package NextCF
 * @author  WP Engine
 *
 * Copyright (c) 2025 WP Engine (Advanced Custom Fields).
 * Modified by Next (Next Custom Fields).
 * Licensed under the GNU General Public License v2 or later.
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// vars
$prefix = 'nextcf_field_group[location][' . $rule['group'] . '][' . $rule['id'] . ']';
?>
<tr data-id="<?php echo esc_attr( $rule['id'] ); ?>">
	<td class="param">
		<?php

		// vars
		$choices = nextcf_get_location_rule_types();

		// array
		if ( is_array( $choices ) ) {
			nextcf_render_field_input(
				array(
					'type'    => 'select',
					'name'    => 'param',
					'prefix'  => $prefix,
					'value'   => $rule['param'],
					'choices' => $choices,
					'class'   => 'refresh-location-rule',
				)
			);
		}

		?>
	</td>
	<td class="operator">
		<?php

		// vars
		$choices = nextcf_get_location_rule_operators( $rule );


		// array
		if ( is_array( $choices ) ) {
			nextcf_render_field_input(
				array(
					'type'    => 'select',
					'name'    => 'operator',
					'prefix'  => $prefix,
					'value'   => $rule['operator'],
					'choices' => $choices,
				)
			);

			// custom
		} else {
			echo wp_kses( (string) $choices, 'nextcf' );
		}

		?>
	</td>
	<td class="value">
		<?php

		// vars
		$choices = nextcf_get_location_rule_values( $rule );


		// array
		if ( is_array( $choices ) ) {
			nextcf_render_field_input(
				array(
					'type'    => 'select',
					'name'    => 'value',
					'class'   => 'location-rule-value',
					'prefix'  => $prefix,
					'value'   => $rule['value'],
					'choices' => $choices,
				)
			);

			// custom
		} else {
			echo wp_kses( (string) $choices, 'nextcf' );
		}

		?>
	</td>
	<td class="add">
		<a href="#" class="button add-location-rule"><?php esc_html_e( 'and', 'next-custom-fields' ); ?></a>
	</td>
	<td class="remove">
		<a href="#" class="next-custom-fields-icon -minus remove-location-rule"></a>
	</td>
</tr>
