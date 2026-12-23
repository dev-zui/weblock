/**
 * WeBlock Code Highlight — playground front-end behaviour.
 * Tab switching for every .wbpg block on the page: clicking a tab
 * （結果 / HTML / CSS / JS) activates it and shows the matching panel.
 * Code highlighting inside the panels is handled by
 * code-highlight.js (Prism), and the result panel is a sandboxed
 * iframe, so this script only toggles visibility.
 */
( function () {
	function activate( root, name ) {
		var tabs = root.querySelectorAll( '[data-wbpg-tab]' );
		Array.prototype.forEach.call( tabs, function ( tab ) {
			var active = tab.getAttribute( 'data-wbpg-tab' ) === name;
			tab.classList.toggle( 'is-active', active );
			tab.setAttribute( 'aria-selected', active ? 'true' : 'false' );
		} );
		var panels = root.querySelectorAll( '[data-wbpg-panel]' );
		Array.prototype.forEach.call( panels, function ( panel ) {
			if ( panel.getAttribute( 'data-wbpg-panel' ) === name ) {
				panel.removeAttribute( 'hidden' );
			} else {
				panel.setAttribute( 'hidden', '' );
			}
		} );
	}

	function init( root ) {
		root.addEventListener( 'click', function ( event ) {
			var tab = event.target && event.target.closest
				? event.target.closest( '[data-wbpg-tab]' )
				: null;
			if ( tab && root.contains( tab ) ) {
				activate( root, tab.getAttribute( 'data-wbpg-tab' ) );
			}
		} );
	}

	function initAll() {
		var roots = document.querySelectorAll( '[data-wbpg]' );
		Array.prototype.forEach.call( roots, init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}
} )();
