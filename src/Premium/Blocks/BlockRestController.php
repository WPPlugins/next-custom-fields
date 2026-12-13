<?php
/**
 * REST endpoints used by the block editor:
 *   POST /next-custom-fields/v1/blocks/form  -> editor form HTML for a block (filled from its data)
 *   POST /next-custom-fields/v1/blocks/data  -> converts form input to block data + validation errors
 * Previews use WordPress's own /wp/v2/block-renderer endpoint.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block REST controller.
 */
final class BlockRestController {

	/**
	 * Route namespace.
	 */
	const NAMESPACE = 'next-custom-fields/v1';

	/**
	 * Registers the routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		$common = array(
			'name'    => array(
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => static function ( $value ) {
					return is_string( $value ) && null !== BlockRegistry::get( $value );
				},
			),
			'uid'     => array(
				'type'              => 'string',
				'default'           => 'block',
				'sanitize_callback' => static function ( $value ) {
					return BlockRenderer::sanitize_uid( is_scalar( $value ) ? (string) $value : '' );
				},
			),
			'post_id' => array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => 'absint',
			),
		);

		register_rest_route(
			self::NAMESPACE,
			'/blocks/form',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'form' ),
				'permission_callback' => array( $this, 'can_edit' ),
				'args'                => $common + array(
					'data' => array(
						'type'              => 'object',
						'default'           => array(),
						'sanitize_callback' => array( __CLASS__, 'sanitize_values' ),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/blocks/data',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'data' ),
				'permission_callback' => array( $this, 'can_edit' ),
				'args'                => $common + array(
					'values' => array(
						'type'              => 'object',
						'default'           => array(),
						'sanitize_callback' => array( __CLASS__, 'sanitize_values' ),
					),
				),
			)
		);
	}

	/**
	 * Sanitizes submitted block data / form values (REST parameters are not slashed).
	 * Keys and strings are sanitized recursively; field types sanitize again on save.
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	public static function sanitize_values( $value ): array {
		$value = nextcf_sanitize_request_args( is_array( $value ) ? $value : array() );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Only users who can edit the given post, or theme editors when no post is involved.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return boolean
	 */
	public function can_edit( \WP_REST_Request $request ): bool {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return false;
		}

		$post_id = (int) $request->get_param( 'post_id' );
		if ( $post_id > 0 ) {
			return current_user_can( 'edit_post', $post_id );
		}

		// No post (site editor, widgets...): those screens require theme editing rights.
		return current_user_can( 'edit_theme_options' );
	}

	/**
	 * Form HTML.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function form( \WP_REST_Request $request ): \WP_REST_Response {
		$this->set_form_post( (int) $request->get_param( 'post_id' ) );

		$html = BlockRenderer::form_html(
			(string) $request->get_param( 'name' ),
			(array) $request->get_param( 'data' ),
			(string) $request->get_param( 'uid' )
		);

		return rest_ensure_response(
			array(
				'html'      => $html,
				'hasFields' => '' !== $html,
				'prefix'    => BlockRenderer::input_prefix( (string) $request->get_param( 'uid' ) ),
			)
		);
	}

	/**
	 * Form input -> block data.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function data( \WP_REST_Request $request ): \WP_REST_Response {
		$this->set_form_post( (int) $request->get_param( 'post_id' ) );

		$result = BlockRenderer::data_from_input(
			(string) $request->get_param( 'name' ),
			(array) $request->get_param( 'values' ),
			(string) $request->get_param( 'uid' )
		);

		// Always a JSON object: an empty PHP array would encode as [] (the block attribute is an object).
		if ( isset( $result['data'] ) && is_array( $result['data'] ) ) {
			$result['data'] = (object) $result['data'];
		}

		return rest_ensure_response( $result );
	}

	/**
	 * Lets fields that depend on the edited post (e.g. Gallery "uploaded to this post") see it.
	 *
	 * @param int $post_id Post being edited.
	 * @return void
	 */
	private function set_form_post( int $post_id ): void {
		if ( $post_id > 0 ) {
			nextcf_set_form_data( 'post_id', $post_id );
		}
	}
}
