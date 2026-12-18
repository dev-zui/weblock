( function () {
	'use strict';
	document.querySelectorAll( '[data-wbm-toggle]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var input = document.getElementById( button.getAttribute( 'data-wbm-toggle' ) );
			if ( ! input ) {
				return;
			}
			var show = 'password' === input.type;
			input.type = show ? 'text' : 'password';
			button.innerHTML = show ? '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 4.6A9.5 9.5 0 0 1 12 4.5c6.5 0 10 7.5 10 7.5a17.6 17.6 0 0 1-2.9 3.6M6.6 6.9A16.8 16.8 0 0 0 2 12s3.5 7.5 10 7.5c1.2 0 2.3-.2 3.3-.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m3 3 18 18"/></svg>' : '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
			button.setAttribute( 'aria-label', show ? 'パスワードを隠す' : 'パスワードを表示' );
		} );
	} );
	document.querySelectorAll( '[data-wbm-edit]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var panel = document.getElementById( button.getAttribute( 'data-wbm-edit' ) );
			if ( ! panel ) { return; }
			var willOpen = panel.hidden;
			document.querySelectorAll( '.wbm-edit-panel' ).forEach( function ( p ) { p.hidden = true; } );
			document.querySelectorAll( '[data-wbm-edit]' ).forEach( function ( b ) { b.setAttribute( 'aria-expanded', 'false' ); } );
			if ( willOpen ) {
				panel.hidden = false;
				button.setAttribute( 'aria-expanded', 'true' );
				var first = panel.querySelector( 'input:not([type="hidden"])' );
				if ( first ) { first.focus(); }
			}
		} );
	} );
	document.querySelectorAll( '[data-wbm-cancel]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var panel = button.closest( '.wbm-edit-panel' );
			if ( panel ) { panel.hidden = true; }
			document.querySelectorAll( '[data-wbm-edit]' ).forEach( function ( b ) { b.setAttribute( 'aria-expanded', 'false' ); } );
		} );
	} );
} )();
