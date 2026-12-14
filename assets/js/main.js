/**
 * ZENTRIX Community — Core UI & Interactive Engine
 */

document.addEventListener('DOMContentLoaded', () => {
  initPageLoader();
  initStickyHeader();
  initMobileNavigation();
  initCardGlowEffect();
  initScrollReveal();
  initCore3DParallax();
  initEconomyTabs();
});

/**
 * 1. Top Loading Progress Bar
 */
function initPageLoader() {
  const loader = document.getElementById('pageLoader');
  if (!loader) return;

  loader.style.width = '68%';
  window.addEventListener('load', () => {
    loader.style.width = '100%';
    setTimeout(() => {
      loader.style.opacity = '0';
      setTimeout(() => loader.remove(), 400);
    }, 220);
  });
}

/**
 * 2. Sticky Header State on Scroll
 */
function initStickyHeader() {
  const header = document.getElementById('siteHeader');
  if (!header) return;

  const updateHeader = () => {
    if (window.scrollY > 24) {
      header.classList.add('scrolled');
    } else {
      header.classList.remove('scrolled');
    }
  };

  updateHeader();
  window.addEventListener('scroll', updateHeader, { passive: true });
}

/**
 * 3. Mobile Hamburger Drawer
 */
function initMobileNavigation() {
  const burgerBtn = document.getElementById('burgerBtn');
  const mobileDrawer = document.getElementById('mobileDrawer');
  if (!burgerBtn || !mobileDrawer) return;

  const toggleMenu = (forceState) => {
    const isOpen = typeof forceState === 'boolean'
      ? forceState
      : !mobileDrawer.classList.contains('open');

    mobileDrawer.classList.toggle('open', isOpen);
    burgerBtn.setAttribute('aria-expanded', String(isOpen));
  };

  burgerBtn.addEventListener('click', () => toggleMenu());

  mobileDrawer.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => toggleMenu(false));
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobileDrawer.classList.contains('open')) {
      toggleMenu(false);
    }
  });
}

/**
 * 4. Interactive Radial Glow on Glass Cards
 */
function initCardGlowEffect() {
  const cards = document.querySelectorAll('.glass-card');
  cards.forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const rect = card.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      card.style.setProperty('--mouse-x', `${x}px`);
      card.style.setProperty('--mouse-y', `${y}px`);
    });
  });
}

/**
 * 5. Smooth Scroll Reveal via IntersectionObserver
 */
function initScrollReveal() {
  const elements = document.querySelectorAll('[data-reveal]');
  if (!elements.length) return;

  if (!('IntersectionObserver' in window)) {
    elements.forEach((el) => el.classList.add('revealed'));
    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
  );

  elements.forEach((el) => observer.observe(el));
}

/**
 * 6. Interactive 3D Tilt on Hero Core Visual
 */
function initCore3DParallax() {
  const stage = document.getElementById('core3dStage');
  if (!stage) return;

  const isTouch = window.matchMedia('(pointer: coarse)').matches;
  if (isTouch) return;

  stage.addEventListener('mousemove', (e) => {
    const rect = stage.getBoundingClientRect();
    const relX = (e.clientX - rect.left) / rect.width - 0.5;
    const relY = (e.clientY - rect.top) / rect.height - 0.5;

    const rotateY = relX * 22;
    const rotateX = -relY * 22;
    stage.style.transform = `rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg)`;
  });

  stage.addEventListener('mouseleave', () => {
    stage.style.transform = 'rotateX(0deg) rotateY(0deg)';
  });
}

/**
 * 7. Game World Showcase Tabs
 */
function initEconomyTabs() {
  const tabButtons = document.querySelectorAll('[data-tab-target]');
  const tabPanels = document.querySelectorAll('[data-tab-panel]');
  if (!tabButtons.length || !tabPanels.length) return;

  tabButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-tab-target');

      tabButtons.forEach((b) => b.classList.remove('active'));
      tabPanels.forEach((p) => p.classList.remove('active'));

      btn.classList.add('active');
      const activePanel = document.querySelector(`[data-tab-panel="${target}"]`);
      if (activePanel) activePanel.classList.add('active');
    });
  });
}
