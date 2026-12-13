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

global $nextcf_taxonomy;

foreach ( nextcf_get_combined_taxonomy_settings_tabs() as $tab_key => $tab_label ) {
	nextcf_render_field_wrap(
		array(
			'type'  => 'tab',
			'label' => $tab_label,
			'key'   => 'nextcf_taxonomy_tabs',
		)
	);

	$wrapper_class = str_replace( '_', '-', $tab_key );

	echo '<div class="next-custom-fields-taxonomy-advanced-settings next-custom-fields-taxonomy-' . esc_attr( $wrapper_class ) . '-settings">';

	switch ( $tab_key ) {
		case 'general':
			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'sort',
					'name'         => 'sort',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['sort'],
					'label'        => __( 'Sort Terms', 'next-custom-fields' ),
					'instructions' => __( 'Whether terms in this taxonomy should be sorted in the order they are provided to `wp_set_object_terms()`.', 'next-custom-fields' ),
					'ui'           => true,
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'default_term_enabled',
					'name'         => 'default_term_enabled',
					'prefix'       => 'nextcf_taxonomy[default_term]',
					'value'        => $nextcf_taxonomy['default_term']['default_term_enabled'],
					'label'        => __( 'Default Term', 'next-custom-fields' ),
					'instructions' => __( 'Create a term for the taxonomy that cannot be deleted. It will not be selected for posts by default.', 'next-custom-fields' ),
					'ui'           => true,
				)
			);
			?>
			
			<?php
			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'default_term_name',
					'key'          => 'default_term_name',
					'prefix'       => 'nextcf_taxonomy[default_term]',
					'value'        => isset( $nextcf_taxonomy['default_term']['default_term_name'] ) ? $nextcf_taxonomy['default_term']['default_term_name'] : '',
					'label'        => __( 'Term Name', 'next-custom-fields' ),
					'instructions' => __( 'The name of the default term.', 'next-custom-fields' ),
					'required'     => 1,
					'conditions'   => array(
						'field'    => 'default_term_enabled',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'default_term_slug',
					'key'          => 'default_term_slug',
					'prefix'       => 'nextcf_taxonomy[default_term]',
					'value'        => isset( $nextcf_taxonomy['default_term']['default_term_slug'] ) ? $nextcf_taxonomy['default_term']['default_term_slug'] : '',
					'label'        => __( 'Term Slug', 'next-custom-fields' ),
					'instructions' => __( 'Single word, no spaces. Underscores and dashes allowed.', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'default_term_enabled',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'description',
					'key'          => 'default_term_description',
					'prefix'       => 'nextcf_taxonomy[default_term]',
					'value'        => isset( $nextcf_taxonomy['default_term']['default_term_description'] ) ? $nextcf_taxonomy['default_term']['default_term_description'] : '',
					'label'        => __( 'Term Description', 'next-custom-fields' ),
					'instructions' => __( 'A descriptive summary of the term.', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'default_term_enabled',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'description',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['description'],
					'label'        => __( 'Description', 'next-custom-fields' ),
					'instructions' => __( 'A descriptive summary of the taxonomy.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'active',
					'key'          => 'active',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['active'],
					'label'        => __( 'Active', 'next-custom-fields' ),
					'instructions' => __( 'Active taxonomies are enabled and registered with WordPress.', 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
				)
			);

			break;
		case 'labels':
			echo '<div class="next-custom-fields-field next-custom-fields-regenerate-labels-bar">';
			echo '<span class="next-custom-fields-btn next-custom-fields-btn-sm next-custom-fields-btn-clear next-custom-fields-regenerate-labels"><i class="next-custom-fields-icon next-custom-fields-icon-regenerate"></i>' . esc_html__( 'Regenerate', 'next-custom-fields' ) . '</span>';
			echo '<span class="next-custom-fields-btn next-custom-fields-btn-sm next-custom-fields-btn-clear next-custom-fields-clear-labels"><i class="next-custom-fields-icon next-custom-fields-icon-trash"></i>' . esc_html__( 'Clear', 'next-custom-fields' ) . '</span>';
			echo '<span class="next-custom-fields-tip next-custom-fields-labels-tip"><i class="next-custom-fields-icon next-custom-fields-icon-help next-custom-fields-js-tooltip" title="' . esc_attr__( 'Regenerate all labels using the Singular and Plural labels', 'next-custom-fields' ) . '"></i></span>';
			echo '</div>';

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'menu_name',
					'name'         => 'menu_name',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['menu_name'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'   => '%s',
						'replace' => 'plural',
					),
					'label'        => __( 'Menu Label', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the menu name text.', 'next-custom-fields' ),
					'placeholder'  => __( 'Tags', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'all_items',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['all_items'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'   => __( 'All %s', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'All Items', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the all items text.', 'next-custom-fields' ),
					'placeholder'  => __( 'All Tags', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'edit_item',
					'name'         => 'edit_item',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['edit_item'],
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( 'Edit %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Edit Item', 'next-custom-fields' ),
					'instructions' => __( 'At the top of the editor screen when editing a term.', 'next-custom-fields' ),
					'placeholder'  => __( 'Edit Tag', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'view_item',
					'name'         => 'view_item',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['view_item'],
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( 'View %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'View Item', 'next-custom-fields' ),
					'instructions' => __( 'In the admin bar to view term during editing.', 'next-custom-fields' ),
					'placeholder'  => __( 'View Tag', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'update_item',
					'name'         => 'update_item',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['update_item'],
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( 'Update %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Update Item', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the update item text.', 'next-custom-fields' ),
					'placeholder'  => __( 'Update Tag', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'add_new_item',
					'name'         => 'add_new_item',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['add_new_item'],
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( 'Add New %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Add New Item', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the add new item text.', 'next-custom-fields' ),
					'placeholder'  => __( 'Add New Tag', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'new_item_name',
					'name'         => 'new_item_name',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['new_item_name'],
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( 'New %s Name', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'New Item Name', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the new item name text.', 'next-custom-fields' ),
					'placeholder'  => __( 'New Tag Name', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'parent_item',
					'name'         => 'parent_item',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['parent_item'] ) ? $nextcf_taxonomy['labels']['parent_item'] : '',
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( 'Parent %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Parent Item', 'next-custom-fields' ),
					'instructions' => __( 'Assigns parent item text. Only used on hierarchical taxonomies.', 'next-custom-fields' ),
					'placeholder'  => __( 'Parent Category', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'parent_item_colon',
					'name'         => 'parent_item_colon',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['parent_item_colon'] ) ? $nextcf_taxonomy['labels']['parent_item_colon'] : '',
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( 'Parent %s:', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Parent Item With Colon', 'next-custom-fields' ),
					'instructions' => __( 'Assigns parent item text, but with a colon (:) added to the end.', 'next-custom-fields' ),
					'placeholder'  => __( 'Parent Category:', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'search_items',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['search_items'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'   => __( 'Search %s', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'Search Items', 'next-custom-fields' ),
					'instructions' => __( 'Assigns search items text.', 'next-custom-fields' ),
					'placeholder'  => __( 'Search Tags', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'popular_items',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['popular_items'] ) ? $nextcf_taxonomy['labels']['popular_items'] : '',
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'   => __( 'Popular %s', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'Popular Items', 'next-custom-fields' ),
					'instructions' => __( 'Assigns popular items text. Only used for non-hierarchical taxonomies.', 'next-custom-fields' ),
					'placeholder'  => __( 'Popular Tags', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '0',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'separate_items_with_commas',
					'name'         => 'separate_items_with_commas',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['separate_items_with_commas'] ) ? $nextcf_taxonomy['labels']['separate_items_with_commas'] : '',
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'     => __( 'Separate %s with commas', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'Separate Items With Commas', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the separate item with commas text used in the taxonomy meta box. Only used on non-hierarchical taxonomies.', 'next-custom-fields' ),
					'placeholder'  => __( 'Separate tags with commas', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '0',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'add_or_remove_items',
					'name'         => 'add_or_remove_items',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['add_or_remove_items'] ) ? $nextcf_taxonomy['labels']['add_or_remove_items'] : '',
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'     => __( 'Add or remove %s', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'Add Or Remove Items', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the add or remove items text used in the meta box when JavaScript is disabled. Only used on non-hierarchical taxonomies', 'next-custom-fields' ),
					'placeholder'  => __( 'Add or remove tags', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '0',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'choose_from_most_used',
					'name'         => 'choose_from_most_used',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['choose_from_most_used'] ) ? $nextcf_taxonomy['labels']['choose_from_most_used'] : '',
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'     => __( 'Choose from the most used %s', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'Choose From Most Used', 'next-custom-fields' ),
					'instructions' => __( "Assigns the 'choose from most used' text used in the meta box when JavaScript is disabled. Only used on non-hierarchical taxonomies.", 'next-custom-fields' ),
					'placeholder'  => __( 'Choose from the most used tags', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '0',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'most_used',
					'name'         => 'most_used',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['most_used'],
					'label'        => __( 'Most Used', 'next-custom-fields' ),
					'instructions' => __( 'Assigns text to the Title field of the Most Used tab.', 'next-custom-fields' ),
					'default'      => __( 'Most Used', 'next-custom-fields' ),
					'placeholder'  => __( 'Most Used', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'not_found',
					'name'         => 'not_found',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['not_found'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'     => __( 'No %s found', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'Not Found', 'next-custom-fields' ),
					'instructions' => __( "Assigns the text displayed when clicking the 'choose from most used' text in the taxonomy meta box when no tags are available, and assigns the text used in the terms list table when there are no items for a taxonomy.", 'next-custom-fields' ),
					'placeholder'  => __( 'No tags found', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'no_terms',
					'name'         => 'no_terms',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['no_terms'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'     => __( 'No %s', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'No Terms', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the text displayed in the posts and media list tables when no tags or categories are available.', 'next-custom-fields' ),
					'placeholder'  => __( 'No tags', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'name_field_description',
					'name'         => 'name_field_description',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['name_field_description'],
					'label'        => __( 'Name Field Description', 'next-custom-fields' ),
					'instructions' => __( 'Describes the Name field on the Edit Tags screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'The name is how it appears on your site', 'next-custom-fields' ),
					'default'      => __( 'The name is how it appears on your site', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'textarea',
					'key'          => 'slug_field_description',
					'name'         => 'slug_field_description',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['slug_field_description'],
					'label'        => __( 'Slug Field Description', 'next-custom-fields' ),
					'instructions' => __( 'Describes the Slug field on the Edit Tags screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'The "slug" is the URL-friendly version of the name. It is usually all lower case and contains only letters, numbers, and hyphens.', 'next-custom-fields' ),
					'default'      => __( 'The "slug" is the URL-friendly version of the name. It is usually all lower case and contains only letters, numbers, and hyphens.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'parent_field_description',
					'name'         => 'parent_field_description',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['parent_field_description'] ) ? $nextcf_taxonomy['labels']['parent_field_description'] : '',
					'label'        => __( 'Parent Field Description', 'next-custom-fields' ),
					'instructions' => __( 'Describes the Parent field on the Edit Tags screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'Assign a parent term to create a hierarchy. The term Jazz, for example, would be the parent of Bebop and Big Band', 'next-custom-fields' ),
					'default'      => __( 'Assign a parent term to create a hierarchy. The term Jazz, for example, would be the parent of Bebop and Big Band', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'desc_field_description',
					'name'         => 'desc_field_description',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['desc_field_description'],
					'label'        => __( 'Description Field Description', 'next-custom-fields' ),
					'instructions' => __( 'Describes the Description field on the Edit Tags screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'The description is not prominent by default; however, some themes may show it.', 'next-custom-fields' ),
					'default'      => __( 'The description is not prominent by default; however, some themes may show it.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'filter_by_item',
					'name'         => 'filter_by_item',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => isset( $nextcf_taxonomy['labels']['filter_by_item'] ) ? $nextcf_taxonomy['labels']['filter_by_item'] : '',
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'     => __( 'Filter by %s', 'next-custom-fields' ),
						'replace'   => 'singular',
						'transform' => 'lower',
					),
					'label'        => __( 'Filter By Item', 'next-custom-fields' ),
					'instructions' => __( 'Assigns text to the filter button in the posts lists table.', 'next-custom-fields' ),
					'placeholder'  => __( 'Filter by category', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'hierarchical',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'items_list_navigation',
					'name'         => 'items_list_navigation',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['items_list_navigation'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'   => __( '%s list navigation', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'Items List Navigation', 'next-custom-fields' ),
					'instructions' => __( 'Assigns text to the table pagination hidden heading.', 'next-custom-fields' ),
					'placeholder'  => __( 'Tags list navigation', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'items_list',
					'name'         => 'items_list',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['items_list'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'   => __( '%s list', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'Items List', 'next-custom-fields' ),
					'instructions' => __( 'Assigns text to the table hidden heading.', 'next-custom-fields' ),
					'placeholder'  => __( 'Tags list', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'back_to_items',
					'name'         => 'back_to_items',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['back_to_items'],
					'data'         => array(
						/* translators: %s Plural form of taxonomy name */
						'label'     => __( '← Go to %s', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'Back To Items', 'next-custom-fields' ),
					'instructions' => __( 'Assigns the text used to link back to the main index after updating a term.', 'next-custom-fields' ),
					'placeholder'  => __( '← Go to tags', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'item_link',
					'name'         => 'item_link',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['item_link'],
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'   => __( '%s Link', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Item Link', 'next-custom-fields' ),
					'instructions' => __( 'Assigns a title for navigation link block variation used in the block editor.', 'next-custom-fields' ),
					'placeholder'  => __( 'Tag Link', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'item_link_description',
					'name'         => 'item_link_description',
					'prefix'       => 'nextcf_taxonomy[labels]',
					'value'        => $nextcf_taxonomy['labels']['item_link_description'],
					'data'         => array(
						/* translators: %s Singular form of taxonomy name */
						'label'     => __( 'A link to a %s', 'next-custom-fields' ),
						'replace'   => 'singular',
						'transform' => 'lower',
					),
					'label'        => __( 'Item Link Description', 'next-custom-fields' ),
					'instructions' => __( 'Describes a navigation link block variation used in the block editor.', 'next-custom-fields' ),
					'placeholder'  => __( 'A link to a tag', 'next-custom-fields' ),
				),
				'div',
				'field'
			);
			break;
		case 'visibility':
			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'show_ui',
					'name'         => 'show_ui',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['show_ui'],
					'label'        => __( 'Show In UI', 'next-custom-fields' ),
					'instructions' => __( 'Items can be edited and managed in the admin dashboard.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				),
				'div'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'show_in_menu',
					'name'         => 'show_in_menu',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['show_in_menu'],
					'label'        => __( 'Show In Admin Menu', 'next-custom-fields' ),
					'instructions' => __( 'Admin editor navigation in the sidebar menu.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
					'conditions'   => array(
						'field'    => 'show_ui',
						'operator' => '==',
						'value'    => '1',
					),
				)
			);

			$nextcf_tags_meta_box_text       = __( 'Tags Meta Box', 'next-custom-fields' );
			$nextcf_categories_meta_box_text = __( 'Categories Meta Box', 'next-custom-fields' );
			$nextcf_default_meta_box_text    = empty( $nextcf_taxonomy['hierarchical'] ) ? $nextcf_tags_meta_box_text : $nextcf_categories_meta_box_text;
			$nextcf_enable_meta_box_cb_edit  = nextcf_get_setting( 'enable_meta_box_cb_edit' );
			$nextcf_meta_box_choices         = array(
				'default'  => $nextcf_default_meta_box_text,
				'custom'   => __( 'Custom Meta Box', 'next-custom-fields' ),
				'disabled' => __( 'No Meta Box', 'next-custom-fields' ),
			);

			if ( ! $nextcf_enable_meta_box_cb_edit && 'custom' !== $nextcf_taxonomy['meta_box'] ) {
				unset( $nextcf_meta_box_choices['custom'] );
			}

			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'key'          => 'meta_box',
					'name'         => 'meta_box',
					'class'        => 'meta_box',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['meta_box'],
					'label'        => __( 'Meta Box', 'next-custom-fields' ),
					'instructions' => __( 'Controls the meta box on the content editor screen. By default, the Categories meta box is shown for hierarchical taxonomies, and the Tags meta box is shown for non-hierarchical taxonomies.', 'next-custom-fields' ),
					'hide_search'  => true,
					'choices'      => $nextcf_meta_box_choices,
					'data'         => array(
						'tags_meta_box'       => __( 'Tags Meta Box', 'next-custom-fields' ),
						'categories_meta_box' => __( 'Categories Meta Box', 'next-custom-fields' ),
					),
					'conditions'   => array(
						'field'    => 'show_ui',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'       => 'seperator',
					'conditions' => array(
						array(
							'field'    => 'meta_box',
							'operator' => '!=',
							'value'    => 'custom',
						),
						array(
							'field'    => 'show_ui',
							'operator' => '==',
							'value'    => '1',
						),
					),
				)
			);

			if ( $nextcf_enable_meta_box_cb_edit || 'custom' === $nextcf_taxonomy['meta_box'] ) {
				$nextcf_meta_box_cb_instructions = __( 'A PHP function name to be called to handle the content of a meta box on your taxonomy. For security, this callback will be executed in a special context without access to any superglobals like $_POST or $_GET.', 'next-custom-fields' );

				if ( ! $nextcf_enable_meta_box_cb_edit ) {
					if ( is_multisite() ) {
						$nextcf_meta_box_cb_instructions .= ' ' . __( 'By default only super admin users can edit this setting.', 'next-custom-fields' );
					} else {
						$nextcf_meta_box_cb_instructions .= ' ' . __( 'By default only admin users can edit this setting.', 'next-custom-fields' );
					}
				}

				nextcf_render_field_wrap(
					array(
						'type'         => 'text',
						'name'         => 'meta_box_cb',
						'key'          => 'meta_box_cb',
						'prefix'       => 'nextcf_taxonomy',
						'value'        => $nextcf_taxonomy['meta_box_cb'],
						'label'        => __( 'Register Meta Box Callback', 'next-custom-fields' ),
						'instructions' => $nextcf_meta_box_cb_instructions,
						'readonly'     => ! $nextcf_enable_meta_box_cb_edit,
						'conditions'   => array(
							'field'    => 'meta_box',
							'operator' => '==',
							'value'    => 'custom',
						),
					),
					'div',
					'field'
				);

				nextcf_render_field_wrap(
					array(
						'type'         => 'text',
						'name'         => 'meta_box_sanitize_cb',
						'key'          => 'meta_box_sanitize_cb',
						'prefix'       => 'nextcf_taxonomy',
						'value'        => $nextcf_taxonomy['meta_box_sanitize_cb'],
						'label'        => __( 'Meta Box Sanitization Callback', 'next-custom-fields' ),
						'instructions' => __( 'A PHP function name to be called for sanitizing taxonomy data saved from a meta box.', 'next-custom-fields' ),
						'readonly'     => ! $nextcf_enable_meta_box_cb_edit,
						'conditions'   => array(
							'field'    => 'meta_box',
							'operator' => '==',
							'value'    => 'custom',
						),
					),
					'div',
					'field'
				);

				nextcf_render_field_wrap(
					array(
						'type'       => 'seperator',
						'conditions' => array(
							'field'    => 'meta_box',
							'operator' => '==',
							'value'    => 'custom',
						),
					)
				);
			}

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'show_in_nav_menus',
					'name'         => 'show_in_nav_menus',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['show_in_nav_menus'],
					'label'        => __( 'Appearance Menus Support', 'next-custom-fields' ),
					'instructions' => __( "Allow items to be added to menus in the 'Appearance' > 'Menus' screen. Must be turned on in 'Screen options'.", 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'show_tagcloud',
					'name'         => 'show_tagcloud',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['show_tagcloud'],
					'label'        => __( 'Tag Cloud', 'next-custom-fields' ),
					'instructions' => __( 'List the taxonomy in the Tag Cloud Widget controls.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'show_in_quick_edit',
					'name'         => 'show_in_quick_edit',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['show_in_quick_edit'],
					'label'        => __( 'Quick Edit', 'next-custom-fields' ),
					'instructions' => __( 'Show the taxonomy in the quick/bulk edit panel.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'show_admin_column',
					'name'         => 'show_admin_column',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['show_admin_column'],
					'label'        => __( 'Show Admin Column', 'next-custom-fields' ),
					'instructions' => __( 'Display a column for the taxonomy on post type listing screens.', 'next-custom-fields' ),
					'ui'           => true,
				)
			);

			break;
		case 'urls':
			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'name'         => 'permalink_rewrite',
					'key'          => 'permalink_rewrite',
					'prefix'       => 'nextcf_taxonomy[rewrite]',
					'value'        => isset( $nextcf_taxonomy['rewrite']['permalink_rewrite'] ) ? $nextcf_taxonomy['rewrite']['permalink_rewrite'] : 'taxonomy_key',
					'label'        => __( 'Permalink Rewrite', 'next-custom-fields' ),
					'instructions' => __( 'Select the type of permalink to use for this taxonomy.', 'next-custom-fields' ) . ' {slug}.',
					'choices'      => array(
						'taxonomy_key'     => __( 'Taxonomy Key', 'next-custom-fields' ),
						'custom_permalink' => __( 'Custom Permalink', 'next-custom-fields' ),
						'no_permalink'     => __( 'No Permalink (prevent URL rewriting)', 'next-custom-fields' ),
					),
					'default'      => 'taxonomy_key',
					'hide_search'  => true,
					'data'         => array(
						/* translators: this string will be appended with the new permalink structure. */
						'taxonomy_key_instructions'     => __( 'Rewrite the URL using the taxonomy key as the slug. Your permalink structure will be', 'next-custom-fields' ) . ' {slug}.',
						/* translators: this string will be appended with the new permalink structure. */
						'custom_permalink_instructions' => __( 'Rewrite the URL using a custom slug defined in the input below. Your permalink structure will be', 'next-custom-fields' ) . ' {slug}.',
						'no_permalink_instructions'     => __( 'Permalinks for this taxonomy are disabled.', 'next-custom-fields' ),
						'site_url'                      => get_site_url(),
					),
					'class'        => 'permalink_rewrite',
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'slug',
					'key'          => 'slug',
					'prefix'       => 'nextcf_taxonomy[rewrite]',
					'value'        => isset( $nextcf_taxonomy['rewrite']['slug'] ) ? $nextcf_taxonomy['rewrite']['slug'] : '',
					'label'        => __( 'URL Slug', 'next-custom-fields' ),
					'instructions' => __( 'Customize the slug used in the URL', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'permalink_rewrite',
						'operator' => '==',
						'value'    => 'custom_permalink',
					),
					'class'        => 'rewrite_slug_field',
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'with_front',
					'key'          => 'with_front',
					'prefix'       => 'nextcf_taxonomy[rewrite]',
					'value'        => isset( $nextcf_taxonomy['rewrite']['with_front'] ) ? $nextcf_taxonomy['rewrite']['with_front'] : true,
					'label'        => __( 'Front URL Prefix', 'next-custom-fields' ),
					'instructions' => __( 'Alters the permalink structure to add the `WP_Rewrite::$front` prefix to URLs.', 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
					'conditions'   => array(
						'field'    => 'permalink_rewrite',
						'operator' => '!=',
						'value'    => 'no_permalink',
					),
				),
				'div'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'rewrite_hierarchical',
					'key'          => 'rewrite_hierarchical',
					'prefix'       => 'nextcf_taxonomy[rewrite]',
					'value'        => isset( $nextcf_taxonomy['rewrite']['rewrite_hierarchical'] ) ? $nextcf_taxonomy['rewrite']['rewrite_hierarchical'] : false,
					'label'        => __( 'Hierarchical', 'next-custom-fields' ),
					'instructions' => __( 'Parent-child terms in URLs for hierarchical taxonomies.', 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 0,
					'conditions'   => array(
						'field'    => 'permalink_rewrite',
						'operator' => '!=',
						'value'    => 'no_permalink',
					),
				),
				'div'
			);

			nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'publicly_queryable',
					'key'          => 'publicly_queryable',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['publicly_queryable'],
					'label'        => __( 'Publicly Queryable', 'next-custom-fields' ),
					'instructions' => __( 'URLs for an item and items can be accessed with a query string.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'       => 'seperator',
					'conditions' => array(
						'field'    => 'publicly_queryable',
						'operator' => '==',
						'value'    => 1,
					),
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'name'         => 'query_var',
					'key'          => 'query_var',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['query_var'],
					'label'        => __( 'Query Variable Support', 'next-custom-fields' ),
					'instructions' => __( 'Terms can be accessed using the non-pretty permalink, e.g., {query_var}={term_slug}.', 'next-custom-fields' ),
					'choices'      => array(
						'post_type_key'    => __( 'Taxonomy Key', 'next-custom-fields' ),
						'custom_query_var' => __( 'Custom Query Variable', 'next-custom-fields' ),
						'none'             => __( 'No Query Variable Support', 'next-custom-fields' ),
					),
					'default'      => 1,
					'hide_search'  => true,
					'class'        => 'query_var',
					'conditions'   => array(
						'field'    => 'publicly_queryable',
						'operator' => '==',
						'value'    => 1,
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'query_var_name',
					'key'          => 'query_var_name',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['query_var_name'],
					'label'        => __( 'Query Variable', 'next-custom-fields' ),
					'instructions' => __( 'Customize the query variable name', 'next-custom-fields' ),
					'ui'           => true,
					'conditions'   => array(
						'field'    => 'query_var',
						'operator' => '==',
						'value'    => 'custom_query_var',
					),
				),
				'div',
				'field'
			);

			break;
		case 'permissions':
			$nextcf_all_caps = array();

			foreach ( wp_roles()->roles as $nextcf_role ) {
				$nextcf_all_caps = array_merge( $nextcf_all_caps, $nextcf_role['capabilities'] );
			}
			$nextcf_all_caps = array_unique( array_keys( $nextcf_all_caps ) );
			$nextcf_all_caps = array_combine( $nextcf_all_caps, $nextcf_all_caps );

			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'name'         => 'manage_terms',
					'key'          => 'manage_terms',
					'prefix'       => 'nextcf_taxonomy[capabilities]',
					'value'        => $nextcf_taxonomy['capabilities']['manage_terms'],
					'label'        => __( 'Manage Terms Capability', 'next-custom-fields' ),
					'instructions' => __( 'The capability name for managing terms of this taxonomy.', 'next-custom-fields' ),
					'choices'      => $nextcf_all_caps,
					'default'      => 'manage_categories',
					'class'        => 'next-custom-fields-taxonomy-manage_terms',
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'name'         => 'edit_terms',
					'key'          => 'edit_terms',
					'prefix'       => 'nextcf_taxonomy[capabilities]',
					'value'        => $nextcf_taxonomy['capabilities']['edit_terms'],
					'label'        => __( 'Edit Terms Capability', 'next-custom-fields' ),
					'instructions' => __( 'The capability name for editing terms of this taxonomy.', 'next-custom-fields' ),
					'choices'      => $nextcf_all_caps,
					'default'      => 'manage_categories',
					'class'        => 'next-custom-fields-taxonomy-edit_terms',
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'name'         => 'delete_terms',
					'key'          => 'delete_terms',
					'prefix'       => 'nextcf_taxonomy[capabilities]',
					'value'        => $nextcf_taxonomy['capabilities']['delete_terms'],
					'label'        => __( 'Delete Terms Capability', 'next-custom-fields' ),
					'instructions' => __( 'The capability name for deleting terms of this taxonomy.', 'next-custom-fields' ),
					'choices'      => $nextcf_all_caps,
					'default'      => 'manage_categories',
					'class'        => 'next-custom-fields-taxonomy-delete_terms',
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'name'         => 'assign_terms',
					'key'          => 'assign_terms',
					'prefix'       => 'nextcf_taxonomy[capabilities]',
					'value'        => $nextcf_taxonomy['capabilities']['assign_terms'],
					'label'        => __( 'Assign Terms Capability', 'next-custom-fields' ),
					'instructions' => __( 'The capability name for assigning terms of this taxonomy.', 'next-custom-fields' ),
					'choices'      => $nextcf_all_caps,
					'default'      => 'edit_posts',
					'class'        => 'next-custom-fields-taxonomy-assign_terms',
				),
				'div',
				'field'
			);

			break;
		case 'rest_api':
			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'key'          => 'show_in_rest',
					'name'         => 'show_in_rest',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['show_in_rest'],
					'label'        => __( 'Show In REST API', 'next-custom-fields' ),
					'instructions' => __( 'Expose this post type in the REST API.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				),
				'div'
			);
			?>

			<?php
			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'rest_base',
					'name'         => 'rest_base',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['rest_base'],
					'label'        => __( 'Base URL', 'next-custom-fields' ),
					'instructions' => __( 'The base URL for the post type REST API URLs.', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'show_in_rest',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'rest_namespace',
					'key'          => 'rest_namespace',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['rest_namespace'],
					'label'        => __( 'Namespace Route', 'next-custom-fields' ),
					'instructions' => __( 'The namespace part of the REST API URL.', 'next-custom-fields' ),
					'placeholder'  => 'wp/v2',
					'conditions'   => array(
						'field'    => 'show_in_rest',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'key'          => 'rest_controller_class',
					'name'         => 'rest_controller_class',
					'prefix'       => 'nextcf_taxonomy',
					'value'        => $nextcf_taxonomy['rest_controller_class'],
					'label'        => __( 'Controller Class', 'next-custom-fields' ),
					'instructions' => __( 'Optional custom controller to use instead of `WP_REST_Terms_Controller `.', 'next-custom-fields' ),
					'placeholder'  => 'WP_REST_Terms_Controller',
					'conditions'   => array(
						'field'    => 'show_in_rest',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);
			break;
	}

	do_action( "nextcf/taxonomy/render_settings_tab/{$tab_key}", $nextcf_taxonomy );

	echo '</div>';
}
