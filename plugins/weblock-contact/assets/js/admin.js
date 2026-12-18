( function () {
	'use strict';
	var body = document.getElementById( 'wbc-fields-body' );
	if ( ! body ) {
		return;
	}
	var template = document.getElementById( 'wbc-field-template' );
	var counter = body.querySelectorAll( '.wbc-field-row' ).length;

	function reindex() {
		body.querySelectorAll( '.wbc-field-row' ).forEach( function ( row, i ) {
			row.querySelectorAll( '[name]' ).forEach( function ( input ) {
				input.name = input.name.replace( /wbc_fields\[[^\]]+\]/, 'wbc_fields[' + i + ']' );
			} );
		} );
	}

	document.getElementById( 'wbc-add-field' ).addEventListener( 'click', function () {
		var html = template.innerHTML.replace( /__INDEX__/g, String( counter++ ) );
		var tmp = document.createElement( 'tbody' );
		tmp.innerHTML = html;
		body.appendChild( tmp.firstElementChild );
		reindex();
	} );

	body.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '.wbc-field-row' );
		if ( ! row ) {
			return;
		}
		if ( e.target.closest( '.wbc-remove-field' ) ) {
			if ( body.querySelectorAll( '.wbc-field-row' ).length > 1 ) {
				row.remove();
				reindex();
			}
		} else if ( e.target.closest( '.wbc-move-up' ) && row.previousElementSibling ) {
			body.insertBefore( row, row.previousElementSibling );
			reindex();
		} else if ( e.target.closest( '.wbc-move-down' ) && row.nextElementSibling ) {
			body.insertBefore( row.nextElementSibling, row );
			reindex();
		}
	} );

	// Drag and drop reordering via the handle.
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
		var row = e.target.closest( '.wbc-field-row' );
		if ( ! row || ! dragRow || row === dragRow ) {
			return;
		}
		var rect = row.getBoundingClientRect();
		var after = ( e.clientY - rect.top ) > rect.height / 2;
		body.insertBefore( dragRow, after ? row.nextElementSibling : row );
	} );
} )();
