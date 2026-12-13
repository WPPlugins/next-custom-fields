<?php
/**
 * "Options Pages" configuration screen: a private post type listed as a submenu of the
 * plugin's admin menu, edited with the native WordPress list / edit screens.
 *
 * Title = page title; settings are stored in one post meta array. Published = active.
 *
 * @package NextCF
 */

namespace NextCF\Premium\OptionsPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options page settings screen.
 */
final class SettingsScreen {

	/**
	 * Post type holding options page definitions.
	 */
	const POST_TYPE = 'next-fields-opt-page'; // Post type names are limited to 20 characters.

	/**
	 * Post meta key of the settings array.
	 */
	const META_KEY = '_next_fields_options_page';

	/**
	 * Nonce action / field.
	 */
	const NONCE = 'nextcf_options_page_settings';

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'on_save_post' ), 10, 2 );
		add_action( 'deleted_post', array( $this, 'on_change' ) );
		add_action( 'trashed_post', array( $this, 'on_change' ) );
		add_action( 'untrashed_post', array( $this, 'on_change' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( $this, 'messages' ) );
	}

	/**
	 * Registers the post type (submenu "Options Pages" under the plugin menu).
	 *
	 * @return void
	 */
	public function register_post_type(): void {
		$cap = (string) nextcf_get_setting( 'capability' );

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Options Pages', 'next-custom-fields' ),
					'singular_name'      => __( 'Options Page', 'next-custom-fields' ),
					'menu_name'          => __( 'Options Pages', 'next-custom-fields' ),
					'add_new'            => __( 'Add Options Page', 'next-custom-fields' ),
					'add_new_item'       => __( 'Add New Options Page', 'next-custom-fields' ),
					'edit_item'          => __( 'Edit Options Page', 'next-custom-fields' ),
					'new_item'           => __( 'New Options Page', 'next-custom-fields' ),
					'search_items'       => __( 'Search Options Pages', 'next-custom-fields' ),
					'not_found'          => __( 'No options pages found.', 'next-custom-fields' ),
					'not_found_in_trash' => __( 'No options pages found in Trash.', 'next-custom-fields' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => nextcf_get_setting( 'show_admin' ) ? 'edit.php?post_type=next-fields-group' : false,
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'rewrite'         => false,
				'query_var'       => false,
				'can_export'      => true,
				'map_meta_cap'    => false,
				'capability_type' => 'post',
				'capabilities'    => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'delete_private_posts'   => $cap,
					'edit_published_posts'   => $cap,
					'edit_private_posts'     => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
				),
			)
		);
	}

	/**
	 * Settings + assigned field groups boxes.
	 *
	 * @return void
	 */
	public function add_meta_boxes(): void {
		add_meta_box( 'next-custom-fields-options-page-settings', __( 'Page Settings', 'next-custom-fields' ), array( $this, 'render_settings_box' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'next-custom-fields-options-page-groups', __( 'Field Groups', 'next-custom-fields' ), array( $this, 'render_groups_box' ), self::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Settings form (native form-table markup).
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_settings_box( $post ): void {
		$config = PageRegistry::normalize( array_merge( (array) get_post_meta( $post->ID, self::META_KEY, true ), array( 'page_title' => $post->post_title ) ) );
		$stored = (array) get_post_meta( $post->ID, self::META_KEY, true );

		wp_nonce_field( self::NONCE, self::NONCE );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="next-custom-fields-op-menu-title"><?php esc_html_e( 'Menu Title', 'next-custom-fields' ); ?></label></th>
				<td><input type="text" class="regular-text" id="next-custom-fields-op-menu-title" name="nextcf_options_page[menu_title]" value="<?php echo esc_attr( (string) ( $stored['menu_title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Same as the page title', 'next-custom-fields' ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="next-custom-fields-op-slug"><?php esc_html_e( 'Menu Slug', 'next-custom-fields' ); ?></label></th>
				<td>
					<input type="text" class="regular-text code" id="next-custom-fields-op-slug" name="nextcf_options_page[slug]" value="<?php echo esc_attr( (string) ( $stored['slug'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Generated from the title', 'next-custom-fields' ); ?>" />
					<p class="description"><?php esc_html_e( 'Used in the page URL (admin.php?page=…) and in field group location rules.', 'next-custom-fields' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="next-custom-fields-op-parent"><?php esc_html_e( 'Parent Menu', 'next-custom-fields' ); ?></label></th>
				<td>
					<select id="next-custom-fields-op-parent" name="nextcf_options_page[parent]">
						<?php foreach ( PageRegistry::parent_choices( (string) ( $stored['slug'] ?? '' ) ) as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $config['parent'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Choose a menu to add this page as a sub page, or keep it as its own top-level menu item.', 'next-custom-fields' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="next-custom-fields-op-capability"><?php esc_html_e( 'Required Capability', 'next-custom-fields' ); ?></label></th>
				<td>
					<select id="next-custom-fields-op-capability" name="nextcf_options_page[capability]">
						<?php
						$caps = PageRegistry::CAPABILITIES;
						if ( ! in_array( $config['capability'], $caps, true ) ) {
							$caps[] = $config['capability'];
						}
						foreach ( $caps as $cap ) :
							?>
							<option value="<?php echo esc_attr( $cap ); ?>" <?php selected( $config['capability'], $cap ); ?>><?php echo esc_html( $cap ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Users need this capability to see and save the page.', 'next-custom-fields' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="next-custom-fields-op-icon"><?php esc_html_e( 'Menu Icon', 'next-custom-fields' ); ?></label></th>
				<td>
					<input type="text" class="regular-text code" id="next-custom-fields-op-icon" name="nextcf_options_page[icon]" value="<?php echo esc_attr( $config['icon'] ); ?>" />
					<p class="description"><?php esc_html_e( 'A Dashicons class (e.g. dashicons-admin-site) or an image URL. Top-level pages only.', 'next-custom-fields' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="next-custom-fields-op-position"><?php esc_html_e( 'Menu Position', 'next-custom-fields' ); ?></label></th>
				<td>
					<input type="number" step="any" class="small-text" id="next-custom-fields-op-position" name="nextcf_options_page[position]" value="<?php echo null === $config['position'] ? '' : esc_attr( (string) $config['position'] ); ?>" />
					<p class="description"><?php esc_html_e( 'Lower numbers appear higher (e.g. 25 = below Comments). Leave empty for the end of the menu.', 'next-custom-fields' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="next-custom-fields-op-post-id"><?php esc_html_e( 'Storage ID', 'next-custom-fields' ); ?></label></th>
				<td>
					<input type="text" class="regular-text code" id="next-custom-fields-op-post-id" name="nextcf_options_page[post_id]" value="<?php echo esc_attr( (string) ( $stored['post_id'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $config['post_id'] ); ?>" />
					<p class="description">
						<?php
						printf(
							/* translators: 1: example storage id, 2: example template code */
							esc_html__( 'Values are saved in wp_options with this prefix and read with %2$s (here: %1$s). New IDs are prefixed with "nextcf_"; enter "options" to share values with other pages.', 'next-custom-fields' ),
							'<code>' . esc_html( $config['post_id'] ) . '</code>',
							'<code>nextcf_get_field( \'name\', \'' . esc_html( $config['post_id'] ) . '\' )</code>'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Autoload', 'next-custom-fields' ); ?></th>
				<td>
					<label><input type="checkbox" name="nextcf_options_page[autoload]" value="1" <?php checked( $config['autoload'] ); ?> /> <?php esc_html_e( 'Load these values on every request', 'next-custom-fields' ); ?></label>
					<p class="description"><?php esc_html_e( 'Only for small values used on most pages (e.g. header settings). Leave off for large data such as galleries or long repeaters.', 'next-custom-fields' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="next-custom-fields-op-description"><?php esc_html_e( 'Description', 'next-custom-fields' ); ?></label></th>
				<td><textarea class="large-text" rows="2" id="next-custom-fields-op-description" name="nextcf_options_page[description]"><?php echo esc_textarea( $config['description'] ); ?></textarea></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Lists field groups shown on this page.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_groups_box( $post ): void {
		$stored = (array) get_post_meta( $post->ID, self::META_KEY, true );
		$slug   = (string) ( $stored['slug'] ?? '' );
		$groups = '' !== $slug ? nextcf_get_field_groups( array( 'options_page' => $slug ) ) : array();

		if ( $groups ) {
			echo '<ul>';
			foreach ( $groups as $group ) {
				$link = $group['ID'] ? get_edit_post_link( $group['ID'] ) : '';
				echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $group['title'] ) . '</a>' : esc_html( $group['title'] ) ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'No field groups are shown on this page yet.', 'next-custom-fields' ) . '</p>';
		}

		echo '<p class="description">' . esc_html__( 'To add fields, create a field group and set its location rule to "Options Page is" this page.', 'next-custom-fields' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=next-fields-group' ) ) . '">' . esc_html__( 'Add Field Group', 'next-custom-fields' ) . '</a></p>';
	}

	/**
	 * save_post handler: verifies the request, then saves.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function on_save_post( $post_id, $post ): void {
		PageRegistry::flush();

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( ! $nonce || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			return;
		}

		$raw   = isset( $_POST['nextcf_options_page'] ) && is_array( $_POST['nextcf_options_page'] ) ? wp_unslash( $_POST['nextcf_options_page'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each key is sanitized by sanitize_input().
		$input = self::sanitize_input( (array) $raw );

		// Only the capabilities offered in the select (or the page's current value) are accepted.
		$stored  = (array) get_post_meta( $post_id, self::META_KEY, true );
		$current = isset( $stored['capability'] ) ? (string) $stored['capability'] : '';
		if ( ! in_array( $input['capability'], PageRegistry::CAPABILITIES, true ) && $input['capability'] !== $current ) {
			$input['capability'] = 'manage_options';
		}

		$this->save_settings( (int) $post_id, $input, (string) $post->post_title );
	}

	/**
	 * Sanitizes the submitted settings, key by key. Unknown keys are dropped.
	 * PageRegistry::normalize() validates the values further (slug format, capability, icon...).
	 *
	 * @param array $raw Unslashed settings from the request.
	 * @return array
	 */
	public static function sanitize_input( array $raw ): array {
		$text = static function ( $key ) use ( $raw ): string {
			return isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
		};

		$position = isset( $raw['position'] ) && is_scalar( $raw['position'] ) ? trim( (string) $raw['position'] ) : '';

		return array(
			'menu_title'  => $text( 'menu_title' ),
			'slug'        => $text( 'slug' ),
			'parent'      => $text( 'parent' ),
			'capability'  => $text( 'capability' ),
			'icon'        => $text( 'icon' ),
			'position'    => is_numeric( $position ) ? (float) $position : null,
			'post_id'     => $text( 'post_id' ),
			'autoload'    => ! empty( $raw['autoload'] ),
			'description' => isset( $raw['description'] ) && is_scalar( $raw['description'] ) ? sanitize_textarea_field( (string) $raw['description'] ) : '',
		);
	}

	/**
	 * Sanitises and stores settings. Requires the plugin's admin capability.
	 *
	 * @param int    $post_id Post ID.
	 * @param array  $input   Submitted settings.
	 * @param string $title   Page title.
	 * @return boolean Whether settings were saved.
	 */
	public function save_settings( int $post_id, array $input, string $title ): bool {
		if ( ! current_user_can( (string) nextcf_get_setting( 'capability' ) ) ) {
			return false;
		}

		$page = PageRegistry::normalize(
			array(
				'page_title'  => $title,
				'menu_title'  => (string) ( $input['menu_title'] ?? '' ),
				'slug'        => (string) ( $input['slug'] ?? '' ),
				'parent'      => (string) ( $input['parent'] ?? '' ),
				'capability'  => (string) ( $input['capability'] ?? '' ),
				'icon'        => (string) ( $input['icon'] ?? '' ),
				'position'    => $input['position'] ?? null,
				'post_id'     => (string) ( $input['post_id'] ?? '' ),
				'autoload'    => ! empty( $input['autoload'] ),
				'description' => (string) ( $input['description'] ?? '' ),
			)
		);

		$page['slug'] = $this->unique_slug( $page['slug'], $post_id );

		update_post_meta(
			$post_id,
			self::META_KEY,
			array(
				'menu_title'  => '' !== trim( (string) ( $input['menu_title'] ?? '' ) ) ? $page['menu_title'] : '',
				'slug'        => $page['slug'],
				'parent'      => $page['parent'],
				'capability'  => $page['capability'],
				'icon'        => $page['icon'],
				'position'    => $page['position'],
				'post_id'     => '' !== trim( (string) ( $input['post_id'] ?? '' ) ) ? $page['post_id'] : '',
				'autoload'    => $page['autoload'],
				'description' => $page['description'],
			)
		);

		PageRegistry::flush();
		return true;
	}

	/**
	 * Makes a slug unique among options pages (other than $post_id).
	 *
	 * @param string $slug    Slug.
	 * @param int    $post_id Post being saved.
	 * @return string
	 */
	private function unique_slug( string $slug, int $post_id ): string {
		PageRegistry::flush();
		$taken = array();
		foreach ( PageRegistry::all() as $existing ) {
			if ( $existing['ui_id'] !== $post_id ) {
				$taken[ $existing['slug'] ] = true;
			}
		}

		$candidate = $slug;
		$i         = 2;
		while ( isset( $taken[ $candidate ] ) ) {
			$candidate = $slug . '-' . $i++;
		}
		return $candidate;
	}

	/**
	 * Clears the registry when an options page post changes status.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function on_change( $post_id ): void {
		if ( get_post_type( $post_id ) === self::POST_TYPE ) {
			PageRegistry::flush();
		}
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ): array {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );
		$columns['nextcf_slug']    = __( 'Menu Slug', 'next-custom-fields' );
		$columns['nextcf_parent']  = __( 'Parent Menu', 'next-custom-fields' );
		$columns['nextcf_storage'] = __( 'Storage ID', 'next-custom-fields' );
		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * List table cell.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function column( $column, $post_id ): void {
		$stored = (array) get_post_meta( $post_id, self::META_KEY, true );
		$page   = PageRegistry::normalize( array_merge( $stored, array( 'page_title' => get_the_title( $post_id ) ) ) );

		if ( 'nextcf_slug' === $column ) {
			echo '<code>' . esc_html( $page['slug'] ) . '</code>';
			$url = 'publish' === get_post_status( $post_id ) && PageRegistry::get( $page['slug'] ) ? menu_page_url( $page['slug'], false ) : '';
			if ( $url ) {
				echo ' &middot; <a href="' . esc_url( $url ) . '">' . esc_html__( 'Open', 'next-custom-fields' ) . '</a>';
			}
		} elseif ( 'nextcf_parent' === $column ) {
			$choices = PageRegistry::parent_choices();
			echo esc_html( $choices[ $page['parent'] ] ?? $page['parent'] );
		} elseif ( 'nextcf_storage' === $column ) {
			echo '<code>' . esc_html( $page['post_id'] ) . '</code>';
		}
	}

	/**
	 * Title placeholder.
	 *
	 * @param string   $text Placeholder.
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public function title_placeholder( $text, $post ): string {
		return self::POST_TYPE === get_post_type( $post ) ? __( 'Page title, e.g. Site Settings', 'next-custom-fields' ) : (string) $text;
	}

	/**
	 * Update messages.
	 *
	 * @param array $messages Messages per post type.
	 * @return array
	 */
	public function messages( $messages ): array {
		$saved                        = __( 'Options page saved.', 'next-custom-fields' );
		$messages[ self::POST_TYPE ] = array_fill( 0, 11, $saved );
		$messages[ self::POST_TYPE ][0] = '';
		return $messages;
	}
}
