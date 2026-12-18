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
			button.textContent = show ? '隠す' : '表示';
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
