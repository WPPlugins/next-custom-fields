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
<?php wp_print_inline_script_tag( "document.body.classList.add('next-custom-fields-no-post-types');" ); ?>
<div class="next-custom-fields-no-post-types-wrapper">
	<div class="next-custom-fields-no-post-types-inner">
		<img src="<?php echo esc_url( nextcf_get_url( 'assets/images/empty-post-types.svg' ) ); ?>" />
		<h2><?php esc_html_e( 'Add Your First Post Type', 'next-custom-fields' ); ?></h2>
		<p><?php esc_html_e( 'Expand the functionality of WordPress beyond standard posts and pages with custom post types.', 'next-custom-fields' ); ?></p>
		<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=next-fields-cpt' ) ); ?>" class="next-custom-fields-btn"><i class="next-custom-fields-icon next-custom-fields-icon-plus"></i> <?php esc_html_e( 'Add Post Type', 'next-custom-fields' ); ?></a>
		<?php $nextcf_getting_started_url = nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/getting-started-with-next-custom-fields/', 'docs', 'no-post-types' ); ?>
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
