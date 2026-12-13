<?php
/**
 * Starter template: Product details.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'product',
	'order'       => 40,
	'title'       => __( 'Product details', 'next-custom-fields' ),
	'description' => __( 'Price, sale price, SKU, stock status, image gallery and a specifications table.', 'next-custom-fields' ),
	'icon'        => 'dashicons-cart',
	'location'    => 'post',
	'fields'      => array(
		array(
			'label' => __( 'Price', 'next-custom-fields' ),
			'name'  => 'price',
			'type'  => 'number',
			'min'   => 0,
			'step'  => 0.01,
		),
		array(
			'label' => __( 'Sale price', 'next-custom-fields' ),
			'name'  => 'sale_price',
			'type'  => 'number',
			'min'   => 0,
			'step'  => 0.01,
		),
		array(
			'label' => __( 'SKU', 'next-custom-fields' ),
			'name'  => 'sku',
			'type'  => 'text',
		),
		array(
			'label'         => __( 'In stock', 'next-custom-fields' ),
			'name'          => 'in_stock',
			'type'          => 'true_false',
			'ui'            => 1,
			'default_value' => 1,
		),
		array(
			'label'         => __( 'Gallery', 'next-custom-fields' ),
			'name'          => 'gallery',
			'type'          => 'gallery',
			'return_format' => 'array',
		),
		array(
			'label'        => __( 'Specifications', 'next-custom-fields' ),
			'name'         => 'specifications',
			'type'         => 'repeater',
			'layout'       => 'table',
			'button_label' => __( 'Add specification', 'next-custom-fields' ),
			'sub_fields'   => array(
				array(
					'label' => __( 'Label', 'next-custom-fields' ),
					'name'  => 'label',
					'type'  => 'text',
				),
				array(
					'label' => __( 'Value', 'next-custom-fields' ),
					'name'  => 'value',
					'type'  => 'text',
				),
			),
		),
	),
);
