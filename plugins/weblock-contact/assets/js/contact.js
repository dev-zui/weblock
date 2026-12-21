( function () {
	'use strict';

	// Conditional display: show a field only when its condition field
	// holds the configured value. Hidden fields are disabled so they are
	// neither submitted nor required (the server excludes them too).
	document.querySelectorAll( '.wbc-form' ).forEach( function ( form ) {
		var conditional = form.querySelectorAll( '.wbc-field[data-wbc-cond-field]' );
		if ( ! conditional.length ) {
			return;
		}
		function sourceValues( name ) {
			var values = [];
			form.querySelectorAll( '[name="wbc[' + name + ']"], [name="wbc[' + name + '][]"]' ).forEach( function ( input ) {
				if ( input.type === 'radio' || input.type === 'checkbox' ) {
					if ( input.checked ) {
						values.push( input.value );
					}
				} else {
					values.push( input.value );
				}
			} );
			return values;
		}
		function refresh() {
			// Repeat so chained conditions settle in one pass.
			for ( var pass = 0; pass <= conditional.length; pass++ ) {
				var changed = false;
				conditional.forEach( function ( fieldEl ) {
					var sourceName = fieldEl.getAttribute( 'data-wbc-cond-field' );
					var sourceEl = form.querySelector( '.wbc-field[data-wbc-field="' + sourceName + '"]' );
					var met = false;
					if ( sourceEl && ! sourceEl.hidden ) {
						met = sourceValues( sourceName ).indexOf( fieldEl.getAttribute( 'data-wbc-cond-value' ) ) !== -1;
					}
					if ( fieldEl.hidden === met ) {
						fieldEl.hidden = ! met;
						changed = true;
					}
					fieldEl.querySelectorAll( 'input, select, textarea' ).forEach( function ( input ) {
						input.disabled = ! met;
					} );
				} );
				if ( ! changed ) {
					break;
				}
			}
		}
		form.addEventListener( 'change', refresh );
		form.addEventListener( 'input', refresh );
		refresh();
	} );

	// Client-side validation with Japanese messages.
	document.querySelectorAll( '.wbc-form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			var firstError = null;
			form.querySelectorAll( '.wbc-error--js' ).forEach( function ( el ) { el.remove(); } );
			form.querySelectorAll( '[required]' ).forEach( function ( input ) {
				if ( input.disabled || input.closest( '.wbc-field[hidden]' ) ) {
					return;
				}
				var empty = false;
				if ( input.type === 'checkbox' || input.type === 'radio' ) {
					var group = form.querySelectorAll( 'input[name="' + input.name + '"]:checked' );
					empty = group.length === 0;
				} else if ( input.type === 'file' ) {
					empty = ! input.files || input.files.length === 0;
				} else {
					empty = ! input.value.trim();
				}
				if ( empty && ! firstError ) {
					firstError = input;
				}
			} );
			form.querySelectorAll( 'input[type="email"]' ).forEach( function ( input ) {
				if ( input.value && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( input.value ) && ! firstError ) {
					firstError = input;
				}
			} );
			if ( firstError ) {
				e.preventDefault();
				var msg = document.createElement( 'p' );
				msg.className = 'wbc-error wbc-error--js';
				msg.textContent = '必須項目を入力してください。メールアドレスの形式もご確認ください。';
				form.insertBefore( msg, form.firstChild );
				firstError.focus();
				firstError.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		} );
	} );

	// reCAPTCHA v3: fetch a token on load and refresh before submit.
	document.querySelectorAll( '.wbc-recaptcha-v3' ).forEach( function ( hidden ) {
		var siteKey = hidden.getAttribute( 'data-sitekey' );
		function refresh() {
			if ( window.grecaptcha && window.grecaptcha.execute ) {
				window.grecaptcha.ready( function () {
					window.grecaptcha.execute( siteKey, { action: 'weblock_contact' } ).then( function ( token ) {
						hidden.value = token;
					} );
				} );
			}
		}
		refresh();
		setInterval( refresh, 90000 );
		var form = hidden.closest( 'form' );
		if ( form ) {
			form.addEventListener( 'submit', refresh );
		}
	} );
} )();
