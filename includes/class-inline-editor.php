<?php
/**
 * Inline editor AJAX handler.
 *
 * @package WC_Variations_Manager
 */

namespace WC_Variations_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Handles AJAX requests for inline cell editing.
 */
class Inline_Editor {

	/**
	 * Allowed fields for inline editing.
	 *
	 * @var array
	 */
	private const ALLOWED_FIELDS = array( 'regular_price', 'sale_price', 'stock_quantity' );

	/**
	 * Constructor. Registers AJAX hooks.
	 */
	public function __construct() {
		add_action( 'wp_ajax_wcvm_inline_save', array( $this, 'handle_save' ) );
	}

	/**
	 * Handle an inline save AJAX request.
	 */
	public function handle_save() {
		check_ajax_referer( 'wcvm_inline_edit', 'nonce' );

		$variation_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$field        = isset( $_POST['field'] ) ? sanitize_text_field( wp_unslash( $_POST['field'] ) ) : '';
		$value        = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';

		if ( 0 === $variation_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid variation ID.', 'wc-variations-manager' ) ) );
		}

		if ( ! in_array( $field, self::ALLOWED_FIELDS, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid field.', 'wc-variations-manager' ) ) );
		}

		if ( ! current_user_can( 'edit_product', $variation_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this variation.', 'wc-variations-manager' ) ) );
		}

		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			wp_send_json_error( array( 'message' => __( 'Variation not found.', 'wc-variations-manager' ) ) );
		}

		// A quantity can only be changed here when the variation keeps its own.
		if ( 'stock_quantity' === $field && ! Quick_Editor::manages_own_stock( $variation ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'This variation does not manage its own stock, so its quantity cannot be changed here.', 'wc-variations-manager' ),
				)
			);
		}

		$sanitized_value = $this->sanitize_field_value( $field, $value );

		if ( is_wp_error( $sanitized_value ) ) {
			wp_send_json_error( array( 'message' => $sanitized_value->get_error_message() ) );
		}

		$this->update_field( $variation, $field, $sanitized_value );

		$variation->save();

		$display_value = $this->get_display_value( $variation, $field );

		$response = array(
			'display_value' => $display_value,
			'raw_value'     => $this->get_raw_value( $variation, $field ),
		);

		// A quantity change can change the stock status, so send the new one
		// back for the badge in the row.
		if ( 'stock_quantity' === $field ) {
			$stock_status  = $variation->get_stock_status();
			$status_labels = array(
				'instock'     => __( 'In stock', 'wc-variations-manager' ),
				'outofstock'  => __( 'Out of stock', 'wc-variations-manager' ),
				'onbackorder' => __( 'On backorder', 'wc-variations-manager' ),
			);

			$response['stock_status']       = $stock_status;
			$response['stock_status_label'] = isset( $status_labels[ $stock_status ] ) ? $status_labels[ $stock_status ] : $stock_status;
		}

		wp_send_json_success( $response );
	}

	/**
	 * Sanitize a field value based on field type.
	 *
	 * @param string $field The field name.
	 * @param string $value The raw value.
	 * @return string|int|\WP_Error
	 */
	private function sanitize_field_value( $field, $value ) {
		switch ( $field ) {
			case 'regular_price':
			case 'sale_price':
				if ( '' === $value ) {
					return '';
				}
				$decimal = wc_format_decimal( $value );
				if ( '' === $decimal ) {
					return new \WP_Error(
						'invalid_price',
						__( 'Please enter a valid price.', 'wc-variations-manager' )
					);
				}
				if ( (float) $decimal < 0 ) {
					return new \WP_Error(
						'negative_price',
						__( 'Price cannot be negative.', 'wc-variations-manager' )
					);
				}
				return $decimal;

			case 'stock_quantity':
				return intval( $value );

			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Update a variation field.
	 *
	 * @param \WC_Product_Variation $variation The variation object.
	 * @param string                $field     The field name.
	 * @param mixed                 $value     The sanitized value.
	 */
	private function update_field( $variation, $field, $value ) {
		switch ( $field ) {
			case 'regular_price':
				$variation->set_regular_price( $value );
				break;
			case 'sale_price':
				$variation->set_sale_price( $value );
				break;
			case 'stock_quantity':
				$variation->set_stock_quantity( $value );
				break;
		}
	}

	/**
	 * Get the formatted display value for a field.
	 *
	 * @param \WC_Product_Variation $variation The variation object.
	 * @param string                $field     The field name.
	 * @return string
	 */
	private function get_display_value( $variation, $field ) {
		switch ( $field ) {
			case 'regular_price':
				$price = $variation->get_regular_price();
				return '' !== $price ? wp_strip_all_tags( wc_price( $price ) ) : '—';
			case 'sale_price':
				$price = $variation->get_sale_price();
				return '' !== $price ? wp_strip_all_tags( wc_price( $price ) ) : '—';
			case 'stock_quantity':
				return (string) $variation->get_stock_quantity();
			default:
				return '';
		}
	}

	/**
	 * Get the raw value for a field.
	 *
	 * @param \WC_Product_Variation $variation The variation object.
	 * @param string                $field     The field name.
	 * @return string
	 */
	private function get_raw_value( $variation, $field ) {
		switch ( $field ) {
			case 'regular_price':
				return $variation->get_regular_price();
			case 'sale_price':
				return $variation->get_sale_price();
			case 'stock_quantity':
				return (string) $variation->get_stock_quantity();
			default:
				return '';
		}
	}
}
