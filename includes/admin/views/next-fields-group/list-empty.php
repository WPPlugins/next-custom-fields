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
?>
<?php wp_print_inline_script_tag( "document.body.classList.add('next-custom-fields-no-field-groups');" ); ?>
<div class="next-custom-fields-no-field-groups-wrapper">
	<div class="next-custom-fields-no-field-groups-inner">
		<img src="<?php echo esc_url( nextcf_get_url( 'assets/images/empty-group.svg' ) ); ?>" alt="" />
		<h2><?php esc_html_e( 'Create your first field group', 'next-custom-fields' ); ?></h2>
		<p><?php esc_html_e( 'Use field groups to bundle fields (text, images, repeaters…) and attach them to edit screens such as posts, pages or users. Start from a ready-made template or build your own.', 'next-custom-fields' ); ?></p>
		<div class="ncf-empty-actions">
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=next-fields-group&ncf-templates=1' ) ); ?>" class="next-custom-fields-btn" data-ncf-open-templates><span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>&nbsp;<?php esc_html_e( 'Start from a template', 'next-custom-fields' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=next-fields-group' ) ); ?>" class="next-custom-fields-btn next-custom-fields-btn-secondary"><i class="next-custom-fields-icon next-custom-fields-icon-plus"></i> <?php esc_html_e( 'Blank field group', 'next-custom-fields' ); ?></a>
		</div>
		<?php
		// Only shown when documentation links are mapped with the `nextcf/external_url` filter.
		$nextcf_getting_started_url = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/getting-started-with-next-custom-fields/', 'docs', 'no-field-groups' );
		?>
		<?php if ( '' !== $nextcf_getting_started_url ) : ?>
		<p class="next-custom-fields-small">
			<?php
			echo wp_kses(
				sprintf(
				/* translators: %s url to getting started guide */
					__( 'New to Next Fields? Take a look at our <a href="%s" target="_blank">getting started guide</a>.', 'next-custom-fields' ),
					$nextcf_getting_started_url
				),
				'nextcf'
			);
			?>
		</p>
		<?php endif; ?>
	</div>
</div>
