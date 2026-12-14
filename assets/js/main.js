(function () {
  'use strict';

  /* Мобильное меню: #burgerBtn открывает и закрывает #mobileDrawer */
  var burger = document.getElementById('burgerBtn');
  var drawer = document.getElementById('mobileDrawer');

  function setMenu(open) {
    burger.classList.toggle('is-active', open);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', String(!open));
  }

  if (burger && drawer) {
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
  }

  /* Вкладки игрового мира: data-tab кнопки совпадает с data-panel панели */
  var tabs = document.querySelectorAll('.tab-btn[data-tab]');
  var panels = document.querySelectorAll('.tab-panel[data-panel]');

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var name = tab.getAttribute('data-tab');
      tabs.forEach(function (item) {
        var active = item === tab;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', String(active));
      });
      panels.forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-panel') !== name;
      });
    });
  });

  /* Появление элементов с классом .reveal при прокрутке */
  var revealItems = document.querySelectorAll('.reveal');

  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    revealItems.forEach(function (el) { observer.observe(el); });
  } else {
    revealItems.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* Год в подвале */
  var year = document.getElementById('year');
  if (year) year.textContent = new Date().getFullYear();
})();
