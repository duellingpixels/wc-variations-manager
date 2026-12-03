/**
 * Inline cell editing for Variations Manager.
 *
 * @package WC_Variations_Manager
 */

/* global jQuery, wcvm_data */
( function( $ ) {
	'use strict';

	var InlineEdit = {

		/**
		 * Initialize event listeners.
		 */
		init: function() {
			$( document ).on( 'click', '.wcvm-editable', this.onCellClick.bind( this ) );
		},

		/**
		 * Handle click on an editable cell.
		 *
		 * @param {Event} e Click event.
		 */
		onCellClick: function( e ) {
			var $cell = $( e.currentTarget );

			// Don't re-initialize if already editing.
			if ( $cell.hasClass( 'wcvm-editing' ) ) {
				return;
			}

			// Close any other open inline editors.
			this.closeAll();

			var field      = $cell.data( 'field' );
			var id         = $cell.data( 'id' );
			var value      = $cell.data( 'value' );
			var origHtml   = $cell.html();
			var inputType  = ( 'stock_quantity' === field ) ? 'number' : 'text';
			var inputStep  = ( 'stock_quantity' === field ) ? '1' : 'any';
			var currSymbol = ( 'stock_quantity' !== field ) ? wcvm_data.currency_symbol : '';

			var html = '<span class="wcvm-inline-edit">';
			if ( currSymbol ) {
				html += '<span>' + currSymbol + '</span>';
			}
			html += '<input type="' + inputType + '" step="' + inputStep + '" value="' + this.escAttr( String( value ) ) + '" class="wcvm-inline-input">';
			html += '<button type="button" class="wcvm-save-btn" title="' + wcvm_data.i18n.save + '">&#10003;</button>';
			html += '<button type="button" class="wcvm-cancel-btn" title="' + wcvm_data.i18n.cancel + '">&#10005;</button>';
			html += '</span>';

			$cell.addClass( 'wcvm-editing' );
			$cell.data( 'orig-html', origHtml );
			$cell.html( html );

			var $input = $cell.find( '.wcvm-inline-input' );
			$input.trigger( 'focus' ).trigger( 'select' );

			// Event handlers for this edit session.
			$input.on( 'keydown', function( ev ) {
				if ( 'Enter' === ev.key ) {
					ev.preventDefault();
					InlineEdit.save( $cell, id, field );
				} else if ( 'Escape' === ev.key ) {
					ev.preventDefault();
					InlineEdit.cancel( $cell );
				}
			} );

			$cell.find( '.wcvm-save-btn' ).on( 'click', function( ev ) {
				ev.stopPropagation();
				InlineEdit.save( $cell, id, field );
			} );

			$cell.find( '.wcvm-cancel-btn' ).on( 'click', function( ev ) {
				ev.stopPropagation();
				InlineEdit.cancel( $cell );
			} );
		},

		/**
		 * Save the edited value via AJAX.
		 *
		 * @param {jQuery} $cell The cell element.
		 * @param {number} id    The variation ID.
		 * @param {string} field The field name.
		 */
		save: function( $cell, id, field ) {
			var value = $cell.find( '.wcvm-inline-input' ).val();

			$cell.addClass( 'wcvm-saving' );

			$.post( wcvm_data.ajax_url, {
				action: 'wcvm_inline_save',
				nonce:  wcvm_data.nonce,
				id:     id,
				field:  field,
				value:  value
			} )
			.done( function( response ) {
				if ( response.success ) {
					$cell.data( 'value', response.data.raw_value );
					$cell.html( response.data.display_value );
					$cell.removeClass( 'wcvm-editing wcvm-saving' );

					// Brief success flash.
					$cell.addClass( 'wcvm-save-success' );
					setTimeout( function() {
						$cell.removeClass( 'wcvm-save-success' );
					}, 1500 );

					// Update data attributes on the row for quick edit.
					var $row = $cell.closest( 'tr' );
					$row.attr( 'data-' + field.replace( /_/g, '-' ), response.data.raw_value );

					// A quantity change can change the stock status. Refresh the badge.
					if ( response.data.stock_status ) {
						$row.attr( 'data-stock-status', response.data.stock_status );
						$row.find( '.wcvm-stock-badge' )
							.attr( 'class', 'wcvm-stock-badge wcvm-stock--' + response.data.stock_status )
							.text( response.data.stock_status_label );
					}
				} else {
					InlineEdit.showError( $cell, response.data.message );
				}
			} )
			.fail( function() {
				InlineEdit.showError( $cell, wcvm_data.i18n.save_error );
			} );
		},

		/**
		 * Cancel editing and restore original content.
		 *
		 * @param {jQuery} $cell The cell element.
		 */
		cancel: function( $cell ) {
			$cell.html( $cell.data( 'orig-html' ) );
			$cell.removeClass( 'wcvm-editing' );
		},

		/**
		 * Close all open inline editors.
		 */
		closeAll: function() {
			$( '.wcvm-editable.wcvm-editing' ).each( function() {
				var $cell = $( this );
				InlineEdit.cancel( $cell );
			} );
		},

		/**
		 * Show an error message on a cell.
		 *
		 * @param {jQuery} $cell   The cell element.
		 * @param {string} message The error message.
		 */
		showError: function( $cell, message ) {
			$cell.removeClass( 'wcvm-saving' );
			$cell.find( '.wcvm-inline-edit' ).append(
				'<span class="wcvm-save-error">' + this.escHtml( message ) + '</span>'
			);

			setTimeout( function() {
				$cell.find( '.wcvm-save-error' ).remove();
			}, 3000 );
		},

		/**
		 * Escape HTML for safe insertion.
		 *
		 * @param {string} str Input string.
		 * @return {string}
		 */
		escHtml: function( str ) {
			var div = document.createElement( 'div' );
			div.appendChild( document.createTextNode( str ) );
			return div.innerHTML;
		},

		/**
		 * Escape for use in an HTML attribute.
		 *
		 * @param {string} str Input string.
		 * @return {string}
		 */
		escAttr: function( str ) {
			return str.replace( /&/g, '&amp;' )
			          .replace( /"/g, '&quot;' )
			          .replace( /'/g, '&#039;' )
			          .replace( /</g, '&lt;' )
			          .replace( />/g, '&gt;' );
		}
	};

	$( function() {
		InlineEdit.init();
	} );

} )( jQuery );
