( function ( config ) {
	'use strict';

	if ( ! window.wp || ! window.wp.data || ! window.wc || ! window.wc.wcBlocksData ) {
		return;
	}

	var cartStore = window.wc.wcBlocksData.cartStore;
	var requestController;
	var requestId = 0;

	function getCustomerData() {
		return window.wp.data.select( cartStore ).getCustomerData();
	}

	function getInputValue( selectors ) {
		var field = document.querySelector( selectors );

		return field ? String( field.value || '' ) : '';
	}

	function lookup( countryCode, postalCode, originalBilling, shippingAddress ) {
		var currentRequestId = ++requestId;
		var body = new URLSearchParams( {
			action: 'pca_lookup_postal_code',
			nonce: config.nonce,
			country_code: countryCode,
			postal_code: postalCode
		} );

		if ( requestController ) {
			requestController.abort();
		}

		requestController = new AbortController();
		window.fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: body.toString(),
			signal: requestController.signal
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( response ) {
			var customerData;
			var billingAddress;
			var location;
			var nextBillingAddress;
			var actions;
			var update;

			if ( currentRequestId !== requestId || ! response.success || ! response.data || ! response.data.location ) {
				return;
			}

			customerData   = getCustomerData();
			billingAddress = customerData && customerData.billingAddress;
			if ( ! billingAddress || billingAddress.country !== countryCode || String( billingAddress.postcode || '' ).trim() !== postalCode ) {
				return;
			}

			if ( billingAddress.city !== originalBilling.city || billingAddress.state !== originalBilling.state ) {
				return;
			}

			if ( getInputValue( '#billing-country, select[name="billing_country"]' ) !== countryCode || getInputValue( '#billing-postcode, input[name="billing_postcode"]' ).trim() !== postalCode ) {
				return;
			}

			location           = response.data.location;
			nextBillingAddress = Object.assign( {}, billingAddress, {
				city: location.city,
				state: location.state
			} );
			actions            = window.wp.data.dispatch( cartStore );

			// Update the React-backed form immediately, then let WooCommerce sync
			// the address through its normal cart customer-data request.
			actions.setBillingAddress( nextBillingAddress );
			update = actions.updateCustomerData( {
				billingAddress: nextBillingAddress,
				shippingAddress: shippingAddress
			}, true );

			if ( update && 'function' === typeof update.catch ) {
				update.catch( function () {} );
			}
		} ).catch( function () {
			// Lookup failures leave the shopper's entered address untouched.
		} );
	}

	document.body.addEventListener( 'focusout', function ( event ) {
		var target = event.target;
		var customerData;
		var billingAddress;
		var countryCode;
		var postalCode;

		if ( ! target || ! target.matches( '#billing-postcode, #billing_postcode, input[name="billing_postcode"]' ) ) {
			return;
		}

		customerData   = getCustomerData();
		billingAddress = customerData && customerData.billingAddress;
		countryCode    = getInputValue( '#billing-country, select[name="billing_country"]' ) || ( billingAddress && billingAddress.country ) || '';
		postalCode     = String( target.value || '' ).trim();

		if ( ! countryCode || ! postalCode || ! billingAddress ) {
			return;
		}

		lookup(
			countryCode,
			postalCode,
			{
				city: billingAddress.city,
				state: billingAddress.state
			},
			customerData.shippingAddress
		);
	} );
}( window.pcaCheckout || {} ) );
