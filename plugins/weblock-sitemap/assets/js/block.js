( function ( blocks, element, serverSideRender, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;

	blocks.registerBlockType( 'weblock/sitemap', {
		edit: function ( props ) {
			var groupby = props.attributes.groupby || '';
			return el(
				'div',
				{ className: 'wbsm-block-editor' },
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'サイトマップ設定', 'weblock-sitemap' ) },
						el( SelectControl, {
							label: __( 'グループ分け', 'weblock-sitemap' ),
							value: groupby,
							options: [
								{ label: __( '設定に従う', 'weblock-sitemap' ), value: '' },
								{ label: __( '投稿タイプ別', 'weblock-sitemap' ), value: 'type' },
								{ label: __( 'カテゴリ別（投稿）', 'weblock-sitemap' ), value: 'category' }
							],
							onChange: function ( value ) {
								props.setAttributes( { groupby: value } );
							}
						} )
					)
				),
				el( serverSideRender, {
					block: 'weblock/sitemap',
					attributes: props.attributes
				} )
			);
		},
		save: function () {
			return null; // Dynamic block: rendered on the server.
		}
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.serverSideRender,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
