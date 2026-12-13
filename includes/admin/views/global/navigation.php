<?php
/**
 * @package NextCF
 * @author  WP Engine
 *
 * Copyright (c) 2025 WP Engine (Advanced Custom Fields).
 * Modified by Next (Next Custom Fields).
 * Licensed under the GNU General Public License v2 or later.
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included template file.
/**
 * The template for displaying admin navigation.
 *
 * @date    27/3/20
 * @since   5.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $submenu, $submenu_file, $plugin_page, $nextcf_page_title;

// Setup default vars and generate array of navigation items.
$parent_slug         = 'edit.php?post_type=next-fields-group';
$core_tabs           = array();
$nextcf_more_items      = array();
$more_items          = array();

// Hardcoded since future Next Fields post types will likely live in the "More" menu.
$core_tabs_classes      = array( 'next-fields-group', 'next-fields-cpt', 'next-fields-taxonomy', 'next-fields-opt-page' );
$nextcf_more_items_classes = array( 'next-fields-ui-page', 'next-custom-fields-tools', 'next-custom-fields-settings-updates' );

if ( isset( $submenu[ $parent_slug ] ) ) {
	foreach ( $submenu[ $parent_slug ] as $i => $sub_item ) {

		// Check user can access page.
		if ( ! current_user_can( $sub_item[1] ) ) {
			continue;
		}

		// Define tab.
		$menu_item = array(
			'text' => $sub_item[0],
			'url'  => $sub_item[2],
		);

		// Convert submenu slug "test" to "$parent_slug&page=test".
		if ( ! strpos( $sub_item[2], '.php' ) ) {
			$menu_item['url']   = add_query_arg( array( 'page' => $sub_item[2] ), $parent_slug );
			$menu_item['class'] = $sub_item[2];
		} else {
			// Build class from URL.
			$menu_item['class'] = str_replace( 'edit.php?post_type=', '', $sub_item[2] );
		}

		// Detect active state.
		if ( $submenu_file === $sub_item[2] || $plugin_page === $sub_item[2] ) {
			$menu_item['is_active'] = true;
		}

		// Handle "Add New" versions of edit page.
		if ( str_replace( 'edit', 'post-new', $sub_item[2] ) === $submenu_file ) {
			$menu_item['is_active'] = true;
		}

		// Organize the menu items.
		if ( in_array( $menu_item['class'], $core_tabs_classes, true ) ) {
			// Main Next Fields tabs.
			$core_tabs[] = $menu_item;

			// Add post types & taxonomies to the more menu as well so we can show them there on smaller screens.
			if ( in_array( $menu_item['class'], array( 'next-fields-cpt', 'next-fields-taxonomy', 'next-fields-opt-page' ), true ) ) {
				$nextcf_more_items[] = $menu_item;
			}
		} elseif ( in_array( $menu_item['class'], $nextcf_more_items_classes, true ) ) {
			// Next Fields tabs moved to the "More" menu.
			$nextcf_more_items[] = $menu_item;
		} else {
			// Third party tabs placed into the "More" menu.
			if ( 'nextcf_options_preview' === $menu_item['class'] ) {
				continue;
			}

			$more_items[] = $menu_item;
		}
	}
}

// On a plugin post type screen, the tab of that post type is the active one.
$nextcf_screen = get_current_screen();
if ( $nextcf_screen && ! empty( $nextcf_screen->post_type ) && in_array( $nextcf_screen->post_type, wp_list_pluck( $core_tabs, 'class' ), true ) ) {
	foreach ( $core_tabs as $nextcf_i => $nextcf_tab ) {
		$core_tabs[ $nextcf_i ]['is_active'] = $nextcf_tab['class'] === $nextcf_screen->post_type;
	}
}

/**
 * Filters the admin navigation more items.
 *
 * @since   5.9.0
 *
 * @param   array $more_items The array of navigation tabs.
 */
$more_items = apply_filters( 'nextcf/admin/toolbar', $more_items );

// Bail early if set to false.
if ( $core_tabs === false ) {
	return;
}


/**
 * Helper function for looping over the provided menu items
 * and echoing out the necessary markup.
 *
 * @since 6.2
 *
 * @param array  $menu_items An array of menu items to print.
 * @param string $section    The section being printed.
 * @return void
 */
