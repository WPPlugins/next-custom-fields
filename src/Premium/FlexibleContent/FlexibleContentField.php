<?php
/**
 * Flexible Content field type: an ordered list of rows, each built from one of
 * several predefined layouts with its own sub fields.
 *
 * Settings: `layouts` = list of [key, name, label, description, display, min, max]; the
 * layout's sub fields are stored as normal child fields with a `parent_layout` setting.
 *
 * Storage: {name} = ordered list of layout names; {name}_{row}_{sub} = sub values.
 * Loaded value: rows keyed by sub field key plus `nextcf_fc_layout` (the layout name).
 *
 * @package NextCF
 */

namespace NextCF\Premium\FlexibleContent;

use NextCF\Premium\Shared\SubFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flexible Content field.
 */
class FlexibleContentField extends \nextcf_field {

	/**
	 * Script / style handle (edit screen).
	 */
	const HANDLE = 'next-custom-fields-flexible';

	/**
	 * Script / style handle (field group builder).
	 */
	const BUILDER_HANDLE = 'next-custom-fields-flexible-builder';

	/**
	 * Row key holding the layout name (read by nextcf_get_row_layout()).
	 */
	const LAYOUT_KEY = 'nextcf_fc_layout';

	/**
	 * Placeholder key of the hidden "new layout" template in the builder.
	 */
	const TEMPLATE_LAYOUT = 'layout_nextcftemplate';

	/**
	 * Sets up the field type.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->name          = 'flexible_content';
		$this->label         = __( 'Flexible Content', 'next-custom-fields' );
		$this->category      = 'layout';
		$this->description   = __( 'A page-builder style field: define layouts (e.g. Hero, Two Columns, Call to Action), each with its own sub fields, and let editors add, reorder and collapse sections built from them.', 'next-custom-fields' );
		$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-flexible-content.png';
		$this->doc_url       = '';
		$this->tutorial_url  = '';
		$this->supports      = array(
			'bindings' => false,
		);
		$this->defaults      = array(
			'layouts'       => array(),
			'min'           => 0,
			'max'           => 0,
			'button_label'  => '',
			'empty_message' => '',
		);

		$this->add_field_filter( 'nextcf/prepare_field_for_export', array( $this, 'prepare_field_for_export' ) );
		$this->add_field_filter( 'nextcf/prepare_field_for_import', array( $this, 'prepare_field_for_import' ) );
		add_filter( 'nextcf/get_sub_field/type=flexible_content', array( $this, 'get_sub_field' ), 10, 3 );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Layout definitions
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Default values of one layout.
	 *
	 * @return array
	 */
	public static function layout_defaults(): array {
		return array(
			'key'         => '',
			'name'        => '',
			'label'       => '',
			'description' => '',
			'display'     => 'block',
			'min'         => 0,
			'max'         => 0,
			'sub_fields'  => array(),
			// Names this layout had before it was renamed: rows saved under them still resolve to it.
			'previous_names' => array(),
		);
	}

	/**
	 * Normalises layout definitions: list order kept, every layout has a stable key,
	 * a unique machine name, a label and valid limits. The builder template is dropped.
	 *
	 * @param mixed  $layouts   Layouts (list, or keyed by layout key as submitted by the builder).
	 * @param string $field_key Owning field key (used to derive keys for code-defined layouts).
	 * @return array List of layouts.
	 */
	public static function normalize_layouts( $layouts, string $field_key = '' ): array {
		if ( ! is_array( $layouts ) ) {
			return array();
		}

		$normalized = array();
		$names      = array();

		foreach ( $layouts as $array_key => $layout ) {
			if ( ! is_array( $layout ) ) {
				continue;
			}

			$layout = array_merge( self::layout_defaults(), $layout );

			$key = (string) ( '' !== (string) $layout['key'] ? $layout['key'] : ( is_string( $array_key ) ? $array_key : '' ) );
			if ( self::TEMPLATE_LAYOUT === $key ) {
				continue;
			}

			$label = trim( wp_strip_all_tags( (string) $layout['label'] ) );
			$name  = self::sanitize_name( (string) $layout['name'] );
			if ( '' === $name ) {
				$name = self::sanitize_name( $label );
			}
			if ( '' === $name ) {
				$name = 'layout';
			}

			// Names identify rows in the database, so they must be unique within the field.
			$base   = $name;
			$suffix = 2;
			while ( isset( $names[ $name ] ) ) {
				$name = $base . '_' . $suffix++;
			}
			$names[ $name ] = true;

			if ( ! preg_match( '/^layout_[A-Za-z0-9]+$/', $key ) ) {
				$key = 'layout_' . substr( md5( $field_key . '|' . $name ), 0, 13 );
			}

			$normalized[] = array(
				'key'         => $key,
				'name'        => $name,
				'label'       => '' !== $label ? $label : ucwords( str_replace( array( '_', '-' ), ' ', $name ) ),
				'description' => trim( wp_strip_all_tags( (string) $layout['description'] ) ),
				'display'     => in_array( $layout['display'], array( 'block', 'row', 'table' ), true ) ? $layout['display'] : 'block',
				'min'         => max( 0, (int) $layout['min'] ),
				'max'         => max( 0, (int) $layout['max'] ),
				'sub_fields'  => is_array( $layout['sub_fields'] ) ? $layout['sub_fields'] : array(),
				'previous_names' => self::clean_names( $layout['previous_names'], array( $name ) ),
			);
		}

		return $normalized;
	}

