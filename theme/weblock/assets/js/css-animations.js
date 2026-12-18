(function () {
'use strict';

var ACCENT = '#0ea5b7';
function box(cls, label) { return '<div class="' + cls + '">' + (label || 'BOX') + '</div>'; }
function btn(cls, label) { return '<button type="button" class="' + cls + '">' + (label || 'ボタン') + '</button>'; }
function txt(cls, label) { return '<span class="' + cls + '">' + (label || 'テキスト') + '</span>'; }

var ANIMATIONS = [
/* ---- 登場 ---- */
{ name: 'フェードイン', cat: '登場', kw: 'fade opacity 透明 ふわっと', html: box('anim-fade-in'), css:
'.anim-fade-in {\n  animation: fade-in 0.8s ease both;\n}\n@keyframes fade-in {\n  from { opacity: 0; }\n  to { opacity: 1; }\n}' },
{ name: 'フェードアップ', cat: '登場', kw: 'fade up 下から ふわっと スクロール', html: box('anim-fade-up'), css:
'.anim-fade-up {\n  animation: fade-up 0.8s ease both;\n}\n@keyframes fade-up {\n  from { opacity: 0; transform: translateY(24px); }\n  to { opacity: 1; transform: translateY(0); }\n}' },
{ name: 'フェードダウン', cat: '登場', kw: 'fade down 上から', html: box('anim-fade-down'), css:
'.anim-fade-down {\n  animation: fade-down 0.8s ease both;\n}\n@keyframes fade-down {\n  from { opacity: 0; transform: translateY(-24px); }\n  to { opacity: 1; transform: translateY(0); }\n}' },
{ name: 'スライドイン（左）', cat: '登場', kw: 'slide left 左から', html: box('anim-slide-left'), css:
'.anim-slide-left {\n  animation: slide-left 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;\n}\n@keyframes slide-left {\n  from { opacity: 0; transform: translateX(-48px); }\n  to { opacity: 1; transform: translateX(0); }\n}' },
{ name: 'スライドイン（右）', cat: '登場', kw: 'slide right 右から', html: box('anim-slide-right'), css:
'.anim-slide-right {\n  animation: slide-right 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;\n}\n@keyframes slide-right {\n  from { opacity: 0; transform: translateX(48px); }\n  to { opacity: 1; transform: translateX(0); }\n}' },
{ name: 'ズームイン', cat: '登場', kw: 'zoom scale 拡大', html: box('anim-zoom-in'), css:
'.anim-zoom-in {\n  animation: zoom-in 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;\n}\n@keyframes zoom-in {\n  from { opacity: 0; transform: scale(0.8); }\n  to { opacity: 1; transform: scale(1); }\n}' },
{ name: 'ポップイン', cat: '登場', kw: 'pop bounce 弾む ぽん', html: box('anim-pop-in'), css:
'.anim-pop-in {\n  animation: pop-in 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) both;\n}\n@keyframes pop-in {\n  from { opacity: 0; transform: scale(0.6); }\n  to { opacity: 1; transform: scale(1); }\n}' },
{ name: 'バウンスイン', cat: '登場', kw: 'bounce 跳ねる', html: box('anim-bounce-in'), css:
'.anim-bounce-in {\n  animation: bounce-in 0.9s ease both;\n}\n@keyframes bounce-in {\n  0% { opacity: 0; transform: translateY(-60px); }\n  55% { opacity: 1; transform: translateY(10px); }\n  75% { transform: translateY(-6px); }\n  90% { transform: translateY(3px); }\n  100% { transform: translateY(0); }\n}' },
{ name: 'フリップイン', cat: '登場', kw: 'flip rotatex 回転 カード', html: box('anim-flip-in'), css:
'.anim-flip-in {\n  animation: flip-in 0.8s ease both;\n  transform-origin: center;\n}\n@keyframes flip-in {\n  from { opacity: 0; transform: perspective(600px) rotateX(70deg); }\n  to { opacity: 1; transform: perspective(600px) rotateX(0); }\n}' },
{ name: 'ブラーイン', cat: '登場', kw: 'blur ぼかし', html: box('anim-blur-in'), css:
'.anim-blur-in {\n  animation: blur-in 0.9s ease both;\n}\n@keyframes blur-in {\n  from { opacity: 0; filter: blur(12px); transform: scale(1.04); }\n  to { opacity: 1; filter: blur(0); transform: scale(1); }\n}' },
{ name: 'ローテートイン', cat: '登場', kw: 'rotate 回転', html: box('anim-rotate-in'), css:
'.anim-rotate-in {\n  animation: rotate-in 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;\n}\n@keyframes rotate-in {\n  from { opacity: 0; transform: rotate(-10deg) scale(0.9); }\n  to { opacity: 1; transform: rotate(0) scale(1); }\n}' },
{ name: 'スイングイン', cat: '登場', kw: 'swing 揺れる 振り子', html: box('anim-swing-in'), css:
'.anim-swing-in {\n  animation: swing-in 0.9s ease both;\n  transform-origin: top center;\n}\n@keyframes swing-in {\n  0% { opacity: 0; transform: rotate(12deg); }\n  40% { opacity: 1; transform: rotate(-8deg); }\n  65% { transform: rotate(4deg); }\n  85% { transform: rotate(-2deg); }\n  100% { transform: rotate(0); }\n}' },

/* ---- ホバー ---- */
{ name: 'リフト（浮き上がる）', cat: 'ホバー', kw: 'hover lift shadow カード 影', html: box('anim-lift', 'ホバー'), css:
'.anim-lift {\n  transition: transform 0.3s ease, box-shadow 0.3s ease;\n}\n.anim-lift:hover {\n  transform: translateY(-6px);\n  box-shadow: 0 16px 32px rgba(0, 0, 0, 0.18);\n}' },
{ name: 'スケールアップ', cat: 'ホバー', kw: 'hover scale 拡大', html: box('anim-scale-hover', 'ホバー'), css:
'.anim-scale-hover {\n  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);\n}\n.anim-scale-hover:hover {\n  transform: scale(1.08);\n}' },
{ name: '下線スライド', cat: 'ホバー', kw: 'underline link リンク 下線', html: '<a href="#" class="anim-underline" onclick="return false;">リンクテキスト</a>', css:
'.anim-underline {\n  position: relative;\n  text-decoration: none;\n}\n.anim-underline::after {\n  content: "";\n  position: absolute;\n  left: 0;\n  bottom: -3px;\n  width: 100%;\n  height: 2px;\n  background: currentColor;\n  transform: scaleX(0);\n  transform-origin: right;\n  transition: transform 0.35s ease;\n}\n.anim-underline:hover::after {\n  transform: scaleX(1);\n  transform-origin: left;\n}' },
{ name: 'シャイン（光が走る）', cat: 'ホバー', kw: 'shine 光 キラッ', html: box('anim-shine', 'ホバー'), css:
'.anim-shine {\n  position: relative;\n  overflow: hidden;\n}\n.anim-shine::before {\n  content: "";\n  position: absolute;\n  top: 0;\n  left: -80%;\n  width: 50%;\n  height: 100%;\n  background: linear-gradient(100deg, transparent, rgba(255,255,255,0.55), transparent);\n  transform: skewX(-20deg);\n  transition: left 0.6s ease;\n}\n.anim-shine:hover::before {\n  left: 130%;\n}' },
{ name: 'グロー（発光）', cat: 'ホバー', kw: 'glow 光る ネオン', html: btn('anim-glow', 'ホバー'), css:
'.anim-glow {\n  transition: box-shadow 0.3s ease, transform 0.3s ease;\n}\n.anim-glow:hover {\n  box-shadow: 0 0 24px rgba(14, 165, 183, 0.75);\n  transform: translateY(-2px);\n}' },
{ name: '画像ズーム', cat: 'ホバー', kw: 'image zoom 画像 写真', html: '<div class="anim-img-zoom"><div class="anim-img-zoom__inner">IMAGE</div></div>', css:
'.anim-img-zoom {\n  overflow: hidden;\n  border-radius: 12px;\n}\n.anim-img-zoom__inner {\n  transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);\n}\n.anim-img-zoom:hover .anim-img-zoom__inner {\n  transform: scale(1.12);\n}' },

/* ---- ボタン ---- */
{ name: 'パルスリング', cat: 'ボタン', kw: 'pulse ring 波紋 CTA 注目', html: btn('anim-pulse-ring', 'クリック'), css:
'.anim-pulse-ring {\n  position: relative;\n}\n.anim-pulse-ring::after {\n  content: "";\n  position: absolute;\n  inset: 0;\n  border-radius: inherit;\n  box-shadow: 0 0 0 0 rgba(14, 165, 183, 0.55);\n  animation: pulse-ring 1.8s ease-out infinite;\n}\n@keyframes pulse-ring {\n  to { box-shadow: 0 0 0 18px rgba(14, 165, 183, 0); }\n}' },
{ name: 'グラデーションシフト', cat: 'ボタン', kw: 'gradient グラデーション 色', html: btn('anim-gradient', 'クリック'), css:
'.anim-gradient {\n  background: linear-gradient(90deg, #0ea5b7, #7c5cf0, #ff5a8a, #0ea5b7);\n  background-size: 300% 100%;\n  color: #fff;\n  border: none;\n  animation: gradient-shift 4s linear infinite;\n}\n@keyframes gradient-shift {\n  to { background-position: 300% 0; }\n}' },
{ name: '矢印スライド', cat: 'ボタン', kw: 'arrow 矢印 →', html: '<button type="button" class="anim-arrow">詳しく見る <span class="anim-arrow__icon">→</span></button>', css:
'.anim-arrow__icon {\n  display: inline-block;\n  transition: transform 0.3s ease;\n}\n.anim-arrow:hover .anim-arrow__icon {\n  transform: translateX(5px);\n}' },
{ name: '背景スライド', cat: 'ボタン', kw: 'fill slide 背景 色が変わる', html: btn('anim-fill', 'ホバー'), css:
'.anim-fill {\n  position: relative;\n  z-index: 0;\n  overflow: hidden;\n  transition: color 0.35s ease;\n}\n.anim-fill::before {\n  content: "";\n  position: absolute;\n  inset: 0;\n  background: #0ea5b7;\n  transform: scaleX(0);\n  transform-origin: left;\n  transition: transform 0.35s ease;\n  z-index: -1;\n}\n.anim-fill:hover {\n  color: #fff;\n}\n.anim-fill:hover::before {\n  transform: scaleX(1);\n}' },
{ name: '押し込み（プレス）', cat: 'ボタン', kw: 'press active 押す', html: btn('anim-press', '押してみて'), css:
'.anim-press {\n  box-shadow: 0 5px 0 rgba(0, 0, 0, 0.25);\n  transition: transform 0.08s ease, box-shadow 0.08s ease;\n}\n.anim-press:active {\n  transform: translateY(4px);\n  box-shadow: 0 1px 0 rgba(0, 0, 0, 0.25);\n}' },

/* ---- ローダー ---- */
{ name: 'スピナー', cat: 'ローダー', kw: 'spinner loading 読み込み 回転', html: '<div class="anim-spinner"></div>', css:
'.anim-spinner {\n  width: 44px;\n  height: 44px;\n  border-radius: 50%;\n  border: 4px solid rgba(14, 165, 183, 0.2);\n  border-top-color: #0ea5b7;\n  animation: spin 0.8s linear infinite;\n}\n@keyframes spin {\n  to { transform: rotate(360deg); }\n}' },
{ name: 'ドットバウンス', cat: 'ローダー', kw: 'dots loading 点々', html: '<div class="anim-dots"><span></span><span></span><span></span></div>', css:
'.anim-dots {\n  display: flex;\n  gap: 8px;\n}\n.anim-dots span {\n  width: 12px;\n  height: 12px;\n  border-radius: 50%;\n  background: #0ea5b7;\n  animation: dots-bounce 1s ease-in-out infinite;\n}\n.anim-dots span:nth-child(2) { animation-delay: 0.15s; }\n.anim-dots span:nth-child(3) { animation-delay: 0.3s; }\n@keyframes dots-bounce {\n  0%, 100% { transform: translateY(0); opacity: 0.5; }\n  50% { transform: translateY(-10px); opacity: 1; }\n}' },
{ name: 'バーローダー', cat: 'ローダー', kw: 'bars loading 棒 イコライザ', html: '<div class="anim-bars"><span></span><span></span><span></span><span></span><span></span></div>', css:
'.anim-bars {\n  display: flex;\n  align-items: center;\n  gap: 5px;\n  height: 40px;\n}\n.anim-bars span {\n  width: 6px;\n  height: 100%;\n  border-radius: 3px;\n  background: #0ea5b7;\n  animation: bars 1s ease-in-out infinite;\n}\n.anim-bars span:nth-child(2) { animation-delay: 0.1s; }\n.anim-bars span:nth-child(3) { animation-delay: 0.2s; }\n.anim-bars span:nth-child(4) { animation-delay: 0.3s; }\n.anim-bars span:nth-child(5) { animation-delay: 0.4s; }\n@keyframes bars {\n  0%, 100% { transform: scaleY(0.3); }\n  50% { transform: scaleY(1); }\n}' },
{ name: 'スケルトンシマー', cat: 'ローダー', kw: 'skeleton shimmer プレースホルダー', html: '<div class="anim-skeleton"></div>', css:
'.anim-skeleton {\n  width: 180px;\n  height: 22px;\n  border-radius: 6px;\n  background: linear-gradient(90deg, #e5e7eb 25%, #f3f4f6 50%, #e5e7eb 75%);\n  background-size: 200% 100%;\n  animation: skeleton 1.4s ease infinite;\n}\n@keyframes skeleton {\n  to { background-position: -200% 0; }\n}' },
{ name: 'プログレスバー', cat: 'ローダー', kw: 'progress bar 進捗', html: '<div class="anim-progress"><span></span></div>', css:
'.anim-progress {\n  width: 200px;\n  height: 10px;\n  border-radius: 999px;\n  background: #e5e7eb;\n  overflow: hidden;\n}\n.anim-progress span {\n  display: block;\n  height: 100%;\n  width: 40%;\n  border-radius: inherit;\n  background: #0ea5b7;\n  animation: progress-slide 1.4s ease-in-out infinite;\n}\n@keyframes progress-slide {\n  0% { transform: translateX(-100%); }\n  100% { transform: translateX(350%); }\n}' },

/* ---- テキスト ---- */
{ name: 'タイピング', cat: 'テキスト', kw: 'typing typewriter タイプ 文字', html: txt('anim-typing', 'Hello, CSS!'), css:
'.anim-typing {\n  display: inline-block;\n  overflow: hidden;\n  white-space: nowrap;\n  border-right: 2px solid currentColor;\n  width: 11ch;\n  animation: typing 2.2s steps(11) both, caret 0.8s step-end infinite;\n}\n@keyframes typing {\n  from { width: 0; }\n}\n@keyframes caret {\n  50% { border-color: transparent; }\n}' },
{ name: 'グラデーションテキスト', cat: 'テキスト', kw: 'gradient text 虹色', html: txt('anim-gradient-text', 'グラデーション'), css:
'.anim-gradient-text {\n  background: linear-gradient(90deg, #0ea5b7, #7c5cf0, #ff5a8a, #0ea5b7);\n  background-size: 300% 100%;\n  -webkit-background-clip: text;\n  background-clip: text;\n  color: transparent;\n  animation: gradient-text 4s linear infinite;\n}\n@keyframes gradient-text {\n  to { background-position: 300% 0; }\n}' },
{ name: 'マーカー（蛍光ペン）', cat: 'テキスト', kw: 'marker highlight 蛍光 強調', html: txt('anim-marker', '重要なポイント'), css:
'.anim-marker {\n  background: linear-gradient(transparent 60%, rgba(255, 214, 64, 0.85) 60%);\n  background-size: 0% 100%;\n  background-repeat: no-repeat;\n  animation: marker 1s ease 0.3s both;\n}\n@keyframes marker {\n  to { background-size: 100% 100%; }\n}' },
{ name: 'ネオンフリッカー', cat: 'テキスト', kw: 'neon flicker ネオン 点滅', html: '<span class="anim-neon">NEON</span>', css:
'.anim-neon {\n  color: #fff;\n  text-shadow: 0 0 6px #0ea5b7, 0 0 18px #0ea5b7, 0 0 36px #0ea5b7;\n  animation: neon-flicker 3s linear infinite;\n}\n@keyframes neon-flicker {\n  0%, 7%, 9%, 100% { opacity: 1; }\n  8% { opacity: 0.4; }\n  42%, 44% { opacity: 1; }\n  43% { opacity: 0.55; }\n}' },

/* ---- ループ ---- */
{ name: 'フロート（浮遊）', cat: 'ループ', kw: 'float ふわふわ 浮く', html: box('anim-float', 'FLOAT'), css:
'.anim-float {\n  animation: float 3s ease-in-out infinite;\n}\n@keyframes float {\n  0%, 100% { transform: translateY(0); }\n  50% { transform: translateY(-12px); }\n}' },
{ name: 'パルス', cat: 'ループ', kw: 'pulse 鼓動 拡大縮小', html: box('anim-pulse', 'PULSE'), css:
'.anim-pulse {\n  animation: pulse 1.6s ease-in-out infinite;\n}\n@keyframes pulse {\n  0%, 100% { transform: scale(1); }\n  50% { transform: scale(1.1); }\n}' },
{ name: 'ハートビート', cat: 'ループ', kw: 'heartbeat 心臓 ドキドキ', html: '<span class="anim-heart">♥</span>', css:
'.anim-heart {\n  display: inline-block;\n  color: #ff5a8a;\n  animation: heartbeat 1.3s ease-in-out infinite;\n}\n@keyframes heartbeat {\n  0%, 100% { transform: scale(1); }\n  14% { transform: scale(1.25); }\n  28% { transform: scale(1); }\n  42% { transform: scale(1.18); }\n  60% { transform: scale(1); }\n}' },
{ name: 'シェイク', cat: 'ループ', kw: 'shake 震える エラー', html: box('anim-shake', 'SHAKE'), css:
'.anim-shake {\n  animation: shake 0.5s ease infinite;\n}\n@keyframes shake {\n  0%, 100% { transform: translateX(0); }\n  20% { transform: translateX(-6px); }\n  40% { transform: translateX(6px); }\n  60% { transform: translateX(-4px); }\n  80% { transform: translateX(4px); }\n}' },
{ name: 'ウィグル', cat: 'ループ', kw: 'wiggle くねくね 注目', html: box('anim-wiggle', 'WIGGLE'), css:
'.anim-wiggle {\n  animation: wiggle 1.6s ease-in-out infinite;\n}\n@keyframes wiggle {\n  0%, 100% { transform: rotate(0); }\n  25% { transform: rotate(4deg); }\n  50% { transform: rotate(-4deg); }\n  75% { transform: rotate(2deg); }\n}' },
{ name: 'スロースピン', cat: 'ループ', kw: 'spin rotate 回転', html: '<div class="anim-spin-slow">✦</div>', css:
'.anim-spin-slow {\n  display: inline-block;\n  animation: spin-slow 6s linear infinite;\n}\n@keyframes spin-slow {\n  to { transform: rotate(360deg); }\n}' },
{ name: 'マーキー（流れる文字）', cat: 'ループ', kw: 'marquee ticker 流れる ニュース', html: '<div class="anim-marquee"><span>お知らせ：CSSアニメーション集を公開しました！　</span><span>お知らせ：CSSアニメーション集を公開しました！　</span></div>', css:
'.anim-marquee {\n  overflow: hidden;\n  white-space: nowrap;\n  width: 220px;\n}\n.anim-marquee span {\n  display: inline-block;\n  animation: marquee 8s linear infinite;\n}\n@keyframes marquee {\n  to { transform: translateX(-100%); }\n}' },
/* ---- UIパーツ ---- */
{ name: 'トグルスイッチ', cat: 'UIパーツ', kw: 'toggle switch オンオフ スイッチ 設定', html: '<label class="anim-toggle"><input type="checkbox" checked><span></span></label>', css:
'.anim-toggle {\n  display: inline-block;\n  cursor: pointer;\n}\n.anim-toggle input {\n  display: none;\n}\n.anim-toggle span {\n  display: block;\n  width: 56px;\n  height: 32px;\n  border-radius: 999px;\n  background: #d1d5db;\n  position: relative;\n  transition: background 0.3s ease;\n}\n.anim-toggle span::after {\n  content: "";\n  position: absolute;\n  top: 4px;\n  left: 4px;\n  width: 24px;\n  height: 24px;\n  border-radius: 50%;\n  background: #fff;\n  box-shadow: 0 2px 6px rgba(0,0,0,0.25);\n  transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);\n}\n.anim-toggle input:checked + span {\n  background: #0ea5b7;\n}\n.anim-toggle input:checked + span::after {\n  transform: translateX(24px);\n}' },
{ name: 'チェックボックス（描画）', cat: 'UIパーツ', kw: 'checkbox check チェック 描く', html: '<label class="anim-checkbox"><input type="checkbox" checked><span></span>同意する</label>', css:
'.anim-checkbox {\n  display: inline-flex;\n  align-items: center;\n  gap: 10px;\n  cursor: pointer;\n}\n.anim-checkbox input {\n  display: none;\n}\n.anim-checkbox span {\n  width: 26px;\n  height: 26px;\n  border: 2px solid #9ca3af;\n  border-radius: 7px;\n  position: relative;\n  transition: background 0.25s ease, border-color 0.25s ease;\n}\n.anim-checkbox span::after {\n  content: "";\n  position: absolute;\n  left: 8px;\n  top: 4px;\n  width: 7px;\n  height: 13px;\n  border: solid #fff;\n  border-width: 0 3px 3px 0;\n  transform: rotate(45deg) scale(0);\n  transition: transform 0.25s cubic-bezier(0.34, 1.8, 0.64, 1);\n}\n.anim-checkbox input:checked + span {\n  background: #0ea5b7;\n  border-color: #0ea5b7;\n}\n.anim-checkbox input:checked + span::after {\n  transform: rotate(45deg) scale(1);\n}' },
{ name: 'ハンバーガーメニュー', cat: 'UIパーツ', kw: 'hamburger menu ハンバーガー メニュー ×', html: '<label class="anim-burger"><input type="checkbox"><span></span><span></span><span></span></label>', css:
'.anim-burger {\n  display: flex;\n  flex-direction: column;\n  gap: 7px;\n  cursor: pointer;\n  padding: 8px;\n}\n.anim-burger input {\n  display: none;\n}\n.anim-burger span {\n  display: block;\n  width: 30px;\n  height: 3px;\n  border-radius: 2px;\n  background: #1f2430;\n  transition: transform 0.35s ease, opacity 0.25s ease;\n}\n.anim-burger input:checked ~ span:nth-of-type(1) {\n  transform: translateY(10px) rotate(45deg);\n}\n.anim-burger input:checked ~ span:nth-of-type(2) {\n  opacity: 0;\n}\n.anim-burger input:checked ~ span:nth-of-type(3) {\n  transform: translateY(-10px) rotate(-45deg);\n}' },
{ name: 'アコーディオン矢印', cat: 'UIパーツ', kw: 'accordion arrow 開閉 矢印', html: '<label class="anim-accordion"><input type="checkbox"><span class="anim-accordion__head">質問タイトル <i></i></span><span class="anim-accordion__body">回答テキストがここに表示されます。</span></label>', css:
'.anim-accordion {\n  display: block;\n  width: 220px;\n  border: 1px solid #e3e6ec;\n  border-radius: 12px;\n  overflow: hidden;\n  cursor: pointer;\n  background: #fff;\n}\n.anim-accordion input {\n  display: none;\n}\n.anim-accordion__head {\n  display: flex;\n  justify-content: space-between;\n  align-items: center;\n  padding: 14px 16px;\n  font-weight: 700;\n}\n.anim-accordion__head i {\n  width: 9px;\n  height: 9px;\n  border-right: 2px solid #0ea5b7;\n  border-bottom: 2px solid #0ea5b7;\n  transform: rotate(45deg);\n  transition: transform 0.35s ease;\n}\n.anim-accordion__body {\n  display: block;\n  max-height: 0;\n  overflow: hidden;\n  padding: 0 16px;\n  color: #6b7280;\n  font-size: 14px;\n  transition: max-height 0.4s ease, padding 0.4s ease;\n}\n.anim-accordion input:checked ~ .anim-accordion__head i {\n  transform: rotate(225deg);\n}\n.anim-accordion input:checked ~ .anim-accordion__body {\n  max-height: 120px;\n  padding: 0 16px 16px;\n}' },
{ name: 'ツールチップ', cat: 'UIパーツ', kw: 'tooltip 吹き出し ホバー', html: '<span class="anim-tooltip">ホバーしてね<span class="anim-tooltip__text">ツールチップです</span></span>', css:
'.anim-tooltip {\n  position: relative;\n  cursor: pointer;\n  border-bottom: 1px dotted #0ea5b7;\n}\n.anim-tooltip__text {\n  position: absolute;\n  bottom: calc(100% + 10px);\n  left: 50%;\n  transform: translate(-50%, 6px);\n  background: #1f2430;\n  color: #fff;\n  font-size: 13px;\n  padding: 8px 14px;\n  border-radius: 8px;\n  white-space: nowrap;\n  opacity: 0;\n  pointer-events: none;\n  transition: opacity 0.25s ease, transform 0.25s ease;\n}\n.anim-tooltip:hover .anim-tooltip__text {\n  opacity: 1;\n  transform: translate(-50%, 0);\n}' },
{ name: 'トースト通知', cat: 'UIパーツ', kw: 'toast notification 通知 スライド', html: '<div class="anim-toast">保存しました</div>', css:
'.anim-toast {\n  background: #1f2430;\n  color: #fff;\n  padding: 14px 22px;\n  border-radius: 12px;\n  font-weight: 600;\n  box-shadow: 0 14px 30px rgba(0,0,0,0.25);\n  animation: toast-in 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;\n}\n@keyframes toast-in {\n  from { opacity: 0; transform: translateY(24px) scale(0.96); }\n  to { opacity: 1; transform: translateY(0) scale(1); }\n}' },
{ name: 'モーダルポップ', cat: 'UIパーツ', kw: 'modal dialog ダイアログ', html: '<div class="anim-modal">モーダル</div>', css:
'.anim-modal {\n  background: #fff;\n  border-radius: 16px;\n  padding: 28px 40px;\n  font-weight: 700;\n  box-shadow: 0 24px 60px rgba(0,0,0,0.25);\n  animation: modal-pop 0.45s cubic-bezier(0.34, 1.4, 0.64, 1) both;\n}\n@keyframes modal-pop {\n  from { opacity: 0; transform: translateY(18px) scale(0.92); }\n  to { opacity: 1; transform: translateY(0) scale(1); }\n}' },
{ name: 'ドロップダウン', cat: 'UIパーツ', kw: 'dropdown menu メニュー 開く', html: '<div class="anim-dropdown"><span>メニュー</span><span>プロフィール</span><span>設定</span><span>ログアウト</span></div>', css:
'.anim-dropdown {\n  display: flex;\n  flex-direction: column;\n  width: 180px;\n  background: #fff;\n  border: 1px solid #e3e6ec;\n  border-radius: 12px;\n  box-shadow: 0 18px 40px rgba(0,0,0,0.14);\n  overflow: hidden;\n  transform-origin: top center;\n  animation: dropdown 0.35s cubic-bezier(0.22, 1, 0.36, 1) both;\n}\n.anim-dropdown span {\n  padding: 11px 16px;\n  font-size: 14px;\n}\n.anim-dropdown span:hover {\n  background: #f0f7f8;\n}\n@keyframes dropdown {\n  from { opacity: 0; transform: translateY(-8px) scale(0.97); }\n  to { opacity: 1; transform: translateY(0) scale(1); }\n}' },
{ name: 'カードフリップ', cat: 'UIパーツ', kw: 'card flip 裏返し 3d', html: '<div class="anim-cardflip"><div class="anim-cardflip__inner"><div class="anim-cardflip__front">表</div><div class="anim-cardflip__back">裏</div></div></div>', css:
'.anim-cardflip {\n  width: 130px;\n  height: 86px;\n  perspective: 700px;\n}\n.anim-cardflip__inner {\n  position: relative;\n  width: 100%;\n  height: 100%;\n  transform-style: preserve-3d;\n  transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);\n}\n.anim-cardflip:hover .anim-cardflip__inner {\n  transform: rotateY(180deg);\n}\n.anim-cardflip__front, .anim-cardflip__back {\n  position: absolute;\n  inset: 0;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  border-radius: 12px;\n  font-weight: 800;\n  color: #fff;\n  backface-visibility: hidden;\n}\n.anim-cardflip__front { background: linear-gradient(135deg, #0ea5b7, #2563eb); }\n.anim-cardflip__back { background: linear-gradient(135deg, #7c5cf0, #ff5a8a); transform: rotateY(180deg); }' },
{ name: '星評価', cat: 'UIパーツ', kw: 'star rating 評価 レビュー', html: '<div class="anim-stars"><span>★</span><span>★</span><span>★</span><span>★</span><span>★</span></div>', css:
'.anim-stars {\n  display: flex;\n  flex-direction: row-reverse;\n  gap: 4px;\n  font-size: 30px;\n  color: #d1d5db;\n}\n.anim-stars span {\n  cursor: pointer;\n  transition: color 0.2s ease, transform 0.2s ease;\n}\n.anim-stars span:hover,\n.anim-stars span:hover ~ span {\n  color: #f59e0b;\n  transform: scale(1.15);\n}' },
{ name: 'いいねハート', cat: 'UIパーツ', kw: 'like heart いいね ハート', html: '<label class="anim-like"><input type="checkbox"><span>♥</span></label>', css:
'.anim-like {\n  cursor: pointer;\n  font-size: 44px;\n  line-height: 1;\n}\n.anim-like input {\n  display: none;\n}\n.anim-like span {\n  display: inline-block;\n  color: #d1d5db;\n  transition: color 0.25s ease;\n}\n.anim-like input:checked + span {\n  color: #ff5a8a;\n  animation: like-pop 0.45s cubic-bezier(0.34, 1.8, 0.64, 1);\n}\n@keyframes like-pop {\n  0% { transform: scale(0.6); }\n  60% { transform: scale(1.35); }\n  100% { transform: scale(1); }\n}' },
{ name: 'タブ下線', cat: 'UIパーツ', kw: 'tab underline タブ', html: '<div class="anim-tabs"><span class="is-active">タブ1</span><span>タブ2</span><span>タブ3</span></div>', css:
'.anim-tabs {\n  display: flex;\n  gap: 28px;\n  border-bottom: 1px solid #e3e6ec;\n}\n.anim-tabs span {\n  position: relative;\n  padding: 10px 2px;\n  font-weight: 600;\n  color: #6b7280;\n  cursor: pointer;\n}\n.anim-tabs span::after {\n  content: "";\n  position: absolute;\n  left: 0;\n  bottom: -1px;\n  width: 100%;\n  height: 3px;\n  border-radius: 2px;\n  background: #0ea5b7;\n  transform: scaleX(0);\n  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);\n}\n.anim-tabs span:hover::after, .anim-tabs span.is-active::after {\n  transform: scaleX(1);\n}\n.anim-tabs span.is-active {\n  color: #1f2430;\n}' },

/* ---- 追加: 登場 ---- */
{ name: 'カーテンリビール', cat: '登場', kw: 'clip reveal クリップ 開く', html: box('anim-reveal', 'REVEAL'), css:
'.anim-reveal {\n  animation: reveal 0.9s cubic-bezier(0.77, 0, 0.18, 1) both;\n}\n@keyframes reveal {\n  from { clip-path: inset(0 100% 0 0); }\n  to { clip-path: inset(0 0 0 0); }\n}' },
{ name: 'ライン伸長', cat: '登場', kw: 'line grow 線 伸びる 見出し', html: '<div class="anim-line-grow"></div>', css:
'.anim-line-grow {\n  width: 180px;\n  height: 4px;\n  border-radius: 2px;\n  background: linear-gradient(90deg, #0ea5b7, #2563eb);\n  transform-origin: left;\n  animation: line-grow 0.9s cubic-bezier(0.22, 1, 0.36, 1) both;\n}\n@keyframes line-grow {\n  from { transform: scaleX(0); }\n  to { transform: scaleX(1); }\n}' },
{ name: 'フェードズーム', cat: '登場', kw: 'fade zoom フェード 拡大', html: box('anim-fade-zoom'), css:
'.anim-fade-zoom {\n  animation: fade-zoom 0.9s ease both;\n}\n@keyframes fade-zoom {\n  from { opacity: 0; transform: scale(1.15); }\n  to { opacity: 1; transform: scale(1); }\n}' },

/* ---- 追加: ホバー ---- */
{ name: 'チルト（傾き）', cat: 'ホバー', kw: 'tilt 傾く 3d カード', html: box('anim-tilt', 'ホバー'), css:
'.anim-tilt {\n  transition: transform 0.4s ease;\n}\n.anim-tilt:hover {\n  transform: perspective(600px) rotateX(8deg) rotateY(-10deg) translateY(-4px);\n}' },
{ name: 'ボーダー描画', cat: 'ホバー', kw: 'border draw 枠線 描く', html: box('anim-border-draw', 'ホバー'), css:
'.anim-border-draw {\n  position: relative;\n}\n.anim-border-draw::before, .anim-border-draw::after {\n  content: "";\n  position: absolute;\n  width: 0;\n  height: 0;\n  transition: width 0.35s ease, height 0.35s ease 0.35s;\n}\n.anim-border-draw::before {\n  top: -2px;\n  left: -2px;\n  border-top: 2px solid #0ea5b7;\n  border-left: 2px solid #0ea5b7;\n}\n.anim-border-draw::after {\n  bottom: -2px;\n  right: -2px;\n  border-bottom: 2px solid #0ea5b7;\n  border-right: 2px solid #0ea5b7;\n}\n.anim-border-draw:hover::before, .anim-border-draw:hover::after {\n  width: calc(100% + 2px);\n  height: calc(100% + 2px);\n}' },
{ name: 'アイコン回転', cat: 'ホバー', kw: 'icon rotate アイコン 回る', html: '<span class="anim-icon-rotate">⚙</span>', css:
'.anim-icon-rotate {\n  display: inline-block;\n  font-size: 40px;\n  transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);\n}\n.anim-icon-rotate:hover {\n  transform: rotate(180deg);\n}' },

/* ---- 追加: ボタン ---- */
{ name: 'リップル', cat: 'ボタン', kw: 'ripple 波紋 マテリアル', html: btn('anim-ripple', 'クリック'), css:
'.anim-ripple {\n  position: relative;\n  overflow: hidden;\n}\n.anim-ripple::after {\n  content: "";\n  position: absolute;\n  inset: 0;\n  background: radial-gradient(circle, rgba(255,255,255,0.55) 10%, transparent 11%);\n  background-position: center;\n  background-size: 0% 0%;\n  background-repeat: no-repeat;\n  transition: background-size 0.5s ease, opacity 0.5s ease;\n  opacity: 0;\n}\n.anim-ripple:active::after {\n  background-size: 220% 220%;\n  opacity: 1;\n  transition: 0s;\n}' },
{ name: 'ローディングボタン', cat: 'ボタン', kw: 'loading button 送信中', html: '<button type="button" class="anim-btn-loading"><span></span>送信中</button>', css:
'.anim-btn-loading {\n  display: inline-flex;\n  align-items: center;\n  gap: 10px;\n}\n.anim-btn-loading span {\n  width: 16px;\n  height: 16px;\n  border-radius: 50%;\n  border: 2px solid rgba(255,255,255,0.4);\n  border-top-color: #fff;\n  animation: spin 0.7s linear infinite;\n}\n@keyframes spin {\n  to { transform: rotate(360deg); }\n}' },

/* ---- 追加: ローダー ---- */
{ name: '二重リング', cat: 'ローダー', kw: 'ring double loading 輪', html: '<div class="anim-ring-double"></div>', css:
'.anim-ring-double {\n  width: 46px;\n  height: 46px;\n  border-radius: 50%;\n  border: 4px solid transparent;\n  border-top-color: #0ea5b7;\n  border-bottom-color: #7c5cf0;\n  animation: spin 1s linear infinite;\n}\n@keyframes spin {\n  to { transform: rotate(360deg); }\n}' },
{ name: 'ウェーブドット', cat: 'ローダー', kw: 'wave dots 波', html: '<div class="anim-wave"><span></span><span></span><span></span><span></span><span></span></div>', css:
'.anim-wave {\n  display: flex;\n  gap: 6px;\n}\n.anim-wave span {\n  width: 11px;\n  height: 11px;\n  border-radius: 50%;\n  background: #0ea5b7;\n  animation: wave 1.1s ease-in-out infinite;\n}\n.anim-wave span:nth-child(2) { animation-delay: 0.1s; }\n.anim-wave span:nth-child(3) { animation-delay: 0.2s; }\n.anim-wave span:nth-child(4) { animation-delay: 0.3s; }\n.anim-wave span:nth-child(5) { animation-delay: 0.4s; }\n@keyframes wave {\n  0%, 100% { transform: translateY(0); }\n  50% { transform: translateY(-14px); }\n}' },
{ name: 'グリッドドット', cat: 'ローダー', kw: 'grid dots 格子', html: '<div class="anim-grid-dots"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div>', css:
'.anim-grid-dots {\n  display: grid;\n  grid-template-columns: repeat(3, 12px);\n  gap: 6px;\n}\n.anim-grid-dots span {\n  width: 12px;\n  height: 12px;\n  border-radius: 3px;\n  background: #0ea5b7;\n  animation: grid-dots 1.2s ease-in-out infinite;\n}\n.anim-grid-dots span:nth-child(2) { animation-delay: 0.1s; }\n.anim-grid-dots span:nth-child(3) { animation-delay: 0.2s; }\n.anim-grid-dots span:nth-child(4) { animation-delay: 0.1s; }\n.anim-grid-dots span:nth-child(5) { animation-delay: 0.2s; }\n.anim-grid-dots span:nth-child(6) { animation-delay: 0.3s; }\n.anim-grid-dots span:nth-child(7) { animation-delay: 0.2s; }\n.anim-grid-dots span:nth-child(8) { animation-delay: 0.3s; }\n.anim-grid-dots span:nth-child(9) { animation-delay: 0.4s; }\n@keyframes grid-dots {\n  0%, 100% { opacity: 0.25; transform: scale(0.8); }\n  50% { opacity: 1; transform: scale(1); }\n}' },

/* ---- 追加: テキスト ---- */
{ name: '文字ウェーブ', cat: 'テキスト', kw: 'wave letters 文字 波', html: '<span class="anim-letter-wave"><span>C</span><span>S</span><span>S</span><span>!</span></span>', css:
'.anim-letter-wave {\n  display: inline-flex;\n  font-size: 34px;\n  font-weight: 800;\n}\n.anim-letter-wave span {\n  display: inline-block;\n  animation: letter-wave 1.4s ease-in-out infinite;\n}\n.anim-letter-wave span:nth-child(2) { animation-delay: 0.1s; }\n.anim-letter-wave span:nth-child(3) { animation-delay: 0.2s; }\n.anim-letter-wave span:nth-child(4) { animation-delay: 0.3s; }\n@keyframes letter-wave {\n  0%, 100% { transform: translateY(0); }\n  50% { transform: translateY(-12px); }\n}' },
{ name: 'テキストポップ', cat: 'テキスト', kw: 'text pop 影 見出し', html: txt('anim-text-pop', 'POP!'), css:
'.anim-text-pop {\n  display: inline-block;\n  font-size: 36px;\n  font-weight: 900;\n  animation: text-pop 1.6s ease-in-out infinite;\n}\n@keyframes text-pop {\n  0%, 100% { text-shadow: 0 0 0 rgba(14,165,183,0); transform: translateY(0); }\n  50% { text-shadow: 0 10px 24px rgba(14,165,183,0.45); transform: translateY(-5px); }\n}' },

/* ---- 追加: ループ ---- */
{ name: 'バウンスボール', cat: 'ループ', kw: 'ball bounce ボール 跳ねる', html: '<div class="anim-ball"></div>', css:
'.anim-ball {\n  width: 34px;\n  height: 34px;\n  border-radius: 50%;\n  background: radial-gradient(circle at 32% 30%, #7dd3fc, #0ea5b7 65%);\n  animation: ball-bounce 0.9s cubic-bezier(0.5, 0, 0.5, 1) infinite alternate;\n}\n@keyframes ball-bounce {\n  from { transform: translateY(-26px); }\n  to { transform: translateY(22px) scale(1.08, 0.88); }\n}' },
{ name: 'ブロブ変形', cat: 'ループ', kw: 'blob 変形 有機的', html: '<div class="anim-blob"></div>', css:
'.anim-blob {\n  width: 84px;\n  height: 84px;\n  background: linear-gradient(135deg, #0ea5b7, #7c5cf0);\n  animation: blob 7s ease-in-out infinite;\n}\n@keyframes blob {\n  0%, 100% { border-radius: 58% 42% 55% 45% / 55% 48% 52% 45%; }\n  33% { border-radius: 45% 55% 48% 52% / 60% 42% 58% 40%; }\n  66% { border-radius: 52% 48% 60% 40% / 45% 58% 42% 55%; }\n}' },
{ name: 'グラデーション背景', cat: 'ループ', kw: 'gradient background 背景 流れる', html: box('anim-bg-gradient', 'BG'), css:
'.anim-bg-gradient {\n  background: linear-gradient(-45deg, #0ea5b7, #2563eb, #7c5cf0, #ff5a8a);\n  background-size: 300% 300%;\n  animation: bg-gradient 6s ease infinite;\n}\n@keyframes bg-gradient {\n  0%, 100% { background-position: 0% 50%; }\n  50% { background-position: 100% 50%; }\n}' },
{ name: '回転グラデーション枠', cat: 'ループ', kw: 'conic border 枠 回る', html: '<div class="anim-conic-border"><span>枠が回る</span></div>', css:
'.anim-conic-border {\n  position: relative;\n  padding: 3px;\n  border-radius: 14px;\n  overflow: hidden;\n}\n.anim-conic-border::before {\n  content: "";\n  position: absolute;\n  inset: -60%;\n  background: conic-gradient(#0ea5b7, #7c5cf0, #ff5a8a, #0ea5b7);\n  animation: spin 3.5s linear infinite;\n}\n.anim-conic-border span {\n  position: relative;\n  display: block;\n  background: #fff;\n  border-radius: 11px;\n  padding: 18px 30px;\n  font-weight: 700;\n}\n@keyframes spin {\n  to { transform: rotate(360deg); }\n}' }
,
/* ---- JSが必要 ---- */
{ name: 'スクロールでフェードイン', cat: 'JS', kw: 'scroll fade intersection スクロール 表示', html: '<div class="anim-scroll-fade">スクロールで登場</div>', css:
'.anim-scroll-fade {\n  opacity: 0;\n  transform: translateY(32px);\n  transition: opacity 0.8s ease, transform 0.8s ease;\n}\n.anim-scroll-fade.is-visible {\n  opacity: 1;\n  transform: translateY(0);\n}', js:
'const observer = new IntersectionObserver((entries) => {\n  entries.forEach((entry) => {\n    if (entry.isIntersecting) {\n      entry.target.classList.add("is-visible");\n      observer.unobserve(entry.target);\n    }\n  });\n}, { threshold: 0.2 });\n\ndocument.querySelectorAll(".anim-scroll-fade").forEach((el) => observer.observe(el));' },
{ name: '数字カウンター', cat: 'JS', kw: 'counter number 数字 カウント 実績', html: '<span class="anim-counter" data-target="12800">0</span>', css:
'.anim-counter {\n  font-size: 40px;\n  font-weight: 900;\n  font-variant-numeric: tabular-nums;\n}', js:
'document.querySelectorAll(".anim-counter").forEach((el) => {\n  const target = Number(el.dataset.target);\n  const duration = 1600;\n  const start = performance.now();\n  function tick(now) {\n    const progress = Math.min((now - start) / duration, 1);\n    const eased = 1 - Math.pow(1 - progress, 3);\n    el.textContent = Math.round(target * eased).toLocaleString();\n    if (progress < 1) requestAnimationFrame(tick);\n  }\n  requestAnimationFrame(tick);\n});' },
{ name: '紙吹雪（コンフェッティ）', cat: 'JS', kw: 'confetti 紙吹雪 お祝い', html: '<button type="button" class="anim-confetti-btn">クリックで紙吹雪</button>', css:
'.anim-confetti-btn {\n  position: relative;\n}\n.confetti-piece {\n  position: fixed;\n  width: 9px;\n  height: 14px;\n  pointer-events: none;\n  z-index: 9999;\n}', js:
'document.querySelector(".anim-confetti-btn").addEventListener("click", (e) => {\n  const colors = ["#0ea5b7", "#7c5cf0", "#ff5a8a", "#ffb020", "#2ecc71"];\n  for (let i = 0; i < 60; i++) {\n    const piece = document.createElement("div");\n    piece.className = "confetti-piece";\n    piece.style.background = colors[i % colors.length];\n    piece.style.left = e.clientX + "px";\n    piece.style.top = e.clientY + "px";\n    document.body.appendChild(piece);\n    const angle = Math.random() * Math.PI * 2;\n    const velocity = 120 + Math.random() * 260;\n    piece.animate([\n      { transform: "translate(0,0) rotate(0deg)", opacity: 1 },\n      { transform: `translate(${Math.cos(angle) * velocity}px, ${Math.sin(angle) * velocity + 320}px) rotate(${Math.random() * 720 - 360}deg)`, opacity: 0 }\n    ], { duration: 1100 + Math.random() * 700, easing: "cubic-bezier(0.22, 1, 0.36, 1)" }).onfinish = () => piece.remove();\n  }\n});' },
{ name: 'マウス追従グロー', cat: 'JS', kw: 'mouse glow カーソル 光 追従', html: '<div class="anim-mouse-glow">マウスを動かして</div>', css:
'.anim-mouse-glow {\n  position: relative;\n  overflow: hidden;\n  background: #111827;\n  color: #fff;\n  border-radius: 14px;\n  padding: 36px 44px;\n  font-weight: 700;\n}\n.anim-mouse-glow::before {\n  content: "";\n  position: absolute;\n  width: 220px;\n  height: 220px;\n  border-radius: 50%;\n  background: radial-gradient(circle, rgba(14,165,183,0.55), transparent 70%);\n  left: var(--x, 50%);\n  top: var(--y, 50%);\n  transform: translate(-50%, -50%);\n  pointer-events: none;\n}', js:
'const glow = document.querySelector(".anim-mouse-glow");\nglow.addEventListener("pointermove", (e) => {\n  const rect = glow.getBoundingClientRect();\n  glow.style.setProperty("--x", (e.clientX - rect.left) + "px");\n  glow.style.setProperty("--y", (e.clientY - rect.top) + "px");\n});' },
{ name: '3Dチルト（マウス）', cat: 'JS', kw: 'tilt 3d マウス カード', html: '<div class="anim-tilt-js">TILT</div>', css:
'.anim-tilt-js {\n  transition: transform 0.15s ease-out;\n  transform-style: preserve-3d;\n  will-change: transform;\n}', js:
'const tilt = document.querySelector(".anim-tilt-js");\ntilt.addEventListener("pointermove", (e) => {\n  const rect = tilt.getBoundingClientRect();\n  const x = (e.clientX - rect.left) / rect.width - 0.5;\n  const y = (e.clientY - rect.top) / rect.height - 0.5;\n  tilt.style.transform = `perspective(600px) rotateX(${-y * 18}deg) rotateY(${x * 18}deg)`;\n});\ntilt.addEventListener("pointerleave", () => {\n  tilt.style.transform = "";\n});' },
{ name: 'リップル（クリック位置）', cat: 'JS', kw: 'ripple 波紋 クリック マテリアル', html: '<button type="button" class="anim-ripple-js">クリック</button>', css:
'.anim-ripple-js {\n  position: relative;\n  overflow: hidden;\n}\n.anim-ripple-js .ripple {\n  position: absolute;\n  border-radius: 50%;\n  background: rgba(255,255,255,0.55);\n  transform: scale(0);\n  animation: ripple-js 0.65s ease-out forwards;\n  pointer-events: none;\n}\n@keyframes ripple-js {\n  to { transform: scale(4); opacity: 0; }\n}', js:
'document.querySelector(".anim-ripple-js").addEventListener("click", (e) => {\n  const btn = e.currentTarget;\n  const rect = btn.getBoundingClientRect();\n  const size = Math.max(rect.width, rect.height);\n  const ripple = document.createElement("span");\n  ripple.className = "ripple";\n  ripple.style.width = ripple.style.height = size + "px";\n  ripple.style.left = (e.clientX - rect.left - size / 2) + "px";\n  ripple.style.top = (e.clientY - rect.top - size / 2) + "px";\n  btn.appendChild(ripple);\n  setTimeout(() => ripple.remove(), 700);\n});' },
{ name: 'マグネティックボタン', cat: 'JS', kw: 'magnetic 磁石 吸い付く', html: '<button type="button" class="anim-magnetic">吸い付く</button>', css:
'.anim-magnetic {\n  transition: transform 0.25s ease-out;\n}', js:
'const magnet = document.querySelector(".anim-magnetic");\nmagnet.addEventListener("pointermove", (e) => {\n  const rect = magnet.getBoundingClientRect();\n  const x = e.clientX - rect.left - rect.width / 2;\n  const y = e.clientY - rect.top - rect.height / 2;\n  magnet.style.transform = `translate(${x * 0.35}px, ${y * 0.35}px)`;\n});\nmagnet.addEventListener("pointerleave", () => {\n  magnet.style.transform = "";\n});' },
{ name: 'テキストスクランブル', cat: 'JS', kw: 'scramble 文字 ランダム デコード', html: '<span class="anim-scramble" data-text="HELLO WORLD">HELLO WORLD</span>', css:
'.anim-scramble {\n  font-family: monospace;\n  font-size: 28px;\n  font-weight: 800;\n  letter-spacing: 0.08em;\n  cursor: pointer;\n}', js:
'const scrambleEl = document.querySelector(".anim-scramble");\nconst chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789#%&@$";\nfunction scramble() {\n  const target = scrambleEl.dataset.text;\n  let frame = 0;\n  const timer = setInterval(() => {\n    scrambleEl.textContent = target.split("").map((c, i) =>\n      i < frame / 2 || c === " " ? c : chars[Math.floor(Math.random() * chars.length)]\n    ).join("");\n    frame++;\n    if (frame / 2 >= target.length) clearInterval(timer);\n  }, 40);\n}\nscrambleEl.addEventListener("mouseenter", scramble);\nscramble();' },
{ name: 'タイピング（複数文）', cat: 'JS', kw: 'typing タイピング 文字 切り替え', html: '<span class="anim-typing-js"></span>', css:
'.anim-typing-js {\n  font-size: 24px;\n  font-weight: 800;\n}\n.anim-typing-js::after {\n  content: "|";\n  animation: caret-blink 0.8s step-end infinite;\n}\n@keyframes caret-blink {\n  50% { opacity: 0; }\n}', js:
'const words = ["CSSアニメーション", "コピペで使える", "無料ツール"];\nconst typingEl = document.querySelector(".anim-typing-js");\nlet wordIndex = 0, charIndex = 0, deleting = false;\nfunction type() {\n  const word = words[wordIndex];\n  charIndex += deleting ? -1 : 1;\n  typingEl.textContent = word.slice(0, charIndex);\n  let delay = deleting ? 45 : 110;\n  if (!deleting && charIndex === word.length) { delay = 1400; deleting = true; }\n  else if (deleting && charIndex === 0) { deleting = false; wordIndex = (wordIndex + 1) % words.length; delay = 350; }\n  setTimeout(type, delay);\n}\ntype();' },
{ name: 'スクロール進捗バー', cat: 'JS', kw: 'progress scroll 進捗 読了', html: '<div class="anim-scroll-progress"><span></span></div>', css:
'.anim-scroll-progress {\n  position: fixed;\n  top: 0;\n  left: 0;\n  width: 100%;\n  height: 4px;\n  background: transparent;\n  z-index: 9999;\n}\n.anim-scroll-progress span {\n  display: block;\n  height: 100%;\n  width: 0;\n  background: linear-gradient(90deg, #0ea5b7, #7c5cf0);\n}', js:
'const progressBar = document.querySelector(".anim-scroll-progress span");\naddEventListener("scroll", () => {\n  const max = document.documentElement.scrollHeight - innerHeight;\n  progressBar.style.width = (max > 0 ? (scrollY / max) * 100 : 0) + "%";\n}, { passive: true });' },
{ name: 'パララックス', cat: 'JS', kw: 'parallax スクロール 視差', html: '<div class="anim-parallax">PARALLAX</div>', css:
'.anim-parallax {\n  will-change: transform;\n}', js:
'const parallaxEl = document.querySelector(".anim-parallax");\naddEventListener("scroll", () => {\n  parallaxEl.style.transform = `translateY(${scrollY * 0.25}px)`;\n}, { passive: true });' },
{ name: 'カルーセル（自動）', cat: 'JS', kw: 'carousel slider スライダー 自動', html: '<div class="anim-carousel"><div class="anim-carousel__track"><span>1</span><span>2</span><span>3</span></div></div>', css:
'.anim-carousel {\n  width: 200px;\n  overflow: hidden;\n  border-radius: 14px;\n}\n.anim-carousel__track {\n  display: flex;\n  transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);\n}\n.anim-carousel__track span {\n  flex: 0 0 100%;\n  height: 110px;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  font-size: 36px;\n  font-weight: 900;\n  color: #fff;\n}\n.anim-carousel__track span:nth-child(1) { background: #0ea5b7; }\n.anim-carousel__track span:nth-child(2) { background: #7c5cf0; }\n.anim-carousel__track span:nth-child(3) { background: #ff5a8a; }', js:
'const track = document.querySelector(".anim-carousel__track");\nlet slide = 0;\nsetInterval(() => {\n  slide = (slide + 1) % 3;\n  track.style.transform = `translateX(-${slide * 100}%)`;\n}, 2400);' },
{ name: 'カーソルストーカー', cat: 'JS', kw: 'cursor stalker カーソル 追従', html: '<div class="anim-stalker-area">この中でマウスを動かして<div class="anim-stalker"></div></div>', css:
'.anim-stalker-area {\n  position: relative;\n  overflow: hidden;\n  background: #111827;\n  color: #fff;\n  border-radius: 14px;\n  padding: 40px 28px;\n  font-weight: 700;\n}\n.anim-stalker {\n  position: absolute;\n  width: 34px;\n  height: 34px;\n  border: 2px solid #0ea5b7;\n  border-radius: 50%;\n  pointer-events: none;\n  transform: translate(-50%, -50%);\n  transition: width 0.25s ease, height 0.25s ease;\n}', js:
'const area = document.querySelector(".anim-stalker-area");\nconst stalker = document.querySelector(".anim-stalker");\nlet mx = 0, my = 0, sx = 0, sy = 0;\narea.addEventListener("pointermove", (e) => {\n  const rect = area.getBoundingClientRect();\n  mx = e.clientX - rect.left;\n  my = e.clientY - rect.top;\n});\n(function follow() {\n  sx += (mx - sx) * 0.16;\n  sy += (my - sy) * 0.16;\n  stalker.style.left = sx + "px";\n  stalker.style.top = sy + "px";\n  requestAnimationFrame(follow);\n})();' },
{ name: 'カウントダウン', cat: 'JS', kw: 'countdown タイマー 残り時間', html: '<span class="anim-countdown">00:10</span>', css:
'.anim-countdown {\n  font-size: 40px;\n  font-weight: 900;\n  font-variant-numeric: tabular-nums;\n}', js:
'const countdownEl = document.querySelector(".anim-countdown");\nlet remain = 10;\nsetInterval(() => {\n  remain = remain > 0 ? remain - 1 : 10;\n  countdownEl.textContent = "00:" + String(remain).padStart(2, "0");\n}, 1000);' },
{ name: 'コピー成功チェック', cat: 'JS', kw: 'copy check コピー 成功', html: '<button type="button" class="anim-copy-btn">コピーする</button>', css:
'.anim-copy-btn {\n  transition: background 0.3s ease;\n}\n.anim-copy-btn.is-copied {\n  background: #2ecc71 !important;\n}', js:
'const copyBtn = document.querySelector(".anim-copy-btn");\ncopyBtn.addEventListener("click", async () => {\n  await navigator.clipboard.writeText("コピーしたいテキスト");\n  const original = copyBtn.textContent;\n  copyBtn.textContent = "✓ コピーしました";\n  copyBtn.classList.add("is-copied");\n  setTimeout(() => {\n    copyBtn.textContent = original;\n    copyBtn.classList.remove("is-copied");\n  }, 1600);\n});' },
{ name: 'スクロールトップボタン', cat: 'JS', kw: 'back to top トップへ戻る ボタン', html: '<button type="button" class="anim-to-top">↑</button>', css:
'.anim-to-top {\n  position: fixed;\n  right: 24px;\n  bottom: 24px;\n  width: 52px;\n  height: 52px;\n  border: none;\n  border-radius: 50%;\n  background: #0ea5b7;\n  color: #fff;\n  font-size: 20px;\n  cursor: pointer;\n  opacity: 0;\n  transform: translateY(16px);\n  pointer-events: none;\n  transition: opacity 0.35s ease, transform 0.35s ease;\n}\n.anim-to-top.is-visible {\n  opacity: 1;\n  transform: translateY(0);\n  pointer-events: auto;\n}', js:
'const toTop = document.querySelector(".anim-to-top");\naddEventListener("scroll", () => {\n  toTop.classList.toggle("is-visible", scrollY > 400);\n}, { passive: true });\ntoTop.addEventListener("click", () => {\n  scrollTo({ top: 0, behavior: "smooth" });\n});' }

];

var grid = document.getElementById('wb-cssanim-grid');
var search = document.getElementById('wb-cssanim-search');
var chips = document.getElementById('wb-cssanim-chips');
var count = document.getElementById('wb-cssanim-count');
var empty = document.getElementById('wb-cssanim-empty');
var modal = document.getElementById('wb-cssanim-modal');
var current = null;
var activeCat = 'すべて';

/* Inject all snippet CSS so previews run exactly as copied. */
var style = document.createElement('style');
style.textContent = ANIMATIONS.map(function (a) { return a.css; }).join('\n');
document.head.appendChild(style);

var cats = ['すべて'];
ANIMATIONS.forEach(function (a) { if (cats.indexOf(a.cat) === -1) cats.push(a.cat); });
cats.forEach(function (cat) {
	var chip = document.createElement('button');
	chip.type = 'button';
	chip.className = 'wb-cssanim__chip' + (cat === activeCat ? ' is-active' : '');
	chip.textContent = cat;
	chip.addEventListener('click', function () {
		activeCat = cat;
		chips.querySelectorAll('.wb-cssanim__chip').forEach(function (c) {
			c.classList.toggle('is-active', c.textContent === cat);
		});
		render();
	});
	chips.appendChild(chip);
});


var previewTimers = [];
function initPreviews(root) {
	root.querySelectorAll('.anim-scroll-fade').forEach(function (el) {
		el.classList.add('is-visible');
		previewTimers.push(setInterval(function () { el.classList.toggle('is-visible'); }, 1800));
	});
	root.querySelectorAll('.anim-counter').forEach(function (el) {
		function run() {
			var target = Number(el.dataset.target), start = performance.now();
			function tick(now) {
				var p = Math.min((now - start) / 1600, 1);
				el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString();
				if (p < 1) requestAnimationFrame(tick);
			}
			requestAnimationFrame(tick);
		}
		run();
		previewTimers.push(setInterval(run, 3200));
	});
	root.querySelectorAll('.anim-confetti-btn').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var colors = ['#0ea5b7', '#7c5cf0', '#ff5a8a', '#ffb020', '#2ecc71'];
			for (var i = 0; i < 60; i++) {
				var piece = document.createElement('div');
				piece.className = 'confetti-piece';
				piece.style.background = colors[i % colors.length];
				piece.style.left = e.clientX + 'px';
				piece.style.top = e.clientY + 'px';
				document.body.appendChild(piece);
				var angle = Math.random() * Math.PI * 2;
				var velocity = 120 + Math.random() * 260;
				(function (piece) {
					piece.animate([
						{ transform: 'translate(0,0) rotate(0deg)', opacity: 1 },
						{ transform: 'translate(' + Math.cos(angle) * velocity + 'px,' + (Math.sin(angle) * velocity + 320) + 'px) rotate(' + (Math.random() * 720 - 360) + 'deg)', opacity: 0 }
					], { duration: 1100 + Math.random() * 700, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }).onfinish = function () { piece.remove(); };
				})(piece);
			}
		});
	});
	root.querySelectorAll('.anim-mouse-glow').forEach(function (el) {
		el.addEventListener('pointermove', function (e) {
			var rect = el.getBoundingClientRect();
			el.style.setProperty('--x', (e.clientX - rect.left) + 'px');
			el.style.setProperty('--y', (e.clientY - rect.top) + 'px');
		});
	});
	root.querySelectorAll('.anim-tilt-js').forEach(function (el) {
		el.addEventListener('pointermove', function (e) {
			var rect = el.getBoundingClientRect();
			var x = (e.clientX - rect.left) / rect.width - 0.5;
			var y = (e.clientY - rect.top) / rect.height - 0.5;
			el.style.transform = 'perspective(600px) rotateX(' + (-y * 18) + 'deg) rotateY(' + (x * 18) + 'deg)';
		});
		el.addEventListener('pointerleave', function () { el.style.transform = ''; });
	});
	root.querySelectorAll('.anim-ripple-js').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var rect = btn.getBoundingClientRect();
			var size = Math.max(rect.width, rect.height);
			var ripple = document.createElement('span');
			ripple.className = 'ripple';
			ripple.style.width = ripple.style.height = size + 'px';
			ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
			ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
			btn.appendChild(ripple);
			setTimeout(function () { ripple.remove(); }, 700);
		});
	});
	root.querySelectorAll('.anim-magnetic').forEach(function (el) {
		el.addEventListener('pointermove', function (e) {
			var rect = el.getBoundingClientRect();
			var x = e.clientX - rect.left - rect.width / 2;
			var y = e.clientY - rect.top - rect.height / 2;
			el.style.transform = 'translate(' + x * 0.35 + 'px,' + y * 0.35 + 'px)';
		});
		el.addEventListener('pointerleave', function () { el.style.transform = ''; });
	});
	root.querySelectorAll('.anim-scramble').forEach(function (el) {
		var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789#%&@$';
		function scramble() {
			var target = el.dataset.text, frame = 0;
			var timer = setInterval(function () {
				el.textContent = target.split('').map(function (c, i) {
					return i < frame / 2 || c === ' ' ? c : chars[Math.floor(Math.random() * chars.length)];
				}).join('');
				frame++;
				if (frame / 2 >= target.length) clearInterval(timer);
			}, 40);
		}
		el.addEventListener('mouseenter', scramble);
		scramble();
		previewTimers.push(setInterval(scramble, 3600));
	});
	root.querySelectorAll('.anim-typing-js').forEach(function (el) {
		var words = ['CSSアニメーション', 'コピペで使える', '無料ツール'];
		var wi = 0, ci = 0, deleting = false, stopped = false;
		function type() {
			if (stopped || !document.body.contains(el)) return;
			var word = words[wi];
			ci += deleting ? -1 : 1;
			el.textContent = word.slice(0, ci);
			var delay = deleting ? 45 : 110;
			if (!deleting && ci === word.length) { delay = 1400; deleting = true; }
			else if (deleting && ci === 0) { deleting = false; wi = (wi + 1) % words.length; delay = 350; }
			setTimeout(type, delay);
		}
		type();
	});
	root.querySelectorAll('.anim-scroll-progress span').forEach(function (el) {
		var p = 0;
		previewTimers.push(setInterval(function () {
			p = (p + 4) % 104;
			el.style.width = p + '%';
		}, 60));
	});
	root.querySelectorAll('.anim-carousel__track').forEach(function (track) {
		var slide = 0;
		previewTimers.push(setInterval(function () {
			slide = (slide + 1) % 3;
			track.style.transform = 'translateX(-' + slide * 100 + '%)';
		}, 2400));
	});
	root.querySelectorAll('.anim-stalker-area').forEach(function (area) {
		var stalker = area.querySelector('.anim-stalker');
		var mx = 60, my = 40, sx = 60, sy = 40;
		area.addEventListener('pointermove', function (e) {
			var rect = area.getBoundingClientRect();
			mx = e.clientX - rect.left;
			my = e.clientY - rect.top;
		});
		(function follow() {
			if (!document.body.contains(area)) return;
			sx += (mx - sx) * 0.16;
			sy += (my - sy) * 0.16;
			stalker.style.left = sx + 'px';
			stalker.style.top = sy + 'px';
			requestAnimationFrame(follow);
		})();
	});
	root.querySelectorAll('.anim-countdown').forEach(function (el) {
		var remain = 10;
		previewTimers.push(setInterval(function () {
			remain = remain > 0 ? remain - 1 : 10;
			el.textContent = '00:' + String(remain).padStart(2, '0');
		}, 1000));
	});
	root.querySelectorAll('.anim-copy-btn').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var original = btn.textContent;
			btn.textContent = '✓ コピーしました';
			btn.classList.add('is-copied');
			setTimeout(function () {
				btn.textContent = original;
				btn.classList.remove('is-copied');
			}, 1600);
		});
	});
	root.querySelectorAll('.anim-to-top').forEach(function (el) {
		el.classList.add('is-visible');
	});
}

