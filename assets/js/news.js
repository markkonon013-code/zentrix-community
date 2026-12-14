(function () {
  'use strict';

  const NEWS_ARTICLES = [
    {
      id: 'zentrix-core-3-0',
      title: 'Релиз ZENTRIX Core 3.0: новый движок автомодерации и защита от рейдов',
      category: 'Обновления',
      date: '10 декабря 2026',
      readTime: '4 мин чтения',
      excerpt: 'Обновлённое ядро управления беседами получило мгновенную реакцию на массовые вступления, гибкую матрицу ролей и журнал действий.',
      url: 'news/zentrix-core-3-0.html',
      featured: true
    },
    {
      id: 'economy-season-update',
      title: 'Крупное обновление игровой экономики: нефтяные вышки и корпоративные банки',
      category: 'Игровой мир',
      date: '28 ноября 2026',
      readTime: '5 мин чтения',
      excerpt: 'Расширена экономическая прогрессия: новые уровни развития вышек, банковские механики, транспорт, достижения и сезонные таблицы лидеров.',
      url: 'news/economy-season-update.html',
      featured: true
    },
    {
      id: 'anti-spam-shield-v2',
      title: 'Модуль Anti-Spam Shield 2.4: интеллектуальное распознавание ссылок и флуда',
      category: 'Безопасность',
      date: '14 ноября 2026',
      readTime: '3 мин чтения',
      excerpt: 'Улучшены фильтры подозрительных ссылок, рекламных рассылок и массовых упоминаний с меньшим числом ложных срабатываний.',
      url: 'news/anti-spam-shield-v2.html',
      featured: true
    },
    {
      id: 'portal-launch-2026',
      title: 'Запуск официального информационного портала ZENTRIX Community',
      category: 'Анонсы',
      date: '01 ноября 2026',
      readTime: '3 мин чтения',
      excerpt: 'Открыт единый портал экосистемы с описанием возможностей, обзором игрового мира, каталогом новостей и быстрыми ссылками на сообщества.',
      url: 'news/portal-launch-2026.html',
      featured: false
    }
  ];

  function createNewsCard(article) {
    const card = document.createElement('article');
    card.className = 'glass-card news-card';
    card.innerHTML = `
      <div class="news-meta">
        <span class="news-category">${article.category}</span>
        <span class="news-date">${article.date} · ${article.readTime}</span>
      </div>
      <h3 class="card-title">${article.title}</h3>
      <p class="card-text">${article.excerpt}</p>
      <a href="${article.url}" class="card-link">Читать полностью →</a>
    `;
    return card;
  }

  function renderLatestNews() {
    const latestGrid = document.getElementById('latestNewsGrid');
    if (!latestGrid) return;

    const latestItems = NEWS_ARTICLES.slice(0, 3);
    latestGrid.innerHTML = '';
    latestItems.forEach((article) => {
      latestGrid.appendChild(createNewsCard(article));
    });
  }

  function renderNewsCatalog() {
    const catalogGrid = document.getElementById('newsCatalogGrid');
    if (!catalogGrid) return;

    const searchInput = document.getElementById('newsSearchInput');
    const filterButtons = Array.from(document.querySelectorAll('[data-news-filter]'));
    const countLabel = document.getElementById('newsResultsCount');

    let activeCategory = 'Все';
    let searchQuery = '';

    function updateCatalog() {
      const normalizedQuery = searchQuery.trim().toLowerCase();

      const filtered = NEWS_ARTICLES.filter((item) => {
        const matchesCategory = activeCategory === 'Все' || item.category === activeCategory;
        const matchesQuery =
          !normalizedQuery ||
          item.title.toLowerCase().includes(normalizedQuery) ||
          item.excerpt.toLowerCase().includes(normalizedQuery) ||
          item.category.toLowerCase().includes(normalizedQuery);

        return matchesCategory && matchesQuery;
      });

      catalogGrid.innerHTML = '';

      if (countLabel) {
        countLabel.textContent = `Найдено публикаций: ${filtered.length}`;
      }

      if (filtered.length === 0) {
        catalogGrid.innerHTML = `
          <div class="glass-card" style="grid-column: 1 / -1; text-align: center; padding: 40px 24px;">
            <h3 class="card-title" style="margin-bottom: 8px;">Публикации не найдены</h3>
            <p class="card-text" style="margin: 0 auto;">Попробуйте изменить категорию или поисковый запрос.</p>
          </div>
        `;
        return;
      }

      filtered.forEach((article) => {
        catalogGrid.appendChild(createNewsCard(article));
      });
    }

    filterButtons.forEach((btn) => {
      btn.addEventListener('click', function () {
        activeCategory = this.getAttribute('data-news-filter') || 'Все';
        filterButtons.forEach((b) => b.classList.remove('active'));
        this.classList.add('active');
        updateCatalog();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        searchQuery = this.value || '';
        updateCatalog();
      });
    }

    updateCatalog();
  }

  function initNews() {
    renderLatestNews();
    renderNewsCatalog();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNews);
  } else {
    initNews();
  }
})();
