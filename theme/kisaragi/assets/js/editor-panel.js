/**
 * KISARAGI 記事設定パネル（Gutenbergネイティブ）。
 * サイドバーに固定表示される PluginDocumentSettingPanel。
 * メタは register_post_meta（REST公開）経由で保存する。
 * 項目定義（ラベル・選択肢）は PHP 側 kisaragi_metabox_*_fields() から
 * ローカライズされる（kisaragiPanel）ため、ここでは二重管理しない。
 */
(function (wp) {
  'use strict';
  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var registerPlugin = wp.plugins.registerPlugin;
  var PluginDocumentSettingPanel = wp.editPost.PluginDocumentSettingPanel;
  var SelectControl = wp.components.SelectControl;
  var TextControl = wp.components.TextControl;
  var TextareaControl = wp.components.TextareaControl;
  var CheckboxControl = wp.components.CheckboxControl;
  var useSelect = wp.data.useSelect;
  var useDispatch = wp.data.useDispatch;
  var data = window.kisaragiPanel || {};
  var labels = data.labels || {};

  function ArticleSettingsPanel() {
    var postType = useSelect(function (select) {
      return select('core/editor').getCurrentPostType();
    }, []);
    var meta = useSelect(function (select) {
      return select('core/editor').getEditedPostAttribute('meta') || {};
    }, []);
    var editPost = useDispatch('core/editor').editPost;

    if (!postType || (data.postTypes || []).indexOf(postType) === -1) {
      return null;
    }

    function setMeta(key, value) {
      var next = {};
      next[key] = value;
      editPost({ meta: next });
    }
    function str(key) {
      return typeof meta[key] === 'string' ? meta[key] : '';
    }
    function bool(key) {
      return !!meta[key];
    }

    var children = [];

    (data.selects || []).forEach(function (field) {
      children.push(el(SelectControl, {
        key: field.key,
        label: field.label,
        value: str(field.key),
        options: field.options,
        onChange: function (value) { setMeta(field.key, value); }
      }));
    });

    children.push(el(TextControl, {
      key: '_ksg_youtube_url',
      label: labels.youtubeUrl,
      type: 'url',
      value: str('_ksg_youtube_url'),
      placeholder: 'https://www.youtube.com/watch?v=...',
      help: labels.youtubeHelp,
      onChange: function (value) { setMeta('_ksg_youtube_url', value); }
    }));
    children.push(el(CheckboxControl, {
      key: '_ksg_youtube_pip',
      label: labels.youtubePip,
      checked: bool('_ksg_youtube_pip'),
      onChange: function (value) { setMeta('_ksg_youtube_pip', value); }
    }));
    children.push(el(TextControl, {
      key: '_ksg_pr_text',
      label: labels.prText,
      value: str('_ksg_pr_text'),
      placeholder: data.prTextPlaceholder || '',
      onChange: function (value) { setMeta('_ksg_pr_text', value); }
    }));

    (data.checkboxes || []).forEach(function (field) {
      children.push(el(CheckboxControl, {
        key: field.key,
        label: field.label,
        checked: bool(field.key),
        onChange: function (value) { setMeta(field.key, value); }
      }));
    });

    children.push(el(TextControl, {
      key: '_ksg_redirect_url',
      label: labels.redirectUrl,
      type: 'url',
      value: str('_ksg_redirect_url'),
      placeholder: 'https://',
      help: labels.redirectHelp,
      onChange: function (value) { setMeta('_ksg_redirect_url', value); }
    }));

    children.push(el(CheckboxControl, {
      key: '_ksg_noindex',
      label: labels.noindex,
      help: labels.noindexHelp,
      checked: bool('_ksg_noindex'),
      onChange: function (value) { setMeta('_ksg_noindex', value); }
    }));
    children.push(el(CheckboxControl, {
      key: '_ksg_hide_breadcrumb',
      label: labels.hideBreadcrumb,
      help: labels.hideBreadcrumbHelp,
      checked: bool('_ksg_hide_breadcrumb'),
      onChange: function (value) { setMeta('_ksg_hide_breadcrumb', value); }
    }));
    children.push(el(TextControl, {
      key: '_ksg_canonical_url',
      label: labels.canonicalUrl,
      type: 'url',
      value: str('_ksg_canonical_url'),
      placeholder: 'https://',
      help: labels.canonicalHelp,
      onChange: function (value) { setMeta('_ksg_canonical_url', value); }
    }));

    if (data.canCustomCss) {
      children.push(el(TextareaControl, {
        key: '_ksg_custom_css',
        label: labels.customCss,
        value: str('_ksg_custom_css'),
        rows: 5,
        help: labels.customCssHelp,
        onChange: function (value) { setMeta('_ksg_custom_css', value); }
      }));
    }

    children.push(el('p', {
      key: 'note',
      style: { fontSize: '12px', color: '#757575', margin: '4px 0 0' }
    }, labels.note));

    return el(
      PluginDocumentSettingPanel,
      {
        name: 'kisaragi-article-settings',
        title: labels.title || 'KISARAGI 記事設定',
        className: 'ksg-editor-panel',
        icon: data.logoMark
          ? el('img', {
              src: data.logoMark,
              alt: '',
              style: { width: '18px', height: '18px', display: 'block' }
            })
          : undefined
      },
      el(Fragment, null, children)
    );
  }

  registerPlugin('kisaragi-article-settings', {
    render: ArticleSettingsPanel
  });
})(window.wp);
