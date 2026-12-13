/**
 * WooCommerce Min Max Quantity - quantity input validation.
 * Shows a localized message and blocks submit when the value is out of range.
 */
( function () {
	'use strict';

	var data = window.wcmmqData || {};

	function validate( input ) {
		var value = input.value;
		var min = parseInt( input.getAttribute( 'min' ), 10 );
		var max = parseInt( input.getAttribute( 'max' ), 10 );
		var message = '';

		if ( '' !== value ) {
			var number = Number( value );
			if ( ! Number.isInteger( number ) ) {
				message = data.invalid || '';
			} else if ( min > 0 && number < min ) {
				message = ( data.min || '' ).replace( '%s', min );
			} else if ( max > 0 && number > max ) {
				message = ( data.max || '' ).replace( '%s', max );
			}
		}

		input.setCustomValidity( message );
		return message;
	}

	document.addEventListener( 'input', function ( event ) {
		if ( event.target.matches && event.target.matches( 'input.wcmmq-qty' ) ) {
			validate( event.target );
		}
	} );

	document.addEventListener( 'change', function ( event ) {
		if ( event.target.matches && event.target.matches( 'input.wcmmq-qty' ) ) {
			if ( validate( event.target ) && event.target.reportValidity ) {
				event.target.reportValidity();
			}
		}
	} );
}() );
