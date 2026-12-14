/* ==========================================================================
   ZENTRIX Community — Static News Registry, Filtering & Live Search
   ========================================================================== */

const ZENTRIX_NEWS = [
  {
    id: 'zentrix-core-3-0',
    title: 'Релиз ZENTRIX Core 3.0: новый движок автомодерации и защита от рейдов',
    date: '10 декабря 2026',
    isoDate: '2026-12-10',
    category: 'Обновления',
    readTime: '4 мин',
    url: 'news/zentrix-core-3-0.html',
    excerpt: 'Представляем третье поколение ядра ZENTRIX: мгновенная фильтрация спам-волн, гибкие матрицы ролей и улучшенная стабильность работы в крупных беседах ВКонтакте.'
  },
  {
    id: 'economy-season-update',
    title: 'Крупное обновление игровой экономики: нефтяные вышки и корпоративные банки',
    date: '28 ноября 2026',
    isoDate: '2026-11-28',
    category: 'Игровой мир',
    readTime: '5 мин',
    url: 'news/economy-season-update.html',
    excerpt: 'Расширили промышленный сектор: модернизация буровых установок, налоговые ставки в банках, новый автопарк и обновлённая таблица сезонных рейтингов.'
  },
  {
    id: 'anti-spam-shield-v2',
    title: 'Модуль Anti-Spam Shield 2.4: интеллектуальное распознавание ссылок и флуда',
    date: '14 ноября 2026',
    isoDate: '2026-11-14',
    category: 'Безопасность',
    readTime: '3 мин',
    url: 'news/anti-spam-shield-v2.html',
    excerpt: 'Усилили защиту бесед от замаскированных фишинговых доменов, массовых упоминаний и рекламных ботов без ложных срабатываний на обычных участников.'
  },
  {
    id: 'portal-launch-2026',
    title: 'Запуск официального информационного портала ZENTRIX Community',
    date: '01 ноября 2026',
    isoDate: '2026-11-01',
    category: 'Анонсы',
    readTime: '3 мин',
    url: 'news/portal-launch-2026.html',
    excerpt: 'Открываем единый центр документации, новостей и навигации по экосистеме ZENTRIX с прямыми переходами в официальные сообщества ВКонтакте и Telegram.'
  }
];

document.addEventListener('DOMContentLoaded', () => {
  renderHomeNewsPreview();
  initNewsCatalogPage();
});

function createNewsCardHTML(item) {
  return `
    <article class="glass-card news-card revealed">
      <div>
        <div class="news-meta">
          <span class="news-category">${item.category}</span>
          <span class="news-date">${item.date} · ${item.readTime}</span>
        </div>
        <h3 class="news-title">
          <a href="${item.url}">${item.title}</a>
        </h3>
        <p class="news-excerpt">${item.excerpt}</p>
      </div>
      <div>
        <a href="${item.url}" class="btn btn-ghost">
          Читать публикацию →
        </a>
      </div>
    </article>
  `;
}

/* Render top 3 news on index.html */
function renderHomeNewsPreview() {
  const container = document.getElementById('homeNewsGrid');
  if (!container) return;

  const latest = ZENTRIX_NEWS.slice(0, 3);
  container.innerHTML = latest.map(createNewsCardHTML).join('');
}

/* Interactive Search & Category Filtering on news.html */
function initNewsCatalogPage() {
  const catalogGrid = document.getElementById('newsCatalogGrid');
  const searchInput = document.getElementById('newsSearchInput');
  const filterButtons = document.querySelectorAll('[data-news-filter]');
  const counterEl = document.getElementById('newsResultsCount');

  if (!catalogGrid) return;

  let activeCategory = 'Все';
  let searchQuery = '';

  function renderFilteredNews() {
    const query = searchQuery.trim().toLowerCase();

    const filtered = ZENTRIX_NEWS.filter(item => {
      const matchesCategory = activeCategory === 'Все' || item.category === activeCategory;
      const matchesQuery =
        !query ||
        item.title.toLowerCase().includes(query) ||
        item.excerpt.toLowerCase().includes(query) ||
        item.category.toLowerCase().includes(query);
      return matchesCategory && matchesQuery;
    });

    if (counterEl) {
      counterEl.textContent = `Найдено публикаций: ${filtered.length}`;
    }

    if (filtered.length === 0) {
      catalogGrid.innerHTML = `
        <div class="empty-state" style="grid-column: 1 / -1;">
          <h3 style="margin-bottom: 8px;">Публикации не найдены</h3>
          <p>Попробуйте изменить поисковый запрос или выбрать другую категорию новостей.</p>
        </div>
      `;
      return;
    }

    catalogGrid.innerHTML = filtered.map(createNewsCardHTML).join('');
  }

  filterButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      activeCategory = btn.getAttribute('data-news-filter');
      filterButtons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      renderFilteredNews();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      searchQuery = e.target.value;
      renderFilteredNews();
    });
  }

  renderFilteredNews();
}
