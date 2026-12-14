(function () {
  'use strict';

  /* Новости. Поле url задаёт путь от корня сайта без ведущего слэша. */
  var NEWS = [
    {
      title: 'Открываем портал сообщества',
      date: '2026-12-10',
      tag: 'Объявление',
      excerpt: 'Новости, правила и поддержка теперь собраны в одном месте.',
      url: 'news/welcome.html'
    },
    {
      title: 'Как мы будем публиковать обновления',
      date: '2026-12-14',
      tag: 'Обновление',
      excerpt: 'Где появляются новости и как быстро узнавать о важных событиях.',
      url: 'news/updates.html'
    }
  ];

  var LATEST_COUNT = 3;

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function formatDate(iso) {
    return new Date(iso + 'T00:00:00').toLocaleDateString('ru-RU', {
      day: 'numeric',
      month: 'long',
      year: 'numeric'
    });
  }

  function cardHTML(item) {
    return '<a class="news-card" href="' + escapeHtml(item.url) + '">' +
      '<time class="news-date" datetime="' + escapeHtml(item.date) + '">' + formatDate(item.date) + '</time>' +
      '<div class="news-body">' +
        '<span class="news-tag">' + escapeHtml(item.tag) + '</span>' +
        '<h3 class="news-title">' + escapeHtml(item.title) + '</h3>' +
        '<p class="news-excerpt">' + escapeHtml(item.excerpt) + '</p>' +
      '</div>' +
    '</a>';
  }

  function render(container, items) {
    if (!container) return;
    container.innerHTML = items.length
      ? items.map(cardHTML).join('')
      : '<p>Новостей пока нет.</p>';
  }

  var sorted = NEWS.slice().sort(function (a, b) {
    if (a.date === b.date) return 0;
    return a.date < b.date ? 1 : -1;
  });

  /* #latestNewsGrid на главной, #newsGrid на странице news.html */
  render(document.getElementById('latestNewsGrid'), sorted.slice(0, LATEST_COUNT));
  render(document.getElementById('newsGrid'), sorted);
})();
