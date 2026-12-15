(function () {
  'use strict';

  /* Новости: url задаёт путь от корня сайта без ведущего слэша */
  var NEWS = [
    { title: 'Зимнее обновление портала', date: '2026-12-15', tag: 'Обновление', excerpt: 'Ледяные акценты, снег и переключатель зимних эффектов в шапке.', url: 'news/winter-update.html' },
    { title: 'Как мы будем публиковать обновления', date: '2026-12-14', tag: 'Гайд', excerpt: 'Где появляются новости и как быстро узнавать о важных событиях.', url: 'news/updates.html' },
    { title: 'Открываем портал сообщества', date: '2026-12-10', tag: 'Объявление', excerpt: 'Новости, правила и поддержка теперь собраны в одном месте.', url: 'news/welcome.html' }
  ];

  var LATEST_COUNT = 3;

  function esc(value) {
    return String(value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function card(item) {
    var date = new Date(item.date + 'T00:00:00').toLocaleDateString('ru-RU', {
      day: 'numeric',
      month: 'long',
      year: 'numeric'
    });
    return '<a class="news-card" href="' + esc(item.url) + '">' +
      '<time class="news-date" datetime="' + esc(item.date) + '">' + date + '</time>' +
      '<div class="news-body">' +
        '<span class="news-tag">' + esc(item.tag) + '</span>' +
        '<h3 class="news-title">' + esc(item.title) + '</h3>' +
        '<p class="news-excerpt">' + esc(item.excerpt) + '</p>' +
      '</div>' +
    '</a>';
  }

  function render(container, items) {
    if (!container) return;
    container.innerHTML = items.length ? items.map(card).join('') : '<p>Новостей пока нет.</p>';
  }

  var sorted = NEWS.slice().sort(function (a, b) {
    return a.date < b.date ? 1 : a.date > b.date ? -1 : 0;
  });

  /* #latestNewsGrid на главной, #newsGrid на странице news.html */
  render(document.getElementById('latestNewsGrid'), sorted.slice(0, LATEST_COUNT));
  render(document.getElementById('newsGrid'), sorted);
})();
