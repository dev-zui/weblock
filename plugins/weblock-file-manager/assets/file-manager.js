/*
 * WeBlock File Manager — admin page app.
 * Vanilla JS. All data moves over nonce-protected AJAX; DOM is built
 * with textContent so file names / cell values are never parsed as HTML.
 *
 * The files tab is an FTP-client style window: toolbar (actions grey
 * out when they do not apply to the selection), folder tree on the
 * left, list/grid listing on the right, status bar at the bottom.
 */
(function () {
	'use strict';

	var data = window.wbfmData || {};
	var state = {
		path: '',
		entries: [],
		selected: null,
		view: 'list',
		treeCache: {},
		treeExpanded: {},
		editorPath: '',
		dbTable: '',
		dbPage: 1,
		dbPages: 1,
		dbSearch: '',
		dbPk: []
	};

	function el(id) { return document.getElementById(id); }

	function api(action, params) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', data.nonce);
		Object.keys(params || {}).forEach(function (key) {
			var value = params[key];
			if (value && typeof value === 'object' && !Array.isArray(value)) {
				Object.keys(value).forEach(function (sub) {
					fd.append(key + '[' + sub + ']', value[sub]);
				});
			} else {
				fd.append(key, value);
			}
		});
		return fetch(data.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (res) { return res.json(); })
			.then(function (json) {
				if (!json || !json.success) {
					throw new Error((json && json.data && json.data.message) || 'エラーが発生しました。');
				}
				return json.data;
			});
	}

	function notice(id, message, isError) {
		var box = el(id);
		if (!box) { return; }
		box.textContent = message || '';
		box.hidden = !message;
		box.classList.toggle('is-error', !!isError);
	}

	/* ---------------- In-page modal ---------------- */
	var modalResolve = null;
	var modalLastFocus = null;

	function closeModal(result) {
		el('wbfm-modal-backdrop').hidden = true;
		document.body.style.overflow = '';
		if (modalLastFocus && modalLastFocus.focus) { modalLastFocus.focus(); }
		if (modalResolve) {
			var resolve = modalResolve;
			modalResolve = null;
			resolve(result);
		}
	}

	function showModal(options) {
		return new Promise(function (resolve) {
			modalResolve = resolve;
			modalLastFocus = document.activeElement;
			el('wbfm-modal-title').textContent = options.title || '';
			var body = el('wbfm-modal-body');
			body.innerHTML = '';
			if (options.build) { options.build(body); }
			var ok = el('wbfm-modal-ok');
			ok.textContent = options.okLabel || 'OK';
			ok.className = 'wb-ui-btn ' + (options.danger ? 'wb-ui-btn--danger' : 'wb-ui-btn--primary');
			el('wbfm-modal-backdrop').hidden = false;
			document.body.style.overflow = 'hidden';
			el('wbfm-modal-cancel').focus();
		});
	}

	function confirmDialog(title, message, okLabel) {
		return showModal({
			title: title,
			okLabel: okLabel,
			danger: true,
			build: function (body) {
				var p = document.createElement('p');
				p.textContent = message;
				body.appendChild(p);
			}
		});
	}

	function inputDialog(title, label, initial, okLabel) {
		var input;
		return showModal({
			title: title,
			okLabel: okLabel || 'OK',
			build: function (body) {
				var lab = document.createElement('label');
				lab.textContent = label;
				input = document.createElement('input');
				input.type = 'text';
				input.value = initial || '';
				body.appendChild(lab);
				body.appendChild(input);
				setTimeout(function () { input.focus(); input.select(); }, 30);
			}
		}).then(function (ok) {
			return ok ? input.value.trim() : null;
		});
	}

	el('wbfm-modal-cancel').addEventListener('click', function () { closeModal(false); });
	el('wbfm-modal-ok').addEventListener('click', function () { closeModal(true); });
	el('wbfm-modal-backdrop').addEventListener('click', function (event) {
		if (event.target === this) { closeModal(false); }
	});
	document.addEventListener('keydown', function (event) {
		if ('Escape' === event.key && !el('wbfm-modal-backdrop').hidden) { closeModal(false); }
	});

	/* ---------------- Tabs ---------------- */
	document.querySelectorAll('.wbfm-tab').forEach(function (tab) {
		tab.addEventListener('click', function () {
			document.querySelectorAll('.wbfm-tab').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
			document.querySelectorAll('.wbfm-panel').forEach(function (panel) {
				panel.classList.toggle('is-active', panel.getAttribute('data-panel') === tab.getAttribute('data-tab'));
			});
			if ('database' === tab.getAttribute('data-tab')) { loadDbTables(); }
		});
	});

	/* ---------------- Files: icons ---------------- */
	var ICONS = {
		folder: '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#f2c14e" stroke="#d9a41f" stroke-width="1" d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>',
		file: '<svg viewBox="0 0 24 24" fill="none" stroke="#8a9199" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg>',
		code: '<svg viewBox="0 0 24 24" fill="none" stroke="#5b7fa6" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9.5 13l-2 2 2 2M14.5 13l2 2-2 2"/></svg>',
		image: '<svg viewBox="0 0 24 24" fill="none" stroke="#4d9e6b" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.6"/><path d="M21 15l-5-5-9 9"/></svg>',
		archive: '<svg viewBox="0 0 24 24" fill="none" stroke="#a67c3d" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3h18v5H3z"/><path d="M5 8v11a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/></svg>',
		text: '<svg viewBox="0 0 24 24" fill="none" stroke="#8a9199" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/></svg>',
		lock: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>'
	};
	var CODE_EXTS = ['php', 'js', 'css', 'scss', 'less', 'html', 'htm', 'json', 'xml', 'yml', 'yaml', 'sql', 'ini', 'conf', 'po', 'pot'];
	var IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'];
	var ARCHIVE_EXTS = ['zip', 'gz', 'tar'];
	var TEXT_EXTS = ['txt', 'md', 'log', 'csv'];

	function entryIcon(entry, big) {
		var span = document.createElement('span');
		span.className = 'wbfm-entry-icon' + (big ? ' is-big' : '');
		var key = 'file';
		if ('dir' === entry.type) {
			key = 'folder';
		} else {
			var ext = entry.name.split('.').pop().toLowerCase();
			if (CODE_EXTS.indexOf(ext) >= 0) { key = 'code'; }
			else if (IMAGE_EXTS.indexOf(ext) >= 0) { key = 'image'; }
			else if (ARCHIVE_EXTS.indexOf(ext) >= 0) { key = 'archive'; }
			else if (TEXT_EXTS.indexOf(ext) >= 0 || entry.text) { key = 'text'; }
		}
		span.innerHTML = ICONS[key];
		return span;
	}

	/* ---------------- Files: helpers ---------------- */
	function parentPath(path) {
		if (!path) { return ''; }
		var idx = path.lastIndexOf('/');
		return -1 === idx ? '' : path.slice(0, idx);
	}

	function selectedEntry() {
		if (!state.selected) { return null; }
		for (var i = 0; i < state.entries.length; i++) {
			if (state.entries[i].path === state.selected) { return state.entries[i]; }
		}
		return null;
	}

	function isZip(entry) {
		return entry && 'file' === entry.type && 'zip' === entry.name.split('.').pop().toLowerCase();
	}

	function downloadUrl(path) {
		var url = new URL(data.downloadUrl, window.location.origin);
		url.searchParams.set('action', 'wbfm_download');
		url.searchParams.set('path', path);
		url.searchParams.set('_wpnonce', data.downloadNonce);
		return url.toString();
	}

	function miniBtn(label, handler, disabled) {
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'wbfm-mini-btn';
		btn.textContent = label;
		if (disabled) { btn.disabled = true; }
		btn.addEventListener('click', handler);
		return btn;
	}

	/* ---------------- Files: breadcrumb / path bar ---------------- */
	function renderBreadcrumb() {
		var wrap = el('wbfm-breadcrumb');
		wrap.innerHTML = '';
		var parts = state.path ? state.path.split('/') : [];
		var rootBtn = document.createElement('button');
		rootBtn.type = 'button';
		rootBtn.textContent = data.rootLabel || 'サイトルート';
		rootBtn.addEventListener('click', function () { loadDir(''); });
		wrap.appendChild(rootBtn);
		var acc = '';
		parts.forEach(function (part) {
			acc = acc ? acc + '/' + part : part;
			var sep = document.createElement('span');
			sep.className = 'wbfm-crumb-sep';
			sep.textContent = '/';
			wrap.appendChild(sep);
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.textContent = part;
			(function (target) {
				btn.addEventListener('click', function () { loadDir(target); });
			})(acc);
			wrap.appendChild(btn);
		});
	}

	/* ---------------- Files: toolbar state ---------------- */
	function updateToolbar() {
		var entry = selectedEntry();
		var has = !!entry;
		var locked = !has || !!entry.locked;
		el('wbfm-tb-up').disabled = '' === state.path;
		el('wbfm-tb-open').disabled = !has;
		el('wbfm-tb-download').disabled = !has || 'file' !== entry.type;
		el('wbfm-tb-copy').disabled = locked;
		el('wbfm-tb-rename').disabled = locked;
		el('wbfm-tb-zip').disabled = locked;
		el('wbfm-tb-unzip').disabled = locked || !isZip(entry);
		el('wbfm-tb-chmod').disabled = locked;
		el('wbfm-tb-delete').disabled = locked || !data.canDelete;
	}

	/* ---------------- Files: status bar ---------------- */
	function formatBytes(bytes) {
		if (bytes < 1024) { return bytes + ' B'; }
		var units = ['KB', 'MB', 'GB', 'TB'];
		var value = bytes;
		var unit = '';
		for (var i = 0; i < units.length; i++) {
			value /= 1024;
			unit = units[i];
			if (value < 1024) { break; }
		}
		return value.toFixed(1) + ' ' + unit;
	}

	function renderStatus() {
		var bar = el('wbfm-statusbar');
		bar.innerHTML = '';
		var dirs = 0;
		var files = 0;
		var total = 0;
		state.entries.forEach(function (entry) {
			if ('dir' === entry.type) { dirs++; } else { files++; total += entry.size || 0; }
		});
		var where = document.createElement('span');
		where.className = 'wbfm-status-path';
		where.textContent = state.path ? '/' + state.path : '/（' + (data.rootLabel || 'サイトルート') + '）';
		bar.appendChild(where);
		var count = document.createElement('span');
		count.textContent = 'フォルダ ' + dirs + ' / ファイル ' + files + '（合計 ' + formatBytes(total) + '）';
		bar.appendChild(count);
		var entry = selectedEntry();
		if (entry) {
			var sel = document.createElement('span');
			sel.className = 'wbfm-status-selected';
			sel.textContent = '選択中: ' + entry.name + ('dir' === entry.type ? '' : '（' + entry.sizeLabel + '）') + ' / 権限 ' + (entry.perms || '—');
			bar.appendChild(sel);
		}
	}

	/* ---------------- Files: selection ---------------- */
	function setSelected(path) {
		state.selected = path;
		document.querySelectorAll('#wbfm-file-list tr').forEach(function (tr) {
			var on = tr.getAttribute('data-path') === path;
			tr.classList.toggle('is-selected', on);
			var check = tr.querySelector('.wbfm-row-check');
			if (check) { check.checked = on; }
		});
		document.querySelectorAll('#wbfm-file-grid .wbfm-tile').forEach(function (tile) {
			tile.classList.toggle('is-selected', tile.getAttribute('data-path') === path);
		});
		updateToolbar();
		renderStatus();
	}

	/* ---------------- Files: listing (list + grid) ---------------- */
	function openEntry(entry) {
		if ('dir' === entry.type) {
			loadDir(entry.path);
		} else if (entry.text) {
			openEditor(entry.path);
		} else {
			notice('wbfm-file-notice', 'このファイルはブラウザで開けません。ダウンロードをご利用ください。', true);
		}
	}

	function renderEntries(entries) {
		state.entries = entries;
		state.selected = null;
		renderList(entries);
		renderGrid(entries);
		applyView();
		updateToolbar();
		renderStatus();
	}

	function renderList(entries) {
		var tbody = el('wbfm-file-list');
		tbody.innerHTML = '';
		if (!entries.length) {
			var tr = document.createElement('tr');
			var td = document.createElement('td');
			td.colSpan = 6;
			td.className = 'wbfm-empty-cell';
			td.textContent = 'このフォルダは空です。';
			tr.appendChild(td);
			tbody.appendChild(tr);
			return;
		}
		entries.forEach(function (entry) {
			var tr = document.createElement('tr');
			tr.setAttribute('data-path', entry.path);
			tr.addEventListener('click', function () { setSelected(entry.path); });
			tr.addEventListener('dblclick', function () { openEntry(entry); });
			tr.addEventListener('contextmenu', function (event) {
				event.preventDefault();
				setSelected(entry.path);
				showContextMenu(event.clientX, event.clientY, entry);
			});

			var checkTd = document.createElement('td');
			checkTd.className = 'wbfm-col-check';
			var check = document.createElement('input');
			check.type = 'checkbox';
			check.className = 'wbfm-row-check';
			check.setAttribute('aria-label', entry.name + ' を選択');
			check.addEventListener('click', function (event) { event.stopPropagation(); });
			check.addEventListener('change', function () {
				setSelected(check.checked ? entry.path : null);
			});
			checkTd.appendChild(check);
			tr.appendChild(checkTd);

			var nameTd = document.createElement('td');
			var nameWrap = document.createElement('span');
			nameWrap.className = 'wbfm-entry-name' + ('dir' === entry.type ? ' is-dir' : '');
			nameWrap.appendChild(entryIcon(entry, false));
			var nameText = document.createElement('span');
			nameText.textContent = entry.name;
			nameWrap.appendChild(nameText);
			nameTd.appendChild(nameWrap);
			if (entry.locked) {
				var tag = document.createElement('span');
				tag.className = 'wbfm-locked-tag';
				tag.textContent = '保護中';
				nameTd.appendChild(tag);
			}
			tr.appendChild(nameTd);

			var permsTd = document.createElement('td');
			permsTd.className = 'wbfm-col-perms';
			permsTd.textContent = entry.perms || '—';
			tr.appendChild(permsTd);

			var dateTd = document.createElement('td');
			dateTd.className = 'wbfm-col-date';
			dateTd.textContent = entry.modified;
			tr.appendChild(dateTd);

			var sizeTd = document.createElement('td');
			sizeTd.className = 'wbfm-col-size';
			sizeTd.textContent = entry.sizeLabel;
			tr.appendChild(sizeTd);

			var typeTd = document.createElement('td');
			typeTd.className = 'wbfm-col-type';
			typeTd.textContent = entry.typeLabel || '';
			tr.appendChild(typeTd);

			tbody.appendChild(tr);
		});
	}

	function renderGrid(entries) {
		var grid = el('wbfm-file-grid');
		grid.innerHTML = '';
		if (!entries.length) {
			var empty = document.createElement('p');
			empty.className = 'wbfm-empty-cell';
			empty.textContent = 'このフォルダは空です。';
			grid.appendChild(empty);
			return;
		}
		entries.forEach(function (entry) {
			var tile = document.createElement('div');
			tile.className = 'wbfm-tile';
			tile.setAttribute('data-path', entry.path);
			tile.appendChild(entryIcon(entry, true));
			var name = document.createElement('span');
			name.className = 'wbfm-tile-name';
			name.textContent = entry.name;
			tile.appendChild(name);
			if (entry.locked) {
				var tag = document.createElement('span');
				tag.className = 'wbfm-locked-tag';
				tag.textContent = '保護中';
				tile.appendChild(tag);
			}
			tile.addEventListener('click', function () { setSelected(entry.path); });
			tile.addEventListener('dblclick', function () { openEntry(entry); });
			tile.addEventListener('contextmenu', function (event) {
				event.preventDefault();
				setSelected(entry.path);
				showContextMenu(event.clientX, event.clientY, entry);
			});
			grid.appendChild(tile);
		});
	}

	function applyView() {
		var isGrid = 'grid' === state.view;
		el('wbfm-file-table').hidden = isGrid;
		el('wbfm-file-grid').hidden = !isGrid;
		el('wbfm-view-list').classList.toggle('is-active', !isGrid);
		el('wbfm-view-grid').classList.toggle('is-active', isGrid);
	}

	el('wbfm-view-list').addEventListener('click', function () { state.view = 'list'; applyView(); });
	el('wbfm-view-grid').addEventListener('click', function () { state.view = 'grid'; applyView(); });

	/* ---------------- Files: folder tree ---------------- */
	function treeDirs(path) {
		return api('wbfm_list_dir', { path: path }).then(function (result) {
			return result.entries.filter(function (entry) { return 'dir' === entry.type; });
		});
	}

	function ensureTreeDir(path) {
		if (state.treeCache[path]) { return Promise.resolve(state.treeCache[path]); }
		return treeDirs(path).then(function (dirs) {
			state.treeCache[path] = dirs;
			return dirs;
		});
	}

	function renderTree() {
		var root = el('wbfm-tree');
		root.innerHTML = '';
		root.appendChild(buildTreeNode('', data.rootLabel || 'サイトルート', 0));
	}

	function buildTreeNode(path, label, depth) {
		var li = document.createElement('li');
		li.className = 'wbfm-tree-item';
		var row = document.createElement('div');
		row.className = 'wbfm-tree-row' + (state.path === path ? ' is-current' : '');
		row.style.paddingLeft = (6 + depth * 14) + 'px';

		var dirs = state.treeCache[path];
		var expanded = !!state.treeExpanded[path];
		var toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'wbfm-tree-toggle';
		if (!dirs || dirs.length) {
			toggle.textContent = expanded ? '▾' : '▸';
			toggle.setAttribute('aria-label', expanded ? '折りたたむ' : '展開する');
			toggle.addEventListener('click', function (event) {
				event.stopPropagation();
				if (state.treeExpanded[path]) {
					state.treeExpanded[path] = false;
					renderTree();
				} else {
					state.treeExpanded[path] = true;
					ensureTreeDir(path).then(renderTree).catch(function () { renderTree(); });
					renderTree();
				}
			});
		} else {
			toggle.classList.add('is-leaf');
		}
		row.appendChild(toggle);

		var labelBtn = document.createElement('button');
		labelBtn.type = 'button';
		labelBtn.className = 'wbfm-tree-label';
		labelBtn.appendChild(entryIcon({ type: 'dir', name: label }, false));
		var labelText = document.createElement('span');
		labelText.textContent = label;
		labelBtn.appendChild(labelText);
		labelBtn.addEventListener('click', function () { loadDir(path); });
		row.appendChild(labelBtn);
		li.appendChild(row);

		if (expanded && dirs) {
			var ul = document.createElement('ul');
			ul.className = 'wbfm-tree';
			dirs.forEach(function (dir) {
				ul.appendChild(buildTreeNode(dir.path, dir.name, depth + 1));
			});
			li.appendChild(ul);
		}
		return li;
	}

	function syncTreeToPath() {
		// Expand every ancestor of the current path so it is visible,
		// then highlight it.
		var parts = state.path ? state.path.split('/') : [];
		var chain = [''];
		var acc = '';
		parts.forEach(function (part) {
			acc = acc ? acc + '/' + part : part;
			chain.push(acc);
		});
		var jobs = chain.map(function (p) {
			if (p !== state.path) { state.treeExpanded[p] = true; }
			return ensureTreeDir(p).catch(function () { return null; });
		});
		return Promise.all(jobs).then(renderTree);
	}

	function refreshTree() {
		state.treeCache = {};
		return syncTreeToPath();
	}

	/* ---------------- Files: load / navigate ---------------- */
	function loadDir(path) {
		hideContextMenu();
		return api('wbfm_list_dir', { path: path })
			.then(function (result) {
				state.path = result.path;
				renderBreadcrumb();
				renderEntries(result.entries);
				syncTreeToPath();
				notice('wbfm-file-notice', '');
			})
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	}

	function refreshAfter(message) {
		notice('wbfm-file-notice', message || '');
		refreshTree();
		return loadDir(state.path);
	}

	/* ---------------- Files: context menu ---------------- */
	function hideContextMenu() {
		el('wbfm-context-menu').hidden = true;
	}

	function contextItem(label, handler, disabled) {
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'wbfm-context-item';
		btn.textContent = label;
		btn.disabled = !!disabled;
		btn.addEventListener('click', function () {
			hideContextMenu();
			handler();
		});
		return btn;
	}

	function showContextMenu(x, y, entry) {
		var menu = el('wbfm-context-menu');
		menu.innerHTML = '';
		menu.appendChild(contextItem('開く', function () { openEntry(entry); }));
		if ('file' === entry.type) {
			menu.appendChild(contextItem('ダウンロード', function () { window.location.href = downloadUrl(entry.path); }));
		}
		menu.appendChild(contextItem('コピー', function () { copyEntry(entry); }, entry.locked));
		menu.appendChild(contextItem('名前変更', function () { renameEntry(entry); }, entry.locked));
		menu.appendChild(contextItem('圧縮（zip化）', function () { zipCreate(entry); }, entry.locked));
		if (isZip(entry)) {
			menu.appendChild(contextItem('展開（解凍）', function () { zipExtract(entry); }, entry.locked));
		}
		menu.appendChild(contextItem('パーミッション変更', function () { chmodEntry(entry); }, entry.locked));
		menu.appendChild(contextItem('削除', function () { deleteEntry(entry); }, entry.locked || !data.canDelete));
		menu.hidden = false;
		var win = el('wbfm-window').getBoundingClientRect();
		var left = x - win.left;
		var top = y - win.top;
		var mw = 220;
		var mh = menu.offsetHeight || 260;
		if (left + mw > win.width) { left = Math.max(0, win.width - mw - 4); }
		if (top + mh > win.height) { top = Math.max(0, win.height - mh - 4); }
		menu.style.left = left + 'px';
		menu.style.top = top + 'px';
	}

	document.addEventListener('click', function (event) {
		var menu = el('wbfm-context-menu');
		if (!menu.hidden && !menu.contains(event.target)) { hideContextMenu(); }
	});
	document.addEventListener('keydown', function (event) {
		if ('Escape' === event.key) { hideContextMenu(); }
	});
	window.addEventListener('resize', hideContextMenu);
	el('wbfm-list-scroll').addEventListener('scroll', hideContextMenu);

	/* ---------------- Files: operations ---------------- */
	function renameEntry(entry) {
		inputDialog('名前を変更', '新しい名前', entry.name, '変更する').then(function (name) {
			if (!name || name === entry.name) { return; }
			api('wbfm_rename', { path: entry.path, name: name })
				.then(function (r) { refreshAfter(r.message); })
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	}

	function defaultCopyName(name) {
		var dot = name.lastIndexOf('.');
		if (dot > 0) {
			return name.slice(0, dot) + ' - コピー' + name.slice(dot);
		}
		return name + ' - コピー';
	}

	function copyEntry(entry) {
		inputDialog('コピー', 'コピー先の名前（同じフォルダ内に作成します）', defaultCopyName(entry.name), 'コピーする').then(function (name) {
			if (!name || name === entry.name) { return; }
			api('wbfm_copy', { path: entry.path, name: name })
				.then(function (r) { refreshAfter(r.message); })
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	}

	function chmodEntry(entry) {
		inputDialog('パーミッション変更', '「' + entry.name + '」のパーミッション（8進数 3〜4桁）', entry.perms || '', '変更する').then(function (mode) {
			if (!mode || mode === entry.perms) { return; }
			api('wbfm_chmod', { path: entry.path, mode: mode })
				.then(function (r) { refreshAfter(r.message); })
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	}

	function deleteEntry(entry) {
		confirmDialog('削除の確認', '「' + entry.name + '」を削除します。この操作は元に戻せません。', '削除する').then(function (ok) {
			if (!ok) { return; }
			api('wbfm_delete', { path: entry.path })
				.then(function (r) {
					if (state.editorPath === entry.path) { closeEditor(); }
					refreshAfter(r.message);
				})
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	}

	function zipCreate(entry) {
		api('wbfm_zip_create', { path: entry.path })
			.then(function (r) { refreshAfter(r.message); })
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	}

	function zipExtract(entry) {
		api('wbfm_zip_extract', { path: entry.path })
			.then(function (r) { refreshAfter(r.message); })
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	}

	function withSelected(fn) {
		var entry = selectedEntry();
		if (entry) { fn(entry); }
	}

	el('wbfm-tb-up').addEventListener('click', function () { loadDir(parentPath(state.path)); });
	el('wbfm-tb-refresh').addEventListener('click', function () { refreshTree(); loadDir(state.path); });
	el('wbfm-tb-open').addEventListener('click', function () { withSelected(openEntry); });
	el('wbfm-tb-download').addEventListener('click', function () {
		withSelected(function (entry) { window.location.href = downloadUrl(entry.path); });
	});
	el('wbfm-tb-copy').addEventListener('click', function () { withSelected(copyEntry); });
	el('wbfm-tb-rename').addEventListener('click', function () { withSelected(renameEntry); });
	el('wbfm-tb-zip').addEventListener('click', function () { withSelected(zipCreate); });
	el('wbfm-tb-unzip').addEventListener('click', function () { withSelected(zipExtract); });
	el('wbfm-tb-chmod').addEventListener('click', function () { withSelected(chmodEntry); });
	el('wbfm-tb-delete').addEventListener('click', function () { withSelected(deleteEntry); });
	el('wbfm-tb-new-file').addEventListener('click', function () {
		inputDialog('新規ファイル', 'ファイル名', '', '作成する').then(function (name) {
			if (!name) { return; }
			api('wbfm_create_file', { path: state.path, name: name })
				.then(function (r) { refreshAfter(r.message); })
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	});
	el('wbfm-tb-new-dir').addEventListener('click', function () {
		inputDialog('新規フォルダ', 'フォルダ名', '', '作成する').then(function (name) {
			if (!name) { return; }
			api('wbfm_create_dir', { path: state.path, name: name })
				.then(function (r) { refreshAfter(r.message); })
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	});
	function uploadFile(file, overwrite) {
		var fd = new FormData();
		fd.append('action', 'wbfm_upload');
		fd.append('nonce', data.nonce);
		fd.append('path', state.path);
		fd.append('file', file);
		if (overwrite) { fd.append('overwrite', '1'); }
		fetch(data.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (res) { return res.json(); })
			.then(function (json) {
				if (!json.success) {
					if (json.data && 'exists' === json.data.code && !overwrite) {
						return confirmDialog(
							'上書きの確認',
							'「' + file.name + '」は既に存在します。上書きすると元のファイルの内容は失われます。本当に上書きしますか？',
							'上書きする'
						).then(function (ok) {
							if (ok) { uploadFile(file, true); }
						});
					}
					throw new Error(json.data && json.data.message ? json.data.message : 'アップロードに失敗しました。');
				}
				refreshAfter(json.data.message);
			})
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	}
	el('wbfm-upload').addEventListener('change', function () {
		var file = this.files && this.files[0];
		this.value = '';
		if (!file) { return; }
		uploadFile(file, false);
	});

	/* ---------------- Editor ---------------- */
	function syncLineNumbers() {
		var text = el('wbfm-editor-text');
		var lines = text.value.split('\n').length;
		var out = '';
		for (var i = 1; i <= lines; i++) { out += i + '\n'; }
		var gutter = el('wbfm-editor-lines');
		gutter.textContent = out;
		gutter.scrollTop = text.scrollTop;
	}

	/* ---------------- CodeMirror (syntax highlight) ---------------- */
	var codeEditor = null;

	function editorModeFor(path) {
		var ext = (String(path).split('.').pop() || '').toLowerCase();
		var modes = {
			php: 'text/x-php', phtml: 'text/x-php', inc: 'text/x-php',
			css: 'text/css',
			js: 'text/javascript', mjs: 'text/javascript', json: 'application/json',
			html: 'text/html', htm: 'text/html',
			xml: 'text/xml', svg: 'text/xml'
		};
		return modes.hasOwnProperty(ext) ? modes[ext] : 'text/plain';
	}

	function initCodeEditor(path, content, editable) {
		if (!window.wp || !wp.codeEditor || !window.wbfmCodeEditor) { return; }
		var mode = editorModeFor(path);
		if (!codeEditor) {
			var settings = JSON.parse(JSON.stringify(window.wbfmCodeEditor));
			settings.codemirror = settings.codemirror || {};
			settings.codemirror.mode = mode;
			settings.codemirror.readOnly = !editable;
			var instance = wp.codeEditor.initialize('wbfm-editor-text', settings);
			if (!instance || !instance.codemirror) { return; }
			codeEditor = instance.codemirror;
			el('wbfm-editor').classList.add('wbfm-editor--cm');
			codeEditor.on('change', function () {
				if (!el('wbfm-editor-find').hidden && findState.query) { collectFindMatches(); }
			});
		} else {
			codeEditor.setValue(content);
			codeEditor.setOption('mode', mode);
			codeEditor.setOption('readOnly', !editable);
			codeEditor.clearHistory();
		}
		codeEditor.refresh();
	}

	function editorValue() {
		return codeEditor ? codeEditor.getValue() : el('wbfm-editor-text').value;
	}

	/* ---------------- Editor theme (light / dark, per user) ---------------- */
	function applyEditorTheme(theme) {
		el('wbfm-editor').classList.toggle('wbfm-editor--dark', 'dark' === theme);
	}

	applyEditorTheme(data.editorTheme || 'light');
	el('wbfm-editor-theme').addEventListener('click', function () {
		var theme = el('wbfm-editor').classList.contains('wbfm-editor--dark') ? 'light' : 'dark';
		applyEditorTheme(theme);
		api('wbfm_save_editor_theme', { theme: theme }).catch(function () {});
	});

	function openEditor(path) {
		api('wbfm_read_file', { path: path })
			.then(function (result) {
				state.editorPath = result.path;
				el('wbfm-editor-name').textContent = result.path;
				var text = el('wbfm-editor-text');
				text.value = result.content;
				text.readOnly = !result.editable;
				el('wbfm-editor-locked').hidden = !result.locked;
				el('wbfm-editor-save').disabled = !result.editable;
				el('wbfm-editor').hidden = false;
				syncLineNumbers();
				initCodeEditor(result.path, result.content, result.editable);
				el('wbfm-editor').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			})
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	}

	function closeEditor() {
		state.editorPath = '';
		el('wbfm-editor').hidden = true;
		el('wbfm-editor-find').hidden = true;
	}

	el('wbfm-editor-text').addEventListener('input', syncLineNumbers);
	el('wbfm-editor-text').addEventListener('scroll', function () {
		el('wbfm-editor-lines').scrollTop = this.scrollTop;
	});
	el('wbfm-editor-text').addEventListener('keydown', function (event) {
		if ('Tab' === event.key) {
			event.preventDefault();
			var start = this.selectionStart;
			this.setRangeText('\t', start, this.selectionEnd, 'end');
			syncLineNumbers();
		}
	});

	/* ---------------- Editor find (Ctrl/Cmd+F) ---------------- */
	var findState = { query: '', matches: [], current: -1, marks: [], currentMark: null };

	function clearFindMarks() {
		findState.marks.forEach(function (mark) { mark.clear(); });
		findState.marks = [];
		if (findState.currentMark) { findState.currentMark.clear(); findState.currentMark = null; }
	}

	function applyFindMarks() {
		clearFindMarks();
		if (!codeEditor || !findState.query || !findState.matches.length) { return; }
		findState.matches.forEach(function (start) {
			findState.marks.push(codeEditor.markText(
				codeEditor.posFromIndex(start),
				codeEditor.posFromIndex(start + findState.query.length),
				{ className: 'wbfm-find-hit' }
			));
		});
		markCurrentFind();
	}

	function markCurrentFind() {
		if (findState.currentMark) { findState.currentMark.clear(); findState.currentMark = null; }
		if (!codeEditor || findState.current < 0 || !findState.matches.length) { return; }
		var start = findState.matches[findState.current];
		findState.currentMark = codeEditor.markText(
			codeEditor.posFromIndex(start),
			codeEditor.posFromIndex(start + findState.query.length),
			{ className: 'wbfm-find-hit wbfm-find-hit--current' }
		);
	}

	function collectFindMatches() {
		var q = el('wbfm-editor-find-input').value;
		findState.query = q;
		findState.matches = [];
		findState.current = -1;
		if (q) {
			var hay = editorValue().toLowerCase();
			var needle = q.toLowerCase();
			var pos = 0;
			for (;;) {
				var found = hay.indexOf(needle, pos);
				if (found === -1) { break; }
				findState.matches.push(found);
				pos = found + Math.max(1, needle.length);
			}
		}
		applyFindMarks();
		updateFindCount();
	}

	function updateFindCount() {
		var count = el('wbfm-editor-find-count');
		if (!findState.query) { count.textContent = ''; return; }
		if (!findState.matches.length) { count.textContent = '0件'; return; }
		count.textContent = (findState.current + 1) + ' / ' + findState.matches.length + '件';
	}

	function selectMatch(start) {
		if (codeEditor) {
			var from = codeEditor.posFromIndex(start);
			var to = codeEditor.posFromIndex(start + findState.query.length);
			codeEditor.setSelection(from, to);
			codeEditor.scrollIntoView({ from: from, to: to }, 120);
			return;
		}
		var text = el('wbfm-editor-text');
		text.setSelectionRange(start, start + findState.query.length);
		var line = text.value.substring(0, start).split('\n').length - 1;
		var lineHeight = parseFloat(getComputedStyle(text).lineHeight) || 20;
		text.scrollTop = Math.max(0, line * lineHeight - text.clientHeight / 3);
		el('wbfm-editor-lines').scrollTop = text.scrollTop;
	}

	function goToMatch(dir) {
		var matches = findState.matches;
		if (!matches.length) { updateFindCount(); return; }
		var nextIndex;
		if (findState.current === -1) {
			var caret = codeEditor ? codeEditor.indexFromPos(codeEditor.getCursor()) : (el('wbfm-editor-text').selectionStart || 0);
			var i;
			if (dir >= 0) {
				nextIndex = 0;
				for (i = 0; i < matches.length; i++) {
					if (matches[i] >= caret) { nextIndex = i; break; }
				}
			} else {
				nextIndex = matches.length - 1;
				for (i = matches.length - 1; i >= 0; i--) {
					if (matches[i] < caret) { nextIndex = i; break; }
				}
			}
		} else {
			nextIndex = (findState.current + dir + matches.length) % matches.length;
		}
		findState.current = nextIndex;
		selectMatch(matches[nextIndex]);
		markCurrentFind();
		updateFindCount();
	}

	function openFind() {
		var bar = el('wbfm-editor-find');
		var input = el('wbfm-editor-find-input');
		var text = el('wbfm-editor-text');
		var sel = codeEditor ? codeEditor.getSelection() : text.value.substring(text.selectionStart, text.selectionEnd);
		if (sel && sel.indexOf('\n') === -1 && sel.length <= 100) {
			input.value = sel;
		}
		bar.hidden = false;
		collectFindMatches();
		input.focus();
		input.select();
		if (findState.matches.length) { goToMatch(1); }
	}

	function closeFind() {
		el('wbfm-editor-find').hidden = true;
		clearFindMarks();
		if (codeEditor) { codeEditor.focus(); } else { el('wbfm-editor-text').focus(); }
	}

	el('wbfm-editor').addEventListener('keydown', function (event) {
		if ((event.ctrlKey || event.metaKey) && 'f' === event.key.toLowerCase()) {
			event.preventDefault();
			openFind();
		}
	});
	el('wbfm-editor-find-input').addEventListener('input', collectFindMatches);
	el('wbfm-editor-find-input').addEventListener('keydown', function (event) {
		if ('Enter' === event.key || 'ArrowDown' === event.key || 'ArrowUp' === event.key) {
			event.preventDefault();
			if (!findState.matches.length || findState.query !== this.value) { collectFindMatches(); }
			goToMatch(('ArrowUp' === event.key || (event.shiftKey && 'Enter' === event.key)) ? -1 : 1);
		} else if ('Escape' === event.key) {
			event.preventDefault();
			closeFind();
		}
	});
	el('wbfm-editor-find-close').addEventListener('click', closeFind);
	el('wbfm-editor-text').addEventListener('input', function () {
		if (!el('wbfm-editor-find').hidden && findState.query) { collectFindMatches(); }
	});
	el('wbfm-editor-save').addEventListener('click', function () {
		if (!state.editorPath) { return; }
		api('wbfm_save_file', { path: state.editorPath, content: editorValue() })
			.then(function (r) { notice('wbfm-file-notice', r.message); })
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	});
	el('wbfm-editor-close').addEventListener('click', closeEditor);

	/* ---------------- Database ---------------- */
	function loadDbTables() {
		api('wbfm_db_tables', {})
			.then(function (result) {
				var list = el('wbfm-db-table-list');
				list.innerHTML = '';
				result.tables.forEach(function (table) {
					var li = document.createElement('li');
					li.textContent = table.name;
					if (table.name === state.dbTable) { li.classList.add('is-active'); }
					var meta = document.createElement('span');
					meta.className = 'wbfm-db-meta';
					meta.textContent = table.rows + ' 行 / ' + table.sizeLabel;
					li.appendChild(meta);
					li.addEventListener('click', function () {
						state.dbTable = table.name;
						state.dbPage = 1;
						state.dbSearch = '';
						el('wbfm-db-search').value = '';
						document.querySelectorAll('#wbfm-db-table-list li').forEach(function (item) {
							item.classList.toggle('is-active', item === li);
						});
						loadDbRows();
					});
					list.appendChild(li);
				});
			})
			.catch(function (err) { notice('wbfm-db-notice', err.message, true); });
	}

	function cellText(value) {
		if (null === value) {
			var span = document.createElement('span');
			span.className = 'wbfm-cell-null';
			span.textContent = 'NULL';
			return span;
		}
		var text = String(value);
		return document.createTextNode(text.length > 120 ? text.slice(0, 120) + '…' : text);
	}

	function loadDbRows() {
		if (!state.dbTable) { return; }
		api('wbfm_db_rows', {
			table: state.dbTable,
			page: String(state.dbPage),
			search: state.dbSearch
		}).then(function (result) {
			state.dbPages = result.pages;
			state.dbPage = result.page;
			state.dbPk = result.pk;
			el('wbfm-db-browser').hidden = false;
			el('wbfm-db-current').textContent = result.table + '（全' + result.total + '行）';
			el('wbfm-db-page-info').textContent = result.page + ' / ' + result.pages + ' ページ';
			el('wbfm-db-prev').disabled = result.page <= 1;
			el('wbfm-db-next').disabled = result.page >= result.pages;

			var thead = el('wbfm-db-thead');
			thead.innerHTML = '';
			var htr = document.createElement('tr');
			result.fields.forEach(function (field) {
				var th = document.createElement('th');
				th.textContent = field + (result.pk.indexOf(field) >= 0 ? '（PK）' : '');
				htr.appendChild(th);
			});
			var ath = document.createElement('th');
			ath.textContent = '操作';
			htr.appendChild(ath);
			thead.appendChild(htr);

			var tbody = el('wbfm-db-tbody');
			tbody.innerHTML = '';
			if (!result.rows.length) {
				var tr = document.createElement('tr');
				var td = document.createElement('td');
				td.colSpan = result.fields.length + 1;
				td.textContent = '行がありません。';
				tr.appendChild(td);
				tbody.appendChild(tr);
				return;
			}
			result.rows.forEach(function (row) {
				var tr = document.createElement('tr');
				row.cells.forEach(function (cell) {
					var td = document.createElement('td');
					td.appendChild(cellText(cell.value));
					tr.appendChild(td);
				});
				var actTd = document.createElement('td');
				actTd.className = 'wbfm-col-actions';
				var actions = document.createElement('div');
				actions.className = 'wbfm-row-actions';
				if (result.pk.length) {
					actions.appendChild(miniBtn('編集', function () { editRow(result.fields, row); }));
					actions.appendChild(miniBtn('削除', function () { deleteRow(row); }, !data.canDelete));
				} else {
					var note = document.createElement('span');
					note.textContent = '主キーなし';
					actions.appendChild(note);
				}
				actTd.appendChild(actions);
				tr.appendChild(actTd);
				tbody.appendChild(tr);
			});
			notice('wbfm-db-notice', '');
		}).catch(function (err) { notice('wbfm-db-notice', err.message, true); });
	}

	function editRow(fields, row) {
		var inputs = {};
		showModal({
			title: '行を編集: ' + state.dbTable,
			okLabel: '更新する',
			build: function (body) {
				fields.forEach(function (field) {
					var cell = row.cells.filter(function (c) { return c.field === field; })[0];
					var lab = document.createElement('label');
					lab.textContent = field + (state.dbPk.indexOf(field) >= 0 ? '（主キー）' : '');
					var ta = document.createElement('textarea');
					ta.value = null === cell.value ? '' : cell.value;
					ta.disabled = state.dbPk.indexOf(field) >= 0;
					inputs[field] = ta;
					body.appendChild(lab);
					body.appendChild(ta);
				});
			}
		}).then(function (ok) {
			if (!ok) { return; }
			var values = {};
			fields.forEach(function (field) {
				if (state.dbPk.indexOf(field) < 0) { values[field] = inputs[field].value; }
			});
			api('wbfm_db_update_row', { table: state.dbTable, pk: row.pk, values: values })
				.then(function (r) { notice('wbfm-db-notice', r.message); loadDbRows(); })
				.catch(function (err) { notice('wbfm-db-notice', err.message, true); });
		});
	}

	function deleteRow(row) {
		confirmDialog('行の削除', 'この行を削除します。この操作は元に戻せません。', '削除する').then(function (ok) {
			if (!ok) { return; }
			api('wbfm_db_delete_row', { table: state.dbTable, pk: row.pk })
				.then(function (r) { notice('wbfm-db-notice', r.message); loadDbRows(); loadDbTables(); })
				.catch(function (err) { notice('wbfm-db-notice', err.message, true); });
		});
	}

	el('wbfm-db-search-btn').addEventListener('click', function () {
		state.dbSearch = el('wbfm-db-search').value.trim();
		state.dbPage = 1;
		loadDbRows();
	});
	el('wbfm-db-search').addEventListener('keydown', function (event) {
		if ('Enter' === event.key) {
			event.preventDefault();
			el('wbfm-db-search-btn').click();
		}
	});
	el('wbfm-db-prev').addEventListener('click', function () {
		if (state.dbPage > 1) { state.dbPage--; loadDbRows(); }
	});
	el('wbfm-db-next').addEventListener('click', function () {
		if (state.dbPage < state.dbPages) { state.dbPage++; loadDbRows(); }
	});

	/* ---------------- SQL ---------------- */
	el('wbfm-sql-run').addEventListener('click', function () {
		var sql = el('wbfm-sql-text').value.trim();
		if (!sql) { return; }
		api('wbfm_db_sql', { sql: sql })
			.then(function (result) {
				var thead = el('wbfm-sql-thead');
				var tbody = el('wbfm-sql-tbody');
				thead.innerHTML = '';
				tbody.innerHTML = '';
				if ('rows' === result.type) {
					var htr = document.createElement('tr');
					result.fields.forEach(function (field) {
						var th = document.createElement('th');
						th.textContent = field;
						htr.appendChild(th);
					});
					thead.appendChild(htr);
					result.rows.forEach(function (row) {
						var tr = document.createElement('tr');
						result.fields.forEach(function (field) {
							var td = document.createElement('td');
							td.appendChild(cellText(row[field]));
							tr.appendChild(td);
						});
						tbody.appendChild(tr);
					});
					el('wbfm-sql-result').textContent = result.count + ' 行を返しました。' + (result.limited ? '（表示は先頭200行まで）' : '');
				} else {
					el('wbfm-sql-result').textContent = result.message;
				}
			})
			.catch(function (err) { el('wbfm-sql-result').textContent = err.message; });
	});

	/* ---------------- Settings ---------------- */
	el('wbfm-settings-save').addEventListener('click', function () {
		api('wbfm_save_settings', {
			allow_delete: el('wbfm-setting-delete').checked ? '1' : '0',
			allow_sql: el('wbfm-setting-sql').checked ? '1' : '0'
		}).then(function (result) {
			data.canDelete = result.canDelete;
			data.canSql = result.canSql;
			notice('wbfm-settings-notice', result.message + '（SQL欄の有効・無効はページ再読み込みで反映されます）');
			loadDir(state.path);
		}).catch(function (err) { notice('wbfm-settings-notice', err.message, true); });
	});

	/* ---------------- Init ---------------- */
	state.treeExpanded[''] = true;
	loadDir('');
})();
