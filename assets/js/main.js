(function () {
  'use strict';

  var body = document.body;
  var root = body.getAttribute('data-root') || './';
  var page = body.getAttribute('data-page') || '';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 1. Шапка и подвал собираются здесь, из одного места */
  var LINKS = [
    ['home', 'index.html', 'Главная'],
    ['about', 'about.html', 'О проекте'],
    ['news', 'news.html', 'Новости'],
    ['support', 'support.html', 'Поддержка']
  ];

  function navLinks() {
    return LINKS.map(function (item) {
      var current = item[0] === page ? ' aria-current="page"' : '';
      return '<a href="' + root + item[1] + '"' + current + '>' + item[2] + '</a>';
    }).join('');
  }

  body.insertAdjacentHTML('afterbegin',
    '<header class="site-header">' +
      '<div class="container bar">' +
        '<a class="brand" href="' + root + 'index.html">ZENTRIX<span>Community</span></a>' +
        '<nav class="site-nav" aria-label="Основное меню">' + navLinks() + '</nav>' +
        '<div class="bar-actions">' +
          '<button id="winterToggle" class="winter-toggle" type="button" aria-pressed="true">Зима: вкл</button>' +
          '<button id="burgerBtn" class="burger" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="mobileDrawer"><span></span><span></span><span></span></button>' +
        '</div>' +
      '</div>' +
      '<nav id="mobileDrawer" class="mobile-drawer" aria-label="Мобильное меню" aria-hidden="true">' + navLinks() + '</nav>' +
    '</header>'
  );

  body.insertAdjacentHTML('beforeend',
    '<footer class="site-footer"><div class="container foot">' +
      '<p>© <span id="year"></span> ZENTRIX Community</p>' +
      '<p class="links">' +
        '<a href="https://vk.ru/zentrixchatmanager" target="_blank" rel="noopener noreferrer">ВКонтакте</a>' +
        '<a href="https://t.me/ViseRussiaCrmp" target="_blank" rel="noopener noreferrer">Telegram</a>' +
      '</p>' +
    '</div></footer>'
  );

  /* 2. Прелоадер #pageLoader: скрывается после загрузки или по таймеру */
  var loader = document.getElementById('pageLoader');

  function hideLoader() {
    if (loader) loader.classList.add('is-hidden');
  }

  if (reduceMotion || document.readyState === 'complete') {
    hideLoader();
  } else {
    window.addEventListener('load', hideLoader);
  }
  window.setTimeout(hideLoader, 3000);

  /* 3. Блоки .reveal появляются при прокрутке и не остаются скрытыми */
  var pending = Array.prototype.slice.call(document.querySelectorAll('.reveal'));

  function show(el) {
    el.classList.add('is-visible');
  }

  function revealVisible() {
    var vh = window.innerHeight;
    var atEnd = vh + window.pageYOffset >= document.documentElement.scrollHeight - 4;
    pending = pending.filter(function (el) {
      var box = el.getBoundingClientRect();
      var inView = box.height > 0 && box.top < vh * 0.92 && box.bottom > 0;
      if (inView || atEnd) {
        show(el);
        return false;
      }
      return true;
    });
  }

  if (reduceMotion || !('IntersectionObserver' in window)) {
    pending.forEach(show);
    pending = [];
  } else {
    document.documentElement.classList.add('motion-ready');

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          show(entry.target);
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px' });

    pending.forEach(function (el) { io.observe(el); });

    var queued = false;
    var onMove = function () {
      if (queued) return;
      queued = true;
      window.requestAnimationFrame(function () {
        queued = false;
        revealVisible();
      });
    };

    window.addEventListener('scroll', onMove, { passive: true });
    window.addEventListener('resize', onMove);
    window.addEventListener('load', revealVisible);
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(revealVisible);
    });
  }

  /* 4. Вкладки игрового мира: data-tab кнопки совпадает с data-panel панели */
  var tabs = document.querySelectorAll('.tab-btn[data-tab]');
  var panels = document.querySelectorAll('.tab-panel[data-panel]');

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var name = tab.getAttribute('data-tab');
      tabs.forEach(function (item) {
        var on = item === tab;
        item.classList.toggle('is-active', on);
        item.setAttribute('aria-selected', String(on));
      });
      panels.forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-panel') !== name;
      });
    });
  });

  /* 5. Мобильное меню: #burgerBtn открывает и закрывает #mobileDrawer */
  var burger = document.getElementById('burgerBtn');
  var drawer = document.getElementById('mobileDrawer');

  function setMenu(open) {
    burger.classList.toggle('is-active', open);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', String(!open));
  }

  burger.addEventListener('click', function () {
    setMenu(!drawer.classList.contains('is-open'));
  });

  drawer.querySelectorAll('a').forEach(function (link) {
    link.addEventListener('click', function () { setMenu(false); });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') setMenu(false);
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth > 760) setMenu(false);
  });

  /* 6. Зимние эффекты: снег на canvas и свечение ядра, переключатель #winterToggle */
  var KEY = 'zentrix-winter';
  var toggle = document.getElementById('winterToggle');
  var canvas = document.createElement('canvas');
  var ctx = canvas.getContext ? canvas.getContext('2d') : null;
  var flakes = [];
  var frame = 0;
  var winterOn = false;
  var lastWidth = window.innerWidth;

  canvas.className = 'snow-canvas';
  canvas.setAttribute('aria-hidden', 'true');
  body.insertAdjacentElement('afterbegin', canvas);

  function readSaved() {
    try {
      var saved = window.localStorage.getItem(KEY);
      if (saved === 'on' || saved === 'off') return saved === 'on';
    } catch (err) { /* хранилище недоступно: берём значение по умолчанию */ }
    return !reduceMotion;
  }

  function saveState(on) {
    try { window.localStorage.setItem(KEY, on ? 'on' : 'off'); } catch (err) { /* не сохраняем */ }
  }

  function buildFlakes() {
    var w = window.innerWidth;
    var h = window.innerHeight;
    var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
    if (ctx) ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    flakes = [];
    for (var i = Math.min(60, Math.round(w / 22)); i > 0; i--) {
      flakes.push({
        x: Math.random() * w,
        y: Math.random() * h,
        r: 1 + Math.random() * 2,
        s: 0.3 + Math.random() * 0.5,
        p: Math.random() * 6.28
      });
    }
  }

  function drawSnow() {
    var w = window.innerWidth;
    var h = window.innerHeight;
    ctx.clearRect(0, 0, w, h);
    ctx.fillStyle = 'rgba(214, 240, 255, 0.85)';
    flakes.forEach(function (f) {
      f.p += 0.01;
      f.y += f.s;
      f.x += Math.sin(f.p) * 0.3;
      if (f.y > h + 4) {
        f.y = -4;
        f.x = Math.random() * w;
      }
      ctx.beginPath();
      ctx.arc(f.x, f.y, f.r, 0, 6.2832);
      ctx.fill();
    });
    frame = window.requestAnimationFrame(drawSnow);
  }

  function startSnow() {
    if (ctx && !frame) frame = window.requestAnimationFrame(drawSnow);
  }

  function stopSnow() {
    window.cancelAnimationFrame(frame);
    frame = 0;
    if (ctx) ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);
  }

  function applyWinter(on) {
    winterOn = on;
    canvas.hidden = !on;
    document.documentElement.classList.toggle('winter-off', !on);
    toggle.setAttribute('aria-pressed', String(on));
    toggle.textContent = on ? 'Зима: вкл' : 'Зима: выкл';
    if (on) {
      buildFlakes();
      startSnow();
    } else {
      stopSnow();
    }
  }

  applyWinter(readSaved());

  toggle.addEventListener('click', function () {
    saveState(!winterOn);
    applyWinter(!winterOn);
  });

  document.addEventListener('visibilitychange', function () {
    if (!winterOn) return;
    if (document.hidden) stopSnow();
    else startSnow();
  });

  window.addEventListener('resize', function () {
    if (winterOn && window.innerWidth !== lastWidth) {
      lastWidth = window.innerWidth;
      buildFlakes();
    }
  });

  /* 7. Сцена #core3DStage ставится на паузу, когда её не видно */
  var stage = document.getElementById('core3DStage');
  if (stage && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        stage.classList.toggle('is-paused', !entry.isIntersecting);
      });
    }).observe(stage);
  }

  /* 8. Год в подвале */
  var year = document.getElementById('year');
  if (year) year.textContent = String(new Date().getFullYear());
})();
