/* WeBlock Rich Table chart renderer (no dependencies) */
(function () {
	'use strict';
	var PALETTE = ['#c80100', '#14508c', '#1a9e6b', '#f2a900', '#7b4bb7', '#00a3b4', '#e45a84', '#5b6472', '#8bc34a', '#ff7043'];

	function draw(canvas, type, labels, datasets, opts) {
		var dpr = window.devicePixelRatio || 1;
		var w = canvas.clientWidth || 640;
		var h = Math.round(w * 0.55);
		canvas.width = w * dpr;
		canvas.height = h * dpr;
		canvas.style.height = h + 'px';
		var ctx = canvas.getContext('2d');
		ctx.scale(dpr, dpr);
		ctx.font = '12px sans-serif';
		ctx.fillStyle = '#333';
		var pad = { l: 48, r: 16, t: 24, b: 44 };
		var cw = w - pad.l - pad.r;
		var ch = h - pad.t - pad.b;
		var max = 0, min = 0;
		datasets.forEach(function (ds) {
			ds.data.forEach(function (v) { if (v > max) max = v; if (v < min) min = v; });
		});
		if (type === 'stacked-bar' || type === 'stacked-line') {
			max = 0;
			labels.forEach(function (_, i) {
				var sum = 0;
				datasets.forEach(function (ds) { sum += Math.max(0, ds.data[i] || 0); });
				if (sum > max) max = sum;
			});
		}
		if (max === min) max = min + 1;
		var range = max - min;
		function Y(v) { return pad.t + ch - ((v - min) / range) * ch; }

		function axes() {
			ctx.strokeStyle = '#e3e7ee';
			ctx.fillStyle = '#5b6472';
			ctx.textAlign = 'right';
			for (var i = 0; i <= 4; i++) {
				var v = min + range * i / 4;
				var y = Y(v);
				ctx.beginPath(); ctx.moveTo(pad.l, y); ctx.lineTo(pad.l + cw, y); ctx.stroke();
				ctx.fillText(String(Math.round(v * 100) / 100), pad.l - 6, y + 4);
			}
			ctx.textAlign = 'center';
			labels.forEach(function (label, i) {
				var x = pad.l + cw * (labels.length === 1 ? 0.5 : i / (labels.length - 1));
				if (type.indexOf('bar') !== -1) x = pad.l + cw * (i + 0.5) / labels.length;
				ctx.fillText(label, x, h - 24);
			});
		}
		function legend() {
			if (!opts.legend) return;
			ctx.textAlign = 'left';
			var x = pad.l;
			datasets.forEach(function (ds, i) {
				ctx.fillStyle = PALETTE[i % PALETTE.length];
				ctx.fillRect(x, 4, 12, 12);
				ctx.fillStyle = '#333';
				ctx.fillText(ds.label, x + 16, 14);
				x += 24 + ctx.measureText(ds.label).width + 16;
			});
		}

		if (type === 'pie' || type === 'doughnut' || type === 'polar') {
			var data = datasets[0] ? datasets[0].data : [];
			var total = data.reduce(function (a, b) { return a + Math.abs(b); }, 0) || 1;
			var cx = w / 2, cy = h / 2 + 8, r = Math.min(w, h) / 2 - 44;
			var start = -Math.PI / 2;
			data.forEach(function (v, i) {
				var angle = (Math.abs(v) / total) * Math.PI * 2;
				var rr = type === 'polar' ? r * (Math.abs(v) / (max || 1)) : r;
				ctx.beginPath();
				ctx.moveTo(cx, cy);
				ctx.arc(cx, cy, rr, start, start + angle);
				ctx.closePath();
				ctx.fillStyle = PALETTE[i % PALETTE.length];
				ctx.globalAlpha = type === 'polar' ? 0.75 : 1;
				ctx.fill();
				ctx.globalAlpha = 1;
				ctx.strokeStyle = '#fff';
				ctx.stroke();
				var mid = start + angle / 2;
				ctx.fillStyle = '#333';
				ctx.textAlign = 'center';
				ctx.fillText(labels[i] + ' ' + v, cx + Math.cos(mid) * (r + 22), cy + Math.sin(mid) * (r + 22));
				start += angle;
			});
			if (type === 'doughnut') {
				ctx.beginPath();
				ctx.arc(cx, cy, r * 0.55, 0, Math.PI * 2);
				ctx.fillStyle = '#fff';
				ctx.fill();
			}
			return;
		}

		if (type === 'radar') {
			var cx2 = w / 2, cy2 = h / 2 + 8, r2 = Math.min(w, h) / 2 - 48;
			var n = labels.length;
			ctx.strokeStyle = '#e3e7ee';
			for (var ring = 1; ring <= 4; ring++) {
				ctx.beginPath();
				for (var i2 = 0; i2 <= n; i2++) {
					var a = -Math.PI / 2 + (i2 % n) / n * Math.PI * 2;
					var rr2 = r2 * ring / 4;
					var x2 = cx2 + Math.cos(a) * rr2, y2 = cy2 + Math.sin(a) * rr2;
					if (i2 === 0) ctx.moveTo(x2, y2); else ctx.lineTo(x2, y2);
				}
				ctx.stroke();
			}
			ctx.fillStyle = '#5b6472'; ctx.textAlign = 'center';
			labels.forEach(function (label, i) {
				var a = -Math.PI / 2 + i / n * Math.PI * 2;
				ctx.fillText(label, cx2 + Math.cos(a) * (r2 + 20), cy2 + Math.sin(a) * (r2 + 20));
			});
			datasets.forEach(function (ds, di) {
				ctx.beginPath();
				ds.data.forEach(function (v, i) {
					var a = -Math.PI / 2 + i / n * Math.PI * 2;
					var rr3 = r2 * ((v - min) / range);
					var x3 = cx2 + Math.cos(a) * rr3, y3 = cy2 + Math.sin(a) * rr3;
					if (i === 0) ctx.moveTo(x3, y3); else ctx.lineTo(x3, y3);
				});
				ctx.closePath();
				ctx.fillStyle = PALETTE[di % PALETTE.length];
				ctx.globalAlpha = 0.25; ctx.fill(); ctx.globalAlpha = 1;
				ctx.strokeStyle = PALETTE[di % PALETTE.length]; ctx.lineWidth = 2; ctx.stroke(); ctx.lineWidth = 1;
			});
			legend();
			return;
		}

		axes();
		legend();

		if (type === 'bar' || type === 'stacked-bar') {
			var groupW = cw / labels.length;
			var barW = type === 'stacked-bar' ? groupW * 0.55 : Math.min(36, groupW * 0.8 / datasets.length);
			labels.forEach(function (_, i) {
				var base = Y(Math.max(0, min));
				var stackY = base;
				datasets.forEach(function (ds, di) {
					var v = ds.data[i] || 0;
					ctx.fillStyle = PALETTE[di % PALETTE.length];
					if (type === 'stacked-bar') {
						var hh = (v / range) * ch;
						ctx.fillRect(pad.l + groupW * i + (groupW - barW) / 2, stackY - hh, barW, hh);
						stackY -= hh;
					} else {
						var x = pad.l + groupW * i + (groupW - barW * datasets.length) / 2 + barW * di;
						ctx.fillRect(x, Y(v), barW - 2, base - Y(v));
					}
				});
			});
			return;
		}

		if (type === 'horizontal-bar') {
			var rowH = ch / labels.length;
			var barH = Math.min(28, rowH * 0.7 / datasets.length);
			ctx.textAlign = 'right'; ctx.fillStyle = '#5b6472';
			labels.forEach(function (label, i) {
				ctx.fillText(label, pad.l - 6, pad.t + rowH * (i + 0.5) + 4);
				datasets.forEach(function (ds, di) {
					var v = ds.data[i] || 0;
					ctx.fillStyle = PALETTE[di % PALETTE.length];
					ctx.fillRect(pad.l, pad.t + rowH * i + (rowH - barH * datasets.length) / 2 + barH * di, ((v - min) / range) * cw, barH - 2);
					ctx.fillStyle = '#5b6472';
				});
			});
			return;
		}

		if (type === 'scatter' || type === 'bubble') {
			datasets.forEach(function (ds, di) {
				ctx.fillStyle = PALETTE[di % PALETTE.length];
				ds.data.forEach(function (v, i) {
					var x = pad.l + cw * (labels.length === 1 ? 0.5 : i / (labels.length - 1));
					ctx.beginPath();
					ctx.arc(x, Y(v), type === 'bubble' ? Math.max(4, Math.abs(v) / (max || 1) * 18) : 5, 0, Math.PI * 2);
					ctx.globalAlpha = 0.75; ctx.fill(); ctx.globalAlpha = 1;
				});
			});
			return;
		}

		// line / area / stacked-line / combo
		var cumulative = labels.map(function () { return 0; });
		datasets.forEach(function (ds, di) {
			var isBar = type === 'combo' && di === 0;
			if (isBar) {
				var groupW2 = cw / labels.length;
				labels.forEach(function (_, i) {
					ctx.fillStyle = PALETTE[0];
					ctx.globalAlpha = 0.75;
					ctx.fillRect(pad.l + groupW2 * i + groupW2 * 0.25, Y(ds.data[i] || 0), groupW2 * 0.5, Y(Math.max(0, min)) - Y(ds.data[i] || 0));
					ctx.globalAlpha = 1;
				});
				return;
			}
			var points = ds.data.map(function (v, i) {
				var value = v;
				if (type === 'stacked-line') { cumulative[i] += v; value = cumulative[i]; }
				return [pad.l + cw * (labels.length === 1 ? 0.5 : i / (labels.length - 1)), Y(value)];
			});
			if (type === 'area' || type === 'stacked-line') {
				ctx.beginPath();
				points.forEach(function (p, i) { if (i === 0) ctx.moveTo(p[0], p[1]); else ctx.lineTo(p[0], p[1]); });
				ctx.lineTo(points[points.length - 1][0], Y(Math.max(0, min)));
				ctx.lineTo(points[0][0], Y(Math.max(0, min)));
				ctx.closePath();
				ctx.fillStyle = PALETTE[di % PALETTE.length];
				ctx.globalAlpha = 0.25; ctx.fill(); ctx.globalAlpha = 1;
			}
			ctx.beginPath();
			points.forEach(function (p, i) { if (i === 0) ctx.moveTo(p[0], p[1]); else ctx.lineTo(p[0], p[1]); });
			ctx.strokeStyle = PALETTE[di % PALETTE.length];
			ctx.lineWidth = 2.5; ctx.stroke(); ctx.lineWidth = 1;
			ctx.fillStyle = PALETTE[di % PALETTE.length];
			points.forEach(function (p) { ctx.beginPath(); ctx.arc(p[0], p[1], 4, 0, Math.PI * 2); ctx.fill(); });
		});
	}

	function init(root) {
		(root || document).querySelectorAll('.wbrt-chart[data-wbrt]').forEach(function (canvas) {
			try {
				var cfg = JSON.parse(canvas.getAttribute('data-wbrt'));
				draw(canvas, cfg.type, cfg.labels, cfg.datasets, cfg);
			} catch (e) { /* noop */ }
		});
	}
	window.wbrtDraw = draw;
	window.wbrtInit = init;
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(); });
	} else {
		init();
	}
	var resizeTimer;
	window.addEventListener('resize', function () {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(function () { init(); }, 200);
	});
})();
