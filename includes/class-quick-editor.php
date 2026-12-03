<?php
/**
 * Quick editor AJAX handler.
 *
 * @package WC_Variations_Manager
 */

namespace WC_Variations_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Handles AJAX requests for quick edit row saving.
 */
class Quick_Editor {

	/**
	 * Constructor. Registers AJAX hooks.
	 */
	public function __construct() {
		add_action( 'wp_ajax_wcvm_quick_save', array( $this, 'handle_save' ) );
	}

	/**
	 * Whether a variation keeps its own stock quantity.
	 *
	 * False when stock is not managed, or when the quantity comes from the
	 * parent product.
	 *
	 * @param \WC_Product_Variation $variation The variation object.
	 * @return bool
	 */
	public static function manages_own_stock( $variation ) {
		return $variation->managing_stock() && 'parent' !== $variation->get_manage_stock();
	}

	/**
	 * Handle a quick edit save AJAX request.
	 */
	public function handle_save() {
		check_ajax_referer( 'wcvm_inline_edit', 'nonce' );

		$variation_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		if ( 0 === $variation_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid variation ID.', 'wc-variations-manager' ) ) );
		}

		if ( ! current_user_can( 'edit_product', $variation_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this variation.', 'wc-variations-manager' ) ) );
		}

		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			wp_send_json_error( array( 'message' => __( 'Variation not found.', 'wc-variations-manager' ) ) );
		}

		$errors = array();

		// Regular price.
		if ( isset( $_POST['regular_price'] ) ) {
			$regular_price = sanitize_text_field( wp_unslash( $_POST['regular_price'] ) );
			if ( '' !== $regular_price ) {
				$decimal = wc_format_decimal( $regular_price );
				if ( '' !== $decimal && (float) $decimal >= 0 ) {
					$variation->set_regular_price( $decimal );
				} else {
					$errors[] = __( 'Invalid regular price.', 'wc-variations-manager' );
				}
			} else {
				$variation->set_regular_price( '' );
			}
		}

		// Sale price.
		if ( isset( $_POST['sale_price'] ) ) {
			$sale_price = sanitize_text_field( wp_unslash( $_POST['sale_price'] ) );
			if ( '' !== $sale_price ) {
				$decimal = wc_format_decimal( $sale_price );
				if ( '' !== $decimal && (float) $decimal >= 0 ) {
					$variation->set_sale_price( $decimal );
				} else {
					$errors[] = __( 'Invalid sale price.', 'wc-variations-manager' );
				}
			} else {
				$variation->set_sale_price( '' );
			}
		}

		// Stock status.
		if ( isset( $_POST['stock_status'] ) ) {
			$stock_status  = sanitize_text_field( wp_unslash( $_POST['stock_status'] ) );
			$valid_statuses = array( 'instock', 'outofstock', 'onbackorder' );
			if ( in_array( $stock_status, $valid_statuses, true ) ) {
				$variation->set_stock_status( $stock_status );
			} else {
				$errors[] = __( 'Invalid stock status.', 'wc-variations-manager' );
			}
		}

		// Stock quantity. Saved only when the variation manages its own stock.
		// An empty value means "no change", not zero.
		if ( isset( $_POST['stock_quantity'] ) && self::manages_own_stock( $variation ) ) {
			$stock_quantity = sanitize_text_field( wp_unslash( $_POST['stock_quantity'] ) );
			if ( '' !== $stock_quantity ) {
				if ( is_numeric( $stock_quantity ) ) {
					$variation->set_stock_quantity( intval( $stock_quantity ) );
				} else {
					$errors[] = __( 'Invalid stock quantity.', 'wc-variations-manager' );
				}
			}
		}

		// SKU.
		if ( isset( $_POST['sku'] ) ) {
			$sku = sanitize_text_field( wp_unslash( $_POST['sku'] ) );
			try {
				$variation->set_sku( $sku );
			} catch ( \WC_Data_Exception $e ) {
				$errors[] = $e->getMessage();
			}
		}

		// Enabled/Disabled.
		if ( isset( $_POST['enabled'] ) ) {
			$enabled = sanitize_text_field( wp_unslash( $_POST['enabled'] ) );
			$variation->set_status( '1' === $enabled ? 'publish' : 'private' );
		}

		if ( ! empty( $errors ) ) {
			wp_send_json_error( array( 'message' => implode( ' ', $errors ) ) );
		}

		$variation->save();

		// Return updated values for the row.
		$regular = $variation->get_regular_price();
		$sale    = $variation->get_sale_price();

		$stock_status  = $variation->get_stock_status();
		$status_labels = array(
			'instock'     => __( 'In stock', 'wc-variations-manager' ),
			'outofstock'  => __( 'Out of stock', 'wc-variations-manager' ),
			'onbackorder' => __( 'On backorder', 'wc-variations-manager' ),
		);

		wp_send_json_success(
			array(
				'regular_price'       => $regular,
				'regular_price_html'  => '' !== $regular ? wp_strip_all_tags( wc_price( $regular ) ) : '—',
				'sale_price'          => $sale,
				'sale_price_html'     => '' !== $sale ? wp_strip_all_tags( wc_price( $sale ) ) : '—',
				'stock_status'        => $stock_status,
				'stock_status_label'  => isset( $status_labels[ $stock_status ] ) ? $status_labels[ $stock_status ] : $stock_status,
				'stock_quantity'      => (string) $variation->get_stock_quantity(),
				// The variation's own SKU (empty if it has none), for the next quick edit.
				'sku'                 => $variation->get_sku( 'edit' ),
				// The SKU shown in the table, which falls back to the parent's.
				'sku_display'         => $variation->get_sku(),
				'enabled'             => 'publish' === $variation->get_status() ? '1' : '0',
				'enabled_label'       => 'publish' === $variation->get_status()
					? __( 'Enabled', 'wc-variations-manager' )
					: __( 'Disabled', 'wc-variations-manager' ),
			)
		);
	}
}
