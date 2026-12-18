/**
 * KISARAGI editor extensions.
 * 1) 全ブロック共通の「表示設定」（デバイス表示制限＋下余白）
 *    属性を追加するだけなので既存コンテンツの保存HTMLは壊れない。
 *    フロント描画は inc/blocks.php の render_block フィルタが行う。
 * 2) 見出しデザイン個別設定（core/heading のみ。初期値はカスタマイザー H1〜H6）
 * 3) マーカー／カスタム書式（管理画面「KISARAGI設定 > エディター」）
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
  var data = window.kisaragiEditor || { customFormats: [], headingStyles: [] };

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
})(window.wp);
