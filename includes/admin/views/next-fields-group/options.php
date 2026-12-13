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

// global
global $nextcf_field_group;
$field_group = &$nextcf_field_group;

// UI needs at lease 1 location rule
if ( empty( $field_group['location'] ) ) {
	$field_group['location'] = array(
		// Group 0.
		array(
			// Rule 0.
			array(
				'param'    => 'post_type',
				'operator' => '==',
				'value'    => 'post',
			),
		),
	);

	$nextcf_use_post_type    = nextcf_get_post_type_from_request_args( 'add-fields' );
	$nextcf_use_taxonomy     = nextcf_get_taxonomy_from_request_args( 'add-fields' );
	$nextcf_use_options_page = nextcf_get_ui_options_page_from_request_args( 'add-fields' );

	if ( $nextcf_use_post_type && ! empty( $nextcf_use_post_type['post_type'] ) ) {
		$field_group['location'] = array(
			array(
				array(
					'param'    => 'post_type',
					'operator' => '==',
					'value'    => $nextcf_use_post_type['post_type'],
				),
			),
		);
	}

	if ( $nextcf_use_taxonomy && ! empty( $nextcf_use_taxonomy['taxonomy'] ) ) {
		$field_group['location'] = array(
			array(
				array(
					'param'    => 'taxonomy',
					'operator' => '==',
					'value'    => $nextcf_use_taxonomy['taxonomy'],
				),
			),
		);
	}

	if ( $nextcf_use_options_page && ! empty( $nextcf_use_options_page['menu_slug'] ) ) {
		$field_group['location'] = array(
			array(
				array(
					'param'    => 'options_page',
					'operator' => '==',
					'value'    => $nextcf_use_options_page['menu_slug'],
				),
			),
		);
	}
}

