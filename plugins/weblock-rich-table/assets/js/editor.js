(function (wp) {
	'use strict';
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ColorPalette = wp.components.ColorPalette;
	var Button = wp.components.Button;
	var RangeControl = wp.components.RangeControl;

	var CHART_TYPES = [
		{ value: 'none', label: 'グラフなし（表のみ）' },
		{ value: 'bar', label: '縦棒グラフ' },
		{ value: 'horizontal-bar', label: '横棒グラフ' },
		{ value: 'stacked-bar', label: '積み上げ棒グラフ' },
		{ value: 'line', label: '折れ線グラフ' },
		{ value: 'area', label: '面グラフ' },
		{ value: 'stacked-line', label: '積み上げ面グラフ' },
		{ value: 'pie', label: '円グラフ' },
		{ value: 'doughnut', label: 'ドーナツグラフ' },
		{ value: 'radar', label: 'レーダーチャート' },
		{ value: 'polar', label: '極座標グラフ' },
		{ value: 'scatter', label: '散布図' },
		{ value: 'bubble', label: 'バブルチャート' },
		{ value: 'combo', label: '複合グラフ（棒＋折れ線）' }
	];

	function chartData(cells, headerRow, headerCol) {
		var startRow = headerRow ? 1 : 0;
		var startCol = headerCol ? 1 : 0;
		var labels = [];
		var datasets = [];
		for (var r = startRow; r < cells.length; r++) {
			labels.push(cells[r][0] || '');
		}
		for (var c = startCol; c < (cells[0] || []).length; c++) {
			var data = [];
			for (var r2 = startRow; r2 < cells.length; r2++) {
				var num = parseFloat(String(cells[r2][c] || '').replace(/[^0-9.\-]/g, ''));
				data.push(isNaN(num) ? 0 : num);
			}
			datasets.push({ label: headerRow ? (cells[0][c] || '') : '系列' + (c + 1), data: data });
		}
		return { labels: labels, datasets: datasets };
	}

	function Edit(props) {
		var a = props.attributes;
		var canvasRef = useRef(null);
		var cells = a.cells;

		useEffect(function () {
			if (a.chartType !== 'none' && canvasRef.current && window.wbrtDraw) {
				var d = chartData(cells, a.headerRow, a.headerCol);
				window.wbrtDraw(canvasRef.current, a.chartType, d.labels, d.datasets, { legend: a.chartLegend });
			}
		});

		function setCell(r, c, value) {
			var next = cells.map(function (row) { return row.slice(); });
			next[r][c] = value;
			props.setAttributes({ cells: next });
		}
		function addRow() {
			var next = cells.map(function (row) { return row.slice(); });
			next.push(new Array(cells[0].length).fill(''));
			props.setAttributes({ cells: next });
		}
		function removeRow() {
			if (cells.length <= 1) return;
			props.setAttributes({ cells: cells.slice(0, -1) });
		}
		function addCol() {
			props.setAttributes({ cells: cells.map(function (row) { return row.concat(['']); }) });
		}
		function removeCol() {
			if (cells[0].length <= 1) return;
			props.setAttributes({ cells: cells.map(function (row) { return row.slice(0, -1); }) });
		}
		function importTsv(text) {
			var rows = text.trim().split(/\r?\n/).map(function (line) { return line.split('\t'); });
			if (rows.length && rows[0].length) props.setAttributes({ cells: rows });
		}

		var tableStyle = { borderCollapse: 'collapse', width: '100%', tableLayout: a.fixedLayout ? 'fixed' : 'auto' };
		var cellBase = {
			border: a.borderWidth + 'px solid ' + a.borderColor,
			padding: '8px 10px',
			textAlign: a.align,
			fontSize: '15px'
		};

		return el('div', { className: 'wbrt-editor' },
			el(InspectorControls, null,
				el(PanelBody, { title: '表の設定', initialOpen: true },
					el(ToggleControl, { label: '1行目を見出しにする', checked: a.headerRow, onChange: function (v) { props.setAttributes({ headerRow: v }); } }),
					el(ToggleControl, { label: '1列目を見出しにする', checked: a.headerCol, onChange: function (v) { props.setAttributes({ headerCol: v }); } }),
					el(ToggleControl, { label: '縞模様（ゼブラ）', checked: a.zebra, onChange: function (v) { props.setAttributes({ zebra: v }); } }),
					el(ToggleControl, { label: '見出しを改行させない', checked: a.headerNoWrap, onChange: function (v) { props.setAttributes({ headerNoWrap: v }); } }),
					el(ToggleControl, { label: '列幅を均等に固定', checked: a.fixedLayout, onChange: function (v) { props.setAttributes({ fixedLayout: v }); } }),
					el(ToggleControl, { label: '◎○×△を色付きアイコンで表示', checked: a.symbolIcons, onChange: function (v) { props.setAttributes({ symbolIcons: v }); } }),
					el(SelectControl, {
						label: '文字の寄せ', value: a.align,
						options: [{ value: 'left', label: '左寄せ' }, { value: 'center', label: '中央' }, { value: 'right', label: '右寄せ' }],
						onChange: function (v) { props.setAttributes({ align: v }); }
					}),
					el(RangeControl, { label: '罫線の太さ', value: a.borderWidth, min: 0, max: 4, onChange: function (v) { props.setAttributes({ borderWidth: v }); } }),
					el('p', null, '罫線の色'),
					el(ColorPalette, { value: a.borderColor, onChange: function (v) { props.setAttributes({ borderColor: v || '#e3e7ee' }); } }),
					el('p', null, '見出しの背景色'),
					el(ColorPalette, { value: a.headerBg, onChange: function (v) { props.setAttributes({ headerBg: v || '#f7f8fa' }); } }),
					el('p', null, '見出しの文字色'),
					el(ColorPalette, { value: a.headerColor, onChange: function (v) { props.setAttributes({ headerColor: v || '#16181d' }); } }),
					el(TextControl, { label: 'キャプション', value: a.caption, onChange: function (v) { props.setAttributes({ caption: v }); } })
				),
				el(PanelBody, { title: 'スマホ表示', initialOpen: true },
					el(ToggleControl, { label: 'スマホで左右スクロール', checked: a.mobileScroll, onChange: function (v) { props.setAttributes({ mobileScroll: v }); } }),
					el(ToggleControl, { label: 'スマホで縦並び（カード表示）', checked: a.mobileStack, onChange: function (v) { props.setAttributes({ mobileStack: v }); } })
				),
				el(PanelBody, { title: 'グラフ化', initialOpen: true },
					el(SelectControl, {
						label: 'グラフの種類', value: a.chartType, options: CHART_TYPES,
						onChange: function (v) { props.setAttributes({ chartType: v }); }
					}),
					el(ToggleControl, { label: '凡例を表示', checked: a.chartLegend, onChange: function (v) { props.setAttributes({ chartLegend: v }); } }),
					el(SelectControl, {
						label: '表とグラフの表示', value: a.chartPosition,
						options: [
							{ value: 'below', label: '表の下にグラフ' },
							{ value: 'above', label: '表の上にグラフ' },
							{ value: 'chart-only', label: 'グラフのみ' },
							{ value: 'toggle', label: '切り替えボタン付き' }
						],
						onChange: function (v) { props.setAttributes({ chartPosition: v }); }
					}),
					el('p', { style: { fontSize: '12px', color: '#5b6472' } }, '1列目が項目名、2列目以降が数値としてグラフ化されます。見出し行は系列名になります。')
				),
				el(PanelBody, { title: '貼り付けインポート', initialOpen: false },
					el('p', { style: { fontSize: '12px' } }, 'Excelやスプレッドシートの範囲をコピーして貼り付けると表になります。'),
					el('textarea', {
						style: { width: '100%', fontSize: '16px' }, rows: 4, placeholder: 'ここに貼り付け',
						onChange: function (e) { if (e.target.value.indexOf('\t') !== -1) importTsv(e.target.value); }
					})
				)
			),
			a.chartType !== 'none' && (a.chartPosition === 'above' || a.chartPosition === 'chart-only')
				? el('canvas', { ref: canvasRef, style: { width: '100%' } })
				: null,
			el('div', { style: { overflowX: 'auto' } },
				el('table', { style: tableStyle },
					el('tbody', null, cells.map(function (row, r) {
						return el('tr', { key: r }, row.map(function (cell, c) {
							var isHeader = (a.headerRow && r === 0) || (a.headerCol && c === 0);
							var style = Object.assign({}, cellBase, isHeader
								? { background: a.headerBg, color: a.headerColor, fontWeight: '700', whiteSpace: a.headerNoWrap ? 'nowrap' : 'normal' }
								: (a.zebra && r % 2 === 0 ? { background: '#fafbfc' } : {}));
							return el(isHeader ? 'th' : 'td', { key: c, style: style },
								el('input', {
									value: cell,
									style: { width: '100%', border: 'none', background: 'transparent', fontSize: '16px', textAlign: a.align, fontWeight: isHeader ? '700' : '400', color: 'inherit' },
									onChange: function (e) { setCell(r, c, e.target.value); }
								})
							);
						}));
					}))
				)
			),
			el('div', { style: { display: 'flex', gap: '8px', marginTop: '10px', flexWrap: 'wrap' } },
				el(Button, { variant: 'secondary', onClick: addRow }, '＋ 行を追加'),
				el(Button, { variant: 'secondary', onClick: removeRow }, '− 行を削除'),
				el(Button, { variant: 'secondary', onClick: addCol }, '＋ 列を追加'),
				el(Button, { variant: 'secondary', onClick: removeCol }, '− 列を削除')
			),
			a.chartType !== 'none' && a.chartPosition !== 'above' && a.chartPosition !== 'chart-only'
				? el('canvas', { ref: canvasRef, style: { width: '100%', marginTop: '16px' } })
				: null
		);
	}

	wp.blocks.registerBlockType('weblock/rich-table', {
		title: 'WeBlock Rich Table',
		description: '表を作成し、グラフにも変換できるテーブルブロック',
		icon: 'editor-table',
		category: 'widgets',
		attributes: {
			cells: { type: 'array', default: [['項目', '2024年', '2025年'], ['売上', '120', '180'], ['利益', '30', '55'], ['顧客数', '80', '110']] },
			headerRow: { type: 'boolean', default: true },
			headerCol: { type: 'boolean', default: true },
			zebra: { type: 'boolean', default: false },
			headerNoWrap: { type: 'boolean', default: true },
			fixedLayout: { type: 'boolean', default: false },
			symbolIcons: { type: 'boolean', default: true },
			align: { type: 'string', default: 'left' },
			borderWidth: { type: 'number', default: 1 },
			borderColor: { type: 'string', default: '#e3e7ee' },
			headerBg: { type: 'string', default: '#f7f8fa' },
			headerColor: { type: 'string', default: '#16181d' },
			caption: { type: 'string', default: '' },
			mobileScroll: { type: 'boolean', default: true },
			mobileStack: { type: 'boolean', default: false },
			chartType: { type: 'string', default: 'none' },
			chartLegend: { type: 'boolean', default: true },
			chartPosition: { type: 'string', default: 'below' }
		},
		edit: Edit,
		save: function () { return null; }
	});
})(window.wp);
