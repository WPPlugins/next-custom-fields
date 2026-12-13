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

global $title, $post_new_file, $post_type_object, $post;
$nextcf_title_placeholder = apply_filters( 'enter_title_here', __( 'Add title', 'next-custom-fields' ), $post ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
$nextcf_title             = $post->post_title;
$nextcf_post_type         = is_object( $post_type_object ) ? $post_type_object->name : '';
$nextcf_publish_btn_name  = 'save';
$nextcf_duplicated_from   = '';

if ( 'publish' !== $post->post_status ) {
	$nextcf_publish_btn_name = 'publish';
}

if ( 'next-fields-group' === $nextcf_post_type ) {
	$nextcf_use_post_type    = nextcf_get_post_type_from_request_args( 'add-fields' );
	$nextcf_use_taxonomy     = nextcf_get_taxonomy_from_request_args( 'add-fields' );
	$nextcf_use_options_page = nextcf_get_ui_options_page_from_request_args( 'add-fields' );

	/* translators: %s - singular label of post type/taxonomy, i.e. "Movie"/"Genre" */
	$nextcf_prefilled_title = __( '%s fields', 'next-custom-fields' );

	/**
	 * Sets a default title to be prefilled (e.g. "Movies Fields") for a post type or taxonomy.
	 *
	 * @since 6.1.5
	 *
	 * @param string $nextcf_prefilled_title A string to define the prefilled title for a post type or taxonomy.
	 */
	$nextcf_prefilled_title = (string) apply_filters( 'nextcf/field_group/prefill_title', $nextcf_prefilled_title );

	if ( $nextcf_use_post_type && ! empty( $nextcf_use_post_type['labels']['singular_name'] ) ) {
		$nextcf_prefilled_title = sprintf( $nextcf_prefilled_title, $nextcf_use_post_type['labels']['singular_name'] );
	} elseif ( $nextcf_use_taxonomy && ! empty( $nextcf_use_taxonomy['labels']['singular_name'] ) ) {
		$nextcf_prefilled_title = sprintf( $nextcf_prefilled_title, $nextcf_use_taxonomy['labels']['singular_name'] );
	} elseif ( $nextcf_use_options_page && ! empty( $nextcf_use_options_page['page_title'] ) ) {
		$nextcf_prefilled_title = sprintf( $nextcf_prefilled_title, $nextcf_use_options_page['page_title'] );
	} else {
		$nextcf_prefilled_title = false;
	}

	if ( empty( $nextcf_title ) && $nextcf_prefilled_title ) {
		$nextcf_title = $nextcf_prefilled_title;
	}
} elseif ( in_array( $nextcf_post_type, array( 'next-fields-cpt', 'next-fields-taxonomy', 'next-fields-ui-page' ), true ) ) {
	$nextcf_duplicate_post_type       = nextcf_get_post_type_from_request_args( 'nextcfduplicate' );
	$nextcf_duplicate_taxonomy        = nextcf_get_taxonomy_from_request_args( 'nextcfduplicate' );
	$nextcf_duplicate_ui_options_page = nextcf_get_ui_options_page_from_request_args( 'nextcfduplicate' );
	$nextcf_duplicated_from_label     = '';

	if ( $nextcf_duplicate_post_type && ! empty( $nextcf_duplicate_post_type['labels']['singular_name'] ) ) {
		$nextcf_duplicated_from_label = $nextcf_duplicate_post_type['labels']['singular_name'];
	} elseif ( $nextcf_duplicate_taxonomy && ! empty( $nextcf_duplicate_taxonomy['labels']['singular_name'] ) ) {
		$nextcf_duplicated_from_label = $nextcf_duplicate_taxonomy['labels']['singular_name'];
	} elseif ( $nextcf_duplicate_ui_options_page && ! empty( $nextcf_duplicate_ui_options_page['page_title'] ) ) {
		$nextcf_duplicated_from_label = $nextcf_duplicate_ui_options_page['page_title'];
	}

	if ( ! empty( $nextcf_duplicated_from_label ) ) {
		/* translators: %s - A singular label for a post type or taxonomy. */
		$nextcf_duplicated_from = ' ' . sprintf( __( '(Duplicated from %s)', 'next-custom-fields' ), $nextcf_duplicated_from_label );
	}
}
?>
<div class="next-custom-fields-headerbar next-custom-fields-headerbar-field-editor">
	<div class="next-custom-fields-headerbar-inner">

		<div class="next-custom-fields-headerbar-content">
			<h1 class="next-custom-fields-page-title">
			<?php
			echo esc_html( $title );

			if ( ! empty( $nextcf_duplicated_from ) ) {
				echo '<span class="next-custom-fields-duplicated-from">' . esc_html( $nextcf_duplicated_from ) . '</span>';
			}
			?>
			</h1>
			<?php if ( 'next-fields-group' === $nextcf_post_type ) : ?>
			<div class="next-custom-fields-title-wrap">
				<label class="screen-reader-text" id="title-prompt-text" for="title"><?php echo esc_html( $nextcf_title_placeholder ); ?></label>
				<input form="post" type="text" name="post_title" size="30" value="<?php echo esc_attr( $nextcf_title ); ?>" id="title" class="next-custom-fields-headerbar-title-field" spellcheck="true" autocomplete="off" placeholder="<?php esc_attr_e( 'Field Group Title', 'next-custom-fields' ); ?>" />
			</div>
			<?php endif; ?>
		</div>

		<div class="next-custom-fields-headerbar-actions" id="submitpost">
			<?php if ( 'next-fields-group' === $nextcf_post_type ) : ?>
				<a href="#" class="next-custom-fields-btn next-custom-fields-btn-secondary add-field">
					<i class="next-custom-fields-icon next-custom-fields-icon-plus"></i>
					<?php esc_html_e( 'Add Field', 'next-custom-fields' ); ?>
				</a>
			<?php endif; ?>
			<button form="post" class="next-custom-fields-btn next-custom-fields-publish" name="<?php echo esc_attr( $nextcf_publish_btn_name ); ?>" type="submit">
				<?php esc_html_e( 'Save Changes', 'next-custom-fields' ); ?>
			</button>
		</div>

	</div>
</div>
