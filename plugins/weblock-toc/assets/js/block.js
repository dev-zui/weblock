( function ( blocks, element, serverSideRender, i18n, blockEditor, components ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'weblock/toc', {
		edit: function () {
			var blockProps = blockEditor.useBlockProps( { className: 'wbtoc-block-editor' } );
			return el(
				'div',
				blockProps,
				el(
					components.Disabled,
					null,
					el( serverSideRender, { block: 'weblock/toc' } )
				)
			);
		},
		save: function () {
			return null; // Dynamic block: rendered on the server.
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.i18n, window.wp.blockEditor, window.wp.components );
