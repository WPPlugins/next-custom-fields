<?php
/**
 * Starter template: FAQ.
 *
 * @package NextCF
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'faq',
	'order'       => 20,
	'title'       => __( 'FAQ', 'next-custom-fields' ),
	'description' => __( 'A list of questions and answers editors can add, reorder and remove.', 'next-custom-fields' ),
	'icon'        => 'dashicons-editor-help',
	'location'    => 'page',
	'fields'      => array(
		array(
			'label' => __( 'Section title', 'next-custom-fields' ),
			'name'  => 'faq_title',
			'type'  => 'text',
		),
		array(
			'label'        => __( 'Questions', 'next-custom-fields' ),
			'name'         => 'faq_items',
			'type'         => 'repeater',
			'layout'       => 'block',
			'button_label' => __( 'Add question', 'next-custom-fields' ),
			'row_label'    => '{field:question}',
			'sub_fields'   => array(
				array(
					'label'    => __( 'Question', 'next-custom-fields' ),
					'name'     => 'question',
					'type'     => 'text',
					'required' => 1,
				),
				array(
					'label'        => __( 'Answer', 'next-custom-fields' ),
					'name'         => 'answer',
					'type'         => 'wysiwyg',
					'toolbar'      => 'basic',
					'media_upload' => 0,
				),
			),
		),
	),
);
