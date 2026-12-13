<?php
/**
 * Repeater field type: repeatable rows of sub fields.
 *
 * Storage: {name} = row count, {name}_{row}_{sub} = sub values (see Shared\SubFields).
 * Loaded value: list of rows keyed by sub field key. Formatted value: list of rows keyed by sub field name.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Repeater;

use NextCF\Premium\Shared\SubFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repeater field.
 */
class RepeaterField extends \nextcf_field {

	/**
	 * Script / style handle.
	 */
	const HANDLE = 'next-custom-fields-repeater';

	/**
	 * Sets up the field type.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->name          = 'repeater';
		$this->label         = __( 'Repeater', 'next-custom-fields' );
		$this->category      = 'layout';
		$this->description   = __( 'Repeatable rows of sub fields with the same structure, e.g. slides, team members or FAQ items. Rows can be added, duplicated, removed, collapsed and reordered.', 'next-custom-fields' );
		$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-repeater.png';
		$this->doc_url       = '';
		$this->tutorial_url  = '';
		$this->supports      = array(
			'bindings' => false,
		);
		$this->defaults      = array(
			'sub_fields'    => array(),
			'min'           => 0,
			'max'           => 0,
			'layout'        => 'table',
			'default_rows'  => 0,
			'button_label'  => '',
			'row_label'     => '',
			'empty_message' => '',
		);

		$this->add_field_filter( 'nextcf/prepare_field_for_export', array( $this, 'prepare_field_for_export' ) );
		$this->add_field_filter( 'nextcf/prepare_field_for_import', array( $this, 'prepare_field_for_import' ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Field settings
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Loads the sub fields into the field settings.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function load_field( $field ) {
		$sub_fields = nextcf_get_field_definitions( $field );
		if ( $sub_fields ) {
			$field['sub_fields'] = $sub_fields;
		}

		$field['min']          = max( 0, (int) $field['min'] );
		$field['max']          = max( 0, (int) $field['max'] );
		$field['default_rows'] = max( 0, (int) $field['default_rows'] );

		return $field;
	}

	/**
	 * General tab: sub field editor.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_settings( $field ) {
		$args = array(
			'fields'      => $field['sub_fields'],
			'parent'      => $field['ID'],
			'is_subfield' => true,
		);
		?>
		<div class="next-custom-fields-field next-custom-fields-field-setting-sub_fields" data-setting="repeater" data-name="sub_fields">
			<div class="next-custom-fields-label">
				<label><?php esc_html_e( 'Sub Fields', 'next-custom-fields' ); ?></label>
			</div>
			<div class="next-custom-fields-input next-custom-fields-input-sub">
				<?php nextcf_get_view( 'next-fields-group/fields', $args ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Validation tab: row limits.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_validation_settings( $field ) {
		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Minimum Rows', 'next-custom-fields' ),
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
				'label'        => __( 'Maximum Rows', 'next-custom-fields' ),
				'instructions' => __( 'Leave empty or 0 for no maximum.', 'next-custom-fields' ),
				'type'         => 'number',
				'name'         => 'max',
				'min'          => 0,
				'placeholder'  => '0',
			)
		);
	}

	/**
	 * Presentation tab: layout and labels.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_presentation_settings( $field ) {
		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Layout', 'next-custom-fields' ),
				'instructions' => __( 'How each row is displayed on the edit screen.', 'next-custom-fields' ),
				'type'         => 'radio',
				'name'         => 'layout',
				'layout'       => 'horizontal',
				'choices'      => array(
					'table' => __( 'Table', 'next-custom-fields' ),
					'block' => __( 'Block', 'next-custom-fields' ),
					'row'   => __( 'Row', 'next-custom-fields' ),
				),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Default Rows', 'next-custom-fields' ),
				'instructions' => __( 'Number of empty rows shown when nothing has been saved yet.', 'next-custom-fields' ),
				'type'         => 'number',
				'name'         => 'default_rows',
				'min'          => 0,
				'placeholder'  => '0',
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'       => __( 'Button Label', 'next-custom-fields' ),
				'type'        => 'text',
				'name'        => 'button_label',
				'placeholder' => __( 'Add Row', 'next-custom-fields' ),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Row Label', 'next-custom-fields' ),
				'instructions' => __( 'Shown when a row is collapsed. Use {index} for the row number and {field:sub_field_name} for a sub field value, e.g. "Slide {index}: {field:title}".', 'next-custom-fields' ),
				'type'         => 'text',
				'name'         => 'row_label',
				'placeholder'  => __( 'Row {index}', 'next-custom-fields' ),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'       => __( 'Empty Message', 'next-custom-fields' ),
				'type'        => 'text',
				'name'        => 'empty_message',
				'placeholder' => $this->default_empty_message( $field ),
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
		$field['row_label']     = nextcf_translate( $field['row_label'] );
		$field['empty_message'] = nextcf_translate( $field['empty_message'] );
		return $field;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Values
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Loads all rows. Returns null when nothing was ever saved (so default rows can be shown).
	 *
	 * @param mixed      $value   Stored row count.
	 * @param int|string $post_id Post ID / object ID.
	 * @param array      $field   Field settings.
	 * @return array|null List of rows keyed by sub field key.
	 */
	public function load_value( $value, $post_id, $field ) {
		if ( null === $value ) {
			return null;
		}

		// Already-loaded rows (e.g. values passed in by a block or preview).
		if ( is_array( $value ) ) {
			return array_values( array_filter( $value, 'is_array' ) );
		}

		$count = (int) $value;
		if ( $count < 1 || empty( $field['sub_fields'] ) ) {
			return array();
		}

		$rows = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$row = array();
			foreach ( $field['sub_fields'] as $sub_field ) {
				$row[ $sub_field['key'] ] = nextcf_get_value( $post_id, SubFields::for_row( $sub_field, $field['name'], $i ) );
			}
			$rows[] = $row;
		}

