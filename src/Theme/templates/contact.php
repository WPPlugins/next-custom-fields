<?php
/**
 * Starter template: Contact info.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'contact',
	'order'       => 80,
	'title'       => __( 'Contact info', 'next-custom-fields' ),
	'description' => __( 'Phone, email, address, map link and opening hours.', 'next-custom-fields' ),
	'icon'        => 'dashicons-phone',
	'location'    => 'page',
	'fields'      => array(
		array(
			'label' => __( 'Phone', 'next-custom-fields' ),
			'name'  => 'contact_phone',
			'type'  => 'text',
		),
		array(
			'label' => __( 'Email', 'next-custom-fields' ),
			'name'  => 'contact_email',
			'type'  => 'email',
		),
		array(
			'label'     => __( 'Address', 'next-custom-fields' ),
			'name'      => 'contact_address',
			'type'      => 'textarea',
			'rows'      => 3,
			'new_lines' => 'br',
		),
		array(
			'label' => __( 'Map link', 'next-custom-fields' ),
			'name'  => 'contact_map_url',
			'type'  => 'url',
		),
		array(
			'label'        => __( 'Opening hours', 'next-custom-fields' ),
			'name'         => 'contact_hours',
			'type'         => 'repeater',
			'layout'       => 'table',
			'button_label' => __( 'Add row', 'next-custom-fields' ),
			'sub_fields'   => array(
				array(
					'label' => __( 'Days', 'next-custom-fields' ),
					'name'  => 'days',
					'type'  => 'text',
				),
				array(
					'label' => __( 'Hours', 'next-custom-fields' ),
					'name'  => 'hours',
					'type'  => 'text',
				),
			),
		),
	),
);
