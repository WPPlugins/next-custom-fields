<?php
/**
 * Starter template: Team member.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'team-member',
	'order'       => 10,
	'title'       => __( 'Team member', 'next-custom-fields' ),
	'description' => __( 'Photo, name, role, short bio and social links for a person.', 'next-custom-fields' ),
	'icon'        => 'dashicons-groups',
	'location'    => 'post',
	'fields'      => array(
		array(
			'label'         => __( 'Photo', 'next-custom-fields' ),
			'name'          => 'photo',
			'type'          => 'image',
			'return_format' => 'array',
			'preview_size'  => 'medium',
		),
		array(
			'label'    => __( 'Full name', 'next-custom-fields' ),
			'name'     => 'full_name',
			'type'     => 'text',
			'required' => 1,
		),
		array(
			'label' => __( 'Job title', 'next-custom-fields' ),
			'name'  => 'job_title',
			'type'  => 'text',
		),
		array(
			'label' => __( 'Short bio', 'next-custom-fields' ),
			'name'  => 'bio',
			'type'  => 'textarea',
			'rows'  => 4,
		),
		array(
			'label' => __( 'Email', 'next-custom-fields' ),
			'name'  => 'email',
			'type'  => 'email',
		),
		array(
			'label'        => __( 'Social links', 'next-custom-fields' ),
			'name'         => 'social_links',
			'type'         => 'repeater',
			'layout'       => 'table',
			'button_label' => __( 'Add link', 'next-custom-fields' ),
			'sub_fields'   => array(
				array(
					'label'   => __( 'Network', 'next-custom-fields' ),
					'name'    => 'network',
					'type'    => 'select',
					'choices' => array(
						'linkedin'  => 'LinkedIn',
						'x'         => 'X',
						'facebook'  => 'Facebook',
						'instagram' => 'Instagram',
						'github'    => 'GitHub',
						'website'   => __( 'Website', 'next-custom-fields' ),
					),
				),
				array(
					'label' => __( 'URL', 'next-custom-fields' ),
					'name'  => 'url',
					'type'  => 'url',
				),
			),
		),
	),
);