function render() {
	previewTimers.forEach(clearInterval);
	previewTimers = [];
	var q = search.value.trim().toLowerCase();
	var list = ANIMATIONS.filter(function (a) {
		if (activeCat !== 'すべて' && a.cat !== activeCat) return false;
		if (!q) return true;
		return (a.name + ' ' + a.cat + ' ' + a.kw).toLowerCase().indexOf(q) !== -1;
	});
	grid.innerHTML = '';
	list.forEach(function (a) {
		var card = document.createElement('button');
		card.type = 'button';
		card.className = 'wb-cssanim__card';
		card.innerHTML = '<span class="wb-cssanim__stage"></span>' +
			'<span class="wb-cssanim__meta"><span class="wb-cssanim__name"></span>' +
			(a.js ? '<span class="wb-cssanim__jsbadge">JS</span>' : '') +
			'<span class="wb-cssanim__cat"></span></span>';
		card.querySelector('.wb-cssanim__stage').innerHTML = a.html;
		card.querySelector('.wb-cssanim__name').textContent = a.name;
		card.querySelector('.wb-cssanim__cat').textContent = a.cat;
		card.addEventListener('click', function () { openModal(a); });
		grid.appendChild(card);
	});
	initPreviews(grid);
	count.textContent = list.length + ' 件のアニメーション';
	empty.hidden = list.length > 0;
}
search.addEventListener('input', render);

