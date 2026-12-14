/**
 * ZENTRIX Community — News catalog
 * Static data source for GitHub Pages.
 */
const ZENTRIX_NEWS = [
  { title: "Релиз ZENTRIX Core 3.0: новый движок автомодерации и защита от рейдов", category: "Обновления", date: "10 декабря 2026", excerpt: "Ключевой релиз: обновлённая обработка событий ВКонтакте, система прав доступа и улучшенная реакция на массовые атаки.", url: "news/zentrix-core-3-0.html" },
  { title: "Крупное обновление игровой экономики: нефтяные вышки и корпоративные банки", category: "Игровой мир", date: "28 ноября 2026", excerpt: "Расширение экономической модели: развитие профилей, управление капиталом, предприятия и рейтинги участников.", url: "news/economy-season-update.html" },
  { title: "Модуль Anti-Spam Shield 2.4: интеллектуальное распознавание ссылок и флуда", category: "Безопасность", date: "14 ноября 2026", excerpt: "Улучшены алгоритмы анализа подозрительных ссылок, рекламных рассылок и флуда в беседах.", url: "news/anti-spam-shield-v2.html" },
  { title: "Запуск официального информационного портала ZENTRIX Community", category: "Анонсы", date: "01 ноября 2026", excerpt: "Единая точка входа для знакомства с возможностями платформы, игровым миром, новостями и справочной информацией.", url: "news/portal-launch-2026.html" }
];

function createNewsCard(item, compact = false) {
  const article = document.createElement('article');
  article.className = 'news-card';
  article.innerHTML = `
    <div class="news-meta">
      <span class="news-category"></span>
      <span class="news-date"></span>
    </div>
    <h3 class="news-title"></h3>
    <p class="news-excerpt"></p>
    <a class="btn btn-secondary btn-sm" style="margin-top:18px" href=""></a>`;
  article.querySelector('.news-category').textContent = item.category;
  article.querySelector('.news-date').textContent = item.date;
  article.querySelector('.news-title').textContent = item.title;
  article.querySelector('.news-excerpt').textContent = item.excerpt;
  const link = article.querySelector('a');
  link.href = item.url;
  link.textContent = 'Читать материал';
  return article;
}

document.addEventListener('DOMContentLoaded', () => {
  const homeGrid = document.getElementById('homeNewsGrid');
  if (homeGrid) ZENTRIX_NEWS.slice(0, 3).forEach(item => homeGrid.appendChild(createNewsCard(item, true)));

  const catalog = document.getElementById('newsCatalogGrid');
  if (!catalog) return;

  const search = document.getElementById('newsSearchInput');
  const count = document.getElementById('newsResultsCount');
  const filters = [...document.querySelectorAll('[data-news-filter]')];
  let activeFilter = 'Все';

  function render() {
    const term = (search?.value || '').trim().toLocaleLowerCase('ru');
    const items = ZENTRIX_NEWS.filter(item => {
      const matchesFilter = activeFilter === 'Все' || item.category === activeFilter;
      const haystack = `${item.title} ${item.category} ${item.excerpt}`.toLocaleLowerCase('ru');
      return matchesFilter && haystack.includes(term);
    });
    catalog.replaceChildren();
    items.forEach(item => catalog.appendChild(createNewsCard(item)));
    if (count) count.textContent = `Найдено публикаций: ${items.length}`;
    if (!items.length) {
      const empty = document.createElement('p');
      empty.className = 'section-subtitle';
      empty.textContent = 'По вашему запросу ничего не найдено.';
      catalog.appendChild(empty);
    }
  }

  filters.forEach(button => button.addEventListener('click', () => {
    activeFilter = button.dataset.newsFilter || 'Все';
    filters.forEach(item => item.classList.toggle('active', item === button));
    render();
  }));
  search?.addEventListener('input', render);
  render();
});
