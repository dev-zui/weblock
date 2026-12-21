(function (wp) {
	'use strict';

	if (!wp || !wp.hooks || typeof wbicEditor === 'undefined') {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var BlockControls = wp.blockEditor.BlockControls;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var Notice = wp.components.Notice;
	var ToolbarGroup = wp.components.ToolbarGroup;
	var ToolbarButton = wp.components.ToolbarButton;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;

	function ConvertPanel(props) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var busyState = useState('');
		var busy = busyState[0];
		var setBusy = busyState[1];
		var noticeState = useState(null);
		var notice = noticeState[0];
		var setNotice = noticeState[1];

		function convert(format) {
			if (!attributes.id || busy) {
				return;
			}
			setBusy(format);
			setNotice(null);
			wp.apiFetch({
				path: '/weblock-image-conversion/v1/convert',
				method: 'POST',
				data: { id: attributes.id, format: format }
			})
				.then(function (result) {
					var updates = { url: result.url };
					if (attributes.href && attributes.linkDestination === 'media') {
						updates.href = result.url;
					}
					setAttributes(updates);
					setNotice({
						status: 'success',
						text: wbicEditor.i18n.done.replace('%s', format.toUpperCase())
					});
				})
				.catch(function (error) {
					setNotice({
						status: 'error',
						text: (error && error.message) || wbicEditor.i18n.failed
					});
				})
				.finally(function () {
					setBusy('');
				});
		}

		function formatButton(format, label, unsupportedLabel) {
			var supported = !!wbicEditor.support[format];
			return el(
				Button,
				{
					key: format,
					variant: 'secondary',
					disabled: !supported || !attributes.id || !!busy,
					onClick: function () { convert(format); },
					style: { marginRight: '8px', marginBottom: '8px' }
				},
				busy === format
					? wbicEditor.i18n.converting
					: supported
						? label
						: unsupportedLabel
			);
		}

		return el(
			Fragment,
			null,
			el(
				BlockControls,
				null,
				el(
					ToolbarGroup,
					null,
					el(ToolbarButton, {
						icon: 'format-image',
						label: wbicEditor.i18n.toWebp,
						disabled: !wbicEditor.support.webp || !attributes.id || !!busy,
						onClick: function () { convert('webp'); }
					}),
					el(ToolbarButton, {
						icon: 'format-image',
						label: wbicEditor.i18n.toAvif,
						disabled: !wbicEditor.support.avif || !attributes.id || !!busy,
						onClick: function () { convert('avif'); }
					})
				)
			),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: wbicEditor.i18n.panel, initialOpen: true },
					attributes.id
						? el('p', null, wbicEditor.i18n.help)
						: el('p', null, wbicEditor.i18n.noId),
					formatButton('webp', wbicEditor.i18n.toWebp, wbicEditor.i18n.webpNo),
					formatButton('avif', wbicEditor.i18n.toAvif, wbicEditor.i18n.avifNo),
					notice
						? el(
							Notice,
							{
								status: notice.status,
								isDismissible: true,
								onRemove: function () { setNotice(null); }
							},
							notice.text
						)
						: null
				)
			)
		);
	}

	var withConvertButtons = createHigherOrderComponent(function (BlockEdit) {
		return function (props) {
			if (props.name !== 'core/image') {
				return el(BlockEdit, props);
			}
			return el(
				Fragment,
				null,
				el(BlockEdit, props),
				el(ConvertPanel, props)
			);
		};
	}, 'withWeBlockImageConversion');

	wp.hooks.addFilter(
		'editor.BlockEdit',
		'weblock-image-conversion/image-convert',
		withConvertButtons
	);
})(window.wp);
