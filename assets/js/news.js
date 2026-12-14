/**
 * ZENTRIX Community — News catalog
 * Client-side filtering and search for GitHub Pages.
 */
const ZENTRIX_NEWS = [
  { title: "Релиз ZENTRIX Core 3.0: новый движок автомодерации и защита от рейдов", category: "Обновления", date: "10 декабря 2026", excerpt: "Ключевой релиз: обновлённая обработка событий ВКонтакте, система прав доступа и улучшенная реакция на массовые атаки.", url: "news/zentrix-core-3-0.html" },
  { title: "Крупное обновление игровой экономики: нефтяные вышки и корпоративные банки", category: "Игровой мир", date: "28 ноября 2026", excerpt: "Расширение экономической модели: развитие профилей, управление капиталом, предприятия и рейтинги участников.", url: "news/economy-season-update.html" },
  { title: "Модуль Anti-Spam Shield 2.4: интеллектуальное распознавание ссылок и флуда", category: "Безопасность", date: "14 ноября 2026", excerpt: "Улучшены алгоритмы анализа подозрительных ссылок, рекламных рассылок и флуда в беседах.", url: "news/anti-spam-shield-v2.html" },
  { title: "Запуск официального информационного портала ZENTRIX Community", category: "Анонсы", date: "01 ноября 2026", excerpt: "Единая точка входа для знакомства с возможностями платформы, игровым миром, новостями и справочной информацией.", url: "news/portal-launch-2026.html" }
];

function createNewsCard(item) {
  const article = document.createElement('article');
  article.className = 'news-card';
  const meta = document.createElement('div');
  meta.className = 'news-meta';
  const category = document.createElement('span');
  category.className = 'news-category';
  category.textContent = item.category;
  const date = document.createElement('span');
  date.className = 'news-date';
  date.textContent = item.date;
  meta.append(category, date);

  const title = document.createElement('h3');
  title.className = 'news-title';
  title.textContent = item.title;
  const excerpt = document.createElement('p');
  excerpt.className = 'news-excerpt';
  excerpt.textContent = item.excerpt;
  const link = document.createElement('a');
  link.className = 'btn btn-secondary btn-sm';
  link.style.marginTop = '18px';
  link.href = item.url;
  link.textContent = 'Читать материал';
  article.append(meta, title, excerpt, link);
  return article;
}

function initZentrixNews() {
  const homeGrid = document.getElementById('homeNewsGrid');
  if (homeGrid) {
    ZENTRIX_NEWS.slice(0, 3).forEach(item => homeGrid.appendChild(createNewsCard(item)));
  }

  const catalog = document.getElementById('newsCatalogGrid');
  if (!catalog) return;

  const search = document.getElementById('newsSearchInput');
  const count = document.getElementById('newsResultsCount');
  const filterBar = document.querySelector('.filter-pills');
  let activeFilter = 'Все';

  function render() {
    const term = (search?.value || '').trim().toLocaleLowerCase('ru');
    const items = ZENTRIX_NEWS.filter(item => {
      const matchesFilter = activeFilter === 'Все' || item.category === activeFilter;
      const haystack = (item.title + ' ' + item.category + ' ' + item.excerpt).toLocaleLowerCase('ru');
      return matchesFilter && haystack.includes(term);
    });

    catalog.replaceChildren();
    items.forEach(item => catalog.appendChild(createNewsCard(item)));
    if (count) count.textContent = 'Найдено публикаций: ' + items.length;

    if (items.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'section-subtitle';
      empty.textContent = 'По вашему запросу ничего не найдено.';
      catalog.appendChild(empty);
    }
  }

  // Delegation is reliable on mobile browsers and also works if buttons are re-rendered.
  filterBar?.addEventListener('click', event => {
    const button = event.target.closest('[data-news-filter]');
    if (!button || !filterBar.contains(button)) return;
    event.preventDefault();
    activeFilter = button.getAttribute('data-news-filter') || 'Все';
    filterBar.querySelectorAll('[data-news-filter]').forEach(item => {
      const selected = item === button;
      item.classList.toggle('active', selected);
      item.setAttribute('aria-pressed', selected ? 'true' : 'false');
    });
    render();
  });

  filterBar?.querySelectorAll('[data-news-filter]').forEach(button => {
    button.setAttribute('type', 'button');
    button.setAttribute('aria-pressed', button.getAttribute('data-news-filter') === 'Все' ? 'true' : 'false');
  });

  search?.addEventListener('input', render);
  render();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initZentrixNews, { once: true });
} else {
  initZentrixNews();
}
