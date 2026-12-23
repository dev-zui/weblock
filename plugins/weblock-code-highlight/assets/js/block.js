/**
 * WeBlock Code Highlight — Gutenberg blocks (no build step, plain JS).
 *
 * Registers two fully dynamic blocks (save returns null for both):
 * every attribute, including the raw code text, is stored in the
 * block comment JSON, and the front end is rendered server-side.
 * Attributes must stay plain attributes — a sourced attribute
 * (source/selector) is never populated on the PHP side, so a
 * render_callback would receive an empty string (the 0.0.1 bug).
 *
 * - weblock/code-highlight: a single code box. Editing happens
 *   directly inside the highlighted box: a transparent textarea is
 *   layered over the Prism-highlighted layer (identical font, line
 *   height and padding, scroll positions kept in sync), so what you
 *   type in is the very box that gets displayed. When line numbers
 *   are enabled, a gutter with line numbers sits on the left and
 *   scrolls together with the code.
 * - weblock/code-playground: HTML / CSS / JS editors (the same
 *   overlay editor, one per language, switched by tabs) plus a live
 *   result preview rendered in a sandboxed iframe (srcDoc), the
 *   same isolation the front end uses.
 */
( function () {
	if ( window.Prism ) {
		window.Prism.manual = true;
	}

	var el = window.wp.element.createElement;
	var Fragment = window.wp.element.Fragment;
	var useRef = window.wp.element.useRef;
	var useEffect = window.wp.element.useEffect;
	var useState = window.wp.element.useState;
	var registerBlockType = window.wp.blocks.registerBlockType;
	var InspectorControls = window.wp.blockEditor.InspectorControls;
	var PanelBody = window.wp.components.PanelBody;
	var SelectControl = window.wp.components.SelectControl;
	var TextControl = window.wp.components.TextControl;
	var ToggleControl = window.wp.components.ToggleControl;
	var __ = window.wp.i18n.__;

	var data = window.wbcodeEditorSettings || { settings: {}, languages: {} };
	var defaults = data.settings || {};
	var languageMap = data.languages || { markup: 'HTML', plaintext: 'Plain text' };

	var languageOptions = Object.keys( languageMap ).map( function ( key ) {
		return { label: languageMap[ key ], value: key };
	} );

	var themeOptions = [
		{ label: __( '全体設定に従う', 'weblock-code-highlight' ), value: 'default' },
		{ label: __( 'ライト', 'weblock-code-highlight' ), value: 'light' },
		{ label: __( 'ダーク', 'weblock-code-highlight' ), value: 'dark' }
	];
	var triStateOptions = [
		{ label: __( '全体設定に従う', 'weblock-code-highlight' ), value: 'default' },
		{ label: __( '表示する', 'weblock-code-highlight' ), value: 'on' },
		{ label: __( '表示しない', 'weblock-code-highlight' ), value: 'off' }
	];

	function escapeHtml( text ) {
		return String( text )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}

	function resolveTheme( attr ) {
		if ( 'light' === attr || 'dark' === attr ) {
			return attr;
		}
		return 'dark' === defaults.theme ? 'dark' : 'light';
	}

	function resolveTriState( attr, settingKey ) {
		if ( 'on' === attr ) {
			return true;
		}
		if ( 'off' === attr ) {
			return false;
		}
		return !! defaults[ settingKey ];
	}

	function highlightCode( code, language ) {
		if ( window.Prism && window.Prism.languages[ language ] ) {
			try {
				return window.Prism.highlight( code, window.Prism.languages[ language ], language );
			} catch ( e ) {
				// Fall through to the escaped plain text below.
			}
		}
		return escapeHtml( code );
	}

	function countLines( code ) {
		return ( String( code ).match( /\n/g ) || [] ).length + 1;
	}

	/**
	 * Height of the editing frame in px. Both layers share the global
	 * font size and a 1.6 line height with 16px top/bottom padding
	 * (see code-highlight.css), so the height is a pure function of
	 * the line count. Very long code is capped and scrolls inside.
	 */
	function editorHeight( code ) {
		var fontSize = parseInt( defaults.font_size, 10 ) || 14;
		var lineHeight = fontSize * 1.6;
		var height = countLines( code ) * lineHeight + 32;
		var min = 2 * lineHeight + 32;
		var max = 20 * lineHeight + 32;
		return Math.round( Math.min( max, Math.max( min, height ) ) );
	}

	/**
	 * Overlay code editor: a highlighted <pre> layer with a
	 * transparent textarea on top of it. The textarea owns the
	 * scrolling; the highlighted layer and the line-number gutter
	 * follow its scroll position so all three stay pixel-aligned.
	 *
	 * Props: value, language, lineNumbers, placeholder, ariaLabel,
	 * onChange(value).
	 */
	function CodeEditorField( props ) {
		var textareaRef = useRef( null );
		var highlightRef = useRef( null );
		var gutterInnerRef = useRef( null );

		function syncScroll() {
			var ta = textareaRef.current;
			if ( ! ta ) {
				return;
			}
			var hl = highlightRef.current;
			if ( hl ) {
				hl.scrollTop = ta.scrollTop;
				hl.scrollLeft = ta.scrollLeft;
			}
			var gutter = gutterInnerRef.current;
			if ( gutter ) {
				gutter.style.transform = 'translateY(' + ( -ta.scrollTop ) + 'px)';
			}
		}
		// Re-sync after every render: a changed value can reset the
		// highlighted layer's scroll position.
		useEffect( syncScroll );

		function onKeyDown( event ) {
			if ( 'Tab' !== event.key || event.shiftKey ) {
				return;
			}
			event.preventDefault();
			var ta = event.target;
			var start = ta.selectionStart;
			var end = ta.selectionEnd;
			var value = ta.value;
			props.onChange( value.slice( 0, start ) + '\t' + value.slice( end ) );
			window.setTimeout( function () {
				ta.selectionStart = start + 1;
				ta.selectionEnd = start + 1;
			}, 0 );
		}

		var code = props.value || '';
		var highlighted = highlightCode( code, props.language );
		if ( /\n$/.test( code ) ) {
			// A trailing newline would render one line shorter in the
			// highlighted layer than in the textarea; pad it so the
			// two layers keep the same height.
			highlighted += ' ';
		}

		var children = [];
		if ( props.lineNumbers ) {
			var numbers = [];
			var lineCount = countLines( code );
			for ( var i = 1; i <= lineCount; i++ ) {
				numbers.push( el( 'span', { key: 'n' + i, className: 'wbcode-editor__gutter-num' }, i ) );
			}
			children.push(
				el(
					'div',
					{ key: 'gutter', className: 'wbcode-editor__gutter', 'aria-hidden': 'true' },
					el( 'div', { className: 'wbcode-editor__gutter-inner', ref: gutterInnerRef }, numbers )
				)
			);
		}
		children.push(
			el(
				'div',
				{
					key: 'frame',
					className: 'wbcode-editor__frame',
					style: { height: editorHeight( code ) + 'px' }
				},
				el(
					'pre',
					{ className: 'wbcode-editor__highlight', ref: highlightRef, 'aria-hidden': 'true' },
					el( 'code', {
						className: 'language-' + props.language,
						dangerouslySetInnerHTML: { __html: highlighted }
					} )
				),
				el( 'textarea', {
					className: 'wbcode-editor__textarea',
					ref: textareaRef,
					value: code,
					placeholder: props.placeholder || '',
					'aria-label': props.ariaLabel || '',
					spellCheck: false,
					autoComplete: 'off',
					autoCorrect: 'off',
					autoCapitalize: 'off',
					onChange: function ( event ) { props.onChange( event.target.value ); },
					onScroll: syncScroll,
					onKeyDown: onKeyDown
				} )
			)
		);

		return el( 'div', { className: 'wbcode-editor__main' }, children );
	}

	/**
	 * Build the standalone document for the playground preview
	 * iframe. Mirrors wbcode_playground_document() in PHP, including
	 * the closing-tag neutralisation for the CSS/JS parts.
	 */
	function buildPlaygroundDoc( html, css, js ) {
		var safeCss = String( css || '' ).replace( /<\/style/gi, function () { return '<\\/style'; } );
		var safeJs = String( js || '' ).replace( /<\/script/gi, function () { return '<\\/script'; } );
		return '<!DOCTYPE html>\n<html><head><meta charset="utf-8"><style>\n'
			+ safeCss
			+ '\n</style></head><body>\n'
			+ String( html || '' )
			+ '\n<script>\n'
			+ safeJs
			+ '\n</script></body></html>';
	}

	/* ---------------- weblock/code-highlight ---------------- */

	registerBlockType( 'weblock/code-highlight', {
		title: __( 'コードハイライト', 'weblock-code-highlight' ),
		description: __( 'シンタックスハイライト付きでコードを表示します。', 'weblock-code-highlight' ),
		icon: 'editor-code',
		category: 'text',
		keywords: [ 'code', 'コード', 'highlight', 'prism' ],
		attributes: {
			code: { type: 'string', default: '' },
			language: { type: 'string', default: 'markup' },
			filename: { type: 'string', default: '' },
			showLabel: { type: 'boolean', default: true },
			lineNumbers: { type: 'string', default: 'default' },
			copyButton: { type: 'string', default: 'default' },
			theme: { type: 'string', default: 'default' }
		},

		edit: function ( props ) {
			var a = props.attributes;
			var setAttributes = props.setAttributes;
			var theme = resolveTheme( a.theme );
			var lineNumbers = resolveTriState( a.lineNumbers, 'line_numbers' );
			var copyButton = resolveTriState( a.copyButton, 'copy_button' );
			var langLabel = languageMap[ a.language ] || a.language;

			var headerChildren = [];
			if ( a.filename ) {
				headerChildren.push(
					el( 'span', { key: 'filename', className: 'wbcode__filename' }, a.filename )
				);
			}
			if ( a.showLabel ) {
				headerChildren.push(
					el( 'span', { key: 'lang', className: 'wbcode__lang' }, langLabel )
				);
			}
			if ( copyButton ) {
				headerChildren.push(
					el( 'button', { key: 'copy', type: 'button', className: 'wbcode__copy', disabled: true }, __( 'コピー', 'weblock-code-highlight' ) )
				);
			}

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'コード設定', 'weblock-code-highlight' ), initialOpen: true },
						el( SelectControl, {
							label: __( '言語', 'weblock-code-highlight' ),
							value: a.language,
							options: languageOptions,
							onChange: function ( value ) { setAttributes( { language: value } ); }
						} ),
						el( TextControl, {
							label: __( 'ファイル名（任意）', 'weblock-code-highlight' ),
							value: a.filename,
							placeholder: 'example.php',
							onChange: function ( value ) { setAttributes( { filename: value } ); }
						} ),
						el( ToggleControl, {
							label: __( '言語名ラベルを表示', 'weblock-code-highlight' ),
							checked: !! a.showLabel,
							onChange: function ( value ) { setAttributes( { showLabel: value } ); }
						} ),
						el( SelectControl, {
							label: __( 'テーマ', 'weblock-code-highlight' ),
							value: a.theme,
							options: themeOptions,
							onChange: function ( value ) { setAttributes( { theme: value } ); }
						} ),
						el( SelectControl, {
							label: __( '行番号', 'weblock-code-highlight' ),
							value: a.lineNumbers,
							options: triStateOptions,
							onChange: function ( value ) { setAttributes( { lineNumbers: value } ); }
						} ),
						el( SelectControl, {
							label: __( 'コピーボタン', 'weblock-code-highlight' ),
							value: a.copyButton,
							options: triStateOptions,
							onChange: function ( value ) { setAttributes( { copyButton: value } ); }
						} )
					)
				),
				el(
					'div',
					{ className: 'wbcode-edit' },
					el(
						'div',
						{ className: 'wbcode wbcode--' + theme },
						headerChildren.length
							? el( 'div', { className: 'wbcode__header' }, headerChildren )
							: null,
						el( CodeEditorField, {
							value: a.code,
							language: a.language,
							lineNumbers: lineNumbers,
							placeholder: __( 'ここにコードを入力…', 'weblock-code-highlight' ),
							ariaLabel: __( 'コード', 'weblock-code-highlight' ),
							onChange: function ( value ) { setAttributes( { code: value } ); }
						} )
					)
				)
			);
		},

		save: function () {
			// Fully dynamic block: nothing is saved as inner HTML.
			// Rendering happens only in wbcode_render_block().
			return null;
		}
	} );

	/* ---------------- weblock/code-playground ---------------- */

	var playgroundTabs = [
		{ id: 'result', label: __( '結果', 'weblock-code-highlight' ) },
		{ id: 'html', label: 'HTML' },
		{ id: 'css', label: 'CSS' },
		{ id: 'js', label: 'JS' }
	];
	var playgroundLanguages = { html: 'markup', css: 'css', js: 'javascript' };
	var playgroundPlaceholders = {
		html: '<p>Hello!</p>',
		css: 'p { color: #c80100; }',
		js: 'console.log( "Hello!" );'
	};

	function PlaygroundEdit( props ) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var tabState = useState( 'html' );
		var tab = tabState[0];
		var setTab = tabState[1];
		var theme = resolveTheme( 'default' );
		var lineNumbers = resolveTriState( 'default', 'line_numbers' );

		var tabButtons = playgroundTabs.map( function ( item ) {
			return el(
				'button',
				{
					key: item.id,
					type: 'button',
					className: 'wbpg__tab' + ( tab === item.id ? ' is-active' : '' ),
					'aria-selected': tab === item.id ? 'true' : 'false',
					onClick: function () { setTab( item.id ); }
				},
				item.label
			);
		} );

		var panel;
		if ( 'result' === tab ) {
			var frameChildren = [
				el( 'iframe', {
					key: 'frame',
					className: 'wbpg__frame',
					sandbox: 'allow-scripts',
					srcDoc: buildPlaygroundDoc( a.html, a.css, a.js ),
					title: __( 'コードプレビュー', 'weblock-code-highlight' )
				} )
			];
			if ( ! props.isSelected ) {
				// While the block is not selected, cover the preview so
				// a click selects the block instead of going into the
				// preview document.
				frameChildren.push( el( 'div', { key: 'cover', className: 'wbpg__frame-cover' } ) );
			}
			panel = el( 'div', { className: 'wbpg__panel wbpg__panel--result' }, frameChildren );
		} else {
			panel = el( CodeEditorField, {
				value: a[ tab ],
				language: playgroundLanguages[ tab ],
				lineNumbers: lineNumbers,
				placeholder: playgroundPlaceholders[ tab ],
				ariaLabel: playgroundTabs.filter( function ( item ) { return item.id === tab; } )[0].label,
				onChange: function ( value ) {
					var update = {};
					update[ tab ] = value;
					setAttributes( update );
				}
			} );
		}

		return el(
			'div',
			{ className: 'wbcode-edit' },
			el(
				'div',
				{ className: 'wbpg wbcode wbcode--' + theme },
				el( 'div', { className: 'wbpg__tabs', role: 'tablist' }, tabButtons ),
				panel
			)
		);
	}

	registerBlockType( 'weblock/code-playground', {
		title: __( 'コードプレビュー', 'weblock-code-highlight' ),
		description: __( 'HTML・CSS・JSの実行プレビューとコード確認タブを表示します。', 'weblock-code-highlight' ),
		icon: 'admin-customizer',
		category: 'text',
		keywords: [ 'code', 'playground', 'preview', 'html', 'css', 'js', 'コード', 'プレビュー' ],
		attributes: {
			html: { type: 'string', default: '' },
			css: { type: 'string', default: '' },
			js: { type: 'string', default: '' }
		},

		edit: PlaygroundEdit,

		save: function () {
			// Fully dynamic block: nothing is saved as inner HTML.
			// Rendering happens only in wbcode_render_playground().
			return null;
		}
	} );
} )();
