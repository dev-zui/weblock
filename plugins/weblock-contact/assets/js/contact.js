( function () {
	'use strict';

	// Conditional display + linked options.
	// Conditional display: show a field only when its condition field
	// holds the configured value. Linked options: show only the options
	// whose data-wbc-cond matches the link source field's value (options
	// without the attribute are common to every value); when no option
	// is available the field itself is hidden. Hidden fields are
	// disabled so they are neither submitted nor required (the server
	// excludes them too).
	document.querySelectorAll( '.wbc-form' ).forEach( function ( form ) {
		var conditional = form.querySelectorAll( '.wbc-field[data-wbc-cond-field], .wbc-field[data-wbc-link-field]' );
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
				} else if ( input.value !== '' ) {
					values.push( input.value );
				}
			} );
			return values;
		}
		function fieldElOf( name ) {
			return form.querySelector( '.wbc-field[data-wbc-field="' + name + '"]' );
		}
		// Filter a linked field's options/choices to the source values.
		// Returns { available: count, cleared: whether a selection was reset }.
		function filterOptions( fieldEl, values, clearInvalid ) {
			var available = 0;
			var cleared = false;
			fieldEl.querySelectorAll( 'select' ).forEach( function ( select ) {
				var options = Array.prototype.slice.call( select.options );
				options.forEach( function ( option ) {
					if ( option.value === '' ) {
						option.hidden = false;
						option.disabled = false;
						return;
					}
					var cond = option.getAttribute( 'data-wbc-cond' );
					var ok = cond === null || values.indexOf( cond ) !== -1;
					option.hidden = ! ok;
					option.disabled = ! ok;
					if ( ok ) {
						available++;
					}
				} );
				if ( clearInvalid && select.value !== '' ) {
					var current = select.options[ select.selectedIndex ];
					if ( ! current || current.disabled ) {
						// The same value may exist in the new group too
						// (duplicate option values across groups).
						var match = null;
						options.forEach( function ( option ) {
							if ( ! match && ! option.disabled && option.value === select.value ) {
								match = option;
							}
						} );
						select.selectedIndex = match ? match.index : 0;
						cleared = true;
					}
				}
			} );
			fieldEl.querySelectorAll( '.wbc-choices label' ).forEach( function ( label ) {
				var cond = label.getAttribute( 'data-wbc-cond' );
				var ok = cond === null || values.indexOf( cond ) !== -1;
				label.hidden = ! ok;
				if ( ok ) {
					available++;
				}
				var input = label.querySelector( 'input' );
				if ( input ) {
					input.disabled = ! ok;
					if ( clearInvalid && ! ok && input.checked ) {
						input.checked = false;
						cleared = true;
					}
				}
			} );
			return { available: available, cleared: cleared };
		}
		function refresh() {
			// Repeat so chained conditions/links settle in one pass.
			for ( var pass = 0; pass <= conditional.length; pass++ ) {
				var changed = false;
				conditional.forEach( function ( fieldEl ) {
					var met = true;
					var condName = fieldEl.getAttribute( 'data-wbc-cond-field' );
					if ( condName ) {
						var condEl = fieldElOf( condName );
						met = !! condEl && ! condEl.hidden &&
							sourceValues( condName ).indexOf( fieldEl.getAttribute( 'data-wbc-cond-value' ) ) !== -1;
					}
					var linkName = fieldEl.getAttribute( 'data-wbc-link-field' );
					if ( linkName ) {
						var linkEl = fieldElOf( linkName );
						var linkValues = linkEl && ! linkEl.hidden ? sourceValues( linkName ) : [];
						// First pass only counts availability; invalid
						// selections are cleared once visibility is known,
						// so hiding a field keeps its selection for later.
						var filtered = filterOptions( fieldEl, linkValues, false );
						if ( ! linkEl || linkEl.hidden || filtered.available === 0 ) {
							met = false;
						}
						if ( met && filterOptions( fieldEl, linkValues, true ).cleared ) {
							changed = true;
						}
					}
					if ( fieldEl.hidden === met ) {
						fieldEl.hidden = ! met;
						changed = true;
					}
					fieldEl.querySelectorAll( 'input, select, textarea' ).forEach( function ( input ) {
						if ( ! met ) {
							input.disabled = true;
						} else if ( linkName && input.closest( '.wbc-choices label' ) ) {
							// Choice inputs keep the availability state
							// set by filterOptions above.
							input.disabled = input.closest( '.wbc-choices label' ).hidden;
						} else {
							input.disabled = false;
						}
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
