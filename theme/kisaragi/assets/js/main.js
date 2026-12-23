/**
 * KISARAGI front-end script (no jQuery).
 *
 * Pjax有効時は #ksg-main を差し替えて initContent() を再実行する。
 * 各初期化は data-ksg-init-* フラグで冪等にしてあり、二重初期化しない。
 */
(function () {
  'use strict';

  var config = window.kisaragiConfig || {};

  /* ---------------- Drawer / Search / Header（ページ共通・1回だけ） ---------------- */
  var drawer = document.querySelector('[data-ksg-drawer]');
  var overlay = document.querySelector('[data-ksg-drawer-overlay]');
  var openBtn = document.querySelector('[data-ksg-drawer-open]');
  var closeBtn = document.querySelector('[data-ksg-drawer-close]');

  function openDrawer() {
    if (!drawer) { return; }
    drawer.classList.add('is-open');
    if (overlay) { overlay.classList.add('is-open'); }
    document.body.classList.add('ksg-no-scroll');
    document.body.classList.add('ksg-drawer-open');
    if (openBtn) { openBtn.setAttribute('aria-expanded', 'true'); }
    if (closeBtn) { closeBtn.focus(); }
  }
  function closeDrawer() {
    if (!drawer) { return; }
    drawer.classList.remove('is-open');
    if (overlay) { overlay.classList.remove('is-open'); }
    document.body.classList.remove('ksg-no-scroll');
    document.body.classList.remove('ksg-drawer-open');
    if (openBtn) {
      openBtn.setAttribute('aria-expanded', 'false');
      openBtn.focus();
    }
  }
  if (openBtn) { openBtn.addEventListener('click', openDrawer); }
  if (closeBtn) { closeBtn.addEventListener('click', closeDrawer); }
  if (overlay) { overlay.addEventListener('click', closeDrawer); }

  /* ドロワー内サブメニュー開閉（親リンクは遷移のまま、ボタンで開閉） */
  var drawerList = drawer ? drawer.querySelector('.ksg-drawer__list') : null;
  if (drawerList) {
    var drawerParents = drawerList.querySelectorAll(':scope > li.menu-item-has-children');
    if (drawerParents.length) {
      drawerList.classList.add('is-enhanced');
      drawerParents.forEach(function (li, index) {
        var sub = li.querySelector(':scope > .sub-menu');
        if (!sub) { return; }
        if (!sub.id) { sub.id = 'ksg-drawer-submenu-' + (index + 1); }
        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'ksg-drawer__toggle';
        toggle.setAttribute('aria-controls', sub.id);
        var startsOpen = li.classList.contains('current-menu-ancestor') ||
          li.classList.contains('current-menu-parent') ||
          li.classList.contains('current-menu-item') ||
          !!sub.querySelector('.current-menu-item');
        function syncToggle() {
          var open = li.classList.contains('is-open');
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
          toggle.setAttribute('aria-label', open ? '子メニューを閉じる' : '子メニューを開く');
        }
        if (startsOpen) { li.classList.add('is-open'); }
        syncToggle();
        toggle.addEventListener('click', function () {
          li.classList.toggle('is-open');
          syncToggle();
        });
        li.insertBefore(toggle, sub);
      });
    }
  }

  /* グローバルナビ: ドロップダウンが画面右端からはみ出す場合は右寄せに反転 */
  document.querySelectorAll('.ksg-nav__list > li.menu-item-has-children').forEach(function (li) {
    var sub = li.querySelector(':scope > .sub-menu');
    if (!sub) { return; }
    function flipIfNeeded() {
      li.classList.remove('is-flip');
      var rect = sub.getBoundingClientRect();
      if (rect.right > window.innerWidth - 16) { li.classList.add('is-flip'); }
    }
    li.addEventListener('pointerenter', flipIfNeeded);
    li.addEventListener('focusin', flipIfNeeded);
  });

  var searchOverlay = document.querySelector('[data-ksg-search-overlay]');
  var searchOpen = document.querySelector('[data-ksg-search-open]');
  function openSearch() {
    if (!searchOverlay) { return; }
    searchOverlay.hidden = false;
    searchOverlay.classList.add('is-open');
    var input = searchOverlay.querySelector('input[type="search"]');
    if (input) { input.focus(); }
  }
  function closeSearch() {
    if (!searchOverlay) { return; }
    searchOverlay.classList.remove('is-open');
    searchOverlay.hidden = true;
  }
  if (searchOpen) { searchOpen.addEventListener('click', openSearch); }
  if (searchOverlay) {
    searchOverlay.addEventListener('click', function (event) {
      if (event.target === searchOverlay) { closeSearch(); }
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeDrawer();
      closeSearch();
    }
  });

  var header = document.getElementById('ksg-header');
  var backToTop = document.querySelector('[data-ksg-backtotop]');
  var spMenuScroll = document.body.classList.contains('ksg-spmenu-scroll');
  function onScroll() {
    var y = window.scrollY || 0;
    if (header) { header.classList.toggle('is-scrolled', y > 8); }
    if (backToTop) { backToTop.classList.toggle('is-visible', y > 600); }
    if (spMenuScroll) { document.body.classList.toggle('is-scrolled', y > 80); }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (backToTop) {
    backToTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: document.body.classList.contains('ksg-no-smooth-scroll') ? 'auto' : 'smooth' });
    });
  }

  /* ---------------- Copy link（イベント委譲・1回だけ） ---------------- */
  document.addEventListener('click', function (event) {
    var button = event.target.closest ? event.target.closest('[data-ksg-copy]') : null;
    if (!button) { return; }
    var url = button.getAttribute('data-ksg-copy');
    var original = button.textContent;
    function done() {
      button.textContent = 'コピーしました';
      window.setTimeout(function () { button.textContent = original; }, 2000);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(done).catch(function () {});
    } else {
      var textarea = document.createElement('textarea');
      textarea.value = url;
      document.body.appendChild(textarea);
      textarea.select();
      try { document.execCommand('copy'); done(); } catch (e) { /* noop */ }
      document.body.removeChild(textarea);
    }
  });

  /* ---------------- 計測（クリックは委譲、表示はObserver） ---------------- */
  var trackObserver = null;
  function sendTrack(type, id, eventName, pattern) {
    if (!config.tracking || !config.ajaxUrl || !type || !id) { return; }
    var body = new FormData();
    body.append('action', 'kisaragi_track');
    body.append('track_type', type);
    body.append('track_id', id);
    body.append('track_event', eventName);
    if (pattern) { body.append('track_pattern', pattern); }
    if (navigator.sendBeacon && navigator.sendBeacon(config.ajaxUrl, body)) {
      return;
    }
    if (window.fetch) {
      window.fetch(config.ajaxUrl, { method: 'POST', body: body, keepalive: true, credentials: 'same-origin' }).catch(function () {});
    }
  }
  if (config.tracking && config.ajaxUrl) {
    document.addEventListener('click', function (event) {
      if (!event.target.closest) { return; }
      var element = event.target.closest('[data-ksg-track-type]');
      if (!element) { return; }
      if (event.target.closest('a, button')) {
        sendTrack(
          element.getAttribute('data-ksg-track-type'),
          element.getAttribute('data-ksg-track-id'),
          'click',
          element.getAttribute('data-ksg-track-pattern') || ''
        );
      }
    }, true);
    if ('IntersectionObserver' in window) {
      trackObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var element = entry.target;
            trackObserver.unobserve(element);
            if (!element.dataset.ksgTrackViewSent) {
              element.dataset.ksgTrackViewSent = '1';
              sendTrack(
                element.getAttribute('data-ksg-track-type'),
                element.getAttribute('data-ksg-track-id'),
                'view',
                element.getAttribute('data-ksg-track-pattern') || ''
              );
            }
          }
        });
      }, { threshold: 0.25 });
    }
  }

  /* ---------------- コンテンツ初期化（Pjax遷移後に再実行） ---------------- */
  var cleanups = []; // { element, destroy } スライダーのタイマー等の後始末

  function initTabs(root) {
    root.querySelectorAll('[data-ksg-tabs]').forEach(function (tabs, tabsIndex) {
      if (tabs.dataset.ksgInitTabs) { return; }
      var items = Array.prototype.slice.call(tabs.children).filter(function (child) {
        return child.classList && child.classList.contains('ksg-tab-item');
      });
      if (items.length < 2) { return; }
      tabs.dataset.ksgInitTabs = '1';
      var nav = document.createElement('div');
      nav.className = 'ksg-tabs__nav';
      nav.setAttribute('role', 'tablist');
      var uid = 'ksg-tab-' + Math.random().toString(36).slice(2, 8) + '-' + tabsIndex;
      var buttons = items.map(function (item, index) {
        var label = item.getAttribute('data-ksg-tab-label') || ('タブ' + (index + 1));
        var title = item.querySelector('.ksg-tab-item__title');
        if (title) { title.hidden = true; }
        item.setAttribute('role', 'tabpanel');
        item.id = item.id || uid + '-' + index;
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'ksg-tabs__tab';
        button.textContent = label;
        button.setAttribute('role', 'tab');
        button.setAttribute('aria-controls', item.id);
        button.addEventListener('click', function () { activate(index); });
        button.addEventListener('keydown', function (event) {
          if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            var next = (index + (event.key === 'ArrowRight' ? 1 : -1) + items.length) % items.length;
            activate(next);
            buttons[next].focus();
          }
        });
        nav.appendChild(button);
        return button;
      });
      function activate(active) {
        items.forEach(function (item, index) {
          item.hidden = index !== active;
          buttons[index].classList.toggle('is-active', index === active);
          buttons[index].setAttribute('aria-selected', index === active ? 'true' : 'false');
          buttons[index].tabIndex = index === active ? 0 : -1;
        });
      }
      tabs.insertBefore(nav, items[0]);
      tabs.classList.add('is-js');
      activate(0);
    });
  }

  function initAbTests(root) {
    root.querySelectorAll('[data-ksg-ab-test]').forEach(function (test) {
      if (test.dataset.ksgInitAb) { return; }
      var items = Array.prototype.slice.call(test.children).filter(function (child) {
        return child.classList && child.classList.contains('ksg-ab-item');
      });
      if (!items.length) { return; }
      test.dataset.ksgInitAb = '1';
      var testId = test.getAttribute('data-ksg-ab-test') || '';
      var days = parseInt(test.getAttribute('data-ksg-ab-days') || '30', 10);
      var cookieName = 'ksg_ab_' + testId.replace(/[^a-zA-Z0-9_-]/g, '');
      var chosen = -1;
      if (days > 0) {
        var match = document.cookie.match(new RegExp('(?:^|; )' + cookieName + '=([^;]*)'));
        if (match) {
          var saved = decodeURIComponent(match[1]);
          items.forEach(function (item, index) {
            if ((item.getAttribute('data-ksg-ab-label') || String(index)) === saved) { chosen = index; }
          });
        }
      }
      if (chosen < 0) {
        var total = 0;
        items.forEach(function (item) { total += Math.max(1, parseInt(item.getAttribute('data-ksg-ab-weight') || '1', 10) || 1); });
        var roll = Math.random() * total;
        chosen = items.length - 1;
        for (var i = 0; i < items.length; i++) {
          roll -= Math.max(1, parseInt(items[i].getAttribute('data-ksg-ab-weight') || '1', 10) || 1);
          if (roll < 0) { chosen = i; break; }
        }
        if (days > 0 && testId) {
          var label = items[chosen].getAttribute('data-ksg-ab-label') || String(chosen);
          var expires = new Date(Date.now() + days * 86400000).toUTCString();
          document.cookie = cookieName + '=' + encodeURIComponent(label) + '; expires=' + expires + '; path=/; SameSite=Lax';
        }
      }
      items.forEach(function (item, index) {
        item.hidden = index !== chosen;
        if (index === chosen && testId) {
          item.setAttribute('data-ksg-track-type', 'ab');
          item.setAttribute('data-ksg-track-id', testId);
          item.setAttribute('data-ksg-track-pattern', item.getAttribute('data-ksg-ab-label') || String(index));
        }
      });
      test.classList.add('is-ready');
    });
  }

  function initPostTabs(root) {
    root.querySelectorAll('[data-ksg-post-tabs]').forEach(function (wrap) {
      if (wrap.dataset.ksgInitPostTabs) { return; }
      var buttons = Array.prototype.slice.call(wrap.querySelectorAll('[data-ksg-post-tab]'));
      var panels = Array.prototype.slice.call(wrap.querySelectorAll('[data-ksg-post-panel]'));
      if (buttons.length < 2 || panels.length < 2) { return; }
      wrap.dataset.ksgInitPostTabs = '1';
      function activate(active) {
        buttons.forEach(function (button, index) {
          button.classList.toggle('is-active', index === active);
          button.setAttribute('aria-selected', index === active ? 'true' : 'false');
          button.tabIndex = index === active ? 0 : -1;
        });
        panels.forEach(function (panel, index) { panel.hidden = index !== active; });
      }
      buttons.forEach(function (button, index) {
        button.addEventListener('click', function () { activate(index); });
        button.addEventListener('keydown', function (event) {
          if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            var next = (index + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length;
            activate(next);
            buttons[next].focus();
          }
        });
      });
      wrap.classList.add('is-js');
      activate(0);
    });
  }

  function initSliders(root) {
    root.querySelectorAll('[data-ksg-slider]').forEach(function (slider) {
      if (slider.dataset.ksgInitSlider) { return; }
      var track = slider.querySelector('.ksg-slider__track');
      var slides = track ? Array.prototype.slice.call(track.children) : [];
      if (!track || slides.length < 2) { return; }
      slider.dataset.ksgInitSlider = '1';
      var prev = slider.querySelector('[data-ksg-slider-prev]');
      var next = slider.querySelector('[data-ksg-slider-next]');
      var dotsWrap = slider.querySelector('[data-ksg-slider-dots]');
      var index = 0;
      var timer = null;
      function perView() {
        if (slider.getAttribute('data-per-view') === '1') { return 1; }
        var width = slider.clientWidth || window.innerWidth;
        if (width <= 640) { return 1; }
        if (width <= 1024) { return 2; }
        return 3;
      }
      function maxIndex() { return Math.max(0, slides.length - perView()); }
      function renderDots() {
        if (!dotsWrap) { return; }
        dotsWrap.innerHTML = '';
        for (var i = 0; i <= maxIndex(); i++) {
          (function (dotIndex) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'ksg-slider__dot' + (dotIndex === index ? ' is-active' : '');
            dot.setAttribute('aria-label', (dotIndex + 1) + '番目へ');
            dot.addEventListener('click', function () { go(dotIndex); restart(); });
            dotsWrap.appendChild(dot);
          })(i);
        }
      }
      function go(target) {
        index = Math.max(0, Math.min(maxIndex(), target));
        var slideWidth = slides[0].getBoundingClientRect().width;
        var gap = parseFloat(window.getComputedStyle(track).columnGap || '0') || 0;
        track.style.transform = 'translateX(' + (-index * (slideWidth + gap)) + 'px)';
        renderDots();
      }
      function step(direction) {
        var target = index + direction;
        if (target > maxIndex()) { target = 0; }
        if (target < 0) { target = maxIndex(); }
        go(target);
      }
      function stop() { if (timer) { window.clearInterval(timer); timer = null; } }
      function restart() {
        stop();
        if (slider.getAttribute('data-autoplay') !== '1') { return; }
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        var interval = parseInt(slider.getAttribute('data-interval') || '5000', 10) || 5000;
        timer = window.setInterval(function () { step(1); }, interval);
      }
      function onResize() { go(index); }
      if (prev) { prev.addEventListener('click', function () { step(-1); restart(); }); }
      if (next) { next.addEventListener('click', function () { step(1); restart(); }); }
      slider.addEventListener('mouseenter', stop);
      slider.addEventListener('mouseleave', restart);
      slider.addEventListener('focusin', stop);
      slider.addEventListener('focusout', restart);
      var startX = null;
      slider.addEventListener('touchstart', function (event) {
        startX = event.touches[0].clientX;
        stop();
      }, { passive: true });
      slider.addEventListener('touchend', function (event) {
        if (startX === null) { return; }
        var dx = event.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 40) { step(dx < 0 ? 1 : -1); }
        startX = null;
        restart();
      }, { passive: true });
      window.addEventListener('resize', onResize);
      cleanups.push({
        element: slider,
        destroy: function () {
          stop();
          window.removeEventListener('resize', onResize);
        }
      });
      slider.classList.add('is-js');
      go(0);
      restart();
    });
  }

  function initTracking(root) {
    if (!config.tracking || !config.ajaxUrl) { return; }
    root.querySelectorAll('[data-ksg-track-type]').forEach(function (element) {
      if (element.dataset.ksgTrackViewInit) { return; }
      element.dataset.ksgTrackViewInit = '1';
      if (trackObserver) {
        trackObserver.observe(element);
      } else if (!element.dataset.ksgTrackViewSent) {
        element.dataset.ksgTrackViewSent = '1';
        sendTrack(
          element.getAttribute('data-ksg-track-type'),
          element.getAttribute('data-ksg-track-id'),
          'view',
          element.getAttribute('data-ksg-track-pattern') || ''
        );
      }
    });
  }

  /* ---------------- YouTube PiP追従 ----------------
     埋め込み（figure）が画面上部へスクロールアウトしたら、内側フレームだけを
     fixed化して右下に追従させる。iframe自体はDOM移動しないため再生が止まらない。
     元の位置（figureの16:9枠）は残るのでレイアウトも崩れない。 */
  function initYoutubePip(root) {
    if (!('IntersectionObserver' in window)) { return; }
    root.querySelectorAll('[data-ksg-yt-pip]').forEach(function (figure) {
      if (figure.dataset.ksgInitYtPip) { return; }
      var frame = figure.querySelector('.ksg-yt-embed__frame');
      if (!frame) { return; }
      figure.dataset.ksgInitYtPip = '1';
      var closed = false;
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (closed) { return; }
          if (entry.isIntersecting) {
            frame.classList.remove('is-pip');
          } else if (entry.boundingClientRect.top < 0) {
            // 上方向へスクロールアウトしたときだけ追従（下にある間は出さない）
            frame.classList.add('is-pip');
          }
        });
      }, { threshold: 0 });
      observer.observe(figure);
      var closeBtn = figure.querySelector('[data-ksg-yt-pip-close]');
      if (closeBtn) {
        closeBtn.addEventListener('click', function () {
          closed = true;
          frame.classList.remove('is-pip');
          observer.disconnect();
        });
      }
      cleanups.push({
        element: figure,
        destroy: function () { observer.disconnect(); }
      });
    });
  }

  /* ---------------- PC追従ボタン（スクロール後表示） ---------------- */
  function initSideButtons() {
    var nav = document.querySelector('[data-ksg-side-buttons]');
    if (!nav || nav.dataset.trigger !== 'scroll') { return; }
    var offset = parseInt(nav.dataset.offset, 10) || 300;
    function update() {
      nav.classList.toggle('is-visible', window.scrollY > offset);
    }
    window.addEventListener('scroll', update, { passive: true });
    update();
  }
  initSideButtons();

  /* ---------------- 記事一覧の非同期読み込み（もっと見る／無限スクロール） ----------------
     ボタンは次ページへの通常リンク。JSが有効ならその場で次ページを取得し、
     一覧（[data-ksg-archive-list]）に記事カードを追加する。
     取得に失敗したら通常リンクとして次ページへ遷移する（フォールバック）。 */
  function initArchivePaging(root) {
    root.querySelectorAll('[data-ksg-load-more]').forEach(function (button) {
      if (button.dataset.ksgInitLoadMore) { return; }
      var wrap = button.closest ? button.closest('.ksg-load-more') : button.parentNode;
      var list = wrap ? wrap.previousElementSibling : null;
      while (list && !(list.hasAttribute && list.hasAttribute('data-ksg-archive-list'))) {
        list = list.previousElementSibling;
      }
      if (!list || !window.fetch || !window.DOMParser) { return; } // 通常リンクのまま
      button.dataset.ksgInitLoadMore = '1';
      var mode = button.getAttribute('data-ksg-paging-mode') || 'async-button';
      var originalText = button.textContent;
      var loading = false;
      var observer = null;
      var currentPage = parseInt(button.getAttribute('data-ksg-current-page'), 10) || 1;
      var maxPages = parseInt(button.getAttribute('data-ksg-max-pages'), 10) || 0;
      var finished = maxPages > 0 && currentPage >= maxPages;

      function finish() {
        finished = true;
        if (observer) { observer.disconnect(); }
        if (wrap && wrap.parentNode) { wrap.parentNode.removeChild(wrap); }
      }

      function loadMore() {
        if (loading || finished) { return; }
        if (maxPages > 0 && currentPage >= maxPages) { finish(); return; }
        var url = button.getAttribute('href');
        if (!url) { finish(); return; }
        loading = true;
        button.classList.add('is-loading');
        button.setAttribute('aria-disabled', 'true');
        button.textContent = '読み込み中…';
        window.fetch(url, { credentials: 'same-origin' }).then(function (response) {
          if (!response.ok) { throw new Error('HTTP ' + response.status); }
          return response.text();
        }).then(function (html) {
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var nextList = doc.querySelector('[data-ksg-archive-list]');
          if (!nextList || !nextList.children.length) { throw new Error('no items'); }
          Array.prototype.forEach.call(nextList.children, function (item) {
            list.appendChild(document.importNode(item, true));
          });
          initTracking(list);
          var nextButton = doc.querySelector('[data-ksg-load-more]');
          var nextUrl = nextButton ? nextButton.getAttribute('href') : '';
          currentPage += 1;
          if (nextButton) {
            var fetchedCurrent = parseInt(nextButton.getAttribute('data-ksg-current-page'), 10);
            var fetchedMax = parseInt(nextButton.getAttribute('data-ksg-max-pages'), 10);
            if (fetchedCurrent) { currentPage = fetchedCurrent; }
            if (fetchedMax) { maxPages = fetchedMax; }
          }
          loading = false;
          button.classList.remove('is-loading');
          button.removeAttribute('aria-disabled');
          button.textContent = originalText;
          if (!nextUrl || (maxPages > 0 && currentPage >= maxPages)) {
            finish();
          } else {
            button.setAttribute('href', nextUrl);
            if (observer && wrap) {
              // 追加後もボタンが見えている短いページでは続けて読み込む
              observer.unobserve(wrap);
              observer.observe(wrap);
            }
          }
        }).catch(function () {
          if (finished || (maxPages > 0 && currentPage >= maxPages)) { finish(); return; }
          // フォールバック: 通常リンクとして次ページへ遷移
          window.location.href = url;
        });
      }

      button.addEventListener('click', function (event) {
        event.preventDefault();
        loadMore();
      });

      if (mode === 'async-infinite' && 'IntersectionObserver' in window && wrap) {
        observer = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) { loadMore(); }
          });
        }, { rootMargin: '400px 0px' });
        observer.observe(wrap);
        cleanups.push({
          element: wrap,
          destroy: function () { if (observer) { observer.disconnect(); } }
        });
      }
    });
  }

  /* ---------------- 記事リストブロックの非同期読み込み ---------------- */
  function initPostListPaging(root) {
    root.querySelectorAll('[data-ksg-post-list-more]').forEach(function (button) {
      if (button.dataset.ksgInitPostListMore) { return; }
      var wrap = button.closest ? button.closest('.ksg-load-more') : button.parentNode;
      var block = button.closest ? button.closest('.ksg-post-list-block') : null;
      var list = block ? block.querySelector('.ksg-posts') : null;
      if (!list || !window.fetch || !config.ajaxUrl) { return; }
      button.dataset.ksgInitPostListMore = '1';
      var mode = button.getAttribute('data-ksg-paging-mode') || 'async-button';
      var originalText = button.textContent;
      var loading = false;
      var observer = null;

      function finish() {
        if (observer) { observer.disconnect(); }
        if (wrap && wrap.parentNode) { wrap.parentNode.removeChild(wrap); }
      }

      function loadMore() {
        if (loading) { return; }
        var page = (parseInt(button.getAttribute('data-ksg-page'), 10) || 1) + 1;
        var body = new URLSearchParams();
        body.set('action', 'kisaragi_post_list_more');
        body.set('nonce', config.postListNonce || '');
        body.set('page', String(page));
        body.set('attrs', button.getAttribute('data-ksg-attrs') || '{}');
        loading = true;
        button.disabled = true;
        button.classList.add('is-loading');
        button.textContent = '読み込み中…';
        window.fetch(config.ajaxUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body.toString()
        }).then(function (response) {
          if (!response.ok) { throw new Error('HTTP ' + response.status); }
          return response.json();
        }).then(function (data) {
          if (!data || !data.success || !data.data) { throw new Error('bad response'); }
          var doc = new DOMParser().parseFromString(data.data.html || '', 'text/html');
          var nextList = doc.querySelector('.ksg-posts');
          if (nextList) {
            Array.prototype.forEach.call(nextList.children, function (item) {
              list.appendChild(document.importNode(item, true));
            });
            initTracking(list);
          }
          button.setAttribute('data-ksg-page', String(data.data.page || page));
          loading = false;
          button.disabled = false;
          button.classList.remove('is-loading');
          button.textContent = originalText;
          var totalPages = parseInt(data.data.totalPages, 10) || parseInt(button.getAttribute('data-ksg-total-pages'), 10) || 0;
          if (!data.data.hasMore || (totalPages > 0 && (data.data.page || page) >= totalPages)) {
            finish();
          } else if (observer && wrap) {
            observer.unobserve(wrap);
            observer.observe(wrap);
          }
        }).catch(function () {
          loading = false;
          button.disabled = false;
          button.classList.remove('is-loading');
          button.textContent = originalText;
        });
      }

      button.addEventListener('click', loadMore);
      if (mode === 'async-infinite' && 'IntersectionObserver' in window && wrap) {
        observer = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) { loadMore(); }
          });
        }, { rootMargin: '400px 0px' });
        observer.observe(wrap);
        cleanups.push({
          element: wrap,
          destroy: function () { if (observer) { observer.disconnect(); } }
        });
      }
    });
  }

  function initContent(root) {
    root = root || document;
    initTabs(root);
    initAbTests(root); // 計測属性を付けてから initTracking する順序が重要
    initPostTabs(root);
    initSliders(root);
    initYoutubePip(root);
    initArchivePaging(root);
    initPostListPaging(root);
    initTracking(root);
  }

  function destroyContent(root) {
    cleanups = cleanups.filter(function (entry) {
      if (root.contains(entry.element)) {
        entry.destroy();
        return false;
      }
      return true;
    });
    if (trackObserver) {
      root.querySelectorAll('[data-ksg-track-type]').forEach(function (element) {
        trackObserver.unobserve(element);
      });
    }
  }

  initContent(document);

  /* ---------------- 内部リンクのPrefetch ---------------- */
  var pjaxCache = {}; // url -> { time, promise }
  function isExcludedPath(url) {
    if (/\/(wp-admin|wp-login\.php|wp-json)(\/|$)/.test(url.pathname)) { return true; }
    if (/\/feed\/?$/.test(url.pathname) || url.searchParams.has('feed')) { return true; }
    if (url.searchParams.has('customize_changeset_uuid') || url.searchParams.has('customize_theme')) { return true; }
    if (url.searchParams.get('action') === 'logout') { return true; }
    if (/\.(pdf|zip|rar|7z|jpg|jpeg|png|gif|webp|svg|mp4|mp3|wav|doc|docx|xls|xlsx|ppt|pptx)$/i.test(url.pathname)) { return true; }
    return false;
  }
  function eligibleUrl(anchor) {
    if (!anchor || !anchor.href) { return null; }
    if (anchor.hasAttribute('download')) { return null; }
    if (anchor.target && anchor.target !== '_self') { return null; }
    if (anchor.hasAttribute('data-ksg-no-pjax')) { return null; }
    var rel = (anchor.getAttribute('rel') || '').split(/\s+/);
    if (rel.indexOf('external') !== -1) { return null; }
    var url;
    try { url = new URL(anchor.href, window.location.href); } catch (e) { return null; }
    if (url.origin !== window.location.origin) { return null; }
    if (url.protocol !== 'http:' && url.protocol !== 'https:') { return null; }
    if (isExcludedPath(url)) { return null; }
    // 同一ページ内アンカーのみの場合は通常動作（スムーススクロール等）に任せる
    if (url.pathname === window.location.pathname && url.search === window.location.search) { return null; }
    return url;
  }

  if (config.prefetch && !config.pjax) {
    var prefetched = {};
    var prefetchLink = function (anchor) {
      var url = eligibleUrl(anchor);
      if (!url) { return; }
      var key = url.href;
      if (prefetched[key]) { return; }
      prefetched[key] = true;
      var link = document.createElement('link');
      link.rel = 'prefetch';
      link.as = 'document';
      link.href = key;
      document.head.appendChild(link);
    };
    var onIntent = function (event) {
      var anchor = event.target.closest ? event.target.closest('a[href]') : null;
      if (anchor) { prefetchLink(anchor); }
    };
    document.addEventListener('mouseover', onIntent, { passive: true });
    document.addEventListener('touchstart', onIntent, { passive: true });
  }

  /* ---------------- Pjax ---------------- */
  var pjaxEnabled = !!config.pjax && !!window.fetch && !!window.history && !!window.DOMParser
    && !!document.getElementById('ksg-main')
    && !document.body.classList.contains('ksg-lp')
    && !document.body.classList.contains('customize-support');
  if (pjaxEnabled) {
    var progress = document.createElement('div');
    progress.className = 'ksg-pjax-progress';
    progress.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progress);

    var currentController = null;
    var navigating = false;

    function fetchPage(url) {
      var key = url.href;
      var cached = pjaxCache[key];
      if (cached && Date.now() - cached.time < 30000) {
        return cached.promise;
      }
      var controller = ('AbortController' in window) ? new AbortController() : null;
      var promise = window.fetch(key, {
        credentials: 'same-origin',
        headers: { 'X-KSG-Pjax': '1' },
        signal: controller ? controller.signal : undefined
      }).then(function (response) {
        if (!response.ok) { throw new Error('HTTP ' + response.status); }
        var type = response.headers.get('content-type') || '';
        if (type.indexOf('text/html') === -1) { throw new Error('not html'); }
        return response.text().then(function (html) {
          return { html: html, finalUrl: response.url || key };
        });
      });
      pjaxCache[key] = { time: Date.now(), promise: promise, controller: controller };
      promise.catch(function () { delete pjaxCache[key]; });
      return promise;
    }

    function executeScripts(container) {
      container.querySelectorAll('script').forEach(function (old) {
        var script = document.createElement('script');
        Array.prototype.forEach.call(old.attributes, function (attr) {
          script.setAttribute(attr.name, attr.value);
        });
        script.textContent = old.textContent;
        old.parentNode.replaceChild(script, old);
      });
    }

    function applyPage(result, url, push, restoreScroll) {
      var doc = new DOMParser().parseFromString(result.html, 'text/html');
      var newMain = doc.getElementById('ksg-main');
      var oldMain = document.getElementById('ksg-main');
      // LPテンプレート（ヘッダー/フッターなし）や想定外の構造は通常遷移に任せる
      if (!newMain || !oldMain || doc.body.classList.contains('ksg-lp') || !doc.getElementById('ksg-header')) {
        window.location.href = result.finalUrl;
        return false;
      }
      destroyContent(oldMain);
      var imported = document.importNode(newMain, true);
      oldMain.parentNode.replaceChild(imported, oldMain);
      if (doc.title) { document.title = doc.title; }
      var wasNoScroll = document.body.classList.contains('ksg-no-scroll');
      document.body.className = doc.body.className;
      if (wasNoScroll) { document.body.classList.remove('ksg-no-scroll'); }
      // 管理バーの「投稿を編集」等のリンクを遷移先に合わせる
      var newAdminBar = doc.getElementById('wpadminbar');
      var oldAdminBar = document.getElementById('wpadminbar');
      if (newAdminBar && oldAdminBar) {
        oldAdminBar.parentNode.replaceChild(document.importNode(newAdminBar, true), oldAdminBar);
      }
      executeScripts(imported);
      initContent(imported);
      closeDrawer();
      closeSearch();
      onScroll();
      if (push) {
        window.history.pushState({ ksgPjax: true, scrollY: 0 }, '', result.finalUrl);
      }
      if (typeof restoreScroll === 'number') {
        window.scrollTo(0, restoreScroll);
      } else if (url.hash) {
        var target = document.getElementById(decodeURIComponent(url.hash.slice(1)));
        if (target) {
          target.scrollIntoView();
        } else {
          window.scrollTo(0, 0);
        }
      } else {
        window.scrollTo(0, 0);
      }
      document.dispatchEvent(new CustomEvent('kisaragi:pjax:end', { detail: { url: result.finalUrl } }));
      return true;
    }

    function navigate(url, push, restoreScroll) {
      if (navigating && currentController) {
        currentController.abort();
      }
      navigating = true;
      document.body.classList.add('ksg-pjax-loading');
      document.dispatchEvent(new CustomEvent('kisaragi:pjax:start', { detail: { url: url.href } }));
      // 現在位置のスクロール量を履歴に保存（戻るボタンで復元）
      if (push) {
        window.history.replaceState(
          Object.assign({}, window.history.state || {}, { ksgPjax: true, scrollY: window.scrollY || 0 }),
          '',
          window.location.href
        );
      }
      var cached = pjaxCache[url.href];
      currentController = cached && cached.controller ? cached.controller : null;
      fetchPage(url).then(function (result) {
        navigating = false;
        document.body.classList.remove('ksg-pjax-loading');
        applyPage(result, url, push, restoreScroll);
      }).catch(function (error) {
        navigating = false;
        document.body.classList.remove('ksg-pjax-loading');
        if (error && error.name === 'AbortError') { return; }
        // 失敗時は通常遷移にフォールバック
        window.location.href = url.href;
      });
    }

    document.addEventListener('click', function (event) {
      if (event.defaultPrevented) { return; }
      if (event.button !== 0) { return; }
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) { return; }
      var anchor = event.target.closest ? event.target.closest('a[href]') : null;
      if (!anchor) { return; }
      var url = eligibleUrl(anchor);
      if (!url) { return; }
      event.preventDefault();
      navigate(url, true, null);
    });

    window.addEventListener('popstate', function (event) {
      var url;
      try { url = new URL(window.location.href); } catch (e) { return; }
      if (isExcludedPath(url)) {
        window.location.reload();
        return;
      }
      var scrollY = event.state && typeof event.state.scrollY === 'number' ? event.state.scrollY : null;
      navigate(url, false, scrollY);
    });

    // Prefetch有効時は、hover/touchで遷移先HTMLを先読みしてキャッシュする
    if (config.prefetch) {
      var onPjaxIntent = function (event) {
        var anchor = event.target.closest ? event.target.closest('a[href]') : null;
        if (!anchor) { return; }
        var url = eligibleUrl(anchor);
        if (url) { fetchPage(url).catch(function () {}); }
      };
      document.addEventListener('mouseover', onPjaxIntent, { passive: true });
      document.addEventListener('touchstart', onPjaxIntent, { passive: true });
    }

    if ('scrollRestoration' in window.history) {
      window.history.scrollRestoration = 'manual';
    }
  }
})();

/* ヒーロー背景動画の音声オン/オフ（ミュート設定オフのときだけボタンが出る。初期状態は音声オフ） */
document.addEventListener('click', function (event) {
  var btn = event.target.closest ? event.target.closest('[data-ksg-video-sound]') : null;
  if (!btn) { return; }
  var hero = btn.closest ? btn.closest('.ksg-hero') : null;
  var video = hero ? hero.querySelector('.ksg-hero__video') : null;
  if (!video) { return; }
  video.muted = !video.muted;
  if (!video.muted && video.paused) { video.play(); }
  btn.classList.toggle('is-sound-on', !video.muted);
  btn.setAttribute('aria-pressed', String(!video.muted));
  btn.setAttribute('aria-label', video.muted ? '音声をオンにする' : '音声をオフにする');
});
