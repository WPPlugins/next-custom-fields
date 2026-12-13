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

$nextcf_duplicate_taxonomy = nextcf_get_taxonomy_from_request_args( 'nextcfduplicate' );

if ( nextcf_is_taxonomy( $nextcf_duplicate_taxonomy ) ) {
	// Reset vars that likely have to be changed.
	$nextcf_duplicate_taxonomy['key']             = uniqid( 'taxonomy_' );
	$nextcf_duplicate_taxonomy['title']           = '';
	$nextcf_duplicate_taxonomy['labels']          = array_map( '__return_empty_string', $nextcf_duplicate_taxonomy['labels'] );
	$nextcf_duplicate_taxonomy['taxonomy']        = '';
	$nextcf_duplicate_taxonomy['rewrite']['slug'] = '';
	$nextcf_duplicate_taxonomy['query_var_name']  = '';
	$nextcf_duplicate_taxonomy['rest_base']       = '';

	// Rest of the vars can be reused.
	$nextcf_taxonomy = $nextcf_duplicate_taxonomy;
}

nextcf_render_field_wrap(
	array(
		'label'       => __( 'Plural Label', 'next-custom-fields' ),
		/* translators: example taxonomy */
		'placeholder' => __( 'Genres', 'next-custom-fields' ),
		'type'        => 'text',
		'key'         => 'name',
		'name'        => 'name',
		'class'       => 'nextcf_plural_label',
		'prefix'      => 'nextcf_taxonomy[labels]',
		'value'       => $nextcf_taxonomy['labels']['name'],
		'required'    => 1,
	),
	'div',
	'field'
);

nextcf_render_field_wrap(
	array(
		'label'       => __( 'Singular Label', 'next-custom-fields' ),
		/* translators: example taxonomy */
		'placeholder' => __( 'Genre', 'next-custom-fields' ),
		'type'        => 'text',
		'key'         => 'singular_name',
		'name'        => 'singular_name',
		'class'       => 'nextcf_slugify_to_key nextcf_singular_label',
		'prefix'      => 'nextcf_taxonomy[labels]',
		'value'       => $nextcf_taxonomy['labels']['singular_name'],
		'required'    => 1,
	),
	'div',
	'field'
);

nextcf_render_field_wrap(
	array(
		'label'        => __( 'Taxonomy Key', 'next-custom-fields' ),
		'instructions' => __( 'Lower case letters, underscores and dashes only, Max 32 characters.', 'next-custom-fields' ),
		/* translators: example taxonomy */
		'placeholder'  => __( 'genre', 'next-custom-fields' ),
		'type'         => 'text',
		'key'          => 'taxonomy',
		'name'         => 'taxonomy',
		'maxlength'    => 32,
		'class'        => 'nextcf_slugified_key',
		'prefix'       => 'nextcf_taxonomy',
		'value'        => $nextcf_taxonomy['taxonomy'],
		'required'     => 1,
	),
	'div',
	'field'
);

// Allow preselecting the linked post types based on previously created post type.
$nextcf_use_post_type = nextcf_get_post_type_from_request_args( 'create-taxonomy' );
if ( $nextcf_use_post_type && ! empty( $nextcf_use_post_type['post_type'] ) ) {
	$nextcf_taxonomy['object_type'] = array( $nextcf_use_post_type['post_type'] );
}

nextcf_render_field_wrap(
	array(
		'label'        => __( 'Post Types', 'next-custom-fields' ),
		'type'         => 'select',
		'name'         => 'object_type',
		'prefix'       => 'nextcf_taxonomy',
		'value'        => $nextcf_taxonomy['object_type'],
		'choices'      => nextcf_get_pretty_post_types(),
		'multiple'     => 1,
		'ui'           => 1,
		'allow_null'   => 1,
		'instructions' => __( 'One or many post types that can be classified with this taxonomy.', 'next-custom-fields' ),
	),
	'div',
	'field'
);

nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

nextcf_render_field_wrap(
	array(
		'type'         => 'true_false',
		'key'          => 'public',
		'name'         => 'public',
		'prefix'       => 'nextcf_taxonomy',
		'value'        => $nextcf_taxonomy['public'],
		'label'        => __( 'Public', 'next-custom-fields' ),
		'instructions' => __( 'Makes a taxonomy visible on the frontend and in the admin dashboard.', 'next-custom-fields' ),
		'ui'           => true,
		'default'      => 1,
	)
);

nextcf_render_field_wrap(
	array(
		'type'         => 'true_false',
		'key'          => 'hierarchical',
		'name'         => 'hierarchical',
		'class'        => 'nextcf_hierarchical_switch',
		'prefix'       => 'nextcf_taxonomy',
		'value'        => $nextcf_taxonomy['hierarchical'],
		'label'        => __( 'Hierarchical', 'next-custom-fields' ),
		'instructions' => __( 'Hierarchical taxonomies can have descendants (like categories).', 'next-custom-fields' ),
		'ui'           => true,
	),
	'div'
);

do_action( 'nextcf/taxonomy/basic_settings', $nextcf_taxonomy );

nextcf_render_field_wrap( array( 'type' => 'seperator' ) );

nextcf_render_field_wrap(
	array(
		'label'        => __( 'Advanced Configuration', 'next-custom-fields' ),
		'instructions' => __( 'I know what I\'m doing, show me all the options.', 'next-custom-fields' ),
		'type'         => 'true_false',
		'key'          => 'advanced_configuration',
		'name'         => 'advanced_configuration',
		'prefix'       => 'nextcf_taxonomy',
		'value'        => $nextcf_taxonomy['advanced_configuration'],
		'ui'           => 1,
		'class'        => 'next-custom-fields-advanced-settings-toggle',
	)
);

?>
	<div class="next-custom-fields-hidden">
		<input type="hidden" name="nextcf_taxonomy[key]" value="<?php echo esc_attr( $nextcf_taxonomy['key'] ); ?>" />
		<input type="hidden" name="nextcf_taxonomy[import_source]" value="<?php echo esc_attr( $nextcf_taxonomy['import_source'] ); ?>" />
		<input type="hidden" name="nextcf_taxonomy[import_date]" value="<?php echo esc_attr( $nextcf_taxonomy['import_date'] ); ?>" />
	</div>
<?php
