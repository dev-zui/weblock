/**
 * KISARAGI editor link guard.
 * ブロックエディタのキャンバス（iframe）内でボタン・リンクを
 * クリックしてもページ遷移しないようにする。
 * enqueue_block_assets 経由でキャンバス内にも読み込まれる。
 * フロントでは何もしない（editor-styles-wrapper が無いため）。
 */
(function () {
  'use strict';
  function inEditor(el) {
    return el && el.closest && el.closest('.editor-styles-wrapper');
  }
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (a && inEditor(a)) {
      e.preventDefault();
    }
  }, true);
  document.addEventListener('submit', function (e) {
    if (inEditor(e.target)) {
      e.preventDefault();
    }
  }, true);
})();
