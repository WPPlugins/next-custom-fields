<?php
/**
 * Renders field-powered blocks and converts their editor form input into block data.
 *
 * Block data (the `data` attribute) uses the same flat shape as stored meta, e.g.
 *   { "title": "Hi", "_title": "field_abc", "items": 2, "items_0_text": "A", ... }
 * so every field type (Repeater, Gallery, Flexible Content, Clone...) works unchanged:
 * while a block renders, its data is set up as in-memory meta and nextcf_get_field() reads from it.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block renderer / data converter.
 */
final class BlockRenderer {

	/**
	 * Input name prefix of a block's editor form.
	 *
	 * @param string $uid Form id (sanitised).
	 * @return string
	 */
	public static function input_prefix( string $uid ): string {
		return 'next-custom-fields-block_' . self::sanitize_uid( $uid );
	}

	/**
	 * Letters, digits and dashes only.
	 *
	 * @param string $uid Raw id.
	 * @return string
	 */
	public static function sanitize_uid( string $uid ): string {
		$uid = strtolower( (string) preg_replace( '/[^A-Za-z0-9\-]/', '', $uid ) );
		return '' !== $uid ? substr( $uid, 0, 40 ) : 'block';
	}

	/**
	 * A unique, temporary object id for in-memory block meta ("block_..." ids are never
	 * stored in the database).
	 *
	 * @param string $purpose Short label.
	 * @return string
	 */
	private static function temp_id( string $purpose ): string {
		return 'block_nextcf' . $purpose . wp_unique_id();
	}

	/**
	 * Field groups assigned to a block.
	 *
	 * @param string $name Block name.
	 * @return array[]
	 */
	public static function field_groups( string $name ): array {
		return nextcf_get_field_groups( array( 'block' => $name ) );
	}

	/**
	 * Top-level fields of a block, keyed by field key.
	 *
	 * @param string $name Block name.
	 * @return array<string, array>
	 */
	public static function fields( string $name ): array {
		$fields = array();
		foreach ( self::field_groups( $name ) as $group ) {
			foreach ( (array) nextcf_get_field_definitions( $group ) as $field ) {
				$fields[ $field['key'] ] = $field;
			}
		}
		return $fields;
	}

	/**
	 * Render callback for every field-powered block.
	 *
	 * @param array          $attributes Block attributes.
	 * @param string         $content    Inner content.
	 * @param \WP_Block|null $wp_block   Block instance.
	 * @return string
	 */
	public static function render( $attributes, $content = '', $wp_block = null ): string {
		$name = $wp_block instanceof \WP_Block ? $wp_block->name : (string) ( $attributes['__nextcf_name'] ?? '' );
		if ( '' === $name ) {
			$name = self::current_rest_block_name();
		}

		$definition = BlockRegistry::get( $name );
		if ( ! $definition ) {
			return '';
		}

		$is_preview = self::is_preview();
		if ( '' === $definition['template'] ) {
			return $is_preview ? '<p class="next-custom-fields-block-missing">' . esc_html__( 'This block has no render template.', 'next-custom-fields' ) . '</p>' : '';
		}

		$data      = isset( $attributes['data'] ) && is_array( $attributes['data'] ) ? $attributes['data'] : array();
		$object_id = self::temp_id( 'render' );

		// nextcf_get_field( 'name' ) inside the template reads this block's data.
		nextcf_setup_meta( $data, $object_id, true );

		$block = array(
			'name'       => $name,
			'title'      => $definition['title'],
			'id'         => $object_id,
			'data'       => $data,
			'attributes' => (array) $attributes,
			'align'      => (string) ( $attributes['align'] ?? '' ),
			'className'  => (string) ( $attributes['className'] ?? '' ),
			'is_preview' => $is_preview,
			'post_id'    => (int) get_the_ID(),
		);

		try {
			$html = self::include_template( $definition['template'], $block, (string) $content, $is_preview, $wp_block );
		} finally {
			nextcf_reset_meta( $object_id );
		}

		if ( ! $definition['wrap'] || '' === trim( $html ) ) {
			return $html;
		}

		return '<div ' . self::wrapper_attributes( $definition, $attributes ) . '>' . $html . '</div>';
	}

	/**
	 * Includes a template in an isolated scope.
	 *
	 * Variables available in the template: $block, $content, $is_preview, $post_id,
	 * $wp_block, $fields (all formatted values of the block).
	 *
	 * @param string         $template   Template file.
	 * @param array          $block      Block context.
	 * @param string         $content    Inner content.
	 * @param boolean        $is_preview Editor preview?
	 * @param \WP_Block|null $wp_block   Block instance.
	 * @return string
	 */
	private static function include_template( string $template, array $block, string $content, bool $is_preview, $wp_block ): string {
		$post_id = $block['post_id'];
		$fields  = nextcf_get_fields( $block['id'] );
		$fields  = is_array( $fields ) ? $fields : array();

		ob_start();
		include $template;
		return (string) ob_get_clean();
	}

