/**
 * KISARAGI blocks (no build step).
 * 全ブロック動的ブロック（render_callback は inc/blocks.php）。
 * save は InnerBlocks系（section/accordion/tabs/fullwidth等）のみ InnerBlocks.Content、それ以外は null。
 * 属性はコメント内にJSONとして保存されるため、検証エラーは発生しない。
 */
(function (wp) {
  'use strict';
  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var registerBlockType = wp.blocks.registerBlockType;
  var blockEditor = wp.blockEditor;
  var RichText = blockEditor.RichText;
  var InspectorControls = blockEditor.InspectorControls;
  var InnerBlocks = blockEditor.InnerBlocks;
  var MediaUpload = blockEditor.MediaUpload;
  var MediaUploadCheck = blockEditor.MediaUploadCheck;
  var useBlockProps = blockEditor.useBlockProps;
  var components = wp.components;
  var PanelBody = components.PanelBody;
  var SelectControl = components.SelectControl;
  var TextControl = components.TextControl;
  var TextareaControl = components.TextareaControl;
  var ToggleControl = components.ToggleControl;
  var RangeControl = components.RangeControl;
  var Button = components.Button;
  var ServerSideRender = wp.serverSideRender;
  var data = window.kisaragiBlocks || { categories: [], newsCategories: [], parts: [], ads: [], balloons: [], postTypes: [], gradientPresets: [], customColors: [] };

  function rich(props, attr, tag, className, placeholder) {
    return el(RichText, {
      tagName: tag,
      className: className,
      value: props.attributes[attr],
      placeholder: placeholder,
      onChange: function (value) {
        var next = {};
        next[attr] = value;
        props.setAttributes(next);
      }
    });
  }
  function select(props, attr, label, options) {
    return el(SelectControl, {
      label: label,
      value: props.attributes[attr],
      options: options,
      onChange: function (value) {
        var next = {};
        next[attr] = value;
        props.setAttributes(next);
      }
    });
  }
  function text(props, attr, label, placeholder) {
    return el(TextControl, {
      label: label,
      placeholder: placeholder || undefined,
      value: props.attributes[attr],
      onChange: function (value) {
        var next = {};
        next[attr] = value;
        props.setAttributes(next);
      }
    });
  }
  function toggle(props, attr, label) {
    return el(ToggleControl, {
      label: label,
      checked: !!props.attributes[attr],
      onChange: function (value) {
        var next = {};
        next[attr] = value;
        props.setAttributes(next);
      }
    });
  }
  function inspector(children) {
    return el(InspectorControls, null, el(PanelBody, { title: 'KISARAGI設定', initialOpen: true }, children));
  }
  function imagePicker(props, attr, label) {
    return el(MediaUploadCheck, null,
      el(MediaUpload, {
        onSelect: function (media) {
          var next = {};
          next[attr] = media.url;
          props.setAttributes(next);
        },
        allowedTypes: ['image'],
        render: function (obj) {
          return el('div', { style: { marginBottom: '14px' } },
            el('p', { style: { fontWeight: 600, marginBottom: '6px' } }, label),
            props.attributes[attr]
              ? el('img', { src: props.attributes[attr], style: { maxWidth: '100%', marginBottom: '8px', display: 'block' } })
              : null,
            el(Button, { variant: 'secondary', onClick: obj.open }, props.attributes[attr] ? '画像を変更' : '画像を選択'),
            props.attributes[attr]
              ? el(Button, {
                  variant: 'link',
                  isDestructive: true,
                  onClick: function () {
                    var next = {};
                    next[attr] = '';
                    props.setAttributes(next);
                  }
                }, '削除')
              : null
          );
        }
      })
    );
  }

  function videoPicker(props, attr, label) {
    return el(MediaUploadCheck, null,
      el(MediaUpload, {
        onSelect: function (media) {
          var next = {};
          next[attr] = media.url;
          props.setAttributes(next);
        },
        allowedTypes: ['video'],
        render: function (obj) {
          return el('div', { style: { marginBottom: '14px' } },
            el('p', { style: { fontWeight: 600, marginBottom: '6px' } }, label),
            props.attributes[attr]
              ? el('video', { src: props.attributes[attr], muted: true, loop: true, autoPlay: true, playsInline: true, style: { maxWidth: '100%', marginBottom: '8px', display: 'block' } })
              : null,
            el(Button, { variant: 'secondary', onClick: obj.open }, props.attributes[attr] ? '動画を変更' : '動画を選択'),
            props.attributes[attr]
              ? el(Button, {
                  variant: 'link',
                  isDestructive: true,
                  onClick: function () {
                    var next = {};
                    next[attr] = '';
                    props.setAttributes(next);
                  }
                }, '削除')
              : null
          );
        }
      })
    );
  }

  function textarea(props, attr, label, help) {
    return el(TextareaControl, {
      label: label,
      help: help || '',
      rows: 5,
      value: props.attributes[attr],
      onChange: function (value) {
        var next = {};
        next[attr] = value;
        props.setAttributes(next);
      }
    });
  }
  /* 行リスト系ブロック（チェックリスト・料金プランの内容）用：ブロック上で直接、項目の入力・追加・削除を行う */
  function rawLines(value) {
    return String(value || '').split(/\r\n|\r|\n/);
  }
  function writeLines(props, attr, lines) {
    var next = {};
    next[attr] = lines.join('\n');
    props.setAttributes(next);
  }
  function lineRow(props, attr, index, value, markEl) {
    return el('li', { key: index, className: 'ksg-line-row' },
      markEl,
      el('input', {
        className: 'ksg-line-input',
        value: value,
        placeholder: '項目を入力',
        onChange: function (event) {
          var lines = rawLines(props.attributes[attr]);
          lines[index] = event.target.value;
          writeLines(props, attr, lines);
        }
      }),
      el('button', {
        type: 'button',
        className: 'ksg-line-remove',
        'aria-label': '項目を削除',
        title: '項目を削除',
        onClick: function () {
          var lines = rawLines(props.attributes[attr]);
          lines.splice(index, 1);
          writeLines(props, attr, lines);
        }
      }, '×')
    );
  }
  function lineAddButton(props, attr) {
    return el('button', {
      type: 'button',
      className: 'ksg-line-add',
      onClick: function () {
        var lines = rawLines(props.attributes[attr]);
        lines.push('');
        writeLines(props, attr, lines);
      }
    }, '＋ 項目を追加');
  }
  function columnsSelect(props, label, values) {
    return el(SelectControl, {
      label: label,
      value: props.attributes.columns,
      options: values.map(function (value) { return { label: value + 'カラム', value: value }; }),
      onChange: function (value) { props.setAttributes({ columns: parseInt(value, 10) || values[0] }); }
    });
  }
  /* 線画アイコン（inc/blocks.php の kisaragi_icon_paths と一致させる） */
  var ICON_PATHS = {
    check: 'M4 12.5l5 5L20 6.5',
    bolt: 'M13 2 4.5 13.5H11L9.5 22 19 10h-6.5z',
    chart: 'M4 20h16 M7 20v-6 M12 20V5 M17 20v-9',
    shield: 'M12 3l7 2.8V11c0 4.8-2.9 8.2-7 10-4.1-1.8-7-5.2-7-10V5.8z M9 11.8l2.2 2.2L15.5 9.5',
    pen: 'M4 20l1-4L16.5 4.5a2.12 2.12 0 0 1 3 3L8 19z M14.5 6.5l3 3',
    camera: 'M4 8h3l1.5-2.5h7L17 8h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z M12 16.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z',
    cart: 'M3 4h2.2L8 16h10.5L21 8H6.5 M10 20.2h.01 M17.5 20.2h.01',
    heart: 'M12 20.5S4 15.5 4 9.8A4.6 4.6 0 0 1 12 7a4.6 4.6 0 0 1 8 2.8c0 5.7-8 10.7-8 10.7z',
    star: 'M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z',
    clock: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3.5 2',
    yen: 'M6 4l6 7 6-7 M12 11v9 M8.5 14h7 M8.5 17.5h7',
    users: 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M3.5 20c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5 M16 4.6a3.5 3.5 0 0 1 0 6.8 M17.8 15.3c1.7.7 2.8 2.3 3.2 4.7',
    code: 'M8.5 6 3 12l5.5 6 M15.5 6 21 12l-5.5 6',
    layout: 'M4 4h16v16H4z M4 10h16 M10 10v10',
    search: 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z M16.5 16.5 21 21',
    mail: 'M3 6h18v12H3z M3.5 7l8.5 6 8.5-6',
    food: 'M3.5 19h17 M5 19a7 7 0 0 1 14 0 M12 12V9.5 M9.5 8.5h5',
    calendar: 'M5 5h14v15H5z M5 10h14 M9 3v4 M15 3v4 M8.5 14h.01 M12 14h.01 M15.5 14h.01',
    phone: 'M5 4h4l1.5 4.5L8 10a12 12 0 0 0 6 6l1.5-2.5L20 15v4a2 2 0 0 1-2.2 2A17 17 0 0 1 3 6.2 2 2 0 0 1 5 4z',
    pin: 'M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21z M12 13a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
    sparkle: 'M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z M19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z',
    cross: 'M6 6l12 12 M18 6L6 18',
    home: 'M4 11l8-7 8 7 M6.5 9.5V20h11V9.5 M10 20v-5h4v5',
    menu: 'M4 7h16 M4 12h16 M4 17h16',
    user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M5 20c.8-3.4 3.4-5 7-5s6.2 1.6 7 5',
    bell: 'M6 16v-5a6 6 0 0 1 12 0v5l1.5 3h-15z M10 21a2.2 2.2 0 0 0 4 0',
    settings: 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M12 3v3 M12 18v3 M3 12h3 M18 12h3 M5.6 5.6l2.1 2.1 M16.3 16.3l2.1 2.1 M18.4 5.6l-2.1 2.1 M7.7 16.3l-2.1 2.1',
    share: 'M12 15V4 M7.5 8L12 3.5 16.5 8 M5 13v7h14v-7',
    comment: 'M4 5h16v11H9l-5 4z M8 9h8 M8 12.5h5',
    tag: 'M4 4h7l9 9-7 7-9-9z M8 8h.01',
    folder: 'M3 6h6l2 3h10v9H3z M3 9h18',
    file: 'M7 3h7l4 4v14H7z M14 3v4h4 M10 12h5 M10 16h5',
    image: 'M4 5h16v14H4z M4 16l5-5 3 3 3-3 5 5 M9 9h.01',
    video: 'M4 6h12v12H4z M16 10.5l5-3v9l-5-3',
    music: 'M9 18V6l10-2v11 M9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0z M19 15a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
    gift: 'M4 11h16v9H4z M12 11v9 M3 7h18v4H3z M12 7a3 3 0 1 1 3-3c0 2-3 3-3 3z M12 7a3 3 0 1 0-3-3c0 2 3 3 3 3z',
    percent: 'M19 5L5 19 M7.5 9.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z M16.5 19.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
    truck: 'M3 7h11v9H3z M14 10h4l3 3v3h-7 M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z M17 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
    store: 'M4 10l1-5h14l1 5 M4 10a2.8 2.8 0 0 0 5.3 0 2.8 2.8 0 0 0 5.4 0 2.8 2.8 0 0 0 5.3 0 M5.5 12.5V20h13v-7.5 M10 20v-4.5h4V20',
    briefcase: 'M4 8h16v11H4z M9 8V5h6v3 M4 13h16 M10 13v2h4v-2',
    graduation: 'M12 5L2.5 9.5 12 14l9.5-4.5z M6.5 11.5V16c0 1.7 2.5 3 5.5 3s5.5-1.3 5.5-3v-4.5 M21.5 9.5V15',
    lock: 'M6 11h12v9H6z M9 11V8a3 3 0 0 1 6 0v3 M12 15.5h.01',
    'thumbs-up': 'M3 11h4v10H3z M7 11l4-7c2 0 3.2 1.4 2.8 3.4L13 11h7.2l-1.4 8.2A2 2 0 0 1 16.8 21H7',
    crown: 'M3 8l4.5 4L12 5l4.5 7L21 8l-1.8 10H4.8z',
    trophy: 'M7 4h10v5a5 5 0 0 1-10 0z M7 5H4a3 3 0 0 0 3.5 3 M17 5h3a3 3 0 0 1-3.5 3 M12 14v3 M8.5 20h7 M10 17h4l.7 3H9.3z',
    car: 'M5 15l1.8-5.5A2 2 0 0 1 8.7 8h6.6a2 2 0 0 1 1.9 1.5L19 15 M4 15h16v5h-3 M4 20h3 M7.5 17.8h.01 M16.5 17.8h.01',
    train: 'M6 3h12v13H6z M6 11h12 M9 19l-2 2 M15 19l2 2 M9.5 14h.01 M14.5 14h.01',
    plane: 'M21 3L10 14 M21 3l-7 18-4-7-7-4z',
    hotel: 'M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16 M4 21h16 M10 21v-4h4v4 M9.5 7h.01 M14.5 7h.01 M9.5 11h.01 M14.5 11h.01',
    restaurant: 'M7 3v18 M5 3v5 M9 3v5 M5 8h4 M16 3v18 M16 3c2.5 3 2.5 7 0 9',
    medical: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 8v8 M8 12h8',
    beauty: 'M12 9.5c-2-2-2-5 0-6.5 2 1.5 2 4.5 0 6.5z M14.5 12c2-2 5-2 6.5 0-1.5 2-4.5 2-6.5 0z M12 14.5c2 2 2 5 0 6.5-2-1.5-2-4.5 0-6.5z M9.5 12c-2 2-5 2-6.5 0 1.5-2 4.5-2 6.5 0z M12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
    fitness: 'M7 8v8 M4 10v4 M17 8v8 M20 10v4 M7 12h10',
    pet: 'M12 20c-3 0-5.5-2-5.5-4.5S9 11 12 11s5.5 2 5.5 4.5S15 20 12 20z M5.5 11a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 5.5 11z M9.5 7.5a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 9.5 7.5z M14.5 7.5a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 14.5 7.5z M18.5 11a1.7 1.7 0 1 0 0-3.4A1.7 1.7 0 0 0 18.5 11z',
    baby: 'M12 21a8 8 0 1 0 0-16 8 8 0 0 0 0 16z M10 12h.01 M14 12h.01 M9.5 16a3.5 3.5 0 0 0 5 0 M12 5c.5-1.5 2-2 3.5-1.5',
    senior: 'M10 7a2.2 2.2 0 1 0 0-4.4A2.2 2.2 0 0 0 10 7z M10 9v6l-2.5 6 M10 15l3 3v3 M10 11l4 1.5 M18 10v11 M18 10a2 2 0 0 1 4 0',
    'arrow-right': 'M4 12h15 M14 6l6 6-6 6',
    'arrow-left': 'M20 12H5 M10 6l-6 6 6 6',
    'arrow-up': 'M12 20V5 M6 10l6-6 6 6',
    'arrow-down': 'M12 4v15 M6 14l6 6 6-6',
    plus: 'M12 5v14 M5 12h14',
    minus: 'M5 12h14',
    info: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 11v6 M12 7.5h.01',
    question: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M9.5 9.5A2.6 2.6 0 1 1 12 12.5V14 M12 17.5h.01',
    warning: 'M12 4L2.5 20h19z M12 10v5 M12 17.8h.01',
    download: 'M12 4v11 M7 10l5 5 5-5 M5 20h14',
    upload: 'M12 15V4 M7 9l5-5 5 5 M5 20h14',
    external: 'M14 5h5v5 M19 5l-8 8 M19 14v5H5V5h5',
    box: 'M4 4h16v16H4z',
    step: 'M3 21h4.5v-4.5H12V12h4.5V7.5H21',
    list: 'M9 6h11 M9 12h11 M9 18h11 M4.6 6h.01 M4.6 12h.01 M4.6 18h.01',
    section: 'M4 4h16v16H4z M4 9.3h16 M4 14.6h16',
    tabs: 'M4 20v-8h16v8z M4 12V5h7v7 M13 12V5h7v7',
    expand: 'M9 4H4v5 M15 4h5v5 M20 15v5h-5 M4 15v5h5',
    link: 'M10.5 13.5a4 4 0 0 0 5.7 0l2.8-2.8a4 4 0 1 0-5.7-5.7l-1.4 1.4 M13.5 10.5a4 4 0 0 0-5.7 0L5 13.3a4 4 0 1 0 5.7 5.7l1.4-1.4',
    slides: 'M8.5 8.5H21V21H8.5z M3 15.5V3h12.5',
    columns: 'M4 4h16v16H4z M9.3 4v16 M14.6 4v16',
    grid: 'M4 4h7v7H4z M13 4h7v7h-7z M4 13h7v7H4z M13 13h7v7h-7z',
    rss: 'M5 10.8A9.2 9.2 0 0 1 14.2 20 M5 4a16 16 0 0 1 16 16 M6.6 17.8h.01',
    quote: 'M6.8 6.8C5.2 8.3 4.2 10.2 4.2 13.4c0 2 1.2 3.4 3.1 3.4 1.7 0 3-1.3 3-3.1 0-1.8-1.2-3-2.9-3.1l.7-2.2z M16.8 6.8c-1.6 1.5-2.6 3.4-2.6 6.6 0 2 1.2 3.4 3.1 3.4 1.7 0 3-1.3 3-3.1 0-1.8-1.2-3-2.9-3.1l.7-2.2z'
  };
  var ICON_OPTIONS = [
    { label: 'チェック', value: 'check' },
    { label: '稲妻（高速）', value: 'bolt' },
    { label: 'グラフ', value: 'chart' },
    { label: '盾（安心）', value: 'shield' },
    { label: 'ペン（編集）', value: 'pen' },
    { label: 'カメラ', value: 'camera' },
    { label: 'カート', value: 'cart' },
    { label: 'ハート', value: 'heart' },
    { label: '星', value: 'star' },
    { label: '時計', value: 'clock' },
    { label: '円（料金）', value: 'yen' },
    { label: 'ユーザー（複数）', value: 'users' },
    { label: 'コード', value: 'code' },
    { label: 'レイアウト', value: 'layout' },
    { label: '検索', value: 'search' },
    { label: 'メール', value: 'mail' },
    { label: '飲食', value: 'food' },
    { label: 'カレンダー', value: 'calendar' },
    { label: '電話', value: 'phone' },
    { label: '地図ピン', value: 'pin' },
    { label: 'きらめき', value: 'sparkle' },
    { label: 'バツ', value: 'cross' },
    { label: 'ホーム', value: 'home' },
    { label: 'メニュー', value: 'menu' },
    { label: 'ユーザー', value: 'user' },
    { label: 'ベル（お知らせ）', value: 'bell' },
    { label: '設定', value: 'settings' },
    { label: '共有', value: 'share' },
    { label: 'コメント', value: 'comment' },
    { label: 'タグ', value: 'tag' },
    { label: 'フォルダ', value: 'folder' },
    { label: 'ファイル', value: 'file' },
    { label: '画像', value: 'image' },
    { label: '動画', value: 'video' },
    { label: '音楽', value: 'music' },
    { label: 'ギフト', value: 'gift' },
    { label: 'パーセント', value: 'percent' },
    { label: '配送', value: 'truck' },
    { label: '店舗', value: 'store' },
    { label: '仕事', value: 'briefcase' },
    { label: '学び', value: 'graduation' },
    { label: '施錠', value: 'lock' },
    { label: 'いいね', value: 'thumbs-up' },
    { label: '王冠', value: 'crown' },
    { label: 'トロフィー', value: 'trophy' },
    { label: '車', value: 'car' },
    { label: '電車', value: 'train' },
    { label: '飛行機', value: 'plane' },
    { label: 'ホテル', value: 'hotel' },
    { label: 'レストラン', value: 'restaurant' },
    { label: '医療', value: 'medical' },
    { label: '美容', value: 'beauty' },
    { label: 'フィットネス', value: 'fitness' },
    { label: 'ペット', value: 'pet' },
    { label: 'ベビー', value: 'baby' },
    { label: 'シニア', value: 'senior' },
    { label: '右矢印', value: 'arrow-right' },
    { label: '左矢印', value: 'arrow-left' },
    { label: '上矢印', value: 'arrow-up' },
    { label: '下矢印', value: 'arrow-down' },
    { label: 'プラス', value: 'plus' },
    { label: 'マイナス', value: 'minus' },
    { label: '情報', value: 'info' },
    { label: '質問', value: 'question' },
    { label: '注意', value: 'warning' },
    { label: 'ダウンロード', value: 'download' },
    { label: 'アップロード', value: 'upload' },
    { label: '外部リンク', value: 'external' },
    { label: 'ボックス', value: 'box' },
    { label: 'ステップ', value: 'step' },
    { label: 'リスト', value: 'list' },
    { label: 'セクション', value: 'section' },
    { label: 'タブ', value: 'tabs' },
    { label: '拡大', value: 'expand' },
    { label: 'リンク', value: 'link' },
    { label: 'スライド', value: 'slides' },
    { label: 'カラム', value: 'columns' },
    { label: 'グリッド', value: 'grid' },
    { label: 'RSS', value: 'rss' },
    { label: '引用', value: 'quote' }
  ];
  function iconSvg(name, className, color) {
    return el('svg', {
      className: 'ksg-icon' + (className ? ' ' + className : ''),
      viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
      strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round',
      'aria-hidden': true, focusable: false,
      style: color ? { color: color } : undefined
    }, el('path', { d: ICON_PATHS[name] || ICON_PATHS.check }));
  }
  /* ブロックアイコン：56グリッドの塗り絵柄（#c80100）。見ただけでブロックが分かるKISARAGI専用デザイン */
  var BLOCK_ICON_PATHS = {
    button: '<path fill-rule="evenodd" d="M16,17h24a11,11 0 0 1 0,22h-24a11,11 0 0 1 0,-22zM16,18.9h24a9.1,9.1 0 0 1 0,18.2h-24a9.1,9.1 0 0 1 0,-18.2z"/><rect x="19" y="26.85" width="18" height="2.3" rx="1.1"/>',
    box: '<path fill-rule="evenodd" d="M7,10h42a2,2 0 0 1 2,2v33a2,2 0 0 1 -2,2h-42a2,2 0 0 1 -2,-2v-33a2,2 0 0 1 2,-2zM7.300000000000001,11.9h41.400000000000006a0.4,0.4 0 0 1 0.4,0.4v32.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-41.400000000000006a0.4,0.4 0 0 1 -0.4,-0.4v-32.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><path fill-rule="evenodd" d="M12,15h16a2,2 0 0 1 2,2v3a2,2 0 0 1 -2,2h-16a2,2 0 0 1 -2,-2v-3a2,2 0 0 1 2,-2zM12.3,16.9h15.399999999999999a0.4,0.4 0 0 1 0.4,0.4v2.4000000000000004a0.4,0.4 0 0 1 -0.4,0.4h-15.399999999999999a0.4,0.4 0 0 1 -0.4,-0.4v-2.4000000000000004a0.4,0.4 0 0 1 0.4,-0.4z"/><rect x="13" y="29" width="30" height="2.3" rx="1.1"/><rect x="13" y="35" width="22" height="2.3" rx="1.1"/>',
    cta: '<path fill-rule="evenodd" d="M15,17h26a9,9 0 0 1 9,9v0a9,9 0 0 1 -9,9h-26a9,9 0 0 1 -9,-9v-0a9,9 0 0 1 9,-9zM15.0,18.9h26.000000000000004a7.1,7.1 0 0 1 7.1,7.1v0.0a7.1,7.1 0 0 1 -7.1,7.1h-26.000000000000004a7.1,7.1 0 0 1 -7.1,-7.1v-0.0a7.1,7.1 0 0 1 7.1,-7.1z"/><path d="M21.6,29.9L21.0,30.3L20.3,30.6L19.5,30.8L18.7,30.9L17.9,30.9L17.2,30.7L16.5,30.4L15.8,30.0L15.2,29.5L14.7,28.9L14.3,28.3L13.9,27.5L13.8,26.8L13.7,26.0L13.8,25.2L13.9,24.5L14.3,23.7L14.7,23.1L15.2,22.5L15.8,22.0L16.5,21.6L17.2,21.3L17.9,21.1L18.7,21.1L19.5,21.2L20.3,21.4L21.0,21.7L21.6,22.1L20.3,23.9L19.9,23.6L19.5,23.5L19.1,23.3L18.7,23.3L18.2,23.3L17.8,23.4L17.4,23.6L17.0,23.8L16.7,24.1L16.4,24.4L16.2,24.8L16.0,25.2L15.9,25.6L15.9,26.0L15.9,26.4L16.0,26.8L16.2,27.2L16.4,27.6L16.7,27.9L17.0,28.2L17.4,28.4L17.8,28.6L18.2,28.7L18.7,28.7L19.1,28.7L19.5,28.5L19.9,28.4L20.3,28.1z"/><path d="M23.2,21.2h9v2.3h-3.3v7.2h-2.4v-7.2H23.2z"/><path fill-rule="evenodd" d="M33.4,30.7L38.0,21.2L42.599999999999994,30.7h-2.6l-1.1,-2.4h-1.8l-1.1,2.4zM38.0,24.4l1.1,2.8h-2.2z"/><polygon points="43,32 43,48.5 47.6,43.9 50.4,51 53.3,49.6 50.5,42.4 55.5,42.4"/>',
    star: '<polygon points="28.0,10.5 31.5,20.1 41.8,20.5 33.7,26.9 36.5,36.7 28.0,31.0 19.5,36.7 22.3,26.9 14.2,20.5 24.5,20.1"/><polygon points="11.5,22.0 13.5,27.2 19.1,27.5 14.7,31.1 16.2,36.5 11.5,33.4 6.8,36.5 8.3,31.1 3.9,27.5 9.5,27.2"/><polygon points="44.5,22.0 46.5,27.2 52.1,27.5 47.7,31.1 49.2,36.5 44.5,33.4 39.8,36.5 41.3,31.1 36.9,27.5 42.5,27.2"/>',
    step: '<rect x="13.05" y="17.5" width="1.9" height="4" rx="0"/><rect x="13.05" y="34.5" width="1.9" height="4" rx="0"/><path fill-rule="evenodd" d="M7.5,11a6.5,6.5 0 1 0 13.0,0a6.5,6.5 0 1 0 -13.0,0M9.4,11a4.6,4.6 0 1 0 9.2,0a4.6,4.6 0 1 0 -9.2,0"/><path fill-rule="evenodd" d="M7.5,28a6.5,6.5 0 1 0 13.0,0a6.5,6.5 0 1 0 -13.0,0M9.4,28a4.6,4.6 0 1 0 9.2,0a4.6,4.6 0 1 0 -9.2,0"/><path fill-rule="evenodd" d="M7.5,45a6.5,6.5 0 1 0 13.0,0a6.5,6.5 0 1 0 -13.0,0M9.4,45a4.6,4.6 0 1 0 9.2,0a4.6,4.6 0 1 0 -9.2,0"/><rect x="26" y="9.8" width="24" height="2.3" rx="1.1"/><rect x="26" y="26.8" width="24" height="2.3" rx="1.1"/><rect x="26" y="43.8" width="18" height="2.3" rx="1.1"/>',
    comment: '<path fill-rule="evenodd" d="M16,8h24a9,9 0 0 1 9,9v13a9,9 0 0 1 -9,9h-24a9,9 0 0 1 -9,-9v-13a9,9 0 0 1 9,-9zM15,19.5h26v2.6H15zM15,26h18v2.6H15z"/><polygon points="12,35 6,50 23,38.5"/>',
    image: '<path fill-rule="evenodd" d="M7,15h42a3,3 0 0 1 3,3v20a3,3 0 0 1 -3,3h-42a3,3 0 0 1 -3,-3v-20a3,3 0 0 1 3,-3zM7.0,16.9h42.0a1.1,1.1 0 0 1 1.1,1.1v20.0a1.1,1.1 0 0 1 -1.1,1.1h-42.0a1.1,1.1 0 0 1 -1.1,-1.1v-20.0a1.1,1.1 0 0 1 1.1,-1.1z"/><path d="M17.2,22h9.5v2.4h-6.4v3.2h5.2v2.4h-5.2v4h-3.1z"/><polygon points="29.4,22 32.1,22 34.6,30.6 37.1,22 39.8,22 35.9,34 33.3,34"/>',
    section: '<rect x="8" y="11.5" width="40" height="2.3" rx="1.1"/><rect x="8" y="42.2" width="40" height="2.3" rx="1.1"/><path fill-rule="evenodd" d="M8,17h40a2,2 0 0 1 2,2v18a2,2 0 0 1 -2,2h-40a2,2 0 0 1 -2,-2v-18a2,2 0 0 1 2,-2zM11,22.65h15v2.3H11zM11,28.5h24v2.3H11zM11,33.5h18v2.3H11z"/>',
    user: '<path fill-rule="evenodd" d="M11,5h34a3,3 0 0 1 3,3v40a3,3 0 0 1 -3,3h-34a3,3 0 0 1 -3,-3v-40a3,3 0 0 1 3,-3zM11.0,6.9h34.0a1.1,1.1 0 0 1 1.1,1.1v40.0a1.1,1.1 0 0 1 -1.1,1.1h-34.0a1.1,1.1 0 0 1 -1.1,-1.1v-40.0a1.1,1.1 0 0 1 1.1,-1.1z"/><circle cx="28" cy="20" r="6.5"/><path d="M16.5,36.5c1.2,-6.3 5.7,-10 11.5,-10s10.3,3.7 11.5,10z"/><rect x="19" y="42.5" width="18" height="2.3" rx="1.1"/>',
    list: '<path fill-rule="evenodd" d="M11,5h34a2,2 0 0 1 2,2v42a2,2 0 0 1 -2,2h-34a2,2 0 0 1 -2,-2v-42a2,2 0 0 1 2,-2zM11.3,6.9h33.400000000000006a0.4,0.4 0 0 1 0.4,0.4v41.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-33.400000000000006a0.4,0.4 0 0 1 -0.4,-0.4v-41.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><path fill-rule="evenodd" d="M11,5h34a2,2 0 0 1 2,2v16a2,2 0 0 1 -2,2h-34a2,2 0 0 1 -2,-2v-16a2,2 0 0 1 2,-2zM13,20.5l6,-7.5 4.5,4.8 3,-3.2 6.5,6zM33.5,9.5a2.6,2.6 0 1 1 0,5.2a2.6,2.6 0 1 1 0,-5.2"/><rect x="14" y="31.15" width="22" height="2.3" rx="1.15"/><rect x="14" y="38" width="28" height="2.3" rx="1.1"/><rect x="14" y="43.5" width="19" height="2.3" rx="1.1"/>',
    file: '<polygon points="13,20 40,10.5 40,41.5 13,32"/><rect x="5.5" y="22.5" width="7" height="10" rx="2"/><rect x="15.5" y="30.5" width="5.5" height="11" rx="2"/><path d="M45.9,18.6L46.4,19.1L46.8,19.6L47.2,20.2L47.6,20.8L47.9,21.4L48.2,22.0L48.4,22.6L48.6,23.3L48.8,24.0L48.9,24.6L49.0,25.3L49.0,26.0L49.0,26.7L48.9,27.4L48.8,28.0L48.6,28.7L48.4,29.4L48.2,30.0L47.9,30.6L47.6,31.2L47.2,31.8L46.8,32.4L46.4,32.9L45.9,33.4L44.4,31.9L44.7,31.5L45.1,31.1L45.4,30.6L45.7,30.1L45.9,29.7L46.2,29.2L46.4,28.7L46.5,28.1L46.6,27.6L46.7,27.1L46.8,26.5L46.8,26.0L46.8,25.5L46.7,24.9L46.6,24.4L46.5,23.9L46.4,23.3L46.2,22.8L45.9,22.3L45.7,21.9L45.4,21.4L45.1,20.9L44.7,20.5L44.4,20.1z"/><path d="M50.2,14.3L50.9,15.1L51.6,16.0L52.2,16.8L52.8,17.8L53.3,18.7L53.7,19.7L54.1,20.7L54.4,21.7L54.7,22.8L54.9,23.8L55.0,24.9L55.0,26.0L55.0,27.1L54.9,28.2L54.7,29.2L54.4,30.3L54.1,31.3L53.7,32.3L53.3,33.3L52.8,34.2L52.2,35.2L51.6,36.0L50.9,36.9L50.2,37.7L48.6,36.1L49.3,35.4L49.8,34.7L50.4,33.9L50.9,33.1L51.3,32.3L51.7,31.5L52.0,30.6L52.3,29.7L52.5,28.8L52.7,27.9L52.8,26.9L52.8,26.0L52.8,25.1L52.7,24.1L52.5,23.2L52.3,22.3L52.0,21.4L51.7,20.5L51.3,19.7L50.9,18.9L50.4,18.1L49.8,17.3L49.3,16.6L48.6,15.9z"/>',
    folder: '<path d="M8,11L27,11L27,17.1A3.4,3.4 0 0 1 27,23.9L27,30L20.9,30A3.4,3.4 0 0 0 14.1,30L8,30z"/><path d="M29,11L48,11L48,30L41.9,30A3.4,3.4 0 0 0 35.1,30L29,30L29,23.9A3.4,3.4 0 0 0 29,17.1z"/><path d="M8,32L14.1,32A3.4,3.4 0 0 1 20.9,32L27,32L27,38.1A3.4,3.4 0 0 0 27,44.9L27,51L8,51z"/><path d="M29,32L35.1,32A3.4,3.4 0 0 1 41.9,32L48,32L48,51L29,51L29,44.9A3.4,3.4 0 0 1 29,38.1z"/>',
    tag: '<path fill-rule="evenodd" d="M8,15h40a4,4 0 0 1 4,4v18a4,4 0 0 1 -4,4h-40a4,4 0 0 1 -4,-4v-18a4,4 0 0 1 4,-4zM8.0,16.9h40.0a2.1,2.1 0 0 1 2.1,2.1v18.0a2.1,2.1 0 0 1 -2.1,2.1h-40.0a2.1,2.1 0 0 1 -2.1,-2.1v-18.0a2.1,2.1 0 0 1 2.1,-2.1z"/><g transform="translate(-0.9,0.5)"><path fill-rule="evenodd" d="M15,35L21.5,20L28,35h-3.2l-1.4,-3.5h-3.8L18.2,35zM21.5,25.4l-0.9,3.2h1.8z"/><path d="M39.6,20h3.2v15h-3.2z"/><path fill-rule="evenodd" d="M30.6,29.8a5.2,5.2 0 1 0 10.4,0a5.2,5.2 0 1 0 -10.4,0zM33.4,29.8a2.4,2.4 0 1 0 4.8,0a2.4,2.4 0 1 0 -4.8,0z"/></g>',
    menu: '<path fill-rule="evenodd" d="M7,28a21,21 0 1 0 42,0a21,21 0 1 0 -42,0M8.9,28a19.1,19.1 0 1 0 38.2,0a19.1,19.1 0 1 0 -38.2,0"/><rect x="17" y="20.15" width="22" height="2.3" rx="1.15"/><rect x="17" y="26.85" width="22" height="2.3" rx="1.15"/><rect x="17" y="33.55" width="22" height="2.3" rx="1.15"/>',
    'accordion-item': '<path fill-rule="evenodd" d="M8,8h40a2,2 0 0 1 2,2v13a2,2 0 0 1 -2,2h-40a2,2 0 0 1 -2,-2v-13a2,2 0 0 1 2,-2zM8.3,9.9h39.400000000000006a0.4,0.4 0 0 1 0.4,0.4v12.399999999999999a0.4,0.4 0 0 1 -0.4,0.4h-39.400000000000006a0.4,0.4 0 0 1 -0.4,-0.4v-12.399999999999999a0.4,0.4 0 0 1 0.4,-0.4z"/><rect x="11" y="15.3" width="16" height="2.3" rx="1.1"/><polygon points="36,13.5 43,13.5 39.5,19.5"/><path fill-rule="evenodd" d="M8,31h40a2,2 0 0 1 2,2v13a2,2 0 0 1 -2,2h-40a2,2 0 0 1 -2,-2v-13a2,2 0 0 1 2,-2zM8.3,32.9h39.400000000000006a0.4,0.4 0 0 1 0.4,0.4v12.399999999999999a0.4,0.4 0 0 1 -0.4,0.4h-39.400000000000006a0.4,0.4 0 0 1 -0.4,-0.4v-12.399999999999999a0.4,0.4 0 0 1 0.4,-0.4z"/><rect x="11" y="38.3" width="16" height="2.3" rx="1.1"/><polygon points="36,36.5 39.5,42.5 43,36.5"/>',
    tabs: '<rect x="6" y="9" width="13" height="8" rx="4"/><rect x="21.5" y="9" width="13" height="8" rx="4"/><rect x="37" y="9" width="13" height="8" rx="4"/><path fill-rule="evenodd" d="M8,21h40a2,2 0 0 1 2,2v22a2,2 0 0 1 -2,2h-40a2,2 0 0 1 -2,-2v-22a2,2 0 0 1 2,-2zM8.3,22.9h39.400000000000006a0.4,0.4 0 0 1 0.4,0.4v21.4a0.4,0.4 0 0 1 -0.4,0.4h-39.400000000000006a0.4,0.4 0 0 1 -0.4,-0.4v-21.4a0.4,0.4 0 0 1 0.4,-0.4z"/><rect x="11" y="29" width="24" height="2.3" rx="1.1"/><rect x="11" y="36" width="17" height="2.3" rx="1.1"/>',
    'tab-item': '<rect x="8" y="10" width="18" height="9" rx="4.5"/><path fill-rule="evenodd" d="M8,23h40a2,2 0 0 1 2,2v20a2,2 0 0 1 -2,2h-40a2,2 0 0 1 -2,-2v-20a2,2 0 0 1 2,-2zM8.3,24.9h39.400000000000006a0.4,0.4 0 0 1 0.4,0.4v19.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-39.400000000000006a0.4,0.4 0 0 1 -0.4,-0.4v-19.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><rect x="11" y="31" width="24" height="2.3" rx="1.1"/><rect x="11" y="38" width="17" height="2.3" rx="1.1"/>',
    expand: '<rect x="10" y="11" width="36" height="2.3" rx="1.1"/><rect x="10" y="18.5" width="36" height="2.3" rx="1.1"/><rect x="10" y="26" width="26" height="2.3" rx="1.1"/><polygon points="21,38 35,38 28,45"/>',
    'banner-link': '<rect x="5" y="9" width="25" height="1.9" rx="0"/><rect x="49.1" y="28" width="1.9" height="19" rx="0"/><rect x="5" y="9" width="1.9" height="38" rx="0"/><rect x="5" y="45.1" width="46" height="1.9" rx="0"/><circle cx="16" cy="20" r="3.2"/><polygon points="8,43 20,29 28.5,37.5 32.5,33.5 41,43"/><polygon points="31.9,22.9 39.3,15.4 36.5,12.7 47.6,10.4 45.3,21.5 42.6,18.7 35.1,26.1"/>',
    slides: '<path fill-rule="evenodd" d="M12,10h32a2,2 0 0 1 2,2v24a2,2 0 0 1 -2,2h-32a2,2 0 0 1 -2,-2v-24a2,2 0 0 1 2,-2zM12.3,11.9h31.400000000000002a0.4,0.4 0 0 1 0.4,0.4v23.4a0.4,0.4 0 0 1 -0.4,0.4h-31.400000000000002a0.4,0.4 0 0 1 -0.4,-0.4v-23.4a0.4,0.4 0 0 1 0.4,-0.4z"/><circle cx="20" cy="19" r="2.6"/><polygon points="13.5,34 21,24.5 26,29.5 29,26.5 34,34"/><polygon points="2,24 8,18.5 8,29.5"/><polygon points="54,24 48,18.5 48,29.5"/><circle cx="21" cy="45" r="2.6"/><circle cx="28" cy="45" r="2.6"/><circle cx="35" cy="45" r="2.6"/>',
    'ab-test': '<rect x="5" y="10" width="21" height="36" rx="3"/><g transform="translate(7.72,37.50) scale(0.02429,-0.02429)"><path fill="#ffffff" d="M-4 0H146L198 190H437L489 0H645L408 741H233ZM230 305 252 386C274 463 295 547 315 628H319C341 549 361 463 384 386L406 305Z"/></g><path fill-rule="evenodd" d="M33,10h15a3,3 0 0 1 3,3v30a3,3 0 0 1 -3,3h-15a3,3 0 0 1 -3,-3v-30a3,3 0 0 1 3,-3zM33.0,11.9h15.0a1.1,1.1 0 0 1 1.1,1.1v30.000000000000004a1.1,1.1 0 0 1 -1.1,1.1h-15.0a1.1,1.1 0 0 1 -1.1,-1.1v-30.000000000000004a1.1,1.1 0 0 1 1.1,-1.1z"/><g transform="translate(32.23,37.50) scale(0.02429,-0.02429)"><path d="M91 0H355C518 0 641 69 641 218C641 317 583 374 503 393V397C566 420 604 489 604 558C604 696 488 741 336 741H91ZM239 439V627H327C416 627 460 601 460 536C460 477 420 439 326 439ZM239 114V330H342C444 330 497 299 497 227C497 150 442 114 342 114Z"/></g>',
    'ab-item': '<rect x="11" y="8" width="34" height="40" rx="3"/><g transform="translate(19.30,38.50) scale(0.02714,-0.02714)"><path fill="#ffffff" d="M-4 0H146L198 190H437L489 0H645L408 741H233ZM230 305 252 386C274 463 295 547 315 628H319C341 549 361 463 384 386L406 305Z"/></g>',
    columns: '<path fill-rule="evenodd" d="M7,10h9.5a2,2 0 0 1 2,2v32a2,2 0 0 1 -2,2h-9.5a2,2 0 0 1 -2,-2v-32a2,2 0 0 1 2,-2zM7.300000000000001,11.9h8.899999999999999a0.4,0.4 0 0 1 0.4,0.4v31.400000000000002a0.4,0.4 0 0 1 -0.4,0.4h-8.899999999999999a0.4,0.4 0 0 1 -0.4,-0.4v-31.400000000000002a0.4,0.4 0 0 1 0.4,-0.4z"/><path fill-rule="evenodd" d="M23.2,10h9.5a2,2 0 0 1 2,2v32a2,2 0 0 1 -2,2h-9.5a2,2 0 0 1 -2,-2v-32a2,2 0 0 1 2,-2zM23.499999999999996,11.9h8.899999999999999a0.4,0.4 0 0 1 0.4,0.4v31.400000000000002a0.4,0.4 0 0 1 -0.4,0.4h-8.899999999999999a0.4,0.4 0 0 1 -0.4,-0.4v-31.400000000000002a0.4,0.4 0 0 1 0.4,-0.4z"/><path fill-rule="evenodd" d="M39.4,10h9.5a2,2 0 0 1 2,2v32a2,2 0 0 1 -2,2h-9.5a2,2 0 0 1 -2,-2v-32a2,2 0 0 1 2,-2zM39.699999999999996,11.9h8.899999999999999a0.4,0.4 0 0 1 0.4,0.4v31.400000000000002a0.4,0.4 0 0 1 -0.4,0.4h-8.899999999999999a0.4,0.4 0 0 1 -0.4,-0.4v-31.400000000000002a0.4,0.4 0 0 1 0.4,-0.4z"/>',
    'rich-column': '<path fill-rule="evenodd" d="M7,8h9a2,2 0 0 1 2,2v34a2,2 0 0 1 -2,2h-9a2,2 0 0 1 -2,-2v-34a2,2 0 0 1 2,-2zM7.300000000000001,9.9h8.399999999999999a0.4,0.4 0 0 1 0.4,0.4v33.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-8.399999999999999a0.4,0.4 0 0 1 -0.4,-0.4v-33.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><path fill-rule="evenodd" d="M23.5,8h9a2,2 0 0 1 2,2v34a2,2 0 0 1 -2,2h-9a2,2 0 0 1 -2,-2v-34a2,2 0 0 1 2,-2zM23.799999999999997,9.9h8.399999999999999a0.4,0.4 0 0 1 0.4,0.4v33.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-8.399999999999999a0.4,0.4 0 0 1 -0.4,-0.4v-33.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><path fill-rule="evenodd" d="M40,8h9a2,2 0 0 1 2,2v34a2,2 0 0 1 -2,2h-9a2,2 0 0 1 -2,-2v-34a2,2 0 0 1 2,-2zM40.3,9.9h8.399999999999999a0.4,0.4 0 0 1 0.4,0.4v33.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-8.399999999999999a0.4,0.4 0 0 1 -0.4,-0.4v-33.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><rect x="24.8" y="14.25" width="6.4" height="2.3" rx="1.15"/><rect x="24.8" y="21.25" width="6.4" height="2.3" rx="1.15"/><rect x="24.8" y="28.25" width="6.4" height="2.3" rx="1.15"/><rect x="24.8" y="35.25" width="6.4" height="2.3" rx="1.15"/>',
    rss: '<path fill-rule="evenodd" d="M10,6h36a4,4 0 0 1 4,4v36a4,4 0 0 1 -4,4h-36a4,4 0 0 1 -4,-4v-36a4,4 0 0 1 4,-4zM10.0,7.9h36.0a2.1,2.1 0 0 1 2.1,2.1v36.0a2.1,2.1 0 0 1 -2.1,2.1h-36.0a2.1,2.1 0 0 1 -2.1,-2.1v-36.0a2.1,2.1 0 0 1 2.1,-2.1z"/><circle cx="17" cy="39" r="2.8"/><path d="M17.3,29.2L18.0,29.2L18.6,29.3L19.2,29.5L19.9,29.6L20.5,29.8L21.1,30.1L21.6,30.4L22.2,30.7L22.7,31.0L23.2,31.4L23.7,31.9L24.2,32.3L24.6,32.8L25.0,33.3L25.3,33.8L25.7,34.4L25.9,35.0L26.2,35.6L26.4,36.2L26.5,36.8L26.7,37.4L26.8,38.1L26.8,38.7L26.8,39.3L24.5,39.3L24.5,38.8L24.5,38.3L24.4,37.8L24.3,37.3L24.2,36.8L24.0,36.4L23.8,35.9L23.6,35.5L23.4,35.1L23.1,34.6L22.8,34.3L22.5,33.9L22.1,33.5L21.8,33.2L21.4,32.9L21.0,32.6L20.5,32.4L20.1,32.2L19.7,32.0L19.2,31.8L18.7,31.7L18.2,31.6L17.8,31.5L17.3,31.5z"/><path d="M17.6,23.0L18.6,23.1L19.6,23.2L20.7,23.4L21.7,23.7L22.7,24.0L23.6,24.4L24.6,24.9L25.5,25.4L26.3,26.0L27.2,26.7L28.0,27.3L28.7,28.1L29.4,28.9L30.0,29.7L30.6,30.6L31.1,31.5L31.6,32.4L32.0,33.4L32.3,34.4L32.6,35.4L32.8,36.4L32.9,37.5L33.0,38.5L33.0,39.6L30.7,39.5L30.7,38.6L30.6,37.7L30.5,36.8L30.3,35.9L30.1,35.1L29.8,34.2L29.5,33.4L29.1,32.6L28.6,31.8L28.2,31.0L27.6,30.3L27.0,29.7L26.4,29.0L25.7,28.4L25.0,27.9L24.3,27.4L23.5,26.9L22.7,26.5L21.9,26.2L21.0,25.9L20.1,25.7L19.3,25.5L18.4,25.4L17.5,25.3z"/>',
    lock: '<path fill-rule="evenodd" d="M7,28a21,21 0 1 0 42,0a21,21 0 1 0 -42,0M8.9,28a19.1,19.1 0 1 0 38.2,0a19.1,19.1 0 1 0 -38.2,0"/><g transform="translate(28,28) scale(0.62) translate(-28,-30)"><path d="M19.9,26v-3.1a8.1,8.1 0 0 1 16.2,0v3.1h-3v-3.1a5.1,5.1 0 0 0 -10.2,0v3.1z"/><rect x="14" y="26" width="28" height="22" rx="3"/><circle cx="28" cy="36" r="3.4" fill="#ffffff"/><rect fill="#ffffff" x="26.8" y="36" width="2.4" height="5.5" rx="1.2"/></g>',
    layout: '<rect x="6" y="8" width="20" height="40" rx="2"/><rect x="31" y="13" width="19" height="2.3" rx="1.1"/><rect x="31" y="21" width="19" height="2.3" rx="1.1"/><rect x="31" y="29" width="13" height="2.3" rx="1.1"/>',
    grid: '<path fill-rule="evenodd" d="M9,6h14a3,3 0 0 1 3,3v14a3,3 0 0 1 -3,3h-14a3,3 0 0 1 -3,-3v-14a3,3 0 0 1 3,-3zM9.0,7.9h14.0a1.1,1.1 0 0 1 1.1,1.1v14.0a1.1,1.1 0 0 1 -1.1,1.1h-14.0a1.1,1.1 0 0 1 -1.1,-1.1v-14.0a1.1,1.1 0 0 1 1.1,-1.1z"/><circle cx="16" cy="16" r="2.6"/><path fill-rule="evenodd" d="M33,6h14a3,3 0 0 1 3,3v14a3,3 0 0 1 -3,3h-14a3,3 0 0 1 -3,-3v-14a3,3 0 0 1 3,-3zM33.0,7.9h14.0a1.1,1.1 0 0 1 1.1,1.1v14.0a1.1,1.1 0 0 1 -1.1,1.1h-14.0a1.1,1.1 0 0 1 -1.1,-1.1v-14.0a1.1,1.1 0 0 1 1.1,-1.1z"/><circle cx="40" cy="16" r="2.6"/><path fill-rule="evenodd" d="M9,30h14a3,3 0 0 1 3,3v14a3,3 0 0 1 -3,3h-14a3,3 0 0 1 -3,-3v-14a3,3 0 0 1 3,-3zM9.0,31.9h14.0a1.1,1.1 0 0 1 1.1,1.1v14.0a1.1,1.1 0 0 1 -1.1,1.1h-14.0a1.1,1.1 0 0 1 -1.1,-1.1v-14.0a1.1,1.1 0 0 1 1.1,-1.1z"/><circle cx="16" cy="40" r="2.6"/><path fill-rule="evenodd" d="M33,30h14a3,3 0 0 1 3,3v14a3,3 0 0 1 -3,3h-14a3,3 0 0 1 -3,-3v-14a3,3 0 0 1 3,-3zM33.0,31.9h14.0a1.1,1.1 0 0 1 1.1,1.1v14.0a1.1,1.1 0 0 1 -1.1,1.1h-14.0a1.1,1.1 0 0 1 -1.1,-1.1v-14.0a1.1,1.1 0 0 1 1.1,-1.1z"/><circle cx="40" cy="40" r="2.6"/>',
    'feature-item': '<path fill-rule="evenodd" d="M12,8h32a4,4 0 0 1 4,4v32a4,4 0 0 1 -4,4h-32a4,4 0 0 1 -4,-4v-32a4,4 0 0 1 4,-4zM12.0,9.9h32.0a2.1,2.1 0 0 1 2.1,2.1v32.0a2.1,2.1 0 0 1 -2.1,2.1h-32.0a2.1,2.1 0 0 1 -2.1,-2.1v-32.0a2.1,2.1 0 0 1 2.1,-2.1z"/><polygon points="28.0,16.5 30.8,24.2 38.9,24.4 32.5,29.5 34.8,37.3 28.0,32.7 21.2,37.3 23.5,29.5 17.1,24.4 25.2,24.2"/>',
    check: '<polygon points="5,13.5 8.6,17.1 15.5,10.1 13.2,7.8 8.6,12.4 7.2,11.0"/><polygon points="5,28 8.6,31.6 15.5,24.6 13.2,22.3 8.6,26.9 7.2,25.5"/><polygon points="5,42.5 8.6,46.1 15.5,39.1 13.2,36.8 8.6,41.4 7.2,40.0"/><rect x="20" y="11.05" width="31" height="2.3" rx="1.15"/><rect x="20" y="25.55" width="31" height="2.3" rx="1.15"/><rect x="20" y="40.05" width="31" height="2.3" rx="1.15"/>',
    chart: '<rect x="8.65" y="6" width="1.9" height="39" rx="0"/><rect x="8" y="45.45" width="42" height="1.9" rx="0.95"/><rect x="17" y="30" width="7" height="15" rx="0"/><rect x="28" y="20" width="7" height="25" rx="0"/><rect x="39" y="12" width="7" height="33" rx="0"/>',
    'stat-item': '<rect x="10" y="34" width="8" height="14" rx="0"/><rect x="24" y="14" width="8" height="34" rx="0"/><rect x="38" y="34" width="8" height="14" rx="0"/><circle cx="28" cy="7.5" r="3"/><rect x="6" y="48.5" width="44" height="2.3" rx="1.15"/>',
    yen: '<g transform="translate(15.36,42.00) scale(0.04286,-0.04286)"><path d="M222 0H367V170H545V243H367V308H545V381H400L573 721H425L359 559C339 510 319 460 299 408H295C273 459 254 509 235 559L169 721H17L188 381H45V308H222V243H45V170H222Z"/></g>',
    'pricing-item': '<path fill-rule="evenodd" d="M12,6h32a2,2 0 0 1 2,2v40a2,2 0 0 1 -2,2h-32a2,2 0 0 1 -2,-2v-40a2,2 0 0 1 2,-2zM12.3,7.9h31.400000000000002a0.4,0.4 0 0 1 0.4,0.4v39.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-31.400000000000002a0.4,0.4 0 0 1 -0.4,-0.4v-39.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><g transform="translate(21.68,28.50) scale(0.02143,-0.02143)"><path d="M222 0H367V170H545V243H367V308H545V381H400L573 721H425L359 559C339 510 319 460 299 408H295C273 459 254 509 235 559L169 721H17L188 381H45V308H222V243H45V170H222Z"/></g><rect x="16" y="34.5" width="24" height="2.3" rx="1.1"/><rect x="16" y="42" width="19" height="2.3" rx="1.1"/>',
    quote: '<circle cx="17" cy="16" r="6"/><path d="M6.5,36a10.5,9 0 0 1 21,0z"/><polygon points="36.0,8.4 37.2,11.4 40.4,11.6 37.9,13.6 38.7,16.7 36.0,15.0 33.3,16.7 34.1,13.6 31.6,11.6 34.8,11.4"/><polygon points="45.0,8.4 46.2,11.4 49.4,11.6 46.9,13.6 47.7,16.7 45.0,15.0 42.3,16.7 43.1,13.6 40.6,11.6 43.8,11.4"/><polygon points="36.0,19.4 37.2,22.4 40.4,22.6 37.9,24.6 38.7,27.7 36.0,26.0 33.3,27.7 34.1,24.6 31.6,22.6 34.8,22.4"/><polygon points="45.0,19.4 46.2,22.4 49.4,22.6 46.9,24.6 47.7,27.7 45.0,26.0 42.3,27.7 43.1,24.6 40.6,22.6 43.8,22.4"/>',
    clock: '<rect x="12.05" y="6" width="1.9" height="44" rx="0.95"/><circle cx="13" cy="13" r="5"/><circle cx="13" cy="28" r="5"/><circle cx="13" cy="43" r="5"/><rect x="22" y="11.8" width="26" height="2.3" rx="1.1"/><rect x="22" y="26.8" width="26" height="2.3" rx="1.1"/><rect x="22" y="41.8" width="19" height="2.3" rx="1.1"/>',
    'timeline-item': '<circle cx="13" cy="28" r="6"/><rect x="12.05" y="5" width="1.9" height="15" rx="0.95"/><rect x="12.05" y="36" width="1.9" height="15" rx="0.95"/><rect x="24" y="21" width="24" height="3.4" rx="1.7"/><rect x="24" y="29" width="19" height="2.3" rx="1.15"/>',
    'card-link': '<path fill-rule="evenodd" d="M16,5h24a2,2 0 0 1 2,2v42a2,2 0 0 1 -2,2h-24a2,2 0 0 1 -2,-2v-42a2,2 0 0 1 2,-2zM16.3,6.9h23.4a0.4,0.4 0 0 1 0.4,0.4v41.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-23.4a0.4,0.4 0 0 1 -0.4,-0.4v-41.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><path fill-rule="evenodd" d="M16,5h24a2,2 0 0 1 2,2v19a2,2 0 0 1 -2,2h-24a2,2 0 0 1 -2,-2v-19a2,2 0 0 1 2,-2zM14,26h28a0,0 0 0 1 0,0v2a0,0 0 0 1 -0,0h-28a0,0 0 0 1 -0,-0v-2a0,0 0 0 1 0,-0zM18,24.5l6,-8 4.5,4.4 3,-2.8 5.5,6.4zM36,9.8a2.3,2.3 0 1 1 0,4.6a2.3,2.3 0 1 1 0,-4.6z"/><rect x="19" y="34" width="18" height="2.3" rx="1.1"/><rect x="19" y="41" width="13" height="2.3" rx="1.1"/>',
    'menu-list': '<path fill-rule="evenodd" d="M14,8h28a2,2 0 0 1 2,2v38a2,2 0 0 1 -2,2h-28a2,2 0 0 1 -2,-2v-38a2,2 0 0 1 2,-2zM14.3,9.9h27.4a0.4,0.4 0 0 1 0.4,0.4v37.400000000000006a0.4,0.4 0 0 1 -0.4,0.4h-27.4a0.4,0.4 0 0 1 -0.4,-0.4v-37.400000000000006a0.4,0.4 0 0 1 0.4,-0.4z"/><rect x="21" y="4" width="14" height="8" rx="3"/><circle cx="18" cy="20.2" r="2.2"/><rect x="24" y="19" width="15" height="2.3" rx="1.1"/><circle cx="18" cy="31.2" r="2.2"/><rect x="24" y="30" width="15" height="2.3" rx="1.1"/><circle cx="18" cy="42.2" r="2.2"/><rect x="24" y="41" width="15" height="2.3" rx="1.1"/>',
    'menu-item': '<path fill-rule="evenodd" d="M8,14h40a2,2 0 0 1 2,2v24a2,2 0 0 1 -2,2h-40a2,2 0 0 1 -2,-2v-24a2,2 0 0 1 2,-2zM8.3,15.9h39.400000000000006a0.4,0.4 0 0 1 0.4,0.4v23.4a0.4,0.4 0 0 1 -0.4,0.4h-39.400000000000006a0.4,0.4 0 0 1 -0.4,-0.4v-23.4a0.4,0.4 0 0 1 0.4,-0.4z"/><circle cx="14" cy="28" r="2.4"/><rect x="21" y="26.8" width="16" height="2.3" rx="1.1"/><rect x="41" y="26.8" width="5" height="2.3" rx="1.1"/>',
    sparkle: '<path  d="M28,6.5A21.5,21.5 0 1 0 49.5,28A17,17 0 0 1 28,6.5z"/>'
  };
  function blockIcon(name) {
    var markup = BLOCK_ICON_PATHS[name] || BLOCK_ICON_PATHS.star;
    return el('svg', {
      className: 'ksg-block-icon__glyph',
      viewBox: '0 0 56 56', width: 24, height: 24,
      fill: '#c80100',
      'aria-hidden': true, focusable: false,
      dangerouslySetInnerHTML: { __html: markup }
    });
  }
  function iconLabel(name) {
    for (var i = 0; i < ICON_OPTIONS.length; i++) {
      if (ICON_OPTIONS[i].value === name) { return ICON_OPTIONS[i].label; }
    }
    return name || 'なし';
  }
  /* アイコンピッカー（検索付きグリッド）。attr はアイコン名属性。 */
  function IconPicker(props) {
    var state = wp.element.useState('');
    var query = state[0], setQuery = state[1];
    var openState = wp.element.useState(false);
    var open = openState[0], setOpen = openState[1];
    var value = props.value || '';
    var q = query.trim().toLowerCase();
    var filtered = ICON_OPTIONS.filter(function (o) {
      return !q || o.label.toLowerCase().indexOf(q) !== -1 || o.value.indexOf(q) !== -1;
    });
    return el('div', { className: 'ksg-icon-picker' },
      el('p', { className: 'ksg-icon-picker__label' }, props.label || 'アイコン'),
      el('div', { className: 'ksg-icon-picker__current' },
        value ? iconSvg(value, 'ksg-icon-picker__preview') : null,
        el('span', { className: 'ksg-icon-picker__name' }, iconLabel(value)),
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
          filtered.map(function (o) {
            return el('button', {
              key: o.value,
              type: 'button',
              className: 'ksg-icon-picker__item' + (value === o.value ? ' is-selected' : ''),
              title: o.label + '（' + o.value + '）',
              'aria-label': o.label,
              onClick: function () { props.onChange(o.value); setOpen(false); }
            }, iconSvg(o.value));
          }),
          filtered.length ? null : el('p', { className: 'ksg-icon-picker__empty' }, '該当するアイコンがありません')
        )
      ) : null
    );
  }
  function iconPickerControl(props, attr, label) {
    return el(IconPicker, {
      label: label || 'アイコン',
      value: props.attributes[attr],
      onChange: function (value) {
        var next = {};
        next[attr] = value;
        props.setAttributes(next);
      }
    });
  }
  /* ボタン左右アイコン（エディタプレビュー）。右未設定=既定の右矢印、''明示=なし。 */
  function btnIconEl(name, side) {
    if (!name || !ICON_PATHS[name]) { return null; }
    return el('span', { className: 'ksg-btn__icon is-' + side, 'aria-hidden': true }, iconSvg(name));
  }
  function btnPreview(props, textAttr, className, placeholder, leftAttr, rightAttr) {
    var a = props.attributes;
    var right = a[rightAttr] === undefined ? 'arrow-right' : a[rightAttr];
    return el('span', { className: className },
      btnIconEl(a[leftAttr], 'left'),
      rich(props, textAttr, 'span', 'ksg-btn__text', placeholder),
      btnIconEl(right, 'right'));
  }
  /* 色指定UI（SWELL式）: 丸スウォッチ→パレット＋カスタム色、背景色には不透明度スライダー。
     保存値は従来どおり文字列。不透明度100はhex、100未満はrgbaで保存し既存値と互換。 */
  function ksgParseColor(value) {
    var v = String(value || '').trim();
    var m = v.match(/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/);
    if (m) {
      var h = m[1];
      if (h.length === 3) { h = h.split('').map(function (c) { return c + c; }).join(''); }
      return { hex: '#' + h.toLowerCase(), alpha: 100 };
    }
    m = v.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/);
    if (m) {
      var toHex = function (n) { return ('0' + Math.min(255, +n).toString(16)).slice(-2); };
      var a = m[4] === undefined ? 100 : Math.round(parseFloat(m[4]) * 100);
      return { hex: '#' + toHex(m[1]) + toHex(m[2]) + toHex(m[3]), alpha: Math.max(0, Math.min(100, a)) };
    }
    return null;
  }
  function ksgComposeColor(hex, alpha) {
    if (alpha >= 100) { return hex; }
    var n = parseInt(hex.slice(1), 16);
    var a = String(Math.round(alpha) / 100);
    return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
  }
  var KSG_COLOR_PALETTE = ['#c80100', '#ea580c', '#f59e0b', '#0a7d42', '#1d4ed8', '#7c3aed',
    '#db2777', '#8a5a2b', '#111111', '#222222', '#6b7280', '#f7f7f7', '#ffffff'];
  (data.customColors || []).forEach(function (c) {
    if (KSG_COLOR_PALETTE.indexOf(c) === -1) { KSG_COLOR_PALETTE.push(c); }
  });
  function ksgGradientCss(slug) {
    var presets = data.gradientPresets || [];
    for (var i = 0; i < presets.length; i++) {
      if (presets[i].slug === slug) { return presets[i].css; }
    }
    return '';
  }
  function gradientOptions() {
    var options = [{ label: 'テーマ標準', value: '' }];
    (data.gradientPresets || []).forEach(function (g) {
      options.push({ label: g.name, value: g.slug });
    });
    return options;
  }
  function KsgColorControl(props) {
    var openState = wp.element.useState(false);
    var open = openState[0];
    var setOpen = openState[1];
    var value = props.value || '';
    var parsed = ksgParseColor(value);
    var alpha = parsed ? parsed.alpha : 100;
    function setColor(hex, nextAlpha) {
      props.onChange(ksgComposeColor(hex, nextAlpha === undefined ? alpha : nextAlpha));
    }
    return el('div', { className: 'ksg-color-control' },
      el('p', { className: 'ksg-icon-picker__label' }, props.label),
      el('div', { className: 'ksg-color-control__row' },
        el('button', {
          type: 'button',
          className: 'ksg-color-control__swatch' + (value ? '' : ' is-empty'),
          style: value ? { background: value } : {},
          'aria-expanded': open,
          'aria-label': props.label + 'を選択',
          onClick: function () { setOpen(!open); }
        }),
        el('span', { className: 'ksg-color-control__hint' }, value ? value : '好きな色を選択できます。'),
        value ? el(Button, {
          variant: 'link', isDestructive: true,
          onClick: function () { props.onChange(''); }
        }, 'クリア') : null
      ),
      open ? el('div', { className: 'ksg-color-control__panel' },
        el('div', { className: 'ksg-color-control__palette' },
          KSG_COLOR_PALETTE.map(function (c) {
            return el('button', {
              key: c, type: 'button',
              className: 'ksg-color-control__palette-item' + (parsed && parsed.hex === c ? ' is-selected' : ''),
              style: { background: c },
              'aria-label': c,
              onClick: function () { setColor(c); }
            });
          })
        ),
        el('div', { className: 'ksg-color-control__custom' },
          el('input', {
            type: 'color',
            value: parsed ? parsed.hex : '#c80100',
            'aria-label': 'カスタム色',
            onChange: function (e) { setColor(e.target.value); }
          }),
          el(TextControl, {
            label: props.label,
            hideLabelFromVision: true,
            placeholder: '#c80100（空欄で既定色）',
            value: value,
            onChange: function (v) { props.onChange(v); }
          })
        )
      ) : null,
      props.withOpacity ? el(RangeControl, {
        label: props.label.replace(/（.*）$/, '') + 'の不透明度',
        value: alpha,
        min: 0, max: 100, step: 1,
        disabled: !parsed,
        onChange: function (nextAlpha) {
          if (parsed) { setColor(parsed.hex, nextAlpha); }
        }
      }) : null
    );
  }
  function boxDecorationControls(props) {
    var a = props.attributes;
    return [
      colorControl(props, 'bgColor', '背景色（空欄で初期値）', true),
      toggle(props, 'borderShow', '枠線を表示'),
      colorControl(props, 'borderColor', '枠線の色（空欄で初期値）', true),
      el(RangeControl, {
        label: 'シャドウのぼかし（px、0でなし）',
        value: a.shadowBlur != null ? a.shadowBlur : 0, min: 0, max: 60,
        onChange: function (value) { props.setAttributes({ shadowBlur: value }); }
      })
    ];
  }
  function boxDecorationStyle(a, defaultBlur) {
    var style = {};
    if (a.bgColor) { style.backgroundColor = a.bgColor; }
    if (a.borderShow === false) { style.border = 'none'; }
    else if (a.borderColor) { style.border = '1px solid ' + a.borderColor; }
    var blur = a.shadowBlur != null ? a.shadowBlur : defaultBlur;
    if (blur === 0) { style.boxShadow = 'none'; }
    else if (blur !== defaultBlur) { style.boxShadow = '0 6px ' + blur + 'px rgba(0,0,0,.06)'; }
    return style;
  }
  function colorControl(props, attr, label, withOpacity) {
    return el(KsgColorControl, {
      label: label,
      value: props.attributes[attr] || '',
      withOpacity: !!withOpacity,
      onChange: function (value) {
        var next = {};
        next[attr] = value;
        props.setAttributes(next);
      }
    });
  }
  /* カスタムSVGプレビュー（画像URLはimg、SVGコードはプレースホルダ表示。実描画はサーバーで安全化） */
  function customIconPreview(custom, icon, color) {
    var v = String(custom || '').trim();
    if (v && v.indexOf('<svg') === -1 && /^https?:\/\//.test(v)) {
      return el('span', { className: 'ksg-icon-wrap is-image' }, el('img', { src: v, alt: '' }));
    }
    if (v) {
      return el('span', { className: 'ksg-icon-wrap is-custom-note' }, 'カスタムSVG');
    }
    return icon ? el('span', { className: 'ksg-icon-wrap' }, iconSvg(icon, '', color)) : null;
  }
  function mediaPlaceholder(label) {
    return el('span', { className: 'ksg-media-placeholder', 'aria-hidden': true },
      iconSvg('layout', 'ksg-media-placeholder__icon'),
      hasText(label) ? el('span', { className: 'ksg-media-placeholder__label' },
        String(label).replace(/<[^>]*>/g, '')) : null
    );
  }
  function mediaFrame(image, frame, label) {
    var media = image
      ? el('img', { src: image, alt: '' })
      : mediaPlaceholder(label);
    if (frame === 'browser') {
      return el('figure', { className: 'ksg-frame ksg-frame--browser' },
        el('span', { className: 'ksg-frame__bar', 'aria-hidden': true },
          el('span', { className: 'ksg-frame__dot is-red' }),
          el('span', { className: 'ksg-frame__dot is-yellow' }),
          el('span', { className: 'ksg-frame__dot is-green' }),
          el('span', { className: 'ksg-frame__url' })
        ),
        el('span', { className: 'ksg-frame__body' }, media)
      );
    }
    return el('figure', { className: 'ksg-frame ksg-frame--' + (frame === 'none' || frame === 'transparent' ? frame : 'shadow') }, media);
  }
  function frameSelect(props) {
    return select(props, 'frame', '画像の枠', [
      { label: '影付き', value: 'shadow' },
      { label: 'ブラウザ風フレーム', value: 'browser' },
      { label: '枠なし', value: 'none' },
      { label: '透過画像（装飾なし）', value: 'transparent' }
    ]);
  }
  function blockLines(value) {
    return String(value || '').split(/\r\n|\r|\n/).map(function (line) { return line.trim(); })
      .filter(function (line) { return line !== ''; });
  }
  function hasText(value) {
    return value && String(value).replace(/<[^>]*>/g, '').trim() !== '';
  }
  function optionLabel(options, value, fallback) {
    for (var i = 0; i < options.length; i++) {
      if (String(options[i].value) === String(value)) { return options[i].label; }
    }
    return fallback;
  }
  // お知らせ（ksg_news）表示時はお知らせカテゴリー、それ以外は通常カテゴリー。
  function categoryOptionsFor(postType) {
    if (postType === 'ksg_news' && data.newsCategories && data.newsCategories.length) {
      return data.newsCategories;
    }
    return data.categories;
  }
  function categoryLabelFor(a) {
    var options = categoryOptionsFor(a.postType);
    var fallback = a.postType === 'ksg_news' ? 'すべてのお知らせカテゴリー' : 'すべてのカテゴリー';
    return optionLabel(options, a.category || 0, fallback);
  }
  // 投稿タイプ切替時はカテゴリー選択をリセットする（タクソノミーが変わるため）。
  function postTypeControl(props) {
    return el(SelectControl, {
      label: '投稿タイプ', value: props.attributes.postType || 'post',
      options: (data.postTypes && data.postTypes.length) ? data.postTypes : [{ label: '投稿（post）', value: 'post' }],
      onChange: function (value) { props.setAttributes({ postType: value, category: 0 }); }
    });
  }
  function categoryControl(props) {
    var isNews = props.attributes.postType === 'ksg_news';
    return el(SelectControl, {
      label: isNews ? 'お知らせカテゴリー' : 'カテゴリー',
      value: props.attributes.category,
      options: categoryOptionsFor(props.attributes.postType),
      onChange: function (value) { props.setAttributes({ category: parseInt(value, 10) || 0 }); }
    });
  }
  // ランキングデザイン設定（人気順／タブ人気パネル専用）。
  // 属性は inc/blocks.php のスキーマと一致させること。
  var RANK_DESIGNS = [
    { label: '標準（丸バッジ）', value: 'standard' },
    { label: '表彰台（1位フィーチャー）', value: 'podium' },
    { label: 'メダル（金・銀・銅）', value: 'medal' },
    { label: 'マガジン（特大数字）', value: 'magazine' },
    { label: 'バー（閲覧数バー付きリスト）', value: 'bar' },
    { label: 'ダーク（黒カード＋金）', value: 'dark' },
    { label: 'エディトリアル（特大アウトライン数字＋リスト行）', value: 'editorial' }
  ];
  function rankDesignLabel(value) {
    return optionLabel(RANK_DESIGNS, value || 'standard', '標準（丸バッジ）');
  }
  function rankControls(props, isSlider) {
    var a = props.attributes;
    return [
      el(SelectControl, {
        label: 'ランキングデザイン',
        help: isSlider
          ? '人気順のときだけ反映されます。スライダーでは表彰台は幅を変えず、1位の金枠＋メダル強調になります。'
          : '人気順（タブ切替時は人気パネル）のときだけ反映されます。表彰台・フィーチャーはカード系レイアウト専用、エディトリアルは横並びリスト行になります。',
        value: a.rankDesign || 'standard',
        options: RANK_DESIGNS,
        onChange: function (value) { props.setAttributes({ rankDesign: value }); }
      }),
      el(SelectControl, {
        label: '順位バッジの形',
        value: a.rankBadge || 'auto',
        options: [
          { label: 'デザイン標準', value: 'auto' },
          { label: '丸', value: 'circle' },
          { label: '四角', value: 'square' },
          { label: 'メダル', value: 'medal' },
          { label: '大きな数字', value: 'number' },
          { label: 'アウトライン数字', value: 'outline' },
          { label: '表示しない', value: 'none' }
        ],
        onChange: function (value) { props.setAttributes({ rankBadge: value }); }
      }),
      isSlider ? null : el(SelectControl, {
        label: '1位フィーチャー',
        help: 'デザイン標準は表彰台のみ「大」になります。',
        value: a.rankFeature || 'auto',
        options: [
          { label: 'デザイン標準', value: 'auto' },
          { label: 'なし（均等カード）', value: 'none' },
          { label: '中（1位が2カラム分）', value: 'medium' },
          { label: '大（表彰台レイアウト）', value: 'large' }
        ],
        onChange: function (value) { props.setAttributes({ rankFeature: value }); }
      })
    ];
  }
  /**
   * ServerSideRender のプレビュー取得失敗時／空応答時のフォールバック。
   * セキュリティプラグイン等で block-renderer REST が失敗する環境でも、
   * エラー文言ではなく設定内容が分かる表示にして編集を続けられるようにする。
   */
  function makePreviewPlaceholder(title, describe, empty) {
    return function KisaragiPreviewPlaceholder(props) {
      var lines = describe(props.attributes || {});
      return el('div', { className: 'ksg-editor-placeholder' },
        el('div', { className: 'ksg-editor-placeholder__title' }, title),
        el('p', { className: 'ksg-editor-placeholder__note' },
          empty
            ? '表示する内容がありません。右側の設定を確認してください。'
            : 'プレビューを取得できませんでした。フロント表示には影響しません。右側の設定で変更できます。'),
        el('ul', { className: 'ksg-editor-placeholder__list' },
          lines.map(function (line, index) { return el('li', { key: index }, line); }))
      );
    };
  }
  function dynamicPreview(block, attributes, errorPlaceholder, emptyPlaceholder) {
    if (!ServerSideRender) {
      return el(errorPlaceholder, { attributes: attributes });
    }
    // 表示設定属性（editor-extensions.js が全ブロックに追加）は
    // プレビュー描画には不要なので REST へ送らない。
    // PHPスキーマ未定義の属性が混ざると block-renderer が 400 を返し、
    // プレビューが取得できなくなるため（v1.1.1で修正）。
    var previewAttributes = Object.assign({}, attributes);
    delete previewAttributes.ksgDevice;
    delete previewAttributes.ksgMarginBottom;
    return el(ServerSideRender, {
      block: block,
      attributes: previewAttributes,
      ErrorResponsePlaceholder: errorPlaceholder,
      EmptyResponsePlaceholder: emptyPlaceholder
    });
  }
  function describePostList(a) {
    var shows = [];
    if (a.showDate) { shows.push('日付'); }
    if (a.showCat) { shows.push('カテゴリー'); }
    if (a.showExcerpt) { shows.push('抜粋'); }
    if (a.showAuthor) { shows.push('著者'); }
    if (a.showViews) { shows.push('閲覧数'); }
    var layouts = { card: 'カード（' + (a.columns || 3) + 'カラム）', simple: 'シンプル型（' + (a.columns || 3) + 'カラム）', list: 'リスト', blog: 'ブログ型', 'thumb-large': 'サムネイル大', text: 'テキストのみ', news: 'ニュースリスト（日付＋カテゴリー）' };
    var orders = { date: '新着順', popular: '人気順（閲覧数）', random: 'ランダム', modified: '更新日順' };
    var lines = [
      'カテゴリー: ' + categoryLabelFor(a),
      '件数: ' + (a.count || 6) + '件',
      'レイアウト: ' + (layouts[a.layout] || layouts.card) + (a.tabMode ? '（タブ切替）' : ''),
      '並び順: ' + (orders[a.orderBy] || orders.date),
      '投稿タイプ: ' + (a.postType || 'post'),
      '表示項目: ' + (shows.length ? shows.join('・') : 'なし')
    ];
    if (a.orderBy === 'popular' || a.tabMode) {
      lines.push('ランキングデザイン: ' + rankDesignLabel(a.rankDesign));
    }
    return lines;
  }
  function describeNewsList(a) {
    return [
      '投稿タイプ: ' + (a.postType === 'ksg_news' ? 'お知らせ' : '投稿'),
      'カテゴリー: ' + categoryLabelFor(a),
      '件数: ' + (a.count || 5) + '件',
      'カテゴリー表示: ' + (a.showCat ? 'あり' : 'なし')
    ];
  }
  function describePart(a) {
    return ['パーツ: ' + optionLabel(data.parts, a.partId || 0, '未選択')];
  }
  var postListError = makePreviewPlaceholder('記事リスト', describePostList, false);
  var postListEmpty = makePreviewPlaceholder('記事リスト', describePostList, true);
  var newsListError = makePreviewPlaceholder('お知らせリスト', describeNewsList, false);
  var newsListEmpty = makePreviewPlaceholder('お知らせリスト', describeNewsList, true);
  var partError = makePreviewPlaceholder('ブロックパーツ', describePart, false);
  var partEmpty = makePreviewPlaceholder('ブロックパーツ', describePart, true);
  function describeAd(a) {
    return ['広告タグ: ' + optionLabel(data.ads || [], a.adId || 0, '未選択')];
  }
  var adError = makePreviewPlaceholder('広告タグ', describeAd, false);
  var adEmpty = makePreviewPlaceholder('広告タグ', describeAd, true);
  function describeHero(a) {
    var sources = { article: '記事を指定（ID: ' + (a.postId || '未入力') + '）', latest: '最新記事', popular: '人気記事（閲覧数順）', sticky: '先頭固定記事' };
    var shows = [];
    if (a.showCategory) { shows.push('カテゴリー'); }
    if (a.showDate) { shows.push('日付'); }
    if (a.showExcerpt) { shows.push('抜粋'); }
    return [
      '表示タイプ: ' + (sources[a.source] || 'カスタム'),
      '表示形式: ' + (a.articleDisplay === 'slider' ? 'スライダー（' + (a.sliderCount || 5) + '件）' : '通常（1件）'),
      'レイアウト: ' + (a.layout === 'split' ? 'スプリット' : '全面背景'),
      '表示項目: ' + (shows.length ? shows.join('・') : 'なし'),
      'ボタン文言: ' + (a.articleBtnText || '記事を読む')
    ];
  }
  var heroError = makePreviewPlaceholder('ヒーロー（記事モード）', describeHero, false);
  var heroEmpty = makePreviewPlaceholder('ヒーロー（記事モード）', describeHero, true);

  /* ---------------- kisaragi/box ---------------- */
  registerBlockType('kisaragi/box', {
    apiVersion: 3,
    title: 'ボックス',
    description: 'ポイント・注意・情報・NGの囲みボックス',
    icon: blockIcon('box'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      boxType: { type: 'string', default: 'point' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      bgColor: { type: 'string', default: '' },
      borderShow: { type: 'boolean', default: true },
      borderColor: { type: 'string', default: '' },
      shadowBlur: { type: 'number', default: 20 }
    },
    edit: function (props) {
      var a = props.attributes;
      var typeIcons = { info: 'info', warn: 'warning', ng: 'cross' };
      var typeIcon = typeIcons[a.boxType] || '';
      return el(Fragment, null,
        inspector([select(props, 'boxType', 'タイプ', [
          { label: 'ポイント', value: 'point' },
          { label: '情報', value: 'info' },
          { label: '注意', value: 'warn' },
          { label: 'NG', value: 'ng' }
        ])].concat(boxDecorationControls(props))),
        el('div', useBlockProps({ className: 'ksg-box ksg-box--' + a.boxType, style: boxDecorationStyle(a, 20) }),
          el('div', { className: 'ksg-box__title' },
            typeIcon ? el('span', { className: 'ksg-box__icon', 'aria-hidden': true }, iconSvg(typeIcon)) : null,
            rich(props, 'title', 'span', 'ksg-box__title-text', 'タイトル')
          ),
          rich(props, 'body', 'div', 'ksg-box__body', '本文を入力…')
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/button ---------------- */
  registerBlockType('kisaragi/button', {
    apiVersion: 3,
    title: 'ボタン',
    description: 'リンクボタンを配置します',
    icon: blockIcon('button'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      text: { type: 'string', default: '' },
      url: { type: 'string', default: '' },
      newTab: { type: 'boolean', default: false },
      style: { type: 'string', default: 'primary' },
      size: { type: 'string', default: 'normal' },
      align: { type: 'string', default: 'left' },
      block: { type: 'boolean', default: false },
      iconLeft: { type: 'string', default: '' },
      iconRight: { type: 'string', default: 'arrow-right' }
    },
    edit: function (props) {
      var a = props.attributes;
      var btnClass = 'ksg-btn'
        + (a.style !== 'primary' ? ' ksg-btn--' + a.style : '')
        + (a.size !== 'normal' ? ' ksg-btn--' + a.size : '')
        + (a.block ? ' ksg-btn--block' : '');
      return el(Fragment, null,
        inspector([
          text(props, 'url', 'リンクURL', 'https://…'),
          toggle(props, 'newTab', '新しいタブで開く'),
          select(props, 'style', 'スタイル', [
            { label: 'プライマリ', value: 'primary' },
            { label: 'サブカラー', value: 'sub' },
            { label: 'アウトライン', value: 'outline' },
            { label: '白', value: 'white' },
            { label: 'アウトライン（白）', value: 'outline-white' }
          ]),
          select(props, 'size', 'サイズ', [
            { label: '標準', value: 'normal' },
            { label: '大', value: 'lg' },
            { label: '小', value: 'sm' }
          ]),
          select(props, 'align', '配置', [
            { label: '左寄せ', value: 'left' },
            { label: '中央', value: 'center' },
            { label: '右寄せ', value: 'right' }
          ]),
          toggle(props, 'block', '幅いっぱいに広げる'),
          iconPickerControl(props, 'iconLeft', '左アイコン'),
          iconPickerControl(props, 'iconRight', '右アイコン')
        ]),
        el('div', useBlockProps({ className: 'ksg-button ksg-button--' + a.align }),
          btnPreview(props, 'text', btnClass, 'ボタン', 'iconLeft', 'iconRight')
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/cta ---------------- */
  registerBlockType('kisaragi/cta', {
    apiVersion: 3,
    title: 'CTA',
    description: '申し込み・資料請求への誘導ブロック',
    icon: blockIcon('cta'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      style: { type: 'string', default: 'box' },
      image: { type: 'string', default: '' },
      color: { type: 'string', default: 'light' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      btnText: { type: 'string', default: '' },
      btnUrl: { type: 'string', default: '' },
      iconLeft: { type: 'string', default: '' },
      iconRight: { type: 'string', default: 'arrow-right' },
      trackId: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          select(props, 'style', 'スタイル', [
            { label: 'ボックス（中央揃え）', value: 'box' },
            { label: 'バナー（横長帯）', value: 'banner' },
            { label: 'スプリット（画像＋テキスト）', value: 'split' }
          ]),
          a.style === 'split' ? imagePicker(props, 'image', '画像（スプリット用・任意）') : null,
          select(props, 'color', '背景色', [
            { label: 'グレー', value: 'light' },
            { label: 'メインカラー', value: 'main' },
            { label: 'ブラック', value: 'dark' }
          ]),
          text(props, 'btnUrl', 'ボタンのURL'),
          iconPickerControl(props, 'iconLeft', 'ボタン左アイコン'),
          iconPickerControl(props, 'iconRight', 'ボタン右アイコン'),
          el(TextControl, {
            label: '計測ID（任意）',
            help: '設定すると表示回数・クリック数を計測します。半角英数字とハイフン（例: top-cta）。結果は管理画面「KISARAGI > 広告・計測」で確認できます。',
            value: a.trackId,
            onChange: function (value) { props.setAttributes({ trackId: value }); }
          })
        ]),
        (function () {
          var text = el('div', { className: 'ksg-cta-block__main' },
            rich(props, 'title', 'div', 'ksg-cta-block__title', 'タイトル'),
            rich(props, 'body', 'div', 'ksg-cta-block__text', '説明文'),
            a.style === 'banner' ? null : btnPreview(props, 'btnText', 'ksg-btn ksg-btn--primary', 'ボタン', 'iconLeft', 'iconRight')
          );
          var cls = 'ksg-cta-block is-style-' + a.style + (a.color === 'light' ? '' : ' is-' + a.color);
          if (a.style === 'banner') {
            return el('div', useBlockProps({ className: cls }), text,
              el('div', { className: 'ksg-cta-block__action' },
                btnPreview(props, 'btnText', 'ksg-btn ksg-btn--primary', 'ボタン', 'iconLeft', 'iconRight')));
          }
          if (a.style === 'split') {
            return el('div', useBlockProps({ className: cls }), text,
              a.image ? el('div', { className: 'ksg-cta-block__media' }, el('img', { src: a.image, alt: '' })) : null);
          }
          return el('div', useBlockProps({ className: cls }),
            rich(props, 'title', 'div', 'ksg-cta-block__title', 'タイトル'),
            rich(props, 'body', 'div', 'ksg-cta-block__text', '説明文'),
            btnPreview(props, 'btnText', 'ksg-btn ksg-btn--primary', 'ボタン', 'iconLeft', 'iconRight'));
        })()
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/review ---------------- */
  registerBlockType('kisaragi/review', {
    apiVersion: 3,
    title: 'レビュー・商品紹介',
    description: '星評価・良い点・気になる点・公式サイトボタン',
    icon: blockIcon('star'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      rating: { type: 'number', default: 5 },
      btnUrl: { type: 'string', default: '' },
      name: { type: 'string', default: '' },
      good: { type: 'string', default: '' },
      bad: { type: 'string', default: '' },
      btnText: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          el(RangeControl, {
            label: '星評価', value: a.rating, min: 1, max: 5,
            onChange: function (value) { props.setAttributes({ rating: value }); }
          }),
          text(props, 'btnUrl', 'ボタンのURL')
        ]),
        el('div', useBlockProps({ className: 'ksg-review' }),
          rich(props, 'name', 'div', 'ksg-review__name', '商品名・サービス名'),
          el('div', { className: 'ksg-review__stars' },
            '★'.repeat(a.rating) + '☆'.repeat(5 - a.rating),
            el('span', { className: 'ksg-review__score' }, a.rating.toFixed(1))
          ),
          el('div', { className: 'ksg-review__cols' },
            el('div', { className: 'ksg-review__col ksg-review__col--good' },
              el('div', { className: 'ksg-review__col-title' }, '良い点'),
              rich(props, 'good', 'div', 'ksg-review__col-body', '良い点を入力…')
            ),
            el('div', { className: 'ksg-review__col ksg-review__col--bad' },
              el('div', { className: 'ksg-review__col-title' }, '気になる点'),
              rich(props, 'bad', 'div', 'ksg-review__col-body', '気になる点を入力…')
            )
          ),
          rich(props, 'btnText', 'span', 'ksg-btn ksg-btn--block', 'ボタン')
        )
      );
    },
    save: function () { return null; }
  });


  /* ---------------- kisaragi/step ---------------- */
  registerBlockType('kisaragi/step', {
    apiVersion: 3,
    title: 'ステップ',
    description: '番号付きの手順',
    icon: blockIcon('step'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      number: { type: 'string', default: '1' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' }
    },
    edit: function (props) {
      return el('div', useBlockProps({ className: 'ksg-step' }),
        rich(props, 'number', 'div', 'ksg-step__num', '1'),
        el('div', null,
          rich(props, 'title', 'div', 'ksg-step__title', 'ステップのタイトル'),
          rich(props, 'body', 'div', 'ksg-step__body', '説明文')
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/balloon ---------------- */
  registerBlockType('kisaragi/balloon', {
    apiVersion: 3,
    title: '吹き出し',
    description: '会話形式の吹き出し（左右切替）',
    icon: blockIcon('comment'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      side: { type: 'string', default: 'left' },
      image: { type: 'string', default: '' },
      name: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      balloonSet: { type: 'string', default: '' },
      color: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      var balloonOptions = [{ label: 'セットを使わない', value: '' }].concat((data.balloons || []).map(function (set) {
        return { label: set.name, value: set.name };
      }));
      return el(Fragment, null,
        inspector([
          (data.balloons && data.balloons.length) ? el(SelectControl, {
            label: 'ふきだしセット',
            help: '管理画面「KISARAGI設定 > エディター」で登録したセットです。選ぶと名前・画像・色・向きが反映されます。',
            value: a.balloonSet,
            options: balloonOptions,
            onChange: function (value) {
              var set = (data.balloons || []).filter(function (item) { return item.name === value; })[0];
              if (set) {
                props.setAttributes({ balloonSet: value, name: set.name, image: set.image || '', color: set.color || '', side: set.side || 'left' });
              } else {
                props.setAttributes({ balloonSet: '' });
              }
            }
          }) : null,
          select(props, 'side', '向き', [
            { label: '左', value: 'left' },
            { label: '右', value: 'right' }
          ]),
          imagePicker(props, 'image', 'アイコン画像'),
          colorControl(props, 'color', 'アイコン背景色', true)
        ]),
        el('div', useBlockProps({ className: 'ksg-balloon' + (a.side === 'right' ? ' ksg-balloon--right' : '') }),
          el('div', { className: 'ksg-balloon__avatar', style: a.color ? { background: a.color } : {} },
            a.image ? el('img', { src: a.image, alt: '' }) : (hasText(a.name) ? String(a.name).replace(/<[^>]*>/g, '').charAt(0) : 'K')
          ),
          el('div', { className: 'ksg-balloon__main' },
            rich(props, 'name', 'div', 'ksg-balloon__name', '名前'),
            rich(props, 'body', 'div', 'ksg-balloon__body', 'セリフを入力…')
          )
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/hero ---------------- */
  function heroClass(a) {
    if (a.lpMode) {
      return 'ksg-hero is-lp-image is-lp-align-' + (a.lpBtnAlign || 'left') + (a.bgStyle === 'gradient' ? ' is-bg-gradient' : '') + (a.lpImageSp ? ' has-lp-sp' : '');
    }
    return 'ksg-hero is-height-' + a.height + ' align-' + (a.layout === 'split' ? 'left' : a.align)
      + ' is-layout-' + (a.layout || 'center') + (a.bgStyle === 'gradient' ? ' is-bg-gradient' : '')
      + (a.layout === 'split' && a.visualBottom ? ' is-visual-bottom' : '')
      + (a.layout === 'split' && a.imageSp && a.spImageMode === 'background' ? ' has-sp-bg is-sp-pos-' + (a.spBgPosition || 'right') + ' is-sp-text-' + (a.spTextLayout || 'foot') : '');
  }
  function heroVisual(a) {
    if (a.spImageMode === 'background') { return mediaFrame(a.image, a.frame, a.eyebrow); }
    if (!a.imageSp || a.imageSp === a.image) { return mediaFrame(a.image, a.frame, a.eyebrow); }
    return el(Fragment, null,
      el('div', { className: 'ksg-hero__visual-pc' }, mediaFrame(a.image, a.frame, a.eyebrow)),
      el('div', { className: 'ksg-hero__visual-sp' }, mediaFrame(a.imageSp, a.frame, a.eyebrow))
    );
  }
  function heroStyle(a) {
    var style = {};
    if (a.bgColor && a.bgStyle !== 'gradient') { style.backgroundColor = a.bgColor; }
    if (a.bgStyle === 'gradient' && !a.bgImage) {
      var gradCss = ksgGradientCss(a.gradientPreset);
      if (gradCss) { style.background = gradCss; }
    }
    if (a.bgImage && !a.bgVideo) { style.backgroundImage = 'url(' + a.bgImage + ')'; }
    if (a.textColor) { style.color = a.textColor; }
    return style;
  }
  registerBlockType('kisaragi/hero', {
    apiVersion: 3,
    title: 'ヒーロー（メインビジュアル）',
    description: 'トップページの大きな見出しエリア',
    icon: blockIcon('image'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      layout: { type: 'string', default: 'center' },
      badge: { type: 'string', default: '' },
      image: { type: 'string', default: '' },
      frame: { type: 'string', default: 'shadow' },
      imageSp: { type: 'string', default: '' },
      spImageMode: { type: 'string', default: 'visual' },
      spBgPosition: { type: 'string', default: 'right' },
      spBgSize: { type: 'number', default: 0 },
      spTextLayout: { type: 'string', default: 'foot' },
      visualBottom: { type: 'boolean', default: false },
      lpMode: { type: 'boolean', default: false },
      lpImage: { type: 'string', default: '' },
      lpImageSp: { type: 'string', default: '' },
      lpBtnAlign: { type: 'string', default: 'left' },
      bgStyle: { type: 'string', default: 'solid' },
      gradientPreset: { type: 'string', default: '' },
      align: { type: 'string', default: 'full' },
      bgImage: { type: 'string', default: '' },
      bgVideo: { type: 'string', default: '' },
      videoMute: { type: 'boolean', default: true },
      videoLoop: { type: 'boolean', default: true },
      bgColor: { type: 'string', default: '' },
      textColor: { type: 'string', default: '' },
      overlay: { type: 'number', default: 35 },
      height: { type: 'string', default: 'medium' },
      textAlign: { type: 'string', default: 'center' },
      btn1Url: { type: 'string', default: '' },
      btn2Url: { type: 'string', default: '' },
      eyebrow: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      sub: { type: 'string', default: '' },
      btn1Text: { type: 'string', default: '' },
      btn2Text: { type: 'string', default: '' },
      btn1IconLeft: { type: 'string', default: '' },
      btn1IconRight: { type: 'string', default: 'arrow-right' },
      btn2IconLeft: { type: 'string', default: '' },
      btn2IconRight: { type: 'string', default: 'arrow-right' },
      source: { type: 'string', default: 'custom' },
      postId: { type: 'number', default: 0 },
      showCategory: { type: 'boolean', default: true },
      showDate: { type: 'boolean', default: true },
      showExcerpt: { type: 'boolean', default: false },
      articleBtnText: { type: 'string', default: '' },
      articleDisplay: { type: 'string', default: 'single' },
      sliderCount: { type: 'number', default: 5 },
      autoplay: { type: 'boolean', default: true },
      interval: { type: 'number', default: 5 },
      showArrows: { type: 'boolean', default: true },
      showDots: { type: 'boolean', default: true }
    },
    edit: function (props) {
      var a = props.attributes;
      var view = Object.assign({}, a, { align: a.textAlign });
      var isArticle = a.source && a.source !== 'custom';
      return el(Fragment, null,
        inspector([
          el(SelectControl, {
            label: '表示タイプ',
            value: a.source || 'custom',
            options: [
              { label: 'カスタム（自由入力）', value: 'custom' },
              { label: '記事を指定', value: 'article' },
              { label: '最新記事', value: 'latest' },
              { label: '人気記事（閲覧数順）', value: 'popular' },
              { label: '先頭固定記事', value: 'sticky' }
            ],
            help: isArticle ? '記事のアイキャッチ・カテゴリ・タイトル・日付をメインビジュアルとして表示します。' : '',
            onChange: function (value) {
              var next = { source: value };
              if (value !== 'custom') {
                // FVらしく見える初期値（既定のままの場合だけ寄せる。変更後は尊重）。
                if (a.height === 'medium') { next.height = 'large'; }
                if (a.textAlign === 'center') { next.textAlign = 'left'; }
                if (a.overlay === 35) { next.overlay = 90; }
              }
              props.setAttributes(next);
            }
          }),
          !isArticle ? toggle(props, 'lpMode', 'LP画像モード（ボタン以外をすべて画像で表示）') : null,
          !isArticle && a.lpMode ? imagePicker(props, 'lpImage', 'LP画像（PC）') : null,
          !isArticle && a.lpMode ? imagePicker(props, 'lpImageSp', 'LP画像（スマホ・任意）') : null,
          !isArticle && a.lpMode ? select(props, 'lpBtnAlign', 'ボタンの位置', [
            { label: '左寄せ', value: 'left' },
            { label: '中央', value: 'center' }
          ]) : null,
          a.source === 'article' ? el(TextControl, {
            label: '記事ID',
            type: 'number',
            value: a.postId || '',
            help: '記事一覧でIDを確認できます（公開済み記事のみ表示）。',
            onChange: function (value) { props.setAttributes({ postId: parseInt(value, 10) || 0 }); }
          }) : null,
          isArticle ? toggle(props, 'showCategory', 'カテゴリーを表示') : null,
          isArticle ? toggle(props, 'showDate', '日付を表示') : null,
          isArticle ? toggle(props, 'showExcerpt', '抜粋を表示') : null,
          isArticle ? text(props, 'articleBtnText', 'ボタン文言', '記事を読む') : null,
          isArticle && a.source !== 'article' ? select(props, 'articleDisplay', '表示形式', [
            { label: '通常（1件を大きく表示）', value: 'single' },
            { label: 'スライダー（複数件を切り替え表示）', value: 'slider' }
          ]) : null,
          isArticle && a.articleDisplay === 'slider' ? el(RangeControl, {
            label: 'スライド件数', value: a.sliderCount, min: 2, max: 10,
            onChange: function (value) { props.setAttributes({ sliderCount: value }); }
          }) : null,
          isArticle && a.articleDisplay === 'slider' ? toggle(props, 'autoplay', '自動再生') : null,
          isArticle && a.articleDisplay === 'slider' && a.autoplay ? el(RangeControl, {
            label: '切り替え間隔（秒）', value: a.interval, min: 2, max: 10,
            onChange: function (value) { props.setAttributes({ interval: value }); }
          }) : null,
          isArticle && a.articleDisplay === 'slider' ? toggle(props, 'showArrows', '矢印を表示') : null,
          isArticle && a.articleDisplay === 'slider' ? toggle(props, 'showDots', 'ドットを表示') : null,
          select(props, 'layout', 'レイアウト', [
            { label: '中央揃え', value: 'center' },
            { label: 'スプリット（左テキスト＋右ビジュアル）', value: 'split' }
          ]),
          a.layout === 'split' && !isArticle ? imagePicker(props, 'image', '右側の画像') : null,
          a.layout === 'split' && !isArticle ? imagePicker(props, 'imageSp', 'スマホ用画像（任意・860px以下で表示）') : null,
          a.layout === 'split' && !isArticle && a.imageSp ? el(SelectControl, { label: 'スマホ用画像の表示', value: a.spImageMode || 'visual', options: [{ label: 'テキストの下に表示', value: 'visual' }, { label: '背景に入れる（テキストの背面）', value: 'background' }], onChange: function (v) { set({ spImageMode: v }); } }) : null,
          a.layout === 'split' && !isArticle && a.imageSp && a.spImageMode === 'background' ? el(SelectControl, { label: 'スマホ背景：画像の位置', value: a.spBgPosition || 'right', options: [{ label: '右下', value: 'right' }, { label: '中央下', value: 'center' }, { label: '左下', value: 'left' }], onChange: function (v) { set({ spBgPosition: v }); } }) : null,
          a.layout === 'split' && !isArticle && a.imageSp && a.spImageMode === 'background' ? el(RangeControl, { label: 'スマホ背景：画像の大きさ（%・0は自動）', value: a.spBgSize || 0, min: 0, max: 100, step: 2, onChange: function (v) { set({ spBgSize: v || 0 }); } }) : null,
          a.layout === 'split' && !isArticle && a.imageSp && a.spImageMode === 'background' ? el(SelectControl, { label: 'スマホ背景：下部に置くもの', value: a.spTextLayout || 'foot', options: [{ label: 'ボタンと説明文', value: 'foot' }, { label: 'ボタンだけ（説明文は上へ）', value: 'buttons' }], onChange: function (v) { set({ spTextLayout: v }); } }) : null,
          a.layout === 'split' ? frameSelect(props) : null,
          a.layout === 'split' ? toggle(props, 'visualBottom', '画像を下揃えにする（セクション下端に合わせる）') : null,
          select(props, 'bgStyle', '背景スタイル', [
            { label: '単色', value: 'solid' },
            { label: 'グラデーション', value: 'gradient' }
          ]),
          a.bgStyle === 'gradient' ? select(props, 'gradientPreset', 'グラデーション', gradientOptions()) : null,
          isArticle && a.layout === 'split' ? null : imagePicker(props, 'bgImage', isArticle ? '背景画像（アイキャッチが無い記事用）' : '背景画像'),
          !isArticle ? videoPicker(props, 'bgVideo', '背景動画（mp4 / WebM）') : null,
          !isArticle && a.bgVideo ? toggle(props, 'videoMute', 'ミュート') : null,
          !isArticle && a.bgVideo ? toggle(props, 'videoLoop', 'ループ再生') : null,
          colorControl(props, 'bgColor', '背景色', true),
          colorControl(props, 'textColor', '文字色'),
          el(RangeControl, {
            label: 'オーバーレイの濃さ（%）', value: a.overlay, min: 0, max: 90,
            onChange: function (value) { props.setAttributes({ overlay: value }); }
          }),
          select(props, 'height', '高さ', [
            { label: '小', value: 'small' },
            { label: '中', value: 'medium' },
            { label: '大', value: 'large' },
            { label: '全画面', value: 'full' }
          ]),
          select(props, 'textAlign', '文字揃え', [
            { label: '中央', value: 'center' },
            { label: '左', value: 'left' }
          ]),
          isArticle ? null : text(props, 'btn1Url', 'ボタン1のURL'),
          isArticle ? null : iconPickerControl(props, 'btn1IconLeft', 'ボタン1左アイコン'),
          isArticle ? null : iconPickerControl(props, 'btn1IconRight', 'ボタン1右アイコン'),
          isArticle ? null : text(props, 'btn2Url', 'ボタン2のURL'),
          isArticle ? null : iconPickerControl(props, 'btn2IconLeft', 'ボタン2左アイコン'),
          isArticle ? null : iconPickerControl(props, 'btn2IconRight', 'ボタン2右アイコン')
        ]),
        isArticle
          ? el('div', useBlockProps({ className: 'ksg-dynamic-block' }), dynamicPreview('kisaragi/hero', a, heroError, heroEmpty))
          : (function () {
          if (a.lpMode) {
            return el('section', useBlockProps({ className: heroClass(view), style: heroStyle(a) }),
              a.lpImage ? el('img', { className: 'ksg-hero__lp-img', src: a.lpImage, alt: '' }) : el('p', { className: 'ksg-hero__empty-note' }, 'LP画像（PC）を設定してください'),
              a.lpImageSp ? el('img', { className: 'ksg-hero__lp-img-sp', src: a.lpImageSp, alt: '' }) : null,
              el('div', { className: 'ksg-hero__lp-buttons' },
                el('div', { className: 'ksg-hero__buttons' },
                  btnPreview(props, 'btn1Text', 'ksg-btn ksg-btn--primary ksg-hero__btn1', 'ボタン1', 'btn1IconLeft', 'btn1IconRight'),
                  btnPreview(props, 'btn2Text', 'ksg-btn ksg-btn--outline-white ksg-hero__btn2', 'ボタン2', 'btn2IconLeft', 'btn2IconRight')
                )
              )
            );
          }
          var spBgStyle = { backgroundImage: 'url(' + a.imageSp + ')' };
          if (a.spBgSize > 0) { spBgStyle.height = a.spBgSize + '%'; }
          var spBg = a.layout === 'split' && a.imageSp && a.spImageMode === 'background'
            ? el('span', { className: 'ksg-hero__sp-bg', style: spBgStyle, 'aria-hidden': true }) : null;
          var subTop = a.layout === 'split' && a.imageSp && a.spImageMode === 'background' && a.spTextLayout === 'buttons';
          var text = el('div', { className: a.layout === 'split' ? 'ksg-hero__text' : '' },
            el('div', { className: 'ksg-hero__head' },
              rich(props, 'badge', 'p', 'ksg-hero__badge', 'バッジ（任意）'),
              rich(props, 'eyebrow', 'p', 'ksg-hero__eyebrow', '小見出し（英字等）'),
              rich(props, 'title', 'h2', 'ksg-hero__title', '大きなタイトル'),
              subTop ? rich(props, 'sub', 'p', 'ksg-hero__sub', 'サブテキスト') : null
            ),
            el('div', { className: 'ksg-hero__foot' },
              spBg,
              subTop ? null : rich(props, 'sub', 'p', 'ksg-hero__sub', 'サブテキスト'),
              el('div', { className: 'ksg-hero__buttons' },
                btnPreview(props, 'btn1Text', 'ksg-btn ksg-btn--primary ksg-hero__btn1', 'ボタン1', 'btn1IconLeft', 'btn1IconRight'),
                btnPreview(props, 'btn2Text', 'ksg-btn ksg-btn--outline-white ksg-hero__btn2', 'ボタン2', 'btn2IconLeft', 'btn2IconRight')
              )
            )
          );
          return el('section', useBlockProps({ className: heroClass(view), style: heroStyle(a) }),
            a.source === 'custom' && a.bgVideo && a.layout !== 'split'
              ? el('video', { className: 'ksg-hero__video', src: a.bgVideo, autoPlay: true, muted: true, loop: !!a.videoLoop, playsInline: true, poster: a.bgImage || undefined }) : null,
            el('div', { className: 'ksg-hero__overlay', style: { opacity: a.overlay / 100 } }),
            a.layout === 'split'
              ? el('div', { className: 'ksg-hero__inner ksg-hero__inner--split' }, text,
                  el('div', { className: 'ksg-hero__visual' }, heroVisual(a)))
              : el('div', { className: 'ksg-hero__inner' }, text)
          );
        })()
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/section ---------------- */
  registerBlockType('kisaragi/section', {
    apiVersion: 3,
    title: 'セクション',
    description: '見出し付きの全幅セクション（中身は自由）',
    icon: blockIcon('section'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: 'full' },
      bg: { type: 'string', default: 'none' },
      gradientPreset: { type: 'string', default: '' },
      pad: { type: 'string', default: 'medium' },
      bgImage: { type: 'string', default: '' },
      eyebrow: { type: 'string', default: '' },
      heading: { type: 'string', default: '' },
      sub: { type: 'string', default: '' },
      headingAlign: { type: 'string', default: 'center' },
      htmlId: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      var cls = 'ksg-section is-pad-' + a.pad + (a.bg === 'none' ? '' : ' is-bg-' + a.bg) + (a.headingAlign === 'left' ? ' is-heading-left' : '');
      // 背景色はクラス任せにせずインラインでも指定し、エディタで
      // セクション背景が白く抜けるズレを防ぐ（フロント描画は従来通り）。
      var style = {};
      if (a.bg === 'gray') { style.backgroundColor = 'var(--ksg-gray)'; }
      if (a.bg === 'dark') { style.backgroundColor = 'var(--ksg-sub)'; style.color = '#f5f5f5'; }
      if (a.bg === 'main') { style.backgroundColor = 'var(--ksg-main)'; style.color = '#ffffff'; }
      if (a.bg === 'gradient') {
        var secGrad = ksgGradientCss(a.gradientPreset);
        if (secGrad) { style.background = secGrad; }
      }
      if (a.bgImage) {
        style.backgroundImage = 'url(' + a.bgImage + ')';
        style.backgroundSize = 'cover';
        style.backgroundPosition = 'center';
      }
      return el(Fragment, null,
        inspector([
          select(props, 'bg', '背景色', [
            { label: 'なし（白）', value: 'none' },
            { label: 'グレー', value: 'gray' },
            { label: 'グラデーション', value: 'gradient' },
            { label: 'ブラック', value: 'dark' },
            { label: 'メインカラー', value: 'main' }
          ]),
          a.bg === 'gradient' ? select(props, 'gradientPreset', 'グラデーション', gradientOptions()) : null,
          select(props, 'headingAlign', '見出しの揃え', [
            { label: '中央', value: 'center' },
            { label: '左', value: 'left' }
          ]),
          imagePicker(props, 'bgImage', '背景画像'),
          select(props, 'pad', '上下余白', [
            { label: '小', value: 'small' },
            { label: '中', value: 'medium' },
            { label: '大', value: 'large' }
          ]),
          text(props, 'htmlId', 'HTMLアンカー（例: plan → #plan でリンク可）')
        ]),
        el('section', useBlockProps({ className: cls, style: style }),
          el('div', { className: 'ksg-section__inner' },
            el('div', { className: 'ksg-section__head' },
              rich(props, 'eyebrow', 'p', 'ksg-section__eyebrow', '小見出し（英字等）'),
              rich(props, 'heading', 'h2', 'ksg-section__title', 'セクション見出し'),
              rich(props, 'sub', 'p', 'ksg-section__sub', '見出し下の説明文（任意）')
            ),
            el(InnerBlocks, { templateLock: false })
          )
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  /* ---------------- kisaragi/profile ---------------- */
  registerBlockType('kisaragi/profile', {
    apiVersion: 3,
    title: 'プロフィール',
    description: '画像・名前・紹介文・SNSリンク',
    icon: blockIcon('user'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      image: { type: 'string', default: '' },
      xUrl: { type: 'string', default: '' },
      instagramUrl: { type: 'string', default: '' },
      youtubeUrl: { type: 'string', default: '' },
      noteUrl: { type: 'string', default: '' },
      name: { type: 'string', default: '' },
      bio: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          imagePicker(props, 'image', 'プロフィール画像'),
          text(props, 'xUrl', 'X URL'),
          text(props, 'instagramUrl', 'Instagram URL'),
          text(props, 'youtubeUrl', 'YouTube URL'),
          text(props, 'noteUrl', 'note URL')
        ]),
        el('div', useBlockProps({ className: 'ksg-profile-block' }),
          a.image ? el('img', { className: 'ksg-profile-block__img', src: a.image, alt: '' }) : null,
          rich(props, 'name', 'div', 'ksg-profile-block__name', '名前'),
          rich(props, 'bio', 'div', 'ksg-profile-block__bio', '紹介文')
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- dynamic: kisaragi/post-list ---------------- */
  registerBlockType('kisaragi/post-list', {
    apiVersion: 3,
    title: '記事リスト',
    description: '新着・人気・ランダムの記事一覧（自動更新）',
    icon: blockIcon('list'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      category: { type: 'number', default: 0 },
      count: { type: 'number', default: 6 },
      layout: { type: 'string', default: 'card' },
      columns: { type: 'number', default: 3 },
      orderBy: { type: 'string', default: 'date' },
      showDate: { type: 'boolean', default: true },
      showCat: { type: 'boolean', default: true },
      showExcerpt: { type: 'boolean', default: true },
      showAuthor: { type: 'boolean', default: false },
      showViews: { type: 'boolean', default: false },
      tabMode: { type: 'boolean', default: false },
      tabCategories: { type: 'string', default: '' },
      excludeCategories: { type: 'string', default: '' },
      postType: { type: 'string', default: 'post' },
      rankDesign: { type: 'string', default: 'standard' },
      rankBadge: { type: 'string', default: 'auto' },
      rankFeature: { type: 'string', default: 'auto' },
      pagingMode: { type: 'string', default: 'none' },
      moreText: { type: 'string', default: '' },
      moreUrl: { type: 'string', default: '' },
      archiveSync: { type: 'boolean', default: false }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          el(ToggleControl, {
            label: 'アーカイブ連動',
            help: 'アーカイブテンプレートページ用。表示中のアーカイブ（カテゴリー・投稿タイプ等）の記事をそのまま表示します。件数・並び順はアーカイブ側の設定に従います。通常ページでは通常の記事リストとして表示されます。',
            checked: !!a.archiveSync,
            onChange: function (value) { props.setAttributes({ archiveSync: value }); }
          }),
          a.archiveSync ? null : postTypeControl(props),
          a.archiveSync ? null : categoryControl(props),
          a.archiveSync ? null : el(RangeControl, {
            label: '件数', value: a.count, min: 1, max: 24,
            onChange: function (value) { props.setAttributes({ count: value }); }
          }),
          select(props, 'layout', 'レイアウト', [
            { label: 'カード', value: 'card' },
            { label: 'シンプル型', value: 'simple' },
            { label: 'リスト', value: 'list' },
            { label: 'ブログ型', value: 'blog' },
            { label: 'サムネイル大', value: 'thumb-large' },
            { label: 'テキストのみ', value: 'text' },
            { label: 'ニュースリスト（日付＋カテゴリー）', value: 'news' }
          ]),
          a.layout === 'blog' ? null : el(SelectControl, {
            label: 'カラム数', value: a.columns,
            options: [{ label: '2カラム', value: 2 }, { label: '3カラム', value: 3 }],
            onChange: function (value) { props.setAttributes({ columns: parseInt(value, 10) || 3 }); }
          }),
          a.archiveSync ? null : select(props, 'orderBy', '並び順', [
            { label: '新着順', value: 'date' },
            { label: '人気順（閲覧数）', value: 'popular' },
            { label: 'ランダム', value: 'random' },
            { label: '更新日順', value: 'modified' }
          ]),
          a.archiveSync ? null : toggle(props, 'tabMode', 'タブ切替モード（新着／人気／カテゴリー）'),
          a.tabMode ? el('p', { className: 'components-base-control__help' }, 'タブ切替モードでは続きの表示は無効です。') : el(SelectControl, {
            label: '続きの表示',
            help: '非同期読み込みでは件数が1回あたりの表示件数になります。ランダム順では重複する場合があります。',
            value: ['none', 'link', 'async-button', 'async-infinite'].indexOf(a.pagingMode) >= 0 ? a.pagingMode : 'none',
            options: [
              { label: 'なし（先頭のみ表示）', value: 'none' },
              { label: '一覧ページへ遷移', value: 'link' },
              { label: '非同期読み込み（もっと見るボタン）', value: 'async-button' },
              { label: '非同期読み込み（スクロールで自動）', value: 'async-infinite' }
            ],
            onChange: function (value) { props.setAttributes({ pagingMode: value }); }
          }),
          (!a.archiveSync && !a.tabMode && a.pagingMode === 'link') ? el(TextControl, {
            label: '一覧ボタンのテキスト（空で非表示）', value: a.moreText, placeholder: '記事一覧へ',
            onChange: function (value) { props.setAttributes({ moreText: value }); }
          }) : null,
          (!a.archiveSync && !a.tabMode && a.pagingMode === 'link') ? el(TextControl, {
            label: '一覧ボタンのURL（空でカテゴリー／記事一覧）', value: a.moreUrl,
            onChange: function (value) { props.setAttributes({ moreUrl: value }); }
          }) : null,
          (!a.archiveSync && (a.orderBy === 'popular' || a.tabMode)) ? rankControls(props, false) : null,
          (!a.archiveSync && a.tabMode) ? el(TextControl, {
            label: 'タブに追加するカテゴリーID',
            help: 'カンマ区切りで最大4件（例: 3,5）。カテゴリーIDは管理画面のカテゴリー編集URLで確認できます。',
            value: a.tabCategories,
            onChange: function (value) { props.setAttributes({ tabCategories: value }); }
          }) : null,
          a.archiveSync ? null : el(TextControl, {
            label: '除外するカテゴリーID',
            help: 'カンマ区切り（例: 2,7）。空欄で除外なし。',
            value: a.excludeCategories,
            onChange: function (value) { props.setAttributes({ excludeCategories: value }); }
          }),
          toggle(props, 'showDate', '日付を表示'),
          toggle(props, 'showCat', 'カテゴリーを表示'),
          toggle(props, 'showExcerpt', '抜粋を表示'),
          toggle(props, 'showAuthor', '著者を表示'),
          toggle(props, 'showViews', '閲覧数を表示')
        ]),
        el('div', useBlockProps({ className: 'ksg-dynamic-block' }),
          dynamicPreview('kisaragi/post-list', a, postListError, postListEmpty)
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- dynamic: kisaragi/news-list ---------------- */
  registerBlockType('kisaragi/news-list', {
    apiVersion: 3,
    title: 'お知らせリスト',
    description: 'サムネイル＋日付＋カテゴリー＋タイトルの一覧（コーポレート向け）',
    icon: blockIcon('file'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      // 既存ブロックは従来通り通常投稿表示。お知らせは postType=ksg_news を選ぶ。
      postType: { type: 'string', default: 'post' },
      category: { type: 'number', default: 0 },
      count: { type: 'number', default: 5 },
      showCat: { type: 'boolean', default: true },
      showThumb: { type: 'boolean', default: false },
      moreText: { type: 'string', default: '' },
      moreUrl: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          postTypeControl(props),
          categoryControl(props),
          el(RangeControl, {
            label: '件数', value: a.count, min: 1, max: 30,
            onChange: function (value) { props.setAttributes({ count: value }); }
          }),
          toggle(props, 'showCat', 'カテゴリーを表示'),
          toggle(props, 'showThumb', 'サムネイルを表示'),
          el(TextControl, {
            label: '一覧ボタンのテキスト（空で非表示）', value: a.moreText, placeholder: 'お知らせ一覧へ',
            onChange: function (value) { props.setAttributes({ moreText: value }); }
          }),
          el(TextControl, {
            label: '一覧ボタンのURL（空でアーカイブ）', value: a.moreUrl,
            onChange: function (value) { props.setAttributes({ moreUrl: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-dynamic-block' }),
          dynamicPreview('kisaragi/news-list', a, newsListError, newsListEmpty)
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- dynamic: kisaragi/part ---------------- */
  registerBlockType('kisaragi/part', {
    apiVersion: 3,
    title: 'ブロックパーツ',
    description: '作成済みブロックパーツを挿入',
    icon: blockIcon('folder'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      partId: { type: 'number', default: 0 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector(
          el(SelectControl, {
            label: 'パーツ', value: a.partId, options: data.parts,
            onChange: function (value) { props.setAttributes({ partId: parseInt(value, 10) || 0 }); }
          })
        ),
        el('div', useBlockProps({ className: 'ksg-dynamic-block' }),
          a.partId
            ? dynamicPreview('kisaragi/part', a, partError, partEmpty)
            : el('div', { className: 'ksg-editor-note' }, '右側の設定からブロックパーツを選択してください。パーツは管理画面「ブロックパーツ」で作成できます。')
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- dynamic: kisaragi/ad ---------------- */
  registerBlockType('kisaragi/ad', {
    apiVersion: 3,
    title: '広告タグ',
    description: '登録済み広告タグを挿入（表示・クリック計測付き）',
    icon: blockIcon('tag'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      adId: { type: 'number', default: 0 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector(
          el(SelectControl, {
            label: '広告タグ', value: a.adId, options: data.ads || [],
            onChange: function (value) { props.setAttributes({ adId: parseInt(value, 10) || 0 }); }
          })
        ),
        el('div', useBlockProps({ className: 'ksg-dynamic-block' }),
          a.adId
            ? dynamicPreview('kisaragi/ad', a, adError, adEmpty)
            : el('div', { className: 'ksg-editor-note' }, '右側の設定から広告タグを選択してください。広告タグは管理画面「広告タグ」で作成できます。')
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/accordion + item ---------------- */
  registerBlockType('kisaragi/accordion', {
    apiVersion: 3,
    title: 'アコーディオン',
    description: 'クリックで開閉する項目のまとまり',
    icon: blockIcon('menu'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      faqSchema: { type: 'boolean', default: false },
      design: { type: 'string', default: 'simple' },
      titleBgColor: { type: 'string', default: '' },
      titleTextColor: { type: 'string', default: '' },
      bodyBgColor: { type: 'string', default: '' },
      bodyTextColor: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      var designs = ['simple', 'card', 'line', 'filled', 'soft'];
      var design = designs.indexOf(a.design) !== -1 ? a.design : 'simple';
      var style = {};
      [['--ksg-acc-title-bg', a.titleBgColor], ['--ksg-acc-title-text', a.titleTextColor],
       ['--ksg-acc-body-bg', a.bodyBgColor], ['--ksg-acc-body-text', a.bodyTextColor]].forEach(function (pair) {
        if (/^#[0-9a-fA-F]{6}$/.test(pair[1] || '')) { style[pair[0]] = pair[1]; }
      });
      return el(Fragment, null,
        inspector([
          select(props, 'design', 'デザイン', [
            { label: 'シンプル', value: 'simple' },
            { label: 'カード', value: 'card' },
            { label: 'ライン', value: 'line' },
            { label: '見出し塗り', value: 'filled' },
            { label: 'やわらか', value: 'soft' }
          ]),
          colorControl(props, 'titleBgColor', '見出し背景色', true),
          colorControl(props, 'titleTextColor', '見出し文字色'),
          colorControl(props, 'bodyBgColor', '内容背景色', true),
          colorControl(props, 'bodyTextColor', '内容文字色'),
          toggle(props, 'faqSchema', 'FAQ構造化データを出力')
        ]),
        el('div', useBlockProps({ className: 'ksg-accordion ksg-accordion--' + design, style: style }),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/accordion-item'],
            template: [
              ['kisaragi/accordion-item', {}, [['core/paragraph', { placeholder: '内容を入力…' }]]],
              ['kisaragi/accordion-item', {}, [['core/paragraph', { placeholder: '内容を入力…' }]]]
            ],
            templateLock: false
          })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  registerBlockType('kisaragi/accordion-item', {
    apiVersion: 3,
    title: 'アコーディオン項目',
    icon: blockIcon('accordion-item'),
    category: 'kisaragi',
    parent: ['kisaragi/accordion'],
    attributes: {
      className: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      open: { type: 'boolean', default: false },
      iconCustomize: { type: 'boolean', default: false },
      iconMode: { type: 'string', default: '' },
      titleIcon: { type: 'string', default: '' },
      titleIconColor: { type: 'string', default: '' },
      contentIcon: { type: 'string', default: '' },
      contentIconColor: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      /* アイコン表示モード解決（PHP kisaragi_accordion_icon_mode と一致させる）。
         既存コンテンツ互換: iconMode未設定でもアイコン設定済みならカスタム扱い。 */
      var mode = a.iconCustomize ? 'custom'
        : (a.iconMode === 'qa' || a.iconMode === 'none') ? a.iconMode
        : (a.titleIcon || a.contentIcon) ? 'custom' : 'none';
      function accIcon(name, color) {
        if (!name || !ICON_PATHS[name]) { return null; }
        var style = /^#[0-9a-fA-F]{6}$/.test(color || '') ? { color: color } : null;
        return el('span', { className: 'ksg-accordion__icon', 'aria-hidden': true, style: style }, iconSvg(name));
      }
      function qaBadge(letter) {
        return el('span', {
          className: 'ksg-accordion__qa ksg-accordion__qa--' + letter.toLowerCase(),
          'aria-hidden': true
        }, letter);
      }
      var titleIcon = mode === 'qa' ? qaBadge('Q') : mode === 'custom' ? accIcon(a.titleIcon, a.titleIconColor) : null;
      var contentIcon = mode === 'qa' ? qaBadge('A') : mode === 'custom' ? accIcon(a.contentIcon, a.contentIconColor) : null;
      return el(Fragment, null,
        inspector([
          toggle(props, 'open', '最初から開いておく'),
          el(ToggleControl, {
            label: 'アイコンをカスタマイズ（見出し・内容）',
            checked: mode === 'custom',
            onChange: function (value) {
              if (value) {
                props.setAttributes({ iconCustomize: true });
              } else {
                props.setAttributes({
                  iconCustomize: false,
                  iconMode: a.iconMode === 'qa' ? 'qa' : 'none'
                });
              }
            }
          }),
          mode === 'custom' ? iconPickerControl(props, 'titleIcon', '見出しアイコン') : null,
          mode === 'custom' && a.titleIcon ? colorControl(props, 'titleIconColor', '見出しアイコン色') : null,
          mode === 'custom' ? iconPickerControl(props, 'contentIcon', '内容アイコン') : null,
          mode === 'custom' && a.contentIcon ? colorControl(props, 'contentIconColor', '内容アイコン色') : null,
          mode !== 'custom' ? el(SelectControl, {
            label: 'アイコン表示',
            value: mode,
            options: [
              { label: 'なし', value: 'none' },
              { label: 'FAQ用 Q・A', value: 'qa' }
            ],
            onChange: function (value) {
              props.setAttributes({ iconCustomize: false, iconMode: value });
            }
          }) : null
        ]),
        el('div', useBlockProps({ className: 'ksg-accordion__item' }),
          el('div', { className: 'ksg-accordion__title' + (titleIcon ? ' has-icon' : '') },
            titleIcon,
            rich(props, 'title', 'span', 'ksg-accordion__title-text', '項目のタイトル')
          ),
          el('div', { className: 'ksg-accordion__body' + (contentIcon ? ' has-icon' : '') },
            contentIcon,
            contentIcon
              ? el('div', { className: 'ksg-accordion__body-inner' }, el(InnerBlocks, { templateLock: false }))
              : el(InnerBlocks, { templateLock: false })
          )
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  /* ---------------- kisaragi/tabs + item ---------------- */
  registerBlockType('kisaragi/tabs', {
    apiVersion: 3,
    title: 'タブ',
    description: 'タブ切替で内容を見せる（タブの追加・切替・並び替えはブロック上で編集）',
    icon: blockIcon('tabs'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      tabStyle: { type: 'string', default: 'normal' },
      activeIndex: { type: 'number', default: 0 }
    },
    edit: function (props) {
      var a = props.attributes;
      var tabItems = wp.data.useSelect(function (select) {
        return select('core/block-editor').getBlocks(props.clientId).map(function (b) {
          return { clientId: b.clientId, label: String(b.attributes.label || '').replace(/<[^>]*>/g, '') };
        });
      }, [props.clientId]);
      var active = Math.max(0, Math.min(a.activeIndex || 0, tabItems.length - 1));
      var editorDispatch = wp.data.dispatch('core/block-editor');
      function activate(index, clientId) {
        props.setAttributes({ activeIndex: index });
        if (clientId) { editorDispatch.selectBlock(clientId); }
      }
      function addTab() {
        var block = wp.blocks.createBlock('kisaragi/tab-item', { label: 'タブ' + (tabItems.length + 1) }, [
          wp.blocks.createBlock('core/paragraph', { placeholder: '内容を入力…' })
        ]);
        editorDispatch.insertBlock(block, tabItems.length, props.clientId);
        props.setAttributes({ activeIndex: tabItems.length });
      }
      function removeTab() {
        if (tabItems.length <= 1) { return; }
        editorDispatch.removeBlock(tabItems[active].clientId);
        props.setAttributes({ activeIndex: Math.max(0, active - 1) });
      }
      function moveTab(dir) {
        var to = active + dir;
        if (to < 0 || to >= tabItems.length) { return; }
        editorDispatch.moveBlocksToPosition([tabItems[active].clientId], props.clientId, props.clientId, to);
        props.setAttributes({ activeIndex: to });
      }
      return el(Fragment, null,
        inspector([
          select(props, 'tabStyle', 'タブのスタイル', [
            { label: 'ノーマル', value: 'normal' },
            { label: 'ブロック（ボタン風）', value: 'block' },
            { label: '下線', value: 'underline' }
          ])
        ]),
        el('div', useBlockProps({ className: 'ksg-tabs is-style-' + a.tabStyle }),
          el('div', { className: 'ksg-tabs__editor-nav' },
            tabItems.map(function (tab, index) {
              return el('button', {
                key: tab.clientId,
                type: 'button',
                className: 'ksg-tabs__editor-tab' + (index === active ? ' is-active' : ''),
                onClick: function () { activate(index, tab.clientId); }
              }, tab.label || ('タブ' + (index + 1)));
            }),
            el('span', { className: 'ksg-tabs__editor-tools' },
              el('button', { type: 'button', className: 'ksg-tabs__tool', title: '選択中のタブを左へ移動', onClick: function () { moveTab(-1); } }, '◀'),
              el('button', { type: 'button', className: 'ksg-tabs__tool', title: '選択中のタブを右へ移動', onClick: function () { moveTab(1); } }, '▶'),
              el('button', { type: 'button', className: 'ksg-tabs__tool', title: '選択中のタブを削除', onClick: removeTab }, '×'),
              el('button', { type: 'button', className: 'ksg-tabs__tool', title: 'タブを追加', onClick: addTab }, '＋')
            )
          ),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/tab-item'],
            template: [
              ['kisaragi/tab-item', {}, [['core/paragraph', { placeholder: '内容を入力…' }]]],
              ['kisaragi/tab-item', {}, [['core/paragraph', { placeholder: '内容を入力…' }]]]
            ],
            templateLock: false
          })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  registerBlockType('kisaragi/tab-item', {
    apiVersion: 3,
    title: 'タブ項目',
    icon: blockIcon('tab-item'),
    category: 'kisaragi',
    parent: ['kisaragi/tabs'],
    attributes: {
      className: { type: 'string', default: '' },
      label: { type: 'string', default: '' }
    },
    edit: function (props) {
      var info = wp.data.useSelect(function (select) {
        var be = select('core/block-editor');
        var root = be.getBlockRootClientId(props.clientId);
        var parent = root ? be.getBlock(root) : null;
        return {
          root: root,
          index: root ? be.getBlockIndex(props.clientId, root) : 0,
          active: parent ? (parent.attributes.activeIndex || 0) : 0
        };
      }, [props.clientId]);
      if (info && info.root && info.index !== info.active) {
        return el('section', useBlockProps({
          className: 'ksg-tab-item ksg-tab-item--inactive',
          onClick: function () {
            wp.data.dispatch('core/block-editor').updateBlockAttributes(info.root, { activeIndex: info.index });
          }
        }),
          el('span', { className: 'ksg-tab-item__inactive-label' },
            (String(props.attributes.label || '').replace(/<[^>]*>/g, '') || 'タブ') + '（クリックで編集）')
        );
      }
      return el('section', useBlockProps({ className: 'ksg-tab-item' }),
        rich(props, 'label', 'h3', 'ksg-tab-item__title', 'タブのラベル'),
        el('div', { className: 'ksg-tab-item__body' },
          el(InnerBlocks, { templateLock: false })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  /* ---------------- kisaragi/fullwidth ---------------- */
  registerBlockType('kisaragi/fullwidth', {
    apiVersion: 3,
    title: 'フルワイド',
    description: '全幅の背景セクション（中身は自由）',
    icon: blockIcon('expand'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: 'full' },
      bgColor: { type: 'string', default: '' },
      bgImage: { type: 'string', default: '' },
      textColor: { type: 'string', default: '' },
      overlay: { type: 'number', default: 0 },
      paddingTop: { type: 'number', default: 4 },
      paddingBottom: { type: 'number', default: 4 }
    },
    edit: function (props) {
      var a = props.attributes;
      var style = {
        paddingTop: a.paddingTop + 'em',
        paddingBottom: a.paddingBottom + 'em'
      };
      if (a.bgColor) { style.backgroundColor = a.bgColor; }
      if (a.bgImage) { style.backgroundImage = 'url(' + a.bgImage + ')'; }
      if (a.textColor) { style.color = a.textColor; }
      return el(Fragment, null,
        inspector([
          imagePicker(props, 'bgImage', '背景画像'),
          colorControl(props, 'bgColor', '背景色', true),
          colorControl(props, 'textColor', '文字色'),
          el(RangeControl, {
            label: 'オーバーレイの濃さ（%）', value: a.overlay, min: 0, max: 90,
            onChange: function (value) { props.setAttributes({ overlay: value }); }
          }),
          el(RangeControl, {
            label: '上の余白（em）', value: a.paddingTop, min: 0, max: 10, step: 0.5,
            onChange: function (value) { props.setAttributes({ paddingTop: value }); }
          }),
          el(RangeControl, {
            label: '下の余白（em）', value: a.paddingBottom, min: 0, max: 10, step: 0.5,
            onChange: function (value) { props.setAttributes({ paddingBottom: value }); }
          })
        ]),
        el('section', useBlockProps({ className: 'ksg-fullwidth', style: style }),
          a.overlay > 0 ? el('div', { className: 'ksg-fullwidth__overlay', style: { opacity: a.overlay / 100 } }) : null,
          el('div', { className: 'ksg-fullwidth__inner' },
            el(InnerBlocks, { templateLock: false })
          )
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  /* ---------------- kisaragi/banner-link ---------------- */
  registerBlockType('kisaragi/banner-link', {
    apiVersion: 3,
    title: 'バナーリンク',
    description: '画像＋タイトル＋説明のリンクカード',
    icon: blockIcon('banner-link'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      image: { type: 'string', default: '' },
      url: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      linkText: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          imagePicker(props, 'image', '画像'),
          text(props, 'url', 'リンクURL')
        ]),
        el('div', useBlockProps({ className: 'ksg-banner-link' }),
          a.image ? el('span', { className: 'ksg-banner-link__img' }, el('img', { src: a.image, alt: '' })) : null,
          el('span', { className: 'ksg-banner-link__body' },
            rich(props, 'title', 'span', 'ksg-banner-link__title', 'タイトル'),
            rich(props, 'body', 'span', 'ksg-banner-link__text', '説明文'),
            rich(props, 'linkText', 'span', 'ksg-banner-link__more', 'リンクテキスト')
          )
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- dynamic: kisaragi/post-slider ---------------- */
  function describeSlider(a) {
    var lines = [
      'カテゴリー: ' + categoryLabelFor(a),
      '件数: ' + (a.count || 8) + '件',
      '自動再生: ' + (a.autoplay ? 'あり（' + (a.interval || 5) + '秒）' : 'なし')
    ];
    if (a.orderBy === 'popular') {
      lines.push('ランキングデザイン: ' + rankDesignLabel(a.rankDesign));
    }
    return lines;
  }
  var sliderError = makePreviewPlaceholder('記事スライダー', describeSlider, false);
  var sliderEmpty = makePreviewPlaceholder('記事スライダー', describeSlider, true);
  registerBlockType('kisaragi/post-slider', {
    apiVersion: 3,
    title: '記事スライダー',
    description: '記事を横スライドで見せる（自動再生・スワイプ対応）',
    icon: blockIcon('slides'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      category: { type: 'number', default: 0 },
      count: { type: 'number', default: 8 },
      orderBy: { type: 'string', default: 'date' },
      autoplay: { type: 'boolean', default: true },
      interval: { type: 'number', default: 5 },
      showArrows: { type: 'boolean', default: true },
      showDots: { type: 'boolean', default: true },
      showDate: { type: 'boolean', default: true },
      showCat: { type: 'boolean', default: true },
      showExcerpt: { type: 'boolean', default: false },
      showViews: { type: 'boolean', default: false },
      excludeCategories: { type: 'string', default: '' },
      postType: { type: 'string', default: 'post' },
      rankDesign: { type: 'string', default: 'standard' },
      rankBadge: { type: 'string', default: 'auto' },
      rankFeature: { type: 'string', default: 'auto' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          postTypeControl(props),
          categoryControl(props),
          el(RangeControl, {
            label: '件数', value: a.count, min: 1, max: 24,
            onChange: function (value) { props.setAttributes({ count: value }); }
          }),
          select(props, 'orderBy', '並び順', [
            { label: '新着順', value: 'date' },
            { label: '人気順（閲覧数）', value: 'popular' },
            { label: 'ランダム', value: 'random' },
            { label: '更新日順', value: 'modified' }
          ]),
          a.orderBy === 'popular' ? rankControls(props, true) : null,
          toggle(props, 'autoplay', '自動再生'),
          a.autoplay ? el(RangeControl, {
            label: '自動再生の間隔（秒）', value: a.interval, min: 2, max: 30,
            onChange: function (value) { props.setAttributes({ interval: value }); }
          }) : null,
          toggle(props, 'showArrows', '矢印を表示'),
          toggle(props, 'showDots', 'ドットを表示'),
          toggle(props, 'showDate', '日付を表示'),
          toggle(props, 'showCat', 'カテゴリーを表示'),
          toggle(props, 'showExcerpt', '抜粋を表示'),
          toggle(props, 'showViews', '閲覧数を表示'),
          el(TextControl, {
            label: '除外するカテゴリーID',
            help: 'カンマ区切り（例: 2,7）。空欄で除外なし。',
            value: a.excludeCategories,
            onChange: function (value) { props.setAttributes({ excludeCategories: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-dynamic-block' }),
          dynamicPreview('kisaragi/post-slider', a, sliderError, sliderEmpty)
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/ab-test + item ---------------- */
  registerBlockType('kisaragi/ab-test', {
    apiVersion: 3,
    title: 'ABテスト',
    description: 'パターンをランダム表示して表示・クリックを計測',
    icon: blockIcon('ab-test'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      testId: { type: 'string', default: '' },
      cookieDays: { type: 'number', default: 30 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          el(TextControl, {
            label: 'テストID',
            help: '半角英数字とハイフン（例: top-cta-ab）。結果は管理画面「KISARAGI > 広告・計測」で確認できます。空欄の場合は自動生成されます。',
            value: a.testId,
            onChange: function (value) { props.setAttributes({ testId: value }); }
          }),
          el(RangeControl, {
            label: '同じパターンを固定する期間（日）',
            help: 'Cookieで同一訪問者に同じパターンを表示します。0で毎回ランダム。',
            value: a.cookieDays, min: 0, max: 365,
            onChange: function (value) { props.setAttributes({ cookieDays: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-ab-test ksg-ab-test--editor' }),
          el('p', { className: 'ksg-ab-test__note' }, 'ABテスト（フロントでは1パターンだけ表示されます。エディタでは全パターン編集できます）'),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/ab-item'],
            template: [
              ['kisaragi/ab-item', { label: 'A' }, [['kisaragi/cta', {}]]],
              ['kisaragi/ab-item', { label: 'B' }, [['kisaragi/cta', { color: 'dark' }]]]
            ],
            templateLock: false
          })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  registerBlockType('kisaragi/ab-item', {
    apiVersion: 3,
    title: 'ABテストパターン',
    icon: blockIcon('ab-item'),
    category: 'kisaragi',
    parent: ['kisaragi/ab-test'],
    attributes: {
      className: { type: 'string', default: '' },
      label: { type: 'string', default: '' },
      weight: { type: 'number', default: 1 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          el(TextControl, {
            label: 'パターン名',
            help: '計測レポートに表示される名前です（例: A、B、赤ボタン）。',
            value: a.label,
            onChange: function (value) { props.setAttributes({ label: value }); }
          }),
          el(RangeControl, {
            label: '表示割合（重み）',
            help: '均等なら全パターン同じ値。Aを多めに出すならAだけ大きくします。',
            value: a.weight, min: 1, max: 100,
            onChange: function (value) { props.setAttributes({ weight: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-ab-item ksg-ab-item--editor' }),
          el('p', { className: 'ksg-ab-item__label' }, 'パターン: ' + (a.label || '（未設定）') + '（重み ' + a.weight + '）'),
          el(InnerBlocks, { templateLock: false })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  /* ---------------- kisaragi/rich-columns + column ---------------- */
  function richColumnsStyle(a) {
    return {
      '--ksg-rc-pc': a.columnsPc,
      '--ksg-rc-tablet': a.columnsTablet,
      '--ksg-rc-mobile': a.columnsMobile,
      '--ksg-rc-gap': a.gap + 'px',
      alignItems: a.verticalAlign
    };
  }
  registerBlockType('kisaragi/rich-columns', {
    apiVersion: 3,
    title: 'リッチカラム',
    description: '列数・比率・デバイス別列数を細かく設定できるカラム',
    icon: blockIcon('columns'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      columnsPc: { type: 'number', default: 3 },
      columnsTablet: { type: 'number', default: 2 },
      columnsMobile: { type: 'number', default: 1 },
      ratio: { type: 'string', default: 'equal' },
      gap: { type: 'number', default: 24 },
      verticalAlign: { type: 'string', default: 'stretch' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          el(RangeControl, {
            label: 'PCの列数', value: a.columnsPc, min: 1, max: 6,
            onChange: function (value) { props.setAttributes({ columnsPc: value }); }
          }),
          el(RangeControl, {
            label: 'タブレットの列数', value: a.columnsTablet, min: 1, max: 6,
            onChange: function (value) { props.setAttributes({ columnsTablet: value }); }
          }),
          el(RangeControl, {
            label: 'スマホの列数', value: a.columnsMobile, min: 1, max: 4,
            onChange: function (value) { props.setAttributes({ columnsMobile: value }); }
          }),
          select(props, 'ratio', 'カラム比率（PC）', [
            { label: '均等', value: 'equal' },
            { label: '2 : 1', value: '2-1' },
            { label: '1 : 2', value: '1-2' },
            { label: '3 : 1', value: '3-1' },
            { label: '1 : 3', value: '1-3' },
            { label: '2 : 1 : 1', value: '2-1-1' },
            { label: '1 : 2 : 1', value: '1-2-1' },
            { label: '1 : 1 : 2', value: '1-1-2' }
          ]),
          el(RangeControl, {
            label: 'カラムの間隔（px）', value: a.gap, min: 0, max: 80,
            onChange: function (value) { props.setAttributes({ gap: value }); }
          }),
          select(props, 'verticalAlign', '縦揃え', [
            { label: '高さを揃える', value: 'stretch' },
            { label: '上揃え', value: 'start' },
            { label: '中央揃え', value: 'center' },
            { label: '下揃え', value: 'end' }
          ])
        ]),
        el('div', useBlockProps({ className: 'ksg-rich-columns is-ratio-' + a.ratio, style: richColumnsStyle(a) }),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/rich-column'],
            template: [
              ['kisaragi/rich-column', {}, [['core/paragraph', { placeholder: 'カラム1の内容…' }]]],
              ['kisaragi/rich-column', {}, [['core/paragraph', { placeholder: 'カラム2の内容…' }]]],
              ['kisaragi/rich-column', {}, [['core/paragraph', { placeholder: 'カラム3の内容…' }]]]
            ],
            templateLock: false,
            orientation: 'horizontal'
          })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  registerBlockType('kisaragi/rich-column', {
    apiVersion: 3,
    title: 'リッチカラム項目',
    icon: blockIcon('rich-column'),
    category: 'kisaragi',
    parent: ['kisaragi/rich-columns'],
    attributes: {
      className: { type: 'string', default: '' },
      bgColor: { type: 'string', default: '' },
      textColor: { type: 'string', default: '' },
      borderShow: { type: 'boolean', default: true },
      borderColor: { type: 'string', default: '' },
      shadowBlur: { type: 'number', default: 0 },
      padding: { type: 'number', default: 24 },
      radius: { type: 'number', default: 12 }
    },
    edit: function (props) {
      var a = props.attributes;
      var style = boxDecorationStyle(a, 0);
      if (a.bgColor || a.borderColor || (a.shadowBlur != null && a.shadowBlur > 0)) {
        style.padding = a.padding + 'px';
        style.borderRadius = a.radius + 'px';
      }
      if (a.textColor) { style.color = a.textColor; }
      return el(Fragment, null,
        inspector([
          colorControl(props, 'bgColor', '背景色（空欄で背景なし）', true),
          toggle(props, 'borderShow', '枠線を表示'),
          colorControl(props, 'borderColor', '枠線の色（空欄で枠線なし）', true),
          el(RangeControl, {
            label: 'シャドウのぼかし（px、0でなし）', value: a.shadowBlur != null ? a.shadowBlur : 0, min: 0, max: 60,
            onChange: function (value) { props.setAttributes({ shadowBlur: value }); }
          }),
          colorControl(props, 'textColor', '文字色'),
          el(RangeControl, {
            label: '内側の余白（px、背景色設定時）', value: a.padding, min: 0, max: 80,
            onChange: function (value) { props.setAttributes({ padding: value }); }
          }),
          el(RangeControl, {
            label: '角丸（px、背景色設定時）', value: a.radius, min: 0, max: 48,
            onChange: function (value) { props.setAttributes({ radius: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-rich-column' + (a.textColor ? ' has-text-color' : ''), style: style }),
          el(InnerBlocks, { templateLock: false })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  /* ---------------- dynamic: kisaragi/rss ---------------- */
  function describeRss(a) {
    return [
      'フィードURL: ' + (a.feedUrl || '未設定'),
      '件数: ' + (a.count || 5) + '件',
      'レイアウト: ' + (a.layout === 'card' ? 'カード' : 'リスト'),
      'キャッシュ: ' + (a.cacheHours ? a.cacheHours + '時間' : 'なし')
    ];
  }
  var rssError = makePreviewPlaceholder('RSS', describeRss, false);
  var rssEmpty = makePreviewPlaceholder('RSS', describeRss, true);
  registerBlockType('kisaragi/rss', {
    apiVersion: 3,
    title: 'RSS',
    description: '外部サイトのRSS/Atomフィードを一覧表示（キャッシュ付き）',
    icon: blockIcon('rss'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      feedUrl: { type: 'string', default: '' },
      count: { type: 'number', default: 5 },
      layout: { type: 'string', default: 'list' },
      showDate: { type: 'boolean', default: true },
      showSite: { type: 'boolean', default: true },
      showExcerpt: { type: 'boolean', default: false },
      cacheHours: { type: 'number', default: 12 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          el(TextControl, {
            label: 'フィードURL',
            help: 'RSS/AtomフィードのURL（例: https://example.com/feed/）。取得結果はキャッシュされます。',
            value: a.feedUrl,
            onChange: function (value) { props.setAttributes({ feedUrl: value }); }
          }),
          el(RangeControl, {
            label: '件数', value: a.count, min: 1, max: 30,
            onChange: function (value) { props.setAttributes({ count: value }); }
          }),
          select(props, 'layout', 'レイアウト', [
            { label: 'リスト', value: 'list' },
            { label: 'カード', value: 'card' }
          ]),
          toggle(props, 'showDate', '日付を表示'),
          toggle(props, 'showSite', 'サイト名を表示'),
          toggle(props, 'showExcerpt', '抜粋を表示'),
          el(RangeControl, {
            label: 'キャッシュ時間（時間、0で無効）', value: a.cacheHours, min: 0, max: 168,
            onChange: function (value) { props.setAttributes({ cacheHours: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-dynamic-block' }),
          a.feedUrl
            ? dynamicPreview('kisaragi/rss', a, rssError, rssEmpty)
            : el('div', { className: 'ksg-editor-note' }, '右側の設定でRSSフィードのURLを入力してください。')
        )
      );
    },
    save: function () { return null; }
  });

  /* ---------------- kisaragi/restricted ---------------- */
  registerBlockType('kisaragi/restricted', {
    apiVersion: 3,
    title: '制限エリア',
    description: 'ログイン状態・ロールで表示を切り替えるエリア',
    icon: blockIcon('lock'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      mode: { type: 'string', default: 'logged-in' },
      roles: { type: 'string', default: '' },
      message: { type: 'string', default: '' },
      showLogin: { type: 'boolean', default: true },
      loginText: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      var modeLabels = {
        'logged-in': 'ログインユーザーのみ表示',
        roles: '特定ロールのみ表示',
        'logged-out': '非ログインユーザーのみ表示'
      };
      return el(Fragment, null,
        inspector([
          select(props, 'mode', '表示条件', [
            { label: 'ログインユーザーのみ', value: 'logged-in' },
            { label: '特定ロールのみ', value: 'roles' },
            { label: '非ログインユーザーのみ', value: 'logged-out' }
          ]),
          a.mode === 'roles' ? el(TextControl, {
            label: '対象ロール',
            help: 'ロールスラッグをカンマ区切りで入力（例: subscriber, customer）。管理者は確認のため常に表示されます。',
            value: a.roles,
            onChange: function (value) { props.setAttributes({ roles: value }); }
          }) : null,
          el(TextControl, {
            label: '非該当者へのメッセージ',
            help: '空欄の場合は標準文言が表示されます。',
            value: a.message,
            onChange: function (value) { props.setAttributes({ message: value }); }
          }),
          a.mode !== 'logged-out' ? toggle(props, 'showLogin', 'ログインボタンを表示') : null,
          (a.mode !== 'logged-out' && a.showLogin) ? text(props, 'loginText', 'ログインボタンの文言', 'ログインする') : null
        ]),
        el('div', useBlockProps({ className: 'ksg-restricted ksg-restricted--editor' }),
          el('p', { className: 'ksg-restricted__note' }, '制限エリア: ' + (modeLabels[a.mode] || modeLabels['logged-in']) + (a.mode === 'roles' && a.roles ? '（' + a.roles + '）' : '')),
          el(InnerBlocks, {
            template: [['core/paragraph', { placeholder: '条件を満たす人にだけ見せたい内容…' }]],
            templateLock: false
          })
        )
      );
    },
    save: function () {
      return el(InnerBlocks.Content, null);
    }
  });

  /* ---------------- LP・公式サイト向け（v1.8.0） ---------------- */

  /* kisaragi/media-text */
  registerBlockType('kisaragi/media-text', {
    apiVersion: 3,
    title: 'メディア＋テキスト',
    description: '画像とテキストの交互レイアウト（LP・公式サイト向け）',
    icon: blockIcon('layout'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      image: { type: 'string', default: '' },
      imageAlt: { type: 'string', default: '' },
      eyebrow: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      btnText: { type: 'string', default: '' },
      btnUrl: { type: 'string', default: '' },
      btnOpenInNew: { type: 'boolean', default: false },
      iconLeft: { type: 'string', default: '' },
      iconRight: { type: 'string', default: 'arrow-right' },
      reverse: { type: 'boolean', default: false },
      frame: { type: 'string', default: 'shadow' },
      bg: { type: 'string', default: 'none' }
    },
    edit: function (props) {
      var a = props.attributes;
      var cls = 'ksg-media-text' + (a.bg === 'none' ? '' : ' is-bg-' + a.bg) + (a.reverse ? ' is-reverse' : '');
      return el(Fragment, null,
        inspector([
          imagePicker(props, 'image', '画像'),
          text(props, 'imageAlt', '画像の代替テキスト'),
          frameSelect(props),
          toggle(props, 'reverse', '画像を右側にする'),
          select(props, 'bg', '背景色', [
            { label: 'なし（白）', value: 'none' },
            { label: 'グレー', value: 'gray' },
            { label: 'ブラック', value: 'dark' }
          ]),
          text(props, 'btnUrl', 'ボタンのURL'),
          toggle(props, 'btnOpenInNew', 'ボタンを新しいタブで開く'),
          iconPickerControl(props, 'iconLeft', 'ボタン左アイコン'),
          iconPickerControl(props, 'iconRight', 'ボタン右アイコン')
        ]),
        el('div', useBlockProps({ className: cls }),
          el('div', { className: 'ksg-media-text__inner' },
            el('div', { className: 'ksg-media-text__media' }, mediaFrame(a.image, a.frame, a.eyebrow)),
            el('div', { className: 'ksg-media-text__body' },
              rich(props, 'eyebrow', 'p', 'ksg-media-text__eyebrow', '小見出し（英字等）'),
              rich(props, 'title', 'h2', 'ksg-media-text__title', 'タイトル'),
              rich(props, 'body', 'div', 'ksg-media-text__text', '本文を入力…'),
              btnPreview(props, 'btnText', 'ksg-btn ksg-btn--primary', 'ボタン（任意）', 'iconLeft', 'iconRight')
            )
          )
        )
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/feature-grid + item */
  registerBlockType('kisaragi/feature-grid', {
    apiVersion: 3,
    title: '機能グリッド',
    description: 'アイコン付き機能・特徴カードのグリッド',
    icon: blockIcon('grid'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      columns: { type: 'number', default: 3 },
      style: { type: 'string', default: 'card' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          columnsSelect(props, 'カラム数', [2, 3, 4]),
          select(props, 'style', 'スタイル', [
            { label: 'カード', value: 'card' },
            { label: 'プレーン（枠なし）', value: 'plain' }
          ])
        ]),
        el('div', useBlockProps({ className: 'ksg-feature-grid is-cols-' + a.columns + ' is-style-' + a.style }),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/feature-item'],
            template: [
              ['kisaragi/feature-item', { icon: 'bolt' }],
              ['kisaragi/feature-item', { icon: 'shield' }],
              ['kisaragi/feature-item', { icon: 'chart' }]
            ],
            templateLock: false,
            orientation: 'horizontal'
          })
        )
      );
    },
    save: function () { return el(InnerBlocks.Content, null); }
  });

  registerBlockType('kisaragi/feature-item', {
    apiVersion: 3,
    title: '機能グリッド項目',
    icon: blockIcon('feature-item'),
    category: 'kisaragi',
    parent: ['kisaragi/feature-grid'],
    attributes: {
      className: { type: 'string', default: '' },
      icon: { type: 'string', default: 'check' },
      iconColor: { type: 'string', default: '' },
      customSvg: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      url: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          iconPickerControl(props, 'icon', 'アイコン'),
          colorControl(props, 'iconColor', 'アイコン色'),
          textarea(props, 'customSvg', '外部アイコン（カスタムSVG / 画像URL）', '設定すると上のアイコンより優先されます'),
          el(TextControl, {
            label: 'リンクURL（任意）',
            help: '設定するとカード全体がリンクになります。',
            value: a.url,
            onChange: function (value) { props.setAttributes({ url: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-feature-item' + (a.url ? ' is-link' : '') }),
          el('span', { className: 'ksg-feature-item__icon' }, customIconPreview(a.customSvg, a.icon, a.iconColor)),
          rich(props, 'title', 'h3', 'ksg-feature-item__title', 'タイトル'),
          rich(props, 'body', 'div', 'ksg-feature-item__body', '説明文'),
          a.url ? el('span', { className: 'ksg-feature-item__more' }, '詳しく見る →') : null
        )
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/check-list */
  registerBlockType('kisaragi/check-list', {
    apiVersion: 3,
    title: 'チェックリスト',
    description: '悩みリスト・できることリスト（ブロック上で項目を追加・編集）',
    icon: blockIcon('check'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      items: { type: 'string', default: '' },
      style: { type: 'string', default: 'check' },
      columns: { type: 'number', default: 1 }
    },
    edit: function (props) {
      var a = props.attributes;
      var lines = rawLines(a.items);
      return el(Fragment, null,
        inspector([
          select(props, 'style', 'マーク', [
            { label: 'チェック', value: 'check' },
            { label: 'バツ（悩みリスト）', value: 'cross' }
          ]),
          columnsSelect(props, 'カラム数', [1, 2])
        ]),
        el('div', useBlockProps({ className: 'ksg-check-list is-style-' + a.style }),
          rich(props, 'title', 'div', 'ksg-check-list__title', 'リストのタイトル（任意）'),
          el('ul', { className: 'ksg-check-list__items is-cols-' + a.columns },
            lines.map(function (item, index) {
              return lineRow(props, 'items', index, item,
                el('span', { className: 'ksg-check-list__mark' }, iconSvg(a.style === 'cross' ? 'cross' : 'check')));
            })),
          lineAddButton(props, 'items')
        )
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/stats + item */
  registerBlockType('kisaragi/stats', {
    apiVersion: 3,
    title: '数字スタッツ',
    description: '実績・数字を大きく見せるグリッド',
    icon: blockIcon('chart'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      columns: { type: 'number', default: 4 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector(columnsSelect(props, 'カラム数', [2, 3, 4])),
        el('div', useBlockProps({ className: 'ksg-stats is-cols-' + a.columns }),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/stat-item'],
            template: [
              ['kisaragi/stat-item', {}],
              ['kisaragi/stat-item', {}],
              ['kisaragi/stat-item', {}],
              ['kisaragi/stat-item', {}]
            ],
            templateLock: false,
            orientation: 'horizontal'
          })
        )
      );
    },
    save: function () { return el(InnerBlocks.Content, null); }
  });

  registerBlockType('kisaragi/stat-item', {
    apiVersion: 3,
    title: '数字スタッツ項目',
    icon: blockIcon('stat-item'),
    category: 'kisaragi',
    parent: ['kisaragi/stats'],
    attributes: {
      className: { type: 'string', default: '' },
      value: { type: 'string', default: '' },
      unit: { type: 'string', default: '' },
      label: { type: 'string', default: '' }
    },
    edit: function (props) {
      return el('div', useBlockProps({ className: 'ksg-stat-item' }),
        el('div', { className: 'ksg-stat-item__value' },
          rich(props, 'value', 'span', '', '数値'),
          rich(props, 'unit', 'span', 'ksg-stat-item__unit', '単位')
        ),
        rich(props, 'label', 'div', 'ksg-stat-item__label', 'ラベル')
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/pricing + item */
  registerBlockType('kisaragi/pricing', {
    apiVersion: 3,
    title: '料金表',
    description: 'プラン比較の料金カードグリッド',
    icon: blockIcon('yen'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      columns: { type: 'number', default: 3 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector(columnsSelect(props, 'カラム数', [2, 3, 4])),
        el('div', useBlockProps({ className: 'ksg-pricing is-cols-' + a.columns }),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/pricing-item'],
            template: [
              ['kisaragi/pricing-item', {}],
              ['kisaragi/pricing-item', { highlight: true }],
              ['kisaragi/pricing-item', {}]
            ],
            templateLock: false,
            orientation: 'horizontal'
          })
        )
      );
    },
    save: function () { return el(InnerBlocks.Content, null); }
  });

  registerBlockType('kisaragi/pricing-item', {
    apiVersion: 3,
    title: '料金プラン',
    icon: blockIcon('pricing-item'),
    category: 'kisaragi',
    parent: ['kisaragi/pricing'],
    attributes: {
      className: { type: 'string', default: '' },
      name: { type: 'string', default: '' },
      price: { type: 'string', default: '' },
      period: { type: 'string', default: '' },
      features: { type: 'string', default: '' },
      btnText: { type: 'string', default: '' },
      btnUrl: { type: 'string', default: '' },
      iconLeft: { type: 'string', default: '' },
      iconRight: { type: 'string', default: 'arrow-right' },
      highlight: { type: 'boolean', default: false },
      badge: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      var lines = rawLines(a.features);
      return el(Fragment, null,
        inspector([
          toggle(props, 'highlight', '強調表示（ダーク背景）'),
          text(props, 'badge', 'バッジ（例: おすすめ）'),
          text(props, 'btnUrl', 'ボタンのURL'),
          iconPickerControl(props, 'iconLeft', 'ボタン左アイコン'),
          iconPickerControl(props, 'iconRight', 'ボタン右アイコン')
        ]),
        el('div', useBlockProps({ className: 'ksg-pricing-item' + (a.highlight ? ' is-highlight' : '') }),
          hasText(a.badge) ? el('span', { className: 'ksg-pricing-item__badge' },
            String(a.badge).replace(/<[^>]*>/g, '')) : null,
          rich(props, 'name', 'h3', 'ksg-pricing-item__name', 'プラン名'),
          el('div', { className: 'ksg-pricing-item__price' },
            rich(props, 'price', 'span', '', '価格'),
            rich(props, 'period', 'span', 'ksg-pricing-item__period', '期間')
          ),
          el('ul', { className: 'ksg-pricing-item__features' },
            lines.map(function (feature, index) {
              return lineRow(props, 'features', index, feature,
                el('span', { className: 'ksg-pricing-item__check' }, iconSvg('check')));
            })),
          lineAddButton(props, 'features'),
          btnPreview(props, 'btnText',
            'ksg-btn ksg-btn--block ' + (a.highlight ? 'ksg-btn--primary' : 'ksg-btn--outline'),
            'ボタン（任意）', 'iconLeft', 'iconRight')
        )
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/voice */
  registerBlockType('kisaragi/voice', {
    apiVersion: 3,
    title: 'お客様の声カード',
    description: '星評価・コメント・名前の声カード',
    icon: blockIcon('quote'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      quote: { type: 'string', default: '' },
      name: { type: 'string', default: '' },
      role: { type: 'string', default: '' },
      image: { type: 'string', default: '' },
      rating: { type: 'number', default: 5 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          el(RangeControl, {
            label: '星評価（0で非表示）', value: a.rating, min: 0, max: 5,
            onChange: function (value) { props.setAttributes({ rating: value }); }
          }),
          imagePicker(props, 'image', '顔写真（任意）')
        ]),
        el('figure', useBlockProps({ className: 'ksg-voice-card' }),
          a.rating > 0 ? el('div', { className: 'ksg-voice-card__stars' },
            el('span', { className: 'ksg-stars' }, '★'.repeat(a.rating) + '☆'.repeat(5 - a.rating))) : null,
          rich(props, 'quote', 'blockquote', 'ksg-voice-card__quote', 'お客様の声を入力…'),
          el('figcaption', { className: 'ksg-voice-card__person' },
            el('span', { className: 'ksg-voice-card__avatar' },
              a.image ? el('img', { src: a.image, alt: '' })
                : (hasText(a.name) ? String(a.name).replace(/<[^>]*>/g, '').charAt(0) : 'K')),
            el('span', { className: 'ksg-voice-card__meta' },
              rich(props, 'name', 'span', 'ksg-voice-card__name', '名前'),
              rich(props, 'role', 'span', 'ksg-voice-card__role', '肩書き・属性')
            )
          )
        )
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/timeline + item */
  registerBlockType('kisaragi/timeline', {
    apiVersion: 3,
    title: 'タイムライン',
    description: '沿革・導入の流れの縦型タイムライン',
    icon: blockIcon('clock'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' }
    },
    edit: function (props) {
      return el('div', useBlockProps({ className: 'ksg-timeline' }),
        el(InnerBlocks, {
          allowedBlocks: ['kisaragi/timeline-item'],
          template: [
            ['kisaragi/timeline-item', {}],
            ['kisaragi/timeline-item', {}],
            ['kisaragi/timeline-item', {}]
          ],
          templateLock: false
        })
      );
    },
    save: function () { return el(InnerBlocks.Content, null); }
  });

  registerBlockType('kisaragi/timeline-item', {
    apiVersion: 3,
    title: 'タイムライン項目',
    icon: blockIcon('timeline-item'),
    category: 'kisaragi',
    parent: ['kisaragi/timeline'],
    attributes: {
      className: { type: 'string', default: '' },
      date: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' }
    },
    edit: function (props) {
      return el('div', useBlockProps({ className: 'ksg-timeline-item' }),
        el('span', { className: 'ksg-timeline-item__dot', 'aria-hidden': true }),
        rich(props, 'date', 'div', 'ksg-timeline-item__date', '日付'),
        rich(props, 'title', 'h3', 'ksg-timeline-item__title', 'タイトル'),
        rich(props, 'body', 'div', 'ksg-timeline-item__body', '説明文')
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/card-link */
  registerBlockType('kisaragi/card-link', {
    apiVersion: 3,
    title: 'カードリンク',
    description: 'デモ・事例紹介の画像付きリンクカード',
    icon: blockIcon('card-link'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      image: { type: 'string', default: '' },
      badge: { type: 'string', default: '' },
      title: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      url: { type: 'string', default: '' },
      linkText: { type: 'string', default: '' },
      openInNew: { type: 'boolean', default: false }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          imagePicker(props, 'image', '画像（スクリーンショット等）'),
          text(props, 'badge', 'バッジ（例: デモ01）'),
          text(props, 'url', 'リンクURL'),
          toggle(props, 'openInNew', '新しいタブで開く')
        ]),
        el('div', useBlockProps({ className: 'ksg-card-link' }),
          el('span', { className: 'ksg-card-link__media' },
            a.image ? el('img', { src: a.image, alt: '' }) : mediaPlaceholder(''),
            hasText(a.badge) ? el('span', { className: 'ksg-card-link__badge' },
              String(a.badge).replace(/<[^>]*>/g, '')) : null
          ),
          el('span', { className: 'ksg-card-link__body' },
            rich(props, 'title', 'span', 'ksg-card-link__title', 'タイトル'),
            rich(props, 'body', 'span', 'ksg-card-link__text', '説明文'),
            rich(props, 'linkText', 'span', 'ksg-card-link__more', 'リンクテキスト')
          )
        )
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/menu-list + item */
  registerBlockType('kisaragi/menu-list', {
    apiVersion: 3,
    title: 'メニューリスト',
    description: '飲食店メニュー（品名…価格のリーダー線）',
    icon: blockIcon('menu-list'),
    category: 'kisaragi',
    supports: { align: ['wide', 'full'] },
    attributes: {
      className: { type: 'string', default: '' },
      align: { type: 'string', default: '' },
      columns: { type: 'number', default: 1 }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector(columnsSelect(props, 'カラム数', [1, 2])),
        el('div', useBlockProps({ className: 'ksg-menu-list is-cols-' + a.columns }),
          el(InnerBlocks, {
            allowedBlocks: ['kisaragi/menu-item'],
            template: [
              ['kisaragi/menu-item', {}],
              ['kisaragi/menu-item', {}],
              ['kisaragi/menu-item', {}]
            ],
            templateLock: false
          })
        )
      );
    },
    save: function () { return el(InnerBlocks.Content, null); }
  });

  registerBlockType('kisaragi/menu-item', {
    apiVersion: 3,
    title: 'メニュー項目',
    icon: blockIcon('menu-item'),
    category: 'kisaragi',
    parent: ['kisaragi/menu-list'],
    attributes: {
      className: { type: 'string', default: '' },
      name: { type: 'string', default: '' },
      price: { type: 'string', default: '' },
      body: { type: 'string', default: '' },
      image: { type: 'string', default: '' },
      badge: { type: 'string', default: '' }
    },
    edit: function (props) {
      var a = props.attributes;
      return el(Fragment, null,
        inspector([
          imagePicker(props, 'image', '料理写真（任意）'),
          text(props, 'badge', 'バッジ（例: 人気No.1）')
        ]),
        el('div', useBlockProps({ className: 'ksg-menu-item' }),
          a.image ? el('span', { className: 'ksg-menu-item__thumb' }, el('img', { src: a.image, alt: '' })) : null,
          el('div', { className: 'ksg-menu-item__main' },
            el('div', { className: 'ksg-menu-item__head' },
              rich(props, 'name', 'h3', 'ksg-menu-item__name', '品名'),
              hasText(a.badge) ? el('span', { className: 'ksg-menu-item__badge' },
                String(a.badge).replace(/<[^>]*>/g, '')) : null,
              el('span', { className: 'ksg-menu-item__leader', 'aria-hidden': true }),
              rich(props, 'price', 'span', 'ksg-menu-item__price', '価格')
            ),
            rich(props, 'body', 'div', 'ksg-menu-item__body', '説明文')
          )
        )
      );
    },
    save: function () { return null; }
  });

  /* kisaragi/icon（アイコン単体） */
  registerBlockType('kisaragi/icon', {
    apiVersion: 3,
    title: 'アイコン',
    description: 'SVGアイコン単体（色・サイズ・背景形状・リンク設定可）',
    icon: blockIcon('sparkle'),
    category: 'kisaragi',
    attributes: {
      className: { type: 'string', default: '' },
      icon: { type: 'string', default: 'star' },
      customSvg: { type: 'string', default: '' },
      color: { type: 'string', default: '' },
      bgColor: { type: 'string', default: '' },
      size: { type: 'number', default: 48 },
      shape: { type: 'string', default: 'none' },
      url: { type: 'string', default: '' },
      align: { type: 'string', default: 'center' }
    },
    edit: function (props) {
      var a = props.attributes;
      var box = a.shape === 'none' ? a.size : Math.round(a.size * 1.9);
      return el(Fragment, null,
        inspector([
          iconPickerControl(props, 'icon', 'アイコン'),
          textarea(props, 'customSvg', '外部アイコン（カスタムSVG / 画像URL）', '設定すると上のアイコンより優先されます'),
          colorControl(props, 'color', 'アイコン色'),
          el(RangeControl, {
            label: 'サイズ（px）', value: a.size, min: 16, max: 160,
            onChange: function (value) { props.setAttributes({ size: value }); }
          }),
          select(props, 'shape', '背景形状', [
            { label: 'なし', value: 'none' },
            { label: '円', value: 'circle' },
            { label: '四角（角丸）', value: 'square' }
          ]),
          a.shape !== 'none' ? colorControl(props, 'bgColor', '背景色', true) : null,
          select(props, 'align', '配置', [
            { label: '左', value: 'left' },
            { label: '中央', value: 'center' },
            { label: '右', value: 'right' }
          ]),
          el(TextControl, {
            label: 'リンクURL（任意）',
            value: a.url,
            onChange: function (value) { props.setAttributes({ url: value }); }
          })
        ]),
        el('div', useBlockProps({ className: 'ksg-icon-block is-align-' + a.align }),
          el('span', {
            className: 'ksg-icon-block__box is-shape-' + a.shape,
            style: {
              width: box + 'px', height: box + 'px',
              background: a.shape !== 'none' && a.bgColor ? a.bgColor : undefined,
              '--ksg-icon-size': a.size + 'px'
            }
          }, customIconPreview(a.customSvg, a.icon, a.color))
        )
      );
    },
    save: function () { return null; }
  });
})(window.wp);
