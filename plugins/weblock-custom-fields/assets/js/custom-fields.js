(function () {
	'use strict';

	/* ---------------------------------------------------------------
	 * Metabox / options page interactions
	 * ------------------------------------------------------------ */
	function reindexRows(container, rowSelector) {
		container.querySelectorAll(':scope > ' + rowSelector).forEach(function (row, index) {
			row.querySelectorAll('[name]').forEach(function (input) {
				input.name = input.name.replace(/\[(\d+|__INDEX__)\](?=\[|$)/, '[' + index + ']');
			});
		});
	}

	document.addEventListener('click', function (e) {
		var btn;

		// Tabs.
		btn = e.target.closest('[data-wbcf-tab-btn]');
		if (btn) {
			var wrap = btn.closest('.postbox, .wbcf-options-group') || document;
			wrap.querySelectorAll('[data-wbcf-tab-btn]').forEach(function (b) { b.classList.remove('is-active'); });
			btn.classList.add('is-active');
			wrap.querySelectorAll('[data-wbcf-tab]').forEach(function (panel) {
				panel.style.display = panel.getAttribute('data-wbcf-tab') === btn.getAttribute('data-wbcf-tab-btn') ? '' : 'none';
			});
			return;
		}

		// Repeater add.
		btn = e.target.closest('.wbcf-repeater__add');
		if (btn) {
			var repeater = btn.closest('[data-wbcf-repeater]');
			var template = repeater.querySelector('.wbcf-repeater__template');
			var rows = repeater.querySelector('.wbcf-repeater__rows');
			rows.appendChild(template.content.cloneNode(true));
			reindexRows(rows, '.wbcf-repeater__row');
			initColorPickers(rows);
			return;
		}

		// Flexible content add.
		btn = e.target.closest('.wbcf-flex__add-btn');
		if (btn) {
			var flex = btn.closest('[data-wbcf-flex]');
			var flexTemplate = flex.querySelector('.wbcf-flex__template[data-layout="' + btn.getAttribute('data-layout') + '"]');
			var flexRows = flex.querySelector('.wbcf-flex__rows');
			if (flexTemplate) {
				flexRows.appendChild(flexTemplate.content.cloneNode(true));
				reindexRows(flexRows, '.wbcf-flex__row');
				initColorPickers(flexRows);
			}
			return;
		}

		// Row remove / move.
		btn = e.target.closest('.wbcf-row-remove, .wbcf-row-up, .wbcf-row-down');
		if (btn) {
			var row = btn.closest('.wbcf-repeater__row, .wbcf-flex__row');
			if (!row) { return; }
			var parent = row.parentElement;
			if (btn.classList.contains('wbcf-row-remove')) {
				if (window.confirm((window.wbcfL10n || {}).confirmDel || '削除しますか？')) {
					row.remove();
				}
			} else if (btn.classList.contains('wbcf-row-up') && row.previousElementSibling) {
				parent.insertBefore(row, row.previousElementSibling);
			} else if (btn.classList.contains('wbcf-row-down') && row.nextElementSibling) {
				parent.insertBefore(row.nextElementSibling, row);
			}
			reindexRows(parent, '.wbcf-repeater__row, .wbcf-flex__row');
			return;
		}

		// Media select (image/file).
		btn = e.target.closest('.wbcf-media__select');
		if (btn && window.wp && wp.media) {
			var mediaBox = btn.closest('[data-wbcf-media]');
			var isImage = mediaBox.getAttribute('data-wbcf-media') === 'image';
			var frame = wp.media({
				title: isImage ? (wbcfL10n.selectImage || '画像を選択') : (wbcfL10n.selectFile || 'ファイルを選択'),
				multiple: false,
				library: isImage ? { type: 'image' } : {}
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				mediaBox.querySelector('.wbcf-media__id').value = attachment.id;
				var preview = mediaBox.querySelector('.wbcf-media__preview');
				if (isImage) {
					var url = (attachment.sizes && attachment.sizes.thumbnail) ? attachment.sizes.thumbnail.url : attachment.url;
					preview.innerHTML = '<img src="' + url + '" alt="">';
				} else {
					preview.innerHTML = '<span class="wbcf-media__filename">' + attachment.filename + '</span>';
				}
			});
			frame.open();
			return;
		}

		btn = e.target.closest('.wbcf-media__remove');
		if (btn) {
			var box = btn.closest('[data-wbcf-media]');
			box.querySelector('.wbcf-media__id').value = '';
			box.querySelector('.wbcf-media__preview').innerHTML = '';
			return;
		}

		// Gallery add/remove.
		btn = e.target.closest('.wbcf-gallery__add');
		if (btn && window.wp && wp.media) {
			var gallery = btn.closest('[data-wbcf-gallery]');
			var gFrame = wp.media({
				title: wbcfL10n.selectImages || '画像を選択',
				multiple: true,
				library: { type: 'image' }
			});
			gFrame.on('select', function () {
				var items = gallery.querySelector('.wbcf-gallery__items');
				var gTemplate = gallery.querySelector('.wbcf-gallery__template');
				gFrame.state().get('selection').each(function (model) {
					var attachment = model.toJSON();
					var node = gTemplate.content.cloneNode(true);
					var url = (attachment.sizes && attachment.sizes.thumbnail) ? attachment.sizes.thumbnail.url : attachment.url;
					node.querySelector('img').src = url;
					node.querySelector('input').value = attachment.id;
					items.appendChild(node);
				});
			});
			gFrame.open();
			return;
		}

		btn = e.target.closest('.wbcf-gallery__remove');
		if (btn) {
			btn.closest('.wbcf-gallery__item').remove();
		}
	});

	function initColorPickers(scope) {
		if (!window.jQuery || !jQuery.fn.wpColorPicker) { return; }
		jQuery(scope || document).find('.wbcf-color-picker').each(function () {
			if (!jQuery(this).hasClass('wp-color-picker')) {
				jQuery(this).wpColorPicker();
			}
		});
	}
	initColorPickers(document);

	// Hide non-first tab panels initially.
	document.querySelectorAll('.wbcf-tabs').forEach(function (tabs) {
		var wrap = tabs.closest('.postbox, .wbcf-options-group') || document;
		wrap.querySelectorAll('[data-wbcf-tab]').forEach(function (panel, i) {
			if (i > 0) { panel.style.display = 'none'; }
		});
	});

	/* ---------------------------------------------------------------
	 * Field group builder
	 * ------------------------------------------------------------ */
	var builderEl = document.getElementById('wbcf-builder');
	if (!builderEl || !window.wbcfBuilderData) { return; }

	var data = window.wbcfBuilderData;
	var state = {
		fields: JSON.parse(JSON.stringify(data.fields || [])),
		location: JSON.parse(JSON.stringify(data.location || []))
	};

	function newKey() {
		return 'field_' + Math.random().toString(16).slice(2, 15);
	}
	function blankField() {
		return {
			key: newKey(), label: '', name: '', type: 'text', required: 0,
			instructions: '', default: '', placeholder: '', choices: '',
			post_type: '', return_format: '', clone_group: 0, button_label: '',
			message: '', sub_fields: [], layouts: []
		};
	}
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function typeOptions(selected) {
		return Object.keys(data.types).map(function (slug) {
			return '<option value="' + slug + '"' + (slug === selected ? ' selected' : '') + '>' + esc(data.types[slug]) + '</option>';
		}).join('');
	}
	function listOptions(list, selected, emptyLabel) {
		var html = emptyLabel ? '<option value="">' + esc(emptyLabel) + '</option>' : '';
		(list || []).forEach(function (item) {
			html += '<option value="' + esc(item.value) + '"' + (String(item.value) === String(selected) ? ' selected' : '') + '>' + esc(item.label) + '</option>';
		});
		return html;
	}

	// Render one field editor. path = array of keys into state.fields.
	function fieldHtml(field, path) {
		var p = path.join('.');
		var html = '<div class="wbcf-builder-field" data-path="' + p + '">';
		html += '<div class="wbcf-builder-field__head">';
		html += '<strong class="wbcf-builder-field__title">' + esc(field.label || '（無題）') + '</strong>';
		html += '<span class="wbcf-builder-field__type">' + esc(data.types[field.type] || field.type) + '</span>';
		html += '<span class="wbcf-builder-field__name"><code>' + esc(field.name) + '</code></span>';
		html += '<span class="wbcf-builder-field__actions">';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="toggle">編集</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="up">↑</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="down">↓</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="duplicate">複製</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm" data-act="delete">削除</button>';
		html += '</span></div>';

		html += '<div class="wbcf-builder-field__body" hidden>';
		html += '<div class="wbcf-builder-grid">';
		html += '<label>ラベル<input type="text" data-prop="label" value="' + esc(field.label) + '"></label>';
		html += '<label>名前（半角英数字と _）<input type="text" data-prop="name" value="' + esc(field.name) + '"></label>';
		html += '<label>タイプ<select data-prop="type">' + typeOptions(field.type) + '</select></label>';
		html += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="required"' + (field.required ? ' checked' : '') + '> 必須</label>';
		html += '<label>説明<input type="text" data-prop="instructions" value="' + esc(field.instructions) + '"></label>';
		html += '<label>初期値<input type="text" data-prop="default" value="' + esc(field.default) + '"></label>';
		html += '<label>プレースホルダー<input type="text" data-prop="placeholder" value="' + esc(field.placeholder) + '"></label>';

		if (['select', 'checkbox', 'radio'].indexOf(field.type) !== -1) {
			html += '<label class="wbcf-builder-wide">選択肢（1行に1つ。「値 : ラベル」形式可）<textarea data-prop="choices" rows="4">' + esc(field.choices) + '</textarea></label>';
		}
		if (['post_object', 'relationship'].indexOf(field.type) !== -1) {
			html += '<label>投稿タイプ<select data-prop="post_type">' + listOptions(data.postTypes, field.post_type || 'post') + '</select></label>';
			html += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>投稿オブジェクト</option>' +
				'<option value="id"' + (field.return_format === 'id' ? ' selected' : '') + '>投稿ID</option></select></label>';
		}
		if (['image', 'file', 'gallery'].indexOf(field.type) !== -1) {
			html += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>配列</option>' +
				'<option value="url"' + (field.return_format === 'url' ? ' selected' : '') + '>URL</option>' +
				'<option value="id"' + (field.return_format === 'id' ? ' selected' : '') + '>ID</option></select></label>';
		}
		if (field.type === 'repeater') {
			html += '<label>追加ボタン文言<input type="text" data-prop="button_label" value="' + esc(field.button_label) + '" placeholder="行を追加"></label>';
		}
		if (field.type === 'message') {
			html += '<label class="wbcf-builder-wide">メッセージ<textarea data-prop="message" rows="3">' + esc(field.message) + '</textarea></label>';
		}
		if (field.type === 'clone') {
			html += '<label>クローン元グループ<select data-prop="clone_group">' + listOptions(data.groups, field.clone_group, '— 選択 —') + '</select></label>';
		}
		html += '</div>';

		if (['repeater', 'group'].indexOf(field.type) !== -1) {
			html += '<div class="wbcf-builder-sub">';
			html += '<p class="wbcf-builder-sub__title">サブフィールド</p>';
			html += fieldsHtml(field.sub_fields || [], path.concat(['sub_fields']));
			html += '<button type="button" class="wb-ui-btn wb-ui-btn--sm" data-act="add-sub">＋ サブフィールドを追加</button>';
			html += '</div>';
		}
		if (field.type === 'flexible_content') {
			html += '<div class="wbcf-builder-sub">';
			html += '<p class="wbcf-builder-sub__title">レイアウト</p>';
			(field.layouts || []).forEach(function (layout, li) {
				var lp = path.concat(['layouts', li]);
				html += '<div class="wbcf-builder-layout" data-path="' + lp.join('.') + '">';
				html += '<div class="wbcf-builder-grid">';
				html += '<label>レイアウト名（半角英数字と _）<input type="text" data-layout-prop="name" value="' + esc(layout.name) + '"></label>';
				html += '<label>レイアウト ラベル<input type="text" data-layout-prop="label" value="' + esc(layout.label) + '"></label>';
				html += '<span><button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm" data-act="delete-layout">レイアウトを削除</button></span>';
				html += '</div>';
				html += fieldsHtml(layout.sub_fields || [], lp.concat(['sub_fields']));
				html += '<button type="button" class="wb-ui-btn wb-ui-btn--sm" data-act="add-sub">＋ サブフィールドを追加</button>';
				html += '</div>';
			});
			html += '<button type="button" class="wb-ui-btn wb-ui-btn--sm" data-act="add-layout">＋ レイアウトを追加</button>';
			html += '</div>';
		}
		html += '</div></div>';
		return html;
	}

	function fieldsHtml(fields, path) {
		return fields.map(function (field, i) {
			return fieldHtml(field, path.concat([i]));
		}).join('');
	}

	function getByPath(path) {
		var node = state;
		for (var i = 0; i < path.length; i++) {
			node = node[path[i]];
		}
		return node;
	}
	function parsePath(el) {
		var holder = el.closest('[data-path]');
		return holder.getAttribute('data-path').split('.').map(function (part) {
			return /^\d+$/.test(part) ? parseInt(part, 10) : part;
		});
	}

	function renderBuilder() {
		builderEl.innerHTML = fieldsHtml(state.fields, ['fields']) ||
			'<div class="wb-ui-empty">フィールドがまだありません。「＋ フィールドを追加」から作成してください。</div>';
	}
	renderBuilder();

	builderEl.addEventListener('input', function (e) {
		var prop = e.target.getAttribute('data-prop');
		var layoutProp = e.target.getAttribute('data-layout-prop');
		if (prop) {
			var field = getByPath(parsePath(e.target));
			field[prop] = e.target.type === 'checkbox' ? (e.target.checked ? 1 : 0) : e.target.value;
			if (prop === 'label' || prop === 'name') {
				var head = e.target.closest('.wbcf-builder-field').querySelector('.wbcf-builder-field__head');
				if (prop === 'label') { head.querySelector('.wbcf-builder-field__title').textContent = field.label || '（無題）'; }
				if (prop === 'name') { head.querySelector('code').textContent = field.name; }
			}
		} else if (layoutProp) {
			var layout = getByPath(parsePath(e.target));
			layout[layoutProp] = e.target.value;
		}
	});
	builderEl.addEventListener('change', function (e) {
		if (e.target.getAttribute('data-prop') === 'type') {
			var path = parsePath(e.target);
			var field = getByPath(path);
			field.type = e.target.value;
			if (['repeater', 'group'].indexOf(field.type) !== -1 && !field.sub_fields) { field.sub_fields = []; }
			if (field.type === 'flexible_content' && !field.layouts) { field.layouts = []; }
			renderBuilder();
			openField(path);
		}
	});

	function openField(path) {
		var el = builderEl.querySelector('[data-path="' + path.join('.') + '"] > .wbcf-builder-field__body');
		if (el) { el.hidden = false; }
	}

	builderEl.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-act]');
		if (!btn) { return; }
		var act = btn.getAttribute('data-act');
		var path = parsePath(btn);
		var parentPath = path.slice(0, -1);
		var index = path[path.length - 1];

		if (act === 'toggle') {
			var body = btn.closest('.wbcf-builder-field').querySelector(':scope > .wbcf-builder-field__body');
			body.hidden = !body.hidden;
		} else if (act === 'delete') {
			if (window.confirm('このフィールドを削除しますか？')) {
				getByPath(parentPath).splice(index, 1);
				renderBuilder();
			}
		} else if (act === 'up' && index > 0) {
			var list = getByPath(parentPath);
			var tmp = list[index - 1]; list[index - 1] = list[index]; list[index] = tmp;
			renderBuilder();
		} else if (act === 'down') {
			var list2 = getByPath(parentPath);
			if (index < list2.length - 1) {
				var tmp2 = list2[index + 1]; list2[index + 1] = list2[index]; list2[index] = tmp2;
				renderBuilder();
			}
		} else if (act === 'duplicate') {
			var copy = JSON.parse(JSON.stringify(getByPath(path)));
			copy.key = newKey();
			getByPath(parentPath).splice(index + 1, 0, copy);
			renderBuilder();
		} else if (act === 'add-sub') {
			// Button sits inside a field or a layout; append to its sub_fields.
			var holder = btn.closest('[data-path]');
			var holderPath = parsePath(btn);
			var target = getByPath(holderPath);
			if (!target.sub_fields) { target.sub_fields = []; }
			target.sub_fields.push(blankField());
			renderBuilder();
			// Re-open ancestors.
			var parts = holderPath.slice();
			while (parts.length > 1) {
				openField(parts);
				parts = parts.slice(0, -2);
			}
			openField(holderPath.concat(['sub_fields', target.sub_fields.length - 1]));
			void holder;
		} else if (act === 'add-layout') {
			var flexField = getByPath(path);
			if (!flexField.layouts) { flexField.layouts = []; }
			flexField.layouts.push({ key: newKey(), name: '', label: '', sub_fields: [] });
			renderBuilder();
			openField(path);
		} else if (act === 'delete-layout') {
			if (window.confirm('このレイアウトを削除しますか？')) {
				getByPath(parentPath).splice(index, 1);
				renderBuilder();
			}
		}
	});

	document.getElementById('wbcf-add-field').addEventListener('click', function () {
		state.fields.push(blankField());
		renderBuilder();
		openField(['fields', state.fields.length - 1]);
	});

	/* Location rules */
	var locationEl = document.getElementById('wbcf-location');
	var paramLabels = {
		post_type: '投稿タイプ', page: '固定ページ', page_template: 'ページテンプレート',
		user_role: 'ユーザーロール', options_page: 'オプションページ'
	};
	function valueOptions(param, selected) {
		var list = {
			post_type: data.postTypes, page: data.pages, page_template: data.templates,
			user_role: data.roles, options_page: data.optionsPages
		}[param] || [];
		return listOptions(list, selected);
	}
	function renderLocation() {
		locationEl.innerHTML = state.location.map(function (group, gi) {
			var html = '<div class="wbcf-location-group" data-group="' + gi + '">';
			if (gi > 0) { html += '<p class="wbcf-location-or">または</p>'; }
			group.forEach(function (rule, ri) {
				html += '<div class="wbcf-location-rule" data-rule="' + ri + '">';
				html += '<select data-loc="param">' + Object.keys(paramLabels).map(function (param) {
					return '<option value="' + param + '"' + (param === rule.param ? ' selected' : '') + '>' + paramLabels[param] + '</option>';
				}).join('') + '</select>';
				html += '<select data-loc="operator">' +
					'<option value="=="' + (rule.operator === '==' ? ' selected' : '') + '>等しい</option>' +
					'<option value="!="' + (rule.operator === '!=' ? ' selected' : '') + '>等しくない</option></select>';
				html += '<select data-loc="value">' + valueOptions(rule.param, rule.value) + '</select>';
				html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm" data-loc-act="delete-rule">削除</button>';
				html += '</div>';
			});
			html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm" data-loc-act="delete-group">このグループを削除</button>';
			html += '</div>';
			return html;
		}).join('');
	}
	renderLocation();

	locationEl.addEventListener('change', function (e) {
		var ruleEl = e.target.closest('.wbcf-location-rule');
		if (!ruleEl) { return; }
		var gi = parseInt(ruleEl.closest('[data-group]').getAttribute('data-group'), 10);
		var ri = parseInt(ruleEl.getAttribute('data-rule'), 10);
		var prop = e.target.getAttribute('data-loc');
		state.location[gi][ri][prop] = e.target.value;
		if (prop === 'param') {
			var list = { post_type: data.postTypes, page: data.pages, page_template: data.templates, user_role: data.roles, options_page: data.optionsPages }[e.target.value] || [];
			state.location[gi][ri].value = list.length ? String(list[0].value) : '';
			renderLocation();
		}
	});
	locationEl.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-loc-act]');
		if (!btn) { return; }
		var gi = parseInt(btn.closest('[data-group]').getAttribute('data-group'), 10);
		if (btn.getAttribute('data-loc-act') === 'delete-rule') {
			var ri = parseInt(btn.closest('.wbcf-location-rule').getAttribute('data-rule'), 10);
			state.location[gi].splice(ri, 1);
			if (!state.location[gi].length) { state.location.splice(gi, 1); }
		} else {
			state.location.splice(gi, 1);
		}
		renderLocation();
	});
	document.getElementById('wbcf-add-rule').addEventListener('click', function () {
		if (!state.location.length) { state.location.push([]); }
		state.location[state.location.length - 1].push({ param: 'post_type', operator: '==', value: 'post' });
		renderLocation();
	});
	document.getElementById('wbcf-add-rule-group').addEventListener('click', function () {
		state.location.push([{ param: 'post_type', operator: '==', value: 'post' }]);
		renderLocation();
	});

	document.getElementById('wbcf-builder-form').addEventListener('submit', function () {
		document.getElementById('wbcf-fields-json').value = JSON.stringify(state.fields);
		document.getElementById('wbcf-location-json').value = JSON.stringify(state.location);
	});
})();
