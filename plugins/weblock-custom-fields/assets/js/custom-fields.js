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
			if (!wbcfCountGuard(repeater, '.wbcf-repeater__row', true)) { return; }
			var template = repeater.querySelector('.wbcf-repeater__template');
			var rows = repeater.querySelector('.wbcf-repeater__rows');
			rows.appendChild(template.content.cloneNode(true));
			reindexRows(rows, '.wbcf-repeater__row');
			initColorPickers(rows);
			wbcfRefreshAll(rows);
			return;
		}

		// Flexible content add.
		btn = e.target.closest('.wbcf-flex__add-btn');
		if (btn) {
			var flex = btn.closest('[data-wbcf-flex]');
			if (!wbcfCountGuard(flex, '.wbcf-flex__row', true)) { return; }
			var flexTemplate = flex.querySelector('.wbcf-flex__template[data-layout="' + btn.getAttribute('data-layout') + '"]');
			var flexRows = flex.querySelector('.wbcf-flex__rows');
			if (flexTemplate) {
				flexRows.appendChild(flexTemplate.content.cloneNode(true));
				reindexRows(flexRows, '.wbcf-flex__row');
				initColorPickers(flexRows);
				wbcfRefreshAll(flexRows);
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
				var guardBox = row.closest('[data-wbcf-repeater], [data-wbcf-flex]');
				var rowSel = row.classList.contains('wbcf-flex__row') ? '.wbcf-flex__row' : '.wbcf-repeater__row';
				if (!wbcfCountGuard(guardBox, rowSel, false)) { return; }
				if (window.confirm((window.wbcfL10n || {}).confirmDel || '削除しますか？')) {
					row.remove();
				}
			} else if (btn.classList.contains('wbcf-row-up') && row.previousElementSibling) {
				parent.insertBefore(row, row.previousElementSibling);
			} else if (btn.classList.contains('wbcf-row-down') && row.nextElementSibling) {
				parent.insertBefore(row.nextElementSibling, row);
			}
			reindexRows(parent, '.wbcf-repeater__row, .wbcf-flex__row');
			wbcfRefreshAll(parent);
			return;
		}

		// Media select (image/file).
		btn = e.target.closest('.wbcf-media__select');
		if (btn && window.wp && wp.media) {
			var mediaBox = btn.closest('[data-wbcf-media]');
			var isImage = mediaBox.getAttribute('data-wbcf-media') === 'image';
			var mediaOpts = wbcfMediaOptions(mediaBox, false);
			var frame = wp.media({
				title: isImage ? (wbcfL10n.selectImage || '画像を選択') : (wbcfL10n.selectFile || 'ファイルを選択'),
				multiple: false,
				library: Object.assign(isImage ? { type: 'image' } : {}, mediaOpts.library || {})
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				if (!wbcfCheckAttachment(mediaBox, attachment)) { return; }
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
			var gOpts = wbcfMediaOptions(gallery, true);
			var gFrame = wp.media({
				title: wbcfL10n.selectImages || '画像を選択',
				multiple: true,
				library: Object.assign({ type: 'image' }, gOpts.library || {})
			});
			gFrame.on('select', function () {
				var maxCount = parseInt(gallery.getAttribute('data-max-count') || '0', 10);
				var items = gallery.querySelector('.wbcf-gallery__items');
				var current = items.querySelectorAll('.wbcf-gallery__item').length;
				var rejected = false;
				gFrame.state().get('selection').each(function (model) {
					if (!wbcfCheckAttachment(gallery, model.toJSON())) { rejected = true; }
				});
				if (rejected) { return; }
				if (maxCount > 0 && current + gFrame.state().get('selection').length > maxCount) {
					window.alert('最大 ' + maxCount + ' 枚までです。');
					return;
				}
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

	// Range slider <-> number input sync (0.0.11).
	document.addEventListener('input', function (e) {
		var wrap = e.target.closest ? e.target.closest('[data-wbcf-range]') : null;
		if (!wrap) { return; }
		var slider = wrap.querySelector('.wbcf-range__slider');
		var num = wrap.querySelector('.wbcf-range__num');
		if (!slider || !num || e.target !== slider && e.target !== num) { return; }
		if (e.target === slider) { num.value = slider.value; } else { slider.value = num.value; }
	});

	// Accordion toggle (0.0.11).
	document.addEventListener('click', function (e) {
		var head = e.target.closest ? e.target.closest('.wbcf-accordion__head') : null;
		if (!head) { return; }
		var box = head.closest('[data-wbcf-accordion]');
		if (!box) { return; }
		var body = box.querySelector('.wbcf-accordion__body');
		var willOpen = body.hidden;
		if (willOpen && box.getAttribute('data-wbcf-multi-expand') !== '1') {
			var container = box.closest('.wbcf-fields');
			if (container) {
				container.querySelectorAll(':scope > [data-wbcf-accordion]').forEach(function (other) {
					if (other === box) { return; }
					var otherBody = other.querySelector('.wbcf-accordion__body');
					var otherHead = other.querySelector('.wbcf-accordion__head');
					if (otherBody) { otherBody.hidden = true; }
					if (otherHead) { otherHead.setAttribute('aria-expanded', 'false'); }
				});
			}
		}
		body.hidden = !willOpen;
		head.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
	});

	/* ---------------------------------------------------------------
	 * Detail settings (0.0.12): toggle-all, other choice, media
	 * constraints, repeater/flexible count guards, relationship
	 * filters, collapsed summaries, true/false state text.
	 * ------------------------------------------------------------ */
	// Checkbox "toggle all".
	document.addEventListener('change', function (e) {
		if (!e.target.classList || !e.target.classList.contains('wbcf-toggle-all')) { return; }
		var wrap = e.target.closest('.wbcf-choices');
		if (!wrap) { return; }
		wrap.querySelectorAll('input[type="checkbox"]').forEach(function (box) {
			if (box !== e.target) { box.checked = e.target.checked; }
		});
	});

	// Radio "other" choice: typing in the text box fills the radio value.
	document.addEventListener('input', function (e) {
		if (!e.target.classList || !e.target.classList.contains('wbcf-other-text')) { return; }
		var wrap = e.target.closest('.wbcf-choices');
		if (!wrap) { return; }
		var radio = wrap.querySelector('.wbcf-other-radio');
		if (radio) {
			radio.value = e.target.value;
			if (e.target.value !== '') { radio.checked = true; }
		}
	});

	// True/false switch: swap the ON/OFF state label.
	document.addEventListener('change', function (e) {
		var box = e.target.closest ? e.target.closest('.wbcf-switch') : null;
		if (!box || e.target.type !== 'checkbox') { return; }
		var state = box.querySelector('.wbcf-truefalse__state');
		if (state && state.getAttribute('data-on') && state.getAttribute('data-off')) {
			state.textContent = e.target.checked ? state.getAttribute('data-on') : state.getAttribute('data-off');
		}
	});

	// Media constraints shared by image/file/gallery pickers.
	function wbcfMediaOptions(box, multiple) {
		var opts = { multiple: !!multiple };
		if (!box) { return opts; }
		var uploadedTo = box.getAttribute('data-uploaded-to');
		if (uploadedTo) { opts.library = { uploadedTo: parseInt(uploadedTo, 10) }; }
		return opts;
	}
	function wbcfCheckAttachment(box, attachment) {
		if (!box || !attachment) { return true; }
		var allowed = box.getAttribute('data-mime-types');
		if (allowed) {
			var ext = (attachment.filename || attachment.url || '').split('.').pop().toLowerCase();
			if (allowed.split(',').indexOf(ext) === -1) {
				window.alert('このフィールドで使えるファイル形式は ' + allowed.replace(/,/g, ', ') + ' のみです。');
				return false;
			}
		}
		var sizeMb = attachment.filesizeInBytes ? attachment.filesizeInBytes / 1048576 : null;
		var minSize = parseFloat(box.getAttribute('data-min-size') || '');
		var maxSize = parseFloat(box.getAttribute('data-max-size') || '');
		if (sizeMb !== null && !isNaN(minSize) && sizeMb < minSize) {
			window.alert('ファイルサイズは ' + minSize + ' MB 以上にしてください。');
			return false;
		}
		if (sizeMb !== null && !isNaN(maxSize) && sizeMb > maxSize) {
			window.alert('ファイルサイズは ' + maxSize + ' MB 以下にしてください。');
			return false;
		}
		return true;
	}

	// Repeater / flexible count guards + gallery max.
	function wbcfCountGuard(container, rowSelector, isAdd) {
		if (!container) { return true; }
		var max = parseInt(container.getAttribute('data-max-count') || '0', 10);
		var min = parseInt(container.getAttribute('data-min-count') || '0', 10);
		var rowsWrap = container.querySelector('.wbcf-repeater__rows, .wbcf-flex__rows');
		var count = rowsWrap ? rowsWrap.querySelectorAll(':scope > ' + rowSelector).length : 0;
		if (isAdd && max > 0 && count >= max) {
			window.alert('最大 ' + max + ' 件までです。');
			return false;
		}
		if (!isAdd && min > 0 && count <= min) {
			window.alert('最低 ' + min + ' 件必要です。');
			return false;
		}
		return true;
	}

	// Relationship / post_object filters.
	function wbcfApplyRelFilters(wrap) {
		var select = wrap.querySelector('[data-wbcf-rel-select]');
		if (!select) { return; }
		var search = wrap.querySelector('.wbcf-rel-search');
		var typeF = wrap.querySelector('.wbcf-rel-type-filter');
		var taxF = wrap.querySelector('.wbcf-rel-tax-filter');
		var q = search ? search.value.trim().toLowerCase() : '';
		var t = typeF ? typeF.value : '';
		var x = taxF ? taxF.value : '';
		Array.prototype.forEach.call(select.options, function (opt) {
			if (!opt.value) { opt.hidden = false; return; }
			var ok = true;
			if (q && opt.textContent.toLowerCase().indexOf(q) === -1) { ok = false; }
			if (t && opt.getAttribute('data-post-type') !== t) { ok = false; }
			if (x) {
				var terms = (opt.getAttribute('data-terms') || '').split(',');
				if (terms.indexOf(x) === -1) { ok = false; }
			}
			opt.hidden = !ok;
		});
	}
	document.addEventListener('input', function (e) {
		if (e.target.classList && (e.target.classList.contains('wbcf-rel-search'))) {
			var wrap = e.target.closest('.wbcf-field');
			if (wrap) { wbcfApplyRelFilters(wrap); }
		}
	});
	document.addEventListener('change', function (e) {
		if (e.target.classList && (e.target.classList.contains('wbcf-rel-type-filter') || e.target.classList.contains('wbcf-rel-tax-filter'))) {
			var wrap = e.target.closest('.wbcf-field');
			if (wrap) { wbcfApplyRelFilters(wrap); }
		}
		// Featured image previews for relationship selections.
		var select = e.target.closest ? e.target.closest('[data-wbcf-rel-select]') : null;
		if (select) {
			var fieldWrap = select.closest('.wbcf-field');
			var thumbs = fieldWrap ? fieldWrap.querySelector('.wbcf-rel-thumbs') : null;
			if (thumbs) {
				thumbs.innerHTML = '';
				Array.prototype.forEach.call(select.selectedOptions, function (opt) {
					var thumb = opt.getAttribute('data-thumb');
					if (!thumb) { return; }
					var span = document.createElement('span');
					span.className = 'wbcf-rel-thumb';
					var img = document.createElement('img');
					img.src = thumb;
					img.alt = '';
					span.appendChild(img);
					span.appendChild(document.createTextNode(opt.textContent));
					thumbs.appendChild(span);
				});
			}
		}
	});

	// Collapsed repeater summary follows the chosen sub field.
	document.addEventListener('input', function (e) {
		var row = e.target.closest ? e.target.closest('.wbcf-repeater__row') : null;
		if (!row) { return; }
		var summary = row.querySelector('.wbcf-repeater__summary');
		if (!summary) { return; }
		var name = summary.getAttribute('data-collapsed-name');
		if (e.target.name && e.target.name.slice(-('[' + name + ']').length) === '[' + name + ']') {
			summary.textContent = e.target.value;
		}
	});

	// Hide non-first tab panels initially.
	document.querySelectorAll('.wbcf-tabs').forEach(function (tabs) {
		var wrap = tabs.closest('.postbox, .wbcf-options-group') || document;
		wrap.querySelectorAll('[data-wbcf-tab]').forEach(function (panel, i) {
			if (i > 0) { panel.style.display = 'none'; }
		});
	});

	/* ---------------------------------------------------------------
	 * Conditional logic (0.0.10): show/hide fields in real time.
	 * Hidden fields keep their inputs in the DOM, so their values
	 * are still submitted and preserved on save (same as ACF).
	 * ------------------------------------------------------------ */
	function wbcfFieldRow(el) {
		return el.closest('.wbcf-repeater__row, .wbcf-flex__row');
	}
	function wbcfFindSiblingField(container, ref, subject) {
		var found = null;
		var subjectRow = wbcfFieldRow(subject);
		container.querySelectorAll('[data-wbcf-name]').forEach(function (el) {
			if (found || el === subject) { return; }
			if (el.closest('.wbcf-fields') !== container) { return; }
			if (wbcfFieldRow(el) !== subjectRow) { return; }
			if (el.getAttribute('data-wbcf-name') === ref || el.getAttribute('data-wbcf-key') === ref) {
				found = el;
			}
		});
		return found;
	}
	function wbcfReadFieldValue(wrapper) {
		if (!wrapper) { return ''; }
		var select = wrapper.querySelector('select');
		if (select) {
			if (select.multiple) {
				return Array.prototype.map.call(select.selectedOptions, function (o) { return o.value; });
			}
			return select.value;
		}
		var checks = wrapper.querySelectorAll('input[type="checkbox"]');
		if (checks.length) {
			var grouped = false;
			checks.forEach(function (c) { if (/\[\]$/.test(c.name)) { grouped = true; } });
			if (grouped) {
				var vals = [];
				checks.forEach(function (c) { if (c.checked) { vals.push(c.value); } });
				return vals;
			}
			return checks[0].checked ? checks[0].value : '';
		}
		if (wrapper.querySelector('input[type="radio"]')) {
			var checkedRadio = wrapper.querySelector('input[type="radio"]:checked');
			return checkedRadio ? checkedRadio.value : '';
		}
		var input = wrapper.querySelector('input, textarea');
		return input ? input.value : '';
	}
	function wbcfRuleMatches(rule, rawValue) {
		var values = Array.isArray(rawValue)
			? rawValue.map(function (v) { return String(v); })
			: [rawValue == null ? '' : String(rawValue)];
		var expected = rule.value == null ? '' : String(rule.value);
		var isEmpty = values.every(function (v) { return v === ''; });
		switch (rule.operator) {
			case 'empty': return isEmpty;
			case 'not_empty': return !isEmpty;
			case '==': return values.indexOf(expected) !== -1;
			case '!=': return values.indexOf(expected) === -1;
			case '>':
			case '<':
				for (var i = 0; i < values.length; i++) {
					var num = parseFloat(values[i]);
					var exp = parseFloat(expected);
					if (values[i] !== '' && !isNaN(num) && !isNaN(exp)) {
						return rule.operator === '>' ? num > exp : num < exp;
					}
				}
				return false;
		}
		return true;
	}
	function wbcfRefreshConditions(container) {
		if (!container) { return; }
		container.querySelectorAll('[data-wbcf-conditions]').forEach(function (el) {
			if (el.closest('.wbcf-fields') !== container) { return; }
			var groups;
			try {
				groups = JSON.parse(el.getAttribute('data-wbcf-conditions'));
			} catch (err) {
				return;
			}
			var visible = groups.some(function (group) {
				return group.every(function (rule) {
					var target = wbcfFindSiblingField(container, rule.field, el);
					if (!target) { return true; }
					return wbcfRuleMatches(rule, wbcfReadFieldValue(target));
				});
			});
			el.hidden = !visible;
		});
	}
	function wbcfRefreshAll(scope) {
		(scope || document).querySelectorAll('.wbcf-fields').forEach(function (container) {
			wbcfRefreshConditions(container);
		});
	}
	wbcfRefreshAll(document);
	function wbcfConditionEvent(e) {
		var container = e.target && e.target.closest ? e.target.closest('.wbcf-fields') : null;
		if (container) { wbcfRefreshConditions(container); }
	}
	document.addEventListener('change', wbcfConditionEvent);
	document.addEventListener('input', wbcfConditionEvent);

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
			message: '', sub_fields: [], layouts: [],
			wrapper: { width: '', class: '', id: '' }, conditional_logic: [],
			maxlength: '', min: '', max: '', step: '', pattern: '',
			allow_null: 0, multiple: 0, layout: '', display_format: '', value_format: '',
			roles: [], post_types: [], taxonomy: '', taxonomy_ui: 'checkbox', add_term: 0,
			open: 0, multi_expand: 0, endpoint: 0,
			prepend: '', append: '', rows: '', new_lines: '', other_choice: 0, toggle_all: 0,
			ui_style: '', ui_on_text: '', ui_off_text: '', toolbar: '', editor_tabs: '', media_upload: 1,
			first_day: '', enable_opacity: 0, min_width: '', max_width: '', min_height: '', max_height: '',
			min_size: '', max_size: '', mime_types: '', preview_size: '', library: '',
			min_count: '', max_count: '', filters: [], elements: [], collapsed: '',
			display: '', prefix_label: 0, prefix_name: 0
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

	/* Conditional logic editor helpers */
	function siblingFields(path) {
		try {
			var list = getByPath(path.slice(0, -1));
			return Array.isArray(list) ? list : [];
		} catch (e) {
			return [];
		}
	}
	function findSibling(field, path, ref) {
		var found = null;
		siblingFields(path).forEach(function (sib) {
			if (sib.name === ref || sib.key === ref) { found = sib; }
		});
		return found;
	}
	function parseChoicesText(text) {
		var out = [];
		String(text || '').split(/\r?\n/).forEach(function (line) {
			line = line.trim();
			if (!line) { return; }
			var idx = line.indexOf(':');
			if (idx !== -1) {
				out.push({ value: line.slice(0, idx).trim(), label: line.slice(idx + 1).trim() });
			} else {
				out.push({ value: line, label: line });
			}
		});
		return out;
	}
	function condTargetOptions(field, path, selected) {
		var html = '<option value="">— 対象フィールド —</option>';
		siblingFields(path).forEach(function (sib) {
			if (sib.key === field.key || sib.type === 'tab' || sib.type === 'message' || sib.type === 'accordion') { return; }
			var val = sib.name || sib.key;
			html += '<option value="' + esc(val) + '"' + (String(val) === String(selected) ? ' selected' : '') + '>' + esc(sib.label || val) + '</option>';
		});
		return html;
	}
	function condValueHtml(field, path, rule) {
		var target = rule.field ? findSibling(field, path, rule.field) : null;
		if (target && ['select', 'radio', 'checkbox', 'button_group'].indexOf(target.type) !== -1) {
			var html = '<select data-cond-value><option value=""></option>';
			parseChoicesText(target.choices).forEach(function (choice) {
				html += '<option value="' + esc(choice.value) + '"' + (String(choice.value) === String(rule.value) ? ' selected' : '') + '>' + esc(choice.label) + '</option>';
			});
			return html + '</select>';
		}
		if (target && target.type === 'true_false') {
			return '<select data-cond-value>' +
				'<option value="1"' + (String(rule.value) === '1' ? ' selected' : '') + '>有効（ON）</option>' +
				'<option value=""' + (String(rule.value) === '1' ? '' : ' selected') + '>無効（OFF）</option></select>';
		}
		return '<input type="text" data-cond-value value="' + esc(rule.value || '') + '" placeholder="値">';
	}
	var condOperators = [
		['==', '等しい'], ['!=', '等しくない'], ['empty', '空である'],
		['not_empty', '空でない'], ['>', 'より大きい'], ['<', 'より小さい']
	];
	function condHtml(field, path) {
		var html = '<div class="wbcf-builder-cond">';
		html += '<p class="wbcf-builder-cond__title">条件付きロジック（条件を満たすときだけ表示）</p>';
		(field.conditional_logic || []).forEach(function (group, gi) {
			html += '<div class="wbcf-builder-cond__group" data-gi="' + gi + '">';
			if (gi > 0) { html += '<p class="wbcf-builder-cond__or">または</p>'; }
			(group || []).forEach(function (rule, ri) {
				html += '<div class="wbcf-builder-cond__rule" data-ri="' + ri + '">';
				html += '<select data-cond-field>' + condTargetOptions(field, path, rule.field) + '</select>';
				html += '<select data-cond-op>' + condOperators.map(function (op) {
					return '<option value="' + op[0] + '"' + (rule.operator === op[0] ? ' selected' : '') + '>' + op[1] + '</option>';
				}).join('') + '</select>';
				html += '<span class="wbcf-builder-cond__value">' + condValueHtml(field, path, rule) + '</span>';
				html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm" data-cond-act="del-rule">削除</button>';
				html += '</div>';
			});
			html += '<button type="button" class="wb-ui-btn wb-ui-btn--sm" data-cond-act="add-rule">＋ ルールを追加</button> ';
			html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm" data-cond-act="del-group">グループを削除</button>';
			html += '</div>';
		});
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--sm" data-cond-act="add-group">＋ 条件グループを追加</button>';
		html += '</div>';
		return html;
	}

	// Render one field editor. path = array of keys into state.fields.
	// 0.0.14: the row works like an accordion — clicking the header
	// (order number, label, name, type, drag handle) opens and
	// closes the body, and the body groups its settings into tabs:
	// general / validation / presentation / conditional logic.
	// Sub fields and layouts stay below the tabs.
	function fieldHtml(field, path) {
		var p = path.join('.');
		var order = path[path.length - 1] + 1;
		var html = '<div class="wbcf-builder-field" data-path="' + p + '">';
		html += '<div class="wbcf-builder-field__head" title="クリックで開閉">';
		html += '<span class="wbcf-builder-field__handle" data-drag-handle title="ドラッグで並び替え">☰</span>';
		html += '<span class="wbcf-builder-field__order">' + order + '</span>';
		html += '<strong class="wbcf-builder-field__title">' + esc(field.label || '（無題）') + '</strong>';
		html += '<span class="wbcf-builder-field__type">' + esc(data.types[field.type] || field.type) + '</span>';
		html += '<span class="wbcf-builder-field__name"><code>' + esc(field.name) + '</code></span>';
		html += '<span class="wbcf-builder-field__key">キー: <code>' + esc(field.key) + '</code></span>';
		html += '<span class="wbcf-builder-field__actions">';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="toggle">編集</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="up">↑</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="down">↓</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--sm" data-act="duplicate">複製</button>';
		html += '<button type="button" class="wb-ui-btn wb-ui-btn--ghost wb-ui-btn--danger wb-ui-btn--sm" data-act="delete">削除</button>';
		html += '</span></div>';

		var gen = '';
		var val = '';
		var pres = '';
		gen += '<label>ラベル<input type="text" data-prop="label" value="' + esc(field.label) + '"></label>';
		gen += '<label>名前（半角英数字と _）<input type="text" data-prop="name" value="' + esc(field.name) + '"></label>';
		gen += '<label>タイプ<select data-prop="type">' + typeOptions(field.type) + '</select></label>';
		gen += '<label>説明<input type="text" data-prop="instructions" value="' + esc(field.instructions) + '"></label>';
		gen += '<label>初期値<input type="text" data-prop="default" value="' + esc(field.default) + '"></label>';
		gen += '<label>プレースホルダー<input type="text" data-prop="placeholder" value="' + esc(field.placeholder) + '"></label>';
		if (['select', 'checkbox', 'radio', 'button_group'].indexOf(field.type) !== -1) {
			gen += '<label class="wbcf-builder-wide">選択肢（1行に1つ。「値 : ラベル」形式可）<textarea data-prop="choices" rows="4">' + esc(field.choices) + '</textarea></label>';
		}
		if (['post_object', 'relationship'].indexOf(field.type) !== -1) {
			gen += '<label>投稿タイプ<select data-prop="post_type">' + listOptions(data.postTypes, field.post_type || 'post') + '</select></label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>投稿オブジェクト</option>' +
				'<option value="id"' + (field.return_format === 'id' ? ' selected' : '') + '>投稿ID</option></select></label>';
			gen += '<label>タクソノミーで絞り込み<select data-prop="taxonomy">' + listOptions(data.taxonomies, field.taxonomy || '', '— 指定なし —') + '</select></label>';
		}
		if (field.type === 'post_object') {
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="multiple"' + (field.multiple ? ' checked' : '') + '> 複数選択</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="allow_null"' + (field.allow_null ? ' checked' : '') + '> 未選択（なし）を許可</label>';
			gen += '<label>UIスタイル<select data-prop="ui_style">' +
				'<option value=""' + (!field.ui_style ? ' selected' : '') + '>通常</option>' +
				'<option value="enhanced"' + (field.ui_style === 'enhanced' ? ' selected' : '') + '>装飾付き</option></select></label>';
		}
		if (field.type === 'relationship') {
			gen += '<label>最小件数<input type="number" min="0" data-prop="min_count" value="' + esc(field.min_count || '') + '"></label>';
			gen += '<label>最大件数<input type="number" min="0" data-prop="max_count" value="' + esc(field.max_count || '') + '"></label>';
			gen += '<div class="wbcf-builder-wide"><span class="wbcf-builder-checklist-label">絞り込みフィルター</span><span class="wbcf-builder-checklist">' +
				[['search', '検索'], ['post_type', '投稿タイプ'], ['taxonomy', 'タクソノミー']].map(function (f) {
					var on = (field.filters || []).indexOf(f[0]) !== -1;
					return '<label class="wbcf-builder-check"><input type="checkbox" data-checklist="filters" value="' + f[0] + '"' + (on ? ' checked' : '') + '> ' + f[1] + '</label>';
				}).join('') + '</span></div>';
			gen += '<div class="wbcf-builder-wide"><span class="wbcf-builder-checklist-label">表示要素</span><span class="wbcf-builder-checklist">' +
				[['featured_image', 'アイキャッチ画像']].map(function (f) {
					var on = (field.elements || []).indexOf(f[0]) !== -1;
					return '<label class="wbcf-builder-check"><input type="checkbox" data-checklist="elements" value="' + f[0] + '"' + (on ? ' checked' : '') + '> ' + f[1] + '</label>';
				}).join('') + '</span></div>';
			gen += '<div class="wbcf-builder-wide"><span class="wbcf-builder-checklist-label">対象の投稿タイプ（フィルター「投稿タイプ」用。未選択なら上の投稿タイプ）</span><span class="wbcf-builder-checklist">' +
				(data.postTypes || []).map(function (pt) {
					var on = (field.post_types || []).map(String).indexOf(String(pt.value)) !== -1;
					return '<label class="wbcf-builder-check"><input type="checkbox" data-checklist="post_types" value="' + esc(pt.value) + '"' + (on ? ' checked' : '') + '> ' + esc(pt.label) + '</label>';
				}).join('') + '</span></div>';
		}
		if (['image', 'file', 'gallery'].indexOf(field.type) !== -1) {
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>配列</option>' +
				'<option value="url"' + (field.return_format === 'url' ? ' selected' : '') + '>URL</option>' +
				'<option value="id"' + (field.return_format === 'id' ? ' selected' : '') + '>ID</option></select></label>';
		}
		if (field.type === 'repeater') {
			gen += '<label>追加ボタン文言<input type="text" data-prop="button_label" value="' + esc(field.button_label) + '" placeholder="行を追加"></label>';
			gen += '<label>最小行数<input type="number" min="0" data-prop="min_count" value="' + esc(field.min_count || '') + '"></label>';
			gen += '<label>最大行数<input type="number" min="0" data-prop="max_count" value="' + esc(field.max_count || '') + '"></label>';
			gen += '<label>レイアウト<select data-prop="layout">' +
				'<option value=""' + (!field.layout || field.layout === 'block' ? ' selected' : '') + '>ブロック</option>' +
				'<option value="table"' + (field.layout === 'table' ? ' selected' : '') + '>テーブル</option>' +
				'<option value="row"' + (field.layout === 'row' ? ' selected' : '') + '>行</option></select></label>';
			var subOpts = '<option value="">— なし —</option>' + (field.sub_fields || []).map(function (sub) {
				var v = sub.name || sub.key;
				return '<option value="' + esc(v) + '"' + (String(field.collapsed || '') === String(v) ? ' selected' : '') + '>' + esc(sub.label || v) + '</option>';
			}).join('');
			gen += '<label>折りたたみ時に表示するフィールド<select data-prop="collapsed">' + subOpts + '</select></label>';
		}
		if (field.type === 'message') {
			gen += '<label class="wbcf-builder-wide">メッセージ<textarea data-prop="message" rows="3">' + esc(field.message) + '</textarea></label>';
		}
		if (field.type === 'clone') {
			gen += '<label>クローン元グループ<select data-prop="clone_group">' + listOptions(data.groups, field.clone_group, '— 選択 —') + '</select></label>';
			gen += '<label>表示形式<select data-prop="display">' +
				'<option value=""' + (!field.display ? ' selected' : '') + '>シームレス</option>' +
				'<option value="group"' + (field.display === 'group' ? ' selected' : '') + '>グループ（枠付き）</option></select></label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="prefix_label"' + (field.prefix_label ? ' checked' : '') + '> ラベルに接頭辞（親ラベル）を付ける</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="prefix_name"' + (field.prefix_name ? ' checked' : '') + '> 名前に接頭辞（親の名前_）を付ける</label>';
		}
		if (field.type === 'button_group') {
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="allow_null"' + (field.allow_null ? ' checked' : '') + '> 未選択（なし）を許可</label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>値</option>' +
				'<option value="label"' + (field.return_format === 'label' ? ' selected' : '') + '>ラベル</option>' +
				'<option value="both"' + (field.return_format === 'both' ? ' selected' : '') + '>値とラベル（配列）</option></select></label>';
			gen += '<label>レイアウト<select data-prop="layout">' +
				'<option value=""' + (!field.layout ? ' selected' : '') + '>横並び</option>' +
				'<option value="vertical"' + (field.layout === 'vertical' ? ' selected' : '') + '>縦並び</option></select></label>';
		}
		if (field.type === 'user') {
			gen += '<div class="wbcf-builder-wide"><span class="wbcf-builder-checklist-label">対象ロール（未選択なら全ロール）</span><span class="wbcf-builder-checklist">' +
				(data.roles || []).map(function (role) {
					var on = (field.roles || []).map(String).indexOf(String(role.value)) !== -1;
					return '<label class="wbcf-builder-check"><input type="checkbox" data-checklist="roles" value="' + esc(role.value) + '"' + (on ? ' checked' : '') + '> ' + esc(role.label) + '</label>';
				}).join('') + '</span></div>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="multiple"' + (field.multiple ? ' checked' : '') + '> 複数選択</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="allow_null"' + (field.allow_null ? ' checked' : '') + '> 未選択（なし）を許可</label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>ユーザー配列</option>' +
				'<option value="object"' + (field.return_format === 'object' ? ' selected' : '') + '>ユーザーオブジェクト</option>' +
				'<option value="id"' + (field.return_format === 'id' ? ' selected' : '') + '>ユーザーID</option></select></label>';
		}
		if (field.type === 'taxonomy_field') {
			gen += '<label>対象タクソノミー<select data-prop="taxonomy">' + listOptions(data.taxonomies, field.taxonomy || '', '— 選択 —') + '</select></label>';
			gen += '<label>表示形式<select data-prop="taxonomy_ui">' +
				'<option value="checkbox"' + (field.taxonomy_ui === 'checkbox' || !field.taxonomy_ui ? ' selected' : '') + '>チェックボックス</option>' +
				'<option value="multi_select"' + (field.taxonomy_ui === 'multi_select' ? ' selected' : '') + '>マルチセレクト</option>' +
				'<option value="radio"' + (field.taxonomy_ui === 'radio' ? ' selected' : '') + '>ラジオボタン</option>' +
				'<option value="select"' + (field.taxonomy_ui === 'select' ? ' selected' : '') + '>セレクト</option></select></label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="multiple"' + (field.multiple ? ' checked' : '') + '> 複数選択（表示形式が単一選択系のとき）</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="allow_null"' + (field.allow_null ? ' checked' : '') + '> 未選択（なし）を許可</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="add_term"' + (field.add_term ? ' checked' : '') + '> 新規タームの追加を許可</label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>タームオブジェクト（配列）</option>' +
				'<option value="id"' + (field.return_format === 'id' ? ' selected' : '') + '>タームID</option></select></label>';
		}
		if (field.type === 'page_link') {
			gen += '<div class="wbcf-builder-wide"><span class="wbcf-builder-checklist-label">対象の投稿タイプ（未選択なら投稿と固定ページ）</span><span class="wbcf-builder-checklist">' +
				(data.postTypes || []).map(function (pt) {
					var on = (field.post_types || []).map(String).indexOf(String(pt.value)) !== -1;
					return '<label class="wbcf-builder-check"><input type="checkbox" data-checklist="post_types" value="' + esc(pt.value) + '"' + (on ? ' checked' : '') + '> ' + esc(pt.label) + '</label>';
				}).join('') + '</span></div>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="multiple"' + (field.multiple ? ' checked' : '') + '> 複数選択</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="allow_null"' + (field.allow_null ? ' checked' : '') + '> 未選択（なし）を許可</label>';
		}
		if (field.type === 'accordion') {
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="open"' + (field.open ? ' checked' : '') + '> 初期状態で開く</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="multi_expand"' + (field.multi_expand ? ' checked' : '') + '> 複数のアコーディオンを同時に開ける</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="endpoint"' + (field.endpoint ? ' checked' : '') + '> 終端マーカー（ここでアコーディオンを閉じる）</label>';
		}
		if (field.type === 'select') {
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="multiple"' + (field.multiple ? ' checked' : '') + '> 複数選択</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="allow_null"' + (field.allow_null ? ' checked' : '') + '> 未選択（なし）を許可</label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>値</option>' +
				'<option value="label"' + (field.return_format === 'label' ? ' selected' : '') + '>ラベル</option>' +
				'<option value="both"' + (field.return_format === 'both' ? ' selected' : '') + '>値とラベル（配列）</option></select></label>';
			gen += '<label>UIスタイル<select data-prop="ui_style">' +
				'<option value=""' + (!field.ui_style ? ' selected' : '') + '>通常</option>' +
				'<option value="enhanced"' + (field.ui_style === 'enhanced' ? ' selected' : '') + '>装飾付き</option></select></label>';
		}
		if (field.type === 'checkbox') {
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="toggle_all"' + (field.toggle_all ? ' checked' : '') + '> 「すべて選択」トグルを表示</label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>値の配列</option>' +
				'<option value="label"' + (field.return_format === 'label' ? ' selected' : '') + '>ラベルの配列</option>' +
				'<option value="both"' + (field.return_format === 'both' ? ' selected' : '') + '>値とラベル（配列）</option></select></label>';
			gen += '<label>レイアウト<select data-prop="layout">' +
				'<option value=""' + (!field.layout ? ' selected' : '') + '>横並び</option>' +
				'<option value="vertical"' + (field.layout === 'vertical' ? ' selected' : '') + '>縦並び</option></select></label>';
		}
		if (field.type === 'radio') {
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="allow_null"' + (field.allow_null ? ' checked' : '') + '> 未選択（なし）を許可</label>';
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="other_choice"' + (field.other_choice ? ' checked' : '') + '> 「その他」（自由入力）を許可</label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>値</option>' +
				'<option value="label"' + (field.return_format === 'label' ? ' selected' : '') + '>ラベル</option>' +
				'<option value="both"' + (field.return_format === 'both' ? ' selected' : '') + '>値とラベル（配列）</option></select></label>';
			gen += '<label>レイアウト<select data-prop="layout">' +
				'<option value=""' + (!field.layout ? ' selected' : '') + '>横並び</option>' +
				'<option value="vertical"' + (field.layout === 'vertical' ? ' selected' : '') + '>縦並び</option></select></label>';
		}
		if (field.type === 'color_picker') {
			gen += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="enable_opacity"' + (field.enable_opacity ? ' checked' : '') + '> 透明度（アルファ）を許可</label>';
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>文字列（Hex / RGBA）</option>' +
				'<option value="array"' + (field.return_format === 'array' ? ' selected' : '') + '>RGBA配列（透明度ON時）</option></select></label>';
		}
		if (field.type === 'link') {
			gen += '<label>返り値<select data-prop="return_format">' +
				'<option value=""' + (!field.return_format ? ' selected' : '') + '>配列（URL・テキスト・ターゲット）</option>' +
				'<option value="url"' + (field.return_format === 'url' ? ' selected' : '') + '>URLのみ</option></select></label>';
		}
		val += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="required"' + (field.required ? ' checked' : '') + '> 必須</label>';
		if (['text', 'textarea', 'email', 'url', 'password'].indexOf(field.type) !== -1) {
			val += '<label>最大文字数<input type="number" min="0" data-prop="maxlength" value="' + esc(field.maxlength || '') + '" placeholder="空なら無制限"></label>';
		}
		if (['text', 'email', 'url', 'password'].indexOf(field.type) !== -1) {
			val += '<label>パターン（正規表現）<input type="text" data-prop="pattern" value="' + esc(field.pattern || '') + '" placeholder="例: [0-9]{4}"></label>';
		}
		if (['number', 'range'].indexOf(field.type) !== -1) {
			val += '<label>最小値<input type="number" step="any" data-prop="min" value="' + esc(field.min || '') + '"></label>';
			val += '<label>最大値<input type="number" step="any" data-prop="max" value="' + esc(field.max || '') + '"></label>';
			val += '<label>ステップ<input type="number" step="any" data-prop="step" value="' + esc(field.step || '') + '"></label>';
		}
		if (['image', 'file', 'gallery'].indexOf(field.type) !== -1) {
			val += '<label>対応ファイル形式（拡張子、カンマ区切り）<input type="text" data-prop="mime_types" value="' + esc(field.mime_types || '') + '" placeholder="例: jpg,png,pdf"></label>';
			val += '<label>最小ファイルサイズ（MB）<input type="number" step="any" min="0" data-prop="min_size" value="' + esc(field.min_size || '') + '"></label>';
			val += '<label>最大ファイルサイズ（MB）<input type="number" step="any" min="0" data-prop="max_size" value="' + esc(field.max_size || '') + '"></label>';
			val += '<label>プレビューサイズ<input type="text" data-prop="preview_size" value="' + esc(field.preview_size || '') + '" placeholder="thumbnail"></label>';
			val += '<label>ライブラリ<select data-prop="library">' +
				'<option value=""' + (!field.library ? ' selected' : '') + '>すべて</option>' +
				'<option value="uploaded_to"' + (field.library === 'uploaded_to' ? ' selected' : '') + '>この投稿にアップロード済みのみ</option></select></label>';
		}
		if (['image', 'gallery'].indexOf(field.type) !== -1) {
			val += '<label>最小の幅（px）<input type="number" min="0" data-prop="min_width" value="' + esc(field.min_width || '') + '"></label>';
			val += '<label>最大の幅（px）<input type="number" min="0" data-prop="max_width" value="' + esc(field.max_width || '') + '"></label>';
			val += '<label>最小の高さ（px）<input type="number" min="0" data-prop="min_height" value="' + esc(field.min_height || '') + '"></label>';
			val += '<label>最大の高さ（px）<input type="number" min="0" data-prop="max_height" value="' + esc(field.max_height || '') + '"></label>';
		}
		if (field.type === 'gallery') {
			val += '<label>最小枚数<input type="number" min="0" data-prop="min_count" value="' + esc(field.min_count || '') + '"></label>';
			val += '<label>最大枚数<input type="number" min="0" data-prop="max_count" value="' + esc(field.max_count || '') + '"></label>';
		}
		var w = field.wrapper || {};
		if (field.type === 'group') {
			pres += '<label>レイアウト<select data-prop="layout">' +
				'<option value=""' + (!field.layout || field.layout === 'block' ? ' selected' : '') + '>ブロック</option>' +
				'<option value="table"' + (field.layout === 'table' ? ' selected' : '') + '>テーブル</option>' +
				'<option value="row"' + (field.layout === 'row' ? ' selected' : '') + '>行</option></select></label>';
		}
		if (['date_time_picker', 'time_picker'].indexOf(field.type) !== -1) {
			pres += '<label>表示フォーマット<input type="text" data-prop="display_format" value="' + esc(field.display_format || '') + '" placeholder="例: Y/m/d H:i"></label>';
			pres += '<label>返却フォーマット<input type="text" data-prop="value_format" value="' + esc(field.value_format || '') + '" placeholder="' + (field.type === 'date_time_picker' ? 'Y-m-d H:i:s' : 'H:i:s') + '"></label>';
		}
		if (['text', 'email', 'url', 'password'].indexOf(field.type) !== -1) {
			pres += '<label>前置テキスト<input type="text" data-prop="prepend" value="' + esc(field.prepend || '') + '" placeholder="例: ¥"></label>';
			pres += '<label>後置テキスト<input type="text" data-prop="append" value="' + esc(field.append || '') + '" placeholder="例: 円"></label>';
		}
		if (field.type === 'textarea') {
			pres += '<label>行数<input type="number" min="1" data-prop="rows" value="' + esc(field.rows || '') + '" placeholder="5"></label>';
			pres += '<label>改行の処理<select data-prop="new_lines">' +
				'<option value=""' + (!field.new_lines ? ' selected' : '') + '>そのまま</option>' +
				'<option value="wpautop"' + (field.new_lines === 'wpautop' ? ' selected' : '') + '>自動で段落（p）に変換</option>' +
				'<option value="br"' + (field.new_lines === 'br' ? ' selected' : '') + '>改行を &lt;br&gt; に変換</option>' +
				'<option value="none"' + (field.new_lines === 'none' ? ' selected' : '') + '>変換しない</option></select></label>';
		}
		if (field.type === 'wysiwyg') {
			pres += '<label>ツールバー<select data-prop="toolbar">' +
				'<option value=""' + (!field.toolbar ? ' selected' : '') + '>フル</option>' +
				'<option value="basic"' + (field.toolbar === 'basic' ? ' selected' : '') + '>ベーシック</option></select></label>';
			pres += '<label>タブ<select data-prop="editor_tabs">' +
				'<option value=""' + (!field.editor_tabs ? ' selected' : '') + '>両方</option>' +
				'<option value="visual"' + (field.editor_tabs === 'visual' ? ' selected' : '') + '>ビジュアルのみ</option>' +
				'<option value="text"' + (field.editor_tabs === 'text' ? ' selected' : '') + '>テキストのみ</option></select></label>';
			pres += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="media_upload"' + (field.media_upload === undefined || field.media_upload ? ' checked' : '') + '> メディアアップロードボタンを表示</label>';
		}
		if (['date_picker', 'date_time_picker'].indexOf(field.type) !== -1) {
			pres += '<label>表示フォーマット<input type="text" data-prop="display_format" value="' + esc(field.display_format || '') + '" placeholder="例: Y/m/d"></label>';
			pres += '<label>返却フォーマット<input type="text" data-prop="value_format" value="' + esc(field.value_format || '') + '" placeholder="Y-m-d"></label>';
			pres += '<label>週の開始曜日<select data-prop="first_day">' +
				'<option value=""' + (field.first_day === '' || field.first_day === undefined ? ' selected' : '') + '>サイト設定に従う</option>' +
				'<option value="0"' + (String(field.first_day) === '0' ? ' selected' : '') + '>日曜日</option>' +
				'<option value="1"' + (String(field.first_day) === '1' ? ' selected' : '') + '>月曜日</option>' +
				'<option value="6"' + (String(field.first_day) === '6' ? ' selected' : '') + '>土曜日</option></select></label>';
		}
		if (field.type === 'time_picker') {
			pres += '<label>表示フォーマット<input type="text" data-prop="display_format" value="' + esc(field.display_format || '') + '" placeholder="例: H:i"></label>';
			pres += '<label>返却フォーマット<input type="text" data-prop="value_format" value="' + esc(field.value_format || '') + '" placeholder="H:i:s"></label>';
		}
		if (field.type === 'true_false') {
			pres += '<label>ONの文言<input type="text" data-prop="ui_on_text" value="' + esc(field.ui_on_text || '') + '" placeholder="有効"></label>';
			pres += '<label>OFFの文言<input type="text" data-prop="ui_off_text" value="' + esc(field.ui_off_text || '') + '" placeholder="無効"></label>';
			pres += '<label>UIスタイル<select data-prop="ui_style">' +
				'<option value=""' + (!field.ui_style ? ' selected' : '') + '>スイッチ風トグル</option>' +
				'<option value="checkbox"' + (field.ui_style === 'checkbox' ? ' selected' : '') + '>チェックボックス</option></select></label>';
			pres += '<label>メッセージ（チェックボックス横）<input type="text" data-prop="message" value="' + esc(field.message || '') + '"></label>';
		}
		if (field.type === 'tab') {
			pres += '<label>配置<select data-prop="layout">' +
				'<option value=""' + (!field.layout || field.layout === 'top' ? ' selected' : '') + '>上</option>' +
				'<option value="left"' + (field.layout === 'left' ? ' selected' : '') + '>左</option></select></label>';
			pres += '<label class="wbcf-builder-check"><input type="checkbox" data-prop="endpoint"' + (field.endpoint ? ' checked' : '') + '> 終端マーカー（ここでタブを閉じる）</label>';
		}
		pres += '<label>ラッパー幅（%）<input type="number" min="0" max="100" data-wprop="width" value="' + esc(w.width || '') + '" placeholder="空なら100%"></label>';
		pres += '<label>ラッパー CSS class<input type="text" data-wprop="class" value="' + esc(w.class || '') + '"></label>';
		pres += '<label>ラッパー ID<input type="text" data-wprop="id" value="' + esc(w.id || '') + '"></label>';
		html += '<div class="wbcf-builder-field__body" hidden>';
		html += '<div class="wbcf-ftabs" role="tablist">' +
			'<button type="button" class="wbcf-ftab is-active" data-ftab="general">一般</button>' +
			'<button type="button" class="wbcf-ftab" data-ftab="validation">バリデーション</button>' +
			'<button type="button" class="wbcf-ftab" data-ftab="presentation">表示</button>' +
			'<button type="button" class="wbcf-ftab" data-ftab="conditional">条件付きロジック</button></div>';
		html += '<div class="wbcf-ftab-panel" data-ftab-panel="general"><div class="wbcf-builder-grid">' + gen + '</div></div>';
		html += '<div class="wbcf-ftab-panel" data-ftab-panel="validation" hidden><div class="wbcf-builder-grid">' + val + '</div></div>';
		html += '<div class="wbcf-ftab-panel" data-ftab-panel="presentation" hidden><div class="wbcf-builder-grid">' + pres + '</div></div>';
		html += '<div class="wbcf-ftab-panel" data-ftab-panel="conditional" hidden>' + condHtml(field, path) + '</div>';
		if (['repeater', 'group'].indexOf(field.type) !== -1) {
			html += '<div class="wbcf-builder-sub">';
			html += '<p class="wbcf-builder-sub__title">サブフィールド</p>';
			html += fieldsHtml(field.sub_fields || [], path.concat(['sub_fields']));
			html += '<button type="button" class="wb-ui-btn wb-ui-btn--sm" data-act="add-sub">＋ サブフィールドを追加</button>';
			html += '</div>';
		}
		if (field.type === 'flexible_content') {
			html += '<div class="wbcf-builder-grid">';
			html += '<label>追加ボタン文言<input type="text" data-prop="button_label" value="' + esc(field.button_label) + '" placeholder="レイアウトを追加"></label>';
			html += '<label>最小レイアウト数<input type="number" min="0" data-prop="min_count" value="' + esc(field.min_count || '') + '"></label>';
			html += '<label>最大レイアウト数<input type="number" min="0" data-prop="max_count" value="' + esc(field.max_count || '') + '"></label>';
			html += '</div>';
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

	function condContext(el) {
		var path = parsePath(el);
		var groupEl = el.closest('[data-gi]');
		var ruleEl = el.closest('[data-ri]');
		return {
			path: path,
			field: getByPath(path),
			gi: groupEl ? parseInt(groupEl.getAttribute('data-gi'), 10) : -1,
			ri: ruleEl ? parseInt(ruleEl.getAttribute('data-ri'), 10) : -1
		};
	}
	function openFieldChain(path) {
		for (var i = 2; i <= path.length; i += 2) {
			openField(path.slice(0, i));
		}
	}

	builderEl.addEventListener('input', function (e) {
		var prop = e.target.getAttribute('data-prop');
		var layoutProp = e.target.getAttribute('data-layout-prop');
		var wprop = e.target.getAttribute('data-wprop');
		if (wprop) {
			var wfield = getByPath(parsePath(e.target));
			if (!wfield.wrapper) { wfield.wrapper = { width: '', class: '', id: '' }; }
			wfield.wrapper[wprop] = e.target.value;
			return;
		}
		if (e.target.hasAttribute('data-cond-value')) {
			var vctx = condContext(e.target);
			if (vctx.gi >= 0 && vctx.ri >= 0 && vctx.field.conditional_logic) {
				vctx.field.conditional_logic[vctx.gi][vctx.ri].value = e.target.value;
			}
			return;
		}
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
		if (e.target.hasAttribute('data-checklist')) {
			var listField = getByPath(parsePath(e.target));
			var listName = e.target.getAttribute('data-checklist');
			var holder = e.target.closest('.wbcf-builder-field');
			var values = [];
			holder.querySelectorAll('[data-checklist="' + listName + '"]').forEach(function (box) {
				if (box.checked) { values.push(box.value); }
			});
			listField[listName] = values;
			return;
		}
		if (e.target.hasAttribute('data-cond-field') || e.target.hasAttribute('data-cond-op') || e.target.hasAttribute('data-cond-value')) {
			var cctx = condContext(e.target);
			if (cctx.gi >= 0 && cctx.ri >= 0 && cctx.field.conditional_logic) {
				var rule = cctx.field.conditional_logic[cctx.gi][cctx.ri];
				if (e.target.hasAttribute('data-cond-field')) {
					rule.field = e.target.value;
					rule.value = '';
					// The value control depends on the target type: re-render.
					renderBuilder();
					openFieldChain(cctx.path);
				} else if (e.target.hasAttribute('data-cond-op')) {
					rule.operator = e.target.value;
				} else {
					rule.value = e.target.value;
				}
			}
			return;
		}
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

	// Settings tabs inside an open field (0.0.14).
	builderEl.addEventListener('click', function (e) {
		var tab = e.target.closest('[data-ftab]');
		if (!tab) { return; }
		var wrap = tab.closest('.wbcf-builder-field');
		if (!wrap) { return; }
		var name = tab.getAttribute('data-ftab');
		wrap.querySelectorAll(':scope > .wbcf-builder-field__body > .wbcf-ftabs > .wbcf-ftab').forEach(function (t) {
			t.classList.toggle('is-active', t === tab);
		});
		wrap.querySelectorAll(':scope > .wbcf-builder-field__body > .wbcf-ftab-panel').forEach(function (panel) {
			panel.hidden = panel.getAttribute('data-ftab-panel') !== name;
		});
	});

	// Accordion: clicking the header (outside its buttons) opens /
	// closes the field body (0.0.14).
	builderEl.addEventListener('click', function (e) {
		if (e.target.closest('[data-act], [data-ftab], [data-drag-handle], button, input, select, textarea, a')) { return; }
		var head = e.target.closest('.wbcf-builder-field__head');
		if (!head) { return; }
		var body = head.parentElement.querySelector(':scope > .wbcf-builder-field__body');
		if (body) { body.hidden = !body.hidden; }
	});

	// Drag & drop reordering (0.0.14). Only sibling rows (same
	// parent list) can be swapped; the ↑↓ buttons keep working.
	var dragPath = null;
	builderEl.addEventListener('mousedown', function (e) {
		var handle = e.target.closest('[data-drag-handle]');
		if (!handle) { return; }
		var row = handle.closest('.wbcf-builder-field');
		if (row) { row.setAttribute('draggable', 'true'); }
	});
	builderEl.addEventListener('dragstart', function (e) {
		var row = e.target.closest('.wbcf-builder-field');
		if (!row) { return; }
		dragPath = parsePath(row);
		if (e.dataTransfer) {
			e.dataTransfer.effectAllowed = 'move';
			try { e.dataTransfer.setData('text/plain', row.getAttribute('data-path')); } catch (err) { /* older browsers */ }
		}
		row.classList.add('is-dragging');
	});
	builderEl.addEventListener('dragover', function (e) {
		if (!dragPath) { return; }
		var row = e.target.closest('.wbcf-builder-field');
		if (!row) { return; }
		var target = parsePath(row);
		if (target.length !== dragPath.length || target.slice(0, -1).join('.') !== dragPath.slice(0, -1).join('.')) { return; }
		e.preventDefault();
		if (e.dataTransfer) { e.dataTransfer.dropEffect = 'move'; }
		builderEl.querySelectorAll('.wbcf-builder-field.is-drop-target').forEach(function (r) { r.classList.remove('is-drop-target'); });
		if (target[target.length - 1] !== dragPath[dragPath.length - 1]) { row.classList.add('is-drop-target'); }
	});
	builderEl.addEventListener('drop', function (e) {
		if (!dragPath) { return; }
		var row = e.target.closest('.wbcf-builder-field');
		if (!row) { return; }
		var target = parsePath(row);
		if (target.length !== dragPath.length || target.slice(0, -1).join('.') !== dragPath.slice(0, -1).join('.')) { return; }
		e.preventDefault();
		var list = getByPath(dragPath.slice(0, -1));
		var from = dragPath[dragPath.length - 1];
		var to = target[target.length - 1];
		var newPath = dragPath.slice(0, -1).concat([to]);
		if (from !== to) {
			var moved = list.splice(from, 1)[0];
			list.splice(to, 0, moved);
		}
		dragPath = null;
		renderBuilder();
		openFieldChain(newPath);
	});
	builderEl.addEventListener('dragend', function () {
		dragPath = null;
		builderEl.querySelectorAll('.wbcf-builder-field[draggable]').forEach(function (r) {
			r.removeAttribute('draggable');
			r.classList.remove('is-dragging');
			r.classList.remove('is-drop-target');
		});
	});

	builderEl.addEventListener('click', function (e) {
		var condBtn = e.target.closest('[data-cond-act]');
		if (condBtn) {
			var actCtx = condContext(condBtn);
			var cfield = actCtx.field;
			if (!Array.isArray(cfield.conditional_logic)) { cfield.conditional_logic = []; }
			var condAct = condBtn.getAttribute('data-cond-act');
			if (condAct === 'add-group') {
				cfield.conditional_logic.push([{ field: '', operator: '==', value: '' }]);
			} else if (condAct === 'add-rule' && actCtx.gi >= 0) {
				cfield.conditional_logic[actCtx.gi].push({ field: '', operator: '==', value: '' });
			} else if (condAct === 'del-rule' && actCtx.gi >= 0 && actCtx.ri >= 0) {
				cfield.conditional_logic[actCtx.gi].splice(actCtx.ri, 1);
				if (!cfield.conditional_logic[actCtx.gi].length) {
					cfield.conditional_logic.splice(actCtx.gi, 1);
				}
			} else if (condAct === 'del-group' && actCtx.gi >= 0) {
				cfield.conditional_logic.splice(actCtx.gi, 1);
			}
			renderBuilder();
			openFieldChain(actCtx.path);
			return;
		}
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
		post_type: '投稿タイプ', post_template: '投稿テンプレート', post_status: '投稿ステータス',
		post_format: '投稿フォーマット', post_category: '投稿カテゴリー', post_taxonomy: '投稿タクソノミー',
		post: '個別投稿',
		page: '固定ページ', page_template: 'ページテンプレート', page_type: 'ページタイプ', page_parent: '親ページ',
		current_user: '現在のユーザー', current_user_role: '現在のユーザーのロール',
		user_form: 'ユーザーフォーム', user_role: 'ユーザーロール',
		taxonomy: 'タクソノミー', attachment: 'メディア', comment: 'コメント',
		widget: 'ウィジェット', nav_menu: 'メニュー', nav_menu_item: 'メニュー項目',
		block: 'ブロック', options_page: '設定ページ'
	};
	function locationLists() {
		return {
			post_type: data.postTypes, post_template: data.templates, post_status: data.postStatuses,
			post_format: data.postFormats, post_category: data.postCategories, post_taxonomy: data.postTaxonomies,
			post: data.posts,
			page: data.pages, page_template: data.templates, page_type: data.pageTypes, page_parent: data.pages,
			current_user: data.currentUserStates, current_user_role: data.roleOptions,
			user_form: data.userForms, user_role: data.roleOptions,
			taxonomy: data.locTaxonomies || data.taxonomies, attachment: data.locAttachments || data.attachments,
			comment: data.postTypes,
			widget: data.locWidgets || data.widgets, nav_menu: data.locNavMenus || data.navMenus,
			nav_menu_item: data.locNavMenus || data.navMenus,
			block: data.blocks, options_page: data.optionsPages
		};
	}
	function valueOptions(param, selected) {
		var list = locationLists()[param] || [];
		return listOptions(list, selected);
	}
	// Value control: a select when choices exist, a free-text input
	// otherwise (e.g. block names on a site with no registered list).
	function valueControl(param, selected) {
		var list = locationLists()[param];
		if (list && list.length) {
			return '<select data-loc="value">' + valueOptions(param, selected) + '</select>';
		}
		return '<input type="text" data-loc="value" value="' + esc(selected || '') + '" placeholder="値を入力">';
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
				html += valueControl(rule.param, rule.value);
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
			var list = locationLists()[e.target.value] || [];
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
