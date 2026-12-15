( function ( $, config ) {
	'use strict';

	var request;

	function setFieldValue( selector, value ) {
		var field = $( selector );

		if ( ! field.length || ! value ) {
			return;
		}

		field.val( value ).trigger( 'input' ).trigger( 'change' );
	}

	function showMessage( message, isError ) {
		var container = $( '#pcc-pin-message' );

		if ( ! container.length ) {
			$( '#billing_postcode_field, #billing-postcode' ).first().closest( '.wc-block-components-text-input, .form-row, .wc-block-components-address-form__postcode' ).append( '<p id="pcc-pin-message" class="woocommerce-info" role="status"></p>' );
			container = $( '#pcc-pin-message' );
		}

		container.text( message ).toggle( Boolean( message ) );
		container.toggleClass( 'woocommerce-error', isError ).toggleClass( 'woocommerce-info', ! isError );
	}

	function lookup( pinCode ) {
		if ( request ) {
			request.abort();
		}

		request = $.post( config.ajaxUrl, {
			action: 'pcc_lookup_pin_code',
			nonce: config.nonce,
			pin_code: pinCode
		} );

		request.done( function ( response ) {
			if ( response.success && response.data ) {
				setFieldValue( '#billing_city, #billing-city, input[name="billing_city"]', response.data.city );
				setFieldValue( '#billing_state, #billing-state, select[name="billing_state"], input[name="billing_state"]', response.data.state_code || response.data.state );
				showMessage( '', false );
				return;
			}

			showMessage( response.data && response.data.message ? response.data.message : 'PIN code not found.', true );
		} ).fail( function ( xhr, status ) {
			if ( 'abort' !== status ) {
				showMessage( 'Unable to look up this PIN code. Please enter the city and state manually.', true );
			}
		} );
	}

	$( document.body ).on( 'blur change', '#billing_postcode, #billing-postcode, input[name="billing_postcode"]', function () {
		var pinCode = $( this ).val().replace( /\D/g, '' );

		if ( 6 === pinCode.length ) {
			lookup( pinCode );
		}
	} );
}( jQuery, window.pccCheckout || {} ) );
