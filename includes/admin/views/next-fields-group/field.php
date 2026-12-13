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

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included template file.

// Define input name prefix using unique identifier.
$input_prefix = 'nextcf_fields[' . $field['ID'] . ']';
$input_id     = nextcf_idify( $input_prefix );

// Update field props.
$field['prefix'] = $input_prefix;

// Elements.
$div_attrs = array(
	'class'     => 'next-custom-fields-field-object next-custom-fields-field-object-' . nextcf_slugify( $field['type'] ),
	'data-id'   => $field['ID'],
	'data-key'  => $field['key'],
	'data-type' => $field['type'],
);

// Add additional class if the field is an endpoint.
if ( isset( $field['endpoint'] ) && $field['endpoint'] ) {
	$div_attrs['class'] .= ' next-custom-fields-field-is-endpoint';
}


// Misc template vars.
$field_label          = nextcf_get_field_label( $field, 'admin' );
$field_type_label     = nextcf_get_field_type_label( $field['type'] );
$field_type_supports  = nextcf_get_field_type_prop( $field['type'], 'supports' );
$inactive_field_class = '';
$inactive_field_title = '';

if ( ! isset( $num_field_groups ) ) {
	$num_field_groups = 0;
}

$conditional_logic_class = $conditional_logic_text = '';
if ( isset( $field['conditional_logic'] ) && is_array( $field['conditional_logic'] ) && count( $field['conditional_logic'] ) > 0 ) {
	$conditional_logic_class = ' is-enabled';
	$conditional_logic_text  = __( 'Active', 'next-custom-fields' );
}

