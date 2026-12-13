<?php
/**
 * Generated options pages: admin menus, rendering (native meta boxes) and saving.
 *
 * @package NextCF
 */

namespace NextCF\Premium\OptionsPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options page menus / screens.
 */
final class AdminPages {

	/**
	 * Hook suffix => page slug for the registered pages.
	 *
	 * @var array<string, string>
	 */
	private $hooks = array();

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menus' ), 99 );
	}

	/**
	 * Adds every options page to the admin menu (top-level pages first).
	 *
	 * @return array<string, string> Hook suffix => slug.
	 */
	public function register_menus(): array {
		$this->hooks = array();

		foreach ( PageRegistry::all() as $slug => $page ) {
			$callback = function () use ( $slug ) {
				$this->render( $slug );
			};

			if ( '' === $page['parent'] ) {
				$hook = add_menu_page(
					$page['page_title'],
					$page['menu_title'],
					$page['capability'],
					$slug,
					$callback,
					$page['icon'],
					$page['position']
				);
			} else {
				$hook = add_submenu_page(
					$page['parent'],
					$page['page_title'],
					$page['menu_title'],
					$page['capability'],
					$slug,
					$callback,
					null === $page['position'] ? null : (int) $page['position']
				);
			}

			if ( $hook ) {
				$this->hooks[ $hook ] = $slug;
				add_action( 'load-' . $hook, array( $this, 'on_load' ) );
			}
		}

		return $this->hooks;
	}

	/**
	 * Current page being loaded (from the load-{hook} action).
	 *
	 * @return array|null
	 */
	private function current_page(): ?array {
		$hook = current_action();
		$hook = is_string( $hook ) && 0 === strpos( $hook, 'load-' ) ? substr( $hook, 5 ) : '';
		return isset( $this->hooks[ $hook ] ) ? PageRegistry::get( $this->hooks[ $hook ] ) : null;
	}

	/**
	 * Before output: handle a save, then set up assets and meta boxes.
	 *
	 * @return void
	 */
	public function on_load(): void {
		$page = $this->current_page();
		if ( ! $page ) {
			return;
		}

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) && 'options' === nextcf_maybe_get_POST( '_nextcf_screen' ) ) {
			$result = $this->save( $page );
			if ( true === $result ) {
				wp_safe_redirect( $this->saved_url( $page ) );
				exit;
			}
			if ( is_wp_error( $result ) ) {
				wp_die( esc_html( $result->get_error_message() ), esc_html__( 'Not saved', 'next-custom-fields' ), array( 'response' => 403, 'back_link' => true ) );
			}
		}

		$this->prepare_screen( $page );
	}

	/**
	 * URL to return to after saving. menu_page_url() returns an HTML-escaped URL ("&#038;"),
	 * which must be decoded before it is used for a redirect.
	 *
	 * @param array $page Page.
	 * @return string
	 */
	public function saved_url( array $page ): string {
		$url = html_entity_decode( (string) menu_page_url( $page['slug'], false ), ENT_QUOTES );
		if ( '' === $url ) {
			$url = admin_url( 'admin.php?page=' . rawurlencode( $page['slug'] ) );
		}
		return add_query_arg( 'updated', '1', $url );
	}

	/**
	 * Top-level field keys shown on a page (the only values a save may write).
	 *
	 * @param array $page Page.
	 * @return array<string, true>
	 */
	public function allowed_field_keys( array $page ): array {
		$keys = array();
		foreach ( $this->field_groups( $page ) as $group ) {
			foreach ( (array) nextcf_get_field_definitions( $group ) as $field ) {
				$keys[ $field['key'] ] = true;
			}
		}
		return $keys;
	}

	/**
	 * Saves submitted values for a page: capability + nonce + validation, then the
	 * field framework's normal save (which also filters HTML for users without
	 * unfiltered_html).
	 *
	 * @param array $page Page.
	 * @return true|\WP_Error|false True on save, WP_Error when refused, false when validation failed.
	 */
	public function save( array $page ) {
		if ( ! current_user_can( $page['capability'] ) ) {
			return new \WP_Error( 'nextcf_options_forbidden', __( 'You are not allowed to change these settings.', 'next-custom-fields' ) );
		}

		if ( ! nextcf_verify_nonce( 'options' ) ) {
			return new \WP_Error( 'nextcf_options_nonce', __( 'The link you followed has expired. Please reload the page and try again.', 'next-custom-fields' ) );
		}

		// Only fields of this page's field groups may be written. Without this, anyone allowed to
		// save this page could post other fields' keys and overwrite values of other pages.
		// Sanitized recursively, then re-slashed: nextcf_update_metadata() unslashes when saving.
		$submitted       = isset( $_POST['nextcf'] ) && is_array( $_POST['nextcf'] ) ? nextcf_sanitize_request_args( wp_unslash( $_POST['nextcf'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above with nextcf_verify_nonce( 'options' ); sanitized recursively by nextcf_sanitize_request_args(); the field types sanitize again on save.
		$_POST['nextcf'] = wp_slash( array_intersect_key( (array) $submitted, $this->allowed_field_keys( $page ) ) );

		// Shows the errors and stops when validation fails (JavaScript validation normally catches them first).
		if ( ! nextcf_validate_save_post( true ) ) {
			return false;
		}

		$previous = nextcf_get_setting( 'autoload' );
		nextcf_update_setting( 'autoload', (bool) $page['autoload'] );

		try {
			nextcf_save_post( $page['post_id'] );
		} finally {
			nextcf_update_setting( 'autoload', $previous );
		}

		/**
		 * Fires after an options page was saved.
		 *
		 * @param array $page Page definition.
		 */
		do_action( 'nextcf/options_page/saved', $page );

		return true;
	}

	/**
	 * Field groups shown on a page.
	 *
	 * @param array $page Page.
	 * @return array[]
	 */
	public function field_groups( array $page ): array {
		// Only the options page is passed: a post_id here would let unrelated rules such as
		// "Post Type is not Page" match options pages.
		return nextcf_get_field_groups( array( 'options_page' => $page['slug'] ) );
	}

	/**
	 * Enqueues assets and registers one meta box per field group, plus the Save box.
	 *
	 * @param array $page Page.
	 * @return void
	 */
	public function prepare_screen( array $page ): void {
		nextcf_enqueue_scripts();
		nextcf_enqueue_uploader();
		wp_enqueue_script( 'postbox' );

		$screen    = get_current_screen();
		$screen_id = $screen ? $screen->id : '';
		$postboxes = array();

		foreach ( $this->field_groups( $page ) as $group ) {
			$id      = 'next-custom-fields-' . $group['key'];
			$context = 'side' === $group['position'] ? 'side' : 'normal';

			$postboxes[] = array(
				'id'    => $id,
				'key'   => $group['key'],
				'style' => $group['style'],
				'label' => $group['label_placement'],
				'edit'  => $group['ID'] ? nextcf_get_field_group_edit_link( $group['ID'] ) : '',
			);

			add_meta_box(
				$id,
				nextcf_esc_html( nextcf_get_field_group_title( $group ) ),
				array( $this, 'render_group_box' ),
				$screen_id,
				$context,
				'high',
				array(
					'field_group' => $group,
					'post_id'     => $page['post_id'],
				)
			);
		}

		nextcf_localize_data( array( 'postboxes' => $postboxes ) );

		add_meta_box( 'submitdiv', __( 'Save', 'next-custom-fields' ), array( $this, 'render_save_box' ), $screen_id, 'side', 'high', array( 'page' => $page ) );

		/**
		 * Fires while an options page screen is set up (before assets are enqueued).
		 *
		 * @param array $page Options page.
		 */
		do_action( 'nextcf/options_page/prepare_screen', $page );
	}

	/**
	 * Renders a field group inside its meta box.
	 *
	 * @param mixed $unused Unused (no post object on options pages).
	 * @param array $box    Meta box args.
	 * @return void
	 */
	public function render_group_box( $unused, $box ): void {
		$group = $box['args']['field_group'];
		nextcf_render_fields( nextcf_get_field_definitions( $group ), $box['args']['post_id'], 'div', $group['instruction_placement'] );
	}

	/**
	 * Save box (native "Publish" box look).
	 *
	 * @param mixed $unused Unused.
	 * @param array $box    Meta box args.
	 * @return void
	 */
	public function render_save_box( $unused, $box ): void {
		?>
		<div id="major-publishing-actions">
			<div id="publishing-action">
				<span class="spinner"></span>
				<input type="submit" name="nextcf_options_save" id="publish" class="button button-primary button-large" value="<?php esc_attr_e( 'Save Changes', 'next-custom-fields' ); ?>" />
			</div>
			<div class="clear"></div>
		</div>
		<?php
	}

	/**
	 * Renders a page.
	 *
	 * @param string $slug Page slug.
	 * @return void
	 */
	public function render( string $slug ): void {
		$page = PageRegistry::get( $slug );
		if ( ! $page || ! current_user_can( $page['capability'] ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'next-custom-fields' ), 403 );
		}

		$screen    = get_current_screen();
		$screen_id = $screen ? $screen->id : '';
		$has_boxes = ! empty( $GLOBALS['wp_meta_boxes'][ $screen_id ]['normal'] ) || count( (array) ( $GLOBALS['wp_meta_boxes'][ $screen_id ]['side']['high'] ?? array() ) ) > 1;
		?>
		<div class="wrap next-custom-fields-settings-wrap next-custom-fields-opt-page">
			<h1 class="wp-heading-inline"><?php echo esc_html( $page['page_title'] ); ?></h1>
			<?php
			/**
			 * Fires after the title of an options page (for "page-title-action" links).
			 *
			 * @param array $page Options page.
			 */
			do_action( 'nextcf/options_page/title_actions', $page );
			?>
			<hr class="wp-header-end">

			<?php if ( '' !== $page['description'] ) : ?>
				<p class="description"><?php echo esc_html( $page['description'] ); ?></p>
			<?php endif; ?>

			<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'next-custom-fields' ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! $has_boxes ) : ?>
				<div class="notice notice-info inline">
					<p>
						<?php esc_html_e( 'No field groups are shown on this page yet.', 'next-custom-fields' ); ?>
						<?php if ( current_user_can( (string) nextcf_get_setting( 'capability' ) ) ) : ?>
							<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=next-fields-group' ) ); ?>"><?php esc_html_e( 'Create a field group', 'next-custom-fields' ); ?></a>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>

			<form id="post" method="post" name="post">
				<?php
				nextcf_form_data(
					array(
						'screen'  => 'options',
						'post_id' => $page['post_id'],
					)
				);
				wp_nonce_field( 'meta-box-order', 'meta-box-order-nonce', false );
				wp_nonce_field( 'closedpostboxes', 'closedpostboxesnonce', false );
				?>
				<div id="poststuff">
					<div id="post-body" class="metabox-holder columns-2">
						<div id="postbox-container-1" class="postbox-container">
							<?php do_meta_boxes( $screen_id, 'side', null ); ?>
						</div>
						<div id="postbox-container-2" class="postbox-container">
							<?php do_meta_boxes( $screen_id, 'normal', null ); ?>
						</div>
					</div>
					<br class="clear" />
				</div>
			</form>
		</div>
		<?php
		wp_print_inline_script_tag(
			"document.addEventListener( 'DOMContentLoaded', function () {\n\tif ( window.postboxes && window.pagenow ) {\n\t\twindow.postboxes.add_postbox_toggles( window.pagenow );\n\t}\n} );"
		);
	}
}
