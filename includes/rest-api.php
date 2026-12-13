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

nextcf_include( 'includes/rest-api/next-custom-fields-rest-api-functions.php' );
nextcf_include( 'includes/rest-api/class-next-custom-fields-rest-api.php' );
nextcf_include( 'includes/rest-api/class-next-custom-fields-rest-embed-links.php' );
nextcf_include( 'includes/rest-api/class-next-custom-fields-rest-request.php' );

// Initialize.
nextcf_new_instance( 'NextCF_Rest_Api' );
