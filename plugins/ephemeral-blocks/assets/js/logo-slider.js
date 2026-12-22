/**
 * WeBlock Block Library - logo slider front-end helper.
 *
 * The saved markup already contains each logo set twice, so the loop
 * runs on CSS alone. This script only tops each track up: when one
 * set is narrower than the viewport it clones the set until the
 * track covers the viewport plus one set, then points the CSS
 * animation at exactly one set width. That keeps the infinite loop
 * seamless no matter how few logos there are, and keeps the speed
 * (px per second) constant regardless of the logo count.
 *
 * Multi-row blocks hold one .eb-logo-slider__row per row, each with
 * its own direction class and data-eb-logo-speed, and every row is
 * set up independently. Single-row blocks saved by earlier versions
 * have no row wrapper; the slider element itself is then the row,
 * so their markup keeps working unchanged.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia
		&& window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function rowsOf( slider ) {
		var rows = slider.querySelectorAll( '.eb-logo-slider__row' );
		return rows.length ? Array.prototype.slice.call( rows ) : [ slider ];
	}

	function setupRow( slider, row ) {
		var viewport = row.querySelector( '.eb-logo-slider__viewport' );
		var track = row.querySelector( '.eb-logo-slider__track' );
		if ( ! viewport || ! track ) {
			return;
		}
		var set = track.querySelector( '.eb-logo-slider__set' );
		if ( ! set || ! set.children.length ) {
			return;
		}

		var setWidth = set.getBoundingClientRect().width;
		var viewWidth = viewport.clientWidth;
		if ( ! setWidth || ! viewWidth ) {
			return; /* Images not laid out yet; load handlers retry. */
		}
		if ( Math.abs( setWidth - ( row._ebLogoSetWidth || 0 ) ) < 1
			&& row.classList.contains( 'is-animating' ) ) {
			return; /* Nothing changed; do not restart the loop. */
		}
		row._ebLogoSetWidth = setWidth;

		/* Rebuild clones: keep the first set, drop the rest. */
		while ( track.children.length > 1 ) {
			track.removeChild( track.lastElementChild );
		}
		var repeats = Math.max( 2, Math.ceil( ( viewWidth + setWidth ) / setWidth ) );
		for ( var i = 1; i < repeats; i++ ) {
			var clone = set.cloneNode( true );
			clone.setAttribute( 'aria-hidden', 'true' );
			var links = clone.querySelectorAll( 'a' );
			for ( var j = 0; j < links.length; j++ ) {
				links[ j ].setAttribute( 'tabindex', '-1' );
			}
			var imgs = clone.querySelectorAll( 'img' );
			for ( var k = 0; k < imgs.length; k++ ) {
				imgs[ k ].setAttribute( 'alt', '' );
			}
			track.appendChild( clone );
		}

		var speed = parseFloat( row.getAttribute( 'data-eb-logo-speed' ) )
			|| parseFloat( slider.getAttribute( 'data-eb-logo-speed' ) )
			|| 60;
		track.style.setProperty( '--eb-logo-shift', setWidth + 'px' );
		track.style.setProperty( '--eb-logo-duration', ( setWidth / speed ) + 's' );

		if ( reduceMotion ) {
			return;
		}
		/* Start (or restart) after layout so mobile browsers do not
		 * drop the layer: force reflow, then add the class. */
		row.classList.remove( 'is-animating' );
		void track.offsetWidth;
		window.requestAnimationFrame( function () {
			row.classList.add( 'is-animating' );
		} );
	}

	function setup( slider ) {
		/* Break out to the real viewport width (100vw would include
		 * the scrollbar and cause a horizontal scroll). */
		slider.style.setProperty(
			'--eb-logo-vw',
			document.documentElement.clientWidth + 'px'
		);
		rowsOf( slider ).forEach( function ( row ) {
			setupRow( slider, row );
		} );
	}

	function init() {
		var sliders = document.querySelectorAll( '.eb-logo-slider' );
		if ( ! sliders.length ) {
			return;
		}

		var timer = null;
		function schedule() {
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				sliders.forEach( setup );
			}, 120 );
		}

		sliders.forEach( function ( slider ) {
			/* Broken logos disappear instead of leaving a gap, and
			 * every loaded logo can change the set width. */
			slider.addEventListener( 'error', function ( event ) {
				var img = event.target;
				if ( img && 'IMG' === img.tagName ) {
					var item = img.closest( '.eb-logo-slider__item' );
					if ( item ) {
						item.style.display = 'none';
					}
					rowsOf( slider ).forEach( function ( row ) {
						row._ebLogoSetWidth = 0;
					} );
					schedule();
				}
			}, true );
			slider.addEventListener( 'load', function ( event ) {
				if ( event.target && 'IMG' === event.target.tagName ) {
					schedule();
				}
			}, true );
		} );

		window.addEventListener( 'resize', function () {
			sliders.forEach( function ( slider ) {
				rowsOf( slider ).forEach( function ( row ) {
					row._ebLogoSetWidth = 0;
				} );
			} );
			schedule();
		} );
		window.addEventListener( 'load', schedule );

		/* Mobile browsers sometimes stop painting the layer after a
		 * tab switch; restart the animation when we come back. */
		document.addEventListener( 'visibilitychange', function () {
			if ( 'visible' !== document.visibilityState || reduceMotion ) {
				return;
			}
			sliders.forEach( function ( slider ) {
				rowsOf( slider ).forEach( function ( row ) {
					var track = row.querySelector( '.eb-logo-slider__track' );
					if ( ! track || ! row.classList.contains( 'is-animating' ) ) {
						return;
					}
					row.classList.remove( 'is-animating' );
					void track.offsetWidth;
					row.classList.add( 'is-animating' );
				} );
			} );
		} );

		sliders.forEach( setup );
		/* One delayed pass, like the original custom HTML, so the
		 * browser has real widths before the loop starts moving. */
		window.setTimeout( function () {
			sliders.forEach( setup );
		}, 300 );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
