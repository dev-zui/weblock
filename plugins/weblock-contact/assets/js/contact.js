( function () {
	'use strict';

	// Client-side validation with Japanese messages.
	document.querySelectorAll( '.wbc-form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			var firstError = null;
			form.querySelectorAll( '.wbc-error--js' ).forEach( function ( el ) { el.remove(); } );
			form.querySelectorAll( '[required]' ).forEach( function ( input ) {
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
