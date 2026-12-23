/**
 * WeBlock Custom Fields: block editor integration (0.0.15).
 *
 * Registers every wbcf/* block defined by a field group
 * (definitions are localised from PHP as window.wbcfBlockDefs).
 * Blocks are dynamic: save() returns null and PHP renders the
 * front end. In the editor, "preview" shows the server render,
 * "edit" shows the field form, "auto" switches by selection.
 *
 * Field controls cover the scalar / choice / media types
 * directly. Container types (repeater, flexible content, group,
 * clone) and reference types (post object, relationship, user,
 * taxonomy) use pragmatic fallbacks (JSON / ID input) so values
 * still round-trip; their rich pickers remain the classic
 * metabox UI for post-attached fields.
 */
( function () {
	'use strict';

	if ( ! window.wp || ! wp.blocks || ! wp.element || ! window.wbcfBlockDefs ) {
		return;
	}
	var defs = ( window.wbcfBlockDefs && window.wbcfBlockDefs.blocks ) || [];
	if ( ! defs.length ) {
		return;
	}

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var components = wp.components || {};
	var blockEditor = wp.blockEditor || wp.editor || {};
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var SelectControl = components.SelectControl;
	var RadioControl = components.RadioControl;
	var CheckboxControl = components.CheckboxControl;
	var ToggleControl = components.ToggleControl;
	var RangeControl = components.RangeControl;
	var Button = components.Button;
	var ServerSideRender = null;
	if ( wp.serverSideRender ) {
		ServerSideRender = wp.serverSideRender.default || wp.serverSideRender.ServerSideRender || null;
	}

	function toIntList( value ) {
		if ( Array.isArray( value ) ) {
			return value.map( function ( v ) { return parseInt( v, 10 ); } ).filter( function ( v ) { return ! isNaN( v ) && v > 0; } );
		}
		if ( typeof value === 'string' && value !== '' ) {
			return value.split( ',' ).map( function ( v ) { return parseInt( v, 10 ); } ).filter( function ( v ) { return ! isNaN( v ) && v > 0; } );
		}
		if ( typeof value === 'number' && value > 0 ) {
			return [ value ];
		}
		return [];
	}

	/**
	 * JSON text control for container field types. Keeps the raw
	 * text in local state and only commits valid JSON.
	 */
	function JsonFieldControl( props ) {
		var state = useState( null );
		var text = state[0];
		var setText = state[1];
		var current = ( props.value === undefined || props.value === null ) ? '' : JSON.stringify( props.value, null, 2 );
		var shown = text === null ? current : text;
		useEffect( function () { setText( null ); }, [ current ] );
		return el( TextareaControl, {
			label: props.label,
			help: props.help,
			rows: 6,
			value: shown,
			onChange: function ( next ) {
				setText( next );
				try {
					props.onChange( JSON.parse( next ) );
				} catch ( e ) {
					// Invalid JSON while typing: keep the text,
					// do not touch the attribute yet.
				}
			},
			onBlur: function () { setText( null ); }
		} );
	}

	function mediaControl( field, value, onChange ) {
		var MediaUpload = blockEditor.MediaUpload;
		var MediaUploadCheck = blockEditor.MediaUploadCheck;
		if ( ! MediaUpload || ! MediaUploadCheck ) {
			return el( TextControl, {
				label: field.label + '（ID）',
				value: value || '',
				onChange: function ( next ) { onChange( parseInt( next, 10 ) || 0 ); }
			} );
		}
		var isGallery = field.type === 'gallery';
		var ids = isGallery ? toIntList( value ) : [];
		var singleId = ! isGallery && value ? parseInt( value, 10 ) : 0;
		return el( MediaUploadCheck, null,
			el( MediaUpload, {
				onSelect: function ( media ) {
					if ( isGallery ) {
						var list = Array.isArray( media ) ? media : [ media ];
						onChange( list.map( function ( m ) { return m.id; } ) );
					} else {
						onChange( media && media.id ? media.id : 0 );
					}
				},
				allowedTypes: field.type === 'image' || isGallery ? [ 'image' ] : null,
				multiple: isGallery,
				gallery: isGallery,
				value: isGallery ? ids : singleId,
				render: function ( renderProps ) {
					var label;
					if ( isGallery ) {
						label = ids.length ? '画像を編集（' + ids.length + '件）' : '画像を選択';
					} else {
						label = singleId ? ( field.type === 'image' ? '画像を変更（ID: ' : 'ファイルを変更（ID: ' ) + singleId + '）' : ( field.type === 'image' ? '画像を選択' : 'ファイルを選択' );
					}
					var children = [
						el( Button, { key: 'pick', isSecondary: true, onClick: renderProps.open }, label )
					];
					if ( singleId || ids.length ) {
						children.push( el( Button, {
							key: 'clear',
							isLink: true,
							onClick: function () { onChange( isGallery ? [] : 0 ); }
						}, 'クリア' ) );
					}
					return el( 'div', { key: field.name }, el( 'p', { style: { marginBottom: '4px' } }, field.label ), children );
				}
			} )
		);
	}

	function fieldControl( field, value, onChange ) {
		var label = field.label + ( field.required ? ' *' : '' );
		var help = field.instructions || undefined;
		var choices = field.choices || [];
		switch ( field.type ) {
			case 'textarea':
			case 'wysiwyg':
				return el( TextareaControl, {
					label: label, help: help, rows: field.rows || 5,
					value: value || '',
					onChange: function ( next ) { onChange( next ); }
				} );
			case 'number':
				return el( TextControl, {
					label: label, help: help, type: 'number',
					value: ( value === undefined || value === null ) ? '' : value,
					min: field.min !== '' ? field.min : undefined,
					max: field.max !== '' ? field.max : undefined,
					step: field.step !== '' ? field.step : undefined,
					onChange: function ( next ) { onChange( next === '' ? undefined : parseFloat( next ) ); }
				} );
			case 'range':
				if ( RangeControl ) {
					var min = field.min !== '' ? parseFloat( field.min ) : 0;
					var max = field.max !== '' ? parseFloat( field.max ) : 100;
					var step = field.step !== '' ? parseFloat( field.step ) : 1;
					return el( RangeControl, {
						label: label, help: help, min: min, max: max, step: step,
						value: ( value === undefined || value === null || value === '' ) ? min : parseFloat( value ),
						onChange: function ( next ) { onChange( next ); }
					} );
				}
				return el( TextControl, {
					label: label, help: help, type: 'number', value: value || '',
					onChange: function ( next ) { onChange( next === '' ? undefined : parseFloat( next ) ); }
				} );
			case 'true_false':
				return el( ToggleControl, {
					label: label, help: help,
					checked: !! value,
					onChange: function ( next ) { onChange( next ); }
				} );
			case 'select':
				return el( SelectControl, {
					label: label, help: help,
					multiple: !! field.multiple,
					options: field.multiple || field.required ? choices : [ { value: '', label: '—' } ].concat( choices ),
					value: field.multiple ? ( Array.isArray( value ) ? value : [] ) : ( value || '' ),
					onChange: function ( next ) { onChange( next ); }
				} );
			case 'radio':
			case 'button_group':
				if ( RadioControl ) {
					return el( RadioControl, {
						label: label, help: help, options: choices,
						selected: value || '',
						onChange: function ( next ) { onChange( next ); }
					} );
				}
				return el( SelectControl, {
					label: label, help: help, options: choices, value: value || '',
					onChange: function ( next ) { onChange( next ); }
				} );
			case 'checkbox':
				var selected = Array.isArray( value ) ? value.map( String ) : [];
				return el( 'div', { className: 'wbcf-block-field' },
					el( 'p', { style: { marginBottom: '4px' } }, label ),
					choices.map( function ( choice ) {
						return el( CheckboxControl, {
							key: choice.value,
							label: choice.label,
							checked: selected.indexOf( String( choice.value ) ) !== -1,
							onChange: function ( checked ) {
								var next = selected.slice();
								if ( checked ) {
									next.push( String( choice.value ) );
								} else {
									next = next.filter( function ( v ) { return v !== String( choice.value ); } );
								}
								onChange( next );
							}
						} );
					} )
				);
			case 'date_picker':
				return el( TextControl, {
					label: label, help: help, type: 'date', value: value || '',
					onChange: function ( next ) { onChange( next ); }
				} );
			case 'time_picker':
				return el( TextControl, {
					label: label, help: help, type: 'time', value: value || '',
					onChange: function ( next ) { onChange( next ); }
				} );
			case 'date_time_picker':
				return el( TextControl, {
					label: label, help: help, type: 'datetime-local',
					value: value ? String( value ).replace( ' ', 'T' ).slice( 0, 16 ) : '',
					onChange: function ( next ) { onChange( next ? next.replace( 'T', ' ' ) + ( next.length === 16 ? ':00' : '' ) : '' ); }
				} );
			case 'image':
			case 'file':
			case 'gallery':
				return mediaControl( field, value, onChange );
			case 'link':
				var linkValue = ( value && typeof value === 'object' ) ? value : { url: '', title: '', target: '' };
				return el( 'div', { className: 'wbcf-block-field' },
					el( TextControl, {
						label: label + '（URL）', help: help, type: 'url', value: linkValue.url || '',
						onChange: function ( next ) { onChange( Object.assign( {}, linkValue, { url: next } ) ); }
					} ),
					el( TextControl, {
						label: 'リンクテキスト', value: linkValue.title || '',
						onChange: function ( next ) { onChange( Object.assign( {}, linkValue, { title: next } ) ); }
					} )
				);
			case 'repeater':
			case 'flexible_content':
			case 'group':
			case 'clone':
				return el( JsonFieldControl, {
					label: label,
					help: 'JSON形式で編集します（行の追加・並び替えはこの欄で直接編集してください）。',
					value: value,
					onChange: onChange
				} );
			case 'post_object':
			case 'relationship':
			case 'user':
			case 'taxonomy_field':
				if ( field.multiple || field.type === 'relationship' || field.attributeType === 'array' ) {
					return el( TextControl, {
						label: label + '（ID、カンマ区切り）', help: help,
						value: toIntList( value ).join( ', ' ),
						onChange: function ( next ) { onChange( toIntList( next ) ); }
					} );
				}
				return el( TextControl, {
					label: label + '（ID）', help: help, type: 'number',
					value: value || '',
					onChange: function ( next ) { onChange( parseInt( next, 10 ) || 0 ); }
				} );
			case 'email':
				return el( TextControl, { label: label, help: help, type: 'email', value: value || '', onChange: onChange } );
			case 'url':
			case 'page_link':
			case 'oembed':
				return el( TextControl, { label: label, help: help, type: 'url', value: value || '', onChange: onChange } );
			case 'password':
				return el( TextControl, { label: label, help: help, type: 'password', value: value || '', onChange: onChange } );
			default:
				return el( TextControl, {
					label: label, help: help, value: value || '',
					placeholder: field.placeholder || undefined,
					onChange: onChange
				} );
		}
	}

	defs.forEach( function ( def ) {
		wp.blocks.registerBlockType( def.name, {
			title: def.title,
			description: def.description || undefined,
			category: def.category,
			icon: def.icon || 'block-default',
			keywords: def.keywords || [],
			supports: def.supports || {},
			attributes: def.attributes || {},
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				useEffect( function () {
					if ( ! attributes.wbcfId ) {
						setAttributes( { wbcfId: 'block_' + String( props.clientId ).replace( /[^a-zA-Z0-9]/g, '' ).slice( 0, 20 ) } );
					}
				}, [] );
				var showForm = def.mode === 'edit' || ( def.mode === 'auto' && props.isSelected );
				if ( ! showForm ) {
					if ( ServerSideRender ) {
						return el( ServerSideRender, { block: def.name, attributes: attributes } );
					}
					showForm = true;
				}
				var controls = ( def.fields || [] ).map( function ( field ) {
					return el( 'div', { key: field.name, className: 'wbcf-block-field-wrap' },
						fieldControl( field, attributes[ field.name ], function ( next ) {
							var update = {};
							update[ field.name ] = next;
							setAttributes( update );
						} )
					);
				} );
				if ( ! controls.length ) {
					controls.push( el( 'p', { key: 'empty' }, 'このブロックにはフィールドがありません。' ) );
				}
				return el( 'div', { className: 'wbcf-block-editor' }, controls );
			},
			save: function () {
				return null;
			}
		} );
	} );
} )();
