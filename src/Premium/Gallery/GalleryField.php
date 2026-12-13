<?php
/**
 * Gallery field type: an ordered list of images from the WordPress Media Library.
 *
 * Storage: an ordered array of attachment IDs (the only thing stored).
 * Formatted value: image arrays (default), image URLs, or attachment IDs.
 *
 * @package NextCF
 */

namespace NextCF\Premium\Gallery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gallery field.
 */
class GalleryField extends \nextcf_field {

	/**
	 * Script / style handle.
	 */
	const HANDLE = 'next-custom-fields-gallery';

	/**
	 * Sets up the field type.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->name          = 'gallery';
		$this->label         = __( 'Gallery', 'next-custom-fields' );
		$this->category      = 'content';
		$this->description   = __( 'Select several images from the Media Library, reorder them by drag and drop and edit their title, alt text, caption and description in place.', 'next-custom-fields' );
		$this->preview_image = nextcf_get_url() . '/assets/images/field-type-previews/field-preview-gallery.png';
		$this->doc_url       = '';
		$this->tutorial_url  = '';
		$this->supports      = array(
			'bindings' => false,
		);
		$this->defaults      = array(
			'return_format' => 'array',
			'preview_size'  => 'medium',
			'insert'        => 'append',
			'library'       => 'all',
			'min'           => 0,
			'max'           => 0,
			'mime_types'    => '',
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Field settings
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Normalises numeric settings.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function load_field( $field ) {
		$field['min'] = max( 0, (int) $field['min'] );
		$field['max'] = max( 0, (int) $field['max'] );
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
				'label'        => __( 'Return Format', 'next-custom-fields' ),
				'instructions' => __( 'What nextcf_get_field() returns for each image.', 'next-custom-fields' ),
				'type'         => 'radio',
				'name'         => 'return_format',
				'layout'       => 'horizontal',
				'choices'      => array(
					'array' => __( 'Image Array', 'next-custom-fields' ),
					'url'   => __( 'Image URL', 'next-custom-fields' ),
					'id'    => __( 'Image ID', 'next-custom-fields' ),
				),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Library', 'next-custom-fields' ),
				'instructions' => __( 'Limit the media library choice', 'next-custom-fields' ),
				'type'         => 'radio',
				'name'         => 'library',
				'layout'       => 'horizontal',
				'choices'      => array(
					'all'        => __( 'All', 'next-custom-fields' ),
					'uploadedTo' => __( 'Uploaded to post', 'next-custom-fields' ),
				),
			)
		);
	}

	/**
	 * Validation tab.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_validation_settings( $field ) {
		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Minimum Images', 'next-custom-fields' ),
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
				'label'        => __( 'Maximum Images', 'next-custom-fields' ),
				'instructions' => __( 'Leave empty or 0 for no maximum.', 'next-custom-fields' ),
				'type'         => 'number',
				'name'         => 'max',
				'min'          => 0,
				'placeholder'  => '0',
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Allowed File Types', 'next-custom-fields' ),
				'instructions' => __( 'Comma separated list, e.g. "jpg, png, webp". Leave blank for all image types.', 'next-custom-fields' ),
				'type'         => 'text',
				'name'         => 'mime_types',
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
				'label'   => __( 'Preview Size', 'next-custom-fields' ),
				'type'    => 'select',
				'name'    => 'preview_size',
				'choices' => nextcf_get_image_sizes(),
			)
		);

		nextcf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Insert', 'next-custom-fields' ),
				'instructions' => __( 'Where newly selected images are added.', 'next-custom-fields' ),
				'type'         => 'select',
				'name'         => 'insert',
				'choices'      => array(
					'append'  => __( 'Append to the end', 'next-custom-fields' ),
					'prepend' => __( 'Prepend to the beginning', 'next-custom-fields' ),
				),
			)
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Values
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Turns any stored / submitted shape into a list of positive integer IDs (order kept, no duplicates).
	 *
	 * @param mixed $value Array of IDs, comma separated string, or a single ID.
	 * @return int[]
	 */
	public static function parse_ids( $value ): array {
		if ( is_string( $value ) || is_int( $value ) ) {
			$value = '' === $value ? array() : explode( ',', (string) $value );
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();
		foreach ( $value as $item ) {
			// Accept attachment arrays / objects too (e.g. from nextcf_update_field()).
			if ( is_array( $item ) && isset( $item['ID'] ) ) {
				$item = $item['ID'];
			} elseif ( is_array( $item ) && isset( $item['id'] ) ) {
				$item = $item['id'];
			} elseif ( $item instanceof \WP_Post ) {
				$item = $item->ID;
			}

			if ( is_scalar( $item ) && preg_match( '/^\s*\d+\s*$/', (string) $item ) ) {
				$id = (int) $item;
				if ( $id > 0 ) {
					$ids[ $id ] = $id;
				}
			}
		}

		return array_values( $ids );
	}

	/**
	 * Whether an attachment is an image allowed by this field.
	 *
	 * @param int   $id    Attachment ID.
	 * @param array $field Field settings.
	 * @return boolean
	 */
	public static function is_allowed_image( int $id, array $field ): bool {
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return false;
		}

		$mime = (string) get_post_mime_type( $post );
		if ( 0 !== strpos( $mime, 'image/' ) ) {
			return false;
		}

		$allowed = self::allowed_extensions( $field );
		if ( $allowed ) {
			$file = (string) get_post_meta( $id, '_wp_attached_file', true );
			$ext  = strtolower( pathinfo( '' !== $file ? $file : (string) wp_get_attachment_url( $id ), PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, $allowed, true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Allowed extensions from the "Allowed File Types" setting.
	 *
	 * @param array $field Field settings.
	 * @return string[] Empty = any image.
	 */
	public static function allowed_extensions( array $field ): array {
		$types = (string) ( $field['mime_types'] ?? '' );
		if ( '' === trim( $types ) ) {
			return array();
		}

		$exts = array();
		foreach ( explode( ',', $types ) as $type ) {
			$type = strtolower( trim( $type, " \t\n\r\0\x0B." ) );
			if ( '' !== $type ) {
				$exts[] = $type;
				if ( 'jpg' === $type ) {
					$exts[] = 'jpeg';
				} elseif ( 'jpeg' === $type ) {
					$exts[] = 'jpg';
				}
			}
		}

		return array_values( array_unique( $exts ) );
	}

	/**
	 * Stored value -> list of IDs.
	 *
	 * @param mixed      $value   Stored value.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return int[]
	 */
	public function load_value( $value, $post_id, $field ) {
		return self::parse_ids( $value );
	}

	/**
	 * Saves only valid image attachment IDs, in the submitted order.
	 *
	 * @param mixed      $value   Submitted value.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return string[]|null IDs as strings (or null to delete when empty).
	 */
	public function update_value( $value, $post_id, $field ) {
		$ids = self::parse_ids( $value );
		if ( ! $ids ) {
			return null;
		}

		_prime_post_caches( $ids, false, true );

		$ids = array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $field ) {
					return self::is_allowed_image( $id, $field );
				}
			)
		);

		return $ids ? array_map( 'strval', $ids ) : null;
	}

	/**
	 * Formats the value for templates according to the return format.
	 *
	 * @param mixed      $value       Loaded IDs.
	 * @param int|string $post_id     Post ID.
	 * @param array      $field       Field settings.
	 * @param boolean    $escape_html Whether to return HTML-safe values.
	 * @return array|false
	 */
	public function format_value( $value, $post_id, $field, $escape_html = false ) {
		$ids = self::parse_ids( $value );
		if ( ! $ids ) {
			return false;
		}

		_prime_post_caches( $ids, false, true );

		$images = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || 'attachment' !== $post->post_type ) {
				continue; // Deleted attachment: skip it rather than return a broken item.
			}

			switch ( $field['return_format'] ) {
				case 'id':
					$images[] = $id;
					break;

				case 'url':
					$url = wp_get_attachment_url( $id );
					if ( $url ) {
						$images[] = $escape_html ? esc_url( $url ) : $url;
					}
					break;

				default:
					$image = nextcf_get_attachment( $post );
					if ( $image ) {
						$images[] = $image;
					}
			}
		}

