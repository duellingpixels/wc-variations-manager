<?php
/**
 * Asset enqueuing.
 *
 * @package WC_Variations_Manager
 */

namespace WC_Variations_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues JavaScript and CSS on the Variations Manager admin page.
 */
class Assets {

	/**
	 * Constructor. Hooks into admin_enqueue_scripts.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue scripts and styles on the plugin page.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function enqueue( $hook_suffix ) {
		if ( ! $this->is_plugin_page( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_style(
			'wcvm-admin',
			WCVM_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			WCVM_VERSION
		);

		wp_enqueue_script(
			'wcvm-inline-edit',
			WCVM_PLUGIN_URL . 'assets/js/inline-edit.js',
			array( 'jquery' ),
			WCVM_VERSION,
			true
		);

		wp_enqueue_script(
			'wcvm-quick-edit',
			WCVM_PLUGIN_URL . 'assets/js/quick-edit.js',
			array( 'jquery' ),
			WCVM_VERSION,
			true
		);

		$currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
			? get_woocommerce_currency_symbol()
			: '$';

		wp_localize_script(
			'wcvm-inline-edit',
			'wcvm_data',
			array(
				'ajax_url'        => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'wcvm_inline_edit' ),
				'currency_symbol' => $currency_symbol,
				'i18n'            => array(
					'save'           => __( 'Save', 'wc-variations-manager' ),
					'cancel'         => __( 'Cancel', 'wc-variations-manager' ),
					'update'         => __( 'Update', 'wc-variations-manager' ),
					'saving'         => __( 'Saving…', 'wc-variations-manager' ),
					'save_error'     => __( 'An error occurred. Please try again.', 'wc-variations-manager' ),
					'pricing'        => __( 'Pricing', 'wc-variations-manager' ),
					'regular_price'  => __( 'Regular Price', 'wc-variations-manager' ),
					'sale_price'     => __( 'Sale Price', 'wc-variations-manager' ),
					'stock'          => __( 'Stock', 'wc-variations-manager' ),
					'stock_status'   => __( 'Stock Status', 'wc-variations-manager' ),
					'stock_quantity' => __( 'Stock Quantity', 'wc-variations-manager' ),
					'in_stock'       => __( 'In stock', 'wc-variations-manager' ),
					'out_of_stock'   => __( 'Out of stock', 'wc-variations-manager' ),
					'on_backorder'   => __( 'On backorder', 'wc-variations-manager' ),
					'details'        => __( 'Details', 'wc-variations-manager' ),
					'sku'            => __( 'SKU', 'wc-variations-manager' ),
					'status'         => __( 'Status', 'wc-variations-manager' ),
					'enabled'        => __( 'Enabled', 'wc-variations-manager' ),
					'disabled'       => __( 'Disabled', 'wc-variations-manager' ),
				),
			)
		);
	}

	/**
	 * Check if the current page is the Variations Manager page.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 * @return bool
	 */
	private function is_plugin_page( $hook_suffix ) {
		return 'product_page_wcvm-variations' === $hook_suffix;
	}
}
