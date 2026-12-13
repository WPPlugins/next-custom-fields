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

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Register notices store.
nextcf_register_store( 'notices' );

/**
 * NextCF_Admin_Notice
 *
 * Class used to create an admin notice.
 *
 * @date    10/1/19
 * @since   5.7.10
 */
if ( ! class_exists( 'NextCF_Admin_Notice' ) ) :

	class NextCF_Admin_Notice extends NextCF_Data {

		/** @var array Storage for data. */
		var $data = array(

			/** @type string Text displayed in notice. */
			'text'        => '',

			/** @type string The type of notice (warning, error, success, info). */
			'type'        => 'info',

			/** @type bool If the notice can be dismissed. */
			'dismissible' => true,

			/** @type bool If the dismissed state should be persisted to Next Fields user preferences. */
			'persisted'   => false,
		);

		/**
		 * render
		 *
		 * Renders the notice HTML.
		 *
		 * @date    27/12/18
		 * @since   5.8.0
		 *
		 * @param   void
		 * @return  void
		 */
		function render() {
			$notice_text    = $this->get( 'text' );
			$notice_type    = $this->get( 'type' );
			$is_dismissible = $this->get( 'dismissible' );
			$is_persisted   = $this->get( 'persisted' );

			printf(
				'<div class="next-custom-fields-admin-notice notice notice-%s %s" data-persisted="%s" data-persist-id="%s">%s</div>',
				esc_attr( $notice_type ),
				$is_dismissible ? 'is-dismissible' : '',
				$is_persisted ? 'true' : 'false',
				esc_attr( md5( $notice_text ) ),
				wp_kses( wpautop( nextcf_punctify( $notice_text ) ), 'nextcf' )
			);
		}
	}

endif; // class_exists check

/**
 * nextcf_new_admin_notice
 *
 * Instantiates and returns a new model.
 *
 * @date    23/12/18
 * @since   5.8.0
 *
 * @param   array $data Optional data to set.
 * @return  NextCF_Admin_Notice
 */
function nextcf_new_admin_notice( $data = false ) {

	// Create notice.
	$instance = new NextCF_Admin_Notice( $data );

	// Register notice.
	nextcf_get_store( 'notices' )->set( $instance->cid, $instance );

	// Return notice.
	return $instance;
}

/**
 * nextcf_render_admin_notices
 *
 * Renders all admin notices HTML.
 *
 * @date    10/1/19
 * @since   5.7.10
 *
 * @param   void
 * @return  void
 */
function nextcf_render_admin_notices() {

	// Get notices.
	$notices = nextcf_get_store( 'notices' )->get_data();

	// Loop over notices and render.
	if ( $notices ) {
		foreach ( $notices as $notice ) {
			$notice->render();
		}
	}
}

// Render notices during admin action.
add_action( 'admin_notices', 'nextcf_render_admin_notices', 99 );

/**
 * nextcf_add_admin_notice
 *
 * Creates and returns a new notice.
 *
 * @date        17/10/13
 * @since       5.0.0
 *
 * @param   string  $text        The admin notice text.
 * @param   string  $class       The type of notice (warning, error, success, info).
 * @param   boolean $dismissable Is this notification dismissible (default true) (since 5.11.0)
 * @param   boolean $persisted   Store once a notice has been dismissed per user and prevent showing it again. (since 6.1.0)
 * @return  NextCF_Admin_Notice
 */
function nextcf_add_admin_notice( $text = '', $type = 'info', $dismissible = true, $persisted = false ) {
	return nextcf_new_admin_notice(
		array(
			'text'        => $text,
			'type'        => $type,
			'dismissible' => $dismissible,
			'persisted'   => $persisted,
		)
	);
}
