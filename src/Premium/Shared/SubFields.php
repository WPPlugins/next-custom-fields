<?php
/**
 * Helpers shared by field types that store rows of sub fields
 * (Repeater, Flexible Content).
 *
 * Storage convention (compatible with the template loop API: nextcf_have_rows(), nextcf_get_sub_field()):
 *   {name}                 => number of rows (or the layout list for Flexible Content)
 *   {name}_{row}_{sub}     => value of sub field {sub} in row {row}
 *
 * @package NextCF
 */

namespace NextCF\Premium\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sub-field naming / lookup helpers.
 */
final class SubFields {

	/**
	 * Row key used by the hidden "template" row rendered for JavaScript cloning.
	 */
	const CLONE_INDEX = 'nextcfcloneindex';

	/**
	 * Returns the sub field's own (unprefixed) name.
	 *
	 * @param array $sub_field Sub field settings.
	 * @return string
	 */
	public static function base_name( array $sub_field ): string {
		return (string) ( isset( $sub_field['_name'] ) && '' !== $sub_field['_name'] ? $sub_field['_name'] : $sub_field['name'] );
	}

	/**
	 * Returns a copy of $sub_field whose `name` points at the storage key for row $index.
	 *
	 * @param array  $sub_field   Sub field settings.
	 * @param string $parent_name Storage name of the parent field (already prefixed when nested).
	 * @param int    $index       Zero-based row index.
	 * @return array
	 */
	public static function for_row( array $sub_field, string $parent_name, int $index ): array {
		$sub_field['_name'] = self::base_name( $sub_field );
		$sub_field['name']  = $parent_name . '_' . $index . '_' . $sub_field['_name'];
		return $sub_field;
	}

	/**
	 * Finds a sub field's value inside a submitted / provided row.
	 * Rows coming from the edit form are keyed by field key; rows passed to
	 * nextcf_update_field() from PHP are usually keyed by field name. Both are accepted.
	 *
	 * @param array $row       Row data.
	 * @param array $sub_field Sub field settings.
	 * @return array{0: bool, 1: mixed} [found, value]
	 */
	public static function row_value( array $row, array $sub_field ): array {
		if ( array_key_exists( $sub_field['key'], $row ) ) {
			return array( true, $row[ $sub_field['key'] ] );
		}

		$name = self::base_name( $sub_field );
		if ( '' !== $name && array_key_exists( $name, $row ) ) {
			return array( true, $row[ $name ] );
		}

		return array( false, null );
	}

	/**
	 * Normalises submitted rows: drops the JS template row and non-array entries,
	 * keeps submission order and remembers each row's original index when known.
	 *
	 * Rows rendered by the server carry keys like "row-3" (original index 3); rows
	 * added in the browser carry a random id; rows passed from PHP are plain lists.
	 *
	 * @param mixed $value Raw submitted value.
	 * @return array<int, array{origin: int|null, key: string, row: array}>
	 */
	public static function normalize_rows( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$rows = array();
		foreach ( $value as $key => $row ) {
			if ( self::CLONE_INDEX === $key || ! is_array( $row ) ) {
				continue;
			}

			$origin = null;
			if ( is_string( $key ) && preg_match( '/^row-(\d+)$/', $key, $match ) ) {
				$origin = (int) $match[1];
			}

			$rows[] = array(
				'origin' => $origin,
				'key'    => (string) $key,
				'row'    => $row,
			);
		}

		return $rows;
	}

	/**
	 * Forgets the original positions ("row-N" keys) of nested rows, at any depth.
	 *
	 * A nested repeater / flexible row "row-N" means "position N under the parent row as it was
	 * rendered". When the parent row itself moved, was duplicated or is new, that position
	 * belongs to another parent row, so the nested rows must be treated as new rows instead.
	 *
	 * @param mixed $value Submitted sub value.
	 * @return mixed
	 */
	public static function forget_origins( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}

		$clean = array();
		foreach ( $value as $key => $item ) {
			if ( is_string( $key ) && preg_match( '/^row-(\d+)$/', $key, $match ) ) {
				$key = 'moved-' . $match[1];
			}
			$clean[ $key ] = self::forget_origins( $item );
		}
		return $clean;
	}

	/**
	 * Builds a row label from a template such as "Speaker {index}: {field:name}".
	 *
	 * @param string $template   Label template (may be empty).
	 * @param int    $index      Zero-based row index.
	 * @param array  $row        Row values keyed by sub field key.
	 * @param array  $sub_fields Sub field settings.
	 * @param string $fallback   Label used when the template is empty, "%d" is the row number.
	 * @return string Plain text (not escaped).
	 */
	public static function row_label( string $template, int $index, array $row, array $sub_fields, string $fallback ): string {
		if ( '' === trim( $template ) ) {
			return sprintf( $fallback, $index + 1 );
		}

		$by_name = array();
		foreach ( $sub_fields as $sub_field ) {
			$by_name[ self::base_name( $sub_field ) ] = $sub_field['key'];
		}

		$label = str_replace( '{index}', (string) ( $index + 1 ), $template );

		return (string) preg_replace_callback(
			'/\{field:([A-Za-z0-9_\-]+)\}/',
			static function ( $match ) use ( $by_name, $row ) {
				$key   = $by_name[ $match[1] ] ?? null;
				$value = null !== $key && isset( $row[ $key ] ) ? $row[ $key ] : '';
				return is_scalar( $value ) ? wp_strip_all_tags( (string) $value ) : '';
			},
			$label
		);
	}
}
