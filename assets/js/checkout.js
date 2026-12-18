( function ( $, config ) {
	'use strict';

	var request;
	var requestId = 0;

	function getValue( selector ) {
		return String( $( selector ).first().val() || '' );
	}

	function setValue( selector, value ) {
		var field = $( selector );

		if ( field.length && value ) {
			field.val( value ).trigger( 'input' ).trigger( 'change' );
		}
	}

	function lookup( countryCode, postalCode, city, state ) {
		var currentRequestId = ++requestId;

		if ( request ) {
			request.abort();
		}

		request = $.post( config.ajaxUrl, {
			action: 'pca_lookup_postal_code',
			nonce: config.nonce,
			country_code: countryCode,
			postal_code: postalCode
		} );

		request.done( function ( response ) {
			var location;

			if ( currentRequestId !== requestId || ! response.success || ! response.data || ! response.data.location ) {
				return;
			}

			if ( getValue( '#billing_country, select[name="billing_country"]' ) !== countryCode || getValue( '#billing_postcode, input[name="billing_postcode"]' ).trim() !== postalCode ) {
				return;
			}

			if ( getValue( '#billing_city, input[name="billing_city"]' ) !== city || getValue( '#billing_state, select[name="billing_state"], input[name="billing_state"]' ) !== state ) {
				return;
			}

			location = response.data.location;
			setValue( '#billing_city, input[name="billing_city"]', location.city );
			setValue( '#billing_state, select[name="billing_state"], input[name="billing_state"]', location.state );
		} );
	}

	$( document.body ).on( 'blur', '#billing_postcode, input[name="billing_postcode"]', function () {
		var countryCode = getValue( '#billing_country, select[name="billing_country"]' ).trim();
		var postalCode  = String( $( this ).val() || '' ).trim();

		if ( ! countryCode || ! postalCode ) {
			return;
		}

		lookup(
			countryCode,
			postalCode,
			getValue( '#billing_city, input[name="billing_city"]' ),
			getValue( '#billing_state, select[name="billing_state"], input[name="billing_state"]' )
		);
	} );
}( jQuery, window.pcaCheckout || {} ) );
