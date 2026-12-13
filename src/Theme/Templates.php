<?php
/**
 * Starter templates: ready-made field groups (Team member, FAQ, Hero section...) that
 * can be created in one click from the field groups screen.
 *
 * @package NextCF
 */

namespace NextCF\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field group templates.
 */
final class Templates {

	/**
	 * admin-post.php action.
	 */
	const ACTION = 'nextcf_create_from_template';

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public static function boot(): void {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_create' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_gallery' ) );
	}

	/**
	 * All templates (after the `nextcf/templates` filter), keyed by id.
	 *
	 * @return array<string, array>
	 */
	public static function all(): array {
		$templates = array();
		foreach ( glob( __DIR__ . '/templates/*.php' ) ?: array() as $file ) {
			$template = include $file;
			if ( is_array( $template ) && ! empty( $template['id'] ) ) {
				$templates[ (string) $template['id'] ] = $template;
			}
		}

		uasort(
			$templates,
			static fn( $a, $b ) => ( (int) ( $a['order'] ?? 50 ) ) <=> ( (int) ( $b['order'] ?? 50 ) )
		);

		/**
		 * Filters the starter templates.
		 *
		 * Each template: id, title, description, icon (dashicons class), location (post type),
		 * fields (list of field arrays with label, name, type and optional settings;
		 * "sub_fields" for repeaters/groups, "layouts" for flexible content).
		 *
		 * @param array $templates Templates keyed by id.
		 */
		$templates = (array) apply_filters( 'nextcf/templates', $templates );

		return array_filter( $templates, static fn( $t ) => is_array( $t ) && ! empty( $t['title'] ) && ! empty( $t['fields'] ) );
	}

	/**
	 * A random field / group / layout key.
	 *
	 * @param string $prefix Prefix, e.g. "field_".
	 * @return string
	 */
	private static function key( string $prefix ): string {
		return $prefix . bin2hex( random_bytes( 6 ) );
	}

	/**
	 * Gives fields (and their sub fields / layouts) fresh keys and default settings.
	 *
	 * @param array $fields Template fields.
	 * @return array
	 */
	private static function prepare_fields( array $fields ): array {
		$prepared = array();
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) || empty( $field['type'] ) ) {
				continue;
			}

			$field = array_merge(
				array(
					'label' => '',
					'name'  => '',
				),
				$field
			);
			if ( '' === $field['name'] ) {
				$field['name'] = sanitize_title_with_dashes( $field['label'] );
				$field['name'] = str_replace( '-', '_', $field['name'] );
			}
			$field['key'] = self::key( 'field_' );

			if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				$field['sub_fields'] = self::prepare_fields( $field['sub_fields'] );
			}

			if ( ! empty( $field['layouts'] ) && is_array( $field['layouts'] ) ) {
				$layouts = array();
				foreach ( $field['layouts'] as $layout ) {
					$layout['key']        = self::key( 'layout_' );
					$layout['sub_fields'] = self::prepare_fields( (array) ( $layout['sub_fields'] ?? array() ) );
					$layouts[]            = $layout;
				}
				$field['layouts'] = $layouts;
			}

			$prepared[] = $field;
		}
		return $prepared;
	}

	/**
	 * Builds the field group array for a template.
	 *
	 * @param array $template Template.
	 * @return array
	 */
	public static function build_field_group( array $template ): array {
		$post_type = (string) ( $template['location'] ?? 'post' );

		return array(
			'key'                   => self::key( 'group_' ),
			'title'                 => (string) $template['title'],
			'fields'                => self::prepare_fields( (array) $template['fields'] ),
			'location'              => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => $post_type,
					),
				),
			),
			'menu_order'            => 0,
			'position'              => 'normal',
			'style'                 => 'default',
			'label_placement'       => 'top',
			'instruction_placement' => 'label',
			'active'                => true,
			'description'           => (string) ( $template['description'] ?? '' ),
		);
	}

	/**
	 * Creates a field group from a template.
	 *
	 * @param string $id Template id.
	 * @return array|\WP_Error The imported field group.
	 */
	public static function create( string $id ) {
		$templates = self::all();
		if ( ! isset( $templates[ $id ] ) ) {
			return new \WP_Error( 'nextcf_unknown_template', __( 'Unknown template.', 'next-custom-fields' ) );
		}

		$field_group = nextcf_import_field_group( self::build_field_group( $templates[ $id ] ) );
		if ( empty( $field_group['ID'] ) ) {
			return new \WP_Error( 'nextcf_template_failed', __( 'The field group could not be created.', 'next-custom-fields' ) );
		}

		return $field_group;
	}

	/**
	 * admin-post.php handler: checks capability + nonce, creates the group, opens it.
	 *
	 * @return void
	 */
	public static function handle_create(): void {
		if ( ! nextcf_current_user_can_admin() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to create field groups.', 'next-custom-fields' ), 403 );
		}
		check_admin_referer( self::ACTION );

		$id     = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '';
		$result = self::create( $id );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), 400 );
		}

		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $result['ID'] . '&action=edit&ncf-template=1' ) );
		exit;
	}

	/**
	 * Field type label for the preview chips.
	 *
	 * @param string $type Field type.
	 * @return string
	 */
	private static function type_label( string $type ): string {
		$label = function_exists( 'nextcf_get_field_type_label' ) ? (string) nextcf_get_field_type_label( $type ) : '';
		return '' !== $label ? $label : $type;
	}

	/**
	 * Template gallery (modal) on the field groups list.
	 *
	 * @return void
	 */
	public static function render_gallery(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-next-fields-group' !== $screen->id ) {
			return;
		}
		if ( ! current_user_can( (string) nextcf_get_setting( 'capability' ) ) ) {
			return;
		}

		$open = ! empty( $_GET['ncf-templates'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only opens the modal.
		?>
		<div class="ncf-templates" id="ncf-templates" role="dialog" aria-modal="true" aria-labelledby="ncf-templates-title" <?php echo $open ? '' : 'hidden'; ?>>
			<div class="ncf-templates-backdrop" data-ncf-close-templates></div>
			<div class="ncf-templates-dialog">
				<header class="ncf-templates-header">
					<div>
						<h2 id="ncf-templates-title"><?php esc_html_e( 'Start a new field group', 'next-custom-fields' ); ?></h2>
						<p><?php esc_html_e( 'Pick a template to get a ready-made set of fields, or start from scratch. You can change everything afterwards.', 'next-custom-fields' ); ?></p>
					</div>
					<button type="button" class="ncf-icon-btn" data-ncf-close-templates aria-label="<?php esc_attr_e( 'Close', 'next-custom-fields' ); ?>">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					</button>
				</header>
				<div class="ncf-templates-grid">
					<a class="ncf-template-card ncf-template-blank" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=next-fields-group' ) ); ?>">
						<span class="ncf-template-icon"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span></span>
						<strong><?php esc_html_e( 'Blank field group', 'next-custom-fields' ); ?></strong>
						<span class="ncf-template-desc"><?php esc_html_e( 'Start from scratch and add your own fields.', 'next-custom-fields' ); ?></span>
					</a>
					<?php foreach ( self::all() as $id => $template ) : ?>
						<form class="ncf-template-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
							<input type="hidden" name="template" value="<?php echo esc_attr( $id ); ?>">
							<?php wp_nonce_field( self::ACTION ); ?>
							<span class="ncf-template-icon"><span class="dashicons <?php echo esc_attr( (string) ( $template['icon'] ?? 'dashicons-forms' ) ); ?>" aria-hidden="true"></span></span>
							<strong><?php echo esc_html( (string) $template['title'] ); ?></strong>
							<span class="ncf-template-desc"><?php echo esc_html( (string) ( $template['description'] ?? '' ) ); ?></span>
							<span class="ncf-template-fields">
								<?php
								$shown = array_slice( (array) $template['fields'], 0, 5 );
								foreach ( $shown as $field ) :
									?>
									<span class="ncf-template-field" title="<?php echo esc_attr( self::type_label( (string) $field['type'] ) ); ?>">
										<i class="field-type-icon field-type-icon-<?php echo esc_attr( str_replace( '_', '-', (string) $field['type'] ) ); ?>"></i>
										<?php echo esc_html( (string) $field['label'] ); ?>
									</span>
								<?php endforeach; ?>
								<?php if ( count( (array) $template['fields'] ) > 5 ) : ?>
									<span class="ncf-template-more">
										<?php
										/* translators: %d: number of more fields */
										echo esc_html( sprintf( __( '+%d more', 'next-custom-fields' ), count( (array) $template['fields'] ) - 5 ) );
										?>
									</span>
								<?php endif; ?>
							</span>
							<button type="submit" class="next-custom-fields-btn next-custom-fields-btn-sm"><?php esc_html_e( 'Use template', 'next-custom-fields' ); ?></button>
						</form>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
