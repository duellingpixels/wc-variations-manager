/**
 * Quick edit row for Variations Manager.
 *
 * @package WC_Variations_Manager
 */

/* global jQuery, wcvm_data */
( function( $ ) {
	'use strict';

	var QuickEdit = {

		/**
		 * The quick edit template HTML.
		 *
		 * @type {string}
		 */
		template: '',

		/**
		 * Names of the fields in the quick edit panel.
		 *
		 * @type {string[]}
		 */
		fields: [ 'regular_price', 'sale_price', 'stock_status', 'stock_quantity', 'sku', 'enabled' ],

		/**
		 * Initialize.
		 */
		init: function() {
			this.template = this.buildTemplate();
			$( document ).on( 'click', '.wcvm-quick-edit-trigger', this.onTriggerClick.bind( this ) );
		},

		/**
		 * Build the quick edit row template.
		 *
		 * @return {string}
		 */
		buildTemplate: function() {
			var cols = $( '.wp-list-table thead th' ).length;

			var html = '<tr class="wcvm-quick-edit-row hidden">';
			html += '<td colspan="' + cols + '">';
			html += '<div class="wcvm-quick-edit-panel">';
			html += '<div class="wcvm-quick-edit-fields">';

			// Pricing group.
			html += '<div class="wcvm-quick-edit-group">';
			html += '<h4>' + wcvm_data.i18n.pricing + '</h4>';
			html += '<div class="wcvm-quick-edit-field">';
			html += '<label for="wcvm-qe-regular-price">' + wcvm_data.i18n.regular_price + ' (' + wcvm_data.currency_symbol + ')</label>';
			html += '<input type="text" id="wcvm-qe-regular-price" name="regular_price">';
			html += '</div>';
			html += '<div class="wcvm-quick-edit-field">';
			html += '<label for="wcvm-qe-sale-price">' + wcvm_data.i18n.sale_price + ' (' + wcvm_data.currency_symbol + ')</label>';
			html += '<input type="text" id="wcvm-qe-sale-price" name="sale_price">';
			html += '</div>';
			html += '</div>';

			// Stock group.
			html += '<div class="wcvm-quick-edit-group">';
			html += '<h4>' + wcvm_data.i18n.stock + '</h4>';
			html += '<div class="wcvm-quick-edit-field">';
			html += '<label for="wcvm-qe-stock-status">' + wcvm_data.i18n.stock_status + '</label>';
			html += '<select id="wcvm-qe-stock-status" name="stock_status">';
			html += '<option value="instock">' + wcvm_data.i18n.in_stock + '</option>';
			html += '<option value="outofstock">' + wcvm_data.i18n.out_of_stock + '</option>';
			html += '<option value="onbackorder">' + wcvm_data.i18n.on_backorder + '</option>';
			html += '</select>';
			html += '</div>';
			html += '<div class="wcvm-quick-edit-field">';
			html += '<label for="wcvm-qe-stock-qty">' + wcvm_data.i18n.stock_quantity + '</label>';
			html += '<input type="number" id="wcvm-qe-stock-qty" name="stock_quantity" step="1">';
			html += '</div>';
			html += '</div>';

			// Details group.
			html += '<div class="wcvm-quick-edit-group">';
			html += '<h4>' + wcvm_data.i18n.details + '</h4>';
			html += '<div class="wcvm-quick-edit-field">';
			html += '<label for="wcvm-qe-sku">' + wcvm_data.i18n.sku + '</label>';
			html += '<input type="text" id="wcvm-qe-sku" name="sku">';
			html += '</div>';
			html += '<div class="wcvm-quick-edit-field">';
			html += '<label for="wcvm-qe-enabled">' + wcvm_data.i18n.status + '</label>';
			html += '<select id="wcvm-qe-enabled" name="enabled">';
			html += '<option value="1">' + wcvm_data.i18n.enabled + '</option>';
			html += '<option value="0">' + wcvm_data.i18n.disabled + '</option>';
			html += '</select>';
			html += '</div>';
			html += '</div>';

			html += '</div>'; // .wcvm-quick-edit-fields

			// Actions.
			html += '<div class="wcvm-quick-edit-actions">';
			html += '<button type="button" class="button button-primary wcvm-qe-update">' + wcvm_data.i18n.update + '</button>';
			html += '<button type="button" class="button wcvm-qe-cancel">' + wcvm_data.i18n.cancel + '</button>';
			html += '<span class="wcvm-quick-edit-notice"></span>';
			html += '</div>';

			html += '</div>'; // .wcvm-quick-edit-panel
			html += '</td></tr>';

			return html;
		},

		/**
		 * Handle click on the Quick Edit trigger.
		 *
		 * @param {Event} e Click event.
		 */
		onTriggerClick: function( e ) {
			e.preventDefault();

			var $trigger = $( e.currentTarget );
			var variationId = $trigger.data( 'variation-id' );
			var $row = $( '#variation-' + variationId );

			// Close any existing quick edit rows.
			this.closeAll();

			// Insert the template after the row.
			$row.after( this.template );

			var $editRow = $row.next( '.wcvm-quick-edit-row' );

			// Populate fields from row data attributes. The attributes are read
			// directly (not through jQuery's .data() cache) so the fields always
			// show the latest saved values, and "0" is kept as a real value.
			var managesStock = '1' === this.rowValue( $row, 'manage-stock' );

			$editRow.find( '[name="regular_price"]' ).val( this.rowValue( $row, 'regular-price' ) );
			$editRow.find( '[name="sale_price"]' ).val( this.rowValue( $row, 'sale-price' ) );
			$editRow.find( '[name="stock_status"]' ).val( this.rowValue( $row, 'stock-status' ) || 'instock' );
			$editRow.find( '[name="stock_quantity"]' )
				.val( managesStock ? this.rowValue( $row, 'stock-quantity' ) : '' )
				.prop( 'disabled', ! managesStock );
			$editRow.find( '[name="sku"]' ).val( this.rowValue( $row, 'sku' ) );
			$editRow.find( '[name="enabled"]' ).val( '1' === this.rowValue( $row, 'enabled' ) ? '1' : '0' );

			// Remember what each field held when the panel opened, so that
			// save() can send only the fields the user changed.
			var original = {};
			$.each( this.fields, function( i, name ) {
				original[ name ] = $editRow.find( '[name="' + name + '"]' ).val();
			} );
			$editRow.data( 'original', original );

			// Store the variation ID and row reference.
			$editRow.data( 'variation-id', variationId );
			$editRow.data( 'source-row', $row );

			// Show it.
			$editRow.removeClass( 'hidden' );

			// Bind actions.
			$editRow.find( '.wcvm-qe-update' ).on( 'click', function() {
				QuickEdit.save( $editRow );
			} );

			$editRow.find( '.wcvm-qe-cancel' ).on( 'click', function() {
				QuickEdit.close( $editRow );
			} );
		},

		/**
		 * Read a data attribute from a table row as a string.
		 *
		 * @param {jQuery} $row The table row.
		 * @param {string} name The attribute name without the "data-" prefix.
		 * @return {string} The value, or an empty string if the attribute is missing.
		 */
		rowValue: function( $row, name ) {
			var value = $row.attr( 'data-' + name );
			return 'undefined' === typeof value ? '' : value;
		},

		/**
		 * Save the quick edit form via AJAX.
		 *
		 * @param {jQuery} $editRow The quick edit row.
		 */
		save: function( $editRow ) {
			var variationId = $editRow.data( 'variation-id' );
			var $notice     = $editRow.find( '.wcvm-quick-edit-notice' );
			var $updateBtn  = $editRow.find( '.wcvm-qe-update' );
			var original    = $editRow.data( 'original' ) || {};
			var changed     = false;

			var data = {
				action: 'wcvm_quick_save',
				nonce:  wcvm_data.nonce,
				id:     variationId
			};

			// Send only the fields the user changed in the panel. Fields left
			// alone are not sent, so the server does not touch them.
			$.each( this.fields, function( i, name ) {
				var $field = $editRow.find( '[name="' + name + '"]' );
				var value  = $field.val();

				if ( $field.prop( 'disabled' ) || value === original[ name ] ) {
					return;
				}

				// An empty stock quantity means "no change", not zero.
				if ( 'stock_quantity' === name && '' === value ) {
					return;
				}

				data[ name ] = value;
				changed      = true;
			} );

			// Nothing was changed, so there is nothing to save.
			if ( ! changed ) {
				this.close( $editRow );
				return;
			}

			$updateBtn.prop( 'disabled', true ).text( wcvm_data.i18n.saving );
			$notice.text( '' ).removeClass( 'error success' );

			$.post( wcvm_data.ajax_url, data )
			.done( function( response ) {
				if ( response.success ) {
					var d = response.data;
					var $row = $editRow.data( 'source-row' );

					// Update row data attributes.
					$row.attr( 'data-regular-price', d.regular_price );
					$row.attr( 'data-sale-price', d.sale_price );
					$row.attr( 'data-stock-status', d.stock_status );
					$row.attr( 'data-stock-quantity', d.stock_quantity );
					$row.attr( 'data-sku', d.sku );
					$row.attr( 'data-enabled', d.enabled );

					// Update visible cell values.
					$row.find( '.wcvm-editable[data-field="regular_price"]' )
						.data( 'value', d.regular_price )
						.html( d.regular_price_html );

					$row.find( '.wcvm-editable[data-field="sale_price"]' )
						.data( 'value', d.sale_price )
						.html( d.sale_price_html );

					// Update stock cell.
					var stockHtml = '<mark class="wcvm-stock-badge wcvm-stock--' + d.stock_status + '">' + QuickEdit.escHtml( d.stock_status_label ) + '</mark>';
					var $stockQty = $row.find( '.wcvm-editable[data-field="stock_quantity"]' );
					if ( $stockQty.length ) {
						$stockQty.data( 'value', d.stock_quantity ).html( d.stock_quantity );
						$stockQty.closest( 'td' ).find( '.wcvm-stock-badge' ).replaceWith( stockHtml );
					} else {
						$row.find( '.wcvm-stock-badge' ).replaceWith( stockHtml );
					}

					// Update SKU cell.
					$row.find( '.column-sku' ).html(
						'' !== d.sku_display ? QuickEdit.escHtml( d.sku_display ) : '<span class="wcvm-empty">&mdash;</span>'
					);

					// Update status cell.
					var statusClass = '1' === d.enabled ? 'enabled' : 'disabled';
					$row.find( '.column-status' ).html(
						'<span class="wcvm-status wcvm-status--' + statusClass + '">&#x25CF; ' + QuickEdit.escHtml( d.enabled_label ) + '</span>'
					);

					QuickEdit.close( $editRow );
				} else {
					$notice.text( response.data.message ).addClass( 'error' );
					$updateBtn.prop( 'disabled', false ).text( wcvm_data.i18n.update );
				}
			} )
			.fail( function() {
				$notice.text( wcvm_data.i18n.save_error ).addClass( 'error' );
				$updateBtn.prop( 'disabled', false ).text( wcvm_data.i18n.update );
			} );
		},

		/**
		 * Close a quick edit row.
		 *
		 * @param {jQuery} $editRow The quick edit row to close.
		 */
		close: function( $editRow ) {
			$editRow.remove();
		},

		/**
		 * Close all open quick edit rows.
		 */
		closeAll: function() {
			$( '.wcvm-quick-edit-row' ).remove();
		},

		/**
		 * Escape HTML.
		 *
		 * @param {string} str Input string.
		 * @return {string}
		 */
		escHtml: function( str ) {
			var div = document.createElement( 'div' );
			div.appendChild( document.createTextNode( str ) );
			return div.innerHTML;
		}
	};

	$( function() {
		QuickEdit.init();
	} );

} )( jQuery );
