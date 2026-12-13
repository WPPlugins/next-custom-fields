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

$plugins = array();

?>
<div id="next-custom-fields-upgrade-notice" class="notice notice-warning">
	<div class="notice-container">
		<div class="col-content">
			<img src="<?php echo esc_url( nextcf_get_url( 'assets/images/next-custom-fields-logo.svg' ) ); ?>" alt="" />
			<h2><?php esc_html_e( 'Database Upgrade Required', 'next-custom-fields' ); ?></h2>
			<?php // translators: %1 plugin name, %2 version number ?>
			<p><?php echo wp_kses( sprintf( __( 'Thank you for updating to %1$s v%2$s!', 'next-custom-fields' ), nextcf_get_setting( 'name' ), defined( 'NEXTCF_PLUGIN_VERSION' ) ? NEXTCF_PLUGIN_VERSION : nextcf_get_setting( 'version' ) ), 'nextcf' ); ?><br />
			<?php esc_html_e( 'This version contains improvements to your database and requires an upgrade.', 'next-custom-fields' ); ?></p>
			<?php if ( ! empty( $plugins ) ) : ?>
				<?php // translators: %s a list of plugin ?>
				<p><?php echo wp_kses( sprintf( __( 'Please also check all premium add-ons (%s) are updated to the latest version.', 'next-custom-fields' ), implode( ', ', $plugins ) ), 'nextcf' ); ?></p>
			<?php endif; ?>
		</div>
		<div class="col-actions">
			<a id="next-custom-fields-upgrade-button" href="<?php echo esc_url( $button_url ); ?>" class="button-primary"><?php echo esc_html( $button_text ); ?></a>
		</div>
		
	</div>
</div>
<?php if ( $confirm ) : ?>
<?php ob_start(); ?>
(function($) {
	
	$("#next-custom-fields-upgrade-button").on("click", function(){
		return confirm("<?php esc_attr_e( 'It is strongly recommended that you backup your database before proceeding. Are you sure you wish to run the updater now?', 'next-custom-fields' ); ?>");
	});
		
})(jQuery);	
<?php wp_print_inline_script_tag( ob_get_clean() ); ?>
<?php endif; ?>
