/**
 * KISARAGI editor extensions.
 * 1) 全ブロック共通の「表示設定」（デバイス表示制限＋下余白）
 *    属性を追加するだけなので既存コンテンツの保存HTMLは壊れない。
 *    フロント描画は inc/blocks.php の render_block フィルタが行う。
 * 2) 見出しデザイン個別設定（core/heading のみ。初期値はカスタマイザー H1〜H6）
 * 3) ボタンアイコン個別設定（core/button のみ。左右とも既定はなし）
 * 4) マーカー／カスタム書式（管理画面「KISARAGI設定 > エディター」）
 */
(function (wp) {
  'use strict';
  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var addFilter = wp.hooks.addFilter;
  var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
  var InspectorControls = wp.blockEditor.InspectorControls;
  var PanelBody = wp.components.PanelBody;
  var SelectControl = wp.components.SelectControl;
  var TextControl = wp.components.TextControl;
  var Button = wp.components.Button;
  var data = window.kisaragiEditor || { customFormats: [], headingStyles: [], buttonIcons: [] };


  /* KISARAGIブロックのアイコン左上に三日月バッジ（SWELL方式） */
  addFilter('blocks.registerBlockType', 'kisaragi/block-icon-badge', function (settings, name) {
    if (!name || name.indexOf('kisaragi/') !== 0 || typeof settings.icon !== 'string' || !data.logoMark) {
      return settings;
    }
    var dashicon = settings.icon;
    settings.icon = {
      src: el('span', { className: 'ksg-block-icon' },
        el('span', { className: 'dashicons dashicons-' + dashicon, 'aria-hidden': 'true' }),
        el('img', { className: 'ksg-block-icon__badge', src: data.logoMark, alt: '', 'aria-hidden': 'true' })
      )
    };
    return settings;
  });

  /* ---------------- 表示設定 ---------------- */
  addFilter('blocks.registerBlockType', 'kisaragi/display-settings-attributes', function (settings) {
    settings.attributes = Object.assign({}, settings.attributes, {
      ksgDevice: { type: 'string', default: 'all' },
      ksgMarginBottom: { type: 'string', default: '' }
    });
    return settings;
  });

  var withDisplaySettings = createHigherOrderComponent(function (BlockEdit) {
    return function KisaragiDisplaySettings(props) {
      if (!props.isSelected) {
        return el(BlockEdit, props);
      }
      var a = props.attributes || {};
      return el(Fragment, null,
        el(BlockEdit, props),
        el(InspectorControls, null,
          el(PanelBody, { title: '表示設定（KISARAGI）', initialOpen: false },
            el(SelectControl, {
              label: '表示デバイス',
              value: a.ksgDevice || 'all',
              options: [
                { label: 'すべてに表示', value: 'all' },
                { label: 'PCのみ表示', value: 'pc' },
                { label: 'スマホのみ表示', value: 'sp' }
              ],
              onChange: function (value) { props.setAttributes({ ksgDevice: value }); }
            }),
            el(SelectControl, {
              label: '下余白',
              value: a.ksgMarginBottom || '',
              options: [
                { label: data.defaultMargin ? 'デフォルト（' + data.defaultMargin + 'em）' : 'デフォルト', value: '' },
                { label: '0em', value: '0' },
                { label: '0.5em', value: '0.5' },
                { label: '1em', value: '1' },
                { label: '1.5em', value: '1.5' },
                { label: '2em', value: '2' },
                { label: '3em', value: '3' },
                { label: '4em', value: '4' },
                { label: '6em', value: '6' }
              ],
              onChange: function (value) { props.setAttributes({ ksgMarginBottom: value }); }
            })
          )
        )
      );
    };
  }, 'withKisaragiDisplaySettings');
  addFilter('editor.BlockEdit', 'kisaragi/display-settings-panel', withDisplaySettings);


  /* ---------------- 見出しデザイン個別設定 ---------------- */
  var headingStyles = data.headingStyles || [];
  addFilter('blocks.registerBlockType', 'kisaragi/heading-style-attribute', function (settings, name) {
    if (name !== 'core/heading') {
      return settings;
    }
    settings.attributes = Object.assign({}, settings.attributes, {
      ksgHeadingStyle: { type: 'string', default: '' }
    });
    return settings;
  });

  var withHeadingStyle = createHigherOrderComponent(function (BlockEdit) {
    return function KisaragiHeadingStyle(props) {
      if (props.name !== 'core/heading' || !props.isSelected) {
        return el(BlockEdit, props);
      }
      var options = [{ label: '初期値（カスタマイザー設定）', value: '' }].concat(
        headingStyles.map(function (style) {
          return { label: style.label, value: style.value };
        })
      );
      return el(Fragment, null,
        el(BlockEdit, props),
        el(InspectorControls, null,
          el(PanelBody, { title: '見出しデザイン（KISARAGI）', initialOpen: false },
            el(SelectControl, {
              label: 'デザイン',
              value: (props.attributes && props.attributes.ksgHeadingStyle) || '',
              options: options,
              help: '初期値はカスタマイザーの「記事内H1〜H6見出しデザイン（初期値）」で決まります。',
              onChange: function (value) { props.setAttributes({ ksgHeadingStyle: value }); }
            })
          )
        )
      );
    };
  }, 'withKisaragiHeadingStyle');
  addFilter('editor.BlockEdit', 'kisaragi/heading-style-panel', withHeadingStyle);

  /* エディタ内プレビュー: 個別デザインのクラスをラッパーへ付ける */
  var withHeadingStyleClass = createHigherOrderComponent(function (BlockListBlock) {
    return function KisaragiHeadingStyleClass(props) {
      var slug = props.name === 'core/heading' && props.attributes
        ? props.attributes.ksgHeadingStyle
        : '';
      var known = slug && headingStyles.some(function (style) { return style.value === slug; });
      if (!known) {
        return el(BlockListBlock, props);
      }
      var wrapperProps = Object.assign({}, props.wrapperProps);
      wrapperProps.className = ((wrapperProps.className || '') + ' ksg-hstyle-' + slug).trim();
      return el(BlockListBlock, Object.assign({}, props, { wrapperProps: wrapperProps }));
    };
  }, 'withKisaragiHeadingStyleClass');
  addFilter('editor.BlockListBlock', 'kisaragi/heading-style-class', withHeadingStyleClass);

  /* ---------------- ボタンアイコン個別設定（core/button） ----------------
     属性 ksgIconLeft / ksgIconRight（既定 ''=なし）。
     フロント描画は inc/blocks.php の render_block フィルタがSVGを注入する。
     エディタ内プレビューはラッパークラス＋editor.css のマスク表示。 */
  var buttonIcons = data.buttonIcons || [];
  function buttonIconKnown(slug) {
    return !!slug && buttonIcons.some(function (icon) { return icon.value === slug; });
  }
  function buttonIconSvg(icon) {
    return el('svg', {
      className: 'ksg-icon',
      viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
      strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round',
      'aria-hidden': true, focusable: false
    }, el('path', { d: icon.path }));
  }
  function buttonIconLabel(slug) {
    for (var i = 0; i < buttonIcons.length; i++) {
      if (buttonIcons[i].value === slug) { return buttonIcons[i].label; }
    }
    return slug || 'なし';
  }
  /* アイコンピッカー（blocks.js の IconPicker と同じ見た目・挙動。「なし」は ''）。 */
  function KsgButtonIconPicker(props) {
    var state = wp.element.useState('');
    var query = state[0], setQuery = state[1];
    var openState = wp.element.useState(false);
    var open = openState[0], setOpen = openState[1];
    var value = props.value || '';
    var q = query.trim().toLowerCase();
    var filtered = buttonIcons.filter(function (icon) {
      return !q || icon.label.toLowerCase().indexOf(q) !== -1 || icon.value.indexOf(q) !== -1;
    });
    var current = null;
    buttonIcons.forEach(function (icon) { if (icon.value === value) { current = icon; } });
    return el('div', { className: 'ksg-icon-picker' },
      el('p', { className: 'ksg-icon-picker__label' }, props.label),
      el('div', { className: 'ksg-icon-picker__current' },
        current ? el('span', { className: 'ksg-icon-picker__preview' }, buttonIconSvg(current)) : null,
        el('span', { className: 'ksg-icon-picker__name' }, buttonIconLabel(value)),
        el(Button, { variant: 'secondary', onClick: function () { setOpen(!open); } }, open ? '閉じる' : 'アイコンを選ぶ'),
        value ? el(Button, { variant: 'link', isDestructive: true, onClick: function () { props.onChange(''); } }, 'なし') : null
      ),
      open ? el('div', { className: 'ksg-icon-picker__panel' },
        el(TextControl, {
          label: 'アイコンを検索',
          hideLabelFromVision: true,
          placeholder: 'アイコンを検索（例: 電話、home）',
          value: query,
          onChange: setQuery
        }),
        el('div', { className: 'ksg-icon-picker__grid' },
          filtered.map(function (icon) {
            return el('button', {
              key: icon.value,
              type: 'button',
              className: 'ksg-icon-picker__item' + (value === icon.value ? ' is-selected' : ''),
              title: icon.label + '（' + icon.value + '）',
              'aria-label': icon.label,
              onClick: function () { props.onChange(icon.value); setOpen(false); }
            }, buttonIconSvg(icon));
          }),
          filtered.length ? null : el('p', { className: 'ksg-icon-picker__empty' }, '該当するアイコンがありません')
        )
      ) : null
    );
  }
  addFilter('blocks.registerBlockType', 'kisaragi/button-icon-attributes', function (settings, name) {
    if (name !== 'core/button') {
      return settings;
    }
    settings.attributes = Object.assign({}, settings.attributes, {
      ksgIconLeft: { type: 'string', default: '' },
      ksgIconRight: { type: 'string', default: '' }
    });
    return settings;
  });

  var withButtonIcons = createHigherOrderComponent(function (BlockEdit) {
    return function KisaragiButtonIcons(props) {
      if (props.name !== 'core/button' || !props.isSelected) {
        return el(BlockEdit, props);
      }
      var a = props.attributes || {};
      return el(Fragment, null,
        el(BlockEdit, props),
        el(InspectorControls, null,
          el(PanelBody, { title: 'ボタンアイコン（KISARAGI）', initialOpen: false },
            el(KsgButtonIconPicker, {
              label: '左アイコン',
              value: a.ksgIconLeft || '',
              onChange: function (value) { props.setAttributes({ ksgIconLeft: value }); }
            }),
            el(KsgButtonIconPicker, {
              label: '右アイコン',
              value: a.ksgIconRight || '',
              onChange: function (value) { props.setAttributes({ ksgIconRight: value }); }
            })
          )
        )
      );
    };
  }, 'withKisaragiButtonIcons');
  addFilter('editor.BlockEdit', 'kisaragi/button-icon-panel', withButtonIcons);

  /* エディタ内プレビュー: 左右アイコンのクラスをラッパーへ付ける（editor.css が描画） */
  var withButtonIconClass = createHigherOrderComponent(function (BlockListBlock) {
    return function KisaragiButtonIconClass(props) {
      if (props.name !== 'core/button' || !props.attributes) {
        return el(BlockListBlock, props);
      }
      var classes = [];
      if (buttonIconKnown(props.attributes.ksgIconLeft)) {
        classes.push('ksg-btn-icon-left--' + props.attributes.ksgIconLeft);
      }
      if (buttonIconKnown(props.attributes.ksgIconRight)) {
        classes.push('ksg-btn-icon-right--' + props.attributes.ksgIconRight);
      }
      if (!classes.length) {
        return el(BlockListBlock, props);
      }
      var wrapperProps = Object.assign({}, props.wrapperProps);
      wrapperProps.className = ((wrapperProps.className || '') + ' ' + classes.join(' ')).trim();
      return el(BlockListBlock, Object.assign({}, props, { wrapperProps: wrapperProps }));
    };
  }, 'withKisaragiButtonIconClass');
  addFilter('editor.BlockListBlock', 'kisaragi/button-icon-class', withButtonIconClass);

  /* ---------------- マーカー／カスタム書式 ---------------- */
  if (wp.richText && wp.richText.registerFormatType && wp.richText.toggleFormat) {
    var registerFormatType = wp.richText.registerFormatType;
    var toggleFormat = wp.richText.toggleFormat;
    var RichTextToolbarButton = wp.blockEditor.RichTextToolbarButton;

    function makeFormat(name, title, className, icon) {
      registerFormatType(name, {
        title: title,
        tagName: 'span',
        className: className,
        edit: function (props) {
          return el(RichTextToolbarButton, {
            icon: icon || 'editor-textcolor',
            title: title,
            isActive: props.isActive,
            onClick: function () {
              props.onChange(toggleFormat(props.value, { type: name }));
            }
          });
        }
      });
    }

    makeFormat('kisaragi/marker', 'マーカー', 'ksg-marker');
    makeFormat('kisaragi/marker-sub', 'マーカー（サブ）', 'ksg-marker-sub');

    (data.customFormats || []).forEach(function (format, index) {
      if (!format || !format.class) { return; }
      makeFormat('kisaragi/custom-' + index, '書式: ' + (format.label || format.class), format.class);
    });
  }

  /* ---------------- エディタ内リンク遷移防止 ----------------
     ブロック内のボタン・リンクをクリックしてもページ遷移しない。
     ブロック選択やテキスト編集はそのまま行える（伝播は止めない）。 */
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!a) { return; }
    if (a.closest('.editor-styles-wrapper') || document.body.classList.contains('block-editor-iframe__body')) {
      e.preventDefault();
    }
  }, true);
  document.addEventListener('submit', function (e) {
    if (e.target && e.target.closest && e.target.closest('.editor-styles-wrapper')) {
      e.preventDefault();
    }
  }, true);

  /* ブロックインサーターのKISARAGIカテゴリにロゴバッジ用クラスを付ける */
  function markKisaragiInserter() {
    document.querySelectorAll('.block-editor-inserter__panel').forEach(function (panel) {
      var title = panel.querySelector('.block-editor-inserter__panel-title');
      if (title && title.textContent.trim() === 'KISARAGI') {
        panel.classList.add('ksg-inserter-panel');
      }
    });
  }
  if (window.MutationObserver && document.body) {
    new MutationObserver(markKisaragiInserter).observe(document.body, { childList: true, subtree: true });
    markKisaragiInserter();
  }
})(window.wp);
