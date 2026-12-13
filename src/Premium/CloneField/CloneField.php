<?php
/**
 * Clone field type: reuses existing fields (or whole field groups) without copying their settings.
 *
 * Settings store only references (field / field group keys); the cloned definitions are resolved
 * when the field loads, so edits to a source field show up wherever it is cloned.
 *
 * Values belong to the clone. Storage names:
 *   Group display, or "Prefix field names" on     -> {clone_name}_{source_name}
 *   Seamless display without prefix               -> {source_name} (at the clone's own level)
 * A seamless, unprefixed name that collides with a sibling field is stored with the prefix instead,
 * so a clone can never overwrite another field's value.
 *
 * @package NextCF
 */

namespace NextCF\Premium\CloneField;

use NextCF\Premium\Shared\SubFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clone field.
 */
class CloneField extends \nextcf_field {

	/**
	 * Style handle.
	 */
	const HANDLE = 'next-custom-fields-clone';

	/**
	 * Sets up the field type.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->name          = 'clone';
		$this->label         = __( 'Clone', 'next-custom-fields' );
		$this->category      = 'layout';
		$this->description   = __( 'Reuse existing fields or whole field groups without recreating them. Changes to the original fields appear everywhere they are cloned.', 'next-custom-fields' );
		$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-clone.png';
		$this->doc_url       = '';
		$this->tutorial_url  = '';
		$this->supports      = array(
			'bindings' => false,
		);
		$this->defaults      = array(
			'clone'        => array(),
			'display'      => 'seamless',
			'layout'       => 'block',
			'prefix_label' => 0,
			'prefix_name'  => 0,
		);
		$this->have_rows     = 'single';

		$this->add_field_filter( 'nextcf/prepare_field_for_export', array( $this, 'prepare_field_for_export' ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Field settings / resolution
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Resolves the cloned fields into `sub_fields`.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function load_field( $field ) {
		$field['clone'] = CloneResolver::normalize_selectors( $field['clone'], (string) $field['key'] );

		$resolved = CloneResolver::resolve( $field );
		$subs     = array();
		$seen     = array();

		foreach ( $resolved['fields'] as $source ) {
			$sub          = $source;
			$sub['_name'] = SubFields::base_name( $source );
			$sub['name']  = $sub['_name'];
			$sub['_clone'] = $field['key'];
			$sub['parent'] = $field['key'];

			if ( $field['prefix_label'] && '' !== (string) $field['label'] ) {
				$sub['label'] = trim( $field['label'] . ' ' . $source['label'] );
			}

			// Two sources with the same name (e.g. from two groups): keep the first.
			if ( isset( $seen[ $sub['_name'] ] ) ) {
				$resolved['errors'][] = 'duplicate:' . $sub['_name'];
				continue;
			}
			$seen[ $sub['_name'] ] = true;

			$subs[] = $sub;
		}

		$field['sub_fields']          = $subs;
		$field['_nextcf_clone_errors']  = array_values( array_unique( $resolved['errors'] ) );
		// Where seamless values are stored must never change silently: when the field settings were
		// saved, the decision was stored in `prefixed_names` and is used as is. Collisions that
		// appeared later (e.g. a sibling field added afterwards) are only reported.
		$current = $this->colliding_names( $field, $subs );
		if ( isset( $field['prefixed_names'] ) && is_array( $field['prefixed_names'] ) ) {
			$field['_nextcf_prefixed_names']  = array_values( array_map( 'strval', $field['prefixed_names'] ) );
			$field['_nextcf_new_collisions'] = array_values( array_diff( $current, $field['_nextcf_prefixed_names'] ) );
		} else {
			// Code-defined clones (never saved through the settings screen) are decided from their definition.
			$field['_nextcf_prefixed_names']  = $current;
			$field['_nextcf_new_collisions'] = array();
		}

		return $field;
	}

	/**
	 * Seamless, unprefixed sub field names that would collide with a sibling field
	 * (or with an earlier sibling clone) and are therefore stored with the prefix.
	 *
	 * Uses raw sibling definitions only, so it never re-enters this clone's loading.
	 *
	 * @param array $field Clone field.
	 * @param array $subs  Resolved sub fields.
	 * @return string[]
	 */
	private function colliding_names( array $field, array $subs ): array {
		if ( 'seamless' !== $field['display'] || $field['prefix_name'] || ! $subs ) {
			return array();
		}

		// The clone stores an empty value + reference under its own name: that name is taken too.
		$taken = array( SubFields::base_name( $field ) => true );
		foreach ( $this->raw_siblings( $field ) as $sibling ) {
			if ( ( $sibling['key'] ?? '' ) === $field['key'] ) {
				break; // Only fields before this clone claim names first; later ones are its problem.
			}

			// Every sibling's own name is taken (clones store an empty value + reference under it).
			if ( ! empty( $sibling['name'] ) ) {
				$taken[ $sibling['name'] ] = true;
			}

			if ( 'clone' === ( $sibling['type'] ?? '' ) ) {
				$sibling = array_merge( $this->defaults, $sibling );
				if ( 'seamless' === $sibling['display'] && ! $sibling['prefix_name'] ) {
					foreach ( $this->raw_source_names( $sibling ) as $name ) {
						$taken[ $name ] = true;
					}
				}
			}
		}

		// Fields after the clone also claim their own names.
		$after = false;
		foreach ( $this->raw_siblings( $field ) as $sibling ) {
			if ( ( $sibling['key'] ?? '' ) === $field['key'] ) {
				$after = true;
				continue;
			}
			if ( $after && ! empty( $sibling['name'] ) ) {
				$taken[ $sibling['name'] ] = true;
			}
		}

		$prefixed = array();
		foreach ( $subs as $sub ) {
			if ( isset( $taken[ $sub['_name'] ] ) ) {
				$prefixed[] = $sub['_name'];
			}
		}

		return $prefixed;
	}