		return $images ? $images : false;
	}

	/**
	 * Validates limits and that every ID is an allowed image.
	 *
	 * @param boolean|string $valid Current validity / message.
	 * @param mixed          $value Submitted value.
	 * @param array          $field Field settings.
	 * @param string         $input Input name.
	 * @return boolean|string
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		if ( true !== $valid ) {
			return $valid;
		}

		$ids   = self::parse_ids( $value );
		$count = count( $ids );

		foreach ( $ids as $id ) {
			if ( ! self::is_allowed_image( $id, $field ) ) {
				/* translators: %d: attachment ID */
				return sprintf( __( 'Item #%d is not an allowed image.', 'next-custom-fields' ), $id );
			}
		}

		// An empty, non-required gallery is fine even with a minimum.
		if ( $count > 0 && $field['min'] > 0 && $count < $field['min'] ) {
			/* translators: 1: minimum images, 2: selected images */
			return sprintf( _n( 'Please select at least %1$d image (%2$d selected).', 'Please select at least %1$d images (%2$d selected).', (int) $field['min'], 'next-custom-fields' ), (int) $field['min'], $count );
		}

		if ( $field['max'] > 0 && $count > $field['max'] ) {
			/* translators: 1: maximum images, 2: selected images */
			return sprintf( _n( 'Please select no more than %1$d image (%2$d selected).', 'Please select no more than %1$d images (%2$d selected).', (int) $field['max'], 'next-custom-fields' ), (int) $field['max'], $count );
		}

		return $valid;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Edit screen
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Renders the gallery input.
	 *
	 * @param array $field Field settings incl. value and input name.
	 * @return void
	 */
	public function render_field( $field ) {
		nextcf_enqueue_uploader();
		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		nextcf_localize_text(
			array(
				'Add Images to Gallery'                => __( 'Add Images to Gallery', 'next-custom-fields' ),
				'Add to gallery'                       => __( 'Add to gallery', 'next-custom-fields' ),
				'Maximum selection reached ({max})'    => __( 'Maximum selection reached ({max})', 'next-custom-fields' ),
				'Remove this image from the gallery?'  => __( 'Remove this image from the gallery?', 'next-custom-fields' ),
				'Saved'                                => __( 'Saved', 'next-custom-fields' ),
				'Could not save the image details.'    => __( 'Could not save the image details.', 'next-custom-fields' ),
				'Could not load the image details.'    => __( 'Could not load the image details.', 'next-custom-fields' ),
				'Edit Image'                           => __( 'Edit Image', 'next-custom-fields' ),
				'Update Image'                         => __( 'Update Image', 'next-custom-fields' ),
				'{count} image'                        => __( '{count} image', 'next-custom-fields' ),
				'{count} images'                       => __( '{count} images', 'next-custom-fields' ),
				'{count} of {max} images'              => __( '{count} of {max} images', 'next-custom-fields' ),
			)
		);

		$ids = self::parse_ids( $field['value'] ?? array() );
		if ( $ids ) {
			_prime_post_caches( $ids, false, true );

			// Skip deleted attachments so the grid, counter and limits agree.
			$ids = array_values(
				array_filter(
					$ids,
					static function ( $id ) {
						$post = get_post( $id );
						return $post && 'attachment' === $post->post_type;
					}
				)
			);
		}

		$size = $field['preview_size'] ? $field['preview_size'] : 'medium';

		$wrap = array(
			'class'           => 'next-custom-fields-gallery' . ( $ids ? '' : ' -empty' ),
			'data-min'        => (int) $field['min'],
			'data-max'        => (int) $field['max'],
			'data-insert'     => 'prepend' === $field['insert'] ? 'prepend' : 'append',
			'data-library'    => 'uploadedTo' === $field['library'] ? 'uploadedTo' : 'all',
			'data-mime_types' => (string) $field['mime_types'],
			'data-preview_size' => $size,
			'data-edit-label'   => __( 'Edit details', 'next-custom-fields' ),
			'data-remove-label' => __( 'Remove image', 'next-custom-fields' ),
		);
		?>
		<div <?php echo nextcf_esc_attrs( $wrap ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nextcf_esc_attrs() escapes every attribute name and value with esc_attr(). ?>>
			<?php
			// Always submitted, so removing every image saves an empty gallery.
			nextcf_hidden_input(
				array(
					'name'  => $field['name'],
					'value' => '',
				)
			);
			?>
			<div class="next-custom-fields-gallery-main">
				<p class="next-custom-fields-gallery-empty"><?php esc_html_e( 'No images selected yet.', 'next-custom-fields' ); ?></p>
				<ul class="next-custom-fields-gallery-items">
					<?php
					foreach ( $ids as $id ) {
						$this->render_item( $field, $id, $size );
					}
					?>
				</ul>
				<div class="next-custom-fields-gallery-footer">
					<span class="next-custom-fields-gallery-count" aria-live="polite"><?php echo esc_html( $this->count_text( count( $ids ), (int) $field['max'] ) ); ?></span>
					<a href="#" class="next-custom-fields-button button button-primary" data-event="add-images"><?php esc_html_e( 'Add Images', 'next-custom-fields' ); ?></a>
				</div>
			</div>

			<div class="next-custom-fields-gallery-panel" hidden>
				<div class="next-custom-fields-gallery-panel-preview"></div>
				<p class="next-custom-fields-gallery-panel-file"></p>
				<?php
				$this->render_panel_input( 'title', __( 'Title', 'next-custom-fields' ), 'text' );
				$this->render_panel_input( 'alt', __( 'Alternative Text', 'next-custom-fields' ), 'text' );
				$this->render_panel_input( 'caption', __( 'Caption', 'next-custom-fields' ), 'textarea' );
				$this->render_panel_input( 'description', __( 'Description', 'next-custom-fields' ), 'textarea' );
				?>
				<div class="next-custom-fields-gallery-panel-actions">
					<button type="button" class="button button-primary" data-event="save-details"><?php esc_html_e( 'Save Details', 'next-custom-fields' ); ?></button>
					<button type="button" class="button" data-event="close-details"><?php esc_html_e( 'Close', 'next-custom-fields' ); ?></button>
					<a href="#" class="next-custom-fields-gallery-panel-edit" data-event="edit-in-library"><?php esc_html_e( 'Open in Media Library', 'next-custom-fields' ); ?></a>
					<span class="next-custom-fields-gallery-panel-status" aria-live="polite"></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * One thumbnail.
	 *
	 * @param array  $field Field settings.
	 * @param int    $id    Attachment ID.
	 * @param string $size  Preview size.
	 * @return void
	 */
	private function render_item( array $field, int $id, string $size ): void {
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return;
		}

		$src   = wp_get_attachment_image_src( $id, $size );
		$url   = $src ? $src[0] : wp_get_attachment_url( $id );
		$alt   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$title = get_the_title( $post );
		?>
		<li class="next-custom-fields-gallery-item" data-id="<?php echo (int) $id; ?>">
			<input type="hidden" name="<?php echo esc_attr( $field['name'] ); ?>[]" value="<?php echo (int) $id; ?>" />
			<button type="button" class="next-custom-fields-gallery-thumb" data-event="edit-details" title="<?php esc_attr_e( 'Edit details', 'next-custom-fields' ); ?>">
				<img src="<?php echo esc_url( (string) $url ); ?>" alt="<?php echo esc_attr( '' !== $alt ? $alt : $title ); ?>" loading="lazy" />
			</button>
			<button type="button" class="next-custom-fields-gallery-remove" data-event="remove-image" aria-label="<?php esc_attr_e( 'Remove image', 'next-custom-fields' ); ?>" title="<?php esc_attr_e( 'Remove image', 'next-custom-fields' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
		</li>
		<?php
	}

	/**
	 * Details-panel input (not submitted with the post; saved through the Media Library).
	 *
	 * @param string $prop  Attachment property.
	 * @param string $label Label.
	 * @param string $type  text|textarea.
	 * @return void
	 */
	private function render_panel_input( string $prop, string $label, string $type ): void {
		$id = 'next-custom-fields-gallery-' . $prop . '-' . wp_unique_id();
		?>
		<p class="next-custom-fields-gallery-panel-row">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php if ( 'textarea' === $type ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" data-prop="<?php echo esc_attr( $prop ); ?>" rows="2"></textarea>
			<?php else : ?>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" data-prop="<?php echo esc_attr( $prop ); ?>" />
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * Counter text.
	 *
	 * @param int $count Selected images.
	 * @param int $max   Maximum (0 = none).
	 * @return string
	 */
	private function count_text( int $count, int $max ): string {
		if ( $max > 0 ) {
			return str_replace( array( '{count}', '{max}' ), array( (string) $count, (string) $max ), __( '{count} of {max} images', 'next-custom-fields' ) );
		}

		return str_replace( '{count}', (string) $count, 1 === $count ? __( '{count} image', 'next-custom-fields' ) : __( '{count} images', 'next-custom-fields' ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * REST API
	 * ---------------------------------------------------------------------
	 */

	/**
	 * REST schema: array of attachment IDs.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function get_rest_schema( array $field ) {
		$schema = array(
			'type'     => array( 'array', 'null' ),
			'required' => ! empty( $field['required'] ),
			'items'    => array( 'type' => 'number' ),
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
	 * REST output: attachment IDs.
	 *
	 * @param mixed      $value   Loaded value.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return int[]|null
	 */
	public function format_value_for_rest( $value, $post_id, array $field ) {
		$ids = self::parse_ids( $value );
		return $ids ? $ids : null;
	}
}
