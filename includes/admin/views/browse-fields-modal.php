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

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included template file.

$browse_fields_tabs = array( 'popular' => __( 'Popular', 'next-custom-fields' ) );
$browse_fields_tabs = $browse_fields_tabs + nextcf_get_field_categories_i18n();
?>
<div class="next-custom-fields-browse-fields-modal-wrap">
	<div class="next-custom-fields-modal next-custom-fields-browse-fields-modal">
		<div class="next-custom-fields-field-picker">
			<div class="next-custom-fields-modal-title">
				<h1><?php esc_html_e( 'Select Field Type', 'next-custom-fields' ); ?></h1>
				<span class="next-custom-fields-search-field-types-wrap">
					<input class="next-custom-fields-search-field-types" type="search" placeholder="<?php esc_attr_e( 'Search fields...', 'next-custom-fields' ); ?>" />
				</span>
			</div>
			<div class="next-custom-fields-modal-content">
				<?php
				foreach ( $browse_fields_tabs as $name => $label ) {
					nextcf_render_field_wrap(
						array(
							'type'  => 'tab',
							'label' => $label,
							'key'   => 'nextcf_browse_fields_tabs',
						)
					);

					printf(
						'<div class="next-custom-fields-field-types-tab" data-category="%s"></div>',
						esc_attr( $name )
					);
				}
				?>
				<div class="next-custom-fields-field-type-search-results"></div>
				<div class="next-custom-fields-field-type-search-no-results">
					<img src="<?php echo esc_url( nextcf_get_url( 'assets/images/face-sad.svg' ) ); ?>" />
					<p class="next-custom-fields-no-results-text">
						<?php
						printf(
							/* translators: %s: The invalid search term */
							wp_kses( __( "No search results for '%s'", 'next-custom-fields' ), 'nextcf' ),
							'<span class="next-custom-fields-invalid-search-term"></span>'
						);
						?>
					</p>
					<p>
						<?php
						$browse_popular_link = '<a href="#" class="next-custom-fields-browse-popular-fields">' . esc_html( __( 'Popular fields', 'next-custom-fields' ) ) . '</a>';
						echo wp_kses(
							sprintf(
								/* translators: %s: A link to the popular fields used in Next Fields */
								__( 'Try a different search term or browse %s', 'next-custom-fields' ),
								$browse_popular_link
							),
							'nextcf'
						);
						?>
					</p>
				</div>
			</div>
			<div class="next-custom-fields-modal-toolbar next-custom-fields-field-picker-toolbar">
				<div class="next-custom-fields-field-picker-label">
					<input class="next-custom-fields-insert-field-label" type="text" placeholder="<?php esc_attr_e( 'Field Label', 'next-custom-fields' ); ?>" />
				</div>
				<div class="next-custom-fields-field-picker-actions">
					<button class="button next-custom-fields-cancel next-custom-fields-modal-close"><?php esc_html_e( 'Cancel', 'next-custom-fields' ); ?></button>
					<button class="next-custom-fields-btn next-custom-fields-select-field"><?php esc_html_e( 'Select Field', 'next-custom-fields' ); ?></button>
				</div>
			</div>
		</div>
		<div class="next-custom-fields-field-type-preview">
			<div class="field-type-info">
				<h2 class="field-type-name"></h2>
				<p class="field-type-desc"></p>
				<div class="field-type-preview-container">
					<img class="field-type-image" />
				</div>
			</div>
			<ul class="next-custom-fields-hl field-type-links">
				<li>
					<a class="field-type-tutorial" href="#" target="_blank">
						<i class="next-custom-fields-icon next-custom-fields-icon-play"></i>
						<?php esc_html_e( 'Tutorial', 'next-custom-fields' ); ?>
					</a>
				</li>
				<li>
					<a class="field-type-doc" href="#" target="_blank">
						<i class="next-custom-fields-icon next-custom-fields-icon-document"></i>
						<?php esc_html_e( 'Documentation', 'next-custom-fields' ); ?>
					</a>
				</li>
			</ul>
		</div>
	</div>
	<div class="next-custom-fields-modal-backdrop next-custom-fields-modal-close"></div>
</div>
