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
<div id="next-custom-fields-upgrade-wrap" class="wrap">
	
	<h1><?php esc_html_e( 'Upgrade Database', 'next-custom-fields' ); ?></h1>
	
<?php if ( nextcf_has_upgrade() ) : ?>

	<p><?php esc_html_e( 'Reading upgrade tasks...', 'next-custom-fields' ); ?></p>
	<?php /* translators: %s the new Next Fields version */ ?>
	<p class="step-1" style="display: none;"><i class="next-custom-fields-loading"></i> <?php echo esc_html( sprintf( __( 'Upgrading data to version %s', 'next-custom-fields' ), NEXTCF_VERSION ) ); ?></p>
	<p class="step-2" style="display: none;"></p>
	<?php /* translators: %s the url to the field group page. */ ?>
	<p class="step-3" style="display: none;"><?php echo wp_kses( sprintf( __( 'Database upgrade complete. <a href="%s">See what\'s new</a>', 'next-custom-fields' ), esc_url( admin_url( 'edit.php?post_type=next-fields-group' ) ) ), 'nextcf' ); ?></p>
	
	<?php ob_start(); ?>
	(function($) {
		
		var upgrader = new nextcf.Model({
			initialize: function(){
				
				// allow user to read message for 1 second
				this.setTimeout( this.upgrade, 1000 );
			},
			upgrade: function(){
				
				// show step 1
				$('.step-1').show();
				
				// vars
				var response = '';
				var success = false;
				
				// send ajax request to upgrade DB
				$.ajax({
					url: nextcf.get('ajaxurl'),
					dataType: 'json',
					type: 'post',
					data: nextcf.prepareForAjax({
						action: 'nextcf/ajax/upgrade'
					}),
					success: function( json ){
						success = true;
					},
					error: function( jqXHR, textStatus, errorThrown ){
						response = '<?php esc_attr_e( 'Upgrade failed.', 'next-custom-fields' ); ?>';
						if( error = nextcf.getXhrError(jqXHR) ) {
							response += ' <code>' + error +  '</code>';
						}
					},
					complete: this.proxy(function(){
						
						// remove spinner
						$('.next-custom-fields-loading').hide();
						
						// display response
						if( response ) {
							$('.step-2').show().html( response );
						}
						
						// display success
						if( success ) {
							$('.step-3').show();
						}
					})
				});
			}
		});
				
	})(jQuery);	
	<?php wp_print_inline_script_tag( ob_get_clean() ); ?>

<?php else : ?>

	<p><?php esc_html_e( 'No updates available.', 'next-custom-fields' ); ?></p>
	
<?php endif; ?>
</div>