		return $rows;
	}

	/**
	 * Formats rows for templates: keyed by sub field name, each value formatted by its own type.
	 *
	 * @param mixed      $value       Loaded rows.
	 * @param int|string $post_id     Post ID.
	 * @param array      $field       Field settings.
	 * @param boolean    $escape_html Whether to return HTML-safe values.
	 * @return array|false
	 */
	public function format_value( $value, $post_id, $field, $escape_html = false ) {
		if ( empty( $value ) || ! is_array( $value ) || empty( $field['sub_fields'] ) ) {
			return false;
		}

		$rows = array();
		foreach ( array_values( $value ) as $i => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$formatted = array();
			foreach ( $field['sub_fields'] as $sub_field ) {
				$target                                    = SubFields::for_row( $sub_field, $field['name'], $i );
				list( , $sub_value )                       = SubFields::row_value( $row, $sub_field );
				$formatted[ SubFields::base_name( $sub_field ) ] = nextcf_format_value( $sub_value, $post_id, $target, $escape_html );
			}
			$rows[] = $formatted;
		}

		return $rows;
	}

	/**
	 * Saves rows. Rows are re-indexed in submission order; values of rows that were
	 * removed are deleted so no orphaned meta is left behind.
	 *
	 * When a sub value is missing from a submitted row (e.g. hidden by conditional logic):
	 * - row kept its position  -> stored value is left untouched;
	 * - row was moved          -> the value is carried over from the row's original position;
	 * - row is new             -> any stale value at that position is deleted.
	 *
	 * Rows passed from PHP replace the stored rows; nextcf_update_row() merges a partial row first.
	 *
	 * @param mixed      $value   Submitted rows.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return int|null Row count to store (0 = saved empty), or null to delete the field value.
	 */
	public function update_value( $value, $post_id, $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return null;
		}

		$rows      = SubFields::normalize_rows( $value );
		$old_count = (int) nextcf_get_metadata_by_field( $post_id, $field );

		// Snapshot the old rows (before anything is overwritten) only when rows moved.
		$old_rows = null;
		foreach ( $rows as $i => $row ) {
			if ( null !== $row['origin'] && $row['origin'] !== $i ) {
				$old_rows = (array) $this->load_value( $old_count, $post_id, $field );
				break;
			}
		}

		foreach ( $rows as $i => $row ) {
			foreach ( $field['sub_fields'] as $sub_field ) {
				$target                   = SubFields::for_row( $sub_field, $field['name'], $i );
				list( $found, $sub_value ) = SubFields::row_value( $row['row'], $sub_field );

				if ( $found ) {
					if ( $row['origin'] !== $i ) {
						$sub_value = SubFields::forget_origins( $sub_value ); // Nested rows moved with this row.
					}
					nextcf_update_value( $sub_value, $post_id, $target );
					continue;
				}

				if ( $row['origin'] === $i ) {
					continue;
				}

				if ( null !== $row['origin'] && is_array( $old_rows ) && isset( $old_rows[ $row['origin'] ] ) ) {
					$previous = $old_rows[ $row['origin'] ][ $sub_field['key'] ] ?? null;
					if ( null === $previous ) {
						nextcf_delete_value( $post_id, $target );
					} else {
						nextcf_update_value( $previous, $post_id, $target );
					}
					continue;
				}

				if ( $i < $old_count ) {
					nextcf_delete_value( $post_id, $target );
				}
			}
		}

		$new_count = count( $rows );
		$this->delete_rows( $post_id, $field, $new_count, $old_count );

		// 0 (not null) so an emptied repeater stays empty instead of showing its default rows again.
		return $new_count;
	}

	/**
	 * Deletes every row when the field value itself is deleted.
	 *
	 * @param int|string $post_id  Post ID.
	 * @param string     $meta_key Storage name.
	 * @param array      $field    Field settings.
	 * @return void
	 */
	public function delete_value( $post_id, $meta_key, $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return;
		}

		$count = (int) nextcf_get_metadata_by_field( $post_id, $field );
		$this->delete_rows( $post_id, $field, 0, $count );
	}

	/**
	 * Deletes the stored values of rows [$from, $to).
	 *
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @param int        $from    First row index to delete.
	 * @param int        $to      Row index to stop at (exclusive).
	 * @return void
	 */
	private function delete_rows( $post_id, array $field, int $from, int $to ): void {
		for ( $i = $from; $i < $to; $i++ ) {
			foreach ( $field['sub_fields'] as $sub_field ) {
				nextcf_delete_value( $post_id, SubFields::for_row( $sub_field, $field['name'], $i ) );
			}
		}
	}

	/**
	 * Validates row limits and every sub field of every row.
	 *
	 * @param boolean|string $valid Current validity / error message.
	 * @param mixed          $value Submitted rows.
	 * @param array          $field Field settings.
	 * @param string         $input Input name, e.g. nextcf[field_abc].
	 * @return boolean|string
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		$rows  = SubFields::normalize_rows( $value );
		$count = count( $rows );

		if ( true === $valid || '' === $valid ) {
			$valid = true;

			if ( ! empty( $field['required'] ) && 0 === $count ) {
				/* translators: %s: field label */
				return sprintf( __( '%s value is required', 'next-custom-fields' ), $field['label'] );
			}

			if ( $field['min'] > 0 && $count < $field['min'] ) {
				/* translators: %d: minimum number of rows */
				return sprintf( _n( 'Minimum rows not reached (%d row)', 'Minimum rows not reached (%d rows)', (int) $field['min'], 'next-custom-fields' ), (int) $field['min'] );
			}

			if ( $field['max'] > 0 && $count > $field['max'] ) {
				/* translators: %d: maximum number of rows */
				return sprintf( _n( 'Maximum rows exceeded (%d row)', 'Maximum rows exceeded (%d rows)', (int) $field['max'], 'next-custom-fields' ), (int) $field['max'] );
			}
		}

		if ( empty( $field['sub_fields'] ) ) {
			return $valid;
		}

		foreach ( $rows as $row ) {
			foreach ( $field['sub_fields'] as $sub_field ) {
				// Not submitted (hidden by conditional logic): nothing to validate.
				if ( ! array_key_exists( $sub_field['key'], $row['row'] ) ) {
					continue;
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
	 * Renders the repeater input.
	 *
	 * @param array $field Field settings incl. `value` and input `name`.
	 * @return void
	 */
	public function render_field( $field ) {
		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		nextcf_localize_text(
			array(
				'Maximum rows reached ({max} rows)' => __( 'Maximum rows reached ({max} rows)', 'next-custom-fields' ),
				'Minimum rows reached ({min} rows)' => __( 'Minimum rows reached ({min} rows)', 'next-custom-fields' ),
				'Remove this row?'                  => __( 'Remove this row?', 'next-custom-fields' ),
				'Row {index}'                       => __( 'Row {index}', 'next-custom-fields' ),
				'{count} row'                       => __( '{count} row', 'next-custom-fields' ),
				'{count} rows'                      => __( '{count} rows', 'next-custom-fields' ),
				'{count} of {max} rows'             => __( '{count} of {max} rows', 'next-custom-fields' ),
			)
		);

		$sub_fields = $field['sub_fields'];
		$layout     = in_array( $field['layout'], array( 'table', 'block', 'row' ), true ) ? $field['layout'] : 'table';
		$rows       = $this->rows_for_render( $field );

		$button_label  = '' !== (string) $field['button_label'] ? $field['button_label'] : __( 'Add Row', 'next-custom-fields' );
		$empty_message = '' !== (string) $field['empty_message'] ? $field['empty_message'] : $this->default_empty_message( $field );

		$wrap = array(
			'class'          => 'next-custom-fields-repeater -' . $layout . ( $rows ? '' : ' -empty' ),
			'data-min'       => (int) $field['min'],
			'data-max'       => (int) $field['max'],
			'data-layout'    => $layout,
			'data-key'       => $field['key'],
			'data-row-label' => (string) $field['row_label'],
		);
		?>
		<div <?php echo nextcf_esc_attrs( $wrap ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>
			<?php
			// Always submitted, so removing every row saves an empty repeater.
			nextcf_hidden_input(
				array(
					'name'  => $field['name'],
					'value' => '',
				)
			);
			?>
			<?php if ( empty( $sub_fields ) ) : ?>
				<p class="next-custom-fields-repeater-empty"><?php esc_html_e( 'This repeater has no sub fields yet.', 'next-custom-fields' ); ?></p>
			</div>
				<?php
				return;
			endif;
			?>

			<p class="next-custom-fields-repeater-empty"><?php echo esc_html( $empty_message ); ?></p>

			<?php if ( 'table' === $layout ) : ?>
				<table class="next-custom-fields-table next-custom-fields-repeater-table">
					<thead>
						<tr>
							<th class="next-custom-fields-repeater-row-handle" scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'next-custom-fields' ); ?></span></th>
							<?php $this->render_table_head( $sub_fields ); ?>
							<th class="next-custom-fields-repeater-row-actions" scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'next-custom-fields' ); ?></span></th>
						</tr>
					</thead>
					<tbody class="next-custom-fields-repeater-rows">
						<?php
						foreach ( $rows as $i => $row ) {
							$this->render_row( $field, $layout, 'row-' . $i, $i, $row );
						}
						$this->render_row( $field, $layout, SubFields::CLONE_INDEX, count( $rows ), array() );
						?>
					</tbody>
				</table>
			<?php else : ?>
				<div class="next-custom-fields-repeater-rows">
					<?php
					foreach ( $rows as $i => $row ) {
						$this->render_row( $field, $layout, 'row-' . $i, $i, $row );
					}
					$this->render_row( $field, $layout, SubFields::CLONE_INDEX, count( $rows ), array() );
					?>
				</div>
			<?php endif; ?>

			<div class="next-custom-fields-repeater-footer">
				<span class="next-custom-fields-repeater-count" aria-live="polite"><?php echo esc_html( $this->count_text( count( $rows ), (int) $field['max'] ) ); ?></span>
				<a href="#" class="next-custom-fields-button button button-primary" data-event="add-row"><?php echo esc_html( $button_label ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Rows to render: saved rows, else default rows; never fewer than the minimum.
	 *
	 * @param array $field Field settings incl. value.
	 * @return array
	 */
	private function rows_for_render( array $field ): array {
		$value = $field['value'] ?? null;

		if ( null === $value ) {
			$rows = array_fill( 0, (int) $field['default_rows'], array() );
		} else {
			$rows = is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
		}

		while ( count( $rows ) < (int) $field['min'] ) {
			$rows[] = array();
		}

		return $rows;
	}

	/**
	 * Table header cells for the sub fields.
	 *
	 * @param array $sub_fields Sub fields.
	 * @return void
	 */
	private function render_table_head( array $sub_fields ): void {
		foreach ( $sub_fields as $sub_field ) {
			$sub_field = nextcf_prepare_field( $sub_field );
			if ( ! $sub_field ) {
				continue;
			}

			$atts = array(
				'class'     => 'next-custom-fields-th',
				'scope'     => 'col',
				'data-name' => $sub_field['_name'],
				'data-type' => $sub_field['type'],
				'data-key'  => $sub_field['key'],
			);

			if ( ! empty( $sub_field['wrapper']['width'] ) ) {
				$atts['data-width'] = $sub_field['wrapper']['width'];
				$atts['style']      = 'width: ' . (float) $sub_field['wrapper']['width'] . '%;';
			}
			?>
			<th <?php echo nextcf_esc_attrs( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>
				<?php nextcf_render_field_label( $sub_field ); ?>
				<?php nextcf_render_field_instructions( $sub_field ); ?>
			</th>
			<?php
		}
	}

	/**
	 * Renders one row (or the hidden template row when $row_id is the clone index).
	 *
	 * @param array  $field  Repeater field.
	 * @param string $layout table|block|row.
	 * @param string $row_id Row id used in input names ("row-0", or the clone index).
	 * @param int    $index  Zero-based display index.
	 * @param array  $row    Row values keyed by sub field key.
	 * @return void
	 */
	private function render_row( array $field, string $layout, string $row_id, int $index, array $row ): void {
		$is_clone = SubFields::CLONE_INDEX === $row_id;
		/* translators: %d: the row number. */
		$label    = SubFields::row_label( (string) $field['row_label'], $index, $row, $field['sub_fields'], __( 'Row %d', 'next-custom-fields' ) );
		$tag      = 'table' === $layout ? 'tr' : 'div';
		$cell     = 'table' === $layout ? 'td' : 'div';

		$atts = array(
			'class'   => 'next-custom-fields-row next-custom-fields-repeater-row' . ( $is_clone ? ' next-custom-fields-clone' : '' ),
			'data-id' => $row_id,
		);
		?>
		<<?php echo esc_attr( $tag ); ?> <?php echo nextcf_esc_attrs( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>
			<<?php echo esc_attr( $cell ); ?> class="next-custom-fields-repeater-row-handle" title="<?php esc_attr_e( 'Drag to reorder', 'next-custom-fields' ); ?>">
				<span class="next-custom-fields-repeater-row-number"><?php echo (int) ( $index + 1 ); ?></span>
			</<?php echo esc_attr( $cell ); ?>>

			<?php if ( 'table' === $layout ) : ?>
				<td class="next-custom-fields-repeater-row-label" colspan="<?php echo (int) count( $field['sub_fields'] ); ?>"><?php echo esc_html( $label ); ?></td>
				<?php $this->render_row_fields( $field, $row_id, $row, 'td' ); ?>
			<?php else : ?>
				<div class="next-custom-fields-repeater-row-body">
					<div class="next-custom-fields-repeater-row-label"><?php echo esc_html( $label ); ?></div>
					<div class="next-custom-fields-fields <?php echo 'row' === $layout ? '-left' : '-top'; ?> next-custom-fields-repeater-row-fields">
						<?php $this->render_row_fields( $field, $row_id, $row, 'div' ); ?>
					</div>
				</div>
			<?php endif; ?>

			<<?php echo esc_attr( $cell ); ?> class="next-custom-fields-repeater-row-actions">
				<button type="button" class="next-custom-fields-repeater-action" data-event="add-row" title="<?php esc_attr_e( 'Add row above', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Add row above', 'next-custom-fields' ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span></button>
				<button type="button" class="next-custom-fields-repeater-action" data-event="duplicate-row" title="<?php esc_attr_e( 'Duplicate row', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Duplicate row', 'next-custom-fields' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></button>
				<button type="button" class="next-custom-fields-repeater-action" data-event="collapse-row" title="<?php esc_attr_e( 'Collapse / expand row', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Collapse / expand row', 'next-custom-fields' ); ?>" aria-expanded="true"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
				<button type="button" class="next-custom-fields-repeater-action -remove" data-event="remove-row" title="<?php esc_attr_e( 'Remove row', 'next-custom-fields' ); ?>" aria-label="<?php esc_attr_e( 'Remove row', 'next-custom-fields' ); ?>"><span class="dashicons dashicons-minus" aria-hidden="true"></span></button>
			</<?php echo esc_attr( $cell ); ?>>
		</<?php echo esc_attr( $tag ); ?>>
		<?php
	}

	/**
	 * Renders the sub fields of a row.
	 *
	 * @param array  $field   Repeater field.
	 * @param string $row_id  Row id used in input names.
	 * @param array  $row     Row values keyed by sub field key.
	 * @param string $element Wrapper element (td/div).
	 * @return void
	 */
	private function render_row_fields( array $field, string $row_id, array $row, string $element ): void {
		foreach ( $field['sub_fields'] as $sub_field ) {
			if ( array_key_exists( $sub_field['key'], $row ) ) {
				$sub_field['value'] = $row[ $sub_field['key'] ];
			} elseif ( isset( $sub_field['default_value'] ) ) {
				$sub_field['value'] = $sub_field['default_value'];
			}

			$sub_field['prefix'] = $field['name'] . '[' . $row_id . ']';

			nextcf_render_field_wrap( $sub_field, $element );
		}
	}

	/**
	 * "3 rows" / "3 of 10 rows" counter text.
	 *
	 * @param int $count Row count.
	 * @param int $max   Maximum (0 = none).
	 * @return string
	 */
	private function count_text( int $count, int $max ): string {
		if ( $max > 0 ) {
			return str_replace( array( '{count}', '{max}' ), array( (string) $count, (string) $max ), __( '{count} of {max} rows', 'next-custom-fields' ) );
		}

		return str_replace( '{count}', (string) $count, 1 === $count ? __( '{count} row', 'next-custom-fields' ) : __( '{count} rows', 'next-custom-fields' ) );
	}

	/**
	 * Default empty-state text.
	 *
	 * @param array $field Field settings.
	 * @return string
	 */
	private function default_empty_message( array $field ): string {
		$button = '' !== (string) ( $field['button_label'] ?? '' ) ? $field['button_label'] : __( 'Add Row', 'next-custom-fields' );
		/* translators: %s: add-row button label */
		return sprintf( __( 'No rows yet. Click "%s" to add one.', 'next-custom-fields' ), $button );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Field group admin: duplicate / delete / import / export
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Duplicates the sub fields along with the field.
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
	 * Deletes the sub fields with the field.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function delete_field( $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return;
		}

		foreach ( $field['sub_fields'] as $sub_field ) {
			if ( ! empty( $sub_field['ID'] ) ) {
				nextcf_delete_field_definition( $sub_field['ID'] );
			}
		}
	}

	/**
	 * Export: include sub fields.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function prepare_field_for_export( $field ) {
		if ( ! empty( $field['sub_fields'] ) ) {
			$field['sub_fields'] = nextcf_prepare_fields_for_export( $field['sub_fields'] );
		}
		return $field;
	}

	/**
	 * Import / local registration: flatten sub fields into [field, sub1, sub2...].
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function prepare_field_for_import( $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return $field;
		}

		$sub_fields = nextcf_extract_var( $field, 'sub_fields' );
		foreach ( $sub_fields as $i => $sub_field ) {
			$sub_fields[ $i ]['parent']     = $field['key'];
			$sub_fields[ $i ]['menu_order'] = $i;
		}

		return array_merge( array( $field ), $sub_fields );
	}

	/*
	 * ---------------------------------------------------------------------
	 * REST API
	 * ---------------------------------------------------------------------
	 */

	/**
	 * REST schema: array of row objects.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function get_rest_schema( array $field ) {
		$properties = array();
		foreach ( (array) $field['sub_fields'] as $sub_field ) {
			$sub_schema = nextcf_get_field_rest_schema( $sub_field );
			if ( $sub_schema ) {
				$properties[ SubFields::base_name( $sub_field ) ] = $sub_schema;
			}
		}

		$schema = array(
			'type'     => array( 'array', 'null' ),
			'required' => ! empty( $field['required'] ),
			'items'    => array(
				'type'       => 'object',
				'properties' => $properties,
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
	 * REST output: rows keyed by sub field name.
	 *
	 * @param mixed      $value   Loaded rows.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return array|mixed
	 */
	public function format_value_for_rest( $value, $post_id, array $field ) {
		if ( empty( $value ) || ! is_array( $value ) || empty( $field['sub_fields'] ) ) {
			return $value;
		}

		$rows = array();
		foreach ( array_values( $value ) as $i => $row ) {
			$formatted = array();
			foreach ( $field['sub_fields'] as $sub_field ) {
				list( , $sub_value )                             = SubFields::row_value( (array) $row, $sub_field );
				$formatted[ SubFields::base_name( $sub_field ) ] = nextcf_format_value_for_rest( $sub_value, $post_id, SubFields::for_row( $sub_field, $field['name'], $i ) );
			}
			$rows[] = $formatted;
		}

		return $rows;
	}
}
