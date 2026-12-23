(function () {
  'use strict';

  /* テーマカラー・プリセット */
  var colorPresets = {
    red:    { main: '#c80100', sub: '#111111', link: '#c80100' },
    black:  { main: '#111111', sub: '#111111', link: '#111111' },
    blue:   { main: '#1d4ed8', sub: '#0f172a', link: '#1d4ed8' },
    green:  { main: '#0a7d42', sub: '#14261c', link: '#0a7d42' },
    orange: { main: '#ea580c', sub: '#1c1410', link: '#ea580c' },
    pink:   { main: '#db2777', sub: '#26121c', link: '#db2777' }
  };
  wp.customize('ksg_color_preset', function (setting) {
    setting.bind(function (value) {
      var preset = colorPresets[value];
      if (!preset) { return; }
      wp.customize('ksg_main_color').set(preset.main);
      wp.customize('ksg_sub_color').set(preset.sub);
      wp.customize('ksg_link_color').set(preset.link);
    });
  });

  /*
   * デザインプリセット: 関連設定の推奨値を一括で切り替える。
   * プリセットは「土台」であり、適用後は各設定で個別に微調整できる
   * （個別設定が優先される）。color_preset は先に設定し、その後で
   * 個別カラーを上書きすることで、カラープリセット側の反映と競合しない。
   */
  var designPresets = {
    standard: {
      ksg_color_preset: 'red',
      ksg_main_color: '#c80100', ksg_sub_color: '#111111', ksg_text_color: '#222222',
      ksg_bg_color: '#ffffff', ksg_link_color: '#c80100',
      ksg_body_font: 'system', ksg_heading_font: 'system', ksg_heading_weight: '700',
      ksg_font_size: 16, ksg_line_height: '1.85', ksg_content_width: 800,
      ksg_sidebar_position: 'right', ksg_h2_style: 'border', ksg_radius: 8,
      ksg_header_layout: 'left', ksg_header_bg: '#ffffff', ksg_header_text: '#111111',
      ksg_footer_bg: '#111111', ksg_footer_text: '#f5f5f5',
      ksg_top_layout: 'card', ksg_top_columns: 3,
      ksg_corp_topbar_show: false, ksg_company_show: false
    },
    corporate: {
      ksg_color_preset: 'custom',
      ksg_main_color: '#14509e', ksg_sub_color: '#10243e', ksg_text_color: '#26313d',
      ksg_bg_color: '#ffffff', ksg_link_color: '#14509e',
      ksg_body_font: 'noto-sans', ksg_heading_font: 'noto-sans', ksg_heading_weight: '700',
      ksg_font_size: 16, ksg_line_height: '1.75', ksg_content_width: 840,
      ksg_sidebar_position: 'right', ksg_h2_style: 'underline', ksg_radius: 4,
      ksg_header_layout: 'corporate', ksg_header_bg: '#ffffff', ksg_header_text: '#10243e',
      ksg_footer_bg: '#10243e', ksg_footer_text: '#eef3f8',
      ksg_top_layout: 'news', ksg_top_columns: 3,
      ksg_topbar_show: false,
      ksg_corp_topbar_show: true, ksg_company_show: true
    },
    minimal: {
      ksg_color_preset: 'black',
      ksg_main_color: '#111111', ksg_sub_color: '#111111', ksg_text_color: '#333333',
      ksg_bg_color: '#ffffff', ksg_link_color: '#111111',
      ksg_body_font: 'system', ksg_heading_font: 'system', ksg_heading_weight: '500',
      ksg_font_size: 16, ksg_line_height: '2.0', ksg_content_width: 720,
      ksg_sidebar_position: 'none', ksg_h2_style: 'simple', ksg_radius: 0,
      ksg_header_layout: 'left', ksg_header_bg: '#ffffff', ksg_header_text: '#111111',
      ksg_footer_bg: '#ffffff', ksg_footer_text: '#111111',
      ksg_top_layout: 'text', ksg_top_columns: 2,
      ksg_corp_topbar_show: false, ksg_company_show: false
    },
    magazine: {
      ksg_color_preset: 'red',
      ksg_main_color: '#b91c1c', ksg_sub_color: '#171717', ksg_text_color: '#222222',
      ksg_bg_color: '#fffbf5', ksg_link_color: '#b91c1c',
      ksg_body_font: 'noto-sans', ksg_heading_font: 'shippori', ksg_heading_weight: '700',
      ksg_font_size: 16, ksg_line_height: '1.75', ksg_content_width: 800,
      ksg_sidebar_position: 'right', ksg_h2_style: 'fill', ksg_radius: 2,
      ksg_header_layout: 'nav-below', ksg_header_bg: '#171717', ksg_header_text: '#ffffff',
      ksg_footer_bg: '#171717', ksg_footer_text: '#f5f5f5',
      ksg_top_layout: 'thumb-large', ksg_top_columns: 3,
      ksg_corp_topbar_show: false, ksg_company_show: false
    },
    landing: {
      ksg_color_preset: 'custom',
      ksg_main_color: '#ea580c', ksg_sub_color: '#10243e', ksg_text_color: '#222222',
      ksg_bg_color: '#ffffff', ksg_link_color: '#10243e',
      ksg_body_font: 'noto-sans', ksg_heading_font: 'noto-sans', ksg_heading_weight: '700',
      ksg_font_size: 16, ksg_line_height: '1.8', ksg_content_width: 800,
      ksg_sidebar_position: 'none', ksg_h2_style: 'underline', ksg_radius: 16,
      ksg_header_layout: 'left', ksg_header_bg: '#ffffff', ksg_header_text: '#10243e',
      ksg_header_sticky: true,
      ksg_footer_bg: '#10243e', ksg_footer_text: '#eef3f8',
      ksg_top_layout: 'card', ksg_top_columns: 3,
      ksg_topbar_show: false,
      ksg_corp_topbar_show: false, ksg_company_show: false
    }
  };
  wp.customize('ksg_design_preset', function (setting) {
    setting.bind(function (value) {
      var preset = designPresets[value];
      if (!preset) { return; }
      Object.keys(preset).forEach(function (id) {
        if (wp.customize.has(id)) {
          wp.customize(id).set(preset[id]);
        }
      });
    });
  });

  /* アイコンピッカー（スマホ固定フッター／PC追従ボタン） */
  document.addEventListener('click', function (e) {
    var picker = e.target.closest ? e.target.closest('[data-ksg-icon-picker]') : null;
    if (!picker) { return; }
    var input = picker.querySelector('[data-ksg-icon-input]');
    var panel = picker.querySelector('[data-ksg-icon-panel]');
    var preview = picker.querySelector('[data-ksg-icon-preview]');
    var name = picker.querySelector('[data-ksg-icon-name]');
    function setValue(value, label, svgHtml) {
      input.value = value;
      input.dispatchEvent(new Event('change', { bubbles: true }));
      if (name) { name.textContent = label; }
      if (preview) { preview.innerHTML = svgHtml || ''; }
      picker.querySelectorAll('[data-ksg-icon-value]').forEach(function (btn) {
        btn.classList.toggle('is-selected', btn.getAttribute('data-ksg-icon-value') === value);
      });
    }
    if (e.target.closest('[data-ksg-icon-toggle]')) {
      panel.hidden = !panel.hidden;
      return;
    }
    if (e.target.closest('[data-ksg-icon-clear]')) {
      setValue('', 'なし', '');
      return;
    }
    var item = e.target.closest('[data-ksg-icon-value]');
    if (item) {
      setValue(item.getAttribute('data-ksg-icon-value'), item.getAttribute('data-ksg-icon-label'), item.innerHTML);
      panel.hidden = true;
    }
  });
  document.addEventListener('input', function (e) {
    if (!e.target.matches || !e.target.matches('[data-ksg-icon-search]')) { return; }
    var picker = e.target.closest('[data-ksg-icon-picker]');
    var q = e.target.value.trim().toLowerCase();
    picker.querySelectorAll('[data-ksg-icon-value]').forEach(function (btn) {
      var label = (btn.getAttribute('data-ksg-icon-label') || '').toLowerCase();
      var value = btn.getAttribute('data-ksg-icon-value') || '';
      btn.style.display = (!q || label.indexOf(q) !== -1 || value.indexOf(q) !== -1) ? '' : 'none';
    });
  });
})();

/* レンジコントロール: スライダーと数値入力を相互に同期する */
( function ( $ ) {
	$( document ).on( 'input change', '.ksg-range-wrap input[type="range"]', function () {
		$( this ).closest( '.ksg-range-wrap' ).find( '.ksg-range-num' ).val( $( this ).val() );
	} );
	$( document ).on( 'input change', '.ksg-range-num', function () {
		var $range = $( this ).closest( '.ksg-range-wrap' ).find( 'input[type="range"]' );
		$range.val( $( this ).val() ).trigger( 'input' ).trigger( 'change' );
	} );
} )( jQuery );
