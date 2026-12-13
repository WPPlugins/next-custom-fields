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

$nextcf_plugin_name      = esc_html( nextcf_branding_short_name() );
$nextcf_plugin_name      = '<strong>' . $nextcf_plugin_name . ' &mdash;</strong>';
$nextcf_learn_how_to_fix = '<a href="' . nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/escaping-the-field/', 'docs', '6-2-5-security-changes' ) . '" target="_blank">' . __( 'Learn&nbsp;more', 'next-custom-fields' ) . '</a>';
$nextcf_class            = 'notice-error';
$nextcf_user_can_nextcf     = false;

if ( current_user_can( nextcf_get_setting( 'capability' ) ) ) {
	$nextcf_user_can_nextcf = true;
	$nextcf_dismiss_url  = add_query_arg( array( 'next-custom-fields-dismiss-esc-html-notice' => wp_create_nonce( 'nextcf/dismiss_escaped_html_notice' ) ) );

	// "Show/Hide Details" is a button for accessibility purposes, because it isn't a link. But since the design shows a link, we need to make it look like a link.
	$nextcf_style_button_as_link = trim(
		'display: inline;
		padding: 0;
		background: none;
		border: none;
		color: #0073aa;
		text-decoration: underline;
		cursor: pointer;'
	);

	$nextcf_show_details  = '<button style="' . esc_attr( $nextcf_style_button_as_link ) . '" class="next-custom-fields-show-more-details">' . __( 'Show&nbsp;details', 'next-custom-fields' ) . '</button>';
	$nextcf_show_details .= ' | <a class="next-custom-fields-dismiss-permanently-button" href="' . esc_url( $nextcf_dismiss_url ) . '">' . __( 'Dismiss permanently', 'next-custom-fields' ) . '</a>';
} else {
	$nextcf_show_details = __( 'Please contact your site administrator or developer for more details.', 'next-custom-fields' );
}

$nextcf_error_msg = nextcf_unlink( sprintf(
	/* translators: %1$s - name of the Next Fields plugin. %2$s - Link to documentation. */
	__( '%1$s Next Fields now automatically escapes unsafe HTML when rendered by <code>the_field</code> or the Next Fields shortcode. We\'ve detected the output of some of your fields has been modified by this change, but this may not be a breaking change. %2$s.', 'next-custom-fields' ),
	$nextcf_plugin_name,
	$nextcf_learn_how_to_fix
) );


?>
<div class="next-custom-fields-admin-notice notice next-custom-fields-escaped-html-notice <?php echo esc_attr( $nextcf_class ); ?>">
	<p style="margin-bottom: 0.5em; padding-bottom: 2px;"><?php echo wp_kses( $nextcf_error_msg, 'nextcf' ); ?></p>
	<p style="margin: 0.5em 0; padding: 2px;"><?php echo wp_kses( $nextcf_show_details, 'nextcf' ); ?></p>
	<?php if ( $nextcf_user_can_nextcf && ! empty( $nextcf_escaped ) ) : ?>
	<div class="next-custom-fields-error-details" style="display: none; list-style: disc; margin-left: 14px;">
		<ul class="next-custom-fields-error-details" style="display: none; list-style: disc; margin-left: 14px;">
			<?php
			foreach ( $nextcf_escaped as $nextcf_field_key => $nextcf_data ) {
				$nextcf_error = sprintf(
					/* translators: %1$s - The selector used  %2$s The field name  3%$s The parent function name */
					__( '%1$s (%2$s) - rendered via %3$s', 'next-custom-fields' ),
					$nextcf_data['selector'],
					$nextcf_data['field'],
					$nextcf_data['function']
				);

				echo '<li>' . esc_html( $nextcf_error ) . '</li>';
			}
			?>
		</ul>
		<p style="margin: 0.5em 0; padding: 2px;">
		<?php
			$nextcf_clear_logs_url = add_query_arg( array( 'next-custom-fields-clear-esc-html-log' => wp_create_nonce( 'nextcf/clear_escaped_html_log' ) ) );
			// translators: %s - The clear log button opening HTML tag. %s - The closing HTML tag.
			echo wp_kses( '<i>' . sprintf( __( 'This data is logged as we detect values that have been changed during output. %1$sClear log and dismiss%2$s after escaping the values in your code. The notice will reappear if we detect changed values again.', 'next-custom-fields' ), '<a class="next-custom-fields-clear-log-button" href="' . esc_url( $nextcf_clear_logs_url ) . '">', '</a>' ) . '</i>', 'nextcf' );
		?>
		</p>
	</div>
	<?php endif; ?>
</div>