	/**
	 * Sanitised, unique, non-empty layout names, without the excluded ones.
	 *
	 * @param mixed    $names   Names.
	 * @param string[] $exclude Names to leave out.
	 * @return string[]
	 */
	private static function clean_names( $names, array $exclude = array() ): array {
		$clean = array();
		foreach ( (array) $names as $name ) {
			$name = is_scalar( $name ) ? self::sanitize_name( (string) $name ) : '';
			if ( '' !== $name && ! in_array( $name, $exclude, true ) ) {
				$clean[ $name ] = $name;
			}
		}
		return array_values( $clean );
	}

	/**
	 * Machine-name sanitiser: lowercase letters, digits, underscores and dashes.
	 *
	 * @param string $name Raw name / label.
	 * @return string
	 */
	public static function sanitize_name( string $name ): string {
		$name = strtolower( remove_accents( $name ) );
		$name = preg_replace( '/[^a-z0-9_\-]+/', '_', $name );
		return trim( (string) $name, '_-' );
	}

	/**
	 * Finds a layout by name.
	 *
	 * @param array  $field Field settings.
	 * @param string $name  Layout name.
	 * @return array|null
	 */
	public static function get_layout( array $field, string $name ): ?array {
		foreach ( (array) $field['layouts'] as $layout ) {
			if ( $layout['name'] === $name ) {
				return $layout;
			}
		}

		// Rows saved before the layout was renamed.
		foreach ( (array) $field['layouts'] as $layout ) {
			if ( in_array( $name, (array) ( $layout['previous_names'] ?? array() ), true ) ) {
				return $layout;
			}
		}

		return null;
	}

	/**
	 * Current name of the layout a stored name refers to (the stored name itself when unknown).
	 *
	 * @param array  $field Field settings.
	 * @param string $name  Stored layout name.
	 * @return string
	 */
	private static function current_name( array $field, string $name ): string {
		$layout = self::get_layout( $field, $name );
		return $layout ? $layout['name'] : $name;
	}

