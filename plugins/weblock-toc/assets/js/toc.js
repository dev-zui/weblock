( function () {
	'use strict';

	function initToc( toc ) {
		var offset = parseInt( toc.getAttribute( 'data-wbtoc-offset' ) || '80', 10 );
		var adminBar = document.getElementById( 'wpadminbar' );
		if ( adminBar ) {
			offset += adminBar.offsetHeight;
		}
		var smooth = '1' === toc.getAttribute( 'data-wbtoc-smooth' );
		var highlight = '1' === toc.getAttribute( 'data-wbtoc-highlight' );
		var body = toc.querySelector( '.wbtoc__body' );
		var toggle = toc.querySelector( '.wbtoc__toggle' );

		/* Open / close with a smooth height animation. */
		if ( toggle && body ) {
			toggle.addEventListener( 'click', function () {
				var isClosed = toc.classList.contains( 'is-closed' );
				if ( isClosed ) {
					toc.classList.remove( 'is-closed' );
					toggle.setAttribute( 'aria-expanded', 'true' );
					body.hidden = false;
					var target = body.scrollHeight;
					body.style.height = '0px';
					body.style.opacity = '0';
					requestAnimationFrame( function () {
						body.style.height = target + 'px';
						body.style.opacity = '1';
					} );
					window.setTimeout( function () {
						body.style.height = '';
						body.style.opacity = '';
					}, 320 );
				} else {
					toc.classList.add( 'is-closed' );
					toggle.setAttribute( 'aria-expanded', 'false' );
					body.style.height = body.scrollHeight + 'px';
					body.style.opacity = '1';
					requestAnimationFrame( function () {
						body.style.height = '0px';
						body.style.opacity = '0';
					} );
					window.setTimeout( function () {
						body.hidden = true;
						body.style.height = '';
						body.style.opacity = '';
					}, 320 );
				}
			} );
		}

		var links = Array.prototype.slice.call( toc.querySelectorAll( '.wbtoc__link' ) );
		var linkById = {};
		links.forEach( function ( link ) {
			linkById[ link.getAttribute( 'data-wbtoc-target' ) ] = link;
		} );

		/* Smooth scrolling with header offset. */
		links.forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				var id = link.getAttribute( 'data-wbtoc-target' );
				var heading = id ? document.getElementById( id ) : null;
				if ( ! heading ) {
					return;
				}
				event.preventDefault();
				var top = heading.getBoundingClientRect().top + window.pageYOffset - offset;
				window.scrollTo( {
					top: Math.max( 0, top ),
					behavior: smooth ? 'smooth' : 'auto'
				} );
				if ( window.history && window.history.pushState ) {
					window.history.pushState( null, '', '#' + id );
				}
				heading.setAttribute( 'tabindex', '-1' );
				heading.focus( { preventScroll: true } );
			} );
		} );

		/* Scroll-spy highlight via IntersectionObserver. */
		if ( highlight && 'IntersectionObserver' in window ) {
			var headings = links
				.map( function ( link ) {
					return document.getElementById( link.getAttribute( 'data-wbtoc-target' ) );
				} )
				.filter( Boolean );
			var visible = {};
			var observer = new IntersectionObserver(
				function ( entries ) {
					entries.forEach( function ( entry ) {
						visible[ entry.target.id ] = entry.isIntersecting;
					} );
					var current = null;
					headings.forEach( function ( heading ) {
						if ( visible[ heading.id ] ) {
							current = heading.id;
						}
					} );
					if ( ! current ) {
						// Fall back to the last heading above the viewport top.
						var line = window.pageYOffset + offset + Math.round( window.innerHeight * 0.35 );
						headings.forEach( function ( heading ) {
							var top = heading.getBoundingClientRect().top + window.pageYOffset;
							if ( top <= line ) {
								current = heading.id;
							}
						} );
					}
					links.forEach( function ( link ) {
						link.classList.toggle(
							'is-active',
							link.getAttribute( 'data-wbtoc-target' ) === current
						);
					} );
				},
				{
					rootMargin: '-' + offset + 'px 0px -55% 0px',
					threshold: 0
				}
			);
			headings.forEach( function ( heading ) {
				observer.observe( heading );
			} );
		}
	}

	document.querySelectorAll( '.wbtoc' ).forEach( initToc );
} )();
