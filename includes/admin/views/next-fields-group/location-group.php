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
?>
<div class="rule-group" data-id="<?php echo esc_attr( $group_id ); ?>">

	<h4><?php echo ( $group_id == 'group_0' ) ? esc_html__( 'Show this field group if', 'next-custom-fields' ) : esc_html__( 'or', 'next-custom-fields' ); ?></h4>
	
	<table class="next-custom-fields-table -clear">
		<tbody>
			<?php
			foreach ( $group as $i => $rule ) :

				// validate rule
				$rule = nextcf_validate_location_rule( $rule );

				// append id and group
				$rule['id']    = "rule_{$i}";
				$rule['group'] = $group_id;

				// view
				nextcf_get_view(
					'next-fields-group/location-rule',
					array(
						'rule' => $rule,
					)
				);
			endforeach;
			?>
		</tbody>
	</table>
	
</div>
