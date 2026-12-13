<?php
/**
 * Resolves the source fields referenced by a Clone field.
 *
 * - Sources are field keys (one field) or field group keys (every top-level field of the group).
 * - Circular references (A clones B clones A, or a clone of its own group) are detected
 *   through the stack of clones currently being resolved; the offending source is skipped.
 * - Nesting deeper than MAX_DEPTH clones is refused.
 * - Missing sources are skipped and reported.
 * - Results are memoised per request and invalidated whenever any field or field group
 *   is saved, deleted, trashed or restored.
 *
 * @package NextCF
 */

namespace NextCF\Premium\CloneField;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clone source resolver.
 */
final class CloneResolver {

	/**
	 * Maximum number of clones resolving inside each other.
	 */
	const MAX_DEPTH = 5;

	/**
	 * Keys of the clone fields currently being resolved (outermost first).
	 *
	 * @var string[]
	 */
	private static $stack = array();

	/**
	 * Memoised results keyed by clone key + sources + version.
	 *
	 * @var array<string, array>
	 */
	private static $memo = array();

	/**
	 * Clones whose resolution was cut short (cycle / depth) while an outer clone was resolving.
	 * Their partially resolved definitions must not stay in the field cache.
	 *
	 * @var string[]
	 */
	private static $partial = array();

	/**
	 * Incremented whenever definitions change.
	 *
	 * @var int
	 */
	private static $version = 0;

	/**
	 * Registers cache invalidation hooks.
	 *
	 * @return void
	 */
	public static function register_invalidation(): void {
		foreach ( array( 'nextcf/update_field_group', 'nextcf/delete_field_group', 'nextcf/trash_field_group', 'nextcf/untrash_field_group', 'nextcf/delete_field' ) as $hook ) {
			add_action( $hook, array( self::class, 'invalidate' ) );
		}

		// nextcf/update_field is a filter: pass the field through unchanged.
		add_filter(
			'nextcf/update_field',
			static function ( $field ) {
				self::invalidate();
				return $field;
			},
			1
		);
	}

	/**
	 * Drops every memoised resolution.
	 *
	 * @return void
	 */
	public static function invalidate(): void {
		self::$memo = array();
		++self::$version;
	}

	/**
	 * Current cache version (for tests / diagnostics).
	 *
	 * @return int
	 */
	public static function version(): int {
		return self::$version;
	}

	/**
	 * Normalises the "clone" setting to a unique list of field / field group keys.
	 *
	 * @param mixed  $selectors Raw setting.
	 * @param string $self_key  Key of the clone field itself (never allowed as a source).
	 * @return string[]
	 */
	public static function normalize_selectors( $selectors, string $self_key = '' ): array {
		if ( is_string( $selectors ) ) {
			$selectors = '' === $selectors ? array() : explode( ',', $selectors );
		}

		$clean = array();
		foreach ( (array) $selectors as $selector ) {
			$selector = trim( (string) $selector );
			if ( '' === $selector || $selector === $self_key ) {
				continue;
			}
			if ( preg_match( '/^(field|group)_[A-Za-z0-9_]+$/', $selector ) ) {
				$clean[ $selector ] = $selector;
			}
		}

		return array_values( $clean );
	}

	/**
	 * Resolves the sources of a clone field.
	 *
	 * @param array $clone Clone field settings (needs key and clone).
	 * @return array{fields: array[], errors: string[]} Source field settings (as loaded) and error codes.
	 */
	public static function resolve( array $clone ): array {
		$key       = (string) $clone['key'];
		$selectors = self::normalize_selectors( $clone['clone'] ?? array(), $key );

		if ( in_array( $key, self::$stack, true ) ) {
			self::$partial[] = $key;
			return array(
				'fields' => array(),
				'errors' => array( 'circular' ),
			);
		}

		if ( count( self::$stack ) >= self::MAX_DEPTH ) {
			self::$partial[] = $key;
			return array(
				'fields' => array(),
				'errors' => array( 'depth' ),
			);
		}

		$memo_key = $key . '|' . implode( ',', $selectors ) . '|' . self::$version;
		if ( isset( self::$memo[ $memo_key ] ) ) {
			return self::$memo[ $memo_key ];
		}

		self::$stack[] = $key;

		$fields = array();
		$errors = array();

		try {
			foreach ( $selectors as $selector ) {
				if ( 0 === strpos( $selector, 'group_' ) ) {
					$group = nextcf_get_field_group( $selector );
					if ( ! $group ) {
						$errors[] = 'missing:' . $selector;
						continue;
					}

					foreach ( (array) nextcf_get_field_definitions( $group ) as $source ) {
						if ( self::is_self_or_ancestor( $source ) ) {
							$errors[] = 'circular';
							continue;
						}
						$fields[ $source['key'] ] = $source;
					}
					continue;
				}

				if ( in_array( $selector, self::$stack, true ) ) {
					$errors[] = 'circular';
					continue;
				}

				$source = nextcf_get_field_definition( $selector );
				if ( ! $source ) {
					$errors[] = 'missing:' . $selector;
					continue;
				}

				// A source that is itself a clone which hit a cycle / the depth limit: report it here too.
				foreach ( array( 'circular', 'depth' ) as $code ) {
					if ( ! empty( $source['_nextcf_clone_errors'] ) && in_array( $code, $source['_nextcf_clone_errors'], true ) ) {
						$errors[] = $code;
					}
				}

				$fields[ $source['key'] ] = $source;
			}
		} finally {
			array_pop( self::$stack );
		}

		if ( self::$stack && $errors ) {
			self::$partial[] = $key; // Nested and incomplete: may differ from a direct load.
		}

		// Outermost resolution finished: forget partially resolved nested clones so a
		// direct nextcf_get_field_definition() of them resolves fully instead of reusing the cut-down copy.
		if ( ! self::$stack && self::$partial ) {
			$store = nextcf_get_store( 'fields' );
			foreach ( array_unique( self::$partial ) as $partial_key ) {
				if ( $partial_key !== $key ) {
					$store->remove( $partial_key );
				}
			}
			self::$partial = array();
		}

		$result = array(
			'fields' => array_values( $fields ),
			'errors' => array_values( array_unique( $errors ) ),
		);

		// Results produced while an outer clone is still resolving may be partial: don't memoise them.
		if ( ! self::$stack ) {
			self::$memo[ $memo_key ] = $result;
		}

		return $result;
	}

	/**
	 * Whether a field is one of the clones currently being resolved.
	 *
	 * @param array $field Field settings.
	 * @return boolean
	 */
	private static function is_self_or_ancestor( array $field ): bool {
		return in_array( (string) ( $field['key'] ?? '' ), self::$stack, true );
	}
}