	/**
	 * Wrapper attributes incl. alignment / custom class (also when rendered outside WP_Block,
	 * e.g. by the block-renderer REST endpoint used for editor previews).
	 *
	 * @param array $definition Block definition.
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	private static function wrapper_attributes( array $definition, array $attributes ): string {
		$classes = array( 'next-custom-fields-block', 'next-custom-fields-block-' . sanitize_html_class( str_replace( '/', '-', $definition['name'] ) ) );

		$from_wp = \WP_Block_Supports::$block_to_render ? get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) ) : '';
		if ( '' !== $from_wp ) {
			return $from_wp;
		}

		if ( ! empty( $attributes['align'] ) ) {
			$classes[] = 'align' . sanitize_html_class( (string) $attributes['align'] );
		}
		if ( ! empty( $attributes['className'] ) ) {
			foreach ( preg_split( '/\s+/', (string) $attributes['className'] ) as $class ) {
				$classes[] = sanitize_html_class( $class );
			}
		}

		return 'class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '"';
	}

	/**
	 * Whether the current render is an editor preview (block-renderer REST request).
	 *
	 * @return boolean
	 */
	public static function is_preview(): bool {
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST && isset( $_GET['context'] ) && 'edit' === sanitize_text_field( wp_unslash( $_GET['context'] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: compared to a fixed value.
			|| (bool) apply_filters( 'nextcf/blocks/is_preview', false );
	}

	/**
	 * Block name from a block-renderer REST route (when no WP_Block instance is passed).
	 *
	 * @return string
	 */
	private static function current_rest_block_name(): string {
		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
		if ( preg_match( '#/block-renderer/([a-z0-9\-]+/[a-z0-9\-]+)#', $route, $match ) ) {
			return $match[1];
		}
		return '';
	}

	/**
	 * Editor form HTML for a block, filled from its data.
	 *
	 * @param string $name Block name.
	 * @param array  $data Current block data.
	 * @param string $uid  Form id.
	 * @return string '' when the block has no fields.
	 */
	public static function form_html( string $name, array $data, string $uid ): string {
		$groups = self::field_groups( $name );
		if ( ! $groups ) {
			return '';
		}

		$object_id = self::temp_id( 'form' );
		nextcf_setup_meta( $data, $object_id, false );

		ob_start();
		try {
			foreach ( $groups as $group ) {
				$fields = (array) nextcf_get_field_definitions( $group );
				foreach ( $fields as $i => $field ) {
					$fields[ $i ]['prefix'] = self::input_prefix( $uid );
				}

				printf( '<div class="next-custom-fields-fields next-custom-fields-block-field-group -%s" data-group="%s">', esc_attr( $group['label_placement'] ), esc_attr( $group['key'] ) );
				if ( count( $groups ) > 1 ) {
					printf( '<h3 class="next-custom-fields-block-group-title">%s</h3>', esc_html( nextcf_get_field_group_title( $group ) ) );
				}
				nextcf_render_fields( $fields, $object_id, 'div', $group['instruction_placement'] );
				echo '</div>';
			}
		} finally {
			nextcf_reset_meta( $object_id );
		}

		return (string) ob_get_clean();
	}

	/**
	 * Converts submitted form values (keyed by field key, like $_POST['nextcf']) into block data,
	 * running each field type's own save logic. Values of fields that do not belong to the
	 * block are ignored; HTML is filtered for every user.
	 *
	 * @param string $name   Block name.
	 * @param array  $values Submitted values.
	 * @param string $uid    Form id (for error input names).
	 * @return array{data: array, errors: array[]}
	 */
	public static function data_from_input( string $name, array $values, string $uid ): array {
		$values = array_intersect_key( $values, self::fields( $name ) );

		// HTML is filtered for every user, including those with unfiltered_html.
		$values = wp_kses_post_deep( $values );

		nextcf_reset_validation_errors();
		nextcf_validate_values( $values, self::input_prefix( $uid ) );
		$errors = nextcf_get_validation_errors();
		nextcf_reset_validation_errors();

		$data = array();
		if ( $values ) {
			$object_id = self::temp_id( 'data' );
			$data      = (array) nextcf_setup_meta( $values, $object_id, false );
			nextcf_reset_meta( $object_id );
		}

		return array(
			'data'   => $data,
			'errors' => is_array( $errors ) ? array_values( $errors ) : array(),
		);
	}
}
