<?php
/**
 * Starter template: Testimonials.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'testimonials',
	'order'       => 70,
	'title'       => __( 'Testimonials', 'next-custom-fields' ),
	'description' => __( 'Customer quotes with name, company, photo and star rating.', 'next-custom-fields' ),
	'icon'        => 'dashicons-format-quote',
	'location'    => 'page',
	'fields'      => array(
		array(
			'label'        => __( 'Testimonials', 'next-custom-fields' ),
			'name'         => 'testimonials',
			'type'         => 'repeater',
			'layout'       => 'block',
			'button_label' => __( 'Add testimonial', 'next-custom-fields' ),
			'row_label'    => '{field:name}',
			'sub_fields'   => array(
				array(
					'label'    => __( 'Quote', 'next-custom-fields' ),
					'name'     => 'quote',
					'type'     => 'textarea',
					'rows'     => 3,
					'required' => 1,
				),
				array(
					'label' => __( 'Name', 'next-custom-fields' ),
					'name'  => 'name',
					'type'  => 'text',
				),
				array(
					'label' => __( 'Company / role', 'next-custom-fields' ),
					'name'  => 'company',
					'type'  => 'text',
				),
				array(
					'label'         => __( 'Photo', 'next-custom-fields' ),
					'name'          => 'photo',
					'type'          => 'image',
					'return_format' => 'array',
					'preview_size'  => 'thumbnail',
				),
				array(
					'label'         => __( 'Rating', 'next-custom-fields' ),
					'name'          => 'rating',
					'type'          => 'select',
					'choices'       => array(
						'5' => '★★★★★',
						'4' => '★★★★',
						'3' => '★★★',
						'2' => '★★',
						'1' => '★',
					),
					'default_value' => '5',
				),
			),
		),
	),
);