	/**
	 * Raw (unloaded) fields sharing the clone's parent, in order.
	 *
	 * @param array $field Clone field.
	 * @return array[]
	 */
	private function raw_siblings( array $field ): array {
		$parent = $field['parent'] ?? 0;
		if ( is_numeric( $parent ) && (int) $parent > 0 ) {
			return (array) nextcf_get_raw_fields( (int) $parent );
		}
		if ( is_string( $parent ) && '' !== $parent ) {
			return array_values( (array) nextcf_get_local_fields( $parent ) );
		}
		return array();
	}

	/**
	 * Names of a sibling clone's sources, from raw definitions (no recursion).
	 *
	 * @param array $clone Raw clone field.
	 * @return string[]
	 */
	private function raw_source_names( array $clone ): array {
		$names = array();
		foreach ( CloneResolver::normalize_selectors( $clone['clone'] ?? array(), (string) ( $clone['key'] ?? '' ) ) as $selector ) {
			if ( 0 === strpos( $selector, 'group_' ) ) {
				$group = nextcf_get_field_group( $selector );
				if ( $group ) {
					$fields = $group['ID'] ? nextcf_get_raw_fields( (int) $group['ID'] ) : nextcf_get_local_fields( $group['key'] );
					foreach ( (array) $fields as $raw ) {
						if ( ! empty( $raw['name'] ) ) {
							$names[] = $raw['name'];
						}
					}
				}
				continue;
			}

			$raw = nextcf_get_raw_field( $selector );
			if ( ! $raw && nextcf_is_local_field( $selector ) ) {
				$raw = nextcf_get_local_field( $selector );
			}
			if ( $raw && ! empty( $raw['name'] ) ) {
				$names[] = $raw['name'];
			}
		}
		return $names;
	}

	/**
	 * Copy of a sub field whose `name` is its storage name for this clone.
	 *
	 * @param array $field Clone field (with its storage name in `name`).
	 * @param array $sub   Sub field.
	 * @return array
	 */
	public static function storage_field( array $field, array $sub ): array {
		$base   = SubFields::base_name( $sub );
		$name   = (string) $field['name'];
		$prefix = 'group' === $field['display'] || ! empty( $field['prefix_name'] ) || in_array( $base, (array) ( $field['_nextcf_prefixed_names'] ?? array() ), true );

		if ( $prefix ) {
			$sub['name'] = $name . '_' . $base;
		} else {
			// Seamless: same level as the clone itself (inside a repeater row "team_0_clone" -> "team_0_title").
			$own    = SubFields::base_name( $field );
			$parent = ( '' !== $own && substr( $name, -strlen( $own ) ) === $own ) ? substr( $name, 0, -strlen( $own ) ) : '';
			$sub['name'] = $parent . $base;
		}

		$sub['_name'] = $base;
		return $sub;
	}