	/**
	 * Loads child fields into their layouts. Children without a known layout are
	 * attached to the first layout so they stay editable.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function load_field( $field ) {
		$layouts  = self::normalize_layouts( $field['layouts'], (string) $field['key'] );
		$children = nextcf_get_field_definitions( $field );

		$by_key = array();
		foreach ( $layouts as $i => $layout ) {
			$layouts[ $i ]['sub_fields'] = array();
			$by_key[ $layout['key'] ]    = $i;
		}

		foreach ( (array) $children as $child ) {
			$target = $by_key[ $child['parent_layout'] ?? '' ] ?? ( $layouts ? 0 : null );
			if ( null !== $target ) {
				$layouts[ $target ]['sub_fields'][] = $child;
			}
		}

		$field['layouts']    = $layouts;
		$field['sub_fields'] = (array) $children;
		$field['min']        = max( 0, (int) $field['min'] );
		$field['max']        = max( 0, (int) $field['max'] );

		return $field;
	}

	/**
	 * Before the field settings are saved: clean layouts, never store sub fields inside them.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function update_field( $field ) {
		$layouts = self::normalize_layouts( $field['layouts'] ?? array(), (string) ( $field['key'] ?? '' ) );

		// Remember renamed layouts (matched by their stable key) so rows stored under an old name keep working.
		$previous = array();
		$stored   = ! empty( $field['ID'] ) ? nextcf_get_field_definition( (int) $field['ID'] ) : false;
		if ( is_array( $stored ) && ! empty( $stored['layouts'] ) ) {
			foreach ( self::normalize_layouts( $stored['layouts'], (string) ( $stored['key'] ?? '' ) ) as $old ) {
				$previous[ $old['key'] ] = array_merge( $old['previous_names'], array( $old['name'] ) );
			}
		}
		$current_names = wp_list_pluck( $layouts, 'name' );

		foreach ( $layouts as $i => $layout ) {
			unset( $layouts[ $i ]['sub_fields'] );
			$layouts[ $i ]['previous_names'] = self::clean_names(
				array_merge( $layout['previous_names'], $previous[ $layout['key'] ] ?? array() ),
				$current_names // A name in use by a layout always means that layout.
			);
		}

		$field['layouts'] = $layouts;
		unset( $field['sub_fields'] );

		return $field;
	}

	/**
	 * Resolves sub fields inside a nextcf_have_rows() loop against the current row's layout,
	 * so two layouts may both use a name such as "title".
	 *
	 * @param array|false $sub_field Found sub field.
	 * @param string      $selector  Name or key requested.
	 * @param array       $field     Flexible Content field.
	 * @return array|false
	 */
	public function get_sub_field( $sub_field, $selector, $field ) {
		$loop = nextcf_get_loop( 'active' );
		if ( ! $loop || empty( $loop['field']['key'] ) || $loop['field']['key'] !== $field['key'] ) {
			return $sub_field;
		}

		$row    = $loop['value'][ $loop['i'] ] ?? null;
		$layout = is_array( $row ) && isset( $row[ self::LAYOUT_KEY ] ) ? self::get_layout( $field, (string) $row[ self::LAYOUT_KEY ] ) : null;

		if ( $layout ) {
			$found = nextcf_search_fields( $selector, $layout['sub_fields'] );
			if ( $found ) {
				return $found;
			}
		}

		return $sub_field;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Field group builder (settings)
	 * ---------------------------------------------------------------------
	 */

	/**
	 * General tab: layouts builder.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_settings( $field ) {
		wp_enqueue_script( self::BUILDER_HANDLE );
		wp_enqueue_style( self::BUILDER_HANDLE );

		$layouts = $field['layouts'] ? $field['layouts'] : self::normalize_layouts(
			array(
				array(
					'name'  => 'layout',
					'label' => __( 'Layout', 'next-custom-fields' ),
				),
			),
			(string) $field['key'] . microtime()
		);
		?>
		<div class="next-custom-fields-field next-custom-fields-field-setting-fc_layouts" data-name="layouts">
			<div class="next-custom-fields-label">
				<label><?php esc_html_e( 'Layouts', 'next-custom-fields' ); ?></label>
				<p class="description"><?php esc_html_e( 'Each layout is a section type editors can add (e.g. Hero, Two Columns, Call to Action), with its own sub fields.', 'next-custom-fields' ); ?></p>
			</div>
			<div class="next-custom-fields-input">
				<div class="next-custom-fields-fc-builder" data-prefix="<?php echo esc_attr( $field['prefix'] ); ?>">
					<div class="next-custom-fields-fc-builder-layouts">
						<?php
						foreach ( $layouts as $layout ) {
							$this->render_builder_layout( $field, $layout );
						}
						?>
					</div>
					<div class="next-custom-fields-fc-builder-template" hidden>
						<?php
						$this->render_builder_layout(
							$field,
							array_merge(
								self::layout_defaults(),
								array(
									'key'   => self::TEMPLATE_LAYOUT,
									'label' => '',
								)
							)
						);
						?>
					</div>
					<p class="next-custom-fields-fc-builder-footer">
						<button type="button" class="button" data-event="fc-add-layout"><?php esc_html_e( 'Add Layout', 'next-custom-fields' ); ?></button>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * One layout block in the builder.
	 *
	 * @param array $field  Flexible Content field.
	 * @param array $layout Layout.
	 * @return void
	 */
	private function render_builder_layout( array $field, array $layout ): void {
		$prefix = $field['prefix'] . '[layouts][' . $layout['key'] . ']';
		$id     = nextcf_idify( $prefix );
		?>
		<div class="next-custom-fields-fc-layout" data-layout-key="<?php echo esc_attr( $layout['key'] ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[key]" value="<?php echo esc_attr( $layout['key'] ); ?>" />
			<div class="next-custom-fields-fc-layout-head">
				<span class="next-custom-fields-fc-layout-handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'next-custom-fields' ); ?>" aria-hidden="true"></span>
				<label class="next-custom-fields-fc-layout-setting -label">
					<span><?php esc_html_e( 'Label', 'next-custom-fields' ); ?></span>
					<input type="text" id="<?php echo esc_attr( $id ); ?>-label" name="<?php echo esc_attr( $prefix ); ?>[label]" value="<?php echo esc_attr( $layout['label'] ); ?>" data-fc-setting="label" />
				</label>
				<label class="next-custom-fields-fc-layout-setting -name">
					<span><?php esc_html_e( 'Name', 'next-custom-fields' ); ?></span>
					<input type="text" id="<?php echo esc_attr( $id ); ?>-name" name="<?php echo esc_attr( $prefix ); ?>[name]" value="<?php echo esc_attr( $layout['name'] ); ?>" data-fc-setting="name" />
				</label>
				<label class="next-custom-fields-fc-layout-setting -display">
					<span><?php esc_html_e( 'Layout', 'next-custom-fields' ); ?></span>
					<select id="<?php echo esc_attr( $id ); ?>-display" name="<?php echo esc_attr( $prefix ); ?>[display]">
						<?php
						foreach ( array(
							'block' => __( 'Block', 'next-custom-fields' ),
							'table' => __( 'Table', 'next-custom-fields' ),
							'row'   => __( 'Row', 'next-custom-fields' ),
						) as $value => $text ) {
							printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $layout['display'], $value, false ), esc_html( $text ) );
						}
						?>
					</select>
				</label>
				<label class="next-custom-fields-fc-layout-setting -min">
					<span><?php esc_html_e( 'Min', 'next-custom-fields' ); ?></span>
					<input type="number" min="0" id="<?php echo esc_attr( $id ); ?>-min" name="<?php echo esc_attr( $prefix ); ?>[min]" value="<?php echo $layout['min'] ? (int) $layout['min'] : ''; ?>" />
				</label>
				<label class="next-custom-fields-fc-layout-setting -max">
					<span><?php esc_html_e( 'Max', 'next-custom-fields' ); ?></span>
					<input type="number" min="0" id="<?php echo esc_attr( $id ); ?>-max" name="<?php echo esc_attr( $prefix ); ?>[max]" value="<?php echo $layout['max'] ? (int) $layout['max'] : ''; ?>" />
				</label>
				<button type="button" class="button-link next-custom-fields-fc-layout-delete" data-event="fc-delete-layout"><?php esc_html_e( 'Delete', 'next-custom-fields' ); ?></button>
			</div>
			<label class="next-custom-fields-fc-layout-setting -description">
				<span><?php esc_html_e( 'Description', 'next-custom-fields' ); ?></span>
				<input type="text" id="<?php echo esc_attr( $id ); ?>-description" name="<?php echo esc_attr( $prefix ); ?>[description]" value="<?php echo esc_attr( $layout['description'] ); ?>" />
			</label>
			<div class="next-custom-fields-field next-custom-fields-field-setting-sub_fields next-custom-fields-fc-layout-fields" data-setting="flexible_content" data-name="sub_fields">
				<div class="next-custom-fields-input next-custom-fields-input-sub">
					<?php
					nextcf_get_view(
						'next-fields-group/fields',
						array(
							'fields'      => $layout['sub_fields'],
							'parent'      => $field['ID'],
							'is_subfield' => true,
						)
					);
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Validation tab: overall limits.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_validation_settings( $field ) {
		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Minimum Layouts', 'next-custom-fields' ),
				'instructions' => __( 'Leave empty or 0 for no minimum.', 'next-custom-fields' ),
				'type'         => 'number',
				'name'         => 'min',
				'min'          => 0,
				'placeholder'  => '0',
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Maximum Layouts', 'next-custom-fields' ),
				'instructions' => __( 'Leave empty or 0 for no maximum.', 'next-custom-fields' ),
				'type'         => 'number',
				'name'         => 'max',
				'min'          => 0,
				'placeholder'  => '0',
			)
		);
	}

	/**
	 * Presentation tab.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_presentation_settings( $field ) {
		nextcf_render_field_setting(
			$field,
			array(
				'label'       => __( 'Button Label', 'next-custom-fields' ),
				'type'        => 'text',
				'name'        => 'button_label',
				'placeholder' => __( 'Add Layout', 'next-custom-fields' ),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'       => __( 'Empty Message', 'next-custom-fields' ),
				'type'        => 'text',
				'name'        => 'empty_message',
				'placeholder' => __( 'No sections yet. Click "Add Layout" to start.', 'next-custom-fields' ),
			)
		);
	}

	/**
	 * Makes user-facing settings translatable.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function translate_field( $field ) {
		$field['button_label']  = nextcf_translate( $field['button_label'] );
		$field['empty_message'] = nextcf_translate( $field['empty_message'] );

		foreach ( (array) $field['layouts'] as $i => $layout ) {
			$field['layouts'][ $i ]['label']       = nextcf_translate( $layout['label'] );
			$field['layouts'][ $i ]['description'] = nextcf_translate( $layout['description'] );
		}

		return $field;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Values
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Stored layout list -> rows.
	 *
	 * @param mixed      $value   Stored layout names.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return array|null
	 */
	public function load_value( $value, $post_id, $field ) {
		if ( null === $value ) {
			return null;
		}

		$names = self::stored_layout_names( $value );
		$rows  = array();

		foreach ( $names as $i => $name ) {
			$layout = self::get_layout( $field, $name );
			$row    = array( self::LAYOUT_KEY => $layout ? $layout['name'] : $name );

			if ( $layout ) {
				foreach ( $layout['sub_fields'] as $sub_field ) {
					$row[ $sub_field['key'] ] = nextcf_get_value( $post_id, SubFields::for_row( $sub_field, $field['name'], $i ) );
				}
			}

			$rows[] = $row;
		}

		return $rows;
	}

	/**
	 * Normalises the stored value to a list of layout names. Accepts already-loaded rows too.
	 *
	 * @param mixed $value Stored value.
	 * @return string[]
	 */
	private static function stored_layout_names( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$names = array();
		foreach ( $value as $item ) {
			if ( is_array( $item ) && isset( $item[ self::LAYOUT_KEY ] ) ) {
				$item = $item[ self::LAYOUT_KEY ];
			}
			if ( is_scalar( $item ) && '' !== (string) $item ) {
				$names[] = (string) $item;
			}
		}

		return $names;
	}

	/**
	 * Formats rows for templates: keyed by sub field name, plus `nextcf_fc_layout`.
	 *
	 * @param mixed      $value       Loaded rows.
	 * @param int|string $post_id     Post ID.
	 * @param array      $field       Field settings.
	 * @param boolean    $escape_html Whether to return HTML-safe values.
	 * @return array|false
	 */
	public function format_value( $value, $post_id, $field, $escape_html = false ) {
		if ( empty( $value ) || ! is_array( $value ) ) {
			return false;
		}

		$rows = array();
		foreach ( array_values( $value ) as $i => $row ) {
			if ( ! is_array( $row ) || empty( $row[ self::LAYOUT_KEY ] ) ) {
				continue;
			}

			// Sections of a layout that was deleted from the field are skipped (as on the edit screen).
			$layout = self::get_layout( $field, (string) $row[ self::LAYOUT_KEY ] );
			if ( ! $layout ) {
				continue;
			}

			$formatted = array( self::LAYOUT_KEY => $layout['name'] );
			foreach ( $layout['sub_fields'] as $sub_field ) {
				list( , $sub_value ) = SubFields::row_value( $row, $sub_field );
				$formatted[ SubFields::base_name( $sub_field ) ] = nextcf_format_value( $sub_value, $post_id, SubFields::for_row( $sub_field, $field['name'], $i ), $escape_html );
			}

			$rows[] = $formatted;
		}

		return $rows ? $rows : false;
	}

	/**
	 * Saves rows. Each row must name a known layout (others are dropped). Values are
	 * written per row position; when a position's layout changes, the previous
	 * layout's values at that position are deleted so layouts never mix data.
	 *
	 * @param mixed      $value   Submitted rows.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return string[]|null Layout names, or null to delete.
	 */
	public function update_value( $value, $post_id, $field ) {
		$submitted = SubFields::normalize_rows( $value );
		$old_names = self::stored_layout_names( nextcf_get_metadata_by_field( $post_id, $field ) );
		// A renamed layout is the same layout: compare by its current name.
		foreach ( $old_names as $i => $old_name ) {
			$old_names[ $i ] = self::current_name( $field, $old_name );
		}

		// Keep only rows with a known layout.
		$rows = array();
		foreach ( $submitted as $row ) {
			$layout = isset( $row['row'][ self::LAYOUT_KEY ] ) ? self::get_layout( $field, (string) $row['row'][ self::LAYOUT_KEY ] ) : null;
			if ( $layout ) {
				$row['layout'] = $layout;
				$rows[]        = $row;
			}
		}

		// Snapshot old rows only if something moved.
		$old_rows = null;
		foreach ( $rows as $i => $row ) {
			if ( null !== $row['origin'] && $row['origin'] !== $i ) {
				$old_rows = (array) $this->load_value( $old_names, $post_id, $field );
				break;
			}
		}

		$names = array();
		foreach ( $rows as $i => $row ) {
			$layout  = $row['layout'];
			$names[] = $layout['name'];

			// Position previously held another layout: remove its values that this layout won't overwrite.
			if ( isset( $old_names[ $i ] ) && $old_names[ $i ] !== $layout['name'] ) {
				$this->delete_row_values( $post_id, $field, $i, $old_names[ $i ], self::sub_field_names( $layout ) );
			}

			foreach ( $layout['sub_fields'] as $sub_field ) {
				$target                    = SubFields::for_row( $sub_field, $field['name'], $i );
				list( $found, $sub_value ) = SubFields::row_value( $row['row'], $sub_field );

				if ( $found ) {
					if ( $row['origin'] !== $i ) {
						$sub_value = SubFields::forget_origins( $sub_value ); // Nested rows moved with this row.
					}
					nextcf_update_value( $sub_value, $post_id, $target );
					continue;
				}

				if ( $row['origin'] === $i && ( $old_names[ $i ] ?? null ) === $layout['name'] ) {
					continue; // Same row, same place: keep what is stored.
				}

				if ( null !== $row['origin'] && is_array( $old_rows ) && isset( $old_rows[ $row['origin'] ] ) && array_key_exists( $sub_field['key'], $old_rows[ $row['origin'] ] ) ) {
					$previous = $old_rows[ $row['origin'] ][ $sub_field['key'] ];
					if ( null === $previous ) {
						nextcf_delete_value( $post_id, $target );
					} else {
						nextcf_update_value( $previous, $post_id, $target );
					}
					continue;
				}

				if ( $i < count( $old_names ) ) {
					nextcf_delete_value( $post_id, $target );
				}
			}
		}

		// Rows that no longer exist.
		$count_old = count( $old_names );
		for ( $i = count( $rows ); $i < $count_old; $i++ ) {
			$this->delete_row_values( $post_id, $field, $i, $old_names[ $i ] );
		}

		return $names ? $names : null;
	}

	/**
	 * Deletes all values of the field when the value itself is deleted.
	 *
	 * @param int|string $post_id  Post ID.
	 * @param string     $meta_key Storage name.
	 * @param array      $field    Field settings.
	 * @return void
	 */
	public function delete_value( $post_id, $meta_key, $field ) {
		foreach ( self::stored_layout_names( nextcf_get_metadata_by_field( $post_id, $field ) ) as $i => $name ) {
			$this->delete_row_values( $post_id, $field, $i, $name );
		}
	}

	/**
	 * Deletes the values a layout stored at row $index.
	 *
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @param int        $index   Row index.
	 * @param string     $name    Layout name stored at that index.
	 * @param string[]   $keep    Sub field names not to delete (about to be overwritten).
	 * @return void
	 */
	private function delete_row_values( $post_id, array $field, int $index, string $name, array $keep = array() ): void {
		$layout = self::get_layout( $field, $name );
		if ( ! $layout ) {
			// The layout was deleted from the field: its sub fields are unknown, so remove
			// everything stored under this row's prefix instead of leaving it behind.
			$this->delete_row_values_by_prefix( $post_id, $field, $index, $keep );
			return;
		}

		foreach ( $layout['sub_fields'] as $sub_field ) {
			if ( in_array( SubFields::base_name( $sub_field ), $keep, true ) ) {
				continue;
			}
			nextcf_delete_value( $post_id, SubFields::for_row( $sub_field, $field['name'], $index ) );
		}
	}

	/**
	 * Deletes every value stored as "{field}_{index}_*" (and its reference), including nested rows.
	 *
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @param int        $index   Row index.
	 * @param string[]   $keep    Sub field names not to delete (about to be overwritten).
	 * @return void
	 */
	private function delete_row_values_by_prefix( $post_id, array $field, int $index, array $keep = array() ): void {
		$meta = nextcf_get_meta( $post_id );
		if ( empty( $meta ) || ! is_array( $meta ) ) {
			return;
		}

		$prefix = $field['name'] . '_' . $index . '_';
		foreach ( array_keys( $meta ) as $name ) {
			$name = (string) $name;
			if ( 0 !== strpos( $name, $prefix ) ) {
				continue; // Also skips the "_" reference keys, deleted with their value below.
			}

			$rest = substr( $name, strlen( $prefix ) );
			foreach ( $keep as $kept ) {
				if ( $rest === $kept || 0 === strpos( $rest, $kept . '_' ) ) {
					continue 2;
				}
			}

			nextcf_delete_metadata( $post_id, $name );
			nextcf_delete_metadata( $post_id, $name, true );
		}
	}

	/**
	 * Base names of a layout's sub fields.
	 *
	 * @param array $layout Layout.
	 * @return string[]
	 */
	private static function sub_field_names( array $layout ): array {
		return array_map( array( SubFields::class, 'base_name' ), $layout['sub_fields'] );
	}

	/**
	 * Validates overall / per-layout limits and every sub field of every row.
	 *
	 * @param boolean|string $valid Current validity / message.
	 * @param mixed          $value Submitted rows.
	 * @param array          $field Field settings.
	 * @param string         $input Input name.
	 * @return boolean|string
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		$rows   = array();
		$counts = array();

		foreach ( SubFields::normalize_rows( $value ) as $row ) {
			$layout = isset( $row['row'][ self::LAYOUT_KEY ] ) ? self::get_layout( $field, (string) $row['row'][ self::LAYOUT_KEY ] ) : null;
			if ( $layout ) {
				$row['layout'] = $layout;
				$rows[]        = $row;

				$counts[ $layout['name'] ] = ( $counts[ $layout['name'] ] ?? 0 ) + 1;
			}
		}

		$count = count( $rows );

		if ( true === $valid ) {
			if ( ! empty( $field['required'] ) && 0 === $count ) {
				/* translators: %s: field label */
				return sprintf( __( '%s value is required', 'next-custom-fields' ), $field['label'] );
			}

			if ( $field['min'] > 0 && $count < $field['min'] ) {
				/* translators: %d: minimum number of layouts */
				return sprintf( _n( 'This field requires at least %d layout.', 'This field requires at least %d layouts.', (int) $field['min'], 'next-custom-fields' ), (int) $field['min'] );
			}

			if ( $field['max'] > 0 && $count > $field['max'] ) {
				/* translators: %d: maximum number of layouts */
				return sprintf( _n( 'This field allows at most %d layout.', 'This field allows at most %d layouts.', (int) $field['max'], 'next-custom-fields' ), (int) $field['max'] );
			}

			foreach ( $field['layouts'] as $layout ) {
				$used = $counts[ $layout['name'] ] ?? 0;

				if ( $layout['min'] > 0 && $used < $layout['min'] && ( $count > 0 || ! empty( $field['required'] ) ) ) {
					/* translators: 1: layout label, 2: minimum count */
					return sprintf( _n( '"%1$s" must be used at least %2$d time.', '"%1$s" must be used at least %2$d times.', (int) $layout['min'], 'next-custom-fields' ), $layout['label'], (int) $layout['min'] );
				}

				if ( $layout['max'] > 0 && $used > $layout['max'] ) {
					/* translators: 1: layout label, 2: maximum count */
					return sprintf( _n( '"%1$s" can be used at most %2$d time.', '"%1$s" can be used at most %2$d times.', (int) $layout['max'], 'next-custom-fields' ), $layout['label'], (int) $layout['max'] );
				}
			}
		}

		foreach ( $rows as $row ) {
			foreach ( $row['layout']['sub_fields'] as $sub_field ) {
				if ( ! array_key_exists( $sub_field['key'], $row['row'] ) ) {
					continue; // Hidden by conditional logic.
				}
				nextcf_validate_value( $row['row'][ $sub_field['key'] ], $sub_field, "{$input}[{$row['key']}][{$sub_field['key']}]" );
			}
		}

		return $valid;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Edit screen
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Renders the flexible content input.
	 *
	 * @param array $field Field settings incl. value and input name.
	 * @return void
	 */
	public function render_field( $field ) {
		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		nextcf_localize_text(
			array(
				'Remove this section?'                              => __( 'Remove this section?', 'next-custom-fields' ),
				'This field allows at most {max} layouts.'          => __( 'This field allows at most {max} layouts.', 'next-custom-fields' ),
				'This field requires at least {min} layouts.'       => __( 'This field requires at least {min} layouts.', 'next-custom-fields' ),
				'"{label}" can be used at most {max} times.'        => __( '"{label}" can be used at most {max} times.', 'next-custom-fields' ),
				'"{label}" must be used at least {min} times.'      => __( '"{label}" must be used at least {min} times.', 'next-custom-fields' ),
				'{count} section'                                   => __( '{count} section', 'next-custom-fields' ),
				'{count} sections'                                  => __( '{count} sections', 'next-custom-fields' ),
				'{count} of {max} sections'                         => __( '{count} of {max} sections', 'next-custom-fields' ),
			)
		);

		$layouts = (array) $field['layouts'];
		// Keyed by the STORED position: rows of deleted layouts are skipped, but the remaining rows
		// keep "row-{stored index}" so saving maps each one back to its own stored values.
		$rows = array();
		foreach ( array_values( (array) ( $field['value'] ?? array() ) ) as $stored_index => $row ) {
			if ( is_array( $row ) && isset( $row[ self::LAYOUT_KEY ] ) && self::get_layout( $field, (string) $row[ self::LAYOUT_KEY ] ) ) {
				$rows[ $stored_index ] = $row;
			}
		}

		$button_label  = '' !== (string) $field['button_label'] ? $field['button_label'] : __( 'Add Layout', 'next-custom-fields' );
		$empty_message = '' !== (string) $field['empty_message'] ? $field['empty_message'] : sprintf( /* translators: %s: button label */ __( 'No sections yet. Click "%s" to start.', 'next-custom-fields' ), $button_label );

		$wrap = array(
			'class'    => 'next-custom-fields-flexible' . ( $rows ? '' : ' -empty' ),
			'data-min' => (int) $field['min'],
			'data-max' => (int) $field['max'],
			'data-key' => $field['key'],
		);
		?>
		<div <?php echo nextcf_esc_attrs( $wrap ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>
			<?php
			nextcf_hidden_input(
				array(
					'name'  => $field['name'],
					'value' => '',
				)
			);
			?>
			<?php if ( ! $layouts ) : ?>
				<p class="next-custom-fields-flexible-empty"><?php esc_html_e( 'This field has no layouts yet.', 'next-custom-fields' ); ?></p>
			</div>
				<?php
				return;
			endif;
			?>

			<p class="next-custom-fields-flexible-empty"><?php echo esc_html( $empty_message ); ?></p>

			<div class="next-custom-fields-flexible-rows">
				<?php
				$position = 0;
				foreach ( $rows as $stored_index => $row ) {
					$this->render_row( $field, self::get_layout( $field, (string) $row[ self::LAYOUT_KEY ] ), 'row-' . $stored_index, $position++, $row );
				}
				?>
			</div>

			<div class="next-custom-fields-flexible-templates" hidden>
				<?php
				foreach ( $layouts as $layout ) {
					$this->render_row( $field, $layout, SubFields::CLONE_INDEX, 0, array() );
				}
				?>
			</div>

			<div class="next-custom-fields-flexible-footer">
				<span class="next-custom-fields-flexible-count" aria-live="polite"><?php echo esc_html( $this->count_text( count( $rows ), (int) $field['max'] ) ); ?></span>
				<a href="#" class="next-custom-fields-button button button-primary" data-event="open-layouts" aria-haspopup="true"><?php echo esc_html( $button_label ); ?></a>
			</div>

			<div class="next-custom-fields-flexible-menu" role="menu" hidden>
				<?php foreach ( $layouts as $layout ) : ?>
					<button type="button" class="next-custom-fields-flexible-menu-item" role="menuitem" data-event="add-layout" data-layout="<?php echo esc_attr( $layout['name'] ); ?>" data-label="<?php echo esc_attr( $layout['label'] ); ?>" data-min="<?php echo (int) $layout['min']; ?>" data-max="<?php echo (int) $layout['max']; ?>">
						<strong><?php echo esc_html( $layout['label'] ); ?></strong>
						<?php if ( '' !== $layout['description'] ) : ?>
							<span><?php echo esc_html( $layout['description'] ); ?></span>
						<?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * One section (or a hidden template when $row_id is the clone index).
	 *
	 * @param array  $field  Flexible Content field.
	 * @param array  $layout Layout of the row.
	 * @param string $row_id Row id used in input names.
	 * @param int    $index  Zero-based display index.
	 * @param array  $row    Row values keyed by sub field key.
	 * @return void
	 */
	private function render_row( array $field, array $layout, string $row_id, int $index, array $row ): void {
		$is_clone = SubFields::CLONE_INDEX === $row_id;
		$atts     = array(
			'class'       => 'next-custom-fields-row next-custom-fields-flexible-row' . ( $is_clone ? ' next-custom-fields-clone' : '' ),
			'data-id'     => $row_id,
			'data-layout' => $layout['name'],
		);
		?>
		<div <?php echo nextcf_esc_attrs( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>
			<input type="hidden" name="<?php echo esc_attr( $field['name'] . '[' . $row_id . '][' . self::LAYOUT_KEY . ']' ); ?>" value="<?php echo esc_attr( $layout['name'] ); ?>" />
			<div class="next-custom-fields-flexible-row-head">
				<span class="next-custom-fields-flexible-row-handle" title="<?php esc_attr_e( 'Drag to reorder', 'next-custom-fields' ); ?>"><span class="next-custom-fields-flexible-row-number"><?php echo (int) ( $index + 1 ); ?></span></span>
				<span class="next-custom-fields-flexible-row-title"><?php echo esc_html( $layout['label'] ); ?></span>
				<span class="next-custom-fields-flexible-row-actions">
					<button type="button" class="next-custom-fields-flexible-action" data-event="open-layouts" aria-haspopup="true" title="<?php esc_attr_e( 'Add section above', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Add section above', 'next-custom-fields' ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span></button>
					<button type="button" class="next-custom-fields-flexible-action" data-event="duplicate-layout" title="<?php esc_attr_e( 'Duplicate section', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Duplicate section', 'next-custom-fields' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></button>
					<button type="button" class="next-custom-fields-flexible-action" data-event="collapse-layout" title="<?php esc_attr_e( 'Collapse / expand section', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Collapse / expand section', 'next-custom-fields' ); ?>" aria-expanded="true"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
					<button type="button" class="next-custom-fields-flexible-action -remove" data-event="remove-layout" title="<?php esc_attr_e( 'Remove section', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Remove section', 'next-custom-fields' ); ?>"><span class="dashicons dashicons-minus" aria-hidden="true"></span></button>
				</span>
			</div>
			<div class="next-custom-fields-flexible-row-body">
				<?php $this->render_row_fields( $field, $layout, $row_id, $row ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Sub fields of a section, in the layout's display style.
	 *
	 * @param array  $field  Flexible Content field.
	 * @param array  $layout Layout.
	 * @param string $row_id Row id.
	 * @param array  $row    Row values.
	 * @return void
	 */
	private function render_row_fields( array $field, array $layout, string $row_id, array $row ): void {
		$sub_fields = array();
		foreach ( $layout['sub_fields'] as $sub_field ) {
			if ( array_key_exists( $sub_field['key'], $row ) ) {
				$sub_field['value'] = $row[ $sub_field['key'] ];
			} elseif ( isset( $sub_field['default_value'] ) ) {
				$sub_field['value'] = $sub_field['default_value'];
			}
			$sub_field['prefix'] = $field['name'] . '[' . $row_id . ']';
			$sub_fields[]        = $sub_field;
		}

		if ( ! $sub_fields ) {
			echo '<p class="next-custom-fields-flexible-no-fields">' . esc_html__( 'This layout has no fields.', 'next-custom-fields' ) . '</p>';
			return;
		}

		if ( 'table' === $layout['display'] ) {
			echo '<table class="next-custom-fields-table"><thead><tr>';
			foreach ( $sub_fields as $sub_field ) {
				$prepared = nextcf_prepare_field( $sub_field );
				if ( ! $prepared ) {
					continue;
				}
				$atts = array(
					'class'     => 'next-custom-fields-th',
					'data-name' => $prepared['_name'],
					'data-type' => $prepared['type'],
					'data-key'  => $prepared['key'],
				);
				if ( ! empty( $prepared['wrapper']['width'] ) ) {
					$atts['style'] = 'width: ' . (float) $prepared['wrapper']['width'] . '%;';
				}
				echo '<th ' . nextcf_esc_attrs( $atts ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr().
				nextcf_render_field_label( $prepared );
				nextcf_render_field_instructions( $prepared );
				echo '</th>';
			}
			echo '</tr></thead><tbody><tr class="next-custom-fields-row">';
			foreach ( $sub_fields as $sub_field ) {
				nextcf_render_field_wrap( $sub_field, 'td' );
			}
			echo '</tr></tbody></table>';
			return;
		}

		echo '<div class="next-custom-fields-fields ' . ( 'row' === $layout['display'] ? '-left' : '-top' ) . '">';
		foreach ( $sub_fields as $sub_field ) {
			nextcf_render_field_wrap( $sub_field );
		}
		echo '</div>';
	}

	/**
	 * Counter text.
	 *
	 * @param int $count Sections.
	 * @param int $max   Maximum (0 = none).
	 * @return string
	 */
	private function count_text( int $count, int $max ): string {
		if ( $max > 0 ) {
			return str_replace( array( '{count}', '{max}' ), array( (string) $count, (string) $max ), __( '{count} of {max} sections', 'next-custom-fields' ) );
		}

		return str_replace( '{count}', (string) $count, 1 === $count ? __( '{count} section', 'next-custom-fields' ) : __( '{count} sections', 'next-custom-fields' ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Field group admin: duplicate / delete / import / export
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Duplicates the child fields (they keep their parent_layout).
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function duplicate_field( $field ) {
		$sub_fields = nextcf_extract_var( $field, 'sub_fields' );
		$field      = nextcf_update_field_definition( $field );

		if ( $sub_fields ) {
			nextcf_duplicate_fields( $sub_fields, $field['ID'] );
		}

		return $field;
	}

	/**
	 * Deletes the child fields with the field.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function delete_field( $field ) {
		foreach ( (array) ( $field['sub_fields'] ?? array() ) as $sub_field ) {
			if ( ! empty( $sub_field['ID'] ) ) {
				nextcf_delete_field_definition( $sub_field['ID'] );
			}
		}
	}

	/**
	 * Export: sub fields nested inside their layouts.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function prepare_field_for_export( $field ) {
		foreach ( (array) $field['layouts'] as $i => $layout ) {
			$field['layouts'][ $i ]['sub_fields'] = nextcf_prepare_fields_for_export( $layout['sub_fields'] );
		}
		unset( $field['sub_fields'] );

		return $field;
	}

	/**
	 * Import / local registration: flatten layout sub fields into [field, sub...] with parent_layout.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function prepare_field_for_import( $field ) {
		$layouts = self::normalize_layouts( $field['layouts'] ?? array(), (string) ( $field['key'] ?? '' ) );
		if ( ! $layouts ) {
			return $field;
		}

		$children = array();
		foreach ( $layouts as $i => $layout ) {
			foreach ( $layout['sub_fields'] as $order => $sub_field ) {
				$sub_field['parent']        = $field['key'];
				$sub_field['parent_layout'] = $layout['key'];
				$sub_field['menu_order']    = $order;
				$children[]                 = $sub_field;
			}
			unset( $layouts[ $i ]['sub_fields'] );
		}

		$field['layouts'] = $layouts;
		unset( $field['sub_fields'] );

		return $children ? array_merge( array( $field ), $children ) : $field;
	}

	/*
	 * ---------------------------------------------------------------------
	 * REST API
	 * ---------------------------------------------------------------------
	 */

	/**
	 * REST schema: array of section objects with `nextcf_fc_layout`.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function get_rest_schema( array $field ) {
		$schema = array(
			'type'     => array( 'array', 'null' ),
			'required' => ! empty( $field['required'] ),
			'items'    => array(
				'type'       => 'object',
				'properties' => array(
					self::LAYOUT_KEY => array(
						'type' => 'string',
						'enum' => wp_list_pluck( (array) $field['layouts'], 'name' ),
					),
				),
			),
		);

		if ( (int) $field['min'] > 0 ) {
			$schema['minItems'] = (int) $field['min'];
		}
		if ( (int) $field['max'] > 0 ) {
			$schema['maxItems'] = (int) $field['max'];
		}

		return $schema;
	}

	/**
	 * REST output: sections keyed by sub field name plus `nextcf_fc_layout`.
	 *
	 * @param mixed      $value   Loaded rows.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return array|mixed
	 */
	public function format_value_for_rest( $value, $post_id, array $field ) {
		if ( empty( $value ) || ! is_array( $value ) ) {
			return $value;
		}

		$rows = array();
		foreach ( array_values( $value ) as $i => $row ) {
			$layout = is_array( $row ) && isset( $row[ self::LAYOUT_KEY ] ) ? self::get_layout( $field, (string) $row[ self::LAYOUT_KEY ] ) : null;
			if ( ! $layout ) {
				continue;
			}

			$formatted = array( self::LAYOUT_KEY => $layout['name'] );
			foreach ( $layout['sub_fields'] as $sub_field ) {
				list( , $sub_value ) = SubFields::row_value( $row, $sub_field );
				$formatted[ SubFields::base_name( $sub_field ) ] = nextcf_format_value_for_rest( $sub_value, $post_id, SubFields::for_row( $sub_field, $field['name'], $i ) );
			}
			$rows[] = $formatted;
		}

		return $rows;
	}
}
