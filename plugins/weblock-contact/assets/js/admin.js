( function () {
	'use strict';
	var body = document.getElementById( 'wbc-fields-body' );
	if ( ! body ) {
		return;
	}
	var template = document.getElementById( 'wbc-field-template' );
	var counter = body.querySelectorAll( '.wbc-field' ).length;

	function items() {
		return Array.prototype.slice.call( body.querySelectorAll( '.wbc-field' ) );
	}
	function inputOf( item, key ) {
		return item.querySelector( '[name$="[' + key + ']"]' );
	}
	function optionsOf( item ) {
		var textarea = inputOf( item, 'options' );
		if ( ! textarea ) {
			return [];
		}
		return textarea.value.split( /\r\n|\r|\n/ ).map( function ( line ) {
			return line.trim();
		} ).filter( function ( line ) {
			return line !== '';
		} );
	}
	// Option values as submitted: for a linked field, the part after
	// the first "|" in "condition | option" lines.
	function optionValuesOf( item ) {
		var link = inputOf( item, 'link_field' );
		var linked = link && link.value !== '';
		var values = [];
		optionsOf( item ).forEach( function ( line ) {
			var value = line;
			if ( linked && line.indexOf( '|' ) !== -1 ) {
				value = line.slice( line.indexOf( '|' ) + 1 ).trim();
			}
			if ( value !== '' && values.indexOf( value ) === -1 ) {
				values.push( value );
			}
		} );
		return values;
	}

	function reindex() {
		items().forEach( function ( item, i ) {
			item.querySelectorAll( '[name]' ).forEach( function ( input ) {
				input.name = input.name.replace( /wbc_fields\[[^\]]+\]/, 'wbc_fields[' + i + ']' );
			} );
		} );
	}

	function setOpen( item, open ) {
		item.classList.toggle( 'is-open', open );
		var panel = item.querySelector( '.wbc-field-panel' );
		if ( panel ) {
			panel.hidden = ! open;
		}
		var toggle = item.querySelector( '.wbc-field-toggle' );
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
	}

	// Header summary + type-dependent settings visibility.
	function refreshItem( item ) {
		var label = inputOf( item, 'label' ).value.trim();
		var name = inputOf( item, 'name' ).value.trim();
		var typeSelect = inputOf( item, 'type' );
		var type = typeSelect.value;

		item.querySelector( '.wbc-field-head__label' ).textContent = label || '（ラベル未設定）';
		var nameEl = item.querySelector( '.wbc-field-head__name' );
		nameEl.textContent = name;
		nameEl.hidden = ! name;
		item.querySelector( '.wbc-field-head__type' ).textContent =
			typeSelect.options[ typeSelect.selectedIndex ].textContent;
		item.querySelector( '.wbc-field-head__required' ).hidden =
			! inputOf( item, 'required' ).checked;
		item.querySelector( '.wbc-field-head__cond' ).hidden =
			! inputOf( item, 'cond_field' ).value;
		item.querySelector( '.wbc-field-head__link' ).hidden =
			! inputOf( item, 'link_field' ).value;

		var hasOptions = type === 'select' || type === 'radio' || type === 'checkbox';
		var hasPlaceholder = type === 'text' || type === 'email' || type === 'tel' || type === 'textarea';
		item.querySelector( '.wbc-setting--options' ).hidden = ! hasOptions;
		item.querySelector( '.wbc-setting--link' ).hidden = ! hasOptions;
		item.querySelector( '.wbc-setting--placeholder' ).hidden = ! hasPlaceholder;
	}

	// Refresh display-condition candidates and initial-value parameter
	// examples from the current builder state.
	function refreshDetails() {
		var all = items();
		var sources = all.filter( function ( item ) {
			var type = inputOf( item, 'type' ).value;
			return type === 'select' || type === 'radio' || type === 'checkbox';
		} );
		all.forEach( function ( item ) {
			var name = inputOf( item, 'name' ).value.trim();
			var type = inputOf( item, 'type' ).value;

			// Condition field/value selects.
			var condField = inputOf( item, 'cond_field' );
			var condValue = inputOf( item, 'cond_value' );
			if ( condField && condValue ) {
				var currentField = condField.value;
				var currentValue = condValue.value;
				condField.innerHTML = '';
				var always = document.createElement( 'option' );
				always.value = '';
				always.textContent = '常に表示';
				condField.appendChild( always );
				var sourceItem = null;
				sources.forEach( function ( source ) {
					var sourceName = inputOf( source, 'name' ).value.trim();
					if ( ! sourceName || source === item ) {
						return;
					}
					var opt = document.createElement( 'option' );
					opt.value = sourceName;
					opt.textContent = inputOf( source, 'label' ).value.trim() || sourceName;
					condField.appendChild( opt );
					if ( sourceName === currentField ) {
						sourceItem = source;
					}
				} );
				condField.value = sourceItem ? currentField : '';
				condValue.innerHTML = '';
				var placeholder = document.createElement( 'option' );
				placeholder.value = '';
				placeholder.textContent = '（選択してください）';
				condValue.appendChild( placeholder );
				if ( sourceItem ) {
					optionValuesOf( sourceItem ).forEach( function ( value ) {
						var opt = document.createElement( 'option' );
						opt.value = value;
						opt.textContent = value;
						condValue.appendChild( opt );
					} );
					condValue.value = currentValue;
				}
				condValue.disabled = ! sourceItem;
			}

			// Linked-options source select + condition value hints.
			var linkField = inputOf( item, 'link_field' );
			if ( linkField ) {
				var currentLink = linkField.value;
				linkField.innerHTML = '';
				var noLink = document.createElement( 'option' );
				noLink.value = '';
				noLink.textContent = '連動しない';
				linkField.appendChild( noLink );
				var linkSourceItem = null;
				sources.forEach( function ( source ) {
					var sourceName = inputOf( source, 'name' ).value.trim();
					if ( ! sourceName || source === item ) {
						return;
					}
					var opt = document.createElement( 'option' );
					opt.value = sourceName;
					opt.textContent = inputOf( source, 'label' ).value.trim() || sourceName;
					linkField.appendChild( opt );
					if ( sourceName === currentLink ) {
						linkSourceItem = source;
					}
				} );
				linkField.value = linkSourceItem ? currentLink : '';
				var hints = item.querySelector( '.wbc-link-hints' );
				var hintList = item.querySelector( '.wbc-link-hint-list' );
				if ( hints && hintList ) {
					hintList.innerHTML = '';
					if ( linkSourceItem ) {
						optionValuesOf( linkSourceItem ).forEach( function ( value ) {
							var code = document.createElement( 'code' );
							code.textContent = value + ' | 選択肢';
							hintList.appendChild( code );
						} );
					}
					hints.hidden = ! linkSourceItem || ! hintList.children.length;
				}
			}

			// Initial-value parameter examples.
			var examples = item.querySelector( '.wbc-param-examples' );
			if ( examples ) {
				examples.innerHTML = '';
				if ( ! name || type === 'file' ) {
					var none = document.createElement( 'span' );
					none.className = 'wbc-detail-text';
					none.textContent = type === 'file' ? '（ファイル添付は対象外）' : '（名前を設定すると表示されます）';
					examples.appendChild( none );
				} else if ( type === 'select' || type === 'radio' || type === 'checkbox' ) {
					var opts = optionValuesOf( item );
					if ( ! opts.length ) {
						var hint = document.createElement( 'span' );
						hint.className = 'wbc-detail-text';
						hint.textContent = '（選択肢を設定すると表示されます）';
						examples.appendChild( hint );
					}
					opts.forEach( function ( value ) {
						var code = document.createElement( 'code' );
						code.textContent = '?wbc_' + name + '=' + encodeURIComponent( value );
						examples.appendChild( code );
					} );
				} else if ( type === 'consent' ) {
					var consent = document.createElement( 'code' );
					consent.textContent = '?wbc_' + name + '=1';
					examples.appendChild( consent );
				} else {
					var generic = document.createElement( 'code' );
					generic.textContent = '?wbc_' + name + '=' + encodeURIComponent( '値' );
					examples.appendChild( generic );
				}
			}

			refreshItem( item );
		} );
	}

	document.getElementById( 'wbc-add-field' ).addEventListener( 'click', function () {
		var html = template.innerHTML.replace( /__INDEX__/g, String( counter++ ) );
		var tmp = document.createElement( 'div' );
		tmp.innerHTML = html;
		var item = tmp.firstElementChild;
		body.appendChild( item );
		reindex();
		refreshDetails();
		setOpen( item, true );
		inputOf( item, 'label' ).focus();
	} );

	var expandAll = document.getElementById( 'wbc-expand-all' );
	if ( expandAll ) {
		expandAll.addEventListener( 'click', function () {
			items().forEach( function ( item ) { setOpen( item, true ); } );
		} );
	}
	var collapseAll = document.getElementById( 'wbc-collapse-all' );
	if ( collapseAll ) {
		collapseAll.addEventListener( 'click', function () {
			items().forEach( function ( item ) { setOpen( item, false ); } );
		} );
	}

	body.addEventListener( 'click', function ( e ) {
		var item = e.target.closest( '.wbc-field' );
		if ( ! item ) {
			return;
		}
		if ( e.target.closest( '.wbc-remove-field' ) ) {
			if ( items().length > 1 ) {
				item.remove();
				reindex();
				refreshDetails();
			}
		} else if ( e.target.closest( '.wbc-move-up' ) ) {
			var prev = item.previousElementSibling;
			if ( prev && prev.classList.contains( 'wbc-field' ) ) {
				body.insertBefore( item, prev );
				reindex();
			}
		} else if ( e.target.closest( '.wbc-move-down' ) ) {
			var next = item.nextElementSibling;
			if ( next && next.classList.contains( 'wbc-field' ) ) {
				body.insertBefore( next, item );
				reindex();
			}
		} else if ( e.target.closest( '.wbc-field-toggle' ) ) {
			setOpen( item, ! item.classList.contains( 'is-open' ) );
		}
	} );

	body.addEventListener( 'input', refreshDetails );
	body.addEventListener( 'change', refreshDetails );

	// Drag and drop reordering via the handle.
	var dragItem = null;
	body.addEventListener( 'mousedown', function ( e ) {
		var handle = e.target.closest( '.wbc-drag' );
		if ( handle ) {
			handle.closest( '.wbc-field' ).setAttribute( 'draggable', 'true' );
		}
	} );
	body.addEventListener( 'dragstart', function ( e ) {
		dragItem = e.target.closest( '.wbc-field' );
		if ( dragItem ) {
			dragItem.classList.add( 'dragging' );
		}
	} );
	body.addEventListener( 'dragend', function () {
		if ( dragItem ) {
			dragItem.classList.remove( 'dragging' );
			dragItem.removeAttribute( 'draggable' );
			dragItem = null;
			reindex();
		}
	} );
	body.addEventListener( 'dragover', function ( e ) {
		e.preventDefault();
		var item = e.target.closest( '.wbc-field' );
		if ( ! item || ! dragItem || item === dragItem ) {
			return;
		}
		var rect = item.getBoundingClientRect();
		var after = ( e.clientY - rect.top ) > rect.height / 2;
		body.insertBefore( dragItem, after ? item.nextElementSibling : item );
	} );

	refreshDetails();
} )();
