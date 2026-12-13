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

//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template include file
$field_groups     = nextcf_get_field_groups();
$num_field_groups = 0;
if ( is_array( $field_groups ) ) {
	$num_field_groups = count( $field_groups );
}
$is_subfield   = ! empty( $is_subfield );
$wrapper_class = '';
if ( $is_subfield ) {
	$wrapper_class = ' next-custom-fields-is-subfields';
	if ( ! $fields ) {
		$wrapper_class .= ' -empty';
	}
} elseif ( ! $fields && ! $parent ) {
	/**
	 * Filter for determining if a new field group should render with a text field automatically
	 *
	 * @since   6.2
	 *
	 * @param bool $bool If an empty field group should render with a new field auto appended.
	 */
	if ( apply_filters( 'nextcf/field_group/auto_add_first_field', true ) ) {
		$wrapper_class = ' next-custom-fields-auto-add-field';
	} else {
		$wrapper_class = ' -empty';
	}
}
?>
<?php if ( $parent || $is_subfield ) { ?>
<div class="next-custom-fields-sub-field-list-header">
	<h3 class="next-custom-fields-sub-field-list-title"><?php esc_html_e( 'Fields', 'next-custom-fields' ); ?></h3>
	<a href="#" class="next-custom-fields-btn next-custom-fields-btn-secondary add-field"><i class="next-custom-fields-icon next-custom-fields-icon-plus"></i><?php esc_html_e( 'Add Field', 'next-custom-fields' ); ?></a>
</div>
<?php } ?>
<div class="next-custom-fields-field-list-wrap<?php echo esc_attr( $wrapper_class ); ?>">

	<ul class="next-custom-fields-hl next-custom-fields-thead">
		<li class="li-field-order">
			<?php
			/* translators: A symbol (or text, if not available in your locale) meaning "Order Number", in terms of positional placement. */
			esc_html_e( '#', 'next-custom-fields' );
			?>
			<span class="next-custom-fields-hidden">
				<?php
				/* translators: Hidden accessibility text for the positional order number of the field. */
				esc_html_e( 'Order', 'next-custom-fields' );
				?>
			</span>
		</li>
		<li class="li-field-label"><?php esc_html_e( 'Label', 'next-custom-fields' ); ?></li>
		<li class="li-field-name"><?php esc_html_e( 'Name', 'next-custom-fields' ); ?></li>
		<li class="li-field-key"><?php esc_html_e( 'Key', 'next-custom-fields' ); ?></li>
		<li class="li-field-type"><?php esc_html_e( 'Type', 'next-custom-fields' ); ?></li>
	</ul>

	<div class="next-custom-fields-field-list<?php echo esc_attr( $wrapper_class ); ?>">

		<div class="no-fields-message">
			<div class="no-fields-message-inner">
				<img src="<?php echo esc_url( nextcf_get_url( 'assets/images/empty-group.svg' ) ); ?>" />
				<h2><?php esc_html_e( 'Add Your First Field', 'next-custom-fields' ); ?></h2>
				<p><?php esc_html_e( 'Get started creating new custom fields for your posts, pages, custom post types and other WordPress content.', 'next-custom-fields' ); ?></p>
				<a href="#" class="next-custom-fields-btn next-custom-fields-btn-primary add-field add-first-field
"><i class="next-custom-fields-icon next-custom-fields-icon-plus"></i> <?php esc_html_e( 'Add Field', 'next-custom-fields' ); ?></a>
				<p class="next-custom-fields-small">
				<?php
					echo wp_kses(
						nextcf_unlink(
							sprintf(
								/* translators: %s url to field types list */
								__( 'Choose from over 30 field types. <a href="%s" target="_blank">Learn more</a>.', 'next-custom-fields' ),
								nextcf_add_url_utm_tags( 'https://www.advancedcustomfields.com/resources/', 'docs', 'empty-field-group', 'field-types' )
							)
						),
						'nextcf'
					);
					?>
				</p>
			</div>
		</div>

		<?php
		if ( $fields ) :
			foreach ( $fields as $i => $field ) :
				nextcf_get_view(
					'next-fields-group/field',
					array(
						'field'            => $field,
						'i'                => $i,
						'num_field_groups' => $num_field_groups,
					)
				);
			endforeach;
		endif;
		?>

	</div>

	<ul class="next-custom-fields-hl next-custom-fields-tfoot">
		<li class="next-custom-fields-fr">
			<a href="#" class="next-custom-fields-btn next-custom-fields-btn-sm add-field"><i class="next-custom-fields-icon next-custom-fields-icon-plus"></i><?php esc_html_e( 'Add Field', 'next-custom-fields' ); ?></a>
		</li>
	</ul>

<?php
if ( ! $parent ) :

	// get clone
	$clone = nextcf_get_valid_field(
		array(
			'ID'    => 'nextcfcloneindex',
			'key'   => 'nextcfcloneindex',
			'label' => __( 'New Field', 'next-custom-fields' ),
			'name'  => 'new_field',
			'type'  => 'text',
		)
	);

	?>
	<script type="text/html" id="tmpl-next-custom-fields-field">
	<?php
	nextcf_get_view(
		'next-fields-group/field',
		array(
			'field'            => $clone,
			'i'                => 0,
			'num_field_groups' => $num_field_groups,
		)
	);
	?>
	</script>
	<script type="text/html" id="tmpl-next-custom-fields-browse-fields-modal">
		<?php nextcf_get_view( 'browse-fields-modal' ); ?>
	</script>
<?php endif; ?>

</div>
