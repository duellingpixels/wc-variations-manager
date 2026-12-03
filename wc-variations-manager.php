<?php
/**
 * Plugin Name: Variations Manager for WooCommerce
 * Plugin URI:  https://duellingpixels.com
 * Description: Lists all WooCommerce product variations in a dedicated admin table with inline editing.
 * Version:     1.0.0
 * Author:      Duelling Pixels
 * Author URI:  https://duellingpixels.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wc-variations-manager
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 9.6
 *
 * @package WC_Variations_Manager
 */

defined( 'ABSPATH' ) || exit;

define( 'WCVM_VERSION', '1.0.0' );
define( 'WCVM_PLUGIN_FILE', __FILE__ );
define( 'WCVM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCVM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Display an admin notice if WooCommerce is not active.
 */
function wcvm_missing_woocommerce_notice() {
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__(
			'Variations Manager for WooCommerce requires WooCommerce to be installed and active.',
			'wc-variations-manager'
		)
	);
}

/**
 * Initialize the plugin after all plugins have loaded.
 */
function wcvm_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'wcvm_missing_woocommerce_notice' );
		return;
	}

	require_once WCVM_PLUGIN_DIR . 'includes/class-plugin.php';
	WC_Variations_Manager\Plugin::instance();
}
/**
 * Declare compatibility with WooCommerce HPOS.
 */
function wcvm_declare_hpos_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCVM_PLUGIN_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'wcvm_declare_hpos_compatibility' );

add_action( 'plugins_loaded', 'wcvm_init' );