	/**
	 * Before the settings are saved: keep only valid references, never resolved fields.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function update_field( $field ) {
		$field['clone']        = CloneResolver::normalize_selectors( $field['clone'] ?? array(), (string) ( $field['key'] ?? '' ) );
		$field['display']      = 'group' === ( $field['display'] ?? '' ) ? 'group' : 'seamless';
		$field['layout']       = in_array( $field['layout'] ?? '', array( 'block', 'table', 'row' ), true ) ? $field['layout'] : 'block';
		$field['prefix_label'] = empty( $field['prefix_label'] ) ? 0 : 1;
		$field['prefix_name']  = empty( $field['prefix_name'] ) ? 0 : 1;

		// Decide once, now, which seamless names are stored with the prefix (see load_field()).
		$field['prefixed_names'] = array();
		if ( 'seamless' === $field['display'] && ! $field['prefix_name'] && ! empty( $field['key'] ) ) {
			$probe                   = array_merge( $this->defaults, $field );
			$probe['name']           = (string) ( $field['name'] ?? '' );
			$probe['_name']          = $probe['name'];
			$resolved                = CloneResolver::resolve( $probe );
			$field['prefixed_names'] = $this->colliding_names( $probe, $resolved['fields'] );

			// Already-cloned names keep where they are stored; only newly added sources are decided now.
			$stored = $this->stored_storage_decision( $field );
			if ( null !== $stored ) {
				$names     = array_map( array( SubFields::class, 'base_name' ), $resolved['fields'] );
				$kept      = array_intersect( $stored['prefixed'], $names );
				$new_names = array_diff( $names, $stored['names'] );
				$decided   = array_intersect( $field['prefixed_names'], $new_names );

				$field['prefixed_names'] = array_values( array_unique( array_merge( $kept, $decided ) ) );
			}
		}

		unset( $field['sub_fields'], $field['_nextcf_clone_errors'], $field['_nextcf_prefixed_names'], $field['_nextcf_new_collisions'] );

		return $field;
	}

	/**
	 * The storage decision of the clone as currently saved, when it was also seamless without a
	 * name prefix (otherwise switching the display / prefix setting deliberately moves values).
	 *
	 * @param array $field Field settings being saved.
	 * @return array{names: string[], prefixed: string[]}|null Cloned names and prefixed names, or null.
	 */
	private function stored_storage_decision( array $field ): ?array {
		$id     = ! empty( $field['ID'] ) ? (int) $field['ID'] : (string) $field['key'];
		$stored = nextcf_get_field_definition( $id );

		if ( ! is_array( $stored ) || 'clone' !== ( $stored['type'] ?? '' ) ) {
			return null;
		}
		if ( 'seamless' !== ( $stored['display'] ?? '' ) || ! empty( $stored['prefix_name'] ) ) {
			return null;
		}
		if ( ! isset( $stored['prefixed_names'] ) || ! is_array( $stored['prefixed_names'] ) ) {
			return null; // Never decided (e.g. code-defined): decide now.
		}

		$subs = isset( $stored['sub_fields'] ) && is_array( $stored['sub_fields'] )
			? $stored['sub_fields']
			: CloneResolver::resolve( array_merge( $this->defaults, $stored ) )['fields'];

		return array(
			'names'    => array_map( array( SubFields::class, 'base_name' ), $subs ),
			'prefixed' => array_values( array_map( 'strval', $stored['prefixed_names'] ) ),
		);
	}