?>
<div <?php echo nextcf_esc_attrs( $div_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>

	<div class="meta">
		<?php
		$meta_inputs = array(
			'ID'         => $field['ID'],
			'key'        => $field['key'],
			'parent'     => $field['parent'],
			'menu_order' => $i,
			'save'       => '',
		);
		foreach ( $meta_inputs as $k => $v ) :
			nextcf_hidden_input(
				array(
					'name'  => $input_prefix . '[' . $k . ']',
					'value' => $v,
					'id'    => $input_id . '-' . $k,
				)
			);
		endforeach;
		?>
	</div>

	<div class="handle">
		<ul class="next-custom-fields-hl next-custom-fields-tbody">
			<li class="li-field-order">
				<span class="next-custom-fields-icon next-custom-fields-sortable-handle" title="<?php esc_attr_e( 'Drag to reorder', 'next-custom-fields' ); ?>"><?php echo intval( $i + 1 ); ?></span>
			</li>
			<li class="li-field-label">
				<strong class="<?php echo esc_attr( $inactive_field_class ); ?>" title="<?php echo esc_attr( $inactive_field_title ); ?>">
					<a class="edit-field" title="<?php esc_attr_e( 'Edit field', 'next-custom-fields' ); ?>" href="#"><?php echo wp_kses( $field_label, 'nextcf' ); ?></a>
				</strong>
				<div class="row-options">
					<a class="edit-field" title="<?php esc_attr_e( 'Edit field', 'next-custom-fields' ); ?>" href="#"><?php esc_html_e( 'Edit', 'next-custom-fields' ); ?></a>
					<a class="ncf-code-field" title="<?php esc_attr_e( 'Show the code to use this field in your theme', 'next-custom-fields' ); ?>" href="#">&lt;/&gt; <?php esc_html_e( 'Code', 'next-custom-fields' ); ?></a>
					<a class="duplicate-field" title="<?php esc_attr_e( 'Duplicate field', 'next-custom-fields' ); ?>" href="#"><?php esc_html_e( 'Duplicate', 'next-custom-fields' ); ?></a>
					<?php if ( $num_field_groups > 1 ) : ?>
					<a class="move-field" title="<?php esc_attr_e( 'Move field to another group', 'next-custom-fields' ); ?>" href="#"><?php esc_html_e( 'Move', 'next-custom-fields' ); ?></a>
					<?php endif; ?>
					<a class="delete-field" title="<?php esc_attr_e( 'Delete field', 'next-custom-fields' ); ?>" href="#"><?php esc_html_e( 'Delete', 'next-custom-fields' ); ?></a>
				</div>
			</li>
			<li class="li-field-name"><span class="copyable"><?php echo esc_html( $field['name'] ); ?></span></li>
			<li class="li-field-key"><span class="copyable"><?php echo esc_html( $field['key'] ); ?></span></li>
			<li class="li-field-type">
				<i class="field-type-icon field-type-icon-<?php echo esc_attr( nextcf_slugify( $field['type'] ) ); ?>"></i>
				<span class="field-type-label">
					<?php echo wp_kses( $field_type_label, 'nextcf' ); ?>
				</span>
			</li>
		</ul>
	</div>

	<div class="settings">
		<div class="next-custom-fields-field-editor">
			<div class="next-custom-fields-field-settings next-custom-fields-fields">

				<?php
				foreach ( nextcf_get_combined_field_type_settings_tabs() as $tab_key => $tab_label ) {
					$field_to_render = array(
						'type'          => 'tab',
						'label'         => $tab_label,
						'key'           => 'nextcf_field_settings_tabs',
						'settings-type' => $tab_key,
					);

					if ( $tab_key === 'conditional_logic' ) {
						$field_to_render['label'] = __( 'Conditional Logic', 'next-custom-fields' ) . '<i class="conditional-logic-badge' . $conditional_logic_class . '">' . $conditional_logic_text . '</i>';
					}

					nextcf_render_field_wrap( $field_to_render );
					?>
					<?php
					$wrapper_class = str_replace( '_', '-', $tab_key );
					?>
					<div class="next-custom-fields-field-settings-main next-custom-fields-field-settings-main-<?php echo esc_attr( $wrapper_class ); ?>">
						<?php
						switch ( $tab_key ) {
							case 'general':
								$field_type_select_class = 'field-type';
								if ( ! apply_filters( 'nextcf/field_group/enable_field_type_select2', true ) ) {
									$field_type_select_class .= ' disable-select2';
								}
								// type
								nextcf_render_field_setting(
									$field,
									array(
										'label'        => __( 'Field Type', 'next-custom-fields' ),
										'instructions' => '',
										'type'         => 'select',
										'name'         => 'type',
										'choices'      => nextcf_get_grouped_field_types(),
										'class'        => $field_type_select_class,
									),
									true
								);

								if ( apply_filters( 'nextcf/field_group/enable_field_browser', true ) ) {
									?>
									<div class="next-custom-fields-field next-custom-fields-field-setting-browse-fields" data-append="type">
										<div class="next-custom-fields-input">
											<button class="next-custom-fields-btn browse-fields">
												<i class="next-custom-fields-icon next-custom-fields-icon-dots-grid"></i>
												<?php esc_html_e( 'Browse Fields', 'next-custom-fields' ); ?>
											</button>
										</div>
									</div>
									<?php
								}

								// label
								nextcf_render_field_setting(
									$field,
									array(
										'label'        => __( 'Field Label', 'next-custom-fields' ),
										'instructions' => __( 'This is the name which will appear on the EDIT page', 'next-custom-fields' ),
										'name'         => 'label',
										'type'         => 'text',
										'class'        => 'field-label',
									),
									true
								);

								// name
								nextcf_render_field_setting(
									$field,
									array(
										'label'        => __( 'Field Name', 'next-custom-fields' ),
										'instructions' => __( 'Single word, no spaces. Underscores and dashes allowed', 'next-custom-fields' ),
										'name'         => 'name',
										'type'         => 'text',
										'class'        => 'field-name',
									),
									true
								);

								// 3rd party settings
								do_action( 'nextcf/render_field_settings', $field );
								do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}", $field );
								?>
								<div class="next-custom-fields-field-type-settings" data-parent-tab="<?php echo esc_attr( $tab_key ); ?>">
									<?php
									do_action( "nextcf/render_field_settings/type={$field['type']}", $field );
									do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}/type={$field['type']}", $field );
									do_action( "nextcf/render_field_{$tab_key}_settings/type={$field['type']}", $field );
									?>
								</div>
								<?php
								break;
							case 'validation':
								do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}", $field );
								?>
								<div class="next-custom-fields-field-type-settings" data-parent-tab="<?php echo esc_attr( $tab_key ); ?>">
									<?php
									do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}/type={$field['type']}", $field );
									do_action( "nextcf/render_field_{$tab_key}_settings/type={$field['type']}", $field );
									?>
								</div>
								<?php
								break;
							case 'presentation':
								nextcf_render_field_setting(
									$field,
									array(
										'label'        => __( 'Instructions', 'next-custom-fields' ),
										'instructions' => __( 'Instructions for content editors. Shown when submitting data.', 'next-custom-fields' ),
										'type'         => 'textarea',
										'name'         => 'instructions',
										'rows'         => 5,
									),
									true
								);

								nextcf_render_field_wrap(
									array(
										'label'        => '',
										'instructions' => '',
										'type'         => 'text',
										'name'         => 'class',
										'prefix'       => $field['prefix'] . '[wrapper]',
										'value'        => $field['wrapper']['class'],
										'prepend'      => __( 'class', 'next-custom-fields' ),
										'wrapper'      => array(
											'data-append' => 'wrapper',
										),
									),
									'div'
								);

								nextcf_render_field_wrap(
									array(
										'label'        => '',
										'instructions' => '',
										'type'         => 'text',
										'name'         => 'id',
										'prefix'       => $field['prefix'] . '[wrapper]',
										'value'        => $field['wrapper']['id'],
										'prepend'      => __( 'id', 'next-custom-fields' ),
										'wrapper'      => array(
											'data-append' => 'wrapper',
										),
									),
									'div'
								);

								do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}", $field );
								?>
								<div class="next-custom-fields-field-type-settings" data-parent-tab="<?php echo esc_attr( $tab_key ); ?>">
									<?php
									do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}/type={$field['type']}", $field );
									do_action( "nextcf/render_field_{$tab_key}_settings/type={$field['type']}", $field );
									?>
								</div>
								<?php

								nextcf_render_field_wrap(
									array(
										'label'        => __( 'Wrapper Attributes', 'next-custom-fields' ),
										'instructions' => '',
										'type'         => 'number',
										'name'         => 'width',
										'prefix'       => $field['prefix'] . '[wrapper]',
										'value'        => $field['wrapper']['width'],
										'prepend'      => __( 'width', 'next-custom-fields' ),
										'append'       => '%',
										'wrapper'      => array(
											'data-name' => 'wrapper',
											'class'     => 'next-custom-fields-field-setting-wrapper',
										),
									),
									'div'
								);
								break;
							case 'conditional_logic':
								nextcf_get_view( 'next-fields-group/conditional-logic', array( 'field' => $field ) );

								do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}", $field );
								?>
								<div class="next-custom-fields-field-type-settings" data-parent-tab="<?php echo esc_attr( $tab_key ); ?>">
									<?php
									do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}/type={$field['type']}", $field );
									do_action( "nextcf/render_field_{$tab_key}_settings/type={$field['type']}", $field );
									?>
								</div>
								<?php
								break;
							default:
								// Global action hook for custom tabs.
								do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}", $field );
								?>
								<div class="next-custom-fields-field-type-settings" data-parent-tab="<?php echo esc_attr( $tab_key ); ?>">
									<?php
									// Type-specific action hook for custom tabs.
									do_action( "nextcf/field_group/render_field_settings_tab/{$tab_key}/type={$field['type']}", $field );
									do_action( "nextcf/render_field_{$tab_key}_settings/type={$field['type']}", $field );
									?>
								</div>
								<?php
						}
						?>
					</div>
					<?php
				}

				?>
				<div class="next-custom-fields-field-settings-footer">
					<a class="button close-field edit-field" title="<?php esc_attr_e( 'Close Field', 'next-custom-fields' ); ?>" href="#"><?php esc_html_e( 'Close Field', 'next-custom-fields' ); ?></a>
					<a class="next-custom-fields-btn next-custom-fields-btn-secondary close-add-field" title="<?php esc_attr_e( 'Close and Add Field', 'next-custom-fields' ); ?>" href="#"><?php esc_html_e( 'Close and Add Field', 'next-custom-fields' ); ?></a>
				</div>
			</div>
		</div>
	</div>

</div>
