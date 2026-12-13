<?php
/**
 * Starter template: Event.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'event',
	'order'       => 60,
	'title'       => __( 'Event', 'next-custom-fields' ),
	'description' => __( 'Start and end time, venue or online link, ticket price and a registration button.', 'next-custom-fields' ),
	'icon'        => 'dashicons-calendar-alt',
	'location'    => 'post',
	'fields'      => array(
		array(
			'label'          => __( 'Starts', 'next-custom-fields' ),
			'name'           => 'event_start',
			'type'           => 'date_time_picker',
			'display_format' => 'd/m/Y g:i a',
			'return_format'  => 'Y-m-d H:i:s',
			'required'       => 1,
		),
		array(
			'label'          => __( 'Ends', 'next-custom-fields' ),
			'name'           => 'event_end',
			'type'           => 'date_time_picker',
			'display_format' => 'd/m/Y g:i a',
			'return_format'  => 'Y-m-d H:i:s',
		),
		array(
			'label'         => __( 'Format', 'next-custom-fields' ),
			'name'          => 'event_format',
			'type'          => 'button_group',
			'choices'       => array(
				'in_person' => __( 'In person', 'next-custom-fields' ),
				'online'    => __( 'Online', 'next-custom-fields' ),
				'hybrid'    => __( 'Hybrid', 'next-custom-fields' ),
			),
			'default_value' => 'in_person',
		),
		array(
			'label' => __( 'Venue', 'next-custom-fields' ),
			'name'  => 'event_venue',
			'type'  => 'text',
		),
		array(
			'label' => __( 'Online link', 'next-custom-fields' ),
			'name'  => 'event_online_url',
			'type'  => 'url',
		),
		array(
			'label' => __( 'Ticket price', 'next-custom-fields' ),
			'name'  => 'event_price',
			'type'  => 'number',
			'min'   => 0,
		),
		array(
			'label'         => __( 'Registration', 'next-custom-fields' ),
			'name'          => 'event_registration',
			'type'          => 'link',
			'return_format' => 'array',
		),
	),
);
