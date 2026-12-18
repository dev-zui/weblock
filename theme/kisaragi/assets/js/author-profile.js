/* KISARAGI 著者情報：プロフィール画像の選択と著者URLプレビュー。 */
(function () {
  'use strict';

  var selectBtn = document.getElementById('ksg-author-avatar-select');
  var removeBtn = document.getElementById('ksg-author-avatar-remove');
  var idInput = document.getElementById('ksg_avatar_id');
  var preview = document.getElementById('ksg-author-avatar-preview');
  var frame = null;

  if (selectBtn && idInput && preview) {
    selectBtn.addEventListener('click', function () {
      if (!window.wp || !window.wp.media) { return; }
      if (!frame) {
        frame = window.wp.media({
          title: 'プロフィール画像を選択',
          button: { text: 'この画像を使う' },
          library: { type: 'image' },
          multiple: false
        });
        frame.on('select', function () {
          var attachment = frame.state().get('selection').first().toJSON();
          var url = attachment.url;
          if (attachment.sizes) {
            if (attachment.sizes.thumbnail) { url = attachment.sizes.thumbnail.url; }
            else if (attachment.sizes.medium) { url = attachment.sizes.medium.url; }
          }
          idInput.value = attachment.id;
          preview.src = url;
          preview.style.display = 'block';
          if (removeBtn) { removeBtn.style.display = ''; }
        });
      }
      frame.open();
    });
  }

  if (removeBtn && idInput && preview) {
    removeBtn.addEventListener('click', function () {
      idInput.value = '';
      preview.removeAttribute('src');
      preview.style.display = 'none';
      removeBtn.style.display = 'none';
    });
  }

  var slugInput = document.getElementById('ksg_author_slug');
  var urlPreview = document.getElementById('ksg-author-url-preview');
  if (slugInput && urlPreview) {
    var currentSlug = slugInput.getAttribute('data-ksg-current-slug') || '';
    var currentUrl = slugInput.getAttribute('data-ksg-current-url') || '';
    slugInput.addEventListener('input', function () {
      var slug = slugInput.value.trim();
      if (!slug || !currentSlug || currentUrl.indexOf(currentSlug) === -1) {
        urlPreview.textContent = currentUrl;
        return;
      }
      urlPreview.textContent = currentUrl.replace(currentSlug, slug);
    });
  }
})();
