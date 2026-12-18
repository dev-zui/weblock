( function ( blocks, element, serverSideRender, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'weblock/toc', {
		edit: function () {
			return el(
				'div',
				{ className: 'wbtoc-block-editor' },
				el( serverSideRender, { block: 'weblock/toc' } )
			);
		},
		save: function () {
			return null; // Dynamic block: rendered on the server.
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.i18n );
