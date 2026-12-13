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

global $post_type, $post_type_object, $nextcf_page_title;
$post_new_file = sprintf(
	'post-new.php?post_type=%s',
	is_string( $post_type ) ? $post_type : 'next-fields-group'
);


$page_title = false;
if ( isset( $nextcf_page_title ) ) {
	$page_title = $nextcf_page_title;
} elseif ( is_object( $post_type_object ) ) {
	$page_title = $post_type_object->labels->name;
}
if ( $page_title ) {
	?>
<div class="next-custom-fields-headerbar">

	<h1 class="next-custom-fields-page-title">
	<?php
	echo esc_html( $page_title );
	?>
	</h1>
	<?php
	if ( ! empty( $post_type_object ) && current_user_can( $post_type_object->cap->create_posts ) ) {
		$class = 'next-custom-fields-btn next-custom-fields-btn-sm';

		printf(
			'<a href="%1$s" class="%2$s"><i class="next-custom-fields-icon next-custom-fields-icon-plus"></i>%3$s</a>',
			esc_url( admin_url( $post_new_file ) ),
			esc_attr( $class ),
			esc_html( $post_type_object->labels->add_new )
		);

		// Field groups can also start from a template.
		if ( 'next-fields-group' === $post_type ) {
			printf(
				'<a href="%1$s" class="next-custom-fields-btn next-custom-fields-btn-sm next-custom-fields-btn-secondary" data-ncf-open-templates><span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>&nbsp;%2$s</a>',
				esc_url( admin_url( 'edit.php?post_type=next-fields-group&ncf-templates=1' ) ),
				esc_html__( 'Start from a template', 'next-custom-fields' )
			);
		}
	}
	?>

</div>
<?php } ?>
