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

$nextcf_duplicate_post_type = nextcf_get_post_type_from_request_args( 'nextcfduplicate' );

if ( nextcf_is_post_type( $nextcf_duplicate_post_type ) ) {
	// Reset vars that likely have to be changed.
	$nextcf_duplicate_post_type['key']             = uniqid( 'post_type_' );
	$nextcf_duplicate_post_type['title']           = '';
	$nextcf_duplicate_post_type['labels']          = array_map( '__return_empty_string', $nextcf_duplicate_post_type['labels'] );
	$nextcf_duplicate_post_type['post_type']       = '';
	$nextcf_duplicate_post_type['rest_base']       = '';
	$nextcf_duplicate_post_type['query_var_name']  = '';
	$nextcf_duplicate_post_type['rewrite']['slug'] = '';

	// Rest of the vars can be reused.
	$nextcf_post_type = $nextcf_duplicate_post_type;
}

nextcf_render_field_wrap(
	array(
		'label'       => __( 'Plural Label', 'next-custom-fields' ),
		/* translators: example post type */
		'placeholder' => __( 'Movies', 'next-custom-fields' ),
		'type'        => 'text',
		'name'        => 'name',
		'key'         => 'name',
		'class'       => 'nextcf_plural_label',
		'prefix'      => 'nextcf_post_type[labels]',
		'value'       => $nextcf_post_type['labels']['name'],
		'required'    => true,
	),
	'div',
	'field'
);

nextcf_render_field_wrap(
	array(
		'label'       => __( 'Singular Label', 'next-custom-fields' ),
		/* translators: example post type */
		'placeholder' => __( 'Movie', 'next-custom-fields' ),
		'type'        => 'text',
		'name'        => 'singular_name',
		'key'         => 'singular_name',
		'class'       => 'nextcf_slugify_to_key nextcf_singular_label',
		'prefix'      => 'nextcf_post_type[labels]',
		'value'       => $nextcf_post_type['labels']['singular_name'],
		'required'    => true,
	),
	'div',
	'field'
);

nextcf_render_field_wrap(
	array(
		'label'        => __( 'Post Type Key', 'next-custom-fields' ),
		'instructions' => __( 'Lower case letters, underscores and dashes only, Max 20 characters.', 'next-custom-fields' ),
		/* translators: example post type */
		'placeholder'  => __( 'movie', 'next-custom-fields' ),
		'type'         => 'text',
		'name'         => 'post_type',
		'key'          => 'post_type',
		'maxlength'    => 20,
		'class'        => 'nextcf_slugified_key',
		'prefix'       => 'nextcf_post_type',
		'value'        => $nextcf_post_type['post_type'],
		'required'     => true,
	),
	'div',
	'field'
);

// Allow preselecting the linked taxonomies based on previously created taxonomy.
$nextcf_use_taxonomy = nextcf_get_taxonomy_from_request_args( 'create-post-type' );
if ( $nextcf_use_taxonomy && ! empty( $nextcf_use_taxonomy['taxonomy'] ) ) {
	$nextcf_post_type['taxonomies'] = array( $nextcf_use_taxonomy['taxonomy'] );
}

nextcf_render_field_wrap(
	array(
		'type'         => 'select',
		'name'         => 'taxonomies',
		'key'          => 'taxonomies',
		'prefix'       => 'nextcf_post_type',
		'value'        => $nextcf_post_type['taxonomies'],
		'label'        => __( 'Taxonomies', 'next-custom-fields' ),
		'instructions' => __( 'Select existing taxonomies to classify items of the post type.', 'next-custom-fields' ),
		'choices'      => nextcf_get_taxonomy_labels(),
		'ui'           => true,
		'allow_null'   => true,
		'multiple'     => true,
	),
	'div',
	'field'
);

nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

nextcf_render_field_wrap(
	array(
		'type'         => 'true_false',
		'name'         => 'public',
		'key'          => 'public',
		'prefix'       => 'nextcf_post_type',
		'value'        => $nextcf_post_type['public'],
		'label'        => __( 'Public', 'next-custom-fields' ),
		'instructions' => __( 'Visible on the frontend and in the admin dashboard.', 'next-custom-fields' ),
		'ui'           => true,
		'default'      => 1,
	),
	'div'
);

nextcf_render_field_wrap(
	array(
		'type'         => 'true_false',
		'name'         => 'hierarchical',
		'key'          => 'hierarchical',
		'class'        => 'nextcf_hierarchical_switch',
		'prefix'       => 'nextcf_post_type',
		'value'        => $nextcf_post_type['hierarchical'],
		'label'        => __( 'Hierarchical', 'next-custom-fields' ),
		'instructions' => __( 'Hierarchical post types can have descendants (like pages).', 'next-custom-fields' ),
		'ui'           => true,
	),
	'div'
);

do_action( 'nextcf/post_type/basic_settings', $nextcf_post_type );

nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

nextcf_render_field_wrap(
	array(
		'label'        => __( 'Advanced Configuration', 'next-custom-fields' ),
		'instructions' => __( 'I know what I\'m doing, show me all the options.', 'next-custom-fields' ),
		'type'         => 'true_false',
		'name'         => 'advanced_configuration',
		'key'          => 'advanced_configuration',
		'prefix'       => 'nextcf_post_type',
		'value'        => $nextcf_post_type['advanced_configuration'],
		'ui'           => 1,
		'class'        => 'next-custom-fields-advanced-settings-toggle',
	)
);

?>
<div class="next-custom-fields-hidden">
	<input type="hidden" name="nextcf_post_type[key]" value="<?php echo esc_attr( $nextcf_post_type['key'] ); ?>" />
	<input type="hidden" name="nextcf_post_type[import_source]" value="<?php echo esc_attr( $nextcf_post_type['import_source'] ); ?>" />
	<input type="hidden" name="nextcf_post_type[import_date]" value="<?php echo esc_attr( $nextcf_post_type['import_date'] ); ?>" />
</div>
<?php
