( function ( blocks, element, blockEditor, components ) {
	'use strict';
	var el = element.createElement;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var ToggleControl = components.ToggleControl;
	var SelectControl = components.SelectControl;
	var RangeControl = components.RangeControl;

	blocks.registerBlockType( 'weblock/search', {
		edit: function ( props ) {
			var a = props.attributes;
			function set( key ) {
				return function ( value ) {
					var next = {};
					next[ key ] = value;
					props.setAttributes( next );
				};
			}
			return el(
				'div',
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: '検索フォーム設定', initialOpen: true },
						el( SelectControl, { label: '表示形式', value: a.display, options: [ { label: 'そのまま表示', value: 'inline' }, { label: '検索アイコン→モーダル', value: 'modal' } ], onChange: set( 'display' ) } ),
						el( TextControl, { label: '見出し（任意）', value: a.title, onChange: set( 'title' ) } ),
						el( TextControl, { label: '投稿タイプ', value: a.post_type, onChange: set( 'post_type' ), help: '例: post / wb_plugin' } ),
						el( TextControl, { label: 'タクソノミー（任意）', value: a.taxonomy, onChange: set( 'taxonomy' ), help: '例: category' } ),
						el( TextControl, { label: 'カスタムフィールドキー（任意）', value: a.meta_key, onChange: set( 'meta_key' ), help: '例: _wb_category（値は自動取得）' } ),
						el( SelectControl, {
							label: '絞り込みの表示形式',
							value: a.control,
							options: [
								{ label: 'チェックボックス', value: 'checkbox' },
								{ label: 'ラジオボタン', value: 'radio' },
								{ label: 'セレクト', value: 'select' },
							],
							onChange: set( 'control' ),
						} ),
						el( ToggleControl, { label: 'キーワード欄を表示', checked: a.show_keyword, onChange: set( 'show_keyword' ) } ),
						el( ToggleControl, { label: '期間（開始日〜終了日）を表示', checked: a.show_date, onChange: set( 'show_date' ) } ),
						el( ToggleControl, { label: 'タクソノミー絞り込みを表示', checked: a.show_taxonomy, onChange: set( 'show_taxonomy' ) } ),
						el( ToggleControl, { label: 'カスタムフィールド絞り込みを表示', checked: a.show_meta, onChange: set( 'show_meta' ) } ),
						el( ToggleControl, { label: '未検索時も全件表示', checked: a.show_all, onChange: set( 'show_all' ) } ),
						el( RangeControl, { label: '表示件数', value: a.per_page, min: 1, max: 100, onChange: set( 'per_page' ) } )
					)
				),
				el(
					'div',
					{ style: { border: '1px solid #e5e7eb', padding: '20px', background: '#fff' } },
					el( 'strong', null, a.title || '検索フォーム' ),
					el(
						'p',
						{ style: { margin: '8px 0 0', color: '#6b7280', fontSize: '13px' } },
						'投稿タイプ: ' + a.post_type + ( a.meta_key ? ' ／ フィールド: ' + a.meta_key : '' ) + ( a.taxonomy ? ' ／ タクソノミー: ' + a.taxonomy : '' )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components );
