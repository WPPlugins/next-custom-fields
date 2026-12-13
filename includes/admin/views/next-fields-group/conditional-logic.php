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
$disabled = false;

// empty
if ( empty( $field['conditional_logic'] ) ) {
	$disabled                   = true;
	$field['conditional_logic'] = array(

		// group 0
		array(

			// rule 0
			array(),
		),
	);
}

?>
<div class="next-custom-fields-field next-custom-fields-field-true-false next-custom-fields-field-setting-conditional_logic" data-type="true_false" data-name="conditional_logic">
	<div class="next-custom-fields-conditional-toggle">
		<div class="next-custom-fields-label">
			<?php $nextcf_label_for = nextcf_idify( $field['prefix'] . '[conditional_logic]' ); ?>
			<label for="<?php echo esc_attr( $nextcf_label_for ); ?>"><?php esc_html_e( 'Conditional Logic', 'next-custom-fields' ); ?></label>
		</div>
		<div class="next-custom-fields-input">
			<?php

			nextcf_render_field_input(
				array(
					'type'   => 'true_false',
					'name'   => 'conditional_logic',
					'prefix' => $field['prefix'],
					'value'  => $disabled ? 0 : 1,
					'ui'     => 1,
					'class'  => 'conditions-toggle',
				)
			);

			?>

		</div>
	</div>
	<div class="rule-groups" 
	<?php
	if ( $disabled ) {
		echo ' style="display:none"';
	}
	?>
	>
		<?php
		foreach ( $field['conditional_logic'] as $group_id => $group ) :

			// validate
			if ( empty( $group ) ) {
				continue;
			}


			// vars
			// $group_id must be completely different to $rule_id to avoid JS issues
			$group_id = "group_{$group_id}";
			$h4       = ( $group_id == 'group_0' ) ? __( 'Show this field if', 'next-custom-fields' ) : __( 'or', 'next-custom-fields' );

			?>
			<div class="rule-group" data-id="<?php echo esc_attr( $group_id ); ?>">

				<h4><?php echo esc_html( $h4 ); ?></h4>

				<table class="next-custom-fields-table -clear">
					<tbody>
					<?php
					foreach ( $group as $rule_id => $rule ) :

						// valid rule
						$rule = wp_parse_args(
							$rule,
							array(
								'field'    => '',
								'operator' => '',
								'value'    => '',
							)
						);


						// vars
						// $group_id must be completely different to $rule_id to avoid JS issues
						$rule_id = "rule_{$rule_id}";
						$prefix  = "{$field['prefix']}[conditional_logic][{$group_id}][{$rule_id}]";

						// data attributes
						$attributes = array(
							'data-id'       => $rule_id,
							'data-field'    => $rule['field'],
							'data-operator' => $rule['operator'],
							'data-value'    => $rule['value'],
						);

						?>
						<tr class="rule" <?php echo nextcf_esc_attrs( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>
							<td class="param">
								<?php

								nextcf_render_field_input(
									array(
										'type'     => 'select',
										'prefix'   => $prefix,
										'name'     => 'field',
										'class'    => 'condition-rule-field',
										'disabled' => $disabled,
										'value'    => $rule['field'],
										'choices'  => array(
											$rule['field'] => $rule['field'],
										),
									)
								);

								?>
							</td>
							<td class="operator">
								<?php

								nextcf_render_field_input(
									array(
										'type'     => 'select',
										'prefix'   => $prefix,
										'name'     => 'operator',
										'class'    => 'condition-rule-operator',
										'disabled' => $disabled,
										'value'    => $rule['operator'],
										'choices'  => array(
											$rule['operator'] => $rule['operator'],
										),
									)
								);

								?>
							</td>
							<td class="value">
								<?php
								$conditional_field = nextcf_get_field_object( $rule['field'] );

								/**
								 * Filters the choices available for a conditional logic rule.
								 *
								 * @since 6.3.0
								 *
								 * @param array $choices The available choices.
								 * @param array $conditional_field The field object for the conditional field.
								 * @param mixed $value The value of the rule.
								 */
								$choices = apply_filters( 'nextcf/conditional_logic/choices', array( $rule['value'] => $rule['value'] ), $conditional_field, $rule['value'] );

								nextcf_render_field_input(
									array(
										'type'     => 'select',
										'prefix'   => $prefix,
										'name'     => 'value',
										'class'    => 'condition-rule-value',
										'disabled' => $disabled,
										'value'    => $rule['value'],
										'choices'  => $choices,
									)
								);
								?>
							</td>
							<td class="add">
								<a href="#" class="button add-conditional-rule"><?php esc_html_e( 'and', 'next-custom-fields' ); ?></a>
							</td>
							<td class="remove">
								<a href="#" class="next-custom-fields-icon -minus remove-conditional-rule"></a>
							</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

			</div>
		<?php endforeach; ?>

		<h4><?php esc_html_e( 'or', 'next-custom-fields' ); ?></h4>

		<a href="#" class="button add-conditional-group"><?php esc_html_e( 'Add rule group', 'next-custom-fields' ); ?></a>
	</div>							
</div>
