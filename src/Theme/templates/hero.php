<?php
/**
 * Starter template: Hero section.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'hero',
	'order'       => 30,
	'title'       => __( 'Hero section', 'next-custom-fields' ),
	'description' => __( 'Big heading, intro text, background image and call-to-action buttons for the top of a page.', 'next-custom-fields' ),
	'icon'        => 'dashicons-cover-image',
	'location'    => 'page',
	'fields'      => array(
		array(
			'label'    => __( 'Heading', 'next-custom-fields' ),
			'name'     => 'hero_heading',
			'type'     => 'text',
			'required' => 1,
		),
		array(
			'label' => __( 'Intro text', 'next-custom-fields' ),
			'name'  => 'hero_text',
			'type'  => 'textarea',
			'rows'  => 3,
		),
		array(
			'label'         => __( 'Background image', 'next-custom-fields' ),
			'name'          => 'hero_image',
			'type'          => 'image',
			'return_format' => 'array',
			'preview_size'  => 'medium',
		),
		array(
			'label'         => __( 'Primary button', 'next-custom-fields' ),
			'name'          => 'hero_primary_button',
			'type'          => 'link',
			'return_format' => 'array',
		),
		array(
			'label'         => __( 'Secondary button', 'next-custom-fields' ),
			'name'          => 'hero_secondary_button',
			'type'          => 'link',
			'return_format' => 'array',
		),
		array(
			'label'         => __( 'Text alignment', 'next-custom-fields' ),
			'name'          => 'hero_alignment',
			'type'          => 'button_group',
			'choices'       => array(
				'left'   => __( 'Left', 'next-custom-fields' ),
				'center' => __( 'Center', 'next-custom-fields' ),
				'right'  => __( 'Right', 'next-custom-fields' ),
			),
			'default_value' => 'center',
		),
	),
);
