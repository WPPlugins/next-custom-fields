<?php
/**
 * Starter template: SEO meta.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'seo',
	'order'       => 50,
	'title'       => __( 'SEO meta', 'next-custom-fields' ),
	'description' => __( 'Custom title, meta description, social sharing image and a no-index switch.', 'next-custom-fields' ),
	'icon'        => 'dashicons-search',
	'location'    => 'post',
	'fields'      => array(
		array(
			'label'        => __( 'SEO title', 'next-custom-fields' ),
			'name'         => 'seo_title',
			'type'         => 'text',
			'maxlength'    => 60,
			'instructions' => __( 'Shown in search results. Up to 60 characters.', 'next-custom-fields' ),
		),
		array(
			'label'        => __( 'Meta description', 'next-custom-fields' ),
			'name'         => 'seo_description',
			'type'         => 'textarea',
			'rows'         => 3,
			'maxlength'    => 160,
			'instructions' => __( 'Up to 160 characters.', 'next-custom-fields' ),
		),
		array(
			'label'         => __( 'Social sharing image', 'next-custom-fields' ),
			'name'          => 'seo_image',
			'type'          => 'image',
			'return_format' => 'url',
			'instructions'  => __( 'Recommended size: 1200 × 630 px.', 'next-custom-fields' ),
		),
		array(
			'label'   => __( 'Hide from search engines', 'next-custom-fields' ),
			'name'    => 'seo_noindex',
			'type'    => 'true_false',
			'ui'      => 1,
			'message' => __( 'Add "noindex" to this page', 'next-custom-fields' ),
		),
	),
);
