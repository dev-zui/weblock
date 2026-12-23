/**
 * KISARAGI admin: media picker buttons.
 * <button data-ksg-media-target="input-id"> で対象inputに画像URLを入れる。
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-ksg-media-target]').forEach(function (button) {
    button.addEventListener('click', function (event) {
      event.preventDefault();
      if (!window.wp || !window.wp.media) { return; }
      var target = document.getElementById(button.getAttribute('data-ksg-media-target'));
      if (!target) { return; }
      var frame = window.wp.media({
        title: '画像を選択',
        button: { text: 'この画像を使う' },
        library: { type: 'image' },
        multiple: false
      });
      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        if (attachment && attachment.url) {
          target.value = attachment.url;
          target.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });
      frame.open();
    });
  });
})();

/**
 * KISARAGI admin: エディタータブGUI。
 * 保存形式は従来のパイプ区切り文字列のまま。GUI行を編集したセクションだけ
 * 隠しテキストエリア（name=ksg_settings[...]）へシリアライズし直す。
 * GUIを触らなければ元の文字列がそのまま送信される。
 */
(function () {
  'use strict';

  function normalizeHex(value) {
    var v = String(value || '').trim().toLowerCase();
    if (/^#[0-9a-f]{3}$/.test(v)) {
      return '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3];
    }
    return /^#[0-9a-f]{6}$/.test(v) ? v : null;
  }
  function cleanText(value) {
    return String(value || '').replace(/[|\r\n]/g, ' ').replace(/\s+/g, ' ').trim();
  }
  function field(row, name) {
    var el = row.querySelector('[data-field="' + name + '"]');
    return el ? el.value : '';
  }
  function rowColor(row) {
    var picker = row.querySelector('[data-ksg-color-picker]');
    return normalizeHex(picker ? picker.value : '') || '#000000';
  }

  function serializeRow(key, row) {
    var name = cleanText(field(row, 'name'));
    if (key === 'editor_colors') {
      var color = rowColor(row);
      return name ? name + ' ' + color : color;
    }
    if (key === 'border_boxes' || key === 'icon_boxes') {
      var extra = cleanText(field(row, 'extra')) || (key === 'icon_boxes' ? '!' : 'solid');
      return (name || '無題') + ' | ' + rowColor(row) + ' | ' + extra;
    }
    if (key === 'button_presets') {
      var pickers = row.querySelectorAll('[data-ksg-color-picker]');
      var bg = normalizeHex(pickers[0] ? pickers[0].value : '') || '#c80100';
      var text = normalizeHex(pickers[1] ? pickers[1].value : '') || '#ffffff';
      var base = (name || '無題') + ' | ' + bg + ' | ' + text;
      var endWrap = row.querySelector('[data-ksg-grad-end]');
      if (endWrap && endWrap.getAttribute('data-active') === '1') {
        var end = normalizeHex(pickers[2] ? pickers[2].value : '') || '#000000';
        var angle = Math.max(0, Math.min(360, parseInt(field(row, 'angle'), 10) || 90));
        return base + ' | ' + end + ' | ' + angle;
      }
      return base;
    }
    if (key === 'gradient_presets') {
      var gPickers = row.querySelectorAll('[data-ksg-color-picker]');
      var gStart = normalizeHex(gPickers[0] ? gPickers[0].value : '') || '#c80100';
      var gEnd = normalizeHex(gPickers[1] ? gPickers[1].value : '') || '#ea580c';
      var gAngle = Math.max(0, Math.min(360, parseInt(field(row, 'angle'), 10) || 90));
      return (name || '無題') + ' | ' + gStart + ' | ' + gEnd + ' | ' + gAngle;
    }
    if (key === 'balloon_sets') {
      var side = field(row, 'side') === 'right' ? 'right' : 'left';
      return (name || '無題') + ' | ' + cleanText(field(row, 'image')) + ' | ' + rowColor(row) + ' | ' + side;
    }
    if (key === 'editor_font_sizes') {
      var size = Math.max(8, Math.min(96, parseInt(field(row, 'size'), 10) || 16));
      return (name || '無題') + ' | ' + size;
    }
    if (key === 'custom_formats') {
      var label = cleanText(field(row, 'label'));
      var cls = cleanText(field(row, 'class')).replace(/\s+/g, '-');
      var css = String(field(row, 'css') || '').replace(/[\r\n]/g, ' ').trim();
      if (!cls || !css) { return ''; }
      return label && label !== cls ? label + ' | ' + cls + ' | ' + css : cls + ' | ' + css;
    }
    return '';
  }

  function boxPreviewStyle(kind, color, extra) {
    if (kind === 'icon') {
      return 'border:1px solid ' + color;
    }
    if (extra === 'shadow') {
      return 'border:1px solid ' + color + ';box-shadow:0 8px 24px ' + color + '33';
    }
    if (extra === 'double') {
      return 'border:4px double ' + color;
    }
    return 'border:2px ' + (extra === 'dashed' ? 'dashed' : 'solid') + ' ' + color;
  }

  function safeCss(css) {
    return String(css || '')
      .replace(/[<>{}]/g, '')
      .replace(/(expression|javascript\s*:|behavior\s*:|url\s*\()/gi, '');
  }

  function updateRowPreview(key, row) {
    var name = cleanText(field(row, 'name'));
    var color = rowColor(row);
    if (key === 'border_boxes' || key === 'icon_boxes') {
      var kind = key === 'icon_boxes' ? 'icon' : 'border';
      var extra = cleanText(field(row, 'extra'));
      var preview = row.querySelector('[data-ksg-box-preview]');
      var title = row.querySelector('[data-ksg-box-preview-title]');
      if (preview) {
        preview.setAttribute('style', boxPreviewStyle(kind, color, extra) + ';--ksg-pv-color:' + color);
      }
      if (title) {
        title.textContent = name || 'ボックスのタイトル';
        if (kind === 'icon') { title.setAttribute('data-icon', extra || '!'); }
      }
    } else if (key === 'balloon_sets') {
      var image = cleanText(field(row, 'image'));
      var side = field(row, 'side') === 'right' ? 'right' : 'left';
      var wrap = row.querySelector('[data-ksg-balloon-preview]');
      var avatar = row.querySelector('[data-ksg-balloon-avatar]');
      var nameEl = row.querySelector('[data-ksg-balloon-preview-name]');
      var thumb = row.querySelector('[data-ksg-balloon-thumb]');
      if (wrap) { wrap.classList.toggle('is-right', side === 'right'); }
      if (nameEl) { nameEl.textContent = name || '名前'; }
      if (avatar) {
        avatar.style.background = color;
        avatar.innerHTML = '';
        if (image) {
          var img = document.createElement('img');
          img.src = image;
          img.alt = '';
          avatar.appendChild(img);
        } else {
          avatar.textContent = name ? name.charAt(0) : '?';
        }
      }
      if (thumb) {
        if (image) {
          if (thumb.tagName !== 'IMG') {
            var newThumb = document.createElement('img');
            newThumb.className = 'ksg-balloon-preview__thumb';
            newThumb.setAttribute('data-ksg-balloon-thumb', '');
            newThumb.alt = '';
            thumb.replaceWith(newThumb);
            thumb = newThumb;
          }
          thumb.src = image;
        } else if (thumb.tagName === 'IMG') {
          var empty = document.createElement('span');
          empty.className = 'ksg-balloon-preview__thumb is-empty';
          empty.setAttribute('data-ksg-balloon-thumb', '');
          empty.textContent = '画像なし';
          thumb.replaceWith(empty);
        }
      }
    } else if (key === 'button_presets') {
      var bpPickers = row.querySelectorAll('[data-ksg-color-picker]');
      var bpBg = normalizeHex(bpPickers[0] ? bpPickers[0].value : '') || '#c80100';
      var bpText = normalizeHex(bpPickers[1] ? bpPickers[1].value : '') || '#ffffff';
      var bpPreview = row.querySelector('[data-ksg-button-preset-preview]');
      if (bpPreview) {
        var bpWrap = row.querySelector('[data-ksg-grad-end]');
        if (bpWrap && bpWrap.getAttribute('data-active') === '1') {
          var bpEnd = normalizeHex(bpPickers[2] ? bpPickers[2].value : '') || '#000000';
          var bpAngle = Math.max(0, Math.min(360, parseInt(field(row, 'angle'), 10) || 90));
          bpPreview.style.background = 'linear-gradient(' + bpAngle + 'deg, ' + bpBg + ', ' + bpEnd + ')';
        } else {
          bpPreview.style.background = bpBg;
        }
        bpPreview.style.borderColor = bpBg;
        bpPreview.style.color = bpText;
      }
    } else if (key === 'gradient_presets') {
      var grPickers = row.querySelectorAll('[data-ksg-color-picker]');
      var grStart = normalizeHex(grPickers[0] ? grPickers[0].value : '') || '#c80100';
      var grEnd = normalizeHex(grPickers[1] ? grPickers[1].value : '') || '#ea580c';
      var grAngle = Math.max(0, Math.min(360, parseInt(field(row, 'angle'), 10) || 90));
      var grPreview = row.querySelector('[data-ksg-gradient-preview]');
      if (grPreview) { grPreview.style.background = 'linear-gradient(' + grAngle + 'deg, ' + grStart + ', ' + grEnd + ')'; }
    } else if (key === 'editor_font_sizes') {
      var size = Math.max(8, Math.min(96, parseInt(field(row, 'size'), 10) || 16));
      var fsPreview = row.querySelector('[data-ksg-font-size-preview]');
      if (fsPreview) { fsPreview.style.fontSize = size + 'px'; }
    } else if (key === 'custom_formats') {
      var formatPreview = row.querySelector('[data-ksg-format-preview]');
      if (formatPreview) { formatPreview.setAttribute('style', safeCss(field(row, 'css'))); }
    }
  }

  function updatePalette(section) {
    var palette = section.querySelector('[data-ksg-palette]');
    if (!palette) { return; }
    palette.innerHTML = '';
    section.querySelectorAll('[data-ksg-row]').forEach(function (row) {
      var chip = document.createElement('span');
      chip.className = 'ksg-palette__chip';
      var swatch = document.createElement('span');
      swatch.className = 'ksg-palette__swatch';
      swatch.style.background = rowColor(row);
      chip.appendChild(swatch);
      chip.appendChild(document.createTextNode(cleanText(field(row, 'name')) || rowColor(row)));
      palette.appendChild(chip);
    });
  }

  function updateSection(section, serialize) {
    var key = section.getAttribute('data-ksg-section');
    var rows = section.querySelectorAll('[data-ksg-row]');
    var max = parseInt(section.getAttribute('data-ksg-max'), 10) || 99;
    var count = section.querySelector('[data-ksg-count]');
    var empty = section.querySelector('[data-ksg-empty]');
    var add = section.querySelector('[data-ksg-add]');
    if (count) { count.textContent = rows.length; }
    if (empty) { empty.hidden = rows.length > 0; }
    if (add) {
      add.disabled = rows.length >= max;
      add.textContent = rows.length >= max ? '上限（' + max + '件）に達しています' : add.getAttribute('data-label') || add.textContent;
    }
    if (key === 'editor_colors') { updatePalette(section); }
    if (serialize) {
      var hidden = section.querySelector('[data-ksg-serialized]');
      if (hidden) {
        hidden.value = Array.prototype.map.call(rows, function (row) {
          return serializeRow(key, row);
        }).filter(Boolean).join('\n');
      }
    }
  }

  var sections = document.querySelectorAll('[data-ksg-section]');
  sections.forEach(function (section) {
    var add = section.querySelector('[data-ksg-add]');
    if (add) { add.setAttribute('data-label', add.textContent); }
    updateSection(section, false);
  });

  function sectionOf(el) {
    return el.closest ? el.closest('[data-ksg-section]') : null;
  }
  function rowOf(el) {
    return el.closest ? el.closest('[data-ksg-row]') : null;
  }

  // カラーピッカー⇔コード同期（マーカー/ボタン含む全カラーフィールド）。
  document.addEventListener('input', function (event) {
    var target = event.target;
    if (target.matches && target.matches('[data-ksg-color-picker]')) {
      var code = target.parentNode.querySelector('[data-ksg-color-code]');
      if (code) { code.value = target.value; }
    } else if (target.matches && target.matches('[data-ksg-color-code]')) {
      var hex = normalizeHex(target.value);
      var picker = target.parentNode.querySelector('[data-ksg-color-picker]');
      if (hex && picker) { picker.value = hex; }
    }
    var section = sectionOf(target);
    var row = rowOf(target);
    if (section && row) {
      updateRowPreview(section.getAttribute('data-ksg-section'), row);
      updateSection(section, true);
    }
    updateSimplePreviews();
  });
  document.addEventListener('change', function (event) {
    var section = sectionOf(event.target);
    var row = rowOf(event.target);
    if (section && row) {
      updateRowPreview(section.getAttribute('data-ksg-section'), row);
      updateSection(section, true);
    }
    updateSimplePreviews();
  });

  document.addEventListener('click', function (event) {
    var target = event.target;
    if (!target.closest) { return; }

    var gradBtn = target.closest('[data-ksg-grad-clear]');
    if (gradBtn) {
      var gradWrap = gradBtn.closest('[data-ksg-grad-end]');
      var gradSection = sectionOf(gradBtn);
      var gradRow = rowOf(gradBtn);
      if (gradWrap) {
        var next = gradWrap.getAttribute('data-active') === '1' ? '0' : '1';
        gradWrap.setAttribute('data-active', next);
        gradWrap.style.opacity = next === '1' ? '' : '.45';
        gradBtn.textContent = next === '1' ? 'なし' : '使う';
      }
      if (gradSection && gradRow) {
        updateRowPreview(gradSection.getAttribute('data-ksg-section'), gradRow);
        updateSection(gradSection, true);
      }
      return;
    }

    var addBtn = target.closest('[data-ksg-add]');
    if (addBtn) {
      var section = sectionOf(addBtn);
      var template = section.querySelector('[data-ksg-template]');
      var rowsWrap = section.querySelector('[data-ksg-rows]');
      if (template && rowsWrap) {
        rowsWrap.appendChild(template.content.cloneNode(true));
        updateSection(section, true);
        var newRow = rowsWrap.querySelector('[data-ksg-row]:last-child');
        var first = newRow ? newRow.querySelector('input[type="text"], input[type="number"]') : null;
        if (first) { first.focus(); }
      }
      return;
    }

    var deleteBtn = target.closest('[data-ksg-delete]');
    if (deleteBtn) {
      var delSection = sectionOf(deleteBtn);
      var delRow = rowOf(deleteBtn);
      if (delRow) { delRow.remove(); }
      if (delSection) { updateSection(delSection, true); }
      return;
    }

    var moveBtn = target.closest('[data-ksg-move]');
    if (moveBtn) {
      var moveSection = sectionOf(moveBtn);
      var moveRow = rowOf(moveBtn);
      if (moveRow) {
        if (moveBtn.getAttribute('data-ksg-move') === 'up' && moveRow.previousElementSibling) {
          moveRow.parentNode.insertBefore(moveRow, moveRow.previousElementSibling);
        } else if (moveBtn.getAttribute('data-ksg-move') === 'down' && moveRow.nextElementSibling) {
          moveRow.parentNode.insertBefore(moveRow.nextElementSibling, moveRow);
        }
      }
      if (moveSection) { updateSection(moveSection, true); }
      return;
    }

    var iconBtn = target.closest('[data-ksg-icon]');
    if (iconBtn) {
      var iconRow = rowOf(iconBtn);
      var iconInput = iconRow ? iconRow.querySelector('[data-field="extra"]') : null;
      if (iconInput) {
        iconInput.value = iconBtn.getAttribute('data-ksg-icon');
        iconInput.dispatchEvent(new Event('input', { bubbles: true }));
      }
      return;
    }

    var insertBtn = target.closest('[data-ksg-css-insert]');
    if (insertBtn) {
      var formatRow = rowOf(insertBtn);
      var cssInput = formatRow ? formatRow.querySelector('[data-field="css"]') : null;
      if (cssInput) {
        var snippet = insertBtn.getAttribute('data-ksg-css-insert');
        if (cssInput.value.indexOf(snippet) === -1) {
          cssInput.value = (cssInput.value.trim() ? cssInput.value.replace(/;?\s*$/, ';') : '') + snippet;
        }
        cssInput.dispatchEvent(new Event('input', { bubbles: true }));
        cssInput.focus();
      }
      return;
    }

    var mediaBtn = target.closest('[data-ksg-media-row]');
    if (mediaBtn) {
      var mediaRow = rowOf(mediaBtn);
      var urlInput = mediaRow ? mediaRow.querySelector('[data-field="image"]') : null;
      if (!urlInput || !window.wp || !window.wp.media) { return; }
      var frame = window.wp.media({
        title: 'アイコン画像を選択',
        button: { text: 'この画像を使う' },
        library: { type: 'image' },
        multiple: false
      });
      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        if (attachment && attachment.url) {
          urlInput.value = attachment.url;
          urlInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });
      frame.open();
      return;
    }

    var clearBtn = target.closest('[data-ksg-media-clear]');
    if (clearBtn) {
      var clearRow = rowOf(clearBtn);
      var clearInput = clearRow ? clearRow.querySelector('[data-field="image"]') : null;
      if (clearInput) {
        clearInput.value = '';
        clearInput.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
  });

  // ドラッグ並び替え（ハンドルを掴んだときだけ draggable にする）。
  document.addEventListener('mousedown', function (event) {
    var handle = event.target.closest ? event.target.closest('[data-ksg-drag-handle]') : null;
    if (!handle) { return; }
    var row = rowOf(handle);
    if (row) { row.draggable = true; }
  });
  document.addEventListener('dragstart', function (event) {
    var row = rowOf(event.target);
    if (!row) { return; }
    row.classList.add('is-dragging');
    if (event.dataTransfer) { event.dataTransfer.effectAllowed = 'move'; }
  });
  document.addEventListener('dragend', function (event) {
    var row = rowOf(event.target);
    if (!row) { return; }
    row.classList.remove('is-dragging');
    row.draggable = false;
    var section = sectionOf(row);
    if (section) { updateSection(section, true); }
  });
  document.addEventListener('dragover', function (event) {
    var wrap = event.target.closest ? event.target.closest('[data-ksg-rows]') : null;
    if (!wrap) { return; }
    var dragging = wrap.querySelector('.is-dragging');
    if (!dragging) { return; }
    event.preventDefault();
    var rows = Array.prototype.slice.call(wrap.querySelectorAll('[data-ksg-row]:not(.is-dragging)'));
    var after = null;
    rows.forEach(function (row) {
      var rect = row.getBoundingClientRect();
      if (event.clientY < rect.top + rect.height / 2 && !after) { after = row; }
    });
    if (after) {
      wrap.insertBefore(dragging, after);
    } else {
      wrap.appendChild(dragging);
    }
  });

  // マーカー／ボタン／下余白のプレビュー。
  function pickerByName(name) {
    return document.querySelector('input[type="color"][name="ksg_settings[' + name + ']"]');
  }
  function setColorField(picker, hex) {
    if (!picker || !hex) { return; }
    picker.value = hex;
    var code = picker.parentNode.querySelector('[data-ksg-color-code]');
    if (code) { code.value = hex; }
  }
  function updateSimplePreviews() {
    var marker = pickerByName('marker_color');
    var markerSub = pickerByName('marker_color_sub');
    var markerPreview = document.querySelector('[data-ksg-marker-preview]');
    var markerSubPreview = document.querySelector('[data-ksg-marker-sub-preview]');
    if (marker && markerPreview) { markerPreview.style.setProperty('--ksg-pv-marker', marker.value); }
    if (markerSub && markerSubPreview) { markerSubPreview.style.setProperty('--ksg-pv-marker-sub', markerSub.value); }

    var bg = pickerByName('button_color');
    var text = pickerByName('button_text_color');
    var buttonPreview = document.querySelector('[data-ksg-button-preview]');
    if (bg && text && buttonPreview) {
      buttonPreview.style.background = bg.value;
      buttonPreview.style.borderColor = bg.value;
      buttonPreview.style.color = text.value;
    }

    var marginSelect = document.querySelector('[data-ksg-margin-select]');
    var marginGap = document.querySelector('[data-ksg-margin-gap]');
    if (marginSelect && marginGap) {
      var value = marginSelect.value;
      marginGap.style.height = (value === '' ? 28 : Math.round(parseFloat(value) * 16)) + 'px';
      marginGap.textContent = value === '' ? 'テーマ標準' : value + 'em';
    }
  }
  var resetCheckbox = document.querySelector('[data-ksg-button-reset]');
  if (resetCheckbox) {
    resetCheckbox.addEventListener('change', function () {
      if (!resetCheckbox.checked) { return; }
      setColorField(pickerByName('button_color'), normalizeHex(resetCheckbox.getAttribute('data-main-color')));
      setColorField(pickerByName('button_text_color'), '#ffffff');
      updateSimplePreviews();
    });
  }
  updateSimplePreviews();

  // テスト用に公開（往復シリアライズ確認）。
  window.kisaragiEditorGui = {
    serializeRow: serializeRow,
    normalizeHex: normalizeHex
  };
})();
