/**
 * WeBlock Code Highlight — Gutenberg block (no build step, plain JS).
 *
 * Edit UI: a PlainText area for the raw code plus a live highlighted
 * preview rendered with the bundled Prism. This is a fully dynamic
 * block (save returns null): every attribute, including the raw code
 * text, is stored in the block comment JSON, and the front end is
 * rendered server-side by wbcode_render_block(). The code attribute
 * must stay a plain attribute — a sourced attribute (source/selector)
 * is never populated on the PHP side, so render_callback would
 * receive an empty string.
 */
( function () {
	if ( window.Prism ) {
		window.Prism.manual = true;
	}

	var el = window.wp.element.createElement;
	var Fragment = window.wp.element.Fragment;
	var registerBlockType = window.wp.blocks.registerBlockType;
	var PlainText = window.wp.blockEditor.PlainText;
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

			var highlighted = null;
			if ( window.Prism && window.Prism.languages[ a.language ] ) {
				highlighted = window.Prism.highlight( a.code || '', window.Prism.languages[ a.language ], a.language );
			}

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

			var preChildren = [
				el( 'code', {
					key: 'code',
					className: 'language-' + a.language,
					dangerouslySetInnerHTML: {
						__html: null !== highlighted ? highlighted : escapeHtml( a.code || '' )
					}
				} )
			];
			if ( lineNumbers ) {
				// The Prism line-numbers plugin only runs on the front
				// end, so build the rows span manually for the preview.
				var lineCount = ( ( a.code || '' ).match( /\n/g ) || [] ).length + 1;
				var rowSpans = [];
				for ( var i = 0; i < lineCount; i++ ) {
					rowSpans.push( el( 'span', { key: 'ln' + i } ) );
				}
				preChildren.push(
					el( 'span', { key: 'rows', className: 'line-numbers-rows', 'aria-hidden': 'true' }, rowSpans )
				);
			}

			var preview = el(
				'div',
				{ className: 'wbcode wbcode--' + theme },
				headerChildren.length
					? el( 'div', { className: 'wbcode__header' }, headerChildren )
					: null,
				el(
					'pre',
					{ className: 'wbcode__pre' + ( lineNumbers ? ' line-numbers' : '' ) },
					preChildren
				)
			);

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
					el( PlainText, {
						className: 'wbcode-edit__input',
						value: a.code,
						placeholder: __( 'ここにコードを入力…', 'weblock-code-highlight' ),
						ariaLabel: __( 'コード', 'weblock-code-highlight' ),
						onChange: function ( value ) { setAttributes( { code: value } ); }
					} ),
					preview,
					el( 'p', { className: 'wbcode-edit__note' }, __( '上が入力欄、下が表示プレビューです。', 'weblock-code-highlight' ) )
				)
			);
		},

		save: function () {
			// Fully dynamic block: nothing is saved as inner HTML.
			// Rendering happens only in wbcode_render_block().
			return null;
		}
	} );
} )();
