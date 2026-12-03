<?php
/**
 * Uninstall handler for Variations Manager for WooCommerce.
 *
 * @package WC_Variations_Manager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The only data the plugin stores itself is each user's "Variations per page"
// choice from Screen Options. Remove it for every user. Product data belongs
// to WooCommerce and is left alone.
delete_metadata( 'user', 0, 'wcvm_variations_per_page', '', true );