foreach ( nextcf_get_combined_field_group_settings_tabs() as $tab_key => $tab_label ) {
	nextcf_render_field_wrap(
		array(
			'type'          => 'tab',
			'label'         => $tab_label,
			'key'           => 'nextcf_field_group_settings_tabs',
			'settings-type' => $tab_key,
		)
	);

	switch ( $tab_key ) {
		case 'location_rules':
			echo '<div class="field-group-locations field-group-settings-tab">';
				nextcf_get_view( 'next-fields-group/locations' );

				do_action( 'nextcf/field_group/render_additional_location_settings', $field_group );
			echo '</div>';
			break;
		case 'presentation':
			echo '<div class="field-group-setting-split-container field-group-settings-tab ncf-gs-section">';
			echo '<h3 class="ncf-gs-heading">' . esc_html__( 'Display', 'next-custom-fields' ) . ' <span>' . esc_html__( 'How the fields appear on the edit screen', 'next-custom-fields' ) . '</span></h3>';
			echo '<div class="field-group-setting-split ncf-gs-grid">';

			// style
			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Style', 'next-custom-fields' ),
					'instructions' => '',
					'type'         => 'button_group',
					'name'         => 'style',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-style' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['style'],
					'choices'      => array(
						'default'  => __( 'Standard (WP metabox)', 'next-custom-fields' ),
						'seamless' => __( 'Seamless (no metabox)', 'next-custom-fields' ),
					),
				)
			);


			// position
			nextcf_render_field_wrap(
				array(
					'label'         => __( 'Position', 'next-custom-fields' ),
					'instructions'  => __( "'High' position not supported in the Block Editor", 'next-custom-fields' ),
					'type'          => 'button_group',
					'name'          => 'position',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-position' ),
					'prefix'        => 'nextcf_field_group',
					'value'         => $field_group['position'],
					'choices'       => array(
						'next_fields_after_title' => __( 'High (after title)', 'next-custom-fields' ),
						'normal'          => __( 'Normal (after content)', 'next-custom-fields' ),
						'side'            => __( 'Side', 'next-custom-fields' ),
					),
					'default_value' => 'normal',
				),
				'div',
				'field'
			);


			// label_placement
			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Label Placement', 'next-custom-fields' ),
					'instructions' => '',
					'type'         => 'button_group',
					'name'         => 'label_placement',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-label-placement' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['label_placement'],
					'choices'      => array(
						'top'  => __( 'Top aligned', 'next-custom-fields' ),
						'left' => __( 'Left aligned', 'next-custom-fields' ),
					),
				)
			);


			// instruction_placement
			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Instruction Placement', 'next-custom-fields' ),
					'instructions' => '',
					'type'         => 'button_group',
					'name'         => 'instruction_placement',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-instruction-placement' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['instruction_placement'],
					'choices'      => array(
						'label' => __( 'Below labels', 'next-custom-fields' ),
						'field' => __( 'Below fields', 'next-custom-fields' ),
					),
				)
			);


			// menu_order
			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Order No.', 'next-custom-fields' ),
					'instructions' => __( 'Lower numbers appear first', 'next-custom-fields' ),
					'type'         => 'number',
					'name'         => 'menu_order',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-order' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['menu_order'],
				),
				'div',
				'field'
			);

			do_action( 'nextcf/field_group/render_additional_presentation_settings', $field_group );

			echo '</div>';
			echo '<div class="field-group-setting-split ncf-gs-hide">';

			// hide on screen
			$choices = array(
				'permalink'       => __( 'Permalink', 'next-custom-fields' ),
				'the_content'     => __( 'Content Editor', 'next-custom-fields' ),
				'excerpt'         => __( 'Excerpt', 'next-custom-fields' ),
				'custom_fields'   => __( 'Custom Fields', 'next-custom-fields' ),
				'discussion'      => __( 'Discussion', 'next-custom-fields' ),
				'comments'        => __( 'Comments', 'next-custom-fields' ),
				'revisions'       => __( 'Revisions', 'next-custom-fields' ),
				'slug'            => __( 'Slug', 'next-custom-fields' ),
				'author'          => __( 'Author', 'next-custom-fields' ),
				'format'          => __( 'Format', 'next-custom-fields' ),
				'page_attributes' => __( 'Page Attributes', 'next-custom-fields' ),
				'featured_image'  => __( 'Featured Image', 'next-custom-fields' ),
				'categories'      => __( 'Categories', 'next-custom-fields' ),
				'tags'            => __( 'Tags', 'next-custom-fields' ),
				'send-trackbacks' => __( 'Send Trackbacks', 'next-custom-fields' ),
			);
			if ( nextcf_get_setting( 'remove_wp_meta_box' ) ) {
				unset( $choices['custom_fields'] );
			}

			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Hide on screen', 'next-custom-fields' ),
					'instructions' => __( 'Select items to hide them from the edit screen. When several field groups appear on a screen, the one with the lowest order number decides.', 'next-custom-fields' ),
					'type'         => 'checkbox',
					'name'         => 'hide_on_screen',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-hide-on-screen' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['hide_on_screen'],
					'toggle'       => true,
					'choices'      => $choices,
				),
				'div',
				'label',
				true
			);

			echo '</div>';
			echo '</div>';
			break;
		case 'group_settings':
			echo '<div class="field-group-settings field-group-settings-tab ncf-gs-section ncf-gs-grid">';
			echo '<h3 class="ncf-gs-heading">' . esc_html__( 'Group settings', 'next-custom-fields' ) . ' <span>' . esc_html__( 'Status, REST API and how the group is labelled', 'next-custom-fields' ) . '</span></h3>';

			// active
			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Active', 'next-custom-fields' ),
					'instructions' => '',
					'type'         => 'true_false',
					'name'         => 'active',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-toggle' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['active'],
					'ui'           => 1,
				)
			);

			// Show fields in REST API.
			if ( nextcf_get_setting( 'rest_api_enabled' ) ) {
				nextcf_render_field_wrap(
					array(
						'label'        => __( 'Show in REST API', 'next-custom-fields' ),
						'instructions' => '',
						'type'         => 'true_false',
						'name'         => 'show_in_rest',
						'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-toggle' ),
						'prefix'       => 'nextcf_field_group',
						'value'        => $field_group['show_in_rest'],
						'ui'           => 1,
					)
				);
			}

			// description
			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Description', 'next-custom-fields' ),
					'instructions' => __( 'Shown in field group list', 'next-custom-fields' ),
					'type'         => 'text',
					'name'         => 'description',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-text' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['description'],
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'label'        => __( 'Display Title', 'next-custom-fields' ),
					'instructions' => __( 'Shown on the edit screen instead of the field group title', 'next-custom-fields' ),
					'type'         => 'text',
					'name'         => 'display_title',
					'wrapper'      => array( 'class' => 'ncf-gs ncf-gs-text' ),
					'prefix'       => 'nextcf_field_group',
					'value'        => $field_group['display_title'],
				),
				'div',
				'field'
			);

			do_action( 'nextcf/field_group/render_additional_group_settings', $field_group );

			/* translators: 1: Post creation date 2: Post creation time */
			$nextcf_created_on = sprintf( __( 'Created on %1$s at %2$s', 'next-custom-fields' ), get_the_date(), get_the_time() );
			?>
			<div class="next-custom-fields-field-group-settings-footer">
				<span class="next-custom-fields-created-on"><?php echo esc_html( $nextcf_created_on ); ?></span>
				<a href="<?php echo get_delete_post_link(); ?>" class="next-custom-fields-btn next-custom-fields-btn-tertiary  next-custom-fields-delete-field-group">
					<i class="next-custom-fields-icon next-custom-fields-icon-trash"></i>
					<?php esc_html_e( 'Delete Field Group', 'next-custom-fields' ); ?>
				</a>
			</div>
			<?php
			echo '</div>';
			break;
		default:
			echo '<div class="field-group-' . esc_attr( $tab_key ) . ' field-group-settings-tab">';
			do_action( 'nextcf/field_group/render_group_settings_tab/' . $tab_key, $field_group );
			echo '</div>';
			break;
	}
}

// 3rd party settings
do_action( 'nextcf/render_field_group_settings', $field_group );
?>

<div class="next-custom-fields-hidden">
	<input type="hidden" name="nextcf_field_group[key]" value="<?php echo esc_attr( $field_group['key'] ); ?>" />
</div>
<?php ob_start(); ?>
if( typeof nextcf !== 'undefined' ) {

	nextcf.newPostbox({
		'id': 'next-custom-fields-field-group-options',
		'label': 'top'
	});

}
<?php wp_print_inline_script_tag( ob_get_clean() ); ?>
