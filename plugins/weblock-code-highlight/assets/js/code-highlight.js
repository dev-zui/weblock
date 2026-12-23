/**
 * WeBlock Code Highlight — front-end behaviour.
 * Runs Prism highlighting for every .wbcode block on the page and
 * wires up the copy buttons (Clipboard API with an execCommand
 * fallback). Prism's own auto-highlight is disabled so each block
 * is highlighted exactly once, here.
 */
( function () {
	if ( window.Prism ) {
		window.Prism.manual = true;
	}

	function highlightAll() {
		if ( ! window.Prism ) {
			return;
		}
		var codes = document.querySelectorAll( '.wbcode pre.wbcode__pre > code' );
		Array.prototype.forEach.call( codes, function ( code ) {
			window.Prism.highlightElement( code );
		} );
	}

	function setCopied( button ) {
		if ( button.getAttribute( 'data-wbcode-done' ) ) {
			return;
		}
		var original = button.textContent;
		button.setAttribute( 'data-wbcode-done', '1' );
		button.textContent = 'コピーしました';
		window.setTimeout( function () {
			button.textContent = original;
			button.removeAttribute( 'data-wbcode-done' );
		}, 2000 );
	}

	function fallbackCopy( text, button ) {
		var area = document.createElement( 'textarea' );
		area.value = text;
		area.setAttribute( 'readonly', '' );
		area.style.position = 'absolute';
		area.style.left = '-9999px';
		document.body.appendChild( area );
		area.select();
		try {
			if ( document.execCommand( 'copy' ) ) {
				setCopied( button );
			}
		} catch ( e ) {
			// Clipboard unavailable: leave the button label unchanged.
		}
		document.body.removeChild( area );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target && event.target.closest
			? event.target.closest( '[data-wbcode-copy]' )
			: null;
		if ( ! button ) {
			return;
		}
		// Inside a playground panel, copy that panel's code only;
		// anywhere else, copy the code of the enclosing .wbcode box.
		var wrap = button.closest( '[data-wbpg-panel]' ) || button.closest( '.wbcode' );
		var code = wrap ? wrap.querySelector( 'pre.wbcode__pre > code' ) : null;
		if ( ! code ) {
			return;
		}
		var text = code.textContent;
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then(
				function () { setCopied( button ); },
				function () { fallbackCopy( text, button ); }
			);
		} else {
			fallbackCopy( text, button );
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', highlightAll );
	} else {
		highlightAll();
	}
} )();
