<?php
/**
 * Ease-of-use additions on the plugin screens: one-click location presets, the field groups summary strip and data for assets/theme/ux.js.
 *
 * @package NextCF
 */

namespace NextCF\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * UX helpers.
 */
final class UX {

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public static function boot(): void {
		add_filter( 'views_edit-next-fields-group', array( __CLASS__, 'field_groups_summary' ) );
	}

	/**
	 * One-click location presets: label => [param, value].
	 *
	 * @return array<int, array{label: string, param: string, value: string, icon: string}>
	 */
	public static function location_presets(): array {
		$presets = array(
			array(
				'label' => __( 'Posts', 'next-custom-fields' ),
				'param' => 'post_type',
				'value' => 'post',
				'icon'  => 'dashicons-admin-post',
			),
			array(
				'label' => __( 'Pages', 'next-custom-fields' ),
				'param' => 'post_type',
				'value' => 'page',
				'icon'  => 'dashicons-admin-page',
			),
		);

		$post_types = get_post_types(
			array(
				'show_ui'  => true,
				'_builtin' => false,
			),
			'objects'
		);
		foreach ( $post_types as $post_type ) {
			if ( 0 === strpos( $post_type->name, 'next-fields-' ) ) {
				continue;
			}
			$presets[] = array(
				'label' => (string) $post_type->labels->name,
				'param' => 'post_type',
				'value' => (string) $post_type->name,
				'icon'  => is_string( $post_type->menu_icon ) && 0 === strpos( $post_type->menu_icon, 'dashicons-' ) ? $post_type->menu_icon : 'dashicons-admin-generic',
			);
		}

		$presets[] = array(
			'label' => __( 'Users', 'next-custom-fields' ),
			'param' => 'user_form',
			'value' => 'all',
			'icon'  => 'dashicons-admin-users',
		);
		$presets[] = array(
			'label' => __( 'Taxonomy terms', 'next-custom-fields' ),
			'param' => 'taxonomy',
			'value' => 'all',
			'icon'  => 'dashicons-tag',
		);

		if ( class_exists( '\NextCF\Premium\OptionsPages\PageRegistry' ) ) {
			foreach ( \NextCF\Premium\OptionsPages\PageRegistry::all() as $slug => $page ) {
				$presets[] = array(
					/* translators: %s: options page menu title */
					'label' => sprintf( __( 'Options: %s', 'next-custom-fields' ), (string) $page['menu_title'] ),
					'param' => 'options_page',
					'value' => (string) $slug,
					'icon'  => 'dashicons-admin-settings',
				);
			}
		}

		/**
		 * Filters the one-click location presets shown above the location rules.
		 *
		 * @param array $presets List of [label, param, value, icon].
		 */
		return (array) apply_filters( 'nextcf/location_presets', $presets );
	}

	/**
	 * Renders the location preset chips (called from views/next-fields-group/locations.php).
	 *
	 * @return void
	 */
	public static function render_location_presets(): void {
		$presets = self::location_presets();
		if ( ! $presets ) {
			return;
		}
		?>
		<div class="ncf-location-presets" role="group" aria-label="<?php esc_attr_e( 'Quick location', 'next-custom-fields' ); ?>">
			<span class="ncf-location-presets-label"><?php esc_html_e( 'Quick pick:', 'next-custom-fields' ); ?></span>
			<?php foreach ( $presets as $preset ) : ?>
				<button type="button" class="ncf-chip" data-param="<?php echo esc_attr( $preset['param'] ); ?>" data-value="<?php echo esc_attr( $preset['value'] ); ?>">
					<span class="dashicons <?php echo esc_attr( $preset['icon'] ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $preset['label'] ); ?>
				</button>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Summary strip above the field groups list (inside the list's .wrap).
	 *
	 * @param array $views List table views.
	 * @return array
	 */
	public static function field_groups_summary( $views ) {
		if ( ! function_exists( 'nextcf_get_internal_post_type_posts' ) ) {
			return $views;
		}

		$groups = (array) nextcf_get_internal_post_type_posts( 'next-fields-group' );
		if ( ! $groups ) {
			return $views;
		}

		$active = 0;
		$fields = 0;
		$local  = 0;
		foreach ( $groups as $group ) {
			if ( ! empty( $group['active'] ) ) {
				++$active;
			}
			$fields += (int) nextcf_get_field_count( $group );
			if ( ! empty( $group['local'] ) ) {
				++$local;
			}
		}

		$stats = array(
			array( count( $groups ), _n( 'Field group', 'Field groups', count( $groups ), 'next-custom-fields' ) ),
			array( $active, __( 'Active', 'next-custom-fields' ) ),
			array( $fields, _n( 'Field', 'Fields', $fields, 'next-custom-fields' ) ),
			array( $local, __( 'From local JSON / PHP', 'next-custom-fields' ) ),
		);

		echo '<div class="ncf-summary">';
		foreach ( $stats as list( $number, $label ) ) {
			printf(
				'<div class="ncf-stat"><strong>%s</strong><span>%s</span></div>',
				esc_html( number_format_i18n( $number ) ),
				esc_html( $label )
			);
		}
		echo '</div>';

		return $views;
	}

	/**
	 * Data for assets/theme/ux.js.
	 *
	 * @return array
	 */
	public static function script_data(): array {
		return array(
			'templatesUrl'   => admin_url( 'edit.php?post_type=next-fields-group&ncf-templates=1' ),
			'optionsPages'   => (object) OptionsPageCode::pages(),
			'i18n'           => array(
				'code'        => __( 'Code', 'next-custom-fields' ),
				'codeTitle'   => __( 'Use this field in your theme', 'next-custom-fields' ),
				'codePageTitle' => __( 'Use this options page in your theme', 'next-custom-fields' ),
				/* translators: %s: number of hidden items */
				'hiddenCount'   => __( '%s hidden', 'next-custom-fields' ),
				'nothingHidden' => __( 'Nothing hidden', 'next-custom-fields' ),
				'copy'        => __( 'Copy', 'next-custom-fields' ),
				'copied'      => __( 'Copied!', 'next-custom-fields' ),
				'close'       => __( 'Close', 'next-custom-fields' ),
				'noName'      => __( 'Give the field a name first.', 'next-custom-fields' ),
				'subField'    => __( 'Inside its parent loop:', 'next-custom-fields' ),
				/* translators: 1: options page title, 2: storage ID */
				'optionsHint' => __( 'This field group is on the options page "%1$s", so the values are read with its storage ID "%2$s".', 'next-custom-fields' ),
				/* translators: %s: storage ID */
				'optionsPage' => __( 'Every field of this options page, read with its storage ID "%s".', 'next-custom-fields' ),
				'optionsNone' => __( 'No field groups are shown on this page yet. Add a field group with the location rule "Options Page is" this page; until then, read a value like this:', 'next-custom-fields' ),
				'pageTitle'   => __( 'Options page', 'next-custom-fields' ),
				'groupTitle'  => __( 'Field group:', 'next-custom-fields' ),
			),
		);
	}
}
