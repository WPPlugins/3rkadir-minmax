/**
 * 3rkadir-MinMax - settings panel behaviour (steppers, search, unsaved changes).
 *
 * @package R3MM
 * @author  3rkadir <https://github.com/3rkadir>
 */
( function () {
	'use strict';

	var form = document.getElementById( 'r3mm-form' );
	if ( ! form ) {
		return;
	}
	var dirtyEl = document.getElementById( 'r3mm-dirty' );
	var saving = false;

	function inputs( scope ) {
		return Array.prototype.slice.call( scope.querySelectorAll( 'input[data-initial]' ) );
	}

	function differs( input ) {
		return input.value !== input.getAttribute( 'data-initial' );
	}

	function refresh() {
		var any = inputs( form ).some( differs );
		dirtyEl.hidden = ! any;
		Array.prototype.forEach.call( form.querySelectorAll( '.r3mm-row' ), function ( row ) {
			var ins = inputs( row );
			row.classList.toggle( 'is-changed', ins.some( differs ) );
			row.classList.toggle( 'has-rule', ins.some( function ( i ) {
				return ( parseInt( i.value, 10 ) || 0 ) > 0;
			} ) );
		} );
	}

	function fire( input ) {
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	form.addEventListener( 'input', refresh );

	form.addEventListener( 'click', function ( e ) {
		var step = e.target.closest( '[data-step]' );
		if ( step ) {
			var input = step.parentNode.querySelector( 'input' );
			var v = Math.max( 0, ( parseInt( input.value, 10 ) || 0 ) + parseInt( step.getAttribute( 'data-step' ), 10 ) );
			input.value = v > 0 ? String( v ) : '';
			fire( input );
			return;
		}
		var clear = e.target.closest( '.r3mm-clear' );
		if ( clear ) {
			inputs( clear.closest( 'tr' ) ).forEach( function ( i ) {
				i.value = '';
				fire( i );
			} );
		}
	} );

	var search = document.getElementById( 'r3mm-search' );
	var empty = document.getElementById( 'r3mm-empty' );
	if ( search ) {
		search.addEventListener( 'input', function () {
			var q = search.value.trim().toLowerCase(), shown = 0;
			Array.prototype.forEach.call( document.querySelectorAll( '#r3mm-rows .r3mm-row' ), function ( row ) {
				var ok = '' === q || row.getAttribute( 'data-name' ).indexOf( q ) >= 0;
				row.hidden = ! ok;
				shown += ok ? 1 : 0;
			} );
			if ( empty ) {
				empty.hidden = shown > 0;
			}
		} );
		// Prevent Enter in the search box from submitting the form.
		search.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
			}
		} );
	}

	form.addEventListener( 'submit', function () {
		saving = true;
	} );

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( ! saving && inputs( form ).some( differs ) ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	refresh();
}() );
