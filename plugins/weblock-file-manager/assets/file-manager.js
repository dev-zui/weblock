/*
 * WeBlock File Manager — admin page app.
 * Vanilla JS. All data moves over nonce-protected AJAX; DOM is built
 * with textContent so file names / cell values are never parsed as HTML.
 */
(function () {
	'use strict';

	var data = window.wbfmData || {};
	var state = {
		path: '',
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

	/* ---------------- Files ---------------- */
	function parentPath(path) {
		if (!path) { return ''; }
		var idx = path.lastIndexOf('/');
		return -1 === idx ? '' : path.slice(0, idx);
	}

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

	function miniBtn(label, handler, disabled) {
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'wbfm-mini-btn';
		btn.textContent = label;
		if (disabled) { btn.disabled = true; }
		btn.addEventListener('click', handler);
		return btn;
	}

	function downloadUrl(path) {
		var url = new URL(data.downloadUrl, window.location.origin);
		url.searchParams.set('action', 'wbfm_download');
		url.searchParams.set('path', path);
		url.searchParams.set('_wpnonce', data.downloadNonce);
		return url.toString();
	}

	function renderEntries(entries) {
		var tbody = el('wbfm-file-list');
		tbody.innerHTML = '';
		if (!entries.length) {
			var tr = document.createElement('tr');
			var td = document.createElement('td');
			td.colSpan = 4;
			td.textContent = 'このフォルダは空です。';
			tr.appendChild(td);
			tbody.appendChild(tr);
			return;
		}
		entries.forEach(function (entry) {
			var tr = document.createElement('tr');
			var nameTd = document.createElement('td');
			var nameSpan = document.createElement('span');
			nameSpan.className = 'wbfm-entry-name' + ('dir' === entry.type ? ' is-dir' : '');
			nameSpan.textContent = ('dir' === entry.type ? '📁 ' : '📄 ') + entry.name;
			if ('dir' === entry.type) {
				nameSpan.addEventListener('click', function () { loadDir(entry.path); });
			} else if (entry.text) {
				nameSpan.style.cursor = 'pointer';
				nameSpan.addEventListener('click', function () { openEditor(entry.path); });
			}
			nameTd.appendChild(nameSpan);
			if (entry.locked) {
				var tag = document.createElement('span');
				tag.className = 'wbfm-locked-tag';
				tag.textContent = '保護中';
				nameTd.appendChild(tag);
			}
			tr.appendChild(nameTd);

			var sizeTd = document.createElement('td');
			sizeTd.className = 'wbfm-col-size';
			sizeTd.textContent = entry.sizeLabel;
			tr.appendChild(sizeTd);

			var dateTd = document.createElement('td');
			dateTd.className = 'wbfm-col-date';
			dateTd.textContent = entry.modified;
			tr.appendChild(dateTd);

			var actTd = document.createElement('td');
			actTd.className = 'wbfm-col-actions';
			var actions = document.createElement('div');
			actions.className = 'wbfm-row-actions';
			if ('file' === entry.type) {
				if (entry.text) {
					actions.appendChild(miniBtn('開く', function () { openEditor(entry.path); }));
				}
				var dl = miniBtn('DL', function () { window.location.href = downloadUrl(entry.path); });
				actions.appendChild(dl);
				if ('zip' === entry.name.split('.').pop().toLowerCase()) {
					actions.appendChild(miniBtn('解凍', function () { zipExtract(entry); }, entry.locked));
				}
			}
			actions.appendChild(miniBtn('zip化', function () { zipCreate(entry); }, entry.locked));
			actions.appendChild(miniBtn('名前変更', function () { renameEntry(entry); }, entry.locked));
			actions.appendChild(miniBtn('削除', function () { deleteEntry(entry); }, entry.locked || !data.canDelete));
			actTd.appendChild(actions);
			tr.appendChild(actTd);
			tbody.appendChild(tr);
		});
	}

	function loadDir(path) {
		return api('wbfm_list_dir', { path: path })
			.then(function (result) {
				state.path = result.path;
				renderBreadcrumb();
				renderEntries(result.entries);
				notice('wbfm-file-notice', '');
			})
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	}

	function refreshAfter(message) {
		notice('wbfm-file-notice', message || '');
		return loadDir(state.path);
	}

	function renameEntry(entry) {
		inputDialog('名前を変更', '新しい名前', entry.name, '変更する').then(function (name) {
			if (!name || name === entry.name) { return; }
			api('wbfm_rename', { path: entry.path, name: name })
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

	el('wbfm-btn-up').addEventListener('click', function () { loadDir(parentPath(state.path)); });
	el('wbfm-btn-refresh').addEventListener('click', function () { loadDir(state.path); });
	el('wbfm-btn-new-file').addEventListener('click', function () {
		inputDialog('新規ファイル', 'ファイル名', '', '作成する').then(function (name) {
			if (!name) { return; }
			api('wbfm_create_file', { path: state.path, name: name })
				.then(function (r) { refreshAfter(r.message); })
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	});
	el('wbfm-btn-new-dir').addEventListener('click', function () {
		inputDialog('新規フォルダ', 'フォルダ名', '', '作成する').then(function (name) {
			if (!name) { return; }
			api('wbfm_create_dir', { path: state.path, name: name })
				.then(function (r) { refreshAfter(r.message); })
				.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
		});
	});
	el('wbfm-upload').addEventListener('change', function () {
		var file = this.files && this.files[0];
		this.value = '';
		if (!file) { return; }
		var fd = new FormData();
		fd.append('action', 'wbfm_upload');
		fd.append('nonce', data.nonce);
		fd.append('path', state.path);
		fd.append('file', file);
		fetch(data.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (res) { return res.json(); })
			.then(function (json) {
				if (!json.success) { throw new Error(json.data.message); }
				refreshAfter(json.data.message);
			})
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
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
				el('wbfm-editor').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			})
			.catch(function (err) { notice('wbfm-file-notice', err.message, true); });
	}

	function closeEditor() {
		state.editorPath = '';
		el('wbfm-editor').hidden = true;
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
	el('wbfm-editor-save').addEventListener('click', function () {
		if (!state.editorPath) { return; }
		api('wbfm_save_file', { path: state.editorPath, content: el('wbfm-editor-text').value })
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
				th.textContent = field + (result.pk.indexOf(field) >= 0 ? ' 🔑' : '');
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
	loadDir('');
})();