	/**
	 * Export only the references.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function prepare_field_for_export( $field ) {
		unset( $field['sub_fields'], $field['_nextcf_clone_errors'], $field['_nextcf_prefixed_names'], $field['_nextcf_new_collisions'] );
		return $field;
	}

	/**
	 * General tab.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_settings( $field ) {
		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Fields', 'next-custom-fields' ),
				'instructions' => __( 'Select one or more fields, or a whole field group, to reuse.', 'next-custom-fields' ),
				'type'         => 'select',
				'name'         => 'clone',
				'multiple'     => 1,
				'ui'           => 1,
				'allow_null'   => 0,
				'choices'      => $this->source_choices( $field ),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Display', 'next-custom-fields' ),
				'instructions' => __( 'Seamless shows the cloned fields as if they were part of this group. Group shows them inside a labelled box and returns them as one array.', 'next-custom-fields' ),
				'type'         => 'radio',
				'name'         => 'display',
				'layout'       => 'horizontal',
				'choices'      => array(
					'seamless' => __( 'Seamless', 'next-custom-fields' ),
					'group'    => __( 'Group', 'next-custom-fields' ),
				),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Layout', 'next-custom-fields' ),
				'type'         => 'radio',
				'name'         => 'layout',
				'layout'       => 'horizontal',
				'choices'      => array(
					'block' => __( 'Block', 'next-custom-fields' ),
					'table' => __( 'Table', 'next-custom-fields' ),
					'row'   => __( 'Row', 'next-custom-fields' ),
				),
				'conditions'   => array(
					'field'    => 'display',
					'operator' => '==',
					'value'    => 'group',
				),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Prefix Field Labels', 'next-custom-fields' ),
				'instructions' => __( 'Shows this field\'s label before every cloned label, e.g. "Author Name".', 'next-custom-fields' ),
				'type'         => 'true_false',
				'name'         => 'prefix_label',
				'ui'           => 1,
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Prefix Field Names', 'next-custom-fields' ),
				'instructions' => __( 'Stores values as {this_field_name}_{original_name}. Turn on when the same fields are cloned more than once on a post.', 'next-custom-fields' ),
				'type'         => 'true_false',
				'name'         => 'prefix_name',
				'ui'           => 1,
			)
		);

		$this->render_status( $field );
	}

	/**
	 * Warnings shown under the settings (missing sources, cycles, renamed storage).
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	private function render_status( array $field ): void {
		$messages = $this->status_messages( $field );
		if ( ! $messages ) {
			return;
		}
		?>
		<div class="next-custom-fields-field next-custom-fields-clone-status">
			<div class="next-custom-fields-input">
				<?php foreach ( $messages as $message ) : ?>
					<p class="next-custom-fields-clone-warning"><?php echo esc_html( $message ); ?></p>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Human readable problems with this clone.
	 *
	 * @param array $field Field settings.
	 * @return string[]
	 */
	public function status_messages( array $field ): array {
		$messages = array();

		foreach ( (array) ( $field['_nextcf_clone_errors'] ?? array() ) as $error ) {
			if ( 'circular' === $error ) {
				$messages[] = __( 'A circular reference was found (a clone that includes itself). That source was skipped.', 'next-custom-fields' );
			} elseif ( 'depth' === $error ) {
				/* translators: %d: maximum nesting depth */
				$messages[] = sprintf( __( 'Clones are nested more than %d levels deep. The deepest level was skipped.', 'next-custom-fields' ), CloneResolver::MAX_DEPTH );
			} elseif ( 0 === strpos( $error, 'missing:' ) ) {
				/* translators: %s: field or field group key */
				$messages[] = sprintf( __( 'Source %s no longer exists and was skipped.', 'next-custom-fields' ), substr( $error, 8 ) );
			} elseif ( 0 === strpos( $error, 'duplicate:' ) ) {
				/* translators: %s: field name */
				$messages[] = sprintf( __( 'More than one cloned field is named "%s"; only the first is used.', 'next-custom-fields' ), substr( $error, 10 ) );
			}
		}

		$new = (array) ( $field['_nextcf_new_collisions'] ?? array() );
		if ( $new ) {
			/* translators: 1: field names */
			$messages[] = sprintf( __( 'These cloned names are now also used by other fields: %1$s. Their values keep their current storage, so both fields would share one value. Rename the other field, or turn on "Prefix Field Names" (existing values stay under the old names).', 'next-custom-fields' ), implode( ', ', $new ) );
		}

		$prefixed = (array) ( $field['_nextcf_prefixed_names'] ?? array() );
		if ( $prefixed ) {
			/* translators: 1: field names, 2: clone field name */
			$messages[] = sprintf( __( 'These names are already used by other fields, so they are stored with the prefix "%2$s_": %1$s. Turn on "Prefix Field Names" to make this explicit.', 'next-custom-fields' ), implode( ', ', $prefixed ), $field['name'] );
		}

		return $messages;
	}

