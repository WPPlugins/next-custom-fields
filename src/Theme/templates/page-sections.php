<?php
/**
 * Starter template: Page sections (flexible content page builder).
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'page-sections',
	'order'       => 35,
	'title'       => __( 'Page builder sections', 'next-custom-fields' ),
	'description' => __( 'Let editors build pages from sections: text, image + text, call to action and quote.', 'next-custom-fields' ),
	'icon'        => 'dashicons-layout',
	'location'    => 'page',
	'fields'      => array(
		array(
			'label'        => __( 'Sections', 'next-custom-fields' ),
			'name'         => 'sections',
			'type'         => 'flexible_content',
			'button_label' => __( 'Add section', 'next-custom-fields' ),
			'layouts'      => array(
				array(
					'name'       => 'text',
					'label'      => __( 'Text', 'next-custom-fields' ),
					'display'    => 'block',
					'sub_fields' => array(
						array(
							'label' => __( 'Title', 'next-custom-fields' ),
							'name'  => 'title',
							'type'  => 'text',
						),
						array(
							'label' => __( 'Content', 'next-custom-fields' ),
							'name'  => 'content',
							'type'  => 'wysiwyg',
						),
					),
				),
				array(
					'name'       => 'image_text',
					'label'      => __( 'Image + text', 'next-custom-fields' ),
					'display'    => 'block',
					'sub_fields' => array(
						array(
							'label'         => __( 'Image', 'next-custom-fields' ),
							'name'          => 'image',
							'type'          => 'image',
							'return_format' => 'array',
						),
						array(
							'label' => __( 'Title', 'next-custom-fields' ),
							'name'  => 'title',
							'type'  => 'text',
						),
						array(
							'label' => __( 'Text', 'next-custom-fields' ),
							'name'  => 'text',
							'type'  => 'textarea',
						),
						array(
							'label'   => __( 'Image position', 'next-custom-fields' ),
							'name'    => 'image_position',
							'type'    => 'button_group',
							'choices' => array(
								'left'  => __( 'Left', 'next-custom-fields' ),
								'right' => __( 'Right', 'next-custom-fields' ),
							),
						),
					),
				),
				array(
					'name'       => 'cta',
					'label'      => __( 'Call to action', 'next-custom-fields' ),
					'display'    => 'block',
					'sub_fields' => array(
						array(
							'label' => __( 'Heading', 'next-custom-fields' ),
							'name'  => 'heading',
							'type'  => 'text',
						),
						array(
							'label'         => __( 'Button', 'next-custom-fields' ),
							'name'          => 'button',
							'type'          => 'link',
							'return_format' => 'array',
						),
					),
				),
				array(
					'name'       => 'quote',
					'label'      => __( 'Quote', 'next-custom-fields' ),
					'display'    => 'block',
					'sub_fields' => array(
						array(
							'label' => __( 'Quote', 'next-custom-fields' ),
							'name'  => 'quote',
							'type'  => 'textarea',
						),
						array(
							'label' => __( 'Author', 'next-custom-fields' ),
							'name'  => 'author',
							'type'  => 'text',
						),
					),
				),
			),
		),
	),
);
