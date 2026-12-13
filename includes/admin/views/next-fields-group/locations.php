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

// global
global $nextcf_field_group;
$field_group = &$nextcf_field_group;
?>
<div class="next-custom-fields-field">
	<div class="next-custom-fields-label">
		<label><?php esc_html_e( 'Rules', 'next-custom-fields' ); ?></label>
		<i tabindex="0" class="next-custom-fields-icon next-custom-fields-icon-help next-custom-fields-js-tooltip" title="<?php esc_attr_e( 'Choose the edit screens where these fields appear.', 'next-custom-fields' ); ?>">?</i>
	</div>
	<div class="next-custom-fields-input">
		<?php \NextCF\Theme\UX::render_location_presets(); ?>
		<div class="rule-groups">

			<?php
			foreach ( $field_group['location'] as $i => $group ) :

				// bail early if no group
				if ( empty( $group ) ) {
					return;
				}


				// view
				nextcf_get_view(
					'next-fields-group/location-group',
					array(
						'group'    => $group,
						'group_id' => "group_{$i}",
					)
				);
			endforeach;
			?>

			<h4><?php esc_html_e( 'or', 'next-custom-fields' ); ?></h4>

			<a href="#" class="button add-location-group"><?php esc_html_e( 'Add rule group', 'next-custom-fields' ); ?></a>

		</div>
	</div>
</div>
<?php ob_start(); ?>
if( typeof nextcf !== 'undefined' ) {

	nextcf.newPostbox({
		'id': 'next-custom-fields-field-group-locations',
		'label': 'left'
	});

}
<?php wp_print_inline_script_tag( ob_get_clean() ); ?>
