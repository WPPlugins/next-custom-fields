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

global $nextcf_post_type;

foreach ( nextcf_get_combined_post_type_settings_tabs() as $tab_key => $tab_label ) {
	nextcf_render_field_wrap(
		array(
			'type'  => 'tab',
			'label' => $tab_label,
			'key'   => 'nextcf_post_type_tabs',
		)
	);

	$wrapper_class = str_replace( '_', '-', $tab_key );

	echo '<div class="next-custom-fields-post-type-advanced-settings next-custom-fields-post-type-' . esc_attr( $wrapper_class ) . '-settings">';

	switch ( $tab_key ) {
		case 'general':
			$nextcf_available_supports = array(
				'title'           => __( 'Title', 'next-custom-fields' ),
				'author'          => __( 'Author', 'next-custom-fields' ),
				'comments'        => __( 'Comments', 'next-custom-fields' ),
				'trackbacks'      => __( 'Trackbacks', 'next-custom-fields' ),
				'editor'          => __( 'Editor', 'next-custom-fields' ),
				'excerpt'         => __( 'Excerpt', 'next-custom-fields' ),
				'revisions'       => __( 'Revisions', 'next-custom-fields' ),
				'page-attributes' => __( 'Page Attributes', 'next-custom-fields' ),
				'thumbnail'       => __( 'Featured Image', 'next-custom-fields' ),
				'custom-fields'   => __( 'Custom Fields', 'next-custom-fields' ),
				'post-formats'    => __( 'Post Formats', 'next-custom-fields' ),
			);
			$nextcf_available_supports = apply_filters( 'nextcf/post_type/available_supports', $nextcf_available_supports, $nextcf_post_type );
			$nextcf_selected_supports  = is_array( $nextcf_post_type['supports'] ) ? $nextcf_post_type['supports'] : array();

			nextcf_render_field_wrap(
				array(
					'type'                      => 'checkbox',
					'name'                      => 'supports',
					'key'                       => 'supports',
					'label'                     => __( 'Supports', 'next-custom-fields' ),
					'instructions'              => __( 'Enable various features in the content editor.', 'next-custom-fields' ),
					'prefix'                    => 'nextcf_post_type',
					'value'                     => array_unique( array_filter( $nextcf_selected_supports ) ),
					'choices'                   => $nextcf_available_supports,
					'allow_custom'              => true,
					'class'                     => 'nextcf_post_type_supports',
					'custom_choice_button_text' => __( 'Add Custom', 'next-custom-fields' ),
				),
				'div'
			);

			nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'description',
					'key'          => 'description',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['description'],
					'label'        => __( 'Description', 'next-custom-fields' ),
					'instructions' => __( 'A descriptive summary of the post type.', 'next-custom-fields' ),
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
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['active'],
					'label'        => __( 'Active', 'next-custom-fields' ),
					'instructions' => __( 'Active post types are enabled and registered with WordPress.', 'next-custom-fields' ),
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
					'name'         => 'menu_name',
					'key'          => 'menu_name',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['menu_name'],
					'data'         => array(
						'label'   => '%s',
						'replace' => 'plural',
					),
					'label'        => __( 'Menu Name', 'next-custom-fields' ),
					'instructions' => __( 'Admin menu name for the post type.', 'next-custom-fields' ),
					'placeholder'  => __( 'Posts', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'all_items',
					'key'          => 'all_items',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['all_items'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'   => __( 'All %s', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'All Items', 'next-custom-fields' ),
					'instructions' => __( 'In the post type submenu in the admin dashboard.', 'next-custom-fields' ),
					'placeholder'  => __( 'All Posts', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'edit_item',
					'key'          => 'edit_item',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['edit_item'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( 'Edit %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Edit Item', 'next-custom-fields' ),
					'instructions' => __( 'At the top of the editor screen when editing an item.', 'next-custom-fields' ),
					'placeholder'  => __( 'Edit Post', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'view_item',
					'key'          => 'view_item',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['view_item'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( 'View %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'View Item', 'next-custom-fields' ),
					'instructions' => __( 'In the admin bar to view item when editing it.', 'next-custom-fields' ),
					'placeholder'  => __( 'View Post', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'view_items',
					'key'          => 'view_items',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['view_items'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'   => __( 'View %s', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'View Items', 'next-custom-fields' ),
					'instructions' => __( 'Appears in the admin bar in the \'All Posts\' view, provided the post type supports archives and the home page is not an archive of that post type.', 'next-custom-fields' ),
					'placeholder'  => __( 'View Posts', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'add_new_item',
					'key'          => 'add_new_item',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['add_new_item'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( 'Add New %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Add New Item', 'next-custom-fields' ),
					'instructions' => __( 'At the top of the editor screen when adding a new item.', 'next-custom-fields' ),
					'placeholder'  => __( 'Add New Post', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'add_new',
					'key'          => 'add_new',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['add_new'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( 'Add New %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Add New', 'next-custom-fields' ),
					'instructions' => __( 'In the post type submenu in the admin dashboard.', 'next-custom-fields' ),
					'placeholder'  => __( 'Add New Post', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'new_item',
					'key'          => 'new_item',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['new_item'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( 'New %s', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'New Item', 'next-custom-fields' ),
					'instructions' => __( 'In the post type submenu in the admin dashboard.', 'next-custom-fields' ),
					'placeholder'  => __( 'New Post', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'parent_item_colon',
					'key'          => 'parent_item_colon',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['parent_item_colon'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( 'Parent %s:', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Parent Item Prefix', 'next-custom-fields' ),
					'instructions' => __( 'For hierarchical types in the post type list screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'Parent Page:', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'search_items',
					'key'          => 'search_items',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['search_items'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( 'Search %s', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'Search Items', 'next-custom-fields' ),
					'instructions' => __( 'At the top of the items screen when searching for an item.', 'next-custom-fields' ),
					'placeholder'  => __( 'Search Posts', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'not_found',
					'key'          => 'not_found',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['not_found'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'     => __( 'No %s found', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'No Items Found', 'next-custom-fields' ),
					'instructions' => __( 'At the top of the post type list screen when there are no posts to display.', 'next-custom-fields' ),
					'placeholder'  => __( 'No posts found', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'not_found_in_trash',
					'key'          => 'not_found_in_trash',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['not_found_in_trash'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'     => __( 'No %s found in Trash', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'No Items Found in Trash', 'next-custom-fields' ),
					'instructions' => __( 'At the top of the post type list screen when there are no posts in the trash.', 'next-custom-fields' ),
					'placeholder'  => __( 'No posts found in Trash', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'archives',
					'key'          => 'archives',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['archives'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s Archives', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Archives Nav Menu', 'next-custom-fields' ),
					'instructions' => __( "Adds 'Post Type Archive' items with this label to the list of posts shown when adding items to an existing menu in a CPT with archives enabled. Only appears when editing menus in 'Live Preview' mode and a custom archive slug has been provided.", 'next-custom-fields' ),
					'placeholder'  => __( 'Post Archives', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'attributes',
					'key'          => 'attributes',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['attributes'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s Attributes', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Attributes Meta Box', 'next-custom-fields' ),
					'instructions' => __( 'In the editor used for the title of the post attributes meta box.', 'next-custom-fields' ),
					'placeholder'  => __( 'Post Attributes', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'featured_image',
					'key'          => 'featured_image',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['featured_image'],
					'label'        => __( 'Featured Image Meta Box', 'next-custom-fields' ),
					'instructions' => __( 'In the editor used for the title of the featured image meta box.', 'next-custom-fields' ),
					'placeholder'  => __( 'Featured image', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'set_featured_image',
					'key'          => 'set_featured_image',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['set_featured_image'],
					'label'        => __( 'Set Featured Image', 'next-custom-fields' ),
					'instructions' => __( 'As the button label when setting the featured image.', 'next-custom-fields' ),
					'placeholder'  => __( 'Set featured image', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'remove_featured_image',
					'key'          => 'remove_featured_image',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['remove_featured_image'],
					'label'        => __( 'Remove Featured Image', 'next-custom-fields' ),
					'instructions' => __( 'As the button label when removing the featured image.', 'next-custom-fields' ),
					'placeholder'  => __( 'Remove featured image', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'use_featured_image',
					'key'          => 'use_featured_image',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['use_featured_image'],
					'label'        => __( 'Use Featured Image', 'next-custom-fields' ),
					'instructions' => __( 'As the button label for selecting to use an image as the featured image.', 'next-custom-fields' ),
					'placeholder'  => __( 'Use as featured image', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'insert_into_item',
					'key'          => 'insert_into_item',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['insert_into_item'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'     => __( 'Insert into %s', 'next-custom-fields' ),
						'replace'   => 'singular',
						'transform' => 'lower',
					),
					'label'        => __( 'Insert Into Media Button', 'next-custom-fields' ),
					'instructions' => __( 'As the button label when adding media to content.', 'next-custom-fields' ),
					'placeholder'  => __( 'Insert into post', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'uploaded_to_this_item',
					'key'          => 'uploaded_to_this_item',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['uploaded_to_this_item'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'     => __( 'Uploaded to this %s', 'next-custom-fields' ),
						'replace'   => 'singular',
						'transform' => 'lower',
					),
					'label'        => __( 'Uploaded To This Item', 'next-custom-fields' ),
					'instructions' => __( 'In the media modal showing all media uploaded to this item.', 'next-custom-fields' ),
					'placeholder'  => __( 'Uploaded to this post', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'filter_items_list',
					'key'          => 'filter_items_list',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['filter_items_list'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'     => __( 'Filter %s list', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'Filter Items List', 'next-custom-fields' ),
					'instructions' => __( 'Used by screen readers for the filter links heading on the post type list screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'Filter posts list', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'filter_by_date',
					'key'          => 'filter_by_date',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['filter_by_date'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'     => __( 'Filter %s by date', 'next-custom-fields' ),
						'replace'   => 'plural',
						'transform' => 'lower',
					),
					'label'        => __( 'Filter Items By Date', 'next-custom-fields' ),
					'instructions' => __( 'Used by screen readers for the filter by date heading on the post type list screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'Filter posts by date', 'next-custom-fields' ),
				),
				'div',
				'field'
			);


			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'items_list_navigation',
					'key'          => 'items_list_navigation',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['items_list_navigation'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'   => __( '%s list navigation', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'Items List Navigation', 'next-custom-fields' ),
					'instructions' => __( 'Used by screen readers for the filter list pagination on the post type list screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'Posts list navigation', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'items_list',
					'key'          => 'items_list',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['items_list'],
					'data'         => array(
						/* translators: %s Plural form of post type name */
						'label'   => __( '%s list', 'next-custom-fields' ),
						'replace' => 'plural',
					),
					'label'        => __( 'Items List', 'next-custom-fields' ),
					'instructions' => __( 'Used by screen readers for the items list on the post type list screen.', 'next-custom-fields' ),
					'placeholder'  => __( 'Posts list', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'item_published',
					'key'          => 'item_published',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['item_published'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s published.', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Item Published', 'next-custom-fields' ),
					'instructions' => __( 'In the editor notice after publishing an item.', 'next-custom-fields' ),
					'placeholder'  => __( 'Post published.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'item_published_privately',
					'key'          => 'item_published_privately',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['item_published_privately'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s published privately.', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Item Published Privately', 'next-custom-fields' ),
					'instructions' => __( 'In the editor notice after publishing a private item.', 'next-custom-fields' ),
					'placeholder'  => __( 'Post published privately.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'item_reverted_to_draft',
					'key'          => 'item_reverted_to_draft',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['item_reverted_to_draft'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s reverted to draft.', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Item Reverted To Draft', 'next-custom-fields' ),
					'instructions' => __( 'In the editor notice after reverting an item to draft.', 'next-custom-fields' ),
					'placeholder'  => __( 'Post reverted to draft.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'item_scheduled',
					'key'          => 'item_scheduled',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['item_scheduled'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s scheduled.', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Item Scheduled', 'next-custom-fields' ),
					'instructions' => __( 'In the editor notice after scheduling an item.', 'next-custom-fields' ),
					'placeholder'  => __( 'Post scheduled.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'item_updated',
					'key'          => 'item_updated',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['item_updated'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s updated.', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Item Updated', 'next-custom-fields' ),
					'instructions' => __( 'In the editor notice after an item is updated.', 'next-custom-fields' ),
					'placeholder'  => __( 'Post updated.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'item_link',
					'key'          => 'item_link',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['item_link'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'   => __( '%s Link', 'next-custom-fields' ),
						'replace' => 'singular',
					),
					'label'        => __( 'Item Link', 'next-custom-fields' ),
					'instructions' => __( 'Title for a navigation link block variation.', 'next-custom-fields' ),
					'placeholder'  => __( 'Post Link', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'item_link_description',
					'key'          => 'item_link_description',
					'prefix'       => 'nextcf_post_type[labels]',
					'value'        => $nextcf_post_type['labels']['item_link_description'],
					'data'         => array(
						/* translators: %s Singular form of post type name */
						'label'     => __( 'A link to a %s.', 'next-custom-fields' ),
						'replace'   => 'singular',
						'transform' => 'lower',
					),
					'label'        => __( 'Item Link Description', 'next-custom-fields' ),
					'instructions' => __( 'Description for a navigation link block variation.', 'next-custom-fields' ),
					'placeholder'  => __( 'A link to a post.', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'enter_title_here',
					'key'          => 'enter_title_here',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['enter_title_here'],
					'label'        => __( 'Title Placeholder', 'next-custom-fields' ),
					'instructions' => __( 'In the editor used as the placeholder of the title.', 'next-custom-fields' ),
					'placeholder'  => __( 'Add title', 'next-custom-fields' ),
				),
				'div',
				'field'
			);

			break;
		case 'visibility':
			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'show_ui',
					'key'          => 'show_ui',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['show_ui'],
					'label'        => __( 'Show In UI', 'next-custom-fields' ),
					'instructions' => __( 'Items can be edited and managed in the admin dashboard.', 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'show_in_menu',
					'key'          => 'show_in_menu',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['show_in_menu'],
					'label'        => __( 'Show In Admin Menu', 'next-custom-fields' ),
					'instructions' => __( 'Admin editor navigation in the sidebar menu.', 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
					'conditions'   => array(
						'field'    => 'show_ui',
						'operator' => '==',
						'value'    => 1,
					),
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'admin_menu_parent',
					'key'          => 'admin_menu_parent',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['admin_menu_parent'],
					'placeholder'  => 'edit.php?post_type={parent_page}',
					'label'        => __( 'Admin Menu Parent', 'next-custom-fields' ),
					'instructions' => __( 'By default the post type will get a new top level item in the admin menu. If an existing top level item is supplied here, the post type will be added as a submenu item under it.', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'show_in_menu',
						'operator' => '==',
						'value'    => 1,
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'number',
					'name'         => 'menu_position',
					'key'          => 'menu_position',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['menu_position'],
					'label'        => __( 'Menu Position', 'next-custom-fields' ),
					'instructions' => __( 'The position in the sidebar menu in the admin dashboard.', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'show_in_menu',
						'operator' => '==',
						'value'    => 1,
					),
				),
				'div',
				'field'
			);

			// Set the default value for the icon field.
			$nextcf_default_icon_value = array(
				'type'  => 'dashicons',
				'value' => 'dashicons-admin-post',
			);

			if ( empty( $nextcf_post_type['menu_icon'] ) ) {
				$nextcf_post_type['menu_icon'] = $nextcf_default_icon_value;
			}

			// Backwards compatibility for before the icon picker was introduced.
			if ( is_string( $nextcf_post_type['menu_icon'] ) ) {
				// If the old value was a string that starts with dashicons-, assume it's a dashicon.
				if ( false !== strpos( $nextcf_post_type['menu_icon'], 'dashicons-' ) ) {
					$nextcf_post_type['menu_icon'] = array(
						'type'  => 'dashicons',
						'value' => $nextcf_post_type['menu_icon'],
					);
				} else {
					$nextcf_post_type['menu_icon'] = array(
						'type'  => 'url',
						'value' => $nextcf_post_type['menu_icon'],
					);
				}
			}

			nextcf_render_field_wrap(
				array(
					'type'        => 'icon_picker',
					'name'        => 'menu_icon',
					'key'         => 'menu_icon',
					'prefix'      => 'nextcf_post_type',
					'value'       => $nextcf_post_type['menu_icon'],
					'label'       => __( 'Menu Icon', 'next-custom-fields' ),
					'placeholder' => 'dashicons-admin-post',
					'conditions'  => array(
						array(
							'field'    => 'show_in_menu',
							'operator' => '==',
							'value'    => '1',
						),
						array(
							'field'    => 'admin_menu_parent',
							'operator' => '==',
							'value'    => '',
						),
					),
				),
				'div',
				'field'
			);

			$nextcf_enable_meta_box_cb_edit  = nextcf_get_setting( 'enable_meta_box_cb_edit' );
			$nextcf_meta_box_cb_instructions = __( 'A PHP function name to be called when setting up the meta boxes for the edit screen. For security, this callback will be executed in a special context without access to any superglobals like $_POST or $_GET.', 'next-custom-fields' );

			// Only show if user is allowed to update, or if it already has a value.
			if ( $nextcf_enable_meta_box_cb_edit || ! empty( $nextcf_post_type['register_meta_box_cb'] ) ) {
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
						'name'         => 'register_meta_box_cb',
						'key'          => 'register_meta_box_cb',
						'prefix'       => 'nextcf_post_type',
						'value'        => $nextcf_post_type['register_meta_box_cb'],
						'label'        => __( 'Custom Meta Box Callback', 'next-custom-fields' ),
						'instructions' => $nextcf_meta_box_cb_instructions,
						'readonly'     => ! $nextcf_enable_meta_box_cb_edit,
						'conditions'   => array(
							'field'    => 'show_ui',
							'operator' => '==',
							'value'    => '1',
						),
					),
					'div',
					'field'
				);
			}

			nextcf_render_field_wrap(
				array(
					'type'       => 'seperator',
					'conditions' => array(
						'field'    => 'show_ui',
						'operator' => '==',
						'value'    => 1,
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'show_in_admin_bar',
					'key'          => 'show_in_admin_bar',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['show_in_admin_bar'],
					'label'        => __( 'Show In Admin Bar', 'next-custom-fields' ),
					'instructions' => __( "Appears as an item in the 'New' menu in the admin bar.", 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
					'conditions'   => array(
						'field'    => 'show_ui',
						'operator' => '==',
						'value'    => 1,
					),
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'show_in_nav_menus',
					'key'          => 'show_in_nav_menus',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['show_in_nav_menus'],
					'label'        => __( 'Appearance Menus Support', 'next-custom-fields' ),
					'instructions' => __( "Allow items to be added to menus in the 'Appearance' > 'Menus' screen. Must be turned on in 'Screen options'.", 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'exclude_from_search',
					'key'          => 'exclude_from_search',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['exclude_from_search'],
					'label'        => __( 'Exclude From Search', 'next-custom-fields' ),
					'instructions' => __( 'Sets whether posts should be excluded from search results and taxonomy archive pages.', 'next-custom-fields' ),
					'ui'           => true,
				)
			);

			break;
		case 'permissions':
			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'rename_capabilities',
					'key'          => 'rename_capabilities',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['rename_capabilities'],
					'label'        => __( 'Rename Capabilities', 'next-custom-fields' ),
					'instructions' => __( "By default the capabilities of the post type will inherit the 'Post' capability names, eg. edit_post, delete_posts. Enable to use post type specific capabilities, eg. edit_{singular}, delete_{plural}.", 'next-custom-fields' ),
					'default'      => false,
					'ui'           => true,
				),
				'div'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'singular_capability_name',
					'key'          => 'singular_capability_name',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['singular_capability_name'],
					'label'        => __( 'Singular Capability Name', 'next-custom-fields' ),
					'instructions' => __( 'Choose another post type to base the capabilities for this post type.', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'rename_capabilities',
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
					'name'         => 'plural_capability_name',
					'key'          => 'plural_capability_name',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['plural_capability_name'],
					'label'        => __( 'Plural Capability Name', 'next-custom-fields' ),
					'instructions' => __( 'Optionally provide a plural to be used in capabilities.', 'next-custom-fields' ),
					'conditions'   => array(
						'field'    => 'rename_capabilities',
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
						'field'    => 'rename_capabilities',
						'operator' => '==',
						'value'    => '1',
					),
				),
				'div',
				'field'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'can_export',
					'key'          => 'can_export',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['can_export'],
					'label'        => __( 'Can Export', 'next-custom-fields' ),
					'instructions' => __( "Allow the post type to be exported from 'Tools' > 'Export'.", 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => 1,
				),
				'div'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'delete_with_user',
					'key'          => 'delete_with_user',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['delete_with_user'],
					'label'        => __( 'Delete With User', 'next-custom-fields' ),
					'instructions' => __( 'Delete items by a user when that user is deleted.', 'next-custom-fields' ),
					'ui'           => 1,
				),
				'div'
			);
			break;
		case 'urls':
			nextcf_render_field_wrap(
				array(
					'type'         => 'select',
					'name'         => 'permalink_rewrite',
					'key'          => 'permalink_rewrite',
					'prefix'       => 'nextcf_post_type[rewrite]',
					'value'        => isset( $nextcf_post_type['rewrite']['permalink_rewrite'] ) ? $nextcf_post_type['rewrite']['permalink_rewrite'] : 'post_type_key',
					'label'        => __( 'Permalink Rewrite', 'next-custom-fields' ),
					/* translators: this string will be appended with the new permalink structure. */
					'instructions' => __( 'Rewrite the URL using the post type key as the slug. Your permalink structure will be', 'next-custom-fields' ) . ' {slug}.',
					'choices'      => array(
						'post_type_key'    => __( 'Post Type Key', 'next-custom-fields' ),
						'custom_permalink' => __( 'Custom Permalink', 'next-custom-fields' ),
						'no_permalink'     => __( 'No Permalink (prevent URL rewriting)', 'next-custom-fields' ),
					),
					'default'      => 'post_type_key',
					'hide_search'  => true,
					'data'         => array(
						/* translators: this string will be appended with the new permalink structure. */
						'post_type_key_instructions'    => __( 'Rewrite the URL using the post type key as the slug. Your permalink structure will be', 'next-custom-fields' ) . ' {slug}.',
						/* translators: this string will be appended with the new permalink structure. */
						'custom_permalink_instructions' => __( 'Rewrite the URL using a custom slug defined in the input below. Your permalink structure will be', 'next-custom-fields' ) . ' {slug}.',
						'no_permalink_instructions'     => __( 'Permalinks for this post type are disabled.', 'next-custom-fields' ),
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
					'prefix'       => 'nextcf_post_type[rewrite]',
					'value'        => isset( $nextcf_post_type['rewrite']['slug'] ) ? $nextcf_post_type['rewrite']['slug'] : '',
					'label'        => __( 'URL Slug', 'next-custom-fields' ),
					'instructions' => __( 'Customize the slug used in the URL.', 'next-custom-fields' ),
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
					'prefix'       => 'nextcf_post_type[rewrite]',
					'value'        => isset( $nextcf_post_type['rewrite']['with_front'] ) ? $nextcf_post_type['rewrite']['with_front'] : true,
					'label'        => __( 'Front URL Prefix', 'next-custom-fields' ),
					'instructions' => __( 'Alters the permalink structure to add the `WP_Rewrite::$front` prefix to URLs.', 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
					'conditions'   => array(
						'field'    => 'permalink_rewrite',
						'operator' => '!=',
						'value'    => 'no_permalink',
					),
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'feeds',
					'key'          => 'feeds',
					'prefix'       => 'nextcf_post_type[rewrite]',
					'value'        => isset( $nextcf_post_type['rewrite']['feeds'] ) ? $nextcf_post_type['rewrite']['feeds'] : $nextcf_post_type['has_archive'],
					'label'        => __( 'Feed URL', 'next-custom-fields' ),
					'instructions' => __( 'RSS feed URL for the post type items.', 'next-custom-fields' ),
					'ui'           => true,
					'conditions'   => array(
						'field'    => 'permalink_rewrite',
						'operator' => '!=',
						'value'    => 'no_permalink',
					),
				)
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'pages',
					'key'          => 'pages',
					'prefix'       => 'nextcf_post_type[rewrite]',
					'value'        => isset( $nextcf_post_type['rewrite']['pages'] ) ? $nextcf_post_type['rewrite']['pages'] : true,
					'label'        => __( 'Pagination', 'next-custom-fields' ),
					'instructions' => __( 'Pagination support for the items URLs such as the archives.', 'next-custom-fields' ),
					'ui'           => true,
					'default'      => 1,
					'conditions'   => array(
						'field'    => 'permalink_rewrite',
						'operator' => '!=',
						'value'    => 'no_permalink',
					),
				)
			);

			nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'has_archive',
					'key'          => 'has_archive',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['has_archive'],
					'label'        => __( 'Archive', 'next-custom-fields' ),
					'instructions' => __( 'Has an item archive that can be customized with an archive template file in your theme.', 'next-custom-fields' ),
					'ui'           => true,
				),
				'div'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'has_archive_slug',
					'key'          => 'has_archive_slug',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['has_archive_slug'],
					'label'        => __( 'Archive Slug', 'next-custom-fields' ),
					'instructions' => __( 'Custom slug for the Archive URL.', 'next-custom-fields' ),
					'ui'           => true,
					'conditions'   => array(
						'field'    => 'has_archive',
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
					'type'         => 'true_false',
					'name'         => 'publicly_queryable',
					'key'          => 'publicly_queryable',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['publicly_queryable'],
					'label'        => __( 'Publicly Queryable', 'next-custom-fields' ),
					'instructions' => __( 'URLs for an item and items can be accessed with a query string.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				),
				'div'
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
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['query_var'],
					'label'        => __( 'Query Variable Support', 'next-custom-fields' ),
					'instructions' => __( 'Items can be accessed using the non-pretty permalink, eg. {post_type}={post_slug}.', 'next-custom-fields' ),
					'choices'      => array(
						'post_type_key'    => __( 'Post Type Key', 'next-custom-fields' ),
						'custom_query_var' => __( 'Custom Query Variable', 'next-custom-fields' ),
						'none'             => __( 'No Query Variable Support', 'next-custom-fields' ),
					),
					'default'      => 1,
					'hide_search'  => true,
					'class'        => 'query_var',
					'conditions'   => array(
						'field'    => 'publicly_queryable',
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
					'name'         => 'query_var_name',
					'key'          => 'query_var_name',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['query_var_name'],
					'label'        => __( 'Query Variable', 'next-custom-fields' ),
					'instructions' => __( 'Customize the query variable name.', 'next-custom-fields' ),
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
		case 'rest_api':
			nextcf_render_field_wrap(
				array(
					'type'         => 'true_false',
					'name'         => 'show_in_rest',
					'key'          => 'show_in_rest',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['show_in_rest'],
					'label'        => __( 'Show In REST API', 'next-custom-fields' ),
					'instructions' => __( 'Exposes this post type in the REST API. Required to use the block editor.', 'next-custom-fields' ),
					'default'      => 1,
					'ui'           => true,
				),
				'div'
			);

			nextcf_render_field_wrap(
				array(
					'type'         => 'text',
					'name'         => 'rest_base',
					'key'          => 'rest_base',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['rest_base'],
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
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['rest_namespace'],
					'label'        => __( 'Namespace Route', 'next-custom-fields' ),
					'instructions' => __( 'The namespace part of the REST API URL.', 'next-custom-fields' ),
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
					'name'         => 'rest_controller_class',
					'key'          => 'rest_controller_class',
					'prefix'       => 'nextcf_post_type',
					'value'        => $nextcf_post_type['rest_controller_class'],
					'label'        => __( 'Controller Class', 'next-custom-fields' ),
					'instructions' => __( 'Optional custom controller to use instead of `WP_REST_Posts_Controller`.', 'next-custom-fields' ),
					'default'      => 'WP_REST_Posts_Controller',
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

	do_action( "nextcf/post_type/render_settings_tab/{$tab_key}", $nextcf_post_type );

	echo '</div>';
}
