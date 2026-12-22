/**
 * WeBlock Block Library - editor registration (no build step).
 *
 * Uses only WordPress core packages, so it works with any theme.
 * Every block is static: the rendered HTML is saved into post content.
 *
 * Editing UX: all text is edited directly inside the block on the
 * canvas (RichText). The inspector sidebar only holds detailed
 * settings: colours, font sizes, link URLs and display toggles.
 * Internal block names stay ephemeral-blocks/* for compatibility
 * with content saved by earlier versions.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var RichText = wp.blockEditor.RichText;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var ColorPalette = wp.components.ColorPalette;
	var Button = wp.components.Button;
	var __ = wp.i18n.__;

	var STYLE_OPTIONS = [
		{ label: 'ブルー', value: 'blue' },
		{ label: 'グリーン', value: 'green' },
		{ label: 'オレンジ', value: 'orange' },
		{ label: 'パープル', value: 'purple' },
		{ label: 'ダーク', value: 'dark' }
	];

	function blockClass( base, attrs ) {
		var cls = 'eb-block ' + base;
		if ( attrs.colorStyle && 'blue' !== attrs.colorStyle ) {
			cls += ' is-style-' + attrs.colorStyle;
		}
		return cls;
	}

	function cloneItems( items ) {
		return JSON.parse( JSON.stringify( items || [] ) );
	}

	function lines( text ) {
		return String( text || '' ).split( '\n' ).map( function ( line ) {
			return line.trim();
		} ).filter( function ( line ) {
			return '' !== line;
		} );
	}

	/* RichText returns HTML; attributes store plain text (as before). */
	function cleanText( value ) {
		var s = String( value || '' )
			.replace( /<br\s*\/?>/gi, '\n' )
			.replace( /<[^>]*>/g, '' );
		if ( 'undefined' !== typeof document ) {
			var ta = document.createElement( 'textarea' );
			ta.innerHTML = s;
			s = ta.value;
		}
		return s;
	}

	/**
	 * Inline RichText field rendered inside the block itself.
	 * opts: { multiline: bool, style: object }
	 */
	function rt( key, tagName, className, value, placeholder, onChange, opts ) {
		opts = opts || {};
		return el( RichText, {
			key: key,
			tagName: tagName,
			className: className,
			value: value || '',
			placeholder: placeholder,
			allowedFormats: [],
			disableLineBreaks: ! opts.multiline,
			style: opts.style,
			onChange: function ( v ) { onChange( cleanText( v ) ); }
		} );
	}

	/* ---- detail settings (accent colour / font sizes) ---- */
	function darken( hex ) {
		var m = /^#?([0-9a-f]{6})$/i.exec( String( hex || '' ).trim() );
		if ( ! m ) {
			return null;
		}
		var n = parseInt( m[ 1 ], 16 );
		var r = Math.round( ( ( n >> 16 ) & 255 ) * 0.82 );
		var g = Math.round( ( ( n >> 8 ) & 255 ) * 0.82 );
		var b = Math.round( ( n & 255 ) * 0.82 );
		return '#' + ( ( 1 << 24 ) + ( r << 16 ) + ( g << 8 ) + b ).toString( 16 ).slice( 1 );
	}

	/**
	 * Inline style for the block wrapper. Returns undefined when
	 * nothing is customised, so saved HTML matches earlier versions.
	 */
	function blockStyle( attrs ) {
		var style = {};
		if ( attrs.accentColor ) {
			style[ '--eb-accent' ] = attrs.accentColor;
			var dark = darken( attrs.accentColor );
			if ( dark ) {
				style[ '--eb-accent-dark' ] = dark;
			}
		}
		if ( attrs.fontSize ) {
			style.fontSize = attrs.fontSize + 'px';
		}
		return Object.keys( style ).length ? style : undefined;
	}

	function headingStyle( attrs ) {
		return attrs.headingFontSize
			? { fontSize: attrs.headingFontSize + 'px' }
			: undefined;
	}

	function designPanel( attrs, setAttributes ) {
		var colorSetting = {
			value: attrs.accentColor || undefined,
			onChange: function ( v ) { setAttributes( { accentColor: v || '' } ); },
			label: 'アクセントカラー'
		};
		var colorPanel = PanelColorSettings
			? el( PanelColorSettings, {
				key: 'color',
				title: 'アクセントカラー',
				initialOpen: false,
				colorSettings: [ colorSetting ]
			} )
			: el( PanelBody, { key: 'color', title: 'アクセントカラー', initialOpen: false },
				el( ColorPalette, {
					value: attrs.accentColor || undefined,
					onChange: colorSetting.onChange
				} ) );

		return el( Fragment, { key: 'design' },
			el( PanelBody, { title: 'デザイン（詳細設定）', initialOpen: true },
				el( SelectControl, {
					label: 'カラープリセット',
					value: attrs.colorStyle,
					options: STYLE_OPTIONS,
					onChange: function ( v ) { setAttributes( { colorStyle: v } ); }
				} ),
				el( RangeControl, {
					label: '本文フォントサイズ（px）',
					value: attrs.fontSize || undefined,
					initialPosition: 16,
					min: 12,
					max: 24,
					step: 1,
					allowReset: true,
					help: '未設定の場合はテーマの文字サイズに合わせます。',
					onChange: function ( v ) { setAttributes( { fontSize: v || 0 } ); }
				} ),
				el( RangeControl, {
					label: '見出しフォントサイズ（px）',
					value: attrs.headingFontSize || undefined,
					initialPosition: 28,
					min: 18,
					max: 44,
					step: 1,
					allowReset: true,
					help: '未設定の場合は画面幅に合わせて自動調整されます。',
					onChange: function ( v ) { setAttributes( { headingFontSize: v || 0 } ); }
				} )
			),
			colorPanel
		);
	}

	/* Sidebar panel holding only button link URLs (non-text setting). */
	function urlPanel( title, items, labelKey, onChange ) {
		if ( ! items || ! items.length ) {
			return null;
		}
		return el( PanelBody, { key: 'urls', title: title, initialOpen: false },
			items.map( function ( item, i ) {
				return el( TextControl, {
					key: i,
					label: ( item[ labelKey ] || ( ( i + 1 ) + '件目' ) ) + 'のリンクURL',
					value: item.buttonUrl || '',
					onChange: function ( v ) {
						var next = cloneItems( items );
						next[ i ].buttonUrl = v;
						onChange( next );
					}
				} );
			} )
		);
	}

	/* ---- repeating items: edit / move / remove / add in canvas ---- */
	function updateItem( items, index, key, value, onChange ) {
		var next = cloneItems( items );
		next[ index ][ key ] = value;
		onChange( next );
	}

	function itemTools( items, index, onChange ) {
		function move( dir ) {
			var next = cloneItems( items );
			var target = index + dir;
			if ( target < 0 || target >= next.length ) { return; }
			var tmp = next[ index ];
			next[ index ] = next[ target ];
			next[ target ] = tmp;
			onChange( next );
		}
		return el( 'div', { key: 'tools', className: 'eb-item-tools' },
			el( 'button', {
				type: 'button', 'aria-label': '上へ移動', title: '上へ移動',
				disabled: 0 === index,
				onClick: function () { move( -1 ); }
			}, '↑' ),
			el( 'button', {
				type: 'button', 'aria-label': '下へ移動', title: '下へ移動',
				disabled: index === items.length - 1,
				onClick: function () { move( 1 ); }
			}, '↓' ),
			items.length > 1 ? el( 'button', {
				type: 'button', 'aria-label': '削除', title: '削除',
				className: 'eb-item-tools__delete',
				onClick: function () {
					var next = cloneItems( items );
					next.splice( index, 1 );
					onChange( next );
				}
			}, '✕' ) : null
		);
	}

	function addButton( key, label, onClick ) {
		return el( 'div', { key: key, className: 'eb-add-row' },
			el( 'button', { type: 'button', className: 'eb-add-btn', onClick: onClick }, '＋ ' + label )
		);
	}

	function addItemButton( items, emptyItem, label, onChange ) {
		return addButton( 'add', label, function () {
			var next = cloneItems( items );
			next.push( JSON.parse( JSON.stringify( emptyItem ) ) );
			onChange( next );
		} );
	}

	/* ---- stars: display (save) / click to rate (edit) ---- */
	function stars( rating ) {
		var out = [];
		for ( var i = 1; i <= 5; i++ ) {
			out.push( el( 'span', { key: i, className: i <= rating ? '' : 'is-off' }, '★' ) );
		}
		return el( 'span', { className: 'eb-stars', 'aria-label': '5段階中' + rating }, out );
	}

	function starsEdit( rating, onChange ) {
		var out = [];
		for ( var i = 1; i <= 5; i++ ) {
			( function ( value ) {
				out.push( el( 'button', {
					key: value,
					type: 'button',
					className: value <= rating ? '' : 'is-off',
					'aria-label': '星' + value + 'つにする',
					title: '星' + value + 'つ',
					onClick: function () { onChange( value ); }
				}, '★' ) );
			} )( i );
		}
		return el( 'span', { className: 'eb-stars eb-stars--edit', 'aria-label': '5段階中' + rating }, out );
	}

	/* Editable button: text edited inline, URL set in the sidebar. */
	function editButton( text, placeholder, className, onChange ) {
		return el( 'a', {
				className: className || 'eb-btn',
				href: '#',
				onClick: function ( e ) { e.preventDefault(); }
			},
			rt( 'btn-text', 'span', '', text, placeholder, onChange )
		);
	}

	function headingLead( attrs, setAttributes, editing ) {
		var parts = [];
		if ( editing ) {
			parts.push( rt( 'h', 'h2', 'eb-block__heading', attrs.heading,
				'見出しを入力',
				function ( v ) { setAttributes( { heading: v } ); },
				{ style: headingStyle( attrs ) } ) );
			parts.push( rt( 'l', 'p', 'eb-block__lead', attrs.lead,
				'リード文（任意）',
				function ( v ) { setAttributes( { lead: v } ); },
				{ multiline: true } ) );
		} else {
			if ( attrs.heading ) {
				parts.push( el( 'h2', {
					key: 'h', className: 'eb-block__heading', style: headingStyle( attrs )
				}, attrs.heading ) );
			}
			if ( attrs.lead ) {
				parts.push( el( 'p', { key: 'l', className: 'eb-block__lead' }, attrs.lead ) );
			}
		}
		return parts;
	}

	function editShell( props, panels, preview ) {
		var blockProps = useBlockProps ? useBlockProps() : {};
		return el( Fragment, null,
			el( InspectorControls, null, panels ),
			el( 'div', blockProps, preview,
				el( 'div', { className: 'eb-editor-note' },
					'文字はブロックを直接クリックして編集できます。色や文字サイズは右側パネルで設定できます。' )
			)
		);
	}

	function saveShell( attrs, base, children ) {
		var extra = { className: blockClass( base, attrs ) };
		var style = blockStyle( attrs );
		if ( style ) {
			extra.style = style;
		}
		var blockProps = useBlockProps && useBlockProps.save
			? useBlockProps.save( extra )
			: extra;
		return el( 'div', blockProps, children );
	}

	function editWrap( attrs, base, children ) {
		return el( 'div', { className: blockClass( base, attrs ), style: blockStyle( attrs ) }, children );
	}

	var commonAttrs = {
		heading: { type: 'string', default: '' },
		lead: { type: 'string', default: '' },
		colorStyle: { type: 'string', default: 'blue' },
		accentColor: { type: 'string', default: '' },
		fontSize: { type: 'number', default: 0 },
		headingFontSize: { type: 'number', default: 0 }
	};

	function attrsWith( extra ) {
		var out = {};
		Object.keys( commonAttrs ).forEach( function ( k ) { out[ k ] = commonAttrs[ k ]; } );
		Object.keys( extra ).forEach( function ( k ) { out[ k ] = extra[ k ]; } );
		return out;
	}

	var supports = { html: false, align: [ 'wide', 'full' ] };

	/* ---------------- 料金表 ---------------- */
	function featuresArray( plan ) {
		var arr = String( plan.features || '' ).split( '\n' );
		return arr.length ? arr : [ '' ];
	}

	function renderPricing( attrs, setAttributes, editing ) {
		var plans = attrs.plans || [];
		function setPlans( next ) { setAttributes( { plans: next } ); }
		function upd( i, key, value ) { updateItem( plans, i, key, value, setPlans ); }

		var grid = el( 'div', { key: 'grid', className: 'eb-pricing__grid' },
			plans.map( function ( plan, i ) {
				if ( ! editing ) {
					return el( 'div', { key: i, className: 'eb-plan' + ( plan.featured ? ' is-featured' : '' ) },
						plan.badge ? el( 'span', { className: 'eb-plan__badge' }, plan.badge ) : null,
						el( 'p', { className: 'eb-plan__name' }, plan.name ),
						el( 'p', { className: 'eb-plan__price' }, plan.price,
							plan.unit ? el( 'span', { className: 'eb-plan__unit' }, plan.unit ) : null ),
						plan.description ? el( 'p', { className: 'eb-plan__desc' }, plan.description ) : null,
						el( 'ul', { className: 'eb-plan__features' },
							lines( plan.features ).map( function ( f, j ) {
								return el( 'li', { key: j }, f );
							} ) ),
						plan.buttonText ? el( 'a', { className: 'eb-btn', href: plan.buttonUrl || '#' }, plan.buttonText ) : null
					);
				}

				var feats = featuresArray( plan );
				function setFeats( next ) { upd( i, 'features', next.join( '\n' ) ); }

				return el( 'div', { key: i, className: 'eb-plan' + ( plan.featured ? ' is-featured' : '' ) },
					itemTools( plans, i, setPlans ),
					rt( 'badge', 'span',
						'eb-plan__badge' + ( plan.badge ? '' : ' eb-is-empty' ),
						plan.badge, 'バッジ（任意）',
						function ( v ) { upd( i, 'badge', v ); } ),
					rt( 'name', 'p', 'eb-plan__name', plan.name, 'プラン名',
						function ( v ) { upd( i, 'name', v ); } ),
					el( 'p', { key: 'price', className: 'eb-plan__price' },
						rt( 'price', 'span', '', plan.price, '¥0',
							function ( v ) { upd( i, 'price', v ); } ),
						rt( 'unit', 'span', 'eb-plan__unit', plan.unit, '単位（任意）',
							function ( v ) { upd( i, 'unit', v ); } )
					),
					rt( 'desc', 'p', 'eb-plan__desc', plan.description, '説明（任意）',
						function ( v ) { upd( i, 'description', v ); },
						{ multiline: true } ),
					el( 'ul', { key: 'features', className: 'eb-plan__features' },
						feats.map( function ( f, j ) {
							return el( 'li', { key: j },
								rt( 'f', 'span', '', f, '特典を入力',
									function ( v ) {
										var next = feats.slice();
										next[ j ] = v;
										setFeats( next );
									} ),
								feats.length > 1 ? el( 'button', {
									type: 'button', className: 'eb-mini-btn',
									'aria-label': 'この特典を削除', title: '削除',
									onClick: function () {
										var next = feats.slice();
										next.splice( j, 1 );
										setFeats( next );
									}
								}, '✕' ) : null
							);
						} ) ),
					el( 'button', {
						key: 'add-feature', type: 'button', className: 'eb-add-inline',
						onClick: function () { setFeats( feats.concat( [ '' ] ) ); }
					}, '＋ 特典を追加' ),
					editButton( plan.buttonText, 'ボタンの文字', 'eb-btn',
						function ( v ) { upd( i, 'buttonText', v ); } )
				);
			} ) );

		var parts = headingLead( attrs, setAttributes, editing ).concat( [ grid ] );
		if ( editing ) {
			parts.push( addItemButton( plans,
				{ name: '新プラン', price: '¥0', unit: '', description: '', features: '', buttonText: '申し込む', buttonUrl: '#', badge: '', featured: false },
				'プランを追加', setPlans ) );
		}
		return parts;
	}

	registerBlockType( 'ephemeral-blocks/pricing', {
		title: '料金表',
		description: 'プランごとの料金・特典・ボタンを並べる料金表です。文字はブロック上で直接編集できます。',
		icon: 'money-alt',
		category: 'ephemeral-blocks',
		keywords: [ '料金', 'プラン', 'pricing', '価格', 'アフィブロック' ],
		supports: supports,
		attributes: attrsWith( {
			heading: { type: 'string', default: '料金プラン' },
			lead: { type: 'string', default: 'ご利用内容に合わせてお選びください。' },
			plans: { type: 'array', default: [
				{ name: 'ライト', price: '¥4,980', unit: ' / 月', description: 'まずは試したい方に', features: '基本機能\nメールサポート', buttonText: '申し込む', buttonUrl: '#', badge: '', featured: false },
				{ name: 'スタンダード', price: '¥9,800', unit: ' / 月', description: '一番人気のプラン', features: '全機能\n優先サポート\n月次レポート', buttonText: '申し込む', buttonUrl: '#', badge: 'おすすめ', featured: true },
				{ name: 'プレミアム', price: '¥19,800', unit: ' / 月', description: '手厚いサポート付き', features: '全機能\n専任サポート\nカスタマイズ相談', buttonText: '相談する', buttonUrl: '#', badge: '', featured: false }
			] }
		} ),
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			function setPlans( plans ) { set( { plans: plans } ); }
			return editShell( props, [
				designPanel( attrs, set ),
				el( PanelBody, { key: 'featured', title: '強調表示', initialOpen: false },
					( attrs.plans || [] ).map( function ( plan, i ) {
						return el( ToggleControl, {
							key: i,
							label: ( plan.name || ( ( i + 1 ) + '件目' ) ) + 'を強調表示する',
							checked: !! plan.featured,
							onChange: function ( v ) {
								updateItem( attrs.plans, i, 'featured', v, setPlans );
							}
						} );
					} )
				),
				urlPanel( 'ボタンリンク', attrs.plans, 'name', setPlans )
			], editWrap( attrs, 'eb-pricing', renderPricing( attrs, set, true ) ) );
		},
		save: function ( props ) {
			return saveShell( props.attributes, 'eb-pricing',
				renderPricing( props.attributes, null, false ) );
		}
	} );

	/* ---------------- 口コミ ---------------- */
	function renderTestimonials( attrs, setAttributes, editing ) {
		var items = attrs.items || [];
		function setItems( next ) { setAttributes( { items: next } ); }
		function upd( i, key, value ) { updateItem( items, i, key, value, setItems ); }

		var grid = el( 'div', { key: 'grid', className: 'eb-testimonials__grid' },
			items.map( function ( item, i ) {
				if ( ! editing ) {
					return el( 'div', { key: i, className: 'eb-review' },
						stars( item.rating || 5 ),
						item.title ? el( 'p', { className: 'eb-review__title' }, item.title ) : null,
						el( 'p', { className: 'eb-review__body' }, item.body ),
						el( 'div', { className: 'eb-review__person' },
							el( 'span', { className: 'eb-review__avatar' }, String( item.name || '?' ).charAt( 0 ) ),
							el( 'span', null,
								el( 'span', { className: 'eb-review__name' }, item.name ),
								item.role ? el( 'span', { className: 'eb-review__role' }, el( 'br' ), item.role ) : null
							)
						)
					);
				}
				return el( 'div', { key: i, className: 'eb-review' },
					itemTools( items, i, setItems ),
					starsEdit( item.rating || 5, function ( v ) { upd( i, 'rating', v ); } ),
					rt( 'title', 'p', 'eb-review__title', item.title, 'タイトル（任意）',
						function ( v ) { upd( i, 'title', v ); } ),
					rt( 'body', 'p', 'eb-review__body', item.body, '口コミ本文を入力',
						function ( v ) { upd( i, 'body', v ); },
						{ multiline: true } ),
					el( 'div', { key: 'person', className: 'eb-review__person' },
						el( 'span', { className: 'eb-review__avatar' }, String( item.name || '?' ).charAt( 0 ) ),
						el( 'span', null,
							rt( 'name', 'span', 'eb-review__name', item.name, '名前',
								function ( v ) { upd( i, 'name', v ); } ),
							el( 'br' ),
							rt( 'role', 'span', 'eb-review__role', item.role, '属性（任意）',
								function ( v ) { upd( i, 'role', v ); } )
						)
					)
				);
			} ) );

		var parts = headingLead( attrs, setAttributes, editing ).concat( [ grid ] );
		if ( editing ) {
			parts.push( addItemButton( items,
				{ name: 'お名前', role: '', rating: 5, title: '', body: '' },
				'口コミを追加', setItems ) );
		}
		return parts;
	}

	registerBlockType( 'ephemeral-blocks/testimonials', {
		title: '口コミ・お客様の声',
		description: '星評価付きの口コミカードを並べます。文字はブロック上で直接編集できます。',
		icon: 'format-quote',
		category: 'ephemeral-blocks',
		keywords: [ '口コミ', 'レビュー', 'お客様の声', 'testimonial', 'アフィブロック' ],
		supports: supports,
		attributes: attrsWith( {
			heading: { type: 'string', default: 'お客様の声' },
			lead: { type: 'string', default: '' },
			items: { type: 'array', default: [
				{ name: '田中 美咲', role: '30代・会社員', rating: 5, title: '想像以上でした', body: '対応が丁寧で、仕上がりにも大満足です。またお願いしたいと思います。' },
				{ name: '佐藤 健', role: '40代・経営者', rating: 5, title: '安心してお任せできました', body: '説明が分かりやすく、納期も守っていただけました。' },
				{ name: '鈴木 葵', role: '20代・フリーランス', rating: 4, title: 'コスパが良い', body: '価格以上の価値がありました。友人にも勧めています。' }
			] }
		} ),
		edit: function ( props ) {
			var attrs = props.attributes;
			return editShell( props, [
				designPanel( attrs, props.setAttributes )
			], editWrap( attrs, 'eb-testimonials', renderTestimonials( attrs, props.setAttributes, true ) ) );
		},
		save: function ( props ) {
			return saveShell( props.attributes, 'eb-testimonials',
				renderTestimonials( props.attributes, null, false ) );
		}
	} );

	/* ---------------- 比較表 ---------------- */
	function cellContent( value ) {
		var v = String( value || '' ).trim();
		if ( '○' === v || '◯' === v || '◎' === v ) {
			return el( 'span', { className: 'eb-yes' }, v );
		}
		if ( '×' === v || '✕' === v || '-' === v ) {
			return el( 'span', { className: 'eb-no' }, v );
		}
		return v;
	}

	function cellEditClass( value ) {
		var v = String( value || '' ).trim();
		if ( '○' === v || '◯' === v || '◎' === v ) { return ' eb-cell-yes'; }
		if ( '×' === v || '✕' === v || '-' === v ) { return ' eb-cell-no'; }
		return '';
	}

	/* Background rating marks (◎ ○ △ ×) per cell. Stored as
	 * row.marks, parallel to row.cells; absent/empty means no mark,
	 * so blocks saved by earlier versions render unchanged. */
	var MARK_CLASSES = { '◎': 'excellent', '○': 'good', '△': 'fair', '×': 'poor' };

	function cellMark( row, c ) {
		var mark = row && row.marks ? row.marks[ c ] : '';
		return MARK_CLASSES[ mark ] ? mark : '';
	}

	function markClass( mark ) {
		return mark ? ' eb-mark eb-mark--' + MARK_CLASSES[ mark ] : '';
	}

	function renderComparison( attrs, setAttributes, editing ) {
		var headers = attrs.headers || [];
		var rows = attrs.rows || [];

		if ( ! editing ) {
			return headingLead( attrs, setAttributes, editing ).concat(
				el( 'div', { key: 'scroll', className: 'eb-comparison__scroll' },
					el( 'table', null,
						el( 'thead', null, el( 'tr', null,
							headers.map( function ( h, i ) {
								return el( 'th', {
									key: i,
									className: i === attrs.highlightIndex ? 'is-highlight' : ''
								}, h );
							} ) ) ),
						el( 'tbody', null,
							rows.map( function ( row, r ) {
								var cells = [ el( 'th', { key: 'label' }, row.label ) ];
								( row.cells || [] ).forEach( function ( cell, c ) {
									var mark = cellMark( row, c );
									var tdProps = {
										key: c,
										className: ( ( ( c + 1 ) === attrs.highlightIndex ? 'is-highlight' : '' ) + markClass( mark ) ).trim()
									};
									if ( mark ) { tdProps[ 'data-mark' ] = mark; }
									cells.push( el( 'td', tdProps,
										mark ? el( 'span', { className: 'eb-comparison__cell' }, cellContent( cell ) ) : cellContent( cell ) ) );
								} );
								return el( 'tr', { key: r }, cells );
							} ) )
					) )
			);
		}

		function setHeader( i, v ) {
			var next = headers.slice();
			next[ i ] = v;
			setAttributes( { headers: next } );
		}
		function setRows( next ) { setAttributes( { rows: next } ); }
		function addColumn() {
			var nextHeaders = headers.slice();
			nextHeaders.push( '新しい列' );
			var nextRows = cloneItems( rows );
			nextRows.forEach( function ( row ) { row.cells.push( '' ); if ( row.marks ) { row.marks.push( '' ); } } );
			setAttributes( { headers: nextHeaders, rows: nextRows } );
		}
		function removeColumn( index ) {
			if ( headers.length <= 2 ) { return; }
			var nextHeaders = headers.slice();
			nextHeaders.splice( index, 1 );
			var nextRows = cloneItems( rows );
			nextRows.forEach( function ( row ) { row.cells.splice( index - 1, 1 ); if ( row.marks ) { row.marks.splice( index - 1, 1 ); } } );
			var highlight = attrs.highlightIndex;
			if ( highlight === index ) { highlight = 1; }
			if ( highlight > index ) { highlight -= 1; }
			setAttributes( { headers: nextHeaders, rows: nextRows, highlightIndex: highlight } );
		}

		var headCells = headers.map( function ( h, i ) {
			return el( 'th', {
					key: i,
					className: i === attrs.highlightIndex ? 'is-highlight' : ''
				},
				rt( 'h', 'span', '', h,
					0 === i ? '項目（任意）' : '列の見出し',
					function ( v ) { setHeader( i, v ); } ),
				i > 0 && headers.length > 2 ? el( 'button', {
					type: 'button', className: 'eb-mini-btn eb-mini-btn--col',
					'aria-label': 'この列を削除', title: 'この列を削除',
					onClick: function () { removeColumn( i ); }
				}, '✕' ) : null
			);
		} );
		headCells.push( el( 'th', { key: 'tools', className: 'eb-tools-cell' }, '' ) );

		var bodyRows = rows.map( function ( row, r ) {
			var cells = [ el( 'th', { key: 'label' },
				rt( 'label', 'span', '', row.label, '項目名',
					function ( v ) { updateItem( rows, r, 'label', v, setRows ); } ) ) ];
			( row.cells || [] ).forEach( function ( cell, c ) {
				var mark = cellMark( row, c );
				var tdProps = {
					key: c,
					className: ( ( ( c + 1 ) === attrs.highlightIndex ? 'is-highlight' : '' ) + cellEditClass( cell ) + markClass( mark ) ).trim()
				};
				if ( mark ) { tdProps[ 'data-mark' ] = mark; }
				cells.push( el( 'td', tdProps,
					rt( 'cell', 'span', mark ? 'eb-comparison__cell' : '', cell, '○ / × / 内容',
						function ( v ) {
							var next = cloneItems( rows );
							next[ r ].cells[ c ] = v;
							setRows( next );
						} ),
					el( 'select', {
						key: 'mark',
						className: 'eb-mark-select',
						'aria-label': 'セルの背景評価',
						title: 'セルの背景に表示する評価記号',
						value: mark,
						onChange: function ( e ) {
							var next = cloneItems( rows );
							var target = next[ r ];
							if ( ! target.marks ) {
								target.marks = ( target.cells || [] ).map( function () { return ''; } );
							}
							while ( target.marks.length < ( target.cells || [] ).length ) { target.marks.push( '' ); }
							target.marks[ c ] = e.target.value;
							setRows( next );
						}
					},
						el( 'option', { value: '' }, '評価なし' ),
						el( 'option', { value: '◎' }, '◎' ),
						el( 'option', { value: '○' }, '○' ),
						el( 'option', { value: '△' }, '△' ),
						el( 'option', { value: '×' }, '×' )
					) ) );
			} );
			cells.push( el( 'td', { key: 'tools', className: 'eb-tools-cell' },
				itemTools( rows, r, setRows ) ) );
			return el( 'tr', { key: r }, cells );
		} );

		return headingLead( attrs, setAttributes, editing ).concat( [
			el( 'div', { key: 'scroll', className: 'eb-comparison__scroll' },
				el( 'table', null,
					el( 'thead', null, el( 'tr', null, headCells ) ),
					el( 'tbody', null, bodyRows )
				) ),
			el( 'div', { key: 'add', className: 'eb-add-row' },
				el( 'button', {
					type: 'button', className: 'eb-add-btn',
					onClick: function () {
						var next = cloneItems( rows );
						next.push( {
							label: '新しい項目',
							cells: headers.slice( 1 ).map( function () { return ''; } )
						} );
						setRows( next );
					}
				}, '＋ 行を追加' ),
				el( 'button', {
					type: 'button', className: 'eb-add-btn', onClick: addColumn
				}, '＋ 列を追加' )
			)
		] );
	}

	registerBlockType( 'ephemeral-blocks/comparison', {
		title: '比較表',
		description: '他社比較・プラン比較に使える表です。セルを直接クリックして編集でき、背景に◎○△×の評価記号も表示できます。',
		icon: 'editor-table',
		category: 'ephemeral-blocks',
		keywords: [ '比較', '表', 'comparison', 'table', 'アフィブロック' ],
		supports: supports,
		attributes: attrsWith( {
			heading: { type: 'string', default: '他社との比較' },
			lead: { type: 'string', default: '' },
			headers: { type: 'array', default: [ '', '当サービス', 'A社', 'B社' ] },
			highlightIndex: { type: 'number', default: 1 },
			rows: { type: 'array', default: [
				{ label: '初期費用', cells: [ '無料', '¥30,000', '¥50,000' ] },
				{ label: 'サポート', cells: [ '○', '○', '×' ] },
				{ label: '納期', cells: [ '最短1週間', '1か月', '2か月' ] },
				{ label: '返金保証', cells: [ '○', '×', '×' ] }
			] }
		} ),
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			return editShell( props, [
				designPanel( attrs, set ),
				el( PanelBody, { key: 'table', title: '表の設定', initialOpen: false },
					el( SelectControl, {
						label: '強調する列',
						value: String( attrs.highlightIndex ),
						options: ( attrs.headers || [] ).slice( 1 ).map( function ( h, i ) {
							return { label: h || ( ( i + 2 ) + '列目' ), value: String( i + 1 ) };
						} ),
						onChange: function ( v ) { set( { highlightIndex: parseInt( v, 10 ) } ); }
					} ),
					el( 'p', { key: 'mark-help', className: 'eb-editor-note' },
						'各セルの下のプルダウンで、背景に表示する評価記号（◎ ○ △ ×）を選べます。「評価なし」が初期値です。' )
				)
			], editWrap( attrs, 'eb-comparison', renderComparison( attrs, set, true ) ) );
		},
		save: function ( props ) {
			return saveShell( props.attributes, 'eb-comparison',
				renderComparison( props.attributes, null, false ) );
		}
	} );

	/* ---------------- ランキング ---------------- */
	function renderRanking( attrs, setAttributes, editing ) {
		var items = attrs.items || [];
		function setItems( next ) { setAttributes( { items: next } ); }
		function upd( i, key, value ) { updateItem( items, i, key, value, setItems ); }

		var list = el( 'ol', { key: 'list', className: 'eb-ranking__list' },
			items.map( function ( item, i ) {
				if ( ! editing ) {
					return el( 'li', { key: i, className: 'eb-rank' },
						el( 'span', { className: 'eb-rank__no' }, String( i + 1 ) ),
						el( 'div', { className: 'eb-rank__main' },
							item.badge ? el( 'span', { className: 'eb-rank__badge' }, item.badge ) : null,
							el( 'p', { className: 'eb-rank__title' }, item.title ),
							item.subtitle ? el( 'p', { className: 'eb-rank__sub' }, item.subtitle ) : null,
							stars( item.rating || 5 ),
							item.description ? el( 'p', { className: 'eb-rank__desc' }, item.description ) : null
						),
						el( 'div', { className: 'eb-rank__side' },
							item.score ? el( 'div', { className: 'eb-rank__score' }, item.score,
								el( 'small', null, item.scoreLabel || '総合評価' ) ) : null,
							item.buttonText ? el( 'a', { className: 'eb-btn', href: item.buttonUrl || '#' }, item.buttonText ) : null
						)
					);
				}
				return el( 'li', { key: i, className: 'eb-rank' },
					itemTools( items, i, setItems ),
					el( 'span', { className: 'eb-rank__no' }, String( i + 1 ) ),
					el( 'div', { className: 'eb-rank__main' },
						rt( 'badge', 'span',
							'eb-rank__badge' + ( item.badge ? '' : ' eb-is-empty' ),
							item.badge, 'バッジ（任意）',
							function ( v ) { upd( i, 'badge', v ); } ),
						rt( 'title', 'p', 'eb-rank__title', item.title, 'タイトル',
							function ( v ) { upd( i, 'title', v ); } ),
						rt( 'sub', 'p', 'eb-rank__sub', item.subtitle, 'サブタイトル（任意）',
							function ( v ) { upd( i, 'subtitle', v ); } ),
						starsEdit( item.rating || 5, function ( v ) { upd( i, 'rating', v ); } ),
						rt( 'desc', 'p', 'eb-rank__desc', item.description, '説明（任意）',
							function ( v ) { upd( i, 'description', v ); },
							{ multiline: true } )
					),
					el( 'div', { className: 'eb-rank__side' },
						el( 'div', { className: 'eb-rank__score' },
							rt( 'score', 'span', '', item.score, 'スコア',
								function ( v ) { upd( i, 'score', v ); } ),
							rt( 'scoreLabel', 'small', '', item.scoreLabel, '総合評価',
								function ( v ) { upd( i, 'scoreLabel', v ); } )
						),
						editButton( item.buttonText, 'ボタンの文字', 'eb-btn',
							function ( v ) { upd( i, 'buttonText', v ); } )
					)
				);
			} ) );

		var parts = headingLead( attrs, setAttributes, editing ).concat( [ list ] );
		if ( editing ) {
			parts.push( addItemButton( items,
				{ title: '新しい項目', subtitle: '', badge: '', rating: 5, score: '', scoreLabel: '総合評価', description: '', buttonText: '詳しく見る', buttonUrl: '#' },
				'ランキング項目を追加', setItems ) );
		}
		return parts;
	}

	registerBlockType( 'ephemeral-blocks/ranking', {
		title: 'ランキング',
		description: '1位〜順位付きのおすすめランキングです。金・銀・銅の順位バッジ付き。文字はブロック上で直接編集できます。',
		icon: 'awards',
		category: 'ephemeral-blocks',
		keywords: [ 'ランキング', 'おすすめ', 'ranking', '順位', 'アフィブロック' ],
		supports: supports,
		attributes: attrsWith( {
			heading: { type: 'string', default: 'おすすめランキング' },
			lead: { type: 'string', default: '' },
			items: { type: 'array', default: [
				{ title: 'おすすめサービスA', subtitle: '総合力で選ぶならこれ', badge: '編集部イチオシ', rating: 5, score: '98', scoreLabel: '総合評価', description: '料金・サポート・使いやすさのバランスが最も良いサービスです。', buttonText: '公式サイトを見る', buttonUrl: '#' },
				{ title: 'おすすめサービスB', subtitle: 'コスパ重視の方に', badge: '', rating: 4, score: '92', scoreLabel: '総合評価', description: '低価格ながら必要な機能はひと通り揃っています。', buttonText: '公式サイトを見る', buttonUrl: '#' },
				{ title: 'おすすめサービスC', subtitle: '初心者でも安心', badge: '', rating: 4, score: '88', scoreLabel: '総合評価', description: 'サポートが手厚く、初めての方でも迷わず使えます。', buttonText: '公式サイトを見る', buttonUrl: '#' }
			] }
		} ),
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			function setItems( items ) { set( { items: items } ); }
			return editShell( props, [
				designPanel( attrs, set ),
				urlPanel( 'ボタンリンク', attrs.items, 'title', setItems )
			], editWrap( attrs, 'eb-ranking', renderRanking( attrs, set, true ) ) );
		},
		save: function ( props ) {
			return saveShell( props.attributes, 'eb-ranking',
				renderRanking( props.attributes, null, false ) );
		}
	} );

	/* ---------------- FAQ ---------------- */
	function renderFaq( attrs, setAttributes, editing ) {
		var items = attrs.items || [];
		function setItems( next ) { setAttributes( { items: next } ); }
		function upd( i, key, value ) { updateItem( items, i, key, value, setItems ); }

		var list = el( 'div', { key: 'list', className: 'eb-faq__list' },
			items.map( function ( item, i ) {
				if ( ! editing ) {
					return el( 'details', { key: i, className: 'eb-faq__item' },
						el( 'summary', { className: 'eb-faq__q' }, item.question ),
						el( 'div', { className: 'eb-faq__a' }, item.answer )
					);
				}
				return el( 'details', {
						key: i,
						className: 'eb-faq__item',
						open: true,
						onClick: function ( e ) {
							if ( e.target.closest && e.target.closest( 'summary' ) ) {
								e.preventDefault();
							}
						}
					},
					itemTools( items, i, setItems ),
					rt( 'q', 'summary', 'eb-faq__q', item.question, '質問を入力',
						function ( v ) { upd( i, 'question', v ); } ),
					rt( 'a', 'div', 'eb-faq__a', item.answer, '回答を入力',
						function ( v ) { upd( i, 'answer', v ); },
						{ multiline: true } )
				);
			} ) );

		var parts = headingLead( attrs, setAttributes, editing ).concat( [ list ] );
		if ( editing ) {
			parts.push( addItemButton( items,
				{ question: '新しい質問', answer: '' },
				'質問を追加', setItems ) );
		}
		return parts;
	}

	registerBlockType( 'ephemeral-blocks/faq', {
		title: 'FAQ（よくある質問）',
		description: '開閉式のよくある質問です。JavaScriptなしで動きます。文字はブロック上で直接編集できます。',
		icon: 'editor-help',
		category: 'ephemeral-blocks',
		keywords: [ 'FAQ', '質問', 'アコーディオン', 'qa', 'アフィブロック' ],
		supports: supports,
		attributes: attrsWith( {
			heading: { type: 'string', default: 'よくある質問' },
			lead: { type: 'string', default: '' },
			items: { type: 'array', default: [
				{ question: '相談は無料ですか？', answer: 'はい、初回相談は無料です。お気軽にお問い合わせください。' },
				{ question: '対応エリアはどこですか？', answer: '全国対応可能です。オンラインでのご相談も承っています。' },
				{ question: '納期はどれくらいですか？', answer: '内容により異なりますが、最短1週間から対応可能です。' }
			] }
		} ),
		edit: function ( props ) {
			var attrs = props.attributes;
			return editShell( props, [
				designPanel( attrs, props.setAttributes )
			], editWrap( attrs, 'eb-faq', renderFaq( attrs, props.setAttributes, true ) ) );
		},
		save: function ( props ) {
			return saveShell( props.attributes, 'eb-faq',
				renderFaq( props.attributes, null, false ) );
		}
	} );

	/* ---------------- CTA ---------------- */
	function renderCta( attrs, setAttributes, editing ) {
		if ( editing ) {
			return [
				rt( 'title', 'p', 'eb-cta__title', attrs.title, 'キャッチコピーを入力',
					function ( v ) { setAttributes( { title: v } ); },
					{ style: headingStyle( attrs ) } ),
				rt( 'text', 'p', 'eb-cta__text', attrs.text, '補足文（任意）',
					function ( v ) { setAttributes( { text: v } ); },
					{ multiline: true } ),
				el( 'div', { key: 'buttons', className: 'eb-cta__buttons' },
					editButton( attrs.buttonText, 'メインボタンの文字', 'eb-btn',
						function ( v ) { setAttributes( { buttonText: v } ); } ),
					editButton( attrs.secondaryText, 'サブボタン（任意）', 'eb-btn eb-btn--ghost',
						function ( v ) { setAttributes( { secondaryText: v } ); } )
				)
			];
		}
		return [
			el( 'p', { key: 'title', className: 'eb-cta__title', style: headingStyle( attrs ) }, attrs.title ),
			attrs.text ? el( 'p', { key: 'text', className: 'eb-cta__text' }, attrs.text ) : null,
			el( 'div', { key: 'buttons', className: 'eb-cta__buttons' },
				attrs.buttonText ? el( 'a', { className: 'eb-btn', href: attrs.buttonUrl || '#' }, attrs.buttonText ) : null,
				attrs.secondaryText ? el( 'a', { className: 'eb-btn eb-btn--ghost', href: attrs.secondaryUrl || '#' }, attrs.secondaryText ) : null
			)
		];
	}

	function ctaClass( attrs ) {
		var cls = blockClass( 'eb-cta', attrs );
		if ( 'light' === attrs.variant ) {
			cls += ' is-style-light';
		}
		return cls;
	}

	registerBlockType( 'ephemeral-blocks/cta', {
		title: 'CTA（行動喚起）',
		description: '申し込み・問い合わせへ誘導する大きなCTAバナーです。文字はブロック上で直接編集できます。',
		icon: 'megaphone',
		category: 'ephemeral-blocks',
		keywords: [ 'CTA', '申し込み', '問い合わせ', 'バナー', 'アフィブロック' ],
		supports: supports,
		attributes: {
			title: { type: 'string', default: 'まずは無料で相談してみませんか？' },
			text: { type: 'string', default: '無理な勧誘は一切ありません。お気軽にお問い合わせください。' },
			buttonText: { type: 'string', default: '無料で相談する' },
			buttonUrl: { type: 'string', default: '#' },
			secondaryText: { type: 'string', default: '料金を見る' },
			secondaryUrl: { type: 'string', default: '#' },
			variant: { type: 'string', default: 'gradient' },
			colorStyle: { type: 'string', default: 'blue' },
			accentColor: { type: 'string', default: '' },
			fontSize: { type: 'number', default: 0 },
			headingFontSize: { type: 'number', default: 0 }
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			function urlField( label, key ) {
				return el( TextControl, {
					label: label, value: attrs[ key ] || '',
					onChange: function ( v ) {
						var next = {};
						next[ key ] = v;
						set( next );
					}
				} );
			}
			return editShell( props, [
				designPanel( attrs, set ),
				el( PanelBody, { key: 'cta', title: 'ボタン・背景', initialOpen: false },
					urlField( 'メインボタンのリンクURL', 'buttonUrl' ),
					urlField( 'サブボタンのリンクURL', 'secondaryUrl' ),
					el( SelectControl, {
						label: '背景スタイル',
						value: attrs.variant,
						options: [
							{ label: 'グラデーション', value: 'gradient' },
							{ label: 'ライト（薄い背景）', value: 'light' }
						],
						onChange: function ( v ) { set( { variant: v } ); }
					} )
				)
			], el( 'div', { className: ctaClass( attrs ), style: blockStyle( attrs ) },
				renderCta( attrs, set, true ) ) );
		},
		save: function ( props ) {
			var attrs = props.attributes;
			var extra = { className: ctaClass( attrs ) };
			var style = blockStyle( attrs );
			if ( style ) {
				extra.style = style;
			}
			var blockProps = useBlockProps && useBlockProps.save
				? useBlockProps.save( extra )
				: extra;
			return el( 'div', blockProps, renderCta( attrs, null, false ) );
		}
	} );
	/* ---------------- Button ---------------- */
	var BUTTON_DESIGNS = [
		{ label: 'ベタ塗り（角丸）', value: 'solid' },
		{ label: 'ピル（丸型）', value: 'pill' },
		{ label: 'アウトライン', value: 'outline' },
		{ label: 'グラデーション', value: 'gradient' },
		{ label: 'シャドウ付き', value: 'shadow' },
		{ label: '立体（3D）', value: '3d' },
		{ label: 'ゴースト（薄背景）', value: 'ghost' },
		{ label: '下線リンク風', value: 'underline' }
	];

	function buttonInner( attrs, setAttributes, editing ) {
		var children = [];
		if ( attrs.subText || editing ) {
			children.push( editing
				? rt( 'sub', 'span', 'eb-xbtn__sub', attrs.subText, 'サブテキスト（任意）', function ( v ) { setAttributes( { subText: v } ); } )
				: el( 'span', { key: 'sub', className: 'eb-xbtn__sub' }, attrs.subText ) );
		}
		children.push( editing
			? rt( 'text', 'span', 'eb-xbtn__text', attrs.text, 'ボタンの文字', function ( v ) { setAttributes( { text: v } ); } )
			: el( 'span', { key: 'text', className: 'eb-xbtn__text' }, attrs.text ) );
		if ( attrs.arrow ) {
			children.push( el( 'span', { key: 'arrow', className: 'eb-xbtn__arrow', 'aria-hidden': 'true' }, '→' ) );
		}
		return children;
	}

	function buttonClass( attrs ) {
		var cls = 'eb-xbtn eb-xbtn--' + ( attrs.design || 'solid' ) + ' eb-xbtn--' + ( attrs.size || 'medium' );
		if ( attrs.fullWidth ) { cls += ' is-full'; }
		if ( attrs.shine ) { cls += ' has-shine'; }
		return cls;
	}

	registerBlockType( 'ephemeral-blocks/button', {
		title: 'ボタン',
		description: '8種類のデザインから選べるボタンです。文字はブロック上で直接編集できます。',
		icon: 'button',
		category: 'ephemeral-blocks',
		keywords: [ 'ボタン', 'button', 'リンク', 'CTA', '申し込み' ],
		supports: supports,
		attributes: {
			text: { type: 'string', default: '詳しくはこちら' },
			subText: { type: 'string', default: '' },
			url: { type: 'string', default: '#' },
			design: { type: 'string', default: 'solid' },
			size: { type: 'string', default: 'medium' },
			align: { type: 'string', default: 'center' },
			arrow: { type: 'boolean', default: true },
			fullWidth: { type: 'boolean', default: false },
			shine: { type: 'boolean', default: false },
			newTab: { type: 'boolean', default: false },
			colorStyle: { type: 'string', default: 'blue' },
			accentColor: { type: 'string', default: '' },
			fontSize: { type: 'number', default: 0 },
			headingFontSize: { type: 'number', default: 0 }
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			return editShell( props, [
				designPanel( attrs, set ),
				el( PanelBody, { key: 'btn', title: 'ボタンの設定', initialOpen: true },
					el( SelectControl, { label: 'デザイン', value: attrs.design, options: BUTTON_DESIGNS, onChange: function ( v ) { set( { design: v } ); } } ),
					el( SelectControl, { label: 'サイズ', value: attrs.size, options: [ { label: '小', value: 'small' }, { label: '中', value: 'medium' }, { label: '大', value: 'large' } ], onChange: function ( v ) { set( { size: v } ); } } ),
					el( SelectControl, { label: '配置', value: attrs.align, options: [ { label: '左', value: 'left' }, { label: '中央', value: 'center' }, { label: '右', value: 'right' } ], onChange: function ( v ) { set( { align: v } ); } } ),
					el( TextControl, { label: 'リンクURL', value: attrs.url || '', onChange: function ( v ) { set( { url: v } ); } } ),
					el( ToggleControl, { label: '矢印を表示', checked: !! attrs.arrow, onChange: function ( v ) { set( { arrow: v } ); } } ),
					el( ToggleControl, { label: '横幅いっぱい', checked: !! attrs.fullWidth, onChange: function ( v ) { set( { fullWidth: v } ); } } ),
					el( ToggleControl, { label: '光るアニメーション', checked: !! attrs.shine, onChange: function ( v ) { set( { shine: v } ); } } ),
					el( ToggleControl, { label: '新しいタブで開く', checked: !! attrs.newTab, onChange: function ( v ) { set( { newTab: v } ); } } )
				)
			], el( 'div', { className: blockClass( 'eb-xbtn-wrap', attrs ), style: Object.assign( { textAlign: attrs.align }, blockStyle( attrs ) || {} ) },
				el( 'span', { className: buttonClass( attrs ) }, buttonInner( attrs, set, true ) ) ) );
		},
		save: function ( props ) {
			var attrs = props.attributes;
			var extra = { className: blockClass( 'eb-xbtn-wrap', attrs ) };
			var style = Object.assign( { textAlign: attrs.align }, blockStyle( attrs ) || {} );
			extra.style = style;
			var blockProps = useBlockProps && useBlockProps.save ? useBlockProps.save( extra ) : extra;
			var linkProps = { className: buttonClass( attrs ), href: attrs.url || '#' };
			if ( attrs.newTab ) { linkProps.target = '_blank'; linkProps.rel = 'noopener'; }
			return el( 'div', blockProps, el( 'a', linkProps, buttonInner( attrs, null, false ) ) );
		}
	} );

	/* ---------------- Icon box ---------------- */
	var ICON_PATHS = {
		check: 'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z',
		star: 'M12 17.3 18.2 21l-1.6-7 5.4-4.7-7.2-.6L12 2 9.2 8.7 2 9.3 7.4 14l-1.6 7z',
		heart: 'M12 21s-7.5-4.9-10-9.3C.4 8.6 2.3 5 5.7 5c2 0 3.4 1.1 4.3 2.4h4c.9-1.3 2.3-2.4 4.3-2.4 3.4 0 5.3 3.6 3.7 6.7C19.5 16.1 12 21 12 21z',
		phone: 'M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.2.4 2.4.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1z',
		mail: 'M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z',
		clock: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm4.2 14.2L11 13V7h1.5v5.2l4.5 2.7z',
		map: 'M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z',
		shield: 'M12 1 3 5v6c0 5.6 3.8 10.7 9 12 5.2-1.3 9-6.4 9-12V5z',
		truck: 'M20 8h-3V4H3a1 1 0 0 0-1 1v11h2a3 3 0 0 0 6 0h4a3 3 0 0 0 6 0h2v-5zM7 18.5A1.5 1.5 0 1 1 8.5 17 1.5 1.5 0 0 1 7 18.5zm10 0A1.5 1.5 0 1 1 18.5 17 1.5 1.5 0 0 1 17 18.5z',
		smile: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM8.5 14.5A2.9 2.9 0 0 0 12 16.5a2.9 2.9 0 0 0 3.5-2H8.5zM9 9.5A1.5 1.5 0 1 1 10.5 8 1.5 1.5 0 0 1 9 9.5zm6 0A1.5 1.5 0 1 1 16.5 8 1.5 1.5 0 0 1 15 9.5z'
	};
	var ICON_OPTIONS = [
		{ label: 'チェック', value: 'check' }, { label: '星', value: 'star' },
		{ label: 'ハート', value: 'heart' }, { label: '電話', value: 'phone' },
		{ label: 'メール', value: 'mail' }, { label: '時計', value: 'clock' },
		{ label: '地図ピン', value: 'map' }, { label: '盾（安心）', value: 'shield' },
		{ label: 'トラック（配送）', value: 'truck' }, { label: '笑顔', value: 'smile' }
	];

	function iconSvg( name ) {
		return el( 'svg', { viewBox: '0 0 24 24', width: '1em', height: '1em', fill: 'currentColor', 'aria-hidden': 'true' },
			el( 'path', { d: ICON_PATHS[ name ] || ICON_PATHS.check } ) );
	}

	function renderIconBox( attrs, setAttributes, editing ) {
		return [
			el( 'div', { key: 'icon', className: 'eb-iconbox__icon' }, iconSvg( attrs.icon ) ),
			el( 'div', { key: 'body', className: 'eb-iconbox__body' },
				editing
					? rt( 'title', 'p', 'eb-iconbox__title', attrs.title, '見出しを入力', function ( v ) { setAttributes( { title: v } ); }, { style: headingStyle( attrs ) } )
					: el( 'p', { className: 'eb-iconbox__title', style: headingStyle( attrs ) }, attrs.title ),
				editing
					? rt( 'text', 'p', 'eb-iconbox__text', attrs.text, '説明文を入力', function ( v ) { setAttributes( { text: v } ); }, { multiline: true } )
					: el( 'p', { className: 'eb-iconbox__text' }, attrs.text )
			)
		];
	}

	function iconBoxClass( attrs ) {
		return blockClass( 'eb-iconbox', attrs ) + ' is-layout-' + ( attrs.layout || 'left' ) + ' is-bg-' + ( attrs.bgStyle || 'soft' )
			+ ( 'horizontal' === attrs.spLayout ? ' is-sp-horizontal' : '' );
	}

	registerBlockType( 'ephemeral-blocks/icon-box', {
		title: 'アイコンボックス',
		description: 'アイコン＋見出し＋説明文のボックスです。文字はブロック上で直接編集できます。',
		icon: 'screenoptions',
		category: 'ephemeral-blocks',
		keywords: [ 'アイコン', 'ボックス', '特徴', 'メリット' ],
		supports: supports,
		attributes: {
			icon: { type: 'string', default: 'check' },
			title: { type: 'string', default: '安心のサポート体制' },
			text: { type: 'string', default: '専門スタッフが丁寧に対応します。お気軽にご相談ください。' },
			layout: { type: 'string', default: 'left' },
			spLayout: { type: 'string', default: 'default' },
			bgStyle: { type: 'string', default: 'soft' },
			colorStyle: { type: 'string', default: 'blue' },
			accentColor: { type: 'string', default: '' },
			fontSize: { type: 'number', default: 0 },
			headingFontSize: { type: 'number', default: 0 }
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			return editShell( props, [
				designPanel( attrs, set ),
				el( PanelBody, { key: 'iconbox', title: 'アイコンボックスの設定', initialOpen: true },
					el( SelectControl, { label: 'アイコン', value: attrs.icon, options: ICON_OPTIONS, onChange: function ( v ) { set( { icon: v } ); } } ),
					el( SelectControl, { label: 'レイアウト', value: attrs.layout, options: [ { label: 'アイコン左', value: 'left' }, { label: 'アイコン上（中央）', value: 'top' } ], onChange: function ( v ) { set( { layout: v } ); } } ),
					el( SelectControl, { label: 'スマホ表示', value: attrs.spLayout || 'default', options: [ { label: 'そのまま', value: 'default' }, { label: '横並び（アイコン左）', value: 'horizontal' } ], onChange: function ( v ) { set( { spLayout: v } ); } } ),
					el( SelectControl, { label: '背景スタイル', value: attrs.bgStyle, options: [ { label: '薄い背景', value: 'soft' }, { label: '白＋枠線', value: 'border' }, { label: '背景なし', value: 'none' }, { label: 'アクセント色', value: 'accent' } ], onChange: function ( v ) { set( { bgStyle: v } ); } } )
				)
			], el( 'div', { className: iconBoxClass( attrs ), style: blockStyle( attrs ) }, renderIconBox( attrs, set, true ) ) );
		},
		save: function ( props ) {
			var attrs = props.attributes;
			var extra = { className: iconBoxClass( attrs ) };
			var style = blockStyle( attrs );
			if ( style ) { extra.style = style; }
			var blockProps = useBlockProps && useBlockProps.save ? useBlockProps.save( extra ) : extra;
			return el( 'div', blockProps, renderIconBox( attrs, null, false ) );
		}
	} );

	/* ---------------- Logo slider ----------------
	 * Rows: each row has its own images, direction and speed.
	 * Backward compatibility: content saved by beta 0.0.10 (single
	 * row) stores images/direction/speed at the top level and has no
	 * `rows` attribute. While `rows` is empty the block keeps saving
	 * exactly that legacy markup, so old blocks stay valid. Adding a
	 * second row switches to the multi-row markup (`rows` filled,
	 * one .eb-logo-slider__row per row); deleting back down to one
	 * row converts back to the legacy form. The top-level
	 * images/direction/speed are always kept in sync with the first
	 * row as a fallback.
	 */
	function logoSliderIsMulti( attrs ) {
		return !! ( attrs.rows && attrs.rows.length );
	}

	function logoSliderRows( attrs ) {
		if ( logoSliderIsMulti( attrs ) ) {
			return attrs.rows.map( function ( row ) {
				row = row || {};
				return {
					images: row.images || [],
					direction: 'right' === row.direction ? 'right' : 'left',
					speed: row.speed || 60
				};
			} );
		}
		return [ {
			images: attrs.images || [],
			direction: 'right' === attrs.direction ? 'right' : 'left',
			speed: attrs.speed || 60
		} ];
	}

	function commitLogoSliderRows( rows, setAttributes ) {
		var first = rows[ 0 ] || { images: [], direction: 'left', speed: 60 };
		if ( rows.length <= 1 ) {
			setAttributes( {
				rows: [],
				images: first.images || [],
				direction: first.direction,
				speed: first.speed
			} );
		} else {
			setAttributes( {
				rows: rows,
				images: first.images || [],
				direction: first.direction,
				speed: first.speed
			} );
		}
	}

	function updateLogoSliderRow( attrs, setAttributes, index, patch ) {
		var rows = logoSliderRows( attrs );
		if ( ! rows[ index ] ) { return; }
		Object.keys( patch ).forEach( function ( key ) {
			rows[ index ][ key ] = patch[ key ];
		} );
		commitLogoSliderRows( rows, setAttributes );
	}

	function logoSliderStyle( attrs ) {
		var style = {
			'--eb-logo-height': ( attrs.height || 80 ) + 'px',
			'--eb-logo-height-sp': ( attrs.heightSp || 60 ) + 'px',
			'--eb-logo-gap': ( null == attrs.gap ? 40 : attrs.gap ) + 'px'
		};
		if ( logoSliderIsMulti( attrs ) ) {
			style[ '--eb-logo-row-gap' ] =
				( null == attrs.rowGap ? 24 : attrs.rowGap ) + 'px';
		}
		return style;
	}

	function logoSliderClass( attrs ) {
		var cls = blockClass( 'eb-logo-slider', attrs );
		if ( logoSliderIsMulti( attrs ) ) {
			cls += ' is-multi-row';
		} else {
			cls += ' is-direction-' + ( 'right' === attrs.direction ? 'right' : 'left' );
		}
		if ( attrs.pauseOnHover ) {
			cls += ' is-pause-hover';
		}
		return cls;
	}

	function logoItem( image, key, clone, tools ) {
		var img = el( 'img', {
			src: image.url,
			alt: clone ? '' : ( image.alt || '' ),
			loading: 'eager',
			draggable: false
		} );
		var inner = image.link
			? el( 'a', {
				className: 'eb-logo-slider__link',
				href: image.link,
				tabIndex: clone ? -1 : undefined
			}, img )
			: img;
		return el( 'div', { key: key, className: 'eb-logo-slider__item' }, inner, tools || null );
	}

	/*
	 * Saved markup holds the logo set twice so the loop already works
	 * without JavaScript (translateX -50%). The front-end script
	 * (assets/js/logo-slider.js) clones the set further when one set
	 * is narrower than the viewport, so the loop never runs dry.
	 * In the editor the clone set is hidden and items get move/delete
	 * tools instead of scrolling.
	 */
	function renderLogoSliderTrack( images, setImages, editing ) {
		var set = el( 'div', { key: 'set', className: 'eb-logo-slider__set' },
			images.map( function ( image, i ) {
				return logoItem( image, i, false,
					editing ? itemTools( images, i, setImages ) : null );
			} ) );
		var clone = el( 'div', {
			key: 'clone', className: 'eb-logo-slider__set', 'aria-hidden': 'true'
		}, images.map( function ( image, i ) {
			return logoItem( image, i, true, null );
		} ) );

		return el( 'div', { className: 'eb-logo-slider__viewport' },
			el( 'div', { className: 'eb-logo-slider__track' }, set, clone ) );
	}

	function renderLogoSliderSave( attrs ) {
		if ( ! logoSliderIsMulti( attrs ) ) {
			var images = attrs.images || [];
			return images.length
				? renderLogoSliderTrack( images, null, false )
				: null;
		}
		return logoSliderRows( attrs ).map( function ( row, i ) {
			if ( ! row.images.length ) {
				return null;
			}
			return el( 'div', {
				key: i,
				className: 'eb-logo-slider__row is-direction-' + row.direction,
				'data-eb-logo-speed': row.speed || 60
			}, renderLogoSliderTrack( row.images, null, false ) );
		} );
	}

	registerBlockType( 'ephemeral-blocks/logo-slider', {
		title: 'ロゴスライダー',
		description: 'ロゴ画像を画面の端から端まで無限ループで流すスライダーです。テーマのサイト幅・マージンを無視して全幅表示されます。行を複数に増やして、行ごとに流れる方向を変えることもできます。',
		icon: 'images-alt2',
		category: 'ephemeral-blocks',
		keywords: [ 'ロゴ', 'スライダー', '無限ループ', 'フルワイド', '全幅', '取引先', '掲載メディア' ],
		supports: supports,
		attributes: {
			images: { type: 'array', default: [] },
			direction: { type: 'string', default: 'left' },
			speed: { type: 'number', default: 60 },
			rows: { type: 'array', default: [] },
			rowGap: { type: 'number', default: 24 },
			height: { type: 'number', default: 80 },
			heightSp: { type: 'number', default: 60 },
			gap: { type: 'number', default: 40 },
			pauseOnHover: { type: 'boolean', default: true },
			align: { type: 'string', default: 'full' },
			colorStyle: { type: 'string', default: 'blue' },
			accentColor: { type: 'string', default: '' },
			fontSize: { type: 'number', default: 0 },
			headingFontSize: { type: 'number', default: 0 }
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			var rows = logoSliderRows( attrs );

			function mediaButtonForRow( rowIndex ) {
				if ( ! MediaUpload ) {
					return null;
				}
				var rowImages = rows[ rowIndex ].images;
				return el( MediaUploadCheck, { key: 'media-check-' + rowIndex },
					el( MediaUpload, {
						onSelect: function ( media ) {
							var list = Array.isArray( media ) ? media : [ media ];
							updateLogoSliderRow( attrs, set, rowIndex, {
								images: list.map( function ( m ) {
									var prev = rowImages.filter( function ( image ) {
										return image.id === m.id;
									} )[ 0 ];
									return {
										id: m.id,
										url: m.url,
										alt: m.alt || '',
										link: prev ? ( prev.link || '' ) : ''
									};
								} )
							} );
						},
						allowedTypes: [ 'image' ],
						multiple: true,
						gallery: false,
						value: rowImages.map( function ( image ) { return image.id; } ),
						render: function ( obj ) {
							return el( Button, {
								variant: 'primary',
								onClick: obj.open
							}, rowImages.length ? 'ロゴ画像を選択／追加' : 'ロゴ画像を選択' );
						}
					} ) );
			}

			function addRow() {
				var next = logoSliderRows( attrs );
				var last = next[ next.length - 1 ];
				next.push( {
					images: [],
					/* Alternate the direction so a new row flows the
					 * other way until the user changes it. */
					direction: 'right' === last.direction ? 'left' : 'right',
					speed: last.speed || 60
				} );
				commitLogoSliderRows( next, set );
			}

			var rowPanels = [];
			rows.forEach( function ( row, i ) {
				rowPanels.push( el( 'p', {
					key: 'row-label-' + i,
					className: 'eb-logo-slider__panel-row-label'
				}, ( i + 1 ) + '行目' ) );
				rowPanels.push( el( SelectControl, {
					key: 'row-direction-' + i,
					label: '流れる方向',
					value: row.direction,
					options: [
						{ label: '右から左へ', value: 'left' },
						{ label: '左から右へ', value: 'right' }
					],
					onChange: function ( v ) {
						updateLogoSliderRow( attrs, set, i, { direction: v } );
					}
				} ) );
				rowPanels.push( el( RangeControl, {
					key: 'row-speed-' + i,
					label: '流れる速さ（px/秒）',
					value: row.speed,
					min: 10,
					max: 200,
					step: 5,
					help: '数値が大きいほど速く流れます。ロゴの数によらず同じ速さになります。',
					onChange: function ( v ) {
						updateLogoSliderRow( attrs, set, i, { speed: v || 60 } );
					}
				} ) );
			} );

			var commonControls = [
				el( RangeControl, {
					key: 'height',
					label: '画像の高さ・PC（px）',
					value: attrs.height,
					min: 24,
					max: 200,
					step: 2,
					onChange: function ( v ) { set( { height: v || 80 } ); }
				} ),
				el( RangeControl, {
					key: 'height-sp',
					label: '画像の高さ・スマホ（px）',
					value: attrs.heightSp,
					min: 20,
					max: 160,
					step: 2,
					onChange: function ( v ) { set( { heightSp: v || 60 } ); }
				} ),
				el( RangeControl, {
					key: 'gap',
					label: '画像と画像の間隔（px）',
					value: attrs.gap,
					min: 0,
					max: 160,
					step: 2,
					onChange: function ( v ) { set( { gap: null == v ? 40 : v } ); }
				} )
			];
			if ( rows.length > 1 ) {
				commonControls.push( el( RangeControl, {
					key: 'row-gap',
					label: '行と行の間隔（px）',
					value: null == attrs.rowGap ? 24 : attrs.rowGap,
					min: 0,
					max: 120,
					step: 2,
					onChange: function ( v ) { set( { rowGap: null == v ? 24 : v } ); }
				} ) );
			}
			commonControls.push( el( ToggleControl, {
				key: 'pause',
				label: 'ホバーで一時停止',
				checked: !! attrs.pauseOnHover,
				onChange: function ( v ) { set( { pauseOnHover: v } ); }
			} ) );

			var linkControls = [];
			rows.forEach( function ( row, r ) {
				row.images.forEach( function ( image, i ) {
					linkControls.push( el( TextControl, {
						key: r + '-' + i,
						label: ( rows.length > 1 ? ( r + 1 ) + '行目・' : '' )
							+ ( image.alt || ( ( i + 1 ) + '件目のロゴ' ) ) + 'のリンクURL',
						value: image.link || '',
						onChange: function ( v ) {
							var next = cloneItems( row.images );
							next[ i ].link = v;
							updateLogoSliderRow( attrs, set, r, { images: next } );
						}
					} ) );
				} );
			} );
			var linkPanel = linkControls.length
				? el( PanelBody, { key: 'links', title: 'ロゴのリンクURL（任意）', initialOpen: false },
					linkControls )
				: null;

			var canvasRows = rows.map( function ( row, i ) {
				return el( 'div', { key: 'edit-row-' + i, className: 'eb-logo-slider__edit-row' },
					el( 'div', { className: 'eb-logo-slider__edit-row-header' },
						el( 'span', { className: 'eb-logo-slider__edit-row-label' },
							( i + 1 ) + '行目（'
							+ ( 'right' === row.direction ? '左から右へ' : '右から左へ' )
							+ '）' ),
						el( 'span', { className: 'eb-logo-slider__row-tools' },
							itemTools( rows, i, function ( next ) {
								commitLogoSliderRows( next, set );
							} ) )
					),
					row.images.length
						? renderLogoSliderTrack( row.images, function ( nextImages ) {
							updateLogoSliderRow( attrs, set, i, { images: nextImages } );
						}, true )
						: el( 'div', { className: 'eb-logo-slider__placeholder' },
							( i + 1 ) + '行目のロゴ画像がまだ選択されていません。下のボタンから複数選択できます。' ),
					el( 'div', { className: 'eb-logo-slider__actions' },
						mediaButtonForRow( i ) )
				);
			} );

			return editShell( props, [
				el( PanelBody, { key: 'logo-slider', title: 'ロゴスライダーの設定', initialOpen: true },
					rowPanels.concat( commonControls ) ),
				linkPanel
			], el( 'div', { className: logoSliderClass( attrs ), style: logoSliderStyle( attrs ) },
				canvasRows,
				addButton( 'add-logo-row', '行を追加', addRow )
			) );
		},
		save: function ( props ) {
			var attrs = props.attributes;
			var rows = logoSliderRows( attrs );
			var extra = {
				className: logoSliderClass( attrs ),
				style: logoSliderStyle( attrs ),
				'data-eb-logo-speed': rows[ 0 ].speed || 60
			};
			var blockProps = useBlockProps && useBlockProps.save
				? useBlockProps.save( extra )
				: extra;
			return el( 'div', blockProps, renderLogoSliderSave( attrs ) );
		}
	} );
} )( window.wp );
