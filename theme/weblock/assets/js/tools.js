(function () {
'use strict';
function award() {
	if (typeof WB_TOOL === 'undefined') return;
	var body = new URLSearchParams();
	body.set('action', 'wb_tool_use');
	body.set('nonce', WB_TOOL.nonce);
	body.set('app', WB_TOOL.app);
	fetch(WB_TOOL.ajaxurl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString(), credentials: 'same-origin' }).catch(function () {});
}
function yen(n) { return n.toLocaleString('ja-JP') + '円'; }

/* Warikan */
var rowsEl = document.getElementById('wb-warikan-rows');
if (rowsEl) {
	var count = 0;
	function addRow(name, amount) {
		count++;
		var row = document.createElement('div');
		row.className = 'wb-warikan-row';
		row.innerHTML = '<input type="text" class="wb-warikan-name" maxlength="20" placeholder="名前' + count + '">' +
			'<input type="number" class="wb-warikan-amount" min="0" step="1" placeholder="払った金額（円）">' +
			'<button type="button" class="wb-warikan-del" aria-label="削除">×</button>';
		if (name) row.querySelector('.wb-warikan-name').value = name;
		if (amount) row.querySelector('.wb-warikan-amount').value = amount;
		row.querySelector('.wb-warikan-del').addEventListener('click', function () { row.remove(); });
		rowsEl.appendChild(row);
	}
	addRow('', ''); addRow('', ''); addRow('', ''); addRow('', '');
	document.getElementById('wb-warikan-add').addEventListener('click', function () { addRow('', ''); });
	document.getElementById('wb-warikan-run').addEventListener('click', function () {
		var people = [];
		rowsEl.querySelectorAll('.wb-warikan-row').forEach(function (row, i) {
			var name = row.querySelector('.wb-warikan-name').value.trim() || ('人' + (i + 1));
			var amount = parseInt(row.querySelector('.wb-warikan-amount').value, 10) || 0;
			people.push({ name: name, paid: amount });
		});
		var result = document.getElementById('wb-warikan-result');
		if (people.length < 2) { result.hidden = false; result.innerHTML = '<p>2人以上入力してください。</p>'; return; }
		var total = people.reduce(function (s, p) { return s + p.paid; }, 0);
		var unit = parseInt(document.getElementById('wb-warikan-round').value, 10) || 1;
		var share = Math.ceil((total / people.length) / unit) * unit;
		var balances = people.map(function (p) { return { name: p.name, diff: p.paid - share }; });
		var surplus = share * people.length - total;
		var debtors = balances.filter(function (b) { return b.diff < 0; }).map(function (b) { return { name: b.name, amt: -b.diff }; });
		var creditors = balances.filter(function (b) { return b.diff > 0; }).map(function (b) { return { name: b.name, amt: b.diff }; });
		var transfers = [];
		var di = 0, ci = 0;
		while (di < debtors.length && ci < creditors.length) {
			var pay = Math.min(debtors[di].amt, creditors[ci].amt);
			if (pay > 0) transfers.push({ from: debtors[di].name, to: creditors[ci].name, amt: pay });
			debtors[di].amt -= pay; creditors[ci].amt -= pay;
			if (debtors[di].amt === 0) di++;
			if (creditors[ci].amt === 0) ci++;
		}
		var html = '<h2>精算結果</h2><p>合計 ' + yen(total) + ' ／ ' + people.length + '人 ／ 1人あたり ' + yen(share) + '</p>';
		if (surplus > 0) html += '<p class="wb-tool__note">端数の余り ' + yen(surplus) + ' は幹事の取り分として計算しています。</p>';
		if (!transfers.length) html += '<p>精算は不要です。全員同額です。</p>';
		else {
			html += '<ul class="wb-warikan-list">';
			transfers.forEach(function (t) { html += '<li><strong>' + t.from + '</strong> → <strong>' + t.to + '</strong> に ' + yen(t.amt) + '</li>'; });
			html += '</ul>';
		}
		var shareText = '割り勘精算：合計' + yen(total) + '／1人' + yen(share) + '\n' + transfers.map(function (t) { return t.from + '→' + t.to + ' ' + yen(t.amt); }).join('\n');
		html += '<button type="button" class="wb-tool__sub-btn" id="wb-warikan-copy">結果をコピー</button>';
		result.innerHTML = html;
		result.hidden = false;
		document.getElementById('wb-warikan-copy').addEventListener('click', function () {
			navigator.clipboard.writeText(shareText + '\nhttps://ephemeralstudio.net/tool/warikan/');
			this.textContent = 'コピーしました';
		});
		award();
	});
}

/* Roulette */
var canvas = document.getElementById('wb-roulette-canvas');
if (canvas) {
	var ctx = canvas.getContext('2d');
	var colors = ['#ec4899', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#ef4444', '#06b6d4', '#84cc16', '#f97316', '#6366f1'];
	var angle = 0, spinning = false;
	function items() {
		return document.getElementById('wb-roulette-items').value.split('\n').map(function (s) { return s.trim(); }).filter(Boolean).slice(0, 24);
	}
	function draw() {
		var list = items();
		var cx = 320, cy = 320, r = 300;
		ctx.clearRect(0, 0, 640, 640);
		if (!list.length) return;
		var seg = (Math.PI * 2) / list.length;
		list.forEach(function (label, i) {
			var start = angle + i * seg;
			ctx.beginPath();
			ctx.moveTo(cx, cy);
			ctx.arc(cx, cy, r, start, start + seg);
			ctx.closePath();
			ctx.fillStyle = colors[i % colors.length];
			ctx.fill();
			ctx.strokeStyle = '#fff';
			ctx.lineWidth = 3;
			ctx.stroke();
			ctx.save();
			ctx.translate(cx, cy);
			ctx.rotate(start + seg / 2);
			ctx.textAlign = 'right';
			ctx.fillStyle = '#fff';
			ctx.font = 'bold 30px sans-serif';
			ctx.fillText(label.slice(0, 10), r - 24, 10);
			ctx.restore();
		});
		ctx.beginPath();
		ctx.arc(cx, cy, 52, 0, Math.PI * 2);
		ctx.fillStyle = '#fff';
		ctx.fill();
		ctx.fillStyle = '#333';
		ctx.font = 'bold 26px sans-serif';
		ctx.textAlign = 'center';
		ctx.fillText('START', cx, cy + 9);
	}
	draw();
	document.getElementById('wb-roulette-items').addEventListener('input', draw);
	document.getElementById('wb-roulette-run').addEventListener('click', function () {
		var list = items();
		if (spinning || list.length < 2) return;
		spinning = true;
		var result = document.getElementById('wb-roulette-result');
		result.hidden = true;
		var target = angle + Math.PI * 2 * (6 + Math.random() * 3) + Math.random() * Math.PI * 2;
		var startAngle = angle, startTime = null, duration = 4200;
		function frame(ts) {
			if (!startTime) startTime = ts;
			var t = Math.min(1, (ts - startTime) / duration);
			var ease = 1 - Math.pow(1 - t, 4);
			angle = startAngle + (target - startAngle) * ease;
			draw();
			if (t < 1) requestAnimationFrame(frame);
			else {
				spinning = false;
				var seg = (Math.PI * 2) / list.length;
				var pointer = -Math.PI / 2;
				var normalized = ((pointer - angle) % (Math.PI * 2) + Math.PI * 2) % (Math.PI * 2);
				var idx = Math.floor(normalized / seg) % list.length;
				result.innerHTML = '<p class="wb-roulette-winner">🎉 ' + list[idx] + '</p>' +
					'<a class="wb-tool__sub-btn" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text=' + encodeURIComponent('ルーレットの結果は「' + list[idx] + '」でした！ #WeBlock') + '&url=' + encodeURIComponent('https://weblock.works/tool/roulette/') + '">Xでシェア</a>';
				result.hidden = false;
				award();
			}
		}
		requestAnimationFrame(frame);
	});
	canvas.addEventListener('click', function () { document.getElementById('wb-roulette-run').click(); });
}
})();
