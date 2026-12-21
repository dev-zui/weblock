( function () {
	'use strict';
	var body = document.getElementById( 'wbc-fields-body' );
	if ( ! body ) {
		return;
	}
	var template = document.getElementById( 'wbc-field-template' );
	var counter = body.querySelectorAll( '.wbc-field-row' ).length;

	function rows() {
		return Array.prototype.slice.call( body.querySelectorAll( '.wbc-field-row' ) );
	}
	function detailOf( row ) {
		var next = row.nextElementSibling;
		return next && next.classList.contains( 'wbc-field-detail' ) ? next : null;
	}
	function fieldInput( row, key ) {
		return row.querySelector( '[name$="[' + key + ']"]' );
	}
	function detailInput( row, key ) {
		var detail = detailOf( row );
		return detail ? detail.querySelector( '[name$="[' + key + ']"]' ) : null;
	}
	function optionsOf( row ) {
		var textarea = fieldInput( row, 'options' );
		if ( ! textarea ) {
			return [];
		}
		return textarea.value.split( /\r\n|\r|\n/ ).map( function ( line ) {
			return line.trim();
		} ).filter( function ( line ) {
			return line !== '';
		} );
	}

	function reindex() {
		rows().forEach( function ( row, i ) {
			[ row, detailOf( row ) ].forEach( function ( el ) {
				if ( ! el ) {
					return;
				}
				el.querySelectorAll( '[name]' ).forEach( function ( input ) {
					input.name = input.name.replace( /wbc_fields\[[^\]]+\]/, 'wbc_fields[' + i + ']' );
				} );
			} );
		} );
	}

	// Refresh display-condition candidates and initial-value parameter
	// examples from the current builder state.
	function refreshDetails() {
		var all = rows();
		var sources = all.filter( function ( row ) {
			var type = fieldInput( row, 'type' ).value;
			return type === 'select' || type === 'radio' || type === 'checkbox';
		} );
		all.forEach( function ( row ) {
			var name = fieldInput( row, 'name' ).value.trim();
			var type = fieldInput( row, 'type' ).value;

			// Condition field/value selects.
			var condField = detailInput( row, 'cond_field' );
			var condValue = detailInput( row, 'cond_value' );
			if ( condField && condValue ) {
				var currentField = condField.value;
				var currentValue = condValue.value;
				condField.innerHTML = '';
				var always = document.createElement( 'option' );
				always.value = '';
				always.textContent = '常に表示';
				condField.appendChild( always );
				var sourceRow = null;
				sources.forEach( function ( source ) {
					var sourceName = fieldInput( source, 'name' ).value.trim();
					if ( ! sourceName || source === row ) {
						return;
					}
					var opt = document.createElement( 'option' );
					opt.value = sourceName;
					opt.textContent = fieldInput( source, 'label' ).value.trim() || sourceName;
					condField.appendChild( opt );
					if ( sourceName === currentField ) {
						sourceRow = source;
					}
				} );
				condField.value = sourceRow ? currentField : '';
				condValue.innerHTML = '';
				var placeholder = document.createElement( 'option' );
				placeholder.value = '';
				placeholder.textContent = '（選択してください）';
				condValue.appendChild( placeholder );
				if ( sourceRow ) {
					optionsOf( sourceRow ).forEach( function ( value ) {
						var opt = document.createElement( 'option' );
						opt.value = value;
						opt.textContent = value;
						condValue.appendChild( opt );
					} );
					condValue.value = currentValue;
				}
				condValue.disabled = ! sourceRow;
			}

			// Initial-value parameter examples.
			var detail = detailOf( row );
			var examples = detail ? detail.querySelector( '.wbc-param-examples' ) : null;
			if ( examples ) {
				examples.innerHTML = '';
				if ( ! name || type === 'file' ) {
					var none = document.createElement( 'span' );
					none.className = 'wbc-detail-text';
					none.textContent = type === 'file' ? '（ファイル添付は対象外）' : '（名前を設定すると表示されます）';
					examples.appendChild( none );
				} else if ( type === 'select' || type === 'radio' || type === 'checkbox' ) {
					var opts = optionsOf( row );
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
		} );
	}

	document.getElementById( 'wbc-add-field' ).addEventListener( 'click', function () {
		var html = template.innerHTML.replace( /__INDEX__/g, String( counter++ ) );
		var tmp = document.createElement( 'tbody' );
		tmp.innerHTML = html;
		while ( tmp.firstElementChild ) {
			body.appendChild( tmp.firstElementChild );
		}
		reindex();
		refreshDetails();
	} );

	body.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '.wbc-field-row' );
		if ( ! row ) {
			return;
		}
		var detail = detailOf( row );
		if ( e.target.closest( '.wbc-remove-field' ) ) {
			if ( rows().length > 1 ) {
				if ( detail ) {
					detail.remove();
				}
				row.remove();
				reindex();
				refreshDetails();
			}
		} else if ( e.target.closest( '.wbc-move-up' ) ) {
			var prevDetail = row.previousElementSibling;
			var prevRow = prevDetail ? prevDetail.previousElementSibling : null;
			if ( prevRow && prevRow.classList.contains( 'wbc-field-row' ) ) {
				body.insertBefore( row, prevRow );
				if ( detail ) {
					body.insertBefore( detail, prevRow );
				}
				reindex();
			}
		} else if ( e.target.closest( '.wbc-move-down' ) ) {
			var nextRow = detail ? detail.nextElementSibling : row.nextElementSibling;
			var nextDetail = nextRow ? detailOf( nextRow ) : null;
			if ( nextRow && nextRow.classList.contains( 'wbc-field-row' ) ) {
				var after = nextDetail ? nextDetail.nextElementSibling : nextRow.nextElementSibling;
				body.insertBefore( row, after );
				if ( detail ) {
					body.insertBefore( detail, after );
				}
				reindex();
			}
		}
	} );

	body.addEventListener( 'input', refreshDetails );
	body.addEventListener( 'change', refreshDetails );

	// Drag and drop reordering via the handle (moves the detail row along).
	var dragRow = null;
	body.addEventListener( 'mousedown', function ( e ) {
		var handle = e.target.closest( '.wbc-drag' );
		if ( handle ) {
			handle.closest( '.wbc-field-row' ).setAttribute( 'draggable', 'true' );
		}
	} );
	body.addEventListener( 'dragstart', function ( e ) {
		dragRow = e.target.closest( '.wbc-field-row' );
		if ( dragRow ) {
			dragRow.classList.add( 'dragging' );
		}
	} );
	body.addEventListener( 'dragend', function () {
		if ( dragRow ) {
			dragRow.classList.remove( 'dragging' );
			dragRow.removeAttribute( 'draggable' );
			dragRow = null;
			reindex();
		}
	} );
	body.addEventListener( 'dragover', function ( e ) {
		e.preventDefault();
		var target = e.target.closest( '.wbc-field-row, .wbc-field-detail' );
		if ( ! target || ! dragRow ) {
			return;
		}
		var row = target.classList.contains( 'wbc-field-row' ) ? target : target.previousElementSibling;
		if ( ! row || row === dragRow ) {
			return;
		}
		var rect = row.getBoundingClientRect();
		var after = ( e.clientY - rect.top ) > rect.height / 2;
		var detail = detailOf( dragRow );
		var rowDetail = detailOf( row );
		var before = after ? ( rowDetail ? rowDetail.nextElementSibling : row.nextElementSibling ) : row;
		body.insertBefore( dragRow, before );
		if ( detail ) {
			body.insertBefore( detail, before );
		}
	} );

	refreshDetails();
} )();
