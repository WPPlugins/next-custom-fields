<?php
/**
 * "Code" dialog for options pages: template snippets that read every field shown on an
 * options page with that page's storage ID (rendered by assets/theme/ux.js).
 *
 * @package NextCF
 */

namespace NextCF\Theme;

use NextCF\Premium\OptionsPages\PageRegistry;
use NextCF\Premium\OptionsPages\SettingsScreen;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options page code snippets.
 */
final class OptionsPageCode {

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public static function boot(): void {
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_action( 'add_meta_boxes_' . SettingsScreen::POST_TYPE, array( __CLASS__, 'add_meta_box' ), 20 );
		add_action( 'nextcf/options_page/prepare_screen', array( __CLASS__, 'prepare_options_screen' ) );
		add_action( 'nextcf/options_page/title_actions', array( __CLASS__, 'title_action' ) );
	}

	/**
	 * Whether the current user may see the code (the users who manage field groups).
	 *
	 * @return bool
	 */
	public static function user_can(): bool {
		return current_user_can( (string) nextcf_get_setting( 'capability' ) );
	}

	/**
	 * Options page screen: load the dialog script for users who see the "Code" button.
	 *
	 * @return void
	 */
	public static function prepare_options_screen(): void {
		if ( self::user_can() ) {
			add_action( 'admin_enqueue_scripts', array( Theme::class, 'enqueue_ux' ), 30 );
		}
	}

	/**
	 * "</> Code" button next to the title of an options page.
	 *
	 * @param array $page Options page.
	 * @return void
	 */
	public static function title_action( $page ): void {
		if ( is_array( $page ) && self::user_can() ) {
			echo wp_kses( self::link( $page, 'page-title-action' ), self::LINK_HTML );
		}
	}

	/**
	 * Whether the options pages module is available.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		return class_exists( PageRegistry::class ) && post_type_exists( SettingsScreen::POST_TYPE );
	}

	/**
	 * Storage ID of every registered options page, keyed by slug (used by the field "Code" dialog).
	 *
	 * @return array<string, array{title: string, storage: string}>
	 */
	public static function pages(): array {
		if ( ! class_exists( PageRegistry::class ) ) {
			return array();
		}

		$pages = array();
		foreach ( PageRegistry::all() as $slug => $page ) {
			$pages[ $slug ] = array(
				'title'   => (string) $page['page_title'],
				'storage' => (string) $page['post_id'],
			);
		}
		return $pages;
	}

	/**
	 * Normalised definition of an options page post (also for drafts, which are not registered).
	 *
	 * @param \WP_Post $post Options page post.
	 * @return array
	 */
	public static function page_for_post( $post ): array {
		$stored = (array) get_post_meta( $post->ID, SettingsScreen::META_KEY, true );
		return PageRegistry::normalize( array_merge( $stored, array( 'page_title' => $post->post_title ) ) );
	}

	/**
	 * Field summary in the shape ux.js describe() produces.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function summary( array $field ): array {
		$info = array(
			'label'        => (string) ( $field['label'] ?? '' ),
			'name'         => (string) ( $field['name'] ?? '' ),
			'type'         => (string) ( $field['type'] ?? 'text' ),
			'returnFormat' => (string) ( $field['return_format'] ?? '' ),
			'multiple'     => ! empty( $field['multiple'] ),
			'children'     => array(),
			'layouts'      => array(),
		);

		$sub_fields = isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ? $field['sub_fields'] : array();

		if ( 'flexible_content' === $info['type'] ) {
			foreach ( (array) ( $field['layouts'] ?? array() ) as $key => $layout ) {
				if ( empty( $layout['name'] ) ) {
					continue;
				}
				$layout_key = (string) ( $layout['key'] ?? $key );
				$children   = isset( $layout['sub_fields'] ) && is_array( $layout['sub_fields'] )
					? $layout['sub_fields']
					: array_filter(
						$sub_fields,
						static function ( $sub ) use ( $layout_key ) {
							return isset( $sub['parent_layout'] ) && (string) $sub['parent_layout'] === $layout_key;
						}
					);

				$info['layouts'][] = array(
					'name'     => (string) $layout['name'],
					'children' => array_values( array_map( array( __CLASS__, 'summary' ), $children ) ),
				);
			}
		} else {
			$info['children'] = array_values( array_map( array( __CLASS__, 'summary' ), $sub_fields ) );
		}

		return $info;
	}

	/**
	 * Data for the options page "Code" dialog.
	 *
	 * @param array $page Normalised options page.
	 * @return array{title: string, slug: string, storage: string, groups: array}
	 */
	public static function data( array $page ): array {
		$groups = array();
		if ( '' !== (string) $page['slug'] ) {
			foreach ( nextcf_get_field_groups( array( 'options_page' => $page['slug'] ) ) as $group ) {
				$fields = array();
				foreach ( (array) nextcf_get_field_definitions( $group ) as $field ) {
					if ( ! empty( $field['name'] ) ) {
						$fields[] = self::summary( $field );
					}
				}
				$groups[] = array(
					'title'  => (string) $group['title'],
					'fields' => $fields,
				);
			}
		}

		return array(
			'title'   => (string) $page['page_title'],
			'slug'    => (string) $page['slug'],
			'storage' => (string) $page['post_id'],
			'groups'  => $groups,
		);
	}

	/**
	 * Markup allowed in the "Code" link.
	 */
	const LINK_HTML = array(
		'a' => array(
			'href'                  => true,
			'class'                 => true,
			'data-ncf-options-code' => true,
		),
	);

	/**
	 * Markup of the "Code" link.
	 *
	 * @param array  $page  Normalised options page.
	 * @param string $class Extra classes.
	 * @return string
	 */
	public static function link( array $page, string $class = '' ): string {
		return sprintf(
			'<a href="#" class="ncf-options-code %1$s" data-ncf-options-code="%2$s">%3$s</a>',
			esc_attr( $class ),
			esc_attr( (string) wp_json_encode( self::data( $page ) ) ),
			'&lt;/&gt; ' . esc_html__( 'Code', 'next-custom-fields' )
		);
	}

	/**
	 * "Code" row action on the options pages list.
	 *
	 * @param array    $actions Row actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( ! $post instanceof \WP_Post || SettingsScreen::POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! self::available() ) {
			return $actions;
		}
		if ( ! self::user_can() ) {
			return $actions;
		}

		$actions['ncf_code'] = self::link( self::page_for_post( $post ) );
		return $actions;
	}

	/**
	 * "Use in your theme" box on the options page edit screen.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public static function add_meta_box( $post ): void {
		if ( ! $post instanceof \WP_Post || 'auto-draft' === $post->post_status || ! self::available() ) {
			return;
		}
		add_meta_box( 'next-custom-fields-options-page-code', __( 'Use in your theme', 'next-custom-fields' ), array( __CLASS__, 'render_meta_box' ), SettingsScreen::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Renders the "Use in your theme" box.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public static function render_meta_box( $post ): void {
		$page = self::page_for_post( $post );
		echo '<p class="description">';
		printf(
			/* translators: %s: storage ID */
			esc_html__( 'Values of this page are read with the storage ID %s.', 'next-custom-fields' ),
			'<code>' . esc_html( $page['post_id'] ) . '</code>'
		);
		echo '</p><p>';
		echo wp_kses( self::link( $page, 'button' ), self::LINK_HTML );
		echo '</p>';
	}
}
