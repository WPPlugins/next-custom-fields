<?php
/**
 * Discovers and registers field-powered blocks defined with block.json.
 *
 * A block folder contains a standard block.json plus a PHP render template. It becomes a
 * field-powered block when block.json has a "nextcf" key, e.g.:
 *
 *   {
 *     "apiVersion": 3,
 *     "name": "acme/latest-news",
 *     "title": "Latest News",
 *     "category": "acme-news",
 *     "icon": "list-view",
 *     "supports": { "align": [ "wide", "full" ] },
 *     "nextcf": { "renderTemplate": "render.php", "categoryTitle": "Acme News" }
 *   }
 *
 * (The native "render": "file:./render.php" key works too.) Fields are assigned with the
 * field group location rule "Block is <title>". Values live in the block's `data` attribute.
 *
 * Folders searched: {child theme}/blocks/*, {parent theme}/blocks/* and any paths added with
 * the `nextcf/block_paths` filter (a folder containing block.json, or a folder of such folders).
 *
 * @package NextCF
 */

namespace NextCF\Premium\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block registry.
 */
final class BlockRegistry {

	/**
	 * Registered field-powered blocks keyed by block name.
	 *
	 * @var array<string, array>
	 */
	private static $blocks = array();

	/**
	 * Core block categories (never re-registered).
	 */
	const CORE_CATEGORIES = array( 'text', 'media', 'design', 'widgets', 'theme', 'embed', 'reusable' );

	/**
	 * Folders that may contain block folders.
	 *
	 * @return string[]
	 */
	public static function search_paths(): array {
		$paths = array_unique( array( get_stylesheet_directory() . '/blocks', get_template_directory() . '/blocks' ) );

		/**
		 * Folders to search for field-powered blocks.
		 *
		 * @param string[] $paths Block folders, or folders of block folders.
		 */
		return array_values( array_unique( (array) apply_filters( 'nextcf/block_paths', $paths ) ) );
	}

	/**
	 * Finds every block.json with a "nextcf" key.
	 *
	 * @return array<string, array> Block folder => decoded block.json.
	 */
	public static function discover(): array {
		$found = array();

		foreach ( self::search_paths() as $path ) {
			$path = untrailingslashit( (string) $path );
			if ( '' === $path || ! is_dir( $path ) ) {
				continue;
			}

			$files = is_file( $path . '/block.json' ) ? array( $path . '/block.json' ) : (array) glob( $path . '/*/block.json' );
			foreach ( $files as $file ) {
				$metadata = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
				if ( is_array( $metadata ) && ! empty( $metadata['name'] ) && array_key_exists( 'nextcf', $metadata ) ) {
					$found[ dirname( $file ) ] = $metadata;
				}
			}
		}

		return $found;
	}

	/**
	 * Registers every discovered block (safe to call again: existing ones are replaced).
	 *
	 * @param callable $render_callback Render callback (attributes, content, WP_Block).
	 * @return array<string, array> Registered blocks.
	 */
	public static function register_all( callable $render_callback ): array {
		$registry = \WP_Block_Type_Registry::get_instance();
		self::$blocks = array();

		foreach ( self::discover() as $dir => $metadata ) {
			$name = (string) $metadata['name'];
			if ( isset( self::$blocks[ $name ] ) ) {
				continue; // A child theme block overrides the parent theme's block of the same name.
			}

			$options = is_array( $metadata['nextcf'] ) ? $metadata['nextcf'] : array();

			$attributes         = isset( $metadata['attributes'] ) && is_array( $metadata['attributes'] ) ? $metadata['attributes'] : array();
			$attributes['data'] = array(
				'type'    => 'object',
				'default' => array(),
			);

			if ( $registry->is_registered( $name ) ) {
				$registry->unregister( $name );
			}

			$type = register_block_type(
				$dir,
				array(
					'attributes'      => $attributes,
					'render_callback' => $render_callback,
				)
			);

			if ( ! $type ) {
				continue;
			}

			self::$blocks[ $name ] = array(
				'name'           => $name,
				'title'          => (string) ( $metadata['title'] ?? $name ),
				'dir'            => $dir,
				'template'       => self::template_path( $dir, $metadata ),
				'wrap'           => ! isset( $options['wrap'] ) || false !== $options['wrap'],
				'category'       => (string) ( $metadata['category'] ?? '' ),
				'category_title' => (string) ( $options['categoryTitle'] ?? '' ),
			);
		}

		return self::$blocks;
	}

	/**
	 * Absolute template path, only if it is a PHP file inside the block folder.
	 *
	 * @param string $dir      Block folder.
	 * @param array  $metadata block.json.
	 * @return string '' when missing or outside the folder.
	 */
	public static function template_path( string $dir, array $metadata ): string {
		$relative = '';
		if ( is_array( $metadata['nextcf'] ?? null ) && ! empty( $metadata['nextcf']['renderTemplate'] ) ) {
			$relative = (string) $metadata['nextcf']['renderTemplate'];
		} elseif ( ! empty( $metadata['render'] ) && is_string( $metadata['render'] ) ) {
			$relative = (string) preg_replace( '#^file:#', '', $metadata['render'] );
		}

		if ( '' === $relative ) {
			$relative = 'render.php';
		}

		$base = realpath( $dir );
		$file = realpath( $dir . '/' . ltrim( $relative, '/' ) );

		if ( ! $base || ! $file || 0 !== strpos( $file, $base . DIRECTORY_SEPARATOR ) || '.php' !== substr( $file, -4 ) ) {
			return '';
		}

		return $file;
	}

	/**
	 * All registered field-powered blocks.
	 *
	 * @return array<string, array>
	 */
	public static function all(): array {
		return self::$blocks;
	}

	/**
	 * One block.
	 *
	 * @param string $name Block name.
	 * @return array|null
	 */
	public static function get( string $name ): ?array {
		return self::$blocks[ $name ] ?? null;
	}

	/**
	 * Adds the custom categories used by field-powered blocks.
	 *
	 * @param array $categories Existing categories.
	 * @return array
	 */
	public static function block_categories( $categories ): array {
		$categories = (array) $categories;
		$existing   = wp_list_pluck( $categories, 'slug' );

		foreach ( self::$blocks as $block ) {
			$slug = $block['category'];
			if ( '' === $slug || in_array( $slug, $existing, true ) || in_array( $slug, self::CORE_CATEGORIES, true ) ) {
				continue;
			}

			$categories[] = array(
				'slug'  => $slug,
				'title' => '' !== $block['category_title'] ? $block['category_title'] : ucwords( str_replace( array( '-', '_' ), ' ', $slug ) ),
				'icon'  => null,
			);
			$existing[]   = $slug;
		}

		return $categories;
	}
}