function openModal(a) {
	current = a;
	document.getElementById('wb-cssanim-modal-title').textContent = a.name;
	var stage = document.getElementById('wb-cssanim-modal-stage');
	stage.innerHTML = a.html;
	document.getElementById('wb-cssanim-modal-html').textContent = a.html;
	document.getElementById('wb-cssanim-modal-css').textContent = a.css;
	var jsWrap = document.getElementById('wb-cssanim-modal-js-wrap');
	if (a.js) {
		jsWrap.hidden = false;
		document.getElementById('wb-cssanim-modal-js').textContent = a.js;
	} else {
		jsWrap.hidden = true;
	}
	initPreviews(stage);
	modal.hidden = false;
	document.body.style.overflow = 'hidden';
}
function closeModal() {
	modal.hidden = true;
	document.body.style.overflow = '';
}
modal.querySelectorAll('[data-close]').forEach(function (el) {
	el.addEventListener('click', closeModal);
});
document.addEventListener('keydown', function (e) {
	if (e.key === 'Escape' && !modal.hidden) closeModal();
});

function awardPoints() {
	if (typeof WB_CSSANIM === 'undefined') return;
	var body = new URLSearchParams();
	body.set('action', 'wb_cssanim_copy');
	body.set('nonce', WB_CSSANIM.nonce);
	fetch(WB_CSSANIM.ajaxurl, {
		method: 'POST',
		headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
		body: body.toString(),
		credentials: 'same-origin'
	}).catch(function () {});
}
function copyText(text, btn) {
	function done() {
		var old = btn.textContent;
		btn.textContent = 'コピーしました！';
		setTimeout(function () { btn.textContent = old; }, 1600);
		awardPoints();
	}
	if (navigator.clipboard && navigator.clipboard.writeText) {
		navigator.clipboard.writeText(text).then(done).catch(function () { fallback(); });
	} else {
		fallback();
	}
	function fallback() {
		var ta = document.createElement('textarea');
		ta.value = text;
		document.body.appendChild(ta);
		ta.select();
		try { document.execCommand('copy'); } catch (e) {}
		document.body.removeChild(ta);
		done();
	}
}
document.getElementById('wb-cssanim-copy-html').addEventListener('click', function () {
	if (current) copyText(current.html, this);
});
document.getElementById('wb-cssanim-copy-css').addEventListener('click', function () {
	if (current) copyText(current.css, this);
});
document.getElementById('wb-cssanim-copy-js').addEventListener('click', function () {
	if (current && current.js) copyText(current.js, this);
});
document.getElementById('wb-cssanim-copy-both').addEventListener('click', function () {
	if (current) copyText(current.html + '\n\n<style>\n' + current.css + '\n</style>' + (current.js ? '\n\n<script>\n' + current.js + '\n</' + 'script>' : ''), this);
});

render();
})();