function nextcf_print_menu_section( $menu_items, $section = '' ) {
	// Bail if no menu items.
	if ( ! is_array( $menu_items ) || empty( $menu_items ) ) {
		return;
	}

	$section_html = '';

	foreach ( $menu_items as $menu_item ) {
		$class      = ! empty( $menu_item['class'] ) ? $menu_item['class'] : $menu_item['text'];
		$target     = ! empty( $menu_item['target'] ) ? ' target="' . esc_attr( $menu_item['target'] ) . '"' : '';
		$aria_label = ! empty( $menu_item['aria-label'] ) ? ' aria-label="' . esc_attr( $menu_item['aria-label'] ) . '"' : '';
		$li_class   = ! empty( $menu_item['li_class'] ) ? esc_attr( $menu_item['li_class'] ) : '';

		$html = sprintf(
			'<a class="next-custom-fields-tab%s %s" href="%s"%s%s><i class="next-custom-fields-icon"></i>%s</a>',
			! empty( $menu_item['is_active'] ) ? ' is-active' : '',
			'next-custom-fields-header-tab-' . esc_attr( nextcf_slugify( $class ) ),
			esc_url( $menu_item['url'] ),
			$target,
			$aria_label,
			wp_kses( $menu_item['text'], 'nextcf' )
		);

		if ( 'core' !== $section ) {
			if ( $li_class === '' ) {
				$html = '<li>' . $html . '</li>';
			} else {
				$html = sprintf( '<li class="%s">', $li_class ) . $html . '</li>';
			}
		}

		$section_html .= $html;
	}

	echo wp_kses( $section_html, 'nextcf' );
}
?>
<div class="next-custom-fields-admin-toolbar">
	<div class="next-custom-fields-admin-toolbar-inner">
		<div class="next-custom-fields-nav-wrap">
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=next-fields-group' ) ); ?>" class="next-custom-fields-logo" aria-label="<?php echo esc_attr( nextcf_branding_name() ); ?>">
				<img src="<?php echo esc_url( nextcf_get_url( 'assets/images/next-custom-fields-logo.svg' ) ); ?>" alt="<?php echo esc_attr( nextcf_branding_name() ); ?>">
			</a>

			<h2><?php echo esc_html( nextcf_get_setting( 'name' ) ); ?></h2>
			<?php nextcf_print_menu_section( $core_tabs, 'core' ); ?>
			<?php if ( $nextcf_more_items || $more_items ) { ?>
				<div class="next-custom-fields-more next-custom-fields-header-tab-next-custom-fields-more" tabindex="0">
					<span class="next-custom-fields-tab next-custom-fields-more-tab"><i class="next-custom-fields-icon next-custom-fields-icon-more"></i><?php esc_html_e( 'More', 'next-custom-fields' ); ?> <i class="next-custom-fields-icon next-custom-fields-icon-dropdown"></i></span>
					<ul>
						<?php
						if ( $nextcf_more_items ) {
							if ( $more_items ) {
								echo '<li class="next-custom-fields-more-section-header"><span class="next-custom-fields-tab next-custom-fields-tab-header">' . esc_html( nextcf_branding_short_name() ) . '</span></li>';
							}
							nextcf_print_menu_section( $nextcf_more_items, 'nextcf' );
						}
						if ( $more_items ) {
							echo '<li class="next-custom-fields-more-section-header"><span class="next-custom-fields-tab next-custom-fields-tab-header">' . esc_html__( 'Other', 'next-custom-fields' ) . ' </span></li>';
							nextcf_print_menu_section( $more_items );
						}
						?>
					</ul>
				</div>
			<?php } ?>
		</div>
		<?php
		// "+ New" menu: everything that can be created, in one place.
		$nextcf_new_items = array();
		if ( current_user_can( nextcf_get_setting( 'capability' ) ) ) {
			$nextcf_new_items[] = array(
				'url'   => admin_url( 'post-new.php?post_type=next-fields-group' ),
				'label' => __( 'Field group', 'next-custom-fields' ),
				'desc'  => __( 'Start with an empty group', 'next-custom-fields' ),
			);
			$nextcf_new_items[] = array(
				'url'       => admin_url( 'edit.php?post_type=next-fields-group&ncf-templates=1' ),
				'label'     => __( 'From a template', 'next-custom-fields' ),
				'desc'      => __( 'Team, FAQ, Hero, Product, SEO…', 'next-custom-fields' ),
				'templates' => true,
			);
			if ( post_type_exists( 'next-fields-cpt' ) ) {
				$nextcf_new_items[] = array(
					'url'   => admin_url( 'post-new.php?post_type=next-fields-cpt' ),
					'label' => __( 'Post type', 'next-custom-fields' ),
					'desc'  => __( 'Register a custom post type', 'next-custom-fields' ),
				);
			}
			if ( post_type_exists( 'next-fields-taxonomy' ) ) {
				$nextcf_new_items[] = array(
					'url'   => admin_url( 'post-new.php?post_type=next-fields-taxonomy' ),
					'label' => __( 'Taxonomy', 'next-custom-fields' ),
					'desc'  => __( 'Register a custom taxonomy', 'next-custom-fields' ),
				);
			}
			if ( post_type_exists( 'next-fields-opt-page' ) ) {
				$nextcf_new_items[] = array(
					'url'   => admin_url( 'post-new.php?post_type=next-fields-opt-page' ),
					'label' => __( 'Options page', 'next-custom-fields' ),
					'desc'  => __( 'A settings screen for site-wide values', 'next-custom-fields' ),
				);
			}
		}
		?>
		<?php if ( $nextcf_new_items ) : ?>
			<details class="ncf-new-menu">
				<summary class="next-custom-fields-btn next-custom-fields-btn-sm">
					<i class="next-custom-fields-icon next-custom-fields-icon-plus"></i><span class="ncf-new-label"><?php esc_html_e( 'New', 'next-custom-fields' ); ?></span>
				</summary>
				<div class="ncf-new-menu-items">
					<?php foreach ( $nextcf_new_items as $nextcf_new_item ) : ?>
						<a href="<?php echo esc_url( $nextcf_new_item['url'] ); ?>"<?php echo ! empty( $nextcf_new_item['templates'] ) ? ' data-ncf-open-templates' : ''; ?>>
							<?php echo esc_html( $nextcf_new_item['label'] ); ?>
							<small><?php echo esc_html( $nextcf_new_item['desc'] ); ?></small>
						</a>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endif; ?>
	</div>
</div>

<?php

global $plugin_page;
$screen = get_current_screen();

// Edit screens of the plugin's post types (and options page definitions) print their own header.
if ( ! in_array( $screen->id, array_merge( nextcf_get_internal_post_types(), array( 'next-fields-opt-page' ) ), true ) ) {
	if ( $plugin_page == 'next-custom-fields-tools' ) {
		$nextcf_page_title = __( 'Tools', 'next-custom-fields' );
	} elseif ( $plugin_page == 'next-custom-fields-settings-updates' ) {
		$nextcf_page_title = __( 'Updates', 'next-custom-fields' );
	}
	nextcf_get_view( 'global/header' );
}
?>