	/**
	 * Choices for the source picker: every field group and its top-level fields.
	 *
	 * @param array $field Clone field being edited.
	 * @return array Grouped choices.
	 */
	private function source_choices( array $field ): array {
		$choices = array();

		foreach ( nextcf_get_field_groups() as $group ) {
			$label             = $group['title'] ? $group['title'] : $group['key'];
			$options           = array();
			/* translators: %s: field group title */
			$options[ $group['key'] ] = sprintf( __( 'All fields of "%s"', 'next-custom-fields' ), $label );

			$raw = $group['ID'] ? nextcf_get_raw_fields( (int) $group['ID'] ) : nextcf_get_local_fields( $group['key'] );
			foreach ( (array) $raw as $source ) {
				if ( empty( $source['key'] ) || $source['key'] === $field['key'] ) {
					continue;
				}
				$options[ $source['key'] ] = sprintf( '%s (%s)', $source['label'] ? $source['label'] : $source['name'], $source['name'] );
			}

			$choices[ $label ] = $options;
		}

		// Keep already-selected sources visible even if they no longer exist.
		foreach ( (array) $field['clone'] as $selector ) {
			$found = false;
			foreach ( $choices as $options ) {
				if ( isset( $options[ $selector ] ) ) {
					$found = true;
					break;
				}
			}
			if ( ! $found ) {
				/* translators: %s: key */
				$choices[ __( 'Unavailable', 'next-custom-fields' ) ][ $selector ] = sprintf( __( '%s (missing)', 'next-custom-fields' ), $selector );
			}
		}

		return $choices;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Values
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Loads every cloned value (keyed by source field key).
	 *
	 * @param mixed      $value   Unused (the clone itself stores nothing).
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return array
	 */
	public function load_value( $value, $post_id, $field ) {
		if ( is_array( $value ) ) {
			return $value; // Already-loaded values (e.g. block data).
		}

		$values = array();
		foreach ( (array) $field['sub_fields'] as $sub ) {
			$values[ $sub['key'] ] = nextcf_get_value( $post_id, self::storage_field( $field, $sub ) );
		}
		return $values;
	}

	/**
	 * Formats values keyed by the original field names.
	 *
	 * @param mixed      $value       Loaded values.
	 * @param int|string $post_id     Post ID.
	 * @param array      $field       Field settings.
	 * @param boolean    $escape_html Whether to return HTML-safe values.
	 * @return array|false
	 */
	public function format_value( $value, $post_id, $field, $escape_html = false ) {
		if ( ! is_array( $value ) || empty( $field['sub_fields'] ) ) {
			return false;
		}

		$formatted = array();
		foreach ( $field['sub_fields'] as $sub ) {
			list( , $sub_value ) = SubFields::row_value( $value, $sub );
			$formatted[ SubFields::base_name( $sub ) ] = nextcf_format_value( $sub_value, $post_id, self::storage_field( $field, $sub ), $escape_html );
		}
		return $formatted;
	}

	/**
	 * Saves every submitted cloned value under the clone's storage names.
	 * The clone itself stores only an empty value plus its reference key.
	 *
	 * @param mixed      $value   Submitted values keyed by source key (or name from PHP).
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return string
	 */
	public function update_value( $value, $post_id, $field ) {
		if ( is_array( $value ) ) {
			foreach ( (array) $field['sub_fields'] as $sub ) {
				list( $found, $sub_value ) = SubFields::row_value( $value, $sub );
				if ( $found ) {
					nextcf_update_value( $sub_value, $post_id, self::storage_field( $field, $sub ) );
				}
			}
		}

		// The clone keeps an empty value of its own: its reference key lets
		// nextcf_get_field( 'clone_name' ) find this field by name.
		return '';
	}

	/**
	 * Deletes every cloned value when the clone's value is deleted.
	 *
	 * @param int|string $post_id  Post ID.
	 * @param string     $meta_key Storage name.
	 * @param array      $field    Field settings.
	 * @return void
	 */
	public function delete_value( $post_id, $meta_key, $field ) {
		foreach ( (array) $field['sub_fields'] as $sub ) {
			nextcf_delete_value( $post_id, self::storage_field( $field, $sub ) );
		}
	}

	/**
	 * Validates every submitted cloned value.
	 *
	 * @param boolean|string $valid Current validity / message.
	 * @param mixed          $value Submitted values.
	 * @param array          $field Field settings.
	 * @param string         $input Input name.
	 * @return boolean|string
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		if ( ! is_array( $value ) ) {
			return $valid;
		}

		foreach ( (array) $field['sub_fields'] as $sub ) {
			if ( ! array_key_exists( $sub['key'], $value ) ) {
				continue;
			}
			if ( ! empty( $field['required'] ) ) {
				$sub['required'] = 1;
			}
			nextcf_validate_value( $value[ $sub['key'] ], $sub, "{$input}[{$sub['key']}]" );
		}

		return $valid;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Edit screen
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Seamless clones hide their own label so the cloned fields look native.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function prepare_field( $field ) {
		if ( 'seamless' === $field['display'] ) {
			$field['wrapper']['class'] = trim( ( $field['wrapper']['class'] ?? '' ) . ' -seamless' );
		}
		return $field;
	}

	/**
	 * Renders the cloned fields.
	 *
	 * @param array $field Field settings incl. value and input name.
	 * @return void
	 */
	public function render_field( $field ) {
		wp_enqueue_style( self::HANDLE );

		if ( empty( $field['sub_fields'] ) ) {
			if ( current_user_can( nextcf_get_setting( 'capability' ) ) ) {
				echo '<p class="next-custom-fields-clone-warning">' . esc_html__( 'The cloned fields are not available.', 'next-custom-fields' ) . '</p>';
			}
			return;
		}

		$subs = array();
		foreach ( $field['sub_fields'] as $sub ) {
			if ( isset( $field['value'][ $sub['key'] ] ) ) {
				$sub['value'] = $field['value'][ $sub['key'] ];
			} elseif ( isset( $sub['default_value'] ) ) {
				$sub['value'] = $sub['default_value'];
			}
			$sub['prefix'] = $field['name'];
			if ( ! empty( $field['required'] ) ) {
				$sub['required'] = 1;
			}
			$subs[] = $sub;
		}

		if ( 'group' === $field['display'] && 'table' === $field['layout'] ) {
			echo '<table class="next-custom-fields-table next-custom-fields-clone-table"><thead><tr>';
			foreach ( $subs as $sub ) {
				$prepared = nextcf_prepare_field( $sub );
				if ( ! $prepared ) {
					continue;
				}
				echo '<th class="next-custom-fields-th" data-key="' . esc_attr( $prepared['key'] ) . '">';
				nextcf_render_field_label( $prepared );
				nextcf_render_field_instructions( $prepared );
				echo '</th>';
			}
			echo '</tr></thead><tbody><tr class="next-custom-fields-row">';
			foreach ( $subs as $sub ) {
				nextcf_render_field_wrap( $sub, 'td' );
			}
			echo '</tr></tbody></table>';
			return;
		}

		$class = 'seamless' === $field['display'] ? '-top next-custom-fields-clone-seamless' : ( 'row' === $field['layout'] ? '-left -border' : '-top -border' );
		echo '<div class="next-custom-fields-fields ' . esc_attr( $class ) . '">';
		foreach ( $subs as $sub ) {
			nextcf_render_field_wrap( $sub );
		}
		echo '</div>';
	}

	/*
	 * ---------------------------------------------------------------------
	 * REST API
	 * ---------------------------------------------------------------------
	 */

	/**
	 * REST schema: object of cloned values.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function get_rest_schema( array $field ) {
		$properties = array();
		foreach ( (array) $field['sub_fields'] as $sub ) {
			$schema = nextcf_get_field_rest_schema( $sub );
			if ( $schema ) {
				$properties[ SubFields::base_name( $sub ) ] = $schema;
			}
		}

		return array(
			'type'       => array( 'object', 'null' ),
			'required'   => ! empty( $field['required'] ),
			'properties' => $properties,
		);
	}

	/**
	 * REST output keyed by the original field names.
	 *
	 * @param mixed      $value   Loaded values.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return array|mixed
	 */
	public function format_value_for_rest( $value, $post_id, array $field ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}

		$out = array();
		foreach ( (array) $field['sub_fields'] as $sub ) {
			list( , $sub_value ) = SubFields::row_value( $value, $sub );
			$out[ SubFields::base_name( $sub ) ] = nextcf_format_value_for_rest( $sub_value, $post_id, self::storage_field( $field, $sub ) );
		}
		return $out;
	}
}
